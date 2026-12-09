# -*- coding: utf-8 -*-
"""Друкована версія звірки: compare.csv → PDF посторінково.

    python3 deploy/seo/pdf.py

Звірку перед цим треба перезняти (`compare.py`) — тут лише верстка.
Сеошник читає це не в браузері, а в листі й роздруківці, тому формат
інший, ніж у compare.html: не широка таблиця, а картка на кожну
адресу, де старий і новий тег стоять один під одним.

PDF друкує headless Chrome: інших конверторів на машині немає, а він
єдиний поруч, хто вміє і @page, і кирилицю без зайвих шрифтів.
"""
import csv, io, os, re, html, subprocess, datetime, shutil

HERE = os.path.dirname(os.path.abspath(__file__))
CSV  = os.path.join(HERE, 'compare.csv')
HTML = os.path.join(HERE, 'compare-print.html')
PDF  = os.path.join(HERE, 'FreeRide-SEO-tegy-po-storinkah.pdf')

# Нову копію опитують на тестовому домені, і в canonical стоїть саме
# він. У звіті підставляємо бойовий: інакше кожен рядок виглядає як
# помилка, хоча відрізняється лише хост. Шлях не чіпаємо — він і є
# те, що перевіряють.
LIVE_HOST = 'https://freeride.kiev.ua'
HOST_RE   = re.compile(r'^https?://[^/]+')

esc = lambda s: html.escape(s or '')


def host(u):
    return HOST_RE.sub(LIVE_HOST, u) if u else ''


CSS = '''
@page { size: A4; margin: 16mm 14mm 14mm; }
@page :first { margin-top: 24mm; }
* { box-sizing: border-box; }
body { margin: 0; font: 9.5pt/1.5 -apple-system, "Helvetica Neue", Arial, sans-serif;
       color: #24262b; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
h1 { font-size: 23pt; line-height: 1.15; margin: 0 0 4mm; letter-spacing: -.02em; }
h2 { font-size: 13pt; margin: 0 0 1mm; letter-spacing: -.01em;
     padding-bottom: 2mm; border-bottom: 2px solid #69BE28; break-after: avoid; }
h2 small { float: right; font-weight: 400; font-size: 9pt; color: #707276; padding-top: 3pt; }
.sub { color: #55585e; margin: 0 0 5mm; font-size: 9pt; max-width: 155mm; }
section { break-before: page; }
section.first { break-before: auto; }
code { font: 8.5pt/1.4 ui-monospace, "SF Mono", Menlo, monospace; }

/* титул */
.cover { margin-bottom: 10mm; }
.cover .lede { font-size: 11pt; color: #3a3d43; max-width: 150mm; }
.tally { display: flex; gap: 4mm; list-style: none; padding: 0; margin: 7mm 0; }
.tally li { flex: 1; border: 1px solid #dcdcd6; border-radius: 3mm; padding: 4mm 3mm;
            background: #F7F7F4; }
.tally b { display: block; font-size: 19pt; line-height: 1; margin-bottom: 1.5mm; }
/* Зелений тут означає «перевірено й добре», а не «багато»: фарбувати
   ним 101 зняту адресу — це хвалитися тим, що просто є фактом. */
.tally li.ok b { color: #4e8d1d; }
.tally li.warn b { color: #b4231b; }
.tally span { font-size: 8pt; color: #55585e; }
.legend { border: 1px solid #dcdcd6; border-radius: 3mm; padding: 5mm; background: #fff; }
.legend dt { font-weight: 700; margin-top: 3mm; }
.legend dt:first-child { margin-top: 0; }
.legend dd { margin: .5mm 0 0; color: #55585e; }

/* картка адреси */
.pg { break-inside: avoid; border-top: 1px solid #e4e4de; padding: 3.5mm 0 1mm; }
.pg:first-of-type { border-top: 0; }
.pg-h { display: flex; align-items: baseline; gap: 2.5mm; margin-bottom: 2mm; }
.pg-h .u { font: 700 9.5pt/1.3 ui-monospace, "SF Mono", Menlo, monospace;
           word-break: break-all; }
.pg-h .to { color: #707276; font: 8.5pt/1.3 ui-monospace, "SF Mono", Menlo, monospace;
            word-break: break-all; }
.tag { flex: none; font-size: 7pt; font-weight: 700; letter-spacing: .04em;
       text-transform: uppercase; padding: 1mm 2mm; border-radius: 1.5mm;
       background: #ecece6; color: #55585e; }
.tag.keep { background: #e4f3d7; color: #3f7417; }
.tag.move { background: #fdf0d8; color: #8a6412; }
.lang { flex: none; font-size: 7.5pt; color: #8a8d93; text-transform: uppercase; }

table.kv { width: 100%; border-collapse: collapse; table-layout: fixed; }
.kv th { width: 21mm; text-align: left; vertical-align: top; font-size: 7.5pt;
         font-weight: 700; color: #8a8d93; text-transform: uppercase;
         letter-spacing: .03em; padding: 1mm 2mm 1mm 0; }
.kv td { vertical-align: top; padding: 1mm 0; width: 50%; }
.kv td.was { padding-right: 4mm; color: #55585e; border-right: 1px solid #ebebe5; }
.kv td.now { padding-left: 4mm; }
.kv tr.can td { font: 8pt/1.4 ui-monospace, "SF Mono", Menlo, monospace;
                word-break: break-all; color: #707276; }
.hdr th, .hdr td { border-bottom: 1px solid #ebebe5; padding-bottom: 1mm; }
.hdr td { font-size: 7.5pt; font-weight: 700; color: #8a8d93;
          text-transform: uppercase; letter-spacing: .03em; }
.none { color: #a8abb0; font-style: italic; }
.same { color: #4e8d1d; }
.long { color: #b4231b; font-weight: 700; }
.warn { margin: 1.5mm 0 0; font-size: 8pt; color: #b4231b; }

/* 410 */
table.gone { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
.gone th { text-align: left; font-size: 7.5pt; text-transform: uppercase;
           letter-spacing: .03em; color: #8a8d93; border-bottom: 1px solid #dcdcd6;
           padding-bottom: 1.5mm; }
.gone td { border-bottom: 1px solid #f0f0ea; padding: 1.3mm 3mm 1.3mm 0;
           vertical-align: top; }
.gone td.u { font: 8pt/1.4 ui-monospace, "SF Mono", Menlo, monospace;
             word-break: break-all; width: 62mm; }
'''

