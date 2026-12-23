#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Second-chance grabber for the app / sub ids that wayback_store_grabber.py
could not get a usable pre-2014 store page for (its missing_ids.txt).

For every id in the list it:
  1. Asks the Wayback CDX index for EVERY capture of that exact store page,
     over all time (not just up to 2013), with any HTTP status:
        store.steampowered.com/<app|sub>/<id>            (+ trailing slash)
        store.steampowered.com/<app|sub>/<id>/?snr=...   (store link tracking)
        store.steampowered.com/<app|sub>/<id>/?l=...     (language variants)
        store.steampowered.com/<app|sub>/<id>/?cc=...    (country variants)
     Captures of the legacy 2006-2008 pages that the main grabber indexed
     but never tried are added from its state database as well.
  2. Downloads the best capture, in this order of preference:
        a. pre-2014 English, newest first        (same as the main grabber)
        b. pre-2014 non-English, newest first
        c. 2014+ English, OLDEST first           (closest to the 2013 era)
        d. 2014+ non-English, oldest first
     Post-2014 pages are only used when no capture before 2014 gave a usable
     page. Captures that the main grabber already rejected (and any capture
     with identical content, i.e. the same digest) are skipped.
  3. Exports URL lists + a manifest, and a still_missing.txt that says why
     each remaining id failed (no captures / only redirects / rejected pages).

Resume: every id's index lookup and every download attempt is committed to
SQLite immediately. Stop it any time (Ctrl+C) and run the same command again:
it continues with the next id in the list and never re-requests a capture
that was already tried.

Safety: only writes inside --out-dir (default: wayback_store_missing next to
this script), which must be new or one this script created earlier. The main
grabber's folder and database are opened read-only. No .sql files are written.

Usage
-----
    python wayback_missing_grabber.py                # index + download + export (resumes)
    python wayback_missing_grabber.py --status
    python wayback_missing_grabber.py --phase export
    python wayback_missing_grabber.py --pre2014-only # never fall back to 2014+ pages
    python wayback_missing_grabber.py --retry-failed

Stdlib only. Imports the shared helpers from wayback_store_grabber.py.
"""

import argparse
import os
import re
import signal
import sqlite3
import sys
import threading
from concurrent.futures import ThreadPoolExecutor, FIRST_COMPLETED, wait
from urllib.parse import urlencode

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
if SCRIPT_DIR not in sys.path:          # also works under "python -I"
    sys.path.insert(0, SCRIPT_DIR)

from wayback_store_grabber import (     # noqa: E402  (shared, tested helpers)
    CDX_ENDPOINT, NON_HTML_MIME, WAYBACK_FMT, RateLimiter, TransientError,
    atomic_write, classify, get_with_retry, is_legacy, log, now_str, page_title,
    parse_cdx_line, validate, is_fallback_verdict, language_verdict,
)

STATE_DB_NAME = "missing_state.sqlite3"
MAIN_DIR = os.path.join(SCRIPT_DIR, "wayback_store_pre2014")
CUTOFF = "20131231235959"   # last timestamp that counts as "pre-2014"

# CDX lookups per id. "" = exact match (covers /x/<id> and /x/<id>/).
# "?snr" etc. are prefix matches on the canonical key ".../x/<id>?snr...";
# a bare "?" or "/" prefix would be stripped by the index and match <id>0.., <id>1.. too.
QUERY_VARIANTS = ["", "?snr", "?l", "?cc"]

SCHEMA = """
CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT);
CREATE TABLE IF NOT EXISTS ids (
    seq INTEGER, kind TEXT, id INTEGER, main_status TEXT,
    cdx_done INTEGER DEFAULT 0, status TEXT DEFAULT 'pending',
    ts TEXT, original TEXT, wayback_url TEXT, file TEXT, era TEXT, lang_ok INTEGER,
    title TEXT, note TEXT, updated_at TEXT,
    PRIMARY KEY (kind, id));
CREATE TABLE IF NOT EXISTS captures (
    kind TEXT, id INTEGER, ts TEXT, original TEXT, statuscode TEXT, mime TEXT,
    digest TEXT, length TEXT, lang_ok INTEGER, source TEXT,
    PRIMARY KEY (kind, id, ts, original));
