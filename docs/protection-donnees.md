# Protection des données (issue #18)

Le site est en production avec des données réelles (articles, fichiers PDF, comptes). Ces règles s'appliquent à toute PR, en particulier celles du design v2.

## 1. Migrations uniquement additives

- Autorisé : nouvelles tables, nouvelles colonnes `nullable` ou avec valeur par défaut.
- Interdit : `dropColumn`, `dropTable`, `renameColumn`, `->change()` sur des données existantes, `ALTER` d'enum PostgreSQL (`articles.status`, `articles.state`).
- Ne **jamais** modifier une migration déjà exécutée en production : ajouter une nouvelle migration.
- Attention aux `cascadeOnDelete` (volumes → numéros → articles…) : supprimer une ligne parente supprime les enfants. Pas de suppression en masse pendant la recette en production.

## 2. Commandes interdites en production

`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:seed` (toute `--class`), `db:wipe`.

Les seeders lèvent une exception si `APP_ENV=production` (trait `Database\Seeders\Concerns\RefusesProduction`). Tout nouveau seeder doit l'utiliser en première instruction de `run()`.

## 3. Déployer une migration

1. Faire un dump vérifié (voir `docs/sauvegarde-restauration.md`, sections 2 et 4).
2. Avoir testé la migration sur une **copie** des données de production en staging.
3. Faire l'inventaire « avant » (section 4).
4. `php artisan migrate --force`.
5. Faire l'inventaire « après » et comparer.

## 4. Inventaire avant / après chaque déploiement

La commande est en lecture seule (aucune écriture en base) :

```bash
php artisan tinga:inventaire --save=/chemin/hors-depot/avant.json   # avant
# ... déploiement ...
php artisan tinga:inventaire --compare=/chemin/hors-depot/avant.json  # après
```

Elle compte les lignes de `articles`, `files`, `users`, `volumes`, `issues`, `disciplines`, `article_users`, `roles` et les fichiers sous `storage/app/public` (récursif). Avec `--compare`, le code de sortie est non nul si un nombre a baissé : dans ce cas, ne pas continuer, restaurer depuis la sauvegarde.

## 5. Mots de passe par défaut

La migration `users` met `secret` (haché) comme valeur par défaut de `password`. Elle a déjà tourné en production : on ne la modifie pas. Contrôle en lecture seule :

```bash
php artisan tinga:mots-de-passe-par-defaut
```

Affiche seulement l'id et les rôles des comptes concernés (jamais de hash), code de sortie non nul s'il y en a. Tout compte listé doit recevoir un nouveau mot de passe. Dans le code, tout `User::create` doit fournir un mot de passe explicite (haché, ou aléatoire).

Le compte `admin@revue-tinga.com` créé par les seeders de développement : un ancien mot de passe en clair figure dans l'historique git. Le mot de passe du compte de production doit être différent et changé s'il était identique. `DatabaseDevSeeder` lit désormais `SEED_ADMIN_PASSWORD` (ou génère un mot de passe aléatoire affiché une fois).

## 6. PDF des articles sur disque privé (issue #43)

Les PDF d'articles ne doivent plus être servis directement par le serveur web : ils sont lus par PHP via `web.files.download` (404 pour le public tant que l'article n'est pas publié). Les nouveaux téléversements vont dans `storage/app/articles/pdf/` (colonne `files.private_path`). Pour les nouveaux fichiers, `path` vaut `/storage/files/articles/<nom>` et `url` `/private/articles/pdf/<nom>` : ce sont des clés historiques (NOT NULL) **sans fichier public derrière** ; `path` sert aussi à retrouver le fichier depuis l'ancienne URL (route `web.files.legacy`, redirection 301 vers le téléchargement si l'article est publié, 404 sinon).

### Mise en production

1. Sauvegarde : `scripts/backup.sh` (archive déjà tout `storage/app`, donc aussi `storage/app/articles/pdf`). Vérifier le dump (`docs/sauvegarde-restauration.md`).
2. `php artisan tinga:inventaire --save=/chemin/hors-depot/avant.json`
3. Déployer le code, puis `php artisan migrate --force` (migration additive : colonne `files.private_path` nullable).
4. `php artisan tinga:pdf-prive --dry-run` : lit le rapport (copiés, déjà faits, fichiers publics manquants, erreurs).
5. `php artisan tinga:pdf-prive` : copie chaque PDF public vers `storage/app/articles/pdf/`, vérifie le sha256, puis seulement renseigne `private_path`. **Ne supprime et ne déplace rien.** Idempotente ; code de sortie non nul en cas d'erreur (ex. fichier cible déjà présent avec un contenu différent : jamais écrasé).
6. `php artisan tinga:inventaire --compare=/chemin/hors-depot/avant.json` : aucune baisse ; `fichiers_pdf_prives` apparaît (nombre de PDF copiés).
7. Bloquer l'URL directe : la règle `RewriteRule ^storage/files/articles/ index.php [L]` de `public/.htaccess` (Apache) est déployée avec le code. **Nginx** (à ajouter au `server`, avant le `location ~ \.php$` / `location /` générique) :
   ```nginx
   location ^~ /storage/files/articles/ {
       try_files /index.php?$query_string;
   }
   ```
   (ou `rewrite ^ /index.php last;`). Recharger nginx.
8. Tester : un PDF d'article publié (téléchargement OK, et l'ancienne URL `/storage/files/articles/...` redirige en 301) ; un PDF d'article non publié (visiteur : 404 sur les deux URL ; admin : OK).

### Retour arrière

Les fichiers publics d'origine sont intacts. Retirer la règle `.htaccess` (ou le `location` nginx) rend l'ancienne URL directe de nouveau servie. La colonne `private_path` peut rester (inoffensive). Les PDF téléversés après le déploiement n'existent que dans `storage/app/articles/pdf/` : les recopier dans `storage/app/public/files/articles/` (même nom) avant de revenir à une version du code qui ne connaît pas `private_path`.
