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
use App\Services\DoiGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lot D (#50) : numéros, page numéro, page article enrichie, DOI. */
class RefonteDNumerosArticlesTest extends TestCase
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

    private function issue(array $o = []): Issue
    {
        $this->seq++;

        return Issue::create($o + ['title' => 'N'.$this->seq, 'description' => 'Desc', 'publication_date' => '2025-12-01', 'volume_id' => $this->volume->id, 'type' => 'periodical', 'status' => 'published']);
    }

    private function article(Issue $issue, array $o = [], ?User $author = null): Article
    {
        $this->seq++;
        $author ??= User::create(['firstname' => 'Kokou', 'lastname' => 'ATCHA', 'email' => 'k'.$this->seq.'@example.test', 'username' => 'k'.$this->seq, 'password' => 'secret']);
        $a = Article::create($o + [
            'title' => 'Article '.$this->seq, 'abstract' => 'Résumé', 'status' => 'PUBLISHED', 'state' => 'VALID',
            'publication_date' => '2025-12-01 10:00:00', 'issue_id' => $issue->id, 'discipline_id' => $this->disc->id, 'user_id' => $author->id,
        ]);
        ArticleUser::create(['article_id' => $a->id, 'user_id' => $author->id, 'role' => 'author', 'order' => 1]);

        return $a;
    }

    private function v2(bool $on = true): void
    {
        config(['tinga.design_v2' => $on]);
    }

    public function test_routes_404_quand_le_flag_est_coupe(): void
    {
        $i = $this->issue();
        $a = $this->article($i);
        $this->v2(false);
        foreach (['/publications', '/publications/'.$i->id, '/citation/'.$a->id.'/bibtex', '/citation/'.$a->id.'/ris'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_liste_numeros_publies_seulement_et_filtres(): void
    {
        $this->v2();
        $p = $this->issue(['title' => 'Oralité', 'type' => 'periodical', 'publication_date' => '2025-12-01']);
        $s = $this->issue(['title' => 'Spécial', 'type' => 'special', 'publication_date' => '2024-06-01']);
        $d = $this->issue(['title' => 'Brouillon secret', 'status' => 'draft']);
        $this->article($p, ['language' => 'fr']);
        $this->article($s, ['language' => 'en']);

        $this->get('/publications')->assertOk()->assertSee('Oralité')->assertSee('Spécial')->assertDontSee('Brouillon secret')
            ->assertSee('Numéro spécial')->assertSee('V2 · N° ')->assertSee('1 article(s)');
        $this->get('/publications?type[]=special')->assertSee('Spécial')->assertDontSee('Oralité');
        $this->get('/publications?q=oral')->assertSee('Oralité')->assertDontSee('Spécial');
        $this->get('/publications?lang=en')->assertSee('Spécial')->assertDontSee('Oralité');
        $this->get('/publications?lang=fr')->assertSee('Oralité')->assertDontSee('Spécial');
        $this->get('/publications?year=2024')->assertSee('Spécial')->assertDontSee('Oralité');
        $this->get('/publications?year=1999')->assertSee('Aucune publication ne correspond')->assertSee('Réinitialiser');
        $this->get('/publications?type[]=special')->assertSee('noindex,follow', false);
    }

    public function test_tri_et_pagination_conserve_les_filtres(): void
    {
        $this->v2();
        $this->issue(['title' => 'Ancien', 'publication_date' => '2020-01-01', 'type' => 'collective']);
        $this->issue(['title' => 'Recent', 'publication_date' => '2025-01-01', 'type' => 'periodical']);
        $this->issue(['title' => 'Milieu', 'publication_date' => '2022-01-01', 'type' => 'special']);

        $this->get('/publications')->assertSeeInOrder(['Recent', 'Milieu', 'Ancien']);
        $this->get('/publications?sort=old')->assertSeeInOrder(['Ancien', 'Milieu', 'Recent']);
        $this->get('/publications?sort=type')->assertSeeInOrder(['Recent', 'Milieu', 'Ancien']);

        for ($i = 0; $i < 13; $i++) {
            $this->issue(['title' => 'Extra'.$i, 'type' => 'special']);
        }
        $this->get('/publications?type[]=special&sort=old')->assertOk()->assertSee('page=2', false)->assertSee('type%5B0%5D=special', false);
    }

    public function test_page_numero_sommaire_groupe_et_ordonne(): void
    {
        $this->v2();
        $j = Journal::first();
        $lit = Discipline::create(['name' => 'Littérature', 'description' => 'd', 'journal_id' => $j->id]);
        $i = $this->issue(['title' => 'N1', 'director' => 'Pr. Dupont', 'doi' => '10.1/x.v2.n1', 'full_pdf_path' => 'storage/numero.pdf', 'full_pdf_size' => 19300000]);
        $b = $this->article($i, ['title' => 'Bravo', 'order_in_issue' => 2, 'pages' => '35-58']);
        $a = $this->article($i, ['title' => 'Alpha', 'order_in_issue' => 1, 'discipline_id' => $lit->id]);
        $c = $this->article($i, ['title' => 'Zulu', 'order_in_issue' => 3]);
        $this->article($i, ['title' => 'Brouillon', 'status' => 'DRAFT']);
        $pdf = File::create(['mime_type' => 'application/pdf', 'path' => 'storage/a.pdf', 'url' => 'a.pdf', 'name' => 'a.pdf', 'description' => 'd', 'article_id' => $b->id]);

        $this->get('/publications/'.$i->id)->assertOk()
            ->assertSeeInOrder(['Littérature', 'Alpha', 'Linguistique', 'Bravo', 'Zulu'])
            ->assertDontSee('Brouillon')
            ->assertSee('Pr. Dupont')->assertSee('3078-3992')->assertSee('18,4 Mo')
            ->assertSee('https://doi.org/10.1/x.v2.n1', false)
            ->assertSee('p. 35-58')
            ->assertSee(route('web.files.download', $pdf->id), false)
            ->assertSee('Décembre 2025');
    }

    public function test_numero_brouillon_ou_inconnu_404(): void
    {
        $this->v2();
        $d = $this->issue(['status' => 'draft']);
        $this->get('/publications/'.$d->id)->assertNotFound();
        $this->get('/publications/9999')->assertNotFound();
    }

    private function fullArticle(): Article
    {
        $i = $this->issue(['title' => 'N1', 'doi' => null]);
        $u = User::create(['firstname' => 'Kokou', 'lastname' => 'ATCHA', 'email' => 'secret.atcha@example.test', 'username' => 'atcha', 'password' => 'secret', 'orcid' => '0000-0002-1825-0097', 'institution' => 'Université de Kara']);
        $a = $this->article($i, [
            'title' => 'La variation tonale du kabɩyɛ & l\'ŋ_ɔ {x}', 'title_en' => 'Tonal variation', 'en_abstract' => 'Abstract EN', 'keywords' => 'kabɩyɛ, tonologie',
            'pages' => '11-34', 'language' => 'fr', 'received_at' => '2025-09-12', 'accepted_at' => '2025-11-04', 'doi' => '10.5281/tinga.2025.v2.n1.01',
        ], $u);
        $u2 = User::create(['firstname' => 'Massan', 'lastname' => 'TCHOLA', 'email' => 'm@example.test', 'username' => 'tchola', 'password' => 'secret']);
        ArticleUser::create(['article_id' => $a->id, 'user_id' => $u2->id, 'role' => 'author', 'order' => 2, 'affiliation' => 'Université de Lomé']);
        File::create(['mime_type' => 'application/pdf', 'path' => 'storage/t.pdf', 'url' => 't.pdf', 'name' => 't.pdf', 'description' => 'd', 'article_id' => $a->id]);

        return $a;
    }

    public function test_page_article_v2_enrichie(): void
    {
        $this->v2();
        $a = $this->fullArticle();
        $r = $this->get(route('web.articles.show', $a->id))->assertOk();
        $r->assertSee('Article de recherche')->assertSee('Reçu le 12 sept. 2025')->assertSee('Accepté le 4 nov. 2025')
            ->assertSee('Tonal variation')->assertSee('Université de Kara')->assertSee('Université de Lomé')
            ->assertSee('https://orcid.org/0000-0002-1825-0097', false)
            ->assertSeeInOrder(['Kokou ATCHA', 'Massan TCHOLA'])
            ->assertSee('Atcha, K. &amp; Tchola, M. (2025).', false)
            ->assertSee('<em>Tɩ́ɩ́ŋá, 2</em>(1), 11–34.', false)
            ->assertSee('https://doi.org/10.5281/tinga.2025.v2.n1.01', false)
            ->assertSee(route('v2.issues.show', $a->issue_id), false)
            ->assertSee(route('v2.articles.bibtex', $a->id), false)->assertSee(route('v2.articles.ris', $a->id), false)
            ->assertSee('Matricule')->assertSee('Langue')
            ->assertDontSee('secret.atcha@example.test')->assertDontSee('m@example.test');
        $file = File::first();
        $r->assertSee('<meta name="citation_pdf_url" content="'.route('web.files.download', $file->id).'">', false);
    }

    public function test_page_article_v1_sans_email_et_pdf_controle(): void
    {
        $this->v2(false);
        $a = $this->fullArticle();
        $this->get(route('web.articles.show', $a->id))->assertOk()
            ->assertDontSee('secret.atcha@example.test')
            ->assertSee('<meta name="citation_pdf_url" content="'.route('web.files.download', File::first()->id).'">', false);
    }

    public function test_matricule_affiche_celui_de_la_soumission_sinon_l_ancien(): void
    {
        foreach ([true, false] as $v2) {
            $this->v2($v2);
            $i = $this->issue();
            $hist = $this->article($i);
            $this->get(route('web.articles.show', $hist->id))->assertOk()->assertSee($hist->matricule);

            $a = $this->article($i);
            $v1 = $a->matricule;
            $sub = \App\Models\Submission::create([
                'user_id' => $a->user_id, 'stage' => 'published', 'language' => 'fr', 'article_type' => 'research',
                'title' => 'T', 'abstract' => 'R', 'keywords' => 'a', 'discipline_id' => $this->disc->id,
            ]);
            $sub->forceFill(['matricule' => 'TINGA-2026-000'.($v2 ? 1 : 2)])->save();
            $a->forceFill(['submission_id' => $sub->id])->save();

            $a = $a->fresh();
            $this->assertSame($v1, $a->matricule);
            $this->assertSame($sub->matricule, $a->display_matricule);
            $this->get(route('web.articles.show', $a->id))->assertOk()
                ->assertSee($sub->matricule)->assertDontSee($v1.'<', false);
        }
    }

    public function test_export_bibtex_et_ris(): void
    {
        $this->v2();
        $a = $this->fullArticle();

        $bib = $this->get(route('v2.articles.bibtex', $a->id))->assertOk();
        $this->assertStringContainsString('application/x-bibtex', $bib->headers->get('Content-Type'));
        $t = $bib->getContent();
        $this->assertStringStartsWith('@article{tinga_atcha_2025_'.$a->id.',', $t);
        $this->assertStringContainsString('author = {Atcha, Kokou and Tchola, Massan}', $t);
        $this->assertStringContainsString('title = {{La variation tonale du kabɩyɛ \\& l\'ŋ\\_ɔ \\{x\\}}}', $t);
        $this->assertStringContainsString('pages = {11--34}', $t);
        $this->assertStringContainsString('doi = {10.5281/tinga.2025.v2.n1.01}', $t);
        $this->assertStringEndsWith("}\n", $t);

        $ris = $this->get(route('v2.articles.ris', $a->id))->assertOk()->getContent();
        $this->assertStringStartsWith("TY  - JOUR\r\n", $ris);
        $this->assertStringContainsString("AU  - Atcha, Kokou\r\n", $ris);
        $this->assertStringContainsString("TI  - La variation tonale du kabɩyɛ & l'ŋ_ɔ {x}\r\n", $ris);
        $this->assertStringContainsString("SP  - 11\r\nEP  - 34\r\n", $ris);
        $this->assertStringContainsString("KW  - kabɩyɛ\r\n", $ris);
        $this->assertStringEndsWith("ER  - \r\n", $ris);
    }

    public function test_ris_une_valeur_ne_peut_pas_injecter_de_ligne(): void
    {
        $this->v2();
        $i = $this->issue();
        $a = $this->article($i, ['title' => "Titre\r\nER  - \r\nTY  - BOOK"]);
        $ris = $this->get(route('v2.articles.ris', $a->id))->getContent();
        $this->assertSame(1, substr_count($ris, 'ER  - '));
        $this->assertSame(1, substr_count($ris, 'TY  - '));
    }

    public function test_export_article_non_publie_404(): void
    {
        $this->v2();
        $a = $this->article($this->issue(), ['status' => 'DRAFT']);
        $this->get(route('v2.articles.bibtex', $a->id))->assertNotFound();
        $this->get(route('v2.articles.ris', $a->id))->assertNotFound();
    }

    public function test_doi_format_prefixe_vide_et_sans_ecrasement(): void
    {
        $gen = app(DoiGenerator::class);
        $i = $this->issue(['title' => 'N1']);
        $a1 = $this->article($i, ['order_in_issue' => 1]);
        $a2 = $this->article($i, ['order_in_issue' => 2, 'doi' => 'existant/doi']);
        $a3 = $this->article($i, ['title' => 'Zzz']);

        config(['tinga.doi_prefix' => '']);
        $this->assertNull($gen->issueDoi($i));
        $this->assertSame([], $gen->assign($i));
        $this->assertNull($i->fresh()->doi);

        config(['tinga.doi_prefix' => '10.5281/tinga']);
        $this->assertSame('10.5281/tinga.v2.n1', $gen->issueDoi($i));
        $this->assertSame('10.5281/tinga.2025.v2.n1.01', $gen->articleDoi($a1));
        $this->assertSame('10.5281/tinga.2025.v2.n1.03', $gen->articleDoi($a3, 3));

        $rows = $gen->assign($i, true);
        $this->assertNull($i->fresh()->doi, 'dry-run n\'écrit rien');
        $this->assertNotEmpty($rows);

        $gen->assign($i);
        $this->assertSame('10.5281/tinga.v2.n1', $i->fresh()->doi);
        $this->assertSame('10.5281/tinga.2025.v2.n1.01', $a1->fresh()->doi);
        $this->assertSame('existant/doi', $a2->fresh()->doi);
        $this->assertSame('10.5281/tinga.2025.v2.n1.03', $a3->fresh()->doi);

        $a1->forceFill(['doi' => 'autre'])->save();
        $gen->assign($i);
        $this->assertSame('autre', $a1->fresh()->doi);
    }

    public function test_commandes_doi(): void
    {
        $i = $this->issue(['title' => 'N1']);
        $a = $this->article($i, ['order_in_issue' => 1, 'title' => '=Ɩɛŋ cmd']);

        config(['tinga.doi_prefix' => '']);
        $this->artisan('tinga:doi', ['--issue' => $i->id])->assertExitCode(1);

        config(['tinga.doi_prefix' => '10.5281/tinga']);
        $this->artisan('tinga:doi', ['--issue' => 999])->assertExitCode(1);
        $this->artisan('tinga:doi', ['--issue' => $i->id, '--dry-run' => true])->assertExitCode(0);
        $this->assertNull($a->fresh()->doi);
        $this->artisan('tinga:doi', ['--issue' => $i->id])->assertExitCode(0);
        $this->assertSame('10.5281/tinga.2025.v2.n1.01', $a->fresh()->doi);

        $file = tempnam(sys_get_temp_dir(), 'doi');
        $this->artisan('tinga:doi-export', ['--issue' => $i->id, '--output' => $file])->assertExitCode(0);
        $rows = array_map('str_getcsv', file($file, FILE_IGNORE_NEW_LINES));
        unlink($file);
        $this->assertSame('doi', $rows[0][0]);
        $this->assertSame('Issue', $rows[1][1]);
        $this->assertSame('10.5281/tinga.v2.n1', $rows[1][0]);
        $this->assertSame('JournalArticle', $rows[2][1]);
        $this->assertSame('10.5281/tinga.2025.v2.n1.01', $rows[2][0]);
        $this->assertSame("'=Ɩɛŋ cmd", $rows[2][2]);
        $this->assertSame('ATCHA, Kokou', $rows[2][4]);
    }

    public function test_partial_accueil_numero_en_cours(): void
    {
        $old = $this->issue(['title' => 'Ancien', 'publication_date' => '2020-01-01']);
        $new = $this->issue(['title' => 'Courant', 'publication_date' => '2025-12-01']);
        $this->issue(['title' => 'Cache', 'publication_date' => '2026-12-01', 'status' => 'draft']);
        $this->article($new, ['title' => 'Récent un']);

        $html = view('v2.partials.home.current-issue')->render();
        $this->assertStringContainsString('Courant', $html);
        $this->assertStringContainsString('Récent un', $html);
        $this->assertStringNotContainsString('Cache', $html);
    }
}
