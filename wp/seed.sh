#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
# shellcheck disable=SC1091
. ./lib.sh
fr_setup

# Порядок важливий: мови мають існувати до того, як з'являться
# записи, бо Polylang вимагає мову в кожного з них.
# Юридичні тексти лежать окремими файлами — їх читають обидва сіди.
# Копіюємо по одному, як і самі сіди: `docker cp` теки кладе її
# ВСЕРЕДИНУ наявної, і другий прогін робив би /tmp/legal/legal, а сід
# читав би застарілі файли рівнем вище й мовчки наливав учорашній
# текст. Файл же просто перезаписується.
for f in legal/*.html; do
  [ -f "$f" ] || continue
  fr_put "$f" "/tmp/fr-$(basename "$f")"
done

for f in seed-i18n.php seed.php seed-en.php; do
  [ -f "$f" ] || continue
  fr_put "$f" "/tmp/$f"
  wp eval-file "/tmp/$f"
done
