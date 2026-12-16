<?php

namespace Tests\Feature;

use App\Mail\AccountInvitation;
use App\Mail\NotificationMail;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailAddress;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Recette (#76) : courriels sans texte Laravel anglais en français, nom de la revue, traduction anglaise. */
class RecetteCourrielsTest extends TestCase
{
    use RefreshDatabase;

    private const ANGLAIS_LARAVEL = ['Regards', 'All rights reserved', "If you're having trouble", 'Hello!', 'Whoops', 'Reset Password', 'Verify Email'];

    private function user(string $locale): User
    {
        $u = User::create([
            'email' => $locale.'@courriel.test', 'password' => Hash::make('Secret-123456'),
            'firstname' => 'Ama', 'lastname' => 'Test',
        ]);
        $u->forceFill(['locale' => $locale])->save();

        return $u;
    }

    private function rendus(string $locale): array
    {
        $u = $this->user($locale);

        return Locale::with($locale, fn () => [
            'verify' => (new VerifyEmailAddress)->toMail($u)->render()->toHtml(),
            'reset' => (new ResetPasswordNotification('tok'))->toMail($u)->render()->toHtml(),
            'notif' => (new NotificationMail('Titre', 'Corps', 'http://localhost/x', 'Ama'))->render(),
            'invit' => (new AccountInvitation($u, 'http://localhost/i', 'Auteur'))->render(),
        ]);
    }

    public function test_francais_sans_texte_laravel_anglais_et_nom_de_revue(): void
    {
        config(['app.name' => 'Tinga']);
        foreach ($this->rendus('fr') as $nom => $html) {
            foreach (self::ANGLAIS_LARAVEL as $mot) {
                $this->assertStringNotContainsString($mot, $html, "$nom contient « $mot »");
            }
            $this->assertStringNotContainsString('Tinga', $html, "$nom contient Tinga");
        }
        $r = $this->rendus('fr');
        $this->assertStringContainsString('Tous droits réservés.', $r['reset']);
        $this->assertStringContainsString('Tɩ́ɩ́ŋá', $r['reset']);
        $this->assertStringContainsString('Réinitialiser mon mot de passe', $r['reset']);
    }

    public function test_anglais_traduit(): void
    {
        config(['app.name' => 'Tinga']);
        $r = $this->rendus('en');
        $this->assertStringContainsString('All rights reserved.', $r['reset']);
        $this->assertStringContainsString('All rights reserved.', $r['verify']);
        $this->assertStringContainsString('Reset my password', $r['reset']);
        $this->assertStringContainsString("If you're having trouble clicking the &quot;Reset my password&quot; button", str_replace('"', '&quot;', $r['reset']));
        $this->assertStringContainsString('Tɩ́ɩ́ŋá', $r['reset']);
        foreach ($r as $nom => $html) {
            $this->assertStringNotContainsString('Tinga', $html, "$nom contient Tinga");
            $this->assertStringNotContainsString('Cordialement', $html);
        }
    }

    public function test_gabarit_par_defaut_traduit(): void
    {
        $msg = (new \Illuminate\Notifications\Messages\MailMessage)->line('Texte')->action('Ouvrir', 'http://localhost/a');
        $fr = Locale::with('fr', fn () => $msg->render()->toHtml());
        $this->assertStringContainsString('Cordialement', $fr);
        $this->assertStringContainsString('Si vous ne parvenez pas à cliquer sur le bouton', $fr);
        $this->assertStringNotContainsString('Regards', $fr);
        $en = Locale::with('en', fn () => $msg->render()->toHtml());
        $this->assertStringContainsString('Regards', $en);
        $this->assertStringContainsString('Tɩ́ɩ́ŋá', $en);
        $this->assertStringNotContainsString('Cordialement', $en);
    }

    public function test_nom_de_revue_configurable(): void
    {
        config(['tinga.journal_name' => 'Revue Test']);
        $html = $this->rendus('fr')['reset'];
        $this->assertStringContainsString('Revue Test', $html);
    }

    public function test_reinitialisation_utilise_la_notification_francaise(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $u = $this->user('fr');
        $u->sendPasswordResetNotification('tok');
        \Illuminate\Support\Facades\Notification::assertSentTo($u, ResetPasswordNotification::class);
    }
}
