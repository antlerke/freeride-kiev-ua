"""Збирає широкий кадр для смуги-шапки інструктора.

Смуга має пропорції близько 3.7:1, а завіса (.hero-veil) глушить ліві
62% ширини — там стоять імʼя й посада. Тож людина має бути праворуч.
Жодне з вихідних фото так не скадроване, тому:

  • кадр притискаємо до правого краю полотна (праворуч від людини
    домальовувати нічого не можна — та частина добре видна);
  • зайве праворуч від обличчя зрізаємо, щоб воно стало на потрібну
    частку ширини;
  • усю порожнечу ліворуч заливаємо розтягнутим і розмитим крайнім
    стовпчиком самого фото. Під непрозорою завісою заливки не видно.

Масштаб беремо найбільший із трьох: щоб голова була потрібного розміру
і щоб кадр накрив полотно по висоті зверху й знизу (інакше вгорі або
внизу зяяла б порожнеча, а вона якраз у чистій частині).
"""
from PIL import Image, ImageFilter

W_OUT, H_OUT = 1984, 640      # 3.1:1 — вужче за смугу, щоб на широких
FACE_X = 0.86                 # екранах різало по висоті, а не по боках
HEAD_FRAC = 0.42              # яку частку висоти смуги займає голова


def build(path, fx, fy, head_h, out=None, face_x=FACE_X, head_frac=HEAD_FRAC):
    W, H = out or (W_OUT, H_OUT)
    src = Image.open(path).convert('RGB')
    w, h = src.size

    # Масштаб: або щоб голова була потрібного розміру, або щоб кадр
    # просто накрив полотно по висоті — що більше.
    # Понад 1.7 не розтягуємо: у Руслана обличчя маленьке, і ще більший
    # зум дав би кашу замість рис.
    k = min(max(head_frac * H / head_h, H / h), max(1.7, H / h))
    # Висоту обличчя у смузі беремо бажану, але тільки в межах, де під
    # кадром не зяє порожнеча ні вгорі, ні внизу.
    lo = max(0.0, 1 - k * (h - fy) / H)
    hi = min(1.0, k * fy / H)
    face_y = min(max(0.44, lo), hi)

    # Зрізаємо все, що праворуч від обличчя далі, ніж треба.
    keep = min(w, round(fx + (1 - face_x) * W / k))
    im = src.crop((0, 0, keep, h))
    im = im.resize((max(1, round(keep * k)), max(1, round(h * k))), Image.LANCZOS)

    ox = W - im.width                     # притиснуто вправо
    oy = round(face_y * H - fy * k)

    # Підкладка: той самий кадр, розмитий до невпізнанності, плюс
    # розтягнутий крайній стовпчик ліворуч від нього.
    base = src.resize((W, H), Image.LANCZOS).filter(ImageFilter.GaussianBlur(56))
    soft = im.filter(ImageFilter.GaussianBlur(26))
    if ox > 0:
        col = soft.crop((0, 0, 2, soft.height)).resize((ox + 12, soft.height), Image.NEAREST)
        base.paste(col.filter(ImageFilter.GaussianBlur(40)), (0, oy))
    base.paste(soft, (ox, oy))

    # Різке фото накладаємо з розтяжкою: ліворуч воно плавно переходить
    # у власне розмиття, тож стику не видно — просто кадр розмивається
    # у бік тексту. Рубати по прямій не можна: шов припадає на місце,
    # де завіса вже прозора.
    ramp = min(im.width, round(W * 0.22))
    mask = Image.new('L', (W, H), 255)
    px = mask.load()
    for x in range(min(W, ox + ramp)):
        v = 0 if x <= ox else round(255 * (x - ox) / ramp)
        for y in range(H):
            px[x, y] = v
    canvas = base.copy()
    sharp = base.copy()
    sharp.paste(im, (ox, oy))
    return Image.composite(sharp, canvas, mask)


def main():
    import json
    import os

    here = os.path.dirname(os.path.abspath(__file__))
    real = os.path.join(os.path.dirname(here), 'real')
    spec = json.load(open(os.path.join(here, 'spec.json'), encoding='utf-8'))
    for slug, d in spec.items():
        if slug.startswith('_'):
            continue
        out = os.path.join(real, 'hero-%s.jpg' % slug)
        img = build(os.path.join(real, d['src']), d['x'], d['y'], d['head'])
        img.save(out, quality=86, optimize=True, progressive=True)
        print('%-12s %s ← %s' % (slug, img.size, d['src']))


if __name__ == '__main__':
    main()
