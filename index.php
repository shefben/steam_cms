<?php
/**
 * PERFORMANCE OPTIMIZATION: Use centralized bootstrap
 * Previously had scattered require_once calls causing 50-100ms overhead
 */
$configFile = __DIR__ . DIRECTORY_SEPARATOR . 'cms' . DIRECTORY_SEPARATOR . 'config.php';
if (!is_file($configFile)) {
    header('Location: ./install.php');
    exit;
}

// PERFORMANCE OPTIMIZATION: Full Page Cache for anonymous users
require_once __DIR__ . '/public_cache_bootstrap.php';

// Single bootstrap call replaces multiple scattered requires
require_once __DIR__ . '/cms/bootstrap.php';

// The period storefront spelled its id parameters in any case (appid=, AppID=,
// subid=); the CMS reads AppId / SubId.
foreach (['appid' => 'AppId', 'subid' => 'SubId'] as $lc => $canonical) {
    if (!isset($_GET[$canonical])) {
        foreach ($_GET as $k => $v) {
            if (strtolower((string)$k) === $lc) {
                $_GET[$canonical] = $v;
                break;
            }
        }
    }
}

// Guest pass / gift pop-ups the client opens as v/?gpdata=gift,<action>,<subid>
// (v/ and v/index.php are rewritten to index.php?area=store).
if (isset($_GET['gpdata'])) {
    require __DIR__ . '/guestpass.php';
    exit;
}

// Valve's forms post to index.php with the page name in a hidden "area" field.
// Without this the submission was dropped and the home page shown instead.
if (!isset($_GET['area']) && isset($_POST['area']) && is_string($_POST['area'])) {
    $_GET['area'] = $_POST['area'];
}

