"""Generate sql/legacy_pages_tourney.php: the Limited Game Tournament License
pages, served as custom pages on every theme.

    py -3 tools/archived_pages/gen_tourney_pages.py

Text and form come from the 2006 site (archived_steampowered/2006/v2/):
    tourney_limited.html          index.php?area=tourney_limited
    tourney_calendar.html         index.php?area=tourney_calendar
    tourney_limited_signup.html   index.php?area=tourney_limited_signup
                                  (2006_v2 and later)
The signup page of 2004 - 2006_v1 is archived_steampowered/2005/v2/tourney_limited_signup.html.

The pages are rendered by tourney_*.php (cms/tournament_pages.php), which
treats the content as a Twig template and fills in the live parts:
    {{ calendar|raw }}      the month calendars (tourney_limited)
    {{ events|raw }}        the event list of the next five months (tourney_calendar)
    {{ form_message|raw }}  signup result / errors; {% for y in years %} year options

Rows per page:
    2004 theme     2004 frame: heading, calendars in the floating .box side bar
    2002-2005      heading + the 2006 body (calendars across the top)
    default ('')   the 2006 body; the 2006+ page frame shows the title
"""
import os
import re

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.normpath(os.path.join(HERE, '..', '..'))
ARC = os.path.join(ROOT, 'archived_steampowered', '2006', 'v2')
OUT = os.path.join(ROOT, 'sql', 'legacy_pages_tourney.php')
SCOPE_CLASSIC = '2002_v1,2002_v2,2003_v1,2003_v2,2005_v1,2005_v2'
SCOPE_2004 = '2004'
SCOPE_ALL_CLASSIC = SCOPE_CLASSIC + ',' + SCOPE_2004


def rd(name):
    t = open(os.path.join(ARC, name), encoding='utf-8').read()
    return t.replace('\r\n', '\n').replace('\xa0', '&nbsp;')


def body(html):
    i = html.index('<!-- Left Collumn Content -->')
    j = html.index('<!-- End Left Collumn Content -->', i)
    return html[i:j]


def clean(h):
    # Links back into the site become CMS-relative.
    h = re.sub(r'href="(?:https?://(?:www\.)?steampowered\.com)?/?(?:v/)?(?:index\.php)?\?area=', 'href="index.php?area=', h)
    h = h.replace('href="http://www.valvesoftware.com/privacy.htm"', 'href="index.php?area=policy"')
    h = re.sub(r'(src|background)="img/', r'\1="./images/', h)
    h = re.sub(r'\s%selected_[^%]*%=""', '', h)
    h = re.sub(r'\n{3,}', '\n\n', h)
    return h.strip() + '\n'


# The 2002-2005 stylesheets size table cells larger than paragraphs; keep the page's tables at text size.
CLASSIC_STYLE = '<style type="text/css">.tourney td, .tourney p { font-size: 11px; line-height: 16px; }</style>\n'


def classic_frame(content, h1, h2):
    return CLASSIC_STYLE + content.replace('<div class="content" id="container">\n',
                                           '<div class="content tourney" id="container">\n' + heading(h1, h2), 1)


def heading(h1, h2):
    return ('<h1>' + h1 + '</h1>\n<h2>' + h2 + '</h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br>\n')


pages = []  # [slug, page_name, title, content, scope, template]

# ---- tourney_limited -------------------------------------------------------
b = body(rd('tourney_limited.html'))
c = b[b.index('<div class="content" id="container">'):]
c = c[:c.rindex('</div><br/>')] + '</div>\n'
c = re.sub(r'<div align="center"><table align="center" bgcolor="#282E22".*?</table></div>',
           '{{ calendar|raw }}', c, count=1, flags=re.S)
c = c.replace('<!-- The calendar below displays all of the Valve licensed tournaments occurring in the next 90 days.  (Tournament organizers may opt out of having their events displayed on this calendar.)<br><br> -->\n', '')
c = clean(c)
assert '{{ calendar|raw }}' in c
pages.append(['tourney_limited', 'Tournaments', 'Limited Game Tournament Licenses', c, '', 'default.twig'])
classic = classic_frame(c, 'LIMITED GAME TOURNAMENT LICENSES', 'BRING <em>STEAM GAMES</em> TO YOUR TOURNAMENT OR LAN PARTY!')
# The 2002-2005 .box is a narrow floating side box; across the top the calendars need a plain block.
pages.append(['tourney_limited', 'Tournaments', 'Limited Game Tournament Licenses',
              classic.replace('<div class="box">', '<div style="margin: 8px 0 12px 0;">', 1), SCOPE_CLASSIC, 'default.twig'])
# 2004: the calendar box floats as a side bar beside the text (2004 site layout).
side = re.sub(r'<div class="box">\n(.*?)\{\{ calendar\|raw \}\}\n(.*?)</div>\n',
              lambda m: '<div class="box">\n<div class="boxTop2">Valve Tournament Calendar</div>\n'
                        '{{ calendar|raw }}\n' + m.group(2) + '</div>\n<p>' + m.group(1).strip()[3:-4] + '</p>\n',
              classic, count=1, flags=re.S)
