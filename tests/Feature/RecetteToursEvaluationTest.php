<?php

namespace Tests\Feature;

use App\Mail\ReviewerInvitation;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Recette #74 : tours d'évaluation (même évaluateur réinvitable après révisions). */
class RecetteToursEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private Discipline $discipline;
    private User $author;
    private User $admin;
    private User $reviewer;
    private Submission $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        Storage::fake('local');
        Mail::fake();
        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->author = $this->user('author', ['firstname' => 'Kossi', 'lastname' => 'Dupontaine', 'email' => 'kossi.secret@auteur.test']);
        $this->admin = $this->user('admin');
        $this->reviewer = $this->user('reviewer', ['firstname' => 'Zanzibar', 'lastname' => 'Evaluateurun', 'email' => 'eval1@secret.test']);

        $this->s = Submission::factory()->create([
            'user_id' => $this->author->id, 'stage' => 'received', 'matricule' => 'TINGA-2026-0001',
            'discipline_id' => $this->discipline->id, 'article_type' => 'research', 'title' => 'Les langues du Togo',
            'title_en' => 'Languages of Togo', 'keywords_en' => 'language', 'coauthors' => [],
            'stage_changed_at' => now(), 'submitted_at' => now(),
        ]);
        $path = Storage::disk('local')->putFile('submissions/'.$this->s->id, UploadedFile::fake()->create('v1.docx', 20));
        $this->s->files()->create(['type' => 'manuscript', 'version' => 1, 'path' => $path, 'original_name' => 'v1.docx', 'size' => 20480, 'uploaded_by' => $this->author->id]);
    }

    private function user(string $role, array $over = []): User
    {
        $u = User::create(array_merge([
            'firstname' => 'Ama', 'lastname' => ucfirst($role).Str::random(4), 'email' => $role.Str::random(6).'@e.test', 'password' => Str::random(16).'a7',
        ], $over));
        $u->assignRole($role);

        return $u->fresh();
    }

    private function grid(): array
    {
        return ['relevance' => 4, 'method' => 3, 'contribution' => 4, 'form' => 5];
    }

    /** Tour 1 complet (invitation, rapport) puis révisions demandées et version 2 déposée : retour en évaluation. */
    private function runFirstRound(): ReviewAssignment
    {
        $this->actingAs($this->admin)->post(route('admin.submissions.start-review', $this->s))->assertRedirect();
        $this->post(route('admin.submissions.reviewers.assign', $this->s), ['reviewer_id' => $this->reviewer->id])->assertRedirect();
        $a1 = $this->s->assignments()->firstOrFail();
        $this->actingAs($this->reviewer)->post(route('espace.reviews.respond', $a1), ['answer' => 'accept']);
        $this->post(route('espace.reviews.save', $a1), ['action' => 'submit', 'verdict' => 'minor_revisions', 'grid' => $this->grid(), 'comment_author' => 'Avis du tour un', 'comment_confidential' => 'CONF-TOUR-1'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.submissions.decide', $this->s), ['decision' => 'revisions', 'level' => 'minor', 'message' => 'Précisez la méthode.'])->assertRedirect();
        $this->actingAs($this->author)->post(route('espace.submissions.revise.store', $this->s), [
            'title' => 'Les langues du Togo (révisé)', 'title_en' => 'Languages of Togo (revised)', 'abstract' => 'R2', 'abstract_en' => 'A2',
            'keywords' => 'a, b', 'keywords_en' => 'c, d', 'discipline_id' => $this->discipline->id, 'response_text' => 'Réponses.',
            'manuscript' => UploadedFile::fake()->create('v2.docx', 100),
        ])->assertRedirect();
        $this->assertSame('in_review', $this->s->fresh()->stage);

        return $a1->fresh();
    }

    public function test_migration_additive_les_assignations_existantes_restent_au_tour_1(): void
    {
        $this->assertTrue(Schema::hasColumn('review_assignments', 'round'));
        $a = ReviewAssignment::create(['submission_id' => $this->s->id, 'reviewer_id' => $this->reviewer->id, 'status' => 'invited']);
        $this->assertSame(1, (int) $a->fresh()->round);
        $this->assertSame(1, $this->s->fresh()->currentRound());
    }

    public function test_meme_evaluateur_reinvite_au_second_tour_et_refus_de_doublon_dans_le_tour(): void
    {
        $a1 = $this->runFirstRound();
        $this->assertSame(1, $a1->round);
        $this->assertSame(2, $this->s->fresh()->currentRound());

        // Le menu propose de nouveau l'évaluateur du tour 1.
        $this->actingAs($this->admin)->get(route('admin.submissions.show', $this->s))->assertOk()->assertSee('Zanzibar Evaluateurun')->assertSee('Tour d\'évaluation en cours : 2', false);

        $this->post(route('admin.submissions.reviewers.assign', $this->s), ['reviewer_id' => $this->reviewer->id])->assertRedirect()->assertSessionHasNoErrors();
        $a2 = $this->s->assignments()->where('round', 2)->firstOrFail();
        $this->assertSame($this->reviewer->id, $a2->reviewer_id);
        $this->assertSame('invited', $a2->status);
        $this->assertNotSame($a1->id, $a2->id);
        $this->assertSame('done', $a1->fresh()->status);
        Mail::assertSent(ReviewerInvitation::class, fn ($m) => $m->hasTo($this->reviewer->email));

        // Pas deux fois dans le même tour.
        $this->post(route('admin.submissions.reviewers.assign', $this->s), ['reviewer_id' => $this->reviewer->id])->assertSessionHasErrors('reviewer_id');
        $this->assertSame(2, $this->s->assignments()->count());
        $this->get(route('admin.submissions.show', $this->s))->assertDontSee('<option value="'.$this->reviewer->id.'">', false);
    }

    public function test_second_tour_version_vue_rapport_precedent_et_double_aveugle(): void
    {
        $this->runFirstRound();
        $this->actingAs($this->admin)->post(route('admin.submissions.reviewers.assign', $this->s), ['reviewer_id' => $this->reviewer->id]);
        $a2 = $this->s->assignments()->where('round', 2)->firstOrFail();

        $this->actingAs($this->reviewer);
        $this->post(route('espace.reviews.respond', $a2), ['answer' => 'accept'])->assertRedirect();
        $html = $this->get(route('espace.reviews.show', $a2))->assertOk()
            ->assertSee('Tour d\'évaluation 2')->assertSee('Manuscrit anonymisé, version 2')->assertSee('Manuscrit anonymisé, version 1')
            ->assertSee('Votre rapport précédent')->assertSee('Avis du tour un')->getContent();
        foreach (['Kossi', 'Dupontaine', 'kossi.secret@auteur.test'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
        $v2 = $this->s->files()->where('type', 'revision')->firstOrFail();
        $this->get(route('espace.reviews.manuscript', [$a2, $v2]))->assertOk();

        // Un autre évaluateur ne voit pas ce rapport précédent (assignation d'un tiers).
        $other = $this->user('reviewer');
        $this->actingAs($other)->get(route('espace.reviews.show', $a2))->assertForbidden();

        // Le rapport du tour 2 se rend normalement.
        $this->actingAs($this->reviewer)->post(route('espace.reviews.save', $a2), ['action' => 'submit', 'verdict' => 'favorable', 'grid' => $this->grid(), 'comment_author' => 'Avis du tour deux', 'comment_confidential' => 'CONF-TOUR-2'])->assertRedirect();
        $this->assertSame('done', $a2->fresh()->status);
    }

    public function test_l_auteur_voit_les_avis_par_tour_sans_identite(): void
    {
        $this->runFirstRound();
        $this->actingAs($this->admin)->post(route('admin.submissions.reviewers.assign', $this->s), ['reviewer_id' => $this->reviewer->id]);
        $a2 = $this->s->assignments()->where('round', 2)->firstOrFail();
        $this->actingAs($this->reviewer)->post(route('espace.reviews.respond', $a2), ['answer' => 'accept']);
        $this->post(route('espace.reviews.save', $a2), ['action' => 'submit', 'verdict' => 'favorable', 'grid' => $this->grid(), 'comment_author' => 'Avis du tour deux', 'comment_confidential' => 'CONF-TOUR-2']);

        // Avant la décision du tour 2 : seul le tour 1 est visible.
        $html = $this->actingAs($this->author)->get(route('espace.submissions.show', $this->s))->assertOk()->assertSee('Avis du tour un')->assertDontSee('Avis du tour deux')->getContent();
        $this->assertStringNotContainsString('Tour d\'évaluation', $html);

        $this->actingAs($this->admin)->post(route('admin.submissions.decide', $this->s), ['decision' => 'accept', 'message' => 'Accepté.'])->assertRedirect();
        $html = $this->actingAs($this->author)->get(route('espace.submissions.show', $this->s))->assertOk()
            ->assertSee('Tour d\'évaluation 1')->assertSee('Tour d\'évaluation 2')->assertSee('Avis du tour un')->assertSee('Avis du tour deux')->getContent();
        $this->assertSame(2, substr_count($html, 'Évaluateur 1 :')); // même numéro stable, aucune identité
        foreach (['Zanzibar', 'Evaluateurun', 'eval1@secret.test', 'CONF-TOUR'] as $secret) {
            $this->assertStringNotContainsString($secret, $html, $secret);
        }
    }
}
