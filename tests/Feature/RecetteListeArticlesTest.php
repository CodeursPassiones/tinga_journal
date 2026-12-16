<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Recette #78 : liste publique des articles (v2) — compteurs, ellipse, date sans heure. */
class RecetteListeArticlesTest extends TestCase
{
    use RefreshDatabase;

    private Issue $issue;

    private Discipline $disc;

    private User $author;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tinga.design_v2' => true]);
        Carbon::setTestNow('2026-12-16 15:30:00');
        $j = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $v = Volume::create(['title' => 'V', 'description' => 'v', 'year' => '2024', 'journal_id' => $j->id]);
        $this->issue = Issue::create(['title' => 'N1', 'description' => 'n', 'publication_date' => '2024-06-30', 'volume_id' => $v->id]);
        $this->disc = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $j->id]);
        $this->author = User::create(['firstname' => 'K', 'lastname' => 'ATCHA', 'email' => 'k@example.test', 'username' => 'k', 'password' => 'secret']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function article(string $date, array $o = []): Article
    {
        $this->seq++;

        return Article::create($o + [
            'title' => 'Article '.$this->seq, 'abstract' => 'Résumé', 'status' => 'PUBLISHED', 'state' => 'VALID',
            'publication_date' => $date, 'issue_id' => $this->issue->id, 'discipline_id' => $this->disc->id, 'user_id' => $this->author->id,
        ]);
    }

    public function test_compteurs_bases_sur_la_date_de_publication(): void
    {
        $this->article('2026-12-16 08:00:00');   // aujourd'hui
        $this->article('2026-12-14 08:00:00');   // cette semaine (lundi 14)
        $this->article('2026-12-02 08:00:00');   // ce mois
        $this->article('2026-03-10 08:00:00');   // cette année
        $this->article('2025-05-10 08:00:00');   // l'année passée
        $this->article('2024-06-30 00:00:00');   // 10 ans
        $this->article('2010-01-01 00:00:00');   // hors 10 ans
        $this->article('2026-12-16 09:00:00', ['status' => 'DRAFT']); // brouillon exclu
        $this->article('2026-12-16 09:00:00', ['state' => 'INVALID']);

        $counts = $this->get('/web/articles/list')->assertOk()->viewData('counts');

        $this->assertSame(7, $counts['all']);
        $this->assertSame(1, $counts['today']);
        $this->assertSame(2, $counts['this_week']);
        $this->assertSame(3, $counts['this_month']);
        $this->assertSame(4, $counts['this_year']);
        $this->assertSame(1, $counts['last_year']);
        $this->assertSame(6, $counts['last_10_years']);
    }

    public function test_filtre_periode_utilise_la_date_de_publication(): void
    {
        $this->article('2025-05-10 08:00:00', ['title' => 'Ancien']);
        $this->article('2026-12-16 08:00:00', ['title' => 'Recent']);

        $r = $this->get('/web/articles/list?period[]=last_year')->assertOk();
        $r->assertSee('Ancien')->assertDontSee('Recent');
    }

    public function test_une_seule_ellipse_et_pas_d_heure(): void
    {
        $this->article('2024-06-30 00:00:00', ['abstract' => str_repeat('a', 300)]);

        $html = $this->get('/web/articles/list')->assertOk()->getContent();
        preg_match('#<p class="tg-art-abs">(.*?)</p>#s', $html, $m);
        $this->assertSame(1, substr_count($m[1], '…'));
        $this->assertStringNotContainsString('.', $m[1]);
        $this->assertStringContainsString('30 juin 2024', $html);
        $this->assertStringNotContainsString('00:00', $html);
    }

    public function test_date_localisee_en_anglais(): void
    {
        $this->article('2024-06-30 00:00:00');
        $this->get('/langue/en?retour=/web/articles/list');
        $html = $this->get('/web/articles/list')->assertOk()->getContent();
        $this->assertStringContainsString('30 Jun 2024', $html);
        $this->assertStringNotContainsString('00:00', $html);
    }
}
