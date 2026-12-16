<?php

namespace Tests\Feature;

use App\Mail\NotificationMail;
use App\Mail\ReviewerInvitation;
use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Models\Volume;
use App\Support\EditorialMailer;
use App\Support\Locale;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Refonte J (#56) : version anglaise (sélecteur, middleware, interface, contenus, courriels, dates). */
class RefonteJAnglaisTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private Volume $volume;
    private Discipline $discipline;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        $this->journal = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->volume = Volume::create(['title' => 'Volume 2', 'description' => 'v', 'year' => '2025', 'journal_id' => $this->journal->id]);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $this->journal->id]);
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

    private function issue(): Issue
    {
        return Issue::create(['title' => 'N1', 'description' => 'Desc', 'publication_date' => '2025-12-01', 'volume_id' => $this->volume->id, 'type' => 'periodical', 'status' => 'published']);
    }

    private function article(Issue $issue, array $over = []): Article
    {
        $author = $this->user('author', ['firstname' => 'Kokou', 'lastname' => 'ATCHA']);
        $a = Article::create($over + [
            'title' => 'Titre français', 'abstract' => 'Résumé en français', 'status' => 'PUBLISHED', 'state' => 'VALID',
            'publication_date' => '2025-12-01 10:00:00', 'issue_id' => $issue->id, 'discipline_id' => $this->discipline->id, 'user_id' => $author->id,
            'received_at' => '2025-05-01', 'accepted_at' => '2025-08-01',
        ]);
        ArticleUser::create(['article_id' => $a->id, 'user_id' => $author->id, 'role' => 'author', 'order' => 1]);

        return $a;
    }

    // --- Sélecteur ---------------------------------------------------------------------------------

    public function test_le_selecteur_memorise_en_session_et_revient_sur_la_page(): void
    {
        $this->get('/langue/en?retour=/contact')->assertRedirect('/contact');
        $this->assertSame('en', session(Locale::SESSION_KEY));
        $this->get('/contact')->assertOk()->assertSee('<html lang="en">', false)->assertSee('Send message');
        $this->get('/langue/fr?retour=/contact')->assertRedirect('/contact');
        $this->get('/contact')->assertSee('<html lang="fr">', false)->assertSee('Envoyer le message');
    }

    public function test_le_selecteur_accepte_aussi_post_avec_csrf(): void
    {
        // La route passe par le groupe `web` (donc VerifyCsrfToken, désactivé par le framework en test).
        $middleware = app('router')->getRoutes()->getByName('lang.switch')->gatherMiddleware();
        $this->assertContains('web', $middleware);
        $this->assertContains('design.v2', $middleware);
        $this->post('/langue/en', ['retour' => '/contact'])->assertRedirect('/contact');
        $this->assertSame('en', session(Locale::SESSION_KEY));
    }

    public function test_le_selecteur_memorise_dans_le_compte_connecte(): void
    {
        $u = $this->user('author', ['locale' => 'fr']);
        $this->actingAs($u)->get('/langue/en?retour=/espace')->assertRedirect('/espace');
        $this->assertSame('en', $u->fresh()->locale);
        $this->actingAs($u)->get('/espace')->assertSee('Log out');
    }

    /** @dataProvider retoursDangereux */
    public function test_le_retour_externe_ou_dangereux_est_refuse(string $retour): void
    {
        $this->get('/langue/en?retour='.urlencode($retour))->assertRedirect('/');
        $this->assertSame('en', session(Locale::SESSION_KEY));
    }

    public static function retoursDangereux(): array
    {
        return [
            'url absolue' => ['https://evil.example/x'],
            'protocole relatif' => ['//evil.example/x'],
            'barre inverse' => ['/\\evil.example'],
            'barre inverse au milieu' => ['/a\\b'],
            'sans barre' => ['evil.example'],
            'javascript' => ['javascript:alert(1)'],
            'retour a la ligne' => ["/ok\r\nLocation: http://evil.example"],
            'vide' => [''],
        ];
    }

    public function test_langue_inconnue_404_et_flag_coupe_404(): void
    {
        $this->get('/langue/de')->assertNotFound();
        config(['tinga.design_v2' => false]);
        $this->get('/langue/en')->assertNotFound();
        $this->post('/langue/en')->assertNotFound();
    }

    public function test_menu_expose_le_lien_et_le_libelle_de_l_autre_langue(): void
    {
        $this->get('/contact')->assertSee('/langue/en?retour=%2Fcontact', false)->assertSee('>English<', false);
        $this->withSession([Locale::SESSION_KEY => 'en'])->get('/contact')->assertSee('/langue/fr?retour=%2Fcontact', false)->assertSee('>Français<', false);
    }

    // --- Middleware --------------------------------------------------------------------------------

    public function test_defaut_francais(): void
    {
        $this->get('/contact')->assertSee('<html lang="fr">', false)->assertSee('Envoyer le message')->assertDontSee('Send message');
        $this->assertSame('fr', app()->getLocale());
    }

    public function test_priorite_session_puis_compte_puis_defaut(): void
    {
        $u = $this->user('author', ['locale' => 'en']);
        $this->actingAs($u)->get('/contact')->assertSee('<html lang="en">', false);
        $this->flushSession();
        $this->actingAs($u)->withSession([Locale::SESSION_KEY => 'fr'])->get('/contact')->assertSee('<html lang="fr">', false);
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession([Locale::SESSION_KEY => 'xx'])->get('/contact')->assertSee('<html lang="fr">', false);
    }

    public function test_parametre_hl_memorise_la_langue_sans_toucher_au_filtre_lang(): void
    {
        $this->get('/contact?hl=en')->assertSee('<html lang="en">', false);
        $this->get('/contact')->assertSee('<html lang="en">', false);
        $this->get('/contact?hl=fr')->assertSee('<html lang="fr">', false);
        // `?lang=` reste le filtre de langue des publications : il ne change pas la langue de l'interface.
        $this->get('/publications?lang=en')->assertSee('<html lang="fr">', false);
    }

    public function test_flag_coupe_aucun_effet_sur_la_v1(): void
    {
        config(['tinga.design_v2' => false]);
        $u = $this->user('author', ['locale' => 'en']);
        $response = $this->actingAs($u)->withSession([Locale::SESSION_KEY => 'en'])->get('/');
        $response->assertOk()->assertDontSee('tg-v2', false);
        $this->assertSame('fr', app()->getLocale());
        $this->get('/contact')->assertNotFound();
    }

    public function test_l_administration_reste_en_francais(): void
    {
        $admin = $this->user('admin', ['locale' => 'en']);
        $this->actingAs($admin)->withSession([Locale::SESSION_KEY => 'en'])->get('/admin/numeros')->assertSee('<html lang="fr">', false);
    }

    // --- Pages publiques ---------------------------------------------------------------------------

    public function test_pages_publiques_en_anglais(): void
    {
        $this->issue();
        $this->withSession([Locale::SESSION_KEY => 'en']);
        $this->get('/')->assertOk()->assertSee('<html lang="en">', false)->assertSee('Submit an article')->assertSee('Scientific and reading committee')
            ->assertSee('All rights reserved.')->assertDontSee('Soumettre un article')->assertDontSee('Tous droits réservés');
        $this->get('/publications')->assertOk()->assertSee('Search by title')->assertSee('Periodical issue')->assertSee('Most recent')->assertSee('0 articles')->assertDontSee('Rechercher un titre');
        $this->get('/contact')->assertOk()->assertSee('Write to us')->assertSee('Email *')->assertDontSee('Envoyer le message');
        $this->get('/soumettre')->assertOk()->assertSee('How to submit');
        $this->get('/inscription')->assertOk()->assertSee('Create my account')->assertSee('Last name *');
        $this->get('/login')->assertOk()->assertSee('Log in')->assertSee('Forgot your password?')->assertSee('<html lang="en">', false);
        $this->get('/page-qui-nexiste-pas')->assertNotFound()->assertSee('Page not found');
    }

    public function test_hreflang_fr_en_x_default_et_og_locale(): void
    {
        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="alternate" hreflang="fr" href="http://localhost/contact?hl=fr">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="http://localhost/contact?hl=en">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="http://localhost/contact">', $html);
        $this->assertStringContainsString('content="fr_FR"', $html);
        $this->withSession([Locale::SESSION_KEY => 'en'])->get('/contact')->assertSee('content="en_US"', false)
            ->assertSee('<link rel="canonical" href="http://localhost/contact">', false);
    }

    public function test_hreflang_conserve_les_autres_parametres(): void
    {
        $this->get('/publications?lang=en&page=2')
            ->assertSee('hreflang="en" href="http://localhost/publications?lang=en&amp;page=2&amp;hl=en"', false);
    }

    public function test_pas_de_hreflang_ni_de_selecteur_en_v1(): void
    {
        config(['tinga.design_v2' => false]);
        $this->get('/')->assertOk()->assertDontSee('hreflang', false)->assertDontSee('/langue/', false);
    }

    // --- Contenus EN -------------------------------------------------------------------------------

    public function test_article_affiche_les_champs_en_quand_ils_existent(): void
    {
        $a = $this->article($this->issue(), ['title_en' => 'English title', 'en_abstract' => 'English abstract']);
        $html = $this->withSession([Locale::SESSION_KEY => 'en'])->get('/web/articles/détails/'.$a->id)->assertOk()
            ->assertSee('<h1 lang="en">English title</h1>', false)
            ->assertSee('English abstract')->assertSee('Abstract (in French)')->assertSee('Résumé en français')
            ->assertSee('Received on 1 May 2025')->assertSee('Published on 1 December 2025')
            ->assertDontSee('Available in French only')
            ->getContent();
        // Balises citation_* inchangées (titre français, langue de l'article).
        $this->assertStringContainsString('<meta name="citation_title" content="Titre français">', $html);
        $this->assertStringContainsString('<meta name="citation_language" content="fr">', $html);
    }

    public function test_article_sans_traduction_repli_francais_avec_mention(): void
    {
        $a = $this->article($this->issue());
        $this->withSession([Locale::SESSION_KEY => 'en'])->get('/web/articles/détails/'.$a->id)->assertOk()
            ->assertSee('<h1 lang="fr">Titre français</h1>', false)
            ->assertSee('Available in French only')
            ->assertSee('English abstract not available');
        $this->get('/web/articles/détails/'.$a->id)->assertSee('Résumé en français');
    }

    public function test_article_en_francais_inchange(): void
    {
        $a = $this->article($this->issue(), ['title_en' => 'English title', 'en_abstract' => 'English abstract']);
        $this->get('/web/articles/détails/'.$a->id)->assertOk()
            ->assertSee('<h1>Titre français</h1>', false)->assertSee('<p class="tg-title-en" lang="en">English title</p>', false)
            ->assertSee('Reçu le 1 mai 2025')->assertDontSee('Abstract (in French)');
    }

    public function test_contenus_sans_version_anglaise_portent_la_mention(): void
    {
        $this->issue();
        foreach (['/actualites', '/evenements', '/appels-a-contributions', '/la-revue', '/conditions-utilisation', '/publications/1'] as $url) {
            $this->withSession([Locale::SESSION_KEY => 'en'])->get($url)->assertOk()->assertSee('Available in French only.', false);
            $this->withSession([Locale::SESSION_KEY => 'fr'])->get($url)->assertDontSee('Available in French only', false);
        }
    }

    // --- Dates -------------------------------------------------------------------------------------

    public function test_dates_selon_la_langue(): void
    {
        $issue = $this->issue();
        $this->get('/publications/'.$issue->id)->assertSee('Décembre 2025');
        $this->withSession([Locale::SESSION_KEY => 'en'])->get('/publications/'.$issue->id)->assertSee('December 2025')->assertDontSee('Décembre 2025');
        $this->assertSame('décembre', Locale::with('fr', fn () => Carbon::parse('2025-12-01')->translatedFormat('F')));
        $this->assertSame('December', Locale::with('en', fn () => Carbon::parse('2025-12-01')->translatedFormat('F')));
        $before = app()->getLocale();
        Locale::with('en', fn () => null);
        $this->assertSame($before, app()->getLocale());
    }

    // --- Espace ------------------------------------------------------------------------------------

    public function test_espace_auteur_en_anglais(): void
    {
        $author = $this->user('author', ['locale' => 'en']);
        $this->actingAs($author)->get('/espace')->assertOk()->assertSee('<html lang="en">', false)
            ->assertSee('My workspace', false)->assertSee('Hello '.$author->firstname)->assertSee('Drafts')->assertSee('Log out');
        $this->actingAs($author)->get('/espace/soumissions')->assertOk()->assertSee('My submissions')->assertSee('You have no submissions yet.');
        $this->actingAs($author)->get('/espace/mon-compte')->assertOk()->assertSee('Preferred language')->assertSee('Decisions and revisions');
        $this->actingAs($author)->get('/espace/notifications')->assertOk()->assertSee('No notifications.');
        $this->actingAs($author)->withSession([Locale::SESSION_KEY => 'fr'])->get('/espace')->assertSee('Bonjour')->assertSee('Mes soumissions');
    }

    public function test_espace_evaluateur_en_anglais(): void
    {
        $reviewer = $this->user('reviewer', ['locale' => 'en']);
        $author = $this->user('author');
        $s = Submission::factory()->create(['user_id' => $author->id, 'stage' => 'in_review', 'matricule' => 'TINGA-2026-0001', 'discipline_id' => $this->discipline->id, 'stage_changed_at' => now(), 'submitted_at' => now()]);
        $a = ReviewAssignment::create(['submission_id' => $s->id, 'reviewer_id' => $reviewer->id, 'status' => 'accepted', 'due_at' => '2026-05-12']);
        $this->actingAs($reviewer)->get('/espace/evaluations')->assertOk()->assertSee('My reviews')->assertSee('Double-blind review');
        $this->actingAs($reviewer)->get('/espace/evaluations/'.$a->id)->assertOk()
            ->assertSee('Review report')->assertSee('Due date: 12 May 2026')->assertSee('Favourable with reservations')->assertSee('Confidential comments for the editorial team');
    }

    public function test_profil_met_a_jour_la_langue_et_la_session(): void
    {
        $u = $this->user('author', ['locale' => 'fr']);
        $this->actingAs($u)->post('/espace/mon-compte', ['firstname' => 'Ama', 'lastname' => 'Test', 'locale' => 'en'])->assertRedirect();
        $this->assertSame('en', $u->fresh()->locale);
        $this->actingAs($u->fresh())->get('/espace/mon-compte')->assertSee('Your personal information');
    }

    public function test_inscription_memorise_la_langue_courante_du_compte(): void
    {
        $this->withSession([Locale::SESSION_KEY => 'en']);
        $p = Str::random(14).'a7';
        $this->post('/inscription', [
            'firstname' => 'Kofi', 'lastname' => 'Mensah', 'email' => 'kofi@example.test', 'institution' => 'UK',
            'password' => $p, 'password_confirmation' => $p, 'terms' => '1', 'website' => '',
        ]);
        $this->assertSame('en', User::where('email', 'kofi@example.test')->value('locale'));
    }

    // --- Courriels et notifications ----------------------------------------------------------------

    public function test_notification_et_courriel_dans_la_langue_du_destinataire(): void
    {
        Mail::fake();
        $author = $this->user('author', ['locale' => 'en', 'firstname' => 'Kossi']);
        $admin = $this->user('admin', ['locale' => 'fr']);
        $s = Submission::factory()->create(['user_id' => $author->id, 'stage' => 'received', 'matricule' => 'TINGA-2026-0002', 'title' => 'Les langues', 'discipline_id' => $this->discipline->id, 'stage_changed_at' => now(), 'submitted_at' => now()]);

        // L'action est faite par un administrateur dont la session est en français : l'auteur reçoit de l'anglais.
        app()->setLocale('fr');
        EditorialMailer::notify('stage_changed', $s, ['stage' => Submission::STAGE_IN_REVIEW]);
        $n = DatabaseNotification::where('notifiable_id', $author->id)->first();
        $this->assertSame('Your article is under review', $n->data['title']);
        $this->assertStringContainsString('has moved to peer review', $n->data['body']);
        $this->assertSame('fr', app()->getLocale());
        Mail::assertSent(NotificationMail::class, function (NotificationMail $m) use ($author) {
            $rendered = $m->render();

            return $m->hasTo($author->email) && $m->locale === 'en'
                && str_contains($rendered, 'Hello Kossi,') && str_contains($rendered, 'The Tɩ́ɩ́ŋá editorial team')
                && str_contains(Locale::with($m->locale, fn () => $m->envelope()->subject), 'Your article is under review');
        });

        // La rédaction, en français, reçoit du français.
        app()->setLocale('en');
        EditorialMailer::notify('submission_received', $s);
        $staffNotification = DatabaseNotification::where('notifiable_id', $admin->id)->first();
        $this->assertStringStartsWith('Nouvelle soumission', $staffNotification->data['body']);
        app()->setLocale('fr');
    }

    public function test_invitation_d_evaluation_dans_la_langue_de_l_evaluateur(): void
    {
        Mail::fake();
        $reviewer = $this->user('reviewer', ['locale' => 'en', 'firstname' => 'Ewe']);
        $author = $this->user('author');
        $s = Submission::factory()->create(['user_id' => $author->id, 'stage' => 'in_review', 'matricule' => 'TINGA-2026-0003', 'discipline_id' => $this->discipline->id, 'stage_changed_at' => now(), 'submitted_at' => now()]);
        $a = ReviewAssignment::create(['submission_id' => $s->id, 'reviewer_id' => $reviewer->id, 'status' => 'invited', 'due_at' => '2026-05-12']);
        EditorialMailer::notify('reviewer_invited', $s, ['assignment' => $a]);
        Mail::assertSent(ReviewerInvitation::class, function (ReviewerInvitation $m) {
            $body = $m->render();

            return $m->locale === 'en' && str_contains($body, 'Hello Ewe,') && str_contains($body, 'Review due date: 12 May 2026')
                && str_contains(Locale::with($m->locale, fn () => $m->envelope()->subject), 'Invitation to review an article');
        });
    }

    public function test_courriel_francais_pour_un_destinataire_francais(): void
    {
        Mail::fake();
        $author = $this->user('author', ['locale' => 'fr', 'firstname' => 'Kossi']);
        $s = Submission::factory()->create(['user_id' => $author->id, 'stage' => 'received', 'matricule' => 'TINGA-2026-0004', 'discipline_id' => $this->discipline->id, 'stage_changed_at' => now(), 'submitted_at' => now()]);
        EditorialMailer::notify('stage_changed', $s, ['stage' => Submission::STAGE_IN_REVIEW]);
        Mail::assertSent(NotificationMail::class, fn (NotificationMail $m) => $m->locale === 'fr'
            && str_contains($m->render(), 'Bonjour Kossi,') && str_contains($m->render(), 'Votre soumission TINGA-2026-0004'));
    }

    public function test_page_404_en_anglais_avec_session_en(): void
    {
        $this->withSession([Locale::SESSION_KEY => 'en'])->get('/nimportequoi')
            ->assertNotFound()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Back to the home page')
            ->assertDontSee('Retour à l\'accueil', false);
    }

    public function test_page_404_en_francais_par_defaut(): void
    {
        $this->get('/nimportequoi')
            ->assertNotFound()
            ->assertSee('Retour à l\'accueil', false)
            ->assertDontSee('Back to the home page');
    }

    public function test_fiche_de_la_revue_et_titre_de_la_revue_en_anglais(): void
    {
        $this->withSession([Locale::SESSION_KEY => 'en'])->get('/')
            ->assertOk()->assertSee('Languages')->assertSee('French, English, German');
        $this->withSession([Locale::SESSION_KEY => 'en'])->get(route('v2.about'))
            ->assertOk()->assertDontSee('À propos de');
    }

    public function test_message_de_succes_du_profil_dans_la_nouvelle_langue(): void
    {
        $u = $this->user('author');
        $this->actingAs($u)->post(route('espace.profile.update'), [
            'firstname' => 'Ama', 'lastname' => 'Test', 'locale' => 'en',
        ])->assertRedirect();
        $this->assertSame('Your profile is saved.', session('success'));
    }
}
