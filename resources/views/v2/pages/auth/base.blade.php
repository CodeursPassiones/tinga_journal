@extends('v2.auth')
@section('robots', 'noindex,nofollow')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection

@section('web-content')
    <div class="tg-auth-wrap">
        <div class="tg-auth-card">
            <h1>@yield('auth-title')</h1>
            @hasSection('auth-lead')
                <p class="tg-auth-lead">@yield('auth-lead')</p>
            @endif

            @if (session('success'))
                <div class="tg-cp-ok" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="tg-auth-errors" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="tg-auth-errors" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('guest-content')

            <div class="tg-auth-links">
                @yield('auth-links')
            </div>
        </div>
        <p class="tg-auth-help">@lang('Un problème d\'accès ?') <a href="mailto:tiingalald@gmail.com">{{ __('Écrire à :email', ['email' => 'tiingalald@gmail.com']) }}</a></p>
    </div>
@endsection

@push('js')
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
@endpush
