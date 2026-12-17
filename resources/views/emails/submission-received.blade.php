{!! __('Bonjour :name,', ['name' => $submission->author->firstname]) !!}

@lang('Nous avons bien reçu votre soumission à la revue Tɩ́ɩ́ŋá.')

@lang('Matricule :') {!! $submission->matricule !!}
@lang('Titre :') {!! $submission->title !!}
@lang('Reçue le :') {!! $submission->submitted_at->format(__('d/m/Y')) !!}

@lang('Vous pouvez suivre son avancement dans votre espace auteur :') {!! route('espace.submissions.show', $submission) !!}

@lang('Conservez ce matricule pour toute correspondance avec la rédaction.')

--
@lang('La rédaction de Tɩ́ɩ́ŋá')
