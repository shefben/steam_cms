#!/usr/bin/env python3
"""
Steam Wayback Image Grabber v1.3.0

Discovers historical Steam image captures through the Internet Archive CDX API,
then downloads unique image versions while preserving a normalized URL path tree.

Key properties:
  * Uses matchType=prefix + resume keys for resumable CDX discovery.
  * Never overwrites an existing file.
  * Deduplicates identical versions by CDX digest / local SHA-1.
  * Different content for the same logical path is timestamp-suffixed.
  * Ignores archived 404s and redirects whose destination filename changes.
  * Persists discovery, processing, download hashes, failures, and CDX state.
  * --retry-all-failures retries every unique logged failure through the same
  * --retry-cdx-failures retries unresolved CDX checkpoints, resumes discovery,
    then sends newly available captures through the normal download stage.
    duplicate/hash/collision/non-overwrite pipeline as normal downloads.
  * Global rolling-window throttle defaults to 7 Wayback requests / 10 seconds.

Default output mapping example:
  http://storefront.steampowered.com/v2/gfx/subs/100/image1.jpg
    -> gfx/subs/100/image1.jpg

If another unique version collides with that path:
    -> gfx/subs/100/image1-2007-03-19_14-23-51.jpg
"""

from __future__ import annotations

import argparse
import base64
import hashlib
import json
import os
import re
import sys
import tempfile
import threading
import time
from collections import deque
from dataclasses import dataclass
from datetime import datetime, timezone
from pathlib import Path, PurePosixPath
from typing import Dict, Iterable, Iterator, List, Optional, Sequence, Set, Tuple
from urllib.parse import unquote, urljoin, urlparse

try:
    import requests
    from requests import Response, Session
except ImportError:
    print("ERROR: This script requires 'requests'. Install it with: python -m pip install requests", file=sys.stderr)
    raise SystemExit(2)


SCRIPT_VERSION = "1.3.0"
CDX_ENDPOINT = "https://web.archive.org/cdx/search/cdx"
WAYBACK_BASE = "https://web.archive.org"

# Preserve the exact historical host/path variants the user supplied.  Prefix
# mode does not require a trailing '*'.  The final two forms intentionally keep
# www and :80 because CDX canonicalization can overlap without being identical
# at the `original` field level.
DEFAULT_PREFIXES: Tuple[str, ...] = (
    "http://storefront.steampowered.com/v2/img/apps/",
    "http://storefront.steampowered.com/v2/gfx/subs/",
    "http://storefront.steampowered.com/v2/gfx/apps/",
    "http://storefront.steampowered.com/v2/screenshots/",
    "http://storefront.steampowered.com/v/gfx/subs/",
    "http://storefront.steampowered.com/v/gfx/apps/",
    "http://store.steampowered.com/v2/screenshots/",
    "http://store.steampowered.com/v2/img/apps/",
    "http://store.steampowered.com/v2/gfx/subs/",
    "http://steampowered.com/v/gfx/apps/",
    "http://www.steampowered.com/v/gfx/subs/",
    "http://steampowered.com:80/v/img/apps",
)

# IMPORTANT: urlkey must be included when using showResumeKey/resumeKey.
# Internet Archive CDX issue #121 documents skipped ranges when it is omitted.
CDX_FIELDS = ("urlkey", "timestamp", "original", "statuscode", "digest", "mimetype", "length")

IMAGE_EXTENSIONS: Set[str] = {
    ".jpg", ".jpeg", ".jpe", ".jfif", ".png", ".gif", ".bmp", ".webp",
    ".ico", ".svg", ".tif", ".tiff", ".tga", ".pcx", ".dds",
}

WINDOWS_RESERVED_NAMES = {
    "CON", "PRN", "AUX", "NUL",
    *(f"COM{i}" for i in range(1, 10)),
    *(f"LPT{i}" for i in range(1, 10)),
}

INVALID_WINDOWS_CHARS = re.compile(r'[<>:"\\|?*\x00-\x1f]')
WAYBACK_EMBED_RE = re.compile(r"^/web/\d{1,14}[a-zA-Z_]*?/(https?://.*)$", re.IGNORECASE)


# ---------------------------------------------------------------------------
# Small persistence helpers
# ---------------------------------------------------------------------------

def utc_now_iso() -> str:
    return datetime.now(timezone.utc).isoformat(timespec="seconds")


def ensure_parent(path: Path) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)


def append_jsonl(path: Path, obj: dict) -> None:
    ensure_parent(path)
    line = json.dumps(obj, ensure_ascii=False, sort_keys=True)
    with path.open("a", encoding="utf-8", newline="\n") as fh:
        fh.write(line + "\n")
        fh.flush()
        try:
            os.fsync(fh.fileno())
        except OSError:
            pass


def append_text_line(path: Path, text: str) -> None:
    ensure_parent(path)
    with path.open("a", encoding="utf-8", newline="\n") as fh:
        fh.write(text.rstrip("\r\n") + "\n")
        fh.flush()
        try:
            os.fsync(fh.fileno())
        except OSError:
            pass


def atomic_write_json(path: Path, obj: dict) -> None:
    ensure_parent(path)
    fd, tmp_name = tempfile.mkstemp(prefix=path.name + ".", suffix=".tmp", dir=str(path.parent))
    try:
        with os.fdopen(fd, "w", encoding="utf-8", newline="\n") as fh:
            json.dump(obj, fh, ensure_ascii=False, indent=2, sort_keys=True)
            fh.write("\n")
            fh.flush()
            os.fsync(fh.fileno())
        os.replace(tmp_name, path)
    finally:
        try:
            os.unlink(tmp_name)
        except FileNotFoundError:
            pass


def iter_jsonl(path: Path) -> Iterator[dict]:
    if not path.exists():
        return
    with path.open("r", encoding="utf-8", errors="replace") as fh:
        for lineno, line in enumerate(fh, 1):
            line = line.strip()
            if not line:
                continue
            try:
                item = json.loads(line)
                if isinstance(item, dict):
                    yield item
            except json.JSONDecodeError as exc:
                print(f"WARNING: ignoring malformed JSONL line {path}:{lineno}: {exc}", file=sys.stderr)


# ---------------------------------------------------------------------------
# Rate limiting and HTTP retry logic
# ---------------------------------------------------------------------------

class RollingWindowRateLimiter:
    """Thread-safe rolling-window limiter: at most N starts per window."""

    def __init__(self, max_requests: int, window_seconds: float):
        if max_requests <= 0:
            raise ValueError("max_requests must be > 0")
        if window_seconds <= 0:
            raise ValueError("window_seconds must be > 0")
        self.max_requests = max_requests
        self.window_seconds = window_seconds
        self._times: deque[float] = deque()
        self._lock = threading.Lock()

    def wait(self) -> None:
        while True:
            with self._lock:
                now = time.monotonic()
                cutoff = now - self.window_seconds
                while self._times and self._times[0] <= cutoff:
                    self._times.popleft()
                if len(self._times) < self.max_requests:
                    self._times.append(now)
                    return
                sleep_for = max(0.01, self.window_seconds - (now - self._times[0]) + 0.01)
            time.sleep(sleep_for)


@dataclass
class HttpResult:
    response: Optional[Response]
    error: Optional[str]
    attempts: int


