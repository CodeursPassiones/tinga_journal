@extends('v2.pages.admin.base')
@section('title', 'Paramètres du compte - Administration')
@section('admin-content')
    <h1>Paramètres du compte</h1>
    <p class="tg-ad-lead">Vos informations personnelles et votre mot de passe.</p>

    @include('v2.pages.admin.account.informations')
    @include('v2.pages.admin.account.password')
@endsection
@push('js')
    <script src="{{ asset('app-js/crud/put.js') }}"></script>
@endpush
