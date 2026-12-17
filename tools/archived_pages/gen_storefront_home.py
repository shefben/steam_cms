"""Seed rows for storefront_home_items from the archived 2008-2010 store fronts.

Reads archived_steampowered/2008/index.html and 2009/index.html (v4 store,
Dec 2008 / Nov 2009) and 2010/index.html (v5, Jun 2010) and writes
sql/storefront_home_items.php: one row per product/promo slot the archived
home page showed, in page order. The CMS renders these through the
store_* Twig tags (cms/storefront_home.php) with prices and art from the
archived-store tables, so only the *selection* comes from here.

Images: the archived v/gfx/ and v/img/promo/ art was moved to images/gfx/
and images/promo/; a row keeps an image path only when that file exists.

Run from the repo root (2004_cms):  python tools/archived_pages/gen_storefront_home.py
"""
import html
import os
import re

ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
ARCH = os.path.join(ROOT, 'archived_steampowered')


def rd(p):
    with open(p, 'rb') as f:
        return f.read().decode('utf-8', errors='replace')


def local_image(src):
    """Archived image src -> path under the CMS root, or '' when we lack the file."""
    if not src or 'blank.gif' in src:
        return ''
    src = re.sub(r'^https?://[^/]+/', '', src).split('?')[0]
    for pat, rep in ((r'^v/gfx/', 'images/gfx/'), (r'^v/img/promo/', 'images/promo/'),
                     (r'^gfx/', 'images/gfx/'), (r'^img/promo/', 'images/promo/')):
        if re.match(pat, src):
            cand = re.sub(pat, rep, src)
            if os.path.isfile(os.path.join(ROOT, cand)):
                return cand
            # Same art under its un-hashed name (capsule_231x87_6fbfe40f.jpg -> capsule_231x87.jpg)
            plain = re.sub(r'_[0-9a-f]{8}(\.\w+)$', r'\1', cand)
            if os.path.isfile(os.path.join(ROOT, plain)):
                return plain
            return ''
    return ''


def target(href):
    """(appid, subid, url) for an archived store link."""
    href = html.unescape(href or '')
    m = re.search(r'/app/(\d+)', href)
    if m:
        return int(m.group(1)), None, ''
    m = re.search(r'/sub/(\d+)', href)
    if m:
        return None, int(m.group(1)), ''
    url = re.sub(r'^https?://store\.(?:steampowered|steamgames)\.com/', '', href)
    return None, None, url


def text(s):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', '', s or ''))).strip()


def section(h, start_pat, end_pat):
    m = re.search(start_pat, h, re.S)
    if not m:
        return ''
    rest = h[m.end():]
    e = re.search(end_pat, rest, re.S)
    return rest[:e.start()] if e else rest


rows = []


def add(theme, sect, ord_, appid=None, subid=None, image='', title='', content='', url='', price='', original=''):
    rows.append((theme, sect, ord_, appid, subid, image, title, content, url, price, original))


MONEY = r'(?:\$\s?[\d,]+(?:\.\d\d)?|Free(?: to Play| Demo)?)'


def prices(chunk):
    """(final, original) price text an archived slot printed; original only on a sale."""
    chunk = re.sub(r'<script.*?</script>', '', chunk or '', flags=re.S)
    orig = re.search(r'<strike>\s*(' + MONEY + r')\s*</strike>', chunk)
    orig2 = re.search(r'discount_original_price">\s*(' + MONEY + ')', chunk)
    final = re.search(r'discount_final_price">\s*(' + MONEY + ')', chunk)
    if final:
        return final.group(1), (orig2 or orig).group(1) if (orig2 or orig) else ''
    rest = chunk[orig.end():] if orig else chunk
    m = re.findall(MONEY, re.sub(r'<[^>]+>', ' ', rest))
    return (m[-1] if m else ''), (orig.group(1) if orig else '')


def links_in(block, item_pat, sect, theme):
    seen = []
    ms = list(re.finditer(item_pat, block, re.S))
    for i, m in enumerate(ms):
        appid, subid, url = target(m.group('href'))
        key = (appid, subid, url)
        if key in seen:
            continue
        seen.append(key)
        img = local_image(m.groupdict().get('img') or '')
        title = text(m.groupdict().get('title') or '')
        chunk = block[m.start():(ms[i + 1].start() if i + 1 < len(ms) else len(block))]
        final, orig = prices(chunk) if sect not in ('video', 'demo') else ('', '')
        add(theme, sect, len(seen), appid, subid, img, title, '', url, final, orig)