assert side != classic
pages.append(['tourney_limited', 'Tournaments', 'Limited Game Tournament Licenses', side, SCOPE_2004, 'default.twig'])

# ---- tourney_calendar ------------------------------------------------------
b = body(rd('tourney_calendar.html'))
style = re.search(r'<style>.*?</style>', b, re.S).group(0)
script = ('<script type="text/javascript">\nfunction toggle(bWhich) {\n'
          '\tvar table = document.getElementById(\'table_\'+bWhich);\n'
          '\ttable.style.display = (table.style.display == \'none\') ? \'block\' : \'none\';\n}\n</script>\n')
c = b[b.index('<div class="content" id="container">'):]
c = c[:c.index('<p><table cellpadding="0" cellspacing="0">')]
c = c.replace('in the next 90 days.', 'in the next five months.')
c = style + '\n' + script + clean(c) + '{{ events|raw }}\n</div>\n</div>\n'
pages.append(['tourney_calendar', 'Tournament Calendar', 'Tournament Calendar', c, '', 'default.twig'])
pages.append(['tourney_calendar', 'Tournament Calendar', 'Tournament Calendar',
              classic_frame(c, 'TOURNAMENT CALENDAR', 'VALVE LICENSED <em>TOURNAMENTS AND EVENTS</em>'),
              SCOPE_ALL_CLASSIC, 'default.twig'])

# ---- tourney_limited_signup ------------------------------------------------
def signup_form(b):
    """The archived page body with a working form. Keeps the page's own banner."""
    c = b[b.index('<div class="content" id="container">') + len('<div class="content" id="container">'):]
    c = c[:c.rindex('</div>', 0, c.rindex('<br'))]   # closes .content; the <br> after it belongs to the frame
    c = re.sub(r'https?://web\.archive\.org/web/\d+(?:[a-z]+_)?/', '', c)
    c = re.sub(r'background="[^"]*header_710_hl03\.jpg"', 'background="./images/headers/header_710_hl03.jpg"', c)
    c = re.sub(r'<script[^>]*>\s*<!--\s*check_online_only\(\);\s*//-->\s*</script>\s*', '', c)
    c, n = re.subn(r'<form action="[^"]*" method="post" name="signup">',
                   '{{ form_message|raw }}\n<form action="index.php?area=tourney_limited_signup" method="post" name="signup">', c)
    assert n == 1
    c = re.sub(r' selected(?:="[^"]*")?(?=[ >])', '', c)
    # Year lists: the current year and the next two (filled in by the page).
    c = re.sub(r'(<select name="tTour(?:Start|End)Year"[^>]*>)\s*(?:<option[^>]*>[^<]*</option>\s*)+',
               r'\1\n{% for y in years %}<option value="{{ y }}">{{ y }}</option>{% endfor %}\n', c)
    c = c.replace('</form>', '</form>\n<script type="text/javascript">check_online_only();</script>', 1)
    # check_online_only() hid/showed rows with display:block, which breaks table rows.
    c = c.replace("row.style.display = 'block';", "row.style.display = '';")
    c = clean(c)
    assert c.count('{% for y in years %}') == 2 and 'web.archive' not in c and '%selected' not in c, c[:300]
    return c


SIGNUP = ['tourney_limited_signup', 'Tournament Signup', 'Tournament License Signup']
late = signup_form(body(rd('tourney_limited_signup.html')))
early = signup_form(body(rd(os.path.join('..', '..', '2005', 'v2', 'tourney_limited_signup.html'))))
box = '<div class="content" id="container">\n%s</div>\n'
pages.append(SIGNUP + [box % late, '', 'default.twig'])
# 2002 - 2003 keep their own page heading instead of the storefront banner.
plain = re.sub(r'<table[^>]*width="710".*?</table>\s*', '', late, count=1, flags=re.S)
assert plain != late
pages.append(SIGNUP + [classic_frame(box % plain, 'LIMITED GAME TOURNAMENT', 'LICENSE AGREEMENT <em>AND SIGNUP FORM</em>'),
                       '2002_v1,2002_v2,2003_v1,2003_v2', 'default.twig'])
# The 2004 and 2005 frames already supply the .content box.
pages.append(SIGNUP + [CLASSIC_STYLE + '<div class="tourney">\n' + early + '</div>\n', '2004,2005_v1,2005_v2', 'default.twig'])
pages.append(SIGNUP + [box % early, '2006_v1', 'default.twig'])


def php_str(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


with open(OUT, 'w', encoding='utf-8', newline='\n') as f:
    f.write('<?php\n/**\n * Limited Game Tournament License pages (2006 steampowered.com text and form):\n'
            ' * tourney_limited, tourney_calendar, tourney_limited_signup. Rendered by\n'
            ' * tourney_*.php, which fill in the calendars, event list and form state.\n'
            ' * Generated by tools/archived_pages/gen_tourney_pages.py; loaded by sql/install_legacy_pages.php.\n'
            ' * Row: [slug, page_name, title, content, theme scope (\'\' = every other theme), template]\n */\nreturn [\n')
    for p in pages:
        f.write('    [' + ', '.join(php_str(x) for x in p) + '],\n')
    f.write('];\n')
for p in pages:
    print(p[0], repr(p[4]), len(p[3]))
