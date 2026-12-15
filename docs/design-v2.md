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

## SEO et URL publiques (issue #13)

Les balises SEO (title, description, robots, canonical, Open Graph, pile `head` pour Google Scholar et JSON-LD)
sont dans `resources/views/partials/seo-head.blade.php`, inclus par les deux layouts.
Les modifier à cet endroit seulement. `tests/Feature/SeoLayoutTest.php` vérifie que les deux layouts produisent les mêmes balises.

Aucune URL publique ne doit changer. Après chaque bascule, contrôler les codes de réponse
(remplacer `SITE`, et `1` par un article publié, un fichier et un volume existants) :

```bash
SITE=https://revue-tinga.com
for u in / /sitemap.xml /robots.txt /web/articles/list /web/articles/d%C3%A9tails/1 \
  /web/files/download/1 /web/volumes/list /web/issues/list/1 /web/administration/about \
  /web/administration/redaction /web/administration/gestion /web/administration/scientifique \
  /web/instructions/normes /web/instructions/rapporteurs /login; do
  printf '%-45s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' "$SITE$u")"
done
```

Toutes doivent répondre `200` (un article non publié ou inexistant répond `404`).

## Site public en v2 (issue #15)

Pages publiques : accueil, articles (liste, détail), volumes, numéros, à propos, normes, comités, pages d'erreur. Les vues v2 sont sous `resources/views/v2/` en miroir des vues actuelles (mêmes variables, mêmes routes) ; les contrôleurs appellent `view(tg_view('...'))`, donc avec `DESIGN_V2=false` rien ne change. Styles : `public/assets/css/v2/site.css` ; menu mobile : `public/assets/js/v2/site.js`.

Pages d'erreur rendues par Laravel (`abort(404)`, URL inconnue, erreur 500) : `App\Exceptions\Handler::renderHttpException` utilise `v2.errors.{code}` si le design v2 est actif, sinon les vues `errors/{code}.blade.php` d'origine.

Tests : `tests/Feature/PublicPagesDesignTest.php` (SQLite en mémoire, configurée dans `phpunit.xml`).

## Administration en v2 (issue #16)

Layout `resources/views/v2/admin.blade.php` (barre du haut, barre latérale repliable au clavier sur mobile, lien « Voir le site », `noindex`), vues en miroir sous `resources/views/v2/pages/admin/`, contrôleurs `Admin/*` en `view(tg_view('pages.admin...'))`. Styles : `public/assets/css/v2/admin.css` ; modales et soumission des pages article : `public/assets/js/v2/admin.js`. Ni Bootstrap, ni select2, ni Summernote, ni FilePond, ni police d'icônes.
Les hooks JS (ids, classes, `data-*`) sont listés dans `docs/design-v2-admin-selecteurs.md`. Les écrans sans backend (circuit éditorial par étapes, « Voir en tant que », notifications, événements, actualités, invitations) ne sont pas affichés.

## Protection des données

Toute PR du design v2 respecte `docs/protection-donnees.md` (migrations additives, commandes interdites en production, inventaire avant/après déploiement avec `php artisan tinga:inventaire`).
