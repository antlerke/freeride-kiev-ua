#!/usr/bin/env python3
"""Старий сайт проти нового: що буде в пошуку після переїзду.

Зводить докупи три джерела:

  * deploy/seo/old-site.json     — SEO-голова старого сайту (harvest.py);
  * deploy/redirects/redirects.csv — куди веде кожна стара адреса;
  * живий новий сайт             — SEO-голова нової сторінки.

Для кожної старої адреси показує, що Google бачить сьогодні і що
побачить після переїзду. Нічого не змінює.

  python3 deploy/seo/compare.py [база]      (типово http://localhost:8080)

Базова авторизація тестової копії — через оточення:

  FR_SEO_USER=… FR_SEO_PASS=… python3 deploy/seo/compare.py https://…

Пише compare.csv (для сеошника в таблиці) і compare.md (для читання).
"""
import csv
import io
import json
import os
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

HERE = Path(__file__).resolve().parent
OLD = HERE / 'old-site.json'
CSV = HERE.parent / 'redirects' / 'redirects.csv'
OUT_CSV = HERE / 'compare.csv'
OUT_MD = HERE / 'compare.md'

OLD_HOST = 'https://freeride.kiev.ua'
BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080').rstrip('/')
UA = 'Mozilla/5.0 (compatible; FreeRide-SEO-migration/1.0)'

# Межі, за якими Google обрізає сніпет. Не правила, а орієнтир:
# важливіше, щоб у перші 60 символів влізло головне слово.
TITLE_MAX = 60
DESC_MIN = 70
DESC_MAX = 160

TITLE = re.compile(r'<title[^>]*>(.*?)</title>', re.I | re.S)
META = re.compile(
    r'<meta\s+[^>]*?(?:name|property)\s*=\s*["\']([^"\']+)["\'][^>]*?'
    r'content\s*=\s*["\']([^"\']*)["\']', re.I | re.S)
META_REV = re.compile(
    r'<meta\s+[^>]*?content\s*=\s*["\']([^"\']*)["\'][^>]*?'
    r'(?:name|property)\s*=\s*["\']([^"\']+)["\']', re.I | re.S)
LINK = re.compile(r'<link\s+[^>]*>', re.I)
ATTR = re.compile(r'([a-zA-Z:-]+)\s*=\s*["\']([^"\']*)["\']')
H1 = re.compile(r'<h1[^>]*>(.*?)</h1>', re.I | re.S)
TAGS = re.compile(r'<[^>]+>')

WANT = {'description', 'robots', 'og:title', 'og:description', 'og:image',
        'og:locale', 'og:url', 'twitter:title', 'twitter:description'}


def opener() -> None:
    """Тестова копія за basic-auth: пароль беремо з оточення, не з аргументів."""
    user, password = os.environ.get('FR_SEO_USER'), os.environ.get('FR_SEO_PASS')
    if not user or not password:
        return
    mgr = urllib.request.HTTPPasswordMgrWithDefaultRealm()
    mgr.add_password(None, BASE, user, password)
    urllib.request.install_opener(
        urllib.request.build_opener(urllib.request.HTTPBasicAuthHandler(mgr)))


def text(raw: str) -> str:
    return re.sub(r'\s+', ' ', TAGS.sub(' ', raw)).strip()


def head(url: str) -> dict:
    """SEO-голова сторінки. Той самий розбір, що в harvest.py, плюс H1."""
    req = urllib.request.Request(url, headers={'User-Agent': UA})
    try:
        with urllib.request.urlopen(req, timeout=25) as r:
            code, raw, final = r.getcode(), r.read(400_000), r.geturl()
    except urllib.error.HTTPError as e:
        return {'status': e.code}
    except Exception as e:
        return {'status': 0, 'error': str(e)[:120]}

    html = raw.decode('utf-8', 'replace')
    out = {'status': code}
    if final.rstrip('/') != url.rstrip('/'):
        out['redirected_to'] = final

    m = H1.search(html)
    if m:
        out['h1'] = text(m.group(1))

    cut = html.lower().find('</head>')
    if cut > 0:
        html = html[:cut]

    m = TITLE.search(html)
    if m:
        out['title'] = re.sub(r'\s+', ' ', m.group(1)).strip()

    metas = {}
    for key, val in META.findall(html):
        metas.setdefault(key.lower(), val.strip())
    for val, key in META_REV.findall(html):
        metas.setdefault(key.lower(), val.strip())
    for key in sorted(k for k in metas if k in WANT):
        out[key] = metas[key]

    for tag in LINK.findall(html):
        a = {k.lower(): v for k, v in ATTR.findall(tag)}
        if a.get('rel', '').lower() == 'canonical' and a.get('href'):
            out['canonical'] = a['href']

    return out


def lang(path: str) -> str:
    """Мова старої адреси. У старого сайту корінь російський."""
    if path.startswith('/en/'):
        return 'en'
    if path.startswith('/uk/'):
        return 'uk'
    return 'ru'


def new_lang(path: str) -> str:
    return 'en' if path.startswith('/en/') else 'uk'


