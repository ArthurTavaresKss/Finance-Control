#!/bin/bash
# Funções e caminhos compartilhados pelos scripts de operação.
# Uso: source "$(dirname "$0")/lib.sh"

COMPOSE_DIR="${FC_DIR:-/opt/financecontrol}"
APP_DIR="$COMPOSE_DIR/app"
BACKUP_DIR="$COMPOSE_DIR/backups"
LOG_DIR="${FC_LOG_DIR:-/var/log/financecontrol}"
DB_CONTAINER="finance-db"
APP_CONTAINER="finance-app"
DB_USER="financeAdmin"
DB_NAME="financecontrol"
LOG_FILE="${LOG_FILE:-$LOG_DIR/database.log}"

ts() { date '+%Y-%m-%d %H:%M:%S'; }

log() { echo "[$(ts)] $*" | tee -a "$LOG_FILE"; }

die() { log "ERRO: $*"; exit 1; }

# Lê uma variável do .env sem executá-lo (o .env nunca é carregado com "source").
env_get() {
    local v
    v="$(grep -E "^$1=" "$COMPOSE_DIR/.env" 2>/dev/null | tail -n 1 | cut -d= -f2-)"
    v="${v#\'}"; v="${v%\'}"; v="${v#\"}"; v="${v%\"}"
    printf '%s' "$v"
}

load_db_password() {
    [ -f "$COMPOSE_DIR/.env" ] || die "$COMPOSE_DIR/.env não encontrado (precisa de DB_USER_PASSWORD)."
    DB_USER_PASSWORD="$(env_get DB_USER_PASSWORD)"
    [ -n "$DB_USER_PASSWORD" ] || die "DB_USER_PASSWORD não está definido em $COMPOSE_DIR/.env."
}

# Cliente do MariaDB dentro do container. A senha vai pela variável de
# ambiente MYSQL_PWD, não pela linha de comando, então não aparece no "ps".
db_client() {
    MYSQL_PWD="$DB_USER_PASSWORD" docker exec -i -e MYSQL_PWD "$DB_CONTAINER" mariadb -u "$DB_USER" "$DB_NAME" "$@"
}

db_dump() {
    MYSQL_PWD="$DB_USER_PASSWORD" docker exec -i -e MYSQL_PWD "$DB_CONTAINER" \
        mariadb-dump --single-transaction --routines --triggers -u "$DB_USER" "$DB_NAME"
}
