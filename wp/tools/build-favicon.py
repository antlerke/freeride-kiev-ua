#!/usr/bin/env python3
"""Збирає іконку сайту: чорна «F» на зеленому крузі.

Чому генератор, а не намальований від руки файл
-----------------------------------------------
Літера в іконці має бути тією самою, що в написі «FreeRide®» у шапці,
інакше в закладці й на вкладці людина бачить ледь інший знак — і це
саме та дрібниця, яку не помічають свідомо, але яка здешевлює вигляд.
Напис у шапці — Montserrat ExtraBold Italic із нашого ж файлу
`assets/fonts/montserrat-italic.woff2`. Звідти ж беремо контур.

Шрифт варіативний, вісь ваги 700–800, за замовчуванням 700. У шапці
стоїть 800 (`.logo b { font-weight: 800 }`), тому перед тим, як знімати
контур, фіксуємо примірник на 800 — інакше літера вийшла б тоншою за
логотип.

Що на виході
------------
- `favicon.svg` — вектор, круг плюс контур літери. Сучасні браузери
  беруть його й малюють різко на будь-якій щільності екрана.
- `favicon.ico` — 16/32/48 для старих браузерів і для тих місць, що
  досі смикають `/favicon.ico` наосліп.
- `apple-touch-icon.png` — 180×180 для екрана «Додому» в iOS. Тут
  **круга немає, зелений на всю площу**: iOS сама обрізає іконку
  скругленим квадратом, і круг у квадраті дав би зелене кільце по
  краю з порожнечею в кутах.

Растр робимо з запасом (×8) і зменшуємо Ланцошем — так край круга й
діагоналі літери лишаються чистими на 16 пікселях.

Запуск:  python3 wp/tools/build-favicon.py
"""

from __future__ import annotations

import io
import sys
import tempfile
from pathlib import Path

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer
from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[1] / "content/themes/freeride/assets"
FONT = ROOT / "fonts/montserrat-italic.woff2"
OUT = ROOT / "icons"

GREEN = "#69BE28"        # --accent, Kawasaki Green
INK = "#1E1F1C"          # --accent-on: єдиний темний, що тримає 7.1:1 на цьому зеленому
WEIGHT = 800             # як у .logo b
LETTER = "F"

# Частка сторони квадрата, яку займає висота літери. Підібрано на око:
# менше — знак губиться на 16 пікселях, більше — літера впирається в край.
FILL_CIRCLE = 0.46
FILL_SQUARE = 0.42       # на суцільному квадраті поля потрібні більші, бо
                         # iOS ще й обрізає кути


def static_font() -> TTFont:
    """Примірник шрифту з фіксованою вагою 800."""
    return instancer.instantiateVariableFont(TTFont(FONT), {"wght": WEIGHT})


def glyph_path(font: TTFont) -> tuple[str, tuple[float, float, float, float], float]:
    """Контур літери в одиницях шрифту плюс її межі."""
    glyf = font.getGlyphSet()
    name = font.getBestCmap()[ord(LETTER)]
    pen = SVGPathPen(glyf)
    glyf[name].draw(pen)
    g = font["glyf"][name]
    return pen.getCommands(), (g.xMin, g.yMin, g.xMax, g.yMax), font["head"].unitsPerEm


def write_svg() -> None:
    font = static_font()
    d, (x0, y0, x1, y1), upem = glyph_path(font)
    side = 512.0
    gw, gh = x1 - x0, y1 - y0

    # Масштаб беремо за висотою літери; ширина в italic «F» менша, тож
    # по горизонталі просто центруємо те, що вийшло.
    k = side * FILL_CIRCLE / gh
    tx = side / 2 - (x0 + gw / 2) * k
    # SVG має вісь Y вниз, шрифт — угору: звідси мінус у масштабі та
    # зсув на центр літери, порахований у «шрифтових» координатах.
    ty = side / 2 + (y0 + gh / 2) * k

    svg = (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {side:.0f} {side:.0f}">'
        f'<circle cx="{side/2:.0f}" cy="{side/2:.0f}" r="{side/2:.0f}" fill="{GREEN}"/>'
        f'<path transform="translate({tx:.2f} {ty:.2f}) scale({k:.5f} {-k:.5f})" '
        f'fill="{INK}" d="{d}"/>'
        "</svg>\n"
    )
    (OUT / "favicon.svg").write_text(svg, encoding="utf-8")
    print(f"  favicon.svg            {len(svg):>6} Б")


def pillow_font(px: int) -> ImageFont.FreeTypeFont:
    """Pillow не читає woff2, тож віддаємо йому розпакований примірник."""
    buf = io.BytesIO()
    static_font().save(buf)      # fontTools сам пише ttf, без стиснення woff2
    buf.seek(0)
    return ImageFont.truetype(buf, px)


def draw(side: int, circle: bool, fill: float) -> Image.Image:
    ss = side * 8
    img = Image.new("RGBA", (ss, ss), (0, 0, 0, 0))
    dr = ImageDraw.Draw(img)
    if circle:
        dr.ellipse((0, 0, ss - 1, ss - 1), fill=GREEN)
    else:
        dr.rectangle((0, 0, ss - 1, ss - 1), fill=GREEN)

    # Розмір кегля підбираємо так, щоб саме намальована літера (а не
    # метрики шрифту з виносними) дала потрібну висоту.
    probe = 100
    f = pillow_font(probe)
    bx = dr.textbbox((0, 0), LETTER, font=f)
    k = (ss * fill) / (bx[3] - bx[1])
    f = pillow_font(max(1, round(probe * k)))

    bx = dr.textbbox((0, 0), LETTER, font=f)
    # Центруємо за реальними межами знака, а не за позицією курсора.
    x = (ss - (bx[2] - bx[0])) / 2 - bx[0]
    y = (ss - (bx[3] - bx[1])) / 2 - bx[1]
    dr.text((x, y), LETTER, font=f, fill=INK)
    return img.resize((side, side), Image.LANCZOS)


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    print(f"збираю в {OUT.relative_to(Path.cwd())}:" if OUT.is_relative_to(Path.cwd()) else f"збираю в {OUT}:")
    write_svg()

    ico = OUT / "favicon.ico"
    draw(48, circle=True, fill=FILL_CIRCLE).save(ico, sizes=[(16, 16), (32, 32), (48, 48)])
    print(f"  favicon.ico            {ico.stat().st_size:>6} Б  16/32/48")

    apple = OUT / "apple-touch-icon.png"
    draw(180, circle=False, fill=FILL_SQUARE).save(apple, optimize=True)
    print(f"  apple-touch-icon.png   {apple.stat().st_size:>6} Б  180×180, без круга")

    # Великий растр — тільки щоб подивитися очима. У тему він не лягає:
    # на сайті його нікому віддавати, а зайвий файл поїхав би деплоєм.
    if "--preview" in sys.argv:
        prev = Path(tempfile.gettempdir()) / "freeride-favicon-preview.png"
        draw(512, circle=True, fill=FILL_CIRCLE).save(prev, optimize=True)
        print(f"  перегляд: {prev}")


if __name__ == "__main__":
    main()
