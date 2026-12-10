#!/bin/bash
set -uo pipefail
LOG_FILE="${FC_LOG_DIR:-/var/log/financecontrol}/deploy.log"
source "$(dirname "$(readlink -f "$0")")/lib.sh"
BRANCH="main"

# Só uma execução por vez: o cron dispara a cada 5 minutos e um deploy com
# backup pode demorar mais que isso.
exec 9>"$COMPOSE_DIR/.deploy.lock"
flock -n 9 || exit 0

# Se o log passar de 2000 linhas, mantém apenas as últimas 1000
if [ -f "$LOG_FILE" ] && [ "$(wc -l < "$LOG_FILE")" -gt 2000 ]; then
    tail -n 1000 "$LOG_FILE" > "$LOG_FILE.tmp" && mv "$LOG_FILE.tmp" "$LOG_FILE"
fi

cd "$APP_DIR" || die "não foi possível acessar $APP_DIR"
[ -d .git ] || die "$APP_DIR não é um repositório git. Rode o install.sh novamente."

git fetch --quiet origin "$BRANCH" 2>>"$LOG_FILE" || die "git fetch falhou (rede ou credenciais)."

LOCAL="$(git rev-parse HEAD)"
REMOTE="$(git rev-parse "origin/$BRANCH")"
[ "$LOCAL" != "$REMOTE" ] || exit 0

# Uma versão que já falhou não é tentada de novo a cada 5 minutos
# (isso geraria um backup novo a cada tentativa). Basta publicar outro commit.
FALHOU="$COMPOSE_DIR/.deploy-falhou"
if [ -f "$FALHOU" ] && [ "$(cat "$FALHOU")" = "$REMOTE" ]; then
    exit 0
fi

log "Nova versão detectada: ${LOCAL:0:7} → ${REMOTE:0:7}"

sair_da_manutencao() { rm -f "$APP_DIR/.maintenance"; }
reverter_codigo() {
    log "Revertendo o código para ${LOCAL:0:7}."
    git reset --hard --quiet "$LOCAL"
    echo "$REMOTE" > "$FALHOU"
    sair_da_manutencao
}

LOG_FILE="$LOG_DIR/database.log" "$COMPOSE_DIR/backup-db.sh" || die "backup falhou. Deploy abortado por segurança."

# Modo manutenção: a aplicação responde 503 enquanto o código e o schema
# estão sendo trocados, em vez de rodar código novo com schema antigo.
touch "$APP_DIR/.maintenance"
git reset --hard --quiet "origin/$BRANCH" 2>>"$LOG_FILE" || { reverter_codigo; die "git reset falhou."; }

# Testes automatizados antes de aplicar qualquer mudança no banco.
if ! docker exec "$APP_CONTAINER" php /var/www/html/tests/run.php >>"$LOG_FILE" 2>&1; then
    reverter_codigo
    die "testes falharam na versão ${REMOTE:0:7}. Nada foi aplicado ao banco."
fi

if ! LOG_FILE="$LOG_DIR/database.log" "$COMPOSE_DIR/run-migrations.sh"; then
    reverter_codigo
    die "migrations falharam. Código revertido; confira database.log e o backup mais recente."
fi

sair_da_manutencao
rm -f "$FALHOU"
cd "$COMPOSE_DIR" && docker compose restart app >>"$LOG_FILE" 2>&1
log "Deploy de ${REMOTE:0:7} concluído."
