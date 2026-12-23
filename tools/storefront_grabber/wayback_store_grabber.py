#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Resumable Wayback Machine grabber for every Steam store APP and SUBSCRIPTION
(package) page that was ever archived up to the end of 2013.

What it does
------------
1. CDX enumeration - queries the Wayback CDX index for every capture of
     store.steampowered.com/app/<id>           (2008+ store)
     store.steampowered.com/sub/<id>           (2008+ store)
     storefront.steampowered.com/...?AppId=    (2007-2008 storefront v2)
     steampowered.com/v/index.php?area=game|app&AppId= / area=package|sub&SubId=
     steampowered.com/index.php?...            (2006 era)
   so ids that were REMOVED from the store between 2006 and 2014 are found
   too - the id list comes from archive history, not from a current list.
   Each CDX page is recorded once it is stored, so enumeration resumes.

2. Download - year passes, newest first:
     pass 2013 -> every id that has a 2013 capture gets its newest good 2013 page
     pass 2012 -> ids still missing try their newest 2012 capture
     ... back to the oldest year, then a last pass over non-English captures.
   Inside a year the captures are tried newest -> oldest until one validates
   (real product page, not an age gate, error page or homepage redirect).
   Every finished id and every rejected capture is committed to SQLite at
   once, so after Ctrl+C / crash / reboot the run continues exactly where it
   stopped and never re-requests a capture that already proved bad.

