"""Generate sql/legacy_pages_2004.php: the 2004/2005 steampowered.com content
pages served as custom pages on the 2004-2007 themes.

    python tools/archived_pages/gen_2004_pages.py

Sources (archived_steampowered/2004/):
    css_b1.html               index.php?area=css_b1   CS:Source beta 1 FAQ
    css_bots.html             index.php?area=CSS_bots CS:Source bot features
    Contact.html              index.php?area=contact
    backcatalog.html          /backcatalog/ popup (Steam client "back catalog" link)
    cybercafe_promotion.html  index.php?area=cybercafe_promotion

Only the content area is kept; the site header and footer come from the
theme layout. Images live in the CMS /images/ folder (./images/...).
"""
import os
import re

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.normpath(os.path.join(HERE, '..', '..'))
ARC = os.path.join(ROOT, 'archived_steampowered', '2004')
OUT = os.path.join(ROOT, 'sql', 'legacy_pages_2004.php')
SCOPE_2004 = '2004,2005_v1,2005_v2'
SCOPE_2006 = '2006_v1,2006_v2,2007_v1,2007_v2'

# The 2006/2007 page frame titles the page in its own header banner and has
# none of the 2004 stylesheet's content classes, so the 2006+ copies drop the
# 2004 <h1>/<h2> heading and carry those few rules scoped to the page.
STYLE_2006 = '''<style type="text/css">
.page2004 { padding:12px 24px 24px 24px; color:#D8DED3; font-family:Verdana,Tahoma,Helvetica; font-size:11px; line-height:16px; }
.page2004 a { color:#D8DED3; }
.page2004 h3 { color:#BFBA50; font-family:trebuchet ms,arial narrow,helvetica narrow,verdana,tahoma,helvetica; font-size:14px; font-weight:bold; line-height:18px; margin:0; padding:0; letter-spacing:0.1em; }
.page2004 .narrower { padding-right:20%; }
.page2004 div.boxTop { float:right; margin:0 0 0 12px; padding:4px 16px 4px 8px; width:180px; position:relative; background:black; color:#BFBA50; font-weight:bold; font-size:8pt; }
.page2004 div.box { float:right; clear:right; margin:0; padding:4px 16px 8px 8px; background:#282E22; width:180px; position:relative; font-size:8pt; }
.page2004 .css_news_header { color:#ffffff; font-family:trebuchet ms,arial narrow,helvetica narrow,verdana,tahoma,helvetica; font-size:18px; font-weight:bold; line-height:18px; margin:0; padding:0; }
</style>
'''


def for_2006(content):
    content = re.sub(r'^(?:<!--[^>]*-->\s*)?(?:<div class="narrower">\s*)?<h1[^>]*>.*?</h1>\s*<h2>.*?</h2>\s*<img src="\./images/Graphic_box\.jpg"[^>]*><br>\s*(?:<br>\s*)?',
                     lambda m: '<div class="narrower">\n' if '<div class="narrower">' in m.group(0) else '', content, count=1, flags=re.S | re.I)
    # The CS:S banner table is 800px wide; the 2006 column is 710.
    content = content.replace('<table width="800"', '<table width="100%"')
    content = re.sub(r'<style type="text/css">\.css_news_header.*?</style>\n', '', content, flags=re.S)
    return STYLE_2006 + '<div class="page2004">\n' + content + '</div>\n'


def rd(name):
    b = open(os.path.join(ARC, name), 'rb').read()
    try:
        t = b.decode('utf-8')
    except UnicodeDecodeError:
        t = b.decode('cp1252')
    return t.replace('\r\n', '\n').replace('\xa0', '&nbsp;')


def between(html, start, end):
    i = html.index(start)
    j = html.index(end, i)
    return html[i:j]


def clean(h):
    # Wayback prefixes: keep the original target.
    h = re.sub(r'https?://web\.archive\.org/web/\d+(?:[a-z]{2}_)?/', '', h)
    h = re.sub(r'(?<=["\'])/web/\d+(?:[a-z]{2}_)?/', '', h)
    h = h.replace('href="https://web.archive.org/img/', 'href="./images/')
    # Links back into the site become CMS-relative.
    h = re.sub(r'(?:https?:)?//(?:www\.)?steampowered\.com(?::80)?/(?=[?i])', '', h)
    h = re.sub(r'href="\?area=', 'href="index.php?area=', h)
    h = re.sub(r'href="index\.php\?area=css_b1#', 'href="#', h)
    # Page images: the saved-page folder or /img/ -> the shared /images/ folder.
    h = re.sub(r'(src|background)="\./[^"/]+_files/', r'\1="./images/', h)
    h = re.sub(r'url\(/img/', 'url(./images/', h)
    h = re.sub(r'<spacer[^>]*>(?:</spacer>)?', '', h)
    h = re.sub(r'\s(?:content|cntrlrow)(?:="[^"]*")?(?=[\s>])', '', h)
    return h.strip() + '\n'


