<?php

return [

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

];
