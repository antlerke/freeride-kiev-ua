#!/usr/bin/env bash
# Розгортання на сервері. Запускається НА САМОМУ СЕРВЕРІ, з теки репозиторію.
#
#   VPS:            ssh root@сервер 'cd /opt/freeride/wp && ./deploy.sh'
#   шаред-хостинг:  ssh user@хостинг 'cd ~/src/freeride-kiev-ua/wp && ./deploy.sh'
#
# Ідемпотентний: можна ганяти після кожного git pull.
#
# На шаред-хостингу Docker'а немає (він у списку непідтримуваних
# технологій), тож там WordPress лежить просто в теці сайту, а тема й
# плагін приїжджають у неї з клону репозиторію. Який це випадок —
# вирішує lib.sh за FR_MODE.
set -euo pipefail
cd "$(dirname "$0")"

if [ ! -f .env ]; then
  echo "Немає .env — скопіюйте .env.example і заповніть." >&2
  exit 1
fi

# .env лежить поза git, тож нові змінні до нього самі не доїжджають:
# у .env.example рядок з'являється з оновленням, а на сервері його немає,
# і служба мовчки працює без ключа. Тому звіряємо списки щоразу.
# Без `comm` і підстановки процесів: вона потребує /dev/fd, а в CageFS
# на «Хостинг Україна» його немає — deploy.sh там падав на цьому рядку
# ще до того, як щось зробити.
missing=$(
  grep -oE '^[A-Z_]+=' .env.example | sort -u | while IFS= read -r key; do
    grep -qE "^${key}" .env || printf '%s\n' "$key"
  done
)
if [ -n "$missing" ]; then
  echo "⚠ У .env немає змінних, які є в .env.example:" >&2
  echo "$missing" | sed 's/=$//; s/^/    /' >&2
  echo "  Допишіть їх — порожнє значення теж годиться." >&2
fi

# shellcheck disable=SC1091
. ./lib.sh
fr_setup

if [ "$FR_MODE" = docker ]; then
  # Серверна збірка: базовий файл плюс prod. Локальний override навмисно
  # не підхоплюється — він відкриває порт назовні.
  export COMPOSE_FILES="-f docker-compose.yml -f docker-compose.prod.yml"

  # Теку завантажень git не несе, а www-data у контейнері має в неї писати
  mkdir -p content/uploads
  chown -R 33:33 content/uploads

  echo "→ образи"
  $DC $COMPOSE_FILES pull --quiet
  echo "→ контейнери"
  $DC $COMPOSE_FILES up -d
else
  # Тема й плагін — єдине, що репозиторій несе в корінь сайту.
  # --delete, щоб прибрані з репозиторію файли зникали й на хостингу:
  # інакше стара версія шаблону лишалася б лежати й могла підхопитися.
  # Завантаження (wp-content/uploads) не чіпаємо: їх git не несе.
  echo "→ тема й плагін у $WP_PATH"
  for d in themes/freeride plugins/freeride-core; do
    mkdir -p "$WP_PATH/wp-content/$(dirname "$d")"
    rsync -a --delete "content/$d/" "$WP_PATH/wp-content/$d/"
  done
  cp content/.htaccess "$WP_PATH/wp-content/.htaccess"
fi

./init.sh
./seed.sh

echo
if [ "$FR_MODE" = docker ]; then
  echo "Готово. Перевірити зсередини сервера:"
  echo "  curl -sI -H 'Host: ${SITE_URL#http://}' http://127.0.0.1:${WP_PORT:-8081}/ | head -1"
else
  echo "Готово. Перевірити:"
  echo "  curl -sI ${SITE_URL:-https://freeride.kiev.ua}/ | head -1"
fi
