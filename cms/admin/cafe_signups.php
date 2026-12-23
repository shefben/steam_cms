<?php
/**
 * Café signup requests. New ones wait here for Approve / Deny (both handled by
 * cafe_signup_view.php) unless automatic approval is switched on.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
require_once dirname(__DIR__) . '/cafe_accounts.php';
cms_require_permission('manage_signups');
$db = cms_get_db();
cafe_accounts_ensure_schema($db);

// AJAX: the automatic approval setting, and accepting everything that waits.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Your session expired. Reload the page and try again.']);
        exit;
    }
    $action = (string)($_POST['action'] ?? '');
    $out = ['success' => true];
    if ($action === 'auto') {
        cms_set_setting('cafe_auto_approve', ($_POST['value'] ?? '') === '1' ? '1' : '0');
    } elseif ($action === 'approve_all') {
        $waiting = $db->query("SELECT id FROM cafe_accounts WHERE status = 'Pending' AND parent_id IS NULL")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($waiting as $account_id) {
            cafe_account_set_status($db, (int)$account_id, 'Active');
        }
        $out['count'] = count($waiting);
    } else {
        $out = ['success' => false, 'error' => 'Unknown action.'];
    }
    echo json_encode($out);
    exit;
}

require_once 'admin_header.php';
if(isset($_GET['delete'])){
    $id=(int)$_GET['delete'];
    // An account that was never accepted goes with its request: nobody could approve it any more.
    $db->prepare("DELETE FROM cafe_accounts WHERE registration_id=? AND status='Pending'")->execute([$id]);
    $db->prepare('DELETE FROM ccafe_registration WHERE id=?')->execute([$id]);
    header('Location: cafe_signups.php');
    exit;
}
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;
$total = (int)$db->query('SELECT COUNT(*) FROM ccafe_registration')->fetchColumn();
$pages = max(1, ceil($total / $limit));

// The café account each request opened (cms/cafe_accounts.php), if any.
$rows=$db->query("SELECT r.id,r.company,r.firstname,r.lastname,r.state,r.email,r.created,a.cafe_account_id,a.status
    FROM ccafe_registration r LEFT JOIN cafe_accounts a ON a.registration_id=r.id AND a.parent_id IS NULL
    ORDER BY (a.status <=> 'Pending') DESC, r.created DESC LIMIT $limit OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);

ob_start();
echo '<div class="pagination" style="margin-top:15px; margin-bottom:15px;">';
if ($page > 1) echo '<a href="?page='.($page-1).'">&laquo; Prev</a> ';
for($i=max(1, $page-3); $i<=min($pages, $page+3); $i++) {
    if ($i == $page) echo '<strong>'.$i.'</strong> ';
    else echo '<a href="?page='.$i.'">'.$i.'</a> ';
}
if ($page < $pages) echo '<a href="?page='.($page+1).'">Next &raquo;</a>';
echo '</div>';
$paginationHtml = ob_get_clean();
$waitingCount = (int)$db->query("SELECT COUNT(*) FROM cafe_accounts WHERE status = 'Pending' AND parent_id IS NULL")->fetchColumn();
$auto = cafe_auto_approve($db);
?>
<h2>Cafe Signups</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Review and manage incoming Internet Cafe sign-up applications.</p>
<div id="cafe-approval" data-csrf="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>" style="margin-bottom:15px;">
<p><label><input type="checkbox" id="cafe-auto"<?php if ($auto) echo ' checked'; ?>> <strong>Approve all new signups automatically</strong></label><br>
<small>Off: a caf&eacute; can't log in until you approve it here. On: every new caf&eacute; can log in right away. Requests already waiting are not changed.</small></p>
<?php if ($waitingCount): ?>
<p><strong><?php echo $waitingCount; ?></strong> waiting for approval. <button type="button" id="cafe-approve-all">Approve all waiting</button></p>
<?php endif; ?>
<p id="cafe-message" style="font-weight:bold;"></p>
</div>
<table class="data-table">
<tr><th>Company</th><th>Caf&eacute; ID</th><th>Status</th><th>Date</th><th>State</th><th>Email</th><th>Actions</th></tr>
<?php foreach($rows as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['company']); ?></td>
<td><?php echo $r['cafe_account_id'] ? htmlspecialchars($r['cafe_account_id']) : '&mdash;'; ?></td>
<td class="cafe-status"><?php echo $r['status'] ? htmlspecialchars($r['status'] === 'Closed' ? 'Denied / closed' : $r['status']) : '&mdash;'; ?></td>
<td><?php echo htmlspecialchars($r['created']); ?></td>
<td><?php echo htmlspecialchars($r['state']); ?></td>
<td><?php echo htmlspecialchars($r['email']); ?></td>
<td>
<?php if ($r['status'] === 'Pending'): ?>
    <span class="cafe-decide"><button type="button" data-id="<?php echo $r['id']; ?>" data-action="accept">Approve</button>
    <button type="button" data-id="<?php echo $r['id']; ?>" data-action="deny">Deny</button> |</span>
<?php endif; ?>
    <a href="cafe_signup_view.php?id=<?php echo $r['id']; ?>">View</a> |
    <a href="cafe_signup_edit.php?id=<?php echo $r['id']; ?>">Edit</a> |
    <a href="?delete=<?php echo $r['id']; ?>" onclick="return confirm('Delete?');">Remove</a>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php echo $paginationHtml; ?>
<script>
$(function () {
    var csrf = $('#cafe-approval').data('csrf');
    function say(ok, text) { $('#cafe-message').css('color', ok ? '#080' : '#c00').text(text); }
    function send(url, data, done, undo) {
        data.csrf_token = csrf;
        $.post(url, data, null, 'json').done(function (r) {
            if (r.success) { done(r); } else { say(false, r.error); if (undo) { undo(); } }
        }).fail(function () { say(false, 'The request failed.'); if (undo) { undo(); } });
    }
    $('#cafe-auto').on('change', function () {
        var box = this;
        send('cafe_signups.php', {action: 'auto', value: box.checked ? 1 : 0}, function () {
            say(true, box.checked ? 'New signups are now approved automatically.' : 'New signups now wait for your approval.');
        }, function () { box.checked = !box.checked; });
    });
    $('#cafe-approve-all').on('click', function () {
        send('cafe_signups.php', {action: 'approve_all'}, function () { location.reload(); });
    });
    $('.cafe-decide button').on('click', function () {
        var b = $(this), row = b.closest('tr');
        send('cafe_signup_view.php', {id: b.data('id'), action: b.data('action')}, function (r) {
            row.find('.cafe-status').text(r.status === 'Closed' ? 'Denied / closed' : r.status);
            row.find('.cafe-decide').remove();
            say(true, r.cafe_account_id + (r.status === 'Closed' ? ' was denied.' : ' was approved and can log in now.'));
        });
    });
});
</script>
<?php include 'admin_footer.php'; ?>