if (isset($_GET['area'])) {
    // The Valve Cyber Cafe site was its own host (cafe.steampowered.com) and
    // addressed its pages as index.php?area=cafe/<page>. It is kept here as a
    // self-contained application under cafe/, so hand the whole area=cafe/...
    // family over to it. Its templates reference their assets relatively
    // ("includes/css/...", "img/..."), which only resolve from inside cafe/,
    // so this redirects rather than including: the browser then asks for
    // cafe/index.php and every relative path in the page lines up.
    if (preg_match('~^cafe/([A-Za-z0-9_]+)$~', (string)$_GET['area'], $m)) {
        $qs = $_GET;
        unset($qs['area']);
        // area is appended unencoded so the address bar keeps the historic
        // "?area=cafe/cafeHome" spelling instead of "?area=cafe%2FcafeHome".
        $url = cms_root_path() . '/cafe/index.php?area=cafe/' . $m[1];
        if ($qs) {
            $url .= '&' . http_build_query($qs);
        }
        header('Location: ' . $url, true, 302);
        exit;
    }
    // Hyphens are kept: getHalf-Life2 is a real page. Lower-cased because the
    // period site linked areas in any case (area=FAQ, area=getHalf-Life2) and
    // the scripts and layouts below are found by file name, which is
    // case-sensitive on Linux (custom page slugs match in any case).
    $area = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_GET['area']));
    // 2007+ sites linked the network stats page as area=stats; it is the same
    // page as area=status (and status/status.html, rewritten in .htaccess).
    if ($area === 'stats') {
        $area = 'status';
    }
    // Footers of 2003-2005 link the privacy policy as area=privacy; the page
    // is the custom page "policy".
    if ($area === 'privacy') {
        $area = 'policy';
    }
    // Storefront areas of 2006-2011 that are other names for pages the CMS
    // already has (docs/page_audit). Parameters are carried over to the
    // names the target page reads.
    switch (strtolower($area)) {
        case 'app':                        // area=app&AppId=N (2008+)
            $area = 'game';
            break;
        case 'sub':                        // area=sub&SubId=N (2008+)
            $area = 'package';
            break;
        case 'agegate':                    // age check in front of a game/package page
        case 'agecheck':
        case 'gotsteam':                   // "Got Steam?" landing: area=gotsteam&id=<appid>
            if ($area === 'gotsteam' && !isset($_GET['AppId']) && isset($_GET['id'])) {
                $_GET['AppId'] = $_GET['id'];
            }
            $area = isset($_GET['SubId']) && !isset($_GET['AppId']) ? 'package' : 'game';
            break;
        case 'manual':                     // area=manual&appid=N: the game page lists the manual link
            if (!isset($_GET['AppId']) && isset($_GET['productid'])) {
                $_GET['AppId'] = $_GET['productid'];
            }
            $area = 'game';
            break;
        case 'pub':                        // area=pub&pubid=<publisher>
            $_GET['publisher'] = $_GET['pubid'] ?? $_GET['PubId'] ?? '';
            $area = 'search';
            break;
        case 'find':
            $area = 'search';
            break;
        case 'genre':                      // area=genre&genre=N
            $area = 'all';
            break;
        case 'freestuff':
            $area = 'free';
            break;
        case 'movies':
            $area = 'media';
            break;
        case 'main':
            $area = 'store';
            break;
        case 'getsteam':
            $area = 'getsteamnow';
            break;
        // Mangled links that were archived often enough to matter
        // ("for" / "dodF" / "gets" glued onto the area name).
        case 'forunews':
        case 'dodfnews':
        case 'getsnews':
            $area = 'news';
            break;
        case 'forusubscriber_agreement':
            $area = 'subscriber_agreement';
            break;
        case 'posts':                      // news posts: area=posts&id=N
            $area = 'news';
            break;
        case 'archives':                   // area=archives&date=<month>
            require __DIR__ . '/news_archive.php';
            exit;
        case 'cybercafes':
            // 2003_v2-2005_v2 have a cyber cafe page of their own (custom
            // page); every other theme goes to the cafe site.
            if (!cms_get_custom_page('cybercafes', cms_get_current_theme())) {
                header('Location: ' . cms_root_path() . '/cafe/index.php?area=cafe/cafeHome', true, 302);
                exit;
            }
            break;
        case 'cart':
        case 'login':
        case 'join':
        case 'account':
        case 'checkout':
            // the 2009+ store sells through the website
            if ((cms_theme_era_rank(cms_get_current_theme()) ?? 0) >= 20090) {
                require __DIR__ . '/storefront/steam_store.php';
                exit;
            }
            break;
        case 'forums':
            // 2003-2006 have a "Forums" page of their own (custom page);
            // later themes linked straight to the board.
            if (!cms_get_custom_page('forums', cms_get_current_theme())) {
                require __DIR__ . '/forums_redirect.php';
                exit;
            }
            break;
    }
    // Translated agreements: area=subscriber_agreement_<language>
    if (preg_match('/^subscriber_agreement_([a-z]+)$/i', $area, $sam)) {
        $_GET['lang'] = strtolower($sam[1]);
        $area = 'subscriber_agreement';
    }
    // Tournament license pages: custom pages with live calendars / signup form.
    if (in_array(strtolower($area), ['tourney_limited', 'tourney_calendar', 'tourney_limited_signup'], true)) {
        require __DIR__ . '/' . strtolower($area) . '.php';
        exit;
    }
    // Per-product news lists: area=productnews_CSS, productnews_CS, ...
    if (stripos($area, 'productnews_') === 0) {
        require __DIR__ . '/productnews.php';
        exit;
    }
    // 3rd-party mod players page (status/3rdparty_status.html). Only the
    // 2002 - 2006_v2 sites had it; later themes get the not-found page.
    if (strtolower($area) === 'thirdparty_status') {
        $rank = cms_theme_era_rank((string)cms_get_setting('theme', '2004'));
        if ($rank !== null && $rank <= 20062) {
            require __DIR__ . '/thirdparty_status.php';
            exit;
        }
        $area = 'notfound';
    }
    // 2008+ Steam Hardware Survey (hwsurvey/ and its detail pages).
    if ($area === 'hwsurvey') {
        require __DIR__ . '/hwsurvey.php';
        exit;
    }
    // Stats-section pages (content server stats, hardware survey, CS:S weapons
    // market, Episode One/Two and TF2 gameplay stats). One dispatcher picks the
    // era-correct page; see stats_pages.php.
    if (in_array($area, ['content_stats', 'survey', 'csmarket', 'csmarket_algorithm',
            'ep1_stats', 'ep2_stats', 'ep2_achievements', 'tf2_stats', 'tf2_achievements'], true)) {
        $stats_page = $area;
        require __DIR__ . '/stats_pages.php';
        exit;
    }
} else {
    // Render the home page when no specific area is requested
    require 'home.php';
    exit;
}

$storeDir = __DIR__ . '/storefront/';
cms_require_template_engine(); // Lazy-load template engine only when needed

