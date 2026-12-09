#!/usr/bin/env python3
"""Regroup the already collected Steam CDX inventory by user-defined date themes.

Uses exact capture timestamps in the existing final SQLite database. It does not
query the network, reinterpret page designs, or extend the collection window.
Only Python standard-library modules and the sibling build_report.py are used.
"""

from __future__ import annotations

import argparse
from collections import defaultdict
from datetime import date, timedelta
import gzip
import hashlib
import io
import itertools
import json
from pathlib import Path
import shutil
import sqlite3

import build_report as base


ROOT = Path(__file__).resolve().parent
REPORT_NAME = "Steam_URL_Path_Inventory_By_Theme.txt"
THEMES = (
    ("2002_v1", "2001-01-01", "2002-03-15"),
    ("2002_v2", "2002-03-16", "2002-12-31"),
    ("2003_v1", "2003-01-01", "2003-06-28"),
    ("2003_v2", "2003-06-29", "2004-03-25"),
    ("2004", "2004-03-26", "2004-10-20"),
    ("2005_v1", "2004-10-21", "2005-03-23"),
    ("2005_v2", "2005-03-24", "2006-01-10"),
    ("2006_v1", "2006-01-11", "2006-09-15"),
    ("2006_v2", "2006-09-16", "2006-12-15"),
    ("2007_v1", "2006-12-16", "2007-03-23"),
    ("2007_v2", "2007-03-24", "2008-03-09"),
    ("2008", "2008-03-10", "2009-11-30"),
    ("2009", "2009-12-01", "2010-04-26"),
    ("2010", "2010-04-27", "2010-07-27"),
    ("2011", "2010-07-28", "2012-08-14"),
    ("2012", "2012-08-15", "2014-09-22"),
)


def digest_file(path):
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return {"bytes": path.stat().st_size, "sha256": digest.hexdigest()}


def theme_for_timestamp(timestamp):
    capture_date = f"{timestamp[:4]}-{timestamp[4:6]}-{timestamp[6:8]}"
    matches = [label for label, start, end in THEMES if start <= capture_date <= end]
    if len(matches) != 1:
        raise ValueError(f"Timestamp must match exactly one theme: {timestamp}: {matches}")
    return matches[0]


def range_records():
    records = []
    previous = None
    for ordinal, (label, start, end) in enumerate(THEMES, 1):
        start_day, end_day = date.fromisoformat(start), date.fromisoformat(end)
        assert start_day <= end_day
        if previous is not None:
            assert start_day == previous + timedelta(days=1), (label, "gap or overlap")
        previous = end_day
        effective_start = max(start, "2002-01-01")
        effective_end = min(end, "2010-12-31")
        if effective_start > effective_end:
            effective_start = effective_end = None
            coverage = "outside collected date window; no data collected for this theme"
        elif effective_start != start or effective_end != end:
            coverage = "partially inside collected date window"
        else:
            coverage = "inside collected date window; inherited archive/host coverage limits still apply"
        records.append({
            "theme": label, "ordinal": ordinal, "start_date": start, "end_date": end,
            "start_timestamp": start.replace("-", "") + "000000",
            "end_timestamp": end.replace("-", "") + "235959",
            "collected_window_start": effective_start, "collected_window_end": effective_end,
            "date_coverage": coverage,
        })
    return records