class WaybackHTTP:
    def __init__(
        self,
        limiter: RollingWindowRateLimiter,
        timeout: float,
        retries: int,
        user_agent: str,
    ):
        self.limiter = limiter
        self.timeout = timeout
        self.retries = retries
        self.session = Session()
        self.session.headers.update({
            "User-Agent": user_agent,
            "Accept": "*/*",
            "Accept-Encoding": "gzip, deflate",
            "Connection": "keep-alive",
        })

    def request(
        self,
        method: str,
        url: str,
        *,
        params: Optional[Sequence[Tuple[str, str]]] = None,
        stream: bool = False,
        allow_redirects: bool = False,
        retry_statuses: Set[int] = frozenset({408, 425, 429, 500, 502, 503, 504}),
    ) -> HttpResult:
        last_error: Optional[str] = None
        for attempt in range(1, self.retries + 2):
            self.limiter.wait()
            try:
                response = self.session.request(
                    method,
                    url,
                    params=params,
                    timeout=self.timeout,
                    stream=stream,
                    allow_redirects=allow_redirects,
                )
            except requests.RequestException as exc:
                last_error = f"{type(exc).__name__}: {exc}"
                if attempt <= self.retries:
                    time.sleep(min(60.0, 1.5 * (2 ** (attempt - 1))))
                    continue
                return HttpResult(None, last_error, attempt)

            if response.status_code in retry_statuses and attempt <= self.retries:
                retry_after = response.headers.get("Retry-After", "").strip()
                response.close()
                try:
                    delay = float(retry_after)
                except ValueError:
                    delay = min(90.0, 2.0 * (2 ** (attempt - 1)))
                time.sleep(max(1.0, delay))
                continue

            return HttpResult(response, None, attempt)

        return HttpResult(None, last_error or "unknown HTTP error", self.retries + 1)


# ---------------------------------------------------------------------------
# URL / path normalization
# ---------------------------------------------------------------------------

def sanitize_segment(segment: str) -> str:
    segment = unquote(segment)
    segment = INVALID_WINDOWS_CHARS.sub("_", segment)
    segment = segment.rstrip(" .")
    if not segment:
        segment = "_"
    stem_upper = segment.split(".", 1)[0].upper()
    if stem_upper in WINDOWS_RESERVED_NAMES:
        segment = "_" + segment
    # NTFS supports long names, but individual components still have practical
    # limits.  Leave room for timestamp suffixes.
    if len(segment) > 220:
        suffix = hashlib.sha1(segment.encode("utf-8", errors="replace")).hexdigest()[:12]
        p = Path(segment)
        ext = p.suffix[:20]
        base = p.stem[: max(1, 200 - len(ext))]
        segment = f"{base}-{suffix}{ext}"
    return segment


def logical_relative_path(original_url: str) -> Optional[Path]:
    """
    Convert /v2/... or /v/... into a local tree rooted below that version dir.

    /v2/gfx/subs/100/a.jpg -> gfx/subs/100/a.jpg
    /v/gfx/apps/10/a.jpg   -> gfx/apps/10/a.jpg
    """
    parsed = urlparse(original_url)
    raw_path = unquote(parsed.path or "")
    if not raw_path:
        return None

    lower = raw_path.lower()
    if lower.startswith("/v2/"):
        raw_path = raw_path[4:]
    elif lower.startswith("/v/"):
        raw_path = raw_path[3:]
    else:
        raw_path = raw_path.lstrip("/")

    pp = PurePosixPath(raw_path)
    parts = []
    for part in pp.parts:
        if part in ("", "."):
            continue
        if part == "..":
            part = "__"
        parts.append(sanitize_segment(part))
    if not parts:
        return None
    return Path(*parts)


def url_filename(url: str) -> str:
    parsed = urlparse(url)
    return unquote(PurePosixPath(parsed.path).name)


def extract_embedded_original_from_wayback(url: str) -> str:
    """Return embedded original URL from a Wayback replay URL when possible."""
    parsed = urlparse(url)
    m = WAYBACK_EMBED_RE.match(parsed.path)
    if m:
        target = m.group(1)
        if parsed.query and "?" not in target:
            # Usually the original query is already embedded in the path string,
            # but preserve it if the parser separated it.
            target = target + "?" + parsed.query
        return target
    return url


def redirect_keeps_filename(source_original: str, redirect_url: str) -> bool:
    src_name = url_filename(source_original).casefold()
    target_original = extract_embedded_original_from_wayback(redirect_url)
    dst_name = url_filename(target_original).casefold()
    return bool(src_name and dst_name and src_name == dst_name)


def is_candidate_image(original_url: str, mimetype: str) -> bool:
    ext = Path(urlparse(original_url).path).suffix.lower()
    mime = (mimetype or "").lower()
    return ext in IMAGE_EXTENSIONS or mime.startswith("image/")


def looks_like_html_error(data_prefix: bytes, content_type: str) -> bool:
    ct = (content_type or "").lower()
    p = data_prefix.lstrip().lower()
    if "text/html" in ct or "application/xhtml" in ct:
        return True
    return p.startswith(b"<!doctype html") or p.startswith(b"<html")


def replay_url(timestamp: str, original: str) -> str:
    # id_ asks Wayback for the archived payload with minimal rewriting.
    return f"{WAYBACK_BASE}/web/{timestamp}id_/{original}"


def capture_key(record: dict) -> str:
    # Include digest when present because identical timestamp+URL entries can
    # occasionally differ in the archive index.
    return "\x1f".join((
        str(record.get("timestamp", "")),
        str(record.get("original", "")),
        str(record.get("digest", "")),
    ))


def sha1_hex_to_cdx_digest(sha1_hex: str) -> str:
    raw = bytes.fromhex(sha1_hex)
    return base64.b32encode(raw).decode("ascii").rstrip("=")


def timestamp_suffix(timestamp: str) -> str:
    # CDX timestamps are YYYYMMDDhhmmss.  Seconds are retained deliberately so
    # two distinct versions captured within the same minute cannot collide.
    ts = (timestamp or "").ljust(14, "0")[:14]
    if not ts.isdigit():
        return sanitize_segment(timestamp or "unknown-time")
    return f"{ts[0:4]}-{ts[4:6]}-{ts[6:8]}_{ts[8:10]}-{ts[10:12]}-{ts[12:14]}"


def versioned_path(base_path: Path, timestamp: str, serial: Optional[int] = None) -> Path:
    stem = base_path.stem
    ext = base_path.suffix
    suffix = timestamp_suffix(timestamp)
    extra = "" if serial is None else f"-{serial}"
    return base_path.with_name(f"{stem}-{suffix}{extra}{ext}")


# ---------------------------------------------------------------------------
# Hashing / download metadata
# ---------------------------------------------------------------------------

def hash_file(path: Path, chunk_size: int = 1024 * 1024) -> Tuple[str, str, int]:
    sha1 = hashlib.sha1()
    sha256 = hashlib.sha256()
    total = 0
    with path.open("rb") as fh:
        while True:
            chunk = fh.read(chunk_size)
            if not chunk:
                break
            sha1.update(chunk)
            sha256.update(chunk)
            total += len(chunk)
    return sha1.hexdigest(), sha256.hexdigest(), total


@dataclass
class DownloadedTemp:
    temp_path: Path
    sha1: str
    sha256: str
    size: int
    cdx_digest_from_bytes: str
    content_type: str
    final_response_url: str