# --------------------------------------------------------------------------------- v4 (2008, 2009)
def v4(h, T, tabs):
    """v4 store front: Flash capsule rotation, two small capsules, tab lists, spotlight, videos, demos."""
    m = re.search(r'<a href="([^"]*)" id="promo"[^>]*>\s*<img[^>]*src="([^"]+)"', h)
    if m:
        appid, subid, url = target(m.group(1))
        add(T, 'promo', 1, appid, subid, local_image(m.group(2)), '', '', url)

    # Flash "huge" capsule: flashvars txtN / priceN / imgN / typeN / urlN
    fv = section(h, r'var flashvars = \{', r'\};')
    n = 1
    while True:
        t = re.search(r'\btxt%d: "([^"]*)"' % n, fv)
        if not t:
            break
        u = re.search(r'\burl%d: "([^"]*)"' % n, fv)
        appid, subid, url = target(u.group(1) if u else '')
        full = re.search(r'\bfullurl%d: "([^"]*)"' % n, fv)
        pr = re.search(r'\bprice%d: "([^"]*)"' % n, fv)
        dc = re.search(r'\bdiscount%d: "([^"]*)"' % n, fv)   # discountN is the sale price
        pr = pr.group(1) if pr else ''
        add(T, 'large', n, appid, subid, local_image(full.group(1) if full else ''), text(t.group(1)), '', url,
            dc.group(1) if dc else pr, pr if dc else '')
        n += 1

    links_in(section(h, r'<br clear="all"/?>\s*(?=<div class="home_area_capsule_sm">)', r'<!-- Tab Section -->'),
             r'<div class="home_area_capsule_sm">\s*<a href="(?P<href>[^"]+)">\s*<img alt="(?P<title>[^"]*)"[^>]*src="(?P<img>[^"]+)"',
             'small', T)

    for tab_id, sect in tabs:
        block = section(h, r'<div id="tab_%s_content"' % tab_id, r'<div class="tab_page_link_holder">|<div id="tab_\d_content"')
        before = len(rows)
        links_in(block, r'<div class="global_area_tabs_item_overlay">\s*<a href="(?P<href>[^"]+)">.*?'
                        r'<div class="global_area_tabs_item_img">\s*<img alt="(?:Buy )?(?P<title>[^"]*)"[^>]*src="(?P<img>[^"]+)"',
                 sect, T)
        if len(rows) == before:
            # 2008 rows are clickable divs: onclick="location.href='.../app/N/';"
            links_in(block, r"""<div class="global_area_tabs_item" onclick="location.href='(?P<href>[^']+)';">\s*"""
                            r'<div class="global_area_tabs_item_img">\s*<img alt="(?:Buy )?(?P<title>[^"]*)"[^>]*src="(?P<img>[^"]+)"',
                     sect, T)

    sp = section(h, r'<div id="home_area_spotlight">', r'<div id="home_area_browse_options">')
    m = re.search(r'<a href="([^"]+)">\s*<img alt="([^"]*)"[^>]*src="([^"]+)"', sp)
    if m:
        appid, subid, url = target(m.group(1))
        body = re.search(r'<div class="spotlight_body">(.*?)</div>', sp, re.S)
        head = re.search(r'<h3>(.*?)</h3>', sp, re.S)
        h5 = re.search(r'<h5>(.*?)</h5>', sp, re.S)
        final, orig = prices(h5.group(0) if h5 else '')
        add(T, 'spotlight', 1, appid, subid, local_image(m.group(3)), text(head.group(1) if head else m.group(2)),
            (body.group(1).strip() if body else ''), url, final, orig)

    for sect, ul in (('video', 'home_area_videos_list'), ('demo', 'home_area_demos_list')):
        links_in(section(h, r'<ul id="%s">' % ul, r'</ul>'), r'<li><a href="(?P<href>[^"]+)">(?P<title>[^<]*)</a>', sect, T)


