# Administration v2 : inventaire des sélecteurs JS (issue #16)

Les vues admin v2 (`resources/views/v2/pages/admin/**`, layout `v2/admin.blade.php`) reprennent les hooks des vues d'origine
(`resources/views/pages/admin/**`) lus par `public/app-js/**`. Cette liste sert de contrat : ne pas renommer un hook sans mettre à jour les deux designs.
`tests/Feature/AdminPagesDesignTest.php` vérifie les principaux.

## Scripts partagés (v1 et v2)

### `app-js/modules.js` (objet global `AppModules`)
- `showSpinner(btn)` / `hideSpinner(btn)` : `btn.querySelector('.indicateur')` (classe `d-none` retirée/ajoutée) et `btn.querySelector('.normal-status')` (`style.display`). Tout bouton d'action contient donc `.normal-status` et `.indicateur.d-none`. `.d-none` est défini dans `v2/admin.css` (et `auth.css`).
- `submitFromBtn(btn, formData, url, callback)` : POST axios, réponse JSON `{ok, message}`, alertes SweetAlert2 (`Swal`).
- `deleteTableItemSubmission(btn, parent, item, url, warning)` : confirmation puis DELETE axios, retire `parent` du DOM. Nouveau paramètre facultatif `warning` (texte ajouté à la confirmation) ; absent = comportement d'origine.
- Dépendances : `jQuery` (chargé), `Swal`, `axios`.

