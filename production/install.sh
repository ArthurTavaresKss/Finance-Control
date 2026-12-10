#!/bin/bash
set -euo pipefail

echo "=========================================="
echo "   INSTALAÇÃO DO FINANCE CONTROL"
echo "=========================================="

# ==================== CONFIGURAÇÕES ====================
SERVICE_USER="financecontrol"
PROJECT_DIR="/opt/financecontrol"
LOG_DIR="/var/log/financecontrol"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
FILES_DIR="$SCRIPT_DIR/files"
# ========================================================

ROOT_PASSWORD=""
USER_PASSWORD=""
APP_PORT="3847"
APP_BIND="0.0.0.0"

uso() {
    echo "Uso: $0 [-rp senha_root] [-p senha_usuario] [-pt porta] [--local]"
    echo "  Sem -rp/-p, senhas fortes são geradas automaticamente e gravadas em $PROJECT_DIR/.env"
    echo "  --local  publica a porta só em 127.0.0.1 (use com um proxy HTTPS como Caddy ou Nginx)"
    exit 1
}

while [[ $# -gt 0 ]]; do
  case $1 in
    -rp|--root-password) ROOT_PASSWORD="${2:-}"; shift 2 ;;
    -p|--password)       USER_PASSWORD="${2:-}"; shift 2 ;;
    -pt|--port)          APP_PORT="${2:-}"; shift 2 ;;
    --local)             APP_BIND="127.0.0.1"; shift ;;
    *) uso ;;
  esac
done

[[ "$APP_PORT" =~ ^[0-9]{2,5}$ ]] || { echo "ERRO: porta inválida: $APP_PORT"; exit 1; }

gerar_senha() { openssl rand -base64 32 | tr -d '/+=\n' | cut -c1-28; }

