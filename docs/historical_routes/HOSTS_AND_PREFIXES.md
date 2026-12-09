# Historical hosts, prefixes, and redirects

Host and prefix selection occurs before ordinary page-route matching. These observations must not be flattened into one current hostname.

## Verified redirect targets

Targets were read from Wayback replay `Location` headers for the cited capture.

| Era | Source | Status | Captured target | Evidence |
|---|---|---:|---|---|
| 2006 late | `storefront.steampowered.com/` | 302 | `storefront.steampowered.com/v/index.php` | 2006-09-09 replay header |
| 2007 early | `www.steampowered.com/` | 302 | `www.steampowered.com/v/index.php` | 2007-01-01 replay header |
| 2007 late | `www.steampowered.com/` | 302 | `www.steampowered.com/v/index.php` | 2007-07-01 replay header |
| 2008 | `www.steampowered.com/` | 302 | `www.steampowered.com/v/index.php` | 2008-01-02 replay header |
| 2010 | `www.steampowered.com/` | 301 | `store.steampowered.com/` | 2010-01-05 replay header |
| 2011 | `www.steampowered.com/` | 301 | `store.steampowered.com/` | 2011-01-13 replay header |

## CDX prefix observations

| Host/path | Observation | Interpretation |
|---|---|---|
| `storefront.steampowered.com/` | 403 captures from September 2004 through May 2005; 200 from August 2005 through July 2006; 302 from September 2006 into 2007 | The hostname existed before it became generally browsable, then later redirected to a versioned prefix |
| `storefront.steampowered.com/v2/` | Repeated 200 captures beginning 2005-10-16 | `/v2/` is a directly addressable late-2005 storefront version, not merely a cosmetic alias |
| `www.steampowered.com/v/` | Repeated 200 captures beginning September 2006 and continuing through 2007 | `/v/` is a real site/store shell prefix and must be routed internally without discarding the remaining path/query |
| `www.steampowered.com/v2/` | Exact CDX probe returned 503 | Preserve local archive evidence; do not infer absence from this failed query |
| `www.steampowered.com/v3/` | Exact probe returned no rows | Treat as unconfirmed unless local archive evidence maps a route |
| `www.steampowered.com/v4/` | 200 captures from May through November 2008 | `/v4/` is an addressable 2008 shell prefix |
| `store.steampowered.com/` | 200 captures beginning May 2007 | The dedicated Store hostname overlaps the older storefront/main-site routes before becoming the later canonical destination |

## Router requirements

1. Match the original host and capture-era window first.
2. Match the longest known prefix (`/v4`, `/v3`, `/v2`, `/v`, `/storefront`, `/store`) before the page path.
3. Preserve path case and query parameters while matching case-insensitively only where archive evidence proves IIS/Apache behavior allowed it.
4. Store redirects with source host, source path, date window, status code, destination host/path, and query-preservation policy.
5. Do not redirect all historical hosts to the current Store hostname. Some roots rendered directly and some redirected only during later windows.
6. Keep `/v2/` and similar version prefixes available even when a theme is selected administratively; old external links must remain valid.

## Targeted CDX queries

- [Storefront root](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fstorefront.steampowered.com%2F&from=2004&to=2009&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)
- [Storefront `/v2/`](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fstorefront.steampowered.com%2Fv2%2F&from=2004&to=2009&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)
- [Main `/v/`](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fwww.steampowered.com%2Fv%2F&from=2004&to=2009&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)
- [Main `/v4/`](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fwww.steampowered.com%2Fv4%2F&from=2004&to=2010&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)
- [Store root](https://web.archive.org/cdx/search/cdx?url=http%3A%2F%2Fstore.steampowered.com%2F&from=2006&to=2012&output=json&fl=timestamp%2Coriginal%2Cstatuscode%2Cmimetype%2Cdigest&limit=20)
