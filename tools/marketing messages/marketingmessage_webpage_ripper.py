#!/usr/bin/env python3
"""
rip_marketing_messages.py  (Python 3.9)

Inputs:
  - gids.txt (one GID per line)

Outputs:
  - marketingMessages.sql (CREATE TABLE + INSERTs with rewritten HTML)
  - ./marketing/<GID>/images/   (downloaded image assets)
  - ./marketing/<GID>/assets/   (downloaded css/js assets)
  - rip_marketing_messages.log  (logs)
  - rip_state.json              (resume state)

Resume behavior:
  - Tracks last_success_gid in rip_state.json
  - On restart, skips gids up to and including last_success_gid, then continues.
"""

import os
import re
import time
import json
import hashlib
import logging
from urllib.parse import urljoin, urlparse, unquote
from pathlib import Path

import requests
from bs4 import BeautifulSoup


BASE_PAGE = "https://steamstore-a.akamaihd.net/message/{gid}/"
OUT_SQL = "marketingMessages.sql"
GIDS_FILE = "gids.txt"
ROOT_DIR = Path("marketing")

LOG_FILE = "rip_marketing_messages.log"
STATE_FILE = "rip_state.json"

# Network tuning
TIMEOUT = 30
SLEEP_BETWEEN_GIDS_SEC = 0.2
USER_AGENT = "Mozilla/5.0 (compatible; MarketingMessageArchiver/1.1; +https://example.invalid)"


def setup_logging() -> None:
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s [%(levelname)s] %(message)s",
        handlers=[
            logging.FileHandler(LOG_FILE, encoding="utf-8"),
            logging.StreamHandler()
        ],
    )


def load_state() -> dict:
    if not os.path.exists(STATE_FILE):
        return {"last_success_gid": None}
    try:
        with open(STATE_FILE, "r", encoding="utf-8") as f:
            data = json.load(f)
        if not isinstance(data, dict):
            return {"last_success_gid": None}
        if "last_success_gid" not in data:
            data["last_success_gid"] = None
        return data
    except Exception as e:
        logging.warning("Failed to read state file %s: %s", STATE_FILE, e)
        return {"last_success_gid": None}


def save_state(state: dict) -> None:
    tmp = STATE_FILE + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(state, f, indent=2, sort_keys=True)
    os.replace(tmp, STATE_FILE)


def mysql_escape_string(s: str) -> str:
    return (
        s.replace("\\", "\\\\")
         .replace("\0", "\\0")
         .replace("\n", "\\n")
         .replace("\r", "\\r")
         .replace("\x1a", "\\Z")
         .replace("'", "\\'")
    )


def ensure_dir(p: Path) -> None:
    p.mkdir(parents=True, exist_ok=True)


def guess_filename_from_url(asset_url: str, default_ext: str = "") -> str:
    parsed = urlparse(asset_url)
    path = unquote(parsed.path or "")
    name = os.path.basename(path).strip()
    name = re.sub(r"[^\w.\-()+,=~!@#$%^&\[\]{}]+", "_", name)

    if not name or name in (".", ".."):
        h = hashlib.sha256(asset_url.encode("utf-8", errors="replace")).hexdigest()[:16]
        name = f"asset_{h}{default_ext}"

    if default_ext and "." not in name:
        name += default_ext

    if len(name) > 180:
        base, ext = os.path.splitext(name)
        h = hashlib.sha256(name.encode("utf-8", errors="replace")).hexdigest()[:10]
        name = f"{base[:160]}_{h}{ext}"

    return name


def download_file(session: requests.Session, url: str, out_path: Path) -> bool:
    try:
        if out_path.exists() and out_path.stat().st_size > 0:
            return True

        r = session.get(url, timeout=TIMEOUT, allow_redirects=True)
        r.raise_for_status()

        ensure_dir(out_path.parent)
        with open(out_path, "wb") as f:
            f.write(r.content)
        return True
    except Exception as e:
        logging.warning("Asset download failed: %s -> %s (%s)", url, out_path, e)
        return False


def normalize_asset_url(page_url: str, raw_url: str) -> str:
    raw_url = (raw_url or "").strip()
    if not raw_url:
        return ""

    low = raw_url.lower()
    if low.startswith("data:") or low.startswith("javascript:") or low.startswith("mailto:"):
        return ""

    if raw_url.startswith("//"):
        return "http:" + raw_url

    return urljoin(page_url, raw_url)