CREATE TABLE IF NOT EXISTS attempts (
    kind TEXT, id INTEGER, ts TEXT, original TEXT, digest TEXT, result TEXT, at TEXT,
    PRIMARY KEY (kind, id, ts, original));
"""


# ---------------------------------------------------------------------------
# setup
# ---------------------------------------------------------------------------
def prepare_out_dir(out_dir: str) -> str:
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


def open_db(path: str) -> sqlite3.Connection:
    db = sqlite3.connect(path, timeout=60)
    db.execute("PRAGMA journal_mode=WAL")
    db.execute("PRAGMA synchronous=NORMAL")
    db.executescript(SCHEMA)
    db.commit()
    return db


def open_main_db(path: str):
    """Main grabber's state DB, read-only (it may still be running)."""
    if not path or not os.path.isfile(path):
        return None
    uri = "file:" + path.replace("\\", "/") + "?mode=ro"
    try:
        db = sqlite3.connect(uri, uri=True, timeout=60)
        db.execute("SELECT 1 FROM attempts LIMIT 1")
        return db
    except sqlite3.Error as e:
        log(f"Main state DB not usable ({e}); continuing without it")
        return None


def load_missing_list(db, path: str) -> None:
    if not os.path.isfile(path):
        raise SystemExit(f"Missing-id list not found: {path}")
    rows, seq0 = [], db.execute("SELECT COALESCE(MAX(seq),0) FROM ids").fetchone()[0]
    with open(path, encoding="utf-8", errors="replace") as f:
        for line in f:
            parts = line.strip().split()
            if len(parts) < 2 or parts[0] not in ("app", "sub") or not parts[1].isdigit():
                continue
            rows.append((parts[0], int(parts[1]), parts[2] if len(parts) > 2 else ""))
    added = 0
    for kind, pid, main_status in rows:
        cur = db.execute("INSERT OR IGNORE INTO ids(seq,kind,id,main_status,updated_at) VALUES (?,?,?,?,?)",
                         (seq0 + added + 1, kind, pid, main_status, now_str()))
        added += cur.rowcount
    db.commit()
    total = db.execute("SELECT COUNT(*) FROM ids").fetchone()[0]
    log(f"Missing list: {len(rows)} ids read, {added} new, {total} tracked")


# ---------------------------------------------------------------------------
# Phase 1: per-id CDX lookups (all years, all statuses)
# ---------------------------------------------------------------------------
def cdx_rows_for(kind, pid, limiter, stop_event):
    """Return list of (ts, original, statuscode, mime, digest, length) for one id."""
    out = []
    base = f"store.steampowered.com/{kind}/{pid}"
    for variant in QUERY_VARIANTS:
        params = {"url": base + variant, "matchType": "exact" if variant == "" else "prefix",
                  "fl": "timestamp,original,statuscode,mimetype,digest,length",
                  "limit": "25000", "showResumeKey": "true"}
        resume_key = None
        while True:
            if stop_event.is_set():
                raise KeyboardInterrupt
            q = dict(params)
            if resume_key:
                q["resumeKey"] = resume_key
            url = CDX_ENDPOINT + "?" + urlencode(q)
            status, _, body = get_with_retry(url, limiter, stop_event, f"cdx {kind} {pid}{variant}",
                                             max_transient=8, timeout=300.0)
            text = body.decode("latin-1", "replace")
            if status != 200 or text.lstrip().startswith("<"):
                raise TransientError(f"CDX HTTP {status} / non-CDX response")
            lines = text.rstrip("\n").split("\n")
            resume_key = None
            if len(lines) >= 2 and lines[-2].strip() == "" and " " not in lines[-1].strip():
                resume_key = lines[-1].strip()
                lines = lines[:-2]
            for line in lines:
                parts = line.strip().split(" ")
                if len(parts) < 6 or not parts[0].isdigit():
                    continue
                ts, statuscode, mime, digest, length = parts[0], parts[-4], parts[-3], parts[-2], parts[-1]
                original = " ".join(parts[1:-4])
                out.append((ts, original, statuscode, mime, digest, length))
            if not resume_key:
                break
    return out


