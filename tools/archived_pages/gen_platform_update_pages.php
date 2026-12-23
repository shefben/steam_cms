<?php
/**
 * Builds sql/install_platform_update_pages.php from the archived 2003-2005
 * update news pages (platform/update_history/<Game Name>.html).
 *
 * The old Steam client opened those pages by file name, so the installer keeps
 * a file name -> appid map (platform_update_pages) that
 * platform/update_history/index.php uses to serve the same URLs from the
 * database. Posts that are only in the archived pages (not in the
 * sql/steam_platform_updates_appid_*.sql dumps) are added to
 * platform_update_history.
 *
 * Run once against a database that already has the dumps imported:
 *   php tools/archived_pages/gen_platform_update_pages.php <dir with the .html files>
 */
require __DIR__ . '/../../cms/db.php';

$dir = rtrim($argv[1] ?? (__DIR__ . '/../../platform/update_history'), '/\\');
$db = cms_get_db();

// file name (without .html) => appid. Real Steam appids from the games table;
// the ones marked "local" never had their own appid in the archive.
const PAGES = [
    'Bookworm Adventures Deluxe' => 3470,
    'Bullet Candy' => 6600,
    'Call of Duty 2 Multiplayer' => 2630,
    'Call of Duty 2 Singleplayer' => 2630,
    'Call of Duty Multiplayer' => 2620,
    'CivCity Rome' => 3980,
    'Civilization IV Warlords' => 3990,
    'Civilization IV' => 3900,
    'Codename Gordon' => 92,
    'Company of Heroes' => 4560,
    'Condition Zero Deleted Scenes' => 100,
    'Condition Zero' => 80,
    'Counter-Strike Source Beta' => 240,   // the DB keeps the beta posts under 240
    'Counter-Strike Source' => 240,
    'Counter-Strike' => 10,
    'Dangerous Waters' => 1600,
    'Dark Messiah Might and Magic Multi-Player' => 2130,
    'Dark Messiah Might and Magic Single Player' => 2100,
    'Dark Messiah Multiplayer Open Beta' => 2130,
    'Dark Messiah Singleplayer Demo' => 2120,
    'Darwinia Demo' => 1502,
    'Darwinia' => 1500,
    'Day of Defeat Source' => 300,
    'Day of Defeat' => 30,
    'Deathmatch Classic' => 40,
    'Dedicated Server' => 90,
    'Defcon' => 1520,
    'Dreamfall The Longest Journey' => 6300,
    'Dynomite Deluxe Demo' => 3382,
    'Earth 2160' => 1900,
    'Eets' => 6100,
    'FlatOut2' => 2990,
    'Full Pipe' => 4600,
    'GTI Racing' => 3000,
    'GUN' => 2610,
    "Garry's Mod" => 4000,
    'Ghost Master' => 6200,
    'Gumboy Crazy Adventures' => 2520,
    'Half-Life 2 Deathmatch' => 320,
    'Half-Life 2 Episode One' => 380,
    'Half-Life 2 Lost Coast' => 340,
    'Half-Life 2 Movies' => 900001,        // local
    'Half-Life 2' => 220,
    'Half-Life Blue Shift' => 130,
    'Half-Life Deathmatch Source' => 360,
    'Half-Life Source' => 280,
    'Half-Life' => 70,
    'Heroes of Annihilated Empires' => 4800,
    'Jagged Alliance 2 Unfinished Business' => 12380,
    'Jagged Alliance 2' => 1620,
    'Linux Dedicated Server' => 900002,    // local (same appid as Dedicated Server, separate history)
    'Loki' => 7260,
    'Lost Planet Extreme Condition' => 6510,
    'Medieval II_ Total War' => 4700,
    'Opposing Force' => 50,
    'Poker Superstars II' => 4100,
    'Psychonauts' => 3830,
    'Race - The WTCC Game' => 4230,
    'Rag Doll Kung Fu' => 1002,
    'Red Orchestra' => 1200,
    'RedOrchestra SDK Beta' => 900003,     // local
    'Ricochet' => 60,
    'RoBoBlitz' => 4300,
    'Shattered Union' => 3960,
    'SiN 1 Multiplayer' => 1309,
    'SiN 1' => 1313,
    'SiN Episodes Emergence' => 1300,
    "Sid Meier's Civilization III Complete" => 3910,
    "Sid Meier's Civilization IV" => 3900,
    "Sid Meier's Pirates!" => 3920,
    'Source Dedicated Server' => 205,
    'Source SDK' => 211,
    'Space Empires V' => 1690,
    'Team Fortress 2' => 440,
    'Team Fortress Classic' => 20,
    'The Longest Journey' => 6310,
    'The Ship Dedicated Server' => 2403,
    'The Ship Single Player' => 2420,
    'The Ship' => 2400,
    'ThreadSpace Hyperbol Demo' => 2730,
    'Uplink' => 1510,
    'Vegas - Make It Big' => 6210,
    'Xpand Rally' => 3010,
    'Zen of Sudoku' => 4900,
    'Zuma Deluxe' => 3330,
    'threadspace hypebol' => 2720,
];

