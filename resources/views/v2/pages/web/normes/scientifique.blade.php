@extends(tg_layout('base'))
@section('title', 'Comité scientifique | Tɩ́ɩ́ŋá')
@section('description', 'le comité scientifique de la revue Tɩ́ɩ́ŋá ')
@section('keywords', 'tinga, revue tinga,comité scientifique, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'La revue',
        'heading' => 'Administration de la revue',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Comité scientifique et de lecture']],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-menu">
            @include('v2.partials.subnav')

            <div>
                <figure class="tg-figure">
                    <img src="{{ asset('assets/images/A propos/lecture.jpg') }}" alt="" width="800" height="360">
                </figure>
                <h2 style="font-size:24px">Comité scientifique et de lecture</h2>
                <ul class="tg-members">
                    <li><strong>Kossi Antoine AFELI</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Komla Messan NUBUKPO</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Kokou Essodina PERE-KEWEZIMA</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Alou KEITA</strong>, Prof. titulaire, Université de Ouagadougou</li>
                    <li><strong>Bernard KABORE</strong>, Prof. titulaire, Université de Ouagadougou</li>
                    <li><strong>Laré KANTCHOA</strong>, Prof. titulaire, Université de Kara, Togo</li>
                    <li><strong>Coffi SAMBIENI</strong>, Prof. titulaire, Université d’Abomey-Calavi</li>
                    <li><strong>Akayaou Méterwa OURSO</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Komlan E. ESSIZEWA</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Minlipe M. GANGUE</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Améyo S. AWUKU</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Léa Marie-Laurence N’GORAN</strong>, Professeure Titulaire, Université Alassane Ouattara, Côte d’Ivoire</li>
                    <li><strong>Tchaa PALI</strong>, Prof. titulaire, Université de Kara, Togo</li>
                    <li><strong>Gratien Gualbert ATINDOGE</strong>, Prof. titulaire, Université de Buea, Cameroun</li>
                    <li><strong>Abou NAPON</strong>, Prof. titulaire, Université de Ouagadougou, Burkina Faso</li>
                    <li><strong>Boussanlègue TCHABLE</strong>, Prof. titulaire, Université de Kara, Togo</li>
                    <li><strong>Larry AMIN</strong>, Prof. titulaire, Université de Kara, Togo</li>
                    <li><strong>Gregory SIMIRE</strong>, Prof. titulaire, Université de Lagos, Nigéria</li>
                    <li><strong>Ataféi PEWISSI</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Kodjo AFAGLA</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Musanji N’GALASSO-MWATHA</strong>, Prof. titulaire, Université Michel de Montaigne, Bordeaux 3</li>
                    <li><strong>Akoété AMOUZOU</strong>, Prof. titulaire, Université de Kara, Togo</li>
                    <li><strong>Flavien GBETO</strong>, Prof. titulaire, Université d’Abomey-Calavi, Bénin</li>
                    <li><strong>Martin GBENOUGAN</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Charles Atiyihwe AWESSO</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Bernard KABORE</strong>, Prof. titulaire, Université de Koudougou, Burkina Faso</li>
                    <li><strong>Koutchoukalo TCHASSIM</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Kossi TITRIKOU</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Didier AMELA</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Kouméalo ANATE</strong>, Prof. titulaire, Université de Lomé, Togo</li>
                    <li><strong>Balaïbaou KASSAN</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Komi KPATCHA</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Mimboabe BAKPA</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Palakyém MOUZOU</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Bawa KAMMANPOAL</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Baguissoga SATRA</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Yentougle MOUTORE</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Essohouna TANANG</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Tchilabalo ADI</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Kodjo Biava KLUTSE</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Panaewazibiou DADJA-TIOU</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Kpatcha Essobozou AWESSO</strong>, Maître de conférences, Université de Kara, Togo</li>
                    <li><strong>Kokou AZAMEDE</strong>, Maître de conférences, Université de Lomé, Togo</li>
                    <li><strong>Koffi M. L. MOLLEY</strong>, Maître de conférences, Université de Lomé, Togo</li>
                    <li><strong>Charles Dossou LIGAN</strong>, Maître de conférences, Université d’Abomey-Calavi, Bénin</li>
                    <li><strong>Idrissou ZIME YERIMA</strong>, Maître de conférences, Université d’Abomey-Calavi, Bénin</li>
                    <li><strong>Gbandi ADOUNA</strong>, Maître de conférences, Université de Lomé, Togo</li>
                    <li><strong>Mawaya TAKAO</strong>, Maître de conférences, Université de Lomé, Togo</li>
                    <li><strong>Gnabana PIDABI</strong>, Maître de conférences, Université de Lomé, Togo</li>
                </ul>
            </div>

        </div>
    </div>
@endsection
