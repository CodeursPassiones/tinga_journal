<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Parcours « mot de passe oublié » (issues #30, #31, #32). */
class MotDePasseOublieTest extends TestCase
{
    use RefreshDatabase;

    private const ANCIEN = 'ancien-mdp-test-1';

    private const NOUVEAU = 'nouveau-mdp-test-2';

    public static function designs(): array
    {
        return ['v1' => [false], 'v2' => [true]];
    }

    private function user(): User
    {
        return User::create([
            'firstname' => 'Ama', 'lastname' => 'Test', 'username' => 'ama',
            'email' => 'ama@reset.test', 'password' => Hash::make(self::ANCIEN),
        ]);
    }

    /** @dataProvider designs */
    public function test_parcours_complet(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        Notification::fake();
        $user = $this->user();

        $this->get('/login/forgot-password')->assertOk();

        $this->postJson('/forgot-password', ['email' => $user->email])
            ->assertOk()->assertJson(['ok' => true]);

        $lien = null;
        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user, &$lien, &$token) {
            $token = $n->token;
            $lien = (new ResetPasswordNotification($token))->toMail($user)->actionUrl;

            return true;
        });
        // Le lien envoyé contient bien l'e-mail (#32).
        $this->assertStringContainsString('/reset-password/'.$token, $lien);
        $this->assertStringContainsString('email='.urlencode($user->email), $lien);

        // Le formulaire préremplit l'e-mail, échappé.
        $this->get($lien)->assertOk()->assertSee('value="'.$user->email.'"', false);

        $this->postJson('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => self::NOUVEAU, 'password_confirmation' => self::NOUVEAU,
        ])->assertOk()->assertJson(['ok' => true, 'redirect' => route('password.changed')]);

        $this->assertTrue(Hash::check(self::NOUVEAU, $user->fresh()->password));
        $this->get('/pass/success')->assertOk()->assertSee('Mot de passe modifié');
    }

    /** @dataProvider designs */
    public function test_email_inconnu_meme_reponse_neutre(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        Notification::fake();
        $user = $this->user();

        $connu = $this->postJson('/forgot-password', ['email' => $user->email]);
        $inconnu = $this->postJson('/forgot-password', ['email' => 'personne@reset.test']);

        $inconnu->assertOk()->assertJson(['ok' => true]);
        $this->assertSame($connu->getContent(), $inconnu->getContent());
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
        Notification::assertCount(1);
    }

    /** @dataProvider designs */
    public function test_jeton_invalide_erreur_propre(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $user = $this->user();

        $this->postJson('/reset-password', [
            'token' => 'jeton-invalide', 'email' => $user->email,
            'password' => self::NOUVEAU, 'password_confirmation' => self::NOUVEAU,
        ])->assertOk()->assertJson(['ok' => false]);

        $this->assertTrue(Hash::check(self::ANCIEN, $user->fresh()->password));
    }

    public function test_echec_denvoi_journalise_et_reste_neutre(): void
    {
        $user = $this->user();
        Log::spy();
        $this->mock(\Illuminate\Contracts\Notifications\Dispatcher::class)
            ->shouldReceive('send')->andThrow(new \RuntimeException('transport mail indisponible'));

        $this->postJson('/forgot-password', ['email' => $user->email])
            ->assertOk()->assertJson(['ok' => true]);

        Log::shouldHaveReceived('error')->atLeast()->once();
        // Le jeton est retiré : une nouvelle tentative n'est pas bloquée par la limitation.
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    /** @dataProvider designs */
    public function test_formulaire_prerempli_echappe(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);

        $this->get('/reset-password/xyz?email='.urlencode('"><script>x</script>'))
            ->assertOk()
            ->assertDontSee('<script>x</script>', false);
    }

    /** @dataProvider designs */
    public function test_page_succes_repond_200(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $this->get('/pass/success')->assertOk();
    }
}