def run_cdx(db, args, limiter, stop_event):
    todo = [r for r in db.execute("SELECT kind, id FROM ids WHERE cdx_done=0 AND status='pending' ORDER BY seq")
            if r[0] in args.kinds]
    if not todo:
        log("CDX: every id already looked up")
        return
    log(f"CDX: looking up {len(todo)} ids (all years)")
    with ThreadPoolExecutor(max_workers=args.workers) as pool:
        it, pending, exhausted = iter(todo), set(), False
        while True:
            while not exhausted and len(pending) < args.workers * 2 and not stop_event.is_set():
                try:
                    kind, pid = next(it)
                except StopIteration:
                    exhausted = True
                    break
                fut = pool.submit(cdx_rows_for, kind, pid, limiter, stop_event)
                fut.meta = (kind, pid)
                pending.add(fut)
            if not pending:
                break
            finished, pending = wait(pending, timeout=1.0, return_when=FIRST_COMPLETED)
            for fut in finished:
                kind, pid = fut.meta
                try:
                    rows = fut.result()
                except KeyboardInterrupt:
                    continue
                except TransientError as e:
                    log(f"  CDX {kind} {pid}: {e} (will retry next run)")
                    continue
                except Exception as e:
                    log(f"  CDX {kind} {pid}: ERROR {e!r}")
                    continue
                batch = []
                for ts, original, sc, mime, digest, length in rows:
                    c = classify(original)
                    if not c or c[0] != kind or int(c[1]) != pid:
                        continue
                    batch.append((kind, pid, ts, original, sc, mime, digest, length, 1 if c[2] else 0, "cdx"))
                db.executemany("INSERT OR IGNORE INTO captures VALUES (?,?,?,?,?,?,?,?,?,?)", batch)
                db.execute("UPDATE ids SET cdx_done=1, updated_at=? WHERE kind=? AND id=?", (now_str(), kind, pid))
                db.commit()
                ok = [b for b in batch if b[4] == "200"]
                pre = sum(1 for b in ok if b[2] <= CUTOFF)
                log(f"  CDX {kind} {pid}: {len(batch)} captures, {len(ok)} with HTTP 200 "
                    f"({pre} pre-2014, {len(ok) - pre} 2014+)")
            if stop_event.is_set() and not pending:
                break


def import_main_candidates(db, main_db):
    """Add the main grabber's still-untried captures (legacy 2006-2008 pages etc.)."""
    if main_db is None:
        return
    n = 0
    for kind, pid in db.execute("SELECT kind, id FROM ids").fetchall():
        rows = main_db.execute(
            "SELECT c.ts, c.original, c.digest, c.lang_ok FROM candidates c WHERE c.kind=? AND c.id=? "
            "AND NOT EXISTS (SELECT 1 FROM attempts a WHERE a.kind=c.kind AND a.id=c.id "
            "AND a.ts=c.ts AND a.original=c.original)", (kind, pid)).fetchall()
        cur = db.executemany("INSERT OR IGNORE INTO captures VALUES (?,?,?,?,'200','text/html',?,'',?,'main')",
                             [(kind, pid, ts, o, d, lk) for ts, o, d, lk in rows])
        n += cur.rowcount
    db.commit()
    if n:
        log(f"Added {n} untried captures from the main grabber's index")


def main_rejections(main_db, kind, pid):
    """(set of (ts, original) already tried, set of digests whose content was rejected)."""
    if main_db is None:
        return set(), set()
    tried, bad = set(), set()
    for ts, original, result, digest in main_db.execute(
            "SELECT a.ts, a.original, a.result, c.digest FROM attempts a LEFT JOIN candidates c "
            "ON c.kind=a.kind AND c.id=a.id AND c.ts=a.ts AND c.original=a.original "
            "WHERE a.kind=? AND a.id=?", (kind, pid)):
        tried.add((ts, original))
        if digest and not str(result).startswith("http_"):
            bad.add(digest)
    return tried, bad


