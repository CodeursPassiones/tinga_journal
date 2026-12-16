@extends(tg_layout('base'))
@section('title', __('Créer un compte auteur') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Créer un compte auteur pour soumettre un article à la revue Tɩ́ɩ́ŋá'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Espace auteur'),
        'heading' => __('Créer un compte'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Créer un compte')]],
    ])
@endsection
@section('web-content')
    <div class="tg-cp">
        <div class="tg-cp-box">
            <p>@lang('Un compte auteur vous permet de soumettre un manuscrit et de suivre son évaluation. Un courriel de confirmation vous sera envoyé.')</p>
            <form method="post" action="{{ route('v2.register.store') }}" novalidate>
                @csrf
                <div class="tg-cp-row">
                    <x-tg.field name="firstname" :label="__('Prénom *')" autocomplete="given-name" required maxlength="100" />
                    <x-tg.field name="lastname" :label="__('Nom *')" autocomplete="family-name" required maxlength="100" />
                </div>
                <x-tg.field name="email" type="email" :label="__('Adresse électronique *')" autocomplete="email" required maxlength="190" :help="__('De préférence votre adresse institutionnelle.')" />
                <x-tg.field name="institution" :label="__('Institution *')" autocomplete="organization" required maxlength="190" />
                <x-tg.field name="orcid" :label="__('Identifiant ORCID (facultatif)')" maxlength="40" placeholder="0000-0002-1825-0097" />
                <div class="tg-cp-row">
                    <x-tg.field name="password" type="password" :label="__('Mot de passe *')" autocomplete="new-password" required :help="__('10 caractères minimum, avec au moins une lettre et un chiffre.')" />
                    <x-tg.field name="password_confirmation" type="password" :label="__('Confirmation du mot de passe *')" autocomplete="new-password" required />
                </div>
                <div class="tg-cp-trap" aria-hidden="true">
                    <label for="tg-website">@lang('Ne pas remplir ce champ')</label>
                    <input type="text" id="tg-website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="tg-check">
                    <input type="checkbox" id="tg-terms" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="tg-terms-error" @enderror>
                    <label for="tg-terms">@lang('J\'accepte les') <a href="{{ route('v2.legal.terms') }}" target="_blank" rel="noopener">@lang('conditions d\'utilisation')</a> @lang('de la plateforme. *')</label>
                </div>
                @error('terms')
                    <p class="tg-error" id="tg-terms-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="tg-cp-actions">
                    <button class="tg-btn tg-btn-primary" type="submit">@lang('Créer mon compte')</button>
                    <a href="{{ route('login') }}">@lang('J\'ai déjà un compte')</a>
                </div>
            </form>
        </div>
    </div>
@endsection
