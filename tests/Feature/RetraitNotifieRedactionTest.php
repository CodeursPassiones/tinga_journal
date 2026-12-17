<?php

namespace Tests\Feature;

use App\Mail\NotificationMail;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Issue #94 : le retrait par l'auteur prévient la rédaction et les évaluateurs ; plus de message sur un dossier retiré. */
class RetraitNotifieRedactionTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $admin;
    private User $manager;
    private Discipline $discipline;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        $journal = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->author = $this->user('author');
        $this->admin = $this->user('admin');
        $this->manager = $this->user('manager');
    }

    private function user(string $role): User
    {
        $u = User::create([
            'firstname' => 'Ama', 'lastname' => ucfirst($role).Str::random(4),
            'email' => $role.Str::random(6).'@e.test', 'password' => Str::random(16).'a7',
        ]);
        $u->assignRole($role);

        return $u->fresh();
    }

    private function submission(string $stage = 'received'): Submission
    {
        return Submission::factory()->create([
            'user_id' => $this->author->id, 'stage' => $stage, 'matricule' => 'TINGA-2026-'.str_pad((string) (Submission::count() + 1), 4, '0', STR_PAD_LEFT),
            'discipline_id' => $this->discipline->id, 'title' => 'Les langues du Togo',
            'stage_changed_at' => now(), 'submitted_at' => now(),
        ]);
    }

    private function notes(User $u, string $type = 'submission_withdrawn')
    {
        return DatabaseNotification::where('notifiable_id', $u->id)->where('notifiable_type', $u->getMorphClass())->where('type', $type)->get();
    }

    public function test_retrait_notifie_la_redaction_par_notification_et_courriel(): void
    {
        Mail::fake();
        $s = $this->submission();
        $this->actingAs($this->author)->post(route('espace.submissions.withdraw', $s))->assertRedirect();

        $this->assertSame('withdrawn', $s->fresh()->stage);
        foreach ([$this->admin, $this->manager] as $staff) {
            $n = $this->notes($staff);
            $this->assertCount(1, $n);
            $this->assertStringContainsString('TINGA-2026-0001', $n->first()->data['body']);
            $this->assertStringContainsString('Les langues du Togo', $n->first()->data['body']);
            $this->assertSame(route('admin.submissions.show', $s, false), $n->first()->data['url']);
            Mail::assertSent(NotificationMail::class, fn ($m) => $m->hasTo($staff->email));
        }
        $this->assertCount(0, $this->notes($this->author));
    }

    public function test_preference_application_seule_supprime_le_courriel(): void
    {
        Mail::fake();
        $this->admin->forceFill(['notification_preferences' => ['redaction' => 'app']])->save();
        $this->actingAs($this->author)->post(route('espace.submissions.withdraw', $this->submission()));

        $this->assertCount(1, $this->notes($this->admin));
        Mail::assertNotSent(NotificationMail::class, fn ($m) => $m->hasTo($this->admin->email));
        Mail::assertSent(NotificationMail::class, fn ($m) => $m->hasTo($this->manager->email));
    }

    public function test_evaluateur_en_cours_est_informe_sans_identite_de_l_auteur(): void
    {
        Mail::fake();
        $s = $this->submission();
        $make = fn (string $status) => ReviewAssignment::create([
            'submission_id' => $s->id, 'reviewer_id' => $this->user('reviewer')->id, 'status' => $status,
            'due_at' => now()->addDays(10)->toDateString(),
        ]);
        $accepted = $make('accepted');
        $invited = $make('invited');
        $done = $make('done');
        $declined = $make('declined');

        $this->actingAs($this->author)->post(route('espace.submissions.withdraw', $s))->assertRedirect();

        foreach ([$accepted, $invited] as $a) {
            $n = $this->notes($a->reviewer);
            $this->assertCount(1, $n);
            $this->assertStringContainsString('TINGA-2026-0001', $n->first()->data['body']);
            $this->assertStringNotContainsString($this->author->lastname, $n->first()->data['body']);
        }
        $this->assertCount(0, $this->notes($done->reviewer));
        $this->assertCount(0, $this->notes($declined->reviewer));
    }

    public function test_message_refuse_sur_dossier_retire(): void
    {
        $s = $this->submission('withdrawn');
        $this->actingAs($this->author)->post(route('espace.submissions.messages', $s), ['text' => 'Bonjour'])
            ->assertRedirect(route('espace.submissions.show', $s))
            ->assertSessionHasErrors('locked');
        $this->assertSame(0, $s->messages()->count());
        $this->assertCount(0, $this->notes($this->admin, 'message_posted'));
    }

    public function test_formulaire_message_absent_sur_dossier_retire_et_present_sinon(): void
    {
        $this->actingAs($this->author);
        $received = $this->submission('received');
        $this->get(route('espace.submissions.show', $received))->assertSee('Votre message à la rédaction');

        $withdrawn = $this->submission('withdrawn');
        $this->get(route('espace.submissions.show', $withdrawn))
            ->assertOk()->assertDontSee('Votre message à la rédaction')
            ->assertDontSee(route('espace.submissions.messages', $withdrawn), false);
    }

    private function enCours(Submission $s): array
    {
        $mk = fn (string $status) => ReviewAssignment::create([
            'submission_id' => $s->id, 'reviewer_id' => $this->user('reviewer')->id, 'status' => $status,
            'due_at' => now()->addDays(10)->toDateString(),
        ]);

        return [$mk('accepted'), $mk('invited'), $mk('done')];
    }

    public function test_retrait_par_la_redaction_informe_evaluateurs_et_auteur_sans_doublon(): void
    {
        Mail::fake();
        $s = $this->submission('in_review');
        [$accepted, $invited, $done] = $this->enCours($s);

        $this->actingAs($this->admin)->post(route('admin.submissions.withdraw', $s), ['reason' => 'x'])->assertRedirect();

        $this->assertSame('withdrawn', $s->fresh()->stage);
        $this->assertCount(1, $this->notes($accepted->reviewer));
        $this->assertCount(1, $this->notes($invited->reviewer));
        $this->assertCount(0, $this->notes($done->reviewer));
        $this->assertCount(1, $this->notes($this->author, 'stage_changed'));
        $this->assertCount(0, $this->notes($this->author));
        $this->assertCount(0, $this->notes($this->admin));
    }

    public function test_evaluateur_ne_peut_ni_accepter_ni_enregistrer_ni_envoyer_ni_ecrire_sur_dossier_retire(): void
    {
        $s = $this->submission('withdrawn');
        [$accepted, $invited] = $this->enCours($s);

        $this->actingAs($invited->reviewer)->post(route('espace.reviews.respond', $invited), ['answer' => 'accept'])
            ->assertSessionHasErrors('answer');
        $this->assertSame('invited', $invited->fresh()->status);

        $this->actingAs($accepted->reviewer);
        foreach (['draft', 'submit'] as $action) {
            $this->post(route('espace.reviews.save', $accepted), ['action' => $action, 'comment_author' => 'ok'])->assertSessionHasErrors('review');
        }
        $this->assertSame('accepted', $accepted->fresh()->status);
        $this->assertNull($accepted->fresh()->review);

        $this->post(route('espace.reviews.messages', $accepted), ['text' => 'Bonjour'])->assertSessionHasErrors('text');
        $this->assertSame(0, $s->messages()->count());
    }

    public function test_page_evaluateur_sur_dossier_retire_sans_boutons_ni_formulaire(): void
    {
        $s = $this->submission('withdrawn');
        [$accepted, $invited] = $this->enCours($s);
        foreach ([$accepted, $invited] as $a) {
            $this->actingAs($a->reviewer)->get(route('espace.reviews.show', $a))->assertOk()
                ->assertSee('Ce dossier a été retiré')
                ->assertDontSee(route('espace.reviews.respond', $a), false)
                ->assertDontSee(route('espace.reviews.save', $a), false)
                ->assertDontSee(route('espace.reviews.messages', $a), false);
        }
    }
}
