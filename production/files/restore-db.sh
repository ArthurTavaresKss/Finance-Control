#!/bin/bash
set -euo pipefail
source "$(dirname "$(readlink -f "$0")")/lib.sh"

load_db_password

if [ -z "${1:-}" ]; then
    echo "Uso: $0 <nome-do-arquivo.sql.gz>"
    echo ""
    echo "Backups disponíveis em $BACKUP_DIR:"
    ls -lh "$BACKUP_DIR"/*.sql.gz 2>/dev/null || echo "  (nenhum backup encontrado)"
    exit 1
fi

NOME="$(basename "$1")"
BACKUP_FILE="$BACKUP_DIR/$NOME"
[ -f "$BACKUP_FILE" ] || die "arquivo não encontrado: $BACKUP_FILE"
gzip -t "$BACKUP_FILE" || die "o arquivo $NOME está corrompido."
zcat "$BACKUP_FILE" | tail -n 1 | grep -q 'Dump completed' || die "o arquivo $NOME está incompleto."

echo "=========================================================="
echo "  ATENÇÃO: isso vai SOBRESCREVER o banco de dados atual"
echo "  com o conteúdo de: $NOME"
echo "=========================================================="
read -r -p "Digite SIM para confirmar: " CONFIRM
[ "$CONFIRM" = "SIM" ] || { echo "Cancelado."; exit 1; }

log "Iniciando restauração a partir de: $NOME"

# Copia o arquivo escolhido antes do backup de segurança, para que nada
# possa sobrescrevê-lo no meio do caminho.
ESCOLHIDO="$(mktemp)"
trap 'rm -f "$ESCOLHIDO"' EXIT
cp "$BACKUP_FILE" "$ESCOLHIDO"

log "Fazendo backup de segurança do estado atual..."
"$COMPOSE_DIR/backup-db.sh"

if zcat "$ESCOLHIDO" | db_client; then
    log "Restauração concluída: $NOME"
    log "Se o backup for anterior a alguma migration, rode run-migrations.sh agora."
else
    die "falha durante a restauração de $NOME. O backup de segurança acima guarda o estado anterior."
fi
