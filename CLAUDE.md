# Règles du dépôt (site en production, données réelles)

Détail complet : `docs/protection-donnees.md`. Sauvegarde : `docs/sauvegarde-restauration.md`.

- Migrations **uniquement additives** (nouvelles tables, colonnes `nullable`/avec défaut). Jamais `dropColumn`, `renameColumn`, `change()`, ni `ALTER` d'enum. Ne pas modifier une migration déjà exécutée.
- **Interdit en prod** : `migrate:fresh|refresh|reset|rollback`, `db:seed`, `db:wipe`. Ne jamais les lancer sur une autre base que celle des tests (SQLite en mémoire).
- `migrate --force` seulement après un dump vérifié et un test sur copie en staging.
- Les seeders refusent `APP_ENV=production` (trait `RefusesProduction`) : l'utiliser dans tout nouveau seeder.
- Attention aux `cascadeOnDelete` (volumes -> numéros -> articles).
- Avant/après déploiement : `php artisan tinga:inventaire --save=...` puis `--compare=...`.
- Jamais de mot de passe ou secret en clair dans le code, les commits ou les PR. Tout `User::create` fournit un mot de passe explicite.
- Ne pas pousser sur `main`, ne pas fusionner sans demande explicite. Tests : `php artisan test`.