# ---------------------------------------------------------------------------
# Crawler state
# ---------------------------------------------------------------------------

class GrabberState:
    def __init__(self, output_root: Path):
        self.output_root = output_root
        self.state_dir = output_root / "_wayback_state"
        self.state_dir.mkdir(parents=True, exist_ok=True)

        self.discovered_jsonl = self.state_dir / "discovered_assets.jsonl"
        self.discovered_urls_txt = self.state_dir / "discovered_wayback_urls.txt"
        self.processed_jsonl = self.state_dir / "processed_captures.jsonl"
        self.downloaded_jsonl = self.state_dir / "downloaded_assets.jsonl"
        self.cdx_state_json = self.state_dir / "cdx_state.json"
        self.cdx_failures_jsonl = self.state_dir / "cdx_failures.jsonl"
        self.download_failures_jsonl = self.state_dir / "download_failures.jsonl"
        self.preflight_json = self.state_dir / "preflight_report.json"

        self.discovered_keys: Set[str] = set()
        self.processed_keys: Set[str] = set()
        self.downloaded_by_logical_digest: Dict[Tuple[str, str], str] = {}
        self.downloaded_by_physical: Dict[str, dict] = {}
        self.cdx_state: dict = {"version": 1, "prefixes": {}}

        self._load()

    def _load(self) -> None:
        for row in iter_jsonl(self.discovered_jsonl):
            self.discovered_keys.add(capture_key(row))

        for row in iter_jsonl(self.processed_jsonl):
            key = row.get("capture_key")
            if key:
                self.processed_keys.add(str(key))

        for row in iter_jsonl(self.downloaded_jsonl):
            logical = str(row.get("logical_path", ""))
            physical = str(row.get("local_path", ""))
            cdx_digest = str(row.get("cdx_digest", ""))
            sha1 = str(row.get("sha1", ""))
            actual_cdx_digest = str(row.get("actual_cdx_digest", ""))
            if logical:
                for digest in (cdx_digest, actual_cdx_digest):
                    if digest and digest != "-":
                        self.downloaded_by_logical_digest[(logical.casefold(), digest.upper())] = physical
                if sha1:
                    try:
                        d = sha1_hex_to_cdx_digest(sha1)
                        self.downloaded_by_logical_digest[(logical.casefold(), d)] = physical
                    except ValueError:
                        pass
            if physical:
                self.downloaded_by_physical[physical.casefold()] = row

        if self.cdx_state_json.exists():
            try:
                loaded = json.loads(self.cdx_state_json.read_text(encoding="utf-8"))
                if isinstance(loaded, dict):
                    self.cdx_state = loaded
                    self.cdx_state.setdefault("version", 1)
                    self.cdx_state.setdefault("prefixes", {})
            except (OSError, json.JSONDecodeError) as exc:
                print(f"WARNING: could not read {self.cdx_state_json}: {exc}", file=sys.stderr)

    def save_cdx_state(self) -> None:
        atomic_write_json(self.cdx_state_json, self.cdx_state)

    def add_discovered(self, row: dict) -> bool:
        key = capture_key(row)
        if key in self.discovered_keys:
            return False
        append_jsonl(self.discovered_jsonl, row)
        append_text_line(self.discovered_urls_txt, row["wayback_url"])
        self.discovered_keys.add(key)
        return True

    def mark_processed(self, row: dict, status: str, **extra: object) -> None:
        key = capture_key(row)
        record = {
            "capture_key": key,
            "status": status,
            "timestamp": row.get("timestamp"),
            "original": row.get("original"),
            "cdx_digest": row.get("digest"),
            "logical_path": row.get("logical_path"),
            "processed_at": utc_now_iso(),
            **extra,
        }
        append_jsonl(self.processed_jsonl, record)
        self.processed_keys.add(key)

    def add_downloaded(self, row: dict, record: dict) -> None:
        append_jsonl(self.downloaded_jsonl, record)
        logical = str(record.get("logical_path", ""))
        physical = str(record.get("local_path", ""))
        for digest in (
            str(record.get("cdx_digest", "")),
            str(record.get("actual_cdx_digest", "")),
        ):
            if logical and digest and digest != "-":
                self.downloaded_by_logical_digest[(logical.casefold(), digest.upper())] = physical
        if physical:
            self.downloaded_by_physical[physical.casefold()] = record


# ---------------------------------------------------------------------------
# CDX discovery
# ---------------------------------------------------------------------------

def cdx_params(prefix: str, limit: int, resume_key: Optional[str] = None) -> List[Tuple[str, str]]:
    params: List[Tuple[str, str]] = [
        ("url", prefix),
        ("matchType", "prefix"),
        ("output", "json"),
        ("fl", ",".join(CDX_FIELDS)),
        ("filter", "statuscode:200"),
        ("showResumeKey", "true"),
        ("limit", str(limit)),
    ]
    if resume_key:
        params.append(("resumeKey", resume_key))
    return params


def parse_cdx_json(payload: object) -> Tuple[List[dict], Optional[str]]:
    if not isinstance(payload, list) or not payload:
        return [], None

    rows = payload
    resume_key: Optional[str] = None
    has_resume = (
        len(rows) >= 2
        and rows[-2] == []
        and isinstance(rows[-1], list)
        and len(rows[-1]) == 1
        and isinstance(rows[-1][0], str)
    )
    if has_resume:
        resume_key = rows[-1][0]
        rows = rows[:-2]

    if not rows:
        return [], resume_key

    header = rows[0]
    if not isinstance(header, list):
        raise ValueError("CDX JSON does not begin with a header row")
    header = [str(x) for x in header]

    records: List[dict] = []
    for raw in rows[1:]:
        if not isinstance(raw, list) or not raw:
            continue
        record = {header[i]: (raw[i] if i < len(raw) else "") for i in range(len(header))}
        records.append(record)
    return records, resume_key


def preflight(http: WaybackHTTP, prefixes: Sequence[str], state: GrabberState, limit: int = 3) -> dict:
    print("\nCDX PREFLIGHT")
    print("=" * 78)
    report = {
        "tested_at": utc_now_iso(),
        "endpoint": CDX_ENDPOINT,
        "query": {
            "matchType": "prefix",
            "output": "json",
            "fields": list(CDX_FIELDS),
            "filter": "statuscode:200",
            "showResumeKey": True,
            "limit": limit,
        },
        "results": [],
    }

    ok_count = 0
    for idx, prefix in enumerate(prefixes, 1):
        result = http.request("GET", CDX_ENDPOINT, params=cdx_params(prefix, limit))
        entry = {"prefix": prefix, "tested_at": utc_now_iso()}
        if result.response is None:
            entry.update({"ok": False, "error": result.error, "attempts": result.attempts})
            print(f"[{idx:02d}/{len(prefixes):02d}] FAIL  {prefix}\n           {result.error}")
        else:
            resp = result.response
            entry["http_status"] = resp.status_code
            entry["attempts"] = result.attempts
            try:
                if resp.status_code != 200:
                    entry.update({"ok": False, "error": f"HTTP {resp.status_code}"})
                    print(f"[{idx:02d}/{len(prefixes):02d}] FAIL  HTTP {resp.status_code}  {prefix}")
                else:
                    payload = resp.json()
                    records, resume = parse_cdx_json(payload)
                    entry.update({
                        "ok": True,
                        "records_returned": len(records),
                        "has_resume_key": bool(resume),
                        "sample": records[:3],
                    })
                    ok_count += 1
                    sample_word = "record" if len(records) == 1 else "records"
                    print(f"[{idx:02d}/{len(prefixes):02d}] OK    {len(records):>2} {sample_word:<7}  {prefix}")
            except (ValueError, json.JSONDecodeError, requests.exceptions.JSONDecodeError) as exc:
                entry.update({"ok": False, "error": f"invalid CDX JSON: {exc}"})
                print(f"[{idx:02d}/{len(prefixes):02d}] FAIL  invalid JSON  {prefix}\n           {exc}")
            finally:
                resp.close()
        report["results"].append(entry)

    report["ok_count"] = ok_count
    report["failed_count"] = len(prefixes) - ok_count
    atomic_write_json(state.preflight_json, report)
    print("-" * 78)
    print(f"Preflight: {ok_count}/{len(prefixes)} prefixes answered with valid CDX JSON")
    print(f"Report:    {state.preflight_json}")
    return report


