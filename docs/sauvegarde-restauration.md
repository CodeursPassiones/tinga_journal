# Sauvegarde et restauration — revue Tɩ́ɩ́ŋá

Procédure de l'issue #10, prérequis de la migration vers le nouveau design (#9).
**Règle :** une sauvegarde ne compte que si sa restauration a été testée.

Règles générales de protection des données et inventaire avant/après déploiement (`php artisan tinga:inventaire`) : voir `docs/protection-donnees.md`.

## 1. Ce qu'il faut sauvegarder

| Élément | Où | Pourquoi |
|---|---|---|
| Base PostgreSQL | base `DB_DATABASE` du `.env` | articles, volumes, numéros, disciplines, comptes, rôles |
| Fichiers téléversés | `storage/app/` (dont `storage/app/public/files/articles` pour les PDF et `storage/app/public/images/articles` pour les images) | les PDF publiés n'existent nulle part ailleurs ; les PDF téléversés depuis l'issue #43 sont dans `storage/app/articles/pdf` (privé), couvert par la même archive |
| Manuscrits (refonte) | `storage/app/submissions/` (disque privé, hors `public/`) | manuscrits, versions révisées et fichiers des évaluateurs : seule copie |
| Configuration | `.env` | `APP_KEY` (sessions, données chiffrées), accès base, e-mail |
| Version du code | commit git en prod | pour redéployer exactement la même version |

Le code lui-même est sur GitHub : pas besoin de le sauvegarder, seulement de noter le commit.

> Les sauvegardes contiennent des données personnelles (comptes) et des secrets (`.env`).
> Elles ne vont jamais dans le dépôt git, ni dans un dossier servi par le web (`public/`).

## 2. Sauvegarde manuelle (avant chaque déploiement)

Sur le serveur de prod, dans le dossier de l'application :

```bash
scripts/backup.sh
```