TITLE_MAX, DESC_MAX = 60, 160


def cell(v, other, kind):
    """Клітинка тега. Порожнє, збіг і перебір довжини видно одразу."""
    if not v:
        return '<span class="none">немає</span>'
    mark = ''
    if kind == 'title' and len(v) > TITLE_MAX:
        mark = ' <span class="long">%d</span>' % len(v)
    if kind == 'desc' and len(v) > DESC_MAX:
        mark = ' <span class="long">%d</span>' % len(v)
    if other and v == other:
        return '<span class="same">те саме</span>'
    return esc(v) + mark


def card(r):
    kind = r['що буде']
    tag  = {'лишається': ('keep', 'лишається'),
            '301':       ('move', '301'),
            }.get(kind, ('', kind))
    head = ['<article class="pg"><div class="pg-h">',
            '<span class="tag %s">%s</span>' % tag,
            '<span class="u">%s</span>' % esc(r['стара адреса']),
            '<span class="lang">%s</span>' % esc(r['мова'])]
    if r['нова адреса'] and r['нова адреса'] != r['стара адреса']:
        head.append('<span class="to">→ %s</span>' % esc(r['нова адреса']))
    head.append('</div>')

    rows = [('<tr class="hdr"><th></th><td class="was">Старий сайт</td>'
             '<td class="now">Новий сайт</td></tr>'),
            '<tr><th>Title</th><td class="was">%s</td><td class="now">%s</td></tr>'
            % (cell(r['старий title'], None, 'title'),
               cell(r['новий title'], r['старий title'], 'title')),
            '<tr><th>Опис</th><td class="was">%s</td><td class="now">%s</td></tr>'
            % (cell(r['старий опис'], None, 'desc'),
               cell(r['новий опис'], r['старий опис'], 'desc')),
            '<tr><th>H1</th><td class="was"><span class="none">не знімали</span></td>'
            '<td class="now">%s</td></tr>'
            % (esc(r['новий H1']) or '<span class="none">немає</span>'),
            '<tr class="can"><th>Canonical</th><td class="was">%s</td>'
            '<td class="now">%s</td></tr>'
            % (esc(r['старий canonical']) or '<span class="none">немає</span>',
               esc(host(r['новий canonical'])) or '<span class="none">немає</span>')]
    out = head + ['<table class="kv">'] + rows + ['</table>']
    if r['увага']:
        out.append('<p class="warn">⚠ %s</p>' % esc(r['увага']))
    out.append('</article>')
    return ''.join(out)


