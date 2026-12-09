# CMS page audit against archived steampowered.com URLs

Generated 2026-12-02. One file per theme lists every archived page URL from that theme's date range that has no working page in the CMS.

| Theme | Dates | Audited | ✅ Works | ✅ Works at other URL | ❌ Missing page | ❌ Missing data | ❌ Broken | ❌ Off-site | ❌ Files | ⚠️ Malformed |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| [2002_v1](2002_v1.md) | 2001-01-01 → 2002-03-15 | 4 | 1 | 0 | 3 | 0 | 0 | 0 | 0 | 0 |
| [2002_v2](2002_v2.md) | 2002-03-16 → 2002-12-31 | 37 | 3 | 6 | 24 | 0 | 1 | 0 | 3 | 0 |
| [2003_v1](2003_v1.md) | 2003-01-01 → 2003-06-28 | 98 | 5 | 67 | 6 | 17 | 2 | 0 | 1 | 0 |
| [2003_v2](2003_v2.md) | 2003-06-29 → 2004-03-25 | 455 | 47 | 200 | 16 | 176 | 2 | 0 | 10 | 4 |
| [2004](2004.md) | 2004-03-26 → 2004-10-20 | 1185 | 234 | 72 | 42 | 405 | 398 | 0 | 30 | 4 |
| [2005_v1](2005_v1.md) | 2004-10-21 → 2005-03-23 | 1258 | 348 | 107 | 53 | 694 | 28 | 0 | 19 | 9 |
| [2005_v2](2005_v2.md) | 2005-03-24 → 2006-01-10 | 1050 | 444 | 96 | 81 | 347 | 62 | 0 | 16 | 4 |
| [2006_v1](2006_v1.md) | 2006-01-11 → 2006-09-15 | 715 | 73 | 205 | 84 | 54 | 285 | 0 | 14 | 0 |
| [2006_v2](2006_v2.md) | 2006-09-16 → 2006-12-15 | 2073 | 277 | 963 | 438 | 197 | 102 | 0 | 20 | 76 |
| [2007_v1](2007_v1.md) | 2006-12-16 → 2007-03-23 | 3045 | 358 | 877 | 1276 | 449 | 34 | 0 | 48 | 3 |
| [2007_v2](2007_v2.md) | 2007-03-24 → 2008-03-09 | 16253 | 1189 | 3110 | 10071 | 1739 | 65 | 0 | 44 | 35 |
| [2008](2008.md) | 2008-03-10 → 2009-11-30 | 15988 | 1393 | 4897 | 7691 | 1762 | 87 | 0 | 75 | 83 |
| [2009](2009.md) | 2009-12-01 → 2010-04-26 | 4723 | 44 | 3471 | 328 | 831 | 29 | 0 | 14 | 6 |
| [2010](2010.md) | 2010-04-27 → 2010-07-27 | 3922 | 37 | 1835 | 1429 | 588 | 25 | 0 | 2 | 6 |
| [2011](2011.md) | 2010-07-28 → 2012-08-14 | 3714 | 47 | 1416 | 1562 | 644 | 29 | 0 | 9 | 7 |
| [2012](2012.md) | 2012-08-15 → 2014-09-22 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

Counts below are theme/URL pairs (the same URL is counted once per theme it was archived in). Across all themes: **54,520** page units audited. **4,500** work at the archived URL and **17,322** work only at a different CMS URL. Not working: **23,104** missing pages, **7,903** missing database records, **1,149** broken pages, **305** missing files and **237** malformed archive URLs.

## Main causes (fixing these clears most of the lists)

### 1. Historic URLs are not routed to pages that already exist (17,322)

The page renders, but only at the CMS's own URL. The root `.htaccess` only redirects the bare `/v/`, `/v2/`, `/v3/` folders, and nothing else maps the old URL shapes. The rewrites that would recover them:

| Archived form | CMS page that answers it | Pairs |
|---|---|---:|
| store `/news/N` | `index.php?area=news&id=N` | 8,124 |
| storefront `/v/index.php?…`, `/v2/index.php?…` | `index.php?…` (same query) | 7,285 |
| store `/sub/N` | `index.php?area=package&SubId=N` | 1,248 |
| `/forums/<script>` | `/vb3612/<script>` | 470 |
| `/status/…html`, `/faq.htm`, `/getsteamnow.htm`, `/survey`… | `index.php?area=<name>` | 115 |
| `area=productnews_CSS` | `/productnews.php` | 29 |

### 2. Storefront areas with no handler (biggest missing-page families)

`index.php` falls through to `<area>.php` and then `error.php` for these, in every theme where they were archived:

