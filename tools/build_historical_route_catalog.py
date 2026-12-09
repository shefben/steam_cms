#!/usr/bin/env python3
"""Build the SteamPowered historical public-route catalogue.

Sources, in descending order of authority:
1. Wayback CDX observations cached by this script.
2. archived_steampowered/**/.downloaded.txt original URL manifests.
3. href/action attributes in archived HTML.
4. Archived page filenames.

The output contains normalized route shapes, not one row per product/thread ID.
No third-party packages are required.
"""

from __future__ import annotations

import argparse
import html
import json
import re
import time
from collections import defaultdict
from dataclasses import dataclass, field
from datetime import datetime
from html.parser import HTMLParser
from pathlib import Path
from typing import Iterable
from urllib.error import HTTPError, URLError
from urllib.parse import parse_qsl, quote, unquote, urlencode, urljoin, urlsplit, urlunsplit
from urllib.request import Request, urlopen


ROOT = Path(__file__).resolve().parents[1]
ARCHIVE_ROOT = ROOT / "archived_steampowered"
OUTPUT_ROOT = ROOT / "docs" / "historical_routes"
CACHE_ROOT = ROOT / "tools" / ".wayback_cdx_cache"
CDX_ENDPOINT = "https://web.archive.org/cdx/search/cdx"
USER_AGENT = "SteamCMS historical route inventory/1.0 (local preservation project)"

SPLIT_YEARS = {2002, 2003, 2005, 2006, 2007}
YEARS = tuple(range(2002, 2013))
SELECTOR_PARAMETERS = {"area", "action", "do", "mode", "view"}
PARAMETER_NAME_PATTERN = re.compile(r"^[A-Za-z_][A-Za-z0-9_.-]{0,63}$")

ASSET_EXTENSIONS = {
    ".7z", ".avi", ".bmp", ".bz2", ".cab", ".css", ".dll", ".dmg", ".doc",
    ".eot", ".exe", ".flv", ".gif", ".gz", ".ico", ".jar", ".jpeg", ".jpg",
    ".js", ".map", ".mid", ".mov", ".mp3", ".mp4", ".mpeg", ".mpg", ".msi",
    ".ogg", ".otf", ".pdf", ".png", ".ppt", ".rar", ".rtf", ".svg", ".swf",
    ".tar", ".tga", ".tif", ".tiff", ".ttf", ".txt", ".wav", ".webm", ".webp",
    ".wmf", ".wmv", ".woff", ".woff2", ".xls", ".xml", ".zip",
}
ASSET_DIRECTORIES = {
    "css", "fonts", "gfx", "image", "images", "img", "javascript", "js", "media",
    "public", "scripts", "sounds", "styles", "video", "videos",
}
PAGE_EXTENSIONS = {"", ".asp", ".aspx", ".cgi", ".htm", ".html", ".jsp", ".php", ".shtml"}


@dataclass(frozen=True)
class EraWindow:
    key: str
    year: int
    label: str
    start: str
    end: str


@dataclass
class Observation:
    window_key: str
    url: str
    source: str
    timestamp: str = ""
    status_code: str = ""
    mime_type: str = ""


@dataclass
class ParameterEvidence:
    values: set[str] = field(default_factory=set)
    present_count: int = 0


@dataclass
class RouteEvidence:
    window_key: str
    category: str
    subcategory: str
    host: str
    normalized_path: str
    selectors: tuple[tuple[str, str], ...]
    parameter_names: tuple[str, ...]
    path_variants: set[str] = field(default_factory=set)
    examples: set[str] = field(default_factory=set)
    sources: set[str] = field(default_factory=set)
    statuses: set[str] = field(default_factory=set)
    parameters: dict[str, ParameterEvidence] = field(default_factory=dict)


def era_windows() -> list[EraWindow]:
    windows: list[EraWindow] = []
    for year in YEARS:
        if year in SPLIT_YEARS:
            windows.append(EraWindow(f"{year}_early", year, f"{year} early / v1", f"{year}0101", f"{year}0630"))
            windows.append(EraWindow(f"{year}_late", year, f"{year} late / v2", f"{year}0701", f"{year}1231"))
        else:
            windows.append(EraWindow(str(year), year, str(year), f"{year}0101", f"{year}1231"))
    return windows


WINDOWS = era_windows()
WINDOW_BY_KEY = {window.key: window for window in WINDOWS}

# The domain-wide early-2006 index repeatedly times out. These narrower queries
# cover the known public hosts and the /v2 storefront prefix without asking CDX
# to scan the entire steampowered.com SURT range in one request.
CDX_TARGETED_QUERIES: dict[str, tuple[str, ...]] = {
    "2006_early": (
        "steampowered.com/*",
        "steampowered.com/index.php*",
        "steampowered.com/v/index.php*",
        "www.steampowered.com/*",
        "www.steampowered.com/index.php*",
        "www.steampowered.com/v/index.php*",
        "storefront.steampowered.com/*",
        "storefront.steampowered.com/v/index.php*",
        "storefront.steampowered.com/v2/*",
        "storefront.steampowered.com/v2/index.php*",
        "forums.steampowered.com/*",
        "forums.steampowered.com/forums/index.php*",
        "forums.steampowered.com/forums/showthread.php*",
        "forums.steampowered.com/forums/forumdisplay.php*",
        "forums.steampowered.com/forums/member.php*",
        "forums.steampowered.com/forums/search.php*",
        "forums.steampowered.com/forums/faq.php*",
        "forums.steampowered.com/forums/register.php*",
        "forums.steampowered.com/forums/login.php*",
        "support.steampowered.com/*",
        "support.steampowered.com/index.php*",
        "cafe.steampowered.com/*",
        "cafe.steampowered.com/index.php*",
        "cafesupport.steampowered.com/*",
        "cafesupport.steampowered.com/index.php*",
        "store.steampowered.com/*",
        "store.steampowered.com/index.php*",
    ),
}


class LinkParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.links: list[str] = []
        self.base_href: str | None = None

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        values = {name.lower(): value for name, value in attrs if value is not None}
        if tag.lower() == "base" and values.get("href"):
            self.base_href = values["href"]
        for name in ("href", "action"):
            value = values.get(name)
            if value:
                self.links.append(value.strip())


def window_for_archive_path(path: Path) -> str | None:
    try:
        relative = path.relative_to(ARCHIVE_ROOT)
    except ValueError:
        return None
    match = re.match(r"(200[2-9]|201[0-2])", relative.parts[0])
    if not match:
        return None
    year = int(match.group(1))
    parts = {part.lower() for part in relative.parts[1:4]}
    if year in SPLIT_YEARS:
        if "v1" in parts:
            return f"{year}_early"
        if "v2" in parts:
            return f"{year}_late"
        return f"{year}_early"
    return str(year)


def guess_host(path: Path, year: int) -> str:
    parts = [part.lower() for part in path.parts]
    joined = "/".join(parts)
    if "storefront" in parts:
        return "storefront.steampowered.com"
    if "store" in parts and year >= 2008:
        return "store.steampowered.com"
    if "forum" in joined and year >= 2006:
        return "forums.steampowered.com"
    if "cafe" in joined:
        return "cafe.steampowered.com"
    if "support" in joined and year >= 2006:
        return "support.steampowered.com"
    return "www.steampowered.com"


def archive_file_route(path: Path) -> str | None:
    try:
        relative = path.relative_to(ARCHIVE_ROOT)
    except ValueError:
        return None
    parts = list(relative.parts)
    if not parts or not re.match(r"200[2-9]|201[0-2]", parts[0]):
        return None
    parts = parts[1:]
    if parts and parts[0].lower() in {"v1", "v2"}:
        parts = parts[1:]
    if not parts or any(part.lower().endswith("_files") for part in parts):
        return None
    name = parts[-1]
    suffix = Path(name).suffix.lower()
    if suffix not in PAGE_EXTENSIONS:
        return None
    if name.lower() in {"index.html", "index.htm", "index.php"}:
        parts = parts[:-1]
        path_value = "/" + "/".join(parts) + ("/" if parts else "")
    else:
        path_value = "/" + "/".join(parts)
    path_value = path_value.replace("\\", "/")
    path_value = re.sub(r"(?i)(index\.php)_", r"\1?", path_value, count=1)
    return path_value


def normalize_url(raw: str, base: str | None = None) -> str | None:
    value = html.unescape(raw.strip().strip("\"'"))
    if not value or value.startswith(("#", "javascript:", "mailto:", "steam:", "about:")):
        return None
    wayback = re.match(r"https?://web\.archive\.org/web/\d+[^/]*/(https?://.+)", value, re.I)
    if wayback:
        value = wayback.group(1)
    relative_wayback = re.match(r"/web/\d+[^/]*/(https?:/+.+)", value, re.I)
    if relative_wayback:
        value = re.sub(r"^(https?):/+", r"\1://", relative_wayback.group(1), count=1, flags=re.I)
    if value.startswith("//"):
        value = "http:" + value
    if base:
        value = urljoin(base, value)
    if any(character in unquote(value) for character in ("<", ">", "\r", "\n")):
        return None
    split = urlsplit(value)
    if not split.hostname:
        return None
    host = split.hostname.lower().rstrip(".")
    if host != "steampowered.com" and not host.endswith(".steampowered.com"):
        return None
    path_value = split.path or "/"
    path_value = re.sub(r"/{2,}", "/", path_value)
    query = split.query.replace(";", "&")
    return urlunsplit(("http", host, path_value, query, ""))


def is_page_url(url: str) -> bool:
    split = urlsplit(url)
    path_value = unquote(split.path)
    lower = path_value.lower()
    if any(part in ASSET_DIRECTORIES for part in lower.split("/") if part):
        if not any(token in lower for token in ("/media/", "/video/", "/image.php", "/view_image")):
            return False
    suffix = Path(lower.rstrip("/")).suffix
    if suffix in ASSET_EXTENSIONS:
        return lower.endswith(("rss.xml", "rss2.xml", "feed.xml", "sitemap.xml"))
    return suffix in PAGE_EXTENSIONS or not suffix


