# SteamPowered historical URL catalogue

## Scope

This catalogue covers public page-route shapes observed from 2002 through 2012. It excludes static assets and collapses variable identifiers such as app IDs and thread IDs into typed parameters.

The repository's archived corpus is exhaustively scanned. Wayback CDX is queried once per era window as a discovery/validation sample; CDX saturation and failures are recorded rather than hidden.

## Era references

- [2002](./2002.md): 121 normalized route shapes
- [2003](./2003.md): 270 normalized route shapes
- [2004](./2004.md): 326 normalized route shapes
- [2005](./2005.md): 370 normalized route shapes
- [2006](./2006.md): 485 normalized route shapes
- [2007](./2007.md): 191 normalized route shapes
- [2008](./2008.md): 555 normalized route shapes
- [2009](./2009.md): 779 normalized route shapes
- [2010](./2010.md): 392 normalized route shapes
- [2011](./2011.md): 542 normalized route shapes
- [2012](./2012.md): 291 normalized route shapes
- [URL parameter reference](./PARAMETERS.md)
- [Historical hosts, prefixes, and redirects](./HOSTS_AND_PREFIXES.md)
- [Wayback CDX query report](./CDX_REPORT.md)

## Observed hostnames

- `cafe.steampowered.com`
- `cafesupport.steampowered.com`
- `forums.steampowered.com`
- `help.steampowered.com`
- `steampowered.com`
- `store.steampowered.com`
- `storefront.steampowered.com`
- `support.steampowered.com`
- `supportwiki.steampowered.com`
- `translation.steampowered.com`
- `www.steampowered.com`

Hostnames and prefixes are retained as compatibility inputs. `steampowered.com`, `www.steampowered.com`, `storefront.steampowered.com`, `store.steampowered.com`, and paths such as `/v`, `/v2`, `/v3`, and `/v4` must not be merged until their date/theme behavior is mapped.

## Category totals by year

| Year | Route shapes | Categories |
|---|---:|---|
| 2002 | 121 | downloads: 6, faq: 3, general: 58, legal: 9, news: 6, support: 39 |
| 2003 | 270 | cafe: 6, downloads: 10, faq: 9, forum: 61, general: 150, news: 7, statistics: 1, status: 9, support: 17 |
| 2004 | 326 | cafe: 12, downloads: 12, faq: 12, forum: 66, general: 143, legal: 2, news: 17, statistics: 5, status: 14, storefront: 27, support: 7, tournament/contest: 9 |
| 2005 | 370 | cafe: 14, downloads: 5, forum: 6, general: 22, legal: 2, news: 21, statistics: 1, status: 3, storefront: 257, support: 25, tournament/contest: 14 |
| 2006 | 485 | cafe: 64, downloads: 16, forum: 46, general: 43, legal: 4, news: 32, statistics: 32, status: 22, storefront: 208, support: 2, tournament/contest: 16 |
| 2007 | 191 | cafe: 13, downloads: 7, forum: 10, general: 33, legal: 2, news: 15, statistics: 17, status: 3, storefront: 88, support: 3 |
| 2008 | 555 | cafe: 4, downloads: 7, faq: 4, forum: 83, general: 88, legal: 5, news: 210, statistics: 8, status: 3, store: 16, storefront: 72, support: 55 |
| 2009 | 779 | cafe: 7, downloads: 3, faq: 3, forum: 2, general: 62, legal: 4, marketing/campaign: 10, news: 118, statistics: 55, status: 1, store: 391, storefront: 120, support: 1, tournament/contest: 2 |
| 2010 | 392 | cafe: 3, downloads: 5, faq: 3, forum: 4, general: 53, legal: 4, news: 12, statistics: 1, store: 252, storefront: 52, support: 1, tournament/contest: 2 |
| 2011 | 542 | cafe: 3, downloads: 1, faq: 5, forum: 93, general: 23, legal: 1, store: 412, support: 3, tournament/contest: 1 |
| 2012 | 291 | cafe: 1, downloads: 1, faq: 1, general: 18, legal: 3, store: 265, support: 1, tournament/contest: 1 |

## Rebuilt routing architecture

The current root `.htaccess` contains 100 individual `RewriteRule` directives. The rebuild should reduce `.htaccess` to a front-controller handoff plus rules for real static files. Historical compatibility belongs in application routing data and typed route definitions:

1. `LegacyHostMiddleware` records the original host and maps approved host aliases without discarding it.
2. `LegacyPrefixResolver` interprets dated `/v`, `/v2`, `/v3`, `/v4`, `/store`, and `/storefront` prefixes.
3. `LegacyRouteMatcher` evaluates exact aliases before parameterized route families.
4. `LegacyParameterValidator` applies the documented integer, boolean, enum/string, date, and free-string contracts.
5. The canonical controller receives a typed request and selects the active historical theme/content policy.
6. The response either renders at the historical URL or issues an explicitly documented redirect. Redirect targets are never inferred solely from a current hostname.

Recommended normalized tables:

- `legacy_hosts`
- `legacy_host_aliases`
- `legacy_route_families`
- `legacy_route_paths`
- `legacy_route_parameters`
- `legacy_route_theme_windows`
- `legacy_route_redirects`

No route definition requires JSON, serialized data, or generic key/value storage.

## Regeneration

```powershell
python tools/build_historical_route_catalog.py --query-cdx
python tools/build_historical_route_catalog.py --query-cdx --cdx-window 2006_early
```

Use `--force-cdx` only when intentionally refreshing the cached query evidence. The collector retries slowly to avoid overloading the Internet Archive.
