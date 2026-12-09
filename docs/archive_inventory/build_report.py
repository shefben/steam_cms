#!/usr/bin/env python3
"""Build an auditable 2002–2010 Steam URL inventory from local Wayback CDX pages.

No network access or third-party packages are used. Memory is bounded by one
downloaded JSON page and a small route cache; capture/query aggregation lives in
SQLite. The raw input is read-only. Run this again after collection has finished
to refresh a partial snapshot.
"""

from __future__ import annotations

import argparse
from collections import Counter, OrderedDict, defaultdict
from datetime import datetime, timezone
import gzip
import hashlib
import itertools
import json
from pathlib import Path
import re
import sqlite3
import sys
from urllib.parse import unquote_plus, urlsplit


ROOT = Path(__file__).resolve().parent
HOSTS = (
    "beta.valvesoftware.com",
    "steampowered.com",
    "storefront.steampowered.com",
    "store.steampowered.com",
)
ALIASES = {"www." + host: host for host in HOSTS}
FIELDS = ("urlkey", "timestamp", "original", "mimetype", "statuscode", "digest", "length")
START = "20020101000000"
END = "20101231235959"
MONTHS = tuple(f"{year:04d}-{month:02d}" for year in range(2002, 2011) for month in range(1, 13))
REPORT_NAME = "Steam_URL_Path_Inventory_2002-2010.txt"
COMPLETE = "complete through available CDX responses"
DOCUMENTATION_SOURCES = [
    {"title": "Internet Archive Wayback CDX Server API documentation",
     "url": "https://github.com/internetarchive/wayback/blob/master/wayback-cdx-server/README.md"},
    {"title": "Internet Archive Help: Using The Wayback Machine",
     "url": "https://archivesupport.zendesk.com/hc/en-us/articles/360004651732-Using-The-Wayback-Machine"},
]
INFERRED_PARAMETER_GLOSSARY = [
    ("area", "section or page selector"),
    ("AppId / app / game", "application or game ID"),
    ("SubId", "package ID"),
    ("PubId / publisher / developer", "publisher or developer selection"),
    ("cc", "country or region selection"),
    ("l / lang", "language selection"),
    ("client", "client-context flag; behavior unverified"),
    ("size", "media size selector"),
    ("id", "record ID; meaning depends on area, route, and surrounding values"),
    ("archive / date", "news archive or date selectors"),
    ("sort_by / sort_last / sort_order", "sorting controls"),
    ("vendorid / deviceid", "driver or hardware IDs"),
    ("threadid / postid / forumid / userid / perpage / pagenumber", "forum-related IDs or pagination controls"),
    ("s", "ambiguous; varies by route; no universal session meaning is assigned"),
]
EXTENDED_VALUE_NAMES = frozenset({
    "area", "action", "do", "cmd", "skin", "tab", "view", "l", "lang", "language",
    "cc", "country", "sort_by", "sort_order", "sort_last", "size", "client",
})


def jdump(value):
    return json.dumps(value, ensure_ascii=False, separators=(",", ":"))


def utc_now():
    return datetime.now(timezone.utc).isoformat()


def log(event, **details):
    print(jdump({"event": event, **details}), flush=True)


def iso_timestamp(timestamp):
    return (f"{timestamp[:4]}-{timestamp[4:6]}-{timestamp[6:8]} "
            f"{timestamp[8:10]}:{timestamp[10:12]}:{timestamp[12:14]} UTC")


