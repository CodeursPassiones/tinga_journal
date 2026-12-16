@extends(tg_layout('base'))
@section('title', 'Comité de rédaction | Tɩ́ɩ́ŋá')
@section('description', 'le comité de rédaction de la revue Tɩ́ɩ́ŋá ')
@section('keywords', 'tinga, revue tinga,comité de rédaction, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'La revue',
        'heading' => 'Administration de la revue',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Comité de rédaction']],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-menu tg-with-aside">
            @include('v2.partials.subnav')

            <div>
                <figure class="tg-figure">
                    <img src="{{ asset('assets/images/A propos/redaction.webp') }}" alt="" width="800" height="360">
                </figure>
                <h2 style="font-size:24px">Comité de rédaction</h2>
                <ul class="tg-people">
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Directeur scientifique</h3>
                            <p class="tg-person-name">Professeur KANTCHOA Laré</p>
                            <p><a href="tel:+22890007145">(+228) 90 00 71 45</a></p>
                            <p>UK</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Directeur publication</h3>
                            <p class="tg-person-name">Docteur KPATCHA Komi</p>
                            <p><a href="tel:+22890271980">(+228) 90 27 19 80</a></p>
                            <p>UK | Maître de Conférences</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Rédacteur en chef</h3>
                            <p class="tg-person-name">Docteur BAKPA Mimboabe</p>
                            <p><a href="tel:+22890994849">(+228) 90 99 48 49</a></p>
                            <p>UK | Maître de Conférences</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Secrétaire</h3>
                            <p class="tg-person-name">Docteur AWIZOBA Essobozouwè</p>
                            <p><a href="tel:+22892181969">(+228) 92 18 19 69</a></p>
                            <p>UK</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Secrétaire</h3>
                            <p class="tg-person-name">Docteur HALOUBIYOU Assolissim</p>
                            <p>UK</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Secrétaire</h3>
                            <p class="tg-person-name">Docteur TCHENDO Yao</p>
                            <p>UK</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Secrétaire</h3>
                            <p class="tg-person-name">Docteur TAKOUGNADI Yoma</p>
                            <p>UK</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Secrétaire</h3>
                            <p class="tg-person-name">Docteur GAWA Djahéma</p>
                            <p><a href="tel:+22890122337">(+228) 90 12 23 37</a></p>
                            <p>UK</p>
                        </div>
                    </li>
                    <li>
                        <div class="tg-person">
                            <img src="{{ asset('assets/images/A propos/user.jpg') }}" alt="" width="84" height="84" loading="lazy">
                            <h3>Secrétaire</h3>
                            <p class="tg-person-name">Docteur AGNALA Essoron</p>
                            <p>UK | secrétaire principal de la FLESH</p>
                        </div>
                    </li>
                </ul>
            </div>
            @include('v2.partials.aside')
        </div>
    </div>
@endsection
