#!/usr/bin/env bash
# Sauvegarde de la revue Tɩ́ɩ́ŋá : base PostgreSQL + fichiers téléversés + .env
# Voir docs/sauvegarde-restauration.md (issue #10).
#
# Usage : scripts/backup.sh [dossier_destination]
#   Destination par défaut : $BACKUP_DIR, sinon ~/backups/tinga
#   Rétention : $BACKUP_KEEP_DAYS jours (défaut 30)
#   Copie hors serveur (facultative) : $BACKUP_REMOTE, cible rsync, ex. user@hote:/sauvegardes/tinga/
#
# Le script ne modifie rien dans l'application : il ne fait que lire.

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST_ROOT="${1:-${BACKUP_DIR:-$HOME/backups/tinga}}"
KEEP_DAYS="${BACKUP_KEEP_DAYS:-30}"
STAMP="$(date +%Y-%m-%d_%H%M%S)"
DEST="$DEST_ROOT/$STAMP"
ENV_FILE="$APP_DIR/.env"

log() { printf '[%s] %s\n' "$(date +%H:%M:%S)" "$*"; }
die() { printf 'ERREUR : %s\n' "$*" >&2; exit 1; }

[ -f "$ENV_FILE" ] || die ".env introuvable dans $APP_DIR"
for cmd in pg_dump tar sha256sum; do
  command -v "$cmd" >/dev/null 2>&1 || die "commande manquante : $cmd"
done

# Lit une valeur du .env sans l'exécuter (pas de `source`).
env_get() {
  local v
  v="$(grep -E "^$1=" "$ENV_FILE" | tail -n1 | cut -d= -f2- || true)"
  v="${v%\"}"; v="${v#\"}"; v="${v%\'}"; v="${v#\'}"
  printf '%s' "$v"
}

DB_CONNECTION="$(env_get DB_CONNECTION)"
[ "$DB_CONNECTION" = "pgsql" ] || die "DB_CONNECTION vaut '$DB_CONNECTION', ce script ne gère que pgsql"
DB_HOST="$(env_get DB_HOST)"; DB_PORT="$(env_get DB_PORT)"
DB_DATABASE="$(env_get DB_DATABASE)"; DB_USERNAME="$(env_get DB_USERNAME)"
DB_PASSWORD="$(env_get DB_PASSWORD)"
[ -n "$DB_DATABASE" ] || die "DB_DATABASE vide dans .env"

umask 077            # les sauvegardes contiennent des données personnelles et des secrets
mkdir -p "$DEST"

log "Base de données $DB_DATABASE -> database.dump"
PGPASSWORD="$DB_PASSWORD" pg_dump \
  -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" \
  --format=custom --no-owner --no-privileges \
  --file="$DEST/database.dump" "$DB_DATABASE"

log "Fichiers téléversés (storage/app) -> storage-app.tar.gz"
# storage/app/public contient les PDF (files/articles) et les images (images/articles).
tar -czf "$DEST/storage-app.tar.gz" -C "$APP_DIR/storage" app

log "Configuration -> env.backup"
cp "$ENV_FILE" "$DEST/env.backup"

log "Version du code -> version.txt"
{
  echo "date: $STAMP"
  echo "hote: $(hostname)"
  git -C "$APP_DIR" rev-parse HEAD 2>/dev/null | sed 's/^/commit: /' || echo "commit: (pas un depot git)"
  echo "fichiers dans storage/app/public: $(find "$APP_DIR/storage/app/public" -type f 2>/dev/null | wc -l)"
} > "$DEST/version.txt"

# Contrôles : une sauvegarde vide ou tronquée ne doit pas passer inaperçue.
[ -s "$DEST/database.dump" ] || die "database.dump est vide"
tar -tzf "$DEST/storage-app.tar.gz" >/dev/null || die "storage-app.tar.gz est illisible"
if command -v pg_restore >/dev/null 2>&1; then
  pg_restore --list "$DEST/database.dump" >/dev/null || die "database.dump est illisible"
fi

( cd "$DEST" && sha256sum database.dump storage-app.tar.gz env.backup version.txt > SHA256SUMS )
log "Sauvegarde terminée : $DEST ($(du -sh "$DEST" | cut -f1))"

if [ -n "${BACKUP_REMOTE:-}" ]; then
  command -v rsync >/dev/null 2>&1 || die "rsync manquant pour la copie hors serveur"
  log "Copie hors serveur -> $BACKUP_REMOTE"
  rsync -a "$DEST" "$BACKUP_REMOTE"
fi

# Rétention : ne supprime que des dossiers datés créés par ce script.
if [ "$KEEP_DAYS" -gt 0 ] 2>/dev/null; then
  find "$DEST_ROOT" -mindepth 1 -maxdepth 1 -type d \
    -regextype posix-extended -regex '.*/[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{6}' \
    -mtime +"$KEEP_DAYS" -print -exec rm -rf {} + | sed 's/^/Supprimé (rétention) : /'
fi