3. Export - writes Wayback URL lists + a manifest that plug straight into the
   existing parsers (the saved HTML files are named <id>.html, which is the
   parsers' cache layout):
     python parse_steam_wayback_urls_to_sql.py <out>/wayback_appids_pre2014.txt new_apps.sql --cache_dir <out>/apps
     python parse_steam_subs_wayback_urls_to_sql.py <out>/wayback_subids_pre2014.txt ... --cache <out>/subs

Safety: only ever writes inside --out-dir, which must be a new folder or one
this script created earlier (it contains grabber_state.sqlite3). No .sql files
are written. Existing folders / files next to this script are never touched.

Usage
-----
    python wayback_store_grabber.py                 # enumerate + download + export (resumes automatically)
    python wayback_store_grabber.py --phase cdx     # only (re)run the CDX enumeration
    python wayback_store_grabber.py --phase download
    python wayback_store_grabber.py --phase export
    python wayback_store_grabber.py --status        # progress summary
    python wayback_store_grabber.py --retry-failed  # give failed ids another go (new captures only)

Stdlib only. Python 3.8+.
"""

import argparse
import datetime as _dt
import gzip
import http.client
import os
import re
import signal
import sqlite3
import sys
import threading
import time
import zlib
from collections import Counter
from concurrent.futures import ThreadPoolExecutor, FIRST_COMPLETED, wait
from urllib.error import HTTPError, URLError
from urllib.parse import parse_qsl, urlencode, urlparse
from urllib.request import Request, urlopen

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
STATE_DB_NAME = "grabber_state.sqlite3"
CDX_ENDPOINT = "https://web.archive.org/cdx/search/cdx"
WAYBACK_FMT = "https://web.archive.org/web/{ts}id_/{url}"
USER_AGENT = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) SteamStoreArchiveGrabber/1.0"

# (source name, CDX url, matchType). Prefix queries; urlkey canonicalisation
# makes "steampowered.com/..." also match the www. host.
CDX_SOURCES = [
    ("store_app",      "store.steampowered.com/app/",      "prefix"),
    ("store_sub",      "store.steampowered.com/sub/",      "prefix"),
    ("storefront",     "storefront.steampowered.com/",     "prefix"),
    ("steam_v",        "steampowered.com/v/",              "prefix"),
    ("steam_indexphp", "steampowered.com/index.php",       "prefix"),
]

NON_HTML_MIME = re.compile(r'^(?:image/|text/css|application/(?:x-)?javascript|'
                           r'application/x-shockwave|video/|audio/|application/octet)', re.I)

LEGACY_APP_AREAS = {"game", "app", "media"}   # area=media&AppId is a trailer page (still an app page)
LEGACY_SUB_AREAS = {"package", "sub"}

# ---- page validation patterns -------------------------------------------
AGE_GATE_RE = re.compile(
    r'id="(?:col_agegate|agegate_description_box|agegate_box|app_agegate)"|'
    r'<form[^>]+action="[^"]*agecheck|area=agegate', re.I)
AGE_GATE_TITLE_RE = re.compile(
    r'<title>[^<]*?(?:age verification|age check|v.rification de l|verifica\s+et|'
    r'altersverifikation|verificaci.n de edad|leeftijdscontrole)', re.I)
TITLE_RE = re.compile(r'<title[^>]*>(.*?)</title>', re.I | re.S)
BAD_TITLE_RE = re.compile(
    r'^\s*(?:welcome to steam|steam\s*-?\s*error|site error|error|404|'
    r'page not found|internet archive|wayback machine)\b', re.I)
WAYBACK_OUTAGE_RE = re.compile(
    r'Internet Archive: Temporarily Offline|Wayback Machine has not archived that URL|'
    r'<title>\s*Internet Archive: (?:Error|Scheduled Maintenance)', re.I)


def now_str() -> str:
    return _dt.datetime.now().strftime("%m/%d/%Y %H:%M:%S")


def log(msg: str) -> None:
    line = f"[{now_str()}] {msg}\n"
    try:
        sys.stdout.write(line)
    except UnicodeEncodeError:  # cp1252 consoles / pipes
        enc = sys.stdout.encoding or "ascii"
        sys.stdout.write(line.encode(enc, "replace").decode(enc, "replace"))
    sys.stdout.flush()


# ---------------------------------------------------------------------------
# URL classification
# ---------------------------------------------------------------------------
def classify(original: str):
    """Return (kind, id, lang_ok) for a store product URL, else None.

    kind is 'app' or 'sub'. lang_ok is False when an explicit non-English
    language parameter is present (such captures are only a last resort).
    """
    try:
        p = urlparse(original.strip())
    except ValueError:
        return None
    host = (p.hostname or "").lower()
    if not host.endswith("steampowered.com"):
        return None
    qs = {k.lower(): v for k, v in parse_qsl(p.query, keep_blank_values=True)}
    lang = (qs.get("l") or qs.get("language") or "").strip().lower()
    lang_ok = lang in ("", "english", "en")

    segs = [s for s in p.path.split("/") if s]
    low = [s.lower() for s in segs]
    # Modern store: /app/<id>/..., /sub/<id>/...  (agecheck/app/<id> is a gate -> skip)
    if host.startswith("store.") and low and low[0] in ("app", "sub") and len(segs) >= 2:
        m = re.match(r'^(\d+)$', segs[1])
        if m:
            return (low[0], str(int(m.group(1))), lang_ok)
        return None

    # Legacy query-string storefronts
    area = (qs.get("area") or "").strip().lower()
    appid = qs.get("appid", "").strip()
    subid = (qs.get("subid") or qs.get("packageid") or "").strip()
    if area in LEGACY_APP_AREAS and appid.isdigit():
        if area == "media":
            return None   # trailer sub-pages; the area=game page is the product page
        return ("app", str(int(appid)), lang_ok)
    if area in LEGACY_SUB_AREAS and subid.isdigit():
        return ("sub", str(int(subid)), lang_ok)
    return None


def is_legacy(original: str) -> bool:
    return "store.steampowered.com" not in original.lower()


# ---------------------------------------------------------------------------
# HTTP with shared, adaptive rate limiting
# ---------------------------------------------------------------------------
class TransientError(Exception):
    """Archive overloaded / rate limited / network blip: retry the same thing later."""


class RateLimiter:
    def __init__(self, interval: float, max_interval: float = 15.0):
        self.base = interval
        self.interval = interval
        self.max_interval = max_interval
        self.lock = threading.Lock()
        self.next_at = 0.0
        self.pause_until = 0.0

    def acquire(self, stop_event: threading.Event) -> None:
        while not stop_event.is_set():
            with self.lock:
                now = time.monotonic()
                start = max(self.next_at, self.pause_until)
                if now >= start:
                    self.next_at = now + self.interval
                    return
                wait_for = start - now
            stop_event.wait(min(wait_for, 1.0))
        raise KeyboardInterrupt

    def penalize(self, pause: float) -> None:
        with self.lock:
            self.interval = min(self.max_interval, self.interval * 1.5)
            self.pause_until = max(self.pause_until, time.monotonic() + pause)

    def reward(self) -> None:
        with self.lock:
            self.interval = max(self.base, self.interval * 0.97)


def _decode_body(raw: bytes, encoding: str) -> bytes:
    enc = (encoding or "").lower()
    try:
        if "gzip" in enc or raw[:2] == b"\x1f\x8b":
            return gzip.decompress(raw)
        if "deflate" in enc:
            try:
                return zlib.decompress(raw)
            except zlib.error:
                return zlib.decompress(raw, -zlib.MAX_WBITS)
    except (OSError, zlib.error, EOFError):
        pass
    return raw


def http_get(url: str, timeout: float = 90.0):
    """Return (status, final_url, body_bytes). Raises TransientError on
    throttling / outage / network trouble; returns real 4xx statuses."""
    req = Request(url, headers={"User-Agent": USER_AGENT, "Accept-Encoding": "gzip"})
    try:
        with urlopen(req, timeout=timeout) as resp:
            body = _decode_body(resp.read(), resp.headers.get("Content-Encoding", ""))
            status, final = resp.status, resp.geturl()
    except HTTPError as e:
        if e.code in (429, 500, 502, 503, 504, 520, 522, 524):
            retry_after = e.headers.get("Retry-After") if e.headers else None
            raise TransientError(f"HTTP {e.code}" + (f" retry-after={retry_after}" if retry_after else ""))
        return e.code, url, b""
    except (URLError, TimeoutError, ConnectionError, OSError, http.client.HTTPException) as e:
        # HTTPException covers IncompleteRead (archive cut the response off mid-stream),
        # RemoteDisconnected, BadStatusLine ... all worth retrying.
        raise TransientError(f"network: {type(e).__name__}: {e}"[:300])
    head = body[:4000].decode("latin-1", "replace")
    if WAYBACK_OUTAGE_RE.search(head) and "steampowered" not in head.lower():
        raise TransientError("archive outage page")
    return status, final, body


def get_with_retry(url, limiter, stop_event, what, max_transient=40, timeout=90.0):
    """Retry transient failures with growing pauses (capped at 10 min)."""
    for attempt in range(1, max_transient + 1):
        limiter.acquire(stop_event)
        try:
            res = http_get(url, timeout)
            limiter.reward()
            return res
        except TransientError as e:
            pause = min(600.0, 10.0 * (1.6 ** min(attempt, 12)))
            log(f"  transient ({what}): {e} -> backing off {pause:.0f}s [{attempt}/{max_transient}]")
            limiter.penalize(pause)
    raise TransientError(f"gave up after {max_transient} transient errors: {url}")


# ---------------------------------------------------------------------------
# State database
# ---------------------------------------------------------------------------
SCHEMA = """
CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT);
CREATE TABLE IF NOT EXISTS cdx_sources (
    name TEXT PRIMARY KEY, url TEXT, num_pages INTEGER, done INTEGER DEFAULT 0);
