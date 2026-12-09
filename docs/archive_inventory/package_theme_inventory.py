#!/usr/bin/env python3
"""Package the verified theme inventory, per-theme text, and source evidence."""

from __future__ import annotations

import hashlib
import json
from pathlib import Path
import zipfile


ROOT = Path(__file__).resolve().parent
WORK = ROOT.parent
OUT = ROOT / "theme_output"
SOURCE = ROOT / "output"
HOSTS = (
    "beta.valvesoftware.com", "steampowered.com",
    "storefront.steampowered.com", "store.steampowered.com",
)
LABELS = (
    "2002_v1", "2002_v2", "2003_v1", "2003_v2", "2004", "2005_v1",
    "2005_v2", "2006_v1", "2006_v2", "2007_v1", "2007_v2", "2008",
    "2009", "2010", "2011", "2012",
)


def sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def main() -> None:
    audit_file = OUT / "theme_audit.json"
    audit = json.loads(audit_file.read_text(encoding="utf-8"))
    if audit.get("status") != "passed":
        raise ValueError("A passing independent theme audit is required")
    beta_audit = json.loads((ROOT / "theme_audit" / "beta_crosswalk_audit.json").read_text(encoding="utf-8"))
    if beta_audit.get("status") != "passed":
        raise ValueError("A passing beta form crosswalk audit is required")
    required = {
        OUT / "Steam_URL_Path_Inventory_By_Theme.txt",
        OUT / "theme_summary.json",
        OUT / "theme_routes.jsonl.gz",
        *(OUT / "themes" / (label + ".txt") for label in LABELS),
    }
    audited = set()
    for artifact in audit.get("artifacts", []) + beta_audit.get("artifacts", []):
        path = Path(artifact["path"])
        if not path.is_absolute():
            path = WORK / path
        path = path.resolve()
        if path.stat().st_size != artifact["bytes"] or sha256(path) != artifact["sha256"]:
            raise ValueError(f"Artifact changed after audit: {path.name}")
        audited.add(path)
    if required - audited:
        raise ValueError("Missing audited artifacts: " + ", ".join(str(x) for x in sorted(required - audited)))

    readme = OUT / "README_THEME_PACKAGE.txt"
    readme.write_text("""STEAM URL INVENTORY ORGANIZED BY THEME
======================================

START HERE
Open archive_inventory/theme_output/Steam_URL_Path_Inventory_By_Theme.txt.
The themes/ directory alongside it contains one text file for each of the
16 requested theme labels. The master also includes the cross-theme path index
and the separate beta form evidence appendix.

DATE AND COVERAGE RULES
Theme membership uses each capture's exact UTC date and inclusive user-supplied
date ranges. A theme label is the user's date classification, not a finding that
every archived page in that range displayed that design.
The supplied 2009-11-31 endpoint is corrected to 2009-11-30. The year-only start
2001 means 2001-01-01. Date windows are contiguous and do not overlap.

The original collected window remains 2002-01-01 through 2010-12-31:
- 2002_v1 lacks the uncollected 2001 part of its date range.
- 2011 contains only the collected 2010-07-28 through 2010-12-31 portion.
- 2012 is an explicit uncollected placeholder. Zero listed entries does not
  mean that no URLs or Wayback captures existed in that period.
The store.steampowered.com source remains partial: only selected query scopes
were retrieved. See the master report and source summary for precise coverage.
The other three source collections exhausted their available CDX response
chains, subject to the archive's own omissions and restrictions.

Each theme has one entry per normalized authority/path, combining all query
variants in that theme. Raw parameter names are retained. A displayed union URL
is a schema; it does not assert that all names appeared in one request. The same
path can appear in multiple themes when supported by captures in those ranges.
URL-query evidence and HTML-declared POST form controls remain distinct.

RESULTS
683,611 unique retained capture tuples are assigned exactly once.
27,638 theme/path entries represent 17,389 distinct paths across the four hosts.
The original source had 53,762 month/path entries. Regrouping does not expand
the historical collection or fill existing source gaps.

PACKAGE CONTENTS
- archive_inventory/theme_output: master and per-theme text files, theme ranges,
  summary, machine-readable merged routes, and independent verification.
- archive_inventory/raw: original public CDX pages and acquisition manifests.
- archive_inventory/output: source summary, audit, and excluded-row evidence.
- archive_inventory/audits: original source pagination and query-slice checks.
- archive_inventory/theme_audit: independently calculated expected theme counts.
- beta_context: derived form and URL observations and capture/digest evidence.
- Python utilities: source collection/aggregation, theme regrouping, verification,
  and packaging. Full SQLite databases can be regenerated and are not bundled.
Archived HTML page bodies and full agreement prose are not redistributed.

REBUILD OFFLINE (PYTHON 3 STANDARD LIBRARY)
From the extracted package root:
  python archive_inventory/build_report.py --annex beta_context/beta_html_form_annex.txt --keep-database
  python archive_inventory/audit_report.py --raw-root archive_inventory/raw --output-root archive_inventory/output
  python archive_inventory/build_theme_report.py
  python archive_inventory/audit_theme_report.py

The source and theme audit utilities are included; use --help for available
arguments. Acquisition utilities are provenance and are not needed to regroup.
Do not overwrite the selected-partition store source with a new host collector.

FILE INTEGRITY
theme_package_manifest.json records each member's byte size and SHA-256 hash.
The manifest itself is excluded from its own list. The independent theme audit
records the exact report and per-theme files verified before packaging.
""", encoding="utf-8")

    files = set(required) | {audit_file, readme}
    for path in OUT.rglob("*"):
        if (path.is_file() and path.suffix in (".txt", ".json", ".gz", ".csv")
                and path.name not in ("theme_package_manifest.json", "package_receipt.json")):
            files.add(path)
    for name in (
        "build_report.py", "audit_report.py", "build_theme_report.py",
        "audit_theme_report.py", "collect_cdx.py", "audit_boundaries.py",
        "merge_store_partitions.py", "package_theme_inventory.py",
    ):
        path = ROOT / name
        if path.is_file():
            files.add(path)
    for name in ("summary.json", "audit_report.json", "exclusions_and_issues.jsonl.gz"):
        files.add(SOURCE / name)
    for host in HOSTS:
        files.update((ROOT / "raw" / host).glob("page_*.json.gz"))
        files.add(ROOT / "raw" / host / "state.json")
    for directory in (ROOT / "audits", ROOT / "theme_audit"):
        files.update(p for p in directory.rglob("*")
                     if p.is_file() and p.suffix in (".json", ".gz", ".py"))
    for name in (
        "beta_html_form_annex.txt", "beta_form_evidence.json",
        "beta_form_parameters.csv", "beta_html_url_observations.csv",
        "beta_digest_capture_map.csv", "beta_form_observations_by_capture.csv",
        "beta_url_observations_by_capture.csv", "beta_replay_failures.json",
        "beta_validation_summary.json",
    ):
        files.add(WORK / "beta_context" / name)
    for path in files:
        if not path.is_file():
            raise FileNotFoundError(path)
    manifest = OUT / "theme_package_manifest.json"
    records = [{"path": str(p.relative_to(WORK)), "bytes": p.stat().st_size,
                "sha256": sha256(p)} for p in sorted(files)]
    manifest.write_text(json.dumps({
        "title": "Steam URL inventory organized by user-defined theme date ranges",
        "source_date_window_utc": ["2002-01-01", "2010-12-31"],
        "coverage": "Archive snapshot; store host remains partial; no collection outside source dates",
        "files": records,
    }, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

    target = OUT / "Steam_URL_Path_Inventory_By_Theme.zip"
    temporary = target.with_suffix(".zip.tmp")
    with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_DEFLATED,
                         compresslevel=6, allowZip64=True) as archive:
        for path in sorted(files):
            archive.write(path, str(path.relative_to(WORK)),
                          compress_type=zipfile.ZIP_STORED if path.suffix == ".gz" else zipfile.ZIP_DEFLATED)
        archive.write(manifest, str(manifest.relative_to(WORK)))
    temporary.replace(target)
    with zipfile.ZipFile(target) as archive:
        bad = archive.testzip()
        if bad:
            raise ValueError("ZIP integrity failure: " + bad)
        members = archive.namelist()
        if len(members) != len(set(members)):
            raise ValueError("Duplicate ZIP member names")
    receipt = {"path": str(target), "bytes": target.stat().st_size,
               "sha256": sha256(target), "member_count": len(files) + 1,
               "audit_sha256": sha256(audit_file), "zip_crc_check": "passed"}
    (OUT / "package_receipt.json").write_text(json.dumps(receipt, indent=2) + "\n", encoding="utf-8")
    print(json.dumps(receipt, indent=2))


if __name__ == "__main__":
    main()
