"""Build DB custom pages + shared layouts for the archived stand-alone mini-sites.

Output:
  themes/_shared/layouts/minisite_<site>.twig   (common <head>, body wrapper)
  images/minisites/<site>/...                   (images, css, js, downloads)
  minisite_pages.json                           rows [slug, page_name, title, content, theme, template]
  minisite_paths.json                           {historic path key: "index.php?area=<slug>"}
"""
import os, re, json, shutil

R = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..').replace(os.sep, '/') + '/'
A = R + 'archived_steampowered/'

# site key, archive dir, historic folder, theme scope, page ext served, {file: slug suffix}
SITES = [
    ('steamtour', 'steamtour/steamtour', 'steamtour', '2007_v2,2008,2009,2010,2011', 'php'),
    ('steamworks2008', '2008/steamworks', 'steamworks', '2007_v2,2008', 'php'),
    ('steamworks2009', '2009/steamworks/steamworks', 'steamworks', '2009', 'php'),
    ('steamworks2010', '2010/steamworks/steamworks', 'steamworks', '2010,2011', 'php'),
    ('activateati', '2008/activateATI/activateATI', 'activateATI', '2007_v2,2008,2009,2010,2011', 'html'),
    ('activateati_dl', '2008/activateATI/activateATI/dl', 'activateATI/dl', '2007_v2,2008,2009,2010,2011', 'html'),
    ('tf2heavy', '2008/tf2/heavy', 'tf2/heavy', '2008,2009,2010,2011', 'htm'),
    ('tf2goldrush', '2008/tf2/goldrush', 'tf2/goldrush', '2008,2009,2010,2011', 'htm'),
    ('tf2pyro', '2008/tf2/pyro', 'tf2/pyro', '2008,2009,2010,2011', 'htm'),
]
# The steamworks versions share one asset folder per version but one set of slugs.
SLUG_BASE = {'activateati_dl': 'activateati_dl', 'steamworks2008': 'steamworks', 'steamworks2009': 'steamworks', 'steamworks2010': 'steamworks'}
SKIP_DIRS = {'opera saved files', 'New folder', 'SandvichVideo', 'public'}
SKIP_FILES = {'.downloaded.txt', 'urls to grab.txt'}


def rd(p):
    b = open(p, 'rb').read()
    if b.startswith(b'\xef\xbb\xbf'):
        b = b[3:]
    try:
        return b.decode('utf-8')
    except UnicodeDecodeError:
        return b.decode('cp1252', errors='replace')


class _M:
    """Minimal match stand-in: group(0)=whole, 1=attr, 2=quote, 3=url."""
    def __init__(self, whole, a, q, u):
        self._g = (whole, a, q, u)

    def group(self, i):
        return self._g[i]


def wayback_strip(h):
    h = re.sub(r'https?://web\.archive\.org/web/\d+(?:[a-z]{2}_)?/', '', h)
    h = re.sub(r'(?<!["\w])/web/\d+(?:[a-z]{2}_)?/', '', h)
    h = re.sub(r'https?://archive\.today/o/\w+/', 'http://', h)
    return h


