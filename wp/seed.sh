#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
# Compose буває плагіном (`docker compose`) і окремим бінарником
# (`docker-compose`). Скрипти мають працювати з обома.
if docker compose version >/dev/null 2>&1; then
  DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
  DC="docker-compose"
else
  echo "Не знайдено ні docker compose, ні docker-compose" >&2; exit 1
fi
COMPOSE_FILES=${COMPOSE_FILES:-}
# Порядок важливий: мови мають існувати до того, як з'являться
# записи, бо Polylang вимагає мову в кожного з них.
# Юридичні тексти лежать окремими файлами — їх читають обидва сіди.
if [ -d legal ]; then
  $DC $COMPOSE_FILES cp legal "cli:/tmp/legal"
fi

for f in seed-i18n.php seed.php seed-en.php; do
  [ -f "$f" ] || continue
  $DC $COMPOSE_FILES cp "$f" "cli:/tmp/$f"
  $DC $COMPOSE_FILES exec -T cli wp --allow-root eval-file "/tmp/$f"
done
