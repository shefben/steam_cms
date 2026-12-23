#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Parse the Steam store app / subscription pages downloaded by
wayback_store_grabber.py (and wayback_missing_grabber.py) into SQL for the CMS.

Page layouts handled (all detected per page, no flags needed):
  legacy   2006-2007  steampowered.com/v/index.php?area=game|package , storefront v2
  v4       2008-2010  store.steampowered.com (col_center_* / game_area_details)
                      and steampowered.com/v/index.php?area=app|sub
  v5       2010-2013  store.steampowered.com (details_block / tab_row / apphub)

App kinds: game, demo, video (trailer / movie pages), mod (HL1 / HL2 mods), dlc.

Passes
------
  1. parse every page (multi-process; results cached in parse_cache.sqlite3 so
     a re-run only re-parses changed files)
  2. cross-reference:
       - demo / video parents   (steam://install/<demo> and trailer links on the
                                  game page, "This Game" box, title matching)
       - sub contents           (sub page list, else the purchase boxes on app pages)
       - sub details            (genre / developer / publisher / languages / specs
                                  taken from the member apps when the sub page has none,
                                  e.g. 2007 package pages that only list apps + prices)
       - subs that were never captured themselves but appear on app pages
       - legacy genre ids -> English names learned from English pages
  3. developers / publishers de-duplicated after everything is parsed, then all
     SQL is written with the canonical names.

Output (new folder, default ./parsed_store_pages; only files this script made are replaced)
  01_developers_publishers.sql   every developer + publisher, de-duplicated (load first)
  02_store_archive_apps.sql      games, game_details, genres, languages, sysreqs,
                                 screenshots, links, specs, packages, related apps,
                                 trailers / game_trailers / trailer_languages / trailer_links,
                                 link tables for every name on a page: game_developers (role
                                 developer / producer), game_publishers, game_franchises,
                                 trailer_developers / trailer_publishers / trailer_genres,
                                 rarer sections: app_page_notes (legal, notice, promo, drm,
                                 purchase_offer), game_purchase_notes, app_press_reviews,
                                 app_awards, game_rating_descriptors, app_platforms,
                                 system_requirements_other_os (Mac / Linux), game_dlc
  03_store_archive_subs.sql      subs, sub_apps, sub_dates, sub_developers, sub_publishers,
                                 sub_genres, sub_languages, sub_language_notes, sub_specs,
                                 sub_categories, sub_franchises, sub_page_notes (description,
                                 legal, purchase_offer, drm, notice, promo), sub_ratings,
                                 sub_rating_descriptors

Apps that are only named on another page (DLC lists, trailer links, package contents)
get a minimal record too, flagged page_not_captured in parse_report.tsv.
Check coverage with audit_store_parse.py (samples pages and lists anything not extracted).
  04_store_cms.sql               store_apps, app_categories, app_links, store_free_items,
                                 subscriptions, subscription_apps (INSERT IGNORE: rows
                                 already curated in the CMS are never changed)
  flash_videos.txt               <flv url> <TAB> <appid>, one per line
  parse_report.tsv               one line per page: kind, layout, language, issues
  non_english_pages.txt          pages captured in another language (localized text
                                 such as descriptions is not imported from them)
  missing_images.txt             referenced images not present in <cms>/images/gfx
  developer_publisher_near_duplicates.txt   names differing only by Inc./Ltd./... (not merged)

Load order: 01, 02, 03, 04 (after sql/steam_games_2007_schema.sql and
sql/steam_subs_2009_schema.sql; the CREATE TABLE IF NOT EXISTS statements those
need are repeated at the top of 02/03 so the files also load on their own).

