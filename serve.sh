#!/usr/bin/env bash
# Start the Cinema Plus dev server on port 12000 (installs PHP if it is missing).
set -u
cd "$(dirname "$0")"

if ! command -v php >/dev/null 2>&1; then
  echo "PHP not found — installing..."
  sudo apt-get update -qq
  sudo apt-get install -y -qq php-cli php-sqlite3 php-mbstring php-intl php-xml php-curl php-zip php-bcmath
fi

if curl -s -o /dev/null http://127.0.0.1:12000/home; then
  echo "Server already running on http://0.0.0.0:12000"
  exit 0
fi

setsid nohup php artisan serve --host=0.0.0.0 --port=12000 > storage/logs/serve.log 2>&1 &
for i in $(seq 1 30); do
  sleep 1
  if curl -s -o /dev/null http://127.0.0.1:12000/home; then
    echo "Server up: http://0.0.0.0:12000"
    exit 0
  fi
done
echo "Server did not start — see storage/logs/serve.log" >&2
exit 1
