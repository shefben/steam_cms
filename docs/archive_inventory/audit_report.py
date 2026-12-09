#!/usr/bin/env python3
"""Independently reconcile a Steam inventory with its downloaded-page snapshot.

This is the real-data reconciliation used for the preview, packaged as a CLI.
It performs no network requests, does not import build_report.py, and opens the
retained SQLite database read-only. The only output is audit_report.json inside
--output-root. A passing audit verifies aggregation of the downloaded snapshot;
it does not establish completeness of Wayback's holdings or source pagination.

The input page manifest comes from summary.json's source_coverage[].pages[].
Consequently, pages arriving after that report was built are not included.
"""

from __future__ import annotations

import argparse
from collections import Counter, defaultdict
from datetime import datetime, timezone
import gzip
import hashlib
import json
from pathlib import Path
import re
import sqlite3
import sys
import time
from urllib.parse import unquote_plus, urlsplit


ROOT = Path(__file__).resolve().parent
REPORT_NAME = "Steam_URL_Path_Inventory_2002-2010.txt"
EXPECTED_HOSTS = {
    "beta.valvesoftware.com", "steampowered.com",
    "storefront.steampowered.com", "store.steampowered.com",
}
EXPECTED_MONTHS = [f"{year:04d}-{month:02d}" for year in range(2002, 2011) for month in range(1, 13)]
FIELDS = {"urlkey", "timestamp", "original", "mimetype", "statuscode", "digest", "length"}
EXPECTED_EXTENDED_VALUE_NAMES = frozenset({
    "area", "action", "do", "cmd", "skin", "tab", "view", "l", "lang", "language",
    "cc", "country", "sort_by", "sort_order", "sort_last", "size", "client",
})


class AuditFailure(Exception):
    pass


def check(condition, message):
    if not condition:
        raise AuditFailure(message)


def raw_json(value):
    return json.dumps(value, ensure_ascii=False, separators=(",", ":"))


def source_key(source_host, page, row):
    return (source_host, page, row)


def normalize_url(original):
    """Independent implementation of the report's documented identity rules."""
    check(isinstance(original, str) and bool(original), "Empty or non-string original URL")
    check(not any(ord(c) < 32 or ord(c) == 127 for c in original), "Literal control character in original URL")
    check(bool(re.match(r"^[A-Za-z][A-Za-z0-9+.-]*://", original)), "Original URL has no hierarchical scheme")
    parsed = urlsplit(original)
    check(bool(parsed.hostname), "Original URL has no hostname")
    host = parsed.hostname.lower()
    if host.endswith("."):
        host = host[:-1]
    if host.startswith("www.") and host[4:] in EXPECTED_HOSTS:
        host = host[4:]
    if host not in EXPECTED_HOSTS:
        return parsed, None
    authority = host
    # Accessing port separately also validates an explicit malformed port.
    port = parsed.port
    host_port = parsed.netloc.rsplit("@", 1)[-1]
    if ":" in host_port:
        default = {"http": 80, "https": 443}.get(parsed.scheme)
        if default is None or port != default:
            authority += ":" + host_port.rsplit(":", 1)[1]
    return parsed, authority


def representative_rank(status):
    if re.fullmatch(r"2[0-9][0-9]", status):
        return 0
    if re.fullmatch(r"3[0-9][0-9]", status):
        return 1
    if re.fullmatch(r"[45][0-9][0-9]", status):
        return 2
    return 3


def validate_capture_timestamp(timestamp):
    check(bool(re.fullmatch(r"[0-9]{14}", timestamp)), "Invalid capture timestamp spelling")
    datetime(int(timestamp[:4]), int(timestamp[4:6]), int(timestamp[6:8]),
             int(timestamp[8:10]), int(timestamp[10:12]), int(timestamp[12:14]))