Stdlib only. Python 3.8+.
"""

import argparse
import html as htmlmod
import json
import os
import re
import sqlite3
import sys
import time
import unicodedata
from collections import Counter, defaultdict
from concurrent.futures import ProcessPoolExecutor, as_completed
from html.parser import HTMLParser
from urllib.parse import parse_qs, quote, unquote, unquote_plus, urljoin, urlparse

PARSER_VERSION = 37
SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
CMS_ROOT = os.path.abspath(os.path.join(SCRIPT_DIR, "..", ".."))
OUT_MARKER = ".parse_wayback_store_pages"

# =============================================================================
# Minimal DOM on top of html.parser (bs4 is not available here)
# =============================================================================
VOID = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta",
        "param", "source", "track", "wbr"}
AUTOCLOSE_SAME = {"p", "li", "option", "dt", "dd"}


class Node:
    __slots__ = ("tag", "attrs", "children", "parent", "start", "inner_start", "inner_end", "end")

    def __init__(self, tag, attrs, parent, start, inner_start):
        self.tag, self.attrs, self.parent = tag, attrs, parent
        self.children = []
        self.start, self.inner_start = start, inner_start
        self.inner_end = self.end = None

    def get(self, k, d=""):
        return self.attrs.get(k, d)

    @property
    def classes(self):
        return set(self.attrs.get("class", "").split())

    def iter(self, tag=None):
        stack = [self]
        while stack:
            n = stack.pop()
            if tag is None or n.tag == tag:
                yield n
            stack.extend(reversed([c for c in n.children if isinstance(c, Node)]))

    def text(self, br="\n"):
        out, stack = [], [self]
        while stack:
            n = stack.pop()
            if isinstance(n, str):
                out.append(n)
                continue
            if n.tag in ("script", "style"):
                continue
            if n.tag == "br":
                out.append(br)
                continue
            if n.tag in ("p", "div", "li", "tr", "h1", "h2", "h3", "h4") and out and not out[-1].endswith("\n"):
                out.append(br if br == "\n" else " ")
            stack.extend(reversed(n.children))
        return "".join(out)


class Doc(HTMLParser):
    def __init__(self, raw):
        super().__init__(convert_charrefs=True)
        self.raw = raw
        self.lines = [0] + [m.end() for m in re.finditer("\n", raw)]
        self.root = Node("#root", {}, None, 0, 0)
        self.stack = [self.root]
        try:
            self.feed(raw)
            self.close()
        except Exception:
            pass
        for n in self.stack:
            if n.inner_end is None:
                n.inner_end = n.end = len(raw)
        self.ids, self.cls = defaultdict(list), defaultdict(list)
        for n in self.root.iter():
            if n.inner_end is None:
                n.inner_end = n.end = n.inner_start
            i = n.attrs.get("id")
            if i:
                self.ids[i].append(n)
            for c in n.classes:
                self.cls[c].append(n)

    def _pos(self):
        line, col = self.getpos()
        return self.lines[line - 1] + col

    def handle_starttag(self, tag, attrs):
        start = self._pos()
        inner = start + len(self.get_starttag_text() or "")
        top = self.stack[-1]
        if tag in AUTOCLOSE_SAME and top.tag == tag:
            self._close_to(len(self.stack) - 1, start)
        elif tag in ("td", "th") and top.tag in ("td", "th"):
            self._close_to(len(self.stack) - 1, start)
        elif tag == "tr":
            for i in range(len(self.stack) - 1, 0, -1):
                if self.stack[i].tag == "tr":
                    self._close_to(i, start)
                    break
                if self.stack[i].tag in ("table", "tbody"):
                    break
        a = {k.lower(): (v or "") for k, v in attrs}
        n = Node(tag, a, self.stack[-1], start, inner)
        self.stack[-1].children.append(n)
        if tag in VOID:
            n.inner_end = n.end = inner
        else:
            self.stack.append(n)

    def handle_startendtag(self, tag, attrs):
        start = self._pos()
        inner = start + len(self.get_starttag_text() or "")
        n = Node(tag, {k.lower(): (v or "") for k, v in attrs}, self.stack[-1], start, inner)
        n.inner_end = n.end = inner
        self.stack[-1].children.append(n)

    def _close_to(self, idx, pos, endpos=None):
        for n in self.stack[idx:]:
            n.inner_end = pos
            n.end = endpos if endpos is not None else pos
        del self.stack[idx:]

    def handle_endtag(self, tag):
        pos = self._pos()
        for i in range(len(self.stack) - 1, 0, -1):
            if self.stack[i].tag == tag:
                gt = self.raw.find(">", pos)
                self._close_to(i, pos, gt + 1 if gt >= 0 else pos)
                return
            if tag in ("td", "tr", "table", "li", "ul") and self.stack[i].tag == "table" and tag != "table":
                return

    def handle_data(self, d):
        self.stack[-1].children.append(d)

    # --- helpers -----------------------------------------------------------
    def by_id(self, i):
        return self.ids.get(i, [])

    def first_id(self, i):
        v = self.ids.get(i)
        return v[0] if v else None

    def by_class(self, c):
        return self.cls.get(c, [])

    def inner_html(self, n):
        return self.raw[n.inner_start:n.inner_end] if n is not None else ""

    def outer_html(self, n):
        return self.raw[n.start:n.end] if n is not None else ""


# =============================================================================
# Small text helpers
# =============================================================================
def norm(s):
    s = (s or "").replace("\xa0", " ")
    return re.sub(r"\s+", " ", s).strip()


def clean_name(s):
    s = norm(htmlmod.unescape(s or ""))
    return s.strip(" ,;|")


MONEY_RE = re.compile(r"(?:(?P<cur1>[$£€¥]|R\$|USD|EUR|GBP|руб\.?|pуб\.?)\s*)?(?P<num>\d{1,3}(?:[.,\s]\d{3})*(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?)\s*(?P<cur2>[€£$]|руб\.?|pуб\.?|USD|EUR)?")


def parse_money(s):
    """Return (raw, value(float|None), currency) for the first price-looking token."""
    raw = norm(s)
    if not raw:
        return "", None, ""
    if re.search(r"(?<!\w)(free|gratis|gratuit|gratuito|gratuita|kostenlos|ücretsiz|бесплатно|darmowe|darmowa|"
                 r"ilmainen|zdarma|ingyenes|免费|免費|無料|무료|ฟรี|δωρεάν|безплатно|free to play)(?!\w)", raw, re.I) \
            and not re.search(r"\d", raw):
        return raw, 0.0, ""
    for m in MONEY_RE.finditer(raw):
        cur = (m.group("cur1") or m.group("cur2") or "").strip()
        num = m.group("num")
        if not cur and not re.search(r"[.,]\d{2}$", num):
            continue
        n = num.replace(" ", "")
        if re.search(r",\d{1,2}$", n):           # 9,99 / 1.299,99
            n = n.replace(".", "").replace(",", ".")
        else:
            n = n.replace(",", "")
        try:
            return raw, float(n), {"$": "USD", "€": "EUR", "£": "GBP"}.get(cur, cur)
        except ValueError:
            continue
    return raw, None, ""


def strip_query(u):
    return re.sub(r"[?#].*$", "", u or "")


def basename_noquery(u):
    return os.path.basename(strip_query(u))


def abs_url(page_url, href):
    href = (href or "").strip()
    if not href or href.startswith(("javascript:", "#", "mailto:")):
        return ""
    if "%metacritic_url%" in href or "%" in href and re.search(r"%[a-z_]+%", href):
        return ""
    try:
        return urljoin(page_url or "http://store.steampowered.com/", href)
    except ValueError:
        return href


def drop_tracking(u):
    """Remove snr / cc / l params so the same link from different captures compares equal."""
    if not u:
        return u
    p = urlparse(u)
    if not p.query:
        return u
    q = [kv for kv in p.query.split("&") if kv and kv.split("=")[0].lower() not in ("snr", "cc", "l", "s")]
    return p._replace(query="&".join(q)).geturl()


ENGLISH_WORDS = set("the and of to a in you is for with your on as it are be this an by or from that "
                    "all can new will game play into world each their more its has have".split())


def looks_english(text):
    words = re.findall(r"[A-Za-z']+|[^\x00-\x7f]", text or "")
    if len(words) < 6:
        return True
    non_ascii = sum(1 for w in words if not w.isascii())
    if non_ascii > len(words) * 0.08:
        return False
    eng = sum(1 for w in words if w.lower() in ENGLISH_WORDS)
    return eng >= max(2, len(words) * 0.06)


# =============================================================================
# Language / dates
# =============================================================================
PULLDOWN_LANG = {
    "language": "english", "ภาษา": "thai", "idioma": "spanish", "dil": "turkish",
    "語言": "tchinese", "språk": "swedish", "sprache": "german", "язык": "russian",
    "langue": "french", "言語": "japanese", "limbă": "romanian", "语言": "schinese",
    "lingua": "italian", "език": "bulgarian", "język": "polish", "γλώσσα": "greek",
    "nyelv": "hungarian", "언어": "korean", "kieli": "finnish", "jazyk": "czech",
    "taal": "dutch", "sprog": "danish", "мова": "ukrainian",
}

MONTHS = {
    "english": ["jan", "feb", "mar", "apr", "may", "jun", "jul", "aug", "sep", "oct", "nov", "dec"],
    "german": ["jan", "feb", "mär|mar|maer", "apr", "mai", "jun", "jul", "aug", "sep", "okt", "nov", "dez"],
    "french": ["janv", "févr|fevr|fév", "mars", "avr", "mai", "juin", "juil", "août|aout", "sept", "oct", "nov", "déc|dec"],
    "spanish": ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"],
    "portuguese": ["jan", "fev", "mar", "abr", "mai", "jun", "jul", "ago", "set", "out", "nov", "dez"],
    "brazilian": ["jan", "fev", "mar", "abr", "mai", "jun", "jul", "ago", "set", "out", "nov", "dez"],
    "italian": ["gen", "feb", "mar", "apr", "mag", "giu", "lug", "ago", "set", "ott", "nov", "dic"],
    "dutch": ["jan", "feb", "mrt|maa", "apr", "mei", "jun", "jul", "aug", "sep", "okt", "nov", "dec"],
    "polish": ["sty", "lut", "mar", "kwi", "maj", "cze", "lip", "sie", "wrz", "paź|paz", "lis", "gru"],
    "russian": ["янв", "фев", "мар", "апр", "мая|май", "июн", "июл", "авг", "сен", "окт", "ноя", "дек"],
    "ukrainian": ["січ", "лют", "бер", "кві", "тра", "чер", "лип", "сер", "вер", "жов", "лис", "гру"],
    "bulgarian": ["яну", "фев", "мар", "апр", "май", "юни", "юли", "авг", "сеп", "окт", "ное", "дек"],
    "swedish": ["jan", "feb", "mar", "apr", "maj", "jun", "jul", "aug", "sep", "okt", "nov", "dec"],
    "norwegian": ["jan", "feb", "mar", "apr", "mai", "jun", "jul", "aug", "sep", "okt", "nov", "des"],
    "danish": ["jan", "feb", "mar", "apr", "maj", "jun", "jul", "aug", "sep", "okt", "nov", "dec"],
    "finnish": ["tammi", "helmi", "maalis", "huhti", "touko", "kesä|kesa", "heinä|heina", "elo", "syys", "loka", "marras", "joulu"],
    "czech": ["led", "úno|uno", "bře|bre", "dub", "kvě|kve", "čvn|červen\\b|cerven\\b", "čvc|červenec|cervenec", "srp", "zář|zar", "říj|rij", "lis", "pro"],
    "hungarian": ["jan", "febr", "márc|marc", "ápr|apr", "máj|maj", "jún|jun", "júl|jul", "aug", "szept", "okt", "nov", "dec"],
    "turkish": ["oca", "şub|sub", "mar", "nis", "may", "haz", "tem", "ağu|agu", "eyl", "eki", "kas", "ara"],
    "romanian": ["ian", "feb", "mar", "apr", "mai", "iun", "iul", "aug", "sep", "oct", "noi", "dec"],
    "greek": ["ιαν", "φεβ", "μαρ|μάρ", "απρ|απρ", "μαΐ|μαι|μάι", "ιουν|ιούν", "ιουλ|ιούλ", "αυγ|αύγ", "σεπ", "οκτ", "νοε|νοέ", "δεκ"],
    "thai": ["ม.ค|มกรา", "ก.พ|กุมภา", "มี.ค|มีนา", "เม.ย|เมษา", "พ.ค|พฤษภา", "มิ.ย|มิถุนา", "ก.ค|กรกฎา", "ส.ค|สิงหา", "ก.ย|กันยา", "ต.ค|ตุลา", "พ.ย|พฤศจิกา", "ธ.ค|ธันวา"],
}
_MONTH_RES = {lang: [re.compile(r"(?<![^\W\d_])(?:" + alts + ")", re.I) for alts in lst]
              for lang, lst in MONTHS.items()}


def parse_date(raw, lang="english"):
    """Return (iso_date or None, precision 'day'|'month'|'year'|'')."""
    s = norm(raw).lower()
    if not s:
        return None, ""
    m = re.search(r"(\d{4})\s*[年.\-/]\s*(\d{1,2})\s*[月.\-/]\s*(\d{1,2})", s)
    if m:
        y, mo, d = int(m.group(1)), int(m.group(2)), int(m.group(3))
        return _mk(y, mo, d)
    m = re.search(r"(\d{4})\s*年\s*(\d{1,2})\s*月", s)
    if m:
        return _mk(int(m.group(1)), int(m.group(2)), None)
    ym = re.search(r"(?<!\d)(\d{4})(?!\d)", s)
    year = int(ym.group(1)) if ym else None
    if year and year > 2400:
        year -= 543  # Buddhist era
    month = None
    for lng in ([lang] if lang in _MONTH_RES else []) + ["english"]:
        for i, rx in enumerate(_MONTH_RES[lng]):
            if rx.search(s):
                month = i + 1
                break
        if month:
            break
    if not month:
        m = re.search(r"(?<!\d)(\d{1,2})[./](\d{1,2})[./](\d{4})", s)  # 21.02.2013 / 02/21/2013
        if m:
            a, b = int(m.group(1)), int(m.group(2))
            d, mo = (a, b) if a > 12 else (b, a) if b > 12 else (a, b)
            return _mk(int(m.group(3)), mo, d)
        if year:
            q = re.search(r"\bq([1-4])\b", s)
            return (f"{year:04d}-{(int(q.group(1)) - 1) * 3 + 1:02d}-01", "quarter") if q else (f"{year:04d}-01-01", "year")
        return None, ""
    rest = s.replace(ym.group(1), " ") if ym else s
    dm = re.search(r"(?<!\d)(\d{1,2})(?!\d)", rest)
    day = int(dm.group(1)) if dm else None
    if not year:
        return None, ""
    return _mk(year, month, day)


def _mk(y, mo, d):
    if not (1970 <= y <= 2030 and 1 <= mo <= 12):
        return None, ""
    if d and 1 <= d <= 31:
        return f"{y:04d}-{mo:02d}-{d:02d}", "day"
    return f"{y:04d}-{mo:02d}-01", "month"


LANG_CANON = {  # Steam display name -> (languages.name, languages.code)
    "english": ("English", "en"), "french": ("French", "fr"), "german": ("German", "de"),
    "spanish": ("Spanish", "es"), "italian": ("Italian", "it"), "russian": ("Russian", "ru"),
    "japanese": ("Japanese", "ja"), "korean": ("Korean", "ko"),
    "simplified chinese": ("Chinese (Simplified)", "zh-cn"), "chinese (simplified)": ("Chinese (Simplified)", "zh-cn"),
    "schinese": ("Chinese (Simplified)", "zh-cn"),
    "traditional chinese": ("Chinese (Traditional)", "zh-tw"), "chinese (traditional)": ("Chinese (Traditional)", "zh-tw"),
    "tchinese": ("Chinese (Traditional)", "zh-tw"), "chinese": ("Chinese (Simplified)", "zh-cn"),
    "portuguese": ("Portuguese", "pt"), "polish": ("Polish", "pl"), "dutch": ("Dutch", "nl"),
    "swedish": ("Swedish", "sv"), "norwegian": ("Norwegian", "no"), "danish": ("Danish", "da"),
    "finnish": ("Finnish", "fi"), "thai": ("Thai", "th"), "czech": ("Czech", "cs"),
    "hungarian": ("Hungarian", "hu"), "slovak": ("Slovak", "sk"), "slovakian": ("Slovak", "sk"), "turkish": ("Turkish", "tr"),
    "romanian": ("Romanian", "ro"), "bulgarian": ("Bulgarian", "bg"), "greek": ("Greek", "el"),
    "ukrainian": ("Ukrainian", "uk"), "arabic": ("Arabic", "ar"), "hebrew": ("Hebrew", "he"),
    "portuguese-brazil": ("Portuguese (Brazil)", "pt-br"), "brazilian portuguese": ("Portuguese (Brazil)", "pt-br"),
    "portuguese - brazil": ("Portuguese (Brazil)", "pt-br"), "brazilian": ("Portuguese (Brazil)", "pt-br"),
    "vietnamese": ("Vietnamese", "vi"), "croatian": ("Croatian", "hr"), "serbian": ("Serbian", "sr"),
    "slovenian": ("Slovenian", "sl"), "lithuanian": ("Lithuanian", "lt"), "latvian": ("Latvian", "lv"),
    "estonian": ("Estonian", "et"), "icelandic": ("Icelandic", "is"), "catalan": ("Catalan", "ca"),
    "indonesian": ("Indonesian", "id"), "malay": ("Malay", "ms"), "hindi": ("Hindi", "hi"),
    "latin american spanish": ("Spanish (Latin America)", "es-419"), "spanish - spain": ("Spanish", "es"),
    "portuguese - portugal": ("Portuguese", "pt"), "spanish - latin america ": ("Spanish (Latin America)", "es-419"), "spanish - latin america": ("Spanish (Latin America)", "es-419"),
}


# Language names as localized store pages print them (and the native names some pages use),
# keyed to the English LANG_CANON key. Collected from the archived non-English pages. "|" separates names.
_LOCAL_LANG_NAMES = {
    "english": "angličtina|engelsk|engels|englanti|anglais|englisch|αγγλικά|angol|inglese|英語|영어|angielski|"
               "inglês|inglés|engleză|английский|英语|英文|engelska|อังกฤษ|ingilizce|i̇ngilizce|английски",
    "french": "français|francouzština|fransk|frans|ranska|französisch|γαλλικά|francia|francese|フランス語|프랑스어|"
              "francuski|francês|francés|franceză|французский|法语|法文|franska|ฝรั่งเศส|fransızca|френски",
    "german": "deutsch|němčina|tysk|duits|saksa|allemand|γερμανικά|német|tedesco|ドイツ語|독일어|niemiecki|alemão|"
              "alemán|germană|немецкий|德语|德文|tyska|เยอรมัน|almanca|немски",
    "italian": "italiano|italština|italiensk|italiaans|italia|italien|italienisch|ιταλικά|olasz|イタリア語|이탈리아어|"
               "włoski|italiană|итальянский|意大利语|義大利文|italienska|อิตาลี|i̇talyanca|italyanca|италиански",
    "spanish": "español|španělština|spansk|spaans|espanja|espagnol|spanisch|ισπανικά|spanyol|spagnolo|スペイン語|"
               "스페인어|hiszpański|espanhol|spaniolă|испанский|西班牙语|西班牙文|spanska|สเปน|i̇spanyolca|"
               "ispanyolca|испански",
    "russian": "русский|ruština|russisk|russisch|venäjä|russe|ρωσικά|orosz|russo|ロシア語|러시아어|rosyjski|ruso|"
               "rusă|俄语|俄文|ryska|รัสเซีย|rusça|руски|#lang_russian",
    "polish": "polski|polština|polsk|pools|puola|polonais|polnisch|πολωνικά|lengyel|polacco|ポーランド語|폴란드어|"
              "polaco|polonês|poloneză|польский|波兰语|波蘭文|polska|โปแลนด์|lehçe|полски",
    "czech": "čeština|tjekkisk|tsjechisch|tšekki|tchèque|tschechisch|τσεχικά|cseh|ceco|チェコ語|체코어|czeski|"
             "checo|tcheco|cehă|чешский|捷克语|捷克文|tjeckiska|tsjekkisk|เช็ก|çekçe|чешки",
    "japanese": "日本語|japonština|japansk|japans|japani|japonais|japanisch|ιαπωνικά|japán|giapponese|일본어|"
                "japoński|japonês|japonés|japoneză|японский|日语|日文|japanska|ญี่ปุ่น|japonca|японски",
    "korean": "한국어|korejština|koreansk|koreaans|korea|coréen|koreanisch|κορεατικά|koreai|coreano|韓国語|"
              "koreański|coreeană|корейский|韩语|韓文|koreanska|เกาหลี|korece|корейски",
    "dutch": "nederlands|holandština|hollandsk|hollanti|néerlandais|niederländisch|ολλανδικά|holland|olandese|"
             "オランダ語|네덜란드어|holenderski|neerlandês|holandês|holandés|olandeză|голландский|нидерландский|"
             "荷兰语|荷蘭文|nederländska|ดัตช์|flemenkçe|нидерландски",
    "swedish": "svenska|švédština|svensk|zweeds|ruotsi|suédois|schwedisch|σουηδικά|svéd|svedese|スウェーデン語|"
               "스웨덴어|szwedzki|sueco|suedeză|шведский|瑞典语|瑞典文|สวีเดน|i̇sveççe|isveççe|шведски",
    "danish": "dansk|dánština|deens|tanska|danois|dänisch|δανικά|dán|danese|デンマーク語|덴마크어|duński|"
              "dinamarquês|danés|daneză|датский|丹麦语|丹麥文|danska|เดนมาร์ก|danca|датски",
    "norwegian": "norsk|norština|noors|norja|norvégien|norwegisch|νορβηγικά|norvég|norvegese|ノルウェー語|"
                 "노르웨이어|norweski|norueguês|noruego|norvegiană|норвежский|挪威语|挪威文|norska|นอร์เวย์|"
                 "norveççe|норвежки",
    "finnish": "suomi|finština|finsk|fins|finnois|finnisch|φινλανδικά|finn|finlandese|フィンランド語|핀란드어|"
               "fiński|finlandês|finés|finlandés|finlandeză|финский|芬兰语|芬蘭文|finska|ฟินแลนด์|fince|фински",
    "portuguese": "português|portugalština|portugisisk|portugees|portugali|portugais|portugiesisch|πορτογαλικά|"
                  "portugál|portoghese|ポルトガル語|포르투갈어|portugalski|portugués|portugheză|португальский|"
                  "葡萄牙语|葡萄牙文|portugisiska|โปรตุเกส|portekizce|португалски",
    "portuguese-brazil": "português-brasil|português (brasil)|português - brasil|brazilská portugalština|"
                         "braziliaans portugees|brasilianisches portugiesisch|πορτογαλικά-βραζιλία|"
                         "portoghese-brasiliano|ブラジルポルトガル語|포르투갈어-브라질|portugués de brasil|"
                         "portugués-brasil|portugheză-brazilia|бразильский португальский|葡萄牙文-巴西|"
                         "brasiliansk portugisiska|brasiliansk-portugisisk|โปรตุเกส-บราซิล|brezilya portekizcesi|"
                         "бразилски португалски|portugalski brazylijski",
    "hungarian": "magyar|maďarština|ungarsk|hongaars|unkari|hongrois|ungarisch|ουγγρικά|ungherese|ハンガリー語|"
                 "헝가리어|węgierski|húngaro|maghiară|венгерский|匈牙利语|匈牙利文|ungerska|ฮังการี|macarca|унгарски",
    "romanian": "română|rumunština|rumænsk|roemeens|romania|roumain|rumänisch|ρουμανικά|román|rumeno|ルーマニア語|"
                "루마니아어|rumuński|romeno|rumano|румынский|罗马尼亚语|羅馬尼亞文|rumänska|โรมาเนีย|rumence|румънски",
    "turkish": "türkçe|turečtina|tyrkisk|turks|turkki|turc|türkisch|τουρκικά|török|turco|トルコ語|터키어|turecki|"
               "turcă|турецкий|土耳其语|土耳其文|turkiska|ตุรกี|турски",
    "greek": "ελληνικά|řečtina|græsk|grieks|kreikka|grec|griechisch|görög|greco|ギリシャ語|그리스어|grecki|grego|"
             "griego|greacă|греческий|希腊语|希臘文|grekiska|กรีก|yunanca|гръцки",
    "bulgarian": "български|bulharština|bulgarsk|bulgaars|bulgaria|bulgare|bulgarisch|βουλγαρικά|bolgár|bulgaro|"
                 "ブルガリア語|불가리아어|bułgarski|búlgaro|bulgară|болгарский|保加利亚语|保加利亞文|bulgariska|"
                 "บัลแกเรีย|bulgarca",
    "ukrainian": "українська|ukrajinština|ukrainsk|oekraïens|ukraina|ukrainien|ukrainisch|ουκρανικά|ukrán|ucraino|"
                 "ウクライナ語|우크라이나어|ukraiński|ucraniano|ucraineană|украинский|乌克兰语|烏克蘭文|ukrainska|"
                 "ยูเครน|ukraynaca|украински",
    "thai": "ไทย|thajština|thailandsk|thais|thaï|thailändisch|ταϊλανδικά|tailandese|タイ語|태국어|tajski|"
            "tailandês|tailandés|tailandeză|тайский|泰语|泰文|thailändska|tayca|тайландски",
    "simplified chinese": "简体中文|簡體中文|zjednodušená čínština|chinois simplifié|chinesisch (vereinfacht)|"
                          "chinees (vereenvoudigd)|cinese semplificato|簡体字中国語|중국어 간체|chiński uproszczony|"
                          "chinês simplificado|chino simplificado|chineză simplificată|упрощённый китайский|"
                          "упрощенный китайский|förenklad kinesiska|จีนแผ่นดินใหญ่|basitleştirilmiş çince|"
                          "опростен китайски|απλοποιημένα κινέζικα|kiina (yksinkertaistettu)",
    "traditional chinese": "繁體中文|繁体中文|tradiční čínština|chinois traditionnel|chinesisch (traditionell)|"
                           "chinees (traditioneel)|cinese tradizionale|繁体字中国語|중국어 번체|chiński tradycyjny|"
                           "chinês tradicional|chino tradicional|chineză tradiţională|chineză tradițională|"
                           "традиционный китайский|traditionell kinesiska|จีนไต้หวัน|geleneksel çince|"
                           "традиционен китайски|παραδοσιακά κινέζικα|kiina (perinteinen)|#lang_traditional chinese",
    "chinese": "chinees|中文|kinesisk|kiina|chinois|chinesisch|κινέζικα|kínai|cinese|中国語|중국어|chiński|chinês|"
               "chino|chineză|китайский|kinesiska|çince|китайски",
}
LANG_LOCAL = {}
for _k, _names in _LOCAL_LANG_NAMES.items():
    for _n in _names.split("|"):
        LANG_LOCAL.setdefault(_n.strip().casefold(), _k)


def _lang_key(name):
    k = re.sub(r"\[/?[a-z]\]", "", norm(name).casefold()).strip(" *.,:;!")
    k = re.sub(r"\s*\((?:text only|full audio|subtitles?|interface)\)\s*$", "", k)
    return k


def canon_language(name):
    k = _lang_key(name)
    if k in LANG_CANON:
        return LANG_CANON[k]
    loc = LANG_LOCAL.get(k)
    return LANG_CANON.get(loc) if loc else None


def split_language_and_note(text):
    """'Englisch Volle Audio-Unterstützung steht ...' -> ('Englisch', 'Volle Audio-...'): a language name with the
    footnote run on after it (the footnote <i> sits on the same line on many localized pages)."""
    t = norm(text)
    words = t.split()
    for n in range(min(4, len(words)), 0, -1):
        head = " ".join(words[:n])
        if canon_language(head):
            return head, " ".join(words[n:])
    low = t.casefold()       # scripts written without spaces (Thai, Chinese, Japanese): longest known prefix
    best = max((k for k in LANG_LOCAL if len(k) > 1 and low.startswith(k)), key=len, default="")
    if best and not best.isascii():
        return t[:len(best)], t[len(best):].strip()
    return "", t


# =============================================================================
# Shared page pieces
# =============================================================================
LABEL_WORDS = {
    "title": {"title", "titre", "titel", "título", "titolo", "tytuł", "название", "名称", "名稱", "タイトル",
              "제목", "başlık", "titlu", "τίτλος", "cím", "nimi", "název", "заглавие", "ชื่อ", "tittel"},
    "genre": {"genre", "genres", "género", "gênero", "genere", "gatunek", "жанр", "类型", "類型", "ジャンル",
              "장르", "tür", "gen", "είδος", "műfaj", "lajityyppi", "žánr", "ประเภท", "sjanger", "genrer"},
    "developer": {"developer", "développeur", "entwickler", "desarrollador", "desenvolvedor", "desenvolvedora",
                  "sviluppatore", "producent", "разработчик", "开发商", "開發商", "開発元", "개발자", "geliştirici",
                  "dezvoltator", "δημιουργός", "fejlesztő", "kehittäjä", "vývojář", "ontwikkelaar", "utvikler",
                  "utvecklare", "udvikler", "ผู้พัฒนา", "studio", "разработчик:"},
    "publisher": {"publisher", "editeur", "éditeur", "publisher(s)", "herausgeber", "distribuidor", "editor",
                  "distributore", "wydawca", "издатель", "发行商", "發行商", "パブリッシャー", "배급사", "yayıncı",
                  "editură", "εκδότης", "kiadó", "julkaisija", "vydavatel", "uitgever", "utgiver", "utgivare",
                  "udgiver", "ผู้จัดจำหน่าย", "издател"},
    "release_date": {"release date", "date de sortie", "erscheinungsdatum", "veröffentlichung", "fecha de lanzamiento",
                     "data de lançamento", "data di rilascio", "data di uscita", "data wydania", "дата выхода",
                     "发行日期", "發行日期", "発売日", "출시일", "çıkış tarihi", "data lansării", "ημερομηνία κυκλοφορίας",
                     "megjelenés dátuma", "megjelenés", "julkaisupäivä", "datum vydání", "releasedatum",
                     "utgivelsesdato", "utgivningsdatum", "udgivelsesdato", "วันที่วางจำหน่าย", "дата на издаване",
                     "release", "released", "available"},
    "languages": {"languages", "language", "langues", "sprachen", "idiomas", "lingue", "języki", "языки", "语言",
                  "語言", "言語", "언어", "diller", "limbi", "γλώσσες", "nyelvek", "kielet", "jazyky", "talen",
                  "språk", "sprog", "ภาษา", "езици"},
    "resolution": {"download resolution", "resolution"},
    "length": {"playtime", "length", "running time", "duration"},
    "franchise": {"franchise"},
    # video pages name a producer instead of a developer
    "producer": {"producer", "produttore", "producteur", "produzent", "productor", "produtor", "производитель",
                 "продюсер", "tuottaja", "producător", "gyártó"},
    "drm": {"3rd-party drm", "third-party drm", "drm", "drm de terceros", "drm tiers", "drm di terze parti",
            "drm von drittanbietern", "drm zewnętrzny", "стороннее drm", "drm de terceiros"},
}
# more localized labels seen on the archived non-English pages
LABEL_WORDS["title"] |= {"标题", "標題", "nazwa", "titel", "ชื่อเกม"}
LABEL_WORDS["genre"] |= {"แนว", "类别", "類別", "žánr", "tyylilaji"}
LABEL_WORDS["developer"] |= {"výrobce", "entwicklung", "programador", "開發人員", "开发者", "開発者", "ผู้ผลิต",
                             "ontwikkelaars", "kehittäjät", "разработчики", "developers"}
LABEL_WORDS["publisher"] |= {"editore", "販売元", "distribuitor", "出版商", "發行者", "发行者", "editora",
                             "distribuidora", "yayımcı", "yayıncılar", "издатели", "publishers", "vydavatelé"}
LABEL_WORDS["release_date"] |= {"дата на излизане", "date de parution", "veröffentlichungsdatum", "erschienen am",
                                "リリース日", "출시 날짜", "發售日", "发售日", "data premierei", "data de lançamento",
                                "fecha de publicación", "megjelenési dátum", "julkaisu", "datum uitgave",
                                "utgivningsdatum", "dato for udgivelse", "yayın tarihi", "çıkış tarihi"}
LABEL_WORDS["languages"] |= {"wersje językowe", "sprache", "lingua", "idioma", "língua", "línguas", "jazyk",
                             "kieli", "taal", "sprog", "dil"}
LABEL_WORDS["resolution"] |= {"résolution du téléchargement", "auflösung", "risoluzione download",
                              "resolución de descarga", "resolução de download"}
LABEL_WORDS["length"] |= {"temps de jeu", "spielzeit", "tempo di gioco", "durata", "duración", "duração",
                          "dauer", "durée"}
LABEL_WORDS["drm"] |= {"drm защита от трето лице", "drm třetích stran", "beheer digitale rechten van derden",
                       "gestion des droits numériques tiers", "drittanbieter-drm", "külső másolásvédelem (drm)",
                       "drm di terzi", "サードパーティの drm", "drm-технология сторонних поставщиков",
                       "協力廠商 (drm)", "drm ของผู้ผลิตรายอื่น", "第三方 drm", "üçüncü taraf drm"}
LABEL_LOOKUP = {w: k for k, ws in LABEL_WORDS.items() for w in ws}

SPEC_NAMES = {  # icon slug (lowercase) -> canonical English name
    "singleplayer": "Single-player", "multiplayer": "Multi-player", "coop": "Co-op",
    "vac": "Valve Anti-Cheat enabled", "hdr": "HDR available", "cc": "Captions available",
    "captions": "Captions available", "commentary": "Commentary available", "stats": "Stats",
    "sdk": "Includes Source SDK", "controller": "Full controller support",
    "partial_controller": "Partial Controller Support", "achievements": "Steam Achievements",
    "cloud": "Steam Cloud", "leaderboards": "Steam Leaderboards", "cards": "Steam Trading Cards",
    "workshop": "Steam Workshop", "dlc": "Downloadable Content", "leveleditor": "Includes level editor",
    "mmo": "MMO", "crossplatform": "Cross-Platform Multiplayer", "mod_hl": "Mods (require HL1)",
    "mod_hl2": "Mods (require HL2)", "demo": "Game demo", "steamworks": "Steamworks",
    "localcoop": "Local Co-op", "localmultiplayer": "Local Multi-Player", "remoteplay": "Remote Play",
    "vr": "VR Support", "inapppurchase": "In-App Purchases", "steamplay": "SteamPlay",
    "valve": "Valve Anti-Cheat enabled", "economy": "Steam Trading", "bigpicture": "Big Picture",
}
CMS_CATEGORY_FOR_SPEC = {"singleplayer": 2, "multiplayer": 1, "mod_hl": 7, "mod_hl2": 6, "demo": 10}

SYSREQ_FIELD = [   # English plus the localized labels the archived non-English pages use
    ("os", r"^(os|operating system|supported os|supported operating systems?|os version|system|"
           r"операционна система|käyttöjärjestelmä|système d'exploitation|betriebssystem|operációs rendszer|"
           r"sistema operativo|sistema operacional|system operacyjny|поддерживаемые ос|ос|系统|系統|作業系統|so|"
           r"operativsystem|işletim sistemi|besturingssysteem|operační systém|styresystem|sistem de operare|"
           r"λειτουργικό σύστημα|운영체제|ระบบปฏิบัติการ|оперативна система)$"),
    ("processor", r"^(processor|cpu|processor speed|процесор|prosessori|processeur|prozessor|processzor|"
                  r"processore|procesor|процессор|处理器|處理器|procesador|processador|işlemci|プロセッサー|"
                  r"プロセッサ|επεξεργαστής|프로세서|โปรเซสเซอร์|suoritin)$"),
    ("memory", r"^(memory|ram|system memory|памет|muisti|mémoire vive|mémoire|speicher|arbeitsspeicher|memória|"
               r"memoria|pamięć|оперативная память|память|内存|記憶體|minne|bellek|geheugen|paměť|hukommelse|"
               r"μνήμη|메모리|หน่วยความจำ|メモリー|メモリ)$"),
    ("graphics", r"^(graphics|video card|video|graphics card|graphic card|видеокарта|grafiikka|"
                 r"grafiikkakortti|graphismes|carte graphique|carte vidéo|grafik|grafikkarte|grafika|grafica|"
                 r"scheda video|scheda grafica|グラフィック|グラフィックス|显卡|顯示卡|gráficos|placa gráfica|"
                 r"placa de vídeo|tarjeta gráfica|ekran kartı|videokaart|grafická karta|grafikkort|"
                 r"κάρτα γραφικών|그래픽|กราฟิก|placă video|видео карта|видео)$"),
    ("directx", r"^(directx|directx version|directx®|directx® version|direct x|versión de directx|"
                r"versão do directx|directx-version|wersja directx)$"),
    ("hard_drive", r"^(hard drive|hard disk space|hard disk|storage|disk space|hdd|hard drive space|"
                   r"свободно дисково пространство|kiintolevy|kiintolevytila|disque dur|espace disque|festplatte|"
                   r"festplattenspeicher|merevlemez|disco fisso|spazio su disco|dysk twardy|miejsce na dysku|"
                   r"жесткий диск|жёсткий диск|место на диске|硬盘|硬碟|硬碟空間|disco duro|espacio en disco|"
                   r"espaço de disco rígido|espaço em disco|disco rígido|hårddisk|hårddiskutrymme|sabit disk|"
                   r"sabit disk alanı|ハードドライブ|ハードディスク|harde schijf|pevný disk|harddisk|σκληρός δίσκος|"
                   r"하드 디스크|하드 드라이브|ฮาร์ดไดรฟ์|hard disk|spațiu pe hard disk|твърд диск|depolama)$"),
    ("sound", r"^(sound|sound card|audio|ääni|äänikortti|son|carte son|hang|hangkártya|dźwięk|karta dźwiękowa|"
              r"звуковая карта|звук|声卡|音效卡|sonido|tarjeta de sonido|placa de som|som|ljud|ljudkort|ses|"
              r"ses kartı|scheda audio|サウンド|サウンドカード|geluid|geluidskaart|zvuk|zvuková karta|lyd|lydkort|"
              r"ήχος|κάρτα ήχου|사운드|사운드 카드|เสียง|placă de sunet|sunet|звукова карта|tonkarte|soundkarte)$"),
    ("network", r"^(network|internet|online|internet connection|интернет|internetverbindung|сетевая игра|"
                r"сеть|rete|réseau|red|rede|sieć|netzwerk|internetyhteys|connexion internet|"
                r"connessione internet|conexión a internet|conexão à internet|ağ|網路|网络|ネットワーク|네트워크|"
                r"เครือข่าย|síť|netwerk|nätverk|δίκτυο|hálózat|rețea|мрежа|lan)$"),
]
# "Minimum:" / "Recommended:" headings, localized
SYSREQ_MIN_RE = re.compile(r"^(minimum|minimal|minimi|minimo|mínimo|mínimos|minimale|minimalne|minimális|"
                           r"minimální|minimaal|minimikokoonpano|vähimmäis|минимални|минимальные|минимальные требования|"
                           r"最低配置|最低配備|最低|최소|最小|en düşük|asgari|ελάχιστες|ελάχιστα|ขั้นต่ำ|mindestens|"
                           r"mindestanforderungen|configuration minimale|requisitos mínimos|"
                           r"requisiti minimi|minimum system requirements|minimum requirements)\b", re.I)
SYSREQ_REC_RE = re.compile(r"^(recommended|recommandée?s?|empfohlen|consigliati|consigliato|recomendados?|"
                           r"recomandate?|zalecane|ajánlott|doporučené|aanbevolen|anbefalet|anbefalt|rekommenderat|"
                           r"rekommenderad|suositeltu|suositellut|препоръчителни|рекомендуемые|рекомендуемые требования|"
                           r"建议配置|建議配置|推荐配置|推奨|推薦|권장|önerilen|προτεινόμενες|προτεινόμενα|แนะนำ|"
                           r"configuration recommandée|requisitos recomendados|requisiti consigliati|"
                           r"recommended system requirements|recommended requirements)\b", re.I)


def sysreq_heading(text):
    """'minimum' / 'recommended' when text is just a Minimum:/Recommended: heading, else None."""
    t = norm(text).strip(" :：*").strip()
    if not t or len(t) > 45:
        return None
    for rx, kind in ((SYSREQ_REC_RE, "recommended"), (SYSREQ_MIN_RE, "minimum")):
        m = rx.match(t)
        # only the heading itself, optionally followed by "(system) requirements" / "specs" / "configuration"
        if m and re.fullmatch(r"\s*(?:(?:system\s+)?(?:requirements?|specs?|specifications|configuration)|"
                              r"anforderungen|systemanforderungen|requisitos|configuración|configuration|"
                              r"системные требования|требования|配置|要件)?\s*", t[m.end():], re.I):
            return kind
    return None


def detail_fields(container):
    """[(label, tokens)] from <b>Label:</b> value<br> style detail blocks."""
    fields, cur = [], None

    def walk(n):
        nonlocal cur
        for c in n.children:
            if isinstance(c, str):
                if cur is not None:
                    cur[1].append(("text", c))
                continue
            t = c.tag
            if t in ("script", "style"):
                continue
            if t in ("b", "strong"):
                txt = norm(c.text(" "))
                if txt.endswith(":") and 0 < len(txt) < 60:
                    cur = (txt.rstrip(":").strip(), [])
                    fields.append(cur)
                    continue
                if cur is not None:
                    cur[1].append(("text", txt))
                continue
            if t == "br":
                if cur is not None:
                    cur[1].append(("br",))
                continue
            if t == "a":
                if cur is not None:
                    cur[1].append(("link", norm(c.text(" ")), c.get("href")))
                continue
            if t == "table" and "game_language_options" in c.classes:
                if cur is not None:
                    cur[1].append(("table", c))
                continue
            if t == "i":
                if cur is not None:
                    cur[1].append(("note", norm(c.text(" "))))
                continue
            if t == "div" and ("game_area_details_specs" in c.classes or "game_rating_area" in c.classes):
                cur = None
                continue
            if t in ("h1", "h2", "h3", "h4"):
                cur = None
                continue
            walk(c)
            if t in ("p", "div", "table", "ul"):
                cur = None

    walk(container)
    return fields


def tokens_text(tokens, stop_at_br=False):
    out = []
    for tk in tokens:
        if tk[0] == "br":
            if stop_at_br and "".join(out).strip():
                break
            out.append("\n")
        elif tk[0] in ("text", "link"):
            out.append(tk[1] if tk[0] == "text" else " " + tk[1] + " ")
    return norm("".join(out)) if stop_at_br else "".join(out)


def link_role(href):
    h = (href or "").lower()
    if "developer=" in h or "/developer/" in h:
        return "developer"
    if "publisher=" in h or "/publisher/" in h or "pubid=" in h:
        return "publisher"
    if "/genre/" in h or "area=genre" in h or "/genrefeatured/" in h:
        return "genre"
    if "/franchise/" in h:
        return "franchise"
    return ""


def genre_from_href(href, text, lang):
    h = href or ""
    m = re.search(r"/genre(?:featured)?/([^/?#]+)", h)
    if m:
        return {"slug": unquote(m.group(1)), "text": text if lang == "english" else ""}
    m = re.search(r"[?&]genre=(\d+)", h)
    if m:
        return {"legacy_id": int(m.group(1)), "text": text if lang == "english" else ""}
    return {"text": text if lang == "english" else ""}


def parse_details(doc, containers, lang, page_url):
    """Common Title/Genre/Developer/Publisher/Release/Languages extraction."""
    res = {"title": "", "genres": [], "developers": [], "publishers": [], "release_raw": "",
           "languages": [], "language_note": "", "resolution": "", "length": "", "franchise": "",
           "drm": "", "other": {}}
    first_label = True
    seen_keys = set()
    res["video"] = {}
    for cont in containers:
        for label, tokens in detail_fields(cont):
            key = LABEL_LOOKUP.get(label.lower().strip(" :*"))
            if key in ("release_date", "languages") and key in seen_keys:
                # second "Release Date" / "Languages": the "Video details" block of a video page
                if key == "release_date":
                    res["video"]["release_raw"] = tokens_text(tokens, True)
                else:
                    res["video"]["languages"] = [x for x in language_list(tokens_text(tokens, True), tokens_text(tokens))
                                                 if not x.get("note")]
                continue
            if key:
                seen_keys.add(key)
            links = [tk for tk in tokens if tk[0] == "link"]
            roles = {link_role(tk[2]) for tk in links} - {""}
            if not key and roles:
                key = roles.pop() if len(roles) == 1 else None
            if not key and first_label:
                key = "title"
            first_label = False
            if key == "title":
                res["title"] = res["title"] or tokens_text(tokens, stop_at_br=True)
            elif key == "genre":
                for tk in links:
                    if tk[1] or link_role(tk[2]) == "genre":
                        res["genres"].append(genre_from_href(tk[2], tk[1], lang))
                if not links:
                    for g in re.split(r",", tokens_text(tokens, True)):
                        if norm(g) and lang == "english":
                            res["genres"].append({"text": norm(g)})
            elif key in ("developer", "publisher", "producer"):
                role_name = key
                if key == "producer":
                    key = "developer"
                target = res["developers" if key == "developer" else "publishers"]
                got = False
                for tk in links:
                    role = link_role(tk[2]) or key
                    name = clean_name(tk[1])
                    if not name:
                        continue
                    dest = res["developers"] if role == "developer" else res["publishers"] if role == "publisher" else target
                    href = abs_url(page_url, tk[2])
                    # 2006-2008 pages link the name to the company's own site: keep it as the website
                    url = drop_tracking(href) if link_role(tk[2]) else (
                        href if re.match(r"https?://", href) and not re.search(r"steampowered\.com", href) else "")
                    dest.append({"name": name, "url": url, "role": role_name if dest is target else role})
                    got = True
                if not got:
                    name = clean_name(tokens_text(tokens, True))
                    if name:
                        target.append({"name": name, "url": "", "role": role_name})
            elif key == "release_date":
                res["release_raw"] = res["release_raw"] or tokens_text(tokens, True)
            elif key == "languages":
                table = next((tk[1] for tk in tokens if tk[0] == "table"), None)
                if table is not None:
                    res["languages"] = language_table(table)
                else:
                    first = tokens_text([t for t in tokens if t[0] != "note"], True)
                    langs = language_list(first, tokens_text(tokens))
                    extra = [x["note"] for x in langs if x.get("note")]
                    res["languages"] = [x for x in langs if not x.get("note")]
                    if extra:
                        res["language_note"] = norm(" ".join(extra))
                notes = [tk[1] for tk in tokens if tk[0] == "note"]
                txt_all = tokens_text(tokens)
                if not notes:
                    m = re.search(r"\*\s*(languages? with full audio support[^\n]*)", txt_all, re.I)
                    notes = [m.group(1)] if m else []
                if notes:
                    res["language_note"] = norm(" ".join(notes))
            elif key in ("resolution", "length", "franchise"):
                res[key] = tokens_text(tokens, True)
            elif key == "drm":
                # "SecuROM<br>4 per month machine activation limit": keep every line
                res["drm"] = "\n".join(x for x in (norm(t) for t in tokens_text(tokens).split("\n")) if x)
            else:
                # unknown (localized) label: developer / publisher / genre by link, else maybe a date
                if links:
                    for tk in links:
                        role = link_role(tk[2])
                        if role in ("developer", "publisher") and clean_name(tk[1]):
                            res[role + "s"].append({"name": clean_name(tk[1]),
                                                    "url": drop_tracking(abs_url(page_url, tk[2]))})
                        elif role == "genre":
                            res["genres"].append(genre_from_href(tk[2], tk[1], lang))
                else:
                    val = tokens_text(tokens, True)
                    if not res["release_raw"] and parse_date(val, lang)[0] and len(val) < 40:
                        res["release_raw"] = val
                    elif val:
                        res["other"][label] = val[:300]
    return res


def mobile_details(doc, det, lang, url):
    """Mobile store: <div class=statsItemName>Developer</div><div class=statsItem>Cakewalk</div> pairs."""
    for name_node in doc.by_class("statsItemName"):
        par = name_node.parent
        sib = [c for c in par.children if isinstance(c, Node)] if par is not None else []
        val = next((c for c in sib if "statsItem" in c.classes), None)
        if val is None:
            continue
        label = norm(name_node.text(" ")).rstrip(":").strip().lower()
        key = LABEL_LOOKUP.get(label)
        text = norm(val.text(" "))
        links = list(val.iter("a"))
        if any(link_role(a.get("href")) == "genre" for a in links):
            for a in links:
                if link_role(a.get("href")) == "genre":
                    det["genres"].append(genre_from_href(a.get("href"), norm(a.text(" ")), lang))
        elif key == "title" and not det["title"]:
            det["title"] = text
        elif key in ("developer", "publisher") and text:
            lst = det[key + "s"]
            for nm in ([norm(a.text(" ")) for a in links] or [text]):
                if nm and nm.casefold() not in {x["name"].casefold() for x in lst}:
                    lst.append({"name": clean_name(nm), "url": "", "role": key})
        elif key == "release_date" and not det["release_raw"]:
            det["release_raw"] = text
        elif key == "languages" and not det["languages"]:
            lines = [x for x in (norm(t) for t in val.text("\n").split("\n")) if x]
            det["languages"] = language_list(lines[0] if lines else "", text)
            if len(lines) > 1:
                det["language_note"] = norm(" ".join(lines[1:]))


def mobile_sections(doc):
    """(description_html, sysreq_node) from the mobile page's section blocks."""
    desc, sysreq = "", None
    for blk in doc.by_class("sectionBlock"):
        head = next((n for n in blk.iter() if "sectionHeaderText" in n.classes), None)
        ht = norm(head.text(" ")) if head is not None else ""
        body = next((n for n in blk.iter() if "gameAreaDescription" in n.classes), None)
        if body is None:
            continue
        if re.search(r"requirement", ht, re.I) or any("platform_img" in x.classes for x in blk.iter("span")):
            sysreq = sysreq or body
        elif not desc:
            desc = doc.inner_html(body).strip()
    return desc, sysreq


