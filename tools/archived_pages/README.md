# Archived page importers

Generate the custom-page data that `sql/install_legacy_pages.php` loads into
`custom_pages` from the archived copies under `archived_steampowered/`.

| Script | Output |
|---|---|
| `gen_2002_2003_pages.py` | JSON for `sql/legacy_pages_2002_2003.php` (2002 beta site, 2002/2003 support site) |
| `gen_minisite_pages.py` | JSON for `sql/legacy_pages_minisites.php`, the layouts `themes/_shared/layouts/minisite_*.twig`, the assets in `images/minisites/<site>/`, and the path map for `cms/legacy_paths_minisites.php` |

The JSON is turned into the `sql/legacy_pages_*.php` data files (a PHP array
of `[slug, page_name, title, content, theme scope, template]` rows). Historic
URLs are mapped to `index.php?area=<slug>` in `cms/legacy_paths.php`, which
`error.php` consults before returning 404.

Hand adjustments applied after generation (keep them when regenerating):
- `steamworks` (2008 version) is scoped to `2008` only; 2007_v1/2007_v2 keep
  their own Steamworks page.
- `steamworks_ov_*` (2010 version) is scoped to `2009,2010,2011`.
- `activateati_dl_redirect` loads its script from
  `images/minisites/activateati/GeneratedItems/CSScriptLib.js`.
