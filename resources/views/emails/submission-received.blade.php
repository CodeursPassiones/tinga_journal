Bonjour {{ $submission->author->firstname }},

Nous avons bien reçu votre soumission à la revue Tɩ́ɩ́ŋá.

Matricule : {{ $submission->matricule }}
Titre : {{ $submission->title }}
Reçue le : {{ $submission->submitted_at->format('d/m/Y') }}

Vous pouvez suivre son avancement dans votre espace auteur : {{ route('espace.submissions.show', $submission) }}

Conservez ce matricule pour toute correspondance avec la rédaction.

--
La rédaction de Tɩ́ɩ́ŋá
