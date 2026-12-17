@lang('Nouvelle soumission reçue.')

@lang('Matricule :') {!! $submission->matricule !!}
@lang('Titre :') {!! $submission->title !!}
@lang('Auteur :') {!! $submission->author->fullName() !!} <{!! $submission->author->email !!}>
@lang('Discipline :') {!! $submission->discipline?->name ?? __('non précisée') !!}
@lang('Langue :') {!! \App\Models\Submission::languages()[$submission->language] ?? $submission->language !!}

@lang('Liste des soumissions reçues :') {!! route('admin.submissions.index') !!}