# ---------------------------------------------------------------------------
# Phase 2: downloads
# ---------------------------------------------------------------------------
def build_tiers(db, main_db, kind, pid, args, skip_non_english=False):
    """Ordered lists of (label, [(ts, original, digest, lang_ok), ...])."""
    tried, bad = main_rejections(main_db, kind, pid)
    for ts, original, digest, result in db.execute(
            "SELECT ts, original, digest, result FROM attempts WHERE kind=? AND id=?", (kind, pid)):
        tried.add((ts, original))
        if digest and not str(result).startswith("http_"):
            bad.add(digest)
    caps = db.execute("SELECT ts, original, mime, digest, lang_ok FROM captures "
                      "WHERE kind=? AND id=? AND statuscode='200'", (kind, pid)).fetchall()
    caps = [c for c in caps if not NON_HTML_MIME.match(c[2] or "") and (c[0], c[1]) not in tried]

    def tier(pre, english, newest_first):
        sel = [c for c in caps if (c[0] <= CUTOFF) == pre and bool(c[4]) == english]
        sel.sort(key=lambda c: c[0], reverse=newest_first)
        out, seen = [], set(bad)
        for ts, original, _mime, digest, lang_ok in sel:
            if digest in seen:
                continue
            seen.add(digest)
            out.append((ts, original, digest, lang_ok))
            if len(out) >= args.max_tries_per_tier:
                break
        return out

    tiers = [("pre-2014 English", tier(True, True, True)),
             ("pre-2014 non-English", tier(True, False, True))]
    if not args.pre2014_only:
        newest = args.post2014_order == "newest"
        tiers += [("2014+ English", tier(False, True, newest)),
                  ("2014+ non-English", tier(False, False, newest))]
    if skip_non_english:   # id already has a non-English page; only an English one can improve it
        tiers = [t for t in tiers if "non-English" not in t[0]]
    return tiers


def process_id(kind, pid, tiers, out_dir, limiter, stop_event, have_agegate, have_fallback=False):
    """Non-English / mobile pages are kept as a fallback while the search goes on for English."""
    attempts, agegate, fallback = [], None, None
    for label, cands in tiers:
        for ts, original, digest, lang_ok in cands:
            if stop_event.is_set():
                return {"status": "interrupted", "attempts": attempts, "agegate": agegate, "fallback": fallback}
            wb = WAYBACK_FMT.format(ts=ts, url=original)
            try:
                status, final, body = get_with_retry(wb, limiter, stop_event, f"{kind} {pid}@{ts}")
            except TransientError as e:
                log(f"  {kind} {pid}: {e}")
                return {"status": "interrupted", "attempts": attempts, "agegate": agegate, "fallback": fallback}
            if status != 200:
                attempts.append((ts, original, digest, f"http_{status}"))
                continue
            verdict = validate(kind, str(pid), body)
            m = re.search(r'/web/(\d{14})', final or "")
            real_ts = m.group(1) if m else ts
            era = "pre2014" if real_ts <= CUTOFF else "post2014"
            if verdict == "ok":
                folder = "apps" if kind == "app" else "subs"
                path = os.path.join(out_dir, folder, f"{pid}.html")
                atomic_write(path, body)
                attempts.append((ts, original, digest, "ok"))
                return {"status": "done", "ts": real_ts, "original": original, "lang_ok": lang_ok,
                        "era": era, "tier": label, "wayback": WAYBACK_FMT.format(ts=real_ts, url=original),
                        "file": os.path.relpath(path, out_dir), "attempts": attempts,
                        "title": page_title(body.decode("latin-1", "replace"))[:200]}
            attempts.append((ts, original, digest, verdict))
            if is_fallback_verdict(verdict) and fallback is None and not have_fallback:
                folder = "apps" if kind == "app" else "subs"
                path = os.path.join(out_dir, folder, f"{pid}.html")
                atomic_write(path, body)
                fallback = {"ts": real_ts, "original": original, "lang_ok": lang_ok, "era": era,
                            "wayback": WAYBACK_FMT.format(ts=real_ts, url=original),
                            "file": os.path.relpath(path, out_dir), "verdict": verdict,
                            "title": page_title(body.decode("utf-8", "replace"))[:200]}
            if verdict == "agegate" and agegate is None and not have_agegate:
                folder = "apps_agegate" if kind == "app" else "subs_agegate"
                path = os.path.join(out_dir, folder, f"{pid}.html")
                atomic_write(path, body)
                agegate = {"ts": real_ts, "original": original, "lang_ok": lang_ok, "era": era,
                           "wayback": WAYBACK_FMT.format(ts=real_ts, url=original),
                           "file": os.path.relpath(path, out_dir)}
    return {"status": "exhausted", "attempts": attempts, "agegate": agegate, "fallback": fallback}


