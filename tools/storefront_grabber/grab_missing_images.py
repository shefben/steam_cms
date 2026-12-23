#!/usr/bin/env python3
"""
Download the store images the parsed pages reference but <cms>/images/gfx lacks.

Input : parsed_store_pages/missing_images.txt  (folder, id, file, wayback_url)
        written by parse_wayback_store_pages.py
Output: <cms>/images/gfx/<folder>/<id>/<file>   (subfolders such as extras/ kept)

Order of sources for every image:
  1. LIVE: Steam's own CDN. The store art of 2004-2013 is still published under
     /steam/apps|subs/<id>/<file> and achievement icons under
     /steamcommunity/public/images/apps/<id>/<file>. Every Steam domain in
     LIVE_PROBE is probed once at start-up (both the /steam/ and the old
     /v/gfx/ layout); the ones that answer with an image are used, rotating
     between them. All of them front the same origin, so a 404 on one means
     the file is gone and the next step is the archive.
  2. ARCHIVE: the Wayback URL the parser wrote (page capture time, "im_"), the
     same file at the canonical old CDN paths, then one CDX prefix lookup per
     host + directory over every Steam domain that served that kind of file
     (ARCHIVE_STORE_HOSTS / ARCHIVE_ICON_HOSTS). Domains the archive holds no
     captures for are found once and skipped from then on.

Domains from the list that never served store art (avatars., clan.,
client-update., clientconfig., cloud-N/images.steamusercontent.com,
steamsupport.valvesoftware.com, store.*.steamstatic.com which only holds the
site's own css/js) are still probed live, but no per-file archive lookups are
made against them.

--era-check: the live CDN keeps the newest version of mutable art (header,
capsule, page background). With this flag a live file whose Last-Modified is
later than the page capture is only used when the archive has no copy from the
page's era. Content-addressed names (ss_<sha>, numeric screenshot ids,
achievement icons) never change and are always taken live.

Only real image bodies are saved (checked by magic bytes, never HTML error
pages). Files that already exist are skipped, nothing is overwritten.

Progress lives in missing_images_state.sqlite3 next to this script, so the
run can be stopped (Ctrl+C) and restarted at any time. Rows found nowhere are
listed in parsed_store_pages/missing_images_not_archived.txt after each run.

    python grab_missing_images.py                 # everything
    python grab_missing_images.py --folders apps  # only app art
    python grab_missing_images.py --ids 220 440   # testing
    python grab_missing_images.py --retry-failed  # look again at rows found nowhere
    python grab_missing_images.py --no-live       # archive.org only
    python grab_missing_images.py --no-archive    # Steam CDN only
    python grab_missing_images.py --status

Stdlib only. Python 3.8+.
"""

import argparse
import email.utils
import os
import re
import signal
import sqlite3
import sys
import threading
import time
from concurrent.futures import ThreadPoolExecutor, FIRST_COMPLETED, wait
from datetime import datetime, timezone
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlsplit
from urllib.request import Request, urlopen
import http.client

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
if SCRIPT_DIR not in sys.path:          # also works under "python -I"
    sys.path.insert(0, SCRIPT_DIR)

from wayback_store_grabber import (     # noqa: E402  (shared, tested helpers)
    CDX_ENDPOINT, USER_AGENT, RateLimiter, TransientError, atomic_write, http_get, log, now_str,
)

CMS_ROOT = os.path.abspath(os.path.join(SCRIPT_DIR, "..", ".."))
DEFAULT_LIST = os.path.join(SCRIPT_DIR, "parsed_store_pages", "missing_images.txt")
DEFAULT_OUT = os.path.join(CMS_ROOT, "images", "gfx")
STATE_DB = os.path.join(SCRIPT_DIR, "missing_images_state.sqlite3")
NOT_ARCHIVED_TXT = os.path.join(SCRIPT_DIR, "parsed_store_pages", "missing_images_not_archived.txt")