def discover_prefix(
    http: WaybackHTTP,
    state: GrabberState,
    prefix: str,
    prefix_index: int,
    prefix_count: int,
    page_size: int,
) -> Tuple[int, int, bool]:
    pstate = state.cdx_state.setdefault("prefixes", {}).setdefault(prefix, {
        "complete": False,
        "resume_key": None,
        "pages": 0,
        "records_seen": 0,
        "records_added": 0,
    })

    if pstate.get("complete"):
        print(f"[CDX {prefix_index:02d}/{prefix_count:02d}] COMPLETE (cached) {prefix}")
        return 0, 0, True

    resume_key = pstate.get("resume_key") or None
    total_seen_this_run = 0
    total_added_this_run = 0

    while True:
        page_no = int(pstate.get("pages", 0)) + 1
        result = http.request(
            "GET",
            CDX_ENDPOINT,
            params=cdx_params(prefix, page_size, resume_key),
        )

        if result.response is None:
            failure = {
                "time": utc_now_iso(),
                "prefix": prefix,
                "resume_key": resume_key,
                "page": page_no,
                "error": result.error,
                "attempts": result.attempts,
            }
            append_jsonl(state.cdx_failures_jsonl, failure)
            pstate["last_error"] = failure
            state.save_cdx_state()
            print(f"[CDX {prefix_index:02d}/{prefix_count:02d} p{page_no:04d}] FAILED {result.error}")
            return total_seen_this_run, total_added_this_run, False

        resp = result.response
        try:
            if resp.status_code != 200:
                body = resp.text[:500]
                failure = {
                    "time": utc_now_iso(),
                    "prefix": prefix,
                    "resume_key": resume_key,
                    "page": page_no,
                    "http_status": resp.status_code,
                    "response_excerpt": body,
                    "attempts": result.attempts,
                }
                append_jsonl(state.cdx_failures_jsonl, failure)
                pstate["last_error"] = failure
                state.save_cdx_state()
                print(f"[CDX {prefix_index:02d}/{prefix_count:02d} p{page_no:04d}] FAILED HTTP {resp.status_code}")
                return total_seen_this_run, total_added_this_run, False

            try:
                payload = resp.json()
                records, next_resume_key = parse_cdx_json(payload)
            except Exception as exc:
                failure = {
                    "time": utc_now_iso(),
                    "prefix": prefix,
                    "resume_key": resume_key,
                    "page": page_no,
                    "error": f"CDX JSON parse error: {type(exc).__name__}: {exc}",
                    "response_excerpt": resp.text[:1000],
                    "attempts": result.attempts,
                }
                append_jsonl(state.cdx_failures_jsonl, failure)
                pstate["last_error"] = failure
                state.save_cdx_state()
                print(f"[CDX {prefix_index:02d}/{prefix_count:02d} p{page_no:04d}] FAILED invalid JSON")
                return total_seen_this_run, total_added_this_run, False

            page_seen = 0
            page_added = 0
            for rec in records:
                page_seen += 1
                total_seen_this_run += 1

                # Defensive server-side filter confirmation.
                if str(rec.get("statuscode", "")) != "200":
                    continue
                original = str(rec.get("original", ""))
                timestamp = str(rec.get("timestamp", ""))
                mimetype = str(rec.get("mimetype", ""))
                if not original or not timestamp:
                    continue
                if not is_candidate_image(original, mimetype):
                    continue

                rel = logical_relative_path(original)
                if rel is None:
                    continue

                normalized = {
                    "timestamp": timestamp,
                    "original": original,
                    "statuscode": str(rec.get("statuscode", "")),
                    "digest": str(rec.get("digest", "")),
                    "mimetype": mimetype,
                    "length": str(rec.get("length", "")),
                    "source_prefix": prefix,
                    "logical_path": rel.as_posix(),
                    "wayback_url": replay_url(timestamp, original),
                    "discovered_at": utc_now_iso(),
                }
                if state.add_discovered(normalized):
                    page_added += 1
                    total_added_this_run += 1

            # Only advance the resume key after every record from the page has
            # been persisted.  If power dies during append, the page repeats on
            # restart and the discovery key set removes duplicates safely.
            pstate["pages"] = page_no
            pstate["records_seen"] = int(pstate.get("records_seen", 0)) + page_seen
            pstate["records_added"] = int(pstate.get("records_added", 0)) + page_added
            pstate["resume_key"] = next_resume_key
            pstate["last_success_utc"] = utc_now_iso()
            pstate.pop("last_error", None)
            if not next_resume_key:
                pstate["complete"] = True
            state.save_cdx_state()

            print(
                f"[CDX {prefix_index:02d}/{prefix_count:02d} p{page_no:04d}] "
                f"rows={page_seen:4d} new={page_added:4d} "
                f"stored={len(state.discovered_keys):7d} resume={'yes' if next_resume_key else 'no'}"
            )

            if page_no == 1 and page_seen == 0 and not next_resume_key:
                append_jsonl(state.cdx_failures_jsonl, {
                    "time": utc_now_iso(),
                    "prefix": prefix,
                    "page": page_no,
                    "type": "no_results",
                    "reason": "CDX returned a valid response but no records for this prefix",
                })

            if not next_resume_key:
                return total_seen_this_run, total_added_this_run, True
            resume_key = next_resume_key
        finally:
            resp.close()


def discover_all(
    http: WaybackHTTP,
    state: GrabberState,
    prefixes: Sequence[str],
    page_size: int,
) -> None:
    print("\nCDX DISCOVERY")
    print("=" * 78)
    overall_seen = 0
    overall_added = 0
    completed = 0
    for i, prefix in enumerate(prefixes, 1):
        seen, added, done = discover_prefix(http, state, prefix, i, len(prefixes), page_size)
        overall_seen += seen
        overall_added += added
        completed += int(done)
    print("-" * 78)
    print(
        f"Discovery pass: rows seen={overall_seen:,}, newly stored={overall_added:,}, "
        f"total stored={len(state.discovered_keys):,}, prefixes complete={completed}/{len(prefixes)}"
    )



# ---------------------------------------------------------------------------
# CDX failure retry stage
# ---------------------------------------------------------------------------

