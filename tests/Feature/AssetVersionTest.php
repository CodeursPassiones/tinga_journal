<?php

namespace Tests\Feature;

use Tests\TestCase;

class AssetVersionTest extends TestCase
{
    public function test_asset_v_ajoute_la_date_de_modification(): void
    {
        $path = 'assets/css/v2/tinga.css';
        $this->assertSame(asset($path).'?v='.filemtime(public_path($path)), asset_v($path));
    }

    public function test_asset_v_sans_fichier_retombe_sur_asset(): void
    {
        $this->assertSame(asset('assets/inexistant.css'), asset_v('assets/inexistant.css'));
    }

    public function test_les_layouts_v2_versionnent_css_et_js(): void
    {
        foreach (['base', 'auth', 'admin', 'espace'] as $layout) {
            $src = file_get_contents(resource_path("views/v2/{$layout}.blade.php"));
            $this->assertDoesNotMatchRegularExpression('/(rel="stylesheet"|<script src=)[^>]*\{\{ asset\(/', $src, $layout);
        }
    }
}
