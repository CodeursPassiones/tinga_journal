@php
    $tgLastIssue = App\BladeDirectives\CustomDirectives::getLastIssue();
@endphp
{{-- Colonne d'informations de la revue (équivalent de partials/right-aside). --}}
<aside class="tg-side" aria-label="Informations sur la revue">
    <h2 class="tg-sec">Fiche de la revue</h2>
    <dl>
        <dt>Éditeur</dt>
        <dd>Laboratoire LaLD, Université de Kara</dd>
        <dt>ISSN</dt>
        <dd>3078-3992</dd>
        @if ($tgLastIssue)
            <dt>Volume en cours</dt>
            <dd>{{ $tgLastIssue->volume->title }} (année {{ $tgLastIssue->volume->year }})</dd>
            <dt>Numéro courant</dt>
            <dd>{{ $tgLastIssue->title }}</dd>
        @endif
    </dl>

    <h2 class="tg-sec">Éthique</h2>
    <ul>
        <li>Les articles doivent répondre au critère d’originalité et n’avoir été publiés dans aucune revue antérieurement.</li>
        <li>Les articles sont soumis avant publication au logiciel antiplagiat.</li>
        <li>Aucun article contenant des éléments contrevenant à la loi ne peut être publié par la revue Tɩ́ɩ́ŋá.</li>
    </ul>

    <h2 class="tg-sec">Initiateur</h2>
    <img class="tg-logo-labo" src="{{ asset('assets/images/labo.jpg') }}" alt="Laboratoire Langues, Littératures et Développement (LaLD)" width="400" height="100">
</aside>