def main():
    rows = list(csv.DictReader(io.open(CSV, encoding='utf-8')))
    kept  = [r for r in rows if r['що буде'] == 'лишається']
    moved = [r for r in rows if r['що буде'] == '301']
    gone  = [r for r in rows if r['що буде'] == '410']
    warn  = [r for r in rows if r['увага']]
    courses = [r for r in rows if r['що буде'] != '410'
               and re.match(r'^(?:/en|/uk)?/motocourses/.+', r['стара адреса'])]
    today = datetime.date.today().strftime('%d.%m.%Y')

    out = ['<!DOCTYPE html><html lang="uk"><head><meta charset="utf-8">',
           '<title>FreeRide — теги й описи посторінково</title>',
           '<style>%s</style></head><body>' % CSS,

           '<section class="first"><div class="cover">',
           '<h1>Теги й описи посторінково:<br>старий сайт і новий</h1>',
           '<p class="lede">Усі %d адреси старого сайту, що були в індексі. '
           'Для кожної — що показував старий сайт і що показує новий. '
           'Теги зняті з живих сторінок, не з коду шаблонів: старий сайт '
           '01.12.2026, новий — %s.</p>' % (len(rows), today),
           '<ul class="tally">',
           '<li><b>%d</b><span>лишаються за своєю адресою</span></li>' % len(kept),
           '<li><b>%d</b><span>переїжджають через 301</span></li>' % len(moved),
           '<li><b>%d</b><span>знято з індексу (410)</span></li>' % len(gone),
           '<li class="%s"><b>%d</b><span>попереджень</span></li>'
           % ('warn' if warn else 'ok', len(warn)),
           '</ul>',
           '<dl class="legend">',
           '<dt>«те саме»</dt><dd>новий тег слово в слово збігається зі старим.</dd>',
           '<dt>«немає»</dt><dd>тега на тій сторінці не було (або немає зараз).</dd>',
           '<dt>Число червоним</dt><dd>довжина тега більша за те, що Google '
           'показує у видачі: %d символів для title, %d для опису. '
           'Обрізання — не помилка, але хвіст рядка людина не побачить.</dd>'
           % (TITLE_MAX, DESC_MAX),
           '<dt>Canonical нового сайту</dt><dd>новий сайт опитано на тестовій копії, '
           'тож у відповіді стоїть її домен. У звіті підставлено бойовий '
           '<code>freeride.kiev.ua</code> — шлях не змінювали, він і є те, що '
           'перевіряється.</dd>',
           '</dl></div>',

           '<h2>Посилання на курси <small>%d</small></h2>' % len(courses),
           '<p class="sub">Головне, що мусить пережити переїзд: ці адреси лишаються '
           'такими, як в індексі сьогодні. Ті самі рядки повторюються нижче '
           'у своїх розділах.</p>'] + [card(r) for r in courses] + ['</section>',

           '<section><h2>Лишаються за своєю адресою <small>%d</small></h2>' % len(kept),
           '<p class="sub">Адреса не змінилася — ні слаг, ні мовний префікс. '
           'Google нічого переіндексовувати не доведеться.</p>'
           ] + [card(r) for r in kept] + ['</section>',

           '<section><h2>Переїжджають через 301 <small>%d</small></h2>' % len(moved),
           '<p class="sub">Стара адреса віддає 301 на нову. Вага посилань '
           'переходить, стара адреса з часом зникає з індексу.</p>'
           ] + [card(r) for r in moved] + ['</section>',

           '<section><h2>Знято з індексу <small>%d</small></h2>' % len(gone),
           '<p class="sub">Сторінки, яким на новому сайті відповідника немає: '
           'службові архіви WordPress, сторінки авторів, теги, а також курси, '
           'яких школа більше не проводить. Віддають 410 — це прямо каже Google '
           'викинути адресу, а не шукати її далі.</p>',
           '<table class="gone"><tr><th>Адреса</th><th>Title старого сайту</th></tr>'
           ] + ['<tr><td class="u">%s</td><td>%s</td></tr>'
                % (esc(r['стара адреса']),
                   esc(r['старий title']) or '<span class="none">немає</span>')
                for r in gone] + ['</table></section>',
           '</body></html>']

    io.open(HTML, 'w', encoding='utf-8').write('\n'.join(out))
    print('→ %s' % HTML)

    chrome = ('/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'
              if os.path.exists('/Applications/Google Chrome.app') else shutil.which('chromium'))
    if not chrome:
        raise SystemExit('Немає Chrome — PDF зібрати нічим.')
    subprocess.run([chrome, '--headless', '--disable-gpu', '--no-pdf-header-footer',
                    '--print-to-pdf=' + PDF, '--virtual-time-budget=4000',
                    'file://' + HTML], check=True,
                   stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    print('→ %s (%.1f МБ)' % (PDF, os.path.getsize(PDF) / 1048576))


if __name__ == '__main__':
    main()