pages = []

# CS:Source beta 1 FAQ
h = rd('css_b1.html')
pages.append(['css_b1', 'CS:S Beta 1 FAQ', 'Counter-Strike: Source Beta 1 FAQ',
              clean(between(h, '<!-- CS:S Beta 1 -->', '<!-- begin footer -->')
                    .replace('<div class="content" id="container">', '', 1).rsplit('</div>', 1)[0])])

# CS:Source bots (index.php?area=CSS_bots; slugs match case-insensitively)
h = rd('css_bots.html')
body = between(h, '<table width="800" border="0" cellspacing="0" cellpadding="0" background=', '<!-- begin footer -->')
body = body[:body.rindex('</table>') + len('</table>')]
style = ('<style type="text/css">.css_news_header { color:#ffffff; font-family:trebuchet ms,arial narrow,helvetica narrow,verdana,tahoma,helvetica;'
         ' font-size:18px; font-weight:bold; line-height:18px; margin:0px; padding:0px; }</style>\n')
bots = style + '<center>\n' + clean(body) + '</center>\n'
pages.append(['css_bots', 'CS:S Bots', 'Counter-Strike: Source | Bots', bots])

# Contact
h = rd('Contact.html')
c = between(h, '<!-- contact -->', '<!-- begin footer -->')
c = c.replace('<div class="content" id="container">', '', 1).rsplit('</div>', 1)[0]
c = re.sub(r'href="(?:https?://web\.archive\.org/web/\d+/)?mailto:', 'href="mailto:', c)
pages.append(['contact', 'Contact', 'Contact', clean(c)])

# Valve back catalog popup (the archived copy has its attributes mangled by escaped quotes)
pages.append(['backcatalog', 'Back Catalog', "Valve's back catalog",
              '<table width="100%" height="100%" cellspacing="0" cellpadding="10" class="content">\n<tr>\n'
              '\t<td width="100%" align="left" valign="top" style="border: solid 1px #56634d;">\n'
              + re.search(r'(\t<h1>Valve.*?</ul>)', rd('backcatalog.html'), re.S).group(1)
              + '\n\t</td>\n</tr>\n</table>\n', 'popup_backcatalog.twig'])

# April 2004 cyber cafe promotion
h = rd('cybercafe_promotion.html')
c = between(h, '<!-- cz -->', '<!-- begin footer -->')
c = c.replace('<div class="content" id="container">', '', 1).rsplit('</div>', 1)[0]
pages.append(['cybercafe_promotion', 'Cyber Cafe Promotion', 'Valve Announces April Cyber Café Promotion', clean(c)])


def php_str(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


with open(OUT, 'w', encoding='utf-8', newline='\n') as f:
    f.write('<?php\n/**\n * Archived 2004/2005 steampowered.com content pages (CS:S beta 1 FAQ, CS:S bots,\n'
            ' * Contact, back catalog popup, April 2004 cyber cafe promotion), served as custom\n'
            ' * pages on the 2004-2007 themes. The 2006/2007 rows drop the 2004 heading\n'
            ' * (the page frame shows the title) and carry the 2004 content styles scoped.\n'
            ' * Generated by tools/archived_pages/gen_2004_pages.py; loaded by sql/install_legacy_pages.php.\n'
            ' * Row: [slug, page_name, title, content, theme scope, template]\n */\nreturn [\n')

    def row(*cols):
        f.write('    [' + ', '.join(php_str(x) for x in cols) + '],\n')

    for p in pages:
        slug, name, title, content = p[:4]
        tpl = p[4] if len(p) > 4 else 'default.twig'
        if tpl != 'default.twig':  # stand-alone popup: the same on every theme
            row(slug, name, title, content, SCOPE_2004 + ',' + SCOPE_2006, tpl)
            continue
        row(slug, name, title, content, SCOPE_2004, tpl)
        # The 2006/2007 banner holds one line of title.
        short = {'cybercafe_promotion': 'April Cyber Café Promotion', 'css_b1': 'CS: Source Beta 1 FAQ'}
        row(slug, name, short.get(slug, title), for_2006(content), SCOPE_2006, tpl)
    f.write('];\n')
for p in pages:
    print(p[0], len(p[3]))
