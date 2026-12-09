#!/usr/bin/env python3
"""Independently audit the theme regrouping against the retained source captures.

No builder imports and no network calls. Date boundaries, query parsing, value
aggregation and display selection are independently specified here.
"""
from __future__ import annotations

import argparse
from bisect import bisect_right
from collections import Counter, defaultdict
from datetime import date, datetime, timedelta, timezone
import gzip
import hashlib
import json
from pathlib import Path
import sqlite3
from urllib.parse import unquote_plus, urlsplit

ROOT = Path(__file__).resolve().parent
THEMES = [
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
]
BOUNDS = [(t, s.replace("-", "") + "000000", e.replace("-", "") + "235959")
          for t, s, e in THEMES]
STARTS = [s for _, s, _ in BOUNDS]
EXTENDED = {
    "area", "action", "do", "cmd", "skin", "tab", "view", "l", "lang", "language",
    "cc", "country", "sort_by", "sort_order", "sort_last", "size", "client",
}


def assign(timestamp):
    i = bisect_right(STARTS, timestamp) - 1
    if i < 0 or timestamp > BOUNDS[i][2]:
        return None
    return BOUNDS[i][0]


def sha256(path):
    h = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def sql_case(column):
    return "CASE " + " ".join(
        f"WHEN {column} BETWEEN '{s}' AND '{e}' THEN '{t}'" for t, s, e in BOUNDS
    ) + " ELSE NULL END"


def checked(condition, name, details=None):
    if not condition:
        raise AssertionError(json.dumps({"check": name, "details": details}, ensure_ascii=False))


def counter_rows(db, sql):
    return {tuple(row[:-1]): row[-1] for row in db.execute(sql)}


def expected_parameter_line(parameter):
    dump = lambda value: json.dumps(value, ensure_ascii=False, separators=(",", ":"))
    values = ["<key-only; no '='>" if v["form"] == "key-only" else dump(v["value"])
              for v in parameter["values"]]
    label = "all values" if parameter["values_complete"] else "10 lexical samples"
    flags = []
    if parameter["repeated_capture_count"]:
        flags.append(f"name repeated in {parameter['repeated_capture_count']:,} captures")
    if parameter["blank_value_capture_count"]:
        flags.append(f"blank assigned value in {parameter['blank_value_capture_count']:,} captures")
    if parameter["key_only_capture_count"]:
        flags.append(f"key-only in {parameter['key_only_capture_count']:,} captures")
    suffix = "; " + "; ".join(flags) if flags else ""
    return (f"    Parameter {dump(parameter['name'])} -> [{', '.join(values)}] "
            f"({label}; {parameter['distinct_value_count']:,} distinct value/forms; "
            f"{parameter['capture_count']:,} captures; {parameter['occurrence_count']:,} occurrences{suffix}).")


