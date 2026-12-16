<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Issue #39 : publier / dépublier doivent être des actions POST protégées. */
class AdminPublierPostTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $journal = Journal::create(['title' => 'Revue', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'assets/images/logo.png']);
        $volume = Volume::create(['title' => 'Volume 1', 'description' => 'v', 'year' => '2024', 'journal_id' => $journal->id]);
        $issue = Issue::create(['title' => 'Numéro', 'description' => 'n', 'publication_date' => '2025-06-30', 'volume_id' => $volume->id]);
        $discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->admin = User::create([
            'firstname' => 'Ama', 'lastname' => 'ADMIN', 'email' => 'admin@example.test',
            'username' => 'ama', 'password' => Str::random(40),
        ]);
        $this->admin->assignRole('admin');
        $this->article = Article::create([
            'title' => 'Un article', 'abstract' => 'Résumé', 'matricule' => 'EX1', 'status' => 'SUBMITTED', 'state' => 'VALID',
            'issue_id' => $issue->id, 'discipline_id' => $discipline->id, 'user_id' => $this->admin->id,
        ]);
    }

    public function test_post_publie_puis_depublie_avec_message(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.articles.publish', $this->article->id))
            ->assertRedirect(route('admin.articles.list', 'PUBLISHED'))
            ->assertSessionHas('success');
        $this->assertSame('PUBLISHED', $this->article->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('admin.articles.hide', $this->article->id))
            ->assertRedirect(route('admin.articles.list', 'SUBMITTED'))
            ->assertSessionHas('success');
        $this->assertSame('SUBMITTED', $this->article->fresh()->status);
    }

    public function test_get_ne_change_plus_l_etat(): void
    {
        $this->actingAs($this->admin)->get('/admin/articles/publish/'.$this->article->id)->assertStatus(404);
        $this->assertSame('SUBMITTED', $this->article->fresh()->status);

        $this->article->update(['status' => 'PUBLISHED']);
        $this->actingAs($this->admin)->get('/admin/articles/hide/'.$this->article->id)->assertStatus(404);
        $this->assertSame('PUBLISHED', $this->article->fresh()->status);
    }

    public function test_non_admin_refuse(): void
    {
        $user = User::create([
            'firstname' => 'Kofi', 'lastname' => 'AUTEUR', 'email' => 'auteur@example.test',
            'username' => 'kofi', 'password' => Str::random(40),
        ]);
        $this->actingAs($user)->post(route('admin.articles.publish', $this->article->id))->assertForbidden();
        $this->post('/logout');
        $this->assertSame('SUBMITTED', $this->article->fresh()->status);
    }

    public function test_visiteur_non_connecte_ne_publie_pas(): void
    {
        $this->post(route('admin.articles.publish', $this->article->id))->assertRedirect();
        $this->assertSame('SUBMITTED', $this->article->fresh()->status);
    }

    public function test_csrf_exige_hors_mode_test(): void
    {
        $this->actingAs($this->admin);
        $this->app['env'] = 'production';
        // Le middleware CSRF ne se désactive qu'en console/test : on force le contrôle.
        $this->app->instance('running_unit_tests', false);
        $this->post(route('admin.articles.publish', $this->article->id))->assertStatus(419);
        $this->assertSame('SUBMITTED', $this->article->fresh()->status);
    }

    /** @dataProvider designs */
    public function test_les_vues_admin_utilisent_un_formulaire_post(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $this->actingAs($this->admin)
            ->get(route('admin.articles.list', 'SUBMITTED'))
            ->assertOk()
            ->assertSee('<form method="POST" action="'.route('admin.articles.publish', $this->article->id).'"', false);

        $this->article->update(['status' => 'PUBLISHED']);
        $this->get(route('admin.articles.list', 'PUBLISHED'))
            ->assertOk()
            ->assertSee('<form method="POST" action="'.route('admin.articles.hide', $this->article->id).'"', false);
    }

    /** @dataProvider designs */
    public function test_bouton_cacher_reserve_aux_admin_et_managers(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $this->article->update(['status' => 'PUBLISHED']);
        $url = route('web.articles.show', $this->article->id);
        $hide = route('admin.articles.hide', $this->article->id);

        $auteur = User::create([
            'firstname' => 'Kofi', 'lastname' => 'AUTEUR', 'email' => 'auteur2@example.test',
            'username' => 'kofi2', 'password' => Str::random(40),
        ]);
        $auteur->assignRole('author');
        $this->actingAs($auteur)->get($url)->assertOk()->assertDontSee($hide, false);

        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee($hide, false);

        $manager = User::create([
            'firstname' => 'Yao', 'lastname' => 'MANAGER', 'email' => 'manager@example.test',
            'username' => 'yao', 'password' => Str::random(40),
        ]);
        $manager->assignRole('manager');
        $this->actingAs($manager)->get($url)->assertOk()->assertSee($hide, false);
    }

    public static function designs(): array
    {
        return ['v1' => [false], 'v2' => [true]];
    }
}
