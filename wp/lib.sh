#!/usr/bin/env bash
# Спільне для init.sh, seed.sh і deploy.sh: звідки брати wp-cli.
#
# Два режими:
#
#   docker — локальна машина і VPS. WordPress і wp-cli живуть у
#            контейнерах, файли сіду треба спершу покласти всередину.
#   host   — шаред-хостинг. Docker'а там немає взагалі (він у списку
#            непідтримуваних технологій), зате wp-cli стоїть із коробки
#            і база поряд. Команди йдуть просто в оболонку хостингу.
#
# Режим визначається сам, але його можна задати явно: FR_MODE=host
# у .env або в оточенні. На хостингу так і зроблено — щоб випадково
# знайдений docker не збив скрипт з пантелику.
#
# У режимі host потрібен WP_PATH — тека, де лежить сам WordPress
# (кореневий каталог сайту). wp-cli без неї не знає, з яким сайтом
# працює, бо скрипти лежать не в корені, а в клоні репозиторію.

fr_detect_mode() {
  if [ "${FR_MODE:-auto}" != "auto" ]; then
    echo "$FR_MODE"; return
  fi
  if docker compose version >/dev/null 2>&1 || command -v docker-compose >/dev/null 2>&1; then
    echo docker; return
  fi
  if command -v wp >/dev/null 2>&1; then
    echo host; return
  fi
  echo none
}

fr_setup() {
  [ -f .env ] && . ./.env

  FR_MODE=$(fr_detect_mode)

  case "$FR_MODE" in
    docker)
      # Compose буває плагіном (`docker compose`) і окремим бінарником
      # (`docker-compose`). Скрипти мають працювати з обома.
      if docker compose version >/dev/null 2>&1; then
        DC="docker compose"
      else
        DC="docker-compose"
      fi
      COMPOSE_FILES=${COMPOSE_FILES:-}
      ;;
    host)
      if [ -z "${WP_PATH:-}" ]; then
        echo "FR_MODE=host, але WP_PATH не задано. Допишіть у wp/.env шлях" >&2
        echo "до кореневого каталогу сайту, напр. WP_PATH=/home/user/freeride.kiev.ua/www" >&2
        exit 1
      fi
      if [ ! -f "$WP_PATH/wp-load.php" ]; then
        echo "У $WP_PATH немає wp-load.php — це не корінь WordPress." >&2
        exit 1
      fi
      ;;
    *)
      echo "Не знайдено ні docker compose, ні wp-cli. Нічим працювати." >&2
      exit 1
      ;;
  esac
}

# Виконати команду wp-cli.
wp() {
  case "$FR_MODE" in
    docker) $DC $COMPOSE_FILES exec -T cli wp --allow-root "$@" ;;
    host)   command wp --path="$WP_PATH" "$@" ;;
  esac
}

# Покласти файл туда, де його побачить wp-cli, і повернути цей шлях.
# У docker'і це означає скопіювати всередину контейнера; на хостингу
# файл і так лежить на тій самій машині — копіюємо лише в /tmp, бо
# шляхи /tmp/fr-*.html зашиті в сідах.
fr_put() {
  local src=$1 dst=$2
  case "$FR_MODE" in
    docker) $DC $COMPOSE_FILES cp "$src" "cli:$dst" ;;
    host)   cp "$src" "$dst" ;;
  esac
}