def atomic_json(path, value):
    temporary = path.with_name(path.name + ".tmp")
    temporary.write_text(json.dumps(value, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    temporary.replace(path)


def validate_timestamp(value):
    if not re.fullmatch(r"[0-9]{14}", value):
        raise ValueError("timestamp is not fourteen ASCII digits")
    datetime(int(value[:4]), int(value[4:6]), int(value[6:8]),
             int(value[8:10]), int(value[10:12]), int(value[12:14]))


def normalize_original(original):
    """Preserve path/query spelling. Only authority/scheme grouping is normalized."""
    if not original or any(ord(character) < 32 or ord(character) == 127 for character in original):
        raise ValueError("empty URL or literal control character in URL")
    if not re.match(r"^[A-Za-z][A-Za-z0-9+.-]*://", original):
        raise ValueError("URL has no explicit hierarchical scheme")
    parts = urlsplit(original)
    if not parts.hostname:
        raise ValueError("URL has no hostname")
    base_host = parts.hostname.lower()
    if base_host.endswith("."):
        base_host = base_host[:-1]  # A single terminal DNS root dot is equivalent.
    host = ALIASES.get(base_host, base_host)
    if host not in HOSTS:
        return None
    port = parts.port  # Raises for invalid or out-of-range ports.
    authority = host
    observed_authority = parts.netloc
    host_port = parts.netloc.rsplit("@", 1)[-1]
    if ":" in host_port:
        raw_port = host_port.rsplit(":", 1)[1]
        defaults = {"http": 80, "https": 443}
        if not (parts.scheme.lower() in defaults and port == defaults[parts.scheme.lower()]):
            authority += ":" + raw_port
    return {
        "host": host,
        "authority": authority,
        "path": parts.path or "/",  # An absent HTTP path has the root request target.
        "query": parts.query,
        "query_present": int("?" in original.split("#", 1)[0]),
        "observed_authority": observed_authority,
        "scheme": parts.scheme.lower(),
        "fragment_present": int(bool(parts.fragment) or "#" in original),
    }


def status_rank(status):
    if re.fullmatch(r"[0-9]{3}", status):
        code = int(status)
        if 200 <= code < 300:
            return 0
        if 300 <= code < 400:
            return 1
        if 400 <= code < 600:
            return 2
    return 3


class Issues:
    def __init__(self, path):
        self.path = path
        self.temp = path.with_name(path.name + ".tmp")
        self.stream = gzip.open(self.temp, "wt", encoding="utf-8", newline="\n")
        self.counts = Counter()
        self.by_source = defaultdict(Counter)

    def add(self, kind, reason, source_host, **details):
        self.counts[(kind, reason)] += 1
        self.by_source[source_host][kind] += 1
        self.stream.write(jdump({"kind": kind, "reason": reason, "source_host": source_host, **details}) + "\n")

    def close(self):
        self.stream.close()
        self.temp.replace(self.path)

    def summary(self):
        return [{"kind": kind, "reason": reason, "count": count}
                for (kind, reason), count in sorted(self.counts.items())]


def connect_database(path):
    if path.exists():
        path.unlink()
    db = sqlite3.connect(path)
    db.row_factory = sqlite3.Row
    db.executescript("""
        PRAGMA journal_mode=OFF;
        PRAGMA synchronous=OFF;
        PRAGMA temp_store=FILE;
        PRAGMA cache_size=-65536;
        CREATE TABLE routes (
            route_id INTEGER PRIMARY KEY,
            month TEXT NOT NULL,
            host TEXT NOT NULL,
            authority TEXT NOT NULL,
            path TEXT NOT NULL,
            UNIQUE(month,authority,path)
        );
        CREATE TABLE captures (
            signature BLOB PRIMARY KEY,
            route_id INTEGER NOT NULL,
            timestamp TEXT NOT NULL,
            original TEXT NOT NULL,
            statuscode TEXT NOT NULL,
            mimetype TEXT NOT NULL,
            observed_authority TEXT NOT NULL,
            scheme TEXT NOT NULL,
            query TEXT NOT NULL,
            query_present INTEGER NOT NULL,
            fragment_present INTEGER NOT NULL,
            status_rank INTEGER NOT NULL,
            source_host TEXT NOT NULL,
            source_page TEXT NOT NULL,
            source_row INTEGER NOT NULL
        ) WITHOUT ROWID;
    """)
    return db


def snapshot_sources(raw_root, issues):
    snapshots = {}
    for host in HOSTS:
        folder = raw_root / host
        state_path = folder / "state.json"
        state = None
        state_hash = None
        checkpoint_problems = []
        if state_path.exists():
            try:
                state_bytes = state_path.read_bytes()
                state_hash = hashlib.sha256(state_bytes).hexdigest()
                state = json.loads(state_bytes)
                if not isinstance(state, dict):
                    raise ValueError("checkpoint is not a JSON object")
            except (OSError, ValueError) as error:
                state = None
                checkpoint_problems.append("Unreadable or malformed checkpoint")
                issues.add("checkpoint", "invalid_state", host, error=str(error))
        else:
            checkpoint_problems.append("No state.json checkpoint")
        files = sorted(folder.glob("page_*.json.gz")) if folder.exists() else []
        expected = {}
        if state is not None:
            pages = state.get("pages")
            if not isinstance(pages, list):
                checkpoint_problems.append("Checkpoint pages is not a list")
                pages = []
            for entry in pages:
                if not isinstance(entry, dict) or not isinstance(entry.get("filename"), str):
                    checkpoint_problems.append("Malformed checkpoint page entry")
                    continue
                filename = entry["filename"]
                if Path(filename).name != filename or not re.fullmatch(r"page_[0-9]+\.json\.gz", filename):
                    checkpoint_problems.append("Invalid checkpoint page filename")
                    continue
                if filename in expected:
                    checkpoint_problems.append("Duplicate checkpoint page filename")
                expected[filename] = entry
            if state.get("host") != host:
                checkpoint_problems.append("Checkpoint host does not match its directory")
            if state.get("from") != START or state.get("to") != END:
                checkpoint_problems.append("Checkpoint date bounds do not match the inventory")
            actual_names = {path.name for path in files}
            missing = sorted(set(expected) - actual_names)
            extra = sorted(actual_names - set(expected))
            if missing:
                checkpoint_problems.append(f"{len(missing)} recorded page file(s) missing")
                issues.add("checkpoint", "missing_page_files", host, filenames=missing)
            if extra:
                checkpoint_problems.append(f"{len(extra)} page file(s) absent from checkpoint")
                issues.add("checkpoint", "unrecorded_page_files", host, filenames=extra)
        snapshots[host] = {
            "folder": folder,
            "state": state,
            "state_hash": state_hash,
            "files": files,
            "expected": expected,
            "checkpoint_problems": checkpoint_problems,
            "page_results": [],
            "counts": Counter(),
        }
    return snapshots


def read_page(path, host, issues):
    try:
        with gzip.open(path, "rb") as stream:
            body = stream.read()
        data = json.loads(body)
    except (OSError, EOFError, ValueError) as error:
        issues.add("malformed", "unreadable_page", host, page=path.name, error=str(error))
        return None, None, {"filename": path.name, "valid": False, "rows": 0, "error": str(error)}
    result = {"filename": path.name, "valid": True, "rows": 0,
              "sha256": hashlib.sha256(body).hexdigest(), "resume_out": None,
              "malformed_rows": 0}
    if not isinstance(data, list):
        issues.add("malformed", "non_array_page", host, page=path.name)
        result["valid"] = False
        return None, None, result
    if not data:
        return [], [], result
    header = data[0]
    if (not isinstance(header, list) or not all(isinstance(field, str) for field in header)
            or len(set(header)) != len(header) or not set(FIELDS).issubset(header)):
        issues.add("malformed", "unexpected_header", host, page=path.name, header=header)
        result["valid"] = False
        return None, None, result
    return header, data[1:], result


def ingest(db, snapshots, issues):
    route_cache = OrderedDict()
    insert_capture = "INSERT OR IGNORE INTO captures VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    for source_host, source in snapshots.items():
        for path in source["files"]:
            header, rows, result = read_page(path, source_host, issues)
            source["page_results"].append(result)
            if header is None:
                source["counts"]["invalid_pages"] += 1
                continue
            tail_started = False
            resume_seen = False
            for row_number, row in enumerate(rows, start=2):
                if row == []:
                    tail_started = True
                    continue
                if isinstance(row, list) and len(row) == 1 and isinstance(row[0], str):
                    if resume_seen:
                        issues.add("malformed", "multiple_resume_keys", source_host, page=path.name, row=row_number)
                        result["malformed_rows"] += 1
                    result["resume_out"] = row[0]
                    resume_seen = True
                    tail_started = True
                    continue
                if not isinstance(row, list) or len(row) != len(header) or not all(isinstance(v, str) for v in row):
                    issues.add("malformed", "invalid_data_row", source_host, page=path.name, row=row_number, raw=row)
                    result["malformed_rows"] += 1
                    source["counts"]["malformed_rows"] += 1
                    continue
                result["rows"] += 1
                source["counts"]["data_rows"] += 1
                if tail_started:
                    issues.add("malformed", "data_after_resume_tail", source_host, page=path.name, row=row_number)
                    result["malformed_rows"] += 1
                record = dict(zip(header, row))
                try:
                    validate_timestamp(record["timestamp"])
                except ValueError as error:
                    issues.add("malformed", "invalid_timestamp", source_host, page=path.name,
                               row=row_number, raw=record, error=str(error))
                    result["malformed_rows"] += 1
                    source["counts"]["malformed_rows"] += 1
                    continue
                if not START <= record["timestamp"] <= END:
                    issues.add("excluded", "outside_date_window", source_host, page=path.name, row=row_number, raw=record)
                    source["counts"]["excluded_rows"] += 1
                    continue
                try:
                    normalized = normalize_original(record["original"])
                except ValueError as error:
                    issues.add("malformed", "invalid_original_url", source_host, page=path.name,
                               row=row_number, raw=record, error=str(error))
                    result["malformed_rows"] += 1
                    source["counts"]["malformed_rows"] += 1
                    continue
                if normalized is None:
                    issues.add("excluded", "host_outside_scope", source_host, page=path.name, row=row_number, raw=record)
                    source["counts"]["excluded_rows"] += 1
                    continue
                source["counts"]["accepted_rows_before_deduplication"] += 1
                timestamp = record["timestamp"]
                month = timestamp[:4] + "-" + timestamp[4:6]
                route_key = (month, normalized["authority"], normalized["path"])
                route_id = route_cache.get(route_key)
                if route_id is None:
                    db.execute("INSERT OR IGNORE INTO routes(month,host,authority,path) VALUES (?,?,?,?)",
                               (month, normalized["host"], normalized["authority"], normalized["path"]))
                    route_id = db.execute("SELECT route_id FROM routes WHERE month=? AND authority=? AND path=?",
                                          route_key).fetchone()[0]
                    route_cache[route_key] = route_id
                    if len(route_cache) > 50000:
                        route_cache.popitem(last=False)
                else:
                    route_cache.move_to_end(route_key)
                # Field order in a custom CDX header does not change capture identity.
                signature = hashlib.sha256(jdump(sorted(record.items())).encode("utf-8")).digest()
                inserted = db.execute(insert_capture, (
                    signature, route_id, timestamp, record["original"], record["statuscode"], record["mimetype"],
                    normalized["observed_authority"], normalized["scheme"], normalized["query"],
                    normalized["query_present"], normalized["fragment_present"], status_rank(record["statuscode"]),
                    source_host, path.name, row_number,
                )).rowcount
                source["counts"]["unique_capture_rows" if inserted else "duplicate_rows"] += 1
            expected = source["expected"].get(path.name)
            if expected is not None:
                for key in ("partition_id", "partition_page"):
                    if key in expected:
                        result[key] = expected[key]
                mismatches = []
                for key in ("rows", "sha256", "resume_out"):
                    if key in expected and expected[key] != result.get(key):
                        mismatches.append(key)
                if mismatches:
                    result["metadata_mismatches"] = mismatches
                    issues.add("checkpoint", "page_metadata_mismatch", source_host,
                               page=path.name, fields=mismatches)
            db.commit()
            log("ingested_page", host=source_host, page=path.name, rows=result["rows"],
                unique_captures=source["counts"]["unique_capture_rows"],
                duplicates=source["counts"]["duplicate_rows"])
    db.executescript("""
        CREATE INDEX captures_route ON captures(route_id);
        CREATE INDEX captures_representative ON captures(route_id,status_rank,timestamp,original);
        CREATE INDEX routes_month_host ON routes(month,host);
        CREATE TABLE route_stats AS
            SELECT route_id,COUNT(*) AS capture_count,MIN(timestamp) AS first_capture,
                   MAX(timestamp) AS last_capture,COUNT(DISTINCT original) AS distinct_original_urls,
                   SUM(query_present) AS captures_with_query_separator,
                   SUM(query_present AND query='') AS bare_query_captures,
                   SUM(fragment_present) AS captures_with_fragment
            FROM captures GROUP BY route_id;
        CREATE UNIQUE INDEX route_stats_id ON route_stats(route_id);
        CREATE TABLE route_queries AS
            SELECT route_id,query,query_present,COUNT(*) AS capture_count
            FROM captures GROUP BY route_id,query,query_present;
        CREATE INDEX route_queries_route ON route_queries(route_id);
    """)
    db.commit()


def aggregate_parameters(db):
    db.executescript("""
        CREATE TABLE parameters (
            route_id INTEGER NOT NULL,name TEXT NOT NULL,
            occurrence_count INTEGER NOT NULL,capture_count INTEGER NOT NULL,
            repeated_capture_count INTEGER NOT NULL,blank_value_capture_count INTEGER NOT NULL,
            key_only_capture_count INTEGER NOT NULL,
            PRIMARY KEY(route_id,name)
        ) WITHOUT ROWID;
        CREATE TABLE parameter_values (
            route_id INTEGER NOT NULL,name TEXT NOT NULL,has_equals INTEGER NOT NULL,value TEXT NOT NULL,
            occurrence_count INTEGER NOT NULL,capture_count INTEGER NOT NULL,
            PRIMARY KEY(route_id,name,has_equals,value)
        ) WITHOUT ROWID;
        CREATE TABLE query_anomalies (
            route_id INTEGER PRIMARY KEY,empty_segment_occurrences INTEGER NOT NULL,
            captures_with_empty_segments INTEGER NOT NULL
        );
    """)
    parameter_sql = """
        INSERT INTO parameters VALUES (?,?,?,?,?,?,?)
        ON CONFLICT(route_id,name) DO UPDATE SET
            occurrence_count=occurrence_count+excluded.occurrence_count,
            capture_count=capture_count+excluded.capture_count,
            repeated_capture_count=repeated_capture_count+excluded.repeated_capture_count,
            blank_value_capture_count=blank_value_capture_count+excluded.blank_value_capture_count,
            key_only_capture_count=key_only_capture_count+excluded.key_only_capture_count
    """
    value_sql = """
        INSERT INTO parameter_values VALUES (?,?,?,?,?,?)
        ON CONFLICT(route_id,name,has_equals,value) DO UPDATE SET
            occurrence_count=occurrence_count+excluded.occurrence_count,
            capture_count=capture_count+excluded.capture_count
    """
    queries = 0
    for query_record in db.execute("SELECT * FROM route_queries WHERE query<>''"):
        route_id, query, _, captures = tuple(query_record)
        values = Counter()
        empty_segments = 0
        for segment in query.split("&"):
            if not segment:
                empty_segments += 1
                continue
            if "=" in segment:
                name, value = segment.split("=", 1)
                has_equals = 1
            else:
                name, value, has_equals = segment, "", 0
            values[(name, has_equals, value)] += 1
        names = defaultdict(lambda: [0, False, False])
        for (name, has_equals, value), occurrences in values.items():
            names[name][0] += occurrences
            names[name][1] |= bool(has_equals and value == "")
            names[name][2] |= not has_equals
        db.executemany(value_sql,
                       [(route_id, name, has_equals, value, occurrences * captures, captures)
                        for (name, has_equals, value), occurrences in values.items()])
        db.executemany(parameter_sql,
                       [(route_id, name, count * captures, captures,
                         captures if count > 1 else 0, captures if blank else 0, captures if key_only else 0)
                        for name, (count, blank, key_only) in names.items()])
        if empty_segments:
            db.execute("""INSERT INTO query_anomalies VALUES (?,?,?)
                       ON CONFLICT(route_id) DO UPDATE SET
                       empty_segment_occurrences=empty_segment_occurrences+excluded.empty_segment_occurrences,
                       captures_with_empty_segments=captures_with_empty_segments+excluded.captures_with_empty_segments""",
                       (route_id, empty_segments * captures, captures))
        queries += 1
        if queries % 10000 == 0:
            db.commit()
            log("aggregated_queries", query_variants=queries)
    db.commit()
    log("finished_query_aggregation", query_variants=queries)


def selected_partition_problems(state, metadata):
    """Validate each selected chain without inferring host or partition completion."""
    problems = []
    partitions = state.get("partitions")
    if not isinstance(partitions, list):
        problems.append("Selected-partition checkpoint has no valid partitions list")
        partitions = []
    declared_ids = {partition.get("id") for partition in partitions
                    if isinstance(partition, dict) and isinstance(partition.get("id"), str)}
    grouped = defaultdict(list)
    for entry in metadata:
        partition_id = entry.get("partition_id")
        if not isinstance(partition_id, str) or not partition_id:
            problems.append("Selected-partition page lacks a partition_id")
            continue
        if partition_id not in declared_ids:
            problems.append(f"Page refers to undeclared partition {partition_id}")
        grouped[partition_id].append(entry)
    for partition_id, pages in grouped.items():
        if any(type(entry.get("partition_page")) is not int for entry in pages):
            problems.append(f"Partition {partition_id} has invalid partition_page numbering")
            continue
        pages = sorted(pages, key=lambda entry: entry["partition_page"])
        if [entry["partition_page"] for entry in pages] != list(range(len(pages))):
            problems.append(f"Partition {partition_id} page numbers are not contiguous from zero")
        previous_resume = None
        for entry in pages:
            if entry.get("resume_in") != previous_resume:
                problems.append(f"Partition {partition_id} resume-key chain is inconsistent")
                break
            previous_resume = entry.get("resume_out")
    # Neither an absent final token nor complete child partitions establish
    # whole-host completion. Explicit child complete/status fields stay intact.
    if state.get("complete") is True:
        problems.append("Selected partitions cannot establish whole-host completion despite the checkpoint flag")
    return problems


def finalize_coverage(snapshots, issues):
    coverage = []
    for host, source in snapshots.items():
        state = source["state"]
        selected_partitions = bool(state and state.get("collection_mode") == "selected_partitions")
        problems = list(source["checkpoint_problems"])
        results = source["page_results"]
        if any(not result["valid"] for result in results):
            problems.append("One or more downloaded pages could not be parsed")
        if any(result.get("malformed_rows") for result in results):
            problems.append("One or more response rows or resume tails were malformed")
        if any(result.get("metadata_mismatches") for result in results):
            problems.append("Downloaded page metadata differs from its checkpoint")
        try:
            final_state = (source["folder"] / "state.json").read_bytes()
            final_hash = hashlib.sha256(final_state).hexdigest()
        except OSError:
            final_hash = None
        if final_hash != source["state_hash"]:
            problems.append("Checkpoint changed while this report was being built; rerun to refresh")
        if state is not None:
            expected = source["expected"]
            metadata = [expected[name] for name in sorted(expected)]
            if not metadata:
                problems.append("No response pages are recorded in the checkpoint")
            else:
                if [entry.get("page") for entry in metadata] != list(range(len(metadata))):
                    problems.append("Checkpoint page numbers are not contiguous from zero")
                if not selected_partitions:
                    previous_resume = None
                    for entry in metadata:
                        if entry.get("resume_in") != previous_resume:
                            problems.append("Checkpoint resume-key chain is inconsistent")
                            break
                        previous_resume = entry.get("resume_out")
                    if state.get("next_resume_key") != previous_resume:
                        problems.append("Checkpoint next resume key differs from its last page")
                    if state.get("complete") is True and previous_resume is not None:
                        problems.append("Checkpoint claims completion while a resume key remains")
                recorded_rows = sum(entry.get("rows", 0) for entry in metadata
                                    if isinstance(entry.get("rows", 0), int))
                if state.get("row_count") != recorded_rows:
                    problems.append("Checkpoint row count differs from its page records")
            if selected_partitions:
                problems.extend(selected_partition_problems(state, metadata))
            elif state.get("complete") is True and results and results[-1].get("resume_out") is not None:
                problems.append("Final downloaded response still has a resume key")
        problems = list(dict.fromkeys(problems))
        if selected_partitions:
            status = "partial downloaded CDX snapshot — selected partitions only"
        elif state and state.get("complete") is True and not problems:
            status = COMPLETE
        elif not source["files"]:
            status = "no downloaded CDX pages"
        elif state and state.get("complete") is False:
            status = "partial downloaded CDX snapshot"
        else:
            status = "coverage unverified or checkpoint inconsistent"
        result = {
            "host": host,
            "coverage_status": status,
            "checkpoint_complete": state.get("complete") if state else None,
            "checkpoint_date_bounds": {"from": state.get("from"), "to": state.get("to")} if state else None,
            "checkpoint_completion_basis": state.get("completion_basis") if state else None,
            "checkpoint_started_utc": state.get("started_utc") if state else None,
            "checkpoint_updated_utc": state.get("updated_utc") if state else None,
            "checkpoint_historical_error_count": len(state.get("errors", [])) if state and isinstance(state.get("errors"), list) else 0,
            "problems": problems,
            "snapshot_page_count": len(source["files"]),
            "counts": dict(source["counts"]),
            "pages": results,
        }
        if state and "collection_mode" in state:
            result["collection_mode"] = state["collection_mode"]
        if state and "partitions" in state:
            result["partitions"] = state["partitions"]
        coverage.append(result)
    return coverage


def compact_counts(counts):
    return ", ".join(f"{jdump(key)}:{value:,}" for key, value in counts.items()) or "none"


def grouped_counts(db, route_id, column):
    # column is supplied only by literal call sites below.
    return {row[0]: row[1] for row in db.execute(
        f"SELECT {column},COUNT(*) FROM captures WHERE route_id=? GROUP BY {column} ORDER BY {column}", (route_id,))}


def full_value_limit(raw_name):
    """Decode only to choose a display policy; raw names/values remain untouched."""
    return 250 if unquote_plus(raw_name).lower() in EXTENDED_VALUE_NAMES else 10


def parameter_summaries(db, route_id):
    parameters = []
    rows = db.execute("""
        SELECT p.*,COUNT(v.value) AS distinct_value_count
        FROM parameters p JOIN parameter_values v USING(route_id,name)
        WHERE p.route_id=? GROUP BY p.route_id,p.name ORDER BY p.name
    """, (route_id,)).fetchall()
    for row in rows:
        count = row["distinct_value_count"]
        limit = full_value_limit(row["name"])
        args = (route_id, row["name"])
        selection = "SELECT has_equals,value,occurrence_count,capture_count FROM parameter_values WHERE route_id=? AND name=?"
        if count <= limit:
            selected = db.execute(selection + " ORDER BY has_equals,value", args).fetchall()
        else:
            first = db.execute(selection + " ORDER BY has_equals,value LIMIT 5", args).fetchall()
            last = db.execute(selection + " ORDER BY has_equals DESC,value DESC LIMIT 5", args).fetchall()
            selected = first + list(reversed(last))
        entry = {key: row[key] for key in row.keys() if key != "route_id"}
        entry["full_value_limit"] = limit
        entry["values_complete"] = count <= limit
        entry["value_selection"] = "all" if count <= limit else "first five and last five in raw lexical order (key-only form first)"
        entry["values"] = [
            {"form": "assigned" if value["has_equals"] else "key-only",
             "value": value["value"] if value["has_equals"] else None,
             "occurrence_count": value["occurrence_count"], "capture_count": value["capture_count"]}
            for value in selected
        ]
        parameters.append(entry)
    return parameters


def infer_context(path, names):
    """Clues only: never interpret inferred intent as captured page-content evidence."""
    lower_path = path.lower()
    extension = lower_path.rsplit("/", 1)[-1].rsplit(".", 1)[-1] if "." in lower_path.rsplit("/", 1)[-1] else ""
    contexts = []
    extension_groups = (
        ({"gif", "jpg", "jpeg", "png", "bmp", "ico", "svg", "tif", "tiff", "webp"}, "image/icon asset"),
        ({"css"}, "stylesheet asset"),
        ({"js", "mjs"}, "client script asset"),
        ({"exe", "msi", "dll", "zip", "rar", "7z", "tar", "gz", "bz2", "dmg", "deb", "rpm"}, "software/download/archive asset"),
        ({"mp3", "wav", "ogg", "flac", "avi", "mp4", "mov", "wmv", "webm", "mpg", "mpeg"}, "audio/video asset"),
        ({"swf", "flv"}, "Flash-era media asset"),
        ({"xml", "rss", "atom", "json"}, "structured data or feed"),
        ({"pdf", "doc", "rtf", "txt"}, "document/text asset"),
        ({"php", "php3", "asp", "aspx", "cgi", "pl", "jsp", "cfm"}, "server-side page/handler"),
        ({"html", "htm", "shtml"}, "HTML page"),
        ({"bsp", "wad", "cfg", "dem", "vpk", "gcf", "ncf"}, "game/client-related file"),
    )
    for extensions, label in extension_groups:
        if extension in extensions:
            contexts.append(f"{label} (.{extension} extension)")
            break
    if not contexts:
        if path in ("", "/"):
            contexts.append("host-root route")
        elif path.endswith("/"):
            contexts.append("directory-shaped route")
        elif extension:
            contexts.append(f"file-like route (.{extension} extension; function unknown)")
        else:
            contexts.append("extensionless route; function unknown")
    decoded = {unquote_plus(name).lower() for name in names}
    groups = (
        ({"login", "account", "auth", "password", "passwd", "user", "userid", "username", "email"}, "account/authentication-related inputs"),
        ({"l", "lang", "language", "cc", "country", "currency", "region"}, "locale/region/currency selection"),
        ({"appid", "app", "game", "gameid", "subid", "packageid", "bundleid"}, "application/product/package selection"),
        ({"q", "query", "search", "term", "searchtext"}, "search-related input"),
        ({"page", "offset", "start", "count", "limit"}, "pagination/range selection"),
        ({"sort", "order", "sortby"}, "ordering selection"),
        ({"id", "newsid", "category", "cat", "tag"}, "identifier/content/category selection"),
        ({"action", "do", "cmd", "command"}, "operation selector"),
        ({"sid", "session", "sessionid", "phpsessid", "token", "authkey"}, "session/token-like input"),
        ({"cart", "quantity", "qty", "purchase", "checkout", "payment"}, "cart/purchase-related input"),
        ({"redirect", "return", "returnurl", "url", "next"}, "destination/navigation input"),
        ({"os", "platform", "clientversion", "version"}, "client/platform/version selection"),
        ({"source", "ref", "referrer", "snr"}, "referral/tracking-like metadata"),
    )
    for known_names, label in groups:
        matched = sorted(decoded & known_names)
        if matched:
            contexts.append(f"{label} (parameter name(s): {', '.join(matched)})")
    if any(name.startswith("utm_") for name in decoded):
        contexts.append("campaign/tracking-like metadata (utm_ parameter name)")
    return contexts


def build_route_record(db, route_row):
    route_id = route_row["route_id"]
    representative = db.execute("""SELECT * FROM captures WHERE route_id=?
                                    ORDER BY status_rank,timestamp,original,signature LIMIT 1""",
                                (route_id,)).fetchone()
    parameters = parameter_summaries(db, route_id)
    names = [parameter["name"] for parameter in parameters]
    canonical = f"{representative['scheme']}://{route_row['authority']}{route_row['path']}"
    if names:
        canonical += "?" + "&".join(name + "={value}" for name in names)
    query_info = db.execute("SELECT COUNT(*),SUM(query<>'') FROM route_queries WHERE route_id=?", (route_id,)).fetchone()
    anomaly = db.execute("SELECT * FROM query_anomalies WHERE route_id=?", (route_id,)).fetchone()
    return {
        "month": route_row["month"], "host": route_row["host"],
        "normalized_authority": route_row["authority"], "path": route_row["path"],
        "canonical_url": canonical, "query_union_is_schematic": True,
        "capture_count": route_row["capture_count"],
        "first_capture": route_row["first_capture"], "last_capture": route_row["last_capture"],
        "distinct_original_urls": route_row["distinct_original_urls"],
        "captures_with_query_separator": route_row["captures_with_query_separator"],
        "bare_query_captures": route_row["bare_query_captures"],
        "captures_with_fragment": route_row["captures_with_fragment"],
        "distinct_query_forms": query_info[0], "distinct_nonempty_query_strings": query_info[1],
        "empty_query_segment_occurrences": anomaly["empty_segment_occurrences"] if anomaly else 0,
        "captures_with_empty_query_segments": anomaly["captures_with_empty_segments"] if anomaly else 0,
        "parameters": parameters,
        "inferred_context": infer_context(route_row["path"], names),
        "status_counts": grouped_counts(db, route_id, "statuscode"),
        "mimetype_counts": grouped_counts(db, route_id, "mimetype"),
        "observed_authority_counts": grouped_counts(db, route_id, "observed_authority"),
        "observed_scheme_counts": grouped_counts(db, route_id, "scheme"),
        "representative": {
            "timestamp": representative["timestamp"], "original": representative["original"],
            "statuscode": representative["statuscode"], "mimetype": representative["mimetype"],
            "wayback_url": f"https://web.archive.org/web/{representative['timestamp']}/{representative['original']}",
            "source_host": representative["source_host"], "source_page": representative["source_page"],
            "source_row_including_header": representative["source_row"],
        },
    }


def write_route(stream, record):
    stream.write("  " + record["canonical_url"] + "\n")
    if record["parameters"]:
        stream.write("    Query union: schematic; every name below was observed this month, but they need not co-occur.\n")
        for parameter in record["parameters"]:
            rendered_values = ["<key-only; no '='>" if value["form"] == "key-only" else jdump(value["value"])
                               for value in parameter["values"]]
            label = "all values" if parameter["values_complete"] else "10 lexical samples"
            flags = []
            if parameter["repeated_capture_count"]:
                flags.append(f"name repeated in {parameter['repeated_capture_count']:,} captures")
            if parameter["blank_value_capture_count"]:
                flags.append(f"blank assigned value in {parameter['blank_value_capture_count']:,} captures")
            if parameter["key_only_capture_count"]:
                flags.append(f"key-only in {parameter['key_only_capture_count']:,} captures")
            suffix = "; " + "; ".join(flags) if flags else ""
            stream.write(f"    Parameter {jdump(parameter['name'])} -> [{', '.join(rendered_values)}] "
                         f"({label}; {parameter['distinct_value_count']:,} distinct value/forms; "
                         f"{parameter['capture_count']:,} captures; {parameter['occurrence_count']:,} occurrences{suffix}).\n")
    else:
        stream.write("    Parameters: no nonempty parameter segments observed in original query strings.\n")
    stream.write("    Inferred context (names/extensions only; page function unverified): "
                 + "; ".join(record["inferred_context"]) + ".\n")
    stream.write(f"    Capture evidence: {record['capture_count']:,} unique capture tuples; "
                 f"{iso_timestamp(record['first_capture'])} to {iso_timestamp(record['last_capture'])}; "
                 f"status counts {{{compact_counts(record['status_counts'])}}}; "
                 f"MIME counts {{{compact_counts(record['mimetype_counts'])}}}.\n")
    stream.write(f"    Observed variants: {record['distinct_original_urls']:,} exact original URLs; "
                 f"{record['distinct_query_forms']:,} query forms; "
                 f"{record['captures_with_query_separator']:,} captures containing '?'.\n")
    if (len(record["observed_authority_counts"]) > 1
            or set(record["observed_authority_counts"]) != {record["normalized_authority"]}):
        stream.write("    Observed hosts/authorities: " + compact_counts(record["observed_authority_counts"]) + ".\n")
    if len(record["observed_scheme_counts"]) > 1:
        stream.write("    Observed schemes: " + compact_counts(record["observed_scheme_counts"]) + ".\n")
    details = []
    if record["bare_query_captures"]:
        details.append(f"bare '?' in {record['bare_query_captures']:,} captures")
    if record["captures_with_empty_query_segments"]:
        details.append(f"empty '&' segments in {record['captures_with_empty_query_segments']:,} captures")
    if record["captures_with_fragment"]:
        details.append(f"fragment suffix in {record['captures_with_fragment']:,} captures")
    if details:
        stream.write("    Query/URL details: " + "; ".join(details) + ".\n")
    proof = record["representative"]
    stream.write(f"    Wayback proof (recorded status {proof['statuscode']}): {proof['wayback_url']}\n\n")


def month_range_list(months):
    ranges = []
    start = previous = None
    for month in months:
        ordinal = int(month[:4]) * 12 + int(month[5:]) - 1
        if previous is not None and ordinal != previous[1] + 1:
            ranges.append(start[0] if start == previous else f"{start[0]}..{previous[0]}")
            start = None
        if start is None:
            start = (month, ordinal)
        previous = (month, ordinal)
    if start is not None:
        ranges.append(start[0] if start == previous else f"{start[0]}..{previous[0]}")
    return ", ".join(ranges)


def build_summary(db, coverage, issues, generated, annex):
    monthly = {}
    monthly_rows = db.execute("""SELECT r.month,r.host,COUNT(*) AS routes,SUM(s.capture_count) AS captures
                                 FROM routes r JOIN route_stats s USING(route_id) GROUP BY r.month,r.host""")
    observed = {(row["month"], row["host"]): (row["routes"], row["captures"]) for row in monthly_rows}
    for month in MONTHS:
        hosts = {host: {"monthly_routes": observed.get((month, host), (0, 0))[0],
                        "unique_capture_tuples": observed.get((month, host), (0, 0))[1]} for host in HOSTS}
        monthly[month] = {"hosts": hosts,
                          "monthly_routes": sum(value["monthly_routes"] for value in hosts.values()),
                          "unique_capture_tuples": sum(value["unique_capture_tuples"] for value in hosts.values())}
    totals = Counter()
    for host in coverage:
        totals.update(host["counts"])
    totals["monthly_routes"] = db.execute("SELECT COUNT(*) FROM routes").fetchone()[0]
    totals["unique_host_paths"] = db.execute("SELECT COUNT(*) FROM (SELECT authority,path FROM routes GROUP BY authority,path)").fetchone()[0]
    totals["unique_capture_tuples"] = db.execute("SELECT COUNT(*) FROM captures").fetchone()[0]
    totals["parameter_name_groups"] = db.execute("SELECT COUNT(*) FROM parameters").fetchone()[0]
    totals["parameter_value_form_groups"] = db.execute("SELECT COUNT(*) FROM parameter_values").fetchone()[0]
    totals["downloaded_pages"] = sum(host["snapshot_page_count"] for host in coverage)
    summary = {
        "schema_version": 1,
        "generated_utc": generated,
        "date_window": {"from": START, "to": END},
        "months": list(MONTHS), "hosts": list(HOSTS),
        "overall_coverage": COMPLETE if all(host["coverage_status"] == COMPLETE for host in coverage) else "partial or unverified downloaded CDX snapshot",
        "totals": dict(totals), "source_coverage": coverage,
        "documentation_sources": DOCUMENTATION_SOURCES,
        "inferred_parameter_glossary": [
            {"names": names, "interpretation": meaning}
            for names, meaning in INFERRED_PARAMETER_GLOSSARY
        ],
        "month_counts": monthly, "issues": issues.summary(),
        "normalization": {
            "host_alias": ALIASES,
            "host_case": "lowercase",
            "host_terminal_dns_dot": "one terminal DNS dot removed before alias mapping; original authority retained",
            "schemes": "grouped per host/path; canonical schematic uses the representative capture's scheme",
            "default_ports_removed": {"http": 80, "https": 443},
            "path": "empty path normalized to '/'; case, percent escaping, repeated slashes, and other trailing slashes preserved",
            "query": "raw original URL only; split on '&', first '=' only; spelling and '+' retained",
            "empty_segments": "counted separately, not invented as named parameters",
            "empty_name": "preserved when present in a nonempty segment such as '=value'",
            "repeated_parameters": "preserved in occurrence and repeated-capture counts",
            "value_forms": "key-only and assigned blank are distinct",
            "value_samples": "all up to 250 for listed decoded case-insensitive routing/locale names; all up to 10 for other names; larger sets show lexical first five and last five",
            "extended_value_names": sorted(EXTENDED_VALUE_NAMES),
            "deduplication": "identical complete CDX field/value tuples; no timestamp/original/status/MIME collapse",
            "representative": "prefer 2xx, then 3xx, then 4xx/5xx, then other status; earliest within best class",
        },
        "limitations": [
            "Observed public archive inventory, not every URL that ever existed.",
            "Capture timestamps are not operational availability dates.",
            "No captures for a month does not establish that a route or host was absent.",
            "Merged query-name unions are schematic and may combine names never observed together.",
            "CDX alone does not establish POST request fields, request methods, form behavior, or endpoint functionality.",
            "No HTTP status, MIME type, digest, query, or asset filtering is applied.",
            "Complete means exhaustion of the collected available CDX response pagination, subject to source/API limits, restrictions, and indexing gaps.",
            "Proof links identify indexed captures; replay accessibility and payload semantics are not verified by this utility.",
            "Parameter values are raw encoded spellings; decoded-equivalent names and values are not merged.",
            "Raw names such as 'amp;id' are retained as observed archive spelling, not evidence that the server accepted such a parameter.",
        ],
    }
    if annex:
        summary["supplemental_annex"] = {"filename": annex.name,
                                         "sha256": hashlib.sha256(annex.read_bytes()).hexdigest(),
                                         "separate_from_query_inventory": True}
    return summary


def render(db, output_root, summary, annex):
    report_path = output_root / REPORT_NAME
    report_temp = report_path.with_name(report_path.name + ".tmp")
    routes_path = output_root / "merged_routes.jsonl.gz"
    routes_temp = routes_path.with_name(routes_path.name + ".tmp")
    with report_temp.open("w", encoding="utf-8", newline="\n") as text, gzip.open(routes_temp, "wt", encoding="utf-8", newline="\n") as machine:
        text.write("STEAM URL / PATH INVENTORY — JANUARY 2002 THROUGH DECEMBER 2010\n")
        text.write("=" * 78 + "\n")
        text.write(f"Generated: {summary['generated_utc']}\nCoverage: {summary['overall_coverage']}\n\n")
        if any(source["host"] == "store.steampowered.com"
               and source.get("collection_mode") == "selected_partitions"
               for source in summary["source_coverage"]):
            text.write("STORE COVERAGE WARNING — PARTIAL: store.steampowered.com contains only selected "
                       "query/path partitions. Whole-host CDX queries repeatedly timed out. Completed "
                       "partitions do not establish complete host coverage; omitted paths and empty months "
                       "must not be interpreted as absence.\n\n")
        text.write("READ THIS FIRST\n")
        for limitation in summary["limitations"]:
            text.write("- " + limitation + "\n")
        text.write("\nIDENTITY AND QUERY RULES\n")
        text.write("Each monthly record groups scheme variants and observed CDX www variants by normalized host/path. "
                   "A single leading www is grouped only for the four requested canonical hosts; other subdomains "
                   "stay separate. This inventory grouping does not establish functional equivalence at the original "
                   "server. Host case is lowered "
                   "and one terminal DNS dot is removed before alias mapping; original authorities remain recorded. "
                   "Explicit :80 for HTTP and :443 for HTTPS are removed. Nondefault ports remain. An empty "
                   "path is normalized to '/'. Other path case, percent escaping, and repeated/trailing "
                   "slash differences remain distinct.\n")
        text.write("The canonical URL line is a schematic union of ALL raw query parameter names observed for that "
                   "host/path in that month. {value} is a placeholder. The chosen scheme follows the representative "
                   "capture. The union can include names never captured together and is not a validated request. "
                   "Query strings are taken only from original, never urlkey. They are split on '&' and the first '='; "
                   "percent escaping and '+' spelling remain raw. Semicolons are retained within names/values. "
                   "Empty '&' segments are counted separately. An explicitly empty name, key-only form, assigned "
                   "blank value, and repeated parameter are retained.\n")
        text.write("Parameter value lists retain every observed distinct value/form up to 250 for these routing/locale "
                   "selector names, identified by decoding the name and ignoring case: "
                   + ", ".join(sorted(EXTENDED_VALUE_NAMES)) + ". This identification changes only the display limit; "
                   "raw names, raw values, and canonical query unions remain unchanged. Other names retain all "
                   "values when there are at most 10. Sets above their applicable limit show their count and the "
                   "first five plus last five in raw lexical order (key-only form first). "
                   "Samples are descriptive, not frequency-ranked. Proof selection prefers 2xx, then 3xx, then "
                   "4xx/5xx, then other/unknown statuses, with the earliest capture in the best available class.\n")
        text.write("\nPARAMETER GLOSSARY — INFERRED\n")
        text.write("These are inferred interpretations from names and common path/value patterns. Check the "
                   "specific route and observed values; the same name may serve different purposes. This glossary "
                   "does not establish server acceptance or implemented behavior.\n")
        text.write("Observed name(s) | Inferred interpretation\n")
        for entry in summary["inferred_parameter_glossary"]:
            text.write(f"{entry['names']} | {entry['interpretation']}\n")
        text.write("Literal HTML-like URL artifacts such as amp;id remain distinct raw observed names. They are "
                   "not repaired by the glossary and do not prove that the server intended or accepted them.\n")
        text.write("\nSOURCE COVERAGE\n")
        for source in summary["source_coverage"]:
            counts = source["counts"]
            text.write(f"- {source['host']}: {source['coverage_status']}; "
                       f"{source['snapshot_page_count']:,} pages; {counts.get('data_rows', 0):,} CDX data rows; "
                       f"{counts.get('unique_capture_rows', 0):,} retained unique tuples; "
                       f"{counts.get('duplicate_rows', 0):,} duplicate rows.\n")
            if source["checkpoint_completion_basis"]:
                text.write("  Checkpoint basis: " + str(source["checkpoint_completion_basis"]) + ".\n")
            if source["checkpoint_historical_error_count"]:
                text.write(f"  Historical collector errors/retries: {source['checkpoint_historical_error_count']:,}; "
                           "past errors do not negate later verified pagination completion.\n")
            for problem in source["problems"]:
                text.write("  Coverage qualification: " + problem + ".\n")
            if source.get("collection_mode") == "selected_partitions":
                text.write("  Selected-partition scopes (raw rows may overlap across partitions):\n")
                text.write("  Partition | Scope | Status | Raw rows | Pages | Explicit complete flag\n")
                partitions = source.get("partitions", [])
                for partition in partitions if isinstance(partitions, list) else []:
                    if not isinstance(partition, dict):
                        continue
                    scope = partition.get("scope") or f"{partition.get('match_type', '?')} {partition.get('path', '?')}"
                    if not isinstance(scope, str):
                        scope = jdump(scope)
                    complete_flag = ("true" if partition.get("complete") is True else
                                     "false" if partition.get("complete") is False else "unknown")
                    text.write(f"  {partition.get('id', '?')} | {scope} | {partition.get('status', 'unknown')} | "
                               f"{partition.get('row_count', '?')} | {partition.get('page_count', '?')} | {complete_flag}\n")
                text.write("  A missing resume token does not override a partition's explicit false completion flag. "
                           "This host remains PARTIAL regardless of individual partition completion.\n")
        text.write("\nSOURCES\n")
        for source in summary["documentation_sources"]:
            text.write(f"- {source['title']}: {source['url']}\n")
        text.write("Capture-specific evidence is linked beside each route. Raw CDX pages and their collector "
                   "checkpoints identify the downloaded source records. The references above document the "
                   "archive interface and its use; they do not establish individual endpoint availability.\n")
        text.write("\nCOUNTS\n")
        for key, count in sorted(summary["totals"].items()):
            text.write(f"- {key}: {count:,}\n")
        if summary["issues"]:
            text.write("\nEXCLUSIONS / MALFORMED DATA / CHECKPOINT ISSUES\n")
            for issue in summary["issues"]:
                text.write(f"- {issue['kind']} / {issue['reason']}: {issue['count']:,}\n")
            text.write("Full source coordinates and raw excluded/malformed rows are in exclusions_and_issues.jsonl.gz.\n")
        text.write("\nMONTHLY COUNT INDEX\n")
        text.write("Each host cell is monthly host/path records / unique capture tuples. Zero is no evidence in this snapshot.\n")
        text.write("Month | beta.valvesoftware.com | steampowered.com | storefront.steampowered.com | store.steampowered.com | Total\n")
        for month, counts in summary["month_counts"].items():
            cells = [f"{counts['hosts'][host]['monthly_routes']:,}/{counts['hosts'][host]['unique_capture_tuples']:,}" for host in HOSTS]
            text.write(month + " | " + " | ".join(cells) + f" | {counts['monthly_routes']:,}/{counts['unique_capture_tuples']:,}\n")
        text.write("\nCHRONOLOGICAL MONTHLY INVENTORY\n")
        for month in MONTHS:
            counts = summary["month_counts"][month]
            text.write(f"\n## {month}\n")
            text.write(f"Monthly total: {counts['monthly_routes']:,} host/path records; {counts['unique_capture_tuples']:,} unique capture tuples.\n")
            for host in HOSTS:
                host_counts = counts["hosts"][host]
                text.write(f"\n### {host}\n")
                text.write(f"Counts: {host_counts['monthly_routes']:,} host/path records; {host_counts['unique_capture_tuples']:,} unique capture tuples.\n\n")
                if not host_counts["monthly_routes"]:
                    text.write("  No captures observed in the downloaded data; operational absence is not established.\n")
                    continue
                rows = db.execute("""SELECT r.*,s.capture_count,s.first_capture,s.last_capture,
                                      s.distinct_original_urls,s.captures_with_query_separator,
                                      s.bare_query_captures,s.captures_with_fragment
                                      FROM routes r JOIN route_stats s USING(route_id)
                                      WHERE r.month=? AND r.host=? ORDER BY r.authority,r.path""", (month, host))
                for row in rows:
                    record = build_route_record(db, row)
                    write_route(text, record)
                    machine.write(jdump(record) + "\n")
            if counts["monthly_routes"]:
                log("rendered_month", month=month, routes=counts["monthly_routes"], captures=counts["unique_capture_tuples"])
        text.write("\nUNIQUE HOST/PATH INDEX ACROSS 2002–2010\n")
        text.write("Months below identify observed captures, not continuous endpoint availability. '..' compresses consecutive months.\n")
        for host in HOSTS:
            text.write("\n" + host + "\n")
            rows = db.execute("""SELECT r.authority,r.path,r.month,s.capture_count
                                 FROM routes r JOIN route_stats s USING(route_id)
                                 WHERE r.host=? ORDER BY r.authority,r.path,r.month""", (host,))
            found = False
            for (authority, path), grouped in itertools.groupby(rows, key=lambda row: (row["authority"], row["path"])):
                grouped = list(grouped)
                found = True
                text.write(f"  {authority}{path} | {sum(row['capture_count'] for row in grouped):,} captures | "
                           f"{len(grouped)} month(s): {month_range_list([row['month'] for row in grouped])}\n")
            if not found:
                text.write("  No host/path records in the downloaded snapshot.\n")
        text.write("\nEXCLUDED / MALFORMED ORIGINAL URL EVIDENCE\n")
        text.write("These raw original URL spellings were not silently discarded. JSON quoting escapes literal "
                   "control characters. Other malformed rows and checkpoint issues remain in exclusions_and_issues.jsonl.gz.\n")
        excluded_url_count = 0
        with gzip.open(output_root / "exclusions_and_issues.jsonl.gz", "rt", encoding="utf-8") as issue_stream:
            for line in issue_stream:
                issue = json.loads(line)
                raw = issue.get("raw")
                if not isinstance(raw, dict) or not isinstance(raw.get("original"), str):
                    continue
                excluded_url_count += 1
                text.write(f"  {jdump(raw['original'])} | {issue['kind']}/{issue['reason']} | "
                           f"timestamp={jdump(raw.get('timestamp'))}; status={jdump(raw.get('statuscode'))}; "
                           f"source={issue['source_host']}/{issue.get('page', '?')} row {issue.get('row', '?')}\n")
        if not excluded_url_count:
            text.write("  No excluded or malformed original URL strings were recorded.\n")
        text.write("\nSUPPLEMENTAL BETA PAGE / FORM EVIDENCE\n")
        text.write("This annex is separate from CDX query-name aggregation. POST/form field evidence, if supplied, "
                   "is not inserted into canonical query unions.\n\n")
        if annex:
            text.write(annex.read_text(encoding="utf-8"))
            text.write("\n")
        else:
            text.write("No supplemental page/form evidence was supplied to this report build.\n")
    report_temp.replace(report_path)
    routes_temp.replace(routes_path)
    return report_path, routes_path


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--raw-root", type=Path, default=ROOT / "raw")
    parser.add_argument("--output-root", type=Path, default=ROOT / "output")
    parser.add_argument("--annex", type=Path, help="UTF-8 beta page/form evidence to append as a separate annex")
    parser.add_argument("--keep-database", action="store_true", help="Retain the exact SQLite aggregation for audit queries")
    args = parser.parse_args(argv)
    if args.annex and not args.annex.is_file():
        parser.error("--annex must name an existing UTF-8 text file")
    args.output_root.mkdir(parents=True, exist_ok=True)
    generated = utc_now()
    database_path = args.output_root / ".inventory_work.sqlite3"
    issues = Issues(args.output_root / "exclusions_and_issues.jsonl.gz")
    db = connect_database(database_path)
    try:
        snapshots = snapshot_sources(args.raw_root, issues)
        ingest(db, snapshots, issues)
        aggregate_parameters(db)
        coverage = finalize_coverage(snapshots, issues)
        summary = build_summary(db, coverage, issues, generated, args.annex)
        issues.close()
        report_path, routes_path = render(db, args.output_root, summary, args.annex)
        summary["outputs"] = {}
        for path in (report_path, routes_path, args.output_root / "exclusions_and_issues.jsonl.gz"):
            digest = hashlib.sha256()
            with path.open("rb") as stream:
                for chunk in iter(lambda: stream.read(1024 * 1024), b""):
                    digest.update(chunk)
            summary["outputs"][path.name] = {"bytes": path.stat().st_size, "sha256": digest.hexdigest()}
        atomic_json(args.output_root / "summary.json", summary)
    finally:
        if not issues.stream.closed:
            issues.stream.close()
        db.close()
    if args.keep_database:
        database_path.replace(args.output_root / "inventory.sqlite3")
    else:
        database_path.unlink(missing_ok=True)
    log("report_complete", report=str(report_path), coverage=summary["overall_coverage"], totals=summary["totals"])
    return 0


if __name__ == "__main__":
    sys.exit(main())
