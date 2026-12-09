<?php
/**
 * Historic static addresses of steampowered.com that the CMS answers in place.
 *
 * error.php (the target of every request for a file that doesn't exist, see
 * the root .htaccess) asks cms_legacy_path_target() before showing the 404
 * page. A match is served by the CMS page it names, with HTTP 200 and the
 * historic address left in the browser's address bar.
 *
 * Keys are paths relative to the CMS root, lower-cased, URL-decoded, with
 * spaces and underscores folded to "_" (the archived site linked the same
 * page as "Cannot Connect.html", "Cannot_Connect.html", ...). Values are
 * either "index.php?<query>" or another PHP script in the CMS root.
 *
 * Sources: docs/page_audit/*.md and the archived pages under
 * archived_steampowered/.
 */

function cms_legacy_path_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $minisites = __DIR__ . '/legacy_paths_minisites.php';
    return $map = cms_legacy_path_base_map() + (is_file($minisites) ? require $minisites : []);
}

function cms_legacy_path_base_map(): array
{
    return [
        // --- 2002_v1: beta.valvesoftware.com --------------------------------
        // The beta sign-up survey posted to eula/confirmation.asp, which
        // answered with the "Thank you" page (2002/v1/Thankyou.htm).
        'eula/confirmation.asp'      => 'index.php?area=betatest_thankyou',
        'eula/thankyou.htm'          => 'index.php?area=betatest_thankyou',
        'thankyou.htm'               => 'index.php?area=betatest_thankyou',
        'games_available/dod.htm'    => 'index.php?area=dod',
        'bug_report'                 => 'bugreport.php',
        'bug_report/'                => 'bugreport.php',
        'bug_report/index.html'      => 'bugreport.php',

        // --- 2002_v2 / 2003_v1: the Steam support site -----------------------
        'support'                    => 'index.php?area=support',
        'support/'                   => 'index.php?area=support',
        'support/index.html'         => 'index.php?area=support',
        'support/supportindex.html'  => 'index.php?area=support',
        'support/html/top5_bugs.html'            => 'index.php?area=support_top5_bugs',
        'support/bugfixes.html'                  => 'index.php?area=support_top5_bugs',
        'support/html/what_is_steam.html'        => 'index.php?area=support_what_is_steam',
        'support/whatissteam.html'               => 'index.php?area=support_what_is_steam',
        'support/html/cannot_connect.html'       => 'index.php?area=support_cannot_connect',
        'support/cannotconnect.html'             => 'index.php?area=support_cannot_connect',
        'support/html/cache.html'                => 'index.php?area=support_cache',
        'support/html/cache_.html'               => 'index.php?area=support_cache',
        'support/html/download.html'             => 'index.php?area=support_download',
        'support/html/firewall.html'             => 'index.php?area=support_firewall',
        'support/html/install.html'              => 'index.php?area=support_install',
        'support/html/uninstall.html'            => 'index.php?area=support_uninstall',
        'support/html/using_steam.html'          => 'index.php?area=support_using_steam',
        'support/html/your_account.html'         => 'index.php?area=support_your_account',
        'support/html/system_req.html'           => 'index.php?area=support_system_req',
        'support/html/steam_and_your-computer.html' => 'index.php?area=support_steam_and_your_computer',
        'support/html/steam_and_your_computer.html' => 'index.php?area=support_steam_and_your_computer',
        'support/html/betasignuptester.html'     => 'index.php?area=getsteamnow',
        'support/html/beta_tester.html'          => 'index.php?area=getsteamnow',
        'support/html/bug_report.html'           => 'bugreport.php',
        'support/html/privacy_policy.html'       => 'index.php?area=policy',
        'privacy_policy.html'        => 'index.php?area=policy',
        // The site's news feed (news.php and the 2005+ headers link rss.xml).
        'rss.xml'                    => 'news_rss.php',
        'html/legal_docs.html'       => 'index.php?area=legal',

        // --- 2003-2005: single-file addresses of the main site --------------
        'index.htm'                  => 'index.php',
        'index.html'                 => 'index.php',
        'index'                      => 'index.php',
        'default.htm'                => 'index.php',
        'faq.htm'                    => 'index.php?area=faq',
        'faq.html'                   => 'index.php?area=faq',
        'news.htm'                   => 'index.php?area=news',
        'news.html'                  => 'index.php?area=news',
        'support.htm'                => 'index.php?area=support',
        'support.html'               => 'index.php?area=support',
        'support/html/news.html'     => 'index.php?area=news',
        'getsteamnow.htm'            => 'index.php?area=getsteamnow',
        'getsteamnow.html'           => 'index.php?area=getsteamnow',
        'steamid_instructions.htm'   => 'index.php?area=steamid_instructions',
        'filtered_servers.htm'       => 'index.php?area=filtered_servers',
        'filtered_servers.html'      => 'index.php?area=filtered_servers',
        'status.html'                => 'index.php?area=status',
        'status'                     => 'index.php?area=status',
        'status/'                    => 'index.php?area=status',
        'status/status'              => 'index.php?area=status',
        'status/index.html'          => 'index.php?area=status',
        'status/content_servers.html' => 'index.php?area=content_servers',
        'status/filtered_servers.htm' => 'index.php?area=filtered_servers',
        'status/filtered_servers.html' => 'index.php?area=filtered_servers',
        'status/game_stats.html'     => 'index.php?area=game_stats',
        'status/survey'              => 'index.php?area=survey',
        'v/index/status'             => 'index.php?area=status',
    ];
}

/** Fold a request path into the form used by cms_legacy_path_map(). */
function cms_legacy_path_key(string $path): string
{
    $path = strtolower(rawurldecode($path));
    $path = ltrim(str_replace('\\', '/', $path), '/');
    return preg_replace('/[ _]+/', '_', $path);
}

/**
 * The CMS target for a request path (relative to the CMS root), or null.
 * Returns ['script' => 'index.php', 'query' => [...]].
 */
function cms_legacy_path_target(string $relPath): ?array
{
    $map = cms_legacy_path_map();
    $key = cms_legacy_path_key($relPath);
    if (!isset($map[$key])) {
        return null;
    }
    [$script, $qs] = array_pad(explode('?', $map[$key], 2), 2, '');
    parse_str($qs, $query);
    return ['script' => $script, 'query' => $query];
}