def archive_observations() -> list[Observation]:
    observations: list[Observation] = []
    for path in ARCHIVE_ROOT.rglob("*"):
        if not path.is_file():
            continue
        window_key = window_for_archive_path(path)
        if not window_key:
            continue
        year = WINDOW_BY_KEY[window_key].year
        if path.name.lower() == ".downloaded.txt":
            try:
                lines = path.read_text(encoding="utf-8", errors="ignore").splitlines()
            except OSError:
                continue
            for line in lines:
                normalized = normalize_url(line)
                if normalized and is_page_url(normalized):
                    observations.append(Observation(window_key, normalized, "download-manifest"))
            continue
        if path.suffix.lower() not in {".htm", ".html", ".php"}:
            continue
        route = archive_file_route(path)
        host = guess_host(path, year)
        route_is_literal = bool(route) and not any(character.isspace() for character in route or "")
        if route and route_is_literal:
            normalized = normalize_url(f"http://{host}{route}")
            if normalized and is_page_url(normalized):
                observations.append(Observation(window_key, normalized, "archive-file"))
        try:
            source = path.read_text(encoding="utf-8", errors="ignore")
        except OSError:
            continue
        parser = LinkParser()
        try:
            parser.feed(source)
        except Exception:
            pass
        base = parser.base_href or f"http://{host}{route if route_is_literal else '/'}"
        for link in parser.links:
            normalized = normalize_url(link, base)
            if normalized and is_page_url(normalized):
                observations.append(Observation(window_key, normalized, "archive-link"))
    return observations


def cache_path(window: EraWindow) -> Path:
    return CACHE_ROOT / f"{window.key}.json"


