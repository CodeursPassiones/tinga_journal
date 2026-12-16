<?php

return [

    /*
    | Nom de la revue affiché dans les courriels (en-tête, pied de page, signature).
    | Indépendant de APP_NAME (qui peut valoir « Tinga »).
    */
    'journal_name' => env('TINGA_JOURNAL_NAME', 'Tɩ́ɩ́ŋá'),

    /*
    | Bascule vers le nouveau design (voir docs/design-v2.md).
    | false = ancien design, strictement inchangé.
    */
    'design_v2' => (bool) env('DESIGN_V2', false),

    /*
    | Environnements où ?design=v2 / ?design=v1 est accepté (recette).
    | Jamais en production.
    */
    'design_preview_environments' => ['local', 'staging'],

    /*
    | Refonte (docs/refonte/cahier-des-charges.md).
    */

    // Préfixe DOI (vide = aucun DOI généré).
    'doi_prefix' => env('TINGA_DOI_PREFIX', ''),

    'workflow' => [
        // Délai cible par étape du circuit éditorial, en jours (ambre au-delà de la moitié, rouge au-delà).
        'stage_days' => (int) env('TINGA_STAGE_DAYS', 30),
        // Délai par défaut d'une évaluation et d'une révision, en jours.
        'review_days' => (int) env('TINGA_REVIEW_DAYS', 30),
        'revision_days' => (int) env('TINGA_REVISION_DAYS', 30),
    ],

    // Langues d'article proposées (code => libellé).
    'article_languages' => [
        'fr' => 'Français',
        'en' => 'Anglais',
        'de' => 'Allemand',
    ],

    // Tailles maximales des fichiers déposés, en kilo-octets (règle `max:` de Laravel).
    'max_file_kb' => [
        'manuscript' => 20 * 1024,      // .docx / .odt
        'issue_pdf' => 60 * 1024,       // PDF du numéro complet
        'issue_cover' => 4 * 1024,      // couverture de numéro (image)
        'article_pdf' => 20 * 1024,     // PDF d'un article (éditeur, lot I)
        'event_attachment' => 10 * 1024, // PDF joint à un événement
    ],

    // Extensions acceptées par type de dépôt.
    'allowed_extensions' => [
        'manuscript' => ['docx', 'odt'],
        'issue_pdf' => ['pdf'],
        'event_attachment' => ['pdf'],
    ],

    // Soumission en ligne (lot F) : extensions et tailles (Ko) par type de fichier déposé.
    'submission_files' => [
        'manuscript' => ['extensions' => ['doc', 'docx', 'pdf'], 'max_kb' => 20 * 1024],
        'title_page' => ['extensions' => ['doc', 'docx', 'pdf'], 'max_kb' => 5 * 1024],
        'supplementary' => ['extensions' => ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'csv', 'zip', 'jpg', 'jpeg', 'png'], 'max_kb' => 20 * 1024, 'max_count' => 5],
    ],

    // Paramètres de la revue : valeurs par défaut (contenu actuel du site), surchargées par `journal_settings`.
    'settings_defaults' => [
        'journal.name' => 'Tɩ́ɩ́ŋá',
        'journal.tagline' => 'Revue Langues, Littératures, Arts et Culture',
        'journal.presentation' => 'La revue Tɩ́ɩ́ŋá est le fruit d\'une initiative académique portée par le Laboratoire Langues, Littératures et Développement (LaLD), structure de recherche affiliée à la Faculté des Lettres et Sciences Humaines de l\'Université de Kara, au Togo.',
        'journal.editorial_line' => 'Tɩ́ɩ́ŋá recueille, évalue et publie des articles scientifiques originaux dans les domaines des langues, des littératures, des arts et de la culture, après évaluation par les pairs.',
        'journal.publisher' => 'Laboratoire Langues, Littératures et Développement (LaLD), Université de Kara',
        'journal.issn' => '3078-3992',
        'journal.address' => 'Laboratoire Langues, Littératures et Développement (LaLD), Université de Kara, Togo',
        'journal.email' => 'tiingalald@gmail.com',
        'journal.phones' => ['(+228) 92 18 19 69', '(+228) 90 00 71 45', '(+228) 90 12 23 37'],
        'journal.languages' => 'Français, anglais, allemand',
        'journal.ethics' => '',
    ],

];
