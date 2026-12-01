#!/usr/bin/env bash
# Розгортання на сервері. Запускається НА СЕРВЕРІ, з теки репозиторію.
#
#   ssh root@сервер 'cd /opt/freeride/wp && ./deploy.sh'
#
# Ідемпотентний: можна ганяти після кожного git pull.
set -euo pipefail
cd "$(dirname "$0")"

if [ ! -f .env ]; then
  echo "Немає .env — скопіюйте .env.example і заповніть." >&2
  exit 1
fi

# .env лежить поза git, тож нові змінні до нього самі не доїжджають:
# у .env.example рядок з'являється з оновленням, а на сервері його немає,
# і служба мовчки працює без ключа. Тому звіряємо списки щоразу.
missing=$(comm -23 \
  <(grep -oE '^[A-Z_]+=' .env.example | sort -u) \
  <(grep -oE '^[A-Z_]+=' .env         | sort -u))
if [ -n "$missing" ]; then
  echo "⚠ У .env немає змінних, які є в .env.example:" >&2
  echo "$missing" | sed 's/=$//; s/^/    /' >&2
  echo "  Допишіть їх — порожнє значення теж годиться." >&2
fi

# Серверна збірка: базовий файл плюс prod. Локальний override навмисно
# не підхоплюється — він відкриває порт назовні.
# Compose буває плагіном (`docker compose`) і окремим бінарником
# (`docker-compose`). Скрипти мають працювати з обома.
if docker compose version >/dev/null 2>&1; then
  DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
  DC="docker-compose"
else
  echo "Не знайдено ні docker compose, ні docker-compose" >&2; exit 1
fi

export COMPOSE_FILES="-f docker-compose.yml -f docker-compose.prod.yml"

# Теку завантажень git не несе, а www-data у контейнері має в неї писати
mkdir -p content/uploads
chown -R 33:33 content/uploads

echo "→ образи"
$DC $COMPOSE_FILES pull --quiet
echo "→ контейнери"
$DC $COMPOSE_FILES up -d

./init.sh
./seed.sh

echo
echo "Готово. Перевірити зсередини сервера:"
. ./.env
echo "  curl -sI -H 'Host: ${SITE_URL#http://}' http://127.0.0.1:${WP_PORT:-8081}/ | head -1"