CREATE TABLE IF NOT EXISTS cdx_pages (
    source TEXT, page INTEGER, rows INTEGER, kept INTEGER, at TEXT,
    PRIMARY KEY (source, page));
CREATE TABLE IF NOT EXISTS candidates (
    kind TEXT, id INTEGER, ts TEXT, original TEXT, digest TEXT, lang_ok INTEGER,
    PRIMARY KEY (kind, id, ts, original));
CREATE INDEX IF NOT EXISTS ix_cand_kid ON candidates(kind, id, ts);
CREATE TABLE IF NOT EXISTS attempts (
    kind TEXT, id INTEGER, ts TEXT, original TEXT, result TEXT, at TEXT,
    PRIMARY KEY (kind, id, ts, original));
CREATE TABLE IF NOT EXISTS items (
    kind TEXT, id INTEGER, status TEXT, ts TEXT, original TEXT, wayback_url TEXT,
    file TEXT, legacy INTEGER, lang_ok INTEGER, note TEXT, updated_at TEXT,
    PRIMARY KEY (kind, id));
"""


def open_db(path: str) -> sqlite3.Connection:
    db = sqlite3.connect(path, timeout=60)
    db.execute("PRAGMA journal_mode=WAL")
    db.execute("PRAGMA synchronous=NORMAL")
    db.executescript(SCHEMA)
    db.commit()
    return db


def prepare_out_dir(out_dir: str) -> str:
    """Guard: never write into a pre-existing folder that this script didn't create."""
    db_path = os.path.join(out_dir, STATE_DB_NAME)
    if os.path.isdir(out_dir):
        if not os.path.isfile(db_path):
            raise SystemExit(f"Refusing to use existing folder '{out_dir}' (no {STATE_DB_NAME}). "
                             f"Pick a new --out-dir so nothing existing gets overwritten.")
    elif os.path.exists(out_dir):
        raise SystemExit(f"'{out_dir}' exists and is not a folder.")
    for sub in ("", "apps", "subs", "apps_agegate", "subs_agegate"):
        os.makedirs(os.path.join(out_dir, sub), exist_ok=True)
    return db_path


# ---------------------------------------------------------------------------
# Phase 1: CDX enumeration
# ---------------------------------------------------------------------------
def cdx_url(src_url, match_type, date_from, date_to, **extra):
    params = [("url", src_url), ("matchType", match_type),
              ("from", date_from), ("to", date_to),
              ("filter", "statuscode:200")]
    params += list(extra.items())
    return CDX_ENDPOINT + "?" + urlencode(params)


def parse_cdx_line(line: str):
    # fl=timestamp,original,mimetype,digest ; original may (rarely) contain spaces
    parts = line.strip().split(" ")
    if len(parts) < 4 or not parts[0].isdigit():
        return None
    ts, mime, digest = parts[0], parts[-2], parts[-1]
    original = " ".join(parts[1:-2])
    return ts, original, mime, digest


def store_cdx_rows(db, text):
    rows, batch = 0, []
    for line in text.splitlines():
        rec = parse_cdx_line(line)
        if not rec:
            continue
        rows += 1
        ts, original, mime, digest = rec
        if NON_HTML_MIME.match(mime):
            continue
        c = classify(original)
        if not c:
            continue
        kind, pid, lang_ok = c
        batch.append((kind, int(pid), ts, original, digest, 1 if lang_ok else 0))
    db.executemany("INSERT OR IGNORE INTO candidates VALUES (?,?,?,?,?,?)", batch)
    return rows, len(batch)


