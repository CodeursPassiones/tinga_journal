<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Discipline;
use App\Models\File;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Issue #15 : pages publiques en design v2 (SQLite en mémoire).
 * Pour chaque page : v1 par défaut, v2 quand le flag est actif, même statut HTTP.
 */
class PublicPagesDesignTest extends TestCase
{
    use RefreshDatabase;

    private Article $article;

    private File $file;

    protected function setUp(): void
    {
        parent::setUp();

        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'assets/images/logo.png']);
        $volume = Volume::create(['title' => 'Volume 1', 'description' => 'v', 'year' => '2024', 'journal_id' => $journal->id]);
        $issue = Issue::create(['title' => 'N1', 'description' => 'n', 'publication_date' => '2024-06-30', 'volume_id' => $volume->id]);
        $discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $author = User::create(['firstname' => 'Kokou', 'lastname' => 'ATCHA', 'email' => 'kokou@example.test', 'username' => 'kokou', 'password' => 'secret']);

        $this->article = $this->makeArticle($issue, $discipline, $author, 'La variation tonale du kabɩyɛ', 'A1');
        $this->makeArticle($issue, $discipline, $author, 'Poétique de l’espace', 'A2');
        $this->makeArticle($issue, $discipline, $author, 'Syntaxe de la digression', 'A3');

        $this->file = File::create([
            'mime_type' => 'application/pdf',
            'path' => 'storage/files/article-1.pdf',
            'url' => 'files/article-1.pdf',
            'name' => 'article-1.pdf',
            'description' => 'PDF',
            'article_id' => $this->article->id,
        ]);
    }

    private function makeArticle(Issue $issue, Discipline $discipline, User $author, string $title, string $matricule): Article
    {
        $article = Article::create([
            'title' => $title,
            'abstract' => 'Résumé de « '.$title.' ».',
            'en_abstract' => 'Tonal variation under contact.',
            'keywords' => 'kabɩyɛ, tonologie',
            'doi' => '10.5281/'.$matricule,
            'matricule' => $matricule,
            'status' => 'PUBLISHED',
            'state' => 'VALID',
            'publication_date' => '2024-06-30 10:00:00',
            'issue_id' => $issue->id,
            'discipline_id' => $discipline->id,
            'user_id' => $author->id,
        ]);
        ArticleUser::create(['article_id' => $article->id, 'user_id' => $author->id, 'role' => 'author']);

        return $article;
    }

    /** [url, vue v1, vue v2, statut]. Vues à null : page d'erreur rendue par le gestionnaire d'exceptions (pas de vue dans la réponse). */
    public static function pages(): array
    {
        return [
            'accueil' => ['/', 'pages.web.home.index', 'v2.pages.web.home.index', 200],
            'articles' => ['/web/articles/list', 'pages.web.articles.index', 'v2.pages.web.articles.index', 200],
            'article' => ['/web/articles/d%C3%A9tails/1', 'pages.web.articles.show', 'v2.pages.web.articles.show', 200],
            'volumes' => ['/web/volumes/list', 'pages.web.issues.volumes', 'v2.pages.web.issues.volumes', 200],
            'numéros' => ['/web/issues/list/1', 'pages.web.issues.index', 'v2.pages.web.issues.index', 200],
            'à propos' => ['/web/administration/about', 'pages.web.about.index', 'v2.pages.web.about.index', 200],
            'rédaction' => ['/web/administration/redaction', 'pages.web.normes.redaction', 'v2.pages.web.normes.redaction', 200],
            'gestion' => ['/web/administration/gestion', 'pages.web.normes.gestion', 'v2.pages.web.normes.gestion', 200],
            'scientifique' => ['/web/administration/scientifique', 'pages.web.normes.scientifique', 'v2.pages.web.normes.scientifique', 200],
            'normes' => ['/web/instructions/normes', 'pages.web.normes.index', 'v2.pages.web.normes.index', 200],
            'rapporteurs' => ['/web/instructions/rapporteurs', 'pages.web.normes.rapporteurs', 'v2.pages.web.normes.rapporteurs', 200],
            'article introuvable' => ['/web/articles/d%C3%A9tails/999', 'errors.404', 'v2.errors.404', 404],
            'numéros d’un volume introuvable' => ['/web/issues/list/999', 'errors.404', 'v2.errors.404', 404],
            'url inconnue' => ['/une/page/inconnue', null, null, 404],
        ];
    }

    /** @dataProvider pages */
    public function test_v1_par_defaut(string $url, ?string $v1, ?string $v2, int $status): void
    {
        config(['tinga.design_v2' => false]);

        $response = $this->get($url)->assertStatus($status)->assertDontSee('tg-v2', false);
        $v1 === null ? $response->assertSee('sj-404error', false) : $response->assertViewIs($v1);
    }

    /** @dataProvider pages */
    public function test_v2_quand_actif(string $url, ?string $v1, ?string $v2, int $status): void
    {
        config(['tinga.design_v2' => true]);

        $response = $this->get($url)->assertStatus($status);
        $v2 === null ? $response->assertSee('tg-error-code', false) : $response->assertViewIs($v2);
        $response
            ->assertSee('class="tg-v2"', false)
            ->assertSee('assets/css/v2/site.css', false);

        // Aucun lien mort et aucune page inexistante dans la navigation.
        $html = $response->getContent();
        $this->assertStringNotContainsString('href="#"', $html);
        foreach (['Événements', 'Actualités', 'English'] as $absent) { // entrées « Soumettre » et « Contact » : lot C (#49)
            $this->assertStringNotContainsString($absent, $html);
        }
    }

    public function test_v2_statut_identique_a_v1_pour_toutes_les_pages(): void
    {
        foreach (self::pages() as $name => [$url, , , $status]) {
            config(['tinga.design_v2' => false]);
            $v1 = $this->get($url)->getStatusCode();
            config(['tinga.design_v2' => true]);
            $v2 = $this->get($url)->getStatusCode();

            $this->assertSame($v1, $v2, $name);
            $this->assertSame($status, $v2, $name);
        }
    }

    public function test_article_v2_garde_les_balises_seo_et_le_telechargement(): void
    {
        config(['tinga.design_v2' => true]);

        $response = $this->get('/web/articles/d%C3%A9tails/'.$this->article->id)->assertOk();

        $response
            ->assertSee('<meta name="citation_title" content="La variation tonale du kabɩyɛ">', false)
            ->assertSee('<meta name="citation_author" content="ATCHA, Kokou">', false)
            ->assertSee('<meta name="citation_publication_date" content="2024/06/30">', false)
            ->assertSee('<meta name="citation_journal_title" content="Tɩ́ɩ́ŋá">', false)
            ->assertSee('<meta name="citation_volume" content="Volume 1">', false)
            ->assertSee('<meta name="citation_issue" content="N1">', false)
            ->assertSee('<meta name="citation_pdf_url" content="'.asset('storage/files/article-1.pdf').'">', false)
            ->assertSee('<meta name="citation_doi" content="10.5281/A1">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"ScholarlyArticle"', false)
            ->assertSee('<title>La variation tonale du kabɩyɛ | Tɩ́ɩ́ŋá</title>', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('href="'.route('web.files.download', $this->file->id).'"', false)
            ->assertSee('Résumé de « La variation tonale du kabɩyɛ ».', false)
            ->assertSee('Tonal variation under contact.');

        // Mêmes balises SEO en v1 et en v2.
        $tags = fn (string $html) => preg_match_all('/<meta name="citation_[a-z_]+" content="[^"]*">/u', $html, $m) ? $m[0] : [];
        config(['tinga.design_v2' => false]);
        $v1 = $this->get('/web/articles/d%C3%A9tails/'.$this->article->id)->getContent();
        $this->assertSame($tags($v1), $tags($response->getContent()));
    }

    public function test_recherche_de_l_en_tete_utilise_le_filtre_existant(): void
    {
        config(['tinga.design_v2' => true]);

        $this->get('/')->assertOk()
            ->assertSee('method="get" action="'.route('web.articles.list').'"', false)
            ->assertSee('type="search" name="search"', false);

        $this->get('/web/articles/list?search=Syntaxe')->assertOk()
            ->assertSee('Syntaxe de la digression')
            ->assertDontSee('Poétique de l’espace');
    }

    public function test_liste_v2_pagination_et_filtres_conserves(): void
    {
        config(['tinga.design_v2' => true]);

        $response = $this->get('/web/articles/list?limit=1&sort_by=title&sort_order=desc')->assertOk()
            ->assertSee('class="tg-pagination"', false)
            ->assertSee('limit=1', false)
            ->assertSee('page=2', false)
            ->assertSee('Syntaxe de la digression');

        foreach (['searchForm', 'issueForm', 'filterForm', 'filterSubmitBtn', 'filterResetBtn', 'sortBy', 'sortOrder', 'sortLimit', 'name="discipline[]"', 'name="period[]"', 'app-js/web/article/filter.js'] as $hook) {
            $response->assertSee($hook, false);
        }

        // filtre par numéro et canonical/robots identiques à la v1
        $this->get('/web/articles/list?issue_id=1')->assertOk()->assertSee('noindex,follow', false);
    }

    public function test_titres_avec_caracteres_speciaux_sans_transformation_de_casse(): void
    {
        $css = str_replace('text-transform: none', '', file_get_contents(public_path('assets/css/v2/site.css')));
        $this->assertDoesNotMatchRegularExpression('/\.tg-(pagehead|article|hero|featured|prose|person)[^{]*\{[^}]*text-transform/', $css);

        config(['tinga.design_v2' => true]);
        $this->get('/')->assertOk()->assertSee('<h1>Tɩ́ɩ́ŋá</h1>', false);
    }

    public function test_menu_mobile_accessible_et_navigation(): void
    {
        config(['tinga.design_v2' => true]);

        $this->get('/web/volumes/list')->assertOk()
            ->assertSee('aria-controls="tg-nav"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Navigation principale"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('assets/js/v2/site.js', false)
            ->assertSee('LaLD) · Université de Kara')
            ->assertSee('Connexion');
    }

    public function test_pages_d_erreur_http_v2_via_le_gestionnaire(): void
    {
        Route::middleware('web')->get('/__abort/{code}', fn ($code) => abort((int) $code));

        foreach ([403, 404, 500] as $code) {
            config(['tinga.design_v2' => false]);
            $this->get('/__abort/'.$code)->assertStatus($code)->assertSee('sj-404error', false)->assertDontSee('tg-v2', false);

            config(['tinga.design_v2' => true]);
            $this->get('/__abort/'.$code)->assertStatus($code)->assertSee('class="tg-v2"', false)
                ->assertSee('tg-error-code', false);
        }

        // Un code sans vue v2 retombe sur le comportement d'origine.
        config(['tinga.design_v2' => true]);
        $this->get('/__abort/503')->assertStatus(503);
    }
}