validar_senha() {
    local nome="$1" valor="$2"
    if [ ${#valor} -lt 12 ]; then
        echo "ERRO: $nome precisa ter pelo menos 12 caracteres."; exit 1
    fi
    if [[ "$valor" == *"'"* || "$valor" == *$'\n'* || "$valor" == *'\'* ]]; then
        echo "ERRO: $nome não pode conter aspas simples, barra invertida ou quebra de linha."; exit 1
    fi
}

# Reinstalação: o volume do banco já foi criado com as senhas do .env
# existente. Trocar as senhas aqui deixaria a aplicação sem acesso ao banco.
if sudo test -f "$PROJECT_DIR/.env"; then
    echo "Encontrei $PROJECT_DIR/.env de uma instalação anterior: as senhas existentes serão mantidas."
    [ -z "$ROOT_PASSWORD$USER_PASSWORD" ] || echo "AVISO: -rp/-p ignorados. Para trocar senhas, use o MariaDB e depois edite o .env."
    REUSAR_ENV=1
else
    REUSAR_ENV=0
    [ -n "$ROOT_PASSWORD" ] || ROOT_PASSWORD="$(gerar_senha)"
    [ -n "$USER_PASSWORD" ] || USER_PASSWORD="$(gerar_senha)"
    validar_senha "a senha root (-rp)" "$ROOT_PASSWORD"
    validar_senha "a senha do usuário (-p)" "$USER_PASSWORD"
fi

echo ""
echo "[1/11] Criando usuário do sistema operacional..."
if id "$SERVICE_USER" &>/dev/null; then
    echo "Usuário '$SERVICE_USER' já existe."
else
    sudo useradd -r -m -d "$PROJECT_DIR" -s /usr/sbin/nologin "$SERVICE_USER"
    echo "Usuário '$SERVICE_USER' criado (home: $PROJECT_DIR)."
fi

echo ""
echo "[2/11] Verificando dependências..."
if ! command -v git &>/dev/null; then
    sudo apt-get update && sudo apt-get install -y git
fi
if ! command -v docker &>/dev/null; then
    sudo apt-get update && sudo apt-get install -y docker.io
    sudo systemctl enable --now docker
fi
if ! docker compose version &>/dev/null && ! sudo docker compose version &>/dev/null; then
    sudo apt-get install -y docker-compose-v2 || sudo apt-get install -y docker-compose-plugin
fi
sudo usermod -aG docker "$SERVICE_USER"

echo ""
echo "[3/11] Clonando a aplicação para app/..."
REPO_URL="$(git -C "$REPO_ROOT" config --get remote.origin.url 2>/dev/null)" || {
    echo "ERRO: não encontrei a URL do repositório git em $REPO_ROOT."
    echo "Rode o install.sh a partir de um clone git do Finance-Control."
    exit 1
}
BRANCH="$(git -C "$REPO_ROOT" rev-parse --abbrev-ref HEAD 2>/dev/null || echo main)"
[ "$BRANCH" != "HEAD" ] || BRANCH="main"
echo "Repositório: $REPO_URL (branch: $BRANCH)"

sudo rm -rf "$PROJECT_DIR/app"
sudo git clone --quiet --branch "$BRANCH" --single-branch "$REPO_URL" "$PROJECT_DIR/app"
for item in config includes public migrations tests; do
    sudo test -e "$PROJECT_DIR/app/$item" || { echo "ERRO: '$item' não veio no clone."; exit 1; }
done

echo ""
echo "[4/11] Copiando arquivos Docker e scripts..."
sudo cp -r "$FILES_DIR"/. "$PROJECT_DIR"/
sudo cp "$SCRIPT_DIR/uninstall.sh" "$PROJECT_DIR"/
sudo sed -i "s/^BRANCH=\".*\"/BRANCH=\"$BRANCH\"/" "$PROJECT_DIR/auto-deploy.sh"

echo ""
echo "[5/11] Gravando senhas e porta em $PROJECT_DIR/.env..."
if [ "$REUSAR_ENV" = "0" ]; then
    # Aspas simples: o Docker Compose lê o valor literalmente (sem interpretar $).
    sudo tee "$PROJECT_DIR/.env" >/dev/null <<ENV
APP_PORT='$APP_PORT'
APP_BIND='$APP_BIND'
DB_ROOT_PASSWORD='$ROOT_PASSWORD'
DB_USER_PASSWORD='$USER_PASSWORD'
ENV
else
    sudo sed -i "s/^APP_PORT=.*/APP_PORT='$APP_PORT'/; s/^APP_BIND=.*/APP_BIND='$APP_BIND'/" "$PROJECT_DIR/.env"
    sudo grep -q '^APP_BIND=' "$PROJECT_DIR/.env" || echo "APP_BIND='$APP_BIND'" | sudo tee -a "$PROJECT_DIR/.env" >/dev/null
fi

echo ""
echo "[6/11] Ajustando permissões e logs..."
sudo mkdir -p "$LOG_DIR" "$PROJECT_DIR/backups"
sudo touch "$LOG_DIR/deploy.log" "$LOG_DIR/database.log"
sudo chown -R "$SERVICE_USER:$SERVICE_USER" "$LOG_DIR" "$PROJECT_DIR"
sudo chmod 600 "$PROJECT_DIR/.env"
sudo chmod 700 "$PROJECT_DIR/backups"
sudo find "$PROJECT_DIR" -maxdepth 1 -name "*.sh" -exec chmod +x {} +

echo ""
echo "[7/11] Configurando auto-deploy (a cada 5 min) e backup diário (3h)..."
(
  sudo crontab -u "$SERVICE_USER" -l 2>/dev/null | grep -v -e "auto-deploy.sh" -e "backup-db.sh" || true
  echo "*/5 * * * * $PROJECT_DIR/auto-deploy.sh"
  echo "0 3 * * * $PROJECT_DIR/backup-db.sh"
) | sudo crontab -u "$SERVICE_USER" -

echo ""
echo "[8/11] Subindo os containers..."
sudo -u "$SERVICE_USER" bash -c "cd '$PROJECT_DIR' && docker compose up -d --build"

echo ""
echo "[9/11] Aguardando o MariaDB e preparando o banco..."
DB_PASS="$(sudo -u "$SERVICE_USER" bash -c "source '$PROJECT_DIR/lib.sh'; env_get DB_USER_PASSWORD")"
db() { sudo -u "$SERVICE_USER" env MYSQL_PWD="$DB_PASS" docker exec -i -e MYSQL_PWD finance-db mariadb -u financeAdmin financecontrol "$@"; }

for i in $(seq 1 30); do
    db -e "SELECT 1;" &>/dev/null && break
    [ "$i" -lt 30 ] || { echo "ERRO: o MariaDB não respondeu. Veja: docker logs finance-db"; exit 1; }
    echo "  Ainda não está pronto ($i/30)..."
    sleep 2
done

TABELAS="$(db -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='financecontrol' AND table_name='usuarios';")"
if [ "$TABELAS" = "0" ]; then
    echo "Banco vazio: criando o schema inicial."
    db < "$FILES_DIR/banco.sql"
else
    # Reinstalação sobre um banco com dados: nada é recriado nem apagado.
    echo "Banco existente encontrado: os dados foram preservados. Fazendo um backup por segurança..."
    sudo -u "$SERVICE_USER" "$PROJECT_DIR/backup-db.sh"
fi

echo "Aplicando migrations pendentes..."
sudo -u "$SERVICE_USER" "$PROJECT_DIR/run-migrations.sh"

echo ""
echo "[10/11] Parando os containers (o systemd assume daqui)..."
sudo -u "$SERVICE_USER" bash -c "cd '$PROJECT_DIR' && docker compose down"

echo ""
echo "[11/11] Criando e habilitando o serviço systemd..."
sudo cp "$PROJECT_DIR/financecontrol.service" /etc/systemd/system/financecontrol.service
sudo systemctl daemon-reload
sudo systemctl enable --now financecontrol.service
sudo systemctl status financecontrol.service --no-pager || true

echo ""
echo "=========================================="
echo "   INSTALAÇÃO CONCLUÍDA"
echo "=========================================="
echo ""
if [ "$APP_BIND" = "127.0.0.1" ]; then
    echo "A aplicação escuta em 127.0.0.1:$APP_PORT. Aponte seu proxy HTTPS para esse endereço."
else
    echo "Acesse em: http://SEU_IP:$APP_PORT"
    echo "Recomendado: coloque um proxy HTTPS na frente (veja INSTALL.md, seção Segurança)."
fi
echo ""
echo "As senhas do banco estão em $PROJECT_DIR/.env (legível só pelo usuário $SERVICE_USER):"
echo "  sudo cat $PROJECT_DIR/.env"
echo ""
echo "Comandos úteis:"
echo "  sudo systemctl status financecontrol"
echo "  sudo -u $SERVICE_USER cat $LOG_DIR/deploy.log"
echo "  sudo -u $SERVICE_USER cat $LOG_DIR/database.log"
echo ""