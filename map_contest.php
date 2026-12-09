<?php
/**
 * Half-Life 2: Deathmatch Map Making Contest entry form
 * (index.php?area=map_contest, Dec 2004 - Jan 2005).
 *
 * Three pages, as archived_steampowered/2004/hl2dm_map_contest_page1-3.html:
 * entrant details, map details and files, legal agreement. Each page is sent
 * by AJAX (themes/2004/js/map_contest.js) and kept in the session until page 3
 * stores the entry in map_contest_entries. Uploaded files go to private
 * storage (cms/map_contest.php). The admin closes the contest from
 * Map Contest Submissions (setting MapContest = 1); the page then shows the
 * archived "judging has begun" notice and accepts no more entries.
 */
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (AJAX calls and POSTs are never cached).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/db.php';
require_once __DIR__ . '/cms/map_contest.php';

$contestEnd = cms_get_setting('MapContest', '0') === '1';

if (isset($_GET['ajax'])) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $mc = &$_SESSION['mc'];
    $mc = (is_array($mc) ? $mc : []) + ['page1' => null, 'page2' => null, 'screens' => [], 'map_file' => null, 'source_files' => null];
    $json = static function (array $out): void {
        header('Content-Type: application/json');
        echo json_encode($out);
        exit;
    };

    // The entrant's own uploaded screenshot, shown back on page 2.
    if (isset($_GET['preview'])) {
        $name = (string)$_GET['preview'];
        $path = in_array($name, $mc['screens'], true) ? cms_mc_path('_tmp/' . basename(cms_mc_tmp_dir()) . '/' . $name) : null;
        if (!$path) {
            http_response_code(404);
            exit;
        }
        cms_mc_send($path, $name);
        exit;
    }
    if ($contestEnd) {
        $json(['ok' => 0, 'error' => 'The contest is closed and no longer accepting entries.']);
    }

    $action = (string)($_GET['action'] ?? '');
    if ($action === 'screen') {
        if (count($mc['screens']) >= CMS_MC_MAX_SCREENS) {
            $json(['ok' => 0, 'error' => 'Maximum ' . CMS_MC_MAX_SCREENS . ' screenshots']);
        }
        [$name, $err] = cms_mc_store_upload($_FILES['screenshot'] ?? null, 'screen', cms_mc_tmp_dir());
        if ($err) {
            $json(['ok' => 0, 'error' => $err]);
        }
        $mc['screens'][] = $name;
        $json(['ok' => 1, 'name' => $name, 'url' => 'map_contest.php?ajax=1&preview=' . rawurlencode($name)]);
    }
    if ($action === 'remove_screen') {
        $name = (string)($_POST['name'] ?? '');
        $i = array_search($name, $mc['screens'], true);
        if ($i !== false) {
            @unlink(cms_mc_tmp_dir() . '/' . $name);
            array_splice($mc['screens'], $i, 1);
        }
        $json(['ok' => 1]);
    }

    $page = (int)($_GET['page'] ?? 0);
    $req = static function (array $fields, array $src): ?string {
        foreach ($fields as $f => $label) {
            if (trim((string)($src[$f] ?? '')) === '') {
                return "Please fill in: $label.";
            }
        }
        return null;
    };
    if ($page === 1) {
        $p = array_map(fn($v) => mb_substr(trim((string)$v), 0, 255), array_intersect_key($_POST, array_flip([
            'cFullName', 'cAddress', 'cCity', 'cState', 'cCountry', 'cZip', 'cDOB', 'cPhone', 'cEmail',
            'cGroupName', 'cGroupMemberName1', 'cGroupMemberName2', 'cGroupMemberName3', 'cGroupMemberName4'])));
        if ($err = $req(['cFullName' => 'Full legal name', 'cAddress' => 'Address', 'cCity' => 'City', 'cState' => 'State/Province',
                'cCountry' => 'Country', 'cZip' => 'Zip or Postal Code', 'cDOB' => 'Date of Birth', 'cPhone' => 'Phone', 'cEmail' => 'Email'], $p)) {
            $json(['ok' => 0, 'error' => $err]);
        }
        if (!filter_var($p['cEmail'], FILTER_VALIDATE_EMAIL)) {
            $json(['ok' => 0, 'error' => 'Please enter a valid email address.']);
        }
        $mc['page1'] = $p;
        $json(['ok' => 1]);
    }
    if ($page === 2) {
        if (!$mc['page1']) {
            $json(['ok' => 0, 'error' => 'Please complete page 1 first.', 'page' => 1]);
        }
        $p = array_intersect_key($_POST, array_flip(['mapName', 'mapDescription', 'recommendedPlayers', 'gameMode', 'developmentTime', 'tools', 'inspiration']));
        $p = array_map(fn($v) => trim((string)$v), $p);
        if ($err = $req(['mapName' => 'Map Name', 'mapDescription' => 'Map Description'], $p)) {
            $json(['ok' => 0, 'error' => $err]);
        }
        $dir = cms_mc_tmp_dir();
        // A file already uploaded is kept when the entrant comes back to page 2 without choosing a new one.
        foreach (['mapFile' => ['map', 'map_file'], 'sourceFiles' => ['source', 'source_files']] as $field => [$kind, $key]) {
            if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            [$name, $err] = cms_mc_store_upload($_FILES[$field], $kind, $dir);
            if ($err) {
                $json(['ok' => 0, 'error' => ($kind === 'map' ? 'Map file: ' : 'Source files: ') . $err]);
            }
            if ($mc[$key]) {
                @unlink($dir . '/' . $mc[$key]);
            }
            $mc[$key] = $name;
        }
        if (!$mc['map_file']) {
            $json(['ok' => 0, 'error' => 'Please choose your map file (.bsp).']);
        }
        $mc['page2'] = $p;
        $json(['ok' => 1]);
    }
    if ($page === 3) {
        if (!$mc['page1'] || !$mc['page2']) {
            $json(['ok' => 0, 'error' => 'Please complete pages 1 and 2 first.', 'page' => $mc['page1'] ? 2 : 1]);
        }
        foreach (['originalWork', 'agreeToRules', 'agreeToLicense', 'confirmAge'] as $box) {
            if (empty($_POST[$box])) {
                $json(['ok' => 0, 'error' => 'Please confirm all four statements to submit your entry.']);
            }
        }
        $d = $mc['page1'] + $mc['page2'] + array_map(fn($v) => trim((string)$v),
            array_intersect_key($_POST, array_flip(['previousExperience', 'additionalComments', 'howDidYouHear'])));
        $db = cms_get_db();
        $st = $db->prepare('SELECT id FROM map_contest_entries WHERE full_name = ? OR email = ?');
        $st->execute([$d['cFullName'], $d['cEmail']]);
        if ($st->fetchColumn()) {
            $json(['ok' => 0, 'error' => 'An entry has already been submitted with this name or email address.']);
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
            $d['cGroupName'] ?? '', $d['cGroupMemberName1'] ?? '', $d['cGroupMemberName2'] ?? '', $d['cGroupMemberName3'] ?? '', $d['cGroupMemberName4'] ?? '',
            $d['mapName'], null, null,
            $d['mapDescription'], $d['recommendedPlayers'] ?? '', $d['gameMode'] ?? '', $d['developmentTime'] ?? '', $d['tools'] ?? '', $d['inspiration'] ?? '',
            null, null, null, $d['previousExperience'] ?? '', $d['additionalComments'] ?? '', $d['howDidYouHear'] ?? '',
        ]);
        $id = (int)$db->lastInsertId();

        // Move the files from the visitor's temp folder into the entry's own folder.
        $tmp = cms_mc_tmp_dir();
        $dest = cms_mc_storage() . '/' . $id;
        mkdir($dest, 0775, true);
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
        $json(['ok' => 1]);
    }
    $json(['ok' => 0, 'error' => 'Unknown request']);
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
    // The contest form's script and styles live with the 2004 theme (the
    // contest only ran on the 2004/2005 site) and are loaded from there for
    // every theme.
    $assets = $base . '/themes/2004';
    $field = static fn(string $label, string $input) =>
        "<span class=\"statusContent\">$label<br></span><span class=\"statusContent2\">$input<br><br></span>\n";
    $text = static fn(string $name, int $size = 42) => "<input type=\"text\" name=\"$name\" value=\"\" size=\"$size\">";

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
    $max = htmlspecialchars(ini_get('upload_max_filesize'));

    $content = <<<HTML
