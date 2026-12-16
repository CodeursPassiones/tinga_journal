<?php

namespace Tests\Feature;

use App\Mail\SubmissionNotice;
use App\Mail\SubmissionReceived;
use App\Models\Call;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Support\SubmissionSubmitter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Refonte F (#52) : soumission en ligne, Mes soumissions, fichiers privés, matricule, e-mails. */
class RefonteFSoumissionTest extends TestCase
{
    use RefreshDatabase;

    private Discipline $discipline;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        Storage::fake('local');
        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
    }

    private function user(string $role, array $over = []): User
    {
        $u = User::create(array_merge([
            'firstname' => 'Ama', 'lastname' => ucfirst($role),
            'email' => $role.Str::random(5).'@e.test',
            'password' => Str::random(16).'a7',
        ], $over));
        $u->assignRole($role);

        return $u->fresh();
    }

    private function step1(array $over = []): array
    {
        return array_merge([
            'title' => 'Les langues du Togo', 'title_en' => 'Languages of Togo',
            'abstract' => 'Un résumé.', 'abstract_en' => 'An abstract.',
            'keywords' => 'langue, culture', 'keywords_en' => 'language, culture',
            'discipline_id' => $this->discipline->id, 'language' => 'fr', 'article_type' => 'research',
            'action' => 'next',
        ], $over);
    }

    private function decl(array $over = []): array
    {
        return array_merge([
            'original' => '1', 'anonymized' => '1', 'rights' => '1', 'terms' => '1',
            'conflict' => 'no', 'funding' => 'Aucun', 'action' => 'submit',
        ], $over);
    }

    private function draft(User $u, array $over = []): Submission
    {
        return Submission::create(array_merge([
            'user_id' => $u->id, 'stage' => 'draft', 'language' => 'fr', 'article_type' => 'research',
            'title' => 'T', 'title_en' => 'T en', 'abstract' => 'R', 'abstract_en' => 'A',
            'keywords' => 'a', 'keywords_en' => 'b', 'discipline_id' => $this->discipline->id,
        ], $over));
    }

    private function withManuscript(Submission $s, User $u): SubmissionFile
    {
        $path = Storage::disk('local')->putFile('submissions/'.$s->id, UploadedFile::fake()->create('m.docx', 50));

        return $s->files()->create(['type' => 'manuscript', 'version' => 1, 'path' => $path, 'original_name' => 'm.docx', 'size' => 51200, 'uploaded_by' => $u->id]);
    }

    // --- Parcours complet -------------------------------------------------------------------

    public function test_parcours_complet_en_4_etapes(): void
    {
        Mail::fake();
        $author = $this->user('author', ['institution' => 'Kara']);
        $this->actingAs($author);

        $this->get(route('espace.submissions.create'))->assertOk()->assertSee('Nouvelle soumission');
        $this->post(route('espace.submissions.store'), $this->step1())->assertRedirect();
        $s = Submission::firstOrFail();
        $this->assertSame('draft', $s->stage);
        $this->assertSame($author->id, $s->user_id);

        $this->get(route('espace.submissions.step', [$s, 2]))->assertOk();
        $this->post(route('espace.submissions.save', [$s, 2]), [
            'action' => 'next', 'corresponding' => '0',
            'coauthors' => [['name' => 'Kofi Mensah', 'email' => 'kofi@e.test', 'institution' => 'Lomé', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'order' => 2]],
        ])->assertRedirect(route('espace.submissions.step', [$s, 3]));
        $s->refresh();
        $this->assertSame('0000-0002-1825-0097', $s->coauthors[0]['orcid']);
        $this->assertTrue($s->coauthors[0]['corresponding']);

        $this->post(route('espace.submissions.save', [$s, 3]), [
            'action' => 'next',
            'manuscript' => UploadedFile::fake()->create('mon-article.docx', 200),
            'title_page' => UploadedFile::fake()->create('titre.pdf', 50),
            'supplementary' => [UploadedFile::fake()->create('annexe.pdf', 50)],
        ])->assertRedirect(route('espace.submissions.step', [$s, 4]));
        $this->assertSame(3, $s->files()->count());

        $this->get(route('espace.submissions.step', [$s, 4]))->assertOk()->assertSee('Récapitulatif')->assertSee('Les langues du Togo');
        $this->post(route('espace.submissions.save', [$s, 4]), $this->decl())
            ->assertRedirect(route('espace.submissions.show', $s));

        $s->refresh();
        $this->assertSame('received', $s->stage);
        $this->assertMatchesRegularExpression('/^TINGA-'.now()->year.'-0001$/', $s->matricule);
        $this->assertNotNull($s->submitted_at);
        $this->assertDatabaseHas('submission_events', ['submission_id' => $s->id, 'type' => 'submitted']);
        Mail::assertSent(SubmissionReceived::class, fn ($m) => $m->hasTo($author->email));
        Mail::assertSent(SubmissionNotice::class, fn ($m) => $m->hasTo(tinga_setting('journal.email')));

        $this->get(route('espace.submissions.show', $s))->assertOk()->assertSee($s->matricule)->assertSee('Reçue');
    }

    public function test_reprise_de_brouillon_et_navigation(): void
    {
        $author = $this->user('author');
        $this->actingAs($author);
        $this->post(route('espace.submissions.store'), $this->step1(['action' => 'save']))
            ->assertRedirect(); // reste à l'étape 1
        $s = Submission::firstOrFail();

        // Enregistrement incomplet accepté, puis reprise.
        $this->post(route('espace.submissions.save', [$s, 1]), ['action' => 'save', 'title' => 'Titre modifié'])
            ->assertRedirect(route('espace.submissions.step', [$s, 1]));
        $this->assertSame('Titre modifié', $s->refresh()->title);
        $this->get(route('espace.submissions.step', [$s, 1]))->assertOk()->assertSee('Titre modifié');
        $this->get(route('espace.submissions.show', $s))->assertRedirect(route('espace.submissions.step', [$s, 1]));
        // Précédent depuis l'étape 3 -> 2.
        $this->post(route('espace.submissions.save', [$s, 3]), ['action' => 'prev'])
            ->assertRedirect(route('espace.submissions.step', [$s, 2]));
        // « Suivant » avec un titre vide est refusé.
        $this->post(route('espace.submissions.save', [$s, 1]), $this->step1(['title' => '']))
            ->assertSessionHasErrors('title');
        // Ajout d'une ligne de co-auteur.
        $this->post(route('espace.submissions.save', [$s, 2]), ['action' => 'add_coauthor'])
            ->assertRedirect(route('espace.submissions.step', [$s, 2, 'extra' => 1]));
    }

    public function test_les_champs_co_auteur_sont_envoyes_en_tableau(): void
    {
        // Régression : les champs portaient name="coauthors.0.name", que PHP ne lit pas comme un tableau ;
        // le co-auteur saisi dans le navigateur était alors perdu.
        $author = $this->user('author');
        $s = $this->draft($author);
        $this->actingAs($author)
            ->get(route('espace.submissions.step', [$s, 2, 'extra' => 1]))
            ->assertOk()
            ->assertSee('name="coauthors[0][name]"', false)
            ->assertSee('name="coauthors[0][email]"', false)
            ->assertDontSee('name="coauthors.0.name"', false);
    }

    // --- Validations ------------------------------------------------------------------------

    public function test_validations_etape_1(): void
    {
        $this->actingAs($this->user('author'));
        $this->post(route('espace.submissions.store'), ['action' => 'next'])
            ->assertSessionHasErrors(['title', 'title_en', 'abstract', 'abstract_en', 'keywords', 'keywords_en', 'discipline_id', 'language', 'article_type']);
        $this->post(route('espace.submissions.store'), $this->step1(['keywords' => 'a, b, c, d, e, f', 'language' => 'zz']))
            ->assertSessionHasErrors(['keywords', 'language']);
        $this->assertSame(0, Submission::count());
    }

    public function test_validation_orcid_et_coauteurs(): void
    {
        $author = $this->user('author');
        $s = $this->draft($author);
        $this->actingAs($author)->post(route('espace.submissions.save', [$s, 2]), [
            'action' => 'next',
            'coauthors' => [['name' => 'X', 'email' => 'x@e.test', 'orcid' => '0000-0000-0000-0000']],
        ])->assertSessionHasErrors('coauthors.0.orcid');
        $this->post(route('espace.submissions.save', [$s, 2]), [
            'action' => 'next', 'coauthors' => [['name' => '', 'email' => 'x@e.test']],
        ])->assertSessionHasErrors('coauthors.0.name');
    }

    public function test_validation_fichiers(): void
    {
        $author = $this->user('author');
        $s = $this->draft($author);
        $this->actingAs($author);
        $url = route('espace.submissions.save', [$s, 3]);

        $this->post($url, ['action' => 'next'])->assertSessionHasErrors('manuscript');
        $this->post($url, ['action' => 'next', 'manuscript' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('manuscript');
        $this->post($url, ['action' => 'next', 'manuscript' => UploadedFile::fake()->create('x.docx', 21 * 1024)])->assertSessionHasErrors('manuscript');
        $this->post($url, ['action' => 'next', 'manuscript' => UploadedFile::fake()->create('x.docx', 10),
            'supplementary' => [UploadedFile::fake()->create('a.exe', 10)]])->assertSessionHasErrors('supplementary.0');
        $this->assertSame(0, $s->files()->count());
    }

    public function test_validation_declarations(): void
    {
        $author = $this->user('author');
        $s = $this->draft($author);
        $this->withManuscript($s, $author);
        $this->actingAs($author);
        $url = route('espace.submissions.save', [$s, 4]);

        $this->post($url, ['action' => 'submit'])->assertSessionHasErrors(['original', 'anonymized', 'rights', 'terms', 'conflict']);
        $this->post($url, $this->decl(['conflict' => 'yes']))->assertSessionHasErrors('conflict_text');
        $this->post($url, $this->decl(['terms' => '']))->assertSessionHasErrors('terms');
        $this->assertSame('draft', $s->refresh()->stage);

        $this->post($url, $this->decl(['conflict' => 'yes', 'conflict_text' => 'Membre du comité']))->assertRedirect(route('espace.submissions.show', $s));
        $this->assertSame('Membre du comité', $s->refresh()->declarations['conflict_text']);
    }

    public function test_envoi_refuse_sans_manuscrit_ou_etape_incomplete(): void
    {
        $author = $this->user('author');
        $s = $this->draft($author, ['title' => null]);
        $this->actingAs($author)->post(route('espace.submissions.save', [$s, 4]), $this->decl())
            ->assertRedirect(route('espace.submissions.step', [$s, 4]))
            ->assertSessionHasErrors();
        $this->assertSame('draft', $s->refresh()->stage);
        $this->assertNull($s->matricule);
    }

    // --- Stockage privé et téléchargement ---------------------------------------------------

    public function test_stockage_prive_et_telechargement_controle(): void
    {
        $author = $this->user('author');
        $other = $this->user('author');
        $admin = $this->user('admin');
        $manager = $this->user('manager');
        $reviewer = $this->user('reviewer');
        $s = $this->draft($author);
        $f = $this->withManuscript($s, $author);

        $this->assertTrue(Storage::disk('local')->exists($f->path));
        $this->assertFalse(Storage::disk('public')->exists($f->path));
        $this->assertStringNotContainsString('m.docx', $f->path); // nom aléatoire
        // Aucune URL publique directe.
        $this->get('/storage/'.$f->path)->assertNotFound();

        $this->get(route('espace.submissions.files.download', $f))->assertRedirect(route('login'));
        $this->actingAs($other)->get(route('espace.submissions.files.download', $f))->assertForbidden();
        $this->actingAs($reviewer)->get(route('espace.submissions.files.download', $f))->assertForbidden();
        $this->actingAs($author)->get(route('espace.submissions.files.download', $f))->assertOk();
        $this->actingAs($admin)->get(route('espace.submissions.files.download', $f))->assertOk();
        $this->actingAs($manager)->get(route('espace.submissions.files.download', $f))->assertOk();
    }

    public function test_suppression_et_remplacement_de_fichier_en_brouillon(): void
    {
        $author = $this->user('author');
        $s = $this->draft($author);
        $f = $this->withManuscript($s, $author);
        $this->actingAs($author);

        $this->post(route('espace.submissions.save', [$s, 3]), ['action' => 'save', 'manuscript' => UploadedFile::fake()->create('v2.pdf', 40)])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $s->files()->count());
        $this->assertFalse(Storage::disk('local')->exists($f->path));

        $new = $s->files()->first();
        $this->post(route('espace.submissions.files.destroy', $new))->assertRedirect();
        $this->assertSame(0, $s->files()->count());
    }

    // --- Matricule --------------------------------------------------------------------------

    public function test_matricule_unique_et_sequentiel_par_annee(): void
    {
        Mail::fake();
        $author = $this->user('author');
        $this->actingAs($author);
        $year = now()->year;

        $ids = [];
        foreach (range(1, 3) as $i) {
            $s = $this->draft($author);
            $this->withManuscript($s, $author);
            $this->post(route('espace.submissions.save', [$s, 4]), $this->decl())->assertRedirect(route('espace.submissions.show', $s));
            $ids[] = $s->refresh()->matricule;
        }
        $this->assertSame(["TINGA-$year-0001", "TINGA-$year-0002", "TINGA-$year-0003"], $ids);

        // Séquence propre à chaque année.
        Submission::factory()->create(['matricule' => 'TINGA-2020-0042', 'user_id' => $author->id]);
        $this->assertSame('TINGA-2020-0043', SubmissionSubmitter::nextMatricule(2020));
        $this->assertSame("TINGA-$year-0004", SubmissionSubmitter::nextMatricule($year));
        $this->assertSame('TINGA-2019-0001', SubmissionSubmitter::nextMatricule(2019));
    }

    // --- Appel visé -------------------------------------------------------------------------

    public function test_preremplissage_par_appel_ouvert_seulement(): void
    {
        $open = Call::factory()->create(['title' => 'Appel ouvert XYZ']);
        $closed = Call::factory()->create(['title' => 'Appel clos ABC', 'deadline' => now()->subDays(3)->toDateString()]);
        $this->actingAs($this->user('author'));

        $html = $this->get(route('espace.submissions.create', ['call' => $open->id]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="'.$open->id.'"\s+selected/', $html);
        $html = $this->get(route('espace.submissions.create', ['call' => $closed->id]))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/<option value="'.$closed->id.'"\s+selected/', $html);
        $this->assertStringNotContainsString('Appel clos ABC', $html);

        $this->post(route('espace.submissions.store'), $this->step1(['call_id' => $closed->id]))->assertSessionHasErrors('call_id');
        $this->post(route('espace.submissions.store'), $this->step1(['call_id' => $open->id]));
        $this->assertSame($open->id, Submission::firstOrFail()->call_id);
    }

    public function test_bouton_soumettre_pour_cet_appel_mene_a_l_assistant(): void
    {
        $call = Call::factory()->create();
        $this->assertSame(route('espace.submissions.create', ['call' => $call->id]), \App\Support\CallSubmitLink::url($call));
    }

    // --- Retrait, suppression ---------------------------------------------------------------

    public function test_retrait_seulement_a_l_etape_recue(): void
    {
        $author = $this->user('author');
        $this->actingAs($author);
        $s = Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-0001', 'stage' => 'received']);

        $this->post(route('espace.submissions.withdraw', $s))->assertRedirect(route('espace.submissions.show', $s));
        $this->assertSame('withdrawn', $s->refresh()->stage);
        $this->assertDatabaseHas('submission_events', ['submission_id' => $s->id, 'type' => 'withdrawn']);

        foreach (['in_review', 'revisions', 'accepted', 'rejected', 'published'] as $stage) {
            $t = Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-'.Str::random(4), 'stage' => $stage]);
            $this->post(route('espace.submissions.withdraw', $t))->assertSessionHasErrors('withdraw');
            $this->assertSame($stage, $t->refresh()->stage);
        }
        // Le formulaire de retrait n'est proposé qu'à l'étape reçue.
        $r = Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-9999', 'stage' => 'received']);
        $this->get(route('espace.submissions.show', $r))->assertSee('Confirmer le retrait');
        $this->get(route('espace.submissions.show', $t))->assertDontSee('Confirmer le retrait');
    }

    public function test_envoi_definitif_et_suppression_de_brouillon(): void
    {
        $author = $this->user('author');
        $this->actingAs($author);
        $sent = Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-0001', 'stage' => 'received', 'title' => 'Original']);
        $this->post(route('espace.submissions.save', [$sent, 1]), $this->step1(['title' => 'Piraté']))
            ->assertRedirect(route('espace.submissions.show', $sent));
        $this->get(route('espace.submissions.step', [$sent, 1]))->assertRedirect(route('espace.submissions.show', $sent));
        $this->assertSame('Original', $sent->refresh()->title);
        $this->delete(route('espace.submissions.destroy', $sent))->assertRedirect();
        $this->assertDatabaseHas('submissions', ['id' => $sent->id]);

        $d = $this->draft($author);
        $f = $this->withManuscript($d, $author);
        $this->delete(route('espace.submissions.destroy', $d))->assertRedirect(route('espace.submissions.index'));
        $this->assertDatabaseMissing('submissions', ['id' => $d->id]);
        $this->assertFalse(Storage::disk('local')->exists($f->path));
    }

    // --- E-mails ----------------------------------------------------------------------------

    public function test_echec_d_envoi_n_empeche_pas_la_soumission(): void
    {
        $author = $this->user('author');
        $s = $this->draft($author);
        $this->withManuscript($s, $author);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));

        $this->actingAs($author)->post(route('espace.submissions.save', [$s, 4]), $this->decl())
            ->assertRedirect(route('espace.submissions.show', $s));
        $this->assertSame('received', $s->refresh()->stage);
        $this->assertNotNull($s->matricule);
    }

    // --- Droits -----------------------------------------------------------------------------

    public function test_droits_invite_reviewer_et_autre_auteur(): void
    {
        $author = $this->user('author');
        $s = Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-0001']);

        $this->get(route('espace.submissions.index'))->assertRedirect(route('login'));
        $this->get(route('espace.submissions.create'))->assertRedirect(route('login'));
        $this->get(route('espace.submissions.show', $s))->assertRedirect(route('login'));

        $reviewer = $this->user('reviewer');
        $this->actingAs($reviewer);
        $this->get(route('espace.submissions.index'))->assertForbidden();
        $this->get(route('espace.submissions.create'))->assertForbidden();
        $this->get(route('espace.submissions.show', $s))->assertForbidden();
        $this->post(route('espace.submissions.withdraw', $s))->assertForbidden();

        $this->actingAs($this->user('author'));
        $this->get(route('espace.submissions.show', $s))->assertForbidden();
        $this->post(route('espace.submissions.withdraw', $s))->assertForbidden();
        $draft = $this->draft($author);
        $this->get(route('espace.submissions.step', [$draft, 1]))->assertForbidden();
        $this->post(route('espace.submissions.save', [$draft, 1]), $this->step1())->assertForbidden();
        $this->delete(route('espace.submissions.destroy', $draft))->assertForbidden();
    }

    public function test_compte_non_actif_ne_peut_pas_soumettre(): void
    {
        $this->actingAs($this->user('author', ['status' => 'suspended']));
        // Un compte suspendu est écarté (redirection ou 403), jamais servi.
        $this->assertNotSame(200, $this->get(route('espace.submissions.create'))->getStatusCode());
    }

    public function test_404_quand_le_flag_est_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $this->actingAs($this->user('author'));
        $this->get('/espace/soumissions')->assertNotFound();
        $this->get('/espace/soumissions/nouvelle')->assertNotFound();
        $this->get('/admin/soumissions')->assertNotFound();
    }

    // --- Mes soumissions, tableau de bord, rédaction ----------------------------------------

    public function test_liste_et_detail_n_affichent_que_mes_soumissions(): void
    {
        $author = $this->user('author');
        $other = $this->user('author');
        Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-0001', 'title' => 'Mon article']);
        Submission::factory()->create(['user_id' => $other->id, 'matricule' => 'TINGA-2026-0002', 'title' => 'Article d\'autrui']);
        $this->draft($author, ['title' => 'Mon brouillon']);

        $this->actingAs($author)->get(route('espace.submissions.index'))
            ->assertOk()->assertSee('TINGA-2026-0001')->assertSee('Mon article')->assertSee('Mon brouillon')
            ->assertSee('Brouillon')->assertDontSee('Article d&#039;autrui', false)->assertDontSee('TINGA-2026-0002');
    }

    public function test_historique_masque_les_evenements_internes(): void
    {
        $author = $this->user('author');
        $s = Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-0001']);
        $s->events()->create(['type' => 'submitted', 'text' => 'Soumission reçue visible']);
        $s->events()->create(['type' => 'internal_note', 'text' => 'Note interne secrète']);
        $this->actingAs($author)->get(route('espace.submissions.show', $s))
            ->assertSee('Soumission reçue visible')->assertDontSee('Note interne secrète');
    }

    public function test_tableau_de_bord_auteur(): void
    {
        $author = $this->user('author');
        Submission::factory()->count(2)->sequence(['matricule' => 'TINGA-2026-0001'], ['matricule' => 'TINGA-2026-0002'])
            ->create(['user_id' => $author->id, 'stage' => 'received']);
        $this->draft($author);

        $this->actingAs($author)->get(route('espace.dashboard'))->assertOk()
            ->assertSee('Nouvelle soumission')->assertSee('Dernières soumissions')
            ->assertSee(route('espace.submissions.create'), false);
    }

    public function test_liste_redaction_en_lecture(): void
    {
        $author = $this->user('author');
        Submission::factory()->create(['user_id' => $author->id, 'matricule' => 'TINGA-2026-0001', 'title' => 'Reçu A']);
        $this->draft($author, ['title' => 'Brouillon caché']);

        $this->get(route('admin.submissions.index'))->assertRedirect(route('login'));
        $this->actingAs($author)->get(route('admin.submissions.index'))->assertForbidden();
        $this->actingAs($this->user('reviewer'))->get(route('admin.submissions.index'))->assertForbidden();
        foreach (['admin', 'manager'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.submissions.index'))
                ->assertOk()->assertSee('TINGA-2026-0001')->assertDontSee('Brouillon caché');
        }
    }
}
