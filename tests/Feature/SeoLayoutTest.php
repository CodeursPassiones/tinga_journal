<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Issue #13 : le nouveau layout (v2.base) doit porter les mêmes balises SEO
 * que l'ancien (base) : title, description, robots, canonical, Open Graph,
 * et les balises poussées dans la pile « head » (Google Scholar, JSON-LD).
 */
class SeoLayoutTest extends TestCase
{
    private function renderWith(string $layout): string
    {
        View::share('errors', new ViewErrorBag());

        return Blade::render(<<<BLADE
@extends('{$layout}')
@section('title', 'Titre test | Tɩ́ɩ́ŋá')
@section('description', 'Description test')
@section('robots', 'noindex,follow')
@section('canonical', 'https://revue-tinga.com/canonique')
@section('og_type', 'article')
@push('head')
<meta name="citation_title" content="Titre test">
@endpush
@section('web-content')
contenu
@endsection
BLADE);
    }

    /** Extrait les balises SEO de l'en-tête, sans les espaces. */
    private function seoTags(string $html): array
    {
        preg_match_all('/<(title>[^<]*<\/title|meta (?:name|property)="(?:description|keywords|robots|og:[a-z_]+|twitter:card|citation_[a-z_]+)"[^>]*|link rel="canonical"[^>]*)>/u', $html, $m);

        return $m[0];
    }

    public function test_les_deux_layouts_ont_les_memes_balises_seo(): void
    {
        $old = $this->seoTags($this->renderWith('base'));
        $new = $this->seoTags($this->renderWith('v2.base'));

        $this->assertNotEmpty($old);
        $this->assertSame($old, $new);
    }

    public function test_le_layout_v2_porte_les_balises_attendues(): void
    {
        $html = $this->renderWith('v2.base');

        $this->assertStringContainsString('<title>Titre test | Tɩ́ɩ́ŋá</title>', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://revue-tinga.com/canonique">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta name="citation_title" content="Titre test">', $html);
        $this->assertSame(1, substr_count($html, 'name="viewport"'));
        $this->assertSame(1, substr_count($html, '<title>'));
    }
}