<link rel="stylesheet" type="text/css" href="$assets/css/map_contest.css">
<div id="contest-container">
<div id="mc-msg" class="mc-msg" style="display:none;"></div>

<div id="mc-page1" class="mc-page">
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest Entry - Page 1 of 3</font></span>
<p></p>
<p class="statusContent2"><span class="statusContent2">Please fill in all the information below. Once you are done, click on the "submit" button and follow the instructions on the following page.</span></p>
<p class="statusContent2">* All submissions are subject to the contest <a href="$rules">rules</a>.</p>
<form id="mc-form1" action="index.php" method="post">
<input type="hidden" name="area" value="map_contest">
<p>
$page1</p>
<p><span class="statusContent2"><br></span></p>
<p><input type="submit" name="action" value="Submit"></p>
</form>
</div>

<div id="mc-page2" class="mc-page" style="display:none;">
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest Entry - Page 2 of 3</font></span>
<p class="mc-text"><strong>Map Submission Details</strong></p>
<p class="mc-text">Please provide information about your map submission and upload your files.</p>
<form id="mc-form2" action="index.php" method="post" enctype="multipart/form-data">
<div class="form-section">
<h3>Map Information</h3>
<div class="form-field"><label for="mapName">Map Name *</label><input type="text" name="mapName" id="mapName" size="42"></div>
<div class="form-field"><label for="mapFile">Map File (.bsp) *</label><input type="file" name="mapFile" id="mapFile" accept=".bsp">
<small>Maximum file size: $max</small><progress id="mapProg" value="0" max="100" style="display:none;"></progress></div>
<div class="form-field"><label for="sourceFiles">Source Files (.vmf, textures, models, etc.)</label><input type="file" name="sourceFiles" id="sourceFiles" accept=".zip,.rar,.7z">
<small>Optional: Zip archive containing .vmf and custom assets</small></div>
<div class="form-field"><label for="mapDescription">Map Description *</label><textarea name="mapDescription" id="mapDescription" placeholder="Describe your map's theme, layout, special features, and gameplay elements..."></textarea></div>
<div class="form-field"><label for="recommendedPlayers">Recommended Player Count</label><select name="recommendedPlayers" id="recommendedPlayers">
<option value="">Select...</option><option value="2-4">2-4 Players</option><option value="4-8">4-8 Players</option><option value="8-12">8-12 Players</option><option value="12-16">12-16 Players</option><option value="16+">16+ Players</option>
</select></div>
<div class="form-field"><label for="gameMode">Primary Game Mode</label><select name="gameMode" id="gameMode">
<option value="">Select...</option><option value="deathmatch">Free-for-all Deathmatch</option><option value="team">Team Deathmatch</option><option value="combine_vs_resistance">Combine vs. Resistance</option><option value="other">Other</option>
</select></div>
</div>
<div class="form-section">
<h3>Development Information</h3>
<div class="form-field"><label for="developmentTime">Development Time</label><input type="text" name="developmentTime" id="developmentTime" placeholder="e.g., 3 months, 150 hours"></div>
<div class="form-field"><label for="tools">Tools Used</label><input type="text" name="tools" id="tools" placeholder="e.g., Hammer Editor, Photoshop, 3ds Max" size="42"></div>
<div class="form-field"><label for="inspiration">Inspiration/References</label><textarea name="inspiration" id="inspiration" placeholder="What inspired your map design? Any reference materials or real-world locations?"></textarea></div>
<div class="form-field"><label for="ss-upload">Screenshots (up to 3)</label><input type="file" id="ss-upload" accept="image/*" multiple><div id="shotList" class="shot-list"></div></div>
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
<div class="nav-buttons">
<a href="#" class="nav-btn mc-prev" data-prev="1">&larr; Previous</a>
<button type="submit" class="submit-btn">Continue to Page 3 &rarr;</button>
</div>
</form>
</div>

