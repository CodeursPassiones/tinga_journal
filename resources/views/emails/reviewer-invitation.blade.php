{!! __('Bonjour :name,', ['name' => $reviewer->firstname]) !!}

@if ($reminder)
@lang('Nous vous rappelons l\'invitation de la revue Tɩ́ɩ́ŋá à évaluer un article en double aveugle.')
@else
@lang('La revue Tɩ́ɩ́ŋá vous invite à évaluer un article en double aveugle.')
@endif

@lang('Référence :') {!! $submission->matricule !!}
@lang('Titre :') {!! $submission->title !!}
@if ($dueAt)
@lang('Échéance de l\'évaluation :') {!! $dueAt->translatedFormat('j F Y') !!}
@endif

@lang('Vous pouvez accepter ou décliner l\'invitation, puis consulter le manuscrit anonymisé, depuis votre espace :')

{!! $url !!}

--
@lang('La rédaction de Tɩ́ɩ́ŋá')
