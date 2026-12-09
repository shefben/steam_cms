# parse_steam_wayback_urls_to_sql.py
# Python 3.9.13 (64-bit). Reads a text file of Wayback URLs (one per line),
# fetches HTML, extracts storefront data (2008-2009 era modern Steam format), 
# downloads images to gfx/apps/{appid}/ directories, and writes MySQL-ready SQL.
#
# Handles modern Steam store format with:
# - game_area_header, game_area_screenshots, game_area_purchase divs
# - game_area_description, game_area_sys_req_full, game_area_details
# - Comprehensive package extraction, image downloading, ESRB ratings
#
# Encoding: latin-1 for both I/O and HTML decode

import argparse
import gzip
import html
import io
import os
import re
import sys
import time
import unicodedata
import urllib.request
import warnings
from typing import Dict, List, Optional, Tuple

# ---- Networking (requests) ----
try:
    import requests  # type: ignore
except Exception:
    requests = None

# ---- Optional robust parsing (BeautifulSoup), regex fallback always available ----
try:
    from bs4 import BeautifulSoup  # type: ignore
except Exception:
    BeautifulSoup = None

# split_detail_rows() hands BeautifulSoup one <br>-delimited fragment at a time,
# and a fragment that is bare text with a slash in it - a language list, a
# resolution, "Valve/Turtle Rock" - trips the heuristic that guesses whether
# the caller passed a path by mistake. The input is always markup here, so the
# guess is always wrong and only buries the real warnings.
if BeautifulSoup is not None:
    try:
        from bs4 import MarkupResemblesLocatorWarning  # type: ignore
        warnings.filterwarnings('ignore', category=MarkupResemblesLocatorWarning)
    except Exception:
        pass

from collections import deque
import threading

MAX_CONCURRENT = 2
MAX_REQUESTS = 4  # Be more conservative with downloads
WINDOW = 10

sem = threading.Semaphore(MAX_CONCURRENT)

_request_times = deque()
_rate_lock = threading.Lock()

def _acquire_rate_slot():
    # Sliding-window limiter: allow at most MAX_REQUESTS timestamps in last WINDOW seconds
    while True:
        with _rate_lock:
            now = time.time()
            # drop expired timestamps
            while _request_times and (now - _request_times[0]) >= WINDOW:
                _request_times.popleft()
            if len(_request_times) < MAX_REQUESTS:
                _request_times.append(now)
                return
        time.sleep(0.2)

def download_image(url: str, local_path: str, max_retries: int = 3, wayback_ts: Optional[str] = None, fail_log_file: Optional[str] = None) -> bool:
    """Download image to local_path with retries.
       - Skips if already downloaded (by sanitized local filename)
       - Strips Wayback prefix if present for a clean origin URL
       - Drops query/fragment from the remote URL
       - Sanitizes the LOCAL filename (Windows-safe; no '?t=...' etc.)
       - If direct CDN fetch fails, tries Wayback fallback using the page's timestamp (wayback_ts) if provided
       - Appends failures to fail_log_file if provided
    """
    from urllib.parse import urlsplit, urlunsplit

    def _strip_wayback(u: str) -> str:
        # remove /web/<ts>(id_|im_|if_)?/ wrapper
        return re.sub(r'^https?://web\.archive\.org/web/\d+(?:[a-z_]+)?/', '', u, flags=re.I)

    def _drop_query_frag(u: str) -> str:
        try:
            p = urlsplit(u)
            return urlunsplit((p.scheme, p.netloc, p.path, '', ''))
        except Exception:
            return u.split('?', 1)[0].split('#', 1)[0]

    def _sanitize_name(name: str) -> str:
        # remove query/fragment from filename then strip Windows-invalid chars
        name = name.split('?', 1)[0].split('#', 1)[0]
        name = re.sub(r'[<>:"/\\|?*]', '_', name).rstrip('. ')
        if len(name) > 240:
            root, ext = os.path.splitext(name)
            name = root[:240 - len(ext)] + ext
        return name

    def _log_fail(msg: str):
        if not fail_log_file:
            return
        try:
            with io.open(fail_log_file, "a", encoding="latin-1", errors="ignore") as ff:
                ts = time.strftime("%m/%d/%Y %H:%M:%S")
                ff.write(f"[{ts}] {msg}\n")
        except Exception:
            pass

    # sanitize local filename
    save_dir = os.path.dirname(local_path)
    base = _sanitize_name(os.path.basename(local_path))
    save_path = os.path.join(save_dir, base)

    if os.path.exists(save_path):
        return True  # already downloaded

    os.makedirs(save_dir, exist_ok=True)

    # Prepare remote URL candidates
    origin = _drop_query_frag(_strip_wayback(url))
    candidates: List[str] = []

    if origin.startswith('http'):
        # Try HTTP first to avoid historical SSL issues, then HTTPS
        if origin.startswith('https://'):
            candidates.append('http://' + origin[len('https://'):])
            candidates.append(origin)
        else:
            candidates.append(origin)
            candidates.append('https://' + origin[len('http://'):])

        # Explicit cdn variants if host present
        if 'cdn.steampowered.com/' in origin:
            after = origin.split('cdn.steampowered.com/', 1)[1]
            candidates.extend([
                'http://cdn.steampowered.com/' + after,
                'https://cdn.steampowered.com/' + after,
            ])

    # Wayback fallbacks using timestamp from the page we're parsing (if provided)
    if wayback_ts and origin.startswith('http'):
        # Prefer image rewrite 'im_' for binary assets
        candidates.append(f'https://web.archive.org/web/{wayback_ts}im_/{origin}')
        # Generic (non-im_) playback as additional fallback
        candidates.append(f'https://web.archive.org/web/{wayback_ts}/{origin}')

    # Finally, also try the original URL verbatim (may already be an archived im_ URL)
    candidates.append(url)

    last_err: Optional[str] = None
    for try_url in candidates:
        if not try_url.startswith('http'):
            continue
        for attempt in range(max_retries):
            try:
                _acquire_rate_slot()
                req = urllib.request.Request(try_url, headers={
                    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Python/ImageDownloader'
                })
                with urllib.request.urlopen(req, timeout=15) as resp:
                    if getattr(resp, 'status', 200) == 200:
                        data = resp.read()
                        if len(data) > 200:  # avoid tiny error bodies
                            with open(save_path, 'wb') as f:
                                f.write(data)
                            print(f"  Downloaded: {os.path.basename(save_path)}")
                            return True
                    last_err = f"HTTP {getattr(resp, 'status', 0)}"
            except Exception as e:
                last_err = str(e)
                if attempt < max_retries - 1:
                    time.sleep(0.5)
                continue

    _log_fail(f"IMAGE FAIL\turl={url}\tlocal={save_path}\treason={last_err or 'unknown'}")
    print(f"  Failed to download {os.path.basename(save_path)}: {last_err or 'unknown'}")
    return False



# ----------------- helpers -----------------
# Month names as they actually appear in a "Release Date:" value.
#
# The 2008/2009 store writes the month abbreviated - "Nov 1, 2000" - and only
# the full English names were listed here, so parse_release_date() returned
# None for almost every page and 1027 of 1080 games imported with a NULL
# release_date. Wayback also holds captures of the store served in the
# visitor's language, where the month is spelled in that language, so the
# common European spellings are included too. A name that never appears on a
# page simply never matches.
MONTHS = {
    'january': '01', 'jan': '01',
    'february': '02', 'feb': '02',
    'march': '03', 'mar': '03',
    'april': '04', 'apr': '04',
    'may': '05',
    'june': '06', 'jun': '06',
    'july': '07', 'jul': '07',
    'august': '08', 'aug': '08',
    'september': '09', 'sep': '09', 'sept': '09',
    'october': '10', 'oct': '10',
    'november': '11', 'nov': '11',
    'december': '12', 'dec': '12',
    # Italian
    'gennaio': '01', 'gen': '01', 'febbraio': '02', 'marzo': '03',
    'aprile': '04', 'maggio': '05', 'mag': '05', 'giugno': '06', 'giu': '06',
    'luglio': '07', 'lug': '07', 'agosto': '08', 'ago': '08',
    'settembre': '09', 'set': '09', 'ottobre': '10', 'ott': '10',
    'novembre': '11', 'dicembre': '12', 'dic': '12',
    # German
    'januar': '01', 'februar': '02', 'märz': '03', 'mrz': '03',
    'mai': '05', 'juni': '06', 'juli': '07', 'oktober': '10',
    'dezember': '12', 'dez': '12',
    # French
    'janvier': '01', 'février': '02', 'févr': '02', 'mars': '03',
    'avril': '04', 'avr': '04', 'juin': '06', 'juillet': '07',
    'août': '08', 'septembre': '09', 'octobre': '10',
    'décembre': '12', 'déc': '12',
    # Spanish
    'enero': '01', 'ene': '01', 'febrero': '02', 'abril': '04', 'abr': '04',
    'mayo': '05', 'junio': '06', 'julio': '07', 'septiembre': '09',
    'octubre': '10', 'noviembre': '11', 'diciembre': '12',
    # Portuguese
    'janeiro': '01', 'fevereiro': '02', 'março': '03', 'maio': '05',
    'junho': '06', 'julho': '07', 'setembro': '09', 'outubro': '10',
    'out': '10', 'novembro': '11', 'dezembro': '12',
    # Dutch
    'januari': '01', 'februari': '02', 'maart': '03', 'mei': '05',
    'augustus': '08',
}

def sql_escape(s: str) -> str:
    # Use standard SQL single-quote escaping
    return s.replace("\\", "\\\\").replace("'", "''")

def norm_ws(s: str) -> str:
    # The legacy pages pad every label and icon with &nbsp;, and a capture
    # that was saved as UTF-8 but is read back as latin-1 turns each one into
    # 'A-circumflex' + U+00A0. Treating both as whitespace is what keeps a
    # link title "visit the website" instead of "A' visit the website".
    s = s.replace('Â ', ' ').replace(' ', ' ')
    return re.sub(r'\s+', ' ', s).strip()


def sql_str(value: Optional[str]) -> str:
    """Quoted SQL literal, or NULL for an empty value."""
    return f"'{sql_escape(value)}'" if value else 'NULL'


def is_template_placeholder(value: str) -> bool:
    """True for an unfilled template slot such as %metacritic_url%.

    The legacy pages ship the template verbatim wherever a field is unset, so
    a trailer page's metascore link reads "%metacritic_url%". Storing that is
    worse than storing nothing.
    """
    return bool(re.search(r'%[a-z_][a-z0-9_]*%', value or '', flags=re.I))

APPID_PATH_RE = re.compile(r'/app/(\d+)(?:/|$)')

def extract_appid_from_input_url(url: str) -> Optional[str]:
    m = APPID_PATH_RE.search(url)
    return m.group(1) if m else None

def get_inner_html(el) -> str:
    # raw inner HTML (BeautifulSoup)
    return ''.join(str(c) for c in getattr(el, 'contents', []))

def filename_id(name: str) -> Optional[str]:
    # from 0000002746_thumb.jpg -> 0000002746
    m = re.search(r'(\d{5,})', name)
    return m.group(1) if m else None

def parse_release_date(raw: str) -> Optional[str]:
    """Normalise a store 'Release Date:' value to YYYY-MM-DD, or None.

    Accepts every shape the archived pages use: the US month-first form on the
    English pages ('Nov 1, 2000'), the day-first form on the localised ones
    ('25 Nov 2008', '25.11.2008'), a bare month and year, a bare year, and a
    value that is already ISO. Anything else - 'Coming Soon', 'Q4 2009' - is
    left as None rather than guessed at.
    """
    if not raw:
        return None
    s = norm_ws(raw)
    if not s:
        return None

    # Already ISO.
    if re.match(r'^\d{4}-\d{2}-\d{2}$', s):
        return s

    # Month name first: "Nov 1, 2000", "November 1 2000", "Nov. 1st, 2000".
    m = re.match(r'^([^\W\d_]+)\.?\s+(\d{1,2})(?:st|nd|rd|th)?,?\s+(\d{4})\b', s, flags=re.U)
    if m:
        mon = MONTHS.get(m.group(1).lower())
        if mon:
            return f"{m.group(3)}-{mon}-{int(m.group(2)):02d}"

    # Day first: "25 Nov 2008", "25 novembre 2008", "25 de mayo de 2008".
    m = re.match(r'^(\d{1,2})(?:st|nd|rd|th)?\.?\s+(?:de\s+)?([^\W\d_]+)\.?,?\s+(?:de\s+)?(\d{4})\b', s, flags=re.U)
    if m:
        mon = MONTHS.get(m.group(2).lower())
        if mon:
            return f"{m.group(3)}-{mon}-{int(m.group(1)):02d}"

    # All-numeric. Steam's numeric locales write the day first, but only commit
    # when one of the two fields cannot be a month.
    m = re.match(r'^(\d{1,2})[./-](\d{1,2})[./-](\d{4})$', s)
    if m:
        a, b, year = int(m.group(1)), int(m.group(2)), m.group(3)
        if a > 12 >= b:
            return f"{year}-{b:02d}-{a:02d}"
        if b > 12 >= a:
            return f"{year}-{a:02d}-{b:02d}"
        return None

    # Month and year only.
    m = re.match(r'^([^\W\d_]+)\.?,?\s+(\d{4})\b', s, flags=re.U)
    if m:
        mon = MONTHS.get(m.group(1).lower())
        if mon:
            return f"{m.group(2)}-{mon}-01"

    # Year only.
    if re.match(r'^\d{4}$', s):
        return f"{s}-01-01"

    return None

def classify_link(url: str, text: str) -> str:
    u = (url or '').lower()
    t = (text or '').lower()
    if 'forums.steampowered.com' in u or 'forum' in u or 'forums' in t:
        return 'forum'
    if 'manual' in u or 'area=manual' in u or 'manual' in t:
        return 'manual'
    if 'stats' in u or 'area=stats' in u or 'stats' in t:
        return 'stats'
    if 'video' in u or 'area=game' in u and re.search(r'\bAppId=(90\d|91\d)\b', u):
        return 'video'
    if 'demo' in u or 'area=game' in u and re.search(r'\bAppId=219\b', u):
        return 'demo'
    if 'metacritic.com' in u:
        return 'critic'
    if 'valvesoftware.com' in u or 'half-life' in u or 'counter-strike' in u or 'dayofdefeat' in u:
        return 'website'
    return 'website'

def dedupe_preserve(seq: List[str]) -> List[str]:
    seen = set()
    out = []
    for x in seq:
        if x not in seen:
            seen.add(x)
            out.append(x)
    return out

def safe_get_text(el) -> str:
    if el is None:
        return ''
    return norm_ws(html.unescape(el.get_text(separator=' ')))


# ----------------- game details block -----------------
#
# The 2008/2009 product page keeps the right-hand details column in
# <div id="game_area_details"> as a single <p> of "<b>Label:</b> value<br>"
# rows:
#
#     <b>Title:</b> Counter-Strike<br>
#     <b>Genre:</b> <a href=".../genre/Action/">Action</a><br>
#     <b>Developer:</b> <a href=".../search/?developer=Valve">Valve</a><br>
#     <b>Publisher:</b> <a href=".../publisher/Valve/">Valve</a><br>
#     <b>Release Date:</b> Nov 1, 2000<br>
#     <b>Languages:</b> English, French, German
#
# Two things used to defeat this. The old code looked for the label in a <b>
# and then walked forward to the <a> tags, stopping at "the first <a> that has
# a <br> before it" - but every row ends in a <br>, so that test was true for
# the very first anchor it reached and the loop broke before collecting
# anything. Developer and publisher came out empty on all 1080 pages.
#
# The labels are also not a reliable key: Wayback holds captures of the store
# served in the visitor's language, where the same rows read "Sviluppatore:"
# and "Data di rilascio:". The hrefs are stable across locales - a developer
# link always points at /search/?developer= or /developer/<name>/, a publisher
# link at /search/?publisher= or /publisher/<name>/, a genre link at
# /genre/<name>/ - so rows are classified by href first, and only rows with no
# usable link fall back to the label text and then to the row's shape.