def load_cdx_retry_targets(state: GrabberState) -> List[dict]:
    """
    Build one retry target per CDX prefix that still needs attention.

    Historical failure rows can remain in cdx_failures.jsonl forever, so the
    current cdx_state.json is authoritative when deciding whether a failure is
    unresolved. A prefix that later completed with records is skipped as stale.
    A prefix that completed with zero rows is intentionally retried from the
    beginning because a transient/partial CDX response can look like an empty
    result set.
    """
    if not state.cdx_failures_jsonl.exists():
        return []

    latest_by_prefix: Dict[str, dict] = {}
    order: List[str] = []
    for failure in iter_jsonl(state.cdx_failures_jsonl):
        prefix = str(failure.get("prefix", "")).strip()
        if not prefix:
            continue
        if prefix not in latest_by_prefix:
            order.append(prefix)
        latest_by_prefix[prefix] = failure

    targets: List[dict] = []
    prefix_states = state.cdx_state.setdefault("prefixes", {})
    for prefix in order:
        latest = latest_by_prefix[prefix]
        pstate = prefix_states.get(prefix, {})
        complete = bool(pstate.get("complete", False))
        try:
            records_seen = int(pstate.get("records_seen", 0) or 0)
        except (TypeError, ValueError):
            records_seen = 0

        # A later successful discovery resolved this old failure. Keep the log
        # as history, but do not needlessly rewind a completed prefix.
        if complete and records_seen > 0:
            continue

        if complete and records_seen == 0:
            # Zero-result failures are the one completed state we deliberately
            # recheck from the start.
            resume_key = None
            retry_reason = "zero_result_recheck"
        else:
            resume_key = pstate.get("resume_key") or latest.get("resume_key") or None
            retry_reason = "resume_unresolved_failure"

        targets.append({
            "prefix": prefix,
            "resume_key": resume_key,
            "latest_failure": latest,
            "retry_reason": retry_reason,
        })

    return targets


def retry_cdx_failures(
    http: WaybackHTTP,
    state: GrabberState,
    page_size: int,
) -> dict:
    """
    Retry unresolved CDX failures using the normal discover_prefix pipeline.

    The persisted checkpoint is rewound only to the unresolved resume key (or
    to the beginning for a zero-result recheck). Once that page succeeds,
    discover_prefix continues through every following resume key normally, so a
    failure halfway through a namespace cannot strand all later CDX pages.
    """
    targets = load_cdx_retry_targets(state)
    stats = {
        "targets": len(targets),
        "attempted": 0,
        "completed": 0,
        "still_failed": 0,
        "rows_seen": 0,
        "newly_stored": 0,
    }

    print("\nRETRY CDX FAILURES")
    print("=" * 78)
    if not targets:
        print("No unresolved CDX failures found to retry.")
        return stats

    print(f"Unresolved failed prefixes: {len(targets):,}")
    print("Successful retries resume normal CDX pagination from the failed checkpoint.")

    prefix_states = state.cdx_state.setdefault("prefixes", {})
    for index, target in enumerate(targets, 1):
        prefix = str(target["prefix"])
        resume_key = target.get("resume_key") or None
        pstate = prefix_states.setdefault(prefix, {
            "complete": False,
            "resume_key": None,
            "pages": 0,
            "records_seen": 0,
            "records_added": 0,
        })

        # Force this target back into the normal discover_prefix path. Existing
        # discovery rows are safe because add_discovered() deduplicates by
        # capture key before appending anything.
        pstate["complete"] = False
        pstate["resume_key"] = resume_key
        pstate["last_retry_started_utc"] = utc_now_iso()
        pstate["last_retry_reason"] = target.get("retry_reason")
        state.save_cdx_state()

        checkpoint = "start" if not resume_key else "saved resume key"
        print(f"[RETRY-CDX {index:02d}/{len(targets):02d}] {checkpoint}: {prefix}")
        stats["attempted"] += 1

        seen, added, done = discover_prefix(
            http,
            state,
            prefix,
            index,
            len(targets),
            page_size,
        )
        stats["rows_seen"] += seen
        stats["newly_stored"] += added

        if done:
            stats["completed"] += 1
            pstate["last_retry_success_utc"] = utc_now_iso()
            pstate.pop("last_retry_failed_utc", None)
            state.save_cdx_state()
        else:
            stats["still_failed"] += 1
            pstate["last_retry_failed_utc"] = utc_now_iso()
            state.save_cdx_state()

    print("-" * 78)
    print(
        f"CDX retry pass: attempted={stats['attempted']:,}, "
        f"completed={stats['completed']:,}, still-failed={stats['still_failed']:,}, "
        f"rows-seen={stats['rows_seen']:,}, newly-stored={stats['newly_stored']:,}"
    )
    return stats


# ---------------------------------------------------------------------------
# Replay download stage
# ---------------------------------------------------------------------------

def resolve_replay_response(
    http: WaybackHTTP,
    start_url: str,
    original_url: str,
    max_redirects: int = 5,
) -> Tuple[Optional[Response], Optional[str], Optional[str]]:
    """
    Fetch replay manually following only redirects whose final target filename
    remains the same as the requested image filename.

    Returns: (response, terminal_skip_reason, transient_error)
    """
    current = start_url
    for _ in range(max_redirects + 1):
        result = http.request("GET", current, stream=True, allow_redirects=False)
        if result.response is None:
            return None, None, result.error or "HTTP request failed"
        resp = result.response

        if resp.status_code in (301, 302, 303, 307, 308):
            location = resp.headers.get("Location", "").strip()
            if not location:
                resp.close()
                return None, "redirect_without_location", None
            next_url = urljoin(resp.url, location)
            if not redirect_keeps_filename(original_url, next_url):
                resp.close()
                return None, f"redirect_changed_filename:{url_filename(original_url)}->{url_filename(extract_embedded_original_from_wayback(next_url))}", None
            resp.close()
            current = next_url
            continue

        if resp.status_code in (404, 410):
            resp.close()
            return None, f"http_{resp.status_code}", None

        if resp.status_code != 200:
            status = resp.status_code
            resp.close()
            if 400 <= status < 500:
                return None, f"http_{status}", None
            return None, None, f"HTTP {status}"

        return resp, None, None

    return None, "too_many_redirects", None


def stream_response_to_temp(resp: Response, temp_dir: Path) -> DownloadedTemp:
    temp_dir.mkdir(parents=True, exist_ok=True)
    fd, tmp_name = tempfile.mkstemp(prefix="wayback-", suffix=".part", dir=str(temp_dir))
    sha1 = hashlib.sha1()
    sha256 = hashlib.sha256()
    size = 0
    prefix = bytearray()
    try:
        with os.fdopen(fd, "wb") as fh:
            for chunk in resp.iter_content(chunk_size=256 * 1024):
                if not chunk:
                    continue
                if len(prefix) < 4096:
                    prefix.extend(chunk[: 4096 - len(prefix)])
                fh.write(chunk)
                sha1.update(chunk)
                sha256.update(chunk)
                size += len(chunk)
            fh.flush()
            os.fsync(fh.fileno())

        if size == 0:
            raise ValueError("empty response body")
        content_type = resp.headers.get("Content-Type", "")
        if looks_like_html_error(bytes(prefix), content_type):
            raise ValueError(f"Wayback returned HTML instead of image data (Content-Type={content_type!r})")

        sha1_hex = sha1.hexdigest()
        return DownloadedTemp(
            temp_path=Path(tmp_name),
            sha1=sha1_hex,
            sha256=sha256.hexdigest(),
            size=size,
            cdx_digest_from_bytes=sha1_hex_to_cdx_digest(sha1_hex),
            content_type=content_type,
            final_response_url=resp.url,
        )
    except Exception:
        try:
            os.unlink(tmp_name)
        except FileNotFoundError:
            pass
        raise


