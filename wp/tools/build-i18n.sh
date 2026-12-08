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

PLUG=/var/www/html/wp-content/plugins/freeride-core
PLANGS="$PLUG/languages"

echo "→ шаблон freeride-core.pot"
wp i18n make-pot "$PLUG" "$PLANGS/freeride-core.pot" --domain=freeride-core

echo "→ зводжу freeride-core-en_US.po з шаблоном"
if [ -f content/plugins/freeride-core/languages/freeride-core-en_US.po ]; then
  wp i18n update-po "$PLANGS/freeride-core.pot" "$PLANGS/freeride-core-en_US.po"
  wp i18n make-mo "$PLANGS/freeride-core-en_US.po"
fi

echo
echo "Готово. Рядків без перекладу (порожній заголовок не рахується):"
for f in content/themes/freeride/languages/freeride-en_US.po \
         content/plugins/freeride-core/languages/freeride-core-en_US.po; do
  [ -f "$f" ] && printf '  %-62s %s\n' "$f" "$(( $(grep -c '^msgstr ""$' "$f") - 1 ))"
done