DEV_HREF_RE = re.compile(r'(?:[?&]developer=|/developer/)', re.I)
PUB_HREF_RE = re.compile(r'(?:[?&]publisher=|/publisher/)', re.I)
GENRE_HREF_RE = re.compile(r'/genre/', re.I)

DETAIL_LABELS = {
    'title': re.compile(r'^(?:title|titolo|titel|titre|título|titulo)$', re.I),
    'genre': re.compile(r'^(?:genres?|genere|género|genero|gênero|genère)$', re.I),
    'developer': re.compile(r'^(?:developers?|sviluppatore|entwickler|développeur|desarrollador|desenvolvedor|ontwikkelaar)$', re.I),
    'publisher': re.compile(r'^(?:publishers?|produttore|editore|herausgeber|éditeur|editeur|distribuidor|distribuidora|uitgever)$', re.I),
    'release': re.compile(r'^(?:release\s*date|data\s*di\s*rilascio|erscheinungsdatum|veröffentlichung|date\s*de\s*(?:parution|sortie)|fecha\s*de\s*lanzamiento|data\s*de\s*lançamento|releasedatum)$', re.I),
    'languages': re.compile(r'^(?:languages?|lingue|sprachen|langues|idiomas|idiomes|talen)$', re.I),
}

# Rating badge, e.g. .../public/images/ratings/esrb_m.gif
RATING_IMG_RE = re.compile(r'/images/ratings/([A-Za-z0-9_+\-]+)\.(?:gif|png|jpe?g)', re.I)

ESRB_CODES = {
    'esrb_ec': 'EC', 'esrb_e': 'E', 'esrb_e10': 'E10+', 'esrb_e10plus': 'E10+',
    'esrb_t': 'T', 'esrb_m': 'M', 'esrb_ao': 'AO', 'esrb_rp': 'RP',
}


def split_names(value: str) -> List[str]:
    return [norm_ws(x) for x in re.split(r'\s*[,;|]\s*', value or '') if norm_ws(x)]


def rating_from_slug(slug: str) -> Optional[str]:
    """Turn a rating badge filename stem into a stored rating string."""
    s = (slug or '').lower()
    if s in ESRB_CODES:
        return ESRB_CODES[s]
    m = re.match(r'^(esrb|pegi|usk|oflc|cero|grb|bbfc)[_\-]?(.+)$', s)
    if not m:
        return None
    board, code = m.group(1), m.group(2)
    code = code.replace('plus', '+').replace('_', ' ').replace('-', ' ').strip().upper()
    if not code:
        return None
    return code if board == 'esrb' else f"{board.upper()} {code}"


def node_text(node) -> str:
    if hasattr(node, 'get_text'):
        return norm_ws(html.unescape(node.get_text(separator=' ')))
    return norm_ws(html.unescape(str(node)))


def split_detail_rows(container) -> List:
    """Split a labelled block into one parsed fragment per <br>-delimited row.

    This splits the markup rather than walking .contents because the captures
    mix <br> and <br />, and html.parser treats the latter as an open tag on
    some of them: on the live 2006 mod pages every row after the first ends up
    nested *inside* that first <br>, so a .contents walk finds exactly one row
    and silently drops the developer, release date and languages.
    """
    if container is None or BeautifulSoup is None:
        return []
    inner = ''.join(str(c) for c in getattr(container, 'contents', []))
    rows = []
    for chunk in re.split(r'<br\s*/?>', inner, flags=re.I):
        if not chunk.strip():
            continue
        frag = BeautifulSoup(chunk, 'html.parser')
        if norm_ws(frag.get_text(' ')):
            rows.append(frag)
    return rows


def row_fields(frag, label_tags=('b', 'strong')) -> Tuple[str, str, List]:
    """(label, value, anchors) for one row fragment."""
    tag = frag.find(list(label_tags))
    label = re.sub(r'[:：]\s*$', '', safe_get_text(tag)).strip() if tag is not None else ''
    value = safe_get_text(frag)
    if label:
        value = re.sub(r'^\s*' + re.escape(label) + r'\s*[:：]?\s*', '', value)
    return label, norm_ws(value), frag.find_all('a')


def parse_game_details_block(details, title: str = '') -> Dict:
    """Extract developer, publisher, release date, genres, languages, specs."""
    result: Dict = {
        'developer': [], 'publisher': [],
        'developer_urls': [], 'publisher_urls': [],
        'release_date': None, 'languages': [], 'genres': [], 'options': [],
    }
    if details is None:
        return result

    label_p = None
    for p in details.find_all('p'):
        if p.find('b'):
            label_p = p
            break

    # Rows whose label we did not recognise, in page order. On a localised
    # capture the language list is the last such row, which is how it is
    # recovered without having to know the word for "Languages".
    unknown_rows: List[str] = []

    if label_p is not None:
        for idx, row in enumerate(split_detail_rows(label_p)):
            label, value, anchors = row_fields(row)

            claimed = False
            for a in anchors:
                href = html.unescape(a.get('href') or '')
                text = node_text(a)
                if DEV_HREF_RE.search(href):
                    if text:
                        result['developer'].append(text)
                        result['developer_urls'].append(href)
                    claimed = True
                elif PUB_HREF_RE.search(href):
                    if text:
                        result['publisher'].append(text)
                        result['publisher_urls'].append(href)
                    claimed = True
                elif GENRE_HREF_RE.search(href):
                    if text:
                        result['genres'].append(text)
                    claimed = True
            if claimed:
                continue

            if DETAIL_LABELS['developer'].match(label):
                result['developer'].extend(split_names(value))
            elif DETAIL_LABELS['publisher'].match(label):
                result['publisher'].extend(split_names(value))
            elif DETAIL_LABELS['genre'].match(label):
                result['genres'].extend(split_names(value))
            elif DETAIL_LABELS['release'].match(label):
                result['release_date'] = parse_release_date(value) or result['release_date']
            elif DETAIL_LABELS['languages'].match(label):
                result['languages'].extend(split_names(value))
            elif DETAIL_LABELS['title'].match(label):
                continue
            elif idx == 0 or (title and value == title):
                # Unlabelled or localised title row.
                continue
            elif result['release_date'] is None and parse_release_date(value):
                result['release_date'] = parse_release_date(value)
            elif value:
                unknown_rows.append(value)

    if not result['languages'] and unknown_rows:
        result['languages'] = split_names(unknown_rows[-1])

    for spec in details.select('.game_area_details_specs'):
        t = safe_get_text(spec)
        if t:
            result['options'].append(t)

    for key in ('developer', 'publisher', 'developer_urls', 'publisher_urls',
                'languages', 'genres', 'options'):
        result[key] = dedupe_preserve(result[key])
    return result


def extract_game_rating(details, html_text: str) -> Optional[str]:
    """Read the rating from the badge image filename.

    The board is shown as <img src=".../images/ratings/esrb_m.gif"> in the
    details column. Matching the filename pattern instead of testing a
    hard-coded list of six ESRB strings also picks up the codes that were
    missing from that list (EC, E10+) and the non-ESRB boards on localised
    captures (PEGI, USK, OFLC).
    """
    if details is not None:
        for img in details.find_all('img', src=True):
            m = RATING_IMG_RE.search(html.unescape(img['src']))
            if m:
                rating = rating_from_slug(m.group(1))
                if rating:
                    return rating
    m = RATING_IMG_RE.search(html_text)
    if m:
        return rating_from_slug(m.group(1))
    return None


# ----------------- legacy (2005-2007) product page -----------------
#
# The index.php?area=game&AppId=N pages are laid out completely differently
# from the 2008/2009 /app/N storefront, and parse_with_bs4() only ever knew
# the latter. On a legacy page it found the header image and the screenshot
# thumbnails and nothing else: no description, no developer, no release date,
# no website or forum link, no trailer, no specs, no packages. Everything
# below fills that in.
#
# Two sub-variants exist. The live site wrapped each sidebar section in a
# collapsible <div id="game_details_content"> / <div id="media_links_content">
# with the heading in a sibling <div id="gameDetails">; other captures use a
# plain <h1> Game Details </h1> followed directly by the <p> of rows. The
# heading text is also what distinguishes a product type: a trailer or video
# page says "Media Details" and lists Producer, Resolution and Length, while
# a game, demo or mod page says "Game Details" and lists Developer.

# Sidebar link type, keyed on the icon filename. The icon is reliable where
# the link text ("visit the website") is localised on non-English captures.
LEGACY_LINK_ICONS = {
    'ico_film': 'video',
    'ico_web': 'website',
    'ico_chat': 'forum',
    'ico_manual': 'manual',
    'ico_stats': 'stats',
    'ico_addmedia': 'media',
    'ico_gomod': 'mod_website',
    'ico_arrow_grey': 'critic',
    'ico_news': 'news',
    'ico_history': 'updates',
}

# Spec boxes on a media page carry the video metadata rather than an option.
LEGACY_SPEC_ICONS = {'ico_res': 'resolution', 'ico_len': 'length'}

LEGACY_PRODUCER_LABEL = re.compile(
    r'^(?:producer|produttore|produzent|producteur|productor|produtor)$', re.I)

LEGACY_DETAIL_HEADING = re.compile(r'^\s*(game|media)\s*details\s*$', re.I)


def icon_slug(src: str) -> str:
    """Icon filename without directory or extension, e.g. 'ico_film'."""
    from urllib.parse import urlsplit
    base = os.path.basename(urlsplit(html.unescape(src or '')).path)
    return os.path.splitext(base)[0].lower()


def labelled_paragraph(container):
    """The <p> of "<strong>Label :</strong> value<br/>" rows, if there is one."""
    if container is None:
        return None
    if getattr(container, 'name', None) == 'p' and container.find(['strong', 'b']):
        return container
    for p in container.find_all('p'):
        if p.find(['strong', 'b']):
            return p
    return None


def labelled_rows(p) -> List[Tuple[str, str, List]]:
    """Split a labelled <p> into (label, value, anchors) per <br>-delimited row."""
    return [row_fields(row) for row in split_detail_rows(p)]


def legacy_detail_section(soup) -> Tuple[object, str]:
    """Return (details container, 'game' or 'media') for a legacy page."""
    container = soup.find(id=re.compile(r'^game_details_content$', re.I))
    if container is not None:
        kind = 'game'
        head = soup.find(id=re.compile(r'^gameDetails$', re.I))
        if head is not None and re.search(r'media\s*details', safe_get_text(head), re.I):
            kind = 'media'
        return container, kind

    for h in soup.find_all(['h1', 'h2']):
        m = LEGACY_DETAIL_HEADING.match(safe_get_text(h))
        if m:
            return h.find_next('p'), ('media' if m.group(1).lower() == 'media' else 'game')
    return None, 'game'


def parse_legacy_specs(soup, kind: str) -> Tuple[List[str], Dict[str, str]]:
    """Read the .rightCol_2_specBox boxes.

    On a game, demo or mod page each box is a capability - "Multi-player",
    "Half-Life 2 Mod", "Valve Anti-Cheat Enabled", "Game demo". On a trailer
    page the same boxes hold the video metadata instead, as
    "<strong>Resolution : </strong>1280 x 720".
    """
    options: List[str] = []
    meta: Dict[str, str] = {}
    for box in soup.select('.rightCol_2_specBox'):
        text = safe_get_text(box)
        if not text:
            continue
        img = box.find('img', src=True)
        slot = LEGACY_SPEC_ICONS.get(icon_slug(img['src'])) if img else None
        if slot is None and kind == 'media':
            # Icon missing or unknown: fall back to the label.
            m = re.match(r'^\s*(resolution|length)\s*[:：]\s*(.+)$', text, re.I)
            if m:
                slot = m.group(1).lower()
        if slot:
            m = re.match(r'^.*?[:：]\s*(.+)$', text)
            meta[slot] = norm_ws(m.group(1)) if m else text
            continue
        options.append(re.sub(r'\s*[:：]\s*$', '', text))
    return dedupe_preserve(options), meta


def parse_legacy_links(soup) -> List[Dict]:
    """Read the "Media + Links" sidebar.

    Each entry is an <a class="rightLink"> (or rightLink_vid for the video
    highlight) whose icon gives the kind, whose text gives the title, and
    which - for a trailer - points back into the store as
    index.php?area=game&AppId=N. That AppId is what ties a product to its
    trailer, and is collected here for the post-process pass to turn into a
    game_trailers row.
    """
    scope = soup.select_one('.rightCol_2') or soup
    out: List[Dict] = []
    for a in scope.select('a.rightLink, a.rightLink_vid'):
        href = html.unescape(a.get('href') or '').strip()
        if not href or href.startswith('#') or href.lower().startswith('javascript:'):
            continue
        if is_template_placeholder(href):
            continue

        img = a.find('img', src=True)
        slug = icon_slug(img['src']) if img else ''
        link_type = LEGACY_LINK_ICONS.get(slug, '')

        date_el = a.select_one('.rightLink_newDate')
        date_text = safe_get_text(date_el)
        title = safe_get_text(a)
        if date_text:
            # The release date rides along inside the anchor text.
            title = norm_ws(title.replace(date_text, ' '))

        m = re.search(r'[?&]AppId=(\d+)', href, flags=re.I)
        appid = m.group(1) if m else None

        if not link_type:
            link_type = 'video' if appid else classify_link(href, title)

        out.append({
            'type': link_type,
            'title': title,
            'url': href,
            'appid': appid,
            'released': parse_release_date(date_text.strip('() ')) if date_text else None,
            'highlight': 'rightLink_vid' in (a.get('class') or []),
        })

    # Same url twice (highlight plus the Media + Links list) is one link.
    seen = set()
    deduped = []
    for link in out:
        key = (link['type'], link['url'])
        if key in seen:
            continue
        seen.add(key)
        deduped.append(link)
    return deduped


def parse_legacy_about(soup) -> str:
    """Inner HTML of the "About the Game" block, heading included."""
    left = soup.select_one('.leftCol_2') or soup
    for h in left.find_all(['h1', 'h2']):
        if not re.search(r'about\s+(?:the\s+game|this\s+video)', safe_get_text(h), re.I):
            continue
        parts = [str(h)]
        for sib in h.next_siblings:
            parts.append(str(sib))
        return re.sub(r'\s+$', '', ''.join(parts).strip())
    return ''


def parse_legacy_mod_url(soup) -> str:
    """The project website a mod or third-party page links out to.

    These pages replace the purchase button with a "click to visit the
    website" table whose window.open() handler holds the URL.
    """
    left = soup.select_one('.leftCol_2') or soup
    for node in left.find_all(attrs={'onclick': True}):
        if node.find(class_='detail_installTitle') is None:
            continue
        m = re.search(r"window\.open\(\s*['\"](https?://[^'\"]+)", html.unescape(node['onclick']))
        if m:
            return m.group(1)
    return ''


