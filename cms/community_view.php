<?php
/**
 * What the community pages of the admin panel share: texts, answers to their
 * scripts, names of who did something, and small pieces of HTML. The script is
 * admin/js/community.js. After cms_community_page() of community_bridge.php.
 */
require_once __DIR__ . '/community_bridge.php';
require_once __DIR__ . '/admin/admin_popup.php';

// What nobody expected while a page is built: into the error log, and without details to the browser.
set_exception_handler(function (Throwable $e): void {
    cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code(500);
    $message = cms_community_text('This did not work. Please try again later.');
    if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
        header('Content-Type: application/json');
        exit(json_encode(['ok' => false, 'message' => $message]));
    }
    exit(htmlspecialchars($message));
});

/** A text in the language of the administrator (Localization, admin strings), %s filled in. */
function cms_community_text(string $text, string|int ...$values): string
{
    // Not sprintf(): a translation with a wrong % would end the page.
    return preg_replace_callback('/%s/', function (array $found) use (&$values): string {
        return (string)(array_shift($values) ?? $found[0]);
    }, cms_admin_translate($text)) ?? $text;
}

/** The same for HTML. */
function cms_community_html(string $text, string|int ...$values): string
{
    return htmlspecialchars(cms_community_text($text, ...$values));
}

/** Answers a request that changes something, see cms_admin_answer(). Refusals of the community's functions are shown. */
function cms_community_answer(callable $do): never
{
    cms_admin_answer(function () use ($do): array {
        try {
            return $do() ?? [];
        } catch (ManageError $e) {
            throw new DomainException(cms_community_text($e->getMessage()));
        }
    });
}

/** A posted text; anything else counts as empty. */
function cms_community_post(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

/** A posted whole number, or 0. */
function cms_community_post_id(string $name): int
{
    return preg_match('/\A\d{1,10}\z/', cms_community_post($name)) ? (int)$_POST[$name] : 0;
}

/**
 * What a list was asked for: [filters, page, whether the script asked]. A search for an
 * address (the filter $private) is only taken from POST with the token, see adminTable(),
 * as the address of a page is kept in logs and in the browser's history.
 */
function cms_community_list_request(string $private = 'ip'): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return [array_diff_key($_GET, [$private => 1]), (int)(is_string($_GET['page'] ?? null) ? $_GET['page'] : 1), isset($_GET['ajax'])];
    }
    $script = isset($_POST['ajax']);
    if (!cms_verify_csrf(cms_community_post('csrf_token'))) {
        cms_community_refuse(cms_community_text('This page is out of date. Please reload it.'), $script);
    }
    return [is_array($_POST['filters'] ?? null) ? $_POST['filters'] : [], cms_community_post_id('page') ?: 1, $script];
}

/** A posted comma list of ids; anything else gives none. */
function cms_community_post_ids(): array
{
    return preg_match('/\A\d{1,19}(,\d{1,19})*\z/', cms_community_post('ids')) ? array_map('intval', explode(',', $_POST['ids'])) : [];
}

/** The posted length of a restriction in days, or null for no end. */
function cms_community_post_days(): ?int
{
    $days = cms_community_post_id('days');
    if (!$days && cms_community_post('no_end') !== '1') {
        throw new DomainException(cms_community_text('Give the number of days, or choose no end.'));
    }
    return cms_community_post('no_end') === '1' ? null : $days;
}

/**
 * Does something with each of the posted ids (a comma list). One that is refused
 * does not stop the others. $do returns false for one that needed nothing, and
 * $already is what to say about those. Returns the answer with a notice.
 */
function cms_community_bulk(callable $do, string $already = ''): array
{
    $ids = array_unique(cms_community_post_ids());
    if (!$ids || count($ids) > 100) {
        throw new DomainException(cms_community_text('Choose between 1 and 100 rows.'));
    }
    $failed = $before = [];
    foreach ($ids as $id) {
        try {
            if ($do($id) === false) {
                $before[] = $id;
            }
        } catch (ManageError $e) {
            $failed[cms_community_text($e->getMessage())][] = $id;
        } catch (Throwable $e) {
            cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
            $failed[cms_community_text('This did not work. Please try again later.')][] = $id;
        }
    }
    $notice = cms_community_text('%s of %s done.', count($ids) - count($before) - array_sum(array_map('count', $failed)), count($ids));
    if ($before) {
        $notice .= ' ' . cms_community_text($already, implode(', ', $before));
    }
    foreach ($failed as $message => $numbers) {
        $notice .= ' ' . cms_community_text('Not done: %s.', implode(', ', $numbers)) . ' ' . $message;
    }
    return ['notice' => $notice];
}

