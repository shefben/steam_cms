"""Valve's official Steam Hardware Survey data (July 2008 - March 2009) for the CMS.

Two archived captures of the v4 survey (store.steampowered.com/hwsurvey):
  archived_steampowered/2008/hwsurvey/                      November 2008
  archived_steampowered/status_pages/2009_survey_stats/     March 2009
each an overview (every category, every item's share and its change since the
previous survey) and four detail pages (video cards, DirectX 10 & Windows,
processors, physical CPUs) with five months of history per item. Detail
columns name their months ("Oct Nov Dec Jan [Mar]" - Valve skipped some), so
each column is dated by walking back from the page's survey month.

Writes sql/hwsurvey_official.php, loaded by sql/install_hwsurvey.php when the
installer's "Use official survey stats" option is ticked:
  'months'  => ['2008-07-01', ...]
  'entries' => [[month, category slug, label, percentage, vendor icon], ...]

Precedence per value: a page's own survey month > a detail-page history column
> the previous month derived from the overview (share minus change).
The video card vendor and processor maker pies are the archived chart images'
figures (hws_graph_videocard.gif / hws_graph_processormfg.gif).

Run from the repo root (2004_cms):  python tools/archived_pages/gen_hwsurvey_official.py
"""
import html
import os
import re

ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
ARCH = os.path.join(ROOT, 'archived_steampowered')
CAPTURES = [
    (os.path.join(ARCH, '2008', 'hwsurvey'),
     'index.html', ['videocard/index.html', 'directx/index.html', 'processormfg/index.html', 'cpus/index.html']),
    (os.path.join(ARCH, 'status_pages', '2009_survey_stats'),
     'Steam Hardware Survey.html', ['videocard_stats.html', 'directx10_and_windows_stats.html',
                                    'processor_usage_stats.html', 'physical_cpu_stats.html']),
]
MONTH_NAMES = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

# overview / detail section title -> category slug (must match sql/install_hwsurvey.php)
SLUGS = {
    'Windows Version': 'os',
    'System RAM': 'ram',
    'Processor Vendor': 'cpu_vendor',
    'Intel CPU Speeds': 'cpu_speed_intel',
    'AMD CPU Speeds': 'cpu_speed_amd',
    'Physical CPUs': 'physical_cpus',
    'DirectX 10 Systems (Vista with DirectX 10 GPU)': 'dx10_systems',
    'DirectX 10 GPUs': 'dx10_gpus',
    'DirectX 9 Shader Model 2b and 3.0 GPUs': 'dx9_sm3_gpus',
    'DirectX 9 Shader Model 2.0 GPUs': 'dx9_sm2_gpus',
    'MSAA Support Level': 'msaa',
    'NVIDIA Drivers': 'drivers_nvidia',
    'ATI Drivers': 'drivers_ati',
    'Video Card Driver Name': 'driver_name',
    'Video Card Description': 'video_card',
    'Multi-GPU Systems': 'multi_gpu',
    'VRAM': 'vram',
    'Primary Display Resolution': 'resolution',
    'Multi-Monitor Desktop Resolution': 'multimon_resolution',
    '4:3 Displays Physical Size': 'display_size_4x3',
    '16:9 Displays Physical Size': 'display_size_16x9',
    'Audio Devices': 'audio',
    'Microphones': 'microphone',
    'Language': 'language',
    'Drive Type': 'drive_type',
    'Free Hard Drive Space': 'hd_free',
    'Total Hard Drive Space': 'hd_total',
    'Network Speed': 'net_speed',
    'Other Settings': 'other_settings',
    'Overall distribution of cards': 'gpu_class',
    'All Video Cards': 'video_card',
}


def rd(p):
    with open(p, 'rb') as f:
        return f.read().decode('utf-8', errors='replace')


def clean(s):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', '', s))).strip()


def vendor(s):
    m = re.search(r'hws_(nvidia|ati|intel|s3)\.gif', s)
    return m.group(1) if m else None


def survey_month(h):
    m = re.search(r'<h1>Steam Hardware Survey: (\w+) (\d{4})', h)
    return int(m.group(2)), MONTH_NAMES.index(m.group(1)[:3]) + 1


def iso(y, m):
    return '%04d-%02d-01' % (y, m)


def back(y, m):
    return (y - 1, 12) if m == 1 else (y, m - 1)


data = {}      # (month, slug, label) -> (priority, pct, vendor)
published = [] # months with a full overview page
order = {}     # (slug, label) -> first position seen


def put(month, slug, label, value, vend, prio):
    key = (month, slug, label)
    if value is None or (key in data and data[key][0] >= prio):
        return
    data[key] = (prio, round(value, 2), vend)
    order.setdefault((slug, label), len(order))


