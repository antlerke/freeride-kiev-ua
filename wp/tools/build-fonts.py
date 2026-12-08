#!/usr/bin/env python3
"""Збирає шрифти сайту з першоджерела — щоб вони лежали в нас, а не в Google.

Навіщо взагалі своя збірка
--------------------------
Поки сторінка тягнула накреслення з fonts.googleapis.com, Google бачив
адресу кожного відвідувача ще до того, як той відповів на запит згоди
на кукі. Сховати шрифти за кнопкою не можна — без них сайт не
показати. Єдиний чесний вихід: тримати їх у себе.

Чому не просто перекачати файли Google
--------------------------------------
Google ріже кожне накреслення на набори символів (latin, cyrillic і
так далі) й віддає CSS з unicode-range. На чисто англійській сторінці
це економно. На нашій — ні: в українському тексті є і латиниця
(«FreeRide», «Instagram»), тож браузер качав обидва набори для
кожної ваги. Головна виходила на 12 файлів і 281 КБ шрифтів.

Що робимо натомість
-------------------
Беремо змінні (variable) шрифти з репозиторію Google Fonts, лишаємо в
них лише ті символи, які справді трапляються на сайті, і складаємо по
одному файлу на сімʼю:

  manrope.woff2           — усі ваги 400–800 основного тексту
  montserrat-italic.woff2 — курсив 700 і 800: заголовки, логотип, ціни
  montserrat.woff2        — пряма 800: калькулятор і сторінки курсів

Разом головна бере два файли й близько 50 КБ. Один файл на сімʼю
означає ще й те, що мова сторінки вже не має значення: кирилиця й
латиниця лежать разом.

Чим платимо
-----------
Набір символів обмежений (див. UNICODE). Якщо в текст потрапить щось
за його межами — скажімо, чеське «ř» або емодзі, — цей знак намалюється
системним шрифтом і випадатиме з рядка. Тоді треба дописати діапазон
тут і перезібрати, а не правити текст.

Запуск
------
  python3 wp/tools/build-fonts.py

Потрібні fonttools і brotli:
  python3 -m pip install --user fonttools brotli

Після збірки — подивитися на сторінку очима: накреслення мали
лишитися ті самі.
"""

import os
import shutil
import subprocess
import sys
import tempfile

# Шлях теки, з якої нас запустили, зі списку пошуку модулів геть:
# поруч із завантаженими шрифтами не має бути можливості підсунути
# нам свій fontTools.py.
sys.path = [p for p in sys.path if p not in ('', '.', os.path.dirname(os.path.abspath(__file__)))]

from fontTools import subset                      # noqa: E402
from fontTools.ttLib import TTFont                # noqa: E402
from fontTools.varLib import instancer            # noqa: E402

GF = 'https://raw.githubusercontent.com/google/fonts/main/ofl'

# ── Що збираємо ─────────────────────────────────────────────────────
#
# weight: або пара (від, до) — тоді лишається змінна вісь і один файл
# покриває всі ваги між ними, або одне число — тоді виходить звичайний
# статичний шрифт.
#
# Ваги взяті з CSS теми, а не зі стелі: Manrope 400–800 (текст, меню,
# кнопки), Montserrat курсив 700 і 800 (заголовки, логотип, суми),
# Montserrat пряма тільки 800 (назви в калькуляторі). Прямих 600 і 700
# в Montserrat ніде немає — їх і не качаємо.
FACES = [
    {
        'out':    'manrope.woff2',
        'src':    GF + '/manrope/Manrope%5Bwght%5D.ttf',
        'family': 'Manrope',
        'style':  'normal',
        'weight': (400, 800),
    },
    {
        'out':    'montserrat-italic.woff2',
        'src':    GF + '/montserrat/Montserrat-Italic%5Bwght%5D.ttf',
        'family': 'Montserrat',
        'style':  'italic',
        'weight': (700, 800),
    },
    {
        'out':    'montserrat.woff2',
        'src':    GF + '/montserrat/Montserrat%5Bwght%5D.ttf',
        'family': 'Montserrat',
        'style':  'normal',
        'weight': 800,
    },
]

