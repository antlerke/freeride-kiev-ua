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
OUT_HTML = HERE / 'compare.html'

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
RAWTAG = re.compile(r'<title[^>]*>.*?</title>|<meta\s+[^>]*?>|<link\s+[^>]*?>', re.I | re.S)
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

    # Самі теги, як вони стоять у коді: сеошник хоче бачити не наш
    # переказ, а той рядок, який віддає сервер.
    raw = []
    for tag in RAWTAG.findall(html):
        # Лапки нормалізуємо: Yoast пише подвійні, ядро WordPress —
        # одинарні, і саме через це тег robots раніше не потрапляв сюди.
        low = tag.lower().replace("'", '"')
        if (low.startswith('<title')
                or 'name="description"' in low or 'name="robots"' in low
                or 'rel="canonical"' in low or 'property="og:' in low):
            raw.append(re.sub(r'\s+', ' ', tag).strip())
    if raw:
        out['raw'] = raw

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


CSS = """
:root { color-scheme: light dark }
body { margin: 0 auto; padding: 24px 16px 64px; max-width: 1440px;
       font: 15px/1.5 -apple-system, "Segoe UI", Roboto, sans-serif }
h1 { font-size: 24px; margin: 0 0 4px }
h2 { font-size: 18px; margin: 32px 0 8px }
p.sub { margin: 0 0 20px; opacity: .7 }
table { border-collapse: collapse; width: 100%; font-size: 13px; table-layout: fixed }
col.addr { width: 15% } col.fate { width: 9% } col.new { width: 15% }
col.ttl  { width: 22% } col.desc { width: 25% } col.can { width: 14% }
th, td { border-bottom: 1px solid rgba(128,128,128,.3); padding: 7px 8px;
         text-align: left; vertical-align: top; overflow-wrap: anywhere }
th { position: sticky; top: 0; background: Canvas; font-weight: 600;
     border-bottom-width: 2px }
tr:hover td { background: rgba(105,190,40,.07) }
code, pre { font: 12px/1.45 ui-monospace, SFMono-Regular, Menlo, monospace }
pre { margin: 6px 0 2px; padding: 8px 10px; overflow-x: auto;
      background: rgba(128,128,128,.1); border-radius: 5px; white-space: pre-wrap;
      word-break: break-all }
.was { opacity: .62 }
.now { font-weight: 600 }
.same { color: #69BE28; font-weight: 600 }
.diff { color: #b45309; font-weight: 600 }
.num { display: inline-block; min-width: 2.2em; text-align: right; opacity: .55 }
.tally { display: flex; gap: 20px; flex-wrap: wrap; margin: 0 0 24px; padding: 0;
         list-style: none }
.tally li { padding: 10px 14px; border: 1px solid rgba(128,128,128,.35);
            border-radius: 7px; min-width: 104px }
.tally b { display: block; font-size: 21px }
.ok { border-color: rgba(105,190,40,.6) }
.bad { border-color: rgba(180,83,9,.6) }
details { margin: 0 }
summary { cursor: pointer; font-size: 12px; opacity: .65 }
"""


