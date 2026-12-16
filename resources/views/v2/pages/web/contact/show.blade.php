@extends(tg_layout('base'))
@section('title', __('Contact') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Écrire à la rédaction de la revue Tɩ́ɩ́ŋá'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Nous écrire'),
        'heading' => __('Contact'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Contact')]],
    ])
@endsection
@section('web-content')
    <div class="tg-rv tg-rv-wide">
        @if (session('success'))
            <div class="tg-rv-ok" role="status">{{ session('success') }}</div>
        @endif
        @error('rate')
            <div class="tg-ad-alert" role="alert">{{ $message }}</div>
        @enderror
        <div class="tg-rv-contact">
            <aside>
                <h2>{{ tinga_setting('journal.name') }}</h2>
                <dl class="tg-rv-dl">
                    @if ($v = tinga_setting('journal.address'))
                        <dt>@lang('Adresse')</dt><dd>{{ $v }}</dd>
                    @endif
                    @if ($v = tinga_setting('journal.email'))
                        <dt>@lang('Courriel')</dt><dd><a href="mailto:{{ $v }}">{{ $v }}</a></dd>
                    @endif
                    @php($phones = (array) tinga_setting('journal.phones', []))
                    @if ($phones)
                        <dt>@lang('Téléphone')</dt>
                        <dd>@foreach ($phones as $p)<a href="tel:{{ preg_replace('/[^+\d]/', '', $p) }}">{{ $p }}</a>@if (! $loop->last) · @endif @endforeach</dd>
                    @endif
                </dl>
            </aside>
            <div>
                <form class="tg-rv-form" method="post" action="{{ route('v2.contact.send') }}" novalidate>
                    @csrf
                    <x-tg.field name="name" :label="__('v2.contact_name')" autocomplete="name" required maxlength="150" />
                    <x-tg.field name="email" type="email" :label="__('Courriel *')" autocomplete="email" required maxlength="190" />
                    <x-tg.field name="subject" :label="__('Sujet *')" required maxlength="190" />
                    <x-tg.field name="message" as="textarea" :label="__('Message *')" rows="6" required maxlength="5000" />
                    <div class="tg-rv-trap" aria-hidden="true">
                        <label for="tg-website">@lang('Ne pas remplir ce champ')</label>
                        <input type="text" id="tg-website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="tg-check">
                        <input type="checkbox" id="tg-consent" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="tg-consent-error" @enderror>
                        <label for="tg-consent">{!! __('J\'accepte que mon message et mes coordonnées soient enregistrés pour traiter ma demande (voir la') !!} <a href="{{ route('v2.legal.privacy') }}">@lang('politique de confidentialité')</a>). *</label>
                    </div>
                    @error('consent')
                        <p class="tg-error" id="tg-consent-error" role="alert">{{ $message }}</p>
                    @enderror
                    <button class="tg-btn tg-btn-primary" type="submit" style="margin-top:18px">@lang('Envoyer le message')</button>
                </form>
            </div>
        </div>
    </div>
@endsection
