#!/usr/bin/env bash
# Переносить альбоми старого сайту в галерею нового.
# Кадри качає сам WordPress із freeride.kiev.ua, тож нічого копіювати
# не треба — лише карту й скрипт.
#
#   ./old-site.sh                            # локальний стенд у wp/
#   REMOTE=root@78.46.233.40 ./old-site.sh   # тестова копія на сервері
#
# Англійська сторінка галереї копіює альбоми з української, і робить це
# seed-en.php. Тож після цього скрипта треба ще раз пройти wp/seed.sh,
# інакше англійською лишаться ті кадри, які були до правки.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(dirname "$HERE")"

if [ -n "${REMOTE:-}" ]; then
  ssh "$REMOTE" 'cd /opt/freeride && COMPOSE_FILES="-f docker-compose.yml -f docker-compose.prod.yml" bash photos/old-site.sh'
  exit 0
fi

cd "$ROOT/wp"
if docker compose version >/dev/null 2>&1; then DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then DC="docker-compose"
else echo "Не знайдено ні docker compose, ні docker-compose" >&2; exit 1; fi

STAGE="$ROOT/wp/content/uploads/_in"
mkdir -p "$STAGE"
cp -f "$HERE/old-albums.json" "$STAGE/"
cp -f "$HERE/old-site.php"    "$STAGE/"

$DC ${COMPOSE_FILES:-} exec -T cli wp --allow-root eval-file \
  /var/www/html/wp-content/uploads/_in/old-site.php

rm -f "$STAGE/old-site.php" "$STAGE/old-albums.json"
