@extends('v2.espace')
@section('title', __('Mon compte') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('web-content')
    <h1>@lang('Mon compte')</h1>
    <p class="tg-ad-lead">@lang('Vos informations personnelles et votre mot de passe.')</p>

    <section class="tg-cp-card" aria-labelledby="cp-profil">
        <h2 id="cp-profil">@lang('Profil')</h2>
        <form method="post" action="{{ route('espace.profile.update') }}" novalidate>
            @csrf
            <div class="tg-cp-row">
                <x-tg.field name="firstname" :label="__('Prénom *')" :value="$user->firstname" autocomplete="given-name" required maxlength="100" />
                <x-tg.field name="lastname" :label="__('Nom *')" :value="$user->lastname" autocomplete="family-name" required maxlength="100" />
            </div>
            <div class="tg-field">
                <label class="tg-label" for="tg-email">@lang('Adresse électronique')</label>
                <input class="tg-input tg-cp-readonly" id="tg-email" type="email" value="{{ $user->email }}" readonly aria-describedby="tg-email-help">
                <p class="tg-help" id="tg-email-help">@lang('L\'adresse ne peut pas être modifiée ici. Contactez la rédaction en cas de changement.')</p>
            </div>
            <x-tg.field name="institution" :label="__('Institution')" :value="$user->institution" autocomplete="organization" maxlength="190" />
            <x-tg.field name="orcid" :label="__('Identifiant ORCID')" :value="$user->orcid" maxlength="40" placeholder="0000-0002-1825-0097" />
            <x-tg.field name="bio" as="textarea" :label="__('Notice biographique')" :value="$user->bio" rows="4" maxlength="255" :help="__('255 caractères au maximum.')" />
            <x-tg.field name="locale" as="select" :label="__('Langue préférée')" :value="$user->locale ?: 'fr'" :options="['fr' => 'Français', 'en' => 'English']" />
            <div class="tg-cp-actions"><button class="tg-btn tg-btn-primary" type="submit">@lang('Enregistrer')</button></div>
        </form>
    </section>

    <section class="tg-cp-card" aria-labelledby="cp-notifications-title" id="cp-notifications">
        <h2 id="cp-notifications-title">@lang('Notifications')</h2>
        <p class="tg-help">@lang('Toutes les notifications apparaissent dans l\'application. Choisissez celles que vous recevez aussi par courriel.')</p>
        <form method="post" action="{{ route('espace.account.notifications') }}">
            @csrf
            @foreach (\App\Support\Notifier::categoriesFor($user) as $key => $cat)
                <fieldset class="tg-field">
                    <legend class="tg-label">{{ __($cat['label']) }}</legend>
                    <p class="tg-help" id="np-{{ $key }}-help">{{ __($cat['help']) }}</p>
                    @if ($cat['mandatory'])
                        <p>@lang('Toujours envoyée par courriel (notification obligatoire).')</p>
                    @else
                        @php($current = ($user->notification_preferences[$key] ?? 'email') === 'app' ? 'app' : 'email')
                        <label><input type="radio" name="prefs[{{ $key }}]" value="email" @checked($current === 'email') aria-describedby="np-{{ $key }}-help"> @lang('Courriel immédiat et dans l\'application')</label><br>
                        <label><input type="radio" name="prefs[{{ $key }}]" value="app" @checked($current === 'app') aria-describedby="np-{{ $key }}-help"> @lang('Dans l\'application seulement')</label>
                    @endif
                </fieldset>
            @endforeach
            <div class="tg-cp-actions"><button class="tg-btn tg-btn-primary" type="submit">@lang('Enregistrer les préférences')</button></div>
        </form>
    </section>

    <section class="tg-cp-card" aria-labelledby="cp-mdp">
        <h2 id="cp-mdp">@lang('Changer de mot de passe')</h2>
        <form method="post" action="{{ route('espace.profile.password') }}" novalidate>
            @csrf
            <x-tg.field name="current_password" type="password" :label="__('Mot de passe actuel *')" autocomplete="current-password" required />
            <div class="tg-cp-row">
                <x-tg.field name="password" type="password" :label="__('Nouveau mot de passe *')" autocomplete="new-password" required :help="__('10 caractères minimum, avec au moins une lettre et un chiffre.')" />
                <x-tg.field name="password_confirmation" type="password" :label="__('Confirmation *')" autocomplete="new-password" required />
            </div>
            <div class="tg-cp-actions"><button class="tg-btn tg-btn-outline" type="submit">@lang('Changer le mot de passe')</button></div>
        </form>
    </section>
@endsection
