# SteamPowered CMS Feature Inventory

## Purpose

This document inventories the user-facing, administrator, extension, theme, storefront, historical-data, and operational capabilities found in the current CMS codebase.

It distinguishes between:

- **Implemented**: The relevant code, templates, and supporting services are present.
- **Partial**: The feature is present but lacks complete coverage or contains known gaps.
- **Source only**: Historical layouts or assets exist, but the CMS cannot currently render them as a complete supported site version.
- **Demonstration**: The code showcases an extension API and is not necessarily production-ready.

## Table of contents

- [CMS summary](#cms-summary)
- [Supported public site versions](#supported-public-site-versions)
- [Archived reference corpus](#archived-reference-corpus)
- [Additional theme families](#additional-theme-families)
- [Theme and template features](#theme-and-template-features)
- [Storefront features](#storefront-features)
- [News and editorial features](#news-and-editorial-features)
- [Page and reusable-content features](#page-and-reusable-content-features)
- [Administrator features](#administrator-features)
- [Support and community features](#support-and-community-features)
- [Steam accounts and purchases](#steam-accounts-and-purchases)
- [Forum features](#forum-features)
- [Plugin features](#plugin-features)
- [Historical data and import tooling](#historical-data-and-import-tooling)
- [Current database snapshot](#current-database-snapshot)
- [Authentication, security, and operations](#authentication-security-and-operations)
- [Known capability gaps](#known-capability-gaps)

## CMS summary

The repository contains:

- 16 public site themes covering 2002 through 2012.
- Era variants such as `2002_v1`, `2005_v2`, and `2007_v2`.
- Multiple theme-aware storefront implementations.
- 89 administrator PHP pages.
- A custom Twig function library with roughly 50 core functions.
- A plugin API with 67 registration and runtime functions.
- Five included plugin packages.
- A bundled vBulletin forum with the historical Steam Users' Forums.
- Historical news, storefront, marketing, platform-update, FAQ, status, and forum data.
- A 23,731-file, 2.33 GB archived website corpus with 2,176 captured documents and era-specific assets.
- A live `steamcms` database containing 189 tables and approximately 4.95 GB of table and index data.
- Theme asset processing, URL rewriting, caching, logging, and migration tools.

Primary implementation areas:

- `cms/`: CMS services, rendering, persistence, caching, plugins, and administrator pages.
- `themes/`: Public, forum, platform, and administrator themes.
- `storefront/`: Shared storefront endpoints.
- `plugins/`: Included plugin packages and examples.
- `sql/`: Schema and seed data loaded by `install.php`.
- `archived_steampowered/`: Historical source material.
- `scripts/` and `tools/`: Import, conversion, publishing, migration, and asset utilities.
- `forum/`: Bundled vBulletin application and CMS theme synchronization.

## Supported public site versions

### Theme support matrix

| Era | Theme | Public site state | Storefront state |
|---|---|---|---|
| 2002 | `2002_v1` | Early shell, title, and navigation are implemented; archived games, FAQ, signup, bug-report, and confirmation families are not yet an explicit endpoint contract | No independent era storefront captured |
| 2002 | `2002_v2` | Alternate shell, logo, footer, and navigation are implemented; archived support variants, sidebar shell, bug report, and top-bugs coverage is not explicit | No independent era storefront captured |
| 2003 | `2003_v1` | Homepage is complete: Twig owns the 800-pixel shell while `2003v1_index` supplies the archived absolutely positioned body composition; support still calls an unregistered `sidebar()` Twig function | No complete independent storefront captured |
| 2003 | `2003_v2` | Homepage is complete: Twig owns the shell/background and the database fragment contains the fixed news box with `news_index_brief(3)`; secondary news, feature, download, and network-status contracts still need parity certification | No complete independent storefront captured |
| 2004 | `2004` | Homepage is complete and cleanly split: Twig owns `#newsbox` geometry and the news feed while `2004_index` owns editorial content; broader statistics, forms, cybercafe, survey, contest, and product-news families need page-by-page certification | Dedicated legacy storefront exists; catalog, package, purchase-state, and requirements parity must be checked page by page |
| 2005 | `2005_v1` | Homepage is complete through a historical Twig shell plus a large database-backed body fragment; secondary news/article/event/cybercafe families need explicit certification | Dedicated storefront layouts exist, but the larger archived browse/search/app/package/media variant set is not contract-tested |
| 2005 | `2005_v2` | Homepage is complete and deliberately sliced, including a fixed 430-by-198 scrollable news viewport backed by `news('index_bodygreen', 5)`; secondary page-family parity is not established | Dedicated layouts exist; v2 shell parity across the shared 2005 storefront corpus is unverified |
| 2006 | `2006_v1` | Homepage is complete and componentized through header, join-Steam, storefront-capsule, configured-sidebar, and footer helpers; news, content-server, and status layouts also exist | App, package, browse, search, media, and index layouts exist; archived demo and Free Stuff variants require contract coverage |
| 2006 | `2006_v2` | Homepage is complete and uses the same mature component boundaries as v1; archived search, forum bridge, store-beta, tournament, and article variants still need certification | Broadest early storefront support, including Free Stuff; parity still needs an archive-derived endpoint matrix |
| 2007 | `2007_v1` | Database-backed capsules and sidebars exist; winter and news/article/archive captures are not fully represented | Storefront-style home exists without a dedicated template directory; archived app/package/search/Free Stuff pages are missing as explicit contracts |
| 2007 | `2007_v2` | Alternate capsule, sidebar, spotlight, and catalog behavior exists; filtered-news coverage is incomplete | No dedicated storefront template directory despite a separate archived storefront v2 game-page family |
| 2008 | `2008` | Three-column homepage exists; archived forum, survey, press, filtered news, age-check, gallery, genre, and app variants exceed current coverage | Strong homepage support; route-specific v4 storefront coverage is incomplete |
| 2009 | `2009` | Source only/partial: index, app, package, status, and sidebar layouts exist | Templates reference 25 unregistered Twig functions |
| 2010 | `2010` | Source only/partial: Store v5 layouts and assets exist | Templates reference 19 unregistered Twig functions |
| 2011 | `2011` | Source only/partial: v5-derived layouts and age-check configuration exist | Templates reference 19 unregistered Twig functions |
| 2012 | `2012` | Source only/partial: v5-derived layouts and 2012 configuration exist | Templates reference 19 unregistered Twig functions |

### Homepage decomposition audit through `2006_v2`

> Browser-compatibility note: the rebuilt public themes have explicit legacy-browser requirements. `2002_v1` through `2004` target Internet Explorer 4–6; `2005_v1` and `2005_v2` provisionally target Internet Explorer 6 pending confirmation; `2006_v1` and later target Internet Explorer 7+. These are required certification targets, not a claim that every current template has already passed native-browser testing.

`home.php` resolves the active theme's `index.twig`, loads a theme-specific `custom_pages` row, and compiles that stored body fragment as part of the Twig render. The current early homepages therefore already use a workable hybrid boundary:

- Twig owns historical shell, geometry, and fixed presentation.
- Database page content owns extracted editable/editorial fragments.
- Twig helpers supply dynamic feeds, random imagery, capsules, and configured sidebars.

The live homepage rows were checked against `sql/install_custom_pages.php`:

| Homepage row | Live bytes | Installer-seed relationship | Meaning for migration |
|---|---:|---|---|
| `2003v1_index` | 7,572 | Exact SHA-256 match | Preserve directly as the accepted fragment baseline |
| `2003v2_index` | 3,373 | Exact SHA-256 match | Preserve directly, including its embedded news helper boundary |
| `2004_index` | 2,741 | Differs from the 2,485-byte installer seed | Export and review the live correction; do not overwrite it with the older seed |
| `2005v1_index` | 27,509 | Differs slightly from the 27,512-byte installer seed | Export and diff the live correction before choosing the canonical migration input |
| `2005v2_index` | 19,520 | Exact SHA-256 match | Preserve directly as the accepted fragment baseline |
| `2006v1_index`, `2006v2_index` | 0 | Intentionally empty | Homepage content is supplied by the existing component helpers, not a monolithic body fragment |

One fragile implementation detail remains: the generic `random_*` Twig callback returns database-authored HTML, and the `0304_character_image` entries contain the opening `#container` element that the homepage Twig later closes. This is rendered behavior, but the rebuilt implementation should make the Twig wrapper balanced and pass it a typed character/background selection.

### Late-era missing component families

The 2009 theme expects components such as:

- `storefront_promo_banner`
- `storefront_carousel_2009`
- `storefront_spotlight`
- `storefront_tab_content`
- `browse_genres_list`
- `publisher_catalogs_list`
- App and package description, media, purchase, genre, feature, and system-requirement components

The 2010–2012 themes share missing Store v5 components such as:

- `login_status`
- `language_dropdown`
- `genre_flyout_menu`
- `store_search_form`
- `featured_promo_banner`
- `storefront_cluster_carousel_2010`
- `daily_deal_section`
- `mac_games_carousel`
- Store v5 app purchase, media, platform, recommendation, and system-requirement components

## Archived reference corpus

`archived_steampowered/` is the authoritative presentation and route reference for the rebuild. It contains 23,731 files totaling approximately 2.33 GB: 2,176 HTML/PHP-style captured documents, 1,054 stylesheets, 603 JavaScript files, and 17,780 image files. Saved-page companion directories and duplicated captures are evidence, not separate CMS endpoints; they must be fingerprinted and classified before import.

The archive materially expands the required parity surface beyond the templates currently present under `themes/`:

| Theme | Archived public page families | Archived storefront page families | Dominant structural profile |
|---|---|---|---|
| `2002_v1` | Home/news, games, FAQ, support, beta signup, bug report, confirmation | No separate storefront capture | Fixed-width nested tables, image navigation, spacer-driven sizing, and inline presentation |
| `2002_v2` | Alternate home captures, sidebar shell, two support versions, bug report, top bugs | No separate storefront capture | Hybrid DIV/table layout with pixel spacers and scripted navigation |
| `2003_v1` | Home, support landing, support detail, early forum captures | No complete storefront capture | Table layout using `steam.css`; public and forum shells must remain separate contracts |
| `2003_v2` | Home, news, features, network status, three Get Steam variants | No complete storefront capture | DIV shell organized around `page1`, `header`, `navBar`, `content`, and `footer` |
| `2004` | Home, news/archive, features, downloads, content-server and game statistics, support/forms, cybercafes, surveys, tournaments, map contest, product news | Catalog, games, third-party games, packages/subscriptions, purchase state, minimum requirements | Public shell is mostly DIV-based; storefront is a distinct dense table layout and cannot reuse the public content body unchanged |
| `2005_v1` | Home, news/article/archive, game statistics, cybercafe signup, tournament and map-contest pages | Store home, all games, browse/filter/search, app variants, packages, media, screenshots, preload, discounts, Metascore, system requirements | GoLive-era generated table shell with version-specific assets and many one-pixel layout cells |
| `2005_v2` | Alternate home, news/article/archive | Same broad 2005 storefront corpus with v2 shell and assets | Reduced but still table-heavy public shell; storefront requires explicit v2 presentation mapping |
| `2006_v1` | Home, news/filter/archive, Get Steam, survey | All games, browse, search, app, package, demo, media, Free Stuff demos/mods/videos | `globalNavItem` shell, capsule CSS, and mixed DIV/table content regions |
| `2006_v2` | Home variants, news/article/filter/archive, search, forums, Get Steam, store-beta steps, tournaments | Same 2006 catalog plus demo/preload/package-only/third-party variants | Mature capsule shell with sidebars and a broader endpoint set than the current theme label implies |
| `2007_v1` | Home and winter home, news/article/archive and winter news | App, package, search, all games, demos, mods, videos, Got Steam | Store-centric capsule layout with search and browse forms; storefront v1 retains table-heavy app bodies |
| `2007_v2` | Alternate home and filtered news | App variants including coming-soon and package combinations | Denser v2 game layout with its own asset and component requirements |
| `2008` | Home, news and filters, forum bridge, Get Steam, survey, press preview, genre, coming-soon and app variants, age-check, gallery popups | Store behavior is integrated into the public v4 shell | Predominantly tableless v4 header and three-column layout; app pages introduce dedicated purchase, media, and description regions |
| `2009` | Standard, beta, early-holiday and holiday homes; app news; achievements; statistics; legal and payment-result pages | App/package, cart, subscription, advanced search, publisher, holiday product/search flows | DIV-based v4 shell, hashed CSS assets, flyouts, overlays, tabs, and promotional composition |
| `2010` | Home, about, forums, multiple news views, search, subscriber agreement | Store v5 app page | Layered DIV-based Store v5 shell with separate global header, store navigation, app background, purchase, media, and recommendation regions |
| `2011` | Home, about, account creation, login, forum bridge, search, video | Store v5 app, cart, and age-check | Store v5 evolution adding account, cart, video, recommendation, and age-gating workflows |
| `2012` | Home and recommended page | Store v5 game/app page | Store v5 evolution with recommendation surfaces and a larger captured document payload |

Observed shell families should guide reuse without flattening historical differences:

1. 2002 and `2003_v1`: fixed table-and-image shells.
2. `2003_v2` and 2004 public site: shared DIV shell; the 2004 storefront remains a separate table-based presentation.
3. 2005: generated table shells with variant-specific slicing.
4. 2006–2007: capsule and `globalNavItem` family with distinct storefront v1/v2 bodies.
5. 2008–2009: v4 family with endpoint-specific header, store, promotional, and overlay components.
6. 2010–2012: Store v5 family with progressively added age-gate, cart, account, video, and recommendation components.

An existing theme directory or working homepage does not establish era support. Support must be reported per archived page family: implemented, explicitly mapped to a compatible template, intentionally retired, or missing.

## Additional theme families

### Forum themes

- `themes/2002_forum`: Twig templates for a small historical forum UI.
- phpBB styles:
  - `2002_v1`
  - `2002_v2`
  - `steam_2003_v1`
  - `steam_2003_v2`
  - `steam_2004`
  - `steam_2006_v1`
  - `steam_2008`
  - `steam_2011`
  - Chatbear gray and green variants

### Platform themes

- `themes/platform/version_1`
- `themes/platform/version_2`
- `themes/platform/version_3`

### Administrator themes

- `default_admin`
- `v2_admin`
- `greensteam_admin`
- `greensteamv2_admin`
- `neon_admin`

## Theme and template features

### Theme discovery and selection

- Filesystem discovery of theme directories.
- Database registration of discovered themes.
- Administrator theme selection.
- Optional theme ZIP upload.
- Theme-specific `config.php` files.
- Theme-specific SQL installation directories.
- Theme-specific administrator setting widgets.
- Theme-aware public preview.
- A UI setting for STMServer-driven automatic theme selection.
- CDRDATE-aware news and forum theme behavior.

### Layout resolution

- Supports both `layout/` and `layouts/` directories.
- Supports storefront-specific layouts under `storefront/layout/`.
- Supports per-page layouts and a default layout.
- Supports legacy page-version layout names.
- Falls back to the 2004 default layout when no better template is found.

### Theme-controlled presentation

- Header markup and navigation buttons.
- Per-theme and per-page logo selection.
- Per-page logo overrides.
- Footer HTML.
- Theme stylesheet path.
- Navigation link labels, destinations, order, visibility, bold state, and spacers.
- Pages with no header.
- Pages with header bar only.
- Pages with no footer.
- Content header images.
- Theme-conditional content fragments.
- Theme-specific sidebar sections.
- Theme-specific capsule placement.

### Template processing

- Twig 3.21.1 rendering.
- Twig compilation cache.
- Database content conversion from `{BASE}` placeholders to Twig variables.
- Asset path rewriting.
- CSS `url()` rewriting.
- JavaScript image preload path rewriting.
- Theme-first image resolution with root fallback.
- Missing-image fallback.
- Automatic processing of linked CSS and JavaScript assets.
- Template pre-render and post-render hooks.

### Core Twig function groups

- Header, logo, footer, and navigation functions.
- News lists, articles, search, and archive functions.
- Sidebar sections and sidebar entry renderers.
- Storefront capsules and tabs.
- Random content functions using the `random_` prefix.
- Scheduled content functions using the `scheduled_` prefix.
- Theme-specific content delimiters.
- Download rendering.
- Platform update history.
- Tournament calendar rendering.
- 2008 header, footer, sidebar, capsule, tab, and script components.

The intended public reference is `TAGS.md`.

## Storefront features

### Catalog

- Products identified by Steam AppID.
- Packages/subscriptions identified by SubID.
- Many-to-many package-to-product membership.
- Categories and category ordering.
- Developers and developer information.
- Product browsing.
- Product search.
- Store page title and title-image configuration.
- Store sidebar links.

### Product data

- Product name and developer.
- Availability and price.
- Description.
- Main header image.
- Ordered screenshots with hidden state.
- Trailer URL and trailer visibility.
- Minimum and recommended requirements.
- Metacritic score and destination.
- Optional Metacritic display.
- Released, prerelease, and coming-soon states.
- Release date.
- Preorder and preload availability.
- Preload start and end dates.
- Preorder bonus text.
- Related links.
- Demo-to-parent-product relationships.

### Pricing and promotion

- App and package prices.
- Percentage discounts.
- Fixed-amount discounts.
- Discount labels.
- Scheduled discount start and end dates.
- Scheduled content overlays.
- Package savings calculations.
- Preload and preorder presentation.
- Legacy states such as `Third-party` and `In account`.

### Capsules and homepage composition

- Global featured capsules.
- Per-theme capsules.
- Theme-specific capsule content and ordering.
- Small and large capsules.
- Multi-capsule groups.
- Tabbed capsule collections.
- Up to five tabs and ten games per tab in the current editor.
- Single large capsules.
- 2006+ unified capsule items.
- Gear, Free Stuff, and custom capsule content.
- Theme-aware capsule images.
- Existing-image selection and image upload.
- Drag-and-drop ordering.

### Free Stuff

- Demos.
- Videos and trailers.
- Game mods.
- HL1 and HL2 mod-engine classification.
- Latest-video and latest-mod featured slots.
- Publication dates.
- Visibility and ordering.

### Legacy storefronts

- Separate 2004/2005 game records.
- Separate legacy third-party game records.
- Separate legacy package records.
- Steam-only package badge.
- Screenshot and thumbnail editing.
- Hidden state.
- Legacy routes and parameters.

## News and editorial features

- Create, edit, delete, and list news articles.
- Draft and final publication states.
- Scheduled publication time.
- Author and category fields.
- Official/archive designation.
- Associated products and AppIDs.
- Product-specific news pages.
- Theme-year filtering.
- Optional CDRDATE filtering.
- Configurable date formats.
- Multiple historical news presentation styles.
- Individual article pages.
- Monthly and yearly news archives.
- News search.
- RSS feed.
- AJAX title and author filtering.
- AJAX modal editing.
- Drag-and-drop ordering.
- Pagination.
- CSV and JSON import/export.
- Import preview.
- Draft autosave and restoration.
- Theme preview.
- Scheduled publishing CLI utility.
- Plugin-defined news categories and fields.

## Page and reusable-content features

- Custom pages.
- Per-theme page variants.
- Per-page Twig layout selection.
- Draft and final states.
- Content header images.
- Page version selection.
- Error page customization.
- Support page versions.
- Download page versions.
- Custom stylized title entries.
- Random content groups.
- Random content tag names.
- Scheduled content blocks.
- Theme-conditional content.
- Editable header, footer, branding, and navigation content.
- Redirect rules with hit counts.
- Legacy path conversion.

## Administrator features

### Dashboard

- Total visit counts.
- Popular pages.
- Weekly and monthly visit charts.
- News, FAQ, administrator, and café-signup counts.
- PHP and database version information.
- Unread notifications.
- Cache-clear notifications.
- Plugin dashboard widgets.

### Editorial management

- News management and import/export.
- Custom pages and main content.
- Scheduled content.
- Random groups and content.
- Custom titles.
- Page-version management.
- Error page.
- Media and file management.
- Preload marketing content.
- Marketing messages.
- Platform update history.

### Storefront management

- Storefront homepage.
- Featured products and capsules.
- Product editor.
- Product overlays and discounts.
- Categories.
- Developers.
- Store sidebar.
- Legacy games, third-party games, and packages.
- 2006+ index capsules.
- Tabbed capsules.
- Single large capsules.
- Index sidebar variants.
- Image upload, selection, preview, and cropping.

### Support and community management

- FAQ entries and categories.
- FAQ category ordering.
- FAQ import/export.
- Support page.
- Bug reports.
- Troubleshooter graph and requests.
- Content servers and banners.
- Game statistics.
- Survey statistics.
- Tournaments.
- Map contest submissions.
- Café signups.
- Café directory, pricing, and representatives.

### Appearance and configuration

- Active public theme.
- Theme upload.
- Public header and footer.
- Logo selection and upload.
- Navigation editor.
- Site title.
- Support email.
- SMTP settings.
- Root path for subdirectory deployments.
- Favicon upload.
- News CDRDATE filtering.
- Admin theme selection.
- Cache and gzip settings.

### Administration and diagnostics

- Administrator accounts.
- Roles and permissions.
- Activity log.
- PHP error log.
- Notifications.
- Redirects.
- Basic localization.
- Performance page.
- Customizable administrator navigation.
- Plugin-provided administrator pages.

## Support and community features

### FAQ and support

- Hierarchical FAQ categories.
- FAQ visibility and ordering.
- FAQ entry view counts.
- Versioned support pages.
- Support-page-to-FAQ ordering.
- Support request capture.
- Configurable support email.

### Troubleshooter

- Language-specific troubleshooter pages.
- Directed links between troubleshooting pages.
- Link labels.
- Interactive graph editor.
- Submitted support-request viewer.

### Bug and legacy forms

- Public bug report submission.
- Bug report editing and deletion.
- Cheat report form.
- Dormant account forms.
- CD account form.
- Archived support-form rendering.

### Cyber cafés

- Café signup workflow.
- Café directory.
- Country and state filtering.
- Directory ordering.
- Café pricing content.
- Café representatives.
- Directory import and seed tools.

### Content servers and statistics

- Content server name, address, port, region, and capacity.
- Filtered-server flag and website link.
- Server bandwidth and connection snapshots.
- Regional capacity display.
- Content-server banners.
- Game current-player and server statistics.
- Survey categories and statistics.

### Tournaments and contests

- Tournament submissions.
- Organizer and venue information.
- LAN, online, or mixed event classification.
- Event dates, times, and timezone.
- Registration options.
- Selected games.
- Temporary account requests.
- Pending, approved, and rejected moderation states.
- Calendar, sidebar, and landing-page visibility.
- Theme-specific tournament content blocks.
- Tournament audit history.
- Public tournament calendar.
- Limited-license signup pages.
- Map contest submissions and administration.

### Downloads

- Download files and descriptions.
- File size.
- Primary download destination.
- Up to ten named mirrors in the current editor.
- Categories.
- Theme and page-version visibility.
- Multiple historical render types.
- Main-content and floating-box placement.
- Drag-and-drop ordering.
- Dedicated server and update-tool filtering.

## Steam accounts and purchases

- 2009 and later themes: cart, login, join, checkout (card, PayPal, Steam Wallet), receipts, account, gifts, add funds and wallet codes (`storefront/steam_store.php`; wallet from 2010).
- Accounts and purchases are the emulator's own (`stmserver` tables); `steam3/Managers/web_purchases.py` tells online clients.
- Contact addresses set in the installer replace Valve's in the database and in page output (`cms/contact_emails.php`).

## Forum features

### Bundled vBulletin

- vBulletin 4.2.5 in `forum/` with the Steam Users' Forums archive (2002-2010) in a database of its own.
- Installed by step 3 of the CMS installer from the dump in `sql/vbulletin_forum/` (`sql/install_vbulletin.php`, also usable from the command line).
- Style forced to the active CMS theme (`forum/includes/steam2002/steam2002.php`).
- Members have no e-mail or IP addresses; all share the password chosen in the installer.
- Posts, forums and counters limited to CDRDATE, or the whole archive, by an option in the forum admin panel (`forum/includes/steam2002/steamera.php`).

## Plugin features

The plugin API in `cms/plugin_api.php` supports:

- Context declarations for admin, template, and global plugins.
- Administrator pages.
- Nested administrator navigation links.
- Twig functions.
- Before and after Twig function hooks.
- Global event hooks.
- Versioned page registrations.
- Custom sidebar section types and fields.
- Plugin migrations and rollbacks.
- Plugin-owned table creation.
- Plugin settings and type conversion.
- Asset overrides.
- Conditional CSS and JavaScript assets.
- Template blocks.
- Template overrides.
- Content types.
- News categories.
- Page-builder components.
- Dashboard widgets.
- Notification types.
- Plugin permissions.
- Cache namespaces.
- Language packs.
- Development tools.
- Plugin scaffolding.

### Included plugin packages

#### `advanced_news`

- Plugin migrations and tables.
- Typed settings.
- Additional content type and news categories.
- Template blocks and overrides.
- Page-builder components.
- Language packs.
- Administrator pages and links.
- Twig functions and hooks.

#### `admin_toolkit`

- Plugin-specific permissions.
- Development tools.
- Cache namespaces.
- Settings and language packs.
- System monitor.
- Maintenance tools.
- Debug console.
- Cache manager.

#### `theme_enhancer`

- Theme asset overrides.
- Conditional dynamic assets.
- Dashboard widgets.
- Notification types.
- Cache namespaces.
- Theme-enhancement settings.
- Administrator pages and links.
- Twig functions and theme hooks.

#### `simple_hello`

Demonstration plugin with an administrator page, Twig function, and post-render hook.

#### `full_demo`

Demonstration plugin with nested pages, links, Twig functions, tag hooks, render hooks, and custom sidebar-section definitions.

## Historical data and import tooling

- Archived SteamPowered HTML and assets.
- News extraction and SQL generation.
- Storefront AppID and SubID extraction.
- Legacy game, package, and third-party product importers.
- Café directory importers and seeds.
- FAQ extraction and import/export.
- Historical forum parsing and conversion.
- vBulletin-to-phpBB conversion.
- Attachment, avatar, signature, member-list, and topic processing.
- Platform update history SQL grouped by AppID.
- Marketing-page import and redirect data.
- Content-server seeds.
- Official survey seeds.
- Theme asset scanning and relocation.
- Asset path rewriting.
- Scheduled news publication.
- Database migration utility.

## Current database snapshot

The active CMS uses the `steamcms` MariaDB database. A schema-only snapshot was taken on 2026-08-22, and a complete logical snapshot includes schema, data, triggers, routines, and events. Snapshot artifacts live under `sql/legacy_snapshot/`; the compressed full dump is sensitive and must remain uncommitted.

### Snapshot composition

| Measure | Current value |
|---|---:|
| Tables | 189 |
| First-party/non-phpBB tables | 120 |
| phpBB-owned tables | 69 |
| Approximate table and index size | 4,946.38 MB |
| Declared foreign keys | 67 |
| Triggers | 10 |
| Stored procedures | 4 |
| Views | 0 |
| Events | 0 |

All 189 tables use InnoDB. Fifteen tables lack a primary key; every one is phpBB-owned. The main size concentration is forum history:

- `phpbb_posts`: approximately 2.64 GB data plus 1.81 GB indexes, about 5.44 million rows.
- `phpbb_topics`: approximately 303 MB combined, about 453,000 rows.
- `phpbb_users`: approximately 133 MB combined, about 323,000 rows.
- `news`: approximately 22 MB combined, about 12,600 rows.
- The remaining first-party CMS tables are comparatively small.

### Mixed ownership and duplication

The database currently combines three different ownership models:

- First-party CMS content, configuration, storefront, support, and administrator tables.
- 69 vendor-owned phpBB tables.
- A second incomplete custom forum model including `boards`, `threads`, `posts`, `users`, `private_messages`, and moderation/statistics tables.

The rebuild should not preserve this physical arrangement. phpBB is a separate application boundary; the custom forum model is not a second production forum implementation.

### Schema debt visible in the snapshot

- `settings`, `theme_settings`, and `plugin_settings` are generic key/value stores.
- `notifications.data` is a JSON-validated `LONGTEXT` payload.
- `support_pages.years` stores a comma-separated relationship that later migration procedures copy into a junction table.
- Parallel legacy and newer storefront tables overlap: `0405_storefront_*`, `games`, `game_*`, `store_apps`, `store_*`, and several capsule-table generations.
- Four stored procedures are migration or repair utilities rather than durable domain behavior: `migrate_sidebar_entry_themes`, `migrate_sidebar_variant_themes`, `migrate_support_page_years`, and `rebuild_denormalized_counts`.
- Ten triggers maintain download-mirror, notification, thread, and post counts. The rebuild must decide each invariant explicitly instead of copying triggers automatically.
- phpBB configuration remains key/value because it is vendor-owned; it must be isolated from the normalized CMS database rather than treated as an acceptable core-CMS pattern.

### Preserved database sources

- `sql/legacy_snapshot/steamcms_schema_2026-08-22.sql`: readable active-CMS schema, including triggers and routines.
- `sql/legacy_snapshot/steamcms_full_2026-08-22.sql.zst`: complete compressed active-CMS logical dump; 605 MiB compressed and 2,756,167,901 bytes when decompressed; local sensitive artifact, not for Git.
- `sql/legacy_snapshot/SHA256SUMS.txt`: integrity hashes for snapshot artifacts.
- `db-03-01-2.valvesoftware.com-mysql-vb_steam.sql`: separate 2010 MySQL 5.0 `vb_steam` historical dump, approximately 5.11 GB, used as the original vBulletin-era source rather than the CMS target schema.

The active snapshot and the historical `vb_steam` dump are independent import sources. Neither schema should become the rebuilt CMS schema unchanged.

The compressed stream passed `zstd -t`, contains all 189 `CREATE TABLE` statements, all 10 trigger definitions, all four procedure definitions, and the MariaDB dump completion marker. The schema-only dump was restored into a disposable database and reproduced 189 tables, 10 triggers, and four routines before that temporary database was removed. A full data restore and row-by-row reconciliation remains a rebuild gate; it was not performed beside the live database because the drive does not have safe headroom for another approximately 5 GB database instance.

## Authentication, security, and operations

### Authentication and authorization

- Password hashing.
- Session authentication.
- Persistent administrator tokens stored as hashes.
- Session regeneration after authentication.
- Login-attempt rate limiting.
- Safe administrator return-destination validation.
- Roles and user permissions.
- Permission checks on most administrator pages.
- Plugin-defined permissions.

### Security helpers

- CSRF token generation and validation helpers.
- Prepared PDO queries in much of the first-party code.
- Output escaping in many administrator views.
- File-name filtering in upload paths.
- PHP error and exception handlers.

CSRF enforcement is not centralized. A static scan found 72 administrator files with POST handling but only 9 with visible CSRF helper usage.

### Caching and performance

- Filesystem cache.
- Twig compilation cache.
- Anonymous full-page cache.
- Cache namespaces.
- Selective cache invalidation after administrator changes.
- Optional Redis or Memcached adapter with runtime fallback.
- Query logger.
- Cursor-pagination helper.
- Streaming-query helper.
- Resource-hint generator.
- Asset versioning.
- Optional gzip setting.
- Service worker.
- Page-visit counters and optimized forum counters.

### Diagnostics

- Administrator activity log.
- PHP error log.
- Missing-file logging.
- Notifications.
- Dashboard statistics.
- Plugin debug logging.
- Plugin development tools.

## Known capability gaps

- Current theme support is not measured per archived page family; several working homepages mask missing news, support, search, app/package, cart, age-check, account, media, legal, and promotional templates.
- 2009 references 25 unregistered Twig functions.
- 2010, 2011, and 2012 each reference 19 unregistered Twig functions.
- `2003_v1` support calls an unregistered `sidebar()` function.
- Late-era app templates use names that do not match current storefront template resolution.
- Storefront coverage is inconsistent after 2006.
- Automatic theme selection is exposed in the administrator UI, but `auto_theme` is not consumed elsewhere in this repository.
- The custom root forum implementation is incomplete.
- The administrator panel relies on overlapping browser libraries and several CDN dependencies.
- CSRF protection is not consistently applied.
- Generic key/value, JSON, and comma-separated database fields violate the current normalization rules.
- The active database co-locates 120 first-party tables, 69 phpBB tables, and a second incomplete custom forum model.
- Parallel legacy and newer storefront schemas describe overlapping product, package, category, media, and capsule concepts.
- Migration behavior is split across the installer, SQL installers, later migrations, themes, and plugins.
- Tests are a mixture of standalone assertions, prototypes, and a small PHPUnit suite.
- `README.md`, `FEATURES.md`, `TAGS.md`, and actual theme support are not fully synchronized.
