@extends('v2.admin')
@section('robots', 'noindex,nofollow')
@section('web-content')
    @auth
        @yield('admin-content')
    @endauth
@endsection
