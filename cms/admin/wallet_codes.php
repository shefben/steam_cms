<?php
/**
 * Steam Wallet codes: made here, redeemed on the store's
 * account/redeemwalletcode/ page (2010+ themes, cms/steam_store.php).
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
require_once dirname(__DIR__) . '/steam_store.php';
cms_require_permission('manage_store');
steam_store_ensure_schema();
$db = cms_get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Your session expired. Reload the page and try again.']);
        exit;
    }
    $out = ['success' => true];
    if (($_POST['action'] ?? '') === 'create') {
        $cents = (int)round(100 * (float)($_POST['amount'] ?? 0));
        $count = (int)($_POST['count'] ?? 1);
        if ($cents < 1 || $cents > 100000 || $count < 1 || $count > 100) {
            $out = ['success' => false, 'error' => 'Enter an amount from $0.01 to $1000 and a number of codes from 1 to 100.'];
        }
        for ($i = 0; $out['success'] && $i < $count; $i++) {
            steam_wallet_code_new($cents);
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        // a redeemed code stays: it is part of the account's history
        $db->prepare('DELETE FROM store_wallet_codes WHERE id = ? AND redeemed_by IS NULL')->execute([(int)($_POST['id'] ?? 0)]);
    } else {
        $out = ['success' => false, 'error' => 'Unknown action.'];
    }
    echo json_encode($out);
    exit;
}

require_once 'admin_header.php';
$page = max(1, (int)($_GET['page'] ?? 1));
$pages = max(1, (int)ceil($db->query('SELECT COUNT(*) FROM store_wallet_codes')->fetchColumn() / 50));
$rows = $db->query('SELECT c.*, u.UniqueUserName AS account FROM store_wallet_codes c LEFT JOIN ' . steam_t('userregistry') . ' u ON u.UniqueID = c.redeemed_by
    ORDER BY c.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50))->fetchAll(PDO::FETCH_ASSOC);
?>
<h2>Steam Wallet Codes</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Codes add money to a Steam account's wallet. Users enter them on the store under Account &gt; Redeem a Steam Wallet Code (2010 and later themes).</p>
<form id="wallet-new" data-csrf="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>" style="margin-bottom:15px;">
    <label>Amount in USD <input type="number" name="amount" value="20" min="0.01" max="1000" step="0.01" style="width:90px;"></label>
    <label>Number of codes <input type="number" name="count" value="1" min="1" max="100" style="width:70px;"></label>
    <button type="submit" class="btn btn-primary">Create</button> <span id="wallet-msg" style="color:#b00;"></span>
</form>
<table class="data-table">
<thead><tr><th>Code</th><th>Amount</th><th>Created</th><th>Redeemed by</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr><td><code><?php echo htmlspecialchars($r['code']); ?></code></td><td><?php echo steam_money((int)$r['amount']); ?></td><td><?php echo htmlspecialchars($r['created']); ?></td>
<td><?php echo $r['redeemed_by'] ? htmlspecialchars(($r['account'] ?? '#' . $r['redeemed_by']) . ', ' . $r['redeemed']) : 'not yet'; ?></td>
<td><?php if (!$r['redeemed_by']): ?><button type="button" class="btn btn-danger btn-small" data-delete="<?php echo (int)$r['id']; ?>">Delete</button><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">No codes yet.</td></tr><?php endif; ?>
</tbody>
</table>
<div class="pagination" style="margin-top:15px;">
<?php if ($page > 1) echo '<a href="?page=' . ($page - 1) . '">&laquo; Prev</a> ';
for ($i = max(1, $page - 5); $i <= $page; $i++) echo $i === $page ? "<strong>$i</strong> " : "<a href=\"?page=$i\">$i</a> ";
if ($page < $pages - 5) echo '... ';
for ($i = max($page + 1, $pages - 4); $i <= $pages; $i++) echo "<a href=\"?page=$i\">$i</a> ";
if ($page < $pages) echo '<a href="?page=' . ($page + 1) . '">Next &raquo;</a>'; ?>
</div>
<script>
(function () {
    var form = document.getElementById('wallet-new'), msg = document.getElementById('wallet-msg');
    function send(data) {
        data.append('csrf_token', form.getAttribute('data-csrf'));
        fetch('wallet_codes.php', {method: 'POST', body: data, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (r) {
            if (!r.success) { msg.textContent = r.error; return; }
            // only the list is refreshed, not the page
            return fetch(location.href, {credentials: 'same-origin'}).then(function (r) { return r.text(); }).then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html');
                document.querySelector('.data-table').innerHTML = fresh.querySelector('.data-table').innerHTML;
                msg.textContent = '';
            });
        }).catch(function () { msg.textContent = 'The server did not answer.'; });
    }
    form.addEventListener('submit', function (e) { e.preventDefault(); var d = new FormData(form); d.append('action', 'create'); send(d); });
    document.addEventListener('click', function (e) {
        var id = e.target.getAttribute && e.target.getAttribute('data-delete');
        if (id) { var d = new FormData(); d.append('action', 'delete'); d.append('id', id); send(d); }
    });
})();
</script>
<?php require_once 'admin_footer.php'; ?>
