@extends(tg_layout('base'))
@section('title', 'Numéros | Tɩ́ɩ́ŋá')
@section('description',
    'La revue Tɩ́ɩ́ŋá est le fruit d\'une initiative académique portée par le Laboratoire Langues,
    Littératures et Développement (LaLD)')
@section('keywords', 'tinga,revue tinga,"la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')

@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Archives',
        'heading' => 'Numéros du Volume ' . $volume->year,
        'crumbs' => [
            ['label' => 'Accueil', 'url' => route('home')],
            ['label' => 'Volumes', 'url' => route('web.volumes.list')],
            ['label' => 'Volume ' . $volume->year],
        ],
    ])
@endsection
@section('web-content')
    <div class="tg-wrap">
        <div class="tg-layout-side">
            <div>
                @if ($result->isEmpty())
                    <p class="tg-empty">Ce volume ne contient pas encore de numéro.</p>
                @else
                    <div class="tg-acc">
                        @foreach ($result as $month => $issues)
                            <details @if ($loop->first) open @endif>
                                <summary>{{ $month }}</summary>
                                <div class="tg-chips">
                                    @foreach ($issues as $issue)
                                        <a class="tg-chip" href="{{ route('web.articles.list', ['issue_id' => $issue->id]) }}">N.{{ $issue->title }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>
            @include('v2.partials.aside')
        </div>
    </div>
@endsection
