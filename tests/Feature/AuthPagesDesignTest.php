<?php

namespace Tests\Feature;

use App\Support\Design;
use Tests\TestCase;

/**
 * Issue #14 : pages de connexion / mot de passe en design v2 (sans base de données).
 */
class AuthPagesDesignTest extends TestCase
{
    public static function pages(): array
    {
        return [
            'login' => ['/login'],
            'oublié' => ['/login/forgot-password'],
            'reset' => ['/reset-password/abc'],
        ];
    }

    /** @dataProvider pages */
    public function test_flag_coupe_garde_l_ancien_design(string $url): void
    {
        config(['tinga.design_v2' => false]);

        $this->get($url)->assertOk()
            ->assertSee('sj-formlogin', false)
            ->assertDontSee('tg-v2', false);
    }

    /** @dataProvider pages */
    public function test_flag_actif_commun_aux_trois_pages(string $url): void
    {
        config(['tinga.design_v2' => true]);

        $this->get($url)->assertOk()
            ->assertSee('tg-v2', false)
            ->assertSee('id="modelAddForm"', false)
            ->assertSee('id="modelAddBtn"', false)
            ->assertSee('data-model-add-url', false)
            ->assertSee('name="_token"', false)
            ->assertSee('app-js/crud/post.js', false)
            ->assertSee('noindex', false)
            ->assertDontSee('Créer un compte')
            ->assertDontSee('sj-formlogin', false);
    }

    public function test_login_v2(): void
    {
        config(['tinga.design_v2' => true]);

        $this->get('/login')->assertOk()
            ->assertSee('data-model-add-url="'.route('login').'"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('for="tg-remember"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('Espace éditorial')
            ->assertSee('Réservé aux membres de la rédaction.');
    }

    public function test_mot_de_passe_oublie_v2(): void
    {
        config(['tinga.design_v2' => true]);

        $this->get('/login/forgot-password')->assertOk()
            ->assertSee('data-model-add-url="'.route('send.mail').'"', false)
            ->assertDontSee('submitBtn', false);
    }

    public function test_reset_v2_transmet_le_token(): void
    {
        config(['tinga.design_v2' => true]);

        $this->get('/reset-password/abc')->assertOk()
            ->assertSee('data-model-add-url="'.route('password.update').'"', false)
            ->assertSee('name="token" value="abc"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_tg_view(): void
    {
        config(['tinga.design_v2' => false]);
        $this->assertSame('pages.auth.login.index', tg_view('pages.auth.login.index'));

        config(['tinga.design_v2' => true]);
        $this->assertSame('v2.pages.auth.login.index', tg_view('pages.auth.login.index'));
        $this->assertSame('v2.pages.auth.login.index', Design::view('pages.auth.login.index'));
        $this->assertSame('pages.auth.register.index', tg_view('pages.auth.register.index'));
    }
}
