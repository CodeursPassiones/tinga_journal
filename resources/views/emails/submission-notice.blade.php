Nouvelle soumission reçue.

Matricule : {{ $submission->matricule }}
Titre : {{ $submission->title }}
Auteur : {{ $submission->author->fullName() }} <{{ $submission->author->email }}>
Discipline : {{ $submission->discipline?->name ?? 'non précisée' }}
Langue : {{ \App\Models\Submission::languages()[$submission->language] ?? $submission->language }}

Liste des soumissions reçues : {{ route('admin.submissions.index') }}
