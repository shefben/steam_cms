# Modular SteamPowered CMS Rebuild Plan

## Objective

Rebuild the CMS from scratch as a small, modular PHP application while preserving the historically important public behavior, content, storefront, and customization capabilities of the current system.

The replacement must support:

- Public SteamPowered site eras from 2002 through 2012.
- Multiple variants within an era, such as `2005_v1` and `2005_v2`.
- A storefront whose presentation follows the active public theme.
- Archived, custom, or combined content policies.
- A capable but substantially simpler administrator experience.
- Theme and plugin extension points.
- Historical URL compatibility and internal-link integrity.
- A normalized MariaDB schema.
- Repeatable installation, migration, import, and validation.

## Table of contents

- [Constraints](#constraints)
- [Baseline sources and preservation](#baseline-sources-and-preservation)
- [Rebuild principles](#rebuild-principles)
- [Target architecture](#target-architecture)
- [Historical URL routing](#historical-url-routing)
- [Module boundaries](#module-boundaries)
- [Theme architecture](#theme-architecture)
- [Storefront architecture](#storefront-architecture)
- [Target data model](#target-data-model)
- [Administrator experience](#administrator-experience)
- [Plugin architecture](#plugin-architecture)
- [Security model](#security-model)
- [Installation and migrations](#installation-and-migrations)
- [Testing and validation](#testing-and-validation)
- [Migration strategy](#migration-strategy)
- [Implementation phases](#implementation-phases)
- [Definition of done](#definition-of-done)

## Constraints

### Runtime stack

- PHP 8.x with strict types.
- PDO with MariaDB/MySQL 8.x.
- Twig 3.21.1 as the only substantial application library.
- Vanilla CSS.
- Vanilla JavaScript. Public theme scripts must match their declared legacy-browser profile and cannot use ES modules when targeting Internet Explorer.
- Administrator JavaScript may use ES modules because the administrator application has a separate modern-browser contract.
- No full-stack framework.
- No ORM.
- No Composer runtime requirement.
- No Bootstrap, jQuery, Chart.js, CKEditor, SortableJS, vis-network, or similar large administrator dependency.

Historical theme JavaScript may remain where required for visual fidelity, but new CMS and administrator code must not depend on it.

### Data constraints

- No generic key/value tables.
- No JSON or serialized database blobs.
- No comma-separated relationship fields.
- Use foreign keys and explicit junction tables.
- Static theme metadata belongs in a versioned filesystem manifest.
- Editable data belongs in typed relational tables.

### Compatibility constraints

Public browser compatibility is part of theme fidelity, not an optional progressive-enhancement target:

| Themes | Required baseline | Provisional treatment |
|---|---|---|
| `2002_v1` through `2004` | Internet Explorer 4–6 | Use the lowest common feature set required by the archived page; preserve the original doctype/quirks behavior where it affects layout |
| `2005_v1`, `2005_v2` | Internet Explorer 6 pending explicit confirmation | Treat as the final IE6-era family unless archive evidence or a project decision assigns another baseline |
| `2006_v1` and later | Internet Explorer 7+ | Public markup, CSS, and JavaScript must work at the IE7 feature level even when tested in later browsers |

The manifest for every public theme declares `browser_profile`, `doctype_profile`, `script_target`, and whether conditional comments are permitted. Compatibility profiles constrain generated templates and project-owned public scripts:

- IE4–6 templates may use historical tables, floats, absolute/relative positioning, DOM0 events, and carefully isolated compatibility markup. They must not depend on HTML5 elements, CSS Grid/Flexbox, CSS custom properties, modern selectors, `querySelector`, `addEventListener`, `fetch`, promises, modules, or post-ES3 syntax.
- IE7+ templates still target ES3-style JavaScript and the IE7 DOM/CSS baseline. They must not assume `querySelector`, standards-based event listeners, modules, Flexbox/Grid, or modern browser APIs.
- Feature detection is preferred over user-agent branching. When an archived behavior requires `attachEvent`, ActiveX XMLHttpRequest fallback, conditional comments, or an IE CSS workaround, keep it inside a small profile-specific compatibility file.
- Do not add a modern CSS reset or normalize stylesheet to historical themes. Preserve their document mode, default element behavior, selector specificity, and layout bugs when fidelity depends on them.
- Do not replace GIF/JPEG or era-safe image techniques with assets that require later-browser transparency or image-format support.
- Public compatibility scripts are separate from administrator scripts; legacy constraints never force the administrator UI to use IE-era techniques.

Browser certification requires both static checks and real-browser evidence. A profile-aware validation command rejects forbidden syntax/features, while fixed Windows virtual-machine images run representative home, general-page, form, news, and storefront smoke tests in the required IE versions. Modern-browser screenshots remain useful for regression detection but cannot certify IE compatibility.

- Preserve historical public destinations and query parameters where they are externally observable.
- Rewrite archived internal destinations to canonical CMS destinations.
- Keep external destinations unchanged.
- Support subdirectory deployments.
- Retain historical HTML structure where pixel fidelity requires it.
- Keep archived source material out of the runtime rendering path.

## Baseline sources and preservation

The rebuild starts from three immutable evidence sources. They solve different problems and must not be conflated:

| Source | Purpose | Treatment |
|---|---|---|
| Active `steamcms` database | Current CMS content, configuration, administrator data, imported phpBB history, and operational state | Full logical snapshot plus readable schema snapshot; restore only into an isolated legacy/import database |
| `db-03-01-2.valvesoftware.com-mysql-vb_steam.sql` | Original 2010 MySQL 5.0 vBulletin-era forum source | Preserve unchanged; use only for provenance checks or a clean forum re-import |
| `archived_steampowered/` | Historical route, HTML, CSS, JavaScript, asset, and visual evidence | Build an indexed reference manifest; never read directly during public requests or normal installation |

The active database baseline measured on 2026-08-22 contains 189 InnoDB tables, about 4.95 GB of table and index data, 10 triggers, and four stored procedures. It mixes 120 first-party tables with 69 phpBB tables. The full dump is dominated by approximately 5.44 million `phpbb_posts` rows.

Local snapshot artifacts:

```text
sql/legacy_snapshot/
  steamcms_schema_2026-08-22.sql
  steamcms_full_2026-08-22.sql.zst
  SHA256SUMS.txt
```

The compressed full dump contains user records, password hashes, private/forum content, administrator records, and other potentially sensitive data. It must not be committed, published, attached to issues, or used as a development fixture. Only sanitized, minimal fixtures belong in version control.

The generated full snapshot is 605 MiB compressed and 2,756,167,901 bytes as SQL. It passes zstd integrity validation and contains 189 table definitions, 10 triggers, four stored procedures, and the dump completion marker. The schema-only dump has also been restored successfully into a disposable database with all 189 tables, 10 triggers, and four routines reproduced. Full data restore and per-table row reconciliation still remains mandatory when sufficient temporary storage is available.

### Dump contract

The source snapshot must include:

- Database creation and table definitions.
- All rows from all 189 tables.
- Triggers, stored procedures, and events.
- Character-set and collation directives.
- Binary values encoded safely with `--hex-blob`.
- Transaction-consistent InnoDB output using `--single-transaction` and `--quick`.
- A separate schema-only SQL file for review and mapping.
- SHA-256 hashes recorded after generation.

A snapshot is accepted only after a restore rehearsal into a disposable database verifies:

- The dump decompresses and parses without error.
- Database, table, trigger, routine, and event counts match the source.
- Per-table row counts match, with exact counts for critical tables and documented tolerances only where live writes occurred.
- Representative text, binary, date, and Unicode values survive round-trip.
- No importer or migration writes to the source database.

### Archive evidence contract

Create a generated archive manifest before theme implementation. Each captured document record should contain:

- Era and variant.
- Inferred original route and query parameters.
- Page-family key such as `home`, `news.index`, `store.app`, or `support.faq`.
- Source relative path, capture provenance when known, encoding, and SHA-256 hash.
- Referenced stylesheets, scripts, and assets.
- Internal and external destinations.
- Duplicate/canonical relationship to other captures.
- Expected viewport and reference screenshot identifier.

Saved-page companion directories, duplicate holiday captures, and copied scripts are evidence dependencies, not independent CMS routes. The archive manifest and import tools may read them; the rebuilt runtime may not.

## Rebuild principles

1. **One domain implementation, many presentations.** Products, news, pages, downloads, and navigation have one business model regardless of era.
2. **Themes contain presentation, not SQL or business rules.**
3. **Every supported theme implements an explicit contract.** A directory alone does not make a theme supported.
4. **No silent fallback for required templates.** Fallbacks must be declared by the theme.
5. **Administrator mutations pass through shared security middleware.**
6. **Migrations are append-only and transactional where supported.**
7. **Archived data import is a CLI concern, not installer logic.**
8. **Customization is task-oriented.** Expose meaningful controls instead of raw configuration storage.
9. **Extensions are explicit and scoped.** Disabled plugins do not execute.
10. **Parity is measured.** Each era must pass route, content, asset, link, and visual checks.

## Target architecture

```text
public/index.php
    |
    v
HTTP Request
    |
    v
Router -> Middleware -> Controller -> Application service
                                      |              |
                                      v              v
                                  Repository      Presenter
                                      |              |
                                      v              v
                                     PDO            Twig
```

Recommended filesystem structure:

```text
app/
  Core/
    Cache/
    Config/
    Database/
    Events/
    Http/
    Routing/
    Security/
    Validation/
  Auth/
  Themes/
  Content/
  News/
  Store/
  Media/
  Downloads/
  Support/
  Community/
  Tournaments/
  Platform/
  Plugins/
  Admin/
  Observability/
config/
database/
  migrations/
  seeds/
public/
themes/
tools/
tests/
```

### Request lifecycle

1. `public/index.php` creates the application.
2. The router matches a declared public, administrator, compatibility, or plugin endpoint.
3. Middleware performs session, authentication, permission, CSRF, locale, and security-header work.
4. The controller validates request fields and calls an application service.
5. The application service applies business rules.
6. A repository reads or writes normalized records through PDO.
7. A presenter creates a theme-neutral view model.
8. The active theme renders the view model through Twig.

### Small project-owned infrastructure

Implement narrowly scoped internal classes for:

- Request and response objects.
- Router and route definitions.
- Middleware pipeline.
- Dependency registry.
- Event dispatcher.
- PDO transaction helper.
- Migration runner.
- Validation errors.
- Cache interface.

These should remain infrastructure helpers rather than grow into a custom framework.

## Historical URL routing

The route compatibility specification is generated under [`docs/historical_routes/`](docs/historical_routes/README.md). It contains one year-specific catalogue for 2002–2012, early/late divisions for versioned eras, inferred parameter types/examples, host/prefix transitions, and the CDX query report.

Apache must not remain the historical route database. The rebuilt `.htaccess` has only three responsibilities:

1. Serve existing public assets directly.
2. Preserve explicitly isolated legacy applications such as phpBB where required.
3. Send every other public request to the CMS front controller without changing its original host, path, case, or query string.

The application resolves a request in this order:

1. Normalize transport-only details such as a default `:80` port while retaining the originally requested host and path.
2. Resolve the historical host contract (`steampowered.com`, `www`, `storefront`, `store`, `forums`, `support`, `cafe`, and other catalogued hosts).
3. Resolve the longest dated prefix, including `/v4`, `/v3`, `/v2`, `/v`, `/storefront`, or `/store`.
4. Match an exact historical alias when one exists.
5. Match a parameterized route family and validate its typed query parameters.
6. Translate legacy identifiers to canonical page, app, package, news, forum, statistic, support, or campaign identifiers.
7. Apply an explicit render, internal-rewrite, redirect, gone, or not-found disposition.
8. Generate the response through the active theme, or through the route's historical theme hint only when archive-replay mode is enabled.

Normal site mode preserves old links without forcing the old theme: `/v/index.php?area=app&id=10` can render app 10 through the currently selected compatible theme. Archive-replay mode additionally uses the route's date/host/prefix window to select the historically corresponding theme. This distinction prevents an old inbound link from unexpectedly changing the whole site's configured era while still permitting faithful dated replay.

Use explicit normalized route tables:

- `legacy_hosts`: observed hostname and availability dates.
- `legacy_host_aliases`: approved equivalent hostnames; aliases do not erase observation provenance.
- `legacy_route_families`: canonical controller/action and disposition.
- `legacy_route_paths`: exact path/case variants and prefix relationship.
- `legacy_route_parameters`: name, scalar type, required/optional state, validation bounds, and semantic role.
- `legacy_route_identifier_maps`: legacy-to-canonical IDs for apps, packages, news, pages, and other domains.
- `legacy_route_theme_windows`: first/last dates, applicable themes, and optional archive-replay theme hint.
- `legacy_route_redirects`: source host/path, status code, destination host/path, query-preservation policy, and evidence source.

Do not store route definitions as regular expressions authored in the administrator UI. Application route-family code handles bounded patterns; the database stores typed observations, aliases, and dispositions. Exact marketing/campaign slugs can be data rows because they are finite identifiers, not executable rewrite syntax.

Unknown query parameters are handled by declared policy:

- Identity, pagination, filter, and action parameters are validated and passed to the controller.
- Documented tracking or presentation-only parameters may be accepted and ignored.
- Security-sensitive or structurally invalid values are rejected.
- Redirect rules explicitly declare whether to preserve, transform, or discard each parameter.

Every normalized route shape in the catalogue becomes a generated contract test. Tests set the original `Host`, path, case, and query string, then verify controller/disposition, parameter parsing, legacy-ID mapping, status code, destination, active/archive theme behavior, and internal-link generation.

## Module boundaries

Each module owns its entities, repositories, services, controllers, administrator actions, Twig presenters, migrations, and tests.

### Core

- Application bootstrap.
- Configuration.
- HTTP request/response.
- Routing.
- Middleware.
- Database connections and transactions.
- Cache abstraction.
- Events.
- Validation.
- Shared security primitives.

### Auth

- Administrator users.
- Roles and permissions.
- Authentication sessions.
- Persistent login tokens.
- Password reset.
- Login throttling.

### Themes

- Theme manifests.
- Theme installation and enablement.
- Active-theme selection.
- Date-based theme policy.
- Template contract validation.
- Theme assets.
- Branding, navigation, and footer assignments.
- Theme preview.

### Content

- Static pages.
- Page revisions.
- Publication status.
- Theme assignments.
- Reusable content blocks.
- Random and scheduled content.
- Redirects.

### Historical routing

- `legacy_hosts`
- `legacy_host_aliases`
- `legacy_route_families`
- `legacy_route_paths`
- `legacy_route_parameters`
- `legacy_route_identifier_maps`
- `legacy_route_theme_windows`
- `legacy_route_redirects`

### News

- Articles.
- Categories.
- Sources.
- Product relationships.
- Publishing and scheduling.
- Archives, search, product news, and RSS.

### Store

- Products/apps.
- Packages.
- Developers.
- Categories.
- Prices and discounts.
- Screenshots and media.
- Requirements.
- Search and browse.
- Homepage merchandising collections and capsules.
- Free Stuff.
- Theme-era presenters.

### Media

- Media metadata.
- Upload validation.
- Storage destinations.
- Image selection.
- Usage tracking.
- Missing-asset reporting.

### Downloads

- Download files.
- Mirrors.
- Categories.
- Theme/page-version visibility.
- Historical presentation modes.

### Support

- FAQ.
- Support pages.
- Troubleshooter.
- Support requests.
- Bug reports.
- Historical support forms.

### Community

- Cyber-café directory.
- Café representatives and signups.
- Content servers.
- Game and survey statistics.
- Map contest submissions.

### Tournaments

- Tournament submission.
- Registration methods.
- Selected games.
- Moderation.
- Calendar and sidebar visibility.
- Theme-specific tournament content.
- Audit history.

### Platform

- Platform update history.
- Marketing pages and messages.
- Historical banners.
- Forum integration adapter.

### Plugins

- Plugin manifests and enablement.
- Scoped extension registration.
- Plugin routes and administrator pages.
- Typed events.
- Plugin migrations and permissions.

### Admin

- Administrator shell and navigation.
- Shared forms, tables, dialogs, pagination, uploads, and notices.
- Task-oriented workspaces.
- Dashboard and health reports.

### Observability

- Audit events.
- Error events.
- Request identifiers.
- Health checks.
- Performance measurements.
- Migration and import reports.

## Theme architecture

### Preserve-first migration baseline

The existing theme work through `2006_v2` is the migration baseline. Its completed homepages are golden implementations, not prototypes to be sliced again. Rebuilding the application means moving those templates behind cleaner services and normalized data while preserving their markup, geometry, helper boundaries, asset paths, and historical quirks unless a parity test proves that a change is safe.

For `2003_v1` through `2006_v2`, use this sequence:

1. Render and capture the current homepage at its historical viewport.
2. Record the exact Twig template, database fragment, helper output, CSS, assets, and archived page used by that render.
3. Hash the live database fragment and compare it with the installer seed; treat intentional live corrections as migration input rather than silently replacing them with an older seed.
4. Port the existing Twig and HTML with minimal structural change.
5. Replace database calls inside helpers with typed view models and module services without changing their rendered HTML.
6. Run DOM, link, asset, screenshot, and interaction parity checks.
7. Repair isolated helper, secondary-page, or storefront gaps only after the preserved homepage passes parity.

Do not convert every historically visible panel into a movable administrator widget. Valve-era pages often achieved their composition with absolute positioning, relative offsets, fixed table cells, overflow boxes, sliced images, and deliberately unbalanced markup. Those details belong to the theme.

Classify every homepage region before exposing it in the administrator UI:

| Region class | Theme responsibility | CMS responsibility | Typical administrator control |
|---|---|---|---|
| `fixed_structure` | Element order, wrapper markup, dimensions, offsets, overlap, decorative labels | None beyond selecting the theme | No drag-and-drop; preview only |
| `dynamic_feed` | Feed container and era-specific item markup | Query, filtering, ordering, item limit, archived/custom/blended policy | Choose source policy, filters, count, and ordering |
| `editable_copy` | Typography, surrounding art, safe insertion boundary | Store and publish the typed page/block content | Edit copy and links with theme preview |
| `selectable_collection` | Capsule/promo/list presentation | Typed ordered relationships to products, media, promotions, or pages | Select, schedule, and order eligible records |
| `theme_setting` | How an allowed option is rendered | Typed setting column or lookup value | Choose only options declared by the theme manifest |

The early homepage findings establish the concrete boundaries:

| Theme | Preserve as fixed structure | Keep dynamic or editable |
|---|---|---|
| `2003_v1` | Complete 800-pixel table shell and the archived absolutely positioned `#layer1` composition | Existing homepage body fragment; no Latest News feed exists in the currently archived `v1/index.html`, so do not invent one. If another capture proves one, add it as a dated variant or an explicit fixed-position feed region |
| `2003_v2` | Document shell, character background, news-box location, and box markup | Main homepage fragment and `news_index_brief(3)` feed. The feed policy/count may be editable; its box is not a generic movable slot |
| `2004` | Shell, character background, Steam logo, `#newsbox` with its historical `top: 423px` offset, heading, and main-content boundary | `news_index_brief(3)` records/count/source policy and the main editorial fragment |
| `2005_v1` | Generated table shell and complete historical homepage geometry | Existing database-backed homepage body; decompose only a region that has a demonstrated editing requirement |
| `2005_v2` | Explicit absolute/table geometry, promotional composition, and 430-by-198 scrollable news viewport | `news('index_bodygreen', 5)` feed plus only promotional/content fields deliberately approved for editing |
| `2006_v1`, `2006_v2` | Existing header, column, capsule, sidebar, and footer composition | Typed inputs to `join_steam_block`, `storefront_capsules`, and `custom_index_sidebar_configurations` |

The current `2003_v2`/`2004` random-character helper is a special migration seam. `random_0304_character_image()` is resolved by the generic `random_*` Twig callback, and its database row returns the opening `<div id="container">`; the layout closes that wrapper after rendering the page. Preserve this exact output for the golden baseline, then replace the unbalanced HTML contract with a typed `HomepageCharacterChoice` whose selected image/style is rendered by a balanced Twig partial. The selection may remain editable, but the wrapper geometry remains theme-owned.

This classification is also the customization limit. Administrators edit content and select eligible records inside a theme's declared regions; they do not rearrange the historical page skeleton. A theme-specific preview shows the effect before publishing.

### Theme manifest

Each public theme contains a PHP manifest:

```php
<?php

return [
    'id' => '2005_v2',
    'era_year' => 2005,
    'variant' => 'v2',
    'date_start' => '2005-06-01',
    'date_end' => '2005-12-31',
    'templates' => [
        'home' => 'home.twig',
        'news.index' => 'news/index.twig',
        'news.article' => 'news/article.twig',
        'store.index' => 'store/index.twig',
        'store.app' => 'store/app.twig',
        'store.package' => 'store/package.twig',
        'store.search' => 'store/search.twig',
        'store.cart' => null,
        'store.age_gate' => null,
    ],
    'capabilities' => [
        'storefront' => true,
        'news_archive' => true,
        'content_servers' => true,
    ],
];
```

The manifest is validated into a typed `ThemeManifest` object during application startup or deployment validation.

### Theme contract

A theme must declare:

- Browser, document-mode, and JavaScript compatibility profiles.

- Identifier, era year, and variant.
- Optional historical date range.
- Supported public endpoint templates.
- Storefront profile.
- Required assets.
- Supported editable-region contracts and merchandising slots.
- Optional explicit template fallbacks.
- Supported historical features.

A theme is supported only when:

- Its manifest validates.
- Every required template exists.
- Every Twig function resolves.
- Every required asset exists or is deliberately external.
- Every declared endpoint passes a render test.
- Internal links pass a crawl.
- Reference screenshots pass within an approved tolerance.

`null` is valid only when the archive manifest confirms that the era did not expose that page family. If a captured family exists, the manifest must name a concrete template or an explicit, reviewed compatibility mapping. A generic default-layout fallback does not count as page-family support.

### Archive-derived endpoint matrix

Build the final endpoint matrix from the captured pages rather than from the current Twig directories. At minimum, classify these families per theme:

- Site shell: home, static page, about, legal, redirect/error, and seasonal campaign.
- News: index, filtered list, archive, article, product/app news, RSS, and headline/full-article modes.
- Acquisition/support: Get Steam variants, FAQ, troubleshooter, bug/cheat forms, network status, content-server statistics, and game statistics.
- Community: forum bridge, survey, cybercafe, tournament, contest, account, and login.
- Store catalog: homepage, browse, category/genre, developer/publisher, search, and advanced search.
- Store product: app/game, package/subscription, coming soon, preload/preorder, demo, media/gallery/video, requirements, and app news.
- Store transaction: cart, age gate, purchase/subscription, payment result, and owned-product state.
- Store discovery: achievements, recommendations, promotions, holiday variants, Free Stuff demos/mods/videos, and featured capsules.

The archive establishes six presentation families:

1. 2002–`2003_v1`: fixed-width table/image shells.
2. `2003_v2`–2004 public: shared DIV shell; the 2004 storefront uses a separate dense table shell.
3. 2005: generated table shells with v1/v2-specific assets and layout quirks.
4. 2006–2007: capsule/`globalNavItem` family with distinct store bodies and 2007 storefront v1/v2 behavior.
5. 2008–2009: v4 family with store-integrated public pages, flyouts, tabs, overlays, and campaign variants.
6. 2010–2012: Store v5 family with progressively added cart, account, video, age-gate, and recommendation surfaces.

Share presenters and partials inside a family only after structural comparison proves the boundary. Preserve table markup, image slicing, fixed dimensions, and historical JavaScript behavior where screenshot or interaction parity depends on them.

### View models and presenters

Controllers create theme-neutral view models. Themes do not query the database.

Example product view model:

```text
StoreAppView
  appId
  title
  developers
  descriptionHtml
  availability
  price
  discount
  screenshots
  packages
  requirements
  releaseState
  purchaseState
```

Era presenters adapt the same view model for historical markup:

- `Store2004Presenter`
- `Store2005Presenter`
- `Store2006Presenter`
- `Store2008Presenter`
- `Store2009Presenter`
- `StoreV5Presenter`

This replaces large collections of global Twig functions with bounded, testable components.

### Theme implementation order

1. `2004` reference vertical slice.
2. `2002_v1` and `2002_v2`.
3. `2003_v1` and `2003_v2`.
4. `2005_v1` and `2005_v2`.
5. `2006_v1` and `2006_v2`.
6. `2007_v1` and `2007_v2`.
7. `2008`.
8. `2009`.
9. `2010`, `2011`, and `2012` using a shared Store v5 presenter family.

## Storefront architecture

### One storefront domain

All eras use one storefront model and one set of application services.

Do not recreate separate PHP storefronts for 2004, 2005, 2006, and later eras. Historical differences belong in:

- Theme manifests.
- Twig templates.
- Era presenters.
- Explicit capability fields.
- Homepage slot assignments.

### Storefront endpoint contract

Every storefront-capable theme must declare support or an explicit fallback for:

- Store homepage.
- Product/app page.
- Package page.
- Browse.
- Search.
- Category.
- Developer/publisher.
- Media/screenshots.
- Free Stuff where historically applicable.
- App/package news where historically integrated into the store.
- Coming-soon, preload, preorder, demo, and owned-product states.
- Cart and subscription/purchase flow.
- Age gate.
- Account/login handoff.
- Achievements and recommendations.
- Holiday or campaign landing, search, publisher, and product variants.
- Payment-completion/result page.

Transaction endpoints may use a safe emulated checkout service when no real payment processor is intended. Historical appearance and route behavior do not justify retaining obsolete external payment integrations or insecure client behavior.

### Homepage merchandising composition

Replace separate capsule tables with normalized merchandising slots. A store slot selects and orders records for a fixed, theme-owned insertion point; it does not describe page geometry and cannot make a historical panel draggable:

```text
store_slots
  id
  theme_id
  endpoint_key
  slot_key
  slot_type_id
  display_order

store_slot_items
  id
  slot_id
  app_id
  media_asset_id
  title_override
  destination
  display_order
  visible_from
  visible_until
```

Use typed child tables for special slot data when needed. Do not store slot configuration as JSON.

### Legacy behavior

Model legacy states explicitly:

- Third-party products.
- Owned products.
- Steam-only badges.
- Demo parent relationships.
- Preload and preorder states.
- Package savings.
- Theme-specific image roles.

Legacy query parameters should be accepted by compatibility controllers and redirected or translated to canonical endpoint parameters.

## Target data model

### Database ownership boundaries

Use three physical MariaDB databases during migration:

| Database | Owner | Lifecycle |
|---|---|---|
| `steamcms_core` | Rebuilt CMS | Permanent normalized production schema managed only by CMS migrations |
| `steamcms_forum` | phpBB | Permanent vendor-owned forum schema; accessed by the CMS through a narrow forum integration adapter |
| `steamcms_import` | Migration tooling | Disposable restore/staging database populated from the legacy snapshot and never used by public runtime code |

The names may be configured per deployment, but the ownership split is mandatory. phpBB's vendor key/value configuration and primary-key conventions do not weaken the core CMS schema rules because they remain outside `steamcms_core`.

Do not migrate the incomplete root custom-forum tables into the core schema. Preserve any uniquely valuable records during analysis, map required public destinations to phpBB, and retire the duplicate implementation.

### Legacy-to-target disposition

| Legacy group | Target treatment |
|---|---|
| `themes`, `theme_headers`, `theme_footers`, `theme_settings` | Typed theme installation, branding, navigation, footer, and assignment tables plus filesystem manifests |
| `settings` | Split into typed site, mail, cache, forum-integration, and security configuration tables |
| `plugin_settings` | Replace with plugin-owned typed tables; no shared generic value store |
| `news`, `categories`, scheduled content | Versioned news, category, source, publication, and app-association tables |
| `0405_storefront_*`, `games`, `game_*`, `store_apps`, `store_*` | Merge into one app/package/catalog model while preserving legacy identifiers and presentation states |
| Multiple capsule table generations | Merge into typed theme endpoint slots and ordered slot items |
| `support_pages.years` | Import into explicit era/page junction rows; remove CSV storage |
| `notifications.data` | Replace each notification type with typed columns or a typed child table; remove JSON payload storage |
| Download/support/statistics triggers | Re-express each invariant in transactional application services or a documented, tested database invariant |
| Migration-only stored procedures | Replace with idempotent import transformations; do not ship them in the target production schema |
| `phpbb_*` | Restore or migrate into `steamcms_forum`; never copy into the CMS core database |
| `boards`, `threads`, `posts`, `users`, `private_messages` | Audit for unique records, map required data to phpBB, then retire |

Temporary source identifiers and crosswalks belong in typed staging tables such as `legacy_news_map`, `legacy_app_map`, and `legacy_package_map` inside `steamcms_import`. Do not introduce a generic polymorphic entity map into the production schema.

### Site and themes

- `site_configuration`
- `mail_configuration`
- `cache_configuration`
- `forum_configuration`
- `themes`
- `theme_installations`
- `theme_assignments`
- `theme_branding`
- `navigation_menus`
- `navigation_items`
- `theme_navigation_assignments`
- `theme_footers`

### Pages and content

- `pages`
- `page_revisions`
- `page_publications`
- `page_theme_assignments`
- `content_sources`
- `content_types`
- `content_selection_policies`
- `content_blocks`
- Typed content-block child tables
- `scheduled_publications`
- `random_groups`
- `random_group_items`
- `redirects`

`content_selection_policies` controls archived, custom, or combined behavior by content type and theme.

### News

- `news_articles`
- `news_revisions`
- `news_categories`
- `news_article_categories`
- `news_sources`
- `news_article_apps`
- `news_publications`

### Storefront

- `store_apps`
- `developers`
- `app_developers`
- `store_categories`
- `app_categories`
- `store_packages`
- `package_apps`
- `store_prices`
- `store_discounts`
- `store_content_overlays`
- `system_requirements`
- `media_assets`
- `app_media`
- `app_relationships`
- `store_slots`
- `store_slot_items`
- `free_content_items`

### Downloads and support

- `download_files`
- `download_mirrors`
- `download_categories`
- `download_visibility`
- `support_pages`
- `faq_categories`
- `faq_entries`
- `support_page_faqs`
- `troubleshooter_nodes`
- `troubleshooter_edges`
- `support_requests`
- `bug_reports`

### Community and events

- `cafes`
- `cafe_representatives`
- `cafe_signups`
- `content_servers`
- `content_server_snapshots`
- `content_server_banners`
- `game_statistics`
- `survey_categories`
- `survey_entries`
- `tournaments`
- `tournament_registration_options`
- `tournament_registration_selections`
- `tournament_games`
- `tournament_game_selections`
- `tournament_content_blocks`
- `tournament_moderation_events`
- `map_contest_submissions`

### Authentication and operations

- `admin_users`
- `roles`
- `permissions`
- `user_roles`
- `role_permissions`
- `admin_tokens`
- `notifications`
- `audit_events`
- `error_events`
- `migration_history`
- `import_runs`
- `import_run_messages`

### Plugins

- `plugins`
- `plugin_versions`
- `plugin_migrations`

Plugin configuration belongs in plugin-owned typed tables.

## Administrator experience

### Primary navigation

Replace the current large nested sidebar with six workspaces:

1. **Overview**
2. **Content**
3. **Store**
4. **Community & Support**
5. **Appearance**
6. **System**

### Overview

- Site and theme status.
- Drafts awaiting publication.
- Scheduled content.
- Recent errors and audit activity.
- Missing-theme assets or templates.
- Quick actions.
- First-run checklist.

### Content

- News.
- Pages.
- Media.
- Downloads.
- Scheduled and random content.
- Marketing and platform updates.

### Store

- Products and packages.
- Categories and developers.
- Prices and promotions.
- Homepage composition.
- Media and system requirements.
- Free Stuff.

One product editor replaces the legacy and modern product editors. One homepage placement editor replaces the capsule-specific pages.

### Community & Support

- FAQ and support pages.
- Troubleshooter.
- Bug reports and requests.
- Content servers and statistics.
- Cafés.
- Tournaments and contests.

### Appearance

- Active theme and theme preview.
- Theme installation and health.
- Branding.
- Public navigation.
- Footer.
- Per-page presentation assignments.

### System

- Administrator users, roles, and permissions.
- Typed site, mail, forum, and cache settings.
- Redirects.
- Plugins.
- Audit and error events.
- Migration and import status.

### Simplification rules

- Hide workspaces the current user cannot access.
- Hide controls the active theme cannot use.
- Show common fields by default and advanced fields on demand.
- Provide preview before publish.
- Preserve revisions for news and pages.
- Use one media library and one file picker.
- Use one consistent table, dialog, form, pagination, and notice component set.
- Use native browser drag-and-drop and `<dialog>`.
- Use small SVG charts instead of a charting library.
- Use a restricted project-owned rich-text toolbar with server-side sanitization.
- Maintain one administrator design, with optional light/dark color tokens rather than separate admin themes.

## Plugin architecture

### Plugin manifest

Every plugin declares:

- Identifier and version.
- Required CMS version.
- Description.
- Owned module namespace.
- Routes.
- Administrator navigation entries.
- Permissions.
- Migrations.
- Twig extensions.
- Event subscribers.
- Assets.

### Runtime rules

- Plugins must be installed and explicitly enabled.
- Disabled plugins execute no PHP and expose no routes.
- Plugins register through a scoped plugin context object.
- Plugin routes use the same middleware as core routes.
- Plugin migrations are append-only.
- Plugin database tables are explicit and typed.
- Plugin assets are declared.
- Hooks receive typed event objects.
- Twig extensions declare their supported themes.
- Uninstall behavior distinguishes disabling from data deletion.
- Demonstration plugins are excluded from production installation.

### Initial supported extension points

Keep the smallest useful set initially:

- Administrator pages.
- Public endpoints.
- Administrator navigation.
- Twig functions/components.
- Typed domain events.
- Dashboard widgets.
- Permissions.
- Migrations.
- Assets.

Add page builders, arbitrary table generation, template overrides, and development scaffolding only after a real production use case requires them.

## Security model

### Central middleware

Administrator mutation endpoints must always pass through:

1. Session middleware.
2. Authentication middleware.
3. Permission middleware.
4. CSRF middleware.
5. Request-size middleware.
6. Validation.
7. Audit middleware.

Individual administrator controllers must not opt into CSRF protection manually.

### Authentication

- Password hashing through PHP password APIs.
- Session identifier regeneration after login.
- Secure, HTTP-only, SameSite cookies.
- Hashed persistent-login tokens.
- Database-backed login throttling where multiple application nodes are possible.
- Expiring password-reset tokens.

### Authorization

- Normalized roles and permissions.
- Explicit permission per administrator endpoint.
- Plugin permissions use the same permission model.
- Administrator navigation derives from effective permissions.

### Content and uploads

- Allowlisted upload MIME types and extensions.
- Generated storage names rather than trusting uploaded names.
- Media records track original name, MIME type, size, checksum, and storage path.
- HTML content passes through a documented sanitizer policy.
- Twig auto-escaping remains enabled by default.
- Raw HTML is allowed only for fields explicitly classified as trusted historical HTML.

### HTTP protection

- Content Security Policy appropriate to each era.
- `X-Content-Type-Options`.
- Frame policy.
- Referrer policy.
- HTTPS-aware secure cookies.
- Cache-control rules for authenticated responses.

## Installation and migrations

### Source snapshot workflow

Snapshot creation is a pre-migration operator task, not an installer feature:

1. Quiesce writes where practical or record the live-write window.
2. Produce schema-only and full logical dumps from the active database.
3. Hash the artifacts.
4. Restore the full dump into disposable `steamcms_import`.
5. Compare database object counts and per-table rows.
6. Mark the snapshot immutable and read-only.
7. Run all extraction from `steamcms_import`, never from the live source.

The installer must not accept a 5 GB production dump through a browser upload. Operators restore it with MariaDB and invoke bounded CLI imports.

### Installer responsibilities

The web or CLI installer should only:

- Validate PHP and database requirements.
- Create the configuration file.
- Connect to the target database.
- Run append-only migrations.
- Create the initial administrator.
- Optionally run named seed/import profiles.

It must not contain large embedded historical datasets or forum conversion logic.

### Migration contract

- One immutable migration per file.
- Ordered numeric or timestamp identifier.
- Applied migration checksum recorded for verification, not re-execution.
- Changed applied migration causes a validation error.
- Per-migration transaction where the database permits it.
- Clear failure reporting.
- Separate schema migration and historical data import commands.
- Theme and plugin migrations use the same runner and history format.

### Import commands

Provide explicit CLI commands such as:

```text
php tools/cms.php import:current-database
php tools/cms.php source:verify-dump
php tools/cms.php archive:index
php tools/cms.php archive:classify-routes
php tools/cms.php import:news
php tools/cms.php import:storefront
php tools/cms.php import:themes
php tools/cms.php import:platform-updates
php tools/cms.php validate:import
```

Each import records:

- Start and completion time.
- Source identifier.
- Imported, skipped, updated, and failed counts.
- Link rewrites.
- Missing relationships.
- Validation messages.
- Source table, primary key, and legacy-to-target identifier mapping.
- Source and normalized content hashes for high-value HTML fields.

## Testing and validation

### Test layers

#### Unit tests

- Value objects and validators.
- Date and era selection.
- Price and discount calculations.
- URL rewriting.
- Permission evaluation.
- Theme manifest validation.

#### Repository tests

- PDO queries against an isolated test database.
- Foreign-key behavior.
- Transactions.
- Pagination and ordering.
- Migration behavior.

#### Application tests

- Publishing workflows.
- Product and package editing.
- Theme switching.
- Archived/custom/combined content policy.
- Plugin installation and enablement.

#### HTTP tests

- Public endpoint responses.
- Administrator authentication and permission failures.
- CSRF rejection.
- Legacy endpoint translation.
- Redirect status and destinations.

#### Theme contract tests

- Manifest validity.
- Required templates.
- Twig compilation.
- Required assets.
- Supported endpoint matrix.
- Internal-link crawl.
- Subdirectory deployment.

#### Visual tests

Legacy-browser certification runs alongside visual regression testing:

- Static public-bundle scan against each manifest's ES3, DOM, CSS, and HTML feature restrictions.
- Native Internet Explorer virtual-machine smoke tests for every declared browser profile and document mode.
- Representative home, standard page, sidebar page, form, news, storefront index, app, and package routes.
- JavaScript interaction, form submission, internal navigation, image loading, and layout-overflow checks.
- Assertion that no administrator ES-module bundle or modern-only stylesheet is included by a public theme.

- Fixed viewport sizes per historical era.
- Reference screenshots.
- Approved pixel-difference thresholds.
- Separate desktop dimensions matching the historical captures.
- Administrator responsive checks.

### Standalone test runner

Provide a project-owned CLI runner or vendored standalone PHPUnit PHAR so the suite works without Composer.

Required commands:

```text
php tools/test.php unit
php tools/test.php integration
php tools/test.php themes
php tools/test.php links
php tools/test.php all
```

## Migration strategy

### Preserve source, rebuild behavior

- Treat the verified `steamcms` snapshot, historical `vb_steam` dump, and archive directory as separate immutable sources.
- Restore source databases into isolated read-only/import environments; never point new migrations at the live legacy database.
- Do not incrementally refactor the current monolith into the new core.
- Reuse validated historical Twig markup and CSS where practical.
- Rewrite Twig calls to the new component contract.
- Move business rules and SQL out of imported templates.
- Keep old and new applications runnable side by side during validation.
- Preserve original source keys and provenance through typed staging crosswalks until every reconciliation report passes.
- Keep phpBB vendor tables outside the core CMS database.

### Feature disposition

Before implementation, classify every existing capability as:

- **Preserve**: Required with equivalent behavior.
- **Simplify**: Required outcome with a smaller interface.
- **Merge**: Duplicate implementations become one module.
- **Retire**: Unused, broken, or demonstration-only behavior.
- **Complete**: Historical source exists but implementation is unfinished.

Recommended initial dispositions:

| Capability | Disposition |
|---|---|
| Public 2002–2012 themes | Preserve and complete |
| Storefront | Merge into one domain |
| Legacy storefront editors | Merge into one product/package editor |
| Capsule editor pages | Merge into one homepage composition editor |
| Multiple media/file pickers | Merge into one media library |
| Five administrator themes | Simplify to one tokenized design |
| Demo plugins | Retire from production installation |
| Custom root forum | Retire unless a concrete requirement justifies completion |
| Bundled phpBB | Preserve as an integrated external application |
| Generic settings tables | Replace with typed configuration tables |
| JSON/CSV relationship fields | Normalize during import |
| 2009–2012 missing components | Complete |

## Implementation phases

## Phase 0: Freeze the parity contract

Deliverables:

- Public endpoint inventory.
- Administrator capability inventory.
- Theme and storefront support matrix.
- Current database table and row-count report.
- Schema-only and complete logical database snapshots with SHA-256 hashes.
- Successful full-dump restore report covering tables, rows, triggers, routines, and representative data hashes.
- Ownership disposition for all 120 first-party tables, 69 phpBB tables, and duplicate custom-forum tables.
- Archive manifest covering document hashes, page families, assets, links, duplicates, and expected viewports.
- Fixed-viewport reference screenshots.
- Internal-link crawl report.
- Feature disposition table.
- Historical destination compatibility list.
- Generated 2002–2012 host, prefix, route-shape, query-parameter, and redirect catalogue with CDX coverage report.

Exit criteria:

- Every current capability has an owner and disposition.
- Every theme has an expected endpoint matrix.
- Incomplete themes are explicitly identified.
- Every normalized historical route shape has an exact alias, parameterized family, redirect, gone, or reviewed not-found disposition.
- Every legacy table has a preserve, transform, merge, externalize, or retire disposition.
- The database snapshot restores successfully without depending on the current application.

## Phase 1: Build the core foundation

Deliverables:

- Application bootstrap.
- Router and request/response objects.
- Middleware pipeline.
- PDO connection and transactions.
- Migration runner.
- Twig adapter.
- Typed configuration.
- Authentication, permissions, CSRF, and sessions.
- Error and audit events.

Exit criteria:

- One public endpoint and one protected administrator endpoint run through the full architecture.
- Mutating administrator requests fail without valid CSRF and permission.

## Phase 2: Create the normalized schema and import framework

Deliverables:

- Core migrations.
- Typed site configuration.
- Import-run tracking.
- Current-database extraction and transformation commands.
- Read-only `steamcms_import` source adapter and typed staging tables.
- Separate `steamcms_core` and `steamcms_forum` connection boundaries.
- JSON, CSV, and key/value normalization transforms.
- Row-count, relationship, object-count, and content-hash validation.

Exit criteria:

- A fresh database can be migrated and populated repeatedly.
- Repeating an import does not create duplicates.
- Every skipped or invalid record is reported.
- No runtime repository can query `steamcms_import`.
- No phpBB-owned table exists in `steamcms_core`.

## Phase 3: Certify and port the 2004 vertical slice

Deliverables:

- Theme manifest validation.
- Golden capture of the complete current homepage, including its fixed-offset news composition and live `2004_index` database fragment.
- Minimal-change port of the existing `2004` homepage Twig; no homepage re-slicing unless a parity failure requires it.
- Home, news/article/archive, features, download variants, status/statistics, FAQ/support/forms, cybercafe, survey, tournament, contest, product-news, app, package, catalog, and purchase-state endpoints.
- Branding and navigation administration.
- News, page, media, and product administration.
- 2004 storefront presenter templates.

Exit criteria:

- Every classified 2004 archive page family has endpoint, content, link, and screenshot parity or an approved retirement decision.
- The rebuilt homepage matches both the accepted current render and archived reference at the target viewport.
- Administrator edits appear in preview and published output.

## Phase 4: Certify and port 2002 and 2003

Deliverables:

- Four theme manifests.
- Early-era presenters.
- Golden captures and minimal-change ports of the complete `2003_v1` and `2003_v2` homepages.
- Explicit region contracts for the `2003_v1` absolute content layer and the fixed-position `2003_v2` news composition.
- Early home/news, games, FAQ, beta-signup, bug-report, navigation, title, support, download, feature, and network-status behavior.
- Replacement for the missing `2003_v1` support sidebar component.

Exit criteria:

- All four themes compile with zero unresolved Twig functions.
- The complete early homepages pass DOM and screenshot parity before secondary-page repair begins.
- Every classified 2002–2003 archive page family and link passes its contract.

## Phase 5: Certify 2005–`2006_v2`, then extend through 2008

Deliverables:

- 2005–2008 theme manifests and presenters.
- Golden captures and minimal-change ports of the complete `2005_v1`, `2005_v2`, `2006_v1`, and `2006_v2` homepages.
- Preserve the existing 2005 storefront templates and 2006 component boundaries first; normalize their data providers behind the same rendered contracts.
- News/article/archive, browse, search, developer/publisher, category/genre, app variants, package, media/gallery, requirements, coming-soon, preload/preorder, demo, Free Stuff, forum bridge, survey, tournament, and age-check endpoints where captured.
- Separate 2005 v1/v2, 2007 storefront v1/v2, and 2008 v4 presentation contracts.
- Theme-declared homepage regions; no universal drag-and-drop slot model for historically fixed panels.
- Product, package, promotion, media, feed-policy, and selectable-collection administrator interfaces.
- Tabbed, large, small, Gear, and Free Stuff presentation components.

Exit criteria:

- One product record renders correctly through every implemented storefront era.
- No era-specific PHP storefront implementation exists.
- All preserved `2005_v1`–`2006_v2` homepages pass parity before reconstruction begins on incomplete 2007–2008 page families.
- Every classified 2005–2008 archive page family is implemented or explicitly dispositioned.

## Phase 6: Complete 2009–2012

Deliverables:

- 2009 component and presenter family.
- Shared Store v5 component and presenter family.
- Implementations for all currently missing Twig component groups.
- Canonical app/package endpoint wiring.
- News modes, app news, search/advanced search, developer/publisher, achievements, recommendations, campaign/holiday, cart, subscription, payment-result, account/login handoff, video, and age-check support where captured.
- Explicit standard-v4, holiday-v4, and Store-v5 shell contracts rather than one late-era default template.
- HTML/CSS/vanilla-JavaScript replacements for Flash-only behavior.

Exit criteria:

- Zero unresolved Twig functions.
- Full endpoint matrix for 2009, 2010, 2011, and 2012.
- Every classified late-era archive page family is implemented or explicitly dispositioned; homepage success alone is insufficient.
- Visual reference approval for all four eras.

## Phase 7: Port secondary domains

Port in independently releasable modules:

1. Downloads.
2. FAQ, support, and troubleshooter.
3. Content servers and statistics.
4. Cyber cafés.
5. Tournaments and map contests.
6. Surveys and game statistics.
7. Marketing and platform updates.
8. Redirect compatibility.
9. phpBB integration.

Exit criteria:

- Each module passes its endpoint, administrator, import, and permission tests before the next module is considered complete.

## Phase 8: Add the hardened plugin SDK

Deliverables:

- Plugin manifests.
- Install, enable, disable, and upgrade workflows.
- Scoped routes and administrator pages.
- Typed events.
- Twig extensions.
- Permissions, migrations, and assets.
- Port of only the production-useful current plugin functionality.

Exit criteria:

- Disabled plugins execute no code.
- Plugin mutation endpoints receive the same CSRF and permission protection as core endpoints.

## Phase 9: Parallel validation and cutover

Deliverables:

- Old/new HTML comparison.
- Visual comparison report.
- Internal-link crawl report.
- Redirect comparison.
- Administrator workflow comparison.
- Import rehearsal.
- Full source-snapshot restore, import, backup, and rollback rehearsal.
- Source-to-target table disposition and reconciliation report.
- Production cutover checklist.

Exit criteria:

- Every supported theme passes its contract.
- Every required feature is preserved, simplified, merged, or deliberately retired.
- Database migration is repeatable and reversible through backup restoration.
- Core CMS and phpBB database ownership boundaries are enforced.
- No high-severity security or data-integrity defects remain.

## Definition of done

The rebuild is complete only when:

- All 16 public themes are explicitly supported.
- Every public theme passes its declared native Internet Explorer compatibility profile or has an explicit, approved exception tied to archive evidence.
- Every archived page family has an implemented endpoint, an explicit compatibility mapping, or a documented retirement decision.
- 2009–2012 contain no unresolved component references.
- Storefront apps and packages render through all applicable era themes from one domain model.
- Historical internal destinations resolve correctly.
- Public content is database-backed.
- Archived HTML files are not read during normal requests or installation.
- No generic key/value, JSON, serialized, or comma-separated relationship storage remains.
- All administrator mutations have centralized authentication, permission, CSRF, validation, and audit enforcement.
- Theme switching cannot silently select missing templates.
- Theme manifests, assets, Twig compilation, endpoint matrices, links, and screenshots pass automatically.
- Installation and import are repeatable.
- The full legacy snapshot restores and its tables, rows, triggers, routines, and selected content hashes reconcile before import.
- `steamcms_core` contains no phpBB vendor tables, generic key/value tables, JSON payload columns, serialized values, or comma-separated relationships.
- The rebuilt runtime has no connection to the disposable legacy/import database.
- Applied migrations are immutable.
- The administrator interface exposes the required customization without reproducing the current navigation complexity.
- The runtime depends only on PHP, PDO/MariaDB, Twig, project-owned CSS, and project-owned JavaScript.
