#!/usr/bin/env python3
"""Перевіряє SEO-голову нового сайту: що є, чого немає.

Ходить по власному сайтмапу Yoast і для кожної адреси показує title,
опис і картинку для соцмереж. Порожні клітинки — це те, що в пошуку
й у месенджерах виглядатиме випадково.

  python3 deploy/seo/audit.py [база]      (типово http://localhost:8080)
"""
import re, sys, urllib.request, urllib.error

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080').rstrip('/')
UA = {'User-Agent': 'Mozilla/5.0 (FreeRide-SEO-audit)'}


def get(url):
    try:
        with urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=20) as r:
            return r.getcode(), r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, ''
    except Exception:
        return 0, ''


def sitemap_urls(root):
    seen, out = set(), []
    todo = [root]
    while todo:
        u = todo.pop(0)
        if u in seen:
            continue
        seen.add(u)
        _, xml = get(u)
        locs = re.findall(r'<loc>\s*([^<\s]+)\s*</loc>', xml)
        if '<sitemapindex' in xml:
            todo += locs
        else:
            out += locs
    return out


def meta(html, key):
    m = re.search(r'<meta[^>]+(?:name|property)=["\']' + re.escape(key)
                  + r'["\'][^>]*content=["\']([^"\']*)["\']', html, re.I)
    if m:
        return m.group(1)
    m = re.search(r'<meta[^>]+content=["\']([^"\']*)["\'][^>]*(?:name|property)=["\']'
                  + re.escape(key) + r'["\']', html, re.I)
    return m.group(1) if m else ''


def main():
    urls = sitemap_urls(f'{BASE}/wp-sitemap.xml') or sitemap_urls(f'{BASE}/sitemap_index.xml')
    if not urls:
        print('Сайтмап не знайдено — Yoast вимкнений або адреса не та?')
        return 1

    bad = 0
    print(f'{len(urls)} адрес у сайтмапі\n')
    for u in sorted(urls):
        code, html = get(u)
        if code != 200:
            print(f'[{code}] {u}'); bad += 1; continue

        t  = re.search(r'<title[^>]*>(.*?)</title>', html, re.S)
        t  = re.sub(r'\s+', ' ', t.group(1)).strip() if t else ''
        d  = meta(html, 'description')
        oi = meta(html, 'og:image')
        rb = meta(html, 'robots')

        flaws = []
        if not t:               flaws.append('немає title')
        elif len(t) > 65:       flaws.append(f'title {len(t)} симв.')
        if not d:               flaws.append('НЕМАЄ ОПИСУ')
        elif not 70 <= len(d) <= 165: flaws.append(f'опис {len(d)} симв.')
        if not oi:              flaws.append('НЕМАЄ КАРТИНКИ')
        if 'noindex' in rb:     flaws.append('noindex')

        path = u[len(BASE):] or '/'
        print(f'{path}')
        print(f'   T {t or "—"}')
        print(f'   D {d or "—"}')
        print(f'   I {(oi.rsplit("/", 1)[-1] if oi else "—")}')
        if flaws:
            bad += 1
            print(f'   ⚠ {", ".join(flaws)}')
        print()

    print(f'\nз зауваженнями: {bad} із {len(urls)}')
    return 0


if __name__ == '__main__':
    sys.exit(main())