def parse_legacy_video(html_text: str) -> Tuple[str, Optional[str]]:
    """(video asset path, appid the clip belongs to) from the SWFObject call.

    The flash player is handed fileID=gfx/apps/<appid>/, so on a game page the
    embedded highlight reel names the trailer's own AppId - a second, more
    reliable way to tie a product to its trailer than the sidebar link.
    """
    m = re.search(r'vid_ctn\.swf\?fileID=([^"&\']+)', html_text, flags=re.I)
    if not m:
        return '', None
    path = norm_ws(html.unescape(m.group(1)))
    mm = re.search(r'gfx/apps/(\d+)/', path, flags=re.I)
    return path, (mm.group(1) if mm else None)


def parse_legacy_packages(soup) -> List[Dict]:
    """Purchase buttons: a.detail_purchase, one per package.

    The popup handler carries the SubId - popup('index.php?area=redirect&
    id=42&app=300&') for SubId 42 - which the sibling "Package Details" link
    confirms. The "add to my media" button on a trailer page uses the same
    markup but means something else, so it is skipped.
    """
    out: List[Dict] = []
    for a in soup.select('a.detail_purchase'):
        if a.select_one('.detail_mediaTitle') is not None:
            continue
        onclick = html.unescape(a.get('onclick') or '')
        if re.search(r'[?&]media=', onclick, flags=re.I):
            continue
        name = safe_get_text(a.select_one('.detail_purchaseTitle'))
        price = safe_get_text(a.select_one('.detail_purchaseCost'))
        if not name and not price:
            continue
        m = re.search(r'[?&]id=(\d+)', onclick)
        out.append({
            'sub_id': m.group(1) if m else None,
            'name': name,
            'price': price,
            'discount': None,
        })
    return out


def parse_legacy_metascore(soup) -> Tuple[Optional[int], str]:
    el = soup.select_one('.rightCol_2_top_mc')
    score = None
    url = ''
    if el is not None:
        text = safe_get_text(el)
        if text.isdigit():
            score = int(text)
        m = re.search(r"window\.open\(\s*'([^']+)'", html.unescape(el.get('onclick') or ''))
        if m and 'metacritic' in m.group(1).lower():
            url = m.group(1)
    if not url:
        a = soup.select_one('a[href*="metacritic.com"]')
        if a is not None:
            url = html.unescape(a.get('href') or '')
    if is_template_placeholder(url):
        url = ''
    return score, url


def parse_legacy_page(soup, html_text: str, page_title: str,
                      own_appid: Optional[str] = None) -> Dict:
    """Everything a legacy area=game product page carries."""
    container, kind = legacy_detail_section(soup)
    rows = labelled_rows(labelled_paragraph(container))

    details = {
        'developer': [], 'publisher': [],
        'developer_urls': [], 'publisher_urls': [],
        'release_date': None, 'languages': [], 'genres': [], 'options': [],
    }
    media = {
        'media_title': '', 'producer': '', 'producer_url': '',
        'media_release_date': None, 'media_languages': [],
        'resolution': '', 'length': '', 'video_asset_path': '',
    }
    detail_title = ''

    for label, value, anchors in rows:
        url = html.unescape(anchors[0].get('href') or '') if anchors else ''
        if DETAIL_LABELS['title'].match(label):
            detail_title = value
        elif DETAIL_LABELS['developer'].match(label):
            details['developer'].extend(split_names(value))
            if url:
                details['developer_urls'].append(url)
        elif DETAIL_LABELS['publisher'].match(label):
            details['publisher'].extend(split_names(value))
            if url:
                details['publisher_urls'].append(url)
        elif LEGACY_PRODUCER_LABEL.match(label):
            media['producer'] = value
            media['producer_url'] = url
        elif DETAIL_LABELS['genre'].match(label):
            details['genres'].extend(split_names(value))
        elif DETAIL_LABELS['release'].match(label):
            details['release_date'] = parse_release_date(value) or details['release_date']
        elif DETAIL_LABELS['languages'].match(label):
            details['languages'].extend(split_names(value))
        elif not label and value and parse_release_date(value) and details['release_date'] is None:
            details['release_date'] = parse_release_date(value)

    options, spec_meta = parse_legacy_specs(soup, kind)
    details['options'] = options
    media['resolution'] = spec_meta.get('resolution', '')
    media['length'] = spec_meta.get('length', '')

    for key in ('developer', 'publisher', 'developer_urls', 'publisher_urls',
                'languages', 'genres'):
        details[key] = dedupe_preserve(details[key])

    links = parse_legacy_links(soup)
    video_path, video_appid = parse_legacy_video(html_text)
    metascore, metascore_url = parse_legacy_metascore(soup)

    media['media_title'] = detail_title or page_title
    media['media_release_date'] = details['release_date']
    media['media_languages'] = list(details['languages'])
    media['video_asset_path'] = video_path

    # Trailers this product links to. Both the sidebar film links and the
    # appid baked into the embedded player's fileID count; a trailer page whose
    # own player points at itself is not its own trailer, so own_appid - the
    # page's real AppId, taken from the footer form rather than the first
    # AppId= anywhere in the markup - is excluded.
    if not own_appid:
        m_own = re.search(r'name=["\']AppId["\']\s+value=["\'](\d+)["\']', html_text, flags=re.I)
        if m_own:
            own_appid = m_own.group(1)
    trailer_appids = [l['appid'] for l in links
                      if l['type'] == 'video' and l['appid'] and l['appid'] != own_appid]
    if video_appid and video_appid != own_appid:
        trailer_appids.append(video_appid)

    return {
        'legacy_kind': kind,
        'legacy_title': detail_title,
        'legacy_details': details,
        'legacy_media': media,
        'legacy_links': links,
        'legacy_about': parse_legacy_about(soup),
        'legacy_mod_url': parse_legacy_mod_url(soup),
        'legacy_packages': parse_legacy_packages(soup),
        'legacy_trailer_appids': dedupe_preserve([a for a in trailer_appids if a]),
        'legacy_metascore': metascore,
        'legacy_metascore_url': metascore_url,
    }


# ----------------- core parsing -----------------
def parse_with_bs4(html_text: str) -> Dict:
    soup = BeautifulSoup(html_text, 'html.parser')

    # Modern vs legacy detection
    is_modern_format = bool(soup.select('#game_area_header, #game_area_screenshots, #game_area_purchase'))

    # ---- Title: always from <title> ? "on Steam"
    title = ''
    page_title = soup.find('title')
    if page_title:
        t = safe_get_text(page_title)
        t = re.sub(r'^\s*Steam\s*-\s*', '', t, flags=re.I)
        # Wayback holds localized captures of the same page, and each language
        # writes its own "on Steam" suffix. Left in, it becomes part of the
        # stored title: "Meet the Scout (German) no Steam".
        t = re.sub(r'\s+(?:on|no|en|su|auf|sur|em|sur|op|na|pa)\s+Steam\s*$', '', t, flags=re.I)
        title = t.strip()

    # ---- AppID: keep old fallbacks, media pages, etc. (URL fallback handled in main)
    appid = None
    inp = soup.find('input', {'name': re.compile(r'^AppId$', re.I)})
    if inp and inp.has_attr('value') and (inp['value'] or '').isdigit():
        appid = inp['value']
    if not appid:
        m = re.search(r'gfx/apps/(\d+)/', html_text, flags=re.I)
        if m: appid = m.group(1)
    if not appid:
        m = re.search(r'[?&]AppId=(\d+)', html_text, flags=re.I)
        if m: appid = m.group(1)

    # ---- Header image (modern)
    header_img = ''
    header_image_url = ''
    if is_modern_format:
        hdr = soup.select_one('#game_area_header img, .game_header_image, .game_header_image img')
        if hdr and hdr.has_attr('src'):
            header_image_url = html.unescape(hdr['src'])
            header_img = 'header.jpg'  # normalize local name as requested
    else:
        brand = soup.select_one('.detail_brandArea img')
        if brand and brand.has_attr('src'):
            header_image_url = html.unescape(brand['src'])
            header_img = os.path.basename(header_image_url) or 'header.jpg'

    # ---- Screenshots (modern div) -> collect source URLs + filenames + IDs
    from urllib.parse import urlsplit  # ensure we strip ?t= cache-busters from names
    screenshots_info = []
    screenshot_urls = []
    if is_modern_format:
        for img in soup.select('#game_area_screenshots img'):
            src = html.unescape(img.get('src') or '')
            if not src:
                continue
            screenshot_urls.append(src)
            base = os.path.basename(urlsplit(src).path)
            base_full = re.sub(r'_thumb(\.\w+)$', r'\1', base, flags=re.I)
            sid = filename_id(base_full)
            screenshots_info.append({
                'id': sid,
                'filename': base_full,
                'thumb_filename': re.sub(r'(\.\w+)$', r'_thumb\1', base_full, flags=re.I),
                'src': src
            })
    else:
        for img in soup.select('.detail_screenArea img'):
            src = html.unescape(img.get('src') or '')
            if not src:
                continue
            base = os.path.basename(urlsplit(src).path)
            base_full = re.sub(r'_thumb(\.\w+)$', r'\1', base, flags=re.I)
            sid = filename_id(base_full)
            screenshots_info.append({
                'id': sid,
                'filename': base_full,
                'thumb_filename': re.sub(r'(\.\w+)$', r'_thumb\1', base_full, flags=re.I),
                'src': src
            })
            screenshot_urls.append(src)

    # ---- Description HTML (full inner HTML)
    about_html = ''
    if is_modern_format:
        desc = soup.select_one('#game_area_description.game_area_description')
        if desc:
            about_html = get_inner_html(desc).strip()
    else:
        # legacy ?About the Game? fallback
        about_html = ''
        about_header = soup.find(string=re.compile(r'\bAbout\s+the\s+Game\b', re.I))
        if about_header:
            cont = getattr(about_header, 'parent', None)
            if cont:
                about_html = ''.join(str(p) for p in cont.find_all(['p','ul','ol'], recursive=True))

    # Detect "About this video" (modern media/trailer pages)
    about_is_video = False
    h2 = soup.select_one('#game_area_description h2')
    if h2 and re.search(r'\bAbout\s+this\s+video\b', safe_get_text(h2), re.I):
        about_is_video = True

    # ...and everything else the 2008/2009 store served under /app/N that is a
    # trailer rather than a product. Only 30 of the 621 trailer pages in the
    # 2009 crawl carry the "About this video" heading, so keying off it alone
    # filed the other 591 as generic media and never wrote a trailers row for
    # any of them.
    modern_media_kind = classify_modern_media(soup) if is_modern_format else ''
    if modern_media_kind == 'video':
        about_is_video = True

    # ---- System requirements (full HTML)
    sys_req_html = ''
    if is_modern_format:
        req = soup.select_one('#game_area_sys_req_full, .game_area_sys_req_full')
        if req:
            sys_req_html = get_inner_html(req).strip()
    else:
        req = soup.find(id=re.compile(r'^sys_req_content$', re.I))
        if req:
            sys_req_html = get_inner_html(req).strip()

    # ---- Purchase note
    purchase_note_html = ''
    pn = soup.select_one('#purchase_note')
    if pn:
        purchase_note_html = get_inner_html(pn).strip()

    # ---- Metascore & link (modern IDs)
    metascore = None
    metascore_url = ''
    ms = soup.select_one('#game_area_metascore')
    if ms:
        s = safe_get_text(ms)
        if s.isdigit():
            metascore = int(s)
    ml = soup.select_one('#game_area_metalink a[href*="metacritic"]')
    if ml and ml.has_attr('href'):
        metascore_url = ml['href']

    # ---- Genres, Dev/Publisher (+ URLs), Release date, Languages, Categories/specs
    #
    # Demo and trailer pages emit the id twice: once for the "This Game" box
    # that links back to the full game, and again for the real Game Details
    # column. select_one() returns the "This Game" box, which holds no rows at
    # all, so take the candidate that actually carries the labelled <p>.
    details_candidates = soup.select('#game_area_details')
    details = None
    for cand in details_candidates:
        if any(p.find('b') for p in cand.find_all('p')):
            details = cand
            break
    if details is None and details_candidates:
        details = details_candidates[0]

    game_details = parse_game_details_block(details, title)
    game_details['packages'] = []

    # ---- Packages/prices (both old and newer markup)
    purchase_area = soup.select_one('#game_area_purchase, .game_area_purchase')
    if purchase_area:
        for block in purchase_area.select('.game_area_purchase_game'):
            subid = None
            f = block.select_one('form input[name="subid"]')
            if f and f.has_attr('value') and f['value'].isdigit():
                subid = f['value']
            price = safe_get_text(block.select_one('.game_area_purchase_price')) or ''
            name = safe_get_text(block.select_one('h1')) or ''
            if name or price or subid:
                game_details['packages'].append({'sub_id': subid, 'name': name, 'price': price, 'discount': None})

        for package in purchase_area.select('.game_purchase_sub, .game_area_purchase_sub'):
            pkg = {'sub_id': None, 'name': '', 'price': '', 'discount': None}
            if package.has_attr('data-ds-subid'): pkg['sub_id'] = package['data-ds-subid']
            elif package.has_attr('data-subid'):  pkg['sub_id'] = package['data-subid']
            name_elem = package.select_one('.game_purchase_sub_name, h1')
            price_elem = package.select_one('.game_purchase_price, .discount_final_price')
            disc_elem = package.select_one('.discount_pct')
            if name_elem:  pkg['name'] = safe_get_text(name_elem)
            if price_elem: pkg['price'] = safe_get_text(price_elem)
            if disc_elem:
                m = re.search(r'(\d+)%', safe_get_text(disc_elem))
                if m: pkg['discount'] = int(m.group(1))
            if pkg['name'] or pkg['price'] or pkg['sub_id']:
                game_details['packages'].append(pkg)

    # ---- Media links (modern list with titles)
    media_links_title = []
    for a in soup.select('#game_area_media_list li a[href]'):
        media_links_title.append({'title': safe_get_text(a), 'url': a['href']})

    # ---- ?This Game? (demo/media/trailer pages) -> parent app + capsule image
    parent_appid = None
    capsule_image_url = ''
    hdr = soup.select_one('#game_area_details h2')
    if hdr and re.search(r'^\s*This Game\s*$', safe_get_text(hdr), re.I):
        a = hdr.find_next('a', href=True)
        if a:
            m = APPID_PATH_RE.search(a['href'])
            if m:
                parent_appid = m.group(1)
                img = a.find('img', src=True)
                if img:
                    capsule_image_url = html.unescape(img['src'])

    # A product page can carry a "This Game" box that links back to itself -
    # Call of Duty, Civilization IV, The Ship and nine others in the 2009 set
    # do. is_media keys off parent_appid, so each of those real games was filed
    # as a media page: it emitted game_related (2620, 2620, 'media_page') and a
    # game_media row under a games row that the media branch then returned
    # without ever writing. Twelve games were lost that way.
    if parent_appid and appid and str(parent_appid) == str(appid):
        parent_appid = None
        capsule_image_url = ''

    # ---- Mod website (green button)
    mod_url = ''
    mod_a = soup.select_one('.game_area_purchase_button a.btn_green[href^="http"]')
    if mod_a and re.search(r'\bvisit the website\b', safe_get_text(mod_a), re.I):
        mod_url = mod_a['href']

    # ---- Rating via the badge image filename
    esrb_rating = extract_game_rating(details, html_text)

    # Modern media/trailer: either "This Game" block or "About this video" header
    is_media_modern = bool(parent_appid) or about_is_video

    # ---- Legacy (area=game) pages
    #
    # Everything above keys off the 2008/2009 ids, so on a 2005-2007 product
    # page it has found the header image and the screenshots and nothing more.
    # Parse that layout properly and fold the result into the same fields the
    # rest of the tool already reads.
    legacy: Dict = {}
    media_details: Dict = {}
    media_links: List[Tuple[str, str]] = []
    legacy_links: List[Dict] = []
    trailer_link_appids: List[str] = []
    mod_website = mod_url
    is_media_legacy = False
    legacy_kind = ''

    if not is_modern_format:
        legacy = parse_legacy_page(soup, html_text, title, appid)
        legacy_kind = legacy['legacy_kind']
        # The details "Title :" row is the product's own name. The page <title>
        # is the better source on a real capture but is generic ("Welcome to
        # Steam") on some saved ones, so prefer the row when they disagree.
        if legacy.get('legacy_title'):
            title = legacy['legacy_title']
        ld = legacy['legacy_details']
        legacy_links = legacy['legacy_links']
        trailer_link_appids = legacy['legacy_trailer_appids']

        # A trailer or video page is the one that lists Producer / Resolution
        # / Length under a "Media Details" heading.
        is_media_legacy = legacy_kind == 'media' or _is_media_page_bs4(soup)
        if is_media_legacy:
            media_details = legacy['legacy_media']

        for key in ('developer', 'publisher', 'developer_urls', 'publisher_urls',
                    'release_date', 'languages', 'genres', 'options'):
            if not game_details.get(key):
                game_details[key] = ld[key]
        if not game_details.get('packages'):
            game_details['packages'] = legacy['legacy_packages']

        if not about_html:
            about_html = legacy['legacy_about']
        if metascore is None:
            metascore = legacy['legacy_metascore']
        if not metascore_url:
            metascore_url = legacy['legacy_metascore_url']
        if not mod_website:
            mod_website = legacy['legacy_mod_url']

        # Two shapes, because the legacy and modern renderers want different
        # ones: (type, url) pairs for the trailer writer, and dicts with a
        # title for the games path.
        media_links = [(l['type'], l['url']) for l in legacy_links]
        if not media_links_title:
            media_links_title = [{'title': l['title'], 'url': l['url'], 'type': l['type']}
                                 for l in legacy_links]

    # A modern trailer page keeps the same facts the legacy "Media Details"
    # column did, just spread across the standard details block, so fill the
    # dict render_trailer_sql() reads from there. No length is published on
    # these pages; the resolution is in the download button or the title
    # ("- 720p", "HD video").
    if is_modern_format and about_is_video and not media_details:
        pubs = game_details.get('publisher') or []
        devs = game_details.get('developer') or []
        res = ''
        res_src = ' '.join([title, norm_ws(safe_get_text(soup.select_one('#game_area_purchase')))])
        m_res = re.search(r'\b(\d{3,4}p)\b', res_src, re.I)
        if m_res:
            res = m_res.group(1).lower()
        elif re.search(r'\bHD\b', res_src):
            res = 'HD'
        media_details = {
            'media_title': title,
            'producer': (pubs[0] if pubs else (devs[0] if devs else '')),
            'media_release_date': game_details.get('release_date'),
            'resolution': res,
            'length': '',
            'media_languages': game_details.get('languages') or [],
            'video_asset_path': f'gfx/apps/{appid}/' if appid else '',
        }

    return {
        'appid': appid,
        'title': title,
        'header_image_filename': header_img,
        'header_image_url': header_image_url,
        'screenshots_info': screenshots_info,
        'screenshot_urls': screenshot_urls,
        'metascore': metascore,
        'metascore_url': metascore_url,
        'about_html': about_html,
        'about_video_html': about_html if about_is_video else '',
        'media_links_title': media_links_title,
        'game_details': game_details,
        'sys_req_html': sys_req_html,
        'purchase_note_html': purchase_note_html,
        'trailer_appid': None,
        'esrb_rating': esrb_rating,
        'is_modern_format': is_modern_format,
        'is_media': is_media_modern or is_media_legacy,
        'media_kind': ('video' if about_is_video else
                       ('media' if parent_appid else
                        ('video' if is_media_legacy else None))),
        'parent_appid': parent_appid,
        'capsule_image_url': capsule_image_url,
        'mod_url': mod_website,
        # Legacy-only payloads. media_details / media_links are what
        # render_trailer_sql() consumes; linked_trailer_appids is what the
        # post-process pass turns into game_trailers rows.
        'media_details': media_details,
        'media_links': media_links,
        'legacy_links': legacy_links,
        'legacy_kind': legacy_kind,
        'linked_trailer_appids': trailer_link_appids,
    }