<div id="mc-page3" class="mc-page" style="display:none;">
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest Entry - Page 3 of 3</font></span>
<p class="mc-text"><strong>Legal Agreement and Final Submission</strong><br>Please review the terms and conditions before submitting your entry.</p>
<form id="mc-form3" action="index.php" method="post">
<div class="form-section">
<h3>Additional Information</h3>
<div class="form-field"><label for="previousExperience">Previous Mapping Experience</label><textarea name="previousExperience" id="previousExperience" placeholder="Tell us about your experience with level design, previous maps you've created, etc."></textarea></div>
<div class="form-field"><label for="additionalComments">Additional Comments</label><textarea name="additionalComments" id="additionalComments" placeholder="Anything else you'd like to tell us about your submission?"></textarea></div>
<div class="form-field"><label for="howDidYouHear">How did you hear about this contest?</label><select name="howDidYouHear" id="howDidYouHear">
<option value="">Select...</option><option value="steam">Steam Client</option><option value="valve_website">Valve Website</option><option value="gaming_forum">Gaming Forum</option><option value="friend">Friend/Word of Mouth</option><option value="gaming_site">Gaming News Site</option><option value="other">Other</option>
</select></div>
</div>
<div class="form-section">
<h3>Legal Agreement</h3>
<p class="mc-text">The complete terms are on the contest <a href="$rules" target="_blank">rules</a> page.</p>
<div class="checkbox-group"><input type="checkbox" name="originalWork" id="originalWork" value="1"><label for="originalWork">I certify that this map is my original work and does not infringe on any copyrights</label></div>
<div class="checkbox-group"><input type="checkbox" name="agreeToRules" id="agreeToRules" value="1"><label for="agreeToRules"><strong>I have read and agree to the contest rules</strong></label></div>
<div class="checkbox-group"><input type="checkbox" name="agreeToLicense" id="agreeToLicense" value="1"><label for="agreeToLicense"><strong>I grant Valve Corporation the rights to my submission as described in the rules</strong></label></div>
<div class="checkbox-group"><input type="checkbox" name="confirmAge" id="confirmAge" value="1"><label for="confirmAge"><strong>I confirm that I am at least 13 years of age (or have parental consent)</strong></label></div>
</div>
<div class="form-section">
<h3>Final Submission</h3>
<p class="mc-final">Once you click "Submit Final Entry", your contest submission will be final and cannot be modified.</p>
</div>
<div class="nav-buttons">
<a href="#" class="nav-btn mc-prev" data-prev="2">&larr; Previous</a>
<button type="submit" class="submit-btn">Submit Final Entry</button>
</div>
</form>
</div>

<div id="mc-done" class="mc-page" style="display:none;">
<span class="statusProductPageHed"><font color="#bfba50">Half-Life 2: Deathmatch Map Making Contest</font></span>
<p class="statusContent2">Thank you, your entry has been received. All submissions are subject to the contest <a href="$rules">rules</a>.</p>
</div>
</div>
<script type="text/javascript" src="$assets/js/jquery.min.js"></script>
<script type="text/javascript" src="$assets/js/map_contest.js"></script>
HTML;
}

cms_render_template(cms_theme_layout('productpage.twig', $theme), [
    'page_title' => 'Half-Life 2: Deathmatch Map Making Contest',
    'content'    => $content,
    'banner'     => $banner,
]);