def run_audit(raw_root, output_root, database_path):
    started = time.monotonic()
    summary_path = output_root / "summary.json"
    summary_bytes = summary_path.read_bytes()
    summary = json.loads(summary_bytes)
    check(set(summary["hosts"]) == EXPECTED_HOSTS, "Report host scope differs from the four requested hosts")
    check(summary["months"] == EXPECTED_MONTHS, "Report does not list exactly January 2002 through December 2010")

    issue_locations = defaultdict(set)
    issue_counts = Counter()
    issue_originals = Counter()
    with gzip.open(output_root / "exclusions_and_issues.jsonl.gz", "rt", encoding="utf-8") as stream:
        for line in stream:
            issue = json.loads(line)
            issue_counts[issue["kind"]] += 1
            issue_locations[source_key(issue["source_host"], issue.get("page"), issue.get("row"))].add(issue["reason"])
            raw = issue.get("raw")
            if isinstance(raw, dict) and isinstance(raw.get("original"), str):
                issue_originals[raw["original"]] += 1

    seen = set()
    duplicate_count = 0
    raw_count = 0
    excluded = Counter()
    outside_window = 0
    skipped_malformed = 0
    invalid_pages = 0
    route_counts = Counter()
    route_status = defaultdict(Counter)
    route_names = defaultdict(set)
    values = defaultdict(set)
    occurrences = Counter()
    param_captures = Counter()
    repeats = Counter()
    blanks = Counter()
    key_only = Counter()
    first = {}
    last = {}
    proof = {}

    for source in summary["source_coverage"]:
        for page in source["pages"]:
            path = raw_root / source["host"] / page["filename"]
            if not page.get("valid", True):
                invalid_pages += 1
                check(bool(issue_locations.get(source_key(source["host"], page["filename"], None))),
                      f"Invalid page lacks a corresponding issue record: {path}")
                continue
            with gzip.open(path, "rb") as stream:
                body = stream.read()
            check(hashlib.sha256(body).hexdigest() == page["sha256"], f"Snapshot page hash mismatch: {path}")
            data = json.loads(body)
            check(isinstance(data, list), f"Non-array page: {path}")
            if not data:
                continue
            header = data[0]
            check(isinstance(header, list) and FIELDS.issubset(header), f"Unexpected page header: {path}")
            for row_number, row in enumerate(data[1:], start=2):
                location = source_key(source["host"], page["filename"], row_number)
                if row == [] or (isinstance(row, list) and len(row) == 1 and isinstance(row[0], str)):
                    continue
                if not isinstance(row, list) or len(row) != len(header) or not all(isinstance(value, str) for value in row):
                    check("invalid_data_row" in issue_locations[location], f"Unlogged malformed row: {location}")
                    skipped_malformed += 1
                    continue
                raw_count += 1
                record = dict(zip(header, row))
                try:
                    validate_capture_timestamp(record["timestamp"])
                except (AuditFailure, ValueError):
                    check("invalid_timestamp" in issue_locations[location], f"Unlogged malformed timestamp: {location}")
                    skipped_malformed += 1
                    continue
                if not summary["date_window"]["from"] <= record["timestamp"] <= summary["date_window"]["to"]:
                    check("outside_date_window" in issue_locations[location], f"Unlogged out-of-window row: {location}")
                    outside_window += 1
                    continue
                try:
                    parsed, authority = normalize_url(record["original"])
                except (AuditFailure, ValueError):
                    check("invalid_original_url" in issue_locations[location], f"Unlogged malformed URL: {location}")
                    skipped_malformed += 1
                    continue
                if authority is None:
                    check("host_outside_scope" in issue_locations[location], f"Unlogged out-of-scope row: {location}")
                    excluded[parsed.netloc] += 1
                    continue
                # Hash complete field/value tuples independently of the SQL dedup table.
                fingerprint = hashlib.sha256(json.dumps(sorted(record.items()), ensure_ascii=True,
                                                        separators=(",", ":")).encode()).digest()
                if fingerprint in seen:
                    duplicate_count += 1
                    continue
                seen.add(fingerprint)
                month = record["timestamp"][:4] + "-" + record["timestamp"][4:6]
                key = (month, authority, parsed.path or "/")
                route_counts[key] += 1
                route_status[key][record["statuscode"]] += 1
                first[key] = min(first.get(key, record["timestamp"]), record["timestamp"])
                last[key] = max(last.get(key, record["timestamp"]), record["timestamp"])
                candidate = (representative_rank(record["statuscode"]), record["timestamp"], record["original"])
                if key not in proof or candidate < proof[key]:
                    proof[key] = candidate
                parsed_pairs = Counter()
                for part in parsed.query.split("&"):
                    if not part:
                        continue
                    if "=" in part:
                        name, value = part.split("=", 1)
                        has_equals = True
                    else:
                        name, value, has_equals = part, "", False
                    parsed_pairs[(name, has_equals, value)] += 1
                by_name = defaultdict(list)
                for (name, has_equals, value), count in parsed_pairs.items():
                    parameter_key = (key, name)
                    route_names[key].add(name)
                    values[parameter_key].add((has_equals, value))
                    occurrences[parameter_key] += count
                    by_name[name].append((has_equals, value, count))
                for name, parts in by_name.items():
                    parameter_key = (key, name)
                    param_captures[parameter_key] += 1
                    repeats[parameter_key] += sum(count for _, _, count in parts) > 1
                    blanks[parameter_key] += any(eq and value == "" for eq, value, _ in parts)
                    key_only[parameter_key] += any(not eq for eq, _, _ in parts)

    totals = summary["totals"]
    check(raw_count == totals.get("data_rows", 0), "Raw CDX row count disagrees with summary")
    check(len(seen) == totals["unique_capture_tuples"], "Unique capture tuple count disagrees with summary")
    check(duplicate_count == totals.get("duplicate_rows", 0), "Duplicate row count disagrees with summary")
    check(sum(excluded.values()) + outside_window == totals.get("excluded_rows", 0), "Excluded row count disagrees with summary")
    check(len(route_counts) == totals["monthly_routes"], "Monthly route count disagrees with summary")

    db = sqlite3.connect(database_path.resolve().as_uri() + "?mode=ro", uri=True)
    db.row_factory = sqlite3.Row
    try:
        route_ids = {row["route_id"]: (row["month"], row["authority"], row["path"])
                     for row in db.execute("SELECT * FROM routes")}
        check(set(route_ids.values()) == set(route_counts), "SQLite route identities disagree with raw pages")
        parameter_count = 0
        for row in db.execute("SELECT * FROM parameters"):
            parameter_count += 1
            key = (route_ids[row["route_id"]], row["name"])
            expected_counts = {
                "occurrence_count": occurrences[key], "capture_count": param_captures[key],
                "repeated_capture_count": repeats[key], "blank_value_capture_count": blanks[key],
                "key_only_capture_count": key_only[key],
            }
            for field, expected in expected_counts.items():
                check(row[field] == expected, f"Parameter {field} mismatch for {key!r}")
        check(parameter_count == len(values), "SQLite parameter-name group count disagrees with raw pages")
        actual_values = defaultdict(set)
        for row in db.execute("SELECT route_id,name,has_equals,value FROM parameter_values"):
            actual_values[(route_ids[row["route_id"]], row["name"])].add((bool(row["has_equals"]), row["value"]))
        check(actual_values == values, "Complete SQLite parameter value/form sets disagree with raw pages")
        check(db.execute("SELECT COUNT(*) FROM routes WHERE path='' ").fetchone()[0] == 0,
              "An empty path was not normalized to '/'")
    finally:
        db.close()

    record_count = 0
    largest_names = 0
    largest_url = 0
    observed_route_keys = set()
    with gzip.open(output_root / "merged_routes.jsonl.gz", "rt", encoding="utf-8") as stream:
        for line in stream:
            route = json.loads(line)
            record_count += 1
            key = (route["month"], route["normalized_authority"], route["path"])
            check(key not in observed_route_keys, f"Duplicate merged JSONL route: {key!r}")
            observed_route_keys.add(key)
            check(route["capture_count"] == route_counts[key], f"Capture count mismatch for {key!r}")
            check(route["status_counts"] == dict(route_status[key]), f"Status counts mismatch for {key!r}")
            check((route["first_capture"], route["last_capture"]) == (first[key], last[key]),
                  f"Capture span mismatch for {key!r}")
            check({parameter["name"] for parameter in route["parameters"]} == route_names[key],
                  f"Query-name union mismatch for {key!r}")
            representative = route["representative"]
            check((representative["timestamp"], representative["original"]) == proof[key][1:],
                  f"Representative capture mismatch for {key!r}")
            check(representative["wayback_url"] == f"https://web.archive.org/web/{proof[key][1]}/{proof[key][2]}",
                  f"Wayback proof link mismatch for {key!r}")
            prefix = urlsplit(proof[key][2]).scheme + "://" + key[1] + key[2]
            query_union = "?" + "&".join(name + "={value}" for name in sorted(route_names[key])) if route_names[key] else ""
            check(route["canonical_url"] == prefix + query_union, f"Canonical schematic URL mismatch for {key!r}")
            for parameter in route["parameters"]:
                expected = sorted(values[(key, parameter["name"])])
                check(parameter["distinct_value_count"] == len(expected), f"Distinct value count mismatch for {key!r}")
                limit = 250 if unquote_plus(parameter["name"]).lower() in EXPECTED_EXTENDED_VALUE_NAMES else 10
                check(parameter.get("full_value_limit") == limit, f"Value display policy mismatch for {key!r}")
                selected = expected if len(expected) <= limit else expected[:5] + expected[-5:]
                actual = [(value["form"] == "assigned", value["value"] if value["form"] == "assigned" else "")
                          for value in parameter["values"]]
                check(actual == selected, f"Displayed value selection mismatch for {key!r}, {parameter['name']!r}")
                check(parameter["values_complete"] == (len(expected) <= limit), f"Value completeness flag mismatch for {key!r}")
            largest_names = max(largest_names, len(route["parameters"]))
            largest_url = max(largest_url, len(route["canonical_url"]))
    check(record_count == len(route_counts) and observed_route_keys == set(route_counts),
          "Merged JSONL route identities disagree with raw pages")

    months = []
    longest_line = 0
    in_excluded_appendix = False
    appendix_seen = False
    beta_annex_seen = False
    dns_dot_disclosure_seen = False
    appendix_originals = Counter()
    decoder = json.JSONDecoder()
    with (output_root / REPORT_NAME).open(encoding="utf-8") as stream:
        for line in stream:
            longest_line = max(longest_line, len(line.rstrip("\r\n")))
            match = re.fullmatch(r"## (\d{4}-\d{2})\s*", line)
            if match:
                months.append(match[1])
            if "one terminal DNS dot" in line:
                dns_dot_disclosure_seen = True
            if line.strip() == "EXCLUDED / MALFORMED ORIGINAL URL EVIDENCE":
                in_excluded_appendix = appendix_seen = True
            elif line.strip() == "SUPPLEMENTAL BETA PAGE / FORM EVIDENCE":
                in_excluded_appendix = False
                beta_annex_seen = True
            elif in_excluded_appendix and line.startswith('  "'):
                original, _ = decoder.raw_decode(line[2:])
                appendix_originals[original] += 1
    check(months == EXPECTED_MONTHS, "Text report month sections are missing, duplicated, or out of order")
    check(appendix_seen and appendix_originals == issue_originals, "Text excluded-URL appendix disagrees with issue log")
    check(beta_annex_seen, "Separate beta form annex heading is missing")
    check(dns_dot_disclosure_seen, "Terminal DNS-dot normalization is not disclosed")
    check(sum(value["unique_capture_tuples"] for value in summary["month_counts"].values()) == len(seen),
          "Monthly capture totals do not reconcile")
    check(all(sum(host["unique_capture_tuples"] for host in value["hosts"].values()) == value["unique_capture_tuples"]
              for value in summary["month_counts"].values()), "Month/host capture totals do not reconcile")
    check(summary_path.read_bytes() == summary_bytes, "summary.json changed during the audit; rerun after the report build finishes")

    return {
        "status": "passed",
        "audited_utc": datetime.now(timezone.utc).isoformat(),
        "seconds": round(time.monotonic() - started, 2),
        "raw_root": str(raw_root.resolve()), "output_root": str(output_root.resolve()),
        "database": str(database_path.resolve()),
        "report_summary_sha256": hashlib.sha256(summary_bytes).hexdigest(),
        "reported_coverage": summary["overall_coverage"],
        "coverage_note": "Aggregation audit only; source pagination and archive completeness are not independently established here.",
        "snapshot_raw_rows": raw_count, "unique_capture_tuples": len(seen),
        "duplicate_rows": duplicate_count, "monthly_routes": len(route_counts),
        "unique_host_paths": len({(authority, path) for _, authority, path in route_counts}),
        "parameter_name_groups": len(values),
        "parameter_value_form_groups": sum(map(len, values.values())),
        "excluded_authorities": dict(excluded), "outside_window_rows": outside_window,
        "logged_malformed_rows_skipped": skipped_malformed, "logged_invalid_pages_skipped": invalid_pages,
        "malformed_issue_count": issue_counts["malformed"],
        "max_names_in_union": largest_names, "max_canonical_url_chars": largest_url,
        "max_report_line_chars": longest_line, "months_verified": len(months),
        "checks": [
            "snapshot page hashes", "independent raw tuple deduplication", "all normalized monthly routes",
            "all status counts and capture spans", "all raw query-name unions", "all raw parameter value/form sets",
            "parameter occurrence/capture/repeat/blank/key-only counts", "all representative proof selections and links",
            "all capped value selections", "DNS-dot and www alias grouping", "108 chronological month sections and reconciled totals",
            "escaped excluded original URL appendix", "separate beta form annex",
        ],
        "file_sizes": {path.name: path.stat().st_size for path in output_root.iterdir()
                       if path.is_file() and path.name != "audit_report.json"},
    }


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--raw-root", type=Path, default=ROOT / "raw")
    parser.add_argument("--output-root", type=Path, default=ROOT / "output")
    parser.add_argument("--database", type=Path, help="Retained SQLite file; defaults to OUTPUT_ROOT/inventory.sqlite3")
    args = parser.parse_args(argv)
    database = args.database or args.output_root / "inventory.sqlite3"
    if not database.is_file():
        parser.error("The retained SQLite database is required. Build the report with --keep-database first.")
    try:
        result = run_audit(args.raw_root, args.output_root, database)
    except Exception as error:
        result = {"status": "failed", "audited_utc": datetime.now(timezone.utc).isoformat(),
                  "error": f"{type(error).__name__}: {error}",
                  "raw_root": str(args.raw_root.resolve()), "output_root": str(args.output_root.resolve())}
    output = args.output_root / "audit_report.json"
    temporary = output.with_name(output.name + ".tmp")
    temporary.write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    temporary.replace(output)
    print(json.dumps(result, ensure_ascii=False, indent=2), flush=True)
    return 0 if result["status"] == "passed" else 1


if __name__ == "__main__":
    sys.exit(main())