def parse_with_regex_only(html_text: str) -> Dict:
    def one(p, flags=0) -> Optional[str]:
        m = re.search(p, html_text, flags)
        return m.group(1) if m else None

    title = one(r'<title>(.*?)</title>', re.I | re.S) or ''
    title = re.sub(r'^\s*Steam\s*-\s*', '', html.unescape(title), flags=re.I).strip()

    appid = one(r'name=["\']AppId["\']\s+value=["\'](\d+)["\']', re.I)
    if not appid:
        m = re.search(r'gfx/apps/(\d+)/', html_text, flags=re.I)
        if m: appid = m.group(1)
    if not appid:
        m = re.search(r'[?&]AppId=(\d+)', html_text, flags=re.I)
        if m: appid = m.group(1)

    header_img = ''
    m = re.search(r'<div\s+class=["\']detail_brandArea["\'].*?<img[^>]+src=["\']([^"\']+)["\']', html_text, flags=re.I | re.S)
    if m:
        header_img = os.path.basename(m.group(1))

    screenshots: List[str] = []
    for m in re.finditer(r'class=["\']detail_screenArea["\'][\s\S]*?<img[^>]+src=["\']([^"\']+)["\']', html_text, flags=re.I):
        bn = os.path.basename(m.group(1))
        bn = re.sub(r'_thumb(\.jpg|\.jpeg|\.png)$', r'\1', bn, flags=re.I)
        screenshots.append(bn)
    screenshots = dedupe_preserve(screenshots)

    metascore = None
    m = re.search(r'class=["\']rightCol_2_top_mc["\'][^>]*>(\d{1,3})<', html_text, flags=re.I)
    if m:
        try: metascore = int(m.group(1))
        except: pass
    metascore_url = one(r'href=["\']([^"\']*metacritic\.com[^"\']*)["\']', re.I) or ''

    about = ''
    m = re.search(r'(About\s+the\s+Game).*?</div>\s*<p>(.*?)</p>', html_text, flags=re.I | re.S)
    if m:
        about = norm_ws(html.unescape(m.group(2)))

    # Media + Links
    media_links: List[Tuple[str, str]] = []
    media_block = re.search(r'id=["\']media_links_content["\'][\s\S]*?</div>\s*<script', html_text, flags=re.I)
    if media_block:
        block = media_block.group(0)
        for a in re.finditer(r'<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)</a>', block, flags=re.I | re.S):
            url = a.group(1)
            text = norm_ws(html.unescape(re.sub('<[^<]+?>', ' ', a.group(2))))
            media_links.append((classify_link(url, text), url))

    # Game details (approx)
    game_details = {'developer': [], 'publisher': [], 'developer_urls': [],
                    'publisher_urls': [], 'release_date': None, 'languages': [],
                    'genres': [], 'options': []}

    # Modern (2008/2009) layout. Same rows as the bs4 path - split the labelled
    # <p> on <br> and classify each row by the href it links to - so this
    # fallback is not limited to the older game_details_content markup.
    gd_modern = re.search(
        r'id=["\']game_area_details["\'][\s\S]*?<p>([\s\S]*?)</p>',
        html_text, flags=re.I)
    if gd_modern:
        for row in re.split(r'<br\s*/?>', gd_modern.group(1), flags=re.I):
            label = ''
            m_lbl = re.search(r'<b>([^<]*)</b>', row, flags=re.I)
            if m_lbl:
                label = re.sub(r'[:：]\s*$', '', norm_ws(html.unescape(m_lbl.group(1)))).strip()
            anchors = re.findall(r'<a[^>]+href=["\']([^"\']+)["\'][^>]*>([\s\S]*?)</a>', row, flags=re.I)
            claimed = False
            for href, inner in anchors:
                href = html.unescape(href)
                text = norm_ws(html.unescape(re.sub(r'<[^>]+>', ' ', inner)))
                if DEV_HREF_RE.search(href):
                    if text:
                        game_details['developer'].append(text)
                        game_details['developer_urls'].append(href)
                    claimed = True
                elif PUB_HREF_RE.search(href):
                    if text:
                        game_details['publisher'].append(text)
                        game_details['publisher_urls'].append(href)
                    claimed = True
                elif GENRE_HREF_RE.search(href):
                    if text:
                        game_details['genres'].append(text)
                    claimed = True
            if claimed:
                continue
            value = norm_ws(html.unescape(re.sub(r'<[^>]+>', ' ', re.sub(r'<b>[\s\S]*?</b>', ' ', row, flags=re.I))))
            if DETAIL_LABELS['developer'].match(label):
                game_details['developer'].extend(split_names(value))
            elif DETAIL_LABELS['publisher'].match(label):
                game_details['publisher'].extend(split_names(value))
            elif DETAIL_LABELS['genre'].match(label):
                game_details['genres'].extend(split_names(value))
            elif DETAIL_LABELS['release'].match(label):
                game_details['release_date'] = parse_release_date(value) or game_details['release_date']
            elif DETAIL_LABELS['languages'].match(label):
                game_details['languages'].extend(split_names(value))
        for key in ('developer', 'publisher', 'developer_urls', 'publisher_urls',
                    'languages', 'genres'):
            game_details[key] = dedupe_preserve(game_details[key])
        for spec in re.findall(r'class=["\']game_area_details_specs["\'][^>]*>([\s\S]*?)</div>', html_text, flags=re.I):
            t = norm_ws(html.unescape(re.sub(r'<[^>]+>', ' ', spec)))
            if t:
                game_details['options'].append(t)
        game_details['options'] = dedupe_preserve(game_details['options'])

    gd = re.search(r'id=["\']game_details_content["\'][\s\S]*?</div>\s*<script', html_text, flags=re.I)
    if gd:
        gdt = norm_ws(html.unescape(re.sub('<[^<]+?>', ' ', gd.group(0))))
        m = re.search(r'\bDeveloper\s*:\s*([^<\n]+)', gdt, flags=re.I)
        if m: game_details['developer'] = [norm_ws(x) for x in re.split(r',|;|\|', m.group(1)) if norm_ws(x)]
        m = re.search(r'\bPublisher\s*:\s*([^<\n]+)', gdt, flags=re.I)
        if m: game_details['publisher'] = [norm_ws(x) for x in re.split(r',|;|\|', m.group(1)) if norm_ws(x)]
        m = re.search(r'\bRelease\s*Date\s*:\s*([A-Za-z0-9, ]+)', gdt, flags=re.I)
        if m: game_details['release_date'] = parse_release_date(m.group(1).strip())
        m = re.search(r'\bLanguages\s*:\s*([A-Za-z0-9,\-\(\) ]+)', gdt, flags=re.I)
        if m: game_details['languages'] = [norm_ws(x) for x in m.group(1).split(',') if norm_ws(x)]
        opts = re.findall(r'(Single-player|Multi-player|Co-op|Valve Anti-Cheat(?: enabled)?|Friends enabled|Includes Source SDK|HDR available|Captions available|Steam Cloud|Steam Achievements)', gdt, flags=re.I)
        game_details['options'] = dedupe_preserve([re.sub(r'\s*enabled\s*$', '', o, flags=re.I).strip() for o in opts])

    is_media = _is_media_page_regex(html_text)
    parent_appid = _extract_parent_game_appid_regex(html_text) if is_media else None
    media_details = _extract_media_details_regex(html_text) if is_media else {}

    # System requirements
    sys_min = ''
    sys_rec = ''
    sys_block = re.search(r'id=["\']sys_req_content["\'][\s\S]*?</div>', html_text, flags=re.I)
    if sys_block:
        block = sys_block.group(0)
        m = re.search(r'<strong>\s*Minimum\s*:?\s*</strong>\s*([^<]+)', block, flags=re.I)
        if m: sys_min = norm_ws(html.unescape(m.group(1)))
        m = re.search(r'<strong>\s*Recommended\s*:?\s*</strong>\s*([^<]+)', block, flags=re.I)
        if m: sys_rec = norm_ws(html.unescape(m.group(1)))

    trailer_appid = None
    for pat in (r'appid=(\d+)', r'steam://run/(\d+)', r'/videos/(\d+)/', r'"trailerAppId"\s*:\s*"(\d+)"'):
        m = re.search(pat, html_text, flags=re.I)
        if m:
            trailer_appid = m.group(1)
            break

    return {
        'appid': appid, 'title': title,
        'header_image_filename': header_img,
        'screenshots': screenshots,
        'metascore': metascore, 'metascore_url': metascore_url,
        'about': about, 'media_links': media_links,
        'game_details': game_details,
        'sys_min': sys_min, 'sys_rec': sys_rec,
        'trailer_appid': trailer_appid,
        'is_media': is_media,
        'parent_appid': parent_appid,
        'media_details': media_details,
        # Trailer links, same key the bs4 path exposes, so render_sql_block()
        # and the post-process pass behave the same with or without bs4.
        'linked_trailer_appids': _legacy_trailer_appids_regex(html_text),
    }


def _legacy_trailer_appids_regex(html_text: str) -> List[str]:
    """AppIds of the trailers a legacy page links to, without bs4.

    Attribute order differs between the live pages (href first) and the saved
    captures (class first), so anchors are matched whole and then filtered.
    """
    own = None
    m_own = re.search(r'name=["\']AppId["\']\s+value=["\'](\d+)["\']', html_text, flags=re.I)
    if m_own:
        own = m_own.group(1)

    found: List[str] = []
    for m in re.finditer(r'<a\b[^>]*>', html_text, flags=re.I):
        tag = m.group(0)
        if not re.search(r'class=["\'][^"\']*\brightLink(?:_vid)?\b', tag, flags=re.I):
            continue
        if not re.search(r'ico_film', tag, flags=re.I):
            # The film icon sits in the <img> just after the tag; fall back to
            # accepting any internal area=game link.
            if not re.search(r'[?&]area=game', tag, flags=re.I):
                continue
        m_app = re.search(r'[?&]AppId=(\d+)', tag, flags=re.I)
        if m_app and m_app.group(1) != own:
            found.append(m_app.group(1))

    path, video_appid = parse_legacy_video(html_text)
    if video_appid and video_appid != own:
        found.append(video_appid)
    return dedupe_preserve(found)

def _extract_parent_game_appid_regex(html_text: str) -> Optional[str]:
    m = re.search(r'class=["\']rightLink_game["\'][^>]*>\s*<span[^>]*>\s*<img[^>]+>\s*</span>\s*</a>\s*', html_text, flags=re.I)
    # Simpler and more tolerant: scan any anchor with area=game&AppId=
    m = re.search(r'href=["\'][^"\']*area=game[^"\']*AppId=(\d+)[^"\']*["\']', html_text, flags=re.I)
    return m.group(1) if m else None

