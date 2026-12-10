#!/bin/bash
set -euo pipefail
source "$(dirname "$(readlink -f "$0")")/lib.sh"

MIGRATIONS_DIR="$APP_DIR/migrations"
load_db_password

db_client <<'SQL'
CREATE TABLE IF NOT EXISTS _migrations (
  id INT NOT NULL AUTO_INCREMENT,
  filename VARCHAR(255) NOT NULL UNIQUE,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
);
SQL

shopt -s nullglob
ARQUIVOS=("$MIGRATIONS_DIR"/*.sql)
[ ${#ARQUIVOS[@]} -gt 0 ] || { log "Nenhuma migration encontrada."; exit 0; }

for file in "${ARQUIVOS[@]}"; do
    name="$(basename "$file")"
    [[ "$name" =~ ^[0-9]{4}_[A-Za-z0-9_]+\.sql$ ]] || die "nome de migration inválido: $name (use 0001_DESCRICAO.sql)"

    ja_aplicada="$(db_client -N -B -e "SELECT COUNT(*) FROM _migrations WHERE filename='$name';")"
    [ "$ja_aplicada" = "0" ] || continue

    log "Aplicando migration: $name"
    if db_client < "$file" 2>>"$LOG_FILE"; then
        db_client -e "INSERT INTO _migrations (filename) VALUES ('$name');"
        log "Migration $name aplicada."
    else
        die "falha na migration $name. Veja o erro acima; as migrations seguintes não foram aplicadas."
    fi
done
