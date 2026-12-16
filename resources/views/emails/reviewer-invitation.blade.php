Bonjour {{ $reviewer->firstname }},

@if ($reminder)
Nous vous rappelons l'invitation de la revue Tɩ́ɩ́ŋá à évaluer un article en double aveugle.
@else
La revue Tɩ́ɩ́ŋá vous invite à évaluer un article en double aveugle.
@endif

Référence : {{ $submission->matricule }}
Titre : {{ $submission->title }}
@if ($dueAt)
Échéance de l'évaluation : {{ $dueAt->translatedFormat('j F Y') }}
@endif

Vous pouvez accepter ou décliner l'invitation, puis consulter le manuscrit anonymisé, depuis votre espace :

{{ $url }}

--
La rédaction de Tɩ́ɩ́ŋá