def _extract_media_details_regex(html_text: str) -> dict:
    res = {
        'media_title': '',
        'producer': '',
        'media_release_date': None,
        'media_languages': [],
        'resolution': '',
        'length': '',
        'video_asset_path': ''
    }
    # Title :
    m = re.search(r'<strong>\s*Title\s*:\s*</strong>\s*([^<]+)<', html_text, flags=re.I)
    if m:
        res['media_title'] = norm_ws(html.unescape(m.group(1)))
    if not res['media_title']:
        t = re.search(r'<title>(.*?)</title>', html_text, flags=re.I|re.S)
        if t:
            res['media_title'] = re.sub(r'^\s*Steam\s*-\s*', '', norm_ws(html.unescape(t.group(1))), flags=re.I)

    # Producer :
    m = re.search(r'<strong>\s*Producer\s*:\s*</strong>\s*([^<]+)<', html_text, flags=re.I)
    if m:
        res['producer'] = norm_ws(html.unescape(m.group(1)))

    # Release Date :
    m = re.search(r'<strong>\s*Release\s*Date\s*:\s*</strong>\s*([^<]+)<', html_text, flags=re.I)
    if m:
        res['media_release_date'] = parse_release_date(norm_ws(html.unescape(m.group(1))))

    # Languages :
    m = re.search(r'<strong>\s*Languages\s*:\s*</strong>\s*([^<]+)<', html_text, flags=re.I)
    if m:
        res['media_languages'] = [norm_ws(x) for x in html.unescape(m.group(1)).split(',') if norm_ws(x)]

    # Resolution / Length (from spec boxes)
    m = re.search(r'>\s*Resolution\s*:\s*</strong>\s*([0-9xX ]+)\s*<', html_text, flags=re.I)
    if m:
        res['resolution'] = norm_ws(m.group(1).replace('x ', 'x').replace(' x', 'x'))
    m = re.search(r'>\s*Length\s*:\s*</strong>\s*([0-9:]+)\s*<', html_text, flags=re.I)
    if m:
        res['length'] = m.group(1).strip()

    # SWF fileID path
    m = re.search(r'new\s+SWFObject\("vid_ctn\.swf\?fileID=([^"&]+)', html_text, flags=re.I)
    if m:
        res['video_asset_path'] = m.group(1).strip()

    return res

def _is_media_page_regex(html_text: str) -> bool:
    if re.search(r'class=["\']rightCol_2_top_media["\'][^>]*style=["\'][^"\']*display:\s*block', html_text, flags=re.I):
        return True
    if re.search(r'>\s*Media\s+Details\s*<', html_text, flags=re.I):
        return True
    if re.search(r'class=["\']menu_item_current["\']>\s*<a[^>]+area=media', html_text, flags=re.I):
        return True
    if re.search(r'<title>[^<]*Trailer[^<]*</title>', html_text, flags=re.I):
        return True
    return False

# "Download HD video", "Download Fullscreen HD version", "Watch HD video" -
# the 2009 store used Download for the ones it hosted a file for and Watch for
# the streamed ones, and both wordings appear across the same crawl.
# The 2009 age gate, by the ids its own markup uses. Some captures are a bare
# 2.8KB shell with none of them - no form, no description box, just the chrome -
# so the title is checked as well. It is localized, hence the alternation; the
# accented letters are matched loosely because the capture's encoding varies.
AGE_GATE_RE = re.compile(r'id="(?:col_agegate|agegate_description_box)"|'
                         r'<form[^>]+action="[^"]*agecheck', re.I)
AGE_GATE_TITLE_RE = re.compile(
    r'<title>[^<]*?(?:age verification|v.rification de l|verifica\s+et|'
    r'altersverifikation|verificaci.n de edad|leeftijdscontrole)', re.I)

MODERN_VIDEO_BTN_RE = re.compile(
    r'\b(?:download|watch)\b[^.]{0,40}?\b(?:video|trailer|fullscreen)\b', re.I)
MODERN_DEMO_BTN_RE = re.compile(r'\b(?:install|play|download)\s+demo\b|\badd\s+to\s+cart\b|\bbuy\b', re.I)


def classify_modern_media(soup) -> str:
    """'video', 'demo' or '' for a 2008/2009 /app/N page.

    The purchase block is what separates them, and it says so in as many words:
    a trailer offers "Download Fullscreen HD version" / "Download HD video",
    a demo offers "Install Demo", and anything else shows a price and a cart
    button. Title matching was the obvious alternative and is wrong often
    enough to matter - plenty of trailers are named after the game alone, and
    "Virtual Villagers - The Secret City Demo" matches /video/ on the word
    "Villagers" being nowhere near it but "Special Forces Units & Bonus
    Content" is DLC whose title says nothing either way.
    """
    if soup is None:
        return ''
    purchase = soup.select_one('#game_area_purchase')
    if purchase is not None:
        text = norm_ws(safe_get_text(purchase))
        if MODERN_DEMO_BTN_RE.search(text):
            return 'demo'
        if MODERN_VIDEO_BTN_RE.search(text):
            return 'video'
        # A price anywhere in the block means it is something being sold.
        if re.search(r'[$€£]\s*\d', text):
            return 'demo'

    # No purchase block to go on: a trailer page carries neither the product
    # header capsule nor system requirements, because it is not software.
    if soup.select_one('#game_area_header') is None and \
       soup.select_one('#game_area_sys_req, #game_area_sys_req_full') is None:
        return 'video'
    return ''


def parse_single_html(html_text: str) -> Dict:
    if BeautifulSoup is not None:
        try:
            return parse_with_bs4(html_text)
        except Exception:
            pass
    return parse_with_regex_only(html_text)

def _extract_parent_game_appid_bs4(soup) -> Optional[str]:
    # ?This Game? block shows a rightLink_game anchor to the parent game
    link = soup.select_one('a.rightLink_game[href*="area=game"][href*="AppId="]')
    if link and link.has_attr('href'):
        m = re.search(r'[?&]AppId=(\d+)', link['href'], flags=re.I)
        if m:
            return m.group(1)
    # Sometimes it?s a sibling <a> with class rightLink_gameTitle or similar
    for a in soup.select('a[href*="area=game"][href*="AppId="]'):
        m = re.search(r'[?&]AppId=(\d+)', a.get('href') or '', flags=re.I)
        if m:
            return m.group(1)
    return None

def _extract_media_details_bs4(soup, html_text: str) -> dict:
    """
    Parse the ?Media Details? sidebar:
      - Title, Producer, Release Date, Languages
      - Spec boxes: Resolution, Length
      - Video asset path (SWFObject fileID=gfx/apps/904/?)
    """
    res = {
        'media_title': '',
        'producer': '',
        'media_release_date': None,
        'media_languages': [],
        'resolution': '',
        'length': '',
        'video_asset_path': ''
    }

    # Title (prefer sidebar Title :  ...; fallback page title)
    lbl = soup.find(string=re.compile(r'^\s*Title\s*:\s*$', re.I))
    if lbl and getattr(lbl, 'parent', None):
        sib = lbl.parent.next_sibling
        if sib:
            res['media_title'] = norm_ws(html.unescape(str(sib))).strip(' :')
    if not res['media_title']:
        t = soup.find('title')
        if t:
            res['media_title'] = re.sub(r'^\s*Steam\s*-\s*', '', safe_get_text(t), flags=re.I).strip()

    # Producer :
    gd = soup.find(id=re.compile(r'^game_details_content$', re.I)) or soup.find(id=re.compile(r'^game_details$', re.I))
    if gd:
        gdt = gd.get_text(separator=' ', strip=True)
        m = re.search(r'\bProducer\s*:\s*([^<\n]+)', gdt, flags=re.I)
        if m:
            res['producer'] = norm_ws(m.group(1))

        m = re.search(r'\bRelease\s*Date\s*:\s*([A-Za-z0-9, ]+)', gdt, flags=re.I)
        if m:
            res['media_release_date'] = parse_release_date(m.group(1).strip())

        m = re.search(r'\bLanguages\s*:\s*([A-Za-z0-9,\-\(\) ]+)', gdt, flags=re.I)
        if m:
            langs = [norm_ws(x) for x in m.group(1).split(',') if norm_ws(x)]
            res['media_languages'] = langs

        # Spec boxes: Resolution / Length
        for box in gd.select('.rightCol_2_specBox'):
            txt = safe_get_text(box)
            if not txt:
                continue
            m = re.search(r'\bResolution\s*:\s*([0-9xX ]+)', txt, flags=re.I)
            if m:
                res['resolution'] = norm_ws(m.group(1).replace('x ', 'x').replace(' x', 'x'))
            m = re.search(r'\bLength\s*:\s*([0-9:]+)', txt, flags=re.I)
            if m:
                res['length'] = m.group(1).strip()

    # Video SWF / file path (e.g., fileID=gfx/apps/904/)
    m = re.search(r'new\s+SWFObject\("vid_ctn\.swf\?fileID=([^"&]+)', html_text, flags=re.I)
    if m:
        res['video_asset_path'] = m.group(1).strip()

    return res

def _is_media_page_bs4(soup) -> bool:
    # ?rightCol_2_top_media? is visible on media pages
    el = soup.select_one('.rightCol_2_top_media')
    if el and ('display: block' in (el.get('style') or '').lower()):
        return True
    # Or the sidebar header literally says ?Media Details?
    hdr = soup.find(string=re.compile(r'\bMedia\s+Details\b', re.I))
    if hdr:
        return True
    # Or the left menu highlights Videos
    cur = soup.select_one('.leftMenu_2 .menu_item_current a')
    if cur and 'area=media' in (cur.get('href') or ''):
        return True
    # Or the title looks like a trailer
    t = soup.find('title')
    if t and re.search(r'\bTrailer\b', safe_get_text(t), flags=re.I):
        return True
    return False


# ----------------- SQL rendering to MATCH YOUR FORMAT -----------------
def render_games_insert(entry: Dict) -> str:
    """
    Build the INSERT IGNORE INTO games ... VALUES (...) with dynamic columns:
    - Always include: app_id, title
    - Add metascore + metascore_url if present
    - Add trailer_app_id if present
    - Always include about_game_description, header_image_filename at the end
    Column order matches your sample.
    """
    appid = entry.get('appid') or ''
    title = entry.get('title') or ''
    metascore = entry.get('metascore')
    metascore_url = entry.get('metascore_url') or ''
    trailer = entry.get('trailer_appid')
    about = entry.get('about_html') or entry.get('about') or ''  # prefer full HTML
    header_img = entry.get('header_image_filename') or ''

    cols = ['app_id', 'title']
    vals = [appid, f"'{sql_escape(title)}'"]

    if metascore is not None:
        cols += ['metascore', 'metascore_url']
        vals += [str(metascore), f"'{sql_escape(metascore_url)}'"]

    if trailer and str(trailer).isdigit():
        cols += ['trailer_app_id']
        vals += [str(trailer)]

    cols += ['about_game_description', 'header_image_filename']
    vals += [f"'{sql_escape(about)}'", f"'{sql_escape(header_img)}'"]

    return (
        "INSERT IGNORE INTO games (" + ", ".join(cols) + ") \n"
        "VALUES (" + ", ".join(vals) + ");\n"
    )

def render_trailer_sql(entry: Dict) -> str:
    """
    Build inserts for trailer/media pages:
      - Link to parent game in game_trailers
      - Trailer record with details
      - Trailer languages
      - Media links (using trailer_app_id as app_id for consistency)
    """
    trailer_id = entry.get('appid') or ''
    if not trailer_id:
        return ''
    md = entry.get('media_details') or {}
    title = md.get('media_title') or (entry.get('title') or '')
    producer = md.get('producer') or ''
    release_date = md.get('media_release_date')
    resolution = md.get('resolution') or ''
    length = md.get('length') or ''
    video_asset_path = md.get('video_asset_path') or ''
    header_img = entry.get('header_image_filename') or ''
    languages = md.get('media_languages') or []
    parent_appid = entry.get('parent_appid')
    media_links = entry.get('media_links') or []

    out = []
    out.append(f"-- Trailer: {sql_escape(title)} (Media App ID: {trailer_id})")

    # Link to the parent game if known (app_id = game, trailer_app_id = this
    # media). Written as a deferred token, not an insert: game_trailers has a
    # foreign key onto trailers(trailer_app_id) and this row is inserted below,
    # so the insert came *before* the row it pointed at and the link was lost
    # on any server that enforces the constraint. The post-process pass appends
    # the resolved links once every trailers row in the file exists.
    if parent_appid and str(parent_appid).isdigit() and str(parent_appid) != str(trailer_id):
        out.append(trailer_link_token(str(parent_appid), str(trailer_id)))

    # Trailer master record
    rd = f"'{release_date}'" if release_date else "NULL"
    out.append(
        "INSERT IGNORE INTO trailers (trailer_app_id, title, producer, release_date, resolution, length, header_image_filename, video_asset_path)\n"
        f"VALUES ({trailer_id}, '{sql_escape(title)}', '{sql_escape(producer)}', {rd}, '{sql_escape(resolution)}', '{sql_escape(length)}', '{sql_escape(header_img)}', '{sql_escape(video_asset_path)}');\n"
    )

    # Trailer languages
    if languages:
        out.append("INSERT IGNORE INTO trailer_languages (trailer_app_id, language_id, audio_support) VALUES ")
        vals = [f"({trailer_id}, (SELECT id FROM languages WHERE name = '{sql_escape(lang)}'), '{language_audio_support(lang)}')"
                for lang in languages]
        out.append(",\n".join(vals) + ";\n")

    # Trailer languages, keyed to the trailer rather than a game.
    # The trailer's own sidebar links - project website, forum, and the
    # producer's site - go in trailer_links. They cannot go in media_links,
    # whose app_id references games(app_id): a trailer has no games row, so
    # every one of those inserts was being dropped on the foreign key.
    link_rows: List[Tuple[str, str, str]] = []
    for link in (entry.get('legacy_links') or []):
        if link.get('type') in ('video', 'critic', 'news', 'updates', 'media'):
            continue
        if link.get('url'):
            link_rows.append((link['type'], link['url'], link.get('title') or ''))
    if not link_rows:
        link_rows = [(lt, url, '') for (lt, url) in media_links
                     if lt not in ('video', 'critic', 'news', 'updates', 'media')]
    producer_url = md.get('producer_url') or ''
    if producer_url:
        link_rows.append(('producer_website', producer_url, producer))

    seen_links = set()
    deduped_links = []
    for lt, url, link_title in link_rows:
        if (lt, url) in seen_links:
            continue
        seen_links.add((lt, url))
        deduped_links.append((lt, url, link_title))

    if deduped_links:
        out.append("INSERT IGNORE INTO trailer_links (trailer_app_id, link_type, url, title) VALUES ")
        vals = [f"({trailer_id}, '{sql_escape(lt)}', '{sql_escape(url)}', {sql_str(t)})"
                for (lt, url, t) in deduped_links]
        out.append(",\n".join(vals) + ";\n")

    return "\n".join(out) + "\n"

