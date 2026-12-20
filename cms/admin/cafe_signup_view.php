<?php
/**
 * One café signup request, and the café account it opened.
 *
 * Both signup forms open a working café-site account at once (see
 * cms/cafe_accounts.php); this page is where an operator reviews it.
 * Accept / Deny / Reset password act on that account over AJAX:
 *   accept  -> status Active, the café can log in
 *   deny    -> status Closed, logins refused and open sessions ended
 *   reset   -> new temporary password, shown once, changed at next login
 * Requests filed before accounts existed get one with "Open account".
 * (The id is $reg_id because admin_header.php sets its own $id.)
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
require_once dirname(__DIR__) . '/cafe_accounts.php';
cms_require_permission('manage_signups');
$db = cms_get_db();
cafe_accounts_ensure_schema($db);

$reg_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM ccafe_registration WHERE id=?');
$stmt->execute([$reg_id]);
$entry = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!$entry) {
        echo json_encode(['success' => false, 'error' => 'Signup not found.']);
        exit;
    }
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Your session expired. Reload the page and try again.']);
        exit;
    }
    $account = cafe_account_for_registration($db, $reg_id);
    $action  = (string)($_POST['action'] ?? '');
    $out     = ['success' => true];
    try {
        if ($action === 'open') {
            if ($account) {
                throw new RuntimeException('This signup already has an account.');
            }
            $owner = trim($entry['firstname'] . ' ' . $entry['lastname']);
            $password = cafe_generate_password();
            $acct_id = cafe_account_insert($db, [
                'name' => (string)$entry['company'], 'owner' => $owner, 'email' => (string)$entry['email'],
                'address1' => (string)$entry['address1'], 'address2' => (string)$entry['address2'],
                'city' => (string)$entry['city'], 'state' => (string)$entry['state'],
                'postal_code' => (string)$entry['zip'], 'country' => (string)$entry['country'],
                'phone' => (string)$entry['phone'], 'contact_email' => (string)$entry['email'],
                'contact_phone' => (string)$entry['phone'], 'contact_fax' => (string)$entry['fax'],
                'tech_email' => (string)$entry['contact_email'], 'seats' => (int)$entry['seats'],
                'directory' => in_array(strtolower((string)$entry['directory']), ['1', 'yes', 'on', 'true'], true) ? 1 : 0,
            ], null, $password, $reg_id, true);
            $out['password'] = $password;
            $account = $db->query('SELECT * FROM cafe_accounts WHERE id=' . (int)$acct_id)->fetch(PDO::FETCH_ASSOC);
        } elseif (!$account) {
            throw new RuntimeException('This signup has no café account yet.');
        } elseif ($action === 'accept' || $action === 'deny') {
            $closed = $action === 'deny';
            $db->prepare('UPDATE cafe_accounts SET status=?, closed=? WHERE id=? OR parent_id=?')
               ->execute([$closed ? 'Closed' : 'Active', $closed ? date('Y-m-d H:i:s') : null, $account['id'], $account['id']]);
            if ($closed) {
                $db->prepare('DELETE FROM cafe_sessions WHERE account_id=?')->execute([$account['id']]);
            }
            $account['status'] = $closed ? 'Closed' : 'Active';
        } elseif ($action === 'reset') {
            $password = cafe_generate_password();
            cafe_account_set_password($db, (int)$account['id'], $password, true);
            $out['password'] = $password;
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
    $out['cafe_account_id'] = $account['cafe_account_id'];
    $out['status'] = $account['status'];
    echo json_encode($out);
    exit;
}

require_once 'admin_header.php';
if (!$entry) {
    echo 'Entry not found';
    include 'admin_footer.php';
    exit;
}
$account = cafe_account_for_registration($db, $reg_id);
$locations = $pcs = 0;
if ($account) {
    $q = $db->prepare('SELECT COUNT(*) FROM cafe_accounts WHERE id=? OR parent_id=?');
    $q->execute([$account['id'], $account['id']]);
    $locations = (int)$q->fetchColumn();
    $q = $db->prepare('SELECT COUNT(*) FROM cafe_pcs p JOIN cafe_accounts a ON a.id=p.location_id WHERE a.id=? OR a.parent_id=?');
    $q->execute([$account['id'], $account['id']]);
    $pcs = (int)$q->fetchColumn();
}
$csrf = cms_get_csrf_token();
?>
<h2>Cafe Signup Detail</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">View details of a submitted Internet Cafe sign-up application and manage the caf&eacute; account it opened.</p>

<h3>Caf&eacute; Account</h3>
<div id="cafe-account" data-id="<?php echo $reg_id; ?>" data-csrf="<?php echo htmlspecialchars($csrf); ?>">
<?php if ($account): ?>
<table class="data-table">
<tr><th>Caf&eacute; ID</th><td id="acct-cafe-id"><?php echo htmlspecialchars($account['cafe_account_id']); ?></td></tr>
<tr><th>Status</th><td id="acct-status"><?php echo htmlspecialchars($account['status']); ?></td></tr>
<tr><th>Password</th><td><?php echo $account['password_changed'] ? 'Set by the caf&eacute; on ' . htmlspecialchars($account['password_changed']) : 'Temporary &mdash; must be changed at next login'; ?></td></tr>
<tr><th>Seats</th><td><?php echo (int)$account['seats']; ?></td></tr>
<tr><th>Locations</th><td><?php echo $locations; ?></td></tr>
<tr><th>Registered PCs</th><td><?php echo $pcs; ?></td></tr>
</table>
<p>
<button type="button" class="cafe-action" data-action="accept">Accept (activate)</button>
<button type="button" class="cafe-action" data-action="deny">Deny (close account)</button>
<button type="button" class="cafe-action" data-action="reset">Reset password</button>
</p>
<?php else: ?>
<p>This signup was filed before caf&eacute; accounts were kept here, so it has no account yet.</p>
<p><button type="button" class="cafe-action" data-action="open">Open account</button></p>
<?php endif; ?>
<p id="acct-message" style="font-weight:bold;"></p>
</div>

<h3>Signup</h3>
<table>
<?php foreach ($entry as $k => $v): ?>
<tr><th><?php echo htmlspecialchars($k); ?></th><td><?php echo htmlspecialchars((string)$v); ?></td></tr>
<?php endforeach; ?>
</table>
<p><a href="cafe_signups.php">Back</a></p>
<script>
$(function () {
    var box = $('#cafe-account');
    $('.cafe-action').on('click', function () {
        var action = $(this).data('action');
        if (action === 'deny' && !confirm('Close this café account? It will no longer be able to log in.')) {
            return;
        }
        $.post('cafe_signup_view.php', {
            id: box.data('id'), csrf_token: box.data('csrf'), action: action
        }, null, 'json').done(function (r) {
            var msg = $('#acct-message');
            if (!r.success) {
                msg.css('color', '#c00').text(r.error);
                return;
            }
            if (action === 'open') {
                // The panel changes shape; show the password before reloading.
                alert('Account ' + r.cafe_account_id + ' opened. Temporary password: ' + r.password);
                location.reload();
                return;
            }
            $('#acct-status').text(r.status);
            msg.css('color', '#080').text(r.password
                ? 'New temporary password for ' + r.cafe_account_id + ': ' + r.password + ' (shown once; the café must change it at next login)'
                : 'Account ' + r.cafe_account_id + ' is now ' + r.status + '.');
        }).fail(function () {
            $('#acct-message').css('color', '#c00').text('The request failed.');
        });
    });
});
</script>
<?php include 'admin_footer.php'; ?>