def v6_details(doc, det, lang, url):
    """2014+ pages moved languages, release date and developer rows out of the details box."""
    if not det["languages"]:
        table = next(iter(doc.by_class("game_language_options")), None)
        if table is not None:
            det["languages"] = language_table(table)
        else:
            ll = next(iter(doc.by_class("language_list")), None)
            if ll is not None:
                t = norm(ll.text(" "))
                t = re.sub(r"^[^:]*:\s*", "", t)
                note = " ".join(norm(i.text(" ")) for i in ll.iter("i"))
                if note:
                    t = t.replace(note, "")
                    det["language_note"] = det["language_note"] or note
                langs = language_list(t, t)
                det["languages"] = [x for x in langs if not x.get("note")]
                extra = " ".join(x["note"] for x in langs if x.get("note"))
                if extra and not det["language_note"]:
                    det["language_note"] = extra
    if not det["release_raw"]:
        d = next((n for rd in doc.by_class("release_date") for n in rd.iter() if "date" in n.classes), None)
        if d is not None:
            det["release_raw"] = norm(d.text(" "))
    for row in doc.by_class("dev_row"):
        for a in row.iter("a"):
            role = link_role(a.get("href"))
            name = clean_name(a.text(" "))
            if role in ("developer", "publisher") and name:
                lst = det[role + "s"]
                if name.casefold() not in {x["name"].casefold() for x in lst}:
                    lst.append({"name": name, "url": drop_tracking(abs_url(url, a.get("href")))})
            elif role == "franchise" and name and not det.get("franchise"):
                det["franchise"] = name


def language_table(table):
    """Interface / Full audio / Subtitles grid -> one entry per language with all three flags.
    Columns are positional (the header words are localized), so the page language does not matter."""
    out = []
    for tr in table.iter("tr"):
        cells = [c for c in tr.children if isinstance(c, Node) and c.tag in ("th", "td")]
        if len(cells) < 2:
            continue
        name = norm(cells[0].text(" "))
        if not name:
            continue
        # placeholder rows: "#lang_Russian*languages with full audio support", "(all with full audio support)"
        name = norm(re.sub(r"#lang_", "", name, flags=re.I).split("*")[0])
        if not name or name.startswith("("):
            continue
        # a check image, a ✔ glyph, or (2011-2012 pages) a plain "X"
        checks = [bool(list(c.iter("img"))) or norm(c.text(" ")).lower() in ("x", "✔", "✓", "•", "*", "yes")
                  or "✔" in c.text(" ") for c in cells[1:4]]
        while len(checks) < 3:
            checks.append(False)
        iface, audio, subs = checks
        support = "full" if audio else "subtitles" if subs else "text_only" if iface else "unknown"
        names = [name]
        if not canon_language(name):        # "English. French" in one row
            parts = [norm(x) for x in re.split(r"[.,/]\s*", name) if norm(x)]
            if len(parts) > 1 and all(canon_language(x) for x in parts):
                names = parts
        for nm in names:
            out.append({"name": nm, "support": support, "interface": int(iface), "full_audio": int(audio),
                        "subtitles": int(subs)})
    return out


def language_list(first_line, full_text):
    """'English*, French, German (text only)' style lists. Flags stay None where the list does not say."""
    has_star_note = "*" in full_text and (re.search(r"full audio", full_text, re.I) or full_text.count("*") > 1)
    out = []
    first_line = re.sub(r"\[/?[a-z]\]", "", first_line)      # stray forum markup: "English[b][/b]"
    first_line = re.sub(r"#lang_", "", first_line, flags=re.I)  # untranslated placeholder: "#lang_arabic"
    # footnote run straight on: "Englishlanguages with full audio support"
    first_line = re.sub(r"\*?\s*languages with full audio support.*$", "", first_line, flags=re.I)
    raw_parts = [norm(x) for x in re.split(r",|、|，|\n|\.\s+(?=[A-Z])", first_line) if norm(x)]
    # 2008-2010 package pages comma-split every word: "English, (full, audio), French, (Subtitles)",
    # "..., All, localizations, are, text, only." -> re-join a split qualifier onto the language before it
    # and keep a trailing run of non-language words as a note
    parts = []
    i = 0
    while i < len(raw_parts):
        p_ = raw_parts[i]
        if p_.startswith("(") and ")" not in p_:
            j = i
            while j + 1 < len(raw_parts) and ")" not in raw_parts[j]:
                j += 1
            p_ = " ".join(raw_parts[i:j + 1])
            i = j
        if p_.startswith("(") and parts:
            parts[-1] = parts[-1] + " " + p_
        else:
            parts.append(p_)
        i += 1
    tail = []
    while parts and len(parts[-1].split()) == 1 and not canon_language(re.sub(r"\(.*?\)|\*", "", parts[-1])):
        tail.insert(0, parts.pop())
    if len(tail) > 1:
        has_star_note = has_star_note or bool(re.search(r"full audio", " ".join(tail), re.I))
    else:
        parts.extend(tail)
        tail = []
    for part in parts:
        p = norm(part)
        if not p:
            continue
        support = "unknown"
        starred = p.endswith("*") or p.endswith(" *")
        if starred:
            support = "full"
        q = re.search(r"\((text only|subtitles?|full audio)\)", p, re.I)
        if q:
            support = {"text only": "text_only", "subtitle": "subtitles", "subtitles": "subtitles",
                       "full audio": "full"}[q.group(1).lower()]
        name = norm(re.sub(r"\(.*?\)|\*", "", p))
        if name and not canon_language(name):
            head, rest = split_language_and_note(name)
            if head and (len(rest.split()) > 2 or (rest and not rest.isascii() and not canon_language(rest))):
                # "Englisch Volle Audio-Unterstützung steht ...": name + footnote
                out.append({"name": head, "support": "unknown" if not has_star_note else support,
                            "interface": 1, "full_audio": None, "subtitles": None})
                out.append({"name": "", "support": "", "note": rest})
                continue
            if len(name.split()) > 3:
                out.append({"name": "", "support": "", "note": p})
                continue
        if name and len(name) < 40:
            sup = support if (support != "unknown" or not has_star_note) else "unknown"
            out.append({"name": name, "support": sup, "interface": 1,
                        "full_audio": 1 if sup == "full" else (0 if has_star_note or sup in ("text_only", "subtitles") else None),
                        "subtitles": 1 if sup == "subtitles" else None})
    if tail:
        out.append({"name": "", "support": "", "note": " ".join(tail)})
    return out


_NOT_A_FEATURE_RE = re.compile(
    r"^(?:(?:length|resolution|longueur|durée|länge|auflösung|duración|resolución)\s*:.*"
    r"|(?:[^\W\d_]+\s*:\s*)?(?:\d{1,2}:\d{2}(?::\d{2})?|\d{3,4}\s*[x×]\s*\d{3,4})"
    r"|(?:mild |strong |intense |partial )?(?:blood|gore|language|violence|nudity|sexual|drug|alcohol|"
    r"crude|suggestive|fantasy|animated|simulated|use of|comic|lyrics|tobacco|mischief)[a-z &,]*)$", re.I)

# Localized feature wordings that share an icon with another feature, so the icon cannot name
# them; mapped to the English wording the English pages print.
LOCAL_SPEC_NAMES = {}
for _en, _locs in {
    "Local Co-op": "Lokal Co-op|Lokaler Coop-Modus|Lokaler Koop-Modus|Cooperativo local|Cooperação local|"
                   "Coopération en local|Yerel Eşli Oyun|Τοπικό Co-op|Локален кооперативен режим|"
                   "Совместная игра на одном ПК|單機團隊合作|本地合作|ローカル協力プレイ|Lokale co-op|"
                   "Kooperacja lokalna|Paikallinen yhteistyöpeli|Co-op locale|Lokální kooperace",
    "Cross-Platform Multiplayer": "Kryssplattform flerspiller|Modo multijugador multiplataforma|"
                   "Multijogador entre plataformas|Multijoueur Cross-Platform|Multiplayer Cross-Platform|"
                   "Platformlar arası çok oyunculu|Plattformübergreifender Mehrspieler|"
                   "Мултиплатформени игри в мрежа|ผู้เล่นหลายคนข้ามแพลตฟอร์ม|跨平台多人連線|跨平台联机游戏|"
                   "Кросс-платформенный мультиплеер|Multigiocatore multipiattaforma",
    "Full controller support": "Játékvezérlő-támogatás",
    "Partial Controller Support": "Kısmen oyun kumandası desteği|สนับสนุนคอนโทรลเลอร์บางส่วน",
    "Downloadable Content": "Letölthető tartalom|İndirilebilir İçerikler|เนื้อหาที่ดาวน์โหลดได้|可下載的內容",
    "MMO": "MMO-pelit|大型多人在线|大型多人連線",
    "Multi-player": "ผู้เล่นหลายคน|多人",
    "Single-player": "เล่นคนเดียว|單人",
    "Online Co-op": "เล่นแบบร่วมมือกันในเครือข่าย",
}.items():
    for _l in _locs.split("|"):
        LOCAL_SPEC_NAMES[_l.lower()] = _en


def parse_specs(doc):
    out, seen = [], set()
    nodes = (doc.by_class("game_area_details_specs") + doc.by_class("game_area_details_specs_ctn")
             + doc.by_class("rightCol_2_specBox") + doc.by_class("appFeatures"))
    for n in nodes:
        img = next(n.iter("img"), None)
        slug = ""
        if img is not None:
            m = re.search(r"ico_([A-Za-z0-9_]+)\.(?:gif|png|jpg)", img.get("src"))
            slug = m.group(1).lower() if m else ""
        text = norm(n.text(" "))
        if not slug and not text:
            continue
        if img is not None and "/ratings/" in img.get("src"):
            continue                    # rating box drawn with the same spec-box class
        if _NOT_A_FEATURE_RE.search(text):
            # video pages reuse the spec box for "Length : 01:38" / "1280 x 720", and some
            # 2008 pages print the rating descriptors ("Blood Violence") in one
            continue
        # several features share one icon ("Multi-player", "Cross-Platform Multiplayer", "MMO" all use
        # ico_multiPlayer), so the icon alone does not identify a feature
        key = (slug, text.lower())
        if key in seen or (not text and any(k[0] == slug for k in seen)):
            continue
        seen.add(key)
        out.append({"slug": slug, "text": text})
    return out


def parse_metascore(doc, page_url):
    score, url = None, ""
    for n in doc.by_id("game_area_metascore") + doc.by_class("rightCol_2_top_mc"):
        m = re.search(r"\b(\d{1,3})\b", n.text(" "))
        if m and 0 < int(m.group(1)) <= 100:
            score = int(m.group(1))
            break
    for n in doc.by_id("game_area_metalink"):
        a = next(n.iter("a"), None)
        if a is not None:
            url = abs_url(page_url, a.get("href"))
    if not url:
        for a in doc.root.iter("a"):
            h = a.get("href")
            if "metacritic.com" in h:
                url = h
                break
    return score, url


def parse_rating(doc):
    for img in doc.root.iter("img"):
        m = re.search(r"/ratings/(esrb|pegi|usk|bbfc|oflc|cero|dejus|crl|acb|grac|kmrb)[_/]?([a-z0-9+]+)\.(?:gif|png|jpg)",
                      img.get("src"), re.I)
        if m:
            board, r = m.group(1).lower(), m.group(2).upper()
            if board == "esrb":
                r = {"E10": "E10+", "EC": "EC", "RP": "RP"}.get(r, r)
            desc = ""
            d = doc.first_id("descriptorText")
            if d is None:
                d = next((x for x in _ancestors(img) if "game_rating_area" in x.classes), None)
            if d is None:
                # v4 / legacy: the descriptors sit in the same table or spec box as the rating image
                n = img.parent
                while n is not None and n.tag not in ("table", "#root") and not (
                        n.classes & {"rightCol_2_specBox", "game_rating_area", "block", "game_rating"}):
                    n = n.parent
                d = n if n is not None and n.tag != "#root" else None
            if d is not None:
                desc = "; ".join(x for x in (norm(t) for t in d.text("\n").split("\n")) if x)
            return (r if board == "esrb" else f"{board.upper()} {r}"), desc
    return None, ""


def _ancestors(n):
    out = []
    n = n.parent
    while n is not None:
        out.append(n)
        n = n.parent
    return out


def parse_links(doc, page_url):
    """Website / forum / news / manual links from the media list."""
    out, seen = [], set()
    conts = (doc.by_id("game_area_media_list") + doc.by_id("media_links_content") +
             [n for n in doc.by_class("details_block") if any("linkbar" in a.classes for a in n.iter("a"))] +
             [n for n in doc.by_class("block_content_inner") if any("linkbar" in a.classes for a in n.iter("a"))
              and not any("glance_ctn" in x.classes for x in _ancestors(n))])
    for cont in conts:
        for a in cont.iter("a"):
            url = drop_tracking(abs_url(page_url, a.get("href")))
            if not url or url in seen or re.search(r"/achievements/?$|/stats/|popup|javascript", url, re.I):
                continue
            seen.add(url)
            title = norm(a.text(" "))
            img = " ".join(i.get("src") for i in a.iter("img")).lower()
            u = url.lower()
            if "forum" in u or "link_forums" in img:
                kind = "forum"
            elif "filter=updates" in u or "update_history" in u or "link_history" in img:
                kind = "update_history"
            elif "manual" in u or "link_manual" in img:
                kind = "manual"
            elif "/news" in u or "area=posts" in u or "link_news" in img:
                kind = "news"
            elif "steamcommunity" in u:
                kind = "community"
            elif "link_web" in img or "ico_web" in img or not re.search(r"steampowered\.com", u):
                kind = "website"
            else:
                kind = "other"
            out.append({"type": kind, "url": url, "title": title})
    return out


def parse_flash(raw, appid):
    """[(flv_url, appid, movie_id)] from flashvars / rgMovieFlashvars / plain .flv links."""
    out = []
    base = "http://cdn.steampowered.com/v/"
    m = re.search(r'APP_GFX_URL\s*:\s*["\']([^"\']+)["\']', raw)
    if m:
        base = m.group(1)
    for m in re.finditer(r'fileID\s*:\s*["\'](gfx/apps/(\d+)/)["\']', raw):
        out.append((urljoin(base, m.group(1)) + "movie.flv", int(m.group(2)), None))
    for m in re.finditer(r'FILENAME\s*:\s*["\']([^"\']+?\.flv[^"\']*)["\']', raw):
        u = m.group(1)
        mm = re.search(r"/apps/(\d+)/", u)
        out.append((u, appid, int(mm.group(1)) if mm else None))
    for m in re.finditer(r'(https?://[^"\'\s<>]+?\.flv)(?:\?[^"\'\s<>]*)?', raw):
        u = m.group(0)
        mm = re.search(r"/apps/(\d+)/", u)
        aid = appid
        if mm and "/steam/apps/" not in u:
            aid = int(mm.group(1))
        out.append((u, aid, int(mm.group(1)) if mm and "/steam/apps/" in u else None))
    seen, res = set(), []
    for u, a, mid in out:
        key = strip_query(u)
        if key in seen:
            continue
        seen.add(key)
        res.append({"url": u, "appid": a, "movie_id": mid})
    return res


def parse_html5_movies(raw, appid):
    """2014+ trailers: one entry per highlight_movie with its webm / mp4 urls (no flv any more)."""
    out = {}
    for m in re.finditer(r'<div[^>]+id="highlight_movie_(\d+)"[^>]*>', raw):
        tag = m.group(0)
        mid = int(m.group(1))
        urls = {}
        for key in ("webm-source", "webm-hd-source", "mp4-source", "mp4-hd-source"):
            mm = re.search(r'data-' + key + r'="([^"]+)"', tag)
            if mm:
                urls[key.replace("-source", "").replace("-", "_")] = htmlmod.unescape(mm.group(1))
        mm = re.search(r'\bsrc="([^"]+\.(?:webm|mp4)[^"]*)"', tag)
        if mm and not urls:
            urls["webm" if ".webm" in mm.group(1) else "mp4"] = htmlmod.unescape(mm.group(1))
        poster = re.search(r'data-poster="([^"]+)"', tag)
        if urls:
            out[mid] = {"movie_id": mid, "appid": appid, "poster": htmlmod.unescape(poster.group(1)) if poster else "",
                        **urls}
    return list(out.values())


def page_language(doc, raw, url):
    if "mobileBody" in raw[:20000] or "shared_mobile.css" in raw[:20000]:
        items = [norm(a.text(" ")).lower() for a in doc.by_class("menuitema")]
        items = [i for i in items if i]
        return "english" if items and items[0] in ("store", "shop") else "other:mobile"
    n = doc.first_id("language_pulldown")
    if n is not None:
        w = norm(n.text(" ")).lower()
        return PULLDOWN_LANG.get(w, "other:" + w)
    m = re.search(r'<option\s+value="([a-z]+)"[^>]*\bselected\b', raw, re.I)
    if m:
        return m.group(1).lower()
    m = re.search(r'<input[^>]+name="l"[^>]+value="([a-z]+)"', raw, re.I)
    if m:
        return m.group(1).lower()
    q = parse_qs(urlparse(url or "").query)
    if q.get("l"):
        return q["l"][0].lower()
    return "english"


def common_run(a, b):
    from difflib import SequenceMatcher
    m = SequenceMatcher(None, a, b, autojunk=False).find_longest_match(0, len(a), 0, len(b))
    return norm(a[m.a:m.a + m.size]).strip(" :-") if m.size >= 3 else ""


def page_title_tag(raw):
    m = re.search(r"<title[^>]*>(.*?)</title>", raw, re.I | re.S)
    return norm(htmlmod.unescape(m.group(1))) if m else ""


MEDIA_DIR = r"(?:gfx|steam)/"   # gfx/apps/<id>/ (2004-2013) and steam/apps/<id>/ (2014+, incl. store_item_assets)


def gfx_files(raw, kind, pid):
    """Image filenames referenced under gfx|steam/<apps|subs>/<id>/ (with their source urls)."""
    folder = "apps" if kind == "app" else "subs"
    out = {}
    # keys are paths under the app/sub folder: "header.jpg", "extras/award_1.png" (inline description art),
    # "page.bg.jpg" (2010-2013 custom store background), "page_bg_generated.jpg"
    for m in re.finditer(r'(?:src|href)\s*=\s*["\']([^"\']*' + MEDIA_DIR + folder + r'/' + str(pid) +
                         r'/((?:extras/)?[^"\'?#/]+\.(?:jpg|jpeg|png|gif))[^"\']*)["\']', raw, re.I):
        out.setdefault(m.group(2), m.group(1))
    for m in re.finditer(r"['\"(](https?://[^'\"()]*/" + MEDIA_DIR + folder + "/" + str(pid) +
                         r"/((?:extras/)?[^'\"?#/()]+\.(?:jpg|jpeg|png|gif))[^'\"()]*)['\")]", raw, re.I):
        out.setdefault(m.group(2), m.group(1))
    return out


# =============================================================================
# App pages
# =============================================================================
APPLINK_RE = re.compile(r"(?:/app/|[?&]AppId=)(\d+)", re.I)
SUBLINK_RE = re.compile(r"(?:/sub/|[?&]SubId=)(\d+)", re.I)


def detail_containers(doc):
    conts = [n for n in doc.by_class("details_block") if n.iter("b")]
    conts += doc.by_id("game_area_details") + doc.by_id("game_details_content")
    return [c for c in conts if any(norm(b.text(" ")).endswith(":") for b in c.iter("b"))
            or any(norm(b.text(" ")).endswith(":") for b in c.iter("strong"))]


def description_html(doc):
    n = doc.first_id("game_area_description")
    if n is not None:
        h = doc.inner_html(n)
        return re.sub(r"^\s*<h2[^>]*>.*?</h2>\s*", "", h, flags=re.S | re.I).strip()
    # legacy: <div id="packages" class="usr_edit_main_header"><div>About the Game</div></div><p>...</p>
    for hdr in doc.by_class("usr_edit_main_header"):
        par = hdr.parent
        if par is None or re.search(r"requirement|package", hdr.text(" "), re.I):
            continue
        rest = doc.raw[hdr.end:par.inner_end] if hdr.end else ""
        rest = rest.strip()
        if len(re.sub(r"<[^>]+>", "", rest).strip()) > 20:
            return rest
    return ""