def render_sql_block(entry: Dict) -> str:
    appid = entry.get('appid') or ''
    title = entry.get('title') or ''
    if not appid or not title:
        return ''

    # Media/demo/trailer pages
    if entry.get('is_media'):
        # A trailer is a trailer whichever storefront served it. Routing the
        # 2008/2009 ones here as well is what finally puts them in trailers and
        # game_trailers; they used to become a game_media row under the parent
        # and nothing else, so a crawl of 2023 modern URLs produced 927 media
        # rows, zero trailers and zero links. render_trailer_sql also copes
        # with a trailer whose parent is unknown, which the modern branch below
        # cannot: it dropped those pages entirely.
        if entry.get('media_kind') == 'video':
            return render_trailer_sql(entry)

        # Modern media/trailer pages (About this video / This Game)
        if entry.get('is_modern_format'):
            parent_appid = entry.get('parent_appid')
            if not (parent_appid and str(parent_appid).isdigit()):
                # If we can't find a parent, do not emit a partial row
                return ''
            media_type = entry.get('media_kind') or 'media'
            desc_html = entry.get('about_video_html') or entry.get('about_html') or ''
            capsule_fn = os.path.basename(entry.get('capsule_image_url') or '') or ''
            capsule_sql = "NULL" if not capsule_fn else f"'{sql_escape(capsule_fn)}'"

            out: List[str] = []
            out.append(f"-- Media for parent App ID {parent_appid} (from page App ID: {appid})")

            # Link parent-child for traceability
            out.append(
                f"INSERT IGNORE INTO game_related (app_id, related_app_id, relation_type) "
                f"VALUES ({parent_appid}, {appid}, 'media_page');"
            )

            # Record the media entry under the parent game
            out.append(
                "INSERT IGNORE INTO game_media (app_id, media_type, description_html, capsule_image_filename) VALUES "
                f"({parent_appid}, '{sql_escape(media_type)}', '{sql_escape(desc_html)}', {capsule_sql});"
            )

            # Persist any media links list (with titles) under the parent app.
            # The column is media_links.title, not link_title, and link_type is
            # NOT NULL - so every one of these inserts used to fail outright.
            media_links_title = entry.get('media_links_title') or []
            if media_links_title:
                out.append("INSERT IGNORE INTO media_links (app_id, link_type, url, title) VALUES ")
                vals = [f"({parent_appid}, '{sql_escape(m.get('type') or classify_link(m['url'], m.get('title') or ''))}', "
                        f"'{sql_escape(m['url'])}', {sql_str(m.get('title'))})"
                        for m in media_links_title if m.get('url')]
                out.append(",\n".join(vals) + ";\n")

            out.append("")
            return "\n".join(out)

        # Legacy media/trailer page (old markup) -> use existing trailer writer
        return render_trailer_sql(entry)

    details = entry.get('game_details') or {}
    devs = details.get('developer') or []
    pubs = details.get('publisher') or []
    dev_urls = details.get('developer_urls') or []
    pub_urls = details.get('publisher_urls') or []
    release_date = details.get('release_date')
    languages = details.get('languages') or []
    options = details.get('options') or []
    packages = details.get('packages') or []
    genres = details.get('genres') or []

    sys_req_html = entry.get('sys_req_html') or ''
    purchase_note_html = entry.get('purchase_note_html') or ''
    media_links_title = entry.get('media_links_title') or []
    screenshots_info = entry.get('screenshots_info') or []
    esrb_rating = entry.get('esrb_rating')

    # Use full HTML description in games insert
    entry_for_games_insert = dict(entry)
    entry_for_games_insert['about'] = entry.get('about_html') or ''
    out: List[str] = []
    out.append(f"-- {sql_escape(title)} (App ID: {appid})")
    out.append(render_games_insert(entry_for_games_insert))

    # Developers/publishers are not written here. The lookup rows need an id
    # and the full set of names is only known once every page has been
    # parsed, so each reference is emitted as a token and postprocess_ids()
    # turns it into a number once the crawl is done. The rows it inserts also
    # carry the store URL, which used to be written to developer_urls /
    # publisher_urls - tables the schema does not define, and with one row per
    # name x url combination rather than per pair.

    # game_details (include rating if available)
    dev_id = name_token('DEV', devs[0], dev_urls[0] if dev_urls else '') if devs else "NULL"
    pub_id = name_token('PUB', pubs[0], pub_urls[0] if pub_urls else '') if pubs else "NULL"
    rd = f"'{release_date}'" if release_date else "NULL"
    rating = f"'{sql_escape(esrb_rating)}'" if esrb_rating else "NULL"
    out.append(
        "\nINSERT IGNORE INTO game_details (app_id, developer_id, publisher_id, release_date, game_rating) \n"
        f"VALUES ({appid}, {dev_id}, {pub_id}, {rd}, {rating});\n"
    )

    # Genres
    if genres:
        for g in genres:
            out.append(f"INSERT IGNORE INTO genres (name) VALUES ('{sql_escape(g)}');")
        out.append("INSERT IGNORE INTO game_genres (app_id, genre_id) VALUES ")
        vals = [f"({appid}, (SELECT id FROM genres WHERE name = '{sql_escape(g)}'))" for g in genres]
        out.append(",\n".join(vals) + ";\n")

    # Languages
    if languages:
        out.append("INSERT IGNORE INTO game_languages (app_id, language_id, audio_support) VALUES ")
        vals = [f"({appid}, (SELECT id FROM languages WHERE name = '{sql_escape(lang)}'), '{language_audio_support(lang)}')"
                for lang in languages]
        out.append(",\n".join(vals) + ";\n")

    # System requirements HTML (store as a single 'full_html' row)
    if sys_req_html:
        out.append(
            "INSERT IGNORE INTO system_requirements (app_id, requirement_type, other_notes) VALUES \n"
            f"({appid}, 'full_html', '{sql_escape(sys_req_html)}');\n"
        )

    # Purchase note
    if purchase_note_html:
        out.append(
            "INSERT IGNORE INTO game_purchase_notes (app_id, note_html) VALUES "
            f"({appid}, '{sql_escape(purchase_note_html)}');"
        )

    # Media + Links: the website, forum, manual and trailer links from the
    # sidebar. media_links.link_type is NOT NULL and the title column is
    # called title, so the old (app_id, link_title, url) insert could never
    # have been applied.
    link_rows = []
    for m in media_links_title:
        if not m.get('url'):
            continue
        link_rows.append((
            m.get('type') or classify_link(m['url'], m.get('title') or ''),
            m['url'],
            m.get('title') or '',
        ))
    mod_url = entry.get('mod_url') or ''
    if mod_url and mod_url not in {u for (_t, u, _ti) in link_rows}:
        # On a mod page the install button and the sidebar "visit the website"
        # entry are usually the same URL; only record it again if it is not.
        link_rows.append(('mod_website', mod_url, 'Mod website'))

    seen_links = set()
    if link_rows:
        vals = []
        for lt, url, link_title in link_rows:
            if (lt, url) in seen_links:
                continue
            seen_links.add((lt, url))
            vals.append(f"({appid}, '{sql_escape(lt)}', '{sql_escape(url)}', {sql_str(link_title)})")
        if vals:
            out.append("INSERT IGNORE INTO media_links (app_id, link_type, url, title) VALUES ")
            out.append(",\n".join(vals) + ";\n")

    # Trailers this page links to. game_trailers.trailer_app_id references
    # trailers(trailer_app_id), and the trailer's own page may not have been
    # crawled yet - or at all - so the pair is written as a token and resolved
    # by the post-process pass once every trailers row in the file is known.
    for trailer_appid in (entry.get('linked_trailer_appids') or []):
        if str(trailer_appid).isdigit() and str(trailer_appid) != str(appid):
            out.append(trailer_link_token(str(appid), str(trailer_appid)))

    # Screenshots: filenames + derived image_ids
    if screenshots_info:
        out.append("INSERT IGNORE INTO screenshots (app_id, filename, sort_order) VALUES ")
        vals = [f"({appid}, '{sql_escape(s['filename'])}', {i})" for i, s in enumerate(screenshots_info)]
        out.append(",\n".join(vals) + ";\n")

        ids = [s['id'] for s in screenshots_info if s.get('id')]
        if ids:
            out.append("INSERT IGNORE INTO screenshot_ids (app_id, image_id) VALUES ")
            out.append(",\n".join(f"({appid}, '{sid}')" for sid in ids) + ";\n")

    # Options -> game_options
    for opt in options:
        out.append(
            "INSERT IGNORE INTO game_options (app_id, option_name, option_value) VALUES "
            f"({appid}, '{sql_escape(opt)}', 'enabled');"
        )

    # Packages
    if packages:
        out.append("-- Package information")
        for pkg in packages:
            sub_id = pkg.get('sub_id') or 'NULL'
            pkg_name = sql_escape(pkg.get('name') or '')
            price = sql_escape(pkg.get('price') or '')
            discount = pkg.get('discount') or 'NULL'
            out.append(
                "INSERT IGNORE INTO game_packages (app_id, sub_id, package_name, price, discount_percent) VALUES "
                f"({appid}, {sub_id if str(sub_id).isdigit() else 'NULL'}, '{pkg_name}', '{price}', {discount});"
            )

    # If present, record ?This Game? parent link for regular pages (rare)
    parent_appid = entry.get('parent_appid')
    if parent_appid and str(parent_appid).isdigit():
        out.append(
            f"INSERT IGNORE INTO game_related (app_id, related_app_id, relation_type) "
            f"VALUES ({appid}, {parent_appid}, 'parent');"
        )

    out.append("")
    return "\n".join(out)



# ----------------- developer / publisher id post-process -----------------
#
# game_details.developer_id and publisher_id are foreign keys into developers
# and publishers, so the dump has to carry a number. Writing a correlated
# (SELECT id FROM developers WHERE name = '...') per row means every row pays
# for a lookup at import time and silently stores NULL when the name does not
# match exactly.
#
# The crawl instead writes a token carrying the name (and the store URL) hex
# encoded, so no amount of quoting or non-ASCII in a studio name can break the
# surrounding SQL. postprocess_ids() then runs over the finished file: it
# collects every distinct name, numbers them in sorted order so re-running the
# same corpus yields the same ids, writes the two lookup tables into the file
# header, and replaces each token with its id.

NAME_TOKEN_RE = re.compile(r'@@(DEV|PUB):([0-9a-fA-F]*):([0-9a-fA-F]*)@@')

# A product page links to its trailers by AppId, but game_trailers.trailer_app_id
# references trailers(trailer_app_id) and the trailer's own page is a separate
# URL that may be crawled later in the run, later in a resumed run, or never.
# Each link is therefore written as a one-line token and resolved at the end,
# when every trailers row in the file is known.
TRAILER_TOKEN_RE = re.compile(r'^@@TRAILERLINK:(\d+):(\d+)@@$', re.M)

TRAILER_ROW_RE = re.compile(
    r'INSERT IGNORE INTO trailers \([^)]*\)\s*\nVALUES \((\d+),', re.I)

GAME_ROW_RE = re.compile(
    r'INSERT IGNORE INTO games \([^)]*\)\s*\nVALUES \((\d+),', re.I)

LOOKUP_MARKER = "-- Data extraction begins"

# How many VALUES rows to put in one lookup INSERT.
LOOKUP_BATCH = 200


def name_token(kind: str, name: str, url: str = '') -> str:
    """Placeholder for a developer/publisher id, resolved after the crawl."""
    return '@@%s:%s:%s@@' % (
        kind,
        name.encode('utf-8').hex(),
        (url or '').encode('utf-8').hex(),
    )


def trailer_link_token(app_id: str, trailer_app_id: str) -> str:
    """Placeholder for one game_trailers row, resolved after the crawl."""
    return '@@TRAILERLINK:%s:%s@@' % (app_id, trailer_app_id)


def _lookup_insert(table: str, rows: List[Tuple[int, str, str]]) -> List[str]:
    out: List[str] = []
    for start in range(0, len(rows), LOOKUP_BATCH):
        chunk = rows[start:start + LOOKUP_BATCH]
        vals = []
        for rid, name, url in chunk:
            url_sql = f"'{sql_escape(url)}'" if url else 'NULL'
            vals.append(f"({rid}, '{sql_escape(name)}', {url_sql})")
        out.append(
            f"INSERT IGNORE INTO {table} (id, name, website) VALUES\n"
            + ",\n".join(vals) + ";\n"
        )
    return out


def postprocess_ids(sql_path: str) -> Tuple[int, int]:
    """Resolve the developer/publisher name tokens in a generated .sql file.

    Returns (developer count, publisher count). Safe to run twice: a file with
    no tokens left is returned unchanged.
    """
    with io.open(sql_path, 'r', encoding='latin-1', errors='ignore') as f:
        text = f.read()

    # kind -> name -> url (first non-empty URL seen for that name wins)
    found: Dict[str, Dict[str, str]] = {'DEV': {}, 'PUB': {}}
    for m in NAME_TOKEN_RE.finditer(text):
        kind = m.group(1)
        try:
            name = bytes.fromhex(m.group(2)).decode('utf-8', 'replace')
            url = bytes.fromhex(m.group(3)).decode('utf-8', 'replace')
        except ValueError:
            continue
        name = norm_ws(name)
        if not name:
            continue
        if name not in found[kind] or (url and not found[kind][name]):
            found[kind][name] = url

    if not found['DEV'] and not found['PUB']:
        return (0, 0)

    ids: Dict[str, Dict[str, int]] = {'DEV': {}, 'PUB': {}}
    rows: Dict[str, List[Tuple[int, str, str]]] = {'DEV': [], 'PUB': []}
    for kind in ('DEV', 'PUB'):
        for i, name in enumerate(sorted(found[kind], key=lambda s: s.lower()), start=1):
            ids[kind][name] = i
            rows[kind].append((i, name, found[kind][name]))

    def resolve(m) -> str:
        kind = m.group(1)
        try:
            name = norm_ws(bytes.fromhex(m.group(2)).decode('utf-8', 'replace'))
        except ValueError:
            return 'NULL'
        return str(ids[kind].get(name, 'NULL'))

    text = NAME_TOKEN_RE.sub(resolve, text)

    block = ["-- Developer and publisher lookup tables.",
             "-- Ids are assigned by the post-process pass, sorted by name, and are what",
             "-- game_details.developer_id / publisher_id reference.",
             ""]
    block += _lookup_insert('developers', rows['DEV'])
    block += _lookup_insert('publishers', rows['PUB'])
    block_text = "\n".join(block) + "\n"

    if LOOKUP_MARKER in text:
        text = text.replace(LOOKUP_MARKER, block_text + LOOKUP_MARKER, 1)
    else:
        text = block_text + text

    tmp = sql_path + '.tmp'
    with io.open(tmp, 'w', encoding='latin-1', errors='ignore') as f:
        f.write(text)
    os.replace(tmp, sql_path)
    return (len(rows['DEV']), len(rows['PUB']))


def postprocess_trailer_links(sql_path: str) -> Tuple[int, int]:
    """Turn the trailer-link tokens into game_trailers rows.

    Returns (rows written, links dropped). A link is dropped when either end
    has no row anywhere in the file - the trailer page or the parent game was
    outside the URL list, or its capture failed - because both columns are
    foreign keys and the row would be rejected at import. Those links are not
    lost: the sidebar entry they came from is already recorded in media_links
    with link_type 'video', and a trailer page keeps its own trailers row.
    """
    with io.open(sql_path, 'r', encoding='latin-1', errors='ignore') as f:
        text = f.read()

    pairs = TRAILER_TOKEN_RE.findall(text)
    if not pairs:
        return (0, 0)

    known_trailers = {m.group(1) for m in TRAILER_ROW_RE.finditer(text)}
    # game_trailers.app_id is a foreign key onto games as well, and a trailer
    # page names its parent whether or not that game was in the URL list, so
    # the parent has to be checked the same way the trailer is.
    known_games = {m.group(1) for m in GAME_ROW_RE.finditer(text)}

    resolved = []
    dropped = 0
    seen = set()
    for app_id, trailer_app_id in pairs:
        if trailer_app_id not in known_trailers or app_id not in known_games:
            dropped += 1
            continue
        if (app_id, trailer_app_id) in seen:
            continue
        seen.add((app_id, trailer_app_id))
        resolved.append((app_id, trailer_app_id))

    # Drop the token lines wherever they sat, then append the real rows at the
    # end of the file so every trailers row they reference already exists.
    text = TRAILER_TOKEN_RE.sub('', text)
    text = re.sub(r'\n{3,}', '\n\n', text)

    if resolved:
        block = ["",
                 "-- Game-to-trailer links, resolved after the crawl.",
                 "-- Emitted last because game_trailers references trailers(trailer_app_id).",
                 ""]
        for start in range(0, len(resolved), LOOKUP_BATCH):
            chunk = resolved[start:start + LOOKUP_BATCH]
            block.append(
                "INSERT IGNORE INTO game_trailers (app_id, trailer_app_id) VALUES\n"
                + ",\n".join(f"({a}, {t})" for a, t in chunk) + ";\n"
            )
        text = text.rstrip("\n") + "\n" + "\n".join(block)

    tmp = sql_path + '.tmp'
    with io.open(tmp, 'w', encoding='latin-1', errors='ignore') as f:
        f.write(text)
    os.replace(tmp, sql_path)
    return (len(resolved), dropped)


