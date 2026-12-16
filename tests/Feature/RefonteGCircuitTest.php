<?php

namespace Tests\Feature;

use App\Exceptions\InvalidStageTransition;
use App\Mail\AccountInvitation;
use App\Mail\ReviewerInvitation;
use App\Mail\SubmissionDecisionNotice;
use App\Models\Article;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\SubmissionEvent;
use App\Models\SubmissionFile;
use App\Models\SubmissionMessage;
use App\Models\User;
use App\Models\Volume;
use App\Support\SubmissionWorkflow;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Refonte G (#53) : circuit éditorial, évaluateurs, double aveugle, messages, tableau de bord. */
class RefonteGCircuitTest extends TestCase
{
    use RefreshDatabase;

    private Discipline $discipline;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        Storage::fake('local');
        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->author = $this->user('author', [
            'firstname' => 'Kossi', 'lastname' => 'Dupontaine', 'email' => 'kossi.secret@auteur.test',
            'institution' => 'Universite Cachee', 'orcid' => '0000-0002-1825-0097',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role, array $over = []): User
    {
        $u = User::create(array_merge([
            'firstname' => 'Ama', 'lastname' => ucfirst($role).Str::random(4),
            'email' => $role.Str::random(6).'@e.test',
            'password' => Str::random(16).'a7',
        ], $over));
        $u->assignRole($role);

        return $u->fresh();
    }

    private function submission(string $stage = 'received', array $over = []): Submission
    {
        $s = Submission::factory()->create(array_merge([
            'user_id' => $this->author->id, 'stage' => $stage, 'matricule' => 'TINGA-2026-'.str_pad((string) (Submission::count() + 1), 4, '0', STR_PAD_LEFT),
            'discipline_id' => $this->discipline->id, 'article_type' => 'research',
            'title' => 'Les langues du Togo', 'title_en' => 'Languages of Togo', 'keywords_en' => 'language',
            'coauthors' => [['name' => 'Yawa Coauteure', 'email' => 'coauteure@secret.test', 'institution' => 'Institut Secret', 'orcid' => '', 'order' => 2]],
            'stage_changed_at' => now(), 'submitted_at' => now(),
        ], $over));
        $this->file($s, 'manuscript', 1, 'Dupontaine_article.docx');

        return $s;
    }

    private function file(Submission $s, string $type, int $version, string $name): SubmissionFile
    {
        $path = Storage::disk('local')->putFile('submissions/'.$s->id, UploadedFile::fake()->create($name, 20));

        return $s->files()->create(['type' => $type, 'version' => $version, 'path' => $path, 'original_name' => $name, 'size' => 20480, 'uploaded_by' => $s->user_id]);
    }

    private function assignment(Submission $s, ?User $reviewer = null, string $status = 'invited', array $over = []): ReviewAssignment
    {
        return ReviewAssignment::create(array_merge([
            'submission_id' => $s->id, 'reviewer_id' => ($reviewer ?? $this->user('reviewer'))->id,
            'status' => $status, 'due_at' => now()->addDays(20)->toDateString(),
        ], $over));
    }

    private function guest(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    private function grid(int $n = 4): array
    {
        return ['relevance' => $n, 'method' => $n, 'contribution' => $n, 'form' => $n];
    }

    // --- Machine d'états --------------------------------------------------------------------

    public function test_machine_transitions_valides_et_refusees(): void
    {
        $wf = new SubmissionWorkflow();
        $all = array_merge([Submission::STAGE_DRAFT], array_keys(Submission::STAGES));
        foreach ($all as $from) {
            foreach (array_keys(Submission::STAGES) as $to) {
                $s = $this->submission($from === 'draft' ? 'draft' : $from);
                $allowed = in_array($to, Submission::TRANSITIONS[$from], true);
                try {
                    $wf->transition($s, $to, null, 'Test');
                    $this->assertTrue($allowed, "$from -> $to ne devrait pas être possible");
                    $this->assertSame($to, $s->fresh()->stage);
                } catch (InvalidStageTransition $e) {
                    $this->assertFalse($allowed, "$from -> $to devrait être possible");
                    $this->assertSame($from, $s->fresh()->stage);
                }
            }
        }
        $this->assertFalse(SubmissionWorkflow::allows('received', 'published'));
        $this->assertFalse(SubmissionWorkflow::allows('received', 'accepted'));
        $this->assertTrue(SubmissionWorkflow::isFinal('rejected'));
    }

    public function test_machine_journalise_evenement_visible_ou_interne(): void
    {
        $s = $this->submission('received');
        $e = (new SubmissionWorkflow())->transition($s, 'in_review', $this->user('admin'), 'Dossier passé en évaluation.');
        $this->assertSame('stage_changed', $e->type);
        $this->assertContains($e->type, SubmissionEvent::AUTHOR_VISIBLE);
        $this->assertSame('received', $e->data['from']);

        $internal = SubmissionWorkflow::log($s, 'reviewer_assigned', 'x', null);
        $this->assertNotContains($internal->type, SubmissionEvent::AUTHOR_VISIBLE);
    }

    public function test_transition_refusee_depuis_l_interface(): void
    {
        $admin = $this->user('admin');
        $s = $this->submission('received');
        $this->actingAs($admin)->post(route('admin.submissions.decide', $s), ['decision' => 'accept', 'message' => 'Bravo'])
            ->assertSessionHasErrors('stage');
        $this->assertSame('received', $s->fresh()->stage);

        $closed = $this->submission('rejected');
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $closed))->assertSessionHasErrors('stage');
        $this->assertSame('rejected', $closed->fresh()->stage);
    }

    // --- Droits -----------------------------------------------------------------------------

    public function test_droits_routes_redaction(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'accepted');
        $other = $this->user('author');

        $calls = [
            ['get', route('admin.submissions.show', $s), []],
            ['post', route('admin.submissions.start-review', $s), []],
            ['post', route('admin.submissions.reviewers.assign', $s), []],
            ['post', route('admin.submissions.reviewers.invite', $s), []],
            ['post', route('admin.submissions.reviewers.remind', $a), []],
            ['post', route('admin.submissions.reviewers.due', $a), []],
            ['post', route('admin.submissions.reviewers.messages', $a), []],
            ['post', route('admin.submissions.messages', $s), []],
            ['post', route('admin.submissions.withdraw', $s), []],
            ['post', route('admin.submissions.prepare-article', $s), []],
            ['post', route('admin.submissions.decide', $s), []],
            ['post', route('admin.submissions.reviewers.remove', $a), []],
        ];
        foreach ($calls as [$method, $url, $data]) {
            $this->guest();
            $this->{$method}($url, $data)->assertRedirect(route('login'));
            foreach (['author' => $this->author, 'other' => $other, 'reviewer' => $a->reviewer] as $who => $user) {
                $this->actingAs($user)->{$method}($url, $data)->assertForbidden("$who sur $url");
            }
            // admin|manager passent le contrôle d'accès (jamais 403) ; la décision est réservée à admin.
            $mgr = $this->actingAs($this->user('manager'))->{$method}($url, $data);
            if (str_contains($url, '/decision')) {
                $mgr->assertForbidden();
            } else {
                $this->assertNotSame(403, $mgr->getStatusCode(), $url);
            }
            $this->assertNotSame(403, $this->actingAs($this->user('admin'))->{$method}($url, $data)->getStatusCode(), $url);
        }
    }

    public function test_droits_routes_evaluateur_et_auteur(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'accepted');
        $f = $s->files()->first();
        $routes = [
            ['get', route('espace.reviews.index')],
            ['get', route('espace.reviews.show', $a)],
            ['post', route('espace.reviews.respond', $a)],
            ['post', route('espace.reviews.save', $a)],
            ['get', route('espace.reviews.manuscript', [$a, $f])],
            ['post', route('espace.reviews.messages', $a)],
        ];
        $intruder = $this->user('reviewer');
        foreach ($routes as [$method, $url]) {
            $this->guest();
            $this->{$method}($url)->assertRedirect(route('login'));
            $this->actingAs($this->author)->{$method}($url)->assertForbidden();
            $this->actingAs($this->user('manager'))->{$method}($url)->assertForbidden();
            if ($url !== route('espace.reviews.index')) {
                $this->actingAs($intruder)->{$method}($url)->assertForbidden();
            }
        }

        $rev = $this->submission('revisions');
        $stranger = $this->user('author');
        foreach ([['get', route('espace.submissions.revise', $rev)], ['post', route('espace.submissions.revise.store', $rev)], ['post', route('espace.submissions.messages', $rev)]] as [$method, $url]) {
            $this->guest();
            $this->{$method}($url)->assertRedirect(route('login'));
            $this->actingAs($stranger)->{$method}($url)->assertForbidden();
            $this->actingAs($a->reviewer)->{$method}($url)->assertForbidden();
            $this->actingAs($this->user('manager'))->{$method}($url)->assertForbidden();
        }
    }

    public function test_drapeau_coupe_donne_404(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'accepted');
        config(['tinga.design_v2' => false]);
        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.submissions.show', $s))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.submissions.decide', $s), [])->assertNotFound();
        $this->actingAs($a->reviewer)->get(route('espace.reviews.index'))->assertNotFound();
        $this->actingAs($a->reviewer)->get(route('espace.reviews.show', $a))->assertNotFound();
        $this->actingAs($this->author)->get(route('espace.submissions.revise', $s))->assertNotFound();
    }

    // --- Double aveugle ---------------------------------------------------------------------

    private function assertNoAuthorIdentity(string $html): void
    {
        foreach (['Kossi', 'Dupontaine', 'kossi.secret@auteur.test', 'Universite Cachee', '0000-0002-1825-0097', 'Yawa Coauteure', 'coauteure@secret.test', 'Institut Secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $html, "identité d'auteur divulguée : $secret");
        }
    }

    public function test_double_aveugle_evaluateur_ne_voit_pas_l_auteur(): void
    {
        $s = $this->submission('in_review');
        $title = $this->file($s, 'title_page', 1, 'Page-titre-Dupontaine.pdf');
        $supp = $this->file($s, 'supplementary', 1, 'annexe-Dupontaine.pdf');
        $letter = $this->file($s, 'letter', 1, 'lettre-Dupontaine.pdf');
        $manuscript = $s->files()->where('type', 'manuscript')->first();
        $a = $this->assignment($s, null, 'invited');
        $this->actingAs($a->reviewer);

        // Invitation en attente : pas de manuscrit.
        $html = $this->get(route('espace.reviews.show', $a))->assertOk()->getContent();
        $this->assertNoAuthorIdentity($html);
        $this->assertStringNotContainsString('espace/soumissions/fichiers', $html);
        $this->get(route('espace.reviews.manuscript', [$a, $manuscript]))->assertForbidden();

        $this->post(route('espace.reviews.respond', $a), ['answer' => 'accept'])->assertRedirect();
        $this->assertSame('accepted', $a->fresh()->status);

        $html = $this->get(route('espace.reviews.show', $a))->assertOk()->getContent();
        $this->assertNoAuthorIdentity($html);
        $this->assertStringNotContainsString('Dupontaine_article', $html); // nom d'origine du fichier
        $this->assertStringContainsString(route('espace.reviews.manuscript', [$a, $manuscript]), $html);
        foreach ([$title, $supp, $letter] as $f) {
            $this->assertStringNotContainsString(route('espace.reviews.manuscript', [$a, $f]), $html);
        }
        $this->assertNoAuthorIdentity($this->get(route('espace.reviews.index'))->assertOk()->getContent());
        $this->assertNoAuthorIdentity($this->get(route('espace.dashboard'))->assertOk()->getContent());

        // Téléchargements : manuscrit anonymisé seulement, sous un nom neutre.
        $dl = $this->get(route('espace.reviews.manuscript', [$a, $manuscript]))->assertOk();
        $this->assertStringNotContainsString('Dupontaine', $dl->headers->get('content-disposition'));
        $this->assertStringContainsString($s->matricule.'-v1', $dl->headers->get('content-disposition'));
        foreach ([$title, $supp, $letter] as $f) {
            $this->get(route('espace.reviews.manuscript', [$a, $f]))->assertNotFound();
            $this->get(route('espace.submissions.files.download', $f))->assertForbidden();
        }
        $this->get(route('espace.submissions.files.download', $manuscript))->assertForbidden();
        $this->get(route('espace.submissions.show', $s))->assertForbidden();
        $this->get(route('admin.submissions.show', $s))->assertForbidden();

        // Fil rédaction <-> évaluateur : n'expose pas l'identité de l'auteur.
        $staff = $this->user('admin', ['firstname' => 'Chef', 'lastname' => 'Redacteur']);
        $this->actingAs($staff)->post(route('admin.submissions.reviewers.messages', $a), ['text' => 'Merci de répondre vite.'])->assertRedirect();
        $html = $this->actingAs($a->reviewer)->get(route('espace.reviews.show', $a))->getContent();
        $this->assertStringContainsString('Merci de répondre vite.', $html);
        $this->assertNoAuthorIdentity($html);
    }

    public function test_courriel_d_invitation_evaluateur_sans_identite_d_auteur(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $s = $this->submission('in_review');
        $rev = $this->user('reviewer');
        $this->actingAs($admin)->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $rev->id])->assertRedirect();

        Mail::assertSent(ReviewerInvitation::class, function (ReviewerInvitation $m) use ($rev, $s) {
            $body = $m->render();

            return $m->hasTo($rev->email) && str_contains($body, $s->matricule) && str_contains($body, route('espace.reviews.show', $m->assignment))
                && ! str_contains($body, 'Dupontaine') && ! str_contains($body, 'kossi.secret');
        });
    }

    public function test_double_aveugle_auteur_ne_voit_pas_les_evaluateurs(): void
    {
        $s = $this->submission('revisions', ['decided_at' => now(), 'decision' => 'revisions']);
        $r1 = $this->user('reviewer', ['firstname' => 'Zanzibar', 'lastname' => 'Evaluateurun', 'email' => 'eval1@secret.test']);
        $r2 = $this->user('reviewer', ['firstname' => 'Quentin', 'lastname' => 'Evaluateurdeux', 'email' => 'eval2@secret.test']);
        foreach ([[$r1, 'Commentaire public un', 'SECRET-CONFIDENTIEL-1'], [$r2, 'Commentaire public deux', 'SECRET-CONFIDENTIEL-2']] as [$r, $pub, $conf]) {
            $a = $this->assignment($s, $r, 'done');
            Review::create(['assignment_id' => $a->id, 'verdict' => 'minor_revisions', 'score' => 15, 'grid' => $this->grid(),
                'comment_author' => $pub, 'comment_confidential' => $conf, 'submitted_at' => now()]);
        }
        SubmissionWorkflow::log($s, 'reviewer_assigned', 'Évaluateur invité : Zanzibar Evaluateurun.', null);

        $html = $this->actingAs($this->author)->get(route('espace.submissions.show', $s))->assertOk()->getContent();
        $this->assertStringContainsString('Évaluateur 1', $html);
        $this->assertStringContainsString('Évaluateur 2', $html);
        $this->assertStringContainsString('Commentaire public un', $html);
        foreach (['Zanzibar', 'Evaluateurun', 'Quentin', 'Evaluateurdeux', 'eval1@secret.test', 'eval2@secret.test', 'SECRET-CONFIDENTIEL', 'Évaluateur invité'] as $secret) {
            $this->assertStringNotContainsString($secret, $html, $secret);
        }
        $this->assertStringNotContainsString('15/20', $html);
    }

    public function test_avis_masques_a_l_auteur_avant_la_decision(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'done');
        Review::create(['assignment_id' => $a->id, 'verdict' => 'favorable', 'score' => 18, 'grid' => $this->grid(), 'comment_author' => 'Avis prématuré', 'submitted_at' => now()]);
        $this->actingAs($this->author)->get(route('espace.submissions.show', $s))->assertOk()->assertDontSee('Avis prématuré');
    }

    // --- Évaluateur : invitation, rapport ---------------------------------------------------

    public function test_evaluateur_decline_avec_motif(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s);
        $this->actingAs($a->reviewer);
        $this->post(route('espace.reviews.respond', $a), ['answer' => 'decline'])->assertSessionHasErrors('reason');
        $this->post(route('espace.reviews.respond', $a), ['answer' => 'decline', 'reason' => 'Conflit de calendrier'])->assertRedirect();
        $this->assertSame('declined', $a->fresh()->status);
        $this->assertSame('Conflit de calendrier', SubmissionEvent::where('type', 'reviewer_responded')->first()->data['reason']);
        // Une fois décliné : plus de manuscrit, plus de réponse.
        $this->get(route('espace.reviews.manuscript', [$a, $s->files()->first()]))->assertForbidden();
        $this->post(route('espace.reviews.respond', $a), ['answer' => 'accept'])->assertSessionHasErrors('answer');
    }

    public function test_rapport_brouillon_puis_envoi_definitif(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'accepted');
        $this->actingAs($a->reviewer);

        $this->post(route('espace.reviews.save', $a), ['action' => 'draft', 'verdict' => 'favorable', 'comment_author' => 'Brouillon'])->assertRedirect();
        $this->assertNull($a->fresh()->review->submitted_at);
        $this->assertSame('accepted', $a->fresh()->status);

        // Envoi incomplet refusé.
        $this->post(route('espace.reviews.save', $a), ['action' => 'submit', 'verdict' => 'favorable'])->assertSessionHasErrors(['comment_author', 'grid']);
        $this->post(route('espace.reviews.save', $a), ['action' => 'submit', 'verdict' => 'favorable', 'comment_author' => 'x', 'grid' => $this->grid(9)])->assertSessionHasErrors();

        $this->post(route('espace.reviews.save', $a), [
            'action' => 'submit', 'verdict' => 'minor_revisions', 'grid' => $this->grid(4),
            'comment_author' => 'Pour <b>l\'auteur</b>', 'comment_confidential' => 'Pour la rédaction',
        ])->assertRedirect();
        $a = $a->fresh();
        $this->assertSame('done', $a->status);
        $this->assertSame(16, $a->review->score);
        $this->assertNotNull($a->review->submitted_at);
        $this->assertSame(1, Review::count());

        // Définitif : plus de modification.
        $this->post(route('espace.reviews.save', $a), ['action' => 'submit', 'verdict' => 'favorable', 'grid' => $this->grid(1), 'comment_author' => 'autre'])->assertSessionHasErrors('review');
        $this->assertSame('Pour <b>l\'auteur</b>', $a->fresh()->review->comment_author);
        $this->assertTrue(SubmissionEvent::where('type', 'review_submitted')->exists());
    }

    public function test_rapport_impossible_si_dossier_n_est_plus_en_evaluation_ou_invitation_non_acceptee(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'invited');
        $this->actingAs($a->reviewer)->post(route('espace.reviews.save', $a), ['action' => 'draft', 'verdict' => 'favorable'])->assertSessionHasErrors('review');

        $a->update(['status' => 'accepted']);
        $s->update(['stage' => 'rejected']);
        $this->post(route('espace.reviews.save', $a), ['action' => 'draft', 'verdict' => 'favorable'])->assertSessionHasErrors('review');
        $this->assertSame(0, Review::count());
    }

    public function test_tableau_de_bord_evaluateur(): void
    {
        $rev = $this->user('reviewer');
        $s1 = $this->submission('in_review', ['title' => 'Dossier invité']);
        $s2 = $this->submission('in_review', ['title' => 'Dossier à rendre']);
        $this->assignment($s1, $rev, 'invited', ['due_at' => '2027-01-20']);
        $this->assignment($s2, $rev, 'accepted', ['due_at' => '2027-02-03']);
        $this->actingAs($rev)->get(route('espace.dashboard'))->assertOk()
            ->assertSee('Invitations en attente')->assertSee('Dossier invité')->assertSee('Dossier à rendre')
            ->assertSee('3 février 2027')->assertSee(route('espace.reviews.index'), false);
        $this->get(route('espace.reviews.index'))->assertOk()->assertSee('Dossier invité')->assertSee('Dossier à rendre');
    }

    // --- Rédaction : évaluateurs ------------------------------------------------------------

    public function test_assignation_choix_parmi_evaluateurs_actifs_avec_charge(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $s = $this->submission('in_review');
        $busy = $this->user('reviewer', ['firstname' => 'Charge', 'lastname' => 'Elevee']);
        $this->assignment($this->submission('in_review'), $busy, 'accepted');
        $this->assignment($this->submission('in_review'), $busy, 'invited');
        $suspended = $this->user('reviewer', ['firstname' => 'Compte', 'lastname' => 'Suspendu', 'status' => 'suspended']);
        $invitedOnly = $this->user('reviewer', ['firstname' => 'Pas', 'lastname' => 'Active', 'status' => 'invited']);
        $notReviewer = $this->user('author', ['firstname' => 'Simple', 'lastname' => 'Auteurice']);

        $html = $this->actingAs($admin)->get(route('admin.submissions.show', $s))->assertOk()->getContent();
        $this->assertStringContainsString('Charge Elevee (2 en cours)', $html);
        foreach (['Suspendu', 'Pas Active', 'Auteurice'] as $absent) {
            $this->assertStringNotContainsString("$absent</option>", $html);
            $this->assertStringNotContainsString($absent.' (', $html);
        }

        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $suspended->id])->assertSessionHasErrors('reviewer_id');
        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $notReviewer->id])->assertSessionHasErrors('reviewer_id');
        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $busy->id, 'due_at' => now()->subDay()->toDateString()])->assertSessionHasErrors('due_at');
        $this->assertSame(0, $s->assignments()->count());

        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $busy->id, 'due_at' => now()->addDays(10)->toDateString()])->assertRedirect();
        $a = $s->assignments()->first();
        $this->assertSame('invited', $a->status);
        $this->assertSame(now()->addDays(10)->toDateString(), $a->due_at->toDateString());
        $this->assertTrue(SubmissionEvent::where('type', 'reviewer_assigned')->exists());
        // Déjà assigné.
        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $busy->id])->assertSessionHasErrors('reviewer_id');
        Mail::assertSent(ReviewerInvitation::class, 1);
    }

    public function test_assignation_exige_l_etape_evaluation_et_exclut_l_auteur(): void
    {
        $admin = $this->user('admin');
        $rev = $this->user('reviewer');
        $received = $this->submission('received');
        $this->actingAs($admin)->post(route('admin.submissions.reviewers.assign', $received), ['reviewer_id' => $rev->id])->assertSessionHasErrors('stage');
        $this->assertSame(0, ReviewAssignment::count());

        $s = $this->submission('in_review');
        $this->author->assignRole('reviewer');
        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $this->author->id])->assertSessionHasErrors('reviewer_id');
        $this->post(route('admin.submissions.reviewers.invite', $s), ['firstname' => 'A', 'lastname' => 'B', 'email' => 'COAUTEURE@secret.test'])->assertSessionHasErrors('email');
        $this->assertSame(0, ReviewAssignment::count());
    }

    public function test_invitation_d_un_nouvel_evaluateur_via_le_mecanisme_du_lot_e(): void
    {
        Mail::fake();
        $manager = $this->user('manager');
        $s = $this->submission('in_review');
        $this->actingAs($manager)->post(route('admin.submissions.reviewers.invite', $s), [
            'firstname' => 'Nouvel', 'lastname' => 'Evaluateur', 'email' => 'Nouveau@Rev.test', 'due_at' => now()->addDays(15)->toDateString(),
        ])->assertRedirect();

        $u = User::where('email', 'nouveau@rev.test')->firstOrFail();
        $this->assertSame('invited', $u->status);
        $this->assertTrue($u->hasRole('reviewer'));
        $this->assertFalse($u->hasAnyRole(['admin', 'manager', 'author']));
        $this->assertSame('invited', $s->assignments()->where('reviewer_id', $u->id)->first()->status);
        Mail::assertSent(AccountInvitation::class, fn ($m) => $m->hasTo('nouveau@rev.test') && str_contains($m->url, 'invitation'));

        // Un compte existant (non invité) n'est pas modifié.
        $this->post(route('admin.submissions.reviewers.invite', $s), ['firstname' => 'X', 'lastname' => 'Y', 'email' => $this->author->email])->assertSessionHasErrors('email');
    }

    public function test_relance_echeance_et_retrait_d_un_evaluateur(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'invited');
        $b = $this->assignment($s, null, 'done');
        Review::create(['assignment_id' => $b->id, 'verdict' => 'favorable', 'score' => 16, 'grid' => $this->grid(), 'comment_author' => 'ok', 'submitted_at' => now()]);
        $this->actingAs($admin);

        $this->post(route('admin.submissions.reviewers.remind', $a))->assertRedirect();
        $this->assertSame('reminded', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->reminded_at);
        Mail::assertSent(ReviewerInvitation::class, fn ($m) => $m->reminder && $m->hasTo($a->reviewer->email));
        $this->post(route('admin.submissions.reviewers.remind', $b))->assertSessionHasErrors('assignment');

        $this->post(route('admin.submissions.reviewers.due', $a), ['due_at' => now()->addDays(40)->toDateString()])->assertRedirect();
        $this->assertSame(now()->addDays(40)->toDateString(), $a->fresh()->due_at->toDateString());
        $this->post(route('admin.submissions.reviewers.due', $a), ['due_at' => now()->subDay()->toDateString()])->assertSessionHasErrors('due_at');
        $this->post(route('admin.submissions.reviewers.due', $b), ['due_at' => now()->addDays(3)->toDateString()])->assertSessionHasErrors('assignment');

        // Rapport rendu : pas de retrait ; sinon retrait, et brouillon supprimé.
        $this->post(route('admin.submissions.reviewers.remove', $b))->assertSessionHasErrors('assignment');
        $this->assertNotNull(ReviewAssignment::find($b->id));
        Review::create(['assignment_id' => $a->id, 'verdict' => 'favorable', 'comment_author' => 'brouillon']);
        $this->post(route('admin.submissions.reviewers.remove', $a))->assertRedirect();
        $this->assertNull(ReviewAssignment::find($a->id));
        $this->assertSame(1, Review::count());
        $this->assertTrue(SubmissionEvent::where('type', 'reviewer_removed')->exists());
    }

    public function test_fiche_redaction_complete(): void
    {
        $admin = $this->user('admin');
        $s = $this->submission('in_review', ['abstract' => 'Résumé complet du dossier']);
        $this->file($s, 'title_page', 1, 'titre.pdf');
        $a = $this->assignment($s, $this->user('reviewer', ['firstname' => 'Rapporteur', 'lastname' => 'Visible']), 'done');
        Review::create(['assignment_id' => $a->id, 'verdict' => 'favorable', 'score' => 18, 'grid' => $this->grid(), 'comment_author' => 'Pour auteur', 'comment_confidential' => 'Confidentiel visible rédaction', 'submitted_at' => now()]);
        SubmissionWorkflow::log($s, 'reviewer_assigned', 'Journal interne X', $admin);

        foreach (['admin', 'manager'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.submissions.show', $s))->assertOk()
                ->assertSee($s->matricule)->assertSee('kossi.secret@auteur.test')->assertSee('Yawa Coauteure')
                ->assertSee('Résumé complet du dossier')->assertSee('Rapporteur Visible')->assertSee('Confidentiel visible rédaction')
                ->assertSee('Journal interne X')->assertSee('titre.pdf')->assertSee('Dupontaine_article.docx')
                ->assertSee(route('admin.submissions.messages', $s), false);
        }
        $this->actingAs($this->user('admin'))->get(route('admin.submissions.show', $s))->assertSee(route('admin.submissions.decide', $s), false);
        $this->actingAs($this->user('manager'))->get(route('admin.submissions.show', $s))->assertDontSee(route('admin.submissions.decide', $s), false);
        $draft = $this->submission('draft');
        $this->actingAs($admin)->get(route('admin.submissions.show', $draft))->assertNotFound();
    }

    // --- Décisions, cycle complet, refus, retrait -------------------------------------------

    public function test_cycle_complet_recue_evaluation_revisions_version_2_acceptation(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $s = $this->submission('received');
        $r1 = $this->user('reviewer');
        $r2 = $this->user('reviewer');

        // Reçue -> évaluation, deux évaluateurs.
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $s))->assertRedirect();
        $this->assertSame('in_review', $s->fresh()->stage);
        foreach ([$r1, $r2] as $r) {
            $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $r->id])->assertRedirect();
        }
        foreach ([[$r1, 'favorable'], [$r2, 'minor_revisions']] as [$r, $verdict]) {
            $a = $s->assignments()->where('reviewer_id', $r->id)->first();
            $this->actingAs($r)->post(route('espace.reviews.respond', $a), ['answer' => 'accept'])->assertRedirect();
            $this->post(route('espace.reviews.save', $a), ['action' => 'submit', 'verdict' => $verdict, 'grid' => $this->grid(), 'comment_author' => 'Avis de '.$verdict, 'comment_confidential' => 'conf'])->assertRedirect();
            $this->assertSame('done', $a->fresh()->status);
        }

        // Décision : révisions mineures (message à l'auteur).
        $this->actingAs($admin)->post(route('admin.submissions.decide', $s), ['decision' => 'revisions', 'message' => 'Merci de préciser la méthode.'])->assertSessionHasErrors('level');
        $this->post(route('admin.submissions.decide', $s), ['decision' => 'revisions', 'level' => 'minor', 'due_at' => now()->addDays(20)->toDateString(), 'message' => 'Merci de préciser la méthode.'])->assertRedirect();
        $s->refresh();
        $this->assertSame('revisions', $s->stage);
        $this->assertSame('revisions', $s->decision);
        $this->assertSame(now()->addDays(20)->toDateString(), $s->revision_due_at->toDateString());
        Mail::assertSent(SubmissionDecisionNotice::class, fn ($m) => $m->hasTo($this->author->email) && str_contains($m->render(), 'Merci de préciser la méthode.') && str_contains($m->render(), 'Révisions demandées'));

        // Côté auteur : bandeau, avis anonymes, dépôt de la version 2.
        $this->actingAs($this->author);
        $this->get(route('espace.submissions.index'))->assertSee('Action attendue');
        $this->get(route('espace.submissions.show', $s))->assertOk()->assertSee('Déposer la version révisée')->assertSee('Merci de préciser la méthode.')
            ->assertSee('Évaluateur 1')->assertSee('Avis de favorable');
        $this->get(route('espace.submissions.revise', $s))->assertOk()->assertSee('Version 2');
        $this->post(route('espace.submissions.revise.store', $s), ['title' => ''])->assertSessionHasErrors(['title', 'response_text', 'manuscript']);

        $this->post(route('espace.submissions.revise.store', $s), [
            'title' => 'Les langues du Togo (révisé)', 'title_en' => 'Languages of Togo (revised)', 'abstract' => 'Résumé 2', 'abstract_en' => 'Abstract 2',
            'keywords' => 'a, b', 'keywords_en' => 'c, d', 'discipline_id' => $this->discipline->id,
            'response_text' => 'Voici nos réponses.',
            'manuscript' => UploadedFile::fake()->create('v2.docx', 100), 'letter' => UploadedFile::fake()->create('reponse.pdf', 20),
        ])->assertRedirect(route('espace.submissions.show', $s));
        $s->refresh();
        $this->assertSame('in_review', $s->stage);
        $this->assertSame('Les langues du Togo (révisé)', $s->title);
        $this->assertNull($s->revision_due_at);
        $this->assertSame([1, 2], $s->files()->where('type', 'manuscript')->orWhere('type', 'revision')->orderBy('version')->pluck('version')->all());
        $this->assertSame(1, $s->files()->where('type', 'manuscript')->count()); // v1 conservée
        $this->assertSame(2, $s->files()->where('type', 'revision')->first()->version);
        $this->assertSame(2, $s->files()->where('type', 'letter')->first()->version);
        $evt = SubmissionEvent::where('type', 'revisions_submitted')->firstOrFail();
        $this->assertSame('Voici nos réponses.', $evt->data['response_text']);

        // Plus de dépôt hors étape « révisions ».
        $this->get(route('espace.submissions.revise', $s))->assertRedirect(route('espace.submissions.show', $s));

        // Acceptation.
        $this->actingAs($admin)->post(route('admin.submissions.decide', $s), ['decision' => 'accept', 'message' => 'Félicitations, article accepté.'])->assertRedirect();
        $s->refresh();
        $this->assertSame('accepted', $s->stage);
        $this->assertNotNull($s->decided_at);
        $this->assertNull($s->revision_due_at);
        Mail::assertSent(SubmissionDecisionNotice::class, 2);
        $this->actingAs($this->author)->get(route('espace.submissions.show', $s))->assertSee('Félicitations, article accepté.');

        // Le dernier manuscrit anonymisé reste accessible aux évaluateurs ayant rendu leur rapport.
        $a = $s->assignments()->where('reviewer_id', $r1->id)->first();
        $this->actingAs($r1)->get(route('espace.reviews.manuscript', [$a, $s->files()->where('type', 'revision')->first()]))->assertOk();
    }

    public function test_refus_avec_message_et_dossier_clos(): void
    {
        Mail::fake();
        $s = $this->submission('in_review');
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.submissions.decide', $s), ['decision' => 'reject'])->assertSessionHasErrors('message');
        $this->post(route('admin.submissions.decide', $s), ['decision' => 'reject', 'message' => 'Hors périmètre de la revue.'])->assertRedirect();
        $this->assertSame('rejected', $s->fresh()->stage);
        $this->assertSame('reject', $s->fresh()->decision);
        Mail::assertSent(SubmissionDecisionNotice::class, fn ($m) => str_contains($m->render(), 'Refusée'));
        // Dossier clos : plus aucune décision ni évaluation.
        $this->post(route('admin.submissions.decide', $s), ['decision' => 'accept', 'message' => 'x'])->assertSessionHasErrors('stage');
        $this->assertSame('rejected', $s->fresh()->stage);
        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $this->user('reviewer')->id])->assertSessionHasErrors('stage');
        $this->assertTrue(SubmissionEvent::where('type', 'decision')->exists());
    }

    public function test_refus_direct_depuis_recue(): void
    {
        Mail::fake();
        $s = $this->submission('received');
        $this->actingAs($this->user('admin'))->post(route('admin.submissions.decide', $s), ['decision' => 'reject', 'message' => 'Hors sujet.'])->assertRedirect();
        $this->assertSame('rejected', $s->fresh()->stage);
    }

    public function test_retrait_par_la_redaction_et_decision_refusee_au_manager(): void
    {
        $s = $this->submission('in_review');
        $this->actingAs($this->user('manager'))->post(route('admin.submissions.decide', $s), ['decision' => 'reject', 'message' => 'x'])->assertForbidden();
        $this->assertSame('in_review', $s->fresh()->stage);

        $this->post(route('admin.submissions.withdraw', $s), ['reason' => 'Demande de l\'auteur'])->assertRedirect();
        $s->refresh();
        $this->assertSame('withdrawn', $s->stage);
        $e = SubmissionEvent::where('type', 'withdrawn')->firstOrFail();
        $this->assertContains($e->type, SubmissionEvent::AUTHOR_VISIBLE);
        $this->post(route('admin.submissions.withdraw', $s))->assertSessionHasErrors('stage');

        // Évaluateur : plus de manuscrit sur un dossier retiré.
        $a = $this->assignment($s, null, 'accepted');
        $this->actingAs($a->reviewer)->get(route('espace.reviews.manuscript', [$a, $s->files()->first()]))->assertForbidden();
    }

    public function test_evenements_visibles_ou_internes_selon_l_action(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $s = $this->submission('received');
        $rev = $this->user('reviewer');
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $s));
        $this->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $rev->id]);
        $this->post(route('admin.submissions.decide', $s), ['decision' => 'reject', 'message' => 'Non.']);

        $types = SubmissionEvent::pluck('type')->all();
        $this->assertContains('stage_changed', $types);
        $this->assertContains('reviewer_assigned', $types);
        $this->assertContains('decision', $types);

        $html = $this->actingAs($this->author)->get(route('espace.submissions.show', $s))->getContent();
        $this->assertStringContainsString('Dossier passé en évaluation.', $html);
        $this->assertStringNotContainsString('Évaluateur invité', $html);
        $this->assertStringNotContainsString($rev->lastname, $html);
    }

    // --- Messages ---------------------------------------------------------------------------

    public function test_messages_deux_fils_separes_et_echappement(): void
    {
        $admin = $this->user('admin', ['firstname' => 'Chef', 'lastname' => 'Rédac']);
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'accepted');

        // Auteur -> rédaction (HTML échappé).
        $this->actingAs($this->author)->post(route('espace.submissions.messages', $s), ['text' => 'Bonjour <script>alert(1)</script> <b>gras</b>'])->assertRedirect();
        $this->post(route('espace.submissions.messages', $s), ['text' => ''])->assertSessionHasErrors('text');
        // Rédaction -> auteur ; rédaction -> évaluateur ; évaluateur -> rédaction.
        $this->actingAs($admin)->post(route('admin.submissions.messages', $s), ['text' => 'MESSAGE-POUR-AUTEUR'])->assertRedirect();
        $this->post(route('admin.submissions.reviewers.messages', $a), ['text' => 'MESSAGE-POUR-EVALUATEUR'])->assertRedirect();
        $this->actingAs($a->reviewer)->post(route('espace.reviews.messages', $a), ['text' => 'REPONSE-EVALUATEUR <i>x</i>'])->assertRedirect();

        $this->assertSame(2, SubmissionMessage::where('thread', 'author')->count());
        $this->assertSame(2, SubmissionMessage::where('thread', 'reviewer')->count());

        // Vue auteur : fil auteur seulement, texte échappé, rédaction anonymisée.
        $html = $this->actingAs($this->author)->get(route('espace.submissions.show', $s))->getContent();
        $this->assertStringContainsString('MESSAGE-POUR-AUTEUR', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &lt;b&gt;gras&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('MESSAGE-POUR-EVALUATEUR', $html);
        $this->assertStringNotContainsString('REPONSE-EVALUATEUR', $html);
        $this->assertStringNotContainsString('Chef Rédac', $html);

        // Vue évaluateur : fil évaluateur seulement.
        $html = $this->actingAs($a->reviewer)->get(route('espace.reviews.show', $a))->getContent();
        $this->assertStringContainsString('MESSAGE-POUR-EVALUATEUR', $html);
        $this->assertStringContainsString('REPONSE-EVALUATEUR &lt;i&gt;x&lt;/i&gt;', $html);
        $this->assertStringNotContainsString('MESSAGE-POUR-AUTEUR', $html);
        $this->assertStringNotContainsString('alert(1)', $html);

        // Vue rédaction : les deux fils, échappés.
        $html = $this->actingAs($admin)->get(route('admin.submissions.show', $s))->getContent();
        foreach (['MESSAGE-POUR-AUTEUR', 'MESSAGE-POUR-EVALUATEUR', 'REPONSE-EVALUATEUR &lt;i&gt;x&lt;/i&gt;', '&lt;script&gt;'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    public function test_fil_evaluateur_reste_cache_apres_retrait_de_l_evaluateur(): void
    {
        $s = $this->submission('in_review');
        $a = $this->assignment($s, null, 'invited');
        SubmissionMessage::create(['submission_id' => $s->id, 'thread' => 'reviewer', 'assignment_id' => $a->id, 'user_id' => $a->reviewer_id, 'text' => 'ECHANGE-PRIVE-EVALUATEUR']);
        $this->actingAs($this->user('admin'))->post(route('admin.submissions.reviewers.remove', $a))->assertRedirect();
        $this->assertNull(SubmissionMessage::first()->assignment_id);
        $this->actingAs($this->author)->get(route('espace.submissions.show', $s))->assertDontSee('ECHANGE-PRIVE-EVALUATEUR');
    }

    public function test_message_auteur_impossible_sur_brouillon(): void
    {
        $d = $this->submission('draft');
        $this->actingAs($this->author)->post(route('espace.submissions.messages', $d), ['text' => 'x'])->assertNotFound();
    }

    // --- Tableau de bord rédaction ----------------------------------------------------------

    public function test_tableau_de_bord_redaction_retards(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00');
        $this->submission('received', ['title' => 'Retard A', 'stage_changed_at' => now()->subDays(45)]);
        $this->submission('in_review', ['title' => 'Dans les temps', 'stage_changed_at' => now()->subDays(5)]);
        $late = $this->submission('in_review', ['title' => 'Retard évaluation', 'stage_changed_at' => now()->subDays(31)]);
        $this->submission('rejected', ['title' => 'Refusée ancienne', 'stage_changed_at' => now()->subDays(200)]);
        $this->assignment($late, $this->user('reviewer', ['firstname' => 'Lent', 'lastname' => 'Rapporteur']), 'accepted', ['due_at' => '2026-12-10']);
        $this->assignment($this->submission('in_review'), null, 'accepted', ['due_at' => '2026-12-16']); // aujourd'hui : pas en retard

        $this->actingAs($this->user('manager'))->get(route('espace.dashboard'))->assertOk()
            ->assertSee('Retard A')->assertSee('Retard évaluation')->assertDontSee('Dans les temps')->assertDontSee('Refusée ancienne')
            ->assertSee('Évaluations en retard')->assertSee('Lent Rapporteur')
            ->assertSee('Dernières activités')->assertSee('Circuit par étape');

        $html = $this->actingAs($this->user('admin'))->get(route('espace.dashboard'))->getContent();
        $this->assertSame(1, substr_count($html, 'Lent Rapporteur'));
        // Compteurs : 2 en retard.
        $this->assertMatchesRegularExpression('#<b>2</b><span>En retard</span>#', $html);
        $this->assertMatchesRegularExpression('#<b>1</b><span>Évaluations en retard</span>#', $html);

        // Le seuil suit la configuration.
        config(['tinga.workflow.stage_days' => 60]);
        $html = $this->get(route('espace.dashboard'))->getContent();
        $this->assertMatchesRegularExpression('#<b>0</b><span>En retard</span>#', $html);

        // Pas de tableau de bord rédaction pour un auteur.
        $this->actingAs($this->author)->get(route('espace.dashboard'))->assertDontSee('Circuit par étape');
    }

    public function test_circuit_liste_par_etape_avec_retards(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00');
        $this->submission('received', ['title' => 'Vieille', 'stage_changed_at' => now()->subDays(40)]);
        $this->submission('in_review', ['title' => 'Récente', 'stage_changed_at' => now()->subDays(2)]);
        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.submissions.index'))->assertOk()->assertSee('Vieille')->assertSee('Récente')->assertSee('40 j');
        $this->get(route('admin.submissions.index', ['etape' => 'in_review']))->assertSee('Récente')->assertDontSee('Vieille');
        $this->get(route('admin.submissions.index', ['retard' => 1]))->assertSee('Vieille')->assertDontSee('Récente');
    }

    // --- E-mails ----------------------------------------------------------------------------

    public function test_echec_d_envoi_n_empeche_pas_l_action(): void
    {
        $admin = $this->user('admin');
        $s = $this->submission('in_review');
        $rev = $this->user('reviewer');
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));

        $this->actingAs($admin)->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $rev->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $s->assignments()->count());

        $this->post(route('admin.submissions.decide', $s), ['decision' => 'reject', 'message' => 'Non, merci.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('rejected', $s->fresh()->stage);
    }

    public function test_courriels_du_circuit_limites_a_l_auteur_concerne(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $s = $this->submission('received');
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $s));
        $this->post(route('admin.submissions.messages', $s), ['text' => 'Bonjour']);
        // Lot H : passage en évaluation et message arrivent à l'auteur seulement (pas d'envoi à la rédaction pour ses propres actions).
        Mail::assertSent(\App\Mail\NotificationMail::class, 2);
        Mail::assertSent(\App\Mail\NotificationMail::class, fn ($m) => $m->hasTo($this->author->email));
    }

    // --- Passage en article -----------------------------------------------------------------

    public function test_preparer_la_publication_cree_un_article_brouillon(): void
    {
        $admin = $this->user('admin');
        $volume = Volume::create(['title' => 'Volume 1', 'year' => 2026, 'description' => 'v', 'journal_id' => Journal::first()->id]);
        $issue = Issue::create(['number' => 1, 'title' => 'N1', 'publication_date' => '2026-12-01', 'volume_id' => $volume->id, 'description' => 'i', 'status' => 'draft']);
        $existing = Article::create(['status' => 'PUBLISHED', 'state' => 'VALID', 'issue_id' => $issue->id, 'user_id' => $this->author->id, 'title' => 'Ancien article']);

        $s = $this->submission('in_review', ['abstract' => 'Résumé FR', 'abstract_en' => 'Abstract EN', 'keywords' => 'a, b', 'submitted_at' => '2026-10-01 09:00:00', 'language' => 'fr']);
        $this->actingAs($admin)->post(route('admin.submissions.prepare-article', $s), ['issue_id' => $issue->id])->assertSessionHasErrors('issue_id'); // pas encore acceptée
        $this->assertSame(1, Article::count());

        app(SubmissionWorkflow::class)->transition($s, 'accepted', $admin, 'Décision', 'decision', ['decision' => 'accept', 'decided_at' => '2026-11-20 10:00:00']);
        $this->post(route('admin.submissions.prepare-article', $s), [])->assertSessionHasErrors('issue_id');
        $this->post(route('admin.submissions.prepare-article', $s), ['issue_id' => $issue->id])->assertRedirect();

        $s->refresh();
        $article = Article::findOrFail($s->article_id);
        $this->assertSame('DRAFT', $article->status);
        $this->assertSame('INVALID', $article->state);
        $this->assertFalse($article->isPublished());
        $this->assertSame($issue->id, $article->issue_id);
        $this->assertSame($s->id, $article->submission_id);
        $this->assertSame('Les langues du Togo', $article->title);
        $this->assertSame('Abstract EN', $article->en_abstract);
        $this->assertSame('2026-10-01', $article->received_at->toDateString());
        $this->assertSame('2026-11-20', $article->accepted_at->toDateString());
        $this->assertSame('accepted', $s->stage); // rien n'est publié
        $this->assertSame(2, $article->articleUsers()->count()); // auteur + co-auteur
        $this->assertSame($this->author->id, $article->articleUsers()->orderBy('order')->first()->user_id);
        $co = User::where('email', 'coauteure@secret.test')->first();
        $this->assertSame('invited', $co->status);
        $this->assertFalse($co->roles()->exists());

        // Pas de doublon, article existant intact.
        $this->post(route('admin.submissions.prepare-article', $s), ['issue_id' => $issue->id])->assertSessionHasErrors('issue_id');
        $this->assertSame(2, Article::count());
        $this->assertSame('PUBLISHED', $existing->fresh()->status);
    }
}
