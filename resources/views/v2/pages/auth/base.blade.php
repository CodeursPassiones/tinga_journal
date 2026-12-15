@extends('v2.auth')
@section('robots', 'noindex,nofollow')

@section('web-content')
    <div class="tg-auth-wrap">
        <div class="tg-auth-card">
            <h1>@yield('auth-title')</h1>
            @hasSection('auth-lead')
                <p class="tg-auth-lead">@yield('auth-lead')</p>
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
        <p class="tg-auth-help">Un problème d'accès ? <a href="mailto:tiingalald@gmail.com">Écrire à tiingalald@gmail.com</a></p>
    </div>
@endsection

@push('js')
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
@endpush