def failure_note(db, kind, pid):
    """Human-readable reason an id is still missing."""
    sc = dict(db.execute("SELECT statuscode, COUNT(*) FROM captures WHERE kind=? AND id=? AND source='cdx' "
                         "GROUP BY statuscode", (kind, pid)).fetchall())
    reasons = sorted({r.split(":")[0] for (r,) in db.execute(
        "SELECT result FROM attempts WHERE kind=? AND id=?", (kind, pid))})
    if not sc and not reasons:
        return "never archived (no captures of the store page)"
    parts = []
    if sc:
        parts.append("captures by HTTP status: " + ", ".join(f"{k}x{v}" for k, v in sorted(sc.items())))
    if reasons:
        parts.append("rejected: " + ",".join(reasons))
    elif "200" not in sc:
        parts.append("no HTTP 200 capture (removed page redirects)")
    return "; ".join(parts)


def run_download(db, main_db, args, limiter, stop_event):
    statuses = ("pending", "agegate", "fallback")
    todo = [r for r in db.execute("SELECT kind, id, status FROM ids WHERE cdx_done=1 AND status IN (?,?,?) "
                                  "ORDER BY seq", statuses) if r[0] in args.kinds]
    if not todo:
        log("Download: nothing left to try")
        return
    log(f"Download: {len(todo)} ids to try")
    done_n = 0
    with ThreadPoolExecutor(max_workers=args.workers) as pool:
        it, pending, exhausted = iter(todo), set(), False
        while True:
            while not exhausted and len(pending) < args.workers * 2 and not stop_event.is_set():
                try:
                    kind, pid, st = next(it)
                except StopIteration:
                    exhausted = True
                    break
                tiers = build_tiers(db, main_db, kind, pid, args, skip_non_english=(st == "fallback"))
                fut = pool.submit(process_id, kind, pid, tiers, args.out_dir, limiter, stop_event,
                                  st == "agegate", st == "fallback")
                fut.meta = (kind, pid, sum(len(c) for _, c in tiers))
                pending.add(fut)
            if not pending:
                break
            finished, pending = wait(pending, timeout=1.0, return_when=FIRST_COMPLETED)
            for fut in finished:
                kind, pid, n_cands = fut.meta
                try:
                    res = fut.result()
                except KeyboardInterrupt:
                    continue
                except Exception as e:
                    log(f"  {kind} {pid}: ERROR {e!r}")
                    continue
                stamp = now_str()
                db.executemany("INSERT OR REPLACE INTO attempts VALUES (?,?,?,?,?,?,?)",
                               [(kind, pid, ts, o, d, r, stamp) for ts, o, d, r in res["attempts"]])
                if res["status"] == "done":
                    db.execute("UPDATE ids SET status='done', ts=?, original=?, wayback_url=?, file=?, era=?, "
                               "lang_ok=?, title=?, note=?, updated_at=? WHERE kind=? AND id=?",
                               (res["ts"], res["original"], res["wayback"], res["file"], res["era"],
                                int(res["lang_ok"]), res["title"], res["tier"], stamp, kind, pid))
                    done_n += 1
                    log(f"  OK   {kind} {pid} @ {res['ts']} [{res['tier']}]  {res['title'][:60]}")
                else:
                    fb = res.get("fallback")
                    if fb:
                        db.execute("UPDATE ids SET status='fallback', ts=?, original=?, wayback_url=?, file=?, era=?, "
                                   "lang_ok=?, title=?, note=?, updated_at=? WHERE kind=? AND id=?",
                                   (fb["ts"], fb["original"], fb["wayback"], fb["file"], fb["era"], int(fb["lang_ok"]),
                                    fb["title"], fb["verdict"] + " (English copy still wanted)", stamp, kind, pid))
                        log(f"  keep {kind} {pid} @ {fb['ts']} as fallback ({fb['verdict']}), still looking for English")
                    cur_st = db.execute("SELECT status FROM ids WHERE kind=? AND id=?", (kind, pid)).fetchone()
                    ag = res.get("agegate") if not (cur_st and cur_st[0] == "fallback") else None
                    if ag:
                        db.execute("UPDATE ids SET status='agegate', ts=?, original=?, wayback_url=?, file=?, "
                                   "era=?, lang_ok=?, note='age gate only', updated_at=? WHERE kind=? AND id=?",
                                   (ag["ts"], ag["original"], ag["wayback"], ag["file"], ag["era"],
                                    int(ag["lang_ok"]), stamp, kind, pid))
                    if res["status"] == "exhausted":
                        # Tiers are capped per run: only give up when nothing untried is left.
                        now_st = db.execute("SELECT status FROM ids WHERE kind=? AND id=?", (kind, pid)).fetchone()
                        left = sum(len(c) for _, c in build_tiers(
                            db, main_db, kind, pid, args, skip_non_english=bool(now_st and now_st[0] == "fallback")))
                        if left == 0:
                            note = failure_note(db, kind, pid)
                            cur = db.execute("SELECT status FROM ids WHERE kind=? AND id=?", (kind, pid)).fetchone()
                            if cur and cur[0] == "fallback":
                                db.execute("UPDATE ids SET note=?, updated_at=? WHERE kind=? AND id=?",
                                           ("no English desktop capture; kept non-English/mobile page; " + note,
                                            stamp, kind, pid))
                            elif cur and cur[0] == "agegate":
                                db.execute("UPDATE ids SET note=?, updated_at=? WHERE kind=? AND id=?",
                                           ("age gate only; " + note, stamp, kind, pid))
                            else:
                                db.execute("UPDATE ids SET status='failed', note=?, updated_at=? "
                                           "WHERE kind=? AND id=?", (note, stamp, kind, pid))
                            log(f"  miss {kind} {pid}: {note}")
                        else:
                            log(f"  miss {kind} {pid}: {n_cands} tried, {left} more captures next round")
                db.commit()
            if stop_event.is_set() and not pending:
                break
    log(f"Download: {done_n} ids completed this round")