def choose_non_overwriting_destination(
    output_root: Path,
    logical_rel: Path,
    timestamp: str,
    incoming_sha1: str,
) -> Tuple[Path, bool, Optional[Tuple[str, str, int]]]:
    """
    Return (path, already_same, existing_hashes_if_checked).

    Never replaces an existing path.  If base exists with different bytes, use
    timestamp suffix.  If timestamp path also exists with different bytes,
    append -2, -3, ... until a free path is found.
    """
    base = output_root / logical_rel
    candidate = base
    serial: Optional[int] = None

    while True:
        if not candidate.exists():
            return candidate, False, None
        if candidate.is_dir():
            # A directory where a file should go is also a collision.  Move to
            # a timestamped filename rather than deleting anything.
            existing_hashes = None
        else:
            existing_hashes = hash_file(candidate)
            if existing_hashes[0].lower() == incoming_sha1.lower():
                return candidate, True, existing_hashes

        if candidate == base:
            candidate = output_root / versioned_path(logical_rel, timestamp)
            serial = 2
        else:
            candidate = output_root / versioned_path(logical_rel, timestamp, serial)
            serial = (serial or 2) + 1


def load_discovered_records(path: Path) -> Iterator[dict]:
    yield from iter_jsonl(path)


def load_failed_capture_records(state: GrabberState) -> List[dict]:
    """
    Return one retry record for every unique capture_key present in
    download_failures.jsonl.

    Prefer the canonical row from discovered_assets.jsonl.  If that file no
    longer contains a failed capture, reconstruct the minimum row needed by
    the normal download pipeline from the failure entry + capture_key.
    """
    if not state.download_failures_jsonl.exists():
        return []

    # Dict insertion order preserves the first-seen retry order while assigning
    # a later failure row to the same key gives us the freshest metadata.
    failure_by_key: Dict[str, dict] = {}
    order: List[str] = []
    for failure in iter_jsonl(state.download_failures_jsonl):
        key = str(failure.get("capture_key", ""))
        if not key:
            continue
        if key not in failure_by_key:
            order.append(key)
        failure_by_key[key] = failure

    if not order:
        return []

    wanted = set(order)
    discovered_by_key: Dict[str, dict] = {}
    for row in load_discovered_records(state.discovered_jsonl):
        key = capture_key(row)
        if key in wanted:
            discovered_by_key[key] = row

    records: List[dict] = []
    reconstructed = 0
    for key in order:
        row = discovered_by_key.get(key)
        if row is not None:
            records.append(row)
            continue

        failure = failure_by_key[key]
        parts = key.split("\x1f", 2)
        if len(parts) != 3:
            print(f"WARNING: cannot reconstruct malformed failed capture_key: {key!r}", file=sys.stderr)
            continue
        timestamp, original, digest = parts
        logical_text = str(failure.get("logical_path", ""))
        if not logical_text:
            rel = logical_relative_path(original)
            if rel is None:
                print(f"WARNING: cannot reconstruct failed capture without logical path: {original}", file=sys.stderr)
                continue
            logical_text = rel.as_posix()

        row = {
            "timestamp": timestamp,
            "original": original,
            "statuscode": "200",
            "digest": digest,
            "mimetype": str(failure.get("mimetype", "")),
            "length": str(failure.get("length", "")),
            "source_prefix": str(failure.get("source_prefix", "retry-failure-log")),
            "logical_path": logical_text,
            "wayback_url": str(failure.get("wayback_url") or replay_url(timestamp, original)),
            "reconstructed_from_failure_log": True,
        }
        records.append(row)
        reconstructed += 1

    if reconstructed:
        print(f"Reconstructed {reconstructed:,} failed capture(s) from download_failures.jsonl metadata.")
    return records


def count_jsonl_records(path: Path) -> int:
    count = 0
    if not path.exists():
        return 0
    with path.open("rb") as fh:
        for line in fh:
            if line.strip():
                count += 1
    return count


