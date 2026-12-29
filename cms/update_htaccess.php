<?php

require_once __DIR__ . '/db.php';

/**
 * Update the root .htaccess file with storefront and custom redirects.
 */
function cms_update_htaccess(): void
{
    $theme = '2004';
    if (file_exists(__DIR__ . '/config.php')) {
        $theme = cms_get_setting('theme', '2004');
    }
    $root = dirname(__DIR__);
    $file = $root . '/.htaccess';

    $redirects = [];
    try {
        $db = cms_get_db();
        $redirects = $db->query('SELECT slug,target FROM redirects')->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') {
            throw $e;
        }
    }

    $lines = [
        // Names that begin with a dot (.git/, .idea/, .claude/, ...; git~1 is Windows'
        // short name) are nobody's business; only .well-known/, for certificates, is
        // open. mod_alias, so that it also counts in folders whose own rule file has a
        // RewriteEngine.
        'RedirectMatch 404 "(?i)[/\x5c](\.(?!\.?([/\x5c]|$)|well-known(/|$))|git~[0-9])"',
        'ErrorDocument 404 /error.php',
        'RewriteEngine On',
        // Work out the URL path this directory is served from (e.g. "/" or
        // "/2004_cms/") so relative redirect targets can be made absolute.
        // Without this, Apache prefixes per-directory redirect targets with
        // the filesystem path (http://host/F:/.../Marketing.php).
        'RewriteCond %{REQUEST_URI}::$1 ^(.*?/)(.*)::\2$',
        'RewriteRule ^(.*)$ - [E=CMS_BASE:%1]',
        // Pre-2007 themes link the stats page as status/status.html; serve it
        // in place (internal rewrite, no redirect) so the address bar keeps
        // the historic path.
        'RewriteRule ^status/status\.html$ index.php?area=status [L,QSA]',
        // 3rd-party mod players page, linked from the status page.
        'RewriteRule ^status/3rdparty_status\.html$ index.php?area=thirdparty_Status [NC,L,QSA]',
        // Historic addresses of the other stats pages, served in place the
        // same way. cms_stats_page_url() decides which spelling each era
        // links to; every spelling works in every era.
        'RewriteRule ^stats/?$ index.php?area=stats [L,QSA]',
        'RewriteRule ^stats/content/?$ index.php?area=content_stats [L,QSA]',
        'RewriteRule ^stats/csmarket/?(index\.(php|html))?$ index.php?area=csmarket [L,QSA]',
        'RewriteRule ^stats/csmarket/algorithm\.html$ index.php?area=csmarket_algorithm [L,QSA]',
        'RewriteRule ^status/survey\.html$ index.php?area=survey [L,QSA]',
        // 2008+ Steam Hardware Survey (hwsurvey.php)
        'RewriteRule ^hwsurvey/?$ index.php?area=hwsurvey [L,QSA]',
        'RewriteRule ^hwsurvey/(videocard|directx|processormfg|cpus)/?$ index.php?area=hwsurvey&page=$1 [L,QSA]',
        'RewriteRule ^status/ep1/?(index\.(php|html))?$ index.php?area=ep1_stats [L,QSA]',
        'RewriteRule ^stats/ep1/?(index\.(php|html))?$ index.php?area=ep1_stats [L,QSA]',
        'RewriteRule ^status/ep2/?(ep2_stats\.php)?$ index.php?area=ep2_stats [L,QSA]',
        'RewriteRule ^status/ep2/achievements\.php$ index.php?area=ep2_achievements [L,QSA]',
        'RewriteRule ^status/tf2/?(tf2_stats\.php)?$ index.php?area=tf2_stats [L,QSA]',
        'RewriteRule ^status/tf2/achievements\.php$ index.php?area=tf2_achievements [L,QSA]',
        // Client and pages spell these folders in any letter case; on Linux
        // only the real spelling exists.
        'RewriteCond %{REQUEST_URI} !/Steam/(Marketing|Messages)(/|$)',
        'RewriteRule ^steam/marketing(/.*)?$ Steam/Marketing$1 [NC,L,QSA]',
        'RewriteCond %{REQUEST_URI} !/Steam/(Marketing|Messages)(/|$)',
        'RewriteRule ^steam/messages(/.*)?$ Steam/Messages$1 [NC,L,QSA]',
        // Steam client marketing messages (preload popups etc.). The client
        // asks for marketing/<type>/, marketing/<type>/message.php?l=<lang>
        // or marketing/<type>/<lang>.html; serve them all in place from
        // Marketing.php, which falls back to english for missing translations.
        // <type> may hold dots (April1.2005); letter case and the closing slash
        // don't matter.
        'RewriteRule ^marketing/([A-Za-z0-9_.]+)(?:/(?:message\.php)?)?$ Marketing.php?t=$1 [NC,L,QSA]',
        'RewriteRule ^marketing/([A-Za-z0-9_.]+)/([A-Za-z_]+)\.html?$ Marketing.php?t=$1&l=$2 [NC,L,QSA]',
        // Steam3 client marketing messages (2009+) are served by message/index.php
        // (routed by message/.htaccess); their assets are named
        // /marketing/<GID>/assets|images/... and kept in message/<GID>/.
        'RewriteRule ^marketing/([0-9]+)/((?:assets|images)/.+)$ message/$1/$2 [L]',
        // Historic forum addresses (/forums/, /forums/showthread.php?...):
        // forums_redirect.php sends them to forum/, which follows the theme.
        'RewriteRule ^forums(?:/(.*))?$ forums_redirect.php?__path=$1 [L,QSA]',
        // In-client Steam Troubleshooter (2004-2005), one page per language.
        'RewriteRule ^troubleshooter/live/([a-z]{2})/([A-Za-z0-9_-]+)\.php$ troubleshooter.php?lang=$1&page=$2 [L,QSA]',
        'RewriteRule ^troubleshooter/live(?:/([a-z]{2}))?/?(?:index\.php)?$ troubleshooter.php?lang=$1&page=s_main [L,QSA]',
        // Storefront folders (storefront.steampowered.com/v/, /v2/, ...,
        // 2005-2008). The storefront is served by index.php; an area in the
        // query string overrides the default (PHP keeps the last value).
        'RewriteRule ^v[2-4]?(?:/(?:index\.php)?)?$ index.php?area=store [L,QSA]',
        'RewriteRule ^v[2-4]?/([a-z_]+)\.html?$ index.php?area=$1 [L,QSA]',
        'RewriteRule ^(?:v[2-4]?/)?forums\.php$ forums_redirect.php [L,QSA]',
        'RewriteRule ^v[2-4]?/([A-Za-z0-9_]+\.php)$ storefront/$1 [L,QSA]',
        // storefront.steampowered.com root scripts (games.php, packs.php, ...)
        'RewriteCond %{DOCUMENT_ROOT}%{ENV:CMS_BASE}storefront/$1 -f',
        'RewriteRule ^(3rdparty|games|packs|image|images)\.php$ storefront/$1.php [L,QSA]',
        // Cart, sign-in, checkout and account pages of the 2009+ store.
        // The link in the "verify your email address" mail; works in every theme.
        'RewriteRule ^account/validateemail/?$ validateemail.php [L,QSA]',
        // Two more addresses from Valve's mails.
        'RewriteRule ^getsteam/?$ index.php?area=getsteamnow [L,QSA]',
        'RewriteRule ^steamtour/?$ redirect.php?mail=tour [L]',
        'RewriteRule ^(cart|login(?:/getrsakey|/dologin)?|logout|join(?:/[a-z]+)?|checkout(?:/[a-z]+)?|account(?:/[a-z]+)?|steamaccount(?:/[a-z]+)?|public/captcha\.php)/?$ storefront/steam_store.php?path=$1 [L,QSA]',
        'RewriteRule ^search\.php$ index.php?area=search [L,QSA]',

        // Pages that had a script of their own and are custom pages now.
        'RewriteRule ^getHalf-Life2\.php$ index.php?area=getHalf-Life2 [NC,L,QSA]',
        'RewriteRule ^cybercafes\.php$ index.php?area=cybercafes [L,QSA]',
        // Product information by AppID. httpd.conf has this rule too, but the
        // rules in this file replace it.
        'RewriteRule ^apps/AppID_([0-9]+)/?$ apps.php?id=$1 [NC,L,QSA]',
        // store.steampowered.com paths (2008+)
        'RewriteRule ^app/([0-9]+)(?:/.*)?$ index.php?area=game&AppId=$1 [L,QSA]',
        'RewriteRule ^sub/([0-9]+)(?:/.*)?$ index.php?area=package&SubId=$1 [L,QSA]',
        'RewriteRule ^news/([0-9]+)(?:/.*)?$ index.php?area=news&id=$1 [L,QSA]',
        'RewriteRule ^news(?:/(?:&.*)?)?$ index.php?area=news [L,QSA]',
        // /video/<appid>/<movie id>: the app's page, which plays its movies
        // (trailer apps render as video pages).
        'RewriteRule ^video/([0-9]+)(?:/.*)?$ index.php?area=game&AppId=$1 [L,QSA]',
        // Game manuals (/Manuals/<appid>/...): the manuals were not archived;
        // the game page carries the manual link.
        'RewriteRule ^Manuals/([0-9]+)(?:/.*)?$ index.php?area=game&AppId=$1 [NC,L,QSA]',
        'RewriteRule ^publisher/([^/]+)/?$ index.php?area=search&publisher=$1 [L,QSA]',
        'RewriteRule ^(search|browse|media)/?$ index.php?area=$1 [L,QSA]',
        'RewriteRule ^(freestuff|demos)/?$ index.php?area=free [L,QSA]',
        'RewriteRule ^subscriber_agreement(?:/([a-z]+))?/?$ index.php?area=subscriber_agreement&lang=$1 [L,QSA]',
        // download/ holds the installer files; the folder itself is the
        // "Get Steam Now" page, as store.steampowered.com/download/ was.
        'RewriteRule ^download/?$ index.php?area=getsteamnow [L,QSA]',
        // store.steampowered.com screenshot popups and banner click-throughs
        'RewriteRule ^screenshot/app/([0-9]+)/?$ storefront/images.php?appid=$1 [L,QSA]',
        'RewriteRule ^screenshot/view/([0-9]+)/?$ screenshots.php?id=$1 [L,QSA]',
        'RewriteRule ^redirect/?$ redirect.php [L,QSA]',
        // Valve back catalog popup opened from the 2004-2007 store pages
        // (custom page 'backcatalog', themes/_shared/layouts/popup_backcatalog.twig).
        'RewriteRule ^backcatalog/?$ index.php?area=backcatalog [L,QSA]',
        // "New On Steam" RSS feed (steampowered.com/new.xml), generated from
        // the games released by STMServer's blob date.
        'RewriteRule ^new\.xml$ new.xml.php [L,QSA]',
        // Addresses the Steam3 servers handed to clients and PayPal (their
        // config_public @...URL settings, 2008-2011 builds):
        // PayPal return pages - paypal.steampowered.com/success.html (2007-2008),
        // store.steampowered.com/paypal/success/ (2009-2012), and
        // /paypal/success/<transid>/ (2013+); same for cancel.
        // Emulated PayPal Express Checkout: the neutered client opens
        // <host>/paypal/webscr?cmd=_express-checkout&token=EC-... (or
        // /webscr when the host name is too long) instead of www.paypal.com.
        'RewriteRule ^(?:paypal/)?webscr$ paypal_webscr.php [L,QSA]',
        'RewriteRule ^(success|cancel)\.html$ paypal.php?status=$1 [L,QSA]',
        'RewriteRule ^paypal/(success|cancel)(?:\.html)?(?:/([0-9]+))?/?$ paypal.php?status=$1&transid=$2 [L,QSA]',
        // Store news items from external feeds (@sStoreNewsRedirectURL):
        // news/externalpost/<feed>/<gid>. The CMS has no external feeds, so
        // the news page stands in.
        'RewriteRule ^news/externalpost(?:/.*)?$ index.php?area=news [L,QSA]',
    ];
    if ($redirects) {
        foreach ($redirects as $r) {
            $hasTrailingSlash = substr($r['slug'], -1) === '/';
            $slug = trim($r['slug'], '/');
            if ($slug === '') {
                continue;
            }
            $target = $r['target'];
            if (!preg_match('#^(/|[a-z][a-z0-9+.-]*://)#i', $target)) {
                $target = '%{ENV:CMS_BASE}' . $target;
            }
            $pattern = '^' . preg_quote($slug, '#');
            if ($hasTrailingSlash) {
                $pattern .= '/?';
            }
            $pattern .= '$';
            $lines[] = 'RewriteRule ' . $pattern . ' ' . $target . ' [L,R=302,QSA]';
        }
    }

    // Anything that still doesn't exist goes to error.php (served in place,
    // returns 404). ErrorDocument above only works when the CMS is mounted at
    // the web root; this also covers installs in a subfolder like /2004_cms/.
    // Period pages reference shared artwork as img/<file>; the CMS keeps it
    // in images/ (CLAUDE.md, "Normalize img/images paths").
    $lines[] = 'RewriteCond %{REQUEST_FILENAME} !-f';
    $lines[] = 'RewriteRule ^img/(?:.+/)?([^/]+)$ images/$1 [L]';
    $lines[] = 'RewriteCond %{REQUEST_FILENAME} !-f';
    $lines[] = 'RewriteCond %{REQUEST_FILENAME} !-d';
    $lines[] = 'RewriteRule ^ error.php [L]';

    file_put_contents($file, implode("\n", $lines) . "\n");
}

if (PHP_SAPI === 'cli') {
    cms_update_htaccess();
    echo ".htaccess updated\n";
}
