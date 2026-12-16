@extends('v2.pages.admin.base')
@section('title', 'Message de contact - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <p><a class="tg-ad-back" href="{{ route('admin.contact-messages.index') }}">&larr; Boîte de réception</a></p>
    <h1>{{ $message->subject }}</h1>
    <p class="tg-ad-lead">De {{ $message->name }} (<a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re : '.$message->subject) }}">{{ $message->email }}</a>), le {{ $message->created_at->format('d/m/Y à H:i') }}
        @if ($message->handled_at) · Traité le {{ $message->handled_at->format('d/m/Y') }} @endif</p>
    @include('v2.pages.admin.partials.flash')
    <div class="tg-ad-msg">{{ $message->message }}</div>

    <div class="tg-ad-actions" style="margin-top:18px">
        <a class="tg-btn tg-btn-primary tg-btn-sm" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re : '.$message->subject) }}">Répondre par courriel</a>
        @foreach ([$message->handled_at ? ['unhandled', 'Marquer comme non traité'] : ['handled', 'Marquer comme traité'], $message->read_at ? ['unread', 'Marquer comme non lu'] : ['read', 'Marquer comme lu']] as [$action, $label])
            <form method="post" action="{{ route('admin.contact-messages.update', $message) }}" class="tg-ad-inline">
                @csrf
                <input type="hidden" name="action" value="{{ $action }}">
                <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm">{{ $label }}</button>
            </form>
        @endforeach
        @role('admin')
            <form method="post" action="{{ route('admin.contact-messages.destroy', $message) }}" class="tg-ad-inline" onsubmit="return confirm('Supprimer définitivement ce message ?');">
                @csrf
                <button type="submit" class="tg-btn tg-btn-danger tg-btn-sm">Supprimer</button>
            </form>
        @endrole
    </div>
@endsection
