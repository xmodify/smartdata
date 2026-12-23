#!/usr/bin/env bash
set -euo pipefail

URL=""
TOKEN=""
SERVICES=""
SSL_DOMAINS=""
INTERVAL=60
SKIP_TLS=false

while [[ $# -gt 0 ]]; do
  case "$1" in
    --url) URL="$2"; shift 2 ;;
    --token) TOKEN="$2"; shift 2 ;;
    --services) SERVICES="$2"; shift 2 ;;
    --ssl) SSL_DOMAINS="$2"; shift 2 ;;
    --interval) INTERVAL="$2"; shift 2 ;;
    --skip-tls-verify) SKIP_TLS=true; shift ;;
    *) echo "Unknown argument: $1" >&2; exit 1 ;;
  esac
done

if [[ -z "$URL" || -z "$TOKEN" ]]; then
  echo "Usage: sudo bash deploy/install-server-agent.sh --url https://your-host/smartdata --token sdm_xxx [--services httpd,mariadb,...] [--ssl domain1,domain2]" >&2
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
BIN_SRC="$REPO_ROOT/bin/smartdata-agent-linux-amd64"
BASE_URL="${URL%/}"

CURL_OPTS=(-fsSL)
if [[ "$SKIP_TLS" == "true" ]]; then
  CURL_OPTS+=(-k)
fi

# หยุด service เก่าก่อนเขียนทับ (กรณีอัปเดตเวอร์ชัน ไม่ติด Text file busy)
if command -v systemctl >/dev/null 2>&1 && systemctl is-active --quiet smartdata-agent; then
  systemctl stop smartdata-agent || true
fi

if [[ -f "$BIN_SRC" ]]; then
  install -m 0755 "$BIN_SRC" /usr/local/bin/smartdata-agent
else
  echo "Downloading smartdata-agent from $BASE_URL/api/server-monitor/agent/linux ..."
  curl "${CURL_OPTS[@]}" -H "Authorization: Bearer $TOKEN" "$BASE_URL/api/server-monitor/agent/linux" -o /usr/local/bin/smartdata-agent
  chmod 0755 /usr/local/bin/smartdata-agent
fi
if command -v restorecon >/dev/null 2>&1; then
  restorecon -v /usr/local/bin/smartdata-agent || true
fi

mkdir -p /etc/smartdata-agent
chmod 0700 /etc/smartdata-agent

to_json_array() {
  local csv="$1"
  if [[ -z "$csv" ]]; then echo "[]"; return; fi
  local out=""
  IFS=',' read -ra ARR <<< "$csv"
  for item in "${ARR[@]}"; do
    item="$(echo "$item" | xargs)"
    [[ -z "$item" ]] && continue
    [[ -n "$out" ]] && out+=","
    out+="\"$item\""
  done
  echo "[$out]"
}

cat > /etc/smartdata-agent/config.json <<EOF
{
  "server_url": "${URL%/}",
  "token": "$TOKEN",
  "interval_sec": $INTERVAL,
  "expected_services": $(to_json_array "$SERVICES"),
  "ssl_domains": $(to_json_array "$SSL_DOMAINS"),
  "skip_tls_verify": $SKIP_TLS
}
EOF
chmod 0600 /etc/smartdata-agent/config.json

if [[ -f "$SCRIPT_DIR/smartdata-agent.service" ]]; then
  cp "$SCRIPT_DIR/smartdata-agent.service" /etc/systemd/system/smartdata-agent.service
else
  curl "${CURL_OPTS[@]}" -H "Authorization: Bearer $TOKEN" "$BASE_URL/api/server-monitor/agent/service" -o /etc/systemd/system/smartdata-agent.service
fi
systemctl daemon-reload
systemctl enable --now smartdata-agent

echo "Testing one-shot report..."
/usr/local/bin/smartdata-agent -config /etc/smartdata-agent/config.json -once || true

echo "Status:"
systemctl --no-pager --full status smartdata-agent | head -n 12
