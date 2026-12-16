<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Call;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\News;
use App\Models\User;
use App\Models\Volume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Refonte (#9) : accueil v2, liens vers les numéros, page article, pied de page. */
class RefonteAccueilV2Test extends TestCase
{
    use RefreshDatabase;

    private Volume $volume;

    private Discipline $disc;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $j = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->volume = Volume::create(['title' => 'Volume 2', 'description' => 'v', 'year' => '2025', 'journal_id' => $j->id]);
        $this->disc = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $j->id]);
    }

    private function v2(bool $on = true): void
    {
        config(['tinga.design_v2' => $on]);
    }

    private function issue(array $o = []): Issue
    {
        $this->seq++;

        return Issue::create($o + ['title' => 'N'.$this->seq, 'description' => 'Desc', 'publication_date' => '2025-12-01', 'volume_id' => $this->volume->id, 'type' => 'periodical', 'status' => 'published']);
    }

    private function article(Issue $issue, array $o = []): Article
    {
        $this->seq++;
        $author = User::create(['firstname' => 'Kokou', 'lastname' => 'ATCHA', 'email' => 'k'.$this->seq.'@example.test', 'username' => 'k'.$this->seq, 'password' => 'secret']);
        $a = Article::create($o + [
            'title' => 'Article '.$this->seq, 'abstract' => 'Résumé', 'status' => 'PUBLISHED', 'state' => 'VALID',
            'publication_date' => '2025-12-01 10:00:00', 'issue_id' => $issue->id, 'discipline_id' => $this->disc->id, 'user_id' => $author->id,
        ]);
        ArticleUser::create(['article_id' => $a->id, 'user_id' => $author->id, 'role' => 'author', 'order' => 1]);

        return $a;
    }

    public function test_accueil_v2_sans_contenu_ne_plante_pas_et_masque_les_blocs(): void
    {
        $this->v2();
        $r = $this->get('/');
        $r->assertOk();
        $r->assertSee('Tɩ́ɩ́ŋá');
        foreach (['Numéro en cours', 'Actualités récentes', 'Événements à venir', 'Appel à contributions'] as $t) {
            $r->assertDontSee($t);
        }
    }

    public function test_accueil_v2_avec_contenus(): void
    {
        $this->v2();
        $issue = $this->issue();
        $art = $this->article($issue, ['title' => 'Syntaxe de la digression']);
        $call = Call::factory()->create(['title' => 'Traduire les oralités']);
        News::factory()->count(4)->sequence(
            ['title' => 'Actu un', 'published_at' => now()->subDays(4)],
            ['title' => 'Actu deux', 'published_at' => now()->subDays(3)],
            ['title' => 'Actu trois', 'published_at' => now()->subDays(2)],
            ['title' => 'Actu quatre', 'published_at' => now()->subDay()],
        )->create();
        News::factory()->create(['title' => 'Actu brouillon', 'status' => 'draft']);
        Event::factory()->create(['title' => 'Colloque proche', 'starts_at' => now()->addDays(5), 'ends_at' => null]);
        Event::factory()->create(['title' => 'Colloque lointain', 'starts_at' => now()->addDays(50), 'ends_at' => null]);
        Event::factory()->create(['title' => 'Colloque tardif', 'starts_at' => now()->addDays(90), 'ends_at' => null]);
        Event::factory()->create(['title' => 'Colloque passé', 'starts_at' => now()->subDays(20), 'ends_at' => null]);

        $r = $this->get('/');
        $r->assertOk();
        $r->assertSee('Numéro en cours')->assertSee('>Articles récents</h2>', false);
        $r->assertSee(route('v2.issues.show', $issue->id), false);
        $r->assertSee('Syntaxe de la digression');
        $r->assertSee('Traduire les oralités');
        $r->assertSee(route('v2.calls.show', $call->slug), false);
        $r->assertSee('Actu quatre')->assertSee('Actu trois')->assertSee('Actu deux');
        $r->assertDontSee('Actu un')->assertDontSee('Actu brouillon');
        $r->assertSee('Colloque proche')->assertSee('Colloque lointain');
        $r->assertDontSee('Colloque tardif')->assertDontSee('Colloque passé');
        $r->assertSee('Soumettre un article');
    }

    public function test_accueil_v2_pas_de_requetes_proportionnelles_au_contenu(): void
    {
        $this->v2();
        $issue = $this->issue();
        $this->article($issue);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $few = count(DB::getQueryLog());

        for ($i = 0; $i < 4; $i++) {
            $this->article($issue);
            News::factory()->create();
            Event::factory()->create(['starts_at' => now()->addDays(3 + $i)]);
        }
        DB::flushQueryLog();
        $this->get('/')->assertOk();
        $many = count(DB::getQueryLog());

        $this->assertLessThanOrEqual($few + 2, $many, "Requêtes: $few puis $many");
    }

    public function test_accueil_v1_inchange(): void
    {
        $this->v2(false);
        $this->issue();
        $this->get('/')->assertOk()->assertViewIs('pages.web.home.index')->assertViewHas('lastArticle');
    }

    public function test_liens_vers_le_numero_pointent_vers_la_page_numero(): void
    {
        $this->v2();
        $issue = $this->issue();
        $call = Call::factory()->create(['issue_id' => $issue->id]);
        $news = News::factory()->create(['issue_id' => $issue->id]);
        $url = route('v2.issues.show', $issue->id);

        $this->get(route('v2.calls.show', $call->slug))->assertOk()->assertSee($url, false);
        $this->get(route('v2.news.show', $news->slug))->assertOk()->assertSee($url, false);
    }

    public function test_page_article_titre_unique_et_exclu_des_similaires(): void
    {
        $this->v2();
        $issue = $this->issue();
        $art = $this->article($issue, ['title' => 'Titre unique zébré']);
        $autre = $this->article($issue, ['title' => 'Voisin sémantique']);

        $r = $this->get(route('web.articles.show', $art->id))->assertOk();
        $html = $r->getContent();
        $this->assertSame(1, preg_match_all('#<h1[^>]*>\s*Titre unique zébré#u', $html), 'un seul h1 avec le titre');
        $r->assertSee('Voisin sémantique');
        $this->assertSame(0, preg_match_all('#<li>\s*<a href="[^"]*/articles/'.$art->id.'"#', $html), "l'article n'est pas dans ses similaires");
        $this->assertEquals([$autre->id], $r->viewData('similors')->pluck('id')->all());
    }

    public function test_v1_article_similaires_inchange(): void
    {
        $this->v2(false);
        $issue = $this->issue();
        $art = $this->article($issue);
        $this->get(route('web.articles.show', $art->id))->assertOk()
            ->assertViewHas('similors', fn ($s) => $s->contains('id', $art->id));
    }

    public function test_pied_de_page_v2_liens_legaux(): void
    {
        $this->v2();
        $this->get('/')->assertOk()
            ->assertSee(route('v2.legal.terms'), false)
            ->assertSee(route('v2.legal.privacy'), false);
    }
}
