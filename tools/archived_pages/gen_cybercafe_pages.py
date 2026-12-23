#!/usr/bin/env python3
"""
Writes sql/legacy_pages_cybercafes.php: the cyber cafe page (index.php?area=cybercafes)
and its Features and Benefits page (area=cybercafe_program), each as ONE page whose
sections are shown by site date ({{ date_specific_content_start('from','to') }}).

cybercafes, from the archived captures:
  until 2004-07-05   2004/cybercafes_before_july_6th.html
  from  2004-07-06   2004/cybercafes_july_6th.html                    news: new games and services
  from  2004-11-29   2005/v1/cybercafes.html                          news: Valve wins
  from  2005-06-10   2005/v1/cybercafes_with_calendar.html            support + tournament calendar
  from  2005-11-26   2005/v1/cybercafes_after_november_25th_2005.html new products + time tracker

Run from the webroot: py -3 tools/archived_pages/gen_cybercafe_pages.py
"""
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
ARCH = os.path.join(ROOT, 'archived_steampowered')


def load(rel):
    with open(os.path.join(ARCH, rel), 'rb') as f:
        t = f.read().decode('cp1252').replace('\r', '')
    t = t[re.search(r'<div class="content" id="container">\s*', t).end():t.index('<!-- begin footer -->')]
    t = re.sub(r'<!--.*?-->', '', t, flags=re.S)                                   # commented-out parts
    t = re.sub(r'https?://web\.archive\.org/web/\d+[a-z_]*/', '', t)
    t = re.sub(r'src="\./[^"/]+_files/', 'src="./images/', t)
    t = re.sub(r'(href="|popUp\(\')https?://(?:www\.)?steampowered\.com/(?:index\.php)?\?', r'\1index.php?', t)
    t = re.sub(r'href="https?://cafesupport\.[^"]*"', 'href="/cafesupport/"', t)
    t = re.sub(r'<table align="center" cellspacing="0" cellpadding="0">.*?</table>', '{{ tournament_calendar() }}', t, flags=re.S)
    return re.sub(r'\n{3,}', '\n\n', t)


def cut(text, start, end):
    """text from `start` up to `end`; both must occur exactly once."""
    for mark in (start, end):
        assert text.count(mark) == 1, (mark, text.count(mark))
    part = text[text.index(start):text.index(end)]
    assert part, start
    return part.rstrip() + '\n\n'


def dated(text, start='', end=''):
    return "{{ date_specific_content_start('%s','%s') }}\n%s\n{{ date_specific_content_end() }}\n" % (start, end, text.rstrip())


def h3(title):
    return '<h3 style="text-transform:uppercase;">%s</h3>' % title


early = load('2004/cybercafes_before_july_6th.html')
july = load('2004/cybercafes_july_6th.html')
wins = load('2005/v1/cybercafes.html')
cal = load('2005/v1/cybercafes_with_calendar.html')
last = load('2005/v1/cybercafes_after_november_25th_2005.html')

BOX = '<div class="box">'
INTRO = 'If you run a cybercafe'
PROGRAM = h3('The Official Valve Cyber Café Program')
SUPPORT = h3('Valve Cyber Café Support')
DIRECTORY = h3('Valve Cyber Café Directory')
NEWS = h3('For Immediate Release')
TOURNEY = h3('Valve Tournament Webpage &amp; Calendar')
PRODUCTS = h3('New Product Releases:')
VTT = [m for m in re.findall(r'<h3[^>]*>[^<]*</h3>', last) if 'VTT' in m][0]


def tail(text, start):
    assert text.count(start) == 1
    return re.sub(r'(\s*<br>)*\s*</div>\s*$', '', text[text.index(start):]) + '<br>\n'


def norm(s):
    return re.sub(r'\s+', ' ', s).strip()


# The parts the captures have in common really are the same in every one of them.
head = cut(early, '<h1>', BOX)
program = cut(july, PROGRAM, DIRECTORY)
directory = cut(july, DIRECTORY, NEWS)
for other in (july, wins, cal, last):
    assert norm(cut(other, '<h1>', BOX)) == norm(head)
assert norm(cut(wins, PROGRAM, '<script>')) == norm(program)
assert norm(cut(cal, PROGRAM, '<script>')) == norm(program)
assert norm(cut(last, PROGRAM, PRODUCTS)) == norm(program)
assert norm(re.sub(r'(<br>\s*)+$', '', early[early.index(PROGRAM):].replace('</div>', '').strip())) == norm(re.sub(r'(<br>\s*)+$', '', program.strip()))
assert norm(cut(wins, DIRECTORY, NEWS)) == norm(cut(cal, DIRECTORY, TOURNEY)) == norm(cut(last, DIRECTORY, TOURNEY)) == norm(directory)
support = cut(cal, '<script>', DIRECTORY)
assert norm(cut(last, '<script>', DIRECTORY)) == norm(support)
assert norm(cut(cal, BOX, INTRO)) == norm(cut(last, BOX, INTRO))
assert norm(cut(cal, INTRO, PROGRAM)) == norm(cut(last, INTRO, PROGRAM))
assert norm(tail(cal, TOURNEY)) == norm(tail(last, TOURNEY))
assert norm(cut(early, INTRO, PROGRAM)) == norm(cut(july, INTRO, PROGRAM))

cybercafes = ''.join([
    head,
    dated(cut(early, BOX, INTRO), '', '2004-07-05'),
    dated(cut(july, BOX, INTRO), '2004-07-06', '2004-11-28'),
    dated(cut(wins, BOX, INTRO), '2004-11-29', '2005-06-09'),
    dated(cut(cal, BOX, INTRO), '2005-06-10'),
    dated(cut(early, INTRO, PROGRAM), '', '2004-11-28'),
    dated(cut(wins, INTRO, PROGRAM), '2004-11-29', '2005-06-09'),
    dated(cut(cal, INTRO, PROGRAM), '2005-06-10'),
    program,
    dated(cut(last, PRODUCTS, '<script>'), '2005-11-26'),
    dated(support, '2005-06-10'),
    dated(directory, '2004-07-06'),
    dated(tail(july, NEWS), '2004-07-06', '2004-11-28'),
    dated(tail(wins, NEWS), '2004-11-29', '2005-06-09'),
    dated(tail(cal, TOURNEY), '2005-06-10'),
    '<br>\n',
])
assert VTT in cybercafes

with open(os.path.join(ROOT, 'tools', 'archived_pages', 'cybercafe_program.html'), encoding='utf-8') as f:
    cafe_program = f.read()


def php(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


out = """<?php
/**
 * Cyber cafe page (area=cybercafes) and its Features and Benefits page
 * (area=cybercafe_program). Sections change with the site date, see
 * cms_site_date() in cms/theme_config.php.
 * Generated by tools/archived_pages/gen_cybercafe_pages.py; loaded by sql/install_legacy_pages.php.
 * Row: [slug, page_name, title, content, theme scope ('' = every other theme), template]
 */
return [
    ['cybercafes', null, 'Cyber Cafés', %s, '2003_v2,2004,2005_v1,2005_v2', 'default.twig'],
    ['cybercafe_program', null, 'Cyber Café Program', %s, '', 'default.twig'],
];
""" % (php(cybercafes), php(cafe_program))
with open(os.path.join(ROOT, 'sql', 'legacy_pages_cybercafes.php'), 'w', encoding='utf-8', newline='\n') as f:
    f.write(out)
print('written', len(cybercafes), len(cafe_program))