# ---------------------------------------------------------------------------
# Steam domains
# ---------------------------------------------------------------------------
# Every Steam domain that is probed live. Path layouts tried on each:
#   steam : <base>/steam/<folder>/<id>/<file>
#   v     : <base>/v/gfx/<folder>/<id>/<file>   (2008-2013 store CDN layout)
LIVE_PROBE = [
    # current CDN fronts (all mirror the same origin)
    "https://cdn.akamai.steamstatic.com", "https://cdn.cloudflare.steamstatic.com",
    "https://cdn.fastly.steamstatic.com", "https://cdn.steamstatic.com",
    "https://shared.akamai.steamstatic.com/store_item_assets",
    "https://shared.fastly.steamstatic.com/store_item_assets",
    "https://shared.cloudflare.steamstatic.com/store_item_assets",
    "https://steamcdn-a.akamaihd.net",
    "https://media.akamai.steamstatic.com", "https://community.akamai.steamstatic.com",
    "https://community.steamstatic.com", "https://store.steamstatic.com",
    "https://store.akamai.steamstatic.com", "https://store.fastly.steamstatic.com",
    "https://avatars.steamstatic.com", "https://clan.steamstatic.com",
    "https://client-update.akamai.steamstatic.com", "https://clientconfig.akamai.steamstatic.com",
    "https://cdn.steamcommunity.com", "https://staging.steamcommunity.com",
    "https://cloud-1.steamusercontent.com", "https://cloud-2.steamusercontent.com",
    "https://cloud-3.steamusercontent.com", "https://cloud-4.steamusercontent.com",
    "https://images.steamusercontent.com", "https://cdn.steamusercontent.com",
    "https://cdn.akamai.steamusercontent.com", "https://steamsupport.valvesoftware.com",
    # the 2004-2013 domains (mostly gone, kept so they are used if they ever answer)
    "https://media.steampowered.com", "https://media2.steampowered.com",
    "https://media3.steampowered.com", "https://media4.steampowered.com",
    "https://cdn.steampowered.com", "https://cdn-01.steampowered.com",
    "https://cdn2.steampowered.com", "https://cdn3.steampowered.com", "https://cdn4.steampowered.com",
    "https://cdn.store.steampowered.com", "https://cdn2.store.steampowered.com",
    "https://cdn3.store.steampowered.com", "https://cdn4.store.steampowered.com",
    "https://cdn-01-origin.steampowered.com", "https://cloud.steampowered.com",
    "https://storefront.steampowered.com", "https://store.steampowered.com",
    "https://steamcommunity.com",
    "https://cloud-2.steampowered.com", "https://cloud-3.steampowered.com",
    "https://cloud-4.steampowered.com",
]
# A screenshot every live store CDN has (content addressed, never changes).
LIVE_PROBE_FILE = ("apps", "60", "ss_2bf674132e28385f168dbc46ff55eea7be8c8886.116x65.jpg")

# Every Steam domain, as asked of archive.org. Each one is checked once per path
# layout ("does the archive hold anything under host/v/gfx/apps/?") and skipped
# for good when it holds nothing, so the long list costs little.
ALL_STEAM_HOSTS = [
    "cdn.steampowered.com", "cdn-01.steampowered.com", "cdn2.steampowered.com",
    "cdn3.steampowered.com", "cdn4.steampowered.com",
    "cdn.store.steampowered.com", "cdn2.store.steampowered.com",
    "cdn3.store.steampowered.com", "cdn4.store.steampowered.com",
    "cdn-01-origin.steampowered.com", "storefront.steampowered.com",
    "store.steampowered.com", "steampowered.com", "www.steampowered.com",
    "media.steampowered.com", "media2.steampowered.com", "media3.steampowered.com",
    "media4.steampowered.com",
    "cloud.steampowered.com", "cloud-2.steampowered.com", "cloud-3.steampowered.com",
    "cloud-4.steampowered.com",
    "cdn.steamstatic.com", "cdn.akamai.steamstatic.com", "cdn.cloudflare.steamstatic.com",
    "cdn.fastly.steamstatic.com", "media.akamai.steamstatic.com",
    "shared.akamai.steamstatic.com", "shared.fastly.steamstatic.com",
    "shared.cloudflare.steamstatic.com", "steamcdn-a.akamaihd.net",
    "store.steamstatic.com", "store.akamai.steamstatic.com", "store.fastly.steamstatic.com",
    "community.steamstatic.com", "community.akamai.steamstatic.com",
    "avatars.steamstatic.com", "clan.steamstatic.com",
    "client-update.akamai.steamstatic.com", "clientconfig.akamai.steamstatic.com",
    "cdn.steamcommunity.com", "staging.steamcommunity.com", "steamcommunity.com",
    "cloud-1.steamusercontent.com", "cloud-2.steamusercontent.com",
    "cloud-3.steamusercontent.com", "cloud-4.steamusercontent.com",
    "images.steamusercontent.com", "cdn.steamusercontent.com",
    "cdn.akamai.steamusercontent.com", "steamsupport.valvesoftware.com",
]

# Directory layouts store art was published under.
STORE_LAYOUT = {"v": "/v/gfx/{folder}/{id}/", "steam": "/steam/{folder}/{id}/",
                "sia": "/store_item_assets/steam/{folder}/{id}/"}
# Directory layouts achievement icons were published under.
ICON_LAYOUT = {"icon": "/steamcommunity/public/images/apps/{id}/",
               "icon_pub": "/public/images/apps/{id}/",
               "icon_sia": "/store_item_assets/steamcommunity/public/images/apps/{id}/"}

# The likeliest host/layout pairs first, then every other combination.
_STORE_FIRST = [("cdn4.steampowered.com", "v"), ("cdn.steampowered.com", "v"),
                ("cdn2.steampowered.com", "v"), ("cdn3.steampowered.com", "v"),
                ("storefront.steampowered.com", "v"), ("media.steampowered.com", "steam"),
                ("cdn.akamai.steamstatic.com", "steam"), ("steamcdn-a.akamaihd.net", "steam")]
_ICON_FIRST = [("media.steampowered.com", "icon"), ("media4.steampowered.com", "icon"),
               ("cdn.steamcommunity.com", "icon_pub"), ("steamcommunity.com", "icon_pub"),
               ("cdn.akamai.steamstatic.com", "icon"), ("steamcdn-a.akamaihd.net", "icon")]
