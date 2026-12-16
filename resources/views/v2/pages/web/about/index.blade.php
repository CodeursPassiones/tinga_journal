@extends(tg_layout('base'))
@section('title', __('Présentation') . ' | Tɩ́ɩ́ŋá')
@section('description',
    'La revue Tɩ́ɩ́ŋá est le fruit d\'une initiative académique portée par le Laboratoire Langues,
    Littératures et Développement (LaLD)')
@section('keywords', 'tinga, revue tinga, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')

@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('La revue'),
        'heading' => __('À propos'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('À propos')]],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-menu tg-with-aside">
            @include('v2.partials.subnav')

            <div class="tg-prose">
                <figure class="tg-figure">
                    <img src="{{ asset('assets/images/A propos/A propos 1.jpg') }}" alt="@lang('Université de Kara')" width="800" height="350">
                </figure>

                <h2>Présentation de la revue Tɩ́ɩ́ŋá</h2>
                <p>La revue Tɩ́ɩ́ŋá est le fruit d'une initiative académique portée par le Laboratoire Langues, Littératures et Développement (LaLD), une structure de recherche de premier plan affiliée à la Faculté des Lettres et Sciences Humaines de l’Université de Kara, au Togo. Le LaLD se distingue par son engagement à explorer et à approfondir les multiples relations entre les langues, les littératures, les civilisations, et leur rôle dans le développement global et durable. Ce laboratoire se positionne comme un acteur clé dans le domaine de la recherche en sciences humaines et sociales au Togo et au-delà</p>
                <p>le LaLD se consacre à l'exploration des littératures et des civilisations, en examinant leur influence sur la société contemporaine. Les chercheurs du laboratoire s'intéressent aux récits littéraires comme vecteurs de transmission des valeurs culturelles, historiques et éthiques. Ils étudient également comment les littératures peuvent refléter et influencer les dynamiques sociales, environnementales et politiques dans un contexte globalisé.</p>
                <p>En somme, Tɩ́ɩ́ŋá n'est pas seulement une revue académique ; elle est l'expression d'une vision de la recherche multidisciplinaire, où les langues, les littératures, les civilisations et la linguistique sont étudiées non pas isolément, mais dans leur interdépendance et leur potentiel à contribuer au développement humain, social et environnemental. La revue reflète ainsi les ambitions du LaLD de devenir une plateforme où la recherche de qualité peut prospérer, influençant positivement les politiques et les pratiques dans les domaines des sciences humaines et sociales.</p>

                <h2>Le but de notre revue</h2>
                <p>La revue Tɩ́ɩ́ŋá a pour objectif principal de recueillir, évaluer et publier des articles scientifiques qui se distinguent par leur originalité et leur rigueur académique. S'inscrivant pleinement dans l'ère numérique, Tɩ́ɩ́ŋá se consacre à la diffusion de travaux de recherche innovants et inédits, offrant une plateforme où les chercheurs peuvent partager leurs découvertes avec la communauté scientifique mondiale. La revue s'engage à maintenir des standards élevés de qualité, en s'assurant que chaque article soumis passe par un processus d'évaluation par les pairs rigoureux. En adoptant un format exclusivement numérique, Tɩ́ɩ́ŋá vise à rendre la recherche accessible à un public large et diversifié, tout en contribuant à l'avancement des connaissances dans les domaines des langues, littératures, civilisations, et disciplines connexes.</p>

                <h2>Les disciplines couvertes par la revue</h2>
                <p>Les disciplines couvertes par les publications de la revue <em>Tɩ́ɩ́ŋá</em> sont :</p>
                <ul>
                    <li>Les langues</li>
                    <li>La littérature</li>
                    <li>La linguistique et les disciplines connexes</li>
                    <li>Les arts et communication</li>
                    <li>La culture</li>
                </ul>

                <h2>Nos parutions</h2>
                <p>Les parutions sont semestrielles, soit deux numéros par an, notamment ceux de juin et décembre de chaque année. Avant d’être publié, tout article est préalablement soumis au logiciel anti-plagiat. A cet effet, aucun article ne peut être publié si son taux de plagiat est supérieur à 20%. Les publications de la revue Tɩ́ɩ́ŋá sont conformes aux dispositions du CAMES en la matière, notamment les normes éditoriales adoptées à Bamako en 2016</p>
            </div>

            @include('v2.partials.aside')
        </div>
    </div>
@endsection
