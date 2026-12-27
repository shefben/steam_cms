<?php
/**
 * The cafés of the café site (cafe/): their accounts, locations and PCs. Works on
 * the tables the café site itself uses, see cms/cafe_accounts.php.
 */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_signups']);
require_once __DIR__ . '/../cafe_accounts.php';
require_once __DIR__ . '/admin_popup.php';
$db = cms_get_db();
cafe_accounts_ensure_schema($db);

const CAFE_ADMIN_TEXT = ['name', 'owner', 'email', 'address1', 'address2', 'city', 'state', 'postal_code', 'phone', 'url',
    'contact_email', 'contact_phone', 'tech_name', 'tech_email', 'tech_phone'];
const CAFE_ADMIN_STATUS = ['Active' => 'Active', 'Pending' => 'Waiting for approval', 'Closed' => 'Denied / closed'];

/** What the form may see of an account or location: never the password's hash. */
function cafe_admin_row(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT id, parent_id, cafe_account_id, status, country, directory, seats, remaining_minutes, expiration, created, password_changed, ' . implode(', ', CAFE_ADMIN_TEXT) . ' FROM cafe_accounts WHERE id = ?');
    $stmt->execute([$id]);
    if (!$row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        throw new DomainException('This café is gone. Please reload the page.');
    }
    return $row;
}

