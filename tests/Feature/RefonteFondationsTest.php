<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\Event;
use App\Models\JournalSetting;
use App\Models\News;
use App\Models\Review;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Refonte 0 (#46) : schéma, rôles, middleware design.v2, connexion multi-rôles,
 * coque de l'espace, menus, paramètres de la revue.
 */
class RefonteFondationsTest extends TestCase
{
    use RefreshDatabase;

    private const MDP = 'mot-de-passe-de-test-refonte';

    private function user(string $role, string $email = null): User
    {
        $user = User::create([
            'firstname' => 'Ama', 'lastname' => 'Test', 'username' => $email ?? $role,
            'email' => $email ?? $role.'@refonte.test', 'password' => Hash::make(self::MDP),
        ]);
        $user->assignRole($role);

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    // --- Schéma ---------------------------------------------------------------------------

    public function test_toutes_les_tables_et_colonnes_de_la_refonte_existent(): void
    {
        foreach ([
            'calls', 'news', 'events', 'event_speakers', 'event_attachments', 'contact_messages', 'committees',
            'committee_members', 'documents', 'journal_settings', 'submissions', 'submission_files',
            'submission_events', 'review_assignments', 'reviews', 'submission_messages', 'notifications',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "table $table");
        }

        $this->assertTrue(Schema::hasColumns('users', ['institution', 'status', 'invited_at', 'accepted_terms_at', 'locale', 'orcid', 'bio']));
        $this->assertTrue(Schema::hasColumns('issues', ['type', 'director', 'cover_path', 'full_pdf_path', 'full_pdf_size', 'doi', 'status', 'published_label', 'description']));
        $this->assertTrue(Schema::hasColumn('volumes', 'cover_path'));
        $this->assertTrue(Schema::hasColumns('articles', ['title_en', 'language', 'pages', 'received_at', 'accepted_at', 'submission_id', 'order_in_issue', 'doi_registered_at', 'body']));
        $this->assertTrue(Schema::hasColumns('article_users', ['order', 'affiliation']));
    }

    public function test_les_donnees_existantes_gardent_des_valeurs_par_defaut_sures(): void
    {
        $user = User::factory()->create();
        $this->assertSame('active', $user->fresh()->status);
    }

    public function test_les_migrations_additives_sont_rejouables(): void
    {
        foreach (glob(database_path('migrations/2026_12_15_*.php')) as $file) {
            $migration = require $file;
            $migration->up(); // ne doit ni échouer ni dupliquer
        }
        $this->assertSame(1, Role::where('name', 'manager')->count());
    }

    public function test_les_fabriques_et_relations_fonctionnent(): void
    {
        $submission = Submission::factory()->create();
        $assignment = ReviewAssignment::factory()->create(['submission_id' => $submission->id]);
        $review = Review::factory()->create(['assignment_id' => $assignment->id]);

        $this->assertTrue($review->assignment->submission->is($submission));
        $this->assertSame('Reçue', $submission->stageLabel());
        $this->assertTrue($submission->canTransitionTo(Submission::STAGE_IN_REVIEW));
        $this->assertFalse($submission->canTransitionTo(Submission::STAGE_PUBLISHED));
        $this->assertSame('ok', $submission->delayLevel());
        $this->assertSame(1, Submission::ownedBy($submission->user_id)->count());
    }

    public function test_delai_par_etape_ambre_puis_rouge(): void
    {
        config(['tinga.workflow.stage_days' => 30]);
        $s = Submission::factory()->create(['stage_changed_at' => now()->subDays(20)]);
        $this->assertSame('warn', $s->delayLevel());
        $s->update(['stage_changed_at' => now()->subDays(40)]);
        $this->assertSame('late', $s->fresh()->delayLevel());
        $this->assertSame(1, Submission::late()->count());
    }

    public function test_scopes_des_contenus(): void
    {
        Call::factory()->create(['deadline' => now()->addDays(5)->toDateString()]);
        Call::factory()->create(['deadline' => now()->subDays(5)->toDateString()]);
        Call::factory()->create(['status' => Call::STATUS_DRAFT]);
        $this->assertSame(1, Call::open()->count());
        $this->assertSame(1, Call::closed()->count());

        News::factory()->create();
        News::factory()->create(['status' => News::STATUS_DRAFT]);
        News::factory()->create(['published_at' => now()->addDay()]);
        $this->assertSame(1, News::published()->count());

        Event::factory()->create(['starts_at' => now()->addDay(), 'ends_at' => null]);
        Event::factory()->create(['starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(2)]);
        $this->assertSame(1, Event::upcoming()->count());
        $this->assertSame(1, Event::past()->count());
    }

    public function test_slug_genere_et_unique(): void
    {
        $a = News::create(['title' => 'Parution du numéro 3']);
        $b = News::create(['title' => 'Parution du numéro 3']);
        $this->assertSame('parution-du-numero-3', $a->slug);
        $this->assertSame('parution-du-numero-3-2', $b->slug);
    }

    // --- Rôles ----------------------------------------------------------------------------

    public function test_roles_manager_et_reviewer_crees_et_idempotents(): void
    {
        foreach (['manager', 'reviewer'] as $name) {
            $this->assertSame(1, Role::where('name', $name)->where('guard_name', 'web')->count());
        }

        $migration = require database_path('migrations/2026_12_15_100005_refonte_create_manager_and_reviewer_roles.php');
        $roles = Role::count();
        $migration->up();
        $migration->up();
        $this->assertSame($roles, Role::count());
        $this->assertTrue(Role::findByName('manager')->hasPermissionTo('gérer-contenus'));
        $this->assertFalse(Role::findByName('manager')->hasPermissionTo('décider-soumission'));
    }

    // --- Middleware design.v2 et routes/v2 ------------------------------------------------

    public function test_fichiers_de_routes_v2_charges_avec_design_v2(): void
    {
        $route = Route::getRoutes()->getByName('espace.dashboard');
        $this->assertNotNull($route);
        $this->assertContains('design.v2', $route->gatherMiddleware());
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_espace_404_quand_le_flag_est_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $this->actingAs($this->user('admin'))->get('/espace')->assertNotFound();
    }

    public function test_espace_200_quand_le_flag_est_actif(): void
    {
        config(['tinga.design_v2' => true]);
        $this->actingAs($this->user('author'))->get('/espace')->assertOk()->assertSee('Mon espace', false);
    }

    public function test_espace_exige_une_connexion(): void
    {
        config(['tinga.design_v2' => true]);
        $this->get('/espace')->assertRedirect('/login');
    }

    public function test_apercu_design_v2_honore_en_local_seulement(): void
    {
        config(['tinga.design_v2' => false]);
        $auteur = $this->user('author');

        $this->app['env'] = 'production';
        $this->actingAs($auteur)->get('/espace?design=v2')->assertNotFound();

        $this->app['env'] = 'local';
        $this->actingAs($auteur)->get('/espace?design=v2')->assertOk();
    }

    public function test_le_middleware_design_v2_s_applique_a_une_route_quelconque(): void
    {
        Route::middleware(['web', 'design.v2'])->get('/_test-v2', fn () => 'ok');

        config(['tinga.design_v2' => false]);
        $this->get('/_test-v2')->assertNotFound();
        config(['tinga.design_v2' => true]);
        $this->get('/_test-v2')->assertOk();
    }

    // --- Connexion multi-rôles ------------------------------------------------------------

    public function test_connexion_auteur_refusee_flag_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $u = $this->user('author');
        foreach (['author', 'manager', 'reviewer'] as $role) {
            $u->syncRoles([$role]);
            $this->postJson('/login', ['email' => $u->email, 'password' => self::MDP])
                ->assertOk()->assertJson(['ok' => false]);
            $this->assertGuest();
        }
    }

    public function test_connexion_acceptee_flag_actif_avec_redirection_vers_l_espace(): void
    {
        config(['tinga.design_v2' => true]);
        foreach (['author', 'manager', 'reviewer', 'admin'] as $role) {
            $u = $this->user($role, $role.'-v2@refonte.test');
            $this->postJson('/login', ['email' => $u->email, 'password' => self::MDP])
                ->assertOk()->assertJson(['ok' => true, 'redirect' => route('espace.dashboard')]);
            $this->assertAuthenticatedAs($u);
            auth()->logout();
        }
    }

    public function test_connexion_refusee_sans_role_flag_actif(): void
    {
        config(['tinga.design_v2' => true]);
        $u = User::create(['firstname' => 'Sans', 'lastname' => 'Rôle', 'email' => 'sans@refonte.test', 'password' => Hash::make(self::MDP)]);
        $this->postJson('/login', ['email' => $u->email, 'password' => self::MDP])->assertJson(['ok' => false]);
        $this->assertGuest();
    }

    public function test_connexion_admin_flag_coupe_sans_redirection_specifique(): void
    {
        config(['tinga.design_v2' => false]);
        $u = $this->user('admin');
        $r = $this->postJson('/login', ['email' => $u->email, 'password' => self::MDP])->assertJson(['ok' => true]);
        $this->assertArrayNotHasKey('redirect', $r->json());
    }

    // --- Accès à l'administration actuelle ------------------------------------------------

    public function test_auteur_et_evaluateur_n_accedent_pas_a_l_administration(): void
    {
        config(['tinga.design_v2' => true]);
        foreach (['author', 'reviewer'] as $role) {
            $this->actingAs($this->user($role, $role.'-adm@refonte.test'))
                ->get(route('admin.articles.list'))->assertForbidden();
        }
    }

    public function test_manager_accede_aux_sections_de_gestion_mais_pas_aux_utilisateurs(): void
    {
        config(['tinga.design_v2' => true]);
        \App\Models\Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'logo.png']);
        $manager = $this->user('manager');
        $this->actingAs($manager);
        $this->get(route('admin.articles.list'))->assertOk();
        $this->get(route('admin.volumes.list'))->assertOk();
        $this->get(route('admin.disciplines.list'))->assertOk();
        $this->get(route('admin.users.list'))->assertForbidden();
    }

    public function test_admin_accede_aux_utilisateurs(): void
    {
        config(['tinga.design_v2' => true]);
        $this->actingAs($this->user('admin'))->get(route('admin.users.list'))->assertOk();
    }

    // --- Menus de l'espace ----------------------------------------------------------------

    public function test_menu_de_l_espace_selon_le_role(): void
    {
        config(['tinga.design_v2' => true]);

        // Seules les entrées dont la route existe sont affichées (ici : tableau de bord, articles, disciplines, volumes, utilisateurs).
        $this->actingAs($this->user('admin'))->get('/espace')
            ->assertOk()->assertSee('Tableau de bord')->assertSee('Utilisateurs &amp; rôles', false)
            ->assertSee('Disciplines')->assertSee('Administration')->assertSee('Mon compte');

        $this->actingAs($this->user('manager'))->get('/espace')
            ->assertOk()->assertSee('Disciplines')->assertSee('Volumes')->assertDontSee('Utilisateurs &amp; rôles', false)->assertSee('Administration');

        $this->actingAs($this->user('reviewer'))->get('/espace')
            ->assertOk()->assertSee('Tableau de bord')->assertDontSee('Disciplines')->assertDontSee('Administration')->assertDontSee('Volumes');

        $this->actingAs($this->user('author'))->get('/espace')
            ->assertOk()->assertSee('Tableau de bord')->assertDontSee('Disciplines')->assertDontSee('Circuit éditorial');
    }

    public function test_une_entree_apparait_quand_la_route_du_lot_existe(): void
    {
        config(['tinga.design_v2' => true]);
        $admin = $this->user('admin');

        // Lot I livré : les entrées « Éditeur d'article » et « Créer un numéro » sont présentes (leurs routes existent).
        $this->assertTrue(Route::has('admin.editor.index'));
        $this->actingAs($admin)->get('/espace')->assertSee('Éditeur d&#039;article', false)->assertSee('Créer un numéro');

        // Une route de lot pas encore livré reste masquée.
        $this->assertNull(\App\Support\Menu::url('admin.lot-inexistant.index'));
        Route::middleware(['web', 'design.v2', 'auth'])->get('/admin/lot-futur', fn () => 'x')->name('admin.lot-futur.index');
        app('router')->getRoutes()->refreshNameLookups();
        $this->assertNotNull(\App\Support\Menu::url('admin.lot-futur.index'));
    }

    public function test_cloche_avec_compteur_de_notifications_non_lues(): void
    {
        config(['tinga.design_v2' => true]);
        $author = $this->user('author');
        $this->actingAs($author)->get('/espace')->assertDontSee('non lues');

        $author->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'test', 'data' => ['m' => 'x'],
        ]);
        $this->actingAs($author)->get('/espace')->assertSee('1 non lues');
    }

    public function test_tableau_de_bord_minimal_par_role(): void
    {
        config(['tinga.design_v2' => true]);
        Submission::factory()->count(2)->create(['stage' => Submission::STAGE_RECEIVED]);

        $this->actingAs($this->user('admin'))->get('/espace')->assertSee('Nouvelles soumissions');
        $this->actingAs($this->user('reviewer'))->get('/espace')->assertSee('Invitations en attente');
        $this->actingAs($this->user('author'))->get('/espace')->assertSee('Mes soumissions');
    }

    // --- Menus publics --------------------------------------------------------------------

    public function test_en_tete_public_v2_repli_sur_les_routes_existantes(): void
    {
        config(['tinga.design_v2' => true]);
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString(route('v2.about'), $html);                 // La revue (lot C, #49)
        $this->assertStringContainsString(route('web.volumes.list'), $html);         // Numéros (repli)
        $this->assertStringContainsString(route('v2.instructions'), $html);          // Auteurs (lot C, #49)
        // « Événements » apparaît dès que la route v2.events.index existe (lot B).
        $this->assertStringContainsString('Soumettre un article', $html);            // lot C, #49
        $this->assertStringContainsString('>Connexion<', $html);
        $this->assertStringContainsString('>Accès<', $html);
        $this->assertStringContainsString('Espace éditorial', $html);
        $this->assertStringContainsString('Flux RSS', $html);                        // lot A (#47) : v2.news.rss existe
    }

    public function test_en_tete_et_pied_utilisent_les_nouvelles_routes_quand_elles_existent(): void
    {
        config(['tinga.design_v2' => true]);
        Route::middleware(['web', 'design.v2'])->group(function () {
            Route::get('/actualites', fn () => 'x')->name('v2.news.index');
            Route::get('/actualites/rss', fn () => 'x')->name('v2.news.rss');
            Route::get('/soumettre', fn () => 'x')->name('v2.submit-info');
            Route::get('/en', fn () => 'x')->name('lang.switch');
        });
        app('router')->getRoutes()->refreshNameLookups();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('>Actualités<', $html);
        $this->assertStringContainsString('Flux RSS', $html);
        $this->assertStringContainsString('Soumettre un article', $html);
        $this->assertStringContainsString('>English<', $html);
    }

    public function test_en_tete_public_connecte_propose_mon_espace(): void
    {
        config(['tinga.design_v2' => true]);
        $this->actingAs($this->user('author'))->get('/')->assertSee('Mon espace')->assertDontSee('>Connexion<', false);
    }

    public function test_site_inchange_quand_le_flag_est_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $this->get('/')->assertOk()->assertDontSee('tg-v2');
    }

    // --- Paramètres de la revue -----------------------------------------------------------

    public function test_parametres_valeurs_par_defaut_du_site(): void
    {
        $this->assertSame('3078-3992', tinga_setting('journal.issn'));
        $this->assertSame('tiingalald@gmail.com', tinga_setting('journal.email'));
        $this->assertCount(3, tinga_setting('journal.phones'));
        $this->assertSame('defaut', tinga_setting('inconnu', 'defaut'));
        $this->assertNull(tinga_setting('inconnu'));
    }

    public function test_parametres_la_base_prime_et_le_cache_est_invalide(): void
    {
        $this->assertSame('3078-3992', tinga_setting('journal.issn')); // met en cache
        JournalSetting::put('journal.issn', '1234-5678');
        $this->assertSame('1234-5678', tinga_setting('journal.issn'));

        JournalSetting::put('journal.phones', ['+228 1', '+228 2']);
        $this->assertSame(['+228 1', '+228 2'], tinga_setting('journal.phones'));

        JournalSetting::where('key', 'journal.issn')->first()->delete();
        $this->assertSame('3078-3992', tinga_setting('journal.issn')); // retour au défaut
    }

    public function test_config_de_la_refonte(): void
    {
        $this->assertSame('', config('tinga.doi_prefix'));
        $this->assertSame(30, config('tinga.workflow.stage_days'));
        $this->assertSame(['fr', 'en', 'de'], array_keys(config('tinga.article_languages')));
        $this->assertSame(20480, config('tinga.max_file_kb.manuscript'));
        $this->assertSame(61440, config('tinga.max_file_kb.issue_pdf'));
    }
}
