@extends(tg_layout('base'))
@section('title', 'Activer votre compte | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Invitation',
        'heading' => 'Activer votre compte',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Invitation']],
    ])
@endsection
@section('web-content')
    <div class="tg-cp">
        <div class="tg-cp-box">
            <p>Bonjour {{ $invitee->fullName() }}, choisissez votre mot de passe pour activer votre compte ({{ $invitee->email }}).</p>
            <form method="post" action="{{ request()->fullUrl() }}" novalidate>
                @csrf
                <div class="tg-cp-row">
                    <x-tg.field name="password" type="password" label="Mot de passe *" autocomplete="new-password" required help="10 caractères minimum, avec au moins une lettre et un chiffre." />
                    <x-tg.field name="password_confirmation" type="password" label="Confirmation du mot de passe *" autocomplete="new-password" required />
                </div>
                <div class="tg-check">
                    <input type="checkbox" id="tg-terms" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="tg-terms-error" @enderror>
                    <label for="tg-terms">J'accepte les <a href="{{ route('v2.legal.terms') }}" target="_blank" rel="noopener">conditions d'utilisation</a> de la plateforme. *</label>
                </div>
                @error('terms')
                    <p class="tg-error" id="tg-terms-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="tg-cp-actions">
                    <button class="tg-btn tg-btn-primary" type="submit">Activer mon compte</button>
                </div>
            </form>
        </div>
    </div>
@endsection