# ---------------------------------------------------------------------------
# Phase 3: export
# ---------------------------------------------------------------------------
def recheck_language(db, out_dir):
    """One-time: pages saved as 'done' that are localized / mobile become 'fallback'."""
    if db.execute("SELECT 1 FROM meta WHERE k='lang_recheck_done'").fetchone():
        return
    n = 0
    for kind, pid, rel in db.execute("SELECT kind, id, file FROM ids WHERE status='done' AND file IS NOT NULL").fetchall():
        try:
            with open(os.path.join(out_dir, rel), "rb") as f:
                lv = language_verdict(f.read())
        except OSError:
            continue
        if lv:
            db.execute("UPDATE ids SET status='fallback', note=?, updated_at=? WHERE kind=? AND id=?",
                       (lv + " (English copy still wanted)", now_str(), kind, pid))
            n += 1
    db.execute("INSERT OR REPLACE INTO meta VALUES ('lang_recheck_done', ?)", (now_str(),))
    db.commit()
    if n:
        log(f"Language check: {n} saved pages are non-English/mobile; looking for English copies")


def run_export(db, out_dir):
    for kind, fname in (("app", "wayback_appids_missing.txt"), ("sub", "wayback_subids_missing.txt")):
        rows = db.execute("SELECT wayback_url FROM ids WHERE kind=? AND status IN ('done','fallback') ORDER BY id",
                          (kind,)).fetchall()
        with open(os.path.join(out_dir, fname), "w", encoding="latin-1", errors="replace") as f:
            for (u,) in rows:
                f.write(u + "\n")
        log(f"Export: {len(rows)} {kind} URLs -> {fname}")
    with open(os.path.join(out_dir, "manifest.tsv"), "w", encoding="utf-8", errors="replace") as f:
        f.write("kind\tid\tstatus\tcapture_ts\tera\tlegacy_page\tenglish\tfile\twayback_url\ttitle\tnote\n")
        for kind, pid, st, ts, era, original, lk, fl, wb, title, note in db.execute(
                "SELECT kind,id,status,ts,era,original,lang_ok,file,wayback_url,title,note FROM ids "
                "ORDER BY kind,id"):
            legacy = "" if not original else str(int(is_legacy(original)))
            vals = (kind, pid, st, ts, era, legacy, lk, fl, wb, title, note)
            f.write("\t".join("" if v is None else str(v).replace("\t", " ") for v in vals) + "\n")
    with open(os.path.join(out_dir, "still_missing.txt"), "w", encoding="utf-8") as f:
        for kind, pid, st, note in db.execute("SELECT kind,id,status,note FROM ids WHERE status!='done' "
                                              "ORDER BY kind,id"):
            f.write(f"{kind}\t{pid}\t{st}\t{note or ''}\n")
    log("Export: manifest.tsv, still_missing.txt written")