def run_cdx(db, args, limiter, stop_event):
    """Stream each source with CDX resumeKey paging. Only rows inside the date
    window come back, and the resume key is committed with each chunk's rows,
    so an interrupted crawl continues from the last stored chunk."""
    for name, src_url, mtype in CDX_SOURCES:
        if args.sources and name not in args.sources:
            continue
        if stop_event.is_set():
            return
        if args.refresh_cdx:
            db.execute("DELETE FROM cdx_sources WHERE name=?", (name,))
            db.execute("DELETE FROM cdx_pages WHERE source=?", (name,))
            db.execute("DELETE FROM meta WHERE k=?", (f"resume:{name}",))
            db.commit()
        row = db.execute("SELECT done FROM cdx_sources WHERE name=?", (name,)).fetchone()
        if row and row[0]:
            log(f"CDX {name}: already complete")
            continue
        db.execute("INSERT OR IGNORE INTO cdx_sources(name,url,num_pages,done) VALUES(?,?,NULL,0)",
                   (name, src_url))
        db.commit()
        rk = db.execute("SELECT v FROM meta WHERE k=?", (f"resume:{name}",)).fetchone()
        resume_key = rk[0] if rk else None
        chunk = db.execute("SELECT COALESCE(MAX(page)+1,0) FROM cdx_pages WHERE source=?",
                           (name,)).fetchone()[0]
        log(f"CDX {name}: " + (f"resuming at chunk {chunk}" if resume_key else "starting"))
        fetched_this_run = 0
        chunk_size = args.cdx_chunk
        failures = 0
        while not stop_event.is_set():
            if args.max_cdx_pages and fetched_this_run >= args.max_cdx_pages:
                log(f"CDX {name}: --max-cdx-pages reached")
                break
            extra = {"fl": "timestamp,original,mimetype,digest",
                     "limit": str(chunk_size), "showResumeKey": "true"}
            if resume_key:
                extra["resumeKey"] = resume_key
            url = cdx_url(src_url, mtype, args.date_from, args.date_to, **extra)
            try:
                status, _, body = get_with_retry(url, limiter, stop_event, f"cdx {name} chunk {chunk}",
                                                 max_transient=3, timeout=600.0)
            except TransientError as e:
                # Big CDX responses are often cut off / time out under load:
                # retry the same resume position with a smaller chunk.
                failures += 1
                if failures > 40:
                    log(f"CDX {name}: too many failures ({e}); run again later to continue")
                    break
                chunk_size = max(1000, chunk_size // 2)
                log(f"CDX {name} chunk {chunk}: failed ({e}); retrying with chunk size {chunk_size}")
                continue
            text = body.decode("latin-1", "replace")
            if status != 200 or text.lstrip().startswith("<"):
                log(f"CDX {name} chunk {chunk}: HTTP {status} / non-CDX response; run again later to continue")
                break
            # resume key = last non-empty line when it follows a blank separator line
            lines = text.rstrip("\n").split("\n")
            next_key = None
            if len(lines) >= 2 and lines[-2].strip() == "" and " " not in lines[-1].strip():
                next_key = lines[-1].strip()
                text = "\n".join(lines[:-2])
            rows, kept = store_cdx_rows(db, text)
            db.execute("INSERT OR REPLACE INTO cdx_pages VALUES (?,?,?,?,?)",
                       (name, chunk, rows, kept, now_str()))
            if next_key:
                db.execute("INSERT OR REPLACE INTO meta VALUES (?,?)", (f"resume:{name}", next_key))
            else:
                db.execute("DELETE FROM meta WHERE k=?", (f"resume:{name}",))
                db.execute("UPDATE cdx_sources SET done=1, num_pages=? WHERE name=?", (chunk + 1, name))
            db.commit()
            last = text.rstrip("\n").rsplit("\n", 1)[-1][:110] if rows else ""
            log(f"CDX {name} chunk {chunk}: {rows} rows, {kept} product captures  ..{last}")
            chunk += 1
            fetched_this_run += 1
            failures = 0
            chunk_size = min(args.cdx_chunk, int(chunk_size * 1.5))
            resume_key = next_key
            if not next_key:
                log(f"CDX {name}: complete")
                break

    # register every discovered id so progress is tracked per id
    db.execute("INSERT OR IGNORE INTO items(kind,id,status,updated_at) "
               "SELECT DISTINCT kind, id, 'pending', ? FROM candidates", (now_str(),))
    db.commit()
    for kind in ("app", "sub"):
        n = db.execute("SELECT COUNT(*) FROM items WHERE kind=?", (kind,)).fetchone()[0]
        log(f"Known {kind} ids: {n}")


# ---------------------------------------------------------------------------
# Phase 2: downloads
# ---------------------------------------------------------------------------
def page_title(text: str) -> str:
    m = TITLE_RE.search(text)
    return re.sub(r'\s+', ' ', m.group(1)).strip() if m else ""


def validate(kind: str, pid: str, body: bytes):
    """Return 'ok', 'agegate' or a rejection reason."""
    if len(body) < 1500:
        return "too_small"
    text = body.decode("latin-1", "replace")
    head = text[:200].lower()
    if "<html" not in text[:5000].lower() and "<!doctype" not in head and "<head" not in text[:5000].lower():
        return "not_html"
    if AGE_GATE_RE.search(text) or AGE_GATE_TITLE_RE.search(text):
        return "agegate"
    title = page_title(text)
    if BAD_TITLE_RE.search(title):
        return f"bad_title:{title[:60]}"
    if kind == "app":
        idref = re.compile(r'(?:/apps?/|appid\W{0,20}|app_)' + pid + r'(?!\d)', re.I)
    else:
        idref = re.compile(r'(?:/subs?/|subid\W{0,20}|packageid\W{0,20}|sub_)' + pid + r'(?!\d)', re.I)
    if not idref.search(text):
        return "no_id_reference"
    lv = language_verdict(body)
    if lv:
        return lv   # usable page, but only as a fallback: keep looking for an English desktop capture
    return "ok"


PULLDOWN_RE = re.compile(r'id="language_pulldown"[^>]*>\s*([^<]*?)\s*<', re.I)
SELECTED_LANG_RE = re.compile(r'<option\s+value="([a-z]+)"[^>]*\bselected\b', re.I)
INPUT_LANG_RE = re.compile(r'<input[^>]+name="l"[^>]+value="([a-z]+)"', re.I)
MOBILE_RE = re.compile(r'shared_mobile\.css|class="mobileBody"', re.I)
MOBILE_MENU_RE = re.compile(r'class="menuitema[^"]*"[^>]*>\s*([^<]*?)\s*<', re.I)


PULLDOWN_LANG = {  # the store's language pulldown label, in each UI language
    "language": "english", "\u0e20\u0e32\u0e29\u0e32": "thai", "idioma": "spanish", "dil": "turkish",
    "\u8a9e\u8a00": "tchinese", "spr\u00e5k": "swedish", "sprache": "german",
    "\u044f\u0437\u044b\u043a": "russian", "langue": "french", "\u8a00\u8a9e": "japanese",
    "limb\u0103": "romanian", "\u8bed\u8a00": "schinese", "lingua": "italian",
    "\u0435\u0437\u0438\u043a": "bulgarian", "j\u0119zyk": "polish",
    "\u03b3\u03bb\u03ce\u03c3\u03c3\u03b1": "greek", "nyelv": "hungarian", "\uc5b8\uc5b4": "korean",
    "kieli": "finnish", "jazyk": "czech", "taal": "dutch", "sprog": "danish",
    "\u043c\u043e\u0432\u0430": "ukrainian",
}


def page_language(body: bytes) -> str:
    """'english', another Steam language name, or 'mobile:<lang>' for the mobile store layout."""
    text = body.decode("utf-8", "replace")
    if MOBILE_RE.search(text[:40000]):
        m = MOBILE_MENU_RE.search(text)
        return "mobile:" + ("english" if m and m.group(1).strip().lower() in ("store", "shop") else "other")
    m = PULLDOWN_RE.search(text)
    if m:
        w = m.group(1).strip().lower()
        return PULLDOWN_LANG.get(w, "other")
    m = SELECTED_LANG_RE.search(text) or INPUT_LANG_RE.search(text)
    if m:
        return m.group(1).lower()
    return "english"


def language_verdict(body: bytes):
    """None when the page is a desktop English page, else 'non_english:<lang>' / 'mobile'."""
    lang = page_language(body)
    if lang.startswith("mobile:"):
        return "mobile"
    if lang != "english":
        return "non_english:" + lang[:30]
    return None


def is_fallback_verdict(verdict: str) -> bool:
    return verdict == "mobile" or verdict.startswith("non_english:")


def atomic_write(path: str, data: bytes) -> None:
    tmp = path + ".part"
    with open(tmp, "wb") as f:
        f.write(data)
    os.replace(tmp, path)


def process_item(kind, pid, cands, out_dir, limiter, stop_event, have_agegate, have_fallback=False):
    """Try candidate captures newest -> oldest. Returns dict with outcome + attempts.

    A real product page that is localized or uses the mobile layout is saved as a
    fallback (only if the id has no page yet) and the search goes on for an English
    desktop capture, which replaces it when found."""
    attempts, agegate, fallback = [], None, None
    for ts, original, lang_ok in cands:
        if stop_event.is_set():
            break
        wb = WAYBACK_FMT.format(ts=ts, url=original)
        try:
            status, final, body = get_with_retry(wb, limiter, stop_event, f"{kind} {pid}@{ts}")
        except TransientError as e:
            log(f"  {kind} {pid}: {e}")
            break  # leave remaining candidates for the next run
        if status != 200:
            attempts.append((ts, original, f"http_{status}"))
            continue
        verdict = validate(kind, pid, body)
        m = re.search(r'/web/(\d{14})', final or "")
        real_ts = m.group(1) if m else ts
        if verdict == "ok":
            folder = "apps" if kind == "app" else "subs"
            path = os.path.join(out_dir, folder, f"{pid}.html")
            atomic_write(path, body)
            attempts.append((ts, original, "ok"))
            return {"status": "done", "ts": real_ts, "original": original, "lang_ok": lang_ok,
                    "wayback": WAYBACK_FMT.format(ts=real_ts, url=original),
                    "file": os.path.relpath(path, out_dir), "attempts": attempts,
                    "note": page_title(body.decode("latin-1", "replace"))[:200]}
        attempts.append((ts, original, verdict))
        if is_fallback_verdict(verdict) and fallback is None and not have_fallback:
            folder = "apps" if kind == "app" else "subs"
            path = os.path.join(out_dir, folder, f"{pid}.html")
            atomic_write(path, body)
            fallback = {"ts": real_ts, "original": original, "lang_ok": lang_ok, "verdict": verdict,
                        "wayback": WAYBACK_FMT.format(ts=real_ts, url=original),
                        "file": os.path.relpath(path, out_dir),
                        "note": f"{verdict}: " + page_title(body.decode("utf-8", "replace"))[:150]}
        if verdict == "agegate" and agegate is None and not have_agegate:
            folder = "apps_agegate" if kind == "app" else "subs_agegate"
            path = os.path.join(out_dir, folder, f"{pid}.html")
            atomic_write(path, body)
            agegate = {"ts": real_ts, "original": original, "lang_ok": lang_ok,
                       "wayback": WAYBACK_FMT.format(ts=real_ts, url=original),
                       "file": os.path.relpath(path, out_dir)}
    return {"status": "pending", "attempts": attempts, "agegate": agegate, "fallback": fallback}


def build_passes(date_from: str, date_to: str):
    years = list(range(int(date_to[:4]), int(date_from[:4]) - 1, -1))
    passes = [(f"{y} (English)", str(y), str(y) + "9999999999", 1) for y in years]
    passes.append(("any year (non-English fallback)", "0", "99999999999999", 0))
    return passes


def st_of(db, kind, pid):
    r = db.execute("SELECT status FROM items WHERE kind=? AND id=?", (kind, pid)).fetchone()
    return r[0] if r else None


def recheck_language(db, out_dir, force=False):
    """One-time migration: pages already saved as 'done' that are localized or mobile
    become 'fallback' (the file stays) so the download passes look for an English copy."""
    if not force and db.execute("SELECT 1 FROM meta WHERE k='lang_recheck_done'").fetchone():
        return
    rows = db.execute("SELECT kind, id, file FROM items WHERE status='done' AND file IS NOT NULL").fetchall()
    log(f"Language check: scanning {len(rows)} saved pages for non-English / mobile captures...")
    n = Counter()
    for i, (kind, pid, rel) in enumerate(rows, 1):
        path = os.path.join(out_dir, rel)
        try:
            with open(path, "rb") as f:
                body = f.read()
        except OSError:
            continue
        lv = language_verdict(body)
        if lv:
            db.execute("UPDATE items SET status='fallback', note=?, updated_at=? WHERE kind=? AND id=?",
                       (f"{lv}: " + (db.execute("SELECT COALESCE(note,'') FROM items WHERE kind=? AND id=?",
                                                 (kind, pid)).fetchone()[0])[:150], now_str(), kind, pid))
            n["mobile" if lv == "mobile" else "non_english"] += 1
        if i % 500 == 0:
            db.commit()
            log(f"  checked {i}/{len(rows)}")
    db.execute("INSERT OR REPLACE INTO meta VALUES ('lang_recheck_done', ?)", (now_str(),))
    db.commit()
    log(f"Language check: {n['non_english']} non-English and {n['mobile']} mobile pages will be "
        f"re-downloaded in English where an English desktop capture exists (current file kept until then)")


def run_download(db, args, limiter, stop_event):
    passes = build_passes(args.date_from, args.date_to)
    kinds = tuple(args.kinds)
    kind_sql = ",".join("?" * len(kinds))
    for label, lo, hi, want_lang in passes:
        if stop_event.is_set():
            return
        lo_ts = lo.ljust(14, "0")
        hi_ts = hi[:14]
        rows = db.execute(
            f"SELECT DISTINCT c.kind, c.id FROM candidates c JOIN items i ON i.kind=c.kind AND i.id=c.id "
            # ids that already have a non-English page skip the non-English pass: it can only
            # return another non-English page, so it would cost requests for nothing
            f"WHERE (i.status IN ('pending','agegate') OR (i.status='fallback' AND {int(want_lang)}=1)) "
            f"AND c.kind IN ({kind_sql}) "
            f"AND c.ts BETWEEN ? AND ? AND c.lang_ok=? "
            f"AND NOT EXISTS (SELECT 1 FROM attempts a WHERE a.kind=c.kind AND a.id=c.id "
            f"               AND a.ts=c.ts AND a.original=c.original) "
            f"ORDER BY c.kind, c.id", (*kinds, lo_ts, hi_ts, want_lang)).fetchall()
        db.execute("INSERT OR REPLACE INTO meta VALUES ('current_pass', ?)", (label,))
        db.commit()
        if not rows:
            log(f"Pass {label}: nothing left to try")
            continue
        log(f"Pass {label}: {len(rows)} ids to try")

        def cands_for(kind, pid):
            # newest first; collapse identical content (same digest) to one try
            seen, out = set(), []
            for ts, original, digest, lang_ok in db.execute(
                    "SELECT c.ts, c.original, c.digest, c.lang_ok FROM candidates c "
                    "WHERE c.kind=? AND c.id=? AND c.ts BETWEEN ? AND ? AND c.lang_ok=? "
                    "AND NOT EXISTS (SELECT 1 FROM attempts a WHERE a.kind=c.kind AND a.id=c.id "
                    "               AND a.ts=c.ts AND a.original=c.original) "
                    "ORDER BY c.ts DESC", (kind, pid, lo_ts, hi_ts, want_lang)):
                if digest in seen:
                    continue
                seen.add(digest)
                out.append((ts, original, lang_ok))
                if len(out) >= args.max_tries_per_pass:
                    break
            return out

        done_n = 0
        with ThreadPoolExecutor(max_workers=args.workers) as pool:
            pending, it = set(), iter(rows)
            exhausted = False
            while True:
                while not exhausted and len(pending) < args.workers * 2 and not stop_event.is_set():
                    try:
                        kind, pid = next(it)
                    except StopIteration:
                        exhausted = True
                        break
                    st = db.execute("SELECT status FROM items WHERE kind=? AND id=?", (kind, pid)).fetchone()
                    if st and st[0] == "done":
                        continue
                    fut = pool.submit(process_item, kind, str(pid), cands_for(kind, pid), args.out_dir,
                                      limiter, stop_event, bool(st and st[0] == "agegate"),
                                      bool(st and st[0] == "fallback"))
                    fut.meta = (kind, pid)
                    pending.add(fut)
                if not pending:
                    break
                finished, pending = wait(pending, timeout=1.0, return_when=FIRST_COMPLETED)
                for fut in finished:
                    kind, pid = fut.meta
                    try:
                        res = fut.result()
                    except KeyboardInterrupt:
                        continue
                    except Exception as e:  # unexpected bug: record and move on
                        log(f"  {kind} {pid}: ERROR {e!r}")
                        continue
                    stamp = now_str()
                    db.executemany("INSERT OR REPLACE INTO attempts VALUES (?,?,?,?,?,?)",
                                   [(kind, pid, ts, o, r, stamp) for ts, o, r in res["attempts"]])
                    if res["status"] == "done":
                        db.execute("UPDATE items SET status='done', ts=?, original=?, wayback_url=?, file=?, "
                                   "legacy=?, lang_ok=?, note=?, updated_at=? WHERE kind=? AND id=?",
                                   (res["ts"], res["original"], res["wayback"], res["file"],
                                    1 if is_legacy(res["original"]) else 0, int(res["lang_ok"]),
                                    res["note"], stamp, kind, pid))
                        done_n += 1
                        log(f"  OK   {kind} {pid} @ {res['ts']}  {res['note'][:70]}")
                    else:
                        fb = res.get("fallback")
                        if fb:
                            db.execute("UPDATE items SET status='fallback', ts=?, original=?, wayback_url=?, file=?, "
                                       "legacy=?, lang_ok=?, note=?, updated_at=? WHERE kind=? AND id=?",
                                       (fb["ts"], fb["original"], fb["wayback"], fb["file"],
                                        1 if is_legacy(fb["original"]) else 0, int(fb["lang_ok"]), fb["note"],
                                        stamp, kind, pid))
                        ag = res.get("agegate") if not fb else None
                        if ag and st_of(db, kind, pid) != "fallback":
                            db.execute("UPDATE items SET status='agegate', ts=?, original=?, wayback_url=?, "
                                       "file=?, legacy=?, lang_ok=?, note='age gate only so far', updated_at=? "
                                       "WHERE kind=? AND id=?",
                                       (ag["ts"], ag["original"], ag["wayback"], ag["file"],
                                        1 if is_legacy(ag["original"]) else 0, int(ag["lang_ok"]),
                                        stamp, kind, pid))
                        reasons = ",".join(sorted({r for _, _, r in res["attempts"]})) or "interrupted"
                        log(f"  miss {kind} {pid} ({label}): {reasons}")
                    db.commit()
                if stop_event.is_set() and not pending:
                    break
        log(f"Pass {label}: {done_n} ids completed")

    # ids with no usable capture at all after every pass
    if not stop_event.is_set():
        db.execute("UPDATE items SET status='failed', updated_at=? WHERE status='pending' AND NOT EXISTS "
                   "(SELECT 1 FROM candidates c WHERE c.kind=items.kind AND c.id=items.id AND NOT EXISTS "
                   " (SELECT 1 FROM attempts a WHERE a.kind=c.kind AND a.id=c.id AND a.ts=c.ts "
                   "  AND a.original=c.original))", (now_str(),))
        db.commit()


# ---------------------------------------------------------------------------
# Phase 3: export
# ---------------------------------------------------------------------------
def run_export(db, out_dir):
    files = {"app": "wayback_appids_pre2014.txt", "sub": "wayback_subids_pre2014.txt"}
    for kind, fname in files.items():
        rows = db.execute("SELECT wayback_url FROM items WHERE kind=? AND status IN ('done','fallback') "
                          "ORDER BY id", (kind,)).fetchall()
        with open(os.path.join(out_dir, fname), "w", encoding="latin-1", errors="replace") as f:
            for (u,) in rows:
                f.write(u + "\n")
        log(f"Export: {len(rows)} {kind} URLs -> {fname}")
    with open(os.path.join(out_dir, "manifest.tsv"), "w", encoding="utf-8", errors="replace") as f:
        f.write("kind\tid\tstatus\tcapture_ts\tlegacy_page\tenglish\tfile\twayback_url\ttitle\n")
        for r in db.execute("SELECT kind,id,status,ts,legacy,lang_ok,file,wayback_url,note FROM items "
                            "ORDER BY kind,id"):
            f.write("\t".join("" if v is None else str(v).replace("\t", " ") for v in r) + "\n")
    with open(os.path.join(out_dir, "missing_ids.txt"), "w", encoding="utf-8") as f:
        for kind, pid, status in db.execute("SELECT kind,id,status FROM items WHERE status NOT IN "
                                            "('done','fallback') ORDER BY kind,id"):
            f.write(f"{kind}\t{pid}\t{status}\n")
    with open(os.path.join(out_dir, "non_english_only_ids.txt"), "w", encoding="utf-8") as f:
        for kind, pid, note in db.execute("SELECT kind,id,note FROM items WHERE status='fallback' ORDER BY kind,id"):
            f.write(f"{kind}\t{pid}\t{note or ''}\n")
    log("Export: manifest.tsv, missing_ids.txt, non_english_only_ids.txt written")


def print_status(db):
    srcs = db.execute("SELECT name, num_pages, done, (SELECT COUNT(*) FROM cdx_pages p WHERE p.source=name) "
                      "FROM cdx_sources").fetchall()
    for name, n, done, got in srcs:
        print(f"CDX {name:15s} chunks stored {got}{'  complete' if done else '  (in progress)'}")
    print(f"Captures indexed: {db.execute('SELECT COUNT(*) FROM candidates').fetchone()[0]}")
    for kind, status, n in db.execute("SELECT kind,status,COUNT(*) FROM items GROUP BY kind,status ORDER BY 1,2"):
        print(f"{kind:4s} {status:8s} {n}")
    for kind, yr, n in db.execute("SELECT kind, substr(ts,1,4), COUNT(*) FROM items WHERE status='done' "
                                  "GROUP BY 1,2 ORDER BY 1,2 DESC"):
        print(f"  {kind} pages from {yr}: {n}")
    cur = db.execute("SELECT v FROM meta WHERE k='current_pass'").fetchone()
    if cur:
        print(f"Last pass: {cur[0]}")


# ---------------------------------------------------------------------------
def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--out-dir", default=os.path.join(SCRIPT_DIR, "wayback_store_pre2014"),
                    help="New output folder (created). Holds HTML, state DB and exports.")
    ap.add_argument("--from", dest="date_from", default="20050101")
    ap.add_argument("--to", dest="date_to", default="20131231235959",
                    help="Newest capture allowed (default: end of 2013)")
    ap.add_argument("--phase", choices=("all", "cdx", "download", "export"), default="all")
    ap.add_argument("--kinds", nargs="+", choices=("app", "sub"), default=["app", "sub"])
    ap.add_argument("--workers", type=int, default=3, help="Parallel page downloads")
    ap.add_argument("--cdx-chunk", type=int, default=25000, help="CDX rows per request (resumeKey paging)")
    ap.add_argument("--delay", type=float, default=1.5,
                    help="Minimum seconds between request starts across all workers (auto-raised on 429/503)")
    ap.add_argument("--max-tries-per-pass", type=int, default=6,
                    help="Distinct captures tried per id per year pass")
    ap.add_argument("--sources", nargs="+", choices=[n for n, _, _ in CDX_SOURCES],
                    help="Limit CDX enumeration to these sources (default: all)")
    ap.add_argument("--max-cdx-pages", type=int, default=0, help="Testing: stop each source after N CDX chunks this run")
    ap.add_argument("--refresh-cdx", action="store_true", help="Re-enumerate CDX pages (keeps downloads)")
    ap.add_argument("--retry-failed", action="store_true",
                    help="Mark failed ids pending again (already-rejected captures are still skipped)")
    ap.add_argument("--recheck-language", action="store_true",
                    help="Re-scan saved pages for non-English / mobile captures (runs once automatically)")
    ap.add_argument("--status", action="store_true", help="Print progress and exit")
    args = ap.parse_args()
    args.date_from = args.date_from.ljust(14, "0")[:14]
    args.date_to = args.date_to.ljust(14, "9")[:14]
    args.out_dir = os.path.abspath(args.out_dir)

    db_path = prepare_out_dir(args.out_dir)
    db = open_db(db_path)
    if args.status:
        print_status(db)
        return 0
    if args.retry_failed:
        n = db.execute("UPDATE items SET status='pending' WHERE status='failed'").rowcount
        db.commit()
        log(f"{n} failed ids set back to pending")

    stop_event = threading.Event()

    def on_sigint(signum, frame):
        if stop_event.is_set():
            log("Second interrupt - exiting immediately (state is saved per id).")
            os._exit(130)
        log("Stopping after in-flight requests finish... (Ctrl+C again to force)")
        stop_event.set()
    signal.signal(signal.SIGINT, on_sigint)

    limiter = RateLimiter(args.delay)
    try:
        if args.phase in ("all", "cdx"):
            run_cdx(db, args, limiter, stop_event)
        if args.phase in ("all", "download") and not stop_event.is_set():
            recheck_language(db, args.out_dir, force=args.recheck_language)
            run_download(db, args, limiter, stop_event)
        if args.phase in ("all", "download", "export"):
            run_export(db, args.out_dir)
    except KeyboardInterrupt:
        pass
    except Exception:
        import traceback
        traceback.print_exc()
        log("Unexpected error - progress up to the last stored chunk/id is saved; "
            "run the same command again to resume.")
    finally:
        db.commit()
        if stop_event.is_set():
            log("Stopped. Run the same command again to resume.")
        print_status(db)
        db.close()
    return 0


if __name__ == "__main__":
    sys.exit(main())