ARCHIVE_STORE_HOSTS = _STORE_FIRST + [(h, l) for h in ALL_STEAM_HOSTS for l in STORE_LAYOUT
                                      if (h, l) not in _STORE_FIRST]
ARCHIVE_ICON_HOSTS = _ICON_FIRST + [(h, l) for h in ALL_STEAM_HOSTS for l in ICON_LAYOUT
                                    if (h, l) not in _ICON_FIRST]

# Tried as direct "im_" lookups before any CDX query (cheap, one redirect each).
CANONICAL_STORE = ["http://cdn4.steampowered.com/v/gfx/{folder}/{id}/{fn}",
                   "http://cdn.steampowered.com/v/gfx/{folder}/{id}/{fn}",
                   "http://media.steampowered.com/steam/{folder}/{id}/{fn}"]
CANONICAL_ICON = ["http://media.steampowered.com/steamcommunity/public/images/apps/{id}/{fn}",
                  "http://cdn.steamcommunity.com/public/images/apps/{id}/{fn}"]

# A host's whole folder (e.g. cdn4.steampowered.com/v/gfx/subs/) is listed with
# this many CDX pages or fewer in one go; bigger folders are listed per id.
FOLDER_LIST_MAX_PAGES = 40

# A live domain + path layout that has answered this many lookups without a single
# image is dropped (kept in the state db, so later runs skip it straight away).
LIVE_GIVE_UP_AFTER = 60

# Names whose content never changes (safe to take from the live CDN for any era).
IMMUTABLE_RE = re.compile(r"^(?:achievements/[0-9a-f]{40}|ss_[0-9a-f]{40}|\d{6,})[._]", re.I)

IMAGE_MAGIC = (b"\xff\xd8\xff", b"\x89PNG\r\n\x1a\n", b"GIF87a", b"GIF89a", b"BM", b"RIFF")

# The archive answers a client that asks too fast by refusing TCP connections
# (WinError 10061 / ECONNREFUSED) for several minutes. Retrying every few seconds
# only extends the block, so a refusal pauses every worker for BLOCK_PAUSE seconds.
BLOCK_PAUSE = [120, 300, 600, 900]
_block_lock = threading.Lock()
_block_state = {"until": 0.0, "level": 0, "last_log": 0.0}

SCHEMA = """
CREATE TABLE IF NOT EXISTS rows (
    folder TEXT, id TEXT, file TEXT, wayback_url TEXT,
    status TEXT DEFAULT 'pending',      -- pending / done / exists / not_archived / bad_name
    source TEXT, note TEXT, updated_at TEXT,
    PRIMARY KEY (folder, id, file));
CREATE TABLE IF NOT EXISTS cdx_hosts (          -- does the archive hold anything under host+layout?
    host TEXT, layout TEXT, has_captures INTEGER, PRIMARY KEY (host, layout));
CREATE TABLE IF NOT EXISTS live_stats (         -- live domain + path layout hit rate
    base TEXT, layout TEXT, tries INTEGER DEFAULT 0, hits INTEGER DEFAULT 0, PRIMARY KEY (base, layout));
CREATE TABLE IF NOT EXISTS cdx_folders (        -- whole-folder listings (host + e.g. /v/gfx/subs/)
    host TEXT, prefix TEXT, pages INTEGER, next_page INTEGER DEFAULT 0, done INTEGER DEFAULT 0,
    PRIMARY KEY (host, prefix));
CREATE TABLE IF NOT EXISTS cdx_dirs2 (
    host TEXT, dir TEXT, done INTEGER DEFAULT 0, PRIMARY KEY (host, dir));
CREATE TABLE IF NOT EXISTS cdx_files2 (
    host TEXT, dir TEXT, file TEXT, ts TEXT, original TEXT,
    PRIMARY KEY (host, dir, file, ts));
"""


# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------
def is_image(body: bytes) -> bool:
    if len(body) < 16:
        return False
    if body.startswith(b"RIFF"):
        return body[8:12] == b"WEBP"
    return body.startswith(IMAGE_MAGIC)


def safe_rel(folder: str, pid: str, fn: str):
    """Relative output path, or None for names that would escape the folder."""
    parts = [folder, pid] + fn.replace("\\", "/").split("/")
    if any(p in ("", ".", "..") or ":" in p for p in parts):
        return None
    if not re.fullmatch(r"[A-Za-z0-9_]+", folder) or not re.fullmatch(r"[A-Za-z0-9_]+", pid):
        return None
    return os.path.join(*parts)


def strip_wayback(url: str) -> str:
    return re.sub(r"^https?://web\.archive\.org/web/\d+[a-z_]*/", "", url)


def capture_ts(wb: str) -> str:
    m = re.match(r"https?://web\.archive\.org/web/(\d{4,14})", wb or "")
    return m.group(1) if m else ""


def ts_to_dt(ts: str):
    ts = (ts + "0101000000")[:14] if len(ts) < 14 else ts[:14]
    try:
        return datetime.strptime(ts, "%Y%m%d%H%M%S").replace(tzinfo=timezone.utc)
    except ValueError:
        return None