def print_status(db):
    total = db.execute("SELECT COUNT(*) FROM ids").fetchone()[0]
    looked = db.execute("SELECT COUNT(*) FROM ids WHERE cdx_done=1").fetchone()[0]
    print(f"Ids tracked: {total}   index looked up: {looked}")
    print(f"Captures indexed: {db.execute('SELECT COUNT(*) FROM captures').fetchone()[0]}")
    for kind, status, n in db.execute("SELECT kind,status,COUNT(*) FROM ids GROUP BY 1,2 ORDER BY 1,2"):
        print(f"{kind:4s} {status:8s} {n}")
    for kind, era, yr, n in db.execute("SELECT kind, era, substr(ts,1,4), COUNT(*) FROM ids WHERE status='done' "
                                       "GROUP BY 1,2,3 ORDER BY 1,3 DESC"):
        print(f"  {kind} pages from {yr} ({era}): {n}")


# ---------------------------------------------------------------------------
def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--missing", default=os.path.join(MAIN_DIR, "missing_ids.txt"),
                    help="missing_ids.txt from wayback_store_grabber.py (kind<TAB>id[<TAB>status])")
    ap.add_argument("--main-db", default=os.path.join(MAIN_DIR, "grabber_state.sqlite3"),
                    help="Main grabber state DB (read-only) to skip captures it already rejected")
    ap.add_argument("--out-dir", default=os.path.join(SCRIPT_DIR, "wayback_store_missing"),
                    help="New output folder (created). Holds HTML, state DB and exports.")
    ap.add_argument("--phase", choices=("all", "cdx", "download", "export"), default="all")
    ap.add_argument("--kinds", nargs="+", choices=("app", "sub"), default=["app", "sub"])
    ap.add_argument("--workers", type=int, default=3)
    ap.add_argument("--delay", type=float, default=1.5,
                    help="Minimum seconds between request starts (auto-raised when the archive throttles)")
    ap.add_argument("--max-tries-per-tier", type=int, default=10,
                    help="Distinct captures (by content digest) tried per id per tier per round")
    ap.add_argument("--pre2014-only", action="store_true", help="Never fall back to 2014+ captures")
    ap.add_argument("--post2014-order", choices=("oldest", "newest"), default="oldest",
                    help="Order for 2014+ captures (default oldest = closest to the 2013 store)")
    ap.add_argument("--retry-failed", action="store_true",
                    help="Look failed ids up again (fresh index lookup; tried captures stay skipped)")
    ap.add_argument("--status", action="store_true", help="Print progress and exit")
    args = ap.parse_args()
    args.out_dir = os.path.abspath(args.out_dir)

    db_path = prepare_out_dir(args.out_dir)
    db = open_db(db_path)
    if args.status:
        print_status(db)
        return 0
    load_missing_list(db, os.path.abspath(args.missing))
    if args.retry_failed:
        n = db.execute("UPDATE ids SET status='pending', cdx_done=0 WHERE status='failed'").rowcount
        db.commit()
        log(f"{n} failed ids set back to pending")
    main_db = open_main_db(os.path.abspath(args.main_db))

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
            import_main_candidates(db, main_db)
        if args.phase in ("all", "download") and not stop_event.is_set():
            recheck_language(db, args.out_dir)
            # keep going round by round while ids still have untried captures
            while not stop_event.is_set():
                before = db.execute("SELECT COUNT(*) FROM attempts").fetchone()[0]
                run_download(db, main_db, args, limiter, stop_event)
                after = db.execute("SELECT COUNT(*) FROM attempts").fetchone()[0]
                if after == before:
                    break
        if args.phase in ("all", "download", "export"):
            run_export(db, args.out_dir)
    except KeyboardInterrupt:
        pass
    except Exception:
        import traceback
        traceback.print_exc()
        log("Unexpected error - progress up to the last finished id is saved; "
            "run the same command again to resume.")
    finally:
        db.commit()
        if stop_event.is_set():
            log("Stopped. Run the same command again to resume.")
        print_status(db)
        db.close()
        if main_db is not None:
            main_db.close()
    return 0


if __name__ == "__main__":
    sys.exit(main())