# ── Які символи лишаємо ─────────────────────────────────────────────
#
# Набір складено не на око: скрипт пройшов текстом усіх сторінок у базі
# й усіма рядками теми та плагіна й виписав, що там справді є. Далі —
# із запасом.
UNICODE = ','.join([
    'U+0020-007E',              # латиниця, цифри, звичайна пунктуація
    'U+00A0',                   # нерозривний пробіл — у цінах і телефонах
    'U+00C0-00FF',              # é, ü, ö, ñ — европейські імена
    'U+00A9', 'U+00AE',         # © ®
    'U+00B0', 'U+00B7',         # ° ·
    'U+00AB', 'U+00BB',         # « » — українські лапки
    'U+00D7',                   # × у розмірах і множенні
    'U+02BC',                   # ʼ — український апостроф
    'U+0400-045F',              # кирилиця
    'U+0490-0491',              # Ґ ґ
    'U+2013', 'U+2014',         # – —
    'U+2018', 'U+2019',         # ‘ ’
    'U+201C', 'U+201D', 'U+201E',
    'U+2022', 'U+2026',         # • …
    'U+2039', 'U+203A',         # ‹ ›
    'U+2116',                   # №
    'U+2122',                   # ™
    'U+20AC', 'U+20B4',         # € ₴
    'U+2192',                   # → у посиланнях і кнопках
    'U+2212',                   # − справжній мінус
    'U+25BE', 'U+25CF',         # ▾ ●
    'U+2605',                   # ★ у відгуках
    'U+2713',                   # ✓ у таблиці порівняння
])

# Таблиці OpenType, без яких текст малюється неправильно: пари літер
# (kern), лігатури, локальні форми для кирилиці (locl), позначки.
# Решту — малі капітелі, старостильні цифри, дроби — Montserrat несе з
# собою, а ми ними не користуємося, і це майже половина ваги файлу.
FEATURES = 'kern,liga,clig,calt,ccmp,locl,mark,mkmk,rlig,case'

HEAD = """/* Шрифти з власного сервера.

   Раніше сторінка тягнула їх із fonts.googleapis.com — і Google бачив
   адресу кожного відвідувача ще до того, як той відповів на запит
   згоди. Сховати шрифти за кнопкою не можна: без них сайт не
   показати, — тож єдиний чесний вихід був перенести їх до себе.

   Тут по одному файлу на сімʼю, і в кожному вже є і кирилиця, і
   латиниця. Це важливо: в українському тексті завжди трапляється
   латинське слово, тож нарізка Google за unicode-range змушувала
   браузер качати обидва набори для кожної ваги — дванадцять файлів на
   головну. Тепер їх два.

   Ваги взяті зі змінної осі шрифту: один файл Manrope покриває все
   від 400 до 800, один файл курсивного Montserrat — 700 і 800.

   Не правити руками: wp/tools/build-fonts.py
*/
"""


def pull(url: str, dest: str) -> str:
    """Качає першоджерело в тимчасову теку."""
    path = os.path.join(dest, url.rsplit('/', 1)[-1].replace('%5B', '-').replace('%5D', ''))
    subprocess.run(['curl', '-sSL', '--fail', '-o', path, url], check=True)
    if os.path.getsize(path) < 50000:
        raise SystemExit('не схоже на шрифт: ' + url)
    return path


def build(face: dict, src: str, out_dir: str, tmp: str) -> float:
    weight = face['weight']
    limit = {'wght': tuple(weight) if isinstance(weight, tuple) else weight}

    font = instancer.instantiateVariableFont(TTFont(src), limit, updateFontNames=False)
    cut = os.path.join(tmp, 'cut.ttf')
    font.save(cut)

    out = os.path.join(out_dir, face['out'])
    subset.main([
        cut,
        '--output-file=' + out,
        '--unicodes=' + UNICODE,
        '--layout-features=' + FEATURES,
        '--flavor=woff2',
        '--no-hinting',
    ])
    os.remove(cut)
    return os.path.getsize(out) / 1024


def css(face: dict) -> str:
    weight = face['weight']
    w = '%d %d' % weight if isinstance(weight, tuple) else str(weight)
    return (
        "\n@font-face {\n"
        "  font-family: '%s';\n"
        "  font-style: %s;\n"
        "  font-weight: %s;\n"
        "  font-display: swap;\n"
        "  src: url(fonts/%s) format('woff2');\n"
        "}\n" % (face['family'], face['style'], w, face['out'])
    )


def main() -> int:
    here = os.path.dirname(os.path.abspath(__file__))
    assets = os.path.normpath(os.path.join(here, '..', 'content', 'themes', 'freeride', 'assets'))
    fonts = os.path.join(assets, 'fonts')

    # Теку шрифтів перебудовуємо з нуля: інакше в ній назавжди
    # лишаються файли від попередніх підходів до збірки.
    if os.path.isdir(fonts):
        shutil.rmtree(fonts)
    os.makedirs(fonts)

    tmp = tempfile.mkdtemp(prefix='fr-fonts-')
    try:
        out = [HEAD]
        total = 0.0
        for face in FACES:
            kb = build(face, pull(face['src'], tmp), fonts, tmp)
            out.append(css(face))
            total += kb
            print('%-24s %6.1f КБ' % (face['out'], kb))
        with open(os.path.join(assets, 'fonts.css'), 'w', encoding='utf-8') as f:
            f.write(''.join(out))
    finally:
        shutil.rmtree(tmp, ignore_errors=True)

    print('усього %.1f КБ на %d файли' % (total, len(FACES)))
    return 0


if __name__ == '__main__':
    sys.exit(main())