pages, paths = [], {}
for site, src, folder, scope, ext in SITES:
    S = A + src
    assets = 'images/minisites/' + site + '/'
    os.makedirs(R + assets, exist_ok=True)
    htmls = []
    for root, dirs, files in os.walk(S):
        in_files = '_files' in root.replace(os.sep, '/').split('/')[-1]
        dirs[:] = [d for d in dirs if d not in SKIP_DIRS]
        rel = os.path.relpath(root, S).replace(os.sep, '/')
        rel = '' if rel == '.' else rel + '/'
        for f in files:
            if f in SKIP_FILES:
                continue
            if f.lower().endswith(('.html', '.htm')):
                if rel == '':
                    htmls.append(f)
                continue
            if in_files and not f.lower().endswith(('.gif', '.jpg', '.jpeg', '.png')):
                continue                                # Wayback scripts / toolbar css
            os.makedirs(R + assets + rel, exist_ok=True)
            shutil.copy2(root + '/' + f, R + assets + rel + f)
    local = set(os.listdir(S))
    # Files a later version of the site links but only an earlier copy kept
    # (the Steamworks brochures were all saved in the 2008 folder).
    SHARED_FILES = {}
    for _site, _src, _folder, *_ in SITES:
        if _folder == folder and _src != src:
            for _f in os.listdir(A + _src):
                if _f not in local and os.path.isfile(A + _src + '/' + _f) and not _f.lower().endswith(('.html', '.htm')) and _f not in SKIP_FILES:
                    SHARED_FILES[_f] = A + _src + '/' + _f
    for _f, _p in SHARED_FILES.items():
        shutil.copy2(_p, R + 'images/minisites/' + site + '/' + _f)

    def asset_url(u, absolute):
        """Archive-relative asset path -> CMS URL."""
        return ('/' if absolute else '') + assets + u

    def fix_refs(h):
        h = wayback_strip(h)

        def attr(m):
            a, q, u = m.group(1), m.group(2), m.group(3)
            if u == '' or re.match(r'(?i)([a-z][a-z0-9+.-]*:|#|/)', u):
                # absolute links back into steampowered.com stay on this CMS
                u2 = re.sub(r'(?i)^https?://(?:www\.|store\.|storefront\.)?steampowered\.com(?::80)?/', '', u)
                if u2 != u:
                    return f'{a}={q}{u2}{q}'
                return m.group(0)
            if u.startswith('./'):
                u = u[2:]
            first = u.split('/')[0].split('?')[0].split('#')[0]
            if u.startswith(folder + '/'):
                rest = u[len(folder) + 1:]
                rfirst = rest.split('/')[0].split('?')[0].split('#')[0]
                if rfirst in local and not rfirst.lower().endswith(('.html', '.htm', '.php')):
                    return f'{a}={q}{asset_url(rest, True)}{q}'   # download / image under the site folder
                shared = {k.lower(): k for k in SHARED_FILES}
                if rfirst.lower() in shared:
                    return f'{a}={q}{asset_url(shared[rfirst.lower()], True)}{q}'
                return m.group(0)                       # historic page link, served by the CMS
            if first.lower().endswith(('.html', '.htm', '.php')) and (first in local or first.rsplit('.', 1)[0] + '.html' in local):
                return f'{a}={q}{folder}/{u}{q}'        # sibling page
            if first in local:
                return f'{a}={q}{asset_url(u, True)}{q}'
            return m.group(0)                           # site-root link (index.php?area=...)
        # quote-aware: file names such as You'll_Feel_A_Little_Prick.png
        h = re.sub(r'''\b(href|src|background|action|value)=(?:(")([^"]*)"|(')([^']*)')''',
                   lambda m: attr(_M(m.group(0), m.group(1), m.group(2) or m.group(4),
                                     m.group(3) if m.group(2) else m.group(5))), h)
        h = re.sub(r'''url\((["']?)(?!https?:|/|data:)([^)"']+)\1\)''',
                   lambda m: f"url({m.group(1)}{asset_url(m.group(2), True)}{m.group(1)})" if m.group(2).split('/')[0] in local else m.group(0), h)
        # image paths inside script strings (MM_swapImage('...','','images/x.gif',1))
        h = re.sub(r"""(['"])((?:images|img)/[^'"]+\.(?:gif|jpe?g|png))\1""",
                   lambda m: f"{m.group(1)}{asset_url(m.group(2), False)}{m.group(1)}", h)
        return h

    def head_parts(h):
        hm = re.search(r'(?is)<head[^>]*>(.*?)</head>', h)
        head = hm.group(1) if hm else ''
        title = re.search(r'(?is)<title>(.*?)</title>', head)
        title = re.sub(r'\s+', ' ', title.group(1)).strip() if title else folder
        blocks = re.findall(r'(?is)<!--\[if.*?<!\[endif\]-->|<script\b.*?</script>|<style\b.*?</style>|<link\b[^>]*>|<meta\b[^>]*>', head)
        blocks = [b for b in blocks if not re.search(r'(?i)http-equiv|charset|canonical|archive\.org|wombat|athena|ruffle|bundle-playback|banner-styles|iconochive', b)]
        return title, blocks

    def body_parts(h):
        if not re.search(r'(?is)<body', h) and 'END WAYBACK TOOLBAR INSERT -->' in h:
            h = '<body>' + h.split('END WAYBACK TOOLBAR INSERT -->', 1)[1]
            h = re.sub(r'(?is)<style id="cosmetic.*?</style>', '', h)
        bm = re.search(r'(?is)<body([^>]*)>(.*)</body>', h) or re.search(r'(?is)<body([^>]*)>(.*)', h)
        attrs, inner = (bm.group(1), bm.group(2)) if bm else ('', h)
        inner = re.sub(r'(?is)<!-- BEGIN WAYBACK TOOLBAR INSERT -->.*?<!-- END WAYBACK TOOLBAR INSERT -->', '', inner)
        if 'END WAYBACK TOOLBAR INSERT -->' in inner:
            inner = inner.split('END WAYBACK TOOLBAR INSERT -->', 1)[1]
        inner = re.sub(r'(?is)<style id="cosmetic.*?</style>', '', inner)
        return attrs, inner

    idx_name = 'index.html' if 'index.html' in htmls else sorted(htmls)[0]
    idx = fix_refs(rd(S + '/' + idx_name))
    _, common = head_parts(idx)
    battrs, _ = body_parts(idx)
    onload = re.search(r'''(?is)\sonload=(["'])(.*?)\1''', battrs)
    battrs_static = re.sub(r'''(?is)\sonload=(["']).*?\1''', '', battrs)

    tpl = ('<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">\n'
           '{#\n  Stand-alone "' + folder + '" site (archived_steampowered/' + src + ').\n'
           '  Each archived page is a custom page rendered in this frame: the\n'
           '  common <head> of the site lives here, the page body (and any\n'
           '  page-specific scripts/styles) in the custom page content. Assets are\n'
           '  in images/minisites/' + site + '/. Loaded for any theme via themes/_shared.\n#}\n'
           '<html>\n<head>\n<meta http-equiv="Content-Type" content="text/html; charset=utf-8">\n'
           '<title>{{ page_title }}</title>\n' + '\n'.join(common) + '\n</head>\n'
           '<body' + battrs_static + '>\n{{ content|raw }}\n</body>\n</html>\n')
    os.makedirs(R + 'themes/_shared/layouts', exist_ok=True)
    open(R + 'themes/_shared/layouts/minisite_' + site + '.twig', 'w', encoding='utf-8').write(tpl)

    base_slug = SLUG_BASE.get(site, site)
    for f in sorted(htmls):
        h = fix_refs(rd(S + '/' + f))
        title, blocks = head_parts(h)
        extra = [b for b in blocks if b not in common]
        attrs, inner = body_parts(h)
        ol = re.search(r'''(?is)\sonload=(["'])(.*?)\1''', attrs)
        pre = '\n'.join(extra)
        if ol:
            pre += '\n<script type="text/javascript">window.onload = function () { ' + ol.group(2).strip().rstrip(';') + '; };</script>'
        stem = f.rsplit('.', 1)[0]
        slug = base_slug + ('' if stem == 'index' else '_' + re.sub(r'[^A-Za-z0-9]+', '_', stem).lower())
        pages.append([slug, title, title, (pre + '\n' + inner).strip(), scope, 'minisite_' + site + '.twig'])
        target = 'index.php?area=' + slug
        keys = []
        if stem == 'index':
            keys += [folder, folder + '/', folder + '/index.' + ext, folder + '/index.html', folder + '/index.htm', folder + '/index.php']
        keys += [folder + '/' + stem + '.' + e for e in ('php', 'htm', 'html')]
        for k in keys:
            paths[k.lower()] = target

json.dump(pages, open('minisite_pages.json', 'w', encoding='utf-8'), ensure_ascii=False)
json.dump(paths, open('minisite_paths.json', 'w', encoding='utf-8'), indent=0, sort_keys=True)
for p in pages:
    print(p[0], p[4], len(p[3]))
print(len(pages), 'pages', len(paths), 'paths')
