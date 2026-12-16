{{-- Couverture d'un numéro : image si présente, sinon visuel par défaut. Variable : $issue. --}}
@php($tgCover = \App\Support\PublicFile::url($issue->cover_path))
<span class="tg-icover">
    @if ($tgCover)
        <img src="{{ $tgCover }}" alt="Couverture du numéro {{ $issue->title }}" loading="lazy">
    @else
        <span class="tg-icover-default" aria-hidden="true">
            <strong>Tɩ́ɩ́ŋá</strong>
            <small>{{ \App\Support\IssueLabel::long($issue) }}@if (\App\Support\IssueLabel::year($issue)) · {{ \App\Support\IssueLabel::year($issue) }}@endif</small>
            <i></i>
        </span>
    @endif
</span>
