@extends('v2.espace')
@section('title', __('Soumission : envoi') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    @php $d = old() ? old() : $decl; @endphp
    <h1>@lang('Modifier la soumission')</h1>
    <p class="tg-ad-lead">@lang('Étape 4 sur 4 : déclarations, vérification et envoi.')</p>
    @include('v2.pages.espace.submissions.partials-stepper')

    <form method="post" action="{{ route('espace.submissions.save', [$submission, 4]) }}" novalidate>
        @csrf
        <div class="tg-sb-card">
            <h2>@lang('Déclarations')</h2>
            @foreach (\App\Models\Submission::DECLARATIONS as $key => $label)
                <div class="tg-check">
                    <input type="checkbox" id="decl-{{ $key }}" name="{{ $key }}" value="1" @checked(! empty($d[$key]))
                        @error($key) aria-invalid="true" aria-describedby="decl-{{ $key }}-error" @enderror>
                    @if ($key === 'terms' && Route::has('v2.legal.terms') && Route::has('v2.legal.privacy'))
                        <label for="decl-{{ $key }}">@lang('J\'accepte les') <a href="{{ route('v2.legal.terms') }}" target="_blank" rel="noopener">@lang('conditions d\'utilisation')</a> @lang('et la') <a href="{{ route('v2.legal.privacy') }}" target="_blank" rel="noopener">@lang('politique de confidentialité')</a>. *</label>
                    @else
                        <label for="decl-{{ $key }}">{{ $label }} *</label>
                    @endif
                    @error($key)<p class="tg-error" id="decl-{{ $key }}-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <fieldset class="tg-cp-checks">
                <legend>@lang('Conflit d\'intérêts *')</legend>
                <div class="tg-check"><input type="radio" id="conf-no" name="conflict" value="no" @checked(($d['conflict'] ?? null) === 'no')><label for="conf-no">@lang('Aucun conflit d\'intérêts')</label></div>
                <div class="tg-check"><input type="radio" id="conf-yes" name="conflict" value="yes" @checked(($d['conflict'] ?? null) === 'yes')><label for="conf-yes">@lang('J\'ai un conflit d\'intérêts à déclarer')</label></div>
                @error('conflict')<p class="tg-error" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            <x-tg.field name="conflict_text" as="textarea" :label="__('Nature du conflit d\'intérêts (si oui)')" :value="$d['conflict_text'] ?? ''" rows="3" maxlength="2000" />
            <x-tg.field name="funding" as="textarea" :label="__('Financement (facultatif)')" :value="$d['funding'] ?? ''" rows="3" maxlength="2000" :help="__('Organismes ou projets ayant financé ce travail.')" />
        </div>

        <div class="tg-sb-card">
            <h2>@lang('Récapitulatif')</h2>
            <dl class="tg-sb-dl">
                <dt>@lang('Titre')</dt><dd>{{ $submission->title ?: __('Non renseigné') }}</dd>
                <dt>@lang('Titre en anglais')</dt><dd>{{ $submission->title_en ?: __('Non renseigné') }}</dd>
                <dt>@lang('Type')</dt><dd>{{ __(\App\Models\Submission::ARTICLE_TYPES[$submission->article_type] ?? 'Non renseigné') }}</dd>
                <dt>@lang('Discipline')</dt><dd>{{ $submission->discipline?->name ?? __('Non renseignée') }}</dd>
                <dt>@lang('Langue')</dt><dd>{{ __(\App\Models\Submission::languages()[$submission->language] ?? 'Non renseignée') }}</dd>
                <dt>@lang('Appel visé')</dt><dd>{{ $submission->call?->title ?? __('Aucun (varia)') }}</dd>
                <dt>@lang('Mots-clés')</dt><dd>{{ $submission->keywords ?: 'Non renseignés' }} / {{ $submission->keywords_en ?: 'not provided' }}</dd>
                <dt>@lang('Auteurs')</dt><dd>{{ auth()->user()->fullName() }}@foreach ($submission->coauthors ?? [] as $c), {{ $c['name'] }}@endforeach</dd>
                <dt>@lang('Fichiers')</dt>
                <dd>
                    @forelse ($submission->files as $f)
                        {{ __(\App\Models\SubmissionFile::TYPES[$f->type] ?? $f->type) }} : {{ $f->original_name }}@if (! $loop->last)<br>@endif
                    @empty
                        @lang('Aucun fichier déposé.')
                    @endforelse
                </dd>
            </dl>
            <p class="tg-help">@lang('L\'envoi est définitif : vous ne pourrez plus modifier ces informations, sauf si la rédaction demande des révisions.')</p>
        </div>
        @include('v2.pages.espace.submissions.partials-nav')
    </form>
@endsection
