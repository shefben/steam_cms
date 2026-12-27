<?php
/** Promotion codes of the café site's signup (cafe/discount.php), kept in cafe_discounts. */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_signups']);
require_once __DIR__ . '/../cafe_accounts.php';
require_once __DIR__ . '/admin_popup.php';
$db = cms_get_db();
cafe_accounts_ensure_schema($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_answer(function () use ($db): ?array {
        $old = mb_strtolower(trim((string)($_POST['old'] ?? '')));
        if (isset($_POST['delete'])) {
            $db->prepare('DELETE FROM cafe_discounts WHERE code = ?')->execute([$old]);
            cms_admin_log('Deleted cafe discount code ' . $old);
            return null;
        }
        $code = mb_strtolower(trim((string)($_POST['code'] ?? '')));
        $percent = (string)($_POST['percent'] ?? '');
        if (!preg_match('/^[a-z0-9_-]{1,64}$/', $code)) throw new DomainException('A code needs 1 to 64 letters, digits, - or _.');
        if (!ctype_digit($percent) || $percent < 1 || $percent > 100) throw new DomainException('The discount must be between 1 and 100 percent.');
        $stmt = $db->prepare('SELECT 1 FROM cafe_discounts WHERE code = ? AND code <> ?');
        $stmt->execute([$code, $old]);
        if ($stmt->fetchColumn()) throw new DomainException('This code is there already.');
        $active = empty($_POST['active']) ? 0 : 1;
        if ($old !== '') {
            $db->prepare('UPDATE cafe_discounts SET code = ?, percent = ?, active = ? WHERE code = ?')->execute([$code, $percent, $active, $old]);
        } else {
            $db->prepare('INSERT INTO cafe_discounts (code, percent, active, created) VALUES (?, ?, ?, NOW())')->execute([$code, $percent, $active]);
        }
        cms_admin_log('Saved cafe discount code ' . $code);
        return null;
    });
}
$perPage = 25;
$pages = max(1, (int)ceil((int)$db->query('SELECT COUNT(*) FROM cafe_discounts')->fetchColumn() / $perPage));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows = $db->query("SELECT code, percent, active, created FROM cafe_discounts ORDER BY code LIMIT $perPage OFFSET " . ($page - 1) * $perPage)->fetchAll(PDO::FETCH_ASSOC);
require_once __DIR__ . '/admin_header.php';
echo cms_admin_popup_assets();
?>
<div style="width:100%">
<h2>Caf&eacute; Discount Codes</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Codes that a caf&eacute; can enter when it signs up on the caf&eacute; site.</p>
<p><button type="button" class="btn btn-primary" id="addCode">Add Code</button></p>
<p id="message" role="status" style="color:#a00000;font-weight:bold"></p>
<table class="data-table">
<tr><th>Code</th><th>Discount</th><th>Active</th><th>Created</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?>
<tr data-row="<?php echo htmlspecialchars(json_encode($r)); ?>"><td><code><?php echo htmlspecialchars($r['code']); ?></code></td><td><?php echo (int)$r['percent']; ?>%</td><td><?php echo $r['active'] ? 'Yes' : 'No'; ?></td><td><?php echo htmlspecialchars($r['created']); ?></td>
<td><button type="button" class="btn btn-primary btn-small edit">Edit</button> <button type="button" class="btn btn-danger btn-small delete">Delete</button></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">There are no codes yet.</td></tr><?php endif; ?>
</table>
<?php echo cms_admin_pagination($page, $pages); ?>
<template id="codePopup"><div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="codeTitle"><div class="cms-popup-box">
<h3 id="codeTitle"></h3>
<form><input type="hidden" name="old">
<label>Code <input type="text" name="code" maxlength="64" required></label>
<label>Discount in percent <input type="number" name="percent" min="1" max="100" required></label>
<label><input type="checkbox" name="active" value="1"> Active</label>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit">Save</button> <button type="button" class="cms-popup-close">Cancel</button></p></form>
</div></div></template>
</div>
<script>
$(function () {
    var token = <?php echo json_encode(cms_get_csrf_token()); ?>, popup = adminPopup('codePopup'), $form = popup.$.find('form');
    function reload() { location.reload(); }
    function open(row) {
        $('#codeTitle').text(row ? 'Edit code' : 'Add code');
        $form.find('[name=old],[name=code]').val(row ? row.code : '');
        $form.find('[name=percent]').val(row ? row.percent : '');
        $form.find('[name=active]').prop('checked', !row || Number(row.active) === 1);
        popup.open();
    }
    $('#addCode').on('click', function () { open(null); });
    $('.edit').on('click', function () { open($(this).closest('tr').data('row')); });
    $('.delete').on('click', function () {
        var row = $(this).closest('tr').data('row');
        if (confirm('Delete the code "' + row.code + '"?')) adminPost('cafe_discounts.php', { 'delete': 1, old: row.code }, token, $('#message')).done(reload);
    });
    $form.on('submit', function (e) { e.preventDefault(); adminPost('cafe_discounts.php', $form.serialize(), token, popup.$.find('.cms-popup-message')).done(reload); });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
