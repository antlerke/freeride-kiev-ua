#!/usr/bin/env python3
"""Забирає SEO-голову зі старого сайту.

Старий сайт — єдине джерело заголовків, описів і картинок, які вже
проіндексовані. Перед запуском нового їх треба перенести один в один,
інакше кожна сторінка в пошуку перепишеться з нуля.

Пише deploy/seo/old-site.json: по адресі — title, description, canonical,
og:*, twitter:*, robots, hreflang. Нічого не змінює.
"""
import json, re, sys, time, urllib.parse, urllib.request, urllib.error
from pathlib import Path

HERE = Path(__file__).resolve().parent
INV  = HERE.parent / 'redirects' / '_inventory.txt'
OUT  = HERE / 'old-site.json'
UA   = 'Mozilla/5.0 (compatible; FreeRide-SEO-migration/1.0)'

# Теги, які нас цікавлять: name= і property= однаково.
META = re.compile(
    r'<meta\s+[^>]*?(?:name|property)\s*=\s*["\']([^"\']+)["\'][^>]*?'
    r'content\s*=\s*["\']([^"\']*)["\']', re.I | re.S)
META_REV = re.compile(
    r'<meta\s+[^>]*?content\s*=\s*["\']([^"\']*)["\'][^>]*?'
    r'(?:name|property)\s*=\s*["\']([^"\']+)["\']', re.I | re.S)
TITLE = re.compile(r'<title[^>]*>(.*?)</title>', re.I | re.S)
LINK  = re.compile(r'<link\s+[^>]*>', re.I)
ATTR  = re.compile(r'([a-zA-Z:-]+)\s*=\s*["\']([^"\']*)["\']')

WANT = {'description', 'robots', 'keywords',
        'og:title', 'og:description', 'og:image', 'og:image:width',
        'og:image:height', 'og:type', 'og:url', 'og:site_name', 'og:locale',
        'twitter:card', 'twitter:title', 'twitter:description', 'twitter:image',
        'google-site-verification', 'yandex-verification', 'p:domain_verify'}


def head(url: str) -> dict:
    req = urllib.request.Request(url, headers={'User-Agent': UA})
    try:
        with urllib.request.urlopen(req, timeout=25) as r:
            code = r.getcode()
            raw = r.read(400_000)
            final = r.geturl()
    except urllib.error.HTTPError as e:
        return {'status': e.code}
    except Exception as e:                      # мережа, таймаут, TLS
        return {'status': 0, 'error': str(e)[:120]}

    html = raw.decode('utf-8', 'replace')
    cut = html.lower().find('</head>')
    if cut > 0:
        html = html[:cut]

    out = {'status': code}
    if final.rstrip('/') != url.rstrip('/'):
        out['redirected_to'] = final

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

    links, hreflang = {}, {}
    for tag in LINK.findall(html):
        a = {k.lower(): v for k, v in ATTR.findall(tag)}
        rel = a.get('rel', '').lower()
        if rel == 'canonical' and a.get('href'):
            links['canonical'] = a['href']
        elif rel == 'alternate' and a.get('hreflang'):
            hreflang[a['hreflang']] = a.get('href', '')
    out.update(links)
    if hreflang:
        out['hreflang'] = hreflang

    # Схема: Yoast кладе один великий @graph — зберігаємо типи, не весь блоб.
    types = sorted(set(re.findall(r'"@type"\s*:\s*"([A-Za-z]+)"', html)))
    if types:
        out['schema_types'] = types
    return out


def main() -> int:
    urls = [u.strip() for u in INV.read_text().splitlines() if u.strip()]
    if len(sys.argv) > 1 and sys.argv[1] == '--keep':      # лише те, що лишається
        keep = {r.split(',')[0] for r in
                (HERE.parent / 'redirects' / 'redirects.csv').read_text().splitlines()}
        urls = [u for u in urls if urllib.parse.urlparse(u).path not in keep]

    data = {}
    for i, u in enumerate(urls, 1):
        data[u] = head(u)
        st = data[u].get('status')
        print(f'{i:3}/{len(urls)}  {st or "—":>3}  {u}', flush=True)
        time.sleep(0.4)                                    # не мучимо чужий хостинг

    OUT.write_text(json.dumps(data, ensure_ascii=False, indent=1) + '\n')
    ok = sum(1 for v in data.values() if v.get('status') == 200)
    print(f'\n{ok} зі {len(data)} віддали 200 → {OUT}')
    return 0


if __name__ == '__main__':
    sys.exit(main())