### `app-js/crud/post.js` (création)
- `#modelAddForm` (un seul par page), attribut `data-model-add-url` ; bouton `#modelAddBtn` dans le formulaire. Envoie `new FormData(form)`, recharge la page.
- Champs : `name` des champs inchangés (voir vues). Pas de `@csrf` (jeton fourni par le cookie XSRF d'axios).

### `app-js/crud/put.js` (mise à jour)
- `.modelUpdateForm` (plusieurs), attribut `data-model-update-url` ; bouton `.modelUpdateBtn` (premier trouvé dans le formulaire ; peut être un `<button>` ou un `<a>`). Recharge la page.
- Utilisé aussi pour : informations du compte, mot de passe, association d'un auteur existant à un article.

### `app-js/crud/delete.js` (suppression)
- `.modelDeleteBtn` portant `data-model-action="delete"`, `data-model-delete-url`, `data-model-parent-selector` (toujours `li.parent`) ; nouveau `data-model-delete-warning` facultatif (v2).
- Structure attendue : `btn.closest('[data-model-action="delete"]')`, puis `thisElement.closest(<parent-selector>)` doit exister, et contenir un élément `.model-value` dont le `innerText` est le libellé cité dans la confirmation.

### `app-js/filter/filter.js` (recherche / tri)
- `#searchForm` avec `data-model-url` ; `#searchBtn` (dans le formulaire) ; champ `name="search"`.
- `#sortBy` (`<select name="sort_by">`, événement `change`), `#sortOrder` (`data-name="sort_order"`, `data-sortOrder="asc|desc"`, clic). Navigation par `window.location`.
- Non chargé : `app-js/web/article/*` (site public).

## Scripts spécifiques à l'admin d'origine

| Script | Hooks | Plugin requis | En v2 |
|---|---|---|---|
| `admin/article/metadata.js` | `#articleMetadataForm`, `#articleMetadataBtn`, `window.articleMtl`, URL en dur `/admin/articles/store/metadata`, redirection `/admin/articles/view/files/{matricule}` | Summernote (`.summernotes`, absent des `<textarea>` : l'éditeur n'était en réalité jamais activé) | Non chargé. `public/assets/js/v2/admin.js` fournit le même comportement (URL lues dans `data-store-url` / `data-next-url`). Textarea simples. |
| `admin/article/files.js` | `#articleFilesForm`, `#articleFilesBtn`, `input[name="image"]`, `input[name="files[]"]`, URL `/admin/articles/store/files` | FilePond (+ plugins preview, validate-type) | Non chargé. `admin.js` envoie `new FormData(form)` avec les `<input type="file">` natifs (mêmes `name`), en écartant les champs fichiers vides ; `accept` limite les types. Recharge la page. |
| `admin/article/authors.js` | `.authors-select` | select2 (jQuery) | Non chargé. `<select>` natif, mêmes `name="user_id"` et classe `.authors-select`. |
| `admin/article/submit.js` | `#submitArticleForm`, `#submitArticleBtn`, URL `/admin/articles/submit`, redirection `/admin/articles/list/SUBMITTED` | aucun | Chargé tel quel. |
| `admin/account/profile.js` | `#photo` | FilePond | Non chargé en v1 non plus (aucune vue n'y fait appel). Ignoré. |
| `admin/account/update-pass.js` | `#passUpForm`, `#passUpBtn` | aucun | Non chargé en v1 (le mot de passe passe par `.modelUpdateForm` + `put.js`). Ignoré. |

## Plugins Bootstrap / jQuery des vues d'origine (chargés par `base.blade.php` : bootstrap.min.js)

| Usage v1 | Hook v1 | Équivalent v2 |
|---|---|---|
| Modale | `data-toggle="modal"` + `data-target="#id"` (ouverture), `data-dismiss="modal"` (fermeture), `.modal.fade` | `public/assets/js/v2/admin.js` : mêmes attributs `data-toggle` / `data-target` / `data-dismiss`, conteneur `.tg-modal[hidden]` (`role="dialog"`, `aria-modal`, Échap, clic sur le fond, piège du focus, focus rendu au déclencheur). |
| Accordéon | `data-toggle="collapse"`, `data-target`, `data-parent` (liste d'articles) | `<details>/<summary>` natifs (clavier inclus), sans JS. |
| Menu mobile | (thème d'origine) | `#tgAdminMenuBtn` (`aria-expanded`, `aria-controls="tg-ad-side"`), barre `#tg-ad-side` repliée sous 900 px uniquement si JS actif. |
| Éditeur de texte | Summernote | Voir ci-dessus (jamais actif en v1). |
| Datatables | aucun | - |

## Ids de modales (v1 = v2)
`addDisciplineModal`, `UpdateDisciplineModal{id}`, `addVolumeModal`, `UpdateVolumeModal{id}`, `addIssueModal`, `UpdateIssueModal{id}`, `addUserModal`, `UpdateUserModal{id}`, `addAuthorModal`.
Les `id` des champs de formulaire des modales (qui étaient dupliqués en v1 : `#name`, `#title`, ...) sont uniques en v2 pour lier les `<label>` ; aucun script ne les lit.

## Champs (`name`) par formulaire (inchangés)
- Discipline : `journal_id`, `discipline_id` (maj), `name`, `description`.
- Volume : `journal_id`, `volume_id` (maj), `title`, `year`.
- Numéro : `volume_id`, `issue_id` (maj), `title`, `publication_date`.
- Utilisateur : `lastname`, `firstname`, `email`, `password`, `password_confirmation` (création), `user_id` (maj), `role`.
- Compte : `id`, `firstname`, `lastname`, `salutation`, `gender`, `birthdate`, `username`, `bio` ; mot de passe : `id`, `current_password`, `new_password`, `new_password_confirmation`.
- Article : `article_id`, `prefix`, `title`, `subtitle`, `keywords`, `discipline`, `citation`, `abstract`, `en_abstract` (+ `_token`) ; fichiers : `article_id`, `delete_image`, `image`, `delete_files[]`, `files[]` ; auteurs : `article_id`, `user_id` (association), `lastname`, `firstname`, `email`, `orcid` (création) ; soumission : `article_id`, `agree`.

## Écrans d'origine non repris en v2
- `account/contact.blade.php` : jamais inclus par une vue ni un contrôleur.
- `articles/view/forms/update-author.blade.php` : modale incluse mais sans aucun déclencheur (bouton commenté) et bouton désactivé.
- Lien `data-target="#feedbackmodal"` (modale inexistante) sur le compteur d'articles des utilisateurs et des auteurs.
