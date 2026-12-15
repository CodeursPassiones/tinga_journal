# Bascule du design (DESIGN_V2)

Le nouveau design vit à côté de l'ancien. Avec `DESIGN_V2=false` (défaut), le site est inchangé.

## Activer / couper

1. Modifier `DESIGN_V2=true` (ou `false`) dans `.env`.
2. `php artisan config:clear && php artisan view:clear`

Retour arrière immédiat : remettre `DESIGN_V2=false` et relancer les deux commandes. Aucune donnée ni migration n'est concernée.

## Faire adopter le mécanisme à une vue

Remplacer `@extends('base')` par :

```blade
@extends(tg_layout('base'))
```

`tg_layout('base')` renvoie `base` (ancien) ou `v2.base` (nouveau) selon le flag. Les sections (`title`, `description`, `keywords`, `style`, `banner`, `web-content`) et la pile `js` sont identiques dans les deux layouts. Le helper vit dans `app/Support/helpers.php` (logique dans `App\Support\Design`). Les vues sont migrées zone par zone (connexion, public, admin) ; aucune ne l'est encore.

## Prévisualisation pour la recette

En environnement `local` ou `staging` uniquement (`config('tinga.design_preview_environments')`) :

- `?design=v2` force le nouveau design, mémorisé en session ;
- `?design=v1` revient à l'ancien.

En production, le paramètre est ignoré : seul `DESIGN_V2` compte (middleware `App\Http\Middleware\DesignPreview`, groupe `web`).

## Layout v2

`resources/views/v2/base.blade.php` charge uniquement `assets/css/v2/tinga.css` (scopé sous `.tg-v2`), plus jQuery, axios, sweetalert2 et `app-js/modules.js`. Ni Bootstrap ni les anciens plugins.