def sysreq_section(node):
    """{'minimum': {...}, 'recommended': {...}} from a sysreq block."""
    res = {}
    cols = []
    for idpart, rtype in (("leftCol", "minimum"), ("rightCol", "recommended"), ("full", "minimum")):
        for c in node.iter():
            if c.get("id", "").endswith(idpart) or ("sysreq_" + idpart.lower()) in c.get("class", "") \
                    or any(k.endswith("_sys_req_" + idpart) for k in c.classes):
                cols.append((rtype, c))
                break
    if not cols:
        cols = [("minimum", node)]
    for rtype, c in cols:
        # Walk the column in page order. "Minimum:" / "Recommended:" headings sit in <p><strong>, <strong>
        # directly in the <ul>, or a label-only <li>; every <li> after one belongs to that requirement type.
        acc = {}          # type -> (fields, other)
        state = {"type": rtype}

        def set_type(head):
            # a right-hand column the developer also headed "Minimum:" (left column already gave the minimum)
            # is the recommended column
            if rtype == "recommended" and head == "minimum" and "minimum" in res:
                return
            state["type"] = head

        def add_li(li):
            fields, other = acc.setdefault(state["type"], ({}, []))
            st = next(li.iter("strong"), None) or next(li.iter("b"), None)
            txt = norm(li.text(" "))
            if st is not None:
                raw_lbl = norm(st.text(" "))
                head = sysreq_heading(raw_lbl)
                rest = norm(txt[len(raw_lbl):]).lstrip(":： ").strip()
                if head and not rest:
                    set_type(head)
                    return
                lbl = re.sub(r"\s*\*+$", "", raw_lbl.rstrip(":：").strip()).lower()
                for col, rx in SYSREQ_FIELD:
                    if re.match(rx, lbl) and col not in fields:
                        fields[col] = rest
                        break
                else:
                    # unknown label, or a second list of the same type ("XP Minimum" then "Vista Minimum"):
                    # keep the line rather than dropping it
                    other.append(f"{raw_lbl.rstrip(':：')}: {rest}" if rest else raw_lbl)
            elif txt:
                head = sysreq_heading(txt)
                if head:
                    set_type(head)
                else:
                    other.append(txt)

        def add_text(t):
            t = norm(t)
            if len(re.sub(r"\W", "", t)) >= 2:
                acc.setdefault(state["type"], ({}, []))[1].append(t)

        def walk(n):
            for ch in n.children:
                if not isinstance(ch, Node):
                    # prose after a heading: "<strong>Minimum:</strong> 500 mhz processor, 96mb ram ..."
                    add_text(ch)
                    continue
                if ch.tag in ("script", "style", "h1", "h2", "img"):
                    continue
                if ch.tag == "li":
                    nested = [x for x in ch.iter("li") if x is not ch]
                    if nested:      # <li><strong>Minimum:</strong><ul><li>..</li></ul></li>
                        st = next(ch.iter("strong"), None) or next(ch.iter("b"), None)
                        if st is not None and sysreq_heading(st.text(" ")):
                            set_type(sysreq_heading(st.text(" ")))
                        walk(ch)
                    else:
                        add_li(ch)
                    continue
                if not any(True for x in ch.iter("li")):
                    head = sysreq_heading(ch.text(" "))
                    if head:
                        set_type(head)
                        continue
                    if ch.tag in ("strong", "b", "em", "i", "u", "span", "font", "a"):
                        add_text(ch.text(" "))     # a label such as "Graphic Cards not supported:"
                        continue
                walk(ch)

        walk(c)
        for t_, (fields, other) in list(acc.items()):
            if not fields and not other:
                del acc[t_]
        if acc:
            for t_, (fields, other) in acc.items():
                if other:
                    fields["other_notes"] = "\n".join(other)[:60000]
                if fields:
                    dst = res.setdefault(t_, {})
                    for k, v in fields.items():
                        if k not in dst:
                            dst[k] = v
                        elif k == "other_notes":       # notes from a second column are added, not dropped
                            dst[k] = (dst[k] + "\n" + v)[:60000]
            continue
        fields, other, cur_type = {}, [], rtype
        if not fields and not other:
            t = norm(c.text("\n"))
            parts = re.split(r"(?i)\b(minimum|recommended)\s*:", t)
            if len(parts) >= 3:   # "Minimum: ... Recommended: ..." prose
                if norm(parts[0]):
                    other.append(norm(parts[0]))
                for i in range(1, len(parts) - 1, 2):
                    body = norm(parts[i + 1])
                    if body:
                        res.setdefault(parts[i].lower(), {}).setdefault("other_notes", body[:60000])
                continue
            if t:
                other.append(t)
        if other:
            fields["other_notes"] = "\n".join(other)[:60000]
        if fields:
            res.setdefault(cur_type, {}).update({k: v for k, v in fields.items() if k not in res.get(cur_type, {})})
    return res


def parse_sysreq_other(doc):
    """Mac / Linux requirements: {'mac': {...}, 'linux': {...}} (Windows stays in parse_sysreq)."""
    out = {}
    for n in doc.by_class("sysreq_content"):           # 2014+ tabs
        os_ = n.get("data-os")
        if os_ in ("mac", "linux") and os_ not in out:
            out[os_] = sysreq_section(n)
    for n in doc.by_id("game_area_sys_req"):            # 2010-2013: one block per platform with a logo
        h2 = next(n.iter("h2"), None)
        img = next(h2.iter("img"), None) if h2 is not None else None
        m = re.search(r"platform_(mac|linux)", img.get("src")) if img is not None else None
        plat = m.group(1) if m else None
        if not plat and h2 is not None:
            ht = h2.text(" ").lower()
            plat = "mac" if re.search(r"\bmac\b|os x", ht) else "linux" if re.search(r"linux|steamos", ht) else None
        if plat and plat not in out:
            out[plat] = sysreq_section(n)
    return {k: v for k, v in out.items() if v}


def parse_sysreq(doc):
    node = None
    blocks = doc.by_id("game_area_sys_req") + doc.by_class("game_area_sys_req")
    for n in blocks:
        h2 = next(n.iter("h2"), None)
        if h2 is not None and re.search(r"\bmac\b|os x|linux|steamos", h2.text(" ").lower()):
            continue
        node = n
        break
    if node is None:
        for n in doc.by_class("sysreq_content"):
            node = n
            break
    if node is None:
        node = doc.first_id("sys_req_content")   # 2006-2008 right-column box
    if node is None:
        for hdr in doc.by_class("usr_edit_main_header"):
            if "requirement" in hdr.text(" ").lower() and hdr.parent is not None:
                node = hdr.parent
                break
    if node is None:
        return {}, ""
    # v5 multi-OS: prefer the windows tab
    tabs = [n for n in node.iter() if "sysreq_content" in n.classes]
    if tabs:
        win = next((t for t in tabs if t.get("data-os") in ("win", "")), tabs[0])
        node = win
    return sysreq_section(node), ""


def parse_purchase_blocks(doc, page_url):
    blocks = []
    for blk in doc.by_class("game_area_purchase_game"):
        bh = doc.outer_html(blk)
        subid = None
        m = (re.search(r'name="subid"\s+value="(\d+)"', bh, re.I) or re.search(r"[^e]addToCart\(\s*(\d+)", bh)
             or SUBLINK_RE.search(bh) or re.search(r"add_to_cart_(\d+)", bh))
        bm = re.search(r'name="bundleid"\s+value="(\d+)"', bh, re.I) or re.search(r"addBundleToCart\(\s*(\d+)", bh)
        if m and not bm:
            subid = int(m.group(1))
        h1 = next(blk.iter("h1"), None)
        name = re.sub(r"\s*\(\?\)\s*$", "", norm(h1.text(" "))) if h1 is not None else ""
        price_node = None
        for cls in ("discount_final_price", "game_purchase_price", "game_area_purchase_price", "price"):
            price_node = next((n for n in blk.iter() if cls in n.classes), None)
            if price_node is not None and norm(price_node.text(" ")):
                break
        price_raw = norm(price_node.text(" ")) if price_node is not None else ""
        orig = next((n for n in blk.iter() if "discount_original_price" in n.classes), None)
        pct = next((n for n in blk.iter() if "discount_pct" in n.classes), None)
        contents = next((n for n in blk.iter() if "package_contents" in n.classes), None)
        content_names = []
        if contents is not None:
            t = contents.text(" ")
            b = next(contents.iter("b"), None)
            if b is not None:
                t = t.replace(b.text(" "), "", 1)
            content_names = [norm(x) for x in t.split(",") if norm(x)]
        btn = " ".join(a.get("href") for a in blk.iter("a"))
        notes = []
        for pn in blk.iter("p"):
            if pn.classes & {"package_contents", "game_purchase_discount_countdown"}:
                continue
            t = norm(pn.text(" "))
            if t and not re.fullmatch(r"[\d\W]*", t):
                notes.append(t)
        blocks.append({
            "note": " ".join(notes)[:2000],
            "subid": subid, "name": name, "price_raw": price_raw,
            "price": parse_money(price_raw)[1], "currency": parse_money(price_raw)[2],
            "original_price": norm(orig.text(" ")) if orig is not None else "",
            # price before any sale: what the CMS should list
            "list_price": parse_money(norm(orig.text(" ")))[1] if orig is not None else parse_money(price_raw)[1],
            "bundleid": int(bm.group(1)) if bm else None,
            "discount_pct": int(re.sub(r"\D", "", pct.text(" ")) or 0) if pct is not None else None,
            "contents": content_names,
            "external": bool(re.search(r"^https?://(?!store\.steampowered|steampowered)", btn.strip().split(" ")[0] if btn.strip() else "")),
            "button_href": btn.strip().split(" ")[0] if btn.strip() else "",
        })
    # legacy purchase area
    for blk in doc.by_class("purchaseArea_main") + doc.by_class("pkg_purchaseArea_main"):
        title = next((n for n in blk.iter() if "purchaseArea_title" in n.classes or "purchaseArea_content" in n.classes), None)
        pr = next((n for n in blk.iter() if "purchaseArea_price" in n.classes), None)
        price_raw = norm(pr.text(" ")) if pr is not None else ""
        blocks.append({"note": "", "subid": None, "name": norm(title.text("\n").split("\n")[0]) if title is not None else "",
                       "price_raw": price_raw, "price": parse_money(price_raw)[1],
                       "list_price": parse_money(price_raw)[1], "bundleid": None,
                       "currency": parse_money(price_raw)[2], "original_price": "", "discount_pct": None,
                       "contents": [], "external": False, "button_href": ""})
    return blocks


def related_links(doc, appid, page_url):
    """parent (This Game box / dlc bubble), demos (steam://install), trailers (media lists)."""
    rel = {"parent": None, "dlc_parent": None, "demos": [], "trailers": [], "subs": []}
    raw = doc.raw
    for m in re.finditer(r"steam://(?:install|run)/(\d+)", raw):
        a = int(m.group(1))
        if a != appid and a not in rel["demos"]:
            rel["demos"].append(a)
    # "This Game" box: legacy a.rightLink_game ; v4 game_area_details with only a capsule link
    for a in doc.by_class("rightLink_game"):
        m = APPLINK_RE.search(a.get("href"))
        if m and int(m.group(1)) != appid:
            rel["parent"] = int(m.group(1))
    if rel["parent"] is None:
        for n in doc.by_id("game_area_details"):
            if list(n.iter("b")):
                continue
            for a in n.iter("a"):
                m = APPLINK_RE.search(a.get("href"))
                if m and int(m.group(1)) != appid and any("capsule" in i.get("src") for i in a.iter("img")):
                    rel["parent"] = int(m.group(1))
                    break
    for n in doc.by_class("game_area_dlc_bubble") + doc.by_class("game_area_bubble"):
        for a in n.iter("a"):
            m = APPLINK_RE.search(a.get("href"))
            if m and int(m.group(1)) != appid:
                rel["dlc_parent"] = int(m.group(1))
                break
    media_conts = (doc.by_id("game_area_media") + doc.by_id("flash_movie_content") + doc.by_id("VideoHighlight")
                   + doc.by_class("game_area_media_btn") + doc.by_class("rightLink_vid"))
    for cont in media_conts:
        for a in ([cont] if cont.tag == "a" else []) + list(cont.iter("a")):
            m = APPLINK_RE.search(a.get("href"))
            if m:
                t = int(m.group(1))
                if t != appid and t not in rel["trailers"]:
                    rel["trailers"].append(t)
        oc = cont.get("onclick")
        m = APPLINK_RE.search(oc) if oc else None
        if m and int(m.group(1)) != appid and int(m.group(1)) not in rel["trailers"]:
            rel["trailers"].append(int(m.group(1)))
    for m in SUBLINK_RE.finditer(raw):
        s = int(m.group(1))
        if s not in rel["subs"]:
            rel["subs"].append(s)
    return rel


def screenshot_ids(doc, raw, appid):
    ids = []
    for m in re.finditer(MEDIA_DIR + r"apps/" + str(appid) + r"/(\d{6,12}|ss_[0-9a-f]{40})(?:[._](?:thumb|\d+x\d+|\d+x\d+_?\w*))?\.(?:jpg|png)", raw):
        if m.group(1) not in ids:
            ids.append(m.group(1))
    for m in re.finditer(r'highlight_screenshot_(\d{6,12}|ss_[0-9a-f]{40})\.(?:jpg|png)', raw):
        if m.group(1) not in ids:
            ids.append(m.group(1))
    return ids


def _english_ok(lang, text):
    """Every page language is kept: localized pages carry the same sections, just translated.
    (The row's page language is recorded in app_page_sources / sub_page_sources.)"""
    return True


def page_extras(doc, raw, pid, url, lang):
    """Rarer sections: legal text, press quotes, awards, purchase note, requirement bubbles,
    achievement count, platforms, DLC list, names of linked videos / demos."""
    ex = {"legal_html": "", "press_reviews": [], "awards": [], "award_images": [], "purchase_note_html": "",
          "requirement_note": "", "promo_html": "", "short_description": "", "achievements_count": None, "platforms": [], "dlc": [], "related_titles": {}}
    n = doc.first_id("game_area_legal")
    if n is not None:
        h = doc.inner_html(n).strip()
        if _english_ok(lang, re.sub(r"<[^>]+>", " ", h)):
            ex["legal_html"] = h
    n = doc.first_id("game_area_reviews")
    if n is not None:
        quotes = [x for x in n.iter("p") if not any(isinstance(c, Node) and c.tag == "p" for c in x.children)]
        if not quotes:
            quotes = [n]
        # one <p> holding several quotes separated by <br>: split it into lines
        pieces = []
        for q_ in quotes:
            lines = [x for x in (norm(t) for t in q_.text("\n").split("\n")) if x]
            links = [a for a in q_.iter("a") if re.match(r"https?://", a.get("href"))]
            if len(lines) > 1:
                for ln in lines:
                    lk = next((a for a in links if norm(a.text(" ")) and norm(a.text(" ")) in ln), None)
                    pieces.append((ln, lk.get("href") if lk is not None else ""))
            else:
                pieces.append((lines[0] if lines else "", links[0].get("href") if links else ""))
        for i, (t, link) in enumerate(pieces):
            t = re.sub(r"^(reviews?|critiques?|bewertungen|reseñas|recensioni|análisis|recenzje|отзывы|рецензии|"
                       r"beoordelingen|arvostelut|recenze|anmeldelser|recensioner|értékelések|incelemeler|κριτικές|"
                       r"评测|評論|レビュー|평가|รีวิว|recenzii|ревюта|análises|críticas)\s*", "", t, flags=re.I) if i == 0 else t
            if not t or not _english_ok(lang, t):
                continue
            if re.fullmatch(r"(reviews?|critiques?)", t, re.I):
                continue
            m = re.match(r'^(.*?["\u201d])\s*[-\u2013\u2014]+\s*(.*)$', t)
            quote, src = (m.group(1), m.group(2)) if m else (t, "")
            ex["press_reviews"].append({"quote": quote[:2000], "source": src[:255], "url": link})
    for n in doc.by_id("AwardsDefault") + doc.by_id("game_area_awards"):
        head = next(n.iter("b"), None)
        if head is not None and _english_ok(lang, head.text(" ")):
            ex["awards"].append({"text": norm(head.text(" ")).rstrip(":"), "heading": True})
        for li in n.iter("li"):
            t = norm(li.text(" "))
            if t and _english_ok(lang, t):
                ex["awards"].append({"text": t[:500], "heading": False})
        for img in n.iter("img"):
            src = img.get("src")
            if "/extras/" in src or "award" in src.lower():
                ex["award_images"].append(src)
        if not list(n.iter("li")) and head is None:
            t = norm(n.text(" "))
            if t and _english_ok(lang, t):
                ex["awards"].append({"text": t[:500], "heading": False})
    promo = []
    for n in doc.by_class("game_area_description"):
        if n.get("id") or any(x.get("id") in ("game_area_purchase",) for x in _ancestors(n)):
            continue
        h = doc.inner_html(n).strip()
        if len(norm(re.sub(r"<[^>]+>", " ", h))) > 15 and _english_ok(lang, re.sub(r"<[^>]+>", " ", h)):
            promo.append(h)
    ex["promo_html"] = "\n".join(promo)
    sn = next(iter(doc.by_class("game_description_snippet")), None)
    if sn is not None and _english_ok(lang, sn.text(" ")):
        ex["short_description"] = norm(sn.text(" "))
    n = doc.first_id("purchase_note")
    if n is not None:
        h = doc.inner_html(n).strip()
        if _english_ok(lang, re.sub(r"<[^>]+>", " ", h)):
            ex["purchase_note_html"] = h
    # "Online Interactions Not Rated by the ESRB": a line under the rating that is not a content descriptor
    ex["rating_notice"] = ""
    for area in doc.by_class("game_rating_area"):
        for p in area.iter("p"):
            if p.get("id") == "descriptorText" or list(p.iter("img")) or \
                    any(x.get("id") == "descriptorText" for x in _ancestors(p)):
                continue
            t = norm(p.text(" "))
            if t and t not in ex["rating_notice"]:
                ex["rating_notice"] = (ex["rating_notice"] + "\n" + t).strip()
    # Early Access pages (2013+): the developers' statement under "What the developers say:"
    ex["early_access_note"] = ""
    dn = next(iter(doc.by_class("devnotes")), None)
    if dn is not None:
        body = doc.first_id("devnotes_expander") or next(dn.iter("p"), None)
        if body is not None:
            ex["early_access_note"] = doc.inner_html(body).strip()
    for n in doc.by_class("game_area_bubble"):
        t = norm(n.text(" "))
        if t and _english_ok(lang, t):
            ex["requirement_note"] = (ex["requirement_note"] + " " + t).strip()[:2000]
    # "Includes 35 Steam Achievements" / "Включает в себя 35 достижений Steam" / "35개 Steam 도전 과제 포함":
    # the only number in the block's first paragraph, whatever the language. The icons shown under it
    # (usually 3, then "+32") are the community achievement images.
    ex["achievement_icons"] = []
    blk = next(iter(doc.by_class("communitylink_achievement_inner") + doc.by_class("communitylink_achievementblock")),
               None)
    if blk is not None:
        p = next(blk.iter("p"), None)
        m = re.search(r"(\d[\d,.\s]*)", norm(p.text(" "))) if p is not None else None
        if m:
            ex["achievements_count"] = int(re.sub(r"\D", "", m.group(1)))
        seen_icons = set()
        for img in blk.iter("img"):
            src = img.get("src")
            if not src or "communitylink_achievement" not in img.classes and "/images/apps/" not in src:
                continue
            fn = basename_noquery(src)
            if fn in seen_icons:
                continue
            seen_icons.add(fn)
            ex["achievement_icons"].append({"filename": fn, "url": src, "title": norm(img.get("title"))[:255]})
        more = next((n for n in blk.iter() if "communitylink_achivement_plusmore" in n.classes), None)
        if more is not None and ex["achievements_count"] is None:
            m = re.search(r"\d+", more.text(" "))
            if m:
                ex["achievements_count"] = int(m.group(0)) + len(ex["achievement_icons"])
    if ex["achievements_count"] is None:
        m = re.search(r"Includes\s+([\d,]+)\s+Steam Achievements", raw, re.I)
        if m:
            ex["achievements_count"] = int(m.group(1).replace(",", ""))
    plats = set()
    blk = next(iter(doc.by_class("game_area_purchase_game")), None)
    if blk is not None:
        for sp in blk.iter("span"):
            for c in sp.classes:
                if c in ("win", "mac", "linux"):
                    plats.add(c)
    for img in doc.root.iter("img"):
        m = re.search(r"platform_(win|mac|linux)\.(?:png|gif)", img.get("src"))
        if m and "platform_img" in img.classes:
            plats.add(m.group(1))
    for n in doc.by_class("sysreq_tab") + doc.by_class("sysreq_content"):     # 2013+ per-OS requirement tabs
        os_ = n.get("data-os")
        if os_ in ("win", "mac", "linux"):
            plats.add(os_)
    for n in doc.by_class("platform_img"):                                    # <span class="platform_img mac">
        boxes = [x for x in _ancestors(n) if "game_area_purchase_game" in x.classes]
        if boxes and boxes[0] is not blk:
            continue          # a bundle box further down can list platforms this product lacks
        plats |= n.classes & {"win", "mac", "linux"}
    ex["platforms"] = sorted(plats)
    for row in doc.by_class("game_area_dlc_row") + [r for c in ("game_area_dlc_row_odd", "game_area_dlc_row_even")
                                                    for r in doc.by_class(c)]:
        a = next((x for x in row.iter("a") if APPLINK_RE.search(x.get("href"))), None)
        aid = row.get("data-ds-appid")
        aid = int(aid) if aid.isdigit() else (int(APPLINK_RE.search(a.get("href")).group(1)) if a is not None else None)
        if not aid or aid == pid:
            continue
        nm = next((x for x in row.iter() if "game_area_dlc_name" in x.classes), None)
        pr = next((x for x in row.iter() if "game_area_dlc_price" in x.classes), None)
        orig = next((x for x in row.iter() if "discount_original_price" in x.classes), None)
        sm = re.search(r'name="subid\[\]"\s+value="(\d+)"', doc.outer_html(row))
        price_txt = norm(orig.text(" ")) if orig is not None else (norm(pr.text(" ")) if pr is not None else "")
        if pr is not None and orig is None:
            fin = next((x for x in pr.iter() if "discount_final_price" in x.classes), None)
            price_txt = norm(fin.text(" ")) if fin is not None else price_txt
        if aid not in [d["appid"] for d in ex["dlc"]]:
            ex["dlc"].append({"appid": aid, "name": norm(nm.text(" ")) if nm is not None else "",
                              "price": price_txt, "subid": int(sm.group(1)) if sm else None})
    # names of trailers / demos linked from the media lists (their own pages may never have been captured)
    for cont in (doc.by_id("game_area_media") + doc.by_id("flash_movie_content") + doc.by_class("game_area_media_btn")
                 + doc.by_class("rightLink_vid")):
        for a in ([cont] if cont.tag == "a" else []) + list(cont.iter("a")):
            m = APPLINK_RE.search(a.get("href"))
            if not m or int(m.group(1)) == pid:
                continue
            t = norm(re.sub(r"\(\w{3} \d{1,2}, \d{4}\)", "", a.text(" ")))
            imgs = " ".join(i.get("src") for i in a.iter("img")).lower()
            kind = "demo" if ("ico_demo" in imgs or re.search(r"\bdemo\b", t, re.I)) else "video"
            dm = re.search(r"\((\w{3} \d{1,2}, \d{4})\)", a.text(" "))
            if t:
                ex["related_titles"].setdefault(int(m.group(1)), {"title": t, "kind": kind,
                                                                  "date": dm.group(1) if dm else ""})
    return ex


def detect_era(doc):
    if doc.by_class("appSummaryContents") or doc.by_class("mobileBody"):
        return "mobile"
    # glance_ctn already exists on late-2013 pages, so it is not a 2014+ marker
    if doc.by_class("page_content_ctn") or doc.by_class("tab_item") \
            or doc.by_class("responsive_page_frame") or doc.by_class("game_page_background"):
        return "v6"   # 2014+ store
    if doc.by_class("details_block") or doc.by_class("game_area_purchase_game_wrapper") or doc.by_class("tab_row") \
            or doc.by_class("apphub_AppName") or doc.by_class("package_totals_area") or doc.by_class("leftcol"):
        return "v5"
    if doc.by_id("col_right_game") or doc.by_id("game_area_details") or doc.by_id("col_package_contentsList") \
            or doc.by_id("col_center_game") or doc.by_id("col_center_video") or doc.by_id("col_center_demo"):
        return "v4"
    if doc.by_class("package_header") or doc.by_class("header_link_user_admin"):
        return "legacy"   # 2006 package pages
    if doc.by_class("contentBG_2") or doc.by_class("contentBG_3") or doc.by_id("game_details_content") \
            or doc.by_class("purchaseArea_main") or doc.by_class("leftCol_2") or doc.by_class("leftCol_3"):
        return "legacy"
    return "unknown"


