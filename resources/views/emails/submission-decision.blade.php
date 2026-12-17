{!! __('Bonjour :name,', ['name' => $submission->author->firstname]) !!}

{!! __('La rédaction de la revue Tɩ́ɩ́ŋá a pris une décision sur votre soumission :matricule (« :title ») : :label.', ['matricule' => $submission->matricule, 'title' => $submission->title, 'label' => $label]) !!}

@lang('Message de la rédaction :')

{!! $messageText !!}

@lang('Vous pouvez consulter votre dossier à l\'adresse suivante :')

{!! $url !!}

--
@lang('La rédaction de Tɩ́ɩ́ŋá')
