#!/usr/bin/env python3
"""Переносить шрифти Google до себе.

Качає CSS, який Google віддає сучасному браузеру, лишає потрібні
набори символів, складає з них локальний `assets/fonts.css` і тягне
самі файли в `assets/fonts/`.

Навіщо: поки шрифти вантажилися з fonts.googleapis.com, Google бачив
адресу кожного відвідувача ще до того, як той відповів на запит
згоди на кукі. Сховати шрифти за кнопкою не можна — без них сайт не
показати.

Запуск:  python3 wp/tools/build-fonts.py
Після:   перевірити сторінку очима — накреслення мали лишитися ті самі.
"""

import os
import re
import subprocess
import sys

# Ті самі сімʼя й ваги, що були в посиланні на Google.
URL = (
    'https://fonts.googleapis.com/css2'
    '?family=Manrope:wght@400;500;600;700;800'
    '&family=Montserrat:ital,wght@0,600;0,700;0,800;1,700;1,800'
    '&display=swap'
)

# Кирилиця — для української, латиниця — для англійської. Решта
# наборів (грецька, вʼєтнамська) на цьому сайті не трапляється.
KEEP = {'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext'}

# Сучасний User-Agent обовʼязковий: старому Google віддає ttf замість
# woff2, і файли виходять утричі важчі.
UA = ('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
      '(KHTML, like Gecko) Chrome/120.0 Safari/537.36')

HEAD = """/* Шрифти з власного сервера.

   Раніше сторінка тягнула їх із fonts.googleapis.com — і Google бачив
   адресу кожного відвідувача ще до того, як той відповів на запит
   згоди. Сховати шрифти за кнопкою не можна: без них сайт не
   показати, — тож єдиний чесний вихід був перенести їх до себе.

   Файл згенеровано разом з усіма unicode-range: браузер качає лише ті
   накреслення й лише ті набори символів, які справді зустрілися на
   сторінці. Українська сторінка бере cyrillic, англійська — latin, і
   жодна не платить за обидва.

   Не правити руками: wp/tools/build-fonts.py
*/

"""


def main() -> int:
    here = os.path.dirname(os.path.abspath(__file__))
    assets = os.path.join(here, '..', 'content', 'themes', 'freeride', 'assets')
    fonts = os.path.join(assets, 'fonts')
    os.makedirs(fonts, exist_ok=True)

    css = subprocess.run(
        ['curl', '-sS', '-H', 'User-Agent: ' + UA, URL],
        capture_output=True, text=True, check=True,
    ).stdout

    blocks = re.findall(r'/\* ([a-z-]+) \*/\s*(@font-face \{.*?\})', css, re.S)
    if not blocks:
        print('Google віддав щось не те — жодного @font-face', file=sys.stderr)
        return 1

    out, want = [], {}
    for subset, block in blocks:
        if subset not in KEEP:
            continue
        fam = re.search(r"font-family: '([^']+)'", block).group(1)
        style = re.search(r'font-style: (\w+)', block).group(1)
        weight = re.search(r'font-weight: (\d+)', block).group(1)
        url = re.search(r'url\((https://[^)]+)\)', block).group(1)
        rng = re.search(r'unicode-range: ([^;]+);', block).group(1)

        name = '%s-%s-%s-%s.woff2' % (
            fam.lower(), weight, 'i' if style == 'italic' else 'n', subset
        )
        want[name] = url
        out.append(
            "/* %s */\n@font-face {\n  font-family: '%s';\n  font-style: %s;\n"
            "  font-weight: %s;\n  font-display: swap;\n"
            "  src: url(fonts/%s) format('woff2');\n  unicode-range: %s;\n}"
            % (subset, fam, style, weight, name, rng)
        )

    for name, url in sorted(want.items()):
        subprocess.run(['curl', '-sS', '-o', os.path.join(fonts, name), url], check=True)

    with open(os.path.join(assets, 'fonts.css'), 'w', encoding='utf-8') as f:
        f.write(HEAD + '\n'.join(out) + '\n')

    # Зайве з минулих прогонів прибираємо самі: інакше тека росте
    # щоразу, коли Google змінює версію файлу в адресі.
    for old in os.listdir(fonts):
        if old.endswith('.woff2') and old not in want:
            os.remove(os.path.join(fonts, old))
            print('прибрано зайвий', old)

    print('накреслень: %d, файлів: %d' % (len(out), len(want)))
    return 0


if __name__ == '__main__':
    sys.exit(main())