def parse_app_page(raw, appid, url):
    doc = Doc(raw)
    lang = page_language(doc, raw, url)
    era = detect_era(doc)
    rec = {"type": "app", "id": appid, "era": era, "lang": lang, "issues": []}
    title_tag = page_title_tag(raw)
    rec["title_tag"] = title_tag
    det = parse_details(doc, detail_containers(doc), lang, url)
    title = det["title"]
    if not title:
        n = next(iter(doc.by_class("apphub_AppName")), None) or next(iter(doc.by_class("game_name")), None)
        if n is not None:
            title = norm(n.text(" "))
    if not title:
        n = next(iter(doc.by_class("purchaseArea_title")), None)
        if n is not None:
            title = norm(n.text(" "))
    if era == "mobile":
        mobile_details(doc, det, lang, url)
        rec["issues"].append("mobile_page")
        m = re.search(r'document\.title\s*=\s*"((?:[^"\\]|\\.)*)"', raw)
        if m:
            title_tag = title_tag or norm(htmlmod.unescape(m.group(1)))
        gr = next(iter(doc.by_class("genreReleaseDate")), None)
        if gr is not None:
            first = norm(gr.text("\n").split("\n")[0])
            if ":" in first and not det["release_raw"]:
                det["release_raw"] = first.split(":", 1)[1].strip()
            for a in gr.iter("a"):
                if link_role(a.get("href")) == "genre":
                    det["genres"].append(genre_from_href(a.get("href"), norm(a.text(" ")), lang))
    if not title and lang == "english":
        title = re.sub(r"^(?:Save \d+% on |Steam\s*[-:]\s*)|\s+on Steam$", "", title_tag).strip()
    if not title and title_tag:
        # language-independent: longest common run of the <title> and the first purchase box name
        h1 = next((norm(b.text(" ")) for blk in doc.by_class("game_area_purchase_game") for b in blk.iter("h1")), "")
        title = common_run(title_tag, h1) if h1 else ""
    rec["title"] = title
    v6_details(doc, det, lang, url)
    rec["details"] = det
    rec["release_date"], rec["release_precision"] = parse_date(det["release_raw"], lang)
    rec["specs"] = parse_specs(doc)
    rec["metascore"], rec["metascore_url"] = parse_metascore(doc, url)
    rec["rating"], rec["rating_descriptors"] = parse_rating(doc)
    rec["links"] = parse_links(doc, url)
    desc = description_html(doc)
    m_sysreq = None
    if era == "mobile":
        desc, m_sysreq = mobile_sections(doc)
    rec["description_html"] = desc
    sysreq, _ = parse_sysreq(doc)
    if not sysreq and m_sysreq is not None:
        sysreq = sysreq_section(m_sysreq)
    sysreq_text = " ".join(" ".join(v.values()) for v in sysreq.values())
    rec["sysreq"] = sysreq
    sr_node = doc.first_id("game_area_sys_req") or next(
        (n for n in doc.by_class("sysreq_content") if n.get("data-os") in ("win", "")), None) \
        or next(iter(doc.by_class("game_area_sys_req")), None)
    rec["sysreq_html"] = re.sub(r"^\s*<h2[^>]*>.*?</h2>\s*", "", doc.inner_html(sr_node), flags=re.S | re.I).strip()         if (sr_node is not None and rec["sysreq"]) else ""
    rec["sysreq_other"] = parse_sysreq_other(doc)        # also on Mac-only pages with no PC block
    rec["packages"] = parse_purchase_blocks(doc, url)
    rec["extras"] = page_extras(doc, raw, appid, url, lang)
    rec["related"] = related_links(doc, appid, url)
    rec["screenshots"] = screenshot_ids(doc, raw, appid)
    rec["flash"] = parse_flash(raw, appid)
    rec["movies"] = sorted({int(m) for m in re.findall(r'highlight_movie_(\d+)', raw)})
    rec["html5_movies"] = parse_html5_movies(raw, appid)
    rec["images"] = gfx_files(raw, "app", appid)
    rec["coming_soon"] = bool(doc.by_id("game_area_comingsoon") or doc.by_class("game_area_comingsoon"))
    cs = doc.first_id("game_area_comingsoon") or next(iter(doc.by_class("game_area_comingsoon")), None)
    rec["coming_soon_text"] = norm(cs.text(" ")) if cs is not None else ""
    if rec["coming_soon"] and not rec["release_date"]:
        rec["release_date"], rec["release_precision"] = parse_date(rec["coming_soon_text"], lang)

    # ---- kind -------------------------------------------------------------
    slugs = {s["slug"] for s in rec["specs"]}
    eng_title = title if lang == "english" or title.isascii() else title
    is_video = bool(doc.by_id("col_center_video") or doc.by_id("lrgVideoContainer") or doc.by_id("video_area_details")
                    or doc.by_id("now_watching"))
    if not is_video and re.search(r"\b(trailer|teaser|video|movie)\b", eng_title, re.I) \
            and not re.search(r"video\s*game|videogame|movie\s*maker|\bmovies\b", eng_title, re.I) \
            and not any(p["subid"] for p in rec["packages"]) \
            and (rec["flash"] or det["resolution"] or det["length"] or rec["related"]["parent"]
                 or re.search(r"download (?:fullscreen )?hd|gotsteam/app/" + str(appid), raw, re.I)):
        is_video = True
    if is_video:
        kind = "video"
    elif "demo" in slugs or re.search(r"\bdemo\b", eng_title, re.I) or re.search(r"free demo", " ".join(
            p["price_raw"] for p in rec["packages"]), re.I):
        kind = "demo"
    elif "mod_hl" in slugs or "mod_hl2" in slugs:
        kind = "mod"
    elif rec["related"]["dlc_parent"]:
        kind = "dlc"
    else:
        kind = "game"
    rec["kind"] = kind
    if kind == "video" and det.get("video"):
        if det["video"].get("release_raw"):
            det["game_release_raw"] = det["release_raw"]
            det["release_raw"] = det["video"]["release_raw"]
            rec["release_date"], rec["release_precision"] = parse_date(det["release_raw"], lang)
        if det["video"].get("languages"):
            det["languages"] = det["video"]["languages"]
    rec["mod_engine"] = "hl2" if "mod_hl2" in slugs else "hl1" if "mod_hl" in slugs else None
    if kind == "demo" and rec["related"]["parent"] is None and rec["related"]["dlc_parent"]:
        rec["related"]["parent"] = rec["related"]["dlc_parent"]
    if not title:
        rec["issues"].append("no_title")
    if lang != "english":
        rec["issues"].append("page_language:" + lang)
    return rec


# =============================================================================
# Sub pages
# =============================================================================
def parse_sub_page(raw, subid, url):
    doc = Doc(raw)
    lang = page_language(doc, raw, url)
    era = detect_era(doc)
    rec = {"type": "sub", "id": subid, "era": era, "lang": lang, "issues": []}
    title_tag = page_title_tag(raw)
    rec["title_tag"] = title_tag
    det = parse_details(doc, detail_containers(doc), lang, url)
    rec["details"] = det
    apps = []

    # v5: tab_row items
    # Row id: the GameHover id, else the link. A DLC row's link can point at its parent game, which another
    # row already lists ("Gumboy Crazy Features" -> app/2520, capsule gfx/apps/2525/); only then is the
    # capsule image id used (images are sometimes reused from another app, so they are not trusted first).
    tab_ids = []
    for row in doc.by_class("tab_row"):
        m = re.search(r"&quot;id&quot;:&quot;?(\d+)|'id':'?(\d+)|\"id\":\"?(\d+)", row.get("onmouseover"))
        hover = int(next(g for g in m.groups() if g)) if m else None
        a = next((x for x in row.iter("a") if APPLINK_RE.search(x.get("href"))), None)
        link = int(APPLINK_RE.search(a.get("href")).group(1)) if a is not None else None
        m = re.search(r"gfx/apps/(\d+)/", doc.outer_html(row))
        tab_ids.append((row, hover, link, int(m.group(1)) if m else None))
    primary = Counter(h or l for _, h, l, _ in tab_ids if h or l)
    for row, hover, link, img in tab_ids:
        aid = hover or link
        if aid is None or (not hover and primary[aid] > 1 and img and img != aid):
            aid = img or aid
        if aid is None:
            continue
        h4 = next(row.iter("h4"), None)
        desc = next((n for n in row.iter() if "tab_desc" in n.classes), None)
        released = ""
        if desc is not None:
            p = next(desc.iter("p"), None)
            released = norm(p.text(" ")) if p is not None else ""
        price = next((n for n in row.iter() if "tab_price" in n.classes), None)
        apps.append({"appid": aid, "name": norm(h4.text(" ")) if h4 is not None else "",
                     "price": norm(price.text(" ")) if price is not None else "", "rating": "",
                     "devpub": "", "released": released})
    # v6 2014+: tab_item rows (data-ds-appid, tab_item_name, discount prices)
    for row in doc.by_class("tab_item"):
        aid = row.get("data-ds-appid")
        aid = int(aid) if aid.isdigit() else None
        if aid is None:
            a = next((x for x in row.iter("a") if APPLINK_RE.search(x.get("href"))), None)
            aid = int(APPLINK_RE.search(a.get("href")).group(1)) if a is not None else None
        if aid is None:
            continue
        nm = next((n for n in row.iter() if "tab_item_name" in n.classes), None)
        orig = next((n for n in row.iter() if "discount_original_price" in n.classes), None)
        final = next((n for n in row.iter() if "discount_final_price" in n.classes), None)
        price = orig if orig is not None else final
        apps.append({"appid": aid, "name": norm(nm.text(" ")) if nm is not None else "",
                     "price": norm(price.text(" ")) if price is not None else "", "rating": "",
                     "devpub": "", "released": ""})
    # v4 2008: global_area_tabs_item
    for item in doc.by_class("global_area_tabs_item"):
        oh = doc.outer_html(item)
        m = re.search(r"gfx/apps/(\d+)/", oh) or APPLINK_RE.search(item.get("onclick") or oh)
        if not m:
            continue
        txt = next((n for n in item.iter() if "global_area_tabs_item_txt" in n.classes), None)
        h3 = next(item.iter("h3"), None) or next(item.iter("h4"), None)
        name = norm(h3.text(" ")) if h3 is not None else ""
        devpub = norm(txt.text(" ")).replace(name, "", 1).strip() if txt is not None else ""
        rating = next((n for n in item.iter() if "global_area_tabs_item_rating" in n.classes), None)
        price = next((n for n in item.iter() if "global_area_tabs_item_price" in n.classes), None)
        apps.append({"appid": int(m.group(1)), "name": name, "devpub": devpub,
                     "rating": norm(rating.text(" ")) if rating is not None else "",
                     "price": norm(price.text(" ")) if price is not None else "", "released": ""})
    # legacy: <tr id="row_<appid>"> name<br>developer | metascore | price
    for tr in doc.root.iter("tr"):
        m = re.match(r"row_(\d+)$", tr.get("id"))
        if not m:
            continue
        tds = [c for c in tr.children if isinstance(c, Node) and c.tag == "td"]
        if len(tds) > 4:   # 2006: spacer cells between name / developer / metascore / price
            full = [c for c in tds if norm(c.text(" "))]
            if len(full) >= 2:
                vals = [norm(c.text(" ")) for c in full]
                price = vals[-1] if re.search(r"\d", vals[-1]) else ""
                mid = vals[1:-1] if price else vals[1:]
                apps.append({"appid": int(m.group(1)), "name": vals[0],
                             "devpub": next((v for v in mid if not v.isdigit()), ""),
                             "rating": next((v for v in mid if v.isdigit()), ""),
                             "price": price, "released": ""})
                continue
        if not tds:
            continue
        lines = [norm(x) for x in tds[0].text("\n").split("\n") if norm(x)]
        apps.append({"appid": int(m.group(1)), "name": lines[0] if lines else "",
                     "devpub": lines[1] if len(lines) > 1 else "",
                     "rating": norm(tds[1].text(" ")) if len(tds) > 1 else "",
                     "price": norm(tds[2].text(" ")) if len(tds) > 2 else "", "released": ""})
    seen, uniq = set(), []
    for a in apps:
        if re.match(r"(released|available|coming)", a.get("devpub") or "", re.I):
            a["released"], a["devpub"] = a["devpub"], ""
        if a["appid"] in seen:
            continue
        seen.add(a["appid"])
        uniq.append(a)
    rec["apps"] = uniq

    # ---- totals ------------------------------------------------------------
    tot = {"individual_total": "", "package_price": "", "cost_to_you": "", "you_save": "", "adjustments": []}
    rows = doc.by_class("package_totals_row")
    if rows:
        # rows by role, not position: "Individual price", "Package price" / "Bundle cost", then optional sale
        # lines ("Holiday Sale: -$39.96"), a row.total ("Cost to you") and a row.savings ("You save")
        plain = []
        for r in rows:
            p = next((n for n in r.iter() if "price" in n.classes or "discount_final_price" in n.classes), None)
            val = norm(p.text(" ")) if p is not None else ""
            label = norm(r.text(" ").replace(p.text(" "), "", 1) if p is not None else r.text(" ")).rstrip(": ：")
            if "total" in r.classes:
                tot["cost_to_you"] = val
            elif "savings" in r.classes:
                tot["you_save"] = val
            else:
                plain.append((label, val))
        if plain:
            tot["individual_total"] = plain[0][1]
        if len(plain) > 1:
            tot["package_price"] = plain[1][1]
        for label, val in plain[2:]:
            if val:
                tot["adjustments"].append({"label": label, "amount": val})
        sv = doc.first_id("package_savings_bar")
        if sv is not None:
            s = next((n for n in sv.iter() if "savings" in n.classes), None)
            tot["you_save"] = norm(s.text(" ")) if s is not None else ""
    st = doc.first_id("col_package_subTotals")
    if st is not None:
        # right column = amounts, left column = labels, in blocks: (individual, package[, sale lines...]),
        # then <strong> cost to you, then <span class=package_savings> you save
        rights = [n for n in st.iter() if n.get("id") == "col_package_subTotals_right"]
        lefts = [n for n in st.iter() if n.get("id") == "col_package_subTotals_left"]
        for bi, r in enumerate(rights):
            vals = [norm(x) for x in r.text("\n").split("\n") if norm(x)]
            labs = [norm(x) for x in lefts[bi].text("\n").split("\n") if norm(x)] if bi < len(lefts) else []
            if not vals:
                continue
            if list(r.iter("strong")):
                tot["cost_to_you"] = tot["cost_to_you"] or vals[0]
            elif any("package_savings" in x.classes for x in r.iter()):
                tot["you_save"] = tot["you_save"] or vals[0]
            elif bi == 0:
                tot["individual_total"] = tot["individual_total"] or vals[0]
                if len(vals) > 1:
                    tot["package_price"] = tot["package_price"] or vals[1]
                for j, v in enumerate(vals[2:], 2):
                    tot["adjustments"].append({"label": labs[j] if j < len(labs) else "", "amount": v})
            else:   # unlabelled block: fill the remaining slots in page order
                for k in ("cost_to_you", "you_save"):
                    if not tot[k]:
                        tot[k] = vals[0]
                        break
    if not any(tot.values()):
        # legacy table: money cells after the item rows, then "You save $x!"
        cells = []
        for td in doc.root.iter("td"):
            t = norm(td.text(" "))
            if re.fullmatch(r"[$€£]\s?\d[\d.,]*|\d[\d.,]*\s?[€£$]", t):
                cells.append((td.start, t))
        last_row = max((tr.end for tr in doc.root.iter("tr") if re.match(r"row_\d+$", tr.get("id"))), default=0)
        after = [t for pos, t in cells if pos > last_row]
        for k, v in zip(["individual_total", "package_price", "cost_to_you"], after):
            tot[k] = v
        sl = doc.first_id("savings_line")
        if sl is not None:
            m = re.search(r"[$€£]\s?\d[\d.,]*|\d[\d.,]*\s?[€£$]", sl.text(" "))
            tot["you_save"] = m.group(0) if m else ""
    money = r"[$€£]\s?\d[\d,]*(?:\.\d\d)?|\d[\d.,]*\s?[€£]"
    pt = next(iter(doc.by_class("package_title")), None)
    if pt is not None and not tot["package_price"]:          # 2006: <span class="package_title">$79.95</span>
        for n in doc.by_class("package_title"):
            m = re.fullmatch(money, norm(n.text(" ")))
            if m:
                tot["package_price"] = tot["cost_to_you"] = m.group(0)
    for n in doc.by_class("discount_description"):
        t = norm(n.text(" "))
        m = re.search(r"would be\s+(" + money + ")", t)
        if m and not tot["individual_total"]:
            tot["individual_total"] = m.group(1)
        m = re.search(r"save\s+(" + money + ")", t, re.I)
        if m and not tot["you_save"]:
            tot["you_save"] = m.group(1)
    rec["totals"] = tot
    blocks = parse_purchase_blocks(doc, url)
    rec["purchase"] = blocks
    final = next((b for b in blocks if b["price_raw"]), None)
    rec["price_raw"] = final["price_raw"] if final else (tot["cost_to_you"] or tot["package_price"])
    rec["list_price_raw"] = (final["original_price"] or final["price_raw"]) if final else rec["price_raw"]
    rec["discount_pct"] = final["discount_pct"] if final else None

    title = det["title"]
    if not title:
        gn = next(iter(doc.by_class("game_name")), None)
        if gn is not None:
            title = norm(gn.text(" "))
    if not title:
        pc = next(iter(doc.by_class("purchaseArea_content")), None)
        if pc is not None:
            title = norm(pc.text("\n").split("\n")[0])
    if not title and not title_tag:
        # mobile pages set the title from script: document.title = "Save 30% on <name> on Steam" (localized)
        m = re.search(r'document\.title\s*=\s*"((?:[^"\\]|\\.)*)"', raw)
        if m:
            t = norm(htmlmod.unescape(m.group(1)))
            t = re.sub(r"^\S+\s+\d+%\s+\S+\s+", "", t)          # "Save 30% on" / "ประหยัด 30% สำหรับ"
            t = re.sub(r"\s+\S+\s+Steam$", "", t)               # "on Steam" / "บน Steam" / "auf Steam"
            title = t
    if not title and title_tag:
        title = re.sub(r"^(?:Steam\s*[-:]\s*|Package:\s*)|\s+on Steam$", "", title_tag).strip()
    if not title and final and lang == "english":
        title = re.sub(r"^Buy\s+", "", final["name"])
    rec["title"] = title
    v6_details(doc, det, lang, url)
    rec["release_date"], rec["release_precision"] = parse_date(det["release_raw"], lang)
    rec["specs"] = parse_specs(doc)
    rec["metascore"], _ = parse_metascore(doc, url)
    rec["rating"], rec["rating_descriptors"] = parse_rating(doc)
    rec["links"] = parse_links(doc, url)
    rec["images"] = gfx_files(raw, "sub", subid)
    desc = description_html(doc)
    if not desc:
        for box in doc.by_class("leftCol_2"):
            t = box.text("\n")
            if re.search(r"about the package|about the game", t, re.I):
                h = doc.inner_html(box)
                h = re.sub(r"(?is)^.*?about the (?:package|game)\s*(?:</[^>]+>\s*)*", "", h).strip()
                if len(norm(re.sub(r"<[^>]+>", " ", h))) > 20:
                    desc = h
                    break
    if not desc:
        cp = next(iter(doc.by_class("copy")), None)   # 2006: one-line package blurb
        desc = norm(cp.text(" ")) if cp is not None else ""
    rec["description_html"] = desc if _english_ok(lang, re.sub(r"<[^>]+>", " ", desc)) else ""
    rec["extras"] = page_extras(doc, raw, subid, url, lang)
    if not uniq:
        rec["issues"].append("no_app_list")
    if not det["developers"] and not det["genres"]:
        rec["issues"].append("no_details")
    if lang != "english":
        rec["issues"].append("page_language:" + lang)
    return rec


# =============================================================================
# Pass 1 driver (worker)
# =============================================================================
def decode_page(data):
    head = data[:3000].decode("latin-1", "replace").lower()
    m = re.search(r'charset=["\']?([a-z0-9_-]+)', head)
    enc = m.group(1) if m else None
    for e in ["utf-8", enc, "cp1252"]:
        if not e:
            continue
        try:
            return data.decode(e)
        except (LookupError, UnicodeDecodeError):
            continue
    return data.decode("cp1252", "replace")


def parse_file(job):
    kind, pid, path, url = job
    url = re.sub(r"^https?://web\.archive\.org/web/\d+[a-z_]*/", "", url or "")
    try:
        with open(path, "rb") as f:
            raw = decode_page(f.read())
        rec = parse_app_page(raw, pid, url) if kind == "app" else parse_sub_page(raw, pid, url)
        rec["file"] = path
        rec["url"] = url
        return rec
    except Exception as e:  # keep going; report it
        return {"type": kind, "id": pid, "file": path, "url": url, "error": f"{type(e).__name__}: {e}"}


def load_manifest(pages_dir):
    out = {}
    mf = os.path.join(pages_dir, "manifest.tsv")
    if os.path.isfile(mf):
        with open(mf, encoding="utf-8", errors="replace") as f:
            header = f.readline().rstrip("\n").split("\t")
            for line in f:
                row = dict(zip(header, line.rstrip("\n").split("\t")))
                if row.get("status") not in ("done", "fallback") or not row.get("id", "").isdigit():
                    continue
                out[(row["kind"], int(row["id"]))] = row
    return out


def collect_jobs(pages_dirs):
    jobs, seen = [], set()
    for d in pages_dirs:
        man = load_manifest(d)
        for kind, folder in (("app", "apps"), ("sub", "subs")):
            p = os.path.join(d, folder)
            if not os.path.isdir(p):
                continue
            for fn in os.listdir(p):
                m = re.fullmatch(r"(\d+)\.html", fn)
                if not m:
                    continue
                pid = int(m.group(1))
                if (kind, pid) in seen:
                    continue
                seen.add((kind, pid))
                row = man.get((kind, pid), {})
                jobs.append((kind, pid, os.path.join(p, fn), row.get("wayback_url", ""), row.get("capture_ts", "")))
    return jobs


def run_pass1(jobs, cache_path, workers, log):
    cache = sqlite3.connect(cache_path)
    cache.execute("CREATE TABLE IF NOT EXISTS pages (path TEXT PRIMARY KEY, size INTEGER, mtime REAL, "
                  "version INTEGER, data TEXT)")
    have = {r[0]: (r[1], r[2], r[3]) for r in cache.execute("SELECT path,size,mtime,version FROM pages")}
    results, todo = [], []
    for kind, pid, path, url, ts in jobs:
        try:
            st = os.stat(path)
        except OSError:
            continue
        h = have.get(path)
        if h and h[0] == st.st_size and abs(h[1] - st.st_mtime) < 1 and h[2] == PARSER_VERSION:
            continue
        todo.append(((kind, pid, path, url), st.st_size, st.st_mtime))
    log(f"Pass 1: {len(jobs)} pages, {len(jobs) - len(todo)} cached, {len(todo)} to parse with {workers} workers")
    t0, done = time.time(), 0
    if todo:
        with ProcessPoolExecutor(max_workers=workers) as ex:
            futs = {ex.submit(parse_file, job): (job, size, mtime) for job, size, mtime in todo}
            for fut in as_completed(futs):
                job, size, mtime = futs[fut]
                rec = fut.result()
                cache.execute("INSERT OR REPLACE INTO pages VALUES (?,?,?,?,?)",
                              (job[2], size, mtime, PARSER_VERSION, json.dumps(rec, ensure_ascii=False)))
                done += 1
                if done % 200 == 0:
                    cache.commit()
                    rate = done / max(0.1, time.time() - t0)
                    log(f"  parsed {done}/{len(todo)}  ({rate:.1f}/s, ~{(len(todo) - done) / rate / 60:.1f} min left)")
        cache.commit()
    by_path = {}
    for path, data in cache.execute("SELECT path, data FROM pages"):
        by_path[path] = data
    for kind, pid, path, url, ts in jobs:
        data = by_path.get(path)
        if data is None:
            continue
        rec = json.loads(data)
        rec["capture_ts"] = ts
        results.append(rec)
    cache.close()
    return results


# =============================================================================
# Pass 2: cross reference
# =============================================================================
def title_key(t):
    t = unicodedata.normalize("NFKD", htmlmod.unescape(t or "")).lower()
    t = re.sub(r"[™®©]|\(tm\)|\(r\)", "", t)
    return re.sub(r"[^a-z0-9]+", " ", t).strip()


def base_title(t):
    k = title_key(t)
    k = re.sub(r"\b(free )?(single ?player |multi ?player |tech )?demo\b.*$", "", k)
    k = re.sub(r"\b(hd |official |gameplay |launch |e3 |teaser |cinematic |announcement )*(trailer|teaser|video)\b.*$", "", k)
    return k.strip()