| Area / path | Pairs | Distinct URLs | Themes |
|---|---:|---:|---|
| `area=screenshots&id=` | 7,489 | 6,051 | 2006_v2 – 2008 |
| `area=redirect&id=&app=` / `&preload=` / `&media=` | 3,485 | 2,671 | 2006_v1 – 2011 |
| `/video/N` (only reaches the generic "All Media" page) | 2,348 | 1,666 | 2009 – 2011 |
| `area=posts` (news posts) | 1,837 | 1,805 | 2008 – 2011 |
| `area=app&AppId=` (the CMS's own `template_engine.php` also links to `area=app&id=`) | 1,653 | 1,552 | 2008 – 2011 |
| `area=thumbnails` | 933 | 744 | 2006_v2 – 2008 |
| `area=find` | 434 | 429 | 2008 – 2011 |
| `area=manual` / `/Manuals/N/…pdf` | 493 | 377 | 2006_v1 – 2011 |
| `area=sub&SubId=` | 204 | 184 | 2008 – 2011 |
| `area=agegate` / `area=agecheck` | 236 | 169 | 2007_v1 – 2008 |
| `area=archives&date=` | 105 | 40 | 2006_v1 – 2010 |

`/publisher/X` also only reaches one generic "Search" page, so it is listed as missing.

### 3. `index.php` hijacks `area=news&AppId=N` (1,515)

`index.php` turns any request that carries `AppId` into `area=app_<N>` before it dispatches. So the per-game news list `index.php?area=news&AppId=N` always 404s. All 1,515 missing `area=news` URLs are this form. `SubId` and `publisher` are rewritten the same way. Also missing in 2003–2005: `area=faq&section=<name>` (the code maps it to a non-existent `faq_section_<name>.php`) and the single-number form `area=faq&id=N`.

### 4. Missing database records (7,903)

- **Games: wrong table.** `storefront/game.php` reads only `store_apps` (65 rows), while the catalogue is in `games` (999 rows). 1,162 distinct AppIds answer "App not found" (4,591 pairs), and **620 of those AppIds are in `games`**.
- **Packages:** 360 distinct SubIds are not in `subscriptions` (1,315 pairs); only one of them is in `subs`.
- **News:** 232 distinct ids are not in `news` (569 pairs).
- **Forums:** 857 thread/post ids from 2003–2005 are not in the vBulletin `forum` dump (1,341 pairs).

### 5. Broken pages (1,149)

- **2009, 2010, 2011 home page** (`/`, `/index.php`, `area=home`) returns HTTP 500: `themes/2009/layouts/index.twig:22` calls unknown Twig function `header_2009`, and `themes/2010|2011/layouts/index.twig:28` call unknown `global_header_menu_2010`.
- **`/troubleshooter/live/<lang>/<page>.php`** (390, 2004): `troubleshooter.php` requires `includes/db.php`, which does not exist (HTTP 500). The `troubleshooter_pages` table is also empty, and `troubleshooter_seed.sql` is staged as deleted in git.
- **`/Steam/Marketing/…`** (343 broken + 677 missing): `Steam/Marketing/index.php` requires `../../includes/db.php` (missing, HTTP 500). The `.htaccess` marketing rules are written as lowercase `steam/marketing/…` without `[NC]`, so the capitalised URLs that were actually archived 404 before reaching it.
- **Storefront `/v/image.php?id=N`** (340, 2005_v2 – 2006_v2): `storefront/image.php` includes `image_<id>.php`, falling back to `image_notfound.php`. None of these files exist, so the page is empty.
- **`page_views.page` is too short:** `cms_record_visit()` throws `SQLSTATE[22001] Data too long for column 'page'` (HTTP 500) on long archived URLs (2007_v2 `area=package`/`area=search` with locale parameters).
- **`index.php?area=forum`** (2008): `forum.php` requires `includes/config.php` (missing).
- **vBulletin:** the `/vb/` copy fails on every page (`Unknown column 'phrasegroup_prefix'`; the DB schema is 3.6.12, so `/vb3612/` is the working one). In `/vb3612/`, `showgroups.php` and `memberlist.php` throw PHP 8 `TypeError`s, and attachments are not in the dump.

### 6. Side finding: a table that grows on every page view

`cms/plugin_api.php:354` registers the `demo_links` sidebar fields with `INSERT IGNORE INTO sidebar_section_type_fields`. The table has no UNIQUE key on `(type_name, field_key)`, so nothing is ignored and every page view adds 4 duplicate rows. Before this audit the table already held ~9,100 copies of 4 field definitions. The replay added ~74k more; they were deleted afterwards (all rows with `field_id > 9102`).

## How the audit was done

1. **URL source.** Every capture in the raw Wayback CDX pages under
   `docs/archive_inventory/raw/` (steampowered.com, storefront.steampowered.com,
   store.steampowered.com, beta.valvesoftware.com) was assigned to a theme by its
   capture timestamp, using the same inclusive ranges as
   `docs/archive_inventory/theme_output/theme_ranges.json` and the
   `themes/<theme>.txt` files.
2. **Exclusions.** Images, CSS, JavaScript and Flash were dropped by extension
   (`jpg jpeg jpe gif png bmp ico tif tiff css js swf flv fla spl`) and by archived
   MIME type (`image/*`, `text/css`, `*javascript`, `x-shockwave-flash`, `video/x-flv`).
   Also not audited: URLs only ever archived with a 4xx/5xx status (they were already
   dead at the time), and crawler artifacts containing quotes, HTML entities, `<`/`>`,
   `...`, or `.php/` path loops. Both counts are in each theme's summary.
3. **Page unit.** One unit = theme + host + path + the query parameters that select
   a page: `area tab AppId/appid app SubId/subid id section publisher PubId developer
   genre category media preload page p t date account game ProductId threadid forumid
   postid userid u f topic skin type`. Locale, session and sorting parameters (`cc l s
   size client sort_* browse term price filter …`) were ignored, so e.g. every `cc=`
   variant of one game page is a single unit. Each unit was requested with the query
   string of one real archived capture (a 2xx one when available).
4. **Replay.** The CMS was run under the bundled PHP 8.2 built-in server with a
   router that copies the Apache deployment: the CMS directory as the site root, the
   root `.htaccess` redirect rules, `DirectoryIndex index.html index.php index.phps
   message.php index.htm`, and `ErrorDocument 404 /error.php`. Each request forced
   the audited theme (overriding `settings.theme` and `cms_current_theme`) and
   bypassed the full-page cache. All four hosts were mapped onto the one CMS root,
   because the CMS serves the store, storefront and main site from one install.
   Internal redirects were followed (max 8 hops).
5. **Alternative routes.** When the archived URL failed, these equivalent CMS routes
   were tried in order, and the first one that worked is reported under "Pages that
   work only at a different CMS URL":
   - `/v/`, `/v2/`, `/v3/`, `/v4/` storefront prefix → CMS `index.php` (same query;
     `area=store` when no area); other storefront scripts → `/storefront/<script>`
   - storefront.steampowered.com `/` → `index.php?area=store`;
     store.steampowered.com `/` → `index.php?area=store`;
     beta.valvesoftware.com `/` → `index.php?area=becomebetatester`
   - store paths: `/app/N` → `area=game&AppId=N`, `/sub/N` → `area=package&SubId=N`,
     `/news/N` → `area=news&id=N`, `/news/` → `area=news`, `/publisher/X` →
     `area=search&publisher=X`, `/video/N` → `area=media&id=N`, `/search/`,
     `/browse/` → same area, `/freestuff/`, `/demos/` → `area=free`
   - `area=productnews_X` → `/productnews.php`
   - `/troubleshooter/live/<lang>/<page>.php` → `/troubleshooter.php?lang=<lang>&page=<page>`
   - `/forums/<script>` → `/vb3612/<script>` (vBulletin 3.6.12, `forum` DB), then `/vb/<script>`
   - `…/index.html`, `index.htm`, `default.htm` → the directory itself
   - any other path → `index.php?area=<last path component without extension>`
     (the directory name when the file is `index.*`), also lower-cased
6. **Classification.**
   - ✅ **Works**: final HTTP 200 with a non-empty body, no PHP/DB error text, and no
     "not found" message.
   - ❌ **Missing page**: 404 / `error.php` / directory with no index page, at the
     archived URL and at every alternative route.
   - ❌ **Missing data**: the route renders, but the page says the record is absent:
     `App not found`, `Package not found`, `news item could not be found`, or
     vBulletin `No Thread specified` / `Invalid Thread|Forum|Post|User specified`.
     A bare forum script with no id that shows that message is counted as working,
     because the original vBulletin showed the same message.
   - ❌ **Broken page**: HTTP 5xx, a PHP/DB error in the body (`<b>Fatal error</b>`,
     `Uncaught …Exception`, `SQLSTATE[…]`, `Twig\Error\…`, `Database error in
     vBulletin`), a redirect loop, a redirect to `install.php`, or an empty body
     (under 40 characters of visible text and no image/frame). Where possible, the
     PHP error-log line produced by a sample request is quoted under the family.
   - ❌ **Redirects off-site**: the CMS redirects to another host.
   - ⚠️ **Malformed**: missing, but the archived URL itself looks truncated (empty
     `area=`/`id=`, `area` of 1–2 characters or with punctuation).
7. **Database safety.** Several public pages write on GET (`page_views`,
   `error_logs`, `news.views`, `faq_content.views`, vBulletin sessions/thread
   views). Those tables were dumped before the run and restored afterwards.

## Limits

- This checks that a page **exists and renders**. It does not check that the
  content matches the archived page. A generic page that ignores its parameters
  counts as working (for example, on Windows `area=FAQ` reaches `faq.php` through
  the case-insensitive file system).
- Store news IDs (`/news/N`) are assumed to be the same numbers as `news.id` in
  the CMS.
- The archive inventory is partial (see `docs/archive_inventory/theme_output/README_THEME_PACKAGE.txt`):
  store.steampowered.com was only collected for selected scopes, 2011 only covers
  2010-07-28 → 2010-12-31, and 2012 was not collected at all.
- `.html`/`.htm` paths are judged under the Windows file system the CMS runs on,
  where file lookups are case-insensitive.
