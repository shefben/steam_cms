STEAM URL INVENTORY ORGANIZED BY THEME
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
