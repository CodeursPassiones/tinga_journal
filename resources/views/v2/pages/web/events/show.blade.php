@extends('v2.base')
@php
    use App\Support\EventPresenter as P;
    $upcoming = $event->isUpcoming();
    $contact = $event->contactOrDefault();
    $imageUrl = P::fileUrl($event->image_path);
@endphp
@section('title', $event->title . ' | Tɩ́ɩ́ŋá')
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) P::markdown($event->description)))), 160) ?: __('Événement de la revue Tɩ́ɩ́ŋá.'))
@if ($imageUrl)
    @section('og_image', $imageUrl)
@endif
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/events.css') }}">
@endsection

@section('banner')
    <div class="tg-crumbs">
        <div class="tg-crumbs-in">
            <x-tg.breadcrumb :items="[
                ['label' => __('Accueil'), 'url' => route('home')],
                ['label' => __('Événements'), 'url' => route('v2.events.index')],
                ['label' => $event->title],
            ]" />
        </div>
    </div>
@endsection

@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap ev-wrap">
        @if ($imageUrl)
            <figure class="ev-visual">
                <img src="{{ $imageUrl }}" alt="Visuel de l'événement : {{ $event->title }}" width="1600" height="600">
                @if ($event->image_credit)
                    <figcaption>{{ $event->image_credit }}</figcaption>
                @endif
            </figure>
        @endif

        <div class="ev-layout">
            <article>
                <span class="ev-type {{ $upcoming ? '' : 'is-past' }}">{{ $event->type ? $event->type . ' · ' : '' }}{{ $upcoming ? __('À venir') : __('Passé') }}</span>
                <h1 class="ev-h1">{{ $event->title }}</h1>

                @if ($event->description)
                    <div class="ev-prose">{{ P::markdown($event->description) }}</div>
                @endif
                @if ($event->publication_note)
                    <div class="ev-note">{{ P::markdown($event->publication_note) }}</div>
                @endif

                @if ($event->speakers->isNotEmpty())
                    <h2 class="ev-h2">@lang('Intervenant·e·s')</h2>
                    <ul class="ev-people tg-plain">
                        @foreach ($event->speakers as $speaker)
                            <li>
                                <span class="ev-avatar" aria-hidden="true">{{ P::initials($speaker->name) }}</span>
                                <div>
                                    <strong>{{ $speaker->name }}</strong>
                                    @if ($speaker->institution || $speaker->role)
                                        <span>{{ collect([$speaker->institution, $speaker->role])->filter()->implode(' — ') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($event->attachments->isNotEmpty())
                    <h2 class="ev-h2">@lang('Pièces jointes')</h2>
                    <ul class="ev-files tg-plain">
                        @foreach ($event->attachments as $file)
                            <li>
                                <a href="{{ P::fileUrl($file->path) }}" download>
                                    <span class="ev-ext" aria-hidden="true">@lang('PDF')</span>
                                    <span class="ev-file-label">
                                        <strong>{{ $file->label }}</strong>
                                        <small>PDF{{ $file->size ? ' · ' . P::size($file->size) : '' }}</small>
                                    </span>
                                    <span class="ev-dl">@lang('Télécharger')<span class="tg-sr"> {{ $file->label }}</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>

            <aside class="ev-info" aria-labelledby="ev-info-title">
                <h2 id="ev-info-title">@lang('Informations pratiques')</h2>
                <dl>
                    <dt>@lang('Dates')</dt>
                    <dd>{{ P::dateRange($event) }}</dd>
                    @if ($event->schedule)
                        <dt>@lang('Horaires')</dt>
                        <dd>{{ $event->schedule }}</dd>
                    @endif
                    @if ($event->location)
                        <dt>@lang('Lieu')</dt>
                        <dd>{{ $event->location }}</dd>
                    @endif
                    @if ($event->entry)
                        <dt>@lang('Entrée')</dt>
                        <dd>{{ $event->entry }}</dd>
                    @endif
                    @if ($contact)
                        <dt>@lang('Contact')</dt>
                        <dd>
                            @if (filter_var($contact, FILTER_VALIDATE_EMAIL))
                                <a href="mailto:{{ $contact }}">{{ $contact }}</a>
                            @else
                                {{ $contact }}
                            @endif
                        </dd>
                    @endif
                </dl>
                @if ($event->registration_url)
                    <a class="tg-btn tg-btn-primary" href="{{ $event->registration_url }}" rel="noopener noreferrer" target="_blank">@lang('S\'inscrire')<span class="tg-sr"> @lang('(nouvelle fenêtre)')</span></a>
                @endif
            </aside>
        </div>
    </div>
@endsection
