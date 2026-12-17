<?php

namespace Tests\Feature;

use App\Mail\AccountInvitation;
use App\Mail\ContactMessageReceived;
use App\Mail\NotificationMail;
use App\Mail\ReviewerInvitation;
use App\Mail\SubmissionDecisionNotice;
use App\Mail\SubmissionNotice;
use App\Mail\SubmissionReceived;
use App\Models\ContactMessage;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Support\AccountInvitations;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Courriels en texte brut : ni `&amp;` ni `&#039;` (lien signé cassé, apostrophes illisibles). */
class CourrielsTexteBrutTest extends TestCase
{
    use RefreshDatabase;

    private const TITRE = "L'oiseau & l'arbre : étude d'Ewe";

    private function user(string $role): User
    {
        $u = User::create([
            'firstname' => "D'Ama", 'lastname' => 'Test'.$role, 'email' => $role.'@e.test', 'password' => bcrypt('Secret-123456a'),
        ]);
        $u->assignRole($role);

        return $u->fresh();
    }

    private function submission(): Submission
    {
        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $d = Discipline::create(['name' => "Langues & lettres d'Afrique", 'description' => 'd', 'journal_id' => $journal->id]);

        return Submission::factory()->create([
            'user_id' => $this->user('author')->id, 'discipline_id' => $d->id, 'title' => self::TITRE,
            'matricule' => 'TINGA-2026-0001', 'stage' => 'received', 'submitted_at' => now(), 'stage_changed_at' => now(),
        ]);
    }

    private function assertBrut(string $rendu): void
    {
        $this->assertStringNotContainsString('&amp;', $rendu);
        $this->assertStringNotContainsString('&#039;', $rendu);
        $this->assertStringNotContainsString('&quot;', $rendu);
        $this->assertStringNotContainsString('&lt;', $rendu);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
    }

    public function test_invitation_compte_lien_signe_intact_et_fonctionnel(): void
    {
        Mail::fake();
        $u = $this->user('author');
        $u->update(['status' => User::STATUS_INVITED]);
        $this->assertTrue(AccountInvitations::send($u));

        $url = null;
        Mail::assertSent(AccountInvitation::class, function (AccountInvitation $m) use (&$url) {
            $url = $m->url;

            return true;
        });
        $this->assertStringContainsString('&signature=', $url);

        $rendu = (new AccountInvitation($u, $url, "Auteur d'articles"))->render();
        $this->assertBrut($rendu);
        $this->assertStringContainsString($url, $rendu);
        $this->assertStringContainsString("D'Ama", $rendu);
        $this->assertStringContainsString("Auteur d'articles", $rendu);

        preg_match('#https?://\S+#', $rendu, $m);
        $this->assertSame($url, $m[0]);
        $this->assertTrue(URL::hasValidSignature(\Illuminate\Http\Request::create($m[0])));
        $this->get($m[0])->assertOk();
    }

    public function test_notification_titre_et_url_a_plusieurs_parametres(): void
    {
        $url = URL::temporarySignedRoute('v2.invitation.show', now()->addDay(), ['user' => 1, 't' => 5, 'x' => 'a&b']);
        $rendu = (new NotificationMail(self::TITRE, "Message d'essai & suite", $url, "D'Ama"))->render();
        $this->assertBrut($rendu);
        $this->assertStringContainsString($url, $rendu);
        $this->assertStringContainsString("Message d'essai & suite", $rendu);
    }

    public function test_message_de_contact(): void
    {
        $c = ContactMessage::create(['name' => "D'Ama & Co", 'email' => 'a@e.test', 'subject' => self::TITRE, 'message' => "Bonjour l'équipe & merci <3"]);
        $rendu = (new ContactMessageReceived($c))->render();
        $this->assertBrut($rendu);
        $this->assertStringContainsString("D'Ama & Co", $rendu);
        $this->assertStringContainsString(self::TITRE, $rendu);
        $this->assertStringContainsString("Bonjour l'équipe & merci <3", $rendu);
    }

    public function test_courriels_de_soumission(): void
    {
        $s = $this->submission();
        foreach ([
            new SubmissionReceived($s),
            new SubmissionNotice($s),
            new SubmissionDecisionNotice($s, 'accept', "Nous l'acceptons & vous remercions."),
        ] as $mail) {
            $rendu = $mail->render();
            $this->assertBrut($rendu);
            $this->assertStringContainsString(self::TITRE, $rendu);
        }
    }

    public function test_invitation_evaluateur(): void
    {
        $s = $this->submission();
        $a = ReviewAssignment::create([
            'submission_id' => $s->id, 'reviewer_id' => $this->user('reviewer')->id,
            'status' => 'invited', 'due_at' => now()->addDays(20)->toDateString(),
        ]);
        $rendu = (new ReviewerInvitation($a))->render();
        $this->assertBrut($rendu);
        $this->assertStringContainsString(self::TITRE, $rendu);
        $this->assertStringContainsString(route('espace.reviews.show', $a), $rendu);
    }
}