def download_all(
    http: WaybackHTTP,
    state: GrabberState,
    output_root: Path,
    max_downloads: Optional[int] = None,
    retry_records: Optional[Sequence[dict]] = None,
) -> None:
    retry_mode = retry_records is not None
    if retry_mode:
        total = len(retry_records)
        source_records: Iterable[dict] = retry_records
        if total == 0:
            print("\nNo unique captures found in download_failures.jsonl to retry.")
            return
    else:
        total = count_jsonl_records(state.discovered_jsonl)
        source_records = load_discovered_records(state.discovered_jsonl)
        if total == 0:
            print("\nNo discovered image captures to download.")
            return

    print("\nRETRY ALL DOWNLOAD FAILURES" if retry_mode else "\nDOWNLOAD")
    print("=" * 78)
    if retry_mode:
        print(f"Unique failed captures: {total:,}")
        print("Processed-state bypass: enabled for failed capture keys")
        print("Normal duplicate/hash/non-overwrite checks: enabled")
    else:
        print(f"Discovered captures: {total:,}")
        print(f"Already processed:   {len(state.processed_keys):,}")

    newly_saved = 0
    duplicates = 0
    skipped = 0
    transient_failures = 0
    processed_this_run = 0

    for index, row in enumerate(source_records, 1):
        key = capture_key(row)
        # Normal mode skips completed captures. Retry-all deliberately bypasses
        # that gate because terminal failures were previously marked processed.
        # Everything after this point is the exact same download/check pipeline.
        if not retry_mode and key in state.processed_keys:
            continue

        logical_text = str(row.get("logical_path", ""))
        if not logical_text:
            state.mark_processed(row, "skipped_invalid_logical_path")
            skipped += 1
            continue
        logical_rel = Path(*PurePosixPath(logical_text).parts)
        digest = str(row.get("digest", "")).upper()

        # If CDX says this exact logical path + content digest was already saved,
        # no replay request is needed.  This is the cheap path for repeated
        # captures and overlapping www/:80/storefront namespaces.
        if digest and digest != "-":
            known_path = state.downloaded_by_logical_digest.get((logical_text.casefold(), digest))
            if known_path:
                known_abs = output_root / Path(*PurePosixPath(known_path).parts)
                if known_abs.is_file():
                    state.mark_processed(row, "duplicate_cdx_digest", existing_local_path=known_path)
                    duplicates += 1
                    processed_this_run += 1
                    print(
                        f"[DL {index:07d}/{total:07d}] SAME-DIGEST  {logical_text}"
                    )
                    continue
                # Manifest says the bytes were saved, but somebody removed the
                # file afterward.  Do not trust stale bookkeeping; fetch it again.
                state.downloaded_by_logical_digest.pop((logical_text.casefold(), digest), None)

        wb_url = str(row.get("wayback_url") or replay_url(str(row.get("timestamp", "")), str(row.get("original", ""))))
        original = str(row.get("original", ""))

        resp, terminal_skip, transient_error = resolve_replay_response(http, wb_url, original)
        if terminal_skip:
            state.mark_processed(row, "skipped", reason=terminal_skip)
            append_jsonl(state.download_failures_jsonl, {
                "time": utc_now_iso(),
                "terminal": True,
                "reason": terminal_skip,
                "capture_key": key,
                "wayback_url": wb_url,
                "original": original,
                "logical_path": logical_text,
            })
            skipped += 1
            processed_this_run += 1
            print(f"[DL {index:07d}/{total:07d}] SKIP {terminal_skip:<28} {logical_text}")
            continue
        if transient_error:
            append_jsonl(state.download_failures_jsonl, {
                "time": utc_now_iso(),
                "terminal": False,
                "error": transient_error,
                "capture_key": key,
                "wayback_url": wb_url,
                "original": original,
                "logical_path": logical_text,
            })
            transient_failures += 1
            print(f"[DL {index:07d}/{total:07d}] RETRY-LATER {transient_error}  {logical_text}")
            continue
        assert resp is not None

        temp: Optional[DownloadedTemp] = None
        try:
            temp = stream_response_to_temp(resp, state.state_dir / "tmp")
        except Exception as exc:
            append_jsonl(state.download_failures_jsonl, {
                "time": utc_now_iso(),
                "terminal": False,
                "error": f"{type(exc).__name__}: {exc}",
                "capture_key": key,
                "wayback_url": wb_url,
                "original": original,
                "logical_path": logical_text,
            })
            transient_failures += 1
            print(f"[DL {index:07d}/{total:07d}] RETRY-LATER {type(exc).__name__}: {exc}  {logical_text}")
            continue
        finally:
            resp.close()

        try:
            # CDX digest mismatch is recorded but does not destroy valid image
            # bytes.  The actual SHA hashes remain authoritative locally.
            cdx_match: Optional[bool]
            if digest and digest != "-":
                cdx_match = temp.cdx_digest_from_bytes.upper() == digest.upper()
            else:
                cdx_match = None

            destination, already_same, existing_hashes = choose_non_overwriting_destination(
                output_root,
                logical_rel,
                str(row.get("timestamp", "")),
                temp.sha1,
            )

            if already_same:
                try:
                    temp.temp_path.unlink()
                except FileNotFoundError:
                    pass
                state.mark_processed(
                    row,
                    "duplicate_existing_file",
                    existing_local_path=str(destination.relative_to(output_root).as_posix()),
                    sha1=temp.sha1,
                    sha256=temp.sha256,
                    actual_cdx_digest=temp.cdx_digest_from_bytes,
                    cdx_digest_match=cdx_match,
                )
                duplicates += 1
                processed_this_run += 1
                print(f"[DL {index:07d}/{total:07d}] SAME-FILE    {destination.relative_to(output_root).as_posix()}")
                continue

            destination.parent.mkdir(parents=True, exist_ok=True)
            # destination was proven absent above.  Use exclusive creation via
            # hard-link when possible so even an external process racing us
            # cannot be overwritten.  Fall back to O_EXCL copy semantics.
            try:
                os.link(temp.temp_path, destination)
                temp.temp_path.unlink()
            except (OSError, NotImplementedError):
                flags = os.O_WRONLY | os.O_CREAT | os.O_EXCL
                fd = os.open(destination, flags, 0o666)
                try:
                    with os.fdopen(fd, "wb") as out_fh, temp.temp_path.open("rb") as in_fh:
                        while True:
                            chunk = in_fh.read(1024 * 1024)
                            if not chunk:
                                break
                            out_fh.write(chunk)
                        out_fh.flush()
                        os.fsync(out_fh.fileno())
                except Exception:
                    try:
                        destination.unlink()
                    except FileNotFoundError:
                        pass
                    raise
                finally:
                    try:
                        temp.temp_path.unlink()
                    except FileNotFoundError:
                        pass

            rel_physical = destination.relative_to(output_root).as_posix()
            download_record = {
                "downloaded_at": utc_now_iso(),
                "timestamp": row.get("timestamp"),
                "original": original,
                "wayback_url": wb_url,
                "final_response_url": temp.final_response_url,
                "logical_path": logical_text,
                "local_path": rel_physical,
                "size": temp.size,
                "sha1": temp.sha1,
                "sha256": temp.sha256,
                "cdx_digest": row.get("digest"),
                "actual_cdx_digest": temp.cdx_digest_from_bytes,
                "cdx_digest_match": cdx_match,
                "cdx_mimetype": row.get("mimetype"),
                "response_content_type": temp.content_type,
                "source_prefix": row.get("source_prefix"),
            }
            state.add_downloaded(row, download_record)
            state.mark_processed(
                row,
                "saved",
                local_path=rel_physical,
                sha1=temp.sha1,
                sha256=temp.sha256,
                actual_cdx_digest=temp.cdx_digest_from_bytes,
                cdx_digest_match=cdx_match,
            )
            newly_saved += 1
            processed_this_run += 1
            digest_note = "" if cdx_match is not False else "  [CDX DIGEST MISMATCH]"
            print(
                f"[DL {index:07d}/{total:07d}] SAVE {temp.size:10,d} B  {rel_physical}{digest_note}"
            )

            if max_downloads is not None and newly_saved >= max_downloads:
                print(f"Reached --max-downloads={max_downloads}; stopping cleanly.")
                break
        except FileExistsError:
            # Another process created the destination after our collision check.
            # Do not overwrite; leave this capture unprocessed so the next run
            # re-evaluates hashes safely.
            try:
                temp.temp_path.unlink()
            except FileNotFoundError:
                pass
            append_jsonl(state.download_failures_jsonl, {
                "time": utc_now_iso(),
                "terminal": False,
                "error": "destination appeared during exclusive create; retry later",
                "capture_key": key,
                "logical_path": logical_text,
            })
            transient_failures += 1
            print(f"[DL {index:07d}/{total:07d}] RETRY-LATER destination race  {logical_text}")
        except Exception as exc:
            try:
                if temp is not None:
                    temp.temp_path.unlink()
            except FileNotFoundError:
                pass
            append_jsonl(state.download_failures_jsonl, {
                "time": utc_now_iso(),
                "terminal": False,
                "error": f"{type(exc).__name__}: {exc}",
                "capture_key": key,
                "logical_path": logical_text,
            })
            transient_failures += 1
            print(f"[DL {index:07d}/{total:07d}] RETRY-LATER {type(exc).__name__}: {exc}  {logical_text}")

    print("-" * 78)
    print(
        f"Download pass: saved={newly_saved:,}, duplicates={duplicates:,}, "
        f"terminal-skips={skipped:,}, transient-failures={transient_failures:,}, "
        f"processed-this-run={processed_this_run:,}"
    )
    print(f"Downloaded manifest: {state.downloaded_jsonl}")


# ---------------------------------------------------------------------------
# CLI
# ---------------------------------------------------------------------------

