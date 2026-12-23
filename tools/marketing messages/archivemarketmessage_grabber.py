#!/usr/bin/env python3
"""
Fetch Wayback CDX JSON for cdn.store.steampowered.com/message/*
(2008-01-01 .. 2013-12-31), then produce:

1) urls_with_timestamps.tsv
   Lines: ISO_DATETIME<TAB>URL
   Sorted earliest -> latest

2) gids.txt
   Lines: GID
   One per line (optionally deduped; see DEDUPE_GIDS)
"""

from __future__ import annotations

import json
import re
import sys
import urllib.request
from datetime import datetime, timezone
from typing import Dict, List, Tuple

CDX_URL = (
    "https://web.archive.org/cdx/search/cdx"
    "?url=http://cdn.store.steampowered.com/message/*"
    "&from=20080101&to=20131231&output=json"
)

OUT_URLS = "urls_with_timestamps.tsv"
OUT_GIDS = "gids.txt"

# Set True if you want unique GIDs only (keeps first occurrence after date-sort)
DEDUPE_GIDS = False

GID_RE = re.compile(r"/message/(\d+)(?:/|$)", re.IGNORECASE)


def fetch_cdx_json(url: str) -> List[List[str]]:
    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": "cdx-export-script/1.0 (python urllib)",
            "Accept": "application/json",
        },
    )
    with urllib.request.urlopen(req, timeout=60) as resp:
        data = resp.read()
    try:
        return json.loads(data.decode("utf-8"))
    except Exception as e:
        raise RuntimeError(f"Failed to parse JSON from CDX: {e}") from e


def parse_rows(table: List[List[str]]) -> Tuple[List[str], List[Dict[str, str]]]:
    if not table or len(table) < 2:
        return [], []

    headers = table[0]
    rows = []
    for r in table[1:]:
        # Defensive: some rows can be shorter; pad with empty strings
        r = (r + [""] * len(headers))[: len(headers)]
        rows.append(dict(zip(headers, r)))
    return headers, rows


def cdx_ts_to_iso(ts: str) -> str:
    # CDX timestamp is usually YYYYMMDDhhmmss
    # If it's weird, we return it as-is.
    if len(ts) == 14 and ts.isdigit():
        dt = datetime.strptime(ts, "%Y%m%d%H%M%S").replace(tzinfo=timezone.utc)
        return dt.isoformat().replace("+00:00", "Z")
    return ts


def main() -> int:
    table = fetch_cdx_json(CDX_URL)
    headers, rows = parse_rows(table)

    if not rows:
        print("No rows returned from CDX (or JSON was empty).", file=sys.stderr)
        return 2

    # Prefer these header names (CDX commonly returns "timestamp" and "original")
    # but handle if Archive changes columns a bit.
    def get_field(row: Dict[str, str], *names: str) -> str:
        for n in names:
            if n in row and row[n]:
                return row[n]
        return ""

    items: List[Tuple[str, str, str]] = []
    for row in rows:
        ts = get_field(row, "timestamp")
        url = get_field(row, "original", "url", "orig")
        if not ts or not url:
            continue
        items.append((ts, cdx_ts_to_iso(ts), url))

    # Sort by raw timestamp lexicographically (works for YYYYMMDDhhmmss)
    items.sort(key=lambda t: t[0])

    # Write file 1: ISO timestamp + URL
    with open(OUT_URLS, "w", encoding="utf-8", newline="\n") as f:
        for _, iso, url in items:
            f.write(f"{iso}\t{url}\n")

    # Extract GIDs (in the same sorted order)
    gids: List[str] = []
    seen = set()
    for _, _, url in items:
        m = GID_RE.search(url)
        if not m:
            continue
        gid = m.group(1)
        if DEDUPE_GIDS:
            if gid in seen:
                continue
            seen.add(gid)
        gids.append(gid)

    with open(OUT_GIDS, "w", encoding="utf-8", newline="\n") as f:
        for gid in gids:
            f.write(gid + "\n")

    print(f"Wrote {OUT_URLS} ({len(items)} lines)")
    print(f"Wrote {OUT_GIDS} ({len(gids)} lines, dedupe={DEDUPE_GIDS})")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
