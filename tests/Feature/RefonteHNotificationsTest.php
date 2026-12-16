<?php

namespace Tests\Feature;

use App\Mail\NotificationMail;
use App\Mail\ReviewerInvitation;
use App\Mail\SubmissionDecisionNotice;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Support\Notifier;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Refonte H (#54) : notifications, cloche, préférences, rappels, page 419. */
class RefonteHNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $admin;
    private User $manager;
    private Discipline $discipline;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        Storage::fake('local');
        $journal = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->author = $this->user('author', ['firstname' => 'Kossi', 'lastname' => 'Dupontaine', 'institution' => 'Universite Cachee']);
        $this->admin = $this->user('admin', ['firstname' => 'Rédac', 'lastname' => 'Chef']);
        $this->manager = $this->user('manager', ['firstname' => 'Gest', 'lastname' => 'Ion']);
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
            'email' => $role.Str::random(6).'@e.test', 'password' => Str::random(16).'a7',
        ], $over));
        $u->assignRole($role);

        return $u->fresh();
    }

    private function submission(string $stage = 'received', array $over = []): Submission
    {
        return Submission::factory()->create(array_merge([
            'user_id' => $this->author->id, 'stage' => $stage,
            'matricule' => 'TINGA-2026-'.str_pad((string) (Submission::count() + 1), 4, '0', STR_PAD_LEFT),
            'discipline_id' => $this->discipline->id, 'title' => 'Les langues du Togo',
            'stage_changed_at' => now(), 'submitted_at' => now(),
        ], $over));
    }

    private function assignment(Submission $s, string $status = 'accepted', array $over = [], ?User $reviewer = null): ReviewAssignment
    {
        return ReviewAssignment::create(array_merge([
            'submission_id' => $s->id, 'reviewer_id' => ($reviewer ?? $this->user('reviewer', ['firstname' => 'Evalu', 'lastname' => 'Ateur']))->id,
            'status' => $status, 'due_at' => now()->addDays(20)->toDateString(),
        ], $over));
    }

    private function notes(User $u, ?string $type = null)
    {
        $q = DatabaseNotification::where('notifiable_id', $u->id)->where('notifiable_type', $u->getMorphClass());

        return ($type ? $q->where('type', $type) : $q)->get();
    }

    private function body(DatabaseNotification $n): string
    {
        return ($n->data['title'] ?? '').' '.($n->data['body'] ?? '').' '.($n->data['url'] ?? '');
    }

    // --- Événements -----------------------------------------------------------------------

    public function test_soumission_recue_notifie_l_auteur_et_la_redaction_sans_doubler_les_courriels(): void
    {
        Mail::fake();
        $s = $this->submission('draft', ['matricule' => null, 'submitted_at' => null]);
        app(\App\Support\SubmissionSubmitter::class)->submit($s, $this->author);

        $this->assertCount(1, $this->notes($this->author, 'submission_received'));
        $this->assertCount(1, $this->notes($this->admin, 'submission_received'));
        $this->assertCount(1, $this->notes($this->manager, 'submission_received'));
        $this->assertCount(0, $this->notes($this->user('reviewer'), 'submission_received'));
        // Courriels : ceux du lot F seulement (accusé de réception), pas de doublon par notification.
        Mail::assertNotSent(NotificationMail::class);
    }

    public function test_passage_en_evaluation_notifie_l_auteur_seul(): void
    {
        Mail::fake();
        $s = $this->submission('received');
        $this->actingAs($this->admin)->post(route('admin.submissions.start-review', $s))->assertRedirect();

        $this->assertCount(1, $this->notes($this->author, 'stage_changed'));
        $this->assertCount(0, $this->notes($this->admin));
        $this->assertCount(0, $this->notes($this->manager));
        $this->assertStringContainsString($s->matricule, $this->notes($this->author)->first()->data['body']);
        Mail::assertSent(NotificationMail::class, fn ($m) => $m->hasTo($this->author->email));
    }

    public function test_decision_et_revisions_notifient_l_auteur_avec_courriel_obligatoire(): void
    {
        Mail::fake();
        $s = $this->submission('in_review');
        $this->actingAs($this->admin)->post(route('admin.submissions.decide', $s), [
            'decision' => 'revisions', 'level' => 'major', 'message' => 'Merci de revoir la méthode.',
        ])->assertRedirect();

        $n = $this->notes($this->author, 'decision');
        $this->assertCount(1, $n);
        $this->assertSame('Révisions demandées', $n->first()->data['title']);
        $this->assertCount(0, $this->notes($this->manager));
        Mail::assertSent(SubmissionDecisionNotice::class, fn ($m) => $m->hasTo($this->author->email));
    }

    public function test_invitation_relance_et_double_aveugle_cote_evaluateur(): void
    {
        Mail::fake();
        $s = $this->submission('in_review', ['coauthors' => [['name' => 'Yawa Coauteure', 'email' => 'c@x.test', 'institution' => 'Institut Secret']]]);
        $reviewer = $this->user('reviewer', ['firstname' => 'Evalu', 'lastname' => 'Ateur']);
        $this->actingAs($this->admin)->post(route('admin.submissions.reviewers.assign', $s), ['reviewer_id' => $reviewer->id])->assertRedirect();
        $a = ReviewAssignment::first();
        $this->actingAs($this->admin)->post(route('admin.submissions.reviewers.remind', $a))->assertRedirect();

        $this->assertCount(1, $this->notes($reviewer, 'reviewer_invited'));
        $this->assertCount(1, $this->notes($reviewer, 'reviewer_reminded'));
        Mail::assertSent(ReviewerInvitation::class, 2);

        foreach ($this->notes($reviewer) as $n) {
            $text = $this->body($n);
            foreach (['Dupontaine', 'Kossi', 'Universite Cachee', 'Coauteure', 'Institut Secret', $this->author->email] as $secret) {
                $this->assertStringNotContainsString($secret, $text);
            }
            $this->assertStringContainsString($s->matricule, $text);
            $this->assertSame(route('espace.reviews.show', $a, false), $n->data['url']);
        }
        // Personne d'autre n'est notifié.
        $this->assertCount(0, $this->notes($this->author));
    }

    public function test_reponse_rapport_et_revision_vont_a_la_redaction_sans_fuite_vers_l_auteur(): void
    {
        Mail::fake();
        $s = $this->submission('in_review');
        $a = $this->assignment($s, 'invited');
        $reviewer = $a->reviewer;

        $this->actingAs($reviewer)->post(route('espace.reviews.respond', $a), ['answer' => 'decline', 'reason' => 'Indisponible'])->assertRedirect();
        foreach ([$this->admin, $this->manager] as $staff) {
            $n = $this->notes($staff, 'reviewer_responded');
            $this->assertCount(1, $n);
            $this->assertSame('Invitation déclinée', $n->first()->data['title']);
        }
        $this->assertCount(0, $this->notes($this->author));
        $this->assertCount(0, $this->notes($reviewer));

        $a2 = $this->assignment($s, 'accepted');
        $this->actingAs($a2->reviewer)->post(route('espace.reviews.save', $a2), [
            'action' => 'submit', 'verdict' => 'favorable', 'comment_author' => 'Bien', 'grid' => ['relevance' => 4, 'method' => 4, 'contribution' => 4, 'form' => 4],
        ])->assertRedirect();
        $this->assertCount(1, $this->notes($this->admin, 'review_submitted'));
        $this->assertCount(0, $this->notes($this->author));
        $this->assertCount(0, $this->notes($a2->reviewer));
    }

    public function test_version_revisee_deposee_notifie_la_redaction(): void
    {
        $s = $this->submission('revisions', ['revision_due_at' => now()->addDays(20)]);
        $s->files()->create(['type' => 'manuscript', 'version' => 1, 'path' => 'x', 'original_name' => 'a.docx', 'size' => 1, 'uploaded_by' => $this->author->id]);
        $this->actingAs($this->author)->post(route('espace.submissions.revise.store', $s), [
            'manuscript' => UploadedFile::fake()->create('rev.docx', 20), 'response_text' => 'Voici les changements.',
            'title' => 'Titre', 'title_en' => 'Title', 'abstract' => 'Résumé', 'abstract_en' => 'Abstract',
            'keywords' => 'a, b', 'keywords_en' => 'a, b', 'discipline_id' => $this->discipline->id,
        ])->assertSessionHasNoErrors();

        $this->assertCount(1, $this->notes($this->admin, 'revisions_submitted'));
        $this->assertCount(1, $this->notes($this->manager, 'revisions_submitted'));
        $this->assertCount(0, $this->notes($this->author));
    }

    public function test_messages_vont_au_bon_destinataire(): void
    {
        Mail::fake();
        $s = $this->submission('in_review');
        $a = $this->assignment($s, 'accepted');
        $reviewer = $a->reviewer;

        // Rédaction -> auteur : jamais à l'évaluateur.
        $this->actingAs($this->admin)->post(route('admin.submissions.messages', $s), ['text' => 'Bonjour auteur'])->assertRedirect();
        $this->assertCount(1, $this->notes($this->author, 'message_posted'));
        $this->assertCount(0, $this->notes($reviewer));
        $this->assertCount(0, $this->notes($this->admin));

        // Rédaction -> évaluateur : jamais à l'auteur, texte sans identité d'auteur.
        $this->actingAs($this->admin)->post(route('admin.submissions.reviewers.messages', $a), ['text' => 'Bonjour évaluateur'])->assertRedirect();
        $this->assertCount(1, $this->notes($reviewer, 'message_posted'));
        $this->assertCount(1, $this->notes($this->author, 'message_posted'));
        $this->assertStringNotContainsString('Dupontaine', $this->body($this->notes($reviewer)->first()));

        // Auteur -> rédaction (pas l'évaluateur) ; évaluateur -> rédaction (nom de l'évaluateur visible de la rédaction seulement).
        $this->actingAs($this->author)->post(route('espace.submissions.messages', $s), ['text' => 'Question'])->assertRedirect();
        $this->assertCount(1, $this->notes($this->manager, 'message_posted'));
        $this->actingAs($reviewer)->post(route('espace.reviews.messages', $a), ['text' => 'Précision'])->assertRedirect();
        $this->assertCount(2, $this->notes($this->manager, 'message_posted'));
        $this->assertCount(1, $this->notes($reviewer, 'message_posted'));
        $this->assertCount(1, $this->notes($this->author, 'message_posted'));
        foreach ($this->notes($this->author) as $n) {
            $this->assertStringNotContainsString('Ateur', $this->body($n));
        }
    }

    // --- Préférences ----------------------------------------------------------------------

    public function test_courriel_coupe_notification_en_base_sans_courriel_et_obligatoires_toujours_envoyes(): void
    {
        Mail::fake();
        $this->author->update(['notification_preferences' => ['suivi' => 'app', 'messages' => 'app', 'decisions' => 'app']]);

        $s = $this->submission('received');
        $this->actingAs($this->admin)->post(route('admin.submissions.start-review', $s));
        $this->assertCount(1, $this->notes($this->author, 'stage_changed'));
        Mail::assertNotSent(NotificationMail::class);

        $this->actingAs($this->admin)->post(route('admin.submissions.messages', $s), ['text' => 'Salut']);
        $this->assertCount(1, $this->notes($this->author, 'message_posted'));
        Mail::assertNotSent(NotificationMail::class);

        // Obligatoire : la décision est envoyée même avec « app » stocké.
        $this->actingAs($this->admin)->post(route('admin.submissions.decide', $s), ['decision' => 'accept', 'message' => 'Félicitations']);
        Mail::assertSent(SubmissionDecisionNotice::class, 1);
        $this->assertTrue(Notifier::emailEnabled($this->author, 'decisions'));
        $this->assertFalse(Notifier::emailEnabled($this->author, 'messages'));
    }

    public function test_enregistrement_des_preferences_ignore_les_categories_obligatoires(): void
    {
        $this->actingAs($this->author)->get(route('espace.account'))->assertOk()
            ->assertSee('Suivi de mes soumissions')->assertSee('notification obligatoire', false)->assertDontSee('Activité éditoriale');

        $this->post(route('espace.account.notifications'), ['prefs' => ['suivi' => 'app', 'decisions' => 'app', 'messages' => 'email', 'redaction' => 'app']])
            ->assertRedirect(route('espace.account'));
        $prefs = $this->author->fresh()->notification_preferences;
        $this->assertSame('app', $prefs['suivi']);
        $this->assertSame('email', $prefs['decisions']);
        $this->assertSame('email', $prefs['messages']);
        $this->assertArrayNotHasKey('redaction', $prefs); // catégorie réservée à la rédaction
        $this->get(route('espace.account'))->assertSee('checked', false);
    }

    public function test_echec_d_envoi_ne_bloque_pas_l_action(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));
        $s = $this->submission('received');
        $this->actingAs($this->admin)->post(route('admin.submissions.start-review', $s))->assertRedirect();

        $this->assertSame('in_review', $s->fresh()->stage);
        $this->assertCount(1, $this->notes($this->author, 'stage_changed')); // la notification en base subsiste
    }

    // --- Cloche et centre -----------------------------------------------------------------

    private function notify(User $u, string $title = 'Titre', string $url = '/espace'): DatabaseNotification
    {
        return Notifier::send($u, 'messages', 'message_posted', $title, 'Corps '.$title, $url, null, false);
    }

    public function test_cloche_compteur_et_liste_paginee_filtree(): void
    {
        $this->actingAs($this->author)->get('/espace')->assertDontSee('non lues');
        for ($i = 1; $i <= 17; $i++) {
            $n = $this->notify($this->author, 'N'.$i);
        }
        $this->notify($this->admin, 'AUTRE-UTILISATEUR');
        $first = $this->notes($this->author)->first();
        $first->markAsRead();

        $this->get('/espace')->assertSee('16 non lues');
        $page = $this->get(route('espace.notifications.index'))->assertOk();
        $page->assertDontSee('AUTRE-UTILISATEUR')->assertSee('Tout marquer comme lu');
        $this->assertSame(15, substr_count($page->getContent(), 'class="tg-nt-item'));
        $this->get(route('espace.notifications.index', ['page' => 2]))->assertOk();

        $this->get(route('espace.notifications.index', ['filtre' => 'lues']))->assertSee($first->data['title'])->assertDontSee('Non lue : ');
        $unread = $this->get(route('espace.notifications.index', ['filtre' => 'non-lues']))->assertOk()->getContent();
        $this->assertStringNotContainsString('Corps '.$first->data['title'].'<', $unread);
    }

    public function test_clic_marque_comme_lue_et_redirige_tout_lire_marque_tout(): void
    {
        $n = $this->notify($this->author, 'Cible', '/espace/soumissions');
        $this->notify($this->author, 'Autre');

        $this->actingAs($this->author)->post(route('espace.notifications.open', $n->id))->assertRedirect('/espace/soumissions');
        $this->assertNotNull($n->fresh()->read_at);
        $this->assertSame(1, $this->author->unreadNotifications()->count());

        $this->post(route('espace.notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $this->author->unreadNotifications()->count());
        $this->get('/espace')->assertDontSee('non lues');
    }

    public function test_url_externe_jamais_suivie(): void
    {
        $n = $this->notify($this->author, 'Piège', 'https://evil.example/x');
        $this->actingAs($this->author)->post(route('espace.notifications.open', $n->id))->assertRedirect(route('espace.notifications.index'));
        $m = $this->notify($this->author, 'Piège2', '//evil.example/x');
        $this->post(route('espace.notifications.open', $m->id))->assertRedirect(route('espace.notifications.index'));
    }

    public function test_acces_refuse_aux_notifications_d_autrui_et_aux_invites(): void
    {
        $n = $this->notify($this->admin, 'Privée');
        $this->actingAs($this->author)->post(route('espace.notifications.open', $n->id))->assertForbidden();
        $this->assertNull($n->fresh()->read_at);

        $this->post(route('espace.notifications.read-all'));
        $this->assertNull($n->fresh()->read_at); // « tout lire » ne touche que les siennes

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->get(route('espace.notifications.index'))->assertRedirect(route('login'));
        $this->post(route('espace.notifications.open', $n->id))->assertRedirect(route('login'));
    }

    public function test_csrf_exige_sur_les_actions(): void
    {
        $n = $this->notify($this->author);
        // Le jeton CSRF est présent dans chaque formulaire et la route passe par le groupe `web` (VerifyCsrfToken).
        $html = $this->actingAs($this->author)->get(route('espace.notifications.index'))->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'name="_token"'));
        $this->assertContains('web', \Illuminate\Support\Facades\Route::getRoutes()->getByName('espace.notifications.open')->gatherMiddleware());
        $this->assertSame(['GET', 'HEAD'], \Illuminate\Support\Facades\Route::getRoutes()->getByName('espace.notifications.index')->methods());
        $this->assertSame(['POST'], \Illuminate\Support\Facades\Route::getRoutes()->getByName('espace.notifications.read-all')->methods());
    }

    public function test_flag_coupe_les_routes_repondent_404(): void
    {
        config(['tinga.design_v2' => false]);
        $n = $this->notify($this->author);
        $this->actingAs($this->author)->get(route('espace.notifications.index'))->assertNotFound();
        $this->post(route('espace.notifications.read-all'))->assertNotFound();
        $this->post(route('espace.notifications.open', $n->id))->assertNotFound();
        $this->post(route('espace.account.notifications'))->assertNotFound();
    }

    // --- Rappels --------------------------------------------------------------------------

    public function test_rappels_j7_j1_retard_et_idempotence(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-12-10 08:00:00');
        $s = $this->submission('in_review');
        $a = $this->assignment($s, 'accepted', ['due_at' => '2026-12-17']);
        $reviewer = $a->reviewer;

        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertCount(1, $this->notes($reviewer, 'review_due_d7'));
        $this->assertSame(0, $this->notes($reviewer, 'review_due_d1')->count());
        $this->assertStringNotContainsString('Dupontaine', $this->body($this->notes($reviewer)->first()));

        // Idempotence : un second passage le même jour ne renvoie rien.
        $this->artisan('tinga:rappels')->assertSuccessful();
        Carbon::setTestNow('2026-12-12 08:00:00');
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertCount(1, $this->notes($reviewer, 'review_due_d7'));

        Carbon::setTestNow('2026-12-16 08:00:00');
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertCount(1, $this->notes($reviewer, 'review_due_d1'));

        Carbon::setTestNow('2026-12-18 08:00:00');
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertCount(1, $this->notes($reviewer, 'review_late'));
        $this->assertCount(1, $this->notes($this->admin, 'review_late_staff'));
        $this->assertCount(1, $this->notes($this->manager, 'review_late_staff'));
        $this->assertCount(0, $this->notes($this->author, 'review_late_staff'));
        $this->assertCount(0, $this->notes($this->author));

        // Nouvelle échéance : les rappels reprennent.
        $a->update(['due_at' => '2026-12-24']);
        Carbon::setTestNow('2026-12-19 08:00:00');
        $this->artisan('tinga:rappels');
        $this->assertCount(2, $this->notes($reviewer, 'review_due_d7'));
    }

    public function test_rappels_ignorent_evaluations_rendues_declinees_ou_dossier_clos(): void
    {
        Carbon::setTestNow('2026-12-10 08:00:00');
        $s = $this->submission('in_review');
        $this->assignment($s, 'done', ['due_at' => '2026-12-12']);
        $this->assignment($s, 'declined', ['due_at' => '2026-12-12']);
        $closed = $this->submission('rejected');
        $this->assignment($closed, 'accepted', ['due_at' => '2026-12-12']);

        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertSame(0, DatabaseNotification::where('type', 'like', 'review_%')->count());
    }

    public function test_rappels_de_revision_auteur(): void
    {
        Carbon::setTestNow('2026-12-10 08:00:00');
        $s = $this->submission('revisions', ['revision_due_at' => Carbon::parse('2026-12-14')->endOfDay()]);
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertCount(1, $this->notes($this->author, 'revision_due_d7'));
        $this->assertCount(0, $this->notes($this->admin, 'revision_due_d7'));

        Carbon::setTestNow('2026-12-13 08:00:00');
        $this->artisan('tinga:rappels');
        $this->assertCount(1, $this->notes($this->author, 'revision_due_d1'));
    }

    public function test_resume_hebdomadaire_des_dossiers_en_retard(): void
    {
        Carbon::setTestNow('2026-12-10 08:00:00'); // jeudi, semaine 50
        $this->submission('in_review', ['stage_changed_at' => now()->subDays(45)]);
        $this->submission('in_review', ['stage_changed_at' => now()->subDays(2)]);

        $this->artisan('tinga:rappels');
        $this->artisan('tinga:rappels');
        $n = $this->notes($this->admin, 'overdue_summary');
        $this->assertCount(1, $n);
        $this->assertStringContainsString('1 dossier', $n->first()->data['body']);
        $this->assertCount(1, $this->notes($this->manager, 'overdue_summary'));
        $this->assertCount(0, $this->notes($this->author, 'overdue_summary'));

        Carbon::setTestNow('2026-12-11 08:00:00'); // même semaine : rien
        $this->artisan('tinga:rappels');
        $this->assertCount(1, $this->notes($this->admin, 'overdue_summary'));
        Carbon::setTestNow('2026-12-17 08:00:00'); // semaine suivante
        $this->artisan('tinga:rappels');
        $this->assertCount(2, $this->notes($this->admin, 'overdue_summary'));
    }

    public function test_dry_run_ne_cree_rien(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-12-10 08:00:00');
        $s = $this->submission('in_review');
        $this->assignment($s, 'accepted', ['due_at' => '2026-12-12']);

        $this->artisan('tinga:rappels --dry-run')->expectsOutputToContain('[simulation]')->assertSuccessful();
        $this->assertSame(0, DatabaseNotification::count());
        Mail::assertNothingSent();

        $this->artisan('tinga:rappels')->assertSuccessful();
        $this->assertGreaterThan(0, DatabaseNotification::count());
    }

    public function test_commande_planifiee_chaque_jour(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'tinga:rappels'));
        $this->assertCount(1, $events);
        $this->assertSame('0 7 * * *', $events->first()->expression);
    }

    // --- Page 419 -------------------------------------------------------------------------

    public function test_page_419_v2_avec_lien_de_reconnexion_et_retour_a_la_page_d_origine(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_test419', fn () => abort(419))->name('t.419');

        $res = $this->from('/espace/soumissions')->post('/_test419');
        $res->assertStatus(419)->assertSee('Page expirée')->assertSee('votre brouillon est conservé', false)
            ->assertSee(route('login'), false)->assertSee('tg-error-page', false);
        $this->assertSame(url('/espace/soumissions'), session('url.intended'));
    }

    public function test_page_419_ignore_une_origine_externe(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_test419', fn () => abort(419));
        $this->from('https://evil.example/x')->post('/_test419')->assertStatus(419);
        $this->assertNull(session('url.intended'));
    }

    public function test_flag_coupe_419_garde_la_page_par_defaut(): void
    {
        config(['tinga.design_v2' => false]);
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_test419', fn () => abort(419));
        $this->post('/_test419')->assertStatus(419)->assertDontSee('tg-error-page', false);
    }
}
