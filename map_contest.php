<?php
/**
 * Half-Life 2: Deathmatch Map Making Contest entry form
 * (index.php?area=map_contest, Dec 2004 - Jan 2005).
 *
 * Three pages, as archived_steampowered/2004/hl2dm_map_contest_page1-3.html:
 * entrant details, map details and files, legal agreement. Like the period
 * form, every page is a plain HTML form POST (no script needed): the server
 * keeps each page in the session, re-shows a page with its values and an
 * error when something is missing, and stores the entry in
 * map_contest_entries when page 3 is accepted. The page is shown by the 2004
 * and 2005 themes, so its markup is HTML 4.01 that IE5.5/6 and the
 * Netscape/Firefox of the time handle (no <button>, placeholder, multiple,
 * <progress>, flexbox or box-sizing).
 *
 * Uploaded files go to private storage (cms/map_contest.php). The admin closes
 * the contest from Map Contest Submissions (setting MapContest = 1); the page
 * then shows the archived "judging has begun" notice and accepts no entries.
 */
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (POSTs are never cached).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/db.php';
require_once __DIR__ . '/cms/map_contest.php';

$contestEnd = cms_get_setting('MapContest', '0') === '1';

const MC_PAGE1_FIELDS = ['cFullName', 'cAddress', 'cCity', 'cState', 'cCountry', 'cZip', 'cDOB', 'cPhone', 'cEmail',
    'cGroupName', 'cGroupMemberName1', 'cGroupMemberName2', 'cGroupMemberName3', 'cGroupMemberName4'];
const MC_PAGE2_FIELDS = ['mapName', 'mapDescription', 'recommendedPlayers', 'gameMode', 'developmentTime', 'tools', 'inspiration'];
const MC_PAGE3_FIELDS = ['previousExperience', 'additionalComments', 'howDidYouHear'];

/** The visitor's entry in progress (session). */
function &mc_state(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $mc = &$_SESSION['mc'];
    $mc = (is_array($mc) ? $mc : []) + ['page1' => null, 'page2' => null, 'page3' => null, 'screens' => [],
        'map_file' => null, 'source_files' => null];
    return $mc;
}

/** Trimmed copy of the posted fields in $names. */
function mc_posted(array $names): array
{
    $out = [];
    foreach ($names as $n) {
        $out[$n] = trim((string)($_POST[$n] ?? ''));
    }
    return $out;
}

/** First empty required field as an error message, or null. */
function mc_required(array $fields, array $src): ?string
{
    foreach ($fields as $f => $label) {
        if (trim((string)($src[$f] ?? '')) === '') {
            return "Please fill in: $label.";
        }
    }
    return null;
}

/**
 * Accept page $page of the posted form. Returns ['ok' => bool, 'error' =>
 * string|null, 'page' => page to show on failure].
 */