def count_unlinked_trailers(sql_path: str) -> int:
    """Trailers in the file that no product page links to.

    A trailer reached only from the Videos index has no game pointing at it,
    so it ends up with a trailers row and no game_trailers row. Worth
    reporting: it usually means the game's own page was not in the URL list.
    """
    with io.open(sql_path, 'r', encoding='latin-1', errors='ignore') as f:
        text = f.read()
    trailers = {m.group(1) for m in TRAILER_ROW_RE.finditer(text)}
    linked = set()
    for m in re.finditer(r'INSERT IGNORE INTO game_trailers \(app_id, trailer_app_id\) VALUES\n(.*?);',
                         text, flags=re.S):
        linked.update(t for _a, t in re.findall(r'\((\d+), (\d+)\)', m.group(1)))
    return len(trailers - linked)


# ----------------- language / genre normalisation -----------------
#
# Wayback holds the same product page captured from a dozen localized stores,
# and the details block is translated along with everything else, so the crawl
# comes back with 150 distinct "languages" for about 20 real ones: English,
# Anglais, Ingles, Englisch, Inglese and the Japanese store's rendering of it.
# game_languages.language_id is resolved by name against the languages table,
# which holds the English names only, so every localized spelling silently
# became a NULL id. Genres have the same problem on a smaller scale.
#
# The canonical spellings here are the ones in sql/steam_games_2007_schema.sql,
# including its "Chinese (Simplified)" - the grabber emitted "Simplified
# Chinese", so even the untranslated English captures failed that lookup.

LANGUAGE_ALIASES = {
    'English': ('english', 'anglais', 'ingles', 'englisch', 'inglese', '英語', '英文'),
    'French': ('french', 'francais', 'frances', 'franzosisch', 'francese',
               'francuski', '法文', 'フランス語'),
    'German': ('german', 'allemand', 'aleman', 'alemao', 'deutsch', 'deutsche',
               'tedesco', 'niemiecki', '德文', 'ドイツ語'),
    # 'włoski' is listed with its Polish ł: NFKD treats that as a letter in its
    # own right, not an accented l, so stripping combining marks leaves it be.
    'Italian': ('italian', 'italiano', 'italien', 'italienisch', 'włoski',
                '義大利文', 'イタリア語'),
    'Spanish': ('spanish', 'espagnol', 'espanol', 'spanisch', 'spagnolo',
                'hiszpanski', 'espanhol', '西班牙文', 'スペイン語'),
    'Polish': ('polish', 'polaco', 'polonais', 'polacco', 'polski', 'ポーランド語'),
    'Russian': ('russian', 'russe', 'ruso', 'russo', 'russisch', 'ロシア語'),
    'Japanese': ('japanese', 'japonais', 'japones', 'japanisch', '日本語', '日本語'),
    'Dutch': ('dutch', 'neerlandais', 'holandes', 'neerlandes', 'olandese',
              'niederlandisch', 'オランダ語'),
    'Korean': ('korean', 'coreano', 'coreen', 'koreanisch', '한국어'),
    'Portuguese': ('portuguese', 'portugais', 'portugues', 'portoghese',
                   'portugiesisch', 'ポルトガル語'),
    'Swedish': ('swedish', 'suedois', 'sueco', 'schwedisch', 'svedese'),
    'Finnish': ('finnish', 'finnois', 'finlandes', 'finnisch', 'finlandese'),
    'Danish': ('danish', 'danois', 'danes', 'danisch', 'dinamarques', 'danese'),
    'Norwegian': ('norwegian', 'norvegien', 'noruego', 'noruegues', 'norwegisch'),
    'Czech': ('czech', 'tcheque', 'checo', 'tschechisch', 'ceco', 'cesky'),
    'Hungarian': ('hungarian', 'hongrois', 'hungaro', 'ungarisch', 'ungherese'),
    'Thai': ('thai', 'tailandes', 'thailandisch'),
    'Slovak': ('slovak', 'slovakian', 'slovaque', 'eslovaco'),
    'Chinese (Simplified)': ('simplified chinese', 'chinois simplifie',
                             'chino simplificado', 'chines simplificado',
                             'chinese simplified', '简体中文', '中国語（簡体字）'),
    'Chinese (Traditional)': ('traditional chinese', 'chinois traditionnel',
                              'chino tradicional', 'chines tradicional',
                              'chinese traditional', '繁體中文', '中国語（繁体字）'),
}

GENRE_ALIASES = {
    'Action': ('action', 'accion', 'accao', 'azione', 'gry akcji', 'aktion',
               'acao', '動作', 'アクション'),
    'Strategy': ('strategy', 'strategie', 'strategia', 'estrategia', '策略',
                 'ストラテジー'),
    'Adventure': ('adventure', 'aventura', 'aventure', 'avventura', 'abenteuer',
                  'przygodowe', 'アドベンチャー'),
    'Indie': ('indie', 'independant', 'independiente', 'produtor independente',
              'niezalezne', 'independente'),
    'Casual': ('casual', 'casual game', 'petits jeux', 'proste gry',
               'gelegenheitsspiele', 'カジュアル'),
    'Racing': ('racing', 'course automobile', 'wyścigi', 'carreras', 'corrida',
               'corridas', 'corse', 'rennspiel', 'レース'),
    'Sports': ('sports', 'sport', 'deportes', 'desporto', 'sportowe', 'スポーツ'),
    'Simulation': ('simulation', 'simulacao', 'simuladores', 'symulacje',
                   'simulazione', '模擬'),
    'RPG': ('rpg', 'jeux de role', 'juego de rol', 'rollenspiel'),
    'Massively Multiplayer': ('massively multiplayer', 'mmo', 'mmog',
                              'multijugador en linea', 'multijoueur en ligne'),
    'Family Gaming': ('family gaming', 'juegos en familia'),
}

# Footnote rows the details block lists alongside the real entries. They are
# not languages and must not become rows.
NON_LANGUAGE_KEYS = frozenset({
    'languages with full audio support',
    'all with full audio support',
    'jezyki z pelna obsluga audio',
    'idiomas con soporte de audio completo',
    'langues avec support audio complet',
    '音声吹き替え対応言語',
    '具備完整音效支援的語言',
    'securom',
    'text only',
    'subtitles',
    'full audio',
})

# Trailing qualifiers that describe the entry rather than name a language.
_QUALIFIER_RE = re.compile(
    r'\s*\((?:text only|subtitles?|full audio|all with full audio support|'
    r'[^)]*audio[^)]*)\)\s*$', re.I)

# The same qualifiers, read for what they say instead of thrown away. The list
# on a product page marks each language with how far the localization goes, and
# folding "German (text only)" onto plain "German" loses the only record of it.
_AUDIO_SUPPORT_VALUES = ('unknown', 'full', 'subtitles', 'text_only')


def language_audio_support(raw: str) -> str:
    """How far the localization goes for one raw language cell.

    'full' when the page says so outright or marks the row with the asterisk
    that its "* = full audio support" footnote defines, 'subtitles' or
    'text_only' for the two weaker forms, and 'unknown' when the page says
    nothing - which is most of the corpus, since the qualifier only appears
    once a title ships more than one audio track.
    """
    s = _recover_mojibake(raw)
    if re.search(r'\*+\s*$', s):
        return 'full'
    m = _QUALIFIER_RE.search(s)
    if not m:
        return 'unknown'
    q = m.group(0).strip(' ()').lower()
    if 'text only' in q:
        return 'text_only'
    if q.startswith('subtitle'):
        return 'subtitles'
    if 'audio' in q:
        return 'full'
    return 'unknown'


def _recover_mojibake(s: str) -> str:
    """Undo UTF-8 that was read back as latin-1, repeatedly if need be.

    The grabber does all its I/O in latin-1 to stay byte-transparent, so a
    capture saved as UTF-8 arrives as 'InglÃ©s' - and a couple of pages went
    through the round trip twice.

    The round trip is its own test: a correctly decoded name re-encodes to
    latin-1 bytes that are not valid UTF-8 ('Inglés' ends 0x73 0xE9 0x73, and a
    lone 0xE9 is not a UTF-8 sequence), so the decode throws and the original
    stands. Only text that really was UTF-8 read as latin-1 survives it. An
    earlier version guarded on seeing 'Ã' or 'Â' first, which covered the
    Western spellings and silently missed every CJK one - '英語' mojibakes to
    'è\\x8b±èª\\x9e', which contains neither.
    """
    for _ in range(3):
        try:
            candidate = s.encode('latin-1').decode('utf-8')
        except (UnicodeEncodeError, UnicodeDecodeError):
            break
        if candidate == s:
            break
        s = candidate
    return s


def _canon_key(raw: str) -> str:
    """Lookup key: mojibake recovered, qualifiers and accents stripped."""
    s = _recover_mojibake(raw)
    s = s.replace(' ', ' ')
    s = re.sub(r'\s*\*+\s*$', '', s)        # the "* = full audio" footnote mark
    s = _QUALIFIER_RE.sub('', s)
    s = norm_ws(s).strip(' .,;:')
    # Strip accents so francais/français and ingles/inglés share one key. CJK
    # is left alone: decomposition would not help and NFKD keeps it intact.
    s = ''.join(c for c in unicodedata.normalize('NFKD', s)
                if not unicodedata.combining(c))
    return s.lower()


def _build_alias_index(table: Dict[str, Tuple[str, ...]]) -> Dict[str, str]:
    index = {}
    for canonical, aliases in table.items():
        index[_canon_key(canonical)] = canonical
        for alias in aliases:
            index[_canon_key(alias)] = canonical
    return index


_LANGUAGE_INDEX = _build_alias_index(LANGUAGE_ALIASES)
_GENRE_INDEX = _build_alias_index(GENRE_ALIASES)


def canonical_names(raw: str, kind: str = 'language') -> List[str]:
    """Canonical name(s) for one stored value; [] when it is not one at all.

    Returns a list because a few captures run two languages into one cell
    ("English. French"), and because dropping a footnote row has to be
    expressible.
    """
    index = _LANGUAGE_INDEX if kind == 'language' else _GENRE_INDEX
    out: List[str] = []
    # Split only on separators that cannot occur inside a name we know of.
    for part in re.split(r'\s*[.;/]\s+|\s*,\s*', _recover_mojibake(raw)):
        key = _canon_key(part)
        if not key:
            continue
        if kind == 'language' and (key in NON_LANGUAGE_KEYS or
                                   any(k in key for k in ('full audio support',
                                                          'obsluga audio',
                                                          'securom',
                                                          '音効支援',
                                                          '対応言語'))):
            continue
        name = index.get(key)
        if name is None and kind == 'language' and len(key) > 24:
            # Nothing this long is the name of a language - the longest here is
            # "Chinese (Traditional)" at 21 - but the footnote line under the
            # list ("languages with full audio support", and its translations)
            # routinely is. Two of those survive as mojibake no round trip can
            # repair, because the capture itself holds a byte sequence that is
            # not valid UTF-8, so they cannot be matched by name.
            continue
        if name is None:
            name = norm_ws(_recover_mojibake(part))
        if name and name not in out:
            out.append(name)
    return out


_LANG_STMT_RE = re.compile(
    r'INSERT IGNORE INTO (game_languages|trailer_languages) '
    r'\((app_id|trailer_app_id), language_id, audio_support\) VALUES \n(.*?);\n',
    re.S)
_LANG_ROW_RE = re.compile(
    r'\((\d+), \(SELECT id FROM languages WHERE name = \'(.*?)\'\), '
    r'\'(unknown|full|subtitles|text_only)\'\)')

_GENRE_STMT_RE = re.compile(
    r'INSERT IGNORE INTO game_genres \(app_id, genre_id\) VALUES \n(.*?);\n',
    re.S)
_GENRE_ROW_RE = re.compile(
    r'\((\d+), \(SELECT id FROM genres WHERE name = \'(.*?)\'\)\)')
_GENRE_SEED_RE = re.compile(
    r'INSERT IGNORE INTO genres \(name\) VALUES \(\'(.*?)\'\);\n')


def postprocess_lookup_names(sql_path: str) -> Dict[str, int]:
    """Fold localized language and genre spellings onto the canonical names.

    Rewrites the name inside each lookup subquery in place, drops footnote
    rows, de-duplicates the rows that collapse onto one another, and seeds the
    languages table with every name used so the dump imports against a schema
    whose seed list is shorter than the crawl needs.
    """
    with io.open(sql_path, 'r', encoding='latin-1', errors='ignore') as f:
        text = f.read()

    stats = {'languages_rewritten': 0, 'languages_dropped': 0,
             'genres_rewritten': 0, 'language_names': 0}
    used_languages: List[str] = []
    unmapped: Dict[str, int] = {}

    def rewrite_rows(body, row_re, kind, template, counter_key):
        rows, seen = [], set()
        for m in row_re.finditer(body):
            owner, raw = m.group(1), m.group(2)
            # Language rows carry the audio-support qualifier the parser read
            # off the page; genre rows have no third group and ignore it.
            support = m.group(3) if row_re.groups >= 3 else ''
            names = canonical_names(raw.replace("''", "'"), kind)
            if not names:
                if kind == 'language':
                    stats['languages_dropped'] += 1
                continue
            for name in names:
                index = _LANGUAGE_INDEX if kind == 'language' else _GENRE_INDEX
                if _canon_key(name) not in index:
                    unmapped[name] = unmapped.get(name, 0) + 1
                if name != raw.replace("''", "'"):
                    stats[counter_key] += 1
                if kind == 'language' and name not in used_languages:
                    used_languages.append(name)
                key = (owner, name)
                if key in seen:
                    continue
                seen.add(key)
                rows.append(template.format(owner=owner, name=sql_escape(name),
                                            support=support))
        return rows

    def lang_sub(m):
        table, column, body = m.group(1), m.group(2), m.group(3)
        rows = rewrite_rows(body, _LANG_ROW_RE, 'language',
                            "({owner}, (SELECT id FROM languages WHERE name = '{name}'), '{support}')",
                            'languages_rewritten')
        if not rows:
            return ''
        return (f"INSERT IGNORE INTO {table} ({column}, language_id, audio_support) VALUES \n"
                + ",\n".join(rows) + ";\n")

    def genre_sub(m):
        rows = rewrite_rows(m.group(1), _GENRE_ROW_RE, 'genre',
                            "({owner}, (SELECT id FROM genres WHERE name = '{name}'))",
                            'genres_rewritten')
        if not rows:
            return ''
        return ("INSERT IGNORE INTO game_genres (app_id, genre_id) VALUES \n"
                + ",\n".join(rows) + ";\n")

    text = _LANG_STMT_RE.sub(lang_sub, text)
    text = _GENRE_STMT_RE.sub(genre_sub, text)

    # The standalone "INSERT IGNORE INTO genres (name)" seeds have to follow
    # the same mapping or the junction rows point at names that do not exist.
    def genre_seed_sub(m):
        names = canonical_names(m.group(1).replace("''", "'"), 'genre')
        if not names:
            return ''
        return "".join(f"INSERT IGNORE INTO genres (name) VALUES ('{sql_escape(n)}');\n"
                       for n in names)

    text = _GENRE_SEED_RE.sub(genre_seed_sub, text)
    text = re.sub(r'\n{3,}', '\n\n', text)

    # Seed every language the crawl actually used. The schema ships 19 names
    # and this corpus needs Czech, Hungarian and Slovak on top of them.
    if used_languages:
        block = ["", "-- Languages used by this dump, folded onto one spelling each.",
                 "INSERT IGNORE INTO languages (name) VALUES",
                 ",\n".join(f"('{sql_escape(n)}')" for n in sorted(used_languages)) + ";",
                 ""]
        marker = LOOKUP_MARKER
        if marker in text:
            text = text.replace(marker, "\n".join(block) + "\n" + marker, 1)
        else:
            text = "\n".join(block) + "\n" + text
        stats['language_names'] = len(used_languages)

    with io.open(sql_path, 'w', encoding='latin-1', errors='ignore') as f:
        f.write(text)

    if unmapped:
        worst = sorted(unmapped.items(), key=lambda kv: -kv[1])[:10]
        sys.stderr.write("[WARN] names with no canonical mapping, left as-is: "
                         + ", ".join(f"{n} x{c}" for n, c in worst) + "\n")
    stats['unmapped'] = len(unmapped)
    return stats


