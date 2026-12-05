#!/usr/bin/env bash
# SmartData Go AI Microservice Installer / Updater for AlmaLinux (Apache + systemd + SELinux)
# Usage: sudo bash /path/to/smartdata/deploy/install-ai-service.sh
#
# Note: Production server does NOT need the Go compiler installed.
# SmartData ships a pre-built static Linux binary at bin/smartdata-ai-linux-amd64.

set -euo pipefail

if [[ "$(id -u)" -ne 0 ]]; then
  echo "[ERROR] กรุณารันด้วยสิทธิ์ root (เช่น sudo bash $0)" >&2
  exit 1
fi

ARCH="$(uname -m)"
if [[ "$ARCH" != "x86_64" ]]; then
  echo "[ERROR] ไบนารีที่แนบมารองรับ x86_64 แต่เครื่องนี้เป็น $ARCH" >&2
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
SRC_BIN="$APP_ROOT/bin/smartdata-ai-linux-amd64"
DST_DIR="/opt/smartdata-ai"
DST_BIN="$DST_DIR/smartdata-ai"
ENV_FILE="/etc/smartdata-ai.env"
SERVICE_FILE="/etc/systemd/system/smartdata-ai.service"
LARAVEL_ENV="$APP_ROOT/.env"

if [[ ! -f "$SRC_BIN" ]]; then
  echo "[ERROR] ไม่พบไบนารีที่ $SRC_BIN (บนเครื่อง dev ให้รัน ai-service/build.ps1 ก่อน)" >&2
  exit 1
fi

echo "==> 1. สร้างระบบผู้ใช้ smartdata-ai (ไม่มีสิทธิ์ login)"
if ! id -u smartdata-ai >/dev/null 2>&1; then
  useradd --system --no-create-home --shell /sbin/nologin smartdata-ai
fi

echo "==> 2. ติดตั้งไบนารีไปยัง $DST_BIN"
install -d -m 0755 -o root -g root "$DST_DIR"
install -m 0755 -o root -g root "$SRC_BIN" "$DST_BIN"
"$DST_BIN" --version

echo "==> 3. เตรียมไฟล์ตั้งค่า $ENV_FILE (สิทธิ์ 600)"
if [[ ! -f "$ENV_FILE" ]]; then
  touch "$ENV_FILE"
  chmod 600 "$ENV_FILE"
  chown smartdata-ai:smartdata-ai "$ENV_FILE"

  # Seed APP_KEY, APP_URL & DB credentials from Laravel .env if available
  if [[ -f "$LARAVEL_ENV" ]]; then
    grep -E '^(APP_KEY|APP_URL|DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD|DB_HOST_SLAVE1|DB_PORT_SLAVE1|DB_DATABASE_SLAVE1|DB_USERNAME_SLAVE1|DB_PASSWORD_SLAVE1|DB_HOST_BACKOFFICE|DB_PORT_BACKOFFICE|DB_DATABASE_BACKOFFICE|DB_USERNAME_BACKOFFICE|DB_PASSWORD_BACKOFFICE|GO_AI_|AI_)=' "$LARAVEL_ENV" >> "$ENV_FILE" || true
  fi

  if ! grep -q '^GO_AI_LISTEN=' "$ENV_FILE"; then
    echo 'GO_AI_LISTEN=127.0.0.1:8090' >> "$ENV_FILE"
  fi
  echo "[INFO] Go AI Service ใช้ Auto-Token จาก APP_KEY ร่วมกับ Laravel อัตโนมัติ (ไม่ต้องตั้ง GO_AI_TOKEN เอง)"
  echo "[NOTE] แนะนำให้เปลี่ยน DB_USERNAME_SLAVE1 และ DB_USERNAME_BACKOFFICE ใน $ENV_FILE เป็นบัญชี MySQL ที่มีสิทธิ์ SELECT อย่างเดียว (Read-Only)"
else
  chmod 600 "$ENV_FILE"
  chown smartdata-ai:smartdata-ai "$ENV_FILE"
  echo "    ใช้ไฟล์ $ENV_FILE เดิมที่มีอยู่แล้ว"
fi

echo "==> 4. ติดตั้ง systemd service"
install -m 0644 "$SCRIPT_DIR/smartdata-ai.service" "$SERVICE_FILE"

echo "==> 5. ตั้งค่า SELinux (หากเปิดใช้งานอยู่)"
if command -v getenforce >/dev/null 2>&1 && [[ "$(getenforce)" != "Disabled" ]]; then
  if command -v semanage >/dev/null 2>&1; then
    semanage fcontext -a -t bin_t "$DST_BIN" 2>/dev/null || semanage fcontext -m -t bin_t "$DST_BIN" || true
    restorecon -v "$DST_BIN" || true
  else
    chcon -t bin_t "$DST_BIN" || true
  fi
  if command -v setsebool >/dev/null 2>&1; then
    setsebool -P httpd_can_network_connect 1 || true
  fi
fi

echo "==> 6. เปิดใช้งานและรีสตาร์ต smartdata-ai"
systemctl daemon-reload
systemctl enable smartdata-ai
systemctl restart smartdata-ai

sleep 1
echo "==> 7. ตรวจสอบ /health"
if curl -fsS http://127.0.0.1:8090/health; then
  echo ""
  echo "[OK] ติดตั้งและเปิดบริการ SmartData Go AI Microservice สำเร็จแล้ว!"
else
  echo ""
  echo "[ERROR] บริการยังไม่ตอบที่ http://127.0.0.1:8090/health — ตรวจสอบด้วย: journalctl -u smartdata-ai -n 50" >&2
  exit 1
fi
