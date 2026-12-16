<?php

namespace Tests\Feature;

use App\Mail\AccountInvitation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use App\Notifications\ResetPasswordNotification as ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** #77 : une seule règle de mot de passe (10 caractères, une lettre, un chiffre) partout où il est choisi. */
class MotDePasseRegleUniqueTest extends TestCase
{
    use RefreshDatabase;

    private const NEUF = 'abcdefgh1';   // 9 caractères : refusé

    private const DIX = 'abcdefghi1';   // 10 caractères : accepté

    private const ANCIEN = 'ancien-mdp-test-1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        RateLimiter::clear('');
    }

    private function user(string $role): User
    {
        $u = User::create([
            'firstname' => 'Ama', 'lastname' => ucfirst($role), 'email' => $role.'@mdp.test',
            'password' => Hash::make(self::ANCIEN),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function inscription(string $p): array
    {
        return [
            'firstname' => 'Kofi', 'lastname' => 'Mensah', 'email' => 'kofi@example.test',
            'institution' => 'Université de Kara', 'orcid' => '', 'password' => $p,
            'password_confirmation' => $p, 'terms' => '1', 'website' => '',
        ];
    }

    public function test_inscription(): void
    {
        $this->post(route('v2.register.store'), $this->inscription(self::NEUF))->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'kofi@example.test']);
        $this->post(route('v2.register.store'), $this->inscription(self::DIX))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'kofi@example.test']);
    }

    public function test_invitation(): void
    {
        Mail::fake();
        $this->actingAs($this->user('admin'))->post(route('admin.users-roles.invite'), [
            'firstname' => 'Aïcha', 'lastname' => 'Ouro', 'email' => 'aicha@e.test', 'role' => 'reviewer',
        ])->assertSessionHasNoErrors();
        $url = null;
        Mail::assertSent(AccountInvitation::class, function ($m) use (&$url) {
            $url = $m->url;

            return true;
        });

        $this->post($url, ['password' => self::NEUF, 'password_confirmation' => self::NEUF, 'terms' => '1'])
            ->assertSessionHasErrors('password');
        $this->post($url, ['password' => self::DIX, 'password_confirmation' => self::DIX, 'terms' => '1'])
            ->assertSessionHasNoErrors();
    }

    /** @return array<string, array{bool}> */
    public static function designs(): array
    {
        return ['v1' => [false], 'v2' => [true]];
    }

    /** @dataProvider designs */
    public function test_reinitialisation(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        Notification::fake();
        $user = $this->user('author');
        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $r = $this->postJson('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => self::NEUF, 'password_confirmation' => self::NEUF,
        ])->assertOk()->assertJson(['ok' => false]);
        $this->assertStringContainsString('au moins 10 caractères', $r->json('message'));
        $this->assertStringNotContainsString('Le texte de', $r->json('message'));
        $this->assertTrue(Hash::check(self::ANCIEN, $user->fresh()->password));

        $this->postJson('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => self::DIX, 'password_confirmation' => self::DIX,
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertTrue(Hash::check(self::DIX, $user->fresh()->password));
    }

    public function test_mon_compte_espace(): void
    {
        $u = $this->user('author');
        $this->actingAs($u);
        $this->post(route('espace.profile.password'), ['current_password' => self::ANCIEN, 'password' => self::NEUF, 'password_confirmation' => self::NEUF])
            ->assertSessionHasErrors('password');
        $this->post(route('espace.profile.password'), ['current_password' => self::ANCIEN, 'password' => self::DIX, 'password_confirmation' => self::DIX])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::DIX, $u->fresh()->password));
    }

    public function test_mon_compte_admin(): void
    {
        $u = $this->user('admin');
        $this->actingAs($u);
        $r = $this->postJson(route('admin.account.update.password'), [
            'current_password' => self::ANCIEN, 'new_password' => self::NEUF, 'new_password_confirmation' => self::NEUF,
        ])->assertJson(['ok' => false]);
        $this->assertStringContainsString('au moins 10 caractères', $r->json('message'));
        $this->assertTrue(Hash::check(self::ANCIEN, $u->fresh()->password));

        $this->postJson(route('admin.account.update.password'), [
            'current_password' => self::ANCIEN, 'new_password' => self::DIX, 'new_password_confirmation' => self::DIX,
        ])->assertJson(['ok' => true]);
        $this->assertTrue(Hash::check(self::DIX, $u->fresh()->password));
    }

    public function test_creation_par_un_admin(): void
    {
        $this->actingAs($this->user('admin'));
        $base = ['role' => 'author', 'lastname' => 'Nouveau', 'firstname' => 'Compte', 'email' => 'nouveau@mdp.test'];

        $this->postJson(route('admin.users.store'), $base + ['password' => self::NEUF, 'password_confirmation' => self::NEUF])
            ->assertJson(['ok' => false]);
        $this->assertDatabaseMissing('users', ['email' => 'nouveau@mdp.test']);

        $this->postJson(route('admin.users.store'), $base + ['password' => self::DIX, 'password_confirmation' => self::DIX])
            ->assertJson(['ok' => true]);
        $this->assertDatabaseHas('users', ['email' => 'nouveau@mdp.test']);
    }
}