function mc_accept(int $page, array &$mc): array
{
    $fail = static fn(string $error, int $p) => ['ok' => false, 'error' => $error, 'page' => $p];

    if ($page === 1) {
        $p = array_map(fn($v) => mb_substr($v, 0, 255), mc_posted(MC_PAGE1_FIELDS));
        $mc['page1'] = $p; // kept even when invalid, so the form comes back filled in
        if ($err = mc_required(['cFullName' => 'Full legal name', 'cAddress' => 'Address', 'cCity' => 'City',
                'cState' => 'State/Province', 'cCountry' => 'Country', 'cZip' => 'Zip or Postal Code',
                'cDOB' => 'Date of Birth', 'cPhone' => 'Phone', 'cEmail' => 'Email'], $p)) {
            $mc['page1_ok'] = false;
            return $fail($err, 1);
        }
        if (!filter_var($p['cEmail'], FILTER_VALIDATE_EMAIL)) {
            $mc['page1_ok'] = false;
            return $fail('Please enter a valid email address.', 1);
        }
        $mc['page1_ok'] = true;
        return ['ok' => true, 'error' => null, 'page' => 2];
    }

    if ($page === 2) {
        if (empty($mc['page1_ok'])) {
            return $fail('Please complete page 1 first.', 1);
        }
        $p = mc_posted(MC_PAGE2_FIELDS);
        $mc['page2'] = $p;
        $dir = cms_mc_tmp_dir();

        // Screenshots ticked for removal, then new ones (up to the limit).
        foreach ((array)($_POST['remove_screen'] ?? []) as $name) {
            $i = array_search((string)$name, $mc['screens'], true);
            if ($i !== false) {
                @unlink($dir . '/' . $mc['screens'][$i]);
                array_splice($mc['screens'], $i, 1);
            }
        }
        for ($n = 1; $n <= CMS_MC_MAX_SCREENS; $n++) {
            $f = $_FILES['screenshot' . $n] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (count($mc['screens']) >= CMS_MC_MAX_SCREENS) {
                return $fail('Maximum ' . CMS_MC_MAX_SCREENS . ' screenshots.', 2);
            }
            [$name, $err] = cms_mc_store_upload($f, 'screen', $dir);
            if ($err) {
                return $fail('Screenshot: ' . $err, 2);
            }
            $mc['screens'][] = $name;
        }

        // A file already uploaded is kept when the entrant comes back to page 2 without choosing a new one.
        foreach (['mapFile' => ['map', 'map_file'], 'sourceFiles' => ['source', 'source_files']] as $field => [$kind, $key]) {
            if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            [$name, $err] = cms_mc_store_upload($_FILES[$field], $kind, $dir);
            if ($err) {
                return $fail(($kind === 'map' ? 'Map file: ' : 'Source files: ') . $err, 2);
            }
            if ($mc[$key]) {
                @unlink($dir . '/' . $mc[$key]);
            }
            $mc[$key] = $name;
        }
        if ($err = mc_required(['mapName' => 'Map Name', 'mapDescription' => 'Map Description'], $p)) {
            return $fail($err, 2);
        }
        if (!$mc['map_file']) {
            return $fail('Please choose your map file (.bsp).', 2);
        }
        $mc['page2_ok'] = true;
        return ['ok' => true, 'error' => null, 'page' => 3];
    }

    if ($page === 3) {
        $mc['page3'] = mc_posted(MC_PAGE3_FIELDS);
        if (empty($mc['page1_ok']) || empty($mc['page2_ok'])) {
            return $fail('Please complete pages 1 and 2 first.', empty($mc['page1_ok']) ? 1 : 2);
        }
        foreach (['originalWork', 'agreeToRules', 'agreeToLicense', 'confirmAge'] as $box) {
            if (empty($_POST[$box])) {
                return $fail('Please confirm all four statements to submit your entry.', 3);
            }
        }
        $d = $mc['page1'] + $mc['page2'] + $mc['page3'];
        $db = cms_get_db();
        $st = $db->prepare('SELECT id FROM map_contest_entries WHERE full_name = ? OR email = ?');
        $st->execute([$d['cFullName'], $d['cEmail']]);
        if ($st->fetchColumn()) {
            return $fail('An entry has already been submitted with this name or email address.', 3);
        }

        $db->beginTransaction();
        $ins = $db->prepare('INSERT INTO map_contest_entries (full_name, address, city, state, country, zip, dob, phone, email,
                group_name, group_member1, group_member2, group_member3, group_member4, map_name, map_file, source_files,
                map_description, recommended_players, game_mode, development_time, tools, inspiration,
                screenshot1, screenshot2, screenshot3, previous_experience, additional_comments, how_did_you_hear,
                original_work, agree_rules, agree_license, confirm_age)
            VALUES (?,?,?,?,?,?,?,?,?, ?,?,?,?,?,?,?,?, ?,?,?,?,?,?, ?,?,?,?,?,?, 1,1,1,1)');
        $ins->execute([
            $d['cFullName'], $d['cAddress'], $d['cCity'], $d['cState'], $d['cCountry'], $d['cZip'], $d['cDOB'], $d['cPhone'], $d['cEmail'],
            $d['cGroupName'], $d['cGroupMemberName1'], $d['cGroupMemberName2'], $d['cGroupMemberName3'], $d['cGroupMemberName4'],
            $d['mapName'], null, null,
            $d['mapDescription'], $d['recommendedPlayers'], $d['gameMode'], $d['developmentTime'], $d['tools'], $d['inspiration'],
            null, null, null, $d['previousExperience'], $d['additionalComments'], $d['howDidYouHear'],
        ]);
        $id = (int)$db->lastInsertId();

        // Move the files from the visitor's temp folder into the entry's own folder.
        $tmp = cms_mc_tmp_dir();
        $dest = cms_mc_storage() . '/' . $id;
        mkdir($dest, 0775, true);
        touch($dest . '/' . cms_mc_address_mark());     // counts for the limit per address
        $move = static function (?string $name) use ($tmp, $dest, $id): ?string {
            return $name && is_file("$tmp/$name") && rename("$tmp/$name", "$dest/$name") ? "$id/$name" : null;
        };
        $shots = array_slice($mc['screens'], 0, CMS_MC_MAX_SCREENS);
        $db->prepare('UPDATE map_contest_entries SET map_file = ?, source_files = ?, screenshot1 = ?, screenshot2 = ?, screenshot3 = ? WHERE id = ?')
            ->execute([$move($mc['map_file']), $move($mc['source_files']), $move($shots[0] ?? null), $move($shots[1] ?? null), $move($shots[2] ?? null), $id]);
        $db->commit();

        cms_create_notification('Map Contest', 'New map contest entry from ' . $d['cFullName'] . ': ' . $d['mapName']);
        cms_mc_remove_dir($tmp);
        unset($_SESSION['mc']);
        return ['ok' => true, 'error' => null, 'page' => 'done'];
    }

    return $fail('Unknown request', 1);
}

