@extends(tg_layout('base'))
@section('title', 'Comité de gestion | Tɩ́ɩ́ŋá')
@section('description', 'le comité de gestion de la revue Tɩ́ɩ́ŋá ')
@section('keywords', 'tinga, revue tinga,comité de gestion, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'La revue',
        'heading' => 'Administration de la revue',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Comité de gestion']],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-menu tg-with-aside">
            @include('v2.partials.subnav')

            <div>
                <figure class="tg-figure">
                    <img src="{{ asset('assets/images/A propos/gestion.jpg') }}" alt="" width="800" height="360">
                </figure>
                <h2 style="font-size:24px">Comité de gestion</h2>
                <ul class="tg-people">
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Professeur KADOUZA Padabô</h3>
                            <p class="tg-person-name">Doyen de la FLESH</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Docteur KASSAN Balaïbaou</h3>
                            <p class="tg-person-name">Directrice du Laboratoire</p>
                            <p>Maître de Conférences</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Docteur ADOKI Kemealo</h3>
                            <p class="tg-person-name">Rapporteur du Laboratoire</p>
                            <p>Maître-Assistante</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Docteur TAKAO Mawaya</h3>
                            <p class="tg-person-name">membre du Laboratoire</p>
                            <p>Maître de Conférences</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Docteur KAMMANPOAL</h3>
                            <p class="tg-person-name">membre du Laboratoire</p>
                            <p>Maître de Conférences</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Mme BILAO</h3>
                            <p class="tg-person-name">comptable de la FLESH UK</p>
                            <p>comptable de la FLESH</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Docteur ADI Tchilabalo</h3>
                            <p class="tg-person-name">membre du Laboratoire</p>
                            <p>Maître de Conférences</p>
                        </div>
                    </li>
                </ul>
            </div>
            @include('v2.partials.aside')
        </div>
    </div>
@endsection