def stub_app(aid, title, kind, parent_rec, price="", subid=None, date=""):
    """Minimal record for an app only named on another page (its own page was never captured)."""
    rd, prec = parse_date(date) if date else (None, "")
    return {"type": "app", "id": aid, "era": "from_parent_page", "lang": "english", "derived": True,
            "issues": [f"page_not_captured:named_on_app_{parent_rec['id']}"], "title": title, "title_tag": "",
            "details": {"title": title, "genres": [], "developers": [], "publishers": [], "release_raw": date,
                        "languages": [], "language_note": "", "resolution": "", "length": "", "franchise": "",
                        "drm": "", "other": {}},
            "release_date": rd, "release_precision": prec, "specs": [], "metascore": None, "metascore_url": "",
            "rating": None, "rating_descriptors": "", "links": [], "description_html": "", "sysreq": {},
            "sysreq_other": {}, "sysreq_html": "",
            "packages": ([{"subid": subid, "name": title, "price_raw": price, "price": parse_money(price)[1],
                           "list_price": parse_money(price)[1], "currency": parse_money(price)[2], "bundleid": None,
                           "original_price": "", "discount_pct": None, "contents": [], "external": False,
                           "button_href": "", "note": ""}] if (price or subid) else []),
            "extras": {}, "related": {"parent": parent_rec["id"], "dlc_parent": None, "demos": [], "trailers": [],
                                      "subs": [subid] if subid else []},
            "screenshots": [], "flash": [], "movies": [], "html5_movies": [], "images": {}, "coming_soon": False,
            "coming_soon_text": "", "kind": kind, "mod_engine": None, "capture_ts": parent_rec.get("capture_ts", ""),
            "url": "", "file": ""}


def pass2(apps, subs, log):
    stats = Counter()
    # ---- legacy genre ids -> names (learned from English pages) -------------
    gid_names = defaultdict(Counter)
    for r in list(apps.values()) + list(subs.values()):
        for g in r["details"]["genres"]:
            if g.get("legacy_id") is not None and g.get("text"):
                gid_names[g["legacy_id"]][g["text"]] += 1
    gid_map = {k: v.most_common(1)[0][0] for k, v in gid_names.items()}
    slug_names = Counter()
    for r in list(apps.values()) + list(subs.values()):
        for g in r["details"]["genres"]:
            name = g.get("slug") or (gid_map.get(g["legacy_id"]) if g.get("legacy_id") is not None else None) \
                or g.get("text")
            if name:
                g["name"] = name
            slug_names[name] += 1

    # ---- DLC listed on a game page -> the DLC's parent ---------------------------
    for a in list(apps.values()):
        for d in a.get("extras", {}).get("dlc", []):
            if d["appid"] in apps:
                if not apps[d["appid"]]["related"].get("dlc_parent"):
                    apps[d["appid"]]["related"]["dlc_parent"] = a["id"]
                    if apps[d["appid"]]["kind"] == "game":
                        apps[d["appid"]]["kind"] = "dlc"
                        stats["kind_dlc_from_parent_list"] += 1
            elif d["name"]:
                apps[d["appid"]] = stub_app(d["appid"], d["name"], "dlc", a, price=d["price"], subid=d["subid"])
                apps[d["appid"]]["related"]["dlc_parent"] = a["id"]
                stats["dlc_known_only_from_parent_page"] += 1
    # ---- trailers / demos named on a game page but never captured themselves -----
    for a in list(apps.values()):
        for tid, info in a.get("extras", {}).get("related_titles", {}).items():
            tid = int(tid)   # JSON cache turns dict keys into strings
            if tid not in apps and info["title"]:
                apps[tid] = stub_app(tid, info["title"], info["kind"], a, date=info["date"])
                if info["kind"] == "demo":
                    a["related"]["demos"].append(tid)
                elif tid not in a["related"]["trailers"]:
                    a["related"]["trailers"].append(tid)
                stats[f"{info['kind']}_known_only_from_parent_page"] += 1

    # ---- apps listed inside a package but never captured themselves ------------
    for sb in list(subs.values()):
        for x in sb.get("apps", []):
            aid = x["appid"]
            if aid in apps or not x.get("name"):
                continue
            st = stub_app(aid, x["name"], "game", {"id": 0, "capture_ts": sb.get("capture_ts", "")},
                          price=x.get("price") or "")
            st["issues"] = [f"page_not_captured:listed_in_sub_{sb['id']}"]
            st["era"] = "from_sub_page"
            st["related"]["parent"] = None
            if x.get("devpub"):
                parts = [norm(v) for v in x["devpub"].split("|")]
                st["details"]["developers"] = [{"name": clean_name(parts[0]), "url": "", "role": "developer"}]
                if len(parts) > 1 and parts[1]:
                    st["details"]["publishers"] = [{"name": clean_name(parts[1]), "url": "", "role": "publisher"}]
            if (x.get("rating") or "").isdigit():
                st["metascore"] = int(x["rating"])
            rel = re.sub(r"^(released|available)\s*", "", x.get("released") or "", flags=re.I)
            if rel:
                st["details"]["release_raw"] = rel
                st["release_date"], st["release_precision"] = parse_date(rel)
            if re.search(r"\bdemo\b", x["name"], re.I):
                st["kind"] = "demo"
            apps[aid] = st
            stats["apps_known_only_from_sub_page"] += 1

    # ---- demo / video parents ------------------------------------------------
    titles = defaultdict(list)
    for a in apps.values():
        if a["kind"] in ("game", "mod", "dlc") and a.get("title"):
            titles[title_key(a["title"])].append(a["id"])
    for a in apps.values():
        for d in a["related"]["demos"]:
            if d in apps and apps[d]["kind"] != "video":
                if apps[d]["kind"] != "demo":
                    apps[d]["kind"] = "demo"
                    stats["kind_demo_from_parent_link"] += 1
                apps[d]["parent"] = apps[d].get("parent") or a["id"]
        for t in a["related"]["trailers"]:
            if t in apps:
                if apps[t]["kind"] == "demo":
                    apps[t]["parent"] = apps[t].get("parent") or a["id"]
                elif apps[t]["kind"] in ("video",) or apps[t].get("flash"):
                    apps[t]["kind"] = "video"
                    apps[t]["parent"] = apps[t].get("parent") or a["id"]
            a.setdefault("child_trailers", [])
            if t not in a["child_trailers"]:
                a["child_trailers"].append(t)
    for a in apps.values():
        if a["kind"] in ("demo", "video"):
            p = a.get("parent") or a["related"]["parent"]
            if not p:
                cands = titles.get(base_title(a.get("title", "")), [])
                if len(cands) >= 1:
                    p = sorted(cands)[0]
                    stats["parent_by_title"] += 1
            a["parent"] = p
            if p:
                stats[f"{a['kind']}_with_parent"] += 1
            else:
                stats[f"{a['kind']}_without_parent"] += 1
        elif a["kind"] == "dlc":
            a["parent"] = a["related"]["dlc_parent"]
        else:
            a["parent"] = None

    # ---- sub contents / names from app pages ---------------------------------
    name_index = defaultdict(set)
    for a in apps.values():
        if a.get("title"):
            name_index[title_key(a["title"])].add(a["id"])
    # learn the localized "Buy X" wording per page language from boxes whose name contains the app title
    affix = defaultdict(Counter)
    for a in apps.values():
        t = norm(a.get("title"))
        if not t:
            continue
        for b in a["packages"]:
            nm = norm(b["name"])
            if nm.endswith(t) and len(nm) > len(t):
                affix[a["lang"]][("pre", nm[:-len(t)])] += 1
            elif nm.startswith(t) and len(nm) > len(t):
                affix[a["lang"]][("suf", nm[len(t):])] += 1
    buy_words = {lng: [k for k, n in c.most_common(3) if n >= 3] for lng, c in affix.items()}

    def strip_buy(name, lng):
        nm = norm(name)
        for side, w in buy_words.get(lng, []) + buy_words.get("english", []):
            if side == "pre" and nm.startswith(w) and len(nm) > len(w):
                return norm(nm[len(w):])
            if side == "suf" and nm.endswith(w) and len(nm) > len(w):
                return norm(nm[:-len(w)])
        return re.sub(r"^Buy\s+", "", nm)

    for a in apps.values():
        for b in a["packages"]:
            b["clean_name"] = strip_buy(b["name"], a["lang"])
    app_sub_refs = defaultdict(list)   # subid -> [(appid, block)]
    for a in apps.values():
        for b in a["packages"]:
            if b.get("subid"):
                app_sub_refs[b["subid"]].append((a["id"], b))
    for sid, refs in app_sub_refs.items():
        s = subs.get(sid)
        if s is None:
            # never captured: build a sub from the purchase boxes
            aid, b = refs[0]
            s = {"type": "sub", "id": sid, "era": "from_app_page", "lang": apps[aid]["lang"], "issues": ["sub_page_not_captured"],
                 "title": "",
                 "details": {"title": "", "genres": [], "developers": [], "publishers": [], "release_raw": "",
                             "languages": [], "language_note": "", "other": {}},
                 "apps": [], "totals": {"individual_total": "", "package_price": b["price_raw"], "cost_to_you": "",
                                        "you_save": ""},
                 "purchase": [], "price_raw": b["price_raw"], "discount_pct": b.get("discount_pct"),
                 "release_date": None, "release_precision": "", "specs": [], "metascore": None, "links": [],
                 "images": {}, "capture_ts": apps[aid].get("capture_ts", ""), "url": "", "derived": True}
            subs[sid] = s
            stats["subs_from_app_pages"] += 1
        member_ids = {x["appid"] for x in s["apps"]}
        if not s["apps"]:
            for aid, b in refs:
                names = b.get("contents") or []
                if names:
                    for nm in names:
                        ids = name_index.get(title_key(nm), set())
                        for i in sorted(ids)[:1]:
                            if i not in member_ids:
                                s["apps"].append({"appid": i, "name": nm, "price": "", "rating": "", "devpub": "",
                                                  "released": "", "derived": "package_contents"})
                                member_ids.add(i)
                elif aid not in member_ids:
                    s["apps"].append({"appid": aid, "name": apps[aid].get("title", ""), "price": "", "rating": "",
                                      "devpub": "", "released": "", "derived": "app_page"})
                    member_ids.add(aid)
            if s["apps"]:
                stats["sub_app_lists_from_app_pages"] += 1
        if not s.get("title"):
            # English boxes first, then any language with its learned "Buy" wording removed
            ordered = sorted(refs, key=lambda r: apps[r[0]]["lang"] != "english")
            for aid, b in ordered:
                if b.get("clean_name"):
                    s["title"] = b["clean_name"]
                    break
        if not s.get("price_raw"):
            s["price_raw"] = refs[0][1]["price_raw"]

    # ---- sub details from member apps (pass for layouts without a details box) ---
    for s in subs.values():
        det = s["details"]
        members = [apps[x["appid"]] for x in s["apps"] if x["appid"] in apps]
        filled = []
        if not det["developers"]:
            for m in members:
                det["developers"] += [d for d in m["details"]["developers"] if d not in det["developers"]]
            if not det["developers"]:
                for x in s["apps"]:  # legacy row "Name<br>Developer" / 2008 "Dev | Pub"
                    dp = [norm(p) for p in (x.get("devpub") or "").split("|")]
                    if dp and dp[0]:
                        d = {"name": clean_name(dp[0]), "url": ""}
                        if d not in det["developers"]:
                            det["developers"].append(d)
                    if len(dp) > 1 and dp[1]:
                        p = {"name": clean_name(dp[1]), "url": ""}
                        if p not in det["publishers"]:
                            det["publishers"].append(p)
            if det["developers"]:
                filled.append("developers")
        if not det["publishers"]:
            for m in members:
                det["publishers"] += [d for d in m["details"]["publishers"] if d not in det["publishers"]]
            if det["publishers"]:
                filled.append("publishers")
        if not det["genres"]:
            for m in members:
                for g in m["details"]["genres"]:
                    if g.get("name") and g["name"] not in [x.get("name") for x in det["genres"]]:
                        det["genres"].append(g)
            if det["genres"]:
                filled.append("genres")
        if not det["languages"]:
            langs = {}
            for m in members:
                for l in m["details"]["languages"]:
                    langs.setdefault(l["name"], {"name": l["name"], "support": "unknown"})
            det["languages"] = list(langs.values())
            if det["languages"]:
                filled.append("languages")
        if not s["specs"]:
            seen = set()
            for m in members:
                for sp in m["specs"]:
                    k = sp["slug"] or sp["text"]
                    if k not in seen and sp["slug"] not in ("demo",):
                        seen.add(k)
                        s["specs"].append(sp)
            if s["specs"]:
                filled.append("specs")
        if not s.get("release_date"):
            dates = [m["release_date"] for m in members if m.get("release_date")]
            if dates:
                s["release_date"] = min(dates)
                s["release_precision"] = "derived"
                filled.append("release_date")
        if filled:
            s.setdefault("issues", []).append("details_from_member_apps:" + ",".join(filled))
            stats["subs_details_from_apps"] += 1
    return stats, gid_map


# =============================================================================
# Pass 3: developers / publishers de-dup
# =============================================================================
def name_key(name):
    s = unicodedata.normalize("NFKC", htmlmod.unescape(name or ""))
    s = re.sub(r"[™®©]|\(tm\)|\(r\)|\(c\)", "", s, flags=re.I)
    s = re.sub(r"\s+", " ", s).strip(" .,;").casefold()
    return s


CORP_SUFFIX = re.compile(r"[,.]?\s+(inc|ltd|llc|limited|gmbh|s\.?a|s\.?r\.?l|corp|corporation|co|plc|ab|oy|as|bv|kk|pty)\.?$", re.I)


_COMPANY_SPLIT = re.compile(r",\s+(?:and\s+|&\s+)?|\s+/\s+")
_COMPANY_SUFFIX_PART = re.compile(r"^(?:inc|ltd|llc|limited|gmbh|s\.?\s?r\.?\s?o|s\.?\s?l|s\.?\s?a|s\.?\s?r\.?\s?l|corp|"
                                  r"corporation|co|plc|ab|oy|as|bv|kk|pty|kg|ag|sas|sarl|spa|s\.?p\.?a)\b\.?", re.I)


def split_company_lists(apps, subs, log=None):
    """One store link whose text names several companies ("SQUARE ENIX, Eidos Interactive",
    "Anuman / Microids") -> one entry per company. Only split when every part is itself a company some
    page names on its own, so "Might and Delight" or "Pirates, Vikings and Knights II Team" stay whole."""
    known = {"developer": set(), "publisher": set()}
    for r in list(apps.values()) + list(subs.values()):
        for role in ("developer", "publisher"):
            for d in r["details"][role + "s"]:
                known[role].add(name_key(clean_name(d["name"])))
    either = known["developer"] | known["publisher"]
    n_split = 0
    for r in list(apps.values()) + list(subs.values()):
        for role in ("developer", "publisher"):
            out = []
            for d in r["details"][role + "s"]:
                nm = clean_name(d["name"])
                parts = [p.strip() for p in _COMPANY_SPLIT.split(nm) if p and p.strip()]
                merged = []
                for p in parts:     # ", Inc." / ", s.r.o." belong to the name before them
                    if merged and (_COMPANY_SUFFIX_PART.match(p) or p.startswith("(")):
                        merged[-1] = merged[-1] + ", " + p
                    else:
                        merged.append(p)
                if len(merged) > 1 and all(name_key(p) in either for p in merged):
                    for p in merged:
                        if name_key(p) not in {name_key(x["name"]) for x in out}:
                            out.append(dict(d, name=p))
                    n_split += 1
                elif name_key(nm) not in {name_key(x["name"]) for x in out}:
                    out.append(d)
            r["details"][role + "s"] = out
    if log:
        log(f"  company lists split into separate companies: {n_split}")


def build_companies(apps, subs):
    """Return {'developer': {key: (name, url)}, 'publisher': {...}}, near-duplicate report."""
    data = {"developer": defaultdict(Counter), "publisher": defaultdict(Counter)}
    urls = {"developer": defaultdict(Counter), "publisher": defaultdict(Counter)}
    for r in list(apps.values()) + list(subs.values()):
        for role in ("developer", "publisher"):
            for d in r["details"][role + "s"]:
                nm = clean_name(d["name"])
                if not nm or len(nm) > 250:
                    continue
                k = name_key(nm)
                if not k:
                    continue
                data[role][k][nm] += 1
                if d.get("url"):
                    urls[role][k][d["url"]] += 1
    out, near = {}, []
    for role in ("developer", "publisher"):
        out[role] = {}
        for k, names in data[role].items():
            # prefer the most common spelling; ties -> the one with most capitals / no trailing space
            best = sorted(names.items(), key=lambda kv: (-kv[1], -sum(ch.isupper() for ch in kv[0]), kv[0]))[0][0]
            url = urls[role][k].most_common(1)[0][0] if urls[role][k] else ""
            out[role][k] = (best, url)
        groups = defaultdict(list)
        for k, (nm, _) in out[role].items():
            groups[CORP_SUFFIX.sub("", k).strip(" ,.")].append(nm)
        for base, nms in groups.items():
            if len(nms) > 1:
                near.append(f"{role}\t" + " | ".join(sorted(nms)))
    return out, near


# =============================================================================
# SQL writing
# =============================================================================
def q(v):
    if v is None:
        return "NULL"
    if isinstance(v, bool):
        return "1" if v else "0"
    if isinstance(v, (int, float)):
        return repr(v) if isinstance(v, float) else str(v)
    s = str(v).replace("\\", "\\\\").replace("'", "''").replace("\x00", "")
    return "'" + s + "'"


def write_sql(path, lines):
    tmp = path + ".part"
    with open(tmp, "w", encoding="utf-8", newline="\n") as f:
        f.write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=1;\n\n")
        for ln in lines:
            f.write(ln)
            f.write("\n")
    os.replace(tmp, path)


ARCHIVE_APP_DDL = """-- Tables this file needs (same definitions as sql/steam_games_2007_schema.sql).
CREATE TABLE IF NOT EXISTS genres (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_genres (app_id INT, genre_id INT, PRIMARY KEY (app_id, genre_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_related (app_id INT, related_app_id INT, relation_type VARCHAR(50), PRIMARY KEY (app_id, related_app_id, relation_type)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS trailer_links (id INT AUTO_INCREMENT PRIMARY KEY, trailer_app_id INT NOT NULL, link_type VARCHAR(50) NOT NULL, url TEXT NOT NULL, title VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_trailer_type (trailer_app_id, link_type)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Sections only some pages carry. No foreign key to games: trailers and DLC known only
-- from a parent page have notes too.
CREATE TABLE IF NOT EXISTS app_page_notes (app_id INT, note_type VARCHAR(30), note_html TEXT NOT NULL, PRIMARY KEY (app_id, note_type)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_press_reviews (id INT AUTO_INCREMENT PRIMARY KEY, app_id INT NOT NULL, quote TEXT NOT NULL, source VARCHAR(255) NULL, url TEXT NULL, sort_order INT DEFAULT 0, UNIQUE KEY uq_app_order (app_id, sort_order)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_awards (id INT AUTO_INCREMENT PRIMARY KEY, app_id INT NOT NULL, award_text VARCHAR(500) NULL, image_url TEXT NULL, is_heading TINYINT(1) NOT NULL DEFAULT 0, sort_order INT DEFAULT 0, UNIQUE KEY uq_app_order (app_id, sort_order)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_rating_descriptors (app_id INT, descriptor VARCHAR(150), PRIMARY KEY (app_id, descriptor)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_platforms (app_id INT, platform ENUM('win','mac','linux'), PRIMARY KEY (app_id, platform)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS system_requirements_other_os (app_id INT, platform ENUM('mac','linux'), requirement_type ENUM('minimum','recommended'), os VARCHAR(255) NULL, processor VARCHAR(255) NULL, memory VARCHAR(100) NULL, graphics VARCHAR(255) NULL, hard_drive VARCHAR(100) NULL, sound VARCHAR(255) NULL, network VARCHAR(255) NULL, other_notes TEXT NULL, PRIMARY KEY (app_id, platform, requirement_type)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_dlc (app_id INT, dlc_app_id INT, dlc_name VARCHAR(255) NULL, price VARCHAR(50) NULL, sub_id INT NULL, sort_order INT DEFAULT 0, PRIMARY KEY (app_id, dlc_app_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_purchase_notes (app_id INT PRIMARY KEY, note_html TEXT NOT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Every developer / publisher a page names (game_details keeps only the first of each).
CREATE TABLE IF NOT EXISTS game_developers (app_id INT, developer_id INT, role VARCHAR(20) NOT NULL DEFAULT 'developer', sort_order INT DEFAULT 0, PRIMARY KEY (app_id, developer_id, role), INDEX idx_dev (developer_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_publishers (app_id INT, publisher_id INT, sort_order INT DEFAULT 0, PRIMARY KEY (app_id, publisher_id), INDEX idx_pub (publisher_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Video pages: producer / publisher / genre links (trailers are not rows in games).
CREATE TABLE IF NOT EXISTS trailer_developers (trailer_app_id INT, developer_id INT, role VARCHAR(20) NOT NULL DEFAULT 'producer', PRIMARY KEY (trailer_app_id, developer_id, role)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS trailer_publishers (trailer_app_id INT, publisher_id INT, PRIMARY KEY (trailer_app_id, publisher_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS trailer_genres (trailer_app_id INT, genre_id INT, PRIMARY KEY (trailer_app_id, genre_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS franchises (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL UNIQUE) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS game_franchises (app_id INT, franchise_id INT, PRIMARY KEY (app_id, franchise_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE game_languages ADD COLUMN IF NOT EXISTS audio_support ENUM('unknown','full','subtitles','text_only') NOT NULL DEFAULT 'unknown';
ALTER TABLE trailer_languages ADD COLUMN IF NOT EXISTS audio_support ENUM('unknown','full','subtitles','text_only') NOT NULL DEFAULT 'unknown';
-- The store's Interface / Full audio / Subtitles grid, one flag per column (NULL = the page only listed the
-- language without saying).
ALTER TABLE game_languages ADD COLUMN IF NOT EXISTS has_interface TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS has_full_audio TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS has_subtitles TINYINT(1) NULL;
ALTER TABLE trailer_languages ADD COLUMN IF NOT EXISTS has_interface TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS has_full_audio TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS has_subtitles TINYINT(1) NULL;
-- "Includes 35 Steam Achievements" and the achievement icons shown under it.
CREATE TABLE IF NOT EXISTS app_achievements (app_id INT PRIMARY KEY, achievement_count INT NOT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_achievement_icons (app_id INT, sort_order INT, filename VARCHAR(255) NOT NULL, title VARCHAR(255) NULL, icon_url TEXT NULL, PRIMARY KEY (app_id, sort_order)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Which archived page each app row came from, and the language that page was in.
-- Every product image the page referenced (screenshots are in screenshots): header, capsules, the store page
-- background, inline description art under extras/.
CREATE TABLE IF NOT EXISTS app_images (app_id INT, filename VARCHAR(255), image_role VARCHAR(20) NOT NULL, source_url TEXT NULL, PRIMARY KEY (app_id, filename)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_page_sources (app_id INT PRIMARY KEY, page_language VARCHAR(30) NOT NULL, layout VARCHAR(10) NULL, capture_ts VARCHAR(14) NULL, source_url TEXT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
"""

ARCHIVE_SUB_DDL = """-- Tables this file needs (same definitions as sql/steam_subs_2009_schema.sql).
CREATE TABLE IF NOT EXISTS subs (sub_id INT PRIMARY KEY, title VARCHAR(255) NOT NULL, individual_total VARCHAR(100) NULL, package_price VARCHAR(100) NULL, cost_to_you VARCHAR(100) NULL, you_save VARCHAR(100) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_title (title)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_apps (sub_id INT, app_id INT, app_name VARCHAR(255) NULL, item_price VARCHAR(100) NULL, item_rating VARCHAR(50) NULL, PRIMARY KEY (sub_id, app_id), INDEX idx_app (app_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_dates (sub_id INT PRIMARY KEY, release_date DATE NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_developers (sub_id INT, developer_id INT, PRIMARY KEY (sub_id, developer_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_publishers (sub_id INT, publisher_id INT, PRIMARY KEY (sub_id, publisher_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS genres (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_genres (sub_id INT, genre_id INT, PRIMARY KEY (sub_id, genre_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_languages (sub_id INT, language_id INT, PRIMARY KEY (sub_id, language_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_language_notes (sub_id INT PRIMARY KEY, note_html TEXT NOT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_specs (sub_id INT, spec_name VARCHAR(100), PRIMARY KEY (sub_id, spec_name)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- description / legal / purchase_note / purchase_offer / drm / notice / promo shown on the package page
CREATE TABLE IF NOT EXISTS sub_page_notes (sub_id INT, note_type VARCHAR(30), note_html TEXT NOT NULL, PRIMARY KEY (sub_id, note_type)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_ratings (sub_id INT PRIMARY KEY, game_rating VARCHAR(50) NOT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_categories (sub_id INT, category_id INT, PRIMARY KEY (sub_id, category_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS franchises (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL UNIQUE) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_franchises (sub_id INT, franchise_id INT, PRIMARY KEY (sub_id, franchise_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_rating_descriptors (sub_id INT, descriptor VARCHAR(150), PRIMARY KEY (sub_id, descriptor)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Package prices as numbers next to the printed text columns: bundle_price is the "Bundle cost" /
-- "Package price" line, individual_total_price the "Price of individual games" line.
ALTER TABLE subs ADD COLUMN IF NOT EXISTS bundle_price DECIMAL(10,2) NULL, ADD COLUMN IF NOT EXISTS individual_total_price DECIMAL(10,2) NULL, ADD COLUMN IF NOT EXISTS savings_amount DECIMAL(10,2) NULL, ADD COLUMN IF NOT EXISTS price_currency VARCHAR(8) NULL;
ALTER TABLE sub_languages ADD COLUMN IF NOT EXISTS audio_support ENUM('unknown','full','subtitles','text_only') NOT NULL DEFAULT 'unknown', ADD COLUMN IF NOT EXISTS has_interface TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS has_full_audio TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS has_subtitles TINYINT(1) NULL;
CREATE TABLE IF NOT EXISTS sub_platforms (sub_id INT, platform ENUM('win','mac','linux'), PRIMARY KEY (sub_id, platform)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_images (sub_id INT, filename VARCHAR(255), image_role VARCHAR(20) NOT NULL, source_url TEXT NULL, PRIMARY KEY (sub_id, filename)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sub_page_sources (sub_id INT PRIMARY KEY, page_language VARCHAR(30) NOT NULL, layout VARCHAR(10) NULL, capture_ts VARCHAR(14) NULL, source_url TEXT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
"""