/**
 * Names for [type, id] pairs as the community stores who did something: a Steam
 * account or an administrator of the CMS. Returns a function (type, id) => name.
 */
function cms_community_names(array $actors): callable
{
    $ids = ['steam' => [], 'cms' => []];
    foreach ($actors as [$type, $id]) {
        if (isset($ids[$type]) && $id) {
            $ids[$type][(int)$id] = (int)$id;
        }
    }
    $names = ['steam' => ManageNicknames(cms_community_db(), $ids['steam']), 'cms' => []];
    if ($ids['cms']) {
        $names['cms'] = cms_get_db()->query('SELECT id, username FROM admin_users WHERE id IN (' . implode(',', $ids['cms']) . ')')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return function (?string $type, string|int|null $id) use ($names): string {
        if ($type === 'cms') {
            return cms_community_text('%s (CMS)', $names['cms'][(int)$id] ?? cms_community_text('Administrator %s', (int)$id));
        }
        return $type === null || !$id ? cms_community_text('Unknown') : $names['steam'][(int)$id] ?? cms_community_text('Deleted account %s', (int)$id);
    };
}

/** The clock of all times on a page, for below its heading or table. */
function cms_community_zone(): string
{
    return '<p class="cms-community-about">' . cms_community_html('Times are server time, now UTC%s.', ManageServerZone(cms_community_db())) . '</p>';
}

/** A stored date and time, to the minute. */
function cms_community_time(?string $time): string
{
    return $time === null || str_starts_with($time, '0000') ? '' : substr($time, 0, 16);
}

/** What an entry of the community's log says was done. */
function cms_community_action(string $action): string
{
    static $names = [
        'user_mute' => 'Muted', 'user_suspend' => 'Suspended', 'user_unrestrict' => 'Lifted a restriction', 'user_edit' => 'Edited',
        'user_ban' => 'Banned from Steam', 'user_unban' => 'Lifted the Steam ban', 'bulk_ban' => 'Banned from Steam', 'bulk_unban' => 'Lifted the Steam ban',
        'user_lock' => 'Locked the profile', 'user_unlock' => 'Unlocked the profile', 'user_close' => 'Closed the profile', 'user_reopen' => 'Reopened the profile',
        'moderator_add' => 'Made a moderator', 'moderator_remove' => 'Removed as moderator', 'moderator_replace' => 'Administrator made a moderator',
        'content_hide' => 'Hid content', 'content_restore' => 'Restored content', 'content_delete' => 'Deleted content', 'delete_pictures' => 'Deleted pictures',
        'report_update' => 'Handled a report', 'denied' => 'Refused',
        'setting_change' => 'Changed settings', 'feature_toggle' => 'Changed settings', 'maintenance_toggle' => 'Switched maintenance', 'maintenance_schedule' => 'Planned maintenance', 'maintenance_cancel' => 'Cancelled maintenance',
        'widget_create' => 'Added a widget', 'widget_show' => 'Showed a widget', 'widget_hide' => 'Hid a widget', 'widget_toggle' => 'Showed or hid a widget', 'widget_order' => 'Ordered the widgets', 'widget_delete' => 'Removed a widget',
        'theme_register' => 'Registered a theme', 'theme_switch' => 'Changed the theme', 'game_art_upload' => 'Added game art', 'game_art_order' => 'Ordered game art', 'game_art_delete' => 'Deleted game art',
        'game_avatar_upload' => 'Added a game avatar', 'game_avatar_order' => 'Ordered game avatars', 'game_avatar_delete' => 'Deleted a game avatar', 'view_addresses' => 'Opened the IP addresses',
        'group_edit' => 'Edited a group', 'group_delete' => 'Deleted a group', 'group_lock' => 'Locked a group', 'group_unlock' => 'Unlocked a group', 'group_close' => 'Closed a group', 'group_reopen' => 'Reopened a group',
        'group_picture' => 'Changed the picture of a group', 'group_logo' => 'Changed the logo of a group', 'group_set_official' => 'Made a group official', 'group_remove_official' => 'Ended the official status of a group', 'group_create_official' => 'Created an official group',
        'group_member_promote' => 'Made a member an officer', 'group_member_demote' => 'Made an officer a member', 'group_member_remove' => 'Removed a member of a group', 'group_member_ban' => 'Banned a member from a group', 'group_member_unban' => 'Lifted a ban from a group',
        'topic_lock' => 'Locked or unlocked a discussion', 'topic_sticky' => 'Pinned or unpinned a discussion', 'log_export' => 'Downloaded the log',
    ];
    return cms_community_text($names[$action] ?? ucfirst(str_replace('_', ' ', $action)));
}

/** A label with a colour: red, orange, green or grey. */
function cms_community_badge(string $text, string $colour): string
{
    return '<span class="cms-community-badge cms-community-' . $colour . '">' . htmlspecialchars($text) . '</span>';
}

/** A link to another community page, or only the text where the administrator cannot open it. */
function cms_community_link(string $file, string $html, array $query = []): string
{
    return cms_community_allows($file) && is_file(CMS_ROOT . '/cms/admin/' . $file)
        ? '<a href="' . htmlspecialchars($file . ($query ? '?' . http_build_query($query) : '')) . '">' . $html . '</a>' : $html;
}

/** A link into the community itself. */
function cms_community_public_link(string $path, string $html): string
{
    return '<a href="' . htmlspecialchars(cms_community_url($path)) . '" target="_blank" rel="noopener">' . $html . '</a>';
}

/** The name of a member as a link to their details. */
function cms_community_member_link(int $accountId, ?string $name): string
{
    return $accountId ? cms_community_link('community_members.php', htmlspecialchars($name ?? cms_community_text('Deleted account %s', $accountId)), ['member' => $accountId]) : cms_community_html('Nobody');
}

/** What an entry of the community's log is about: [text, page, query]; page is '' where there is none. */
function cms_community_target(array $row): array
{
    $type = (string)$row['TargetType'];
    $id = (string)$row['TargetID'];
    $name = $row['TargetName'] ?? null;
    if ($type === 'user' && $id !== '') {
        return [$name ?? cms_community_text('Deleted account %s', $id), $name !== null ? 'community_members.php' : '', ['member' => $id]];
    }
    if ($type === 'group' && $name !== null) {
        return [cms_community_text('Group %s', $name), 'community_groups.php', ['group' => $id]];
    }
    if ($type === 'report' && $id !== '') {
        return [cms_community_text('Report %s', $id), 'community_reports.php', ['report' => $id]];
    }
    if ($type === 'setting' && $id !== '') {
        return [cms_community_text(ManageKnownSettings()[$id]['name'] ?? $id), '', []];
    }
    if ($type === 'ip_log') {
        return [cms_community_text('IP addresses'), '', []];
    }
    if (isset(MANAGE_CONTENT_TYPES[$type]) && $id !== '') {
        return [cms_community_text(MANAGE_CONTENT_TYPES[$type]) . ' ' . $id, $type === 'group' || $row['ActionType'] === 'content_delete' ? '' : 'community_content.php', ['type' => $type, 'item' => $id]];
    }
    return [trim(cms_community_text(ucfirst(str_replace('_', ' ', $type))) . ' ' . $id), '', []];
}

/** The details of these entries of the log as they are shown: with names for the numbers of accounts. */
function cms_community_details(array $rows): array
{
    $pattern = '/^(Author|Account|New owner): (\d+)$/m';
    preg_match_all($pattern, implode("\n", array_column($rows, 'Details')), $found);
    $names = ManageNicknames(cms_community_db(), $found[2]);
    return array_map(function (array $row) use ($pattern, $names): string {
        if ($row['ActionType'] === 'denied' && preg_match('/\A(\w+)(?: \(needs|: )/', (string)$row['Details'], $action)) {
            return cms_community_action($action[1]) . substr($row['Details'], strlen($action[1]));
        }
        return preg_replace_callback($pattern, fn(array $part): string => cms_community_text($part[1]) . ': '
            . ((int)$part[2] ? ($names[(int)$part[2]] ?? cms_community_text('Deleted account')) . " ($part[2])" : cms_community_text('Nobody')), (string)$row['Details']);
    }, $rows);
}

/** Why, when and by whom an item was hidden, as text. $hidden as ManageDescribeContent() gives it. */
function cms_community_hidden(array $hidden): string
{
    return cms_community_text('Hidden by %s on %s', cms_community_names([[$hidden['ActorType'], $hidden['ActorID']]])($hidden['ActorType'], $hidden['ActorID']), cms_community_time($hidden['HiddenAt']))
        . ($hidden['Reason'] !== '' ? ': ' . $hidden['Reason'] : '');
}

/**
 * A value for a CSV file. Spreadsheets run what starts like a formula, so that gets an
 * apostrophe in front, also after a character inside the value at which some of them
 * split the line. What holds such a character is in quotes.
 */
function cms_community_csv_cell(string|int|null $value): string
{
    $value = preg_replace('/(\A|[;,\t\r\n])("*)([=+\-@])/', "$1'$2$3", (string)$value);
    if ($value !== '' && strpbrk($value[0], "\t\r\n") !== false) {
        $value = "'$value";
    }
    return strpbrk($value, ";,\"\t\r\n") !== false ? '"' . str_replace('"', '""', $value) . '"' : $value;
}

/** Writes lines of cells into a file that is open. When an error ends them early, the last line says so. */
function cms_community_csv($file, iterable $lines): void
{
    $write = fn(array $cells) => fwrite($file, implode(',', array_map('cms_community_csv_cell', $cells)) . "\r\n");
    try {
        foreach ($lines as $cells) {
            $write($cells);
        }
    } catch (Throwable $e) {
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        $write([cms_community_text('INCOMPLETE: an error ended this file early. Please download it again.')]);
    }
}

/** The picture of a member or group in one of the community's sizes: '' (32 pixels), _medium (64) or _full (184). */
function cms_community_avatar(?string $hash, string $size = ''): string
{
    if (!preg_match('/\A[0-9a-f]{40}\z/', (string)$hash)) $hash = 'fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb';   // the site's own for everybody without one
    return '<img class="cms-community-avatar" alt="" src="' . htmlspecialchars(cms_community_url('steamcommunity/public/images/avatars/' . substr($hash, 0, 2) . "/$hash$size.jpg")) . '">';
}

/** A field of an edit form. */
function cms_community_input(string $name, string $label, string|int|null $value): string
{
    return '<label>' . $label . ' <input type="text" name="' . $name . '" value="' . htmlspecialchars((string)$value) . '"></label>';
}

/** The same with choices (value => text). What is stored stays, also when it is no choice: the script only sends what was changed. */
function cms_community_select(string $name, string $label, string $value, array $choices): string
{
    $choices += [$value => $value === '' ? cms_community_text('Not set') : cms_community_text('Not set (%s)', $value)];
    $html = '';
    foreach ($choices as $key => $text) {
        $html .= '<option value="' . htmlspecialchars((string)$key) . '"' . ((string)$key === $value ? ' selected' : '') . '>' . htmlspecialchars($text) . '</option>';
    }
    return "<label>$label <select name=\"$name\">$html</select></label>";
}

/** A text over several lines, below its label. */
function cms_community_textarea(string $name, string $label, ?string $value): string
{
    return "<label>$label <textarea name=\"$name\">\n" . htmlspecialchars((string)$value) . '</textarea></label>';
}

/**
 * A pop-up with one form for communityForm(). $title and $button are translated here,
 * $fields is HTML. $confirm: a warning and the text beside a box that has to be ticked.
 */
function cms_community_form_popup(string $id, string $title, string $fields, string $button, bool $reason = true, array $confirm = []): string
{
    return "<template id=\"$id\">\n<div class=\"cms-popup\" role=\"dialog\" aria-modal=\"true\" aria-labelledby=\"{$id}Title\">\n<div class=\"cms-popup-box\">\n<h3 id=\"{$id}Title\">" . cms_community_html($title) . "</h3>\n<form autocomplete=\"off\">\n$fields\n"
        . ($confirm ? '<p class="cms-community-warning">' . cms_community_html($confirm[0]) . '</p><label class="cms-popup-tick"><input type="checkbox" name="confirmed" value="1" required> ' . cms_community_html($confirm[1]) . '</label>' : '')
        . ($reason ? '<label>' . cms_community_html('Reason') . ' <textarea name="reason" maxlength="500"></textarea></label>' : '')
        . '<p class="cms-popup-message" role="alert"></p><p><button type="submit">' . cms_community_html($button) . '</button> <button type="button" class="cms-popup-close">' . cms_community_html('Cancel') . "</button></p>\n</form>\n</div>\n</div>\n</template>\n";
}

/** A field for a picture. communityForm() refuses a file that is too large before it is sent: PHP may answer that in a way no script can read. */
function cms_community_file_input(string $label, bool $required = false): string
{
    return '<label>' . cms_community_html($label) . ' <input type="file" name="picture"' . ($required ? ' required' : '') . ' accept="image/jpeg,image/png,image/gif,image/webp" data-bytes="' . CMS_ADMIN_UPLOAD_BYTES
        . '" data-too-large="' . cms_community_html('File too large (max 10MB)') . '"></label>';
}

/** Paging for a second table of a page or inside a pop-up; the class keeps it apart from that of adminTable(). */
function cms_community_pages(array $found): string
{
    return str_replace('class="pagination"', 'class="cms-community-pages"', cms_admin_pagination($found['page'], $found['pages']));
}

/** A value of a setting as it is shown. $setting: from ManageGetSettings(). */
function cms_community_setting_value(array $setting, ?string $value): string
{
    if ($value === null) {
        return '<em>' . cms_community_html('Not stored: the file include/global.php of the community decides') . '</em>';
    }
    if ($setting['type'] === 'switch') {
        return cms_community_badge(cms_community_text($value === '1' ? 'On' : 'Off'), $value === '1' ? 'green' : 'grey');
    }
    return $value === '' ? '<em>' . cms_community_html('Empty') . '</em>' : htmlspecialchars($value);
}

/** The rows of cms_community_settings(). */
function cms_community_setting_rows(array $settings): string
{
    $html = '';
    foreach ($settings as $key => $setting) {
        $about = cms_community_html($setting['description']);
        $html .= '<tr><td><strong>' . cms_community_html($setting['name']) . '</strong></td><td class="cms-community-text">' . (empty($setting['careful']) ? $about : "<span class=\"cms-community-careful\">$about</span>") . '</td><td class="cms-community-value">'
            . cms_community_setting_value($setting, $setting['value']) . '</td><td class="cms-community-value">' . cms_community_setting_value($setting, $setting['default']) . '</td><td class="actions"><button type="button" class="settingBtn btn btn-small" data-key="' . $key . '">'
            . cms_community_html('Change') . '</button></td></tr>';
    }
    return $html;
}

/** A table of settings with the pop-up to change one; the script is communitySettings(). */
function cms_community_settings(array $settings): string
{
    return '<div class="cms-community-scroll"><table class="data-table"><thead><tr>' . implode('', array_map(fn(string $label): string => '<th>' . cms_community_html($label) . '</th>', ['Setting', 'What it does', 'Now', 'Default', 'Actions']))
        . '</tr></thead><tbody id="settings-body">' . cms_community_setting_rows($settings) . '</tbody></table></div>'
        . cms_community_form_popup('settingPopup', 'Change', '<div id="settingFields"></div>', 'Save');
}

/** What the pop-up shows for one setting: name, fields, and for each value the risks that have to be confirmed. */
function cms_community_setting_form(string $key, array $setting): array
{
    $label = cms_community_html($setting['name']);
    $value = $setting['value'];
    $choices = ['switch' => ['1' => cms_community_text('On'), '0' => cms_community_text('Off')], 'choice' => array_combine($setting['choices'] ?? [], $setting['choices'] ?? [])][$setting['type']] ?? null;
    if ($choices !== null) {
        $field = cms_community_select('value', $label, (string)$value, $choices);
    } elseif ($setting['type'] === 'number') {
        $field = "<label>$label <input type=\"number\" name=\"value\" min=\"$setting[min]\" max=\"$setting[max]\" required value=\"" . htmlspecialchars((string)$value) . '"></label>';
    } else {
        $field = cms_community_input('value', $label, $value);
    }
    $about = cms_community_html($setting['description']);
    return ['name' => cms_community_text($setting['name']), 'risks' => array_map(fn(array $risks): string => implode(' ', array_map('cms_community_text', $risks)), $setting['risks'] ?? []),
        'fields' => '<input type="hidden" name="key" value="' . $key . '"><p' . (empty($setting['careful']) ? '' : ' class="cms-community-careful"') . ">$about</p>$field<p>" . cms_community_html('Default:') . ' ' . cms_community_setting_value($setting, $setting['default']) . '</p>'
            . '<p class="cms-community-warning" hidden></p><label class="cms-popup-tick setting-confirm" hidden><input type="checkbox" name="confirmed" value="1"> ' . cms_community_html('Yes, I want this') . '</label>'];
}

/** Answers the script of cms_community_settings(), if it asked for one of $settings. */
function cms_community_setting_request(array $settings): void
{
    if (!isset($_GET['ajax']) || !is_string($_GET['setting'] ?? null)) {
        return;
    }
    $setting = $settings[$_GET['setting']] ?? null;
    header('Content-Type: application/json');
    http_response_code($setting ? 200 : 400);
    echo json_encode($setting ? ['ok' => true] + cms_community_setting_form($_GET['setting'], $setting) : ['ok' => false, 'message' => cms_community_text('This setting does not exist.')], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Stores settings and says whether anything changed. */
function cms_community_save_settings(ManageActor $actor, array $values): array
{
    $changed = ManageSetSettings(cms_community_db(), $actor, $values, cms_community_post('confirmed') === '1', cms_community_post('reason'));
    return ['notice' => cms_community_text($changed ? 'Saved.' : 'Nothing was changed.')];
}

function cms_community_profile_url(int $accountId): string
{
    return cms_community_url('profiles/' . (76561197960265728 + 2 * $accountId));
}

/**
 * A button that asks before it sends $fields: community.js shows the pop-up of
 * cms_community_assets(). $ask: title, text, button, for what needs its own
 * confirmation warning and confirm (the text beside the box to tick), and for a
 * restriction days: the most that are possible, or 0 for any number and no end.
 * also: the text beside a box, ticked at first, that is sent as "also".
 */
function cms_community_ask_button(string $label, array $fields, array $ask, string $class = ''): string
{
    return '<button type="button" class="communityAsk ' . $class . '" data-ask="' . htmlspecialchars(json_encode($ask + ['fields' => $fields], JSON_INVALID_UTF8_SUBSTITUTE)) . '">'
        . htmlspecialchars($label) . '</button>';
}

/** A button that asks once for all rows that are ticked, see communityBulk(). In the title of $ask, %s is their number. */
function cms_community_bulk_button(string $label, array $fields, array $ask): string
{
    return '<button type="button" class="communityBulk btn btn-small" disabled data-ask="' . htmlspecialchars(json_encode($ask + ['fields' => $fields], JSON_INVALID_UTF8_SUBSTITUTE)) . '">'
        . htmlspecialchars($label) . '</button> ';
}

/** The pop-up that communityDetails() fills. */
function cms_community_details_popup(string $id): string
{
    return "<template id=\"$id\">\n<div class=\"cms-popup cms-community-wide\" role=\"dialog\" aria-modal=\"true\" aria-labelledby=\"{$id}Title\">\n<div class=\"cms-popup-box\">\n<h3 id=\"{$id}Title\"></h3>\n"
        . '<p class="cms-popup-message cms-community-said" role="alert"></p><div class="cms-community-details"></div>' . "\n<p><button type=\"button\" class=\"cms-popup-close\">" . cms_community_html('Close') . "</button></p>\n</div>\n</div>\n</template>\n";
}

/** Style, scripts and the pop-up of cms_community_ask_button(). */
function cms_community_assets(): string
{
    $version = (int)filemtime(__DIR__ . '/admin/js/community.js');
    $reason = cms_community_html('Reason');
    $days = cms_community_html('Days');
    $noEnd = cms_community_html('No end: until somebody lifts it');
    $cancel = cms_community_html('Cancel');
    return cms_admin_popup_assets() . <<<HTML

<style>
.cms-community{width:100%}
.cms-popup .cms-popup-box [hidden]{display:none}
.cms-community-careful{display:block;padding:6px 8px;border-left:4px solid #a00000;background:#fff3cd;color:#222;text-shadow:none}
.cms-popup .cms-popup-box p.cms-community-careful{padding:6px 8px}
.cms-community-closed{margin:0 0 15px;padding:12px 14px;border:3px solid #a00000;background:#fff;color:#222;text-shadow:none}
.cms-community .cms-community-closed :is(p,a){margin:6px 0;color:#222 !important;text-shadow:none}
.cms-community-closed strong{display:block;color:#a00000;font-size:16px}
.cms-community-value{overflow-wrap:anywhere;min-width:70px;max-width:180px}
.cms-community-views{margin:0 0 15px}
.cms-community-views :is(a,strong){display:inline-block;margin:0 6px 4px 0;padding:6px 12px;border:1px solid #888;border-radius:4px;background:#fff;color:#00539b !important;text-shadow:none}
.cms-community-views strong{background:#00539b;color:#fff !important}
.cms-community .cms-community-handle{width:24px;cursor:move;text-align:center;font-size:16px;user-select:none}
.cms-community-themes{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;margin:0 0 20px}
.cms-community-theme{box-sizing:border-box;padding:10px;border:1px solid #888;border-radius:6px;background:#fff;color:#222;text-shadow:none}
.cms-community-theme.cms-community-shown{border:3px solid #1f6b1f;padding:8px}
.cms-community-theme img,.cms-popup .cms-popup-box #lookPicture img{display:block;width:100%;height:120px;object-fit:cover;margin:0 0 8px}
.cms-community .cms-community-theme :is(strong,p){color:#222;margin:4px 0;text-shadow:none}
.cms-community .cms-community-theme button{background:#e4e4e4;color:#222;box-shadow:none;text-shadow:none}
.cms-community-order{display:flex;flex-wrap:wrap;gap:8px;list-style:none;margin:6px 0;padding:0}
.cms-popup .cms-popup-box .cms-community-order{max-height:280px;overflow:auto;padding:6px;border:1px solid #aaa}
.cms-popup .cms-popup-box .cms-community-order li{box-sizing:border-box;padding:6px;border:1px solid #aaa;background:#f7f7f7;text-align:center;cursor:move}
.cms-popup .cms-popup-box .cms-community-order img{display:block;width:64px;height:64px;margin:0 auto 4px;object-fit:contain}
.cms-popup .cms-popup-box .cms-community-art img{width:150px;height:112px}
.cms-popup .cms-popup-box .cms-community-order button{margin:0;padding:3px 8px;font-size:12px}
.cms-popup .cms-popup-box #uploadPreview img{display:block;max-width:100%;max-height:200px;margin:6px 0}
/* Readable in every admin theme: grey text and yellow links are not, and some give buttons a fixed height. */
.cms-community .cms-community-about{color:inherit;opacity:.85;margin:0 0 15px}
.cms-community :is(td,h3,.cms-community-about,.cms-community-pages) a{color:inherit;text-decoration:underline}
.cms-community :is(th,td){padding:5px 8px;text-align:left}
.cms-community button{width:auto;height:auto;min-height:0;padding:6px 14px;line-height:1.3;white-space:normal;border:1px solid rgba(128,128,128,.8)}
.cms-community-tiles{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 20px}
.cms-community-tile{min-width:110px;padding:10px 14px;border:1px solid #888;border-radius:6px;background:#fff;color:#222;text-align:center;box-sizing:border-box}
.cms-community-tile strong{display:block;font-size:22px;line-height:1.3;color:#222}
.cms-community .cms-community-tile a{color:#00539b !important;text-shadow:none;text-decoration:underline}
.cms-community-badge{display:inline-block;margin:1px 2px;padding:1px 7px;border-radius:8px;font-size:11px;line-height:16px;white-space:nowrap;text-shadow:none}
.cms-community-red{background:#a00000;color:#fff}
.cms-community-orange{background:#8a4b00;color:#fff}
.cms-community-green{background:#1f6b1f;color:#fff}
.cms-community-grey{background:#555;color:#fff}
.cms-community-avatar{width:32px;height:32px;margin-right:6px;vertical-align:middle}
.cms-community input[type=checkbox]{appearance:auto;display:inline-block;width:auto;height:auto;margin:0 4px 0 0;vertical-align:middle}
.cms-community input[type=checkbox]::before{content:none}
.cms-community-filter{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:flex-end;margin:0 0 12px}
.cms-community-filter label{display:block;margin:0}
.cms-community-filter :is(input,select){display:block;box-sizing:border-box;width:auto;max-width:220px;height:auto;margin:2px 0 0;padding:4px 6px}
.cms-community .cms-community-when{min-width:80px}
.cms-community-text{overflow-wrap:anywhere;min-width:180px;max-width:420px}
.cms-popup .cms-popup-box .cms-community-whole{max-height:260px;overflow:auto;margin:8px 0;padding:8px;border:1px solid #aaa;background:#f7f7f7;color:#222;white-space:pre-wrap;overflow-wrap:anywhere}
.cms-community-pictures{display:grid;grid-template-columns:repeat(auto-fill,minmax(72px,1fr));gap:6px;max-height:260px;overflow:auto;margin:6px 0;padding:6px;border:1px solid #aaa}
.cms-popup .cms-popup-box .cms-community-pictures button{margin:0;padding:3px;border:2px solid transparent;background:none;line-height:0;transition:none}
.cms-popup .cms-popup-box .cms-community-pictures button[aria-pressed=true]{border-color:#00539b;background:#cfe3f5}
.cms-community-pictures img,.cms-popup .cms-popup-box .cms-community-picture img{width:64px;height:64px;margin:0}
/* Text, picture and button beside each other in the middle of the line. */
.cms-popup .cms-popup-box .cms-community-now{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.cms-community-logos{grid-template-columns:repeat(auto-fill,minmax(130px,1fr))}
.cms-popup .cms-popup-box :is(.cms-community-logos,.cms-community-logo) img{width:auto;height:auto;max-width:100%;max-height:80px}
.cms-community-pages{margin:8px 0;text-align:center}
.cms-community .pagination button{margin:0 2px;padding:3px 8px;cursor:pointer}
.cms-community-scroll{overflow-x:auto;margin:0 0 15px}
.cms-popup .cms-popup-box textarea{min-height:60px;font-family:inherit;resize:vertical}
.cms-popup .cms-popup-box .cms-community-warning{padding:8px;border:2px solid #a00000;color:#a00000;font-weight:bold}
.cms-popup .cms-popup-box .cms-community-said{color:#222}
.cms-popup.cms-community-wide .cms-popup-box{max-width:820px}
.cms-popup .cms-popup-box h4{margin:14px 0 6px;padding:0;background:none;color:#222;font-size:14px;text-shadow:none}
.cms-popup .cms-popup-box a{color:#00539b;text-decoration:underline}
.cms-popup .cms-popup-box table{width:100%;margin:0;border-collapse:collapse;background:#fff;font-size:12px}
.cms-popup .cms-popup-box :is(th,td){padding:4px 6px;border:1px solid #ccc;background:#fff;color:#222;text-align:left;vertical-align:top;text-shadow:none;overflow-wrap:break-word}
.cms-popup .cms-popup-box th{background:#eee}
</style>
<script src="js/community.js?v=$version"></script>
<template id="askPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="askTitle">
<div class="cms-popup-box">
<h3 id="askTitle"></h3>
<form>
<p class="ask-text"></p>
<p class="ask-warning cms-community-warning"></p>
<label class="ask-confirm cms-popup-tick"><input type="checkbox" name="confirmed" value="1"> <span></span></label>
<label class="ask-days">$days <input type="number" name="days" min="1" step="1"></label>
<label class="ask-no-end cms-popup-tick"><input type="checkbox" name="no_end" value="1"> $noEnd</label>
<label class="ask-also cms-popup-tick"><input type="checkbox" name="also" value="1" checked> <span></span></label>
<label>$reason <textarea name="reason" maxlength="500"></textarea></label>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit"></button> <button type="button" class="cms-popup-close">$cancel</button></p>
</form>
</div>
</div>
</template>
HTML;
}