def plan() -> list:
    """Стара адреса → що з нею буде. Порядок як в інвентарі."""
    moves, gone = {}, set()
    with io.open(CSV, encoding='utf-8') as f:
        for row in csv.DictReader(f):
            if row['code'] == '301':
                moves[row['source']] = row['target']
            else:
                gone.add(row['source'])

    old = json.loads(OLD.read_text(encoding='utf-8'))
    rows = []
    for url, seo in old.items():
        path = urllib.parse.urlparse(url).path
        if path in gone:
            kind, target = 'gone', ''
        elif path in moves:
            kind, target = 'moved', moves[path]
        else:
            kind, target = 'kept', path
        rows.append({'old_url': url, 'old_path': path, 'old': seo,
                     'kind': kind, 'new_path': target})
    return rows


def flags(row: dict) -> list:
    """Те, через що сторінка в пошуку виглядатиме гірше, ніж сьогодні."""
    old, new = row['old'], row.get('new') or {}
    out = []

    if row['kind'] == 'gone':
        return out
    if not row['new_path']:
        return ['немає нової адреси']

    status = new.get('status')
    if status != 200:
        return ['нова адреса віддає %s' % (status or 'нічого')]

    anchor = row['new_path'].split('#')[0]
    if '#' not in row['new_path'] and new.get('redirected_to'):
        out.append('нова адреса сама редіректить')

    if not new.get('title'):
        out.append('немає title')
    if not new.get('description'):
        out.append('немає опису')
    elif not (DESC_MIN <= len(new['description']) <= DESC_MAX):
        out.append('опис %d символів' % len(new['description']))
    if new.get('title') and len(new['title']) > TITLE_MAX:
        out.append('title %d символів' % len(new['title']))

    if 'noindex' in (new.get('robots') or ''):
        if 'noindex' not in (old.get('robots') or ''):
            out.append('noindex там, де був index')
    # Хост у canonical на тестовій копії свій, тож порівнюємо шлях:
    # важливо, щоб сторінка не вказувала на іншу сторінку.
    if not new.get('canonical'):
        out.append('немає canonical')
    else:
        got = urllib.parse.urlparse(new['canonical']).path or '/'
        if got.rstrip('/') != anchor.rstrip('/'):
            out.append('canonical веде на %s' % got)
    if old.get('og:image') and not new.get('og:image'):
        out.append('була картинка для соцмереж, нема')
    if not new.get('og:description'):
        out.append('немає og:description')

    return out


def main() -> int:
    opener()
    rows = plan()

    # Нову голову питаємо раз на адресу: кілька старих сторінок
    # часто ведуть на ту саму нову.
    cache = {}
    todo = sorted({r['new_path'].split('#')[0] for r in rows if r['new_path']})
    for i, path in enumerate(todo, 1):
        cache[path] = head(BASE + path)
        print('%3d/%d  %3s  %s' % (i, len(todo), cache[path].get('status') or '—', path),
              flush=True)
        time.sleep(0.05)
    for r in rows:
        if r['new_path']:
            r['new'] = cache[r['new_path'].split('#')[0]]
        r['flags'] = flags(r)

    with io.open(OUT_CSV, 'w', encoding='utf-8', newline='') as f:
        w = csv.writer(f)
        w.writerow(['стара адреса', 'мова', 'що буде', 'нова адреса',
                    'старий title', 'новий title',
                    'старий опис', 'новий опис',
                    'старий canonical', 'новий canonical', 'новий H1', 'увага'])
        for r in rows:
            old, new = r['old'], r.get('new') or {}
            w.writerow([r['old_path'], lang(r['old_path']),
                        {'kept': 'лишається', 'moved': '301', 'gone': '410'}[r['kind']],
                        r['new_path'],
                        old.get('title', ''), new.get('title', ''),
                        old.get('description', ''), new.get('description', ''),
                        old.get('canonical', ''), new.get('canonical', ''),
                        new.get('h1', ''), '; '.join(r['flags'])])

    # Markdown: лише те, що лишається й переїжджає — 410 окремим рядком.
    md = ['# SEO до і після переїзду', '',
          'Старий сайт: %s (знято harvest.py). Новий: %s.' % (OLD_HOST, BASE), '',
          '| Стара адреса | Мова | → | Нова | Title було / стало | Опис було / стало |',
          '|---|---|---|---|---|---|']
    for r in rows:
        if r['kind'] == 'gone':
            continue
        old, new = r['old'], r.get('new') or {}
        md.append('| `%s` | %s | %s | `%s` | %s<br>**%s** | %s<br>**%s** |' % (
            r['old_path'], lang(r['old_path']),
            '301' if r['kind'] == 'moved' else '=', r['new_path'],
            old.get('title', '—'), new.get('title', '—'),
            old.get('description') or '—', new.get('description') or '—'))

    warn = [r for r in rows if r['flags']]
    md += ['', '## Увага', '']
    md += ['* `%s` → `%s`: %s' % (r['old_path'], r['new_path'], '; '.join(r['flags']))
           for r in warn] or ['Нічого.']
    gone = [r for r in rows if r['kind'] == 'gone']
    md += ['', '## Знято з індексу (410): %d адрес' % len(gone), '']
    md += ['* `%s` — %s' % (r['old_path'], r['old'].get('title', '')) for r in gone]
    OUT_MD.write_text('\n'.join(md) + '\n', encoding='utf-8')

    kept = sum(1 for r in rows if r['kind'] == 'kept')
    moved = sum(1 for r in rows if r['kind'] == 'moved')
    print('\nлишається %d, 301 — %d, 410 — %d; з попередженнями %d'
          % (kept, moved, len(gone), len(warn)))
    print('→ %s\n→ %s' % (OUT_CSV, OUT_MD))
    return 0


if __name__ == '__main__':
    sys.exit(main())
