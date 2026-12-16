@extends(tg_layout('base'))
@section('title', 'Instructions aux rapporteurs | Tɩ́ɩ́ŋá')
@section('description', 'Instructions aux rapporteurs la revue Tɩ́ɩ́ŋá ')
@section('keywords', 'tinga, revue tinga,Instructions aux rapporteurs,comité de gestion, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Auteurs',
        'heading' => 'Instructions aux rapporteurs',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Instructions aux rapporteurs']],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-menu">
            @include('v2.partials.subnav')

            <div class="tg-prose" style="max-width:none">
                <figure class="tg-figure">
                    <img src="{{ asset('assets/images/A propos/rapporteurs2.jpg') }}" alt="" width="800" height="360">
                </figure>
                <p class="tg-dl">
                    Pour télécharger la version PDF des instructions pour les rapporteurs :
                    <a href="{{ asset('assets/media/grille.pdf') }}" download="Instructions aux rapporteurs.pdf"><strong>Télécharger le PDF</strong></a>
                </p>
                <div>
                            <div>
                                <h2>Grille d’évaluation </h2>
                                <h4>Numéro d'anonymat :</h4>
                            </div>
                        </div>
                        <div>
                            <div>
                                <div>
                                    <p><strong>Spécialité :</strong></p>
                                    <p><strong>Titre de l’article :</strong></p>
                                    <p><strong>Commentaire sur le contenu de l’article :</strong></p>
                                    <p><strong>Intérêt et originalité du texte :</strong></p>
                                    <p><strong>Appréciation détaillée sur le texte :</strong></p>
                                    <p><strong>Cocher la case correspondant au critère retenu (X). Une seule case doit
                                            être cochée pour chaque critère.</strong></p>
                                </div>
                            </div>
                            <table class="tg-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Critères / Évaluation</th>
                                        <th scope="col">Insuffisant</th>
                                        <th scope="col">Passable</th>
                                        <th scope="col">Bon</th>
                                        <th scope="col">Excellent</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Intérêt et originalité de la contribution</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Cohérence du sujet par rapport à la thématique ou au domaine de l’appel à
                                            contribution</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Qualité rédactionnelle (clarté, style, vocabulaire)</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Qualité du titre (précision, clarté, formulation)</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Contextualisation de la question traitée par rapport à la littérature sur le
                                            sujet</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Clarté de la problématique</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Elaboration des objectifs (précision, clarté)</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Présentation de la méthodologie</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Structure de l’article / rigueur du plan</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Efficacité de l’argumentation</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Adéquation de la conclusion avec l’ensemble de l’analyse</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Pertinence de la bibliographie</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Qualité de l’illustration</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Conformité du résumé et des mots clés avec le contenu de l’article</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div>
                            <h2>Avis de l’évaluateur :</h2>
                            <table class="tg-table">
                                <tr>
                                    <td>Article accepté en l’état</td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>Article accepté avec corrections mineures</td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>Article accepté avec corrections importantes. Dans ce cas,
                                        accepteriez-vous de relire l’article corrigé ? </td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>Article rejeté</td>
                                    <td></td>
                                </tr>
                            </table>
                            <p><strong>Auteur de la fiche :</strong></p>
                            <p><strong>Date de retour de la fiche : </strong></p>
                            <p><strong><a href="mailto:tiingalald@gmail.com">A renvoyer
                                        à l’adresse mail de la revue : cliquez pour envoyer
                                    </a></strong></p>
                        </div>
            </div>
        </div>
    </div>
@endsection
