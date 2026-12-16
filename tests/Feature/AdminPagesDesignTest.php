<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Issue #16 : administration en design v2 (SQLite en mémoire).
 * Pour chaque page : v1 par défaut, v2 quand le flag est actif, même statut HTTP ;
 * les hooks JS de l'inventaire (docs/design-v2-admin-selecteurs.md) sont présents ;
 * les écritures (POST/DELETE) produisent les mêmes données dans les deux designs.
 */
class AdminPagesDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Journal $journal;

    private Volume $volume;

    private Issue $issue;

    private Discipline $discipline;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'assets/images/logo.png']);
        $this->volume = Volume::create(['title' => 'Volume 1', 'description' => 'v', 'year' => '2024', 'journal_id' => $this->journal->id]);
        $this->issue = Issue::create(['title' => 'N1', 'description' => 'n', 'publication_date' => '2024-06-30', 'volume_id' => $this->volume->id]);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $this->journal->id]);

        $this->admin = User::create([
            'firstname' => 'Ama', 'lastname' => 'ADMIN', 'email' => 'admin@example.test',
            'username' => 'ama', 'password' => Str::random(40),
        ]);
        $this->admin->assignRole('admin');

        $this->article = $this->makeArticle('Un article soumis', 'S1', 'SUBMITTED', 'VALID');
        $this->makeArticle('Un brouillon', 'D1', 'DRAFT', 'INVALID');
        $this->makeArticle('Un article publié', 'P1', 'PUBLISHED', 'VALID');
    }

    private function makeArticle(string $title, string $matricule, string $status, string $state): Article
    {
        $article = Article::create([
            'title' => $title, 'abstract' => 'Résumé de « '.$title.' ».', 'en_abstract' => 'Abstract',
            'keywords' => 'kabɩyɛ', 'doi' => '10.5281/'.$matricule, 'matricule' => $matricule,
            'status' => $status, 'state' => $state, 'publication_date' => '2024-06-30 10:00:00',
            'issue_id' => $this->issue->id, 'discipline_id' => $this->discipline->id, 'user_id' => $this->admin->id,
        ]);
        ArticleUser::create(['article_id' => $article->id, 'user_id' => $this->admin->id, 'role' => 'author']);

        return $article;
    }

    /** Remplace {M} par le matricule réel de l'article de test. */
    private function url(string $url): string
    {
        return str_replace('{M}', $this->article->matricule, $url);
    }

    /** [url, vue v1, vue v2]. Les URL des articles sont complétées dans pages(). */
    public static function pages(): array
    {
        return [
            'articles brouillons' => ['/admin/articles/list', 'pages.admin.articles.index'],
            'articles soumis' => ['/admin/articles/list/SUBMITTED', 'pages.admin.articles.index'],
            'articles publiés' => ['/admin/articles/list/PUBLISHED', 'pages.admin.articles.index'],
            'utilisateurs' => ['/admin/users/list', 'pages.admin.user.index'],
            'disciplines' => ['/admin/disciplines/list', 'pages.admin.disciplines.index'],
            'volumes' => ['/admin/volumes/list', 'pages.admin.volumes.index'],
            'numéros' => ['/admin/issues/list/1', 'pages.admin.issues.index'],
            'compte' => ['/admin/account/settings', 'pages.admin.account.settings'],
            'article métadonnées' => ['/admin/articles/view/metadata/{M}', 'pages.admin.articles.view.forms.metadata'],
            'article fichiers' => ['/admin/articles/view/files/{M}', 'pages.admin.articles.view.forms.files'],
            'article auteurs' => ['/admin/articles/view/authors/{M}', 'pages.admin.articles.view.forms.authors'],
        ];
    }

    /** @dataProvider pages */
    public function test_v1_par_defaut(string $url, string $view): void
    {
        config(['tinga.design_v2' => false]);
        $url = $this->url($url);

        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertViewIs($view)
            ->assertDontSee('tg-v2', false);
    }

    /** @dataProvider pages */
    public function test_v2_actif_meme_statut_et_vue_v2(string $url, string $view): void
    {
        config(['tinga.design_v2' => true]);
        $url = $this->url($url);

        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertViewIs('v2.'.$view)
            ->assertSee('tg-v2', false)
            ->assertSee('noindex', false)
            ->assertSee('Voir le site')
            ->assertSee('assets/css/v2/admin.css', false)
            ->assertSee('assets/js/v2/admin.js', false)
            ->assertSee('app-js/modules.js', false)
            ->assertDontSee('bootstrap', false)
            ->assertDontSee('href="#"', false); // aucun lien mort
    }

    /** @dataProvider pages */
    public function test_invite_redirige_vers_login_dans_les_deux_designs(string $url): void
    {
        foreach ([false, true] as $v2) {
            config(['tinga.design_v2' => $v2]);
            $this->get($this->url($url))->assertRedirect('/login');
        }
    }

    public function test_hooks_disciplines(): void
    {
        config(['tinga.design_v2' => true]);
        $id = $this->discipline->id;

        $this->actingAs($this->admin)->get('/admin/disciplines/list')
            ->assertSee('id="searchForm"', false)
            ->assertSee('data-model-url="'.route('admin.disciplines.list').'"', false)
            ->assertSee('id="searchBtn"', false)
            ->assertSee('id="sortOrder"', false)
            ->assertSee('data-name="sort_order"', false)
            ->assertSee('id="modelAddForm"', false)
            ->assertSee('data-model-add-url="'.route('admin.disciplines.store').'"', false)
            ->assertSee('id="modelAddBtn"', false)
            ->assertSee('name="journal_id"', false)
            ->assertSee('class="modelUpdateForm"', false)
            ->assertSee('data-model-update-url="'.route('admin.disciplines.update').'"', false)
            ->assertSee('modelUpdateBtn', false)
            ->assertSee('name="discipline_id" value="'.$id.'"', false)
            ->assertSee('modelDeleteBtn', false)
            ->assertSee('data-model-action="delete"', false)
            ->assertSee('data-model-delete-url="'.route('admin.disciplines.delete', $id).'"', false)
            ->assertSee('data-model-parent-selector="li.parent"', false)
            ->assertSee('class="model-value"', false)
            ->assertSee('data-toggle="modal"', false)
            ->assertSee('data-target="#UpdateDisciplineModal'.$id.'"', false)
            ->assertSee('id="UpdateDisciplineModal'.$id.'"', false)
            ->assertSee('data-dismiss="modal"', false)
            ->assertSee('class="indicateur d-none"', false)
            ->assertSee('class="normal-status"', false)
            ->assertSee('app-js/crud/delete.js', false)
            ->assertSee('app-js/filter/filter.js', false);
    }

    public function test_hooks_volumes_avec_avertissement_de_suppression(): void
    {
        config(['tinga.design_v2' => true]);

        $this->actingAs($this->admin)->get('/admin/volumes/list')
            ->assertSee('data-model-delete-url="'.route('admin.volumes.delete', $this->volume->id).'"', false)
            ->assertSee('data-model-delete-warning="Attention : un volume qui contient des numéros ne peut pas être supprimé', false)
            ->assertSee('id="sortBy"', false)
            ->assertSee('name="sort_by"', false)
            ->assertSee('data-model-add-url="'.route('admin.volumes.store').'"', false);

        config(['tinga.design_v2' => false]);
        $this->get('/admin/volumes/list')->assertDontSee('data-model-delete-warning', false);
    }

    public function test_hooks_numeros_utilisateurs_et_compte(): void
    {
        config(['tinga.design_v2' => true]);
        $this->actingAs($this->admin);

        $this->get('/admin/issues/list/'.$this->volume->id)
            ->assertSee('data-model-add-url="'.route('admin.issues.store').'"', false)
            ->assertSee('name="volume_id" value="'.$this->volume->id.'"', false)
            ->assertSee('data-model-delete-url="'.route('admin.issues.delete', $this->issue->id).'"', false)
            ->assertSee('name="publication_date"', false);

        $this->get('/admin/users/list')
            ->assertSee('data-model-add-url="'.route('admin.users.store').'"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="role"', false)
            ->assertSee('data-model-delete-url="'.route('admin.users.delete', $this->admin->id).'"', false);

        $this->get('/admin/account/settings')
            ->assertSee('data-model-update-url="'.route('admin.account.update.info').'"', false)
            ->assertSee('data-model-update-url="'.route('admin.account.update.password').'"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="new_password_confirmation"', false)
            ->assertSee('app-js/crud/put.js', false);
    }

    public function test_hooks_pages_article(): void
    {
        config(['tinga.design_v2' => true]);
        $this->actingAs($this->admin);

        $this->get('/admin/articles/view/metadata/'.$this->article->matricule)
            ->assertSee('id="articleMetadataForm"', false)
            ->assertSee('id="articleMetadataBtn"', false)
            ->assertSee('data-store-url="'.route('admin.articles.store.metadata').'"', false)
            ->assertSee('name="article_id"', false)
            ->assertSee('name="discipline"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('id="submitArticleForm"', false)
            ->assertSee('id="submitArticleBtn"', false)
            ->assertSee('app-js/admin/article/submit.js', false);

        $this->get('/admin/articles/view/files/'.$this->article->matricule)
            ->assertSee('id="articleFilesForm"', false)
            ->assertSee('id="articleFilesBtn"', false)
            ->assertSee('data-store-url="'.route('admin.articles.store.files').'"', false)
            ->assertSee('name="image"', false)
            ->assertSee('name="files[]"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertDontSee('filepond', false);

        $this->get('/admin/articles/view/authors/'.$this->article->matricule)
            ->assertSee('data-model-update-url="'.route('admin.articles.store.author.sync').'"', false)
            ->assertSee('data-model-add-url="'.route('admin.articles.store.author.createSync').'"', false)
            ->assertSee('name="user_id"', false)
            ->assertSee('data-model-delete-url="'.route('admin.articles.author.detach', ArticleUser::first()->id).'"', false)
            ->assertDontSee('select2', false);
    }

    public function test_liste_articles_soumis_v2_conserve_les_actions(): void
    {
        config(['tinga.design_v2' => true]);

        $this->actingAs($this->admin)->get('/admin/articles/list/SUBMITTED')
            ->assertSee(route('admin.articles.publish', $this->article->id), false)
            ->assertSee('data-model-delete-url="'.route('admin.articles.delete', $this->article->id).'"', false)
            ->assertSee(route('admin.articles.view.metadata', $this->article->matricule), false);
    }

    /** Exécute $action en v1 puis en v2 ; retourne [résultat v1, résultat v2]. */
    private function inBothDesigns(callable $action): array
    {
        $this->actingAs($this->admin);
        $out = [];
        foreach ([false, true] as $v2) {
            config(['tinga.design_v2' => $v2]);
            $out[] = $action($v2);
        }

        return $out;
    }

    public function test_discipline_donnees_identiques(): void
    {
        [$a, $b] = $this->inBothDesigns(function ($v2) {
            $name = 'Disc '.($v2 ? 'v2' : 'v1');
            $this->postJson('/admin/disciplines/store', ['name' => $name, 'description' => 'D', 'journal_id' => $this->journal->id])->assertOk()->assertJson(['ok' => true]);
            $d = Discipline::where('name', $name)->firstOrFail();
            $this->postJson('/admin/disciplines/update', ['discipline_id' => $d->id, 'name' => $name.' modifiée', 'description' => 'E'])->assertOk()->assertJson(['ok' => true]);

            return $d->fresh()->only(['description', 'journal_id']) + ['name' => str_replace($v2 ? 'v2' : 'v1', 'X', $d->fresh()->name), 'id' => $d->id];
        });
        $this->assertSame(Arr::except($a, 'id'), Arr::except($b, 'id'));

        foreach ([$a, $b] as $row) {
            $this->deleteJson('/admin/disciplines/delete/'.$row['id'])->assertOk()->assertJson(['ok' => true]);
            $this->assertNull(Discipline::find($row['id']));
        }
    }

    public function test_volume_donnees_identiques(): void
    {
        $rows = $this->inBothDesigns(function ($v2) {
            $title = 'V'.($v2 ? '2' : '1');
            $this->postJson('/admin/volumes/store', ['title' => $title, 'year' => '2030', 'journal_id' => $this->journal->id])->assertOk()->assertJson(['ok' => true]);
            $v = Volume::where('title', $title)->firstOrFail();
            $this->postJson('/admin/volumes/update', ['volume_id' => $v->id, 'title' => $title.'b', 'year' => '2031'])->assertOk()->assertJson(['ok' => true]);

            return $v->fresh();
        });
        $this->assertSame($rows[0]->year, $rows[1]->year);
        $this->assertSame('2031', $rows[0]->year);
        $this->assertSame($rows[0]->journal_id, $rows[1]->journal_id);

        foreach ($rows as $v) {
            $this->deleteJson('/admin/volumes/delete/'.$v->id)->assertOk()->assertJson(['ok' => true]);
            $this->assertNull(Volume::find($v->id));
        }
        // Un volume qui contient des numéros ne peut pas être supprimé (garde du contrôleur).
        $this->deleteJson('/admin/volumes/delete/'.$this->volume->id)->assertOk()->assertJson(['ok' => false]);
        $this->assertNotNull(Volume::find($this->volume->id));
    }

    public function test_numero_donnees_identiques(): void
    {
        $rows = $this->inBothDesigns(function ($v2) {
            $title = 'No'.($v2 ? '2' : '1');
            $this->postJson('/admin/issues/store', ['title' => $title, 'publication_date' => '2025-01-15', 'volume_id' => $this->volume->id])->assertOk()->assertJson(['ok' => true]);
            $i = Issue::where('title', $title)->firstOrFail();
            $this->postJson('/admin/issues/update', ['issue_id' => $i->id, 'title' => $title.'b', 'publication_date' => '2025-02-20'])->assertOk()->assertJson(['ok' => true]);

            return $i->fresh();
        });
        $this->assertEquals($rows[0]->publication_date, $rows[1]->publication_date);
        $this->assertSame($rows[0]->volume_id, $rows[1]->volume_id);

        foreach ($rows as $i) {
            $this->deleteJson('/admin/issues/delete/'.$i->id)->assertOk()->assertJson(['ok' => true]);
            $this->assertNull(Issue::find($i->id));
        }
    }

    public function test_utilisateur_donnees_identiques(): void
    {
        $rows = $this->inBothDesigns(function ($v2) {
            $email = 'new'.($v2 ? '2' : '1').'@example.test';
            $this->postJson('/admin/users/store', [
                'lastname' => 'DUPONT', 'firstname' => 'Awa', 'email' => $email, 'role' => 'author',
                'password' => 'motdepasse-test1', 'password_confirmation' => 'motdepasse-test1',
            ])->assertOk()->assertJson(['ok' => true]);
            $u = User::where('email', $email)->firstOrFail();
            $this->postJson('/admin/users/update', ['user_id' => $u->id, 'lastname' => 'MARTIN', 'firstname' => 'Awa', 'email' => $email, 'role' => 'reviewer'])->assertOk()->assertJson(['ok' => true]);

            return $u->fresh();
        });
        $this->assertSame($rows[0]->lastname, $rows[1]->lastname);
        $this->assertSame('MARTIN', $rows[0]->lastname);
        $this->assertSame($rows[0]->getRoleNames()->all(), $rows[1]->getRoleNames()->all());
        $this->assertSame(['reviewer'], $rows[0]->getRoleNames()->all());

        foreach ($rows as $u) {
            $this->deleteJson('/admin/users/delete/'.$u->id)->assertOk()->assertJson(['ok' => true]);
            $this->assertNull(User::find($u->id));
        }
    }
}