/** A café with its locations and PCs, for the second pop-up. */
function cafe_admin_places(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT id, parent_id, cafe_account_id, name, address1, city, country, directory FROM cafe_accounts WHERE id = ? OR parent_id = ? ORDER BY parent_id IS NOT NULL, id');
    $stmt->execute([$id, $id]);
    $places = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $db->prepare('SELECT p.id, p.location_id, p.name, p.ip_address, p.mac_address, p.has_cert, p.enabled FROM cafe_pcs p JOIN cafe_accounts a ON a.id = p.location_id WHERE a.id = ? OR a.parent_id = ? ORDER BY p.location_id, p.id');
    $stmt->execute([$id, $id]);
    return ['places' => $places, 'pcs' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_answer(function () use ($db): ?array {
        $action = (string)($_POST['action'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if ($action === 'save') {
            $fields = [];
            foreach (CAFE_ADMIN_TEXT as $key) $fields[$key] = mb_substr(trim((string)($_POST[$key] ?? '')), 0, 255);
            $fields['directory'] = empty($_POST['directory']) ? 0 : 1;
            $fields['country'] = (string)($_POST['country'] ?? '');
            if ($fields['name'] === '') throw new DomainException('Please enter a name.');
            if (!isset(cafe_country_list($db)[$fields['country']])) throw new DomainException('Please choose a country.');
            if ($fields['email'] !== '' && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) throw new DomainException('The mail address is not valid.');
            if ($fields['url'] !== '' && !preg_match('~^https?://~i', $fields['url'])) throw new DomainException('The website must start with http:// or https://.');
            $old = $id ? cafe_admin_row($db, $id) : null;
            $parent = $old ? (int)$old['parent_id'] : (int)($_POST['parent_id'] ?? 0);
            if (!$parent) {
                if ($fields['email'] === '') throw new DomainException('Please enter the mail address.');
                $fields['seats'] = max(0, (int)($_POST['seats'] ?? 0));
                $fields['remaining_minutes'] = max(0, (int)round((float)($_POST['hours'] ?? 0) * 60));
                $date = trim((string)($_POST['expiration'] ?? ''));
                if ($date !== '' && !DateTime::createFromFormat('!Y-m-d', $date)) throw new DomainException('The expiry date is not valid.');
                $fields['expiration'] = $date === '' ? null : $date;
            }
            $status = (string)($_POST['status'] ?? 'Active');
            if (!isset(CAFE_ADMIN_STATUS[$status])) throw new DomainException('Unknown status.');
            if ($old) {
                cafe_account_update($db, $id, $fields);
                if (!$parent && $status !== $old['status']) cafe_account_set_status($db, $id, $status);
                cms_admin_log('Changed cafe ' . $old['cafe_account_id']);
                return null;
            }
            if ($parent) {
                $place = cafe_admin_row($db, $parent);
                $new = cafe_account_insert($db, $fields + ['status' => $place['status'], 'owner' => $place['owner'], 'email' => $place['email']], $parent);
                cms_admin_log('Added a location to cafe ' . $place['cafe_account_id']);
                return ['id' => $new];
            }
            $password = cafe_generate_password();
            $new = cafe_account_insert($db, $fields + ['status' => $status], null, $password, null, true);
            $row = cafe_admin_row($db, $new);
            cms_admin_log('Added cafe ' . $row['cafe_account_id']);
            return ['notice' => 'The café was added. Its ID is ' . $row['cafe_account_id'] . ' and its first password is ' . $password . ' - it is shown only once and has to be changed at the first login.'];
        }
        if ($action === 'password') {
            $row = cafe_admin_row($db, $id);
            if ($row['parent_id']) throw new DomainException('Only the café itself has a password.');
            $password = cafe_generate_password();
            cafe_account_set_password($db, $id, $password, true);
            cms_admin_log('Reset the password of cafe ' . $row['cafe_account_id']);
            return ['notice' => 'The new password of ' . $row['cafe_account_id'] . ' is ' . $password . ' - it is shown only once and has to be changed at the next login.'];
        }
        if ($action === 'delete') {
            $row = cafe_admin_row($db, $id);
            cafe_account_delete($db, $id);
            cms_admin_log('Deleted cafe ' . $row['cafe_account_id']);
            return null;
        }
        if ($action === 'pc_toggle' || $action === 'pc_delete') {
            $db->prepare($action === 'pc_delete' ? 'DELETE FROM cafe_pcs WHERE id = ?' : 'UPDATE cafe_pcs SET enabled = 1 - enabled WHERE id = ?')->execute([$id]);
            cms_admin_log(($action === 'pc_delete' ? 'Deleted' : 'Switched') . ' cafe PC ' . $id);
            return cafe_admin_places($db, (int)($_POST['cafe'] ?? 0));
        }
        throw new DomainException('Unknown action.');
    });
}
if (isset($_GET['load']) || isset($_GET['places'])) {
    header('Content-Type: application/json');
    try {
        echo json_encode(isset($_GET['load']) ? cafe_admin_row($db, (int)$_GET['load']) : cafe_admin_places($db, (int)$_GET['places']), JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (DomainException $e) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$status = isset(CAFE_ADMIN_STATUS[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$where = ['a.parent_id IS NULL'];
$values = [];
if ($status !== '') { $where[] = 'a.status = ?'; $values[] = $status; }
if ($search !== '') {
    $where[] = '(a.name LIKE ? OR a.cafe_account_id LIKE ? OR a.email LIKE ? OR a.city LIKE ?)';
    array_push($values, ...array_fill(0, 4, '%' . addcslashes($search, '%_\\') . '%'));
}
$where = implode(' AND ', $where);
$stmt = $db->prepare("SELECT COUNT(*) FROM cafe_accounts a WHERE $where");
$stmt->execute($values);
$perPage = 25;
$pages = max(1, (int)ceil((int)$stmt->fetchColumn() / $perPage));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$stmt = $db->prepare("SELECT a.id, a.cafe_account_id, a.name, a.city, a.country, a.status, a.seats, a.remaining_minutes, a.directory, a.registration_id,
    (SELECT COUNT(*) FROM cafe_accounts l WHERE l.id = a.id OR l.parent_id = a.id) AS places,
    (SELECT COUNT(*) FROM cafe_pcs p JOIN cafe_accounts l ON l.id = p.location_id WHERE l.id = a.id OR l.parent_id = a.id) AS pcs
    FROM cafe_accounts a WHERE $where ORDER BY a.status = 'Pending' DESC, a.name, a.id LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($values);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$h = static fn($text): string => htmlspecialchars((string)$text);
require_once __DIR__ . '/admin_header.php';
echo cms_admin_popup_assets();
?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<style>
#cafePopup-box, .cafe-popup .cms-popup-box{max-width:860px}
.cafe-fields{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
.cafe-popup table{width:100%;border-collapse:collapse;margin-bottom:12px;background:#fff}
.cafe-popup :is(th,td){border:1px solid #ccc;padding:5px 8px;text-align:left;color:#222;background:#fff}
.cafe-popup th{background:#e4e4e4}
</style>
<h2>Caf&eacute; Accounts</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">The caf&eacute;s that can log in on the caf&eacute; site, with their locations and PCs. Caf&eacute;s that want to be listed appear in the <a href="cafe_directory.php">Caf&eacute; Directory</a> by themselves. New requests are under <a href="cafe_signups.php">Cafe Signup Requests</a>.</p>
<p id="message" role="status" style="font-weight:bold"></p>
<form method="get" style="margin-bottom:12px">
<input type="text" name="q" value="<?php echo $h($search); ?>" placeholder="Name, ID, mail or city" aria-label="Search" style="padding:6px;width:260px">
<select name="status" aria-label="Status" style="padding:6px"><option value="">Every status</option><?php foreach (CAFE_ADMIN_STATUS as $key => $label): ?><option value="<?php echo $key; ?>"<?php echo $key === $status ? ' selected' : ''; ?>><?php echo $label; ?></option><?php endforeach; ?></select>
<button type="submit" class="btn btn-primary btn-small">Search</button>
<button type="button" class="btn btn-primary btn-small" id="addCafe" style="margin-left:20px">Add Caf&eacute;</button>
</form>
<table class="data-table">
<tr><th>Caf&eacute; ID</th><th>Name</th><th>City</th><th>Status</th><th>Seats</th><th>Hours left</th><th>Locations</th><th>PCs</th><th>In directory</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?>
<tr data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo $h($r['name']); ?>">
<td><?php echo $r['registration_id'] ? '<a href="cafe_signup_view.php?id=' . (int)$r['registration_id'] . '" title="Signup request">' . $h($r['cafe_account_id']) . '</a>' : $h($r['cafe_account_id']); ?></td>
<td><?php echo $h($r['name']); ?></td><td><?php echo $h(implode(', ', array_filter([$r['city'], $r['country']]))); ?></td><td><?php echo CAFE_ADMIN_STATUS[$r['status']] ?? $h($r['status']); ?></td>
<td><?php echo (int)$r['seats']; ?></td><td><?php echo round($r['remaining_minutes'] / 60, 1); ?></td><td><?php echo (int)$r['places']; ?></td><td><?php echo (int)$r['pcs']; ?></td><td><?php echo $r['directory'] ? ($r['status'] === 'Active' ? 'Yes' : 'When active') : 'No'; ?></td>
<td style="white-space:nowrap"><button type="button" class="btn btn-primary btn-small edit">Edit</button> <button type="button" class="btn btn-primary btn-small places">Locations &amp; PCs</button> <button type="button" class="btn btn-danger btn-small delete">Delete</button></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="10">There are no caf&eacute;s here yet.</td></tr><?php endif; ?>
</table>
<?php echo cms_admin_pagination($page, $pages, array_filter(['q' => $search, 'status' => $status], 'strlen')); ?>
<template id="cafePopup"><div class="cms-popup cafe-popup" role="dialog" aria-modal="true" aria-labelledby="cafeTitle"><div class="cms-popup-box">
<h3 id="cafeTitle"></h3>
<form><input type="hidden" name="id"><input type="hidden" name="parent_id"><input type="hidden" name="action" value="save">
<div class="cafe-fields">
<?php foreach (['name' => 'Name', 'owner' => 'Owner', 'email' => 'Mail address', 'phone' => 'Phone', 'address1' => 'Address', 'address2' => 'Address, second line', 'city' => 'City', 'state' => 'State / province', 'postal_code' => 'Postal code'] as $key => $label): ?>
<label><?php echo $label; ?> <input type="text" name="<?php echo $key; ?>" maxlength="255"<?php echo $key === 'name' ? ' required' : ''; ?>></label>
<?php endforeach; ?>
<label>Country <select name="country"><?php foreach (cafe_country_list($db) as $code => $name): ?><option value="<?php echo $h($code); ?>"><?php echo $h($name); ?></option><?php endforeach; ?></select></label>
<label>Website <input type="text" name="url" maxlength="255" placeholder="http://"></label>
<label class="own">Status <select name="status"><?php foreach (CAFE_ADMIN_STATUS as $key => $label): ?><option value="<?php echo $key; ?>"><?php echo $label; ?></option><?php endforeach; ?></select></label>
<label class="own">Seats <input type="number" name="seats" min="0" value="0"></label>
<label class="own">Prepaid hours left <input type="number" name="hours" min="0" step="0.1" value="0"></label>
<label class="own">Licence expires <input type="date" name="expiration"></label>
<?php foreach (['contact_email' => 'Contact mail', 'contact_phone' => 'Contact phone', 'tech_name' => 'Technical contact', 'tech_email' => 'Technical mail', 'tech_phone' => 'Technical phone'] as $key => $label): ?>
<label><?php echo $label; ?> <input type="text" name="<?php echo $key; ?>" maxlength="255"></label>
<?php endforeach; ?>
</div>
<label><input type="checkbox" name="directory" value="1"> Show in the caf&eacute; directory</label>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit">Save</button> <button type="button" class="reset">Reset password</button> <button type="button" class="cms-popup-close">Cancel</button></p>
</form></div></div></template>
<template id="placesPopup"><div class="cms-popup cafe-popup" role="dialog" aria-modal="true" aria-labelledby="placesTitle"><div class="cms-popup-box">
<h3 id="placesTitle"></h3>
<h3>Locations</h3><table><thead><tr><th>ID</th><th>Name</th><th>Address</th><th>In directory</th><th>Actions</th></tr></thead><tbody class="list"></tbody></table>
<p><button type="button" class="add-place">Add location</button></p>
<h3>PCs</h3><table><thead><tr><th>Location</th><th>Name</th><th>IP</th><th>MAC</th><th>Certificate</th><th>Enabled</th><th>Actions</th></tr></thead><tbody class="pcs"></tbody></table>
<p class="cms-popup-message" role="alert"></p>
<p><button type="button" class="cms-popup-close">Close</button></p>
</div></div></template>
</div>
<script>
$(function () {
    var token = <?php echo json_encode(cms_get_csrf_token()); ?>, edit = adminPopup('cafePopup'), places = adminPopup('placesPopup'), $form = edit.$.find('form'), $message = $('#message'), cafe = 0, cafeName = '';
    try { var kept = sessionStorage.getItem('cafeNotice'); if (kept) { $message.css('color', '#1d6b1d').text(kept); sessionStorage.removeItem('cafeNotice'); } } catch (e) {}
    function reload(answer) { if (answer && answer.notice) try { sessionStorage.setItem('cafeNotice', answer.notice); } catch (e) { alert(answer.notice); } location.reload(); }
    function open(row, parent) {
        $form[0].reset();
        $('#cafeTitle').text(row ? 'Edit ' + row.cafe_account_id : parent ? 'Add location' : 'Add café');
        $form.find('[name=id],[name=parent_id]').val('');
        var place = parent || row && row.parent_id;
        if (row) $.each(row, function (key, value) { $form.find('[name=' + key + ']').not('[type=checkbox]').val(value === null ? '' : value); });
        $form.find('[name=parent_id]').val(place || '');
        $form.find('[name=directory]').prop('checked', !!row && Number(row.directory) === 1);
        $form.find('[name=hours]').val(row ? Math.round(row.remaining_minutes / 6) / 10 : 0);
        // A location has the café's status, time and login.
        $form.find('.own').toggle(!place);
        $form.find('.reset').toggle(!!row && !place);
        places.close();
        edit.open();
    }
    function load(id) { $.getJSON('cafe_accounts.php', { load: id }).done(function (row) { open(row); }).fail(function (xhr) { adminSay($message.css('color', '#a00000'), (xhr.responseJSON && xhr.responseJSON.message) || window.CMS_POPUP_FAILED); }); }
    function button(text, name) { return $('<button type="button">').text(text).addClass(name); }
    function cells(values) { return values.map(function (value) { return value instanceof $ ? $('<td>').append(value) : $('<td>').text(value); }); }
    function show(answer) {
        var names = {}, $list = places.$.find('.list').empty(), $pcs = places.$.find('.pcs').empty();
        answer.places.forEach(function (row) {
            names[row.id] = row.name;
            var buttons = $('<span>').append(button('Edit', 'edit-place'), row.parent_id ? button('Delete', 'delete-place') : null);
            $('<tr>').data('id', row.id).data('name', row.name).append(cells([row.cafe_account_id, row.name + (row.parent_id ? '' : ' (main)'), [row.address1, row.city, row.country].filter(Boolean).join(', '), Number(row.directory) ? 'Yes' : 'No', buttons])).appendTo($list);
        });
        answer.pcs.forEach(function (row) {
            $('<tr>').data('id', row.id).append(cells([names[row.location_id], row.name, row.ip_address, row.mac_address, Number(row.has_cert) ? 'Yes' : 'No', Number(row.enabled) ? 'Yes' : 'No',
                $('<span>').append(button(Number(row.enabled) ? 'Disable' : 'Enable', 'toggle-pc'), button('Delete', 'delete-pc'))])).appendTo($pcs);
        });
        if (!answer.pcs.length) $pcs.append('<tr><td colspan="7">No PCs are registered.</td></tr>');
    }
    function pc(action) { return function () {
        if (action === 'pc_delete' && !confirm('Delete this PC?')) return;
        adminPost('cafe_accounts.php', { action: action, id: $(this).closest('tr').data('id'), cafe: cafe }, token, places.$.find('.cms-popup-message')).done(show);
    }; }
    $('#addCafe').on('click', function () { open(null); });
    $('.data-table').on('click', '.edit', function () { load($(this).closest('tr').data('id')); });
    $('.data-table').on('click', '.places', function () {
        cafe = $(this).closest('tr').data('id');
        cafeName = $(this).closest('tr').data('name');
        $.getJSON('cafe_accounts.php', { places: cafe }).done(function (answer) { $('#placesTitle').text(cafeName); show(answer); places.open(); });
    });
    $('.data-table').on('click', '.delete', function () {
        var $tr = $(this).closest('tr');
        if (confirm('Delete "' + $tr.data('name') + '" with all its locations, PCs and usage? The signup request stays.')) adminPost('cafe_accounts.php', { action: 'delete', id: $tr.data('id') }, token, $message.css('color', '#a00000')).done(reload);
    });
    places.$.on('click', '.edit-place', function () { load($(this).closest('tr').data('id')); });
    places.$.on('click', '.delete-place', function () {
        var $tr = $(this).closest('tr');
        if (confirm('Delete the location "' + $tr.data('name') + '" with its PCs?')) adminPost('cafe_accounts.php', { action: 'delete', id: $tr.data('id') }, token, places.$.find('.cms-popup-message')).done(reload);
    });
    places.$.on('click', '.add-place', function () { open(null, cafe); });
    places.$.on('click', '.toggle-pc', pc('pc_toggle'));
    places.$.on('click', '.delete-pc', pc('pc_delete'));
    $form.on('submit', function (e) { e.preventDefault(); adminPost('cafe_accounts.php', $form.serialize(), token, edit.$.find('.cms-popup-message')).done(reload); });
    $form.find('.reset').on('click', function () {
        if (confirm('Give this café a new password? The old one stops working right away.')) adminPost('cafe_accounts.php', { action: 'password', id: $form.find('[name=id]').val() }, token, edit.$.find('.cms-popup-message')).done(reload);
    });
    var wanted = /[?&]edit=(\d+)/.exec(location.search);
    if (wanted) load(wanted[1]);
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