def query_cdx(window: EraWindow, limit: int, delay: float, force: bool, retry_error: bool = False) -> dict:
    path = cache_path(window)
    targeted_queries = CDX_TARGETED_QUERIES.get(window.key)
    cached: dict | None = None
    cached_rows: list[dict] = []
    completed_requests: list[dict] = []
    pending_patterns = list(targeted_queries or ())
    if path.exists() and not force:
        cached = json.loads(path.read_text(encoding="utf-8"))
        if not retry_error:
            return cached
        if targeted_queries:
            completed_requests = list(cached.get("requests", []))
            completed_patterns = {
                str(item.get("pattern", "")) for item in completed_requests
            }
            pending_patterns = [
                pattern for pattern in targeted_queries
                if pattern not in completed_patterns
            ]
            if not pending_patterns:
                return cached
            cached_rows = list(cached.get("rows", []))
        elif not cached.get("error"):
            return cached

    if targeted_queries:
        # A low discovery limit is useful for ordinary era windows, but it cuts
        # off early-2006 storefront query permutations before their route
        # families can be observed. Five thousand covers the known /v2 index.
        request_limit = max(limit, 5000)
        query_specs = [(pattern, False) for pattern in pending_patterns]
        mode = "targeted_fallback"
    else:
        request_limit = limit
        query_specs = [("steampowered.com", True)]
        mode = "domain"

    result: dict = {
        "window": window.key,
        "queried_at": datetime.utcnow().replace(microsecond=0).isoformat() + "Z",
        "request": str(cached.get("request", "")) if cached else "",
        "limit": request_limit,
        "rows": [],
        "error": None,
        "mode": mode,
        "requests": completed_requests,
    }
    rows_by_key: dict[tuple[str, str, str], dict] = {
        (
            str(row.get("timestamp", "")),
            str(row.get("original", "")),
            str(row.get("statuscode", "")),
        ): row
        for row in cached_rows
    }

    for pattern, domain_match in query_specs:
        parameters = {
            "url": pattern,
            "from": window.start,
            "to": window.end,
            "output": "json",
            "fl": "timestamp,original,statuscode,mimetype,digest",
            "collapse": "urlkey",
            "limit": str(request_limit),
        }
        if domain_match:
            parameters["matchType"] = "domain"
        else:
            # Successful documents are what the route catalogue needs. Asset
            # extensions are discarded later by is_page_url().
            parameters["filter"] = "statuscode:200"

        uri = CDX_ENDPOINT + "?" + urlencode(parameters)
        if not result["request"]:
            result["request"] = uri
        request_result: dict = {
            "pattern": pattern,
            "request": uri,
            "returned_rows": 0,
            "truncated": False,
            "error": None,
        }

        max_attempts = 2 if targeted_queries else 3
        for attempt in range(1, max_attempts + 1):
            try:
                request = Request(uri, headers={"User-Agent": USER_AGENT, "Accept": "application/json"})
                with urlopen(request, timeout=55) as response:
                    payload = json.loads(response.read().decode("utf-8", errors="replace"))
                headings = payload[0] if payload else []
                request_rows = [dict(zip(headings, row)) for row in payload[1:]]
                request_result["returned_rows"] = len(request_rows)
                request_result["truncated"] = len(request_rows) >= request_limit
                for row in request_rows:
                    row_key = (
                        str(row.get("timestamp", "")),
                        str(row.get("original", "")),
                        str(row.get("statuscode", "")),
                    )
                    rows_by_key[row_key] = row
                break
            except (HTTPError, URLError, TimeoutError, OSError, json.JSONDecodeError) as exc:
                request_result["error"] = f"attempt {attempt}: {exc}"
                if attempt < max_attempts:
                    time.sleep(min(30.0, delay * (2 ** attempt)))

        result["requests"].append(request_result)
        time.sleep(delay)

    result["rows"] = list(rows_by_key.values())
    result["truncated"] = any(item["truncated"] for item in result["requests"])
    failures = [item for item in result["requests"] if item["error"]]
    if failures and not result["rows"]:
        result["error"] = "; ".join(
            f"{item['pattern']}: {item['error']}" for item in failures
        )
    if targeted_queries:
        result["coverage"] = (
            "Targeted host/prefix fallback after the domain-wide early-2006 "
            "query timed out; successful query results are merged and deduplicated."
        )
        result["fallback_errors"] = failures

    CACHE_ROOT.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(result, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    return result


def cdx_observations(results: Iterable[dict]) -> list[Observation]:
    observations: list[Observation] = []
    for result in results:
        window_key = result["window"]
        for row in result.get("rows", []):
            normalized = normalize_url(str(row.get("original", "")))
            if normalized and is_page_url(normalized):
                observations.append(Observation(
                    window_key=window_key,
                    url=normalized,
                    source="wayback-cdx",
                    timestamp=str(row.get("timestamp", "")),
                    status_code=str(row.get("statuscode", "")),
                    mime_type=str(row.get("mimetype", "")),
                ))
    return observations


def query_pairs(url: str) -> list[tuple[str, str]]:
    query = html.unescape(urlsplit(url).query).replace(";", "&")
    pairs = [(unquote(name), unquote(value)) for name, value in parse_qsl(query, keep_blank_values=True)]
    return [(name, value) for name, value in pairs if PARAMETER_NAME_PATTERN.fullmatch(name)]


def classify(host: str, path_value: str, pairs: list[tuple[str, str]]) -> tuple[str, str]:
    lower = path_value.lower()
    values = {name.lower(): value.lower() for name, value in pairs}
    area = values.get("area", "")
    joined = " ".join((host, lower, area, values.get("action", ""), values.get("mode", ""), " ".join(values.values())))
    if "forum" in host or area in {"forum", "forums"} or any(token in joined for token in ("showthread", "forumdisplay", "memberlist", "private.php", "newreply", "newthread", "viewtopic", "viewforum")):
        if any(token in joined for token in ("showthread", "viewtopic", "thread")):
            return "forum", "thread"
        if any(token in joined for token in ("member", "profile", "user")):
            return "forum", "member/profile"
        if "search" in joined:
            return "forum", "search"
        if any(token in joined for token in ("login", "register", "lostpassword")):
            return "forum", "account"
        if any(token in joined for token in ("private", "message")):
            return "forum", "private messages"
        return "forum", "index/board"
    if any(token in host for token in ("store.", "storefront.", "checkout.")) or any(
        token in lower for token in ("/store", "/app/", "/sub/", "/package/", "/freestuff", "/genre/", "/publisher/", "/developer/")
    ) or area in {
        "all", "app", "browse", "cart", "category", "find", "free", "game", "media", "package",
        "pub", "search", "store", "sub",
    }:
        store_category = "store" if host.startswith(("store.", "checkout.", "login.")) else "storefront"
        if any(token in joined for token in ("checkout", "cart", "purchase", "payment", "transaction")):
            return store_category, "cart/checkout"
        if any(token in joined for token in ("agecheck", "agegate")):
            return store_category, "age gate"
        if any(token in joined for token in ("demo", "demos")):
            return store_category, "demos"
        if any(token in joined for token in ("freestuff", "free", "mods")):
            return store_category, "free stuff/mods"
        if any(token in joined for token in ("package", "/sub/", "subscription")):
            return store_category, "package/subscription"
        if any(token in joined for token in ("/app/", "game", "product")) or area == "app":
            return store_category, "game/app"
        if "search" in joined:
            return store_category, "search"
        if any(token in joined for token in ("browse", "catalog", "allgames", "games")):
            return store_category, "browse/catalog"
        if any(token in joined for token in ("genre", "category")):
            return store_category, "genre/category"
        if any(token in joined for token in ("developer", "publisher")):
            return store_category, "developer/publisher"
        if any(token in joined for token in ("media", "screenshot", "video", "image")):
            return store_category, "media/gallery"
        if "news" in joined:
            return store_category, "app/store news"
        return store_category, "home/other"
    if any(token in joined for token in ("cafe", "cybercafe")):
        if any(token in joined for token in ("signup", "register", "apply")):
            return "cafe", "signup/application"
        if any(token in joined for token in ("support", "faq")):
            return "cafe", "support"
        return "cafe", "home/program"
    if any(token in joined for token in ("contentserver", "content_server", "stats", "statistics", "survey", "status")):
        if "content" in joined and "server" in joined:
            return "statistics", "content servers"
        if "survey" in joined:
            return "statistics", "survey"
        if "stats" in joined or "statistics" in joined:
            return "statistics", "game/platform statistics"
        return "status", "network status"
    if any(token in joined for token in ("faq", "knowledgebase", "kb_article")):
        return "faq", "faq/knowledge base"
    if any(token in joined for token in ("support", "help", "custhelp", "troubleshoot", "ticket")):
        if any(token in joined for token in ("contact", "email", "ticket", "submit")):
            return "support", "contact/ticket"
        if any(token in joined for token in ("account", "login", "password")):
            return "support", "account"
        return "support", "home/article"
    if any(token in joined for token in ("download", "getsteam", "install", "betasignup", "autoupdate", "client")):
        return "downloads", "client/beta/update"
    if any(token in joined for token in ("news", "rss", "press")):
        if any(token in joined for token in ("article", "detail")) or any(name.lower() in {"id", "newsid"} for name, _ in pairs):
            return "news", "article"
        if "rss" in joined or lower.endswith(".xml"):
            return "news", "feed"
        return "news", "index/archive"
    if any(token in joined for token in ("marketing", "promo", "preload", "holiday", "special")):
        return "marketing/campaign", "landing page"
    if any(token in joined for token in ("tourney", "tournament", "contest")):
        return "tournament/contest", "calendar/signup/rules"
    if any(token in joined for token in ("legal", "agreement", "privacy", "eula", "terms")):
        return "legal", "agreement/policy"
    if lower in {"/", "/index.htm", "/index.html", "/index.php"} and not pairs:
        return "general", "home"
    if any(token in joined for token in ("games", "features", "about")):
        return "general", "games/features/about"
    return "general", "other"


def infer_type(values: set[str], name: str = "") -> str:
    nonempty = {value for value in values if value != ""}
    if not nonempty:
        return "empty flag/string"
    if name.lower() in SELECTOR_PARAMETERS:
        return "enum/string"
    if {value.lower() for value in nonempty} <= {"0", "1", "false", "true", "no", "yes"}:
        return "boolean"
    if all(re.fullmatch(r"-?\d+", value) for value in nonempty):
        return "integer"
    if all(re.fullmatch(r"-?\d+(?:\.\d+)", value) for value in nonempty):
        return "decimal"
    if all(re.fullmatch(r"\d{4}-?\d{2}-?\d{2}", value) for value in nonempty):
        return "date"
    if len(nonempty) <= 12 and all(len(value) <= 40 for value in nonempty):
        return "enum/string"
    return "string"


def build_routes(observations: Iterable[Observation]) -> dict[tuple, RouteEvidence]:
    routes: dict[tuple, RouteEvidence] = {}
    seen_observations: set[tuple[str, str]] = set()
    for observation in observations:
        dedupe_key = (observation.window_key, observation.url)
        if dedupe_key in seen_observations:
            continue
        seen_observations.add(dedupe_key)
        split = urlsplit(observation.url)
        pairs = query_pairs(observation.url)
        selectors = tuple(sorted(
            (name.lower(), value.lower())
            for name, value in pairs
            if name.lower() in SELECTOR_PARAMETERS and value
        ))
        parameter_names = tuple(sorted({name.lower() for name, _ in pairs}))
        category, subcategory = classify(split.hostname or "", split.path or "/", pairs)
        normalized_path = (split.path or "/").lower()
        key = (
            observation.window_key, category, subcategory, (split.hostname or "").lower(),
            normalized_path, selectors, parameter_names,
        )
        evidence = routes.get(key)
        if evidence is None:
            evidence = RouteEvidence(
                observation.window_key, category, subcategory, (split.hostname or "").lower(),
                normalized_path, selectors, parameter_names,
            )
            routes[key] = evidence
        evidence.path_variants.add(split.path or "/")
        evidence.examples.add(observation.url)
        evidence.sources.add(observation.source)
        if observation.status_code:
            evidence.statuses.add(observation.status_code)
        values_by_name: dict[str, list[str]] = defaultdict(list)
        for name, value in pairs:
            values_by_name[name.lower()].append(value)
        for name in parameter_names:
            item = evidence.parameters.setdefault(name, ParameterEvidence())
            item.present_count += 1
            item.values.update(values_by_name.get(name, []))
    return routes


def md_escape(value: str) -> str:
    return value.replace("|", "\\|").replace("\n", " ")


def safe_example_value(name: str, value: str) -> str:
    lowered = name.lower()
    if lowered in {"auth", "hash", "key", "pass", "passwd", "password", "s", "session", "sessionid", "sid", "signature", "token"}:
        return "<opaque-token>" if value else ""
    if re.fullmatch(r"[^@\s]+@[^@\s]+\.[^@\s]+", value):
        return "<email>"
    if len(value) > 80:
        return "<long-string>"
    if len(value.split()) >= 4:
        return "<free-text>"
    return value


def safe_example_url(url: str) -> str:
    split = urlsplit(url)
    pairs = query_pairs(url)
    safe_query = urlencode([(name, safe_example_value(name, value)) for name, value in pairs])
    return urlunsplit((split.scheme, split.netloc, split.path, safe_query, ""))


def route_display(evidence: RouteEvidence) -> str:
    selector = "&".join(f"{name}={value}" for name, value in evidence.selectors)
    return evidence.normalized_path + (f"?{selector}" if selector else "")


def parameter_summary(evidence: RouteEvidence) -> str:
    if not evidence.parameters:
        return "—"
    parts: list[str] = []
    for name in sorted(evidence.parameters):
        item = evidence.parameters[name]
        value_type = infer_type(item.values, name)
        values = sorted(item.values, key=lambda value: (len(value), value.lower(), value))
        safe_values = [safe_example_value(name, value) for value in values[:3]]
        examples = ", ".join(f"`{md_escape(value)}`" for value in safe_values) or "empty"
        suffix = f"; {len(values)} values" if len(values) > 3 else ""
        parts.append(f"`{name}`: {value_type}; e.g. {examples}{suffix}")
    return "<br>".join(parts)


def write_year_docs(routes: dict[tuple, RouteEvidence]) -> dict[int, dict[str, int]]:
    counts: dict[int, dict[str, int]] = defaultdict(lambda: defaultdict(int))
    by_window: dict[str, list[RouteEvidence]] = defaultdict(list)
    for evidence in routes.values():
        by_window[evidence.window_key].append(evidence)
        counts[WINDOW_BY_KEY[evidence.window_key].year][evidence.category] += 1
    OUTPUT_ROOT.mkdir(parents=True, exist_ok=True)
    for year in YEARS:
        windows = [window for window in WINDOWS if window.year == year]
        lines = [
            f"# SteamPowered historical routes: {year}",
            "",
            "Generated route shapes are deduplicated by host, case-insensitive path, selector values, and parameter-name set. Product IDs, thread IDs, and other variable values are examples rather than separate routes.",
            "",
            "Sources: Wayback CDX sample, archived download manifests, archived page links/forms, and archived page filenames.",
            "",
        ]
        for window in windows:
            lines.extend([f"## {window.label}", ""])
            items = sorted(by_window.get(window.key, []), key=lambda item: (
                item.category, item.subcategory, item.host, item.normalized_path, item.selectors, item.parameter_names
            ))
            if not items:
                lines.extend(["No page-route observations were recovered.", ""])
                continue
            grouped: dict[tuple[str, str], list[RouteEvidence]] = defaultdict(list)
            for item in items:
                grouped[(item.category, item.subcategory)].append(item)
            for (category, subcategory), group_items in grouped.items():
                lines.extend([
                    f"### {category}: {subcategory}",
                    "",
                    "| Host | Path/page selector | URL variable contract | Path/case variants | Example | Evidence |",
                    "|---|---|---|---|---|---|",
                ])
                for item in group_items:
                    variants = sorted(item.path_variants)
                    variant_text = ", ".join(f"`{md_escape(value)}`" for value in variants[:5])
                    if len(variants) > 5:
                        variant_text += f"; {len(variants)} total"
                    example = safe_example_url(sorted(item.examples, key=lambda value: (len(value), value))[0])
                    lines.append(
                        f"| `{md_escape(item.host)}` | `{md_escape(route_display(item))}` | "
                        f"{parameter_summary(item)} | {variant_text} | `{md_escape(example)}` | "
                        f"{', '.join(sorted(item.sources))} |"
                    )
                lines.append("")
        (OUTPUT_ROOT / f"{year}.md").write_text("\n".join(lines).rstrip() + "\n", encoding="utf-8")
    return counts


def write_parameter_reference(routes: dict[tuple, RouteEvidence]) -> None:
    aggregate: dict[str, ParameterEvidence] = {}
    route_count: dict[str, int] = defaultdict(int)
    for route in routes.values():
        for name, item in route.parameters.items():
            target = aggregate.setdefault(name, ParameterEvidence())
            target.values.update(item.values)
            target.present_count += item.present_count
            route_count[name] += 1
    lines = [
        "# Historical URL parameter reference",
        "",
        "Types are inferred from observed values. `enum/string` means the observed set was small; it is not automatically a permanent validation allow-list.",
        "",
        "| Parameter | Inferred type | Route shapes | Example values | Distinct observed values |",
        "|---|---|---:|---|---:|",
    ]
    for name in sorted(aggregate):
        item = aggregate[name]
        values = sorted(item.values, key=lambda value: (len(value), value.lower(), value))
        safe_values = [safe_example_value(name, value) for value in values[:8]]
        examples = ", ".join(f"`{md_escape(value)}`" for value in safe_values) or "empty"
        lines.append(
            f"| `{md_escape(name)}` | {infer_type(item.values, name)} | {route_count[name]} | {examples} | {len(values)} |"
        )
    (OUTPUT_ROOT / "PARAMETERS.md").write_text("\n".join(lines) + "\n", encoding="utf-8")


def write_cdx_report(results: list[dict]) -> None:
    lines = [
        "# Wayback CDX query report",
        "",
        "Each era window was queried separately. CDX results are a discovery sample because broad Steam store/forum indexes time out or span hundreds of index pages; the local archive manifests provide the exhaustive project-local complement.",
        "",
        "| Era window | Mode | Returned rows | Page URLs accepted | Probes | Failed probes | Limit reached | Error | Request |",
        "|---|---|---:|---:|---:|---:|---|---|---|",
    ]
    for result in results:
        page_count = 0
        for row in result.get("rows", []):
            normalized = normalize_url(str(row.get("original", "")))
            if normalized and is_page_url(normalized):
                page_count += 1
        requests = result.get("requests", [])
        probe_count = len(requests) or 1
        failed_probes = sum(1 for item in requests if item.get("error"))
        mode = str(result.get("mode", "domain")).replace("_", " ")
        lines.append(
            f"| `{result['window']}` | {md_escape(mode)} | {len(result.get('rows', []))} | {page_count} | "
            f"{probe_count} | {failed_probes} | {'yes' if result.get('truncated') else 'no'} | "
            f"{md_escape(result.get('error') or '—')} | "
            f"[CDX]({result['request']}) |"
        )
    for result in results:
        requests = result.get("requests", [])
        if len(requests) <= 1:
            continue
        lines.extend([
            "",
            f"## `{result['window']}` targeted probe detail",
            "",
            "| URL pattern | Returned rows | Limit reached | Status | Request |",
            "|---|---:|---|---|---|",
        ])
        for item in requests:
            status = md_escape(item.get("error") or "ok")
            lines.append(
                f"| `{md_escape(str(item.get('pattern', '')))}` | "
                f"{int(item.get('returned_rows', 0))} | "
                f"{'yes' if item.get('truncated') else 'no'} | {status} | "
                f"[CDX]({item.get('request', '')}) |"
            )

    lines.extend([
        "",
        "A row marked **Limit reached** requires future targeted CDX expansion before claiming Internet-wide capture completeness. Failed probes mean CDX timed out or rejected that prefix, not that the route family was absent. The route catalogue remains complete for the repository's archived corpus.",
    ])
    (OUTPUT_ROOT / "CDX_REPORT.md").write_text("\n".join(lines) + "\n", encoding="utf-8")


def write_host_prefix_report() -> None:
    lines = [
        "# Historical hosts, prefixes, and redirects",
        "",
        "Host and prefix selection occurs before ordinary page-route matching. These observations must not be flattened into one current hostname.",
        "",
        "## Verified redirect targets",
        "",
        "Targets were read from Wayback replay `Location` headers for the cited capture.",
        "",
        "| Era | Source | Status | Captured target | Evidence |",
        "|---|---|---:|---|---|",
        "| 2006 late | `storefront.steampowered.com/` | 302 | `storefront.steampowered.com/v/index.php` | 2006-09-09 replay header |",
        "| 2007 early | `www.steampowered.com/` | 302 | `www.steampowered.com/v/index.php` | 2007-01-01 replay header |",
        "| 2007 late | `www.steampowered.com/` | 302 | `www.steampowered.com/v/index.php` | 2007-07-01 replay header |",
        "| 2008 | `www.steampowered.com/` | 302 | `www.steampowered.com/v/index.php` | 2008-01-02 replay header |",
        "| 2010 | `www.steampowered.com/` | 301 | `store.steampowered.com/` | 2010-01-05 replay header |",
        "| 2011 | `www.steampowered.com/` | 301 | `store.steampowered.com/` | 2011-01-13 replay header |",
        "",
        "## CDX prefix observations",
        "",
        "| Host/path | Observation | Interpretation |",
        "|---|---|---|",
        "| `storefront.steampowered.com/` | 403 captures from September 2004 through May 2005; 200 from August 2005 through July 2006; 302 from September 2006 into 2007 | The hostname existed before it became generally browsable, then later redirected to a versioned prefix |",
        "| `storefront.steampowered.com/v2/` | Repeated 200 captures beginning 2005-10-16 | `/v2/` is a directly addressable late-2005 storefront version, not merely a cosmetic alias |",
        "| `www.steampowered.com/v/` | Repeated 200 captures beginning September 2006 and continuing through 2007 | `/v/` is a real site/store shell prefix and must be routed internally without discarding the remaining path/query |",
        "| `www.steampowered.com/v2/` | Exact CDX probe returned 503 | Preserve local archive evidence; do not infer absence from this failed query |",
        "| `www.steampowered.com/v3/` | Exact probe returned no rows | Treat as unconfirmed unless local archive evidence maps a route |",
        "| `www.steampowered.com/v4/` | 200 captures from May through November 2008 | `/v4/` is an addressable 2008 shell prefix |",
        "| `store.steampowered.com/` | 200 captures beginning May 2007 | The dedicated Store hostname overlaps the older storefront/main-site routes before becoming the later canonical destination |",
        "",
        "## Router requirements",
        "",
        "1. Match the original host and capture-era window first.",
        "2. Match the longest known prefix (`/v4`, `/v3`, `/v2`, `/v`, `/storefront`, `/store`) before the page path.",
        "3. Preserve path case and query parameters while matching case-insensitively only where archive evidence proves IIS/Apache behavior allowed it.",
        "4. Store redirects with source host, source path, date window, status code, destination host/path, and query-preservation policy.",
        "5. Do not redirect all historical hosts to the current Store hostname. Some roots rendered directly and some redirected only during later windows.",
        "6. Keep `/v2/` and similar version prefixes available even when a theme is selected administratively; old external links must remain valid.",
        "",
        "## Targeted CDX queries",
        "",
        "- [Storefront root](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fstorefront.steampowered.com%2F&from=2004&to=2009&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)",
        "- [Storefront `/v2/`](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fstorefront.steampowered.com%2Fv2%2F&from=2004&to=2009&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)",
        "- [Main `/v/`](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fwww.steampowered.com%2Fv%2F&from=2004&to=2009&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)",
        "- [Main `/v4/`](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fwww.steampowered.com%2Fv4%2F&from=2004&to=2010&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)",
        "- [Store root](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fstore.steampowered.com%2F&from=2006&to=2012&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)",
    ]
    (OUTPUT_ROOT / "HOSTS_AND_PREFIXES.md").write_text("\n".join(lines) + "\n", encoding="utf-8")


def write_index(routes: dict[tuple, RouteEvidence], counts: dict[int, dict[str, int]], cdx_results: list[dict]) -> None:
    htaccess = (ROOT / ".htaccess").read_text(encoding="utf-8", errors="ignore")
    rewrite_count = sum(1 for line in htaccess.splitlines() if line.strip().lower().startswith("rewriterule"))
    hosts = sorted({route.host for route in routes.values()})
    lines = [
        "# SteamPowered historical URL catalogue",
        "",
        "## Scope",
        "",
        "This catalogue covers public page-route shapes observed from 2002 through 2012. It excludes static assets and collapses variable identifiers such as app IDs and thread IDs into typed parameters.",
        "",
        "The repository's archived corpus is exhaustively scanned. Wayback CDX is queried once per era window as a discovery/validation sample; CDX saturation and failures are recorded rather than hidden.",
        "",
        "## Era references",
        "",
    ]
    for year in YEARS:
        total = sum(counts[year].values())
        lines.append(f"- [{year}](./{year}.md): {total} normalized route shapes")
    lines.extend([
        "- [URL parameter reference](./PARAMETERS.md)",
        "- [Historical hosts, prefixes, and redirects](./HOSTS_AND_PREFIXES.md)",
        "- [Wayback CDX query report](./CDX_REPORT.md)",
        "",
        "## Observed hostnames",
        "",
    ])
    lines.extend(f"- `{host}`" for host in hosts)
    lines.extend([
        "",
        "Hostnames and prefixes are retained as compatibility inputs. `steampowered.com`, `www.steampowered.com`, `storefront.steampowered.com`, `store.steampowered.com`, and paths such as `/v`, `/v2`, `/v3`, and `/v4` must not be merged until their date/theme behavior is mapped.",
        "",
        "## Category totals by year",
        "",
        "| Year | Route shapes | Categories |",
        "|---|---:|---|",
    ])
    for year in YEARS:
        categories = counts[year]
        summary = ", ".join(f"{name}: {value}" for name, value in sorted(categories.items()))
        lines.append(f"| {year} | {sum(categories.values())} | {summary} |")
    lines.extend([
        "",
        "## Rebuilt routing architecture",
        "",
        f"The current root `.htaccess` contains {rewrite_count} individual `RewriteRule` directives. The rebuild should reduce `.htaccess` to a front-controller handoff plus rules for real static files. Historical compatibility belongs in application routing data and typed route definitions:",
        "",
        "1. `LegacyHostMiddleware` records the original host and maps approved host aliases without discarding it.",
        "2. `LegacyPrefixResolver` interprets dated `/v`, `/v2`, `/v3`, `/v4`, `/store`, and `/storefront` prefixes.",
        "3. `LegacyRouteMatcher` evaluates exact aliases before parameterized route families.",
        "4. `LegacyParameterValidator` applies the documented integer, boolean, enum/string, date, and free-string contracts.",
        "5. The canonical controller receives a typed request and selects the active historical theme/content policy.",
        "6. The response either renders at the historical URL or issues an explicitly documented redirect. Redirect targets are never inferred solely from a current hostname.",
        "",
        "Recommended normalized tables:",
        "",
        "- `legacy_hosts`",
        "- `legacy_host_aliases`",
        "- `legacy_route_families`",
        "- `legacy_route_paths`",
        "- `legacy_route_parameters`",
        "- `legacy_route_theme_windows`",
        "- `legacy_route_redirects`",
        "",
        "No route definition requires JSON, serialized data, or generic key/value storage.",
        "",
        "## Regeneration",
        "",
        "```powershell",
        "python tools/build_historical_route_catalog.py --query-cdx",
        "python tools/build_historical_route_catalog.py --query-cdx --cdx-window 2006_early",
        "```",
        "",
        "Use `--force-cdx` only when intentionally refreshing the cached query evidence. The collector retries slowly to avoid overloading the Internet Archive.",
    ])
    (OUTPUT_ROOT / "README.md").write_text("\n".join(lines) + "\n", encoding="utf-8")


def parse_arguments() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--query-cdx", action="store_true", help="Query missing Wayback CDX era-window cache entries")
    parser.add_argument("--force-cdx", action="store_true", help="Refresh selected Wayback CDX era-window cache entries")
    parser.add_argument(
        "--cdx-window",
        choices=[window.key for window in WINDOWS],
        help="Limit CDX querying or force-refresh to one era window",
    )
    parser.add_argument("--cdx-limit", type=int, default=20, help="Maximum CDX rows per era discovery query")
    parser.add_argument("--cdx-delay", type=float, default=8.0, help="Delay after each CDX request")
    return parser.parse_args()


def main() -> int:
    args = parse_arguments()
    cdx_results: list[dict] = []
    for window in WINDOWS:
        path = cache_path(window)
        selected = args.cdx_window is None or args.cdx_window == window.key
        should_query = selected and (args.query_cdx or args.force_cdx)
        if should_query or path.exists():
            cdx_results.append(query_cdx(
                window,
                args.cdx_limit,
                args.cdx_delay,
                args.force_cdx and should_query,
                retry_error=should_query,
            ))
    observations = archive_observations()
    observations.extend(cdx_observations(cdx_results))
    routes = build_routes(observations)
    counts = write_year_docs(routes)
    write_parameter_reference(routes)
    write_cdx_report(cdx_results)
    write_host_prefix_report()
    write_index(routes, counts, cdx_results)
    print(f"observations={len(observations)} route_shapes={len(routes)} output={OUTPUT_ROOT}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