def parse_args(argv: Optional[Sequence[str]] = None) -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Resumable Wayback/CDX grabber for historical Steam image assets.",
        formatter_class=argparse.ArgumentDefaultsHelpFormatter,
    )
    parser.add_argument("--version", action="version", version=f"%(prog)s {SCRIPT_VERSION}")
    parser.add_argument(
        "-o", "--output",
        type=Path,
        default=Path("steam_wayback_assets"),
        help="Output root. Assets are written under gfx/, img/, screenshots/, etc.",
    )
    parser.add_argument(
        "--prefix-file",
        type=Path,
        help="Optional text file overriding the built-in CDX prefixes; one URL prefix per line.",
    )
    parser.add_argument("--page-size", type=int, default=1000, help="CDX rows requested per resume-key page.")
    parser.add_argument("--requests-per-window", type=int, default=7, help="Maximum Wayback request starts per window.")
    parser.add_argument("--window-seconds", type=float, default=10.0, help="Throttle rolling-window length in seconds.")
    parser.add_argument("--timeout", type=float, default=60.0, help="Per-request connect/read timeout in seconds.")
    parser.add_argument("--retries", type=int, default=5, help="Retries for transient network/server errors.")
    parser.add_argument("--preflight-only", action="store_true", help="Test every CDX prefix with limit=3, write report, then exit.")
    parser.add_argument("--skip-preflight", action="store_true", help="Skip the small CDX preflight checks.")
    parser.add_argument("--force-preflight", action="store_true", help="Repeat preflight even when a persisted preflight report already exists.")
    parser.add_argument("--discover-only", action="store_true", help="Run/resume CDX discovery but do not download replay assets.")
    parser.add_argument("--download-only", action="store_true", help="Do not contact CDX; download from the persisted discovery list.")
    parser.add_argument(
        "--retry-all-failures",
        action="store_true",
        help=(
            "Retry every unique capture listed in download_failures.jsonl, including "
            "previously terminal failures. Skips CDX and reuses the normal redirect, "
            "hash, duplicate, collision, and never-overwrite checks."
        ),
    )
    parser.add_argument(
        "--retry-cdx-failures",
        action="store_true",
        help=(
            "Retry unresolved prefixes/checkpoints listed in cdx_failures.jsonl, "
            "resume normal CDX discovery when they recover, then run the normal "
            "download pipeline for discovered assets."
        ),
    )
    parser.add_argument("--max-downloads", type=int, help="Stop after this many newly saved files (useful for testing).")
    parser.add_argument(
        "--user-agent",
        default=f"SteamWaybackImageGrabber/{SCRIPT_VERSION} (+resumable archival research; conservative throttle)",
        help="HTTP User-Agent sent to web.archive.org.",
    )
    args = parser.parse_args(argv)

    if args.page_size <= 0:
        parser.error("--page-size must be > 0")
    if args.requests_per_window <= 0:
        parser.error("--requests-per-window must be > 0")
    if args.window_seconds <= 0:
        parser.error("--window-seconds must be > 0")
    if args.timeout <= 0:
        parser.error("--timeout must be > 0")
    if args.retries < 0:
        parser.error("--retries cannot be negative")
    if args.max_downloads is not None and args.max_downloads <= 0:
        parser.error("--max-downloads must be > 0")
    if args.discover_only and args.download_only:
        parser.error("--discover-only and --download-only are mutually exclusive")
    if args.retry_all_failures and args.discover_only:
        parser.error("--retry-all-failures and --discover-only are mutually exclusive")
    if args.retry_all_failures and args.preflight_only:
        parser.error("--retry-all-failures and --preflight-only are mutually exclusive")
    if args.retry_cdx_failures and args.retry_all_failures:
        parser.error("--retry-cdx-failures and --retry-all-failures are mutually exclusive")
    if args.retry_cdx_failures and args.preflight_only:
        parser.error("--retry-cdx-failures and --preflight-only are mutually exclusive")
    if args.retry_cdx_failures and args.download_only:
        parser.error("--retry-cdx-failures and --download-only are mutually exclusive")
    if args.retry_cdx_failures and args.discover_only:
        parser.error("--retry-cdx-failures and --discover-only are mutually exclusive")
    return args


def load_prefixes(args: argparse.Namespace) -> List[str]:
    if not args.prefix_file:
        return list(DEFAULT_PREFIXES)
    prefixes: List[str] = []
    for line in args.prefix_file.read_text(encoding="utf-8", errors="replace").splitlines():
        line = line.strip()
        if not line or line.startswith("#"):
            continue
        prefixes.append(line[:-1] if line.endswith("*") else line)
    if not prefixes:
        raise SystemExit(f"ERROR: no prefixes found in {args.prefix_file}")
    return prefixes


def print_configuration(args: argparse.Namespace, prefixes: Sequence[str], state: GrabberState) -> None:
    print(f"Steam Wayback Image Grabber v{SCRIPT_VERSION}")
    print("=" * 78)
    print(f"Output root:     {args.output.resolve()}")
    print(f"State directory: {state.state_dir.resolve()}")
    print(f"Prefixes:        {len(prefixes)}")
    print(f"Throttle:        {args.requests_per_window} requests / {args.window_seconds:g} seconds (rolling window)")
    print(f"CDX page size:   {args.page_size}")
    print(f"HTTP retries:    {args.retries}")
    print("Never overwrite: enabled")


def main(argv: Optional[Sequence[str]] = None) -> int:
    args = parse_args(argv)
    args.output = args.output.expanduser().resolve()
    args.output.mkdir(parents=True, exist_ok=True)
    prefixes = load_prefixes(args)
    state = GrabberState(args.output)

    limiter = RollingWindowRateLimiter(args.requests_per_window, args.window_seconds)
    http = WaybackHTTP(limiter, args.timeout, args.retries, args.user_agent)

    print_configuration(args, prefixes, state)

    if args.preflight_only and (args.download_only or args.skip_preflight):
        print("ERROR: --preflight-only cannot be combined with --download-only/--skip-preflight", file=sys.stderr)
        return 2

    # Download-failure retry mode is intentionally self-contained: it reads the
    # persistent failure/discovery manifests and does not make any CDX requests.
    if args.retry_all_failures:
        retry_records = load_failed_capture_records(state)
        download_all(http, state, args.output, args.max_downloads, retry_records=retry_records)
        print("\nDone.")
        return 0

    # CDX-failure retry mode touches only prefixes that remain unresolved in the
    # persistent CDX failure/state logs. If any retry recovers rows/checkpoints,
    # pass the discovery manifest into the unchanged normal downloader.
    if args.retry_cdx_failures:
        retry_stats = retry_cdx_failures(http, state, args.page_size)
        if retry_stats["newly_stored"] > 0 or retry_stats["completed"] > 0:
            download_all(http, state, args.output, args.max_downloads)
        else:
            print("\nNo recovered CDX captures to send to the download stage.")
        print("\nDone.")
        return 0

    if args.preflight_only:
        report = preflight(http, prefixes, state)
        return 0 if report.get("ok_count", 0) > 0 else 1

    if not args.download_only and not args.skip_preflight:
        if state.preflight_json.exists() and not args.force_preflight:
            print(f"\nCDX preflight already cached: {state.preflight_json}")
            print("Skipping repeat preflight; use --force-preflight to test all prefixes again.")
        else:
            preflight(http, prefixes, state)

    if not args.download_only:
        discover_all(http, state, prefixes, args.page_size)

    if not args.discover_only:
        download_all(http, state, args.output, args.max_downloads)

    print("\nDone.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
