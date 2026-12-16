@extends('v2.espace')
@section('title', __('Mes soumissions') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    <div class="tg-sb-head">
        <h1>@lang('Mes soumissions')</h1>
        <a class="tg-btn tg-btn-primary" href="{{ route('espace.submissions.create') }}">@lang('Nouvelle soumission')</a>
    </div>

    @if ($submissions->isEmpty())
        <p class="tg-ad-empty">@lang('Vous n\'avez pas encore de soumission.')</p>
    @else
        <div class="tg-sb-wrap">
            <div class="tg-ad-tablewrap">
            <table class="tg-sb-table">
                <caption class="tg-sr-only">@lang('Liste de vos soumissions')</caption>
                <thead><tr><th scope="col">@lang('Matricule')</th><th scope="col">@lang('Titre')</th><th scope="col">@lang('Date')</th><th scope="col">@lang('Étape')</th><th scope="col"><span class="tg-sr-only">@lang('Actions')</span></th></tr></thead>
                <tbody>
                @foreach ($submissions as $s)
                    <tr>
                        <td class="tg-sb-mat">{{ $s->matricule ?: '-' }}</td>
                        <td><a href="{{ route('espace.submissions.show', $s) }}">{{ $s->title ?: __('Sans titre') }}</a>
                            @if ($s->stage === 'revisions')<br><strong>@lang('Action attendue : révisions demandées')</strong>@endif</td>
                        <td>{{ ($s->submitted_at ?? $s->updated_at)->translatedFormat('j F Y') }}</td>
                        <td><span class="tg-st tg-st-{{ $s->stageColor() }}">{{ $s->stageLabel() }}</span></td>
                        <td>
                            @if ($s->isDraft())
                                <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('espace.submissions.show', $s) }}">@lang('Reprendre')</a>
                                <details class="tg-ad-confirm">
                                    <summary class="tg-btn tg-btn-danger tg-btn-sm">@lang('Supprimer')</summary>
                                    <form method="post" action="{{ route('espace.submissions.destroy', $s) }}">@csrf @method('DELETE')
                                        <p>@lang('Supprimer définitivement ce brouillon et ses fichiers ?')</p>
                                        <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">@lang('Confirmer la suppression')</button>
                                    </form>
                                </details>
                            @else
                                <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('espace.submissions.show', $s) }}">@lang('Suivre')</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
</div>
        </div>
        {{ $submissions->links('v2.partials.pagination') }}
    @endif
@endsection