class Emitter:
    def __init__(self, companies, update_existing):
        self.comp = companies
        self.upd = update_existing
        self.languages_used = {}

    def company(self, role, name):
        k = name_key(clean_name(name))
        v = self.comp[role].get(k)
        return v[0] if v else None

    def company_ref(self, role, name):
        nm = self.company(role, name)
        table = "developers" if role == "developer" else "publishers"
        return f"(SELECT id FROM {table} WHERE name={q(nm)} LIMIT 1)" if nm else "NULL"

    def lang_ref(self, name):
        c = canon_language(name)
        if not c:
            return None
        self.languages_used[c[0]] = c[1]
        return f"(SELECT id FROM languages WHERE name={q(c[0])} LIMIT 1)"

    def upsert(self, table, cols, vals, update_cols):
        base = f"INSERT {'IGNORE ' if not self.upd else ''}INTO {table} ({', '.join(cols)}) VALUES ({', '.join(vals)})"
        if self.upd and update_cols:
            base += " ON DUPLICATE KEY UPDATE " + ", ".join(f"{c}=VALUES({c})" for c in update_cols)
        return base + ";"


def language_values(em, owner_id, langs):
    """'(id, (SELECT language id), audio_support, has_interface, has_full_audio, has_subtitles)' tuples,
    one per language. A language listed twice ("German" and "German;" rows) gets the union of its flags."""
    merged, order = {}, []
    for l in langs:
        ref = em.lang_ref(l.get("name") or "")
        if not ref:
            continue
        if ref not in merged:
            merged[ref] = {k: l.get(k) for k in ("interface", "full_audio", "subtitles")}
            order.append(ref)
        else:
            for k in ("interface", "full_audio", "subtitles"):
                a, b = merged[ref][k], l.get(k)
                merged[ref][k] = None if a is None and b is None else max(a or 0, b or 0)
    out = []
    for ref in order:
        f = merged[ref]
        support = ("full" if f["full_audio"] else "subtitles" if f["subtitles"] else
                   "text_only" if f["interface"] and f["full_audio"] is not None else "unknown")
        out.append(f"({owner_id}, {ref}, {q(support)}, {q(f['interface'])}, {q(f['full_audio'])}, {q(f['subtitles'])})")
    return out


CURRENCY_CODES = {"$": "USD", "USD": "USD", "€": "EUR", "EUR": "EUR", "£": "GBP", "GBP": "GBP", "R$": "BRL",
                  "руб": "RUB", "руб.": "RUB", "pуб": "RUB", "pуб.": "RUB", "¥": "JPY"}


def money_value(text):
    """(amount, ISO currency) for the first price in text; (None, None) when there is none."""
    raw, val, cur = parse_money(text or "")
    if val is None or not raw:
        return None, None
    return round(val, 2), CURRENCY_CODES.get(cur, cur or None) or None


def lang_insert(table, id_col, values, update):
    cols = f"({id_col}, language_id, audio_support, has_interface, has_full_audio, has_subtitles)"
    sql = f"INSERT {'' if update else 'IGNORE '}INTO {table} {cols} VALUES " + ", ".join(values)
    if update:
        sql += (" ON DUPLICATE KEY UPDATE audio_support=VALUES(audio_support), has_interface=VALUES(has_interface), "
                "has_full_audio=VALUES(has_full_audio), has_subtitles=VALUES(has_subtitles)")
    return sql + ";"


def company_rows(em, det):
    """[(role, canonical name)] for every developer / producer / publisher, page order, no repeats."""
    out = []
    for d in det["developers"]:
        nm = em.company("developer", d["name"])
        if nm and ("developer", nm, d.get("role") or "developer") not in out:
            out.append(("developer", nm, d.get("role") or "developer"))
    for d in det["publishers"]:
        nm = em.company("publisher", d["name"])
        if nm and ("publisher", nm, "publisher") not in out:
            out.append(("publisher", nm, "publisher"))
    return out


def emit_app_links(L, em, a, aid):
    det = a["details"]
    rows = company_rows(em, det)
    video = a["kind"] == "video"
    devs = [(nm, role) for kind, nm, role in rows if kind == "developer"]
    pubs = [nm for kind, nm, role in rows if kind == "publisher"]
    if devs:
        tbl, col = ("trailer_developers", "trailer_app_id") if video else ("game_developers", "app_id")
        extra = "" if video else ", sort_order"
        L.append(f"INSERT IGNORE INTO {tbl} ({col}, developer_id, role{extra}) VALUES " + ", ".join(
            f"({aid}, (SELECT id FROM developers WHERE name={q(nm)} LIMIT 1), "
            f"{q('producer' if video and role == 'developer' else role)}" + ("" if video else f", {i}") + ")"
            for i, (nm, role) in enumerate(devs)) + ";")
    if pubs:
        tbl, col = ("trailer_publishers", "trailer_app_id") if video else ("game_publishers", "app_id")
        extra = "" if video else ", sort_order"
        L.append(f"INSERT IGNORE INTO {tbl} ({col}, publisher_id{extra}) VALUES " + ", ".join(
            f"({aid}, (SELECT id FROM publishers WHERE name={q(nm)} LIMIT 1)" + ("" if video else f", {i}") + ")"
            for i, nm in enumerate(pubs)) + ";")
    gn = sorted({g["name"] for g in det["genres"] if g.get("name")})
    if gn and video:
        L.append("INSERT IGNORE INTO trailer_genres (trailer_app_id, genre_id) VALUES " + ", ".join(
            f"({aid}, (SELECT id FROM genres WHERE name={q(g)} LIMIT 1))" for g in gn) + ";")
    if det.get("franchise") and not video:
        L.append(f"INSERT IGNORE INTO franchises (name) VALUES ({q(det['franchise'][:255])});")
        L.append(f"INSERT IGNORE INTO game_franchises (app_id, franchise_id) VALUES "
                 f"({aid}, (SELECT id FROM franchises WHERE name={q(det['franchise'][:255])} LIMIT 1));")


def emit_app_extras(L, em, a, aid):
    ex = a.get("extras") or {}
    notes = {"legal": ex.get("legal_html"), "notice": ex.get("requirement_note"), "promo": ex.get("promo_html"),
             "short_description": ex.get("short_description"), "rating_notice": ex.get("rating_notice"),
             "early_access_devnotes": ex.get("early_access_note"),
             "drm": a["details"].get("drm"), "rating_descriptors": None}
    own = pick_own_package(a) or {}
    if own.get("note"):
        notes["purchase_offer"] = own["note"]
    for t, v in notes.items():
        if v:
            L.append(em.upsert("app_page_notes", ["app_id", "note_type", "note_html"], [str(aid), q(t), q(v)], ["note_html"]))
    if ex.get("purchase_note_html"):
        L.append(em.upsert("game_purchase_notes", ["app_id", "note_html"], [str(aid), q(ex["purchase_note_html"])],
                           ["note_html"]))
    for i, r in enumerate(ex.get("press_reviews", [])):
        L.append(em.upsert("app_press_reviews", ["app_id", "quote", "source", "url", "sort_order"],
                           [str(aid), q(r["quote"]), q(r["source"] or None), q(r.get("url") or None), str(i)],
                           ["quote", "source", "url"]))
    i = 0
    for aw in ex.get("awards", []):
        L.append(em.upsert("app_awards", ["app_id", "award_text", "image_url", "is_heading", "sort_order"],
                           [str(aid), q(aw["text"]), "NULL", "1" if aw["heading"] else "0", str(i)],
                           ["award_text", "is_heading"]))
        i += 1
    for src in ex.get("award_images", []):
        L.append(em.upsert("app_awards", ["app_id", "award_text", "image_url", "is_heading", "sort_order"],
                           [str(aid), "NULL", q(src), "0", str(i)], ["image_url"]))
        i += 1
    descs = [d for d in (a.get("rating_descriptors") or "").split("; ") if d and len(d) <= 150]
    if descs:
        L.append("INSERT IGNORE INTO game_rating_descriptors (app_id, descriptor) VALUES " +
                 ", ".join(f"({aid}, {q(d)})" for d in dict.fromkeys(descs)) + ";")
    if ex.get("platforms"):
        L.append("INSERT IGNORE INTO app_platforms (app_id, platform) VALUES " +
                 ", ".join(f"({aid}, {q(p)})" for p in ex["platforms"]) + ";")
    if ex.get("achievements_count") is not None:
        L.append(f"INSERT IGNORE INTO game_options (app_id, option_name, option_value) SELECT {aid}, "
                 f"'Steam Achievements count', '{ex['achievements_count']}' FROM DUAL WHERE EXISTS "
                 f"(SELECT 1 FROM games WHERE app_id={aid});")
        L.append(em.upsert("app_achievements", ["app_id", "achievement_count"],
                           [str(aid), str(ex["achievements_count"])], ["achievement_count"]))
    for i, ic in enumerate(ex.get("achievement_icons") or []):
        L.append(em.upsert("app_achievement_icons", ["app_id", "sort_order", "filename", "title", "icon_url"],
                           [str(aid), str(i), q(ic["filename"][:255]), q(ic.get("title") or None), q(ic.get("url") or None)],
                           ["filename", "title", "icon_url"]))
    if not a.get("derived") and a.get("lang"):
        L.append(em.upsert("app_page_sources", ["app_id", "page_language", "layout", "capture_ts", "source_url"],
                           [str(aid), q(a["lang"][:30]), q(a.get("era") or None), q(a.get("capture_ts") or None),
                            q(a.get("url") or None)], ["page_language", "layout", "capture_ts", "source_url"]))
    for plat, reqs in (a.get("sysreq_other") or {}).items():
        for rtype, f in reqs.items():
            cols = ["os", "processor", "memory", "graphics", "hard_drive", "sound", "network", "other_notes"]
            lim = {"memory": 100, "hard_drive": 100}
            L.append(em.upsert("system_requirements_other_os", ["app_id", "platform", "requirement_type"] + cols,
                               [str(aid), q(plat), q(rtype)] + [q((f.get(c) or "")[:lim.get(c, 255)] or None)
                                                                 if c != "other_notes" else q(f.get(c) or None)
                                                                 for c in cols], cols))
    for i, d in enumerate(ex.get("dlc", [])):
        L.append(em.upsert("game_dlc", ["app_id", "dlc_app_id", "dlc_name", "price", "sub_id", "sort_order"],
                           [str(aid), str(d["appid"]), q(d["name"][:255] or None), q(d["price"][:50] or None),
                            q(d["subid"]), str(i)], ["dlc_name", "price", "sub_id", "sort_order"]))


def sysreq_text(fields):
    order = ["os", "processor", "memory", "graphics", "directx", "hard_drive", "sound", "network", "other_notes"]
    names = {"os": "OS", "processor": "Processor", "memory": "Memory", "graphics": "Graphics",
             "directx": "DirectX", "hard_drive": "Hard Drive", "sound": "Sound", "network": "Network",
             "other_notes": "Other"}
    return "\n".join(f"{names[k]}: {fields[k]}" for k in order if fields.get(k))


