<?php

namespace Tests\Feature;

use App\Support\Design;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Sans base de données : on teste le helper et le middleware via une route de test.
 */
class DesignToggleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/__design-test', fn () => tg_layout('base'));
    }

    public function test_flag_false_utilise_l_ancien_layout(): void
    {
        config(['tinga.design_v2' => false]);

        $this->assertSame('base', tg_layout('base'));
        $this->get('/__design-test')->assertOk()->assertSee('base', false);
    }

    public function test_flag_true_utilise_le_layout_v2(): void
    {
        config(['tinga.design_v2' => true]);

        $this->assertSame('v2.base', tg_layout('base'));
        $this->get('/__design-test')->assertOk()->assertSee('v2.base', false);
    }

    public function test_le_flag_est_faux_par_defaut(): void
    {
        $this->assertFalse((bool) config('tinga.design_v2'));
    }

    public function test_apercu_en_local_force_v2_puis_v1(): void
    {
        $this->app['env'] = 'local';
        config(['tinga.design_v2' => false]);

        $this->get('/__design-test?design=v2')->assertSee('v2.base', false);
        // mémorisé en session
        $this->get('/__design-test')->assertSee('v2.base', false);
        $this->get('/__design-test?design=v1')->assertSeeText('base')->assertDontSee('v2.base', false);
    }

    public function test_apercu_ignore_en_production(): void
    {
        $this->app['env'] = 'production';
        config(['tinga.design_v2' => false]);

        $this->assertFalse(Design::previewAllowed());
        $this->get('/__design-test?design=v2')->assertDontSee('v2.base', false);
        $this->assertSame('base', tg_layout('base'));
    }

    public function test_le_layout_v2_se_rend(): void
    {
        Route::middleware('web')->get('/__design-v2-render', fn () => view('v2.base'));
        $html = $this->get('/__design-v2-render')->assertOk()->getContent();

        $this->assertStringContainsString('<body class="tg-v2">', $html);
        $this->assertStringContainsString('assets/css/v2/tinga.css', $html);
        $this->assertStringNotContainsString('bootstrap', $html);
    }
}
