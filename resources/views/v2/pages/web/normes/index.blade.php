@extends(tg_layout('base'))
@section('title', 'Normes éditoriales | Tɩ́ɩ́ŋá')
@section('description', 'Normes Editoriales de la revue Tɩ́ɩ́ŋá ')
@section('keywords', 'tinga, revue tinga,Normes Editoriales de la revue tinga,comité de gestion, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Auteurs',
        'heading' => 'Normes éditoriales de la revue',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Normes éditoriales']],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-menu tg-with-aside">
            @include('v2.partials.subnav')

            <div class="tg-prose">
                <figure class="tg-figure">
                    <img src="{{ asset('assets/images/A propos/normes.jpg') }}" alt="" width="800" height="350">
                </figure>
                <p class="tg-dl">
                    Pour télécharger la version PDF de la ligne éditoriale de la revue :
                    <a href="{{ asset('assets/media/normes.pdf') }}" download="Ligne éditoriale.pdf"><strong>Télécharger le PDF</strong></a>
                </p>
            <div>
                <div>
                    <h2>Ligne éditoriale de la revue Tɩ́ɩ́ŋá</h2>
                    <p>La revue Tɩ́ɩ́ŋá reçoit pour publication des contributions originales envoyées en
                        version Word à l’adresse : <a href="mailto:tiingalald@gmail.com">tiingalald@gmail.com</a></p>
                </div>
            </div>

            <div>
                <h2>Informations sur le ou (les) contributeur(s) <i>(à la première page (en haut et centré))</i></h2>
                <div>
                    <p><strong>NOM et prénom(s) de l’auteur ou des auteurs</strong> (le nom est en lettres
                        capitales) : </p>
                    <p><strong>Institution d’appartenance</strong> (Université, Grande, Ecole, Institut,
                        etc.) :</p>
                    <p><strong>Contact téléphonique</strong> :</p>
                    <p><strong>E-mail</strong> :</p>
                </div>

            </div>
            <div>
                <h2>Présentation des contributions</h2>
                <div>
                    <div>
                        <p><strong>Volume </strong>: La taille du manuscrit est comprise entre 5000 et 8000
                            mots.</p>
                        <p><strong>Format </strong>: papier A4,</p>
                        <p><strong>Police</strong> : Times New Roman, </p>
                        <p><strong>Taille</strong> : 12,</p>
                        <p>Interligne 1 pour les citations en retrait et 1,15 pour le reste du texte.
                            Les soulignement et mise en gras de quelque caractère que ce soit, dans le
                            texte, ne
                            sont pas acceptés.</p>
                    </div>
                </div>

            </div>
            <div>
                <h2>Structure de l’article</h2>
                <div>
                    <div>
                        <p>La structure d’un article, doit être conforme aux règles de rédaction
                            scientifique, selon que l’article est une contribution théorique ou résulte
                            d’une recherche de terrain.</p>
                        <p><strong>Pour un article qui est une contribution théorique et fondamentale
                            </strong>: Titre, Prénom et Nom de l’auteur, Institution d’attache, adresse
                            électronique, résumé en français, mots clés, Abstract, Key words, Introduction
                            (justification du sujet, problématique, hypothèses/objectifs scientifiques,
                            approche), développement articulé, conclusion, bibliographie. </p>
                        <p><strong>Pour un article qui résulte d’une recherche de terrain
                            </strong>:titre, prétnom et nom de l’auteur, institution d’attache, adresse
                            électronique, résumé en français, mots clés, Abstract, Key words, introduction,
                            méthodologie, résultats et discussion, conclusion, bibliographie. </p>
                        <p>Les articulations d’un article, à l’exception de l’introduction, de la
                            conclusion, de la bibliographie, doivent être titrées, et numérotées par des
                            chiffres (exemples : 1. ; 1.1. ; 1.2 ; 2. ; 2.2. ; 2.2.1 ; 2.2.2. ; 3. ; etc.).
                            Les passages cités sont présentés en romain et entre guillemets. Lorsque la
                            phrase citant et la citation dépassent trois lignes, il faut aller à la ligne,
                            pour présenter la citation (interligne 1) en romain et en retrait, en diminuant
                            la taille de police d’un point.
                        </p>
                        <p><strong>Les références de citation sont intégrées au texte citant, selon les cas,
                                de la façon suivante
                            </strong>:Initiale(s) du Prénom ou des Prénoms de l’auteur. Nom de l’Auteur,
                            année de publication, pages citées) ;
                            Initiale (s) du Prénom ou des Prénoms de l’auteur. Nom de l’Auteur (année de
                            publication, pages citées).
                        </p>
                        <h3>Exemple</h3>
                        <div>En effet, le but poursuivi par M. Ascher (1998, p. 223), est « d’élargir
                            l’histoire des mathématiques de telle sorte qu’elle acquière une perspective
                            multiculturelle et globale (…), d’accroitre le domaine des mathématiques : alors
                            qu’elle s’est pour l’essentiel occupée du groupe professionnel occidental que
                            l’on appelle les mathématiciens (…) ».
                            Pour dire plus amplement ce qu’est cette capacité de la société civile, qui dans
                            son déploiement effectif, atteste qu’elle peut porter le développement et
                            l’histoire, S. B. Diagne (1991, p. 2) écrit:
                            <blockquote>Qu’on ne s’y trompe pas : de
                                toute manière, les
                                populations ont toujours su
                                opposer à la philosophie de l’encadrement et à son volontarisme leurs
                                propres stratégies de contournements. Celles-là, par exemple, sont lisibles
                                dans le dynamisme, ou à tout le moins, dans la créativité dont sait preuve
                                ce que l’on désigne sous le nom de secteur informel et à qui il faudra
                                donner l’appellation positive d’économie populaire.</blockquote>
                            Le philosophe ivoirien a raison, dans une certaine mesure, de lire, dans ce choc
                            déstabilisateur, le processus du sous-développement. Ainsi qu’il le dit :
                            <blockquote>le processus du
                                sous-développement résultant de ce choc est vécu concrètement par les
                                populations concernées comme une crise globale : crise socio-économique
                                (exploitation brutale, chômage permanent, exode accéléré et douloureux),
                                mais aussi crise socio-culturelle et de civilisation traduisant une
                                impréparation sociohistorique et une inadaptation des cultures et des
                                comportements humains aux formes de vie imposées par les technologies
                                étrangères. (S. Diakité, 1985, p. 105).</blockquote>
                        </div>
                        <div>
                            Les sources historiques, les références d’informations orales et les notes
                            explicatives sont numérotées en série continue et présentées en bas de page.
                            N.B. : Lorsqu’une citation provient d’une source Internet dont l’auteur est
                            connu, le principe de présentation des sources dans le texte s’applique, à la
                            différence qu’il n’y a pas d’indication de page. Lorsqu’il n’y a pas d’auteur,
                            cette source se place en bas de page.
                            Les divers éléments d’une référence bibliographique sont présentés comme suit :
                            NOM et Prénom (s) de l’auteur, Année de publication, Zone titre, Lieu de
                            publication, Zone Editeur, pages (p.) occupées par l’article dans la revue ou
                            l’ouvrage collectif. Dans la zone titre, le titre d’un article est présenté en
                            romain et entre guillemets, celui d’un ouvrage, d’un mémoire ou d’une thèse,
                            d’un rapport, d’une revue ou d’un journal est présenté en italique. Dans la zone
                            Editeur, on indique la Maison d’édition (pour un ouvrage), le Nom et le
                            numéro/volume de la revue (pour un article). Au cas où un ouvrage est une
                            traduction et/ou une réédition, il faut préciser après le titre le nom du
                            traducteur et/ou l’édition (ex : 2nde éd.).
                            Ne sont présentées dans les références bibliographiques que les références des
                            documents cités. Les références bibliographiques sont présentées par ordre
                            alphabétique des noms d’auteur.

                        </div>

                    </div>
                </div>
            </div>
            <div>
                <h2>Tableaux, schémas et illustrations</h2>
                <div>
                    <div>
                        Pour les textes contenant les tableaux, il est demandé aux auteurs de les numéroter
                        en chiffres romains selon l’ordre de leur apparition dans le texte. Chaque tableau
                        devra comporter un titre précis et une source propre. Par contre, les schémas et
                        illustrations devront être numérotés en chiffres arabes et dans l’ordre d’apparition
                        dans le texte.
                        <b>La largeur des tableaux intégrés au travail doit être 10 cm maximum, format A4,
                            orientation portrait.</b>

                    </div>
                </div>
            </div>
            <div>
                <h2>Références bibliographiques</h2>
                <div>
                    <div>
                        <p>AMIN Samir, 1996, <em>Les défis de la mondialisation</em>, Paris, L’Harmattan.
                        </p>
                        <p>AUDARD Cathérine, 2009, <em>Qu’est-ce que le libéralisme ? Ethique, politique,
                                société</em>, Paris, Gallimard.</p>
                        <p>BERGER Gaston, 1967, <em>L’homme moderne et son éducation</em>, Paris, PUF.</p>
                        <p>DIAGNE Souleymane Bachir, 2003, « Islam et philosophie. Leçons d’une rencontre »,
                            <em>Diogène</em>, 202, p. 145-151.
                        </p>
                        <p>DIAKITE Sidiki, 1985, <em>Violence technologique et développement. La question
                                africaine du développement</em>, Paris, L’Harmattan.</p>
                    </div>
                    <div>
                        <p><strong>Sources internet avec auteur(s)</strong></p>
                        <p>Pour les sources internet ou électroniques, les mêmes dispositions relatives à
                            une source bibliographique s’appliquent, à la différence qu’il faut y ajouter le
                            site web, le jour, le mois, et l’année de consultation entre parenthèses, à la
                            fin.</p>
                        <p><em>Exemple :</em></p>
                        <p>TOPPE Eckra Lath, 2013, « Le personnage de cinéma. Entre masque, transfert et
                            vérité historique », <em>Cadrage, Première revue en ligne universitaire
                                française de cinéma</em>, CNIL1014575 / ISSN 1776-2928, <a href="http://www.cadrage.net" target="_blank" rel="noopener">www.cadrage.net</a>,
                            (23.11.2015).</p>
                    </div>
                    <div>
                        <p><strong>Sources internet sans auteur</strong></p>
                        <p>Une source internet sans auteur se présente comme suit :
                            « Titre du document » entre guillemets, année de parution, site web, date de
                            consultation entre parenthèses.
                        </p>
                        <p><em>Exemple :</em></p>
                        <p>« Was ist Kultur? Einführung und Denkanstöße », 2018, file:///C:/Users/hp/Documents/DOSSIER%20ARTICLES/DOSSIER%208_Interkulturalität_Grenzen/Was_ist_Kultur,
                            (23.01.2018).</p>
                    </div>
                </div>
            </div>
            <div>
                <h2>Remarques</h2>
                <div>
                    <div> <p>Lorsqu’il y a 2 auteurs, leurs noms sont séparés par la conjonction de
                            coordination « et ». Lorsqu’il y a plus de trois (3) auteurs, il ne faut
                            mentionner que le nom du premier auteur apparaissant sur le document suivi de la
                            mention et <i>al</i>.
                        </p>
                        <p><strong>N.B. : </strong>
                            Seules les références des documents cités dans le texte apparaissent, par ordre
                            alphabétique du nom de famille du premier auteur (s’il y en a plusieurs) dans la
                            bibliographie, à la fin de la contribution.
                        </p>
                    </div>
                </div>
            </div>
            </div>

            @include('v2.partials.aside')
        </div>
    </div>
@endsection