def build_database(source_path, target_path, ranges):
    if target_path.exists():
        target_path.unlink()
    db = sqlite3.connect(target_path, uri=True)
    db.row_factory = sqlite3.Row
    db.executescript("""
        PRAGMA journal_mode=OFF;
        PRAGMA synchronous=OFF;
        PRAGMA temp_store=FILE;
        PRAGMA cache_size=-65536;
        CREATE TABLE themes (
            theme TEXT PRIMARY KEY, ordinal INTEGER NOT NULL UNIQUE,
            start_date TEXT NOT NULL, end_date TEXT NOT NULL,
            start_timestamp TEXT NOT NULL, end_timestamp TEXT NOT NULL
        );
        CREATE TABLE routes (
            route_id INTEGER PRIMARY KEY,
            theme TEXT NOT NULL,
            host TEXT NOT NULL,
            authority TEXT NOT NULL,
            path TEXT NOT NULL,
            UNIQUE(theme,authority,path)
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
    db.executemany("INSERT INTO themes VALUES (?,?,?,?,?,?)", [
        tuple(item[key] for key in ("theme", "ordinal", "start_date", "end_date", "start_timestamp", "end_timestamp"))
        for item in ranges
    ])
    db.execute("ATTACH DATABASE ? AS source", (source_path.resolve().as_uri() + "?mode=ro",))
    source_count = db.execute("SELECT COUNT(*) FROM source.captures").fetchone()[0]
    assigned_count = db.execute("""SELECT COUNT(*) FROM source.captures c
        JOIN themes t ON c.timestamp BETWEEN t.start_timestamp AND t.end_timestamp""").fetchone()[0]
    assert source_count == assigned_count, (source_count, assigned_count)
    db.execute("""INSERT INTO routes (theme,host,authority,path)
        SELECT t.theme,r.host,r.authority,r.path
        FROM source.captures c JOIN source.routes r USING(route_id)
        JOIN themes t ON c.timestamp BETWEEN t.start_timestamp AND t.end_timestamp
        GROUP BY t.theme,r.host,r.authority,r.path
        ORDER BY t.ordinal,r.host,r.authority,r.path""")
    base.log("theme_routes_assigned", routes=db.execute("SELECT COUNT(*) FROM routes").fetchone()[0])
    db.execute("""INSERT INTO captures
        SELECT c.signature,r.route_id,c.timestamp,c.original,c.statuscode,c.mimetype,
               c.observed_authority,c.scheme,c.query,c.query_present,c.fragment_present,
               c.status_rank,c.source_host,c.source_page,c.source_row
        FROM source.captures c JOIN source.routes old USING(route_id)
        JOIN themes t ON c.timestamp BETWEEN t.start_timestamp AND t.end_timestamp
        JOIN routes r ON r.theme=t.theme AND r.authority=old.authority AND r.path=old.path""")
    assert db.execute("SELECT COUNT(*) FROM captures").fetchone()[0] == source_count
    db.executescript("""
        CREATE INDEX captures_route ON captures(route_id);
        CREATE INDEX captures_representative ON captures(route_id,status_rank,timestamp,original);
        CREATE INDEX routes_theme_host ON routes(theme,host);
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
    db.execute("DETACH DATABASE source")
    base.log("theme_captures_assigned", captures=source_count)
    base.aggregate_parameters(db)
    return db


def beta_crosswalk(evidence_path):
    """Keep observed form controls separate from URL-query evidence."""
    evidence = json.loads(evidence_path.read_text(encoding="utf-8"))
    grouped = {label: [] for label, _, _ in THEMES}
    for payload in evidence["payloads"]:
        captures = defaultdict(list)
        for capture in payload["mapped_cdx_captures"]:
            captures[theme_for_timestamp(capture["timestamp"])].append({
                key: capture[key] for key in ("timestamp", "original", "content_evidence_basis")
            })
        forms = []
        for form in payload["forms"]:
            names = defaultdict(list)
            for control in form["controls"]:
                name = control.get("attributes", {}).get("name")
                if name is not None:
                    names[name].append(control)
            fields = []
            for name, controls in names.items():
                values = []
                for control in controls:
                    if "value" in control.get("attributes", {}):
                        values.append(control["attributes"]["value"])
                    values.extend(option["submission_value"] for option in control.get("options", []))
                fields.append({
                    "name": name,
                    "control_types": list(dict.fromkeys(c["type"] for c in controls)),
                    "meanings_from_page": list(dict.fromkeys(c["meaning_from_page"] for c in controls)),
                    "submission_rules": list(dict.fromkeys(c["submission_rule"] for c in controls)),
                    "submission_classes": list(dict.fromkeys(c["submission_class"] for c in controls)),
                    "declared_values_or_options": list(dict.fromkeys(values)),
                })
            forms.append({"method": form["method"], "action_url": form["action_url"], "fields": fields})
        refs = []
        for ref in payload["in_scope_url_references"]:
            refs.append({key: ref[key] for key in ("absolute_url", "attribute", "matching_collected_cdx_captures")})
        for theme, mapped in captures.items():
            grouped[theme].append({
                "payload_id": "P" + str(payload["snapshot_index"]),
                "payload_digest": payload["cdx_payload_digest"],
                "representative_capture": payload["representative_capture"]["timestamp"],
                "representative_wayback_url": payload["source_archive_url"],
                "source_page": payload["representative_capture"]["original"],
                "captures_in_theme": mapped,
                "forms": forms, "html_url_references": refs,
            })
    gaps = []
    for missing in evidence["missing_payloads"]:
        for capture in missing["cdx_captures"]:
            gaps.append({"theme": theme_for_timestamp(capture["timestamp"]),
                         "timestamp": capture["timestamp"], "original": capture["original"],
                         "payload_digest": missing["cdx_payload_digest"], "reason": missing["reason"]})
    return {"theme_payloads": grouped, "uninspected_payload_captures": gaps,
            "evidence_note": "HTML-declared controls/targets only; no POST request was submitted or observed. "
                             "Matching-digest inference retains the date of each indexed source-page capture."}


def make_summary(db, ranges, source_summary, source_dir, crosswalk, generated):
    counts = {}
    for item in ranges:
        theme = item["theme"]
        hosts = {}
        for host in base.HOSTS:
            row = db.execute("""SELECT COUNT(*) routes,COALESCE(SUM(s.capture_count),0) captures
                  FROM routes r JOIN route_stats s USING(route_id) WHERE r.theme=? AND r.host=?""", (theme, host)).fetchone()
            hosts[host] = {"theme_routes": row["routes"], "unique_capture_tuples": row["captures"]}
        counts[theme] = {"hosts": hosts,
                         "theme_routes": sum(x["theme_routes"] for x in hosts.values()),
                         "unique_capture_tuples": sum(x["unique_capture_tuples"] for x in hosts.values())}
    total = {"unique_capture_tuples": db.execute("SELECT COUNT(*) FROM captures").fetchone()[0],
             "theme_routes": db.execute("SELECT COUNT(*) FROM routes").fetchone()[0],
             "unique_host_paths": db.execute("SELECT COUNT(*) FROM (SELECT authority,path FROM routes GROUP BY authority,path)").fetchone()[0],
             "parameter_name_groups": db.execute("SELECT COUNT(*) FROM parameters").fetchone()[0],
             "parameter_value_form_groups": db.execute("SELECT COUNT(*) FROM parameter_values").fetchone()[0]}
    assert total["unique_capture_tuples"] == source_summary["totals"]["unique_capture_tuples"]
    assert total["unique_host_paths"] == source_summary["totals"]["unique_host_paths"]
    return {
        "schema_version": 1, "generated_utc": generated,
        "grouping": "user-supplied theme date ranges; inclusive UTC capture dates; not visual design verification",
        "date_adjustments": {"2001": "2001-01-01", "2009-11-31": "2009-11-30 (November has 30 days)"},
        "collection_date_window": source_summary["date_window"], "themes": ranges,
        "hosts": list(base.HOSTS), "theme_counts": counts, "totals": total,
        "source_totals": source_summary["totals"],
        "source_coverage": source_summary["source_coverage"],
        "overall_coverage": source_summary["overall_coverage"],
        "source_files": {name: digest_file(source_dir / name) for name in
                         ("inventory.sqlite3", "summary.json", base.REPORT_NAME)},
        "source_generated_utc": source_summary["generated_utc"],
        "normalization": source_summary["normalization"],
        "documentation_sources": source_summary["documentation_sources"],
        "inferred_parameter_glossary": source_summary["inferred_parameter_glossary"],
        "issues": source_summary["issues"],
        "beta_capture_crosswalk": {"filename": "beta_capture_themes.json",
                                   "mapped_capture_count": sum(len(p["captures_in_theme"]) for ps in crosswalk["theme_payloads"].values() for p in ps),
                                   "uninspected_capture_count": len(crosswalk["uninspected_payload_captures"])},
    }


def write_header(stream, summary, individual=False):
    stream.write("STEAM URL / PATH INVENTORY — ORGANIZED BY THEME\n" + "=" * 78 + "\n")
    stream.write(f"Generated: {summary['generated_utc']}\n")
    stream.write("Capture collection window: 2002-01-01 through 2010-12-31, inclusive UTC.\n")
    stream.write("Theme range: 2001-01-01 through 2014-09-22; portions outside the collection window were NOT COLLECTED.\n\n")
    stream.write("DATE AND COVERAGE RULES\n")
    stream.write("- These are the user's theme labels, assigned by exact capture date in UTC, with both endpoints inclusive. "
                 "They are not claims that an archived page's visual design was inspected or matched the theme.\n")
    stream.write("- The supplied start '2001' is read as 2001-01-01. The supplied invalid date 2009-11-31 is corrected to 2009-11-30.\n")
    stream.write("- No new archive collection was performed for this regrouping. 2001 was not collected. "
                 "The 2011 theme contains only the collected 2010-07-28 through 2010-12-31 portion. "
                 "The 2012 theme is entirely outside the collected window. Uncollected is different from no captures found.\n")
    stream.write("- store.steampowered.com remains PARTIAL: only selected scopes were retrieved because broad queries repeatedly failed. "
                 "Do not treat an omitted path or an empty theme as evidence of historical absence.\n")
    stream.write("- The other three named hosts exhausted the available collected CDX pagination for 2002-2010. "
                 "This is an observed archive inventory, not proof of every URL that ever existed. "
                 "Captures do not establish creation dates, continuous availability, or endpoint functionality.\n\n")
    stream.write("IDENTITY AND PARAMETER RULES\n")
    stream.write("One entry per theme and normalized host/path combines every collected capture in that theme, "
                 "including different calendar months. The same path can recur in different themes. "
                 "All raw query parameter names observed for that path in that theme appear once in its schematic URL. "
                 "{value} is a placeholder; names in a union need not have co-occurred in a single request. "
                 "The union is not a validated request. Query strings come from the original URL, never CDX urlkey.\n")
    stream.write("Names and values retain case, percent escapes and '+' spelling. Queries split on '&' and only the first '=' "
                 "per segment. Key-only, assigned-empty and repeated-name forms are retained; empty '&' segments are counted. "
                 "Raw HTML-like names such as amp;id are not repaired or assumed server-supported.\n")
    stream.write("Value lists show every distinct value/form up to 250 for routing/locale selectors "
                 + ", ".join(sorted(base.EXTENDED_VALUE_NAMES)) + ". This display decision alone decodes names and ignores case. "
                 "Other names show all values/forms up to 10. Larger sets show the distinct total and first five plus last five "
                 "in raw lexical order; all names are still included. Full raw values remain recoverable from the source evidence.\n")
    stream.write("Host spelling is lowercased, one terminal DNS dot is removed, and a single leading www is grouped only for "
                 "the four requested hosts. Observed authorities are retained; grouping does not prove functional equivalence. "
                 "Scheme variants and default ports (:80 for HTTP, :443 for HTTPS) combine; nondefault ports stay distinct. "
                 "An empty path becomes '/'; other path case, escaping and slash differences remain distinct. "
                 "The schematic scheme comes from a representative capture: prefer 2xx, then 3xx, then 4xx/5xx, then other status, "
                 "with the earliest in the best class. No status/MIME/asset filtering is applied.\n")
    stream.write("CDX does not reveal POST body fields or request methods. The beta HTML form supplement separately records "
                 "declared POST controls and targets, tied to each source page's capture date. These fields are not inserted into "
                 "query unions. Proof URLs identify indexed captures; replay availability is not guaranteed.\n\n")
    if individual:
        stream.write("This file is one theme from Steam_URL_Path_Inventory_By_Theme.txt. The master contains the full "
                     "cross-theme index, source coverage table and preserved beta form annex.\n\n")
        return
    stream.write("SOURCE COVERAGE\n")
    for source in summary["source_coverage"]:
        counts = source["counts"]
        stream.write(f"{source['host']}: {source['coverage_status']}; "
                     f"{counts.get('unique_capture_rows', 0):,} retained unique tuples; "
                     f"{counts.get('data_rows', 0):,} raw CDX rows in {source['snapshot_page_count']:,} pages.\n")
        if source.get("checkpoint_completion_basis"):
            stream.write("  Basis: " + source["checkpoint_completion_basis"] + "\n")
        for problem in source.get("problems", []):
            stream.write("  Qualification: " + problem + "\n")
        if source.get("collection_mode") == "selected_partitions":
            stream.write("  Partition | Scope | Status | Raw rows | Pages | Complete flag\n")
            for p in source.get("partitions", []):
                scope = p.get("scope") or f"{p.get('match_type', '?')} {p.get('path', '?')}"
                stream.write(f"  {p.get('id', '?')} | {scope} | {p.get('status', 'unknown')} | "
                             f"{p.get('row_count', '?')} | {p.get('page_count', '?')} | {p.get('complete', 'unknown')}\n")
            stream.write("  Complete child partitions do not establish complete host coverage.\n")
    stream.write("\nPARAMETER GLOSSARY — INFERRED\n")
    for item in summary["inferred_parameter_glossary"]:
        stream.write(f"{item['names']} | {item['interpretation']}\n")
    stream.write("Interpretations use names and common URL patterns only; use each route's evidence and values for context.\n")
    stream.write("\nTOTALS\n")
    for key, value in summary["totals"].items():
        stream.write(f"{key}: {value:,}\n")
    stream.write(f"Source monthly entries before regrouping: {summary['source_totals']['monthly_routes']:,}\n")
    stream.write("\nTHEME COUNT INDEX\nTheme | Inclusive date range | Collected portion | Host/path entries | Unique capture tuples\n")
    for item in summary["themes"]:
        counts = summary["theme_counts"][item["theme"]]
        portion = f"{item['collected_window_start']} to {item['collected_window_end']}" if item["collected_window_start"] else "NOT COLLECTED"
        stream.write(f"{item['theme']} | {item['start_date']} to {item['end_date']} | {portion} | "
                     f"{counts['theme_routes']:,} | {counts['unique_capture_tuples']:,}\n")
    stream.write("\nSOURCES AND LINEAGE\n")
    stream.write(f"Regrouped from {base.REPORT_NAME}, its retained capture database, and summary.json. "
                 f"Source generated: {summary['source_generated_utc']}.\n")
    for name, evidence in summary["source_files"].items():
        stream.write(f"{name}: {evidence['bytes']:,} bytes; SHA-256 {evidence['sha256']}\n")
    for source in summary["documentation_sources"]:
        stream.write(f"{source['title']}: {source['url']}\n")
    stream.write("Capture-specific Wayback proofs appear beside each path. Source coordinates and full parameter values "
                 "remain in the previously delivered source evidence and the retained theme database.\n")


def write_beta_theme(stream, theme, crosswalk):
    payloads = crosswalk["theme_payloads"][theme]
    gaps = [capture for capture in crosswalk["uninspected_payload_captures"] if capture["theme"] == theme]
    if not payloads and not gaps:
        return
    stream.write("\nSUPPLEMENTAL BETA HTML / POST-FORM EVIDENCE FOR THIS THEME\n")
    stream.write(crosswalk["evidence_note"] + "\n")
    for payload in payloads:
        stream.write(f"\nPayload {payload['payload_id']} | source page {payload['source_page']}\n")
        stream.write(f"Digest: {payload['payload_digest']}; inspected representative: {payload['representative_wayback_url']}\n")
        for capture in payload["captures_in_theme"]:
            stream.write(f"  Source-page capture {base.iso_timestamp(capture['timestamp'])}: {capture['content_evidence_basis']}\n")
        if not payload["forms"]:
            stream.write("  No form controls observed in this inspected payload.\n")
        for form in payload["forms"]:
            stream.write(f"  Declared form action: {form['method']} {form['action_url']}\n")
            for field in form["fields"]:
                stream.write(f"    Control {base.jdump(field['name'])} ({', '.join(field['control_types'])}): "
                             + "; ".join(field["meanings_from_page"]) + ". "
                             + "; ".join(field["submission_rules"]) + ".\n")
                if field["declared_values_or_options"]:
                    stream.write("      Declared values/options: " + base.jdump(field["declared_values_or_options"]) + "\n")
        if payload["html_url_references"]:
            stream.write("  In-scope HTML URL references (targets are declarations, not target capture facts):\n")
            for ref in payload["html_url_references"]:
                stream.write(f"    {ref['absolute_url']} | {ref['attribute']} | "
                             f"{ref['matching_collected_cdx_captures']} matching raw beta CDX rows in the full source collection\n")
    if gaps:
        stream.write("\n  Uninspected payload gap: /bug_report/; form fields and targets unknown.\n")
        for capture in gaps:
            stream.write(f"    {base.iso_timestamp(capture['timestamp'])} | {capture['original']} | {capture['reason']}\n")


def write_theme_preamble(stream, item, counts):
    stream.write(f"\n## {item['theme']}\n")
    stream.write(f"Inclusive theme dates: {item['start_date']} through {item['end_date']} (UTC).\n")
    if item["collected_window_start"] is None:
        stream.write("NOT COLLECTED: this entire theme falls outside the existing 2002-2010 capture collection. "
                     "The zero below is not a result of querying this period and does not establish absence.\n")
    else:
        stream.write(f"Collected date-window intersection: {item['collected_window_start']} through {item['collected_window_end']}.\n")
        if item["start_date"] != item["collected_window_start"] or item["end_date"] != item["collected_window_end"]:
            stream.write("PARTIAL DATE COVERAGE: portions outside that intersection were not collected.\n")
        stream.write("The inherited public-archive and partial-store coverage limits apply.\n")
    stream.write(f"Theme total: {counts['theme_routes']:,} host/path entries; {counts['unique_capture_tuples']:,} unique capture tuples.\n")


def render(db, output_dir, summary, crosswalk, source_dir, annex):
    theme_dir = output_dir / "themes"
    theme_dir.mkdir(exist_ok=True)
    report_path = output_dir / REPORT_NAME
    machine_path = output_dir / "theme_routes.jsonl.gz"
    output_paths = []
    with report_path.open("w", encoding="utf-8", newline="\n") as master, gzip.open(machine_path, "wt", encoding="utf-8", newline="\n") as machine:
        write_header(master, summary)
        master.write("\nINVENTORY BY THEME\n")
        for item in summary["themes"]:
            theme = item["theme"]
            counts = summary["theme_counts"][theme]
            theme_path = theme_dir / f"{theme}.txt"
            output_paths.append(theme_path)
            with theme_path.open("w", encoding="utf-8", newline="\n") as individual:
                write_header(individual, summary, individual=True)
                for stream in (master, individual):
                    write_theme_preamble(stream, item, counts)
                for host in base.HOSTS:
                    host_counts = counts["hosts"][host]
                    for stream in (master, individual):
                        stream.write(f"\n### {host}\n")
                        stream.write(f"Counts: {host_counts['theme_routes']:,} host/path entries; "
                                     f"{host_counts['unique_capture_tuples']:,} unique capture tuples.\n\n")
                        if not host_counts["theme_routes"]:
                            stream.write("  No data collected for this period.\n" if item["collected_window_start"] is None else
                                         "  No captures observed in the collected portion; historical absence is not established.\n")
                    rows = db.execute("""SELECT r.*,r.theme AS month,s.* FROM routes r JOIN route_stats s USING(route_id)
                        WHERE r.theme=? AND r.host=? ORDER BY r.authority,r.path""", (theme, host))
                    for row in rows:
                        record = base.build_route_record(db, row)
                        record["theme"] = record.pop("month")
                        record["theme_start_date"] = item["start_date"]
                        record["theme_end_date"] = item["end_date"]
                        buffer = io.StringIO()
                        base.write_route(buffer, record)
                        rendered = buffer.getvalue().replace("observed this month", "observed in this theme's collected captures")
                        master.write(rendered)
                        individual.write(rendered)
                        machine.write(base.jdump(record) + "\n")
                for stream in (master, individual):
                    write_beta_theme(stream, theme, crosswalk)
            base.log("rendered_theme", theme=theme, **{key: counts[key] for key in ("theme_routes", "unique_capture_tuples")})
        master.write("\nUNIQUE HOST/PATH INDEX ACROSS COLLECTED THEMES\n")
        master.write("Theme labels below identify observed captures in their date bins, not continuous availability or verified page designs.\n")
        for host in base.HOSTS:
            master.write("\n" + host + "\n")
            rows = db.execute("""SELECT r.authority,r.path,r.theme,s.capture_count FROM routes r
                 JOIN route_stats s USING(route_id) JOIN themes t ON t.theme=r.theme
                 WHERE r.host=? ORDER BY r.authority,r.path,t.ordinal""", (host,))
            for (authority, path), grouped in itertools.groupby(rows, key=lambda row: (row["authority"], row["path"])):
                group = list(grouped)
                master.write(f"  {authority}{path} | {sum(row['capture_count'] for row in group):,} captures | "
                             + ", ".join(row["theme"] for row in group) + "\n")
        master.write("\nEXCLUDED / MALFORMED ORIGINAL URL EVIDENCE\n")
        master.write("These four original malformed host spellings remain outside the route inventory. "
                     "Their theme assignments below use the same exact-date mapping.\n")
        with gzip.open(source_dir / "exclusions_and_issues.jsonl.gz", "rt", encoding="utf-8") as issues:
            for line in issues:
                issue = json.loads(line)
                raw = issue.get("raw", {})
                if isinstance(raw.get("original"), str):
                    theme = theme_for_timestamp(raw["timestamp"])
                    master.write(f"  {base.jdump(raw['original'])} | theme={theme}; timestamp={raw['timestamp']}; "
                                 f"{issue['kind']}/{issue['reason']}; source={issue['source_host']}/{issue.get('page')} row {issue.get('row')}\n")
        master.write("\nPRESERVED SOURCE BETA FORM ANNEX\n")
        master.write("The source annex below is preserved for detailed context. Its month references describe the original source evidence; "
                     "the theme-specific sections above reassign each actual capture using exact dates. "
                     "No evidence is carried across a theme boundary without a capture in that theme. "
                     "References below to raw HTML describe internal inspection files; archived page bodies and EULA prose "
                     "are not redistributed. Derived form/control evidence is retained.\n\n")
        master.write(annex.read_text(encoding="utf-8"))
        master.write("\n")
    return [report_path, machine_path, *output_paths]


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--source-dir", type=Path, default=ROOT / "output")
    parser.add_argument("--output-dir", type=Path, default=ROOT / "theme_output")
    parser.add_argument("--beta-dir", type=Path, default=ROOT.parent / "beta_context")
    args = parser.parse_args()
    args.output_dir.mkdir(parents=True, exist_ok=True)
    ranges = range_records()
    source_summary = json.loads((args.source_dir / "summary.json").read_text(encoding="utf-8"))
    db = build_database(args.source_dir / "inventory.sqlite3", args.output_dir / "theme_inventory.sqlite3", ranges)
    try:
        crosswalk = beta_crosswalk(args.beta_dir / "beta_form_evidence.json")
        summary = make_summary(db, ranges, source_summary, args.source_dir, crosswalk, base.utc_now())
        base.atomic_json(args.output_dir / "theme_ranges.json", {
            "date_adjustments": summary["date_adjustments"], "themes": ranges,
            "inclusive_utc_dates": True, "assignment_basis": "exact CDX capture timestamp", "visual_theme_verified": False})
        base.atomic_json(args.output_dir / "beta_capture_themes.json", crosswalk)
        paths = render(db, args.output_dir, summary, crosswalk, args.source_dir, args.beta_dir / "beta_html_form_annex.txt")
        shutil.copyfile(args.source_dir / "exclusions_and_issues.jsonl.gz", args.output_dir / "exclusions_and_issues.jsonl.gz")
        paths.extend(args.output_dir / name for name in ("theme_ranges.json", "beta_capture_themes.json", "exclusions_and_issues.jsonl.gz"))
        summary["outputs"] = {str(path.relative_to(args.output_dir)): digest_file(path) for path in paths}
        base.atomic_json(args.output_dir / "theme_summary.json", summary)
        base.log("theme_report_complete", report=str(args.output_dir / REPORT_NAME), totals=summary["totals"])
    finally:
        db.close()


if __name__ == "__main__":
    main()
