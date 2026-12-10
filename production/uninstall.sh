#!/bin/bash
set -euo pipefail

SERVICE_USER="financecontrol"
PROJECT_DIR="/opt/financecontrol"
LOG_DIR="/var/log/financecontrol"
SERVICE_FILE="/etc/systemd/system/financecontrol.service"

# Mesmo rodando com sudo, a cópia de segurança vai para a home de quem chamou.
DONO="${SUDO_USER:-$(id -un)}"
DONO_HOME="$(getent passwd "$DONO" | cut -d: -f6)"
PRESERVE_DIR="$DONO_HOME/financecontrol-uninstall-backup-$(date +%Y%m%d_%H%M%S)"

echo "=========================================================="
echo "  ATENÇÃO: isso vai REMOVER COMPLETAMENTE o Finance Control:"
echo "    - Serviço systemd, containers e o volume do banco de dados"
echo "    - Usuário '$SERVICE_USER', $PROJECT_DIR, cron e logs"
echo ""
echo "  Antes, um backup novo, os backups existentes e os logs"
echo "  serão copiados para: $PRESERVE_DIR"
echo "=========================================================="
read -r -p "Digite SIM para confirmar a desinstalação: " CONFIRM
[ "$CONFIRM" = "SIM" ] || { echo "Cancelado."; exit 1; }

echo "[1/6] Fazendo um backup final e preservando backups e logs..."
if id "$SERVICE_USER" &>/dev/null && sudo test -x "$PROJECT_DIR/backup-db.sh"; then
    sudo -u "$SERVICE_USER" "$PROJECT_DIR/backup-db.sh" || echo "AVISO: o backup final falhou (o banco estava parado?)."
fi
sudo mkdir -p "$PRESERVE_DIR/backups" "$PRESERVE_DIR/logs"
sudo test -d "$PROJECT_DIR/backups" && sudo cp -a "$PROJECT_DIR/backups/." "$PRESERVE_DIR/backups/" || true
sudo test -d "$LOG_DIR" && sudo cp -a "$LOG_DIR/." "$PRESERVE_DIR/logs/" || true
sudo test -f "$PROJECT_DIR/.env" && sudo cp "$PROJECT_DIR/.env" "$PRESERVE_DIR/env-senhas.txt" || true
sudo chown -R "$DONO:" "$PRESERVE_DIR"
chmod 700 "$PRESERVE_DIR"

echo "[2/6] Removendo containers, volume e imagem..."
if id "$SERVICE_USER" &>/dev/null && sudo test -f "$PROJECT_DIR/docker-compose.yml"; then
    sudo -u "$SERVICE_USER" bash -c "cd '$PROJECT_DIR' && docker compose down -v --rmi local" || true
fi

echo "[3/6] Removendo o serviço systemd..."
sudo systemctl disable --now financecontrol.service 2>/dev/null || true
sudo rm -f "$SERVICE_FILE"
sudo systemctl daemon-reload

echo "[4/6] Removendo o cron..."
id "$SERVICE_USER" &>/dev/null && sudo crontab -u "$SERVICE_USER" -r 2>/dev/null || true

echo "[5/6] Removendo o usuário e $PROJECT_DIR..."
if id "$SERVICE_USER" &>/dev/null; then
    sudo userdel -r "$SERVICE_USER" 2>/dev/null || sudo userdel "$SERVICE_USER" 2>/dev/null || true
fi
sudo rm -rf "$PROJECT_DIR"

echo "[6/6] Removendo logs..."
sudo rm -rf "$LOG_DIR"

echo ""
echo "Finance Control removido. Backups, logs e senhas preservados em:"
echo "  $PRESERVE_DIR"