# --------------------------------------------------------------------------------- v5 (2010, 2012)
def v5(h, T):
    """v5 store front: promo strip, main cluster, PC/Mac small capsules, tabs, videos, demos, spotlight, specials."""
    m = re.search(r'<div class="promo_area">\s*<a href="([^"]*)"><img src="([^"]+)"', h)
    if m:
        appid, subid, url = target(m.group(1))
        add(T, 'promo', 1, appid, subid, local_image(m.group(2)), '', '', url)

    lazy = dict(re.findall(r"'(img_\d+)': '([^']*)'", h))
    cl = section(h, r'id="main_cluster_scroll"[^>]*>', r'<script type="text/javascript">')
    cap_count = int((re.search(r'cCapCount: (\d+)', h) or [0, 99])[1])
    seen_caps = []
    for m in re.finditer(r'<a class="cluster_capsule" href="([^"]+)">\s*<img alt="([^"]*)" class="cluster_capsule_image" id="(img_\d+)" src="([^"]+)"(.*?)</a>', cl, re.S):
        # the scroller repeats its first capsule at the end so the loop wraps
        if m.group(3) in seen_caps or len(seen_caps) >= cap_count:
            continue
        seen_caps.append(m.group(3))
        i = len(seen_caps)
        appid, subid, url = target(m.group(1))
        img = local_image(m.group(4)) or local_image(lazy.get(m.group(3), ''))
        h1 = re.search(r'<h1>(.*?)</h1>', m.group(5), re.S)
        p = re.search(r'<p>(.*?)</p>', m.group(5), re.S)
        final, orig = prices(m.group(5).split('<div class="main_cap_desc">')[0])
        add(T, 'large', i, appid, subid, img, text(h1.group(1) if h1 else ''), (p.group(1).strip() if p else ''), url, final, orig)

    for sect, cid in (('small', 'small_cap_win'), ('small_mac', 'small_cap_mac')):
        block = section(h, r'<div id="%s"' % cid, r'<div class="block_footer">')
        links_in(block, r'<a class="small_cap" href="(?P<href>[^"]+)"[^>]*>\s*<img[^>]*src="(?P<img>[^"]+)"[^>]*>\s*<h4>(?P<title>.*?)</h4>', sect, T)

    for cid, sect in (('tab_1_content', 'tab_new'), ('tab_2_content', 'tab_top'), ('tab_3_content', 'tab_soon'), ('tab_discounts_content', 'tab_specials')):
        block = section(h, r'<div id="%s"[^>]*>' % cid, r'<div class="tab_page_link_holder">')
        links_in(block, r'<div class="tab_overlay">\s*<a href="(?P<href>[^"]+)">.*?<div class="tab_item_img">\s*<img alt="(?P<title>[^"]*)"[^>]*src="(?P<img>[^"]+)"', sect, T)

    links_in(section(h, r'id="sm_cap_videos_scroll"', r'<div class="block_footer">'),
             r'<a class="movie_cap" href="(?P<href>[^"]+)"[^>]*>.*?<img[^>]*src="(?P<img>[^"]+)".*?<h4>(?P<title>.*?)</h4>', 'video', T)
    links_in(section(h, r'id="sm_cap_demos_scroll"', r'<div class="block_footer">'),
             r'<a class="small_cap" href="(?P<href>[^"]+)"[^>]*>\s*<img[^>]*src="(?P<img>[^"]+)"[^>]*>\s*<h4>(?P<title>.*?)</h4>', 'demo', T)

    sp = section(h, r'<div class="underlined_links" id="home_area_spotlight">', r'<div class="block">')
    m = re.search(r'<a href="([^"]+)">\s*<img alt="([^"]*)"[^>]*src="([^"]+)"', sp)
    if m:
        appid, subid, url = target(m.group(1))
        body = re.search(r'<div class="spotlight_body">(.*?)</div>', sp, re.S)
        add(T, 'spotlight', 1, appid, subid, local_image(m.group(3)), text(m.group(2)), (body.group(1).strip() if body else ''), url)

    links_in(section(h, r'<div>Specials</div>', r'<a class="linkbar"'),
             r'<div class="special_tiny_cap">\s*<a href="(?P<href>[^"]+)" title="(?P<title>[^"]*)">\s*<img src="(?P<img>[^"]+)"', 'special', T)


# 2008 (Dec 2008): tabs New Releases, Top Sellers, Top Rated, Coming Soon.
v4(rd(os.path.join(ARCH, '2008', 'index.html')), '2008',
   (('1', 'tab_new'), ('2', 'tab_top'), ('3', 'tab_rated'), ('4', 'tab_soon')))
# 2009 (Nov 2009): New releases, Top Sellers, Coming Soon, Specials (ids 1, 2, 4, 5).
v4(rd(os.path.join(ARCH, '2009', 'index.html')), '2009',
   (('1', 'tab_new'), ('2', 'tab_top'), ('4', 'tab_soon'), ('5', 'tab_specials')))
# 2010 (Jun 2010). The pages saved under 2011/ and 2012/ are Aug 2012 captures
# with a different cluster markup; those themes keep era-dated automatic picks.
v5(rd(os.path.join(ARCH, '2010', 'index.html')), '2010')


# --------------------------------------------------------------------------------- write
def php(v):
    if v is None:
        return 'null'
    if isinstance(v, int):
        return str(v)
    # Store links found in promo copy point at the CMS routes.
    v = re.sub(r'https?://store\.(?:steampowered|steamgames)\.com/app/(\d+)/?', r'index.php?area=game&amp;AppId=\1', v)
    v = re.sub(r'https?://store\.(?:steampowered|steamgames)\.com/sub/(\d+)/?', r'index.php?area=package&amp;SubId=\1', v)
    return "'" + v.replace('\\', '\\\\').replace("'", "\\'") + "'"


out = ['<?php',
       '/**',
       ' * Home-page selections of the archived 2008/2009 (v4) and 2010 (v5) store fronts,',
       ' * one row per slot in page order: [theme, section, ord, appid, subid,',
       ' * image_path, title, content, url, price, original_price]. Generated by',
       ' * tools/archived_pages/gen_storefront_home.py; loaded into the',
       ' * storefront_home_items table by sql/install_storefront_home.php.',
       ' */',
       'return [']
for r in rows:
    out.append('    [' + ', '.join(php(v) for v in r) + '],')
out.append('];')
dst = os.path.join(ROOT, 'sql', 'storefront_home_items.php')
with open(dst, 'w', encoding='utf-8', newline='\n') as f:
    f.write('\n'.join(out) + '\n')

from collections import Counter
c = Counter((r[0], r[1]) for r in rows)
for k in sorted(c):
    print(k, c[k], 'with image:', sum(1 for r in rows if (r[0], r[1]) == k and r[5]))
print(len(rows), 'rows ->', dst)
