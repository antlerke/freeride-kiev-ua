#!/usr/bin/env python3
"""Робить картку для посилань у соцмережах і месенджерах — 1200×630.

Навіщо окремий файл: наші кадри 1600×686, це 2.33:1, а Facebook,
Telegram і Viber чекають 1.91:1. З нашого співвідношення вони або
відрізають верх і низ навмання, або показують смуги. Тож ріжемо самі
й по центру, без домальовувань: напис поверх фото без справжніх
брендових активів виглядає гірше, ніж чисте фото.

Результат одразу в docs/assets/photos — звідти його забирає
import-wp.sh, і звідти ж він потрапляє в git: тека photos/out
ігнорується, а картка має доїхати до сервера.

  python3 photos/og-card.py [джерело] [результат]
"""
import sys
from pathlib import Path
from PIL import Image

SRC = Path(sys.argv[1] if len(sys.argv) > 1 else 'photos/out/hero-home.jpg')
DST = Path(sys.argv[2] if len(sys.argv) > 2 else 'docs/assets/photos/og-default.jpg')
W, H = 1200, 630

im = Image.open(SRC).convert('RGB')
sw, sh = im.size
want = W / H

if sw / sh > want:                 # зашироке — ріжемо по боках
    cw = round(sh * want)
    left = (sw - cw) // 2
    im = im.crop((left, 0, left + cw, sh))
else:                              # зависоке — ріжемо згори й знизу
    ch = round(sw / want)
    top = (sh - ch) // 2
    im = im.crop((0, top, sw, top + ch))

if im.size[0] < W:
    print(f'Увага: джерело вузьке ({sw}×{sh}), картку доведеться збільшувати')

im = im.resize((W, H), Image.LANCZOS)
DST.parent.mkdir(parents=True, exist_ok=True)
im.save(DST, 'JPEG', quality=86, optimize=True, progressive=True)
print(f'{SRC} {sw}×{sh} → {DST} {W}×{H}, {DST.stat().st_size // 1024} КБ')