// The entrant's own uploaded screenshot, shown back on page 2.
if (isset($_GET['ajax'], $_GET['preview'])) {
    $mc = &mc_state();
    $name = (string)$_GET['preview'];
    $path = in_array($name, $mc['screens'], true) ? cms_mc_path('_tmp/' . basename(cms_mc_tmp_dir()) . '/' . $name) : null;
    if (!$path) {
        http_response_code(404);
        exit;
    }
    cms_mc_send($path, $name);
    exit;
}

// Which page to show, the values to fill it with and any error.
$step = 1;
$error = null;
$mc = ['page1' => null, 'page2' => null, 'page3' => null, 'screens' => [], 'map_file' => null, 'source_files' => null];
if (!$contestEnd && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['mc_page'])) {
    $mc = &mc_state();
    $from = max(1, min(3, (int)$_POST['mc_page']));
    if (isset($_POST['mc_back'])) {
        // "Previous": keep what was typed on this page, no checks, no uploads.
        $names = [1 => MC_PAGE1_FIELDS, 2 => MC_PAGE2_FIELDS, 3 => MC_PAGE3_FIELDS][$from];
        $mc['page' . $from] = mc_posted($names);
        $step = max(1, $from - 1);
    } else {
        $res = mc_accept($from, $mc);
        $step = $res['page'];   // next page, or the page to fix
        $error = $res['error'];
    }
}

$theme = cms_get_current_theme();
$base = rtrim(cms_root_path(), '/');
$rules = 'index.php?area=map_contest_rules';
$banner = $base . '/images/map_contest/ProductBanner_HL2DM.jpg';