def live_get(url: str, timeout: float = 30.0):
    """(status, last_modified_datetime|None, body). Raises TransientError on network trouble."""
    req = Request(url, headers={"User-Agent": USER_AGENT})
    try:
        with urlopen(req, timeout=timeout) as resp:
            body = resp.read()
            lm = resp.headers.get("Last-Modified")
            status = resp.status
    except HTTPError as e:
        if e.code in (429, 500, 502, 503, 504):
            raise TransientError(f"HTTP {e.code}")
        return e.code, None, b""
    except (URLError, TimeoutError, ConnectionError, OSError, http.client.HTTPException) as e:
        raise TransientError(f"network: {type(e).__name__}: {e}"[:300])
    dt = None
    if lm:
        try:
            dt = email.utils.parsedate_to_datetime(lm)
        except (TypeError, ValueError):
            dt = None
    return status, dt, body


def archive_get(url, limiter, stop_event, what, max_transient=60, timeout=90.0):
    """Shared-limiter retry with a long, global pause when the archive refuses connections."""
    for attempt in range(1, max_transient + 1):
        limiter.acquire(stop_event)
        try:
            res = http_get(url, timeout)
            limiter.reward()
            with _block_lock:
                _block_state["level"] = 0
            return res
        except TransientError as e:
            msg = str(e)
            refused = "10061" in msg or "refused" in msg.lower()
            with _block_lock:
                now = time.monotonic()
                if refused:
                    if now >= _block_state["until"]:
                        pause = BLOCK_PAUSE[min(_block_state["level"], len(BLOCK_PAUSE) - 1)]
                        _block_state["level"] += 1
                        _block_state["until"] = now + pause
                        log(f"  archive refused the connection (rate block) -> archive lookups pause "
                            f"{pause // 60} min (live CDN downloads continue)")
                    pause = max(1.0, _block_state["until"] - now)
                else:
                    pause = min(600.0, 10.0 * (1.6 ** min(attempt, 12)))
                    if now - _block_state["last_log"] > 5:
                        log(f"  transient ({what}): {msg[:120]} -> backing off {pause:.0f}s [{attempt}/{max_transient}]")
                        _block_state["last_log"] = now
            limiter.penalize(pause)
    raise TransientError(f"gave up after {max_transient} transient errors: {url}")


# ---------------------------------------------------------------------------
# State
# ---------------------------------------------------------------------------
def open_state(path):
    db = sqlite3.connect(path, check_same_thread=False, isolation_level=None)
    db.execute("PRAGMA journal_mode=WAL")
    db.executescript(SCHEMA)
    return db


def load_list(db, list_path, out_root):
    with open(list_path, encoding="utf-8") as f:
        next(f, None)                                   # header
        batch = []
        for line in f:
            parts = line.rstrip("\n").split("\t")
            if len(parts) < 4:
                continue
            batch.append(tuple(parts[:4]))
    cur = db.execute("SELECT COUNT(*) FROM rows").fetchone()[0]
    db.execute("BEGIN")
    db.executemany("INSERT OR IGNORE INTO rows (folder, id, file, wayback_url) VALUES (?,?,?,?)", batch)
    db.execute("COMMIT")
    added = db.execute("SELECT COUNT(*) FROM rows").fetchone()[0] - cur
    # rows a newer parser run no longer lists (renamed / now on disk) are dropped unless fetched
    db.execute("CREATE TEMP TABLE cur_list (folder TEXT, id TEXT, file TEXT, PRIMARY KEY (folder, id, file))")
    db.execute("BEGIN")
    db.executemany("INSERT OR IGNORE INTO cur_list VALUES (?,?,?)", [r[:3] for r in batch])
    db.execute("DELETE FROM rows WHERE status IN ('pending','not_archived') AND NOT EXISTS (SELECT 1 FROM cur_list c "
               "WHERE c.folder=rows.folder AND c.id=rows.id AND c.file=rows.file)")
    db.execute("COMMIT")
    db.execute("DROP TABLE cur_list")
    # anything that has appeared on disk since (copied in by hand, earlier run, ...) is done
    db.execute("BEGIN")
    for folder, pid, fn in db.execute("SELECT folder, id, file FROM rows WHERE status IN ('pending','not_archived')").fetchall():
        rel = safe_rel(folder, pid, fn)
        if rel is None:
            db.execute("UPDATE rows SET status='bad_name', updated_at=? WHERE folder=? AND id=? AND file=?",
                       (now_str(), folder, pid, fn))
        elif os.path.isfile(os.path.join(out_root, rel)):
            db.execute("UPDATE rows SET status='exists', updated_at=? WHERE folder=? AND id=? AND file=?",
                       (now_str(), folder, pid, fn))
    db.execute("COMMIT")
    return added, len(batch)


def probe_live_hosts():
    """[(base, proven)] of every Steam domain that answers HTTP at all right now.

    proven = it served the known screenshot (a working store CDN); those are
    asked first. Domains that answer but did not serve it are still asked for
    every file the proven ones lack, under every path layout."""
    folder, pid, fn = LIVE_PROBE_FILE
    found = []
    lock = threading.Lock()

    def one(base):
        alive = False
        for layout in ("steam", "v"):
            url = f"{base}{STORE_LAYOUT[layout].format(folder=folder, id=pid)}{fn}"
            try:
                status, _, body = live_get(url, timeout=8)
            except TransientError:
                break                           # DNS / connection failure: domain is gone
            alive = True
            if status == 200 and is_image(body):
                with lock:
                    found.append((base, True))
                return
        if alive:
            with lock:
                found.append((base, False))

    with ThreadPoolExecutor(max_workers=16) as pool:
        list(pool.map(one, LIVE_PROBE))
    order = {b: i for i, b in enumerate(LIVE_PROBE)}
    found.sort(key=lambda x: (not x[1], order[x[0]]))
    return found


