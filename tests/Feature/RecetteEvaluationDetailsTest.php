<?php

namespace Tests\Feature;

use App\Models\Discipline;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Recette #19 : tour sur la liste des évaluations, message de grille unique, version des manuscrits. */
class RecetteEvaluationDetailsTest extends TestCase
{
    use RefreshDatabase;

    private Submission $s;
    private User $author;
    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $d = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->author = $this->user('author');
        $this->reviewer = $this->user('reviewer');
        $this->s = Submission::factory()->create([
            'user_id' => $this->author->id, 'stage' => 'in_review', 'matricule' => 'TINGA-2026-0002',
            'discipline_id' => $d->id, 'article_type' => 'research', 'title' => 'Les langues du Togo',
            'coauthors' => [], 'stage_changed_at' => now(), 'submitted_at' => now(),
        ]);
    }

    private function user(string $role): User
    {
        $u = User::create(['firstname' => 'Ama', 'lastname' => ucfirst($role).Str::random(4), 'email' => $role.Str::random(6).'@e.test', 'password' => Str::random(16).'a7']);
        $u->assignRole($role);

        return $u->fresh();
    }

    private function assign(int $round, string $status = 'accepted'): ReviewAssignment
    {
        return ReviewAssignment::create(['submission_id' => $this->s->id, 'reviewer_id' => $this->reviewer->id, 'status' => $status, 'round' => $round, 'due_at' => now()->addWeek()]);
    }

    public function test_liste_des_evaluations_indique_le_tour_quand_il_y_en_a_plusieurs(): void
    {
        $this->assign(1, 'done');
        $this->assign(2);
        $html = $this->actingAs($this->reviewer)->get(route('espace.reviews.index'))->assertOk()->assertSee('Tour 1')->assertSee('Tour 2')->getContent();
        $this->assertSame(2, substr_count($html, 'Les langues du Togo'));
    }

    public function test_liste_sans_indication_de_tour_pour_un_seul_tour(): void
    {
        $this->assign(1);
        $this->actingAs($this->reviewer)->get(route('espace.reviews.index'))->assertOk()->assertDontSee('Tour 1');
    }

    public function test_envoi_de_rapport_vide_affiche_le_message_de_grille_une_seule_fois(): void
    {
        $a = $this->assign(1);
        $this->actingAs($this->reviewer)->post(route('espace.reviews.save', $a), ['action' => 'submit']);
        $html = $this->get(route('espace.reviews.show', $a))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Notez chaque critère de 1 à 5.'));

        // Critères partiellement vides : toujours un seul message.
        $this->post(route('espace.reviews.save', $a), ['action' => 'submit', 'verdict' => 'favorable', 'comment_author' => 'x', 'grid' => ['relevance' => 4]]);
        $html = $this->get(route('espace.reviews.show', $a))->getContent();
        $this->assertSame(1, substr_count($html, 'Notez chaque critère de 1 à 5.'));
    }

    public function test_versions_des_manuscrits_cote_auteur_et_redaction(): void
    {
        foreach ([['manuscript', 1, 'v1.docx'], ['revision', 2, 'v2.docx'], ['letter', 2, 'lettre.docx']] as [$type, $v, $name]) {
            $this->s->files()->create(['type' => $type, 'version' => $v, 'path' => 'x/'.$name, 'original_name' => $name, 'size' => 1024, 'uploaded_by' => $this->author->id]);
        }
        $this->actingAs($this->author)->get(route('espace.submissions.show', $this->s))->assertOk()
            ->assertSee('Version 1 (originale)')->assertSee('Version 2 (révisée)');

        $admin = $this->user('admin');
        $html = $this->actingAs($admin)->get(route('admin.submissions.show', $this->s))->assertOk()
            ->assertSee('Version 1 (originale)')->assertSee('Version 2 (révisée)')->getContent();
        $this->assertSame(1, substr_count($html, 'Version 2 (révisée)'));
    }

    public function test_versions_en_anglais(): void
    {
        $this->s->files()->create(['type' => 'revision', 'version' => 2, 'path' => 'x/v2.docx', 'original_name' => 'v2.docx', 'size' => 1024, 'uploaded_by' => $this->author->id]);
        $this->author->forceFill(['locale' => 'en'])->save();
        app()->setLocale('en');
        $this->assertSame('Version 2 (revised)', $this->s->files()->first()->versionLabel());
    }
}