if ($contestEnd) {
    // archived_steampowered/2005 (Feb 2005): the form replaced by this notice.
    $content = <<<HTML
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest</font></span>
<p></p>
<p class="statusContent2"><span class="statusContent2">Valve would like to thank everyone who participated in the Half-Life 2: Deathmatch Map Making Contest. The judging process has begun. Details regarding that process and more may be found on the contest <a href="$rules">rules</a> page.</span></p>
<p></p>
HTML;
} else {
    // The contest form's styles live with the 2004 theme (the contest only
    // ran on the 2004/2005 site) and are loaded from there for every theme.
    $assets = $base . '/themes/2004';
    $action = 'index.php?area=map_contest';
    $h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $v = static function (int $page, string $name) use ($mc, $h): string {
        return $h($mc['page' . $page][$name] ?? '');
    };
    $sel = static function (int $page, string $name, array $options) use ($mc, $h): string {
        $cur = (string)($mc['page' . $page][$name] ?? '');
        $out = '<option value="">Select...</option>';
        foreach ($options as $val => $label) {
            $out .= '<option value="' . $h($val) . '"' . ($cur === (string)$val ? ' selected' : '') . '>' . $h($label) . '</option>';
        }
        return "<select name=\"$name\" id=\"$name\" class=\"mc-select\">$out</select>";
    };
    $field = static fn(string $label, string $input) =>
        "<span class=\"statusContent\">$label<br></span><span class=\"statusContent2\">$input<br><br></span>\n";
    $text = static fn(string $name, int $size = 42) =>
        "<input type=\"text\" name=\"$name\" value=\"" . $v(1, $name) . "\" size=\"$size\">";
    // Previous / Continue row: a two-cell table instead of flexbox.
    $navRow = static fn(string $left, string $right) =>
        '<table class="nav-buttons" cellspacing="0" cellpadding="0" border="0"><tr>'
        . "<td align=\"left\">$left</td><td align=\"right\">$right</td></tr></table>";
    $check = static fn(string $name, string $label) =>
        '<table class="checkbox-group" cellspacing="0" cellpadding="0" border="0"><tr>'
        . "<td valign=\"top\"><input type=\"checkbox\" name=\"$name\" id=\"$name\" value=\"1\"></td>"
        . "<td valign=\"top\"><label for=\"$name\">$label</label></td></tr></table>\n";
    $msg = $error !== null ? '<div id="mc-msg" class="mc-msg">' . $h($error) . '</div>' : '';
    $max = $h(ini_get('upload_max_filesize'));

    if ($step === 1) {
        $page1 = $field('Full legal name (Group leader, if applicable)', $text('cFullName'))
            . $field('Address', $text('cAddress'))
            . $field('City', $text('cCity'))
            . $field('State/Province', $text('cState', 16))
            . $field('Country', $text('cCountry', 16))
            . $field('Zip or Postal Code', $text('cZip', 16))
            . $field('Date of Birth (mm/dd/yy)&nbsp;', $text('cDOB', 16))
            . $field('Phone&nbsp;', $text('cPhone'))
            . $field('Email&nbsp;', $text('cEmail'))
            . $field('Group Name (if Applicable)&nbsp;', $text('cGroupName'))
            . '<span class="statusContent">Names of all Group Members (if Applicable)</span><br>' . "\n"
            . $text('cGroupMemberName1') . "<br><br>\n" . $text('cGroupMemberName2') . "<br><br>\n"
            . $text('cGroupMemberName3') . "<br><br>\n" . $text('cGroupMemberName4') . "<br>\n";
        $body = <<<HTML
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest Entry - Page 1 of 3</font></span>
<p></p>
$msg
<p class="statusContent2"><span class="statusContent2">Please fill in all the information below. Once you are done, click on the "submit" button and follow the instructions on the following page.</span></p>
<p class="statusContent2">* All submissions are subject to the contest <a href="$rules">rules</a>.</p>
<form action="$action" method="post">
<input type="hidden" name="mc_page" value="1">
<p>
$page1</p>
<p><span class="statusContent2"><br></span></p>
<p><input type="submit" name="mc_next" value="Submit"></p>
</form>
HTML;
    } elseif ($step === 2) {
        $shots = '';
        foreach ($mc['screens'] as $name) {
            $src = 'map_contest.php?ajax=1&amp;preview=' . rawurlencode($name);
            $shots .= '<div class="shot"><img src="' . $src . '" width="120" alt=""><br>'
                . '<input type="checkbox" name="remove_screen[]" id="rm_' . $h($name) . '" value="' . $h($name) . '">'
                . '<label for="rm_' . $h($name) . '" class="shot-remove">remove</label></div>';
        }
        $shotInputs = '';
        for ($n = 1; $n <= CMS_MC_MAX_SCREENS - count($mc['screens']); $n++) {
            $shotInputs .= '<input type="file" name="screenshot' . $n . '" class="mc-file" accept="image/jpeg,image/png,image/gif" size="38"><br>';
        }
        $mapNote = $mc['map_file'] ? '<small>A map file is already uploaded; choose another only to replace it.</small>' : '';
        $srcNote = $mc['source_files'] ? '<small>Source files are already uploaded; choose another only to replace them.</small>' : '';
        $players = $sel(2, 'recommendedPlayers', ['2-4' => '2-4 Players', '4-8' => '4-8 Players', '8-12' => '8-12 Players', '12-16' => '12-16 Players', '16+' => '16+ Players']);
        $mode = $sel(2, 'gameMode', ['deathmatch' => 'Free-for-all Deathmatch', 'team' => 'Team Deathmatch', 'combine_vs_resistance' => 'Combine vs. Resistance', 'other' => 'Other']);
        $nav = $navRow('<input type="submit" name="mc_back" value="&larr; Previous" class="nav-btn">',
            '<input type="submit" name="mc_next" value="Continue to Page 3 &rarr;" class="submit-btn">');
        $body = <<<HTML
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest Entry - Page 2 of 3</font></span>
$msg
<p class="mc-text"><strong>Map Submission Details</strong></p>
<p class="mc-text">Please provide information about your map submission and upload your files.</p>
<form action="$action" method="post" enctype="multipart/form-data">
<input type="hidden" name="mc_page" value="2">
<div class="form-section">
<h3>Map Information</h3>
<div class="form-field"><label for="mapName">Map Name *</label><input type="text" name="mapName" id="mapName" class="mc-input" value="{$v(2, 'mapName')}" size="42"></div>
<div class="form-field"><label for="mapFile">Map File (.bsp) *</label><input type="file" name="mapFile" id="mapFile" class="mc-file" accept=".bsp" size="38">
<small>Maximum file size: $max</small>$mapNote</div>
<div class="form-field"><label for="sourceFiles">Source Files (.vmf, textures, models, etc.)</label><input type="file" name="sourceFiles" id="sourceFiles" class="mc-file" accept=".zip,.rar,.7z" size="38">
<small>Optional: Zip archive containing .vmf and custom assets</small>$srcNote</div>
<div class="form-field"><label for="mapDescription">Map Description *</label><small>Describe your map's theme, layout, special features, and gameplay elements.</small><textarea name="mapDescription" id="mapDescription" class="mc-textarea" rows="6" cols="60">{$v(2, 'mapDescription')}</textarea></div>
<div class="form-field"><label for="recommendedPlayers">Recommended Player Count</label>$players</div>
<div class="form-field"><label for="gameMode">Primary Game Mode</label>$mode</div>
</div>
<div class="form-section">
<h3>Development Information</h3>
<div class="form-field"><label for="developmentTime">Development Time</label><small>e.g. 3 months, 150 hours</small><input type="text" name="developmentTime" id="developmentTime" class="mc-input" value="{$v(2, 'developmentTime')}" size="42"></div>
<div class="form-field"><label for="tools">Tools Used</label><small>e.g. Hammer Editor, Photoshop, 3ds Max</small><input type="text" name="tools" id="tools" class="mc-input" value="{$v(2, 'tools')}" size="42"></div>
<div class="form-field"><label for="inspiration">Inspiration/References</label><small>What inspired your map design? Any reference materials or real-world locations?</small><textarea name="inspiration" id="inspiration" class="mc-textarea" rows="6" cols="60">{$v(2, 'inspiration')}</textarea></div>
<div class="form-field"><label>Screenshots (up to 3)</label><div class="shot-list">$shots<br clear="all"></div>$shotInputs</div>
</div>
<div class="requirements">
<h4>Technical Requirements</h4>
<ul>
<li>Map must be designed for Half-Life 2: Deathmatch</li>
<li>Original content only (no copyrighted materials)</li>
<li>Must compile without errors in Hammer Editor</li>
<li>No exploits or game-breaking bugs</li>
<li>Suitable for multiplayer gameplay (2-16 players recommended)</li>
</ul>
</div>
$nav
</form>
HTML;
    } elseif ($step === 3) {
        $heard = $sel(3, 'howDidYouHear', ['steam' => 'Steam Client', 'valve_website' => 'Valve Website', 'gaming_forum' => 'Gaming Forum', 'friend' => 'Friend/Word of Mouth', 'gaming_site' => 'Gaming News Site', 'other' => 'Other']);
        $checks = $check('originalWork', 'I certify that this map is my original work and does not infringe on any copyrights')
            . $check('agreeToRules', '<strong>I have read and agree to the contest rules</strong>')
            . $check('agreeToLicense', '<strong>I grant Valve Corporation the rights to my submission as described in the rules</strong>')
            . $check('confirmAge', '<strong>I confirm that I am at least 13 years of age (or have parental consent)</strong>');
        $nav = $navRow('<input type="submit" name="mc_back" value="&larr; Previous" class="nav-btn">',
            '<input type="submit" name="mc_next" value="Submit Final Entry" class="submit-btn">');
        $body = <<<HTML
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest Entry - Page 3 of 3</font></span>
$msg
<p class="mc-text"><strong>Legal Agreement and Final Submission</strong><br>Please review the terms and conditions before submitting your entry.</p>
<form action="$action" method="post">
<input type="hidden" name="mc_page" value="3">
<div class="form-section">
<h3>Additional Information</h3>
<div class="form-field"><label for="previousExperience">Previous Mapping Experience</label><small>Tell us about your experience with level design, previous maps you've created, etc.</small><textarea name="previousExperience" id="previousExperience" class="mc-textarea" rows="6" cols="60">{$v(3, 'previousExperience')}</textarea></div>
<div class="form-field"><label for="additionalComments">Additional Comments</label><small>Anything else you'd like to tell us about your submission?</small><textarea name="additionalComments" id="additionalComments" class="mc-textarea" rows="6" cols="60">{$v(3, 'additionalComments')}</textarea></div>
<div class="form-field"><label for="howDidYouHear">How did you hear about this contest?</label>$heard</div>
</div>
<div class="form-section">
<h3>Legal Agreement</h3>
<p class="mc-text">The complete terms are on the contest <a href="$rules" target="_blank">rules</a> page.</p>
$checks</div>
<div class="form-section">
<h3>Final Submission</h3>
<p class="mc-final">Once you click "Submit Final Entry", your contest submission will be final and cannot be modified.</p>
</div>
$nav
</form>
HTML;
    } else {
        $body = <<<HTML
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest</font></span>
<p class="statusContent2">Thank you, your entry has been received. All submissions are subject to the contest <a href="$rules">rules</a>.</p>
HTML;
    }

    $content = <<<HTML
<link rel="stylesheet" type="text/css" href="$assets/css/map_contest.css">
<div id="contest-container">
$body
</div>
HTML;
}

// Only the 2004 and 2005 themes have the product page with a place for the banner.
$layout = cms_theme_layout('productpage.twig', $theme);
if (basename($layout) !== 'productpage.twig') {
    $content = '<p><img src="' . htmlspecialchars($banner) . '" alt="Half-Life 2: Deathmatch" style="display:block;width:100%;height:auto;"></p>' . $content;
}
cms_render_template($layout, [
    'page_title' => 'Half-Life 2: Deathmatch Map Making Contest',
    'content'    => $content,
    'content_is_html' => true,  // has what the visitor typed in it
    'banner'     => $banner,
]);
