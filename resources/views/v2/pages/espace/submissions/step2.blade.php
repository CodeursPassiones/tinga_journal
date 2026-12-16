@extends('v2.espace')
@section('title', __('Soumission : auteurs') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    <h1>@lang('Modifier la soumission')</h1>
    <p class="tg-ad-lead">@lang('Étape 2 sur 4 : auteurs.')</p>
    @include('v2.pages.espace.submissions.partials-stepper')

    <form method="post" action="{{ route('espace.submissions.save', [$submission, 2]) }}" novalidate>
        @csrf
        <div class="tg-sb-card">
            <h2>@lang('Auteur correspondant')</h2>
            <p>{{ $author->fullName() }} ({{ $author->email }})@if ($author->institution), {{ $author->institution }}@endif @if ($author->orcid), ORCID {{ $author->orcid }}@endif</p>
            <p class="tg-help">@lang('Vous êtes le premier auteur. Modifiez vos informations dans') <a href="{{ \App\Support\Menu::url('espace.account') ?? '#' }}">@lang('Mon compte')</a>.</p>
            @php $corr = collect($coauthors)->search(fn ($c) => ! empty($c['corresponding'])); @endphp
            <div class="tg-check">
                <input type="radio" id="corr-me" name="corresponding" value="me" @checked(old('corresponding', $corr === false ? 'me' : (string) $corr) === 'me')>
                <label for="corr-me">@lang('Je suis l\'auteur correspondant')</label>
            </div>
        </div>

        <div class="tg-sb-card">
            <h2>@lang('Co-auteurs')</h2>
            @if ($errors->has('coauthors') || $errors->has('coauthors.*'))
                <p class="tg-error" role="alert">{{ $errors->first('coauthors') }}</p>
            @endif
            @forelse ($coauthors as $i => $c)
                <fieldset class="tg-sb-coauthor">
                    <legend>{{ __('Co-auteur :n', ['n' => $i + 1]) }}</legend>
                    <div class="tg-sb-row">
                        <x-tg.field :name="'coauthors.'.$i.'.name'" :id="'co-name-'.$i" :label="__('Nom complet *')" :value="$c['name'] ?? ''" maxlength="150" />
                        <x-tg.field :name="'coauthors.'.$i.'.email'" :id="'co-email-'.$i" type="email" :label="__('Courriel *')" :value="$c['email'] ?? ''" maxlength="190" />
                    </div>
                    <div class="tg-sb-row">
                        <x-tg.field :name="'coauthors.'.$i.'.institution'" :id="'co-inst-'.$i" :label="__('Institution')" :value="$c['institution'] ?? ''" maxlength="190" />
                        <x-tg.field :name="'coauthors.'.$i.'.orcid'" :id="'co-orcid-'.$i" :label="__('ORCID')" :value="$c['orcid'] ?? ''" maxlength="40" placeholder="0000-0002-1825-0097" />
                    </div>
                    <div class="tg-sb-row">
                        <x-tg.field :name="'coauthors.'.$i.'.order'" :id="'co-order-'.$i" type="number" :label="__('Ordre dans la liste des auteurs')" :value="$c['order'] ?? $i + 2" min="2" max="99" :help="__('Le premier auteur est vous-même.')" />
                        <div class="tg-check">
                            <input type="radio" id="corr-{{ $i }}" name="corresponding" value="{{ $i }}" @checked((string) old('corresponding', $corr === false ? 'me' : (string) $corr) === (string) $i)>
                            <label for="corr-{{ $i }}">@lang('Auteur correspondant')</label>
                        </div>
                    </div>
                    <button class="tg-btn tg-btn-outline tg-btn-sm" type="submit" name="action" value="remove_coauthor_{{ $i }}" formnovalidate>@lang('Retirer ce co-auteur')</button>
                </fieldset>
            @empty
                <p class="tg-ad-empty">@lang('Aucun co-auteur. Vous pouvez en ajouter si nécessaire.')</p>
            @endforelse
            <button class="tg-btn tg-btn-outline" type="submit" name="action" value="add_coauthor" formnovalidate>@lang('Ajouter un co-auteur')</button>
        </div>
        @include('v2.pages.espace.submissions.partials-nav')
    </form>
@endsection