_ORPHAN_TABLES = ('game_related', 'game_media', 'media_links', 'game_genres',
                  'game_languages', 'screenshots', 'screenshot_ids',
                  'game_options', 'game_purchase_notes', 'system_requirements',
                  'game_details', 'game_packages')


def postprocess_orphan_rows(sql_path: str) -> int:
    """Drop rows whose app_id has no games row anywhere in the file.

    A demo or media page names its parent game whether or not that game was in
    the URL list. Those rows reference games(app_id), so on import they are
    rejected - silently, because INSERT IGNORE downgrades a foreign key error
    to a warning, which is the worst of both worlds: the dump looks like it
    applied cleanly and the rows are not there. Dropping them here makes the
    loss visible and countable instead.
    """
    with io.open(sql_path, 'r', encoding='latin-1', errors='ignore') as f:
        text = f.read()

    games = {m.group(1) for m in GAME_ROW_RE.finditer(text)}
    if not games:
        return 0
    dropped = 0

    statement_re = re.compile(
        r'(INSERT IGNORE INTO (?:' + '|'.join(_ORPHAN_TABLES) + r')'
        r' \(app_id[^)]*\)\s*(?:VALUES)?\s*\n?)(.*?);\n', re.S)
    row_head_re = re.compile(r'\s*\((\d+)[,)]')

    def scrub(m):
        nonlocal dropped
        head, body = m.group(1), m.group(2)
        kept = []
        for row in re.split(r',\n(?=\s*\()', body):
            ref = row_head_re.match(row)
            if ref and ref.group(1) not in games:
                dropped += 1
                continue
            kept.append(row.rstrip().rstrip(';'))
        if not kept:
            return ''
        return head + ",\n".join(kept) + ";\n"

    text = statement_re.sub(scrub, text)
    text = re.sub(r'\n{3,}', '\n\n', text)
    with io.open(sql_path, 'w', encoding='latin-1', errors='ignore') as f:
        f.write(text)
    return dropped


def postprocess_sql(sql_path: str) -> Dict[str, int]:
    """Run every post-crawl resolution pass over a generated .sql file."""
    dev_n, pub_n = postprocess_ids(sql_path)
    links_n, dropped_n = postprocess_trailer_links(sql_path)
    names = postprocess_lookup_names(sql_path)
    orphans = postprocess_orphan_rows(sql_path)
    out = {
        'developers': dev_n,
        'publishers': pub_n,
        'trailer_links': links_n,
        'trailer_links_dropped': dropped_n,
        'trailers_unlinked': count_unlinked_trailers(sql_path),
        'orphan_rows_dropped': orphans,
    }
    out.update(names)
    return out


# ----------------- fetching -----------------
_DEFAULT_SESSION = None
_DEFAULT_UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Python/3.9 WaybackParser"

def _get_session():
    global _DEFAULT_SESSION
    if _DEFAULT_SESSION is None:
        s = requests.Session()
        s.headers.update({"User-Agent": _DEFAULT_UA, "Accept": "text/html,*/*;q=0.8"})
        _DEFAULT_SESSION = s
    return _DEFAULT_SESSION

def _is_content_decoding_error(exc: Exception) -> bool:
    """True for "Received response with content-encoding: gzip, but failed to decode it"."""
    name = type(exc).__name__
    if name in ('ContentDecodingError', 'DecodeError'):
        return True
    return 'content-encoding' in str(exc).lower()


def _fetch_raw_body(sess, url: str, timeout: float) -> Optional[bytes]:
    """Body bytes with the transparent content decoding turned off.

    A few Wayback captures are served as "Content-Encoding: gzip" over a body
    that is not gzip, so the normal path raises "Error -3 while decompressing
    data: incorrect header check". That is deterministic, so retrying only
    burned the rate limit five times and then skipped the page. Read the bytes
    undecoded instead and gunzip them only if they really do start with the
    gzip magic.
    """
    r = sess.get(url, timeout=timeout, allow_redirects=True, stream=True)
    try:
        if r.status_code != 200:
            return None
        data = r.raw.read(decode_content=False)
    finally:
        r.close()
    if not data:
        return None
    if data[:2] == b'\x1f\x8b':
        try:
            data = gzip.decompress(data)
        except OSError:
            pass  # mislabelled the other way round; use it as it came
    return data


def fetch_url(url: str, timeout: float = 20.0, max_retries: int = 5, backoff: float = 1.5) -> Optional[str]:
    if requests is None:
        raise RuntimeError("Missing dependency: requests. Install with: pip install requests")

    sess = _get_session()
    err = None
    for i in range(max_retries):
        _acquire_rate_slot()  # <-- enforce 6 per 8s, globally
        try:
            r = sess.get(url, timeout=timeout, allow_redirects=True)
            if r.status_code == 200 and r.content:
                return r.content.decode('latin-1', errors='ignore')
            if r.status_code in (429, 503):
                time.sleep(backoff * (i + 1))
                continue
        except Exception as e:
            err = e
            if _is_content_decoding_error(e):
                try:
                    data = _fetch_raw_body(sess, url, timeout)
                except Exception as e2:
                    err = e2
                    data = None
                if data:
                    return data.decode('latin-1', errors='ignore')
                break  # same bad body every time; no point spending more slots
            time.sleep(backoff * (i + 1))
    sys.stderr.write(f"[WARN] Failed to fetch {url}: {err or 'HTTP ' + str(getattr(r,'status_code', 'n/a'))}\n")
    return None


# ----------------- main -----------------
def main():
    ap = argparse.ArgumentParser(description="Parse Steam Wayback product pages (URL list) to MySQL SQL matching sample format.")
    ap.add_argument("input_txt", help="Text file with one Wayback URL per line")
    ap.add_argument("output_sql", help="Output .sql file path")
    ap.add_argument("--cache_dir", default="", help="Optional: directory to cache raw HTML by AppId")
    # The SOURCE line is relative to the directory mysql is run from, and the
    # dump lands here in tools/storefront_grabber/, so walk back up to sql/
    # instead of naming a bare file that is not next to the dump.
    ap.add_argument("--schema_file", default="../../sql/steam_games_2007_schema.sql",
                    help="Schema file referenced in the header SOURCE line")
    ap.add_argument("--no-postprocess", dest="postprocess", action="store_false",
                    help="Leave the developer/publisher name tokens unresolved "
                         "(run postprocess_dev_pub_ids.py on the file later)")
    ap.add_argument("--no-images", dest="images", action="store_false",
                    help="Parse and write SQL only - skip downloading header "
                         "images, screenshots and capsules into gfx/apps/. The "
                         "SQL stores filenames either way, so the dump is "
                         "identical and the crawl is far faster.")
    ap.set_defaults(postprocess=True, images=True)
    args = ap.parse_args()

    if args.cache_dir:
        os.makedirs(args.cache_dir, exist_ok=True)

    # Derive failure logs next to the output SQL
    base_out, _ = os.path.splitext(args.output_sql)
    failed_images_path = base_out + "_failed_images.txt"
    failed_pages_path = base_out + "_failed_pages.txt"

    # Small helper to append to page failure log
    def _log_page_fail(reason: str, url: str):
        try:
            with io.open(failed_pages_path, "a", encoding="latin-1", errors="ignore") as ff:
                ts = time.strftime("%m/%d/%Y %H:%M:%S")
                ff.write(f"[{ts}] PAGE FAIL\t{reason}\t{url}\n")
        except Exception:
            pass

    # Header (match sample: title lines + SOURCE + generated timestamp)
    now_str = time.strftime("%m/%d/%Y %H:%M:%S")
    header = [
        "-- Steam Games 2007-2009 Data",
        "-- Extracted from Wayback Machine archives",
        f"-- Generated: {now_str}",
        "",
        f"SOURCE {args.schema_file};",
        "",
        "-- Data extraction begins",
        ""
    ]

    total = 0
    written = 0

    # Open output SQL and stream results as we parse (and while we download images)
    with io.open(args.output_sql, 'w', encoding='latin-1', errors='ignore') as f_out, \
         io.open(args.input_txt, 'r', encoding='latin-1', errors='ignore') as f_in:

        # write header immediately
        f_out.write("\n".join(header) + "\n")
        f_out.flush()

        for raw in f_in:
            url = raw.strip()
            if not url or url.startswith("#"):
                continue
            total += 1

            # Wayback timestamp from page URL (for image fallbacks)
            wb_ts = None
            m_ts = re.search(r'/web/(\d{14})', url)
            if m_ts:
                wb_ts = m_ts.group(1)

            # ----- CACHE READ (try by AppID from URL path OR query first) -----
            appid_hint = extract_appid_from_input_url(url)
            if not appid_hint:
                m_qs = re.search(r'[?&]AppId=(\d+)', url, flags=re.I)
                if m_qs:
                    appid_hint = m_qs.group(1)

            html_text = None
            cache_path = None
            if args.cache_dir and appid_hint:
                cache_path = os.path.join(args.cache_dir, f"{appid_hint}.html")
                if os.path.isfile(cache_path):
                    try:
                        html_text = io.open(cache_path, 'r', encoding='latin-1', errors='ignore').read()
                    except Exception:
                        html_text = None

            # ----- FETCH if not cached -----
            if html_text is None:
                html_text = fetch_url(url)
                if not html_text:
                    _log_page_fail("fetch_failed", url)
                    sys.stderr.write(f"[SKIP] No HTML for {url}\n")
                    continue

            # An age-gated product only serves its page once the visitor has
            # answered the date-of-birth form, so a capture taken from a cold
            # session is the gate itself. It parses cleanly and writes a games
            # row titled "<Game> - Age Verification" with no description, no
            # system requirements and no price, which is worse than no row at
            # all: everything downstream then treats the gate as the product.
            if AGE_GATE_RE.search(html_text) or AGE_GATE_TITLE_RE.search(html_text):
                _log_page_fail("age_gate_capture", url)
                sys.stderr.write(f"[SKIP] Age-verification capture, not the product page: {url}\n")
                continue

            # ----- PARSE -----
            data = parse_single_html(html_text)

            # Fallback: get appid from the input URL if parser couldn't find it
            if not data.get('appid'):
                a_from_url = extract_appid_from_input_url(url)
                if a_from_url:
                    data['appid'] = a_from_url

            # ----- CACHE WRITE (always attempt to cache using final appid) -----
            final_appid = data.get('appid') or appid_hint
            if args.cache_dir and final_appid:
                final_cache_path = os.path.join(args.cache_dir, f"{final_appid}.html")
                try:
                    # Write if not present or empty/tiny
                    needs_write = True
                    if os.path.exists(final_cache_path):
                        try:
                            if os.path.getsize(final_cache_path) > 200:
                                needs_write = False
                        except Exception:
                            needs_write = True
                    if needs_write:
                        io.open(final_cache_path, 'w', encoding='latin-1', errors='ignore').write(html_text)
                except Exception:
                    # best-effort cache; ignore failures
                    pass

            if not data.get('appid') or not (data.get('title') or '').strip():
                _log_page_fail("parse_missing_appid_or_title", url)
                sys.stderr.write(f"[WARN] Missing appid/title for {url}\n")
                continue

            # ----- WRITE SQL FIRST -----
            block = render_sql_block(data)
            if not block:
                _log_page_fail("empty_sql_block", url)
                sys.stderr.write(f"[WARN] Parsed empty for {url}\n")
                continue

            f_out.write(block + ("\n" if not block.endswith("\n") else ""))
            f_out.flush()
            written += 1

            # ----- DOWNLOAD ASSETS (skips if already present) -----
            #
            # The SQL only ever stores filenames, so skipping the downloads
            # changes nothing about the dump - it just leaves gfx/apps/ empty.
            # Worth skipping when re-running only for the metadata, since the
            # images are the bulk of the crawl's requests and wall time.
            if not args.images:
                continue

            app_id = data['appid']
            download_dir = f"gfx/apps/{app_id}"
            os.makedirs(download_dir, exist_ok=True)

            # Header -> save as header.jpg
            if data.get('header_image_url'):
                download_image(
                    data['header_image_url'],
                    f"{download_dir}/header.jpg",
                    wayback_ts=wb_ts,
                    fail_log_file=failed_images_path
                )

            # Screenshots -> download full + _thumb
            for s in data.get('screenshots_info', []):
                fn = s.get('filename')
                tfn = s.get('thumb_filename')
                src = s.get('src') or ''
                if not fn or not tfn:
                    continue
                # full
                full_url = re.sub(r'_thumb(\.\w+)$', r'\1', src, flags=re.I)
                download_image(
                    full_url,
                    f"{download_dir}/{fn}",
                    wayback_ts=wb_ts,
                    fail_log_file=failed_images_path
                )
                # thumb
                thumb_url = re.sub(r'(\.\w+)$', r'_thumb\1', full_url, flags=re.I)
                download_image(
                    thumb_url,
                    f"{download_dir}/{tfn}",
                    wayback_ts=wb_ts,
                    fail_log_file=failed_images_path
                )

            # If this is a demo/media page with a parent ?This Game?, also fetch the capsule into parent dir
            if data.get('is_media') and data.get('parent_appid') and data.get('capsule_image_url'):
                pdir = f"gfx/apps/{data['parent_appid']}"
                os.makedirs(pdir, exist_ok=True)
                cap_name = os.path.basename(re.sub(r'[?#].*$', '', data['capsule_image_url'])) or 'capsule.jpg'
                download_image(
                    data['capsule_image_url'],
                    f"{pdir}/{cap_name}",
                    wayback_ts=wb_ts,
                    fail_log_file=failed_images_path
                )

    # Resolve the deferred tokens now that the whole corpus has been seen:
    # developer/publisher ids plus the two lookup tables, then the
    # game-to-trailer links.
    if args.postprocess:
        stats = postprocess_sql(args.output_sql)
        sys.stdout.write(
            "Lookup tables: {developers} developers, {publishers} publishers, "
            "{language_names} languages\n"
            "Trailer links: {trailer_links} written, {trailer_links_dropped} dropped "
            "(either end not in this run), {trailers_unlinked} trailers nothing links to\n"
            "Normalised names: {languages_rewritten} language rows, {genres_rewritten} "
            "genre rows folded onto one spelling each; {languages_dropped} footnote rows "
            "dropped, {unmapped} names with no mapping\n"
            "Orphans: {orphan_rows_dropped} rows dropped whose app has no games row "
            "in this dump\n"
            .format(**stats))

    sys.stdout.write(f"Processed URLs: {total}, wrote entries: {written}\n")


if __name__ == "__main__":
    main()
