@extends(tg_layout('base'))
@section('title', __('Activer votre compte') . ' | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Invitation'),
        'heading' => __('Activer votre compte'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Invitation')]],
    ])
@endsection
@section('web-content')
    <div class="tg-cp">
        <div class="tg-cp-box">
            <p>{{ __('Bonjour :name, choisissez votre mot de passe pour activer votre compte (:email).', ['name' => $invitee->fullName(), 'email' => $invitee->email]) }}</p>
            <form method="post" action="{{ request()->fullUrl() }}" novalidate>
                @csrf
                <div class="tg-cp-row">
                    <x-tg.field name="password" type="password" :label="__('Mot de passe *')" autocomplete="new-password" required :help="__('10 caractères minimum, avec au moins une lettre et un chiffre.')" />
                    <x-tg.field name="password_confirmation" type="password" :label="__('Confirmation du mot de passe *')" autocomplete="new-password" required />
                </div>
                <div class="tg-check">
                    <input type="checkbox" id="tg-terms" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="tg-terms-error" @enderror>
                    <label for="tg-terms">@lang('J\'accepte les') <a href="{{ route('v2.legal.terms') }}" target="_blank" rel="noopener">@lang('conditions d\'utilisation')</a> @lang('de la plateforme. *')</label>
                </div>
                @error('terms')
                    <p class="tg-error" id="tg-terms-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="tg-cp-actions">
                    <button class="tg-btn tg-btn-primary" type="submit">@lang('Activer mon compte')</button>
                </div>
            </form>
        </div>
    </div>
@endsection