def emit_all(apps, subs, comp, args, out_dir, images_root, log):
    em = Emitter(comp, args.update_existing)
    L1, L2, L3, L4 = [], [], [], []
    missing_imgs, flash_lines, html5_lines = [], [], []

    # ---------------- 01 developers / publishers ---------------------------
    L1.append("-- Every developer and publisher named on the archived app and package pages,")
    L1.append("-- de-duplicated (case / whitespace / entity / trademark-symbol differences merged).")
    L1.append("ALTER TABLE developers ADD COLUMN IF NOT EXISTS website VARCHAR(500) NULL AFTER name;")
    L1.append("ALTER TABLE publishers ADD COLUMN IF NOT EXISTS website VARCHAR(500) NULL AFTER name;")
    for role, table in (("developer", "developers"), ("publisher", "publishers")):
        rows = sorted(comp[role].values(), key=lambda x: x[0].casefold())
        L1.append(f"\n-- {table}: {len(rows)}")
        for i in range(0, len(rows), 200):
            chunk = rows[i:i + 200]
            L1.append(f"INSERT IGNORE INTO {table} (name, website) VALUES\n" +
                      ",\n".join(f"({q(n)}, {q(u or None)})" for n, u in chunk) + ";")
    devs = sorted(comp["developer"].values(), key=lambda x: x[0].casefold())
    L1.append("\n-- CMS developer list (store_developers has no unique key, so only add missing names)")
    for n, u in devs:
        L1.append(f"INSERT INTO store_developers (name, website_url) SELECT {q(n)}, {q((u or '')[:255] or None)} "
                  f"FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name={q(n)});")

    # ---------------- 02 archive apps -----------------------------------------
    L2.append(ARCHIVE_APP_DDL)
    genre_names = set()
    for r in list(apps.values()) + list(subs.values()):
        for g in r["details"]["genres"]:
            if g.get("name"):
                genre_names.add(g["name"])
    if genre_names:
        L2.append("INSERT IGNORE INTO genres (name) VALUES " + ", ".join(f"({q(g)})" for g in sorted(genre_names)) + ";")
    spec_names = {}
    # icon slug -> the English wording English pages print next to that icon, so a localized page
    # ("Einzelspieler") lands on the same category as the English one ("Single-player")
    learned = defaultdict(Counter)
    for r in list(apps.values()) + list(subs.values()):
        if r.get("lang") == "english":
            for sp in r["specs"]:
                if sp.get("text") and sp["slug"] != sp["text"].lower():
                    learned[sp["slug"]][sp["text"]] += 1
    for r in list(apps.values()) + list(subs.values()):
        seen_slug = set()
        for sp in r["specs"]:
            first = sp["slug"] not in seen_slug
            seen_slug.add(sp["slug"])
            if r.get("lang") == "english" and sp.get("text"):
                nm = sp["text"]                      # the page's own wording
            elif first:
                # localized page, first feature with this icon: the English name for the icon
                nm = SPEC_NAMES.get(sp["slug"]) or (learned[sp["slug"]].most_common(1)[0][0]
                                                    if learned.get(sp["slug"]) else sp.get("text") or None)
            else:
                # localized page, another feature sharing the icon ("MMO" next to "Multi-player"):
                # the icon cannot tell which one, so keep the page's wording
                nm = sp.get("text") or None
            if nm:
                nm = LOCAL_SPEC_NAMES.get(nm.lower(), nm)
                sp["name"] = nm[:100]
                spec_names[nm[:100]] = 1
    if spec_names:
        L2.append("INSERT IGNORE INTO categories (name) VALUES " + ", ".join(f"({q(n)})" for n in sorted(spec_names)) + ";")
    lang_ins_pos = len(L2)
    L2.append("")  # placeholder for languages insert

    for aid in sorted(apps):
        a = apps[aid]
        det = a["details"]
        title = a.get("title") or ""
        L2.append(f"\n-- app {aid} [{a['kind']}] {title[:80]}  (capture {a.get('capture_ts', '')}, {a['era']}, {a['lang']})")
        hdr = "header.jpg" if "header.jpg" in a["images"] else next(
            (f for f in a["images"] if f.startswith("header")), None)
        trailer_child = next((t for t in a.get("child_trailers", []) if t in apps and apps[t]["kind"] == "video"), None)
        if a["kind"] == "video":
            flv = next((f["url"] for f in a["flash"] if f["appid"] == aid), a["flash"][0]["url"] if a["flash"] else "")
            dev = det["developers"][0]["name"] if det["developers"] else (det["publishers"][0]["name"] if det["publishers"] else None)
            L2.append(em.upsert("trailers",
                                ["trailer_app_id", "title", "producer", "release_date", "resolution", "length",
                                 "header_image_filename", "video_asset_path"],
                                [str(aid), q(title or f"App {aid}"), q(em.company("developer", dev) or dev if dev else None),
                                 q(a.get("release_date")), q(det.get("resolution") or None), q(det.get("length") or None),
                                 q(hdr), q(flv or None)],
                                ["title", "producer", "release_date", "resolution", "length", "header_image_filename",
                                 "video_asset_path"]))
            if a.get("parent"):
                L2.append(f"INSERT IGNORE INTO game_trailers (app_id, trailer_app_id) SELECT {a['parent']}, {aid} "
                          f"FROM DUAL WHERE EXISTS (SELECT 1 FROM games WHERE app_id={a['parent']});")
            lv = language_values(em, aid, det["languages"])
            if lv:
                L2.append(lang_insert("trailer_languages", "trailer_app_id", lv, em.upd))
            for ln in a["links"]:
                L2.append(f"INSERT INTO trailer_links (trailer_app_id, link_type, url, title) SELECT {aid}, {q(ln['type'])}, "
                          f"{q(ln['url'])}, {q(ln['title'][:255] or None)} FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM "
                          f"trailer_links WHERE trailer_app_id={aid} AND url={q(ln['url'])});")
        else:
            L2.append(em.upsert("games",
                                ["app_id", "title", "metascore", "metascore_url", "trailer_app_id",
                                 "about_game_description", "header_image_filename"],
                                [str(aid), q(title or f"App {aid}"), q(a.get("metascore")), q(a.get("metascore_url") or None),
                                 q(trailer_child), q(a.get("description_html") or None), q(hdr)],
                                ["title", "metascore", "metascore_url", "trailer_app_id", "about_game_description",
                                 "header_image_filename"]))
            dev = det["developers"][0]["name"] if det["developers"] else None
            pub = det["publishers"][0]["name"] if det["publishers"] else None
            L2.append(em.upsert("game_details", ["app_id", "developer_id", "publisher_id", "release_date", "game_rating"],
                                [str(aid), em.company_ref("developer", dev) if dev else "NULL",
                                 em.company_ref("publisher", pub) if pub else "NULL",
                                 q(a.get("release_date")), q(a.get("rating"))],
                                ["developer_id", "publisher_id", "release_date", "game_rating"]))
            gn = sorted({g["name"] for g in det["genres"] if g.get("name")})
            if gn:
                L2.append("INSERT IGNORE INTO game_genres (app_id, genre_id) VALUES " + ", ".join(
                    f"({aid}, (SELECT id FROM genres WHERE name={q(g)} LIMIT 1))" for g in gn) + ";")
            lv = language_values(em, aid, det["languages"])
            if lv:
                L2.append(lang_insert("game_languages", "app_id", lv, em.upd))
            for rtype in ("minimum", "recommended"):
                f = a["sysreq"].get(rtype)
                if f:
                    cols = ["os", "processor", "memory", "graphics", "directx", "hard_drive", "sound", "network", "other_notes"]
                    lim = {"memory": 100, "directx": 100, "hard_drive": 100}
                    L2.append(em.upsert("system_requirements", ["app_id", "requirement_type"] + cols,
                                        [str(aid), q(rtype)] + [q((f.get(c) or "")[:lim.get(c, 255)] or None)
                                                                if c != "other_notes" else q(f.get(c) or None) for c in cols],
                                        cols))
            for i, sid in enumerate(a["screenshots"]):
                fn = f"{sid}.jpg"
                L2.append(f"INSERT INTO screenshots (app_id, filename, sort_order) SELECT {aid}, {q(fn)}, {i} FROM DUAL "
                          f"WHERE NOT EXISTS (SELECT 1 FROM screenshots WHERE app_id={aid} AND filename={q(fn)});")
            for ln in a["links"]:
                L2.append(f"INSERT INTO media_links (app_id, link_type, url, title) SELECT {aid}, {q(ln['type'])}, "
                          f"{q(ln['url'])}, {q(ln['title'][:255] or None)} FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM "
                          f"media_links WHERE app_id={aid} AND url={q(ln['url'])});")
            for fl in a["flash"]:
                if fl["appid"] == aid and fl.get("movie_id"):
                    L2.append(f"INSERT INTO media_links (app_id, link_type, url, title) SELECT {aid}, 'movie', "
                              f"{q(fl['url'])}, {q('movie ' + str(fl['movie_id']))} FROM DUAL WHERE NOT EXISTS "
                              f"(SELECT 1 FROM media_links WHERE app_id={aid} AND url={q(fl['url'])});")
            for mv in a.get("html5_movies", []):
                for key in ("webm", "webm_hd", "mp4", "mp4_hd"):
                    if mv.get(key):
                        label = "movie %s %s" % (mv["movie_id"], key)
                        L2.append(f"INSERT INTO media_links (app_id, link_type, url, title) SELECT {aid}, 'movie', "
                                  f"{q(mv[key])}, {q(label)} FROM DUAL WHERE NOT EXISTS "
                                  f"(SELECT 1 FROM media_links WHERE app_id={aid} AND url={q(mv[key])});")
            if det.get("franchise"):
                L2.append(f"INSERT IGNORE INTO game_options (app_id, option_name, option_value) VALUES "
                          f"({aid}, 'Franchise', {q(det['franchise'][:255])});")
            sp = [s["name"] for s in a["specs"] if s.get("name")]
            if sp:
                L2.append("INSERT IGNORE INTO game_options (app_id, option_name, option_value) VALUES " +
                          ", ".join(f"({aid}, {q(s)}, 'enabled')" for s in sp) + ";")
                L2.append("INSERT IGNORE INTO game_categories (app_id, category_id) VALUES " + ", ".join(
                    f"({aid}, (SELECT id FROM categories WHERE name={q(s)} LIMIT 1))" for s in sp) + ";")
            for b in a["packages"]:
                if not b.get("subid") and not b.get("price_raw"):
                    continue
                pname = b["name"][:255] or None
                L2.append(f"INSERT INTO game_packages (app_id, sub_id, package_name, price, discount_percent) SELECT "
                          f"{aid}, {q(b.get('subid'))}, {q(pname)}, {q(b['price_raw'][:50] or None)}, "
                          f"{q(b.get('discount_pct'))} FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM game_packages WHERE "
                          f"app_id={aid} AND " + (f"sub_id={b['subid']}" if b.get("subid") else f"package_name<=>{q(pname)}") + ");")
        emit_app_extras(L2, em, a, aid)
        emit_app_links(L2, em, a, aid)
        # relations (all kinds)
        rels = []
        if a.get("parent"):
            rels.append((aid, a["parent"], {"demo": "demo_of", "video": "trailer_of", "dlc": "dlc_of"}.get(a["kind"], "parent")))
        for d in a["related"]["demos"]:
            rels.append((aid, d, "demo"))
        for t in a.get("child_trailers", []):
            rels.append((aid, t, "trailer" if apps.get(t, {}).get("kind") != "demo" else "demo"))
        if a["kind"] == "mod":
            rels.append((aid, 220 if a.get("mod_engine") == "hl2" else 70, "mod_requires"))
        if rels and a["kind"] != "video":
            L2.append("INSERT IGNORE INTO game_related (app_id, related_app_id, relation_type) VALUES " +
                      ", ".join(f"({x}, {y}, {q(t)})" for x, y, t in dict.fromkeys(rels)) + ";")
        # flash list + images
        for fl in a["flash"]:
            flash_lines.append((fl["url"], fl["appid"]))
            # movie strip thumbnail: gfx/apps/<movie_id>/movie.184x123.jpg
            mid = fl.get("movie_id")
            if mid and not any(image_exists(images_root, "apps", mid, f)
                               for f in ("movie.184x123.jpg", "movie.293x165.jpg", "movie.jpg")):
                host = re.match(r"https?://[^/]+", fl.get("url") or "")
                base = host.group(0) if host else "http://media.steampowered.com"
                missing_imgs.append(("apps", mid, "movie.184x123.jpg",
                                     f"{base}/steam/apps/{mid}/movie.184x123.jpg",
                                     a.get("capture_ts", ""), a.get("url", "")))
        for mv in a.get("html5_movies", []):
            html5_lines.append((mv, aid))
        img_rows = [(fn, image_role(fn), src) for fn, src in a["images"].items()
                    if not re.match(r"(?:\d{6,12}|ss_[0-9a-f]{40})[._]", fn)]
        if img_rows and not a.get("derived"):
            L2.append("INSERT IGNORE INTO app_images (app_id, filename, image_role, source_url) VALUES " + ", ".join(
                f"({aid}, {q(fn[:255])}, {q(role)}, {q(src)})" for fn, role, src in img_rows) + ";")
        for fn, src in a["images"].items():
            if re.match(r"(?:\d{6,12}|ss_[0-9a-f]{40})[._]", fn):
                continue  # screenshots: checked by id below (any size on disk is enough)
            if not image_exists(images_root, "apps", aid, fn):
                missing_imgs.append(("apps", aid, fn, src, a.get("capture_ts", ""), a.get("url", "")))
        for sid in a["screenshots"]:
            if not image_exists(images_root, "apps", aid, sid, prefix=True):
                # the sizes the page itself links ("<id>.600x338.jpg", "<id>.1920x1080.jpg", "<id>.116x65.jpg")
                sized = [(fn, src) for fn, src in a["images"].items()
                         if fn.startswith(sid + ".") or fn.startswith(sid + "_")]
                if not sized:
                    # legacy pages build the urls in script: thumbnail plus the 1024 popup size
                    base = f"http://storefront.steampowered.com/v/gfx/apps/{aid}/{sid}"
                    sized = [(f"{sid}.jpg", base + ".jpg"), (f"{sid}.1024x768.jpg", base + ".1024x768.jpg")]
                for fn, src in sized:
                    missing_imgs.append(("apps", aid, fn, src, a.get("capture_ts", ""), a.get("url", "")))
        # achievement icons shown in the page's achievement block -> apps/<id>/achievements/<file>
        for ic in (a.get("extras") or {}).get("achievement_icons") or []:
            fn = "achievements/" + ic["filename"]
            if ic.get("url") and not image_exists(images_root, "apps", aid, fn):
                missing_imgs.append(("apps", aid, fn, ic["url"], a.get("capture_ts", ""), a.get("url", "")))

    # ---------------- 03 archive subs --------------------------------------
    L3.append(ARCHIVE_SUB_DDL)
    if genre_names:
        L3.append("INSERT IGNORE INTO genres (name) VALUES " + ", ".join(f"({q(g)})" for g in sorted(genre_names)) + ";")
    lang3_pos = len(L3)
    L3.append("")
    for sid in sorted(subs):
        s = subs[sid]
        det = s["details"]
        t = s["totals"]
        title = s.get("title") or f"Package {sid}"
        L3.append(f"\n-- sub {sid} {title[:80]}  ({s.get('era')}, {s.get('lang')}{', derived' if s.get('derived') else ''})")
        bundle = money_value(t["package_price"] or t["cost_to_you"])
        indiv = money_value(t["individual_total"])
        saved = money_value(t["you_save"])
        cur = next((c for _, c in (bundle, indiv, saved) if c), None)
        L3.append(em.upsert("subs", ["sub_id", "title", "individual_total", "package_price", "cost_to_you", "you_save",
                                     "bundle_price", "individual_total_price", "savings_amount", "price_currency"],
                            [str(sid), q(title[:255]), q(t["individual_total"][:100] or None),
                             q((t["package_price"] or s.get("price_raw") or "")[:100] or None),
                             q((t["cost_to_you"] or s.get("price_raw") or "")[:100] or None), q(t["you_save"][:100] or None),
                             q(bundle[0]), q(indiv[0]), q(saved[0]), q(cur)],
                            ["title", "individual_total", "package_price", "cost_to_you", "you_save",
                             "bundle_price", "individual_total_price", "savings_amount", "price_currency"]))
        if not s.get("derived") and s.get("lang") and s.get("era") not in ("from_app_page",):
            L3.append(em.upsert("sub_page_sources", ["sub_id", "page_language", "layout", "capture_ts", "source_url"],
                                [str(sid), q(s["lang"][:30]), q(s.get("era") or None), q(s.get("capture_ts") or None),
                                 q(s.get("url") or None)], ["page_language", "layout", "capture_ts", "source_url"]))
        plats = (s.get("extras") or {}).get("platforms") or []
        if plats:
            L3.append("INSERT IGNORE INTO sub_platforms (sub_id, platform) VALUES " +
                      ", ".join(f"({sid}, {q(x)})" for x in plats) + ";")
        if s["apps"]:
            L3.append("INSERT IGNORE INTO sub_apps (sub_id, app_id, app_name, item_price, item_rating) VALUES " + ", ".join(
                f"({sid}, {x['appid']}, {q(x['name'][:255] or None)}, {q(x['price'][:100] or None)}, "
                f"{q(x['rating'][:50] or None)})" for x in s["apps"]) + ";")
        if s.get("release_date"):
            L3.append(em.upsert("sub_dates", ["sub_id", "release_date"], [str(sid), q(s["release_date"])], ["release_date"]))
        for role, table, col in (("developer", "sub_developers", "developer_id"), ("publisher", "sub_publishers", "publisher_id")):
            names = []
            for d in det[role + "s"]:
                nm = em.company(role, d["name"])
                if nm and nm not in names:
                    names.append(nm)
            if names:
                tb = "developers" if role == "developer" else "publishers"
                L3.append(f"INSERT IGNORE INTO {table} (sub_id, {col}) VALUES " + ", ".join(
                    f"({sid}, (SELECT id FROM {tb} WHERE name={q(n)} LIMIT 1))" for n in names) + ";")
        gn = sorted({g["name"] for g in det["genres"] if g.get("name")})
        if gn:
            L3.append("INSERT IGNORE INTO sub_genres (sub_id, genre_id) VALUES " + ", ".join(
                f"({sid}, (SELECT id FROM genres WHERE name={q(g)} LIMIT 1))" for g in gn) + ";")
        lv = language_values(em, sid, det["languages"])
        if lv:
            L3.append(lang_insert("sub_languages", "sub_id", lv, em.upd))
        if det.get("language_note"):
            L3.append(em.upsert("sub_language_notes", ["sub_id", "note_html"], [str(sid), q(det["language_note"])], ["note_html"]))
        sp = sorted({x["name"] for x in s["specs"] if x.get("name")})
        if sp:
            L3.append("INSERT IGNORE INTO sub_specs (sub_id, spec_name) VALUES " + ", ".join(f"({sid}, {q(x)})" for x in sp) + ";")
            L3.append("INSERT IGNORE INTO categories (name) VALUES " + ", ".join(f"({q(x)})" for x in sp) + ";")
            L3.append("INSERT IGNORE INTO sub_categories (sub_id, category_id) VALUES " + ", ".join(
                f"({sid}, (SELECT id FROM categories WHERE name={q(x)} LIMIT 1))" for x in sp) + ";")
        if det.get("franchise"):
            L3.append(f"INSERT IGNORE INTO franchises (name) VALUES ({q(det['franchise'][:255])});")
            L3.append(f"INSERT IGNORE INTO sub_franchises (sub_id, franchise_id) VALUES "
                      f"({sid}, (SELECT id FROM franchises WHERE name={q(det['franchise'][:255])} LIMIT 1));")
        ex = s.get("extras") or {}
        own = next((b for b in s.get("purchase", []) if b.get("note")), {})
        for nt, v in (("description", s.get("description_html")), ("legal", ex.get("legal_html")),
                      ("purchase_offer", own.get("note") if own and _english_ok(s.get("lang"), own.get("note", "")) else ""),
                      ("purchase_note", ex.get("purchase_note_html")), ("drm", det.get("drm")),
                      ("notice", ex.get("requirement_note")), ("promo", ex.get("promo_html")),
                      ("rating_notice", ex.get("rating_notice")),
                      ("price_adjustments", "\n".join(f"{x['label']}: {x['amount']}"
                                                      for x in (t.get("adjustments") or [])))):
            if v:
                L3.append(em.upsert("sub_page_notes", ["sub_id", "note_type", "note_html"], [str(sid), q(nt), q(v)],
                                    ["note_html"]))
        if s.get("rating"):
            L3.append(em.upsert("sub_ratings", ["sub_id", "game_rating"], [str(sid), q(s["rating"])], ["game_rating"]))
            descs = [d for d in (s.get("rating_descriptors") or "").split("; ") if d and len(d) <= 150]
            if descs:
                L3.append("INSERT IGNORE INTO sub_rating_descriptors (sub_id, descriptor) VALUES " +
                          ", ".join(f"({sid}, {q(d)})" for d in dict.fromkeys(descs)) + ";")
        if s.get("images") and not s.get("derived"):
            L3.append("INSERT IGNORE INTO sub_images (sub_id, filename, image_role, source_url) VALUES " + ", ".join(
                f"({sid}, {q(fn[:255])}, {q(image_role(fn))}, {q(src)})" for fn, src in s["images"].items()) + ";")
        for fn, src in s.get("images", {}).items():
            if not image_exists(images_root, "subs", sid, fn):
                missing_imgs.append(("subs", sid, fn, src, s.get("capture_ts", ""), s.get("url", "")))

    lang_rows = sorted(em.languages_used.items())
    if lang_rows:
        stmt = "INSERT IGNORE INTO languages (name, code) VALUES " + ", ".join(f"({q(n)}, {q(c)})" for n, c in lang_rows) + ";"
        L2[lang_ins_pos] = stmt
        L3[lang3_pos] = stmt

    # ---------------- 04 CMS ------------------------------------------------
    L4.append("-- CMS storefront rows. INSERT IGNORE throughout: products the site owner already")
    L4.append("-- curated in store_apps / subscriptions are left exactly as they are.")
    L4.append("INSERT IGNORE INTO store_categories (id, name, ord, visible) VALUES (2,'Single-player',1,1), "
              "(1,'Multi-player',2,1), (7,'Mods (require HL1)',5,1), (6,'Mods (require HL2)',6,1), (10,'Game Demo',7,1);")
    for aid in sorted(apps):
        a = apps[aid]
        det = a["details"]
        devs = []
        for d in det["developers"]:
            nm = em.company("developer", d["name"])
            if nm and nm not in devs:
                devs.append(nm)
        own = pick_own_package(a)
        lp = own.get("list_price", own.get("price")) if own else None
        price = lp if own and own.get("currency") in ("USD", "") and lp is not None else None
        sr_min = sysreq_text(a["sysreq"].get("minimum", {}))
        sr_rec = sysreq_text(a["sysreq"].get("recommended", {}))
        bonus = own.get("note") if own and re.search(r"pre-?(?:purchase|order)|preorder|bonus", own.get("note", ""), re.I) else None
        trailer_url = next((f["url"] for f in a["flash"]), None) or next(
            (m.get("mp4") or m.get("webm") for m in a.get("html5_movies", []) if m.get("mp4") or m.get("webm")), None)
        if not trailer_url:
            for t in a.get("child_trailers", []):
                if t in apps and apps[t]["flash"]:
                    trailer_url = apps[t]["flash"][0]["url"]
                    break
        hdr = "header.jpg" if image_exists(images_root, "apps", aid, "header.jpg") else None
        state = "coming_soon" if a.get("coming_soon") else "released"
        avail = "Coming soon" if a.get("coming_soon") else "Available"
        L4.append(f"INSERT IGNORE INTO store_apps (appid, parent_appid, name, developer, availability, price, metacritic, "
                  f"metacritic_url, description, sysreq, sysreq_min, sysreq_rec, trailer_url, main_image, show_metascore, "
                  f"release_state, release_date, preorder_available, preorder_bonus_text) VALUES ({aid}, "
                  f"{q(a.get('parent'))}, {q(a.get('title') or None)}, "
                  f"{q(', '.join(devs) or None)}, {q(avail)}, {q(price)}, {q(str(a['metascore']) if a.get('metascore') else None)}, "
                  f"{q(a.get('metascore_url') or None)}, {q(a.get('description_html') or None)}, {q(a.get('sysreq_html') or None)}, "
                  f"{q(sr_min or None)}, {q(sr_rec or None)}, {q(trailer_url)}, {q(hdr)}, {1 if a.get('metascore') else 0}, "
                  f"{q(state)}, {q(a.get('release_date') + ' 00:00:00' if a.get('release_date') else None)}, "
                  f"{1 if bonus else 0}, {q(bonus)});")
        cats = sorted({CMS_CATEGORY_FOR_SPEC[s["slug"]] for s in a["specs"] if s["slug"] in CMS_CATEGORY_FOR_SPEC})
        if a["kind"] == "demo" and 10 not in cats:
            cats.append(10)
        if a["kind"] == "mod":
            cats.append(6 if a.get("mod_engine") == "hl2" else 7)
        cats = sorted(set(cats))
        if cats:
            L4.append("INSERT IGNORE INTO app_categories (appid, category_id) VALUES " +
                      ", ".join(f"({aid}, {c})" for c in cats) + ";")
        if a.get("parent"):
            lt = {"demo": "parent", "video": "parent", "dlc": "dlc_parent"}.get(a["kind"], "parent")
            L4.append(f"INSERT IGNORE INTO app_links (appid, linked_appid, link_type) VALUES ({aid}, {a['parent']}, {q(lt)});")
        if a["kind"] == "mod":
            L4.append(f"INSERT IGNORE INTO app_links (appid, linked_appid, link_type) VALUES "
                      f"({aid}, {220 if a.get('mod_engine') == 'hl2' else 70}, 'requires');")
        if a["kind"] in ("demo", "video", "mod"):
            cap = next((f for f in ("capsule_sm_120.jpg", "capsule_sm.jpg", "capsule_231x87.jpg")
                        if image_exists(images_root, "apps", aid, f)), "")
            L4.append(f"INSERT IGNORE INTO store_free_items (content_type, appid, name, developer, capsule_image, mod_engine, "
                      f"published_on, ord, visible) VALUES ({q(a['kind'])}, {aid}, {q((a.get('title') or f'App {aid}')[:255])}, "
                      f"{q((devs[0] if devs else '')[:255])}, {q(cap)}, {q(a.get('mod_engine') if a['kind'] == 'mod' else None)}, "
                      f"{q(a.get('release_date'))}, 0, 1);")
    for sid in sorted(subs):
        s = subs[sid]
        price = parse_money(s.get("list_price_raw") or s["totals"]["package_price"] or s.get("price_raw") or "")
        pv = price[1] if price[2] in ("USD", "") else None
        L4.append(f"INSERT IGNORE INTO subscriptions (subid, name, price) VALUES ({sid}, "
                  f"{q(s.get('title') or f'Package {sid}')}, {q(pv)});")
        if s["apps"]:
            L4.append("INSERT IGNORE INTO subscription_apps (subid, appid) SELECT x.subid, x.appid FROM (" +
                      " UNION ALL ".join(f"SELECT {sid} AS subid, {x['appid']} AS appid" for x in s["apps"]) +
                      ") x JOIN store_apps sa ON sa.appid = x.appid;")

    write_sql(os.path.join(out_dir, "01_developers_publishers.sql"), L1)
    write_sql(os.path.join(out_dir, "02_store_archive_apps.sql"), L2)
    write_sql(os.path.join(out_dir, "03_store_archive_subs.sql"), L3)
    write_sql(os.path.join(out_dir, "04_store_cms.sql"), L4)

    seen = set()
    with open(os.path.join(out_dir, "flash_videos.txt"), "w", encoding="utf-8", newline="\n") as f:
        for u, aid in flash_lines:
            if (u, aid) in seen:
                continue
            seen.add((u, aid))
            f.write(f"{u}\t{aid}\n")
    with open(os.path.join(out_dir, "html5_videos.txt"), "w", encoding="utf-8", newline="\n") as f:
        f.write("appid\tmovie_id\twebm\twebm_hd\tmp4\tmp4_hd\tposter\n")
        seen5 = set()
        for mv, aid in html5_lines:
            if (aid, mv["movie_id"]) in seen5:
                continue
            seen5.add((aid, mv["movie_id"]))
            f.write("\t".join(str(x) for x in (aid, mv["movie_id"], mv.get("webm", ""), mv.get("webm_hd", ""),
                                               mv.get("mp4", ""), mv.get("mp4_hd", ""), mv.get("poster", ""))) + "\n")
    with open(os.path.join(out_dir, "missing_images.txt"), "w", encoding="utf-8", newline="\n") as f:
        f.write("folder\tid\tfile\twayback_url\n")
        for folder, pid, fn, src, ts, page_url in missing_imgs:
            full = abs_url(re.sub(r"^https?://web\.archive\.org/web/\d+(?:id_)?/", "", page_url) or
                           "http://store.steampowered.com/", src)
            wb = f"https://web.archive.org/web/{ts or '2013'}im_/{full}" if full else ""
            f.write(f"{folder}\t{pid}\t{fn}\t{wb}\n")
    return {"flash": len(seen), "html5": len({(a, m["movie_id"]) for m, a in html5_lines}),
            "missing_images": len(missing_imgs), "languages": len(lang_rows)}


def pick_own_package(a):
    pk = [b for b in a["packages"] if b.get("price") is not None]
    if not pk:
        return None
    t = title_key(a.get("title", ""))
    for b in pk:
        if title_key(re.sub(r"^(Buy|Pre-?purchase|Kaufe|Acheter|Comprar|Acquista)\s+", "", b["name"], flags=re.I)) == t:
            return b
    return pk[0]


_dir_cache = {}


def image_role(fn):
    f = fn.lower()
    if f.startswith("extras/"):
        return "description_art"
    if f.startswith("page.bg") or f.startswith("page_bg"):
        return "page_background"
    if f.startswith("header"):
        return "header"
    if f.startswith("capsule") or f.startswith("logo"):
        return "capsule"
    if "movie" in f or f.startswith("ss_") or re.match(r"\d+[._]", f):
        return "media"
    return "other"


def image_exists(images_root, folder, pid, fn, prefix=False):
    d = os.path.join(images_root, folder, str(pid))
    if "/" in fn:                                   # "extras/award_1.png"
        sub, fn = fn.rsplit("/", 1)
        d = os.path.join(d, *sub.split("/"))
    if d not in _dir_cache:
        try:
            _dir_cache[d] = set(os.listdir(d))
        except OSError:
            _dir_cache[d] = set()
    files = _dir_cache[d]
    if not prefix:
        return fn in files
    return any(f.startswith(fn) for f in files)


# =============================================================================
def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--pages", nargs="+", default=[os.path.join(SCRIPT_DIR, "wayback_store_pre2014"),
                                                    os.path.join(SCRIPT_DIR, "wayback_store_missing")],
                    help="Grabber output folders (apps/, subs/, manifest.tsv). Earlier folders win for the same id.")
    ap.add_argument("--out-dir", default=os.path.join(SCRIPT_DIR, "parsed_store_pages"))
    ap.add_argument("--images", default=os.path.join(CMS_ROOT, "images", "gfx"),
                    help="Folder holding apps/<id>/ and subs/<id>/ image folders")
    ap.add_argument("--workers", type=int, default=max(1, (os.cpu_count() or 2) - 1))
    ap.add_argument("--only", nargs="*", default=None, help="Testing: only these ids, e.g. app:220 sub:448")
    ap.add_argument("--update-existing", action="store_true",
                    help="Archive tables: overwrite rows that already exist (default: INSERT IGNORE). "
                         "CMS tables (04) are always INSERT IGNORE.")
    args = ap.parse_args()

    out_dir = os.path.abspath(args.out_dir)
    if os.path.isdir(out_dir) and os.listdir(out_dir) and not os.path.isfile(os.path.join(out_dir, OUT_MARKER)):
        raise SystemExit(f"Refusing to write into existing folder {out_dir} (not created by this script).")
    os.makedirs(out_dir, exist_ok=True)
    open(os.path.join(out_dir, OUT_MARKER), "w").close()

    def log(msg):
        print(f"[{time.strftime('%H:%M:%S')}] {msg}", flush=True)

    dirs = [d for d in args.pages if os.path.isdir(d)]
    jobs = collect_jobs(dirs)
    if args.only:
        want = {(x.split(":")[0], int(x.split(":")[1])) for x in args.only}
        jobs = [j for j in jobs if (j[0], j[1]) in want]
    log(f"Page folders: {', '.join(dirs)}")
    recs = run_pass1(jobs, os.path.join(out_dir, "parse_cache.sqlite3"), args.workers, log)
    errors = [r for r in recs if r.get("error")]
    for r in recs:
        if not r.get("error") and (r.get("capture_ts") or "")[:4] > "2013":
            r.setdefault("issues", []).append("capture_after_2013:" + r["capture_ts"][:4])
    apps = {r["id"]: r for r in recs if r["type"] == "app" and not r.get("error")}
    subs = {r["id"]: r for r in recs if r["type"] == "sub" and not r.get("error")}
    log(f"Parsed {len(apps)} app pages, {len(subs)} sub pages, {len(errors)} errors")

    split_company_lists(apps, subs, log)
    stats, gid_map = pass2(apps, subs, log)
    for k, v in sorted(stats.items()):
        log(f"  pass 2: {k} = {v}")
    comp, near = build_companies(apps, subs)
    log(f"Pass 3: {len(comp['developer'])} developers, {len(comp['publisher'])} publishers after de-dup")
    res = emit_all(apps, subs, comp, args, out_dir, os.path.abspath(args.images), log)

    with open(os.path.join(out_dir, "developer_publisher_near_duplicates.txt"), "w", encoding="utf-8") as f:
        f.write("\n".join(near) + ("\n" if near else ""))
    kinds = Counter(a["kind"] for a in apps.values())
    with open(os.path.join(out_dir, "parse_report.tsv"), "w", encoding="utf-8", newline="\n") as f:
        f.write("type\tid\tkind\tlayout\tpage_language\tcapture_ts\ttitle\tparent\tissues\tfile\n")
        for r in sorted(list(apps.values()) + list(subs.values()), key=lambda r: (r["type"], r["id"])):
            f.write("\t".join(str(x) for x in (
                r["type"], r["id"], r.get("kind", ""), r.get("era", ""), r.get("lang", ""), r.get("capture_ts", ""),
                (r.get("title") or "").replace("\t", " "), r.get("parent") or "", ",".join(r.get("issues", [])),
                r.get("file", ""))) + "\n")
        for r in errors:
            f.write(f"{r['type']}\t{r['id']}\t\t\t\t\t\t\tERROR {r['error']}\t{r.get('file', '')}\n")
    # language entries no languages row matches (so they are not in the SQL): malformed store markup
    with open(os.path.join(out_dir, "unmatched_languages.tsv"), "w", encoding="utf-8", newline="\n") as f:
        f.write("type\tid\tpage_language\tlayout\tunmatched_entry\tfile\n")
        n_unmatched = 0
        for r in sorted(list(apps.values()) + list(subs.values()), key=lambda r: (r["type"], r["id"])):
            if r.get("derived"):
                continue
            for l in r["details"]["languages"]:
                if l.get("name") and not canon_language(l["name"]):
                    n_unmatched += 1
                    f.write(f"{r['type']}\t{r['id']}\t{r.get('lang', '')}\t{r.get('era', '')}\t"
                            f"{l['name'].replace(chr(9), ' ')}\t{r.get('file', '')}\n")
    log(f"Language entries matching no language (unmatched_languages.tsv): {n_unmatched}")
    with open(os.path.join(out_dir, "non_english_pages.txt"), "w", encoding="utf-8", newline="\n") as f:
        f.write("type\tid\tpage_language\tcapture_ts\twayback_url\n")
        for r in sorted(list(apps.values()) + list(subs.values()), key=lambda r: (r["type"], r["id"])):
            if r.get("lang") != "english" and not r.get("derived"):
                f.write(f"{r['type']}\t{r['id']}\t{r['lang']}\t{r.get('capture_ts', '')}\t{r.get('url', '')}\n")
    if gid_map:
        log("  legacy genre ids: " + ", ".join(f"{k}={v}" for k, v in sorted(gid_map.items())))
    log("App kinds: " + ", ".join(f"{k}={v}" for k, v in sorted(kinds.items())))
    log(f"Non-English pages: {sum(1 for r in list(apps.values()) + list(subs.values()) if r.get('lang') != 'english' and not r.get('derived'))}")
    log(f"Flash videos: {res['flash']}   HTML5 videos: {res['html5']}   missing images: {res['missing_images']}"
        f"   languages: {res['languages']}")
    late = Counter(r["capture_ts"][:4] for r in recs if not r.get("error") and (r.get("capture_ts") or "")[:4] > "2013")
    if late:
        log("Pages captured after 2013 (flagged capture_after_2013 in parse_report.tsv): "
            + ", ".join(f"{y}={n}" for y, n in sorted(late.items())))
    log(f"Output: {out_dir}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