for base, overview, details in CAPTURES:
    h = rd(os.path.join(base, overview))
    y, mo = survey_month(h)
    now_m, prev_m = iso(y, mo), iso(*back(y, mo))
    published.append(now_m)
    for m in re.finditer(r'<div class="stats_row" id="(cat\d+)_stats_row".*?<div class="stats_arrow">.*?</div>\s*(.*?)</div>', h, re.S):
        slug = SLUGS[clean(m.group(2))]
        block = h[m.end():].split('<div class="stats_row"')[0]
        for it in re.finditer(r'stats_col_mid_details">(.*?)</div>\s*<div class="stats_col_right row_details">(.*?)</div>', block, re.S):
            label = clean(it.group(1))
            chg = re.search(r'\(([+-]?[\d.]+)%\)', it.group(2))
            now = re.search(r'([\d.]+)%', re.sub(r'\(.*?\)', '', it.group(2)))
            if not now:
                continue
            put(now_m, slug, label, float(now.group(1)), vendor(it.group(1)), 3)
            if chg:
                put(prev_m, slug, label, float(now.group(1)) - float(chg.group(1)), vendor(it.group(1)), 1)

    for page in details:
        h = rd(os.path.join(base, page))
        py, pm = survey_month(h)
        sections = list(re.finditer(r'substats_col_left col_header">(.*?)</div>', h))
        for i, s in enumerate(sections):
            slug = SLUGS.get(clean(s.group(1)))
            if not slug:
                continue
            end = sections[i + 1].start() if i + 1 < len(sections) else len(h)
            block = h[s.end():end]
            # column months, oldest first; date them walking back from the survey month
            names = re.findall(r'substats_col_month(?:_last_pct)?">(?:<strong>)?(\w{3})', block[:600])
            dates, cy, cm = [], py, pm
            for name in reversed(names):
                while MONTH_NAMES[cm - 1] != name:
                    cy, cm = back(cy, cm)
                dates.insert(0, iso(cy, cm))
                cy, cm = back(cy, cm)
            for row in re.finditer(r'<div class="substats_col_left">(.*?)</div>(.*?)(?=<div class="substats_col_left|$)', block, re.S):
                label = clean(row.group(1))
                vals = re.findall(r'substats_col_month(?:_last_pct)?">(?:<strong>)?\s*([\d.]+)%', row.group(2))
                for month, v in zip(dates[len(dates) - len(vals):], vals):
                    put(month, slug, label, float(v), vendor(row.group(1)), 3 if month == iso(py, pm) else 2)

# The pie charts the archive kept (identical in both captures).
for month in ('2008-11-01', '2009-03-01'):
    for label, v in (('NVIDIA', 65.38), ('ATI', 27.26), ('Intel', 4.91), ('Other', 2.45)):
        put(month, 'gpu_vendor', label, v, label.lower() if label != 'Other' else None, 3)
    for label, v in (('Intel', 66.48), ('AMD', 33.51)):
        put(month, 'cpu_maker', label, v, None, 3)


def php(v):
    if v is None:
        return 'null'
    if isinstance(v, float):
        return '%.2f' % v
    return "'" + str(v).replace('\\', '\\\\').replace("'", "\\'") + "'"


months = sorted({k[0] for k in data})
rows = sorted(data.items(), key=lambda kv: (kv[0][0], order[(kv[0][1], kv[0][2])]))
out = ['<?php',
       '/**',
       " * Valve's official Steam Hardware Survey results, " + months[0][:7] + ' - ' + months[-1][:7] + ', from the',
       ' * archived v4 survey pages (archived_steampowered/2008/hwsurvey/ and',
       ' * status_pages/2009_survey_stats/). Generated by',
       ' * tools/archived_pages/gen_hwsurvey_official.py; loaded by sql/install_hwsurvey.php.',
       ' * entries: [month, category slug, label, percentage, vendor icon]',
       ' */',
       'return [',
       "    'months' => [" + ', '.join(php(m) for m in months) + '],',
       "    'published' => [" + ', '.join(php(m) for m in published) + '],',
       "    'entries' => ["]
for (month, slug, label), (_, value, vend) in rows:
    out.append('        [' + ', '.join([php(month), php(slug), php(label), php(value), php(vend)]) + '],')
out += ['    ],', '];']
dst = os.path.join(ROOT, 'sql', 'hwsurvey_official.php')
with open(dst, 'w', encoding='utf-8', newline='\n') as f:
    f.write('\n'.join(out) + '\n')

from collections import Counter
c = Counter(k[0] for k in data)
for m in months:
    print(m, c[m], 'values,', len({k[1] for k in data if k[0] == m}), 'categories')
print(len(rows), 'rows ->', dst)
