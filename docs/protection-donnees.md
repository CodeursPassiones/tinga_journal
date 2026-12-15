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