function txt(string $s): string
{
    $s = html_entity_decode(strip_tags(str_replace('<', ' <', $s)), ENT_QUOTES, 'UTF-8');
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $s)));
}

// Order of the 2005 index.html list.
$index = file_get_contents("$dir/index.html");
preg_match_all('#<a href="([^"]+)\.html">#', $index, $m);
$listPos = array_flip($m[1]);

$existing = [];
foreach ($db->query('SELECT appid, date, content FROM platform_update_history') as $r) {
    $existing[$r['appid']][$r['date']][] = substr(txt($r['content']), 0, 400);
}

$pages = [];
$posts = [];
foreach (PAGES as $file => $appid) {
    $path = "$dir/$file.html";
    if (!is_file($path)) { fwrite(STDERR, "missing $path\n"); exit(1); }
    $html = iconv('Windows-1252', 'UTF-8', file_get_contents($path));
    preg_match('#<title>(.*?) Update History</title>#s', $html, $t);
    $image = preg_match('#<img src="\.\./\.\./images/([a-z0-9_-]+\.gif)"><br>#i', $html, $im) ? $im[1] : null;
    $pages[] = [$file, $appid, trim($t[1]), $image, isset($listPos[$file]) ? $listPos[$file] + 1 : null];

    preg_match_all("#showBranch\('([^']+)'\)[^>]*>[^<]*</span>[^<]*<br>\s*<div id=\"[^\"]+\"[^>]*>(.*?)</div>\s*(?=<span class=\"linky\"|</body>|$)#s", $html, $pm, PREG_SET_ORDER);
    foreach ($pm as $p) {
        $date = date('Y-m-d', strtotime($p[1]));
        $body = trim($p[2]);
        $t400 = substr(txt($body), 0, 400);
        $have = false;
        foreach ($existing[$appid][$date] ?? [] as $c) {
            similar_text($t400, $c, $pct);
            if ($pct > 60) { $have = true; break; }
        }
        if ($have) { continue; }
        $content = '<div class="details" id="' . date('F j, Y', strtotime($date)) . "\" style=\"display: block;\">\n" . $body . "\n</div>";
        $existing[$appid][$date][] = $t400;   // the beta and release pages repeat posts
        $posts[] = [$appid, $date, $content];
    }
}

$out = "<?php\n"
    . "// Generated by tools/archived_pages/gen_platform_update_pages.php - do not edit by hand.\n"
    . "// Old Steam clients open update news as platform/update_history/<Game Name>.html;\n"
    . "// platform_update_pages maps those names to appids (see platform/update_history/index.php).\n"
    . "if (!isset(\$pdo)) { require_once __DIR__ . '/../cms/db.php'; \$pdo = cms_get_db(); }\n\n"
    . "\$pdo->exec('CREATE TABLE IF NOT EXISTS platform_update_pages (\n"
    . "    filename VARCHAR(128) NOT NULL PRIMARY KEY,\n"
    . "    appid INT NOT NULL,\n"
    . "    title VARCHAR(128) NOT NULL,\n"
    . "    header_image VARCHAR(64) NULL,\n"
    . "    list_position SMALLINT NULL,\n"
    . "    in_folder TINYINT(1) NOT NULL DEFAULT 0,\n"
    . "    INDEX idx_appid (appid)\n"
    . ") DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');\n\n"
    . "\$__pages = " . var_export($pages, true) . ";\n"
    . "\$__st = \$pdo->prepare('INSERT INTO platform_update_pages (filename, appid, title, header_image, list_position) VALUES (?,?,?,?,?)\n"
    . "    ON DUPLICATE KEY UPDATE appid=VALUES(appid), title=VALUES(title), header_image=VALUES(header_image), list_position=VALUES(list_position)');\n"
    . "foreach (\$__pages as \$__p) { \$__st->execute(\$__p); }\n"
    . "// Pages the old site kept as a folder (<name>/index.html); links use that form.\n"
    . "\$pdo->exec('ALTER TABLE platform_update_pages ADD COLUMN IF NOT EXISTS in_folder TINYINT(1) NOT NULL DEFAULT 0');\n"
    . "\$pdo->exec(\"UPDATE platform_update_pages SET in_folder = (filename = 'Linux Dedicated Server')\");\n\n"
    . "// Posts that only survived in the archived pages.\n"
    . "\$__posts = " . var_export($posts, true) . ";\n"
    . "\$__st = \$pdo->prepare('INSERT INTO platform_update_history (appid, date, title, content)\n"
    . "    SELECT ?, ?, NULL, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM platform_update_history WHERE appid=? AND date=? AND content=?)');\n"
    . "foreach (\$__posts as [\$__a, \$__d, \$__c]) { \$__st->execute([\$__a, \$__d, \$__c, \$__a, \$__d, \$__c]); }\n"
    . "unset(\$__pages, \$__posts, \$__st, \$__p, \$__a, \$__d, \$__c);\n";

file_put_contents(__DIR__ . '/../../sql/install_platform_update_pages.php', $out);
echo count($pages), " pages, ", count($posts), " posts to import\n";
foreach ($posts as [$a, $d]) { echo "  $a $d\n"; }