def text_route_parameters(text):
    """Extract every displayed route and its exact displayed parameter lines."""
    found = []
    current = None
    params = []
    for line in text.split("\n"):
        if line.startswith(("  http://", "  https://")):
            if current is not None:
                found.append((current, tuple(params)))
            current, params = line[2:], []
        elif line.startswith("    Parameter "):
            checked(current is not None, "parameter line belongs to an entry")
            params.append(line)
    if current is not None:
        found.append((current, tuple(params)))
    return found


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--output", type=Path, default=ROOT / "theme_output")
    args = parser.parse_args()
    out = args.output
    report = {"status": "running", "generated_utc": datetime.now(timezone.utc).isoformat(),
              "checks": [], "counts": {}, "files": {}}
    checks = report["checks"]

    def passed(name, **details):
        checks.append({"name": name, "status": "passed", **details})
        print(json.dumps(checks[-1], ensure_ascii=False), flush=True)

    for i, (theme, start, end) in enumerate(THEMES):
        checked(date.fromisoformat(start) <= date.fromisoformat(end), "valid date interval", theme)
        checked(assign(start.replace("-", "") + "000000") == theme, "inclusive first second", theme)
        checked(assign(end.replace("-", "") + "235959") == theme, "inclusive last second", theme)
        if i:
            previous = THEMES[i - 1]
            checked(date.fromisoformat(previous[2]) + timedelta(days=1) == date.fromisoformat(start),
                    "contiguous nonoverlapping ranges", theme)
    checked(assign("20001231235959") is None and assign("20140923000000") is None,
            "outside requested ranges")
    passed("All 16 date intervals and 32 exact inclusive edge timestamps are correct; no overlaps or gaps")

    source = ROOT / "output" / "inventory.sqlite3"
    target = out / "theme_inventory.sqlite3"
    db = sqlite3.connect(f"file:{target}?mode=ro", uri=True)
    db.execute("ATTACH DATABASE ? AS source", (f"file:{source}?mode=ro",))
    db.execute("PRAGMA temp_store=FILE")
    db.execute("PRAGMA cache_size=-65536")
    source_count = db.execute("SELECT COUNT(*) FROM source.captures").fetchone()[0]
    target_count = db.execute("SELECT COUNT(*) FROM captures").fetchone()[0]
    checked(source_count == target_count == 683611, "unique capture total", [source_count, target_count])
    for left, right in [("source.captures", "captures"), ("captures", "source.captures")]:
        missing = db.execute(f"SELECT COUNT(*) FROM {left} a LEFT JOIN {right} b USING(signature) "
                             "WHERE b.signature IS NULL").fetchone()[0]
        checked(missing == 0, "capture signature set equality", {"from": left, "missing": missing})
    cols = [r[1] for r in db.execute("PRAGMA table_info(captures)") if r[1] not in {"signature", "route_id"}]
    mismatch_sql = " OR ".join(f"a.{c} IS NOT b.{c}" for c in cols)
    mismatch = db.execute("SELECT COUNT(*) FROM captures a JOIN source.captures b USING(signature) "
                           f"WHERE {mismatch_sql}").fetchone()[0]
    checked(mismatch == 0, "all retained capture fields unchanged", mismatch)
    wrong_routes = db.execute("""SELECT COUNT(*) FROM captures c
        JOIN routes r ON r.route_id=c.route_id
        JOIN source.captures sc ON sc.signature=c.signature
        JOIN source.routes sr ON sr.route_id=sc.route_id
        WHERE r.authority IS NOT sr.authority OR r.host IS NOT sr.host OR r.path IS NOT sr.path
           OR r.theme IS NOT """ + sql_case("c.timestamp")).fetchone()[0]
    checked(wrong_routes == 0, "all captures assigned to exact expected theme and host/path", wrong_routes)
    passed("All 683,611 source signatures, retained capture fields, host/path identities and exact-date assignments preserved")

    themes_in_db = list(db.execute("SELECT theme,start_date,end_date FROM themes ORDER BY ordinal"))
    checked(themes_in_db == THEMES, "theme metadata exact match", themes_in_db)
    expected_groups = counter_rows(db, "SELECT " + sql_case("c.timestamp") + ",r.host,r.authority,r.path,COUNT(*) "
                                  "FROM source.captures c JOIN source.routes r USING(route_id) GROUP BY 1,2,3,4")
    actual_groups = counter_rows(db, "SELECT r.theme,r.host,r.authority,r.path,COUNT(*) "
                                "FROM captures c JOIN routes r USING(route_id) GROUP BY 1,2,3,4")
    checked(expected_groups == actual_groups, "all theme/host/path counts match")
    route_rows = list(db.execute("SELECT route_id,theme,host,authority,path FROM routes"))
    route_ids = {(t, h, a, p): rid for rid, t, h, a, p in route_rows}
    checked(len(route_ids) == len(route_rows) == len(expected_groups) == 27638,
            "one route row for each theme/host/path")
    checked(db.execute("SELECT COUNT(*) FROM (SELECT authority,path FROM routes GROUP BY authority,path)").fetchone()[0]
            == 17389, "global distinct paths preserved")
    per_theme = {t: {"capture_tuples": 0, "path_entries": 0} for t, _, _ in THEMES}
    for (t, h, a, p), n in expected_groups.items():
        per_theme[t]["capture_tuples"] += n
        per_theme[t]["path_entries"] += 1
    report["counts"].update(capture_tuples=source_count, theme_path_entries=len(route_rows),
                            distinct_host_paths=17389, themes=per_theme)
    passed("All 27,638 theme/path groups and their capture counts match independent source aggregation")

    # Reconstruct parameters directly from the source original URLs. This does not
    # use the builder's parser or source monthly parameter tables.
    parameter_expected = defaultdict(lambda: [0, 0, 0, 0, 0])
    value_expected = defaultdict(lambda: [0, 0])
    empty_expected = defaultdict(lambda: [0, 0])
    route_queries = Counter()
    captures_with_nonempty_query = 0
    for timestamp, original, stored_query, query_present, host, authority, path in db.execute(
        "SELECT c.timestamp,c.original,c.query,c.query_present,r.host,r.authority,r.path "
        "FROM source.captures c JOIN source.routes r USING(route_id)"
    ):
        theme = assign(timestamp)
        rid = route_ids[(theme, host, authority, path)]
        query = urlsplit(original).query
        checked(query == stored_query, "source stored query matches original", original)
        present = int("?" in original.split("#", 1)[0])
        checked(present == query_present, "query delimiter flag matches original", original)
        route_queries[(rid, query, present)] += 1
        if not query:
            continue
        captures_with_nonempty_query += 1
        pieces = query.split("&")
        empty_count = pieces.count("")
        if empty_count:
            empty_expected[rid][0] += empty_count
            empty_expected[rid][1] += 1
        forms = Counter()
        name_occurrences = Counter()
        blank_names = set()
        key_only_names = set()
        for piece in pieces:
            if not piece:
                continue
            name, delimiter, value = piece.partition("=")
            equals = int(bool(delimiter))
            forms[(name, equals, value)] += 1
            name_occurrences[name] += 1
            if equals and not value:
                blank_names.add(name)
            if not equals:
                key_only_names.add(name)
        for (name, equals, value), occurrences in forms.items():
            expected = value_expected[(rid, name, equals, value)]
            expected[0] += occurrences
            expected[1] += 1
        for name, occurrences in name_occurrences.items():
            expected = parameter_expected[(rid, name)]
            expected[0] += occurrences
            expected[1] += 1
            expected[2] += int(occurrences > 1)
            expected[3] += int(name in blank_names)
            expected[4] += int(name in key_only_names)
    parameter_actual = {(r[0], r[1]): list(r[2:]) for r in db.execute(
        "SELECT route_id,name,occurrence_count,capture_count,repeated_capture_count,"
        "blank_value_capture_count,key_only_capture_count FROM parameters")}
    value_actual = {tuple(r[:4]): list(r[4:]) for r in db.execute(
        "SELECT route_id,name,has_equals,value,occurrence_count,capture_count FROM parameter_values")}
    empty_actual = {r[0]: list(r[1:]) for r in db.execute("SELECT * FROM query_anomalies")}
    query_actual = {tuple(r[:3]): r[3] for r in db.execute(
        "SELECT route_id,query,query_present,capture_count FROM route_queries")}
    checked(parameter_expected == parameter_actual, "all parameter name aggregates equal independent parsing")
    checked(value_expected == value_actual, "all parameter value/form aggregates equal independent parsing")
    checked(empty_expected == empty_actual, "all empty query segment aggregates equal independent parsing")
    checked(route_queries == query_actual, "all route query variants equal independent parsing")
    report["counts"].update(parameter_name_groups=len(parameter_expected),
                            parameter_value_form_groups=len(value_expected),
                            distinct_route_query_forms=len(route_queries),
                            captures_with_nonempty_query=captures_with_nonempty_query)
    passed("Every raw original query independently parsed; all names, values, forms, repeats, blank values and occurrence/capture counts match",
           parameter_name_groups=len(parameter_expected), parameter_value_form_groups=len(value_expected))

    # Independently recompute each route's statistics and expected proof from its
    # verified captures, then verify every displayed/machine-readable route.
    stats_expected = {r[0]: tuple(r[1:]) for r in db.execute("""SELECT route_id,COUNT(*),MIN(timestamp),MAX(timestamp),
        COUNT(DISTINCT original),SUM(query_present),SUM(query_present AND query=''),SUM(fragment_present)
        FROM captures GROUP BY route_id""")}
    stats_actual = {r[0]: tuple(r[1:]) for r in db.execute("SELECT * FROM route_stats")}
    checked(stats_expected == stats_actual, "all route statistics match verified captures")
    names_by_route = defaultdict(list)
    forms_by_parameter = defaultdict(list)
    for rid, name in parameter_expected:
        names_by_route[rid].append(name)
    for key, counts in value_expected.items():
        rid, name, equals, value = key
        forms_by_parameter[(rid, name)].append((equals, value, *counts))
    for names in names_by_route.values():
        names.sort()
    for forms in forms_by_parameter.values():
        forms.sort()
    stats_keys = ("capture_count", "first_capture", "last_capture", "distinct_original_urls",
                  "captures_with_query_separator", "bare_query_captures", "captures_with_fragment")
    parameter_keys = ("occurrence_count", "capture_count", "repeated_capture_count",
                      "blank_value_capture_count", "key_only_capture_count")
    expected_urls = defaultdict(list)
    expected_parameter_lines = defaultdict(list)
    seen = set()
    displayed_parameters = 0
    with gzip.open(out / "theme_routes.jsonl.gz", "rt", encoding="utf-8") as stream:
        for line in stream:
            record = json.loads(line)
            key = (record["theme"], record["host"], record["normalized_authority"], record["path"])
            checked(key not in seen and key in route_ids, "each JSONL route present exactly once", key)
            seen.add(key)
            rid = route_ids[key]
            checked(tuple(record[k] for k in stats_keys) == stats_expected[rid], "JSONL route stats", key)
            checked([p["name"] for p in record["parameters"]] == names_by_route[rid],
                    "no parameter omitted from displayed route", key)
            for parameter in record["parameters"]:
                displayed_parameters += 1
                name = parameter["name"]
                checked([parameter[k] for k in parameter_keys] == parameter_expected[(rid, name)],
                        "JSONL parameter counts", [key, name])
                forms = forms_by_parameter[(rid, name)]
                limit = 250 if unquote_plus(name).lower() in EXTENDED else 10
                selected = forms if len(forms) <= limit else forms[:5] + forms[-5:]
                expected_values = [{"form": "assigned" if equals else "key-only",
                                    "value": value if equals else None,
                                    "occurrence_count": occurrences, "capture_count": captures}
                                   for equals, value, occurrences, captures in selected]
                checked(parameter["values"] == expected_values, "JSONL displayed parameter values", [key, name])
                checked(parameter["distinct_value_count"] == len(forms)
                        and parameter["values_complete"] == (len(forms) <= limit),
                        "JSONL parameter display completeness flags", [key, name])
            proof_row = db.execute("SELECT timestamp,original,statuscode,mimetype,scheme,source_host,source_page,source_row "
                                   "FROM captures WHERE route_id=? "
                                   "ORDER BY status_rank,timestamp,original,signature LIMIT 1", (rid,)).fetchone()
            proof = record["representative"]
            checked(tuple(proof[k] for k in ("timestamp", "original", "statuscode", "mimetype")) == proof_row[:4],
                    "JSONL proof record", key)
            checked(proof["source_host"] == proof_row[5] and proof["source_page"] == proof_row[6]
                    and proof["source_row_including_header"] == proof_row[7], "JSONL proof provenance", key)
            checked(proof["wayback_url"] == f"https://web.archive.org/web/{proof_row[0]}/{proof_row[1]}",
                    "JSONL proof URL", key)
            canonical = f"{proof_row[4]}://{key[2]}{key[3]}"
            if names_by_route[rid]:
                canonical += "?" + "&".join(name + "={value}" for name in names_by_route[rid])
            checked(record["canonical_url"] == canonical, "JSONL canonical union URL", key)
            expected_urls[key[0]].append(canonical)
            expected_parameter_lines[key[0]].append((canonical, tuple(
                expected_parameter_line(parameter) for parameter in record["parameters"])))
    checked(seen == set(route_ids), "no route omitted from JSONL")
    checked(displayed_parameters == len(parameter_expected), "no parameter group omitted from JSONL")
    passed("All JSONL routes, all displayed parameter groups/values, exact schematic URLs and capture proof/provenance verified")

    # Text checks are intentionally driven by canonical route lines, not counts
    # stated in prose. Details are additionally compared to the JSONL above.
    text_files = sorted((out / "themes").glob("*.txt"))
    if not text_files:
        text_files = sorted((out / "by_theme").glob("*.txt"))
    checked(len(text_files) == 16, "one text file for each theme", [p.name for p in text_files])
    theme_text_names = set()
    total_text_parameters = 0
    for path in text_files:
        theme = path.stem
        if theme not in per_theme:
            theme = next((t for t, _, _ in THEMES if path.name == f"Steam_URL_Paths_{t}.txt"), theme)
        checked(theme in per_theme and theme not in theme_text_names, "theme text filename", path.name)
        theme_text_names.add(theme)
        content = path.read_text(encoding="utf-8")
        urls = [line[2:] for line in content.split("\n") if line.startswith(("  http://", "  https://"))]
        checked(Counter(urls) == Counter(expected_urls[theme]), "all text route lines match JSONL", path.name)
        checked(Counter(text_route_parameters(content)) == Counter(expected_parameter_lines[theme]),
                "all displayed text parameter names/values/counts match verified JSONL", path.name)
        nparams = sum(line.startswith("    Parameter ") for line in content.split("\n"))
        expected_nparams = sum(len(names_by_route[rid]) for (t, h, a, p), rid in route_ids.items() if t == theme)
        checked(nparams == expected_nparams, "all text parameter group lines present", path.name)
        total_text_parameters += nparams
        checked("this month" not in content, "no stale monthly grouping wording", path.name)
    master = out / "Steam_URL_Path_Inventory_By_Theme.txt"
    master_text = master.read_text(encoding="utf-8")
    master_urls = [line[2:] for line in master_text.split("\n") if line.startswith(("  http://", "  https://"))]
    checked(Counter(master_urls) == Counter(url for urls in expected_urls.values() for url in urls),
            "all master text routes present exactly once per theme")
    checked(Counter(text_route_parameters(master_text)) == Counter(
        entry for entries in expected_parameter_lines.values() for entry in entries),
        "all master text parameter names/values/counts match verified JSONL")
    checked(sum(line.startswith("    Parameter ") for line in master_text.split("\n")) == len(parameter_expected),
            "all master text parameter groups present")
    checked(total_text_parameters == len(parameter_expected), "all per-theme text parameter groups present")
    passed("Every route and every parameter group is present in master text and exactly one corresponding per-theme file")

    # Require visible coverage caveats; source is not a new 2001–2014 collection.
    checked("2009-11-31" in master_text and "2009-11-30" in master_text,
            "invalid date correction disclosed")
    checked("2001" in master_text and "2010-12-31" in master_text and "not collected" in master_text.lower(),
            "uncollected years disclosed")
    checked("store.steampowered.com" in master_text and "partial" in master_text.lower(),
            "store host partial coverage disclosed")
    checked("date" in master_text.lower() and "visual design" in master_text.lower(),
            "date grouping distinguished from visual verification")
    passed("Date correction, uncollected portions, partial store coverage and date-based theme definition disclosed")

    summary = json.loads((out / "theme_summary.json").read_text(encoding="utf-8"))
    checked(summary["totals"] == {
        "unique_capture_tuples": source_count, "theme_routes": len(route_rows), "unique_host_paths": 17389,
        "parameter_name_groups": len(parameter_expected), "parameter_value_form_groups": len(value_expected)},
        "summary total counts match independent aggregation")
    checked(set(summary["theme_counts"]) == set(per_theme), "summary contains every theme")
    for theme, expected in per_theme.items():
        actual = summary["theme_counts"][theme]
        checked(actual["theme_routes"] == expected["path_entries"]
                and actual["unique_capture_tuples"] == expected["capture_tuples"],
                "summary per-theme counts", theme)
        for host, host_values in actual["hosts"].items():
            host_groups = {k: v for k, v in expected_groups.items() if k[0] == theme and k[1] == host}
            checked(host_values["theme_routes"] == len(host_groups)
                    and host_values["unique_capture_tuples"] == sum(host_groups.values()),
                    "summary per-theme host counts", [theme, host])
    checked([(r["theme"], r["start_date"], r["end_date"]) for r in summary["themes"]] == THEMES,
            "summary theme date definitions")
    for r in summary["themes"]:
        lo, hi = max(r["start_date"], "2002-01-01"), min(r["end_date"], "2010-12-31")
        if lo > hi:
            lo = hi = None
        checked(r["collected_window_start"] == lo and r["collected_window_end"] == hi,
                "summary effective collected date coverage", r["theme"])
    source_summary = json.loads((ROOT / "output" / "summary.json").read_text(encoding="utf-8"))
    checked(summary["source_coverage"] == source_summary["source_coverage"]
            and summary["overall_coverage"] == source_summary["overall_coverage"],
            "source collection coverage and qualifications unchanged")
    passed("Summary totals, per-theme/host counts, date metadata and inherited source coverage all verified")
    report["source_monthly_summary_sha256"] = sha256(ROOT / "output" / "summary.json")
    report["artifacts"] = []
    for path in [master, out / "theme_summary.json", out / "theme_routes.jsonl.gz", *text_files]:
        info = {"bytes": path.stat().st_size, "sha256": sha256(path)}
        report["files"][str(path.relative_to(out))] = info
        report["artifacts"].append({"path": str(path.resolve()), **info})
    report["status"] = "passed"
    report["generated_utc"] = datetime.now(timezone.utc).isoformat()
    report["auditor_source_sha256"] = sha256(Path(__file__))
    destination = out / "theme_audit.json"
    destination.write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(json.dumps({"status": "passed", "output": str(destination), "counts": report["counts"]}), flush=True)


if __name__ == "__main__":
    main()