# ---------------------------------------------------------------------------
# Grabber
# ---------------------------------------------------------------------------
class Grabber:
    def __init__(self, db, out_root, archive_limiter, live_limiter, stop_event, live_hosts,
                 use_archive=True, era_check=False):
        self.db, self.out_root, self.stop = db, out_root, stop_event
        self.alim, self.llim = archive_limiter, live_limiter
        self.live_hosts = live_hosts
        self.use_archive, self.era_check = use_archive, era_check
        self.lock = threading.Lock()
        self.dir_locks = {}
        self.rr = 0
        self.proven = {b for b, ok in live_hosts if ok}
        self.live_stats = {(b, l): (t, h) for b, l, t, h in
                           db.execute("SELECT base, layout, tries, hits FROM live_stats")}

    def mark(self, row, status, source="", note=""):
        with self.lock:
            self.db.execute("UPDATE rows SET status=?, source=?, note=?, updated_at=? "
                            "WHERE folder=? AND id=? AND file=?",
                            (status, source, note[:500], now_str(), row[0], row[1], row[2]))

    # -- live --------------------------------------------------------------
    def live_dead(self, base, layout):
        if layout in ("steam", "icon") and base in self.proven:
            return False                        # the CDN's own layout is always asked
        with self.lock:
            r = self.live_stats.get((base, layout))
        return r is not None and r[1] == 0 and r[0] >= LIVE_GIVE_UP_AFTER

    def live_count(self, base, layout, hit):
        with self.lock:
            t, h = self.live_stats.get((base, layout), (0, 0))
            t, h = t + 1, h + (1 if hit else 0)
            self.live_stats[(base, layout)] = (t, h)
            self.db.execute("INSERT OR REPLACE INTO live_stats VALUES (?,?,?,?)", (base, layout, t, h))
            if not hit and h == 0 and t == LIVE_GIVE_UP_AFTER:
                log(f"  live: {base} [{layout}] returned nothing in {t} lookups - no longer asked")

    def fetch_live(self, folder, pid, fn):
        """(body, url, last_modified) from the first live Steam domain that has the file.

        Every live domain is asked under every path layout until one returns the
        image: the proven store mirrors first (starting at a rotating one to
        spread the load), then the remaining domains. A domain + layout that
        never returns anything is dropped after LIVE_GIVE_UP_AFTER lookups."""
        if not self.live_hosts:
            return None, "", None
        if fn.startswith("achievements/"):
            name = fn.split("/", 1)[1]
            paths = [(k, t.format(id=pid) + name) for k, t in ICON_LAYOUT.items()]
        else:
            paths = [(k, t.format(folder=folder, id=pid) + fn) for k, t in STORE_LAYOUT.items()]
        proven = [b for b, ok in self.live_hosts if ok]
        others = [b for b, ok in self.live_hosts if not ok]
        if proven:
            with self.lock:
                self.rr = (self.rr + 1) % len(proven)
                start = self.rr
            proven = proven[start:] + proven[:start]
        seen = set()
        for base in proven + others:
            for layout, path in paths:
                url = base + path
                if url in seen or self.live_dead(base, layout):
                    continue
                seen.add(url)
                for attempt in range(2):
                    self.llim.acquire(self.stop)
                    try:
                        status, lm, body = live_get(url, timeout=15)
                        break
                    except TransientError:
                        self.stop.wait(2 * (attempt + 1))
                else:
                    self.live_count(base, layout, False)
                    break                       # this domain is unwell, next domain
                ok = status == 200 and is_image(body)
                self.live_count(base, layout, ok)
                if ok:
                    return body, url, lm
        return None, "", None

    # -- archive -----------------------------------------------------------
    def fetch_archive(self, url, what):
        status, final, body = archive_get(url, self.alim, self.stop, what)
        if status == 200 and is_image(body):
            return body
        return None

    def host_has_captures(self, host, layout_key, probe_dir):
        with self.lock:
            lk = self.dir_locks.setdefault(("host", host, layout_key), threading.Lock())
        with lk:                                # one probe per host, other workers wait for it
            return self._host_has_captures(host, layout_key, probe_dir)

    def _host_has_captures(self, host, layout_key, probe_dir):
        with self.lock:
            r = self.db.execute("SELECT has_captures FROM cdx_hosts WHERE host=? AND layout=?",
                                (host, layout_key)).fetchone()
        if r is not None:
            return bool(r[0])
        q = urlencode([("url", host + probe_dir), ("matchType", "prefix"), ("fl", "timestamp"), ("limit", "1")])
        status, _, body = archive_get(CDX_ENDPOINT + "?" + q, self.alim, self.stop, f"cdx host {host}")
        has = 1 if status == 200 and body.strip() else 0
        with self.lock:
            self.db.execute("INSERT OR REPLACE INTO cdx_hosts VALUES (?,?,?)", (host, layout_key, has))
        if not has:
            log(f"  archive holds nothing under {host}{probe_dir} - skipped from now on")
        return bool(has)

    def folder_listed(self, host, prefix):
        """List host+prefix (a whole folder such as /v/gfx/subs/) into cdx_files2 when it
        is small enough. True when the folder listing is complete (per-id queries are
        then unnecessary), False when the folder is too big and ids are listed one by one."""
        key = (host, prefix)
        with self.lock:
            lk = self.dir_locks.setdefault(("folder",) + key, threading.Lock())
        with lk:
            with self.lock:
                r = self.db.execute("SELECT pages, next_page, done FROM cdx_folders WHERE host=? AND prefix=?",
                                    key).fetchone()
            if r is None:
                q = urlencode([("url", host + prefix), ("matchType", "prefix"), ("showNumPages", "true")])
                status, _, body = archive_get(CDX_ENDPOINT + "?" + q, self.alim, self.stop, f"cdx pages {host}{prefix}")
                try:
                    pages = int(body.strip() or b"0") if status == 200 else -1
                except ValueError:
                    pages = -1
                r = (pages, 0, 0)
                with self.lock:
                    self.db.execute("INSERT OR REPLACE INTO cdx_folders VALUES (?,?,?,0,0)", (host, prefix, pages))
            pages, next_page, done = r
            if done:
                return True
            if pages < 0 or pages > FOLDER_LIST_MAX_PAGES:
                return False
            if next_page == 0:
                log(f"  listing every archived file under {host}{prefix} ({pages} CDX pages)")
            for page in range(next_page, pages):
                if self.stop.is_set():
                    raise KeyboardInterrupt
                q = urlencode([("url", host + prefix), ("matchType", "prefix"), ("filter", "statuscode:200"),
                               ("fl", "timestamp,original"), ("collapse", "urlkey"), ("page", str(page))])
                status, _, body = archive_get(CDX_ENDPOINT + "?" + q, self.alim, self.stop,
                                              f"cdx {host}{prefix} page {page + 1}/{pages}", timeout=240.0)
                rows = []
                if status == 200:
                    for line in body.decode("utf-8", "replace").splitlines():
                        parts = line.split(" ", 1)
                        if len(parts) != 2 or not parts[0].isdigit():
                            continue
                        orig = parts[1]
                        path = urlsplit(orig if "://" in orig else "http://" + orig).path
                        i = path.lower().find(prefix.lower())
                        if i < 0:
                            continue
                        rest = path[i + len(prefix):]
                        pid, _, fn = rest.partition("/")
                        if pid and fn:
                            rows.append((host, prefix + pid + "/", fn.lower(), parts[0], orig))
                with self.lock:
                    self.db.execute("BEGIN")
                    self.db.executemany("INSERT OR IGNORE INTO cdx_files2 VALUES (?,?,?,?,?)", rows)
                    self.db.execute("UPDATE cdx_folders SET next_page=?, done=? WHERE host=? AND prefix=?",
                                    (page + 1, 1 if page + 1 >= pages else 0, host, prefix))
                    self.db.execute("COMMIT")
            with self.lock:
                self.db.execute("UPDATE cdx_folders SET done=1 WHERE host=? AND prefix=?", key)
            return True

    def cdx_dir(self, host, d):
        """Every archived file under host+d (listed once, cached in the state db)."""
        key = (host, d)
        with self.lock:
            lk = self.dir_locks.setdefault(key, threading.Lock())
        with lk:
            with self.lock:
                done = self.db.execute("SELECT done FROM cdx_dirs2 WHERE host=? AND dir=?", key).fetchone()
            if not (done and done[0]) and self.folder_listed(host, d.rsplit("/", 2)[0] + "/"):
                done = (1,)
            if not (done and done[0]):
                q = urlencode([("url", host + d), ("matchType", "prefix"), ("filter", "statuscode:200"),
                               ("fl", "timestamp,original"), ("collapse", "urlkey"), ("limit", "5000")])
                status, _, body = archive_get(CDX_ENDPOINT + "?" + q, self.alim, self.stop, f"cdx {host}{d}")
                rows = []
                if status == 200:
                    for line in body.decode("utf-8", "replace").splitlines():
                        parts = line.split(" ", 1)
                        if len(parts) != 2 or not parts[0].isdigit():
                            continue
                        orig = parts[1]
                        path = urlsplit(orig if "://" in orig else "http://" + orig).path
                        i = path.lower().find(d.lower())
                        if i >= 0 and len(path) > i + len(d):
                            rows.append((host, d, path[i + len(d):].lower(), parts[0], orig))
                with self.lock:
                    self.db.execute("BEGIN")
                    self.db.executemany("INSERT OR IGNORE INTO cdx_files2 VALUES (?,?,?,?,?)", rows)
                    self.db.execute("INSERT OR REPLACE INTO cdx_dirs2 VALUES (?,?,1)", key)
                    self.db.execute("COMMIT")
        with self.lock:
            return self.db.execute("SELECT file, ts, original FROM cdx_files2 WHERE host=? AND dir=?", key).fetchall()

    def from_archive(self, folder, pid, fn, wb, page_ts):
        """(body, source) from the Wayback Machine, or (None, '')."""
        what = f"{folder}/{pid}/{fn}"
        tried = set()
        if wb:
            tried.add(strip_wayback(wb).split("?")[0])
            body = self.fetch_archive(wb, what)
            if body:
                return body, wb
        ts = page_ts or "2010"
        icon = fn.startswith("achievements/")
        name = fn.split("/", 1)[1] if icon else fn
        for tpl in (CANONICAL_ICON if icon else CANONICAL_STORE):
            original = tpl.format(folder=folder, id=pid, fn=name)
            if original in tried:
                continue
            tried.add(original)
            body = self.fetch_archive(f"https://web.archive.org/web/{ts}im_/{original}", f"{what} via {original.split('/')[2]}")
            if body:
                return body, original
        # CDX: one directory listing per host, hosts tried in turn until a capture loads
        want = name.lower()
        if icon:
            dirs = [(h, ICON_LAYOUT[l].format(id=pid), l) for h, l in ARCHIVE_ICON_HOSTS]
        else:
            dirs = [(h, STORE_LAYOUT[l].format(folder=folder, id=pid), f"{l}:{folder}") for h, l in ARCHIVE_STORE_HOSTS]
        for host, d, layout_key in dirs:
            if self.stop.is_set():
                raise KeyboardInterrupt
            probe_dir = d.rsplit("/", 2)[0] + "/"           # e.g. /v/gfx/apps/
            if not self.host_has_captures(host, layout_key, probe_dir):
                continue
            hits = [(t, o) for f, t, o in self.cdx_dir(host, d) if f == want]
            # the capture nearest the page date first
            hits.sort(key=lambda x: abs(int(x[0][:8]) - int((ts + "0101")[:8])))
            for t, original in hits[:3]:
                url = f"https://web.archive.org/web/{t}id_/{original}"
                body = self.fetch_archive(url, f"{what} @{t}")
                if body:
                    return body, url
        return None, ""

    # -- one row -------------------------------------------------------------
    def process(self, row):
        folder, pid, fn, wb = row
        rel = safe_rel(folder, pid, fn)
        if rel is None:
            self.mark(row, "bad_name")
            return "bad_name"
        dest = os.path.join(self.out_root, rel)
        if os.path.isfile(dest):
            self.mark(row, "exists")
            return "exists"
        page_ts = capture_ts(wb)

        body, source, note = None, "", ""
        live_body, live_url, live_lm = self.fetch_live(folder, pid, fn)
        if live_body is not None:
            newer = False
            if self.era_check and not IMMUTABLE_RE.match(fn) and live_lm is not None:
                page_dt = ts_to_dt(page_ts) if page_ts else None
                newer = page_dt is not None and live_lm > page_dt
            if not newer:
                body, source = live_body, live_url
                note = f"last-modified {live_lm:%Y-%m-%d}" if live_lm else ""
        if body is None and self.use_archive:
            body, source = self.from_archive(folder, pid, fn, wb, page_ts)
        if body is None and live_body is not None:
            # newer than the page, but nothing from the page's era survives anywhere
            body, source = live_body, live_url
            note = f"live copy newer than page (last-modified {live_lm:%Y-%m-%d})"
        if body is None and not self.use_archive:
            # --no-archive: leave it pending so a normal run still asks the archive
            self.mark(row, "pending", note="not on the live Steam CDN")
            return "not_live"
        if body is None:
            self.mark(row, "not_archived", note=strip_wayback(wb))
            return "not_archived"
        os.makedirs(os.path.dirname(dest), exist_ok=True)
        if os.path.exists(dest):            # appeared meanwhile: never overwrite
            self.mark(row, "exists")
            return "exists"
        atomic_write(dest, body)
        self.mark(row, "done", source, note)
        return "done_live" if source == live_url and live_url else "done_archive"


