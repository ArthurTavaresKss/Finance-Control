#!/bin/bash
set -euo pipefail
source "$(dirname "$(readlink -f "$0")")/lib.sh"

KEEP_DAYS=14
KEEP_MIN=5   # nunca apaga os 5 backups mais recentes, mesmo antigos

# Backups ficam fora de app/, que é montada no container: nunca são servidos pela web.
load_db_password
mkdir -p "$BACKUP_DIR"
umask 077

FINAL="$BACKUP_DIR/financecontrol_$(date '+%Y-%m-%d_%H-%M-%S').sql.gz"
# Nunca sobrescreve um backup existente (dois backups no mesmo segundo)
[ ! -e "$FINAL" ] || FINAL="${FINAL%.sql.gz}_$$.sql.gz"
TMP="$FINAL.partial"

# pipefail: se o mariadb-dump falhar, o pipeline inteiro falha (antes, só o
# código do gzip contava e um backup vazio era registrado como sucesso).
if db_dump | gzip > "$TMP" \
   && gzip -t "$TMP" \
   && zcat "$TMP" | tail -n 1 | grep -q 'Dump completed'; then
    mv "$TMP" "$FINAL"
    log "Backup criado: $FINAL ($(du -h "$FINAL" | cut -f1))"
else
    rm -f "$TMP"
    die "falha ao criar o backup. Nenhum arquivo antigo foi apagado."
fi

# Rotação: apaga os antigos, mas sempre preserva os KEEP_MIN mais recentes.
ls -1t "$BACKUP_DIR"/financecontrol_*.sql.gz 2>/dev/null | tail -n +$((KEEP_MIN + 1)) | while read -r f; do
    if [ -n "$(find "$f" -mtime +"$KEEP_DAYS" 2>/dev/null)" ]; then
        rm -f "$f" && log "Backup antigo removido: $f"
    fi
done
