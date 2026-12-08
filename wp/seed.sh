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
# Копіюємо по одному, як і самі сіди: `docker cp` теки кладе її
# ВСЕРЕДИНУ наявної, і другий прогін робив би /tmp/legal/legal, а сід
# читав би застарілі файли рівнем вище й мовчки наливав учорашній
# текст. Файл же просто перезаписується.
for f in legal/*.html; do
  [ -f "$f" ] || continue
  $DC $COMPOSE_FILES cp "$f" "cli:/tmp/fr-$(basename "$f")"
done

for f in seed-i18n.php seed.php seed-en.php; do
  [ -f "$f" ] || continue
  $DC $COMPOSE_FILES cp "$f" "cli:/tmp/$f"
  $DC $COMPOSE_FILES exec -T cli wp --allow-root eval-file "/tmp/$f"
done