Le script :
- lit les accès base dans `.env` (sans l'exécuter) ;
- crée `~/backups/tinga/AAAA-MM-JJ_HHMMSS/` avec `database.dump` (format `pg_dump -Fc`), `storage-app.tar.gz`, `env.backup`, `version.txt` (commit, nombre de fichiers) et `SHA256SUMS` ;
- vérifie que le dump n'est pas vide et que l'archive est lisible ;
- ne modifie rien dans l'application.

Variables facultatives :

| Variable | Défaut | Rôle |
|---|---|---|
| `BACKUP_DIR` | `~/backups/tinga` | dossier des sauvegardes (ou 1er argument du script) |
| `BACKUP_KEEP_DAYS` | `30` | supprime les sauvegardes datées plus vieilles (`0` = garder tout) |
| `BACKUP_REMOTE` | vide | cible `rsync` hors serveur, ex. `user@autre-hote:/sauvegardes/tinga/` |

Ensuite, **copier la sauvegarde hors du serveur** (si `BACKUP_REMOTE` n'est pas défini), par exemple depuis un poste :

```bash
rsync -a utilisateur@serveur-prod:backups/tinga/ ~/sauvegardes-tinga/
```

Noter aussi le comptage de référence (voir § 5).

### Sans accès SSH (hébergement mutualisé)
- Base : export au format « custom » (ou SQL) depuis l'outil de l'hébergeur (phpPgAdmin, pgAdmin, panneau de contrôle).
- Fichiers : télécharger `storage/app/` et `.env` par SFTP / gestionnaire de fichiers.
- Garder le même rangement : un dossier daté contenant la base, les fichiers, le `.env`.

## 3. Sauvegarde automatique

Tous les jours à 2 h, avec copie hors serveur :

```bash
crontab -e
```

```cron
0 2 * * * BACKUP_REMOTE=user@autre-hote:/sauvegardes/tinga/ /chemin/vers/tinga_journal/scripts/backup.sh >> $HOME/backups/tinga-backup.log 2>&1
```

Vérifier chaque semaine dans `tinga-backup.log` que la dernière ligne est « Sauvegarde terminée ».

## 4. Tester la restauration (obligatoire, sur une autre machine)

À faire sur le staging, ou sur un poste, **jamais sur la prod**.

1. Vérifier l'intégrité :
   ```bash
   cd AAAA-MM-JJ_HHMMSS && sha256sum -c SHA256SUMS
   ```
2. Récupérer le code au commit noté dans `version.txt` :
   ```bash
   git clone https://github.com/CodeursPassiones/tinga_journal.git && cd tinga_journal
   git checkout <commit>
   composer install --no-dev
   ```
3. Configuration : partir de `env.backup`, puis **changer** `APP_ENV=staging`, `APP_URL`, `APP_DEBUG=false`, les accès à la base de staging, et désactiver l'envoi d'e-mails réels (`MAIL_MAILER=log`). Garder `APP_KEY`.
4. Restaurer la base dans une base vide :
   ```bash
   createdb -h HOTE -U UTILISATEUR tinga_staging
   pg_restore -h HOTE -U UTILISATEUR --no-owner --no-privileges -d tinga_staging database.dump
   ```
5. Restaurer les fichiers :
   ```bash
   tar -xzf storage-app.tar.gz -C storage/
   php artisan storage:link
   ```
6. **Ne pas lancer** `migrate`, `db:seed` ni aucune commande qui écrit dans la base : ici on vérifie la sauvegarde telle quelle. (La répétition du déploiement, qui elle migre, se fait ensuite sur le staging : § 6 bis.)
7. Vider les caches : `php artisan config:clear && php artisan view:clear && php artisan route:clear`.
8. Contrôler (§ 5) puis ouvrir le site : accueil, un volume, un numéro, un article, **télécharger un PDF**, se connecter à l'admin.

La restauration est validée quand les comptages sont identiques à la prod et que les PDF se téléchargent.

## 5. Comptages de contrôle

Le plus simple : l'inventaire en lecture seule, sur la prod au moment de la sauvegarde puis sur la copie restaurée.

```bash
php artisan tinga:inventaire --save=inventaire-prod.json   # sur la prod
php artisan tinga:inventaire --compare=inventaire-prod.json # sur la copie
```

Il compte les tables clés, les tables de la refonte quand elles existent, les fichiers de `storage/app/public` et les manuscrits de `storage/app/submissions`. `--compare` échoue (code 1) si un nombre a baissé ; une table apparue depuis est signalée « NOUVEAU ».

Équivalent en SQL, si `artisan` n'est pas disponible :

```sql
SELECT 'articles' t, count(*) FROM articles
UNION ALL SELECT 'articles publiés', count(*) FROM articles WHERE status = 'PUBLISHED'
UNION ALL SELECT 'files', count(*) FROM files
UNION ALL SELECT 'users', count(*) FROM users
UNION ALL SELECT 'volumes', count(*) FROM volumes
UNION ALL SELECT 'issues', count(*) FROM issues
UNION ALL SELECT 'disciplines', count(*) FROM disciplines
UNION ALL SELECT 'article_users', count(*) FROM article_users;
```

```bash
find storage/app/public -type f | wc -l
```

## 6. Préparer le staging (pour toute la migration de design)

- Un sous-domaine protégé (ex. `staging.revue-tinga.com`, avec mot de passe HTTP) ou un poste local.
- Données : restauration de la dernière sauvegarde de prod (§ 4).
- `APP_ENV=staging` exactement : c'est ce qui active l'aperçu `?design=v2` et la page `/_design/charte`.
- E-mails coupés (`MAIL_MAILER=log`) pour ne rien envoyer aux vrais auteurs.
- Le rafraîchir depuis une sauvegarde récente avant chaque recette.

## 6 bis. Répéter le déploiement de la refonte sur le staging

À faire sur le staging fraîchement restauré (§ 4), **avant** de toucher la prod. C'est ici que les migrations de la refonte passent pour la première fois sur PostgreSQL avec les vraies données.

```bash
php artisan tinga:inventaire --save=inventaire-avant.json
git fetch && git checkout main          # ou le tag de la version à déployer
composer install --no-dev --optimize-autoloader
php artisan migrate --pretend           # lire le SQL avant de l'appliquer
php artisan migrate --force
php artisan tinga:inventaire --compare=inventaire-avant.json   # aucune BAISSE attendue
php artisan config:clear && php artisan route:clear && php artisan view:clear
```

Points à vérifier :
- Les migrations `2026_12_*` sont additives, sauf `add_round_to_review_assignments` : elle remplace l'index unique (soumission, évaluateur) par (soumission, évaluateur, tour). Elle ne touche aucune ligne, mais doit passer sans erreur ici avant la prod.
- `php artisan tinga:mots-de-passe-par-defaut` : aucun compte listé.
- Activer le design : `DESIGN_V2=true` dans `.env`, puis `php artisan config:clear`. Retour arrière immédiat : `DESIGN_V2=false` + `config:clear`.
- Rappels et relances : ajouter au cron `* * * * * cd /chemin/vers/tinga_journal && php artisan schedule:run >> /dev/null 2>&1` (voir `docs/notifications.md`). Sur le staging, garder `MAIL_MAILER=log`.
- Recette : parcours de `docs/recette-design-v2.md` (public, soumission, évaluation, décision, publication, anglais, mobile).

Le déploiement en prod reprend exactement la même séquence, précédé d'une sauvegarde (`scripts/backup.sh`) et du `php artisan down` / `up` si l'on veut couper le site pendant la migration.

## 7. Marquer la version en prod

Avant la première mise en ligne du nouveau design, avec le commit noté dans `version.txt` :

```bash
git tag prod-avant-design <commit>
git push origin prod-avant-design
```

## 8. Restaurer en production (dernier recours)

Restaurer la base efface tout ce qui a été saisi depuis la sauvegarde. Avant d'en arriver là :
1. couper le nouveau design (`DESIGN_V2=false` + `php artisan config:clear`) ;
2. sinon redéployer le tag `prod-avant-design`.

Si la restauration est malgré tout nécessaire :
1. mettre le site en maintenance : `php artisan down` ;
2. **faire d'abord une sauvegarde de l'état actuel** (`scripts/backup.sh`), même s'il est abîmé ;
3. restaurer dans une **nouvelle** base, vérifier les comptages, puis pointer `.env` dessus (on garde l'ancienne base intacte) ;
4. restaurer `storage/app` à côté (`storage/app.restaure`), puis échanger les dossiers ;
5. `php artisan config:clear && php artisan view:clear`, puis `php artisan up`.

## 9. Liste de contrôle de l'issue #10

- [ ] Sauvegarde complète de la prod faite et copiée hors du serveur
- [ ] Restauration testée sur une autre machine, comptages identiques, PDF téléchargeables
- [ ] Staging en place avec une copie des données
- [ ] Déploiement de la refonte répété sur le staging (§ 6 bis) : migrations passées, inventaire sans baisse
- [ ] Tag `prod-avant-design` poussé
- [ ] Sauvegarde automatique quotidienne en place, avec copie hors serveur