def parse_and_download_assets(session: requests.Session, gid: str, page_url: str, html: str) -> str:
    soup = BeautifulSoup(html, "html.parser")

    gid_dir = ROOT_DIR / gid
    images_dir = gid_dir / "images"
    assets_dir = gid_dir / "assets"
    ensure_dir(images_dir)
    ensure_dir(assets_dir)

    url_map = {}

    def handle_asset(abs_url: str, kind: str) -> str:
        if not abs_url:
            return ""

        if abs_url in url_map:
            return url_map[abs_url]

        if kind == "image":
            filename = guess_filename_from_url(abs_url)
            out_path = images_dir / filename
            rewritten = f"/marketing/{gid}/images/{filename}"
        else:
            filename = guess_filename_from_url(abs_url)
            out_path = assets_dir / filename
            rewritten = f"/marketing/{gid}/assets/{filename}"

        ok = download_file(session, abs_url, out_path)
        if ok:
            url_map[abs_url] = rewritten
            return rewritten

        url_map[abs_url] = abs_url
        return abs_url

    # <img src>
    for img in soup.find_all("img"):
        src = img.get("src", "")
        abs_url = normalize_asset_url(page_url, src)
        if abs_url:
            img["src"] = handle_asset(abs_url, "image")

    # <source src>, <source srcset>
    for source in soup.find_all("source"):
        src = source.get("src")
        if src:
            abs_url = normalize_asset_url(page_url, src)
            if abs_url:
                source["src"] = handle_asset(abs_url, "image")

        srcset = source.get("srcset")
        if srcset:
            parts = [p.strip() for p in srcset.split(",") if p.strip()]
            new_parts = []
            for p in parts:
                tokens = p.split()
                u = tokens[0]
                descriptor = " ".join(tokens[1:])
                abs_url = normalize_asset_url(page_url, u)
                new_u = handle_asset(abs_url, "image") if abs_url else u
                new_parts.append((new_u + (" " + descriptor if descriptor else "")).strip())
            source["srcset"] = ", ".join(new_parts)

    # CSS: <link rel=stylesheet href>
    for link in soup.find_all("link"):
        rel = " ".join(link.get("rel", [])).lower()
        if "stylesheet" in rel:
            href = link.get("href", "")
            abs_url = normalize_asset_url(page_url, href)
            if abs_url:
                link["href"] = handle_asset(abs_url, "asset")

    # JS: <script src>
    for script in soup.find_all("script"):
        src = script.get("src", "")
        if src:
            abs_url = normalize_asset_url(page_url, src)
            if abs_url:
                script["src"] = handle_asset(abs_url, "asset")

    rewritten_html = str(soup)

    # Replace any occurrences of already-downloaded absolute URLs with local ones
    for abs_url, local_url in url_map.items():
        if abs_url != local_url:
            rewritten_html = rewritten_html.replace(abs_url, local_url)

    return rewritten_html


def read_gids(path: str) -> list:
    gids = []
    with open(path, "r", encoding="utf-8", errors="replace") as f:
        for line in f:
            s = line.strip()
            if s:
                gids.append(s)

    # de-dupe preserving order
    seen = set()
    out = []
    for g in gids:
        if g not in seen:
            seen.add(g)
            out.append(g)
    return out


def compute_resume_slice(gids: list, last_success_gid: str) -> list:
    if not last_success_gid:
        return gids
    try:
        idx = gids.index(last_success_gid)
        return gids[idx + 1:]
    except ValueError:
        # If last_success_gid not in current list, just run all.
        return gids


def ensure_sql_header(sql_path: str) -> None:
    """
    If SQL file doesn't exist or is empty, write CREATE TABLE header.
    If it exists, we assume it's append-safe.
    """
    needs_header = (not os.path.exists(sql_path)) or (os.path.getsize(sql_path) == 0)
    if not needs_header:
        return

    with open(sql_path, "w", encoding="utf-8", errors="replace") as sql:
        sql.write("-- Autogenerated marketing message archive\n")
        sql.write("SET NAMES utf8mb4;\n\n")
        sql.write(
            "CREATE TABLE IF NOT EXISTS `marketingMessages` (\n"
            "  `GID` VARCHAR(32) NOT NULL,\n"
            "  `HTML` LONGTEXT NOT NULL,\n"
            "  PRIMARY KEY (`GID`)\n"
            ") CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n\n"
        )


def append_insert(sql_path: str, gid: str, html: str) -> None:
    esc_gid = mysql_escape_string(gid)
    esc_html = mysql_escape_string(html)
    with open(sql_path, "a", encoding="utf-8", errors="replace") as sql:
        sql.write(
            "INSERT INTO `marketingMessages` (`GID`, `HTML`) VALUES "
            f"('{esc_gid}', '{esc_html}') "
            "ON DUPLICATE KEY UPDATE `HTML`=VALUES(`HTML`);\n"
        )


def main():
    setup_logging()

    if not os.path.exists(GIDS_FILE):
        raise SystemExit(f"Missing {GIDS_FILE}")

    gids = read_gids(GIDS_FILE)
    if not gids:
        raise SystemExit("No GIDs found in gids.txt")

    state = load_state()
    last_success = state.get("last_success_gid")
    work = compute_resume_slice(gids, last_success)

    ensure_sql_header(OUT_SQL)

    logging.info("Loaded %d GIDs (unique).", len(gids))
    if last_success:
        logging.info("Resume enabled. last_success_gid=%s", last_success)
        logging.info("Remaining to process: %d", len(work))
    else:
        logging.info("No resume state. Processing all: %d", len(work))

    session = requests.Session()
    session.headers.update({"User-Agent": USER_AGENT})

    total = len(work)
    for i, gid in enumerate(work, 1):
        page_url = BASE_PAGE.format(gid=gid)
        logging.info("[%d/%d] Fetching %s", i, total, page_url)

        try:
            r = session.get(page_url, timeout=TIMEOUT, allow_redirects=True)
            r.raise_for_status()

            rewritten = parse_and_download_assets(session, gid, r.url, r.text)
            append_insert(OUT_SQL, gid, rewritten)

            # Save resume state only on success
            state["last_success_gid"] = gid
            save_state(state)

        except Exception as e:
            logging.exception("FAILED gid=%s url=%s error=%s", gid, page_url, e)
            # Still write a row so you can see it failed
            append_insert(OUT_SQL, gid, f"<!-- FAILED TO FETCH: {page_url} | {e} -->")

        time.sleep(SLEEP_BETWEEN_GIDS_SEC)

    logging.info("Done. SQL=%s Assets=%s State=%s Log=%s", OUT_SQL, str(ROOT_DIR), STATE_FILE, LOG_FILE)


if __name__ == "__main__":
    main()