if(in_array($area,['store','browse','search','game','package','all','media','free'])){
    $file=['store'=>'index','browse'=>'browse','search'=>'search','game'=>'game','package'=>'package','all'=>'all','media'=>'media','free'=>'free'][$area];
    include $storeDir.$file.'.php';
    exit;
}

// if a specific FAQ entry was requested, render it from the database
// A single-number id (area=faq&id=1050915492) or a section keyword
// (area=faq&section=basics) selects one FAQ category; faq.php filters to it.
if ($area === 'faq' && (isset($_GET['section']) || (isset($_GET['id']) && ctype_digit((string)$_GET['id'])))) {
    include __DIR__ . '/faq.php';
    exit;
}
if($area === 'faq' && isset($_GET['id'])){
    $parts = array_map('intval', explode(',', preg_replace('/[^0-9,]/','',$_GET['id'])));
    if(count($parts) === 4){
        list($cat1,$cat2,$faq1,$faq2) = $parts;
        $stmt = cms_get_db()->prepare('SELECT title,body FROM faq_content WHERE catid1=? AND catid2=? AND faqid1=? AND faqid2=?');
        $stmt->execute([$cat1,$cat2,$faq1,$faq2]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if($row){
            $page_title = 'FAQ';
            // FAQ bodies keep the period site's root-absolute links
            // (/?area=..., /status/status.html); finalize anchors them.
            // Rendered in the theme's default layout so the answer is a whole
            // themed document (it used to be a head-less fragment).
            $body = '<div class="content" id="container">'
                . '<h1>FREQUENTLY ASKED QUESTIONS</h1><div class="narrower">'
                . '<h3>'.htmlspecialchars($row['title']).'</h3>'
                . $row['body'];
            if(isset($_GET['return'])){
                $sec = preg_replace('/[^a-zA-Z0-9_]/','',$_GET['return']);
                $body .= '<ul><li><a href="index.php?area=faq&section='.$sec.'">Return to '.htmlspecialchars(ucfirst($sec)).' FAQ</a></li></ul>';
            }
            $body .= '</div></div>';
            if (strpos($body, 'endverbatim') === false) {
                $body = '{% verbatim %}' . $body . '{% endverbatim %}';
            }
            cms_render_template(cms_theme_layout('default.twig', cms_get_current_theme()), [
                'page_title' => $page_title,
                'content'    => $body,
            ]);
            exit;
        }
    }
    // Entry not in faq_content (several 2005 cafe answers were never
    // archived): show its category's question list instead of a 404.
    if (count($parts) >= 1 && $parts[0] > 0) {
        $_GET['id'] = (string)$parts[0];
        include __DIR__ . '/faq.php';
        exit;
    }
    $area = 'notfound';
}

// The cafe change form is a custom page, so its submissions are handled first.
if ($area === 'cybercafe_changeform' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    include __DIR__ . '/cafe_changeform_submit.php';
    exit;
}

$theme = cms_get_current_theme(); // Use safer function that ensures non-empty theme
$page = cms_get_custom_page($area,$theme);
// The area before the parameter-specific renames below (app_<id>,
// faq_section_<name>, dormant_account_<name>, ...): when no page exists for
// the renamed form, the area's own script handles the parameter itself.
$baseArea = $area;
if($page){
    $page_title = $page['title'];
    $content = $page['content'];
    $tpl = cms_theme_layout($page['template'], $theme);
    $vars = ['page_title'=>$page_title,'content'=>$content];
    // 2007_v1/2007_v2 keep their 2006-style content CSS (styles_content.css)
    // only under storefront/; render theme layouts with that asset scope so
    // the stylesheet resolves (same rule as error.php).
    if (strpos(str_replace('\\', '/', $tpl), '/themes/' . $theme . '/') !== false
        && !is_file(__DIR__ . "/themes/$theme/css/styles_content.css")
        && is_file(__DIR__ . "/themes/$theme/storefront/css/styles_content.css")) {
        $vars['theme_subdir'] = 'storefront';
    }
    cms_render_template($tpl, $vars);
    exit;
}
if (isset($_GET['tab'])) {
        $tab = preg_replace('/[^a-zA-Z0-9_]/','',$_GET['tab']);
        $area = 'tab_'.$tab;
} elseif (isset($_GET['AppId'])) {
        $id = preg_replace('/[^0-9]/','',$_GET['AppId']);
        $area = 'app_'.$id;
} elseif (isset($_GET['SubId'])) {
        $id = preg_replace('/[^0-9]/','',$_GET['SubId']);
        $area = 'sub_'.$id;
} elseif (isset($_GET['publisher'])) {
        $pub = preg_replace('/[^a-zA-Z0-9_]/','',$_GET['publisher']);
        $area = 'publisher_'.$pub;
}
elseif ($area == "all" && (isset($_GET['page'])) && (!isset($_GET['genre']))) {
        $p = preg_replace('/[^0-9]/','',$_GET['page']);
        $area = 'all_page'.$p;
} elseif ($area == "all" && (isset($_GET['genre'])) && (!isset($_GET['page']))) {
        $g = preg_replace('/[^a-zA-Z0-9_-]/','',$_GET['genre']);
        $area = 'all_genre'.$g;
} elseif ($area == "all" && (isset($_GET['page'])) && (isset($_GET['genre']))) {
        $p = preg_replace('/[^0-9]/','',$_GET['page']);
        $g = preg_replace('/[^a-zA-Z0-9_-]/','',$_GET['genre']);
        $area = 'all_genre'.$g.'_page'.$p;
} elseif ($area == "news" && (isset($_GET['id']))) {
        $id = preg_replace('/[^0-9]/','',$_GET['id']);
        $_GET['id'] = $id; // keep area as "news" so news.php handles the article
} elseif ($area == "faq" && (isset($_GET['id']))) {
        $id = preg_replace('/[^0-9,]/','',$_GET['id']);
        $_GET['id'] = $id;
        $area = 'faq_entry';
} elseif ($area == "archives" && (isset($_GET['date']))) {
        $d = preg_replace('/[^0-9-]/','',$_GET['date']);
        $area = 'archive_'.$d;
} elseif ($area == "search" && (isset($_GET['category'])) && (!isset($_GET['developer']))) {
        $c = preg_replace('/[^0-9]/','',$_GET['category']);
        $area = 'searchcategory_'.$c;
} elseif ($area == "search" && (isset($_GET['developer']))) {
        $dev = preg_replace('/[^a-zA-Z0-9_-]/','',$_GET['developer']);
        $area = 'searchdeveloper_'.$dev;
} elseif ($area == "screenshots" && (isset($_GET['id']))) {
        $id = preg_replace('/[^0-9]/','',$_GET['id']);
        $area = 'screenshots_'.$id;
} elseif ($area == "redirect" && (isset($_GET['media']))) {
        $m = preg_replace('/[^a-zA-Z0-9_.-]/','',$_GET['media']);
        $area = 'redirect_'.$m;
} elseif ($area == "redirect" && (isset($_GET['app']))) {
        $a = preg_replace('/[^a-zA-Z0-9_.-]/','',$_GET['app']);
        $area = 'redirect_'.$a;
} elseif ($area == "redirect" && (isset($_GET['preload']))) {
        $p = preg_replace('/[^a-zA-Z0-9_.-]/','',$_GET['preload']);
        $area = 'redirect_'.$p;
}

if ($area == "game")
	$area = 'main';
if ($area == "package")
	$area = 'main';
if ($area == "screenshots")
	$area = 'main';
if ($area == "free")
	$area = 'tab_demos';
if ($area == "all")
	$area = 'all_initial';
if (($area == "dormant") && (isset($_GET['account']))) {
        $acct = preg_replace('/[^a-zA-Z0-9_]/','',$_GET['account']);
        $area = 'dormant_account_'.$acct;
}
if (($area == "faq") && (isset($_GET['section']))) {
        $sec = preg_replace('/[^a-zA-Z0-9_]/','',$_GET['section']);
        $area = 'faq_section_'.$sec;
}

if (file_exists($area.".php")) {
        include $area.".php";
        exit;
}
if ($area !== $baseArea && $baseArea !== '' && file_exists($baseArea.".php")) {
        include $baseArea.".php";
        exit;
}
if ($area !== $baseArea && $baseArea !== '' && ($basePage = cms_get_custom_page($baseArea, $theme))) {
        cms_render_template(cms_theme_layout($basePage['template'], $theme),
            ['page_title' => $basePage['title'], 'content' => $basePage['content']]);
        exit;
}

// Unknown area: show the not-found page in place (as the period site did)
// rather than redirecting to error.php.
include __DIR__ . '/error.php';
exit;
?>