def write_not_archived(db):
    rows = db.execute("SELECT folder, id, file, note FROM rows WHERE status='not_archived' "
                      "ORDER BY folder, CAST(id AS INTEGER), file").fetchall()
    tmp = NOT_ARCHIVED_TXT + ".part"
    with open(tmp, "w", encoding="utf-8", newline="\n") as f:
        f.write("folder\tid\tfile\toriginal_url\n")
        for r in rows:
            f.write("\t".join(x or "" for x in r) + "\n")
    os.replace(tmp, NOT_ARCHIVED_TXT)
    return len(rows)


def print_status(db):
    for st, n in db.execute("SELECT status, COUNT(*) FROM rows GROUP BY status ORDER BY 2 DESC"):
        log(f"  {st:14s} {n}")
    live, arch = db.execute("SELECT SUM(source NOT LIKE '%web.archive.org%' AND source LIKE 'https://%'), "
                            "SUM(source LIKE '%web.archive.org%' OR source LIKE 'http://%') "
                            "FROM rows WHERE status='done'").fetchone()
    log(f"  done from the Steam CDN: {live or 0}, from archive.org: {arch or 0}")
    for folder, n in db.execute("SELECT folder, COUNT(*) FROM rows WHERE status='pending' GROUP BY folder"):
        log(f"  pending in {folder}: {n}")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--list", default=DEFAULT_LIST, help="missing_images.txt from the parser")
    ap.add_argument("--out", default=DEFAULT_OUT, help="images root (<cms>/images/gfx)")
    ap.add_argument("--state", default=STATE_DB)
    ap.add_argument("--workers", type=int, default=6, help="parallel downloads")
    ap.add_argument("--interval", type=float, default=1.5, help="min seconds between archive.org requests")
    ap.add_argument("--live-interval", type=float, default=0.05, help="min seconds between Steam CDN requests")
    ap.add_argument("--no-live", action="store_true", help="skip the Steam CDN, archive.org only")
    ap.add_argument("--no-archive", action="store_true", help="Steam CDN only, never archive.org")
    ap.add_argument("--era-check", action="store_true",
                    help="prefer the archive's copy when the live header/capsule/background is newer than the page")
    ap.add_argument("--folders", nargs="*", help="only these folders (apps, subs, ...)")
    ap.add_argument("--ids", nargs="*", help="only these ids")
    ap.add_argument("--reset-live-stats", action="store_true",
                    help="forget which live domains/layouts were dropped as never having anything")
    ap.add_argument("--retry-failed", action="store_true", help="try rows found nowhere again")
    ap.add_argument("--limit", type=int, default=0, help="stop after this many rows (testing)")
    ap.add_argument("--status", action="store_true", help="print progress and exit")
    args = ap.parse_args()

    db = open_state(args.state)
    if args.status:
        print_status(db)
        return 0
    if not os.path.isfile(args.list):
        log(f"List not found: {args.list}  (run parse_wayback_store_pages.py first)")
        return 1
    added, total = load_list(db, args.list, args.out)
    log(f"{total} rows in {os.path.basename(args.list)}, {added} new to the state db")
    if args.reset_live_stats:
        db.execute("DELETE FROM live_stats")
    if args.retry_failed:
        n = db.execute("UPDATE rows SET status='pending' WHERE status='not_archived'").rowcount
        log(f"{n} rows found nowhere last time queued again")

    where, params = ["status='pending'"], []
    if args.folders:
        where.append("folder IN (%s)" % ",".join("?" * len(args.folders)))
        params += args.folders
    if args.ids:
        where.append("id IN (%s)" % ",".join("?" * len(args.ids)))
        params += args.ids
    todo = db.execute("SELECT folder, id, file, wayback_url FROM rows WHERE " + " AND ".join(where) +
                      " ORDER BY folder, CAST(id AS INTEGER), file", params).fetchall()
    if args.limit:
        todo = todo[:args.limit]
    log(f"{len(todo)} images to look for -> {args.out}")
    if not todo:
        print_status(db)
        return 0

    live_hosts = []
    if not args.no_live:
        log("Probing Steam domains ...")
        live_hosts = probe_live_hosts()
        if live_hosts:
            log("  live store CDN: " + ", ".join(b for b, ok in live_hosts if ok))
            log("  also answering (asked for anything the CDN lacks): " + (", ".join(b for b, ok in live_hosts if not ok) or "none"))
        else:
            log("  no Steam domain answered - archive.org only this run")
    if args.no_archive and not live_hosts:
        log("Nothing to download from (--no-archive and no live Steam domain).")
        return 1

    stop_event = threading.Event()

    def on_sigint(signum, frame):
        if stop_event.is_set():
            raise KeyboardInterrupt
        log("Stopping after in-flight requests finish... (Ctrl+C again to force)")
        stop_event.set()
    signal.signal(signal.SIGINT, on_sigint)

    g = Grabber(db, args.out, RateLimiter(args.interval), RateLimiter(args.live_interval, max_interval=2.0),
                stop_event, live_hosts, use_archive=not args.no_archive, era_check=args.era_check)
    counts = {}
    done_n = 0
    it = iter(todo)
    try:
        with ThreadPoolExecutor(max_workers=max(1, args.workers)) as pool:
            running = set()
            while True:
                while not stop_event.is_set() and len(running) < args.workers * 2:
                    row = next(it, None)
                    if row is None:
                        break
                    running.add(pool.submit(g.process, row))
                if not running:
                    break
                finished, running = wait(running, timeout=1.0, return_when=FIRST_COMPLETED)
                for fut in finished:
                    try:
                        res = fut.result()
                    except KeyboardInterrupt:
                        res = "stopped"
                    except TransientError as e:
                        res = "transient"
                        log(f"  {e}")
                    counts[res] = counts.get(res, 0) + 1
                    done_n += 1
                    if done_n % 100 == 0:
                        log(f"  {done_n}/{len(todo)}  " + "  ".join(f"{k}={v}" for k, v in sorted(counts.items())))
    finally:
        n = write_not_archived(db)
        log("Run: " + ("  ".join(f"{k}={v}" for k, v in sorted(counts.items())) or "nothing to do"))
        log(f"Found nowhere: {n}  (listed in {NOT_ARCHIVED_TXT})")
        print_status(db)
    return 0


if __name__ == "__main__":
    sys.exit(main())
