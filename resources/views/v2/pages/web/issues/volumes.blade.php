@extends(tg_layout('base'))
@section('title', 'Volumes | Tɩ́ɩ́ŋá')
@section('description', 'Tous les volumes de la revue Tɩ́ɩ́ŋá, classés par décennie.')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Archives',
        'heading' => 'Volumes',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Volumes']],
    ])
@endsection
@section('web-content')
    <div class="tg-wrap">
        <div class="tg-layout-side">
            <div>
                <div class="tg-acc">
                    @forelse ($result as $decade => $volumes)
                        <details @if ($loop->first) open @endif>
                            <summary>{{ $decade }}</summary>
                            <div class="tg-chips">
                                @foreach ($volumes as $volume)
                                    <a class="tg-chip" href="{{ route('web.issues.list', $volume->id) }}">{{ $volume->year }}</a>
                                @endforeach
                            </div>
                        </details>
                    @empty
                        <p class="tg-empty">Aucun Volume publié</p>
                    @endforelse
                </div>
            </div>
            @include('v2.partials.aside')
        </div>
    </div>
@endsection
