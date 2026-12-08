#!/usr/bin/env bash
# Перезбирає переклади теми: шаблон .pot і скомпільований .mo.
#
#   cd wp && ./tools/build-i18n.sh
#
# Запускати після будь-якої правки рядків у шаблонах. Файл .po
# редагується руками — скрипт його не чіпає, лише перечитує.
set -euo pipefail
cd "$(dirname "$0")/.."

if docker compose version >/dev/null 2>&1; then
  DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
  DC="docker-compose"
else
  echo "Не знайдено ні docker compose, ні docker-compose" >&2; exit 1
fi
COMPOSE_FILES=${COMPOSE_FILES:-}
wp() { $DC $COMPOSE_FILES exec -T cli wp --allow-root "$@"; }

THEME=/var/www/html/wp-content/themes/freeride
LANGS="$THEME/languages"

echo "→ шаблон freeride.pot"
wp i18n make-pot "$THEME" "$LANGS/freeride.pot" --domain=freeride --exclude=assets

echo "→ зводжу freeride-en_US.po з шаблоном"
wp i18n update-po "$LANGS/freeride.pot" "$LANGS/freeride-en_US.po"

echo "→ компілюю .mo"
wp i18n make-mo "$LANGS/freeride-en_US.po"

echo
echo "Готово. Неперекладені рядки:"
grep -c '^msgstr ""$' content/themes/freeride/languages/freeride-en_US.po || true
