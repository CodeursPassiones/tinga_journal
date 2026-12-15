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

/** Issues #33 (numéro affiché sur la fiche article) et #36 (validation de l'année d'un volume). */
class AdminIssues33And36Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Journal $journal;

    private Volume $volume;

    private Issue $oldIssue;

    private Issue $lastIssue;

    private Article $article;

    private Discipline $discipline;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'assets/images/logo.png']);
        $this->volume = Volume::create(['title' => 'Volume 1', 'description' => 'v', 'year' => '2024', 'journal_id' => $this->journal->id]);
        $this->oldIssue = Issue::create(['title' => 'Numéro ancien', 'description' => 'n', 'publication_date' => '2025-06-30', 'volume_id' => $this->volume->id]);
        $this->lastIssue = Issue::create(['title' => 'Numéro dernier', 'description' => 'n', 'publication_date' => '2031-03-15', 'volume_id' => $this->volume->id]);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $this->journal->id]);
        $this->admin = User::create([
            'firstname' => 'Ama', 'lastname' => 'ADMIN', 'email' => 'admin@example.test',
            'username' => 'ama', 'password' => Str::random(40),
        ]);
        $this->admin->assignRole('admin');

        $this->article = Article::create([
            'title' => 'Un article', 'abstract' => 'Résumé', 'matricule' => 'EX1', 'status' => 'PUBLISHED', 'state' => 'VALID',
            'issue_id' => $this->oldIssue->id, 'discipline_id' => $this->discipline->id, 'user_id' => $this->admin->id,
        ]);
        $this->actingAs($this->admin);
    }

    public static function designs(): array
    {
        return ['v1' => [false], 'v2' => [true]];
    }

    /** @dataProvider designs */
    public function test_article_existant_affiche_son_numero_et_modifier(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);

        foreach (['', '?issue_id='.$this->lastIssue->id] as $qs) {
            $this->get('/admin/articles/view/metadata/'.$this->article->matricule.$qs)
                ->assertOk()
                ->assertSee('Modifier un article dans le numéro Numéro ancien')
                ->assertDontSee('Numéro dernier')
                ->assertDontSee('Créer un article');
        }
        $this->assertSame($this->oldIssue->id, $this->article->fresh()->issue_id);
    }

    /** @dataProvider designs */
    public function test_nouvel_article_garde_le_comportement_par_defaut(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);

        $this->get('/admin/articles/view/metadata')
            ->assertOk()
            ->assertSee('Créer un article dans le numéro Numéro dernier');

        $this->get('/admin/articles/view/metadata?issue_id='.$this->oldIssue->id)
            ->assertOk()
            ->assertSee('Créer un article dans le numéro Numéro ancien');
    }

    /** @dataProvider designs */
    public function test_enregistrer_les_metadonnees_ne_deplace_pas_l_article(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);

        $this->postJson('/admin/articles/store/metadata', [
            'article_id' => $this->article->id, 'title' => 'Nouveau titre', 'abstract' => 'Résumé',
            'discipline' => $this->discipline->id, 'issue_id' => $this->lastIssue->id,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame($this->oldIssue->id, $this->article->fresh()->issue_id);
        $this->assertSame('Nouveau titre', $this->article->fresh()->title);
    }

    /** @dataProvider designs */
    public function test_annee_de_volume_invalide_refusee(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $msg = "L'année doit être un nombre à 4 chiffres.";

        foreach (['abcd', '99'] as $year) {
            $this->postJson('/admin/volumes/store', ['title' => 'Essai', 'year' => $year, 'journal_id' => $this->journal->id])
                ->assertOk()->assertJson(['ok' => false, 'message' => $msg]);
            $this->postJson('/admin/volumes/update', ['volume_id' => $this->volume->id, 'title' => 'Essai', 'year' => $year])
                ->assertOk()->assertJson(['ok' => false, 'message' => $msg]);
        }
        $this->assertSame('2024', $this->volume->fresh()->year);
        $this->assertSame(1, Volume::count());
    }

    /** @dataProvider designs */
    public function test_annee_2025_acceptee(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);

        $this->postJson('/admin/volumes/store', ['title' => 'Essai', 'year' => '2025', 'journal_id' => $this->journal->id])
            ->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/admin/volumes/update', ['volume_id' => $this->volume->id, 'title' => 'Vol', 'year' => '2025'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('2025', $this->volume->fresh()->year);
    }

    /** @dataProvider designs */
    public function test_champs_annee_numeriques(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);

        $this->get('/admin/volumes/list')->assertOk()
            ->assertSee('type="number" inputmode="numeric" min="1900" max="2100" step="1" name="year"', false);
    }
}