def page(rows: list) -> str:
    """Сторінка звірки: ті самі дані, але її можна відкрити на тестовій копії."""
    import html as h
    from datetime import datetime, timezone, timedelta

    kept = [r for r in rows if r['kind'] == 'kept']
    moved = [r for r in rows if r['kind'] == 'moved']
    gone = [r for r in rows if r['kind'] == 'gone']
    warn = [r for r in rows if r['flags']]
    kyiv = datetime.now(timezone(timedelta(hours=2))).strftime('%d.%m.%Y %H:%M')

    def esc(s) -> str:
        return h.escape(str(s or ''))

    def pair(was, now) -> str:
        """Було / стало. Однакове не дублюємо — пишемо «те саме»."""
        was, now = (was or '').strip(), (now or '').strip()
        if not now:
            return '<span class="was">%s</span><br><span class="diff">немає</span>' % esc(was or '—')
        if was == now:
            return '<span class="now">%s</span><br><span class="same">те саме</span>' % esc(now)
        return ('<span class="was">%s</span><br><span class="now">%s</span>'
                % (esc(was or '—'), esc(now)))

    def row(r: dict) -> str:
        old, new = r['old'], r.get('new') or {}
        same = r['kind'] == 'kept'
        slug = ('<span class="slug same">без змін</span>' if same
                else '<span class="slug">301 →</span>')
        link = '<a href="%s" target="_blank" rel="noopener">%s</a>' % (
            esc(BASE + r['new_path']), esc(r['new_path']))
        code = ''
        if new.get('raw'):
            code = ('<details><summary>теги в коді</summary><pre>%s</pre></details>'
                    % esc('\n'.join(new['raw'])))
        flags = ('<br><span class="diff">%s</span>' % esc('; '.join(r['flags']))
                 if r['flags'] else '')
        return ('<tr><td><code>%s</code><br><span class="was">%s</span></td>'
                '<td>%s</td><td><code>%s</code>%s%s</td>'
                '<td>%s</td><td>%s</td><td class="was">%s</td></tr>' % (
                    esc(r['old_path']), lang(r['old_path']), slug, link, flags, code,
                    pair(old.get('title'), new.get('title')),
                    pair(old.get('description'), new.get('description')),
                    esc(new.get('canonical'))))

    head_row = ('<colgroup><col class="addr"><col class="fate"><col class="new">'
                '<col class="ttl"><col class="desc"><col class="can"></colgroup>'
                '<tr><th>Стара адреса</th><th>Доля</th><th>Нова адреса</th>'
                '<th>Title: було / стало</th><th>Опис: було / стало</th>'
                '<th>Canonical</th></tr>')

    # Курси окремо й першими: їхні адреси — головне, що мусить
    # пережити переїзд, і шукати їх серед 57 рядків незручно.
    courses = [r for r in rows if r['kind'] != 'gone'
               and re.match(r'^(?:/en|/uk)?/motocourses/.+', r['old_path'])]

    out = ['<!DOCTYPE html>', '<html lang="uk"><head><meta charset="utf-8">',
           '<meta name="viewport" content="width=device-width, initial-scale=1">',
           # Сторінка службова: хай її не буде в пошуку, навіть якщо
           # хтось колись знесе пароль із тестової копії.
           '<meta name="robots" content="noindex, nofollow">',
           '<title>FreeRide — SEO до і після переїзду</title>',
           '<style>%s</style></head><body>' % CSS,
           '<h1>SEO до і після переїзду</h1>',
           '<p class="sub">Старий сайт: <code>%s</code>, знято <code>harvest.py</code>. '
           'Нова копія: <code>%s</code>, опитана %s. Теги взяті з живих сторінок, '
           'не з коду шаблонів.</p>' % (esc(OLD_HOST), esc(BASE), kyiv),
           '<ul class="tally">',
           '<li class="ok"><b>%d</b>лишаються<br>за своєю адресою</li>' % len(kept),
           '<li><b>%d</b>переїжджають<br>через 301</li>' % len(moved),
           '<li><b>%d</b>знято<br>з індексу (410)</li>' % len(gone),
           '<li class="%s"><b>%d</b>попереджень</li>' % ('bad' if warn else 'ok', len(warn)),
           '</ul>',
           '<h2>Посилання на курси — %d</h2>' % len(courses),
           '<p class="sub">Головне, що мусить пережити переїзд. Англійські адреси '
           'повернуто до тих, що в індексі: <code>city</code>, <code>intensive</code>, '
           '<code>basic-course</code>, <code>full-course</code>, <code>trial</code>. '
           'Ті самі рядки повторюються нижче у своїх розділах.</p>',
           '<table>%s' % head_row] + [row(r) for r in courses] + ['</table>',
           '<h2>Лишаються за своєю адресою — %d</h2>' % len(kept),
           '<p class="sub">Ті самі адреси, що в індексі сьогодні. Слаг не змінився, '
           'тож посилання, закладки й позиції в пошуку лишаються на місці.</p>',
           '<table>%s' % head_row]
    out += [row(r) for r in kept]
    out += ['</table>',
            '<h2>Переїжджають через 301 — %d</h2>' % len(moved),
            '<p class="sub">Стара адреса віддає 301 на нову. Ваги сторінки '
            'переходять за редіректом.</p>',
            '<table>%s' % head_row]
    out += [row(r) for r in moved]
    out += ['</table>',
            '<h2>Знято з індексу — %d</h2>' % len(gone),
            '<p class="sub">Новини, теги, архіви авторів і попапи JetPopup: '
            'віддають 410, щоб Google викинув їх, а не шукав далі.</p>',
            '<details><summary>показати список</summary><table>'
            '<tr><th>Адреса</th><th>Title на старому сайті</th></tr>']
    out += ['<tr><td><code>%s</code></td><td class="was">%s</td></tr>'
            % (esc(r['old_path']), esc(r['old'].get('title'))) for r in gone]
    out += ['</table></details>', '</body></html>']
    return '\n'.join(out) + '\n'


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
    OUT_HTML.write_text(page(rows), encoding='utf-8')

    print('\nлишається %d, 301 — %d, 410 — %d; з попередженнями %d'
          % (kept, moved, len(gone), len(warn)))
    print('→ %s\n→ %s\n→ %s' % (OUT_CSV, OUT_MD, OUT_HTML))
    return 0


if __name__ == '__main__':
    sys.exit(main())
