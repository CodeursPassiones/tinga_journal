{{-- En-tête de page interne : fil d'Ariane + titre. Variables : $crumbs (liste pour x-tg.breadcrumb), $heading, $eyebrow (facultatif). --}}
<div class="tg-crumbs">
    <div class="tg-crumbs-in">
        <x-tg.breadcrumb :items="$crumbs" />
    </div>
</div>
<section class="tg-pagehead">
    <div class="tg-pagehead-in">
        @isset($eyebrow)
            <span class="tg-eyebrow">{{ $eyebrow }}</span>
        @endisset
        <h1>{{ $heading }}</h1>
    </div>
</section>
