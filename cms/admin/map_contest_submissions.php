<?php
/**
 * Half-Life 2: Deathmatch Map Making Contest: submitted entries.
 *  - Open / close the contest (setting MapContest: 1 = closed, the public page
 *    then shows the "judging has begun" notice).
 *  - List entries (25 per page), view one (map_contest_view.php), delete one
 *    (confirmation modal; removes its files from private storage).
 * Changes are AJAX (JSON) with the admin CSRF token.
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../map_contest.php';

$db = cms_get_db();
const MC_ADMIN_PER_PAGE = 25;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mc_action'])) {
    header('Content-Type: application/json');
    $fail = static function (string $msg, int $code = 400) {
        http_response_code($code);
        echo json_encode(['ok' => false, 'message' => $msg]);
        exit;
    };
    if (!cms_has_permission('manage_pages')) {
        $fail('Access denied.', 403);
    }
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        $fail('Invalid CSRF token.');
    }
    switch ($_POST['mc_action']) {
        case 'set_closed':
            $closed = ($_POST['closed'] ?? '') === '1';
            cms_set_setting('MapContest', $closed ? '1' : '0');
            cms_mc_clear_page_cache();
            echo json_encode(['ok' => true, 'message' => $closed ? 'Contest closed: the page now shows the judging notice.' : 'Contest open: the entry form is back.']);
            exit;
        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            $st = $db->prepare('DELETE FROM map_contest_entries WHERE id = ?');
            $st->execute([$id]);
            if (!$st->rowCount()) {
                $fail('Entry not found.', 404);
            }
            cms_mc_remove_dir(cms_mc_storage() . '/' . $id);
            echo json_encode(['ok' => true, 'message' => 'Entry deleted.']);
            exit;
    }
    $fail('Unknown action.');
}

require_once 'admin_header.php';
cms_require_permission('manage_pages');

$closed = cms_get_setting('MapContest', '0') === '1';
$total = (int)$db->query('SELECT COUNT(*) FROM map_contest_entries')->fetchColumn();
$pages = max(1, (int)ceil($total / MC_ADMIN_PER_PAGE));
$page = min($pages, max(1, (int)($_GET['p'] ?? 1)));
$rows = $db->query('SELECT id, created, full_name, email, map_name, map_file FROM map_contest_entries ORDER BY created DESC, id DESC LIMIT '
    . MC_ADMIN_PER_PAGE . ' OFFSET ' . (($page - 1) * MC_ADMIN_PER_PAGE))->fetchAll(PDO::FETCH_ASSOC);
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);

/** Page links: the previous 5 pages, "...", then the last 5. */
function mc_admin_page_links(int $page, int $pages): array
{
    $show = array_merge(range(max(1, $page - 5), $page), range(max($page + 1, $pages - 4), $pages));
    $show = array_values(array_unique(array_filter($show, static fn($p) => $p >= 1 && $p <= $pages)));
    sort($show);
    $links = [];
    $prev = 0;
    foreach ($show as $p) {
        if ($prev && $p > $prev + 1) {
            $links[] = '...';
        }
        $links[] = $p;
        $prev = $p;
    }
    return $links;
}
?>
<h2>Map Contest Submissions</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">
    Entries to the Half-Life 2: Deathmatch Map Making Contest (<a href="<?php echo $h(cms_root_path()); ?>/index.php?area=map_contest" target="_blank">entry form</a>,
    <a href="<?php echo $h(cms_root_path()); ?>/index.php?area=map_contest_rules" target="_blank">rules</a>).
    Uploaded files are kept in private storage and can only be downloaded here.
</p>
<div id="mc-msg" style="display:none;margin-bottom:12px;padding:8px 12px;border-radius:4px;"></div>
<p><label><input type="checkbox" id="endContest" <?php echo $closed ? 'checked' : ''; ?>> End 2004/2005 Map Contest (show the "judging has begun" notice instead of the entry form)</label></p>

<table class="data-table">
<tr><th>Date</th><th>First &amp; Last Name</th><th>Email</th><th>Map Name</th><th>Map File</th><th>Actions</th></tr>
<?php if (!$rows): ?>
<tr><td colspan="6">No entries yet.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr id="mc-row-<?php echo (int)$r['id']; ?>">
<td><?php echo $h($r['created']); ?></td>
<td><?php echo $h($r['full_name']); ?></td>
<td><?php echo $h($r['email']); ?></td>
<td><?php echo $h($r['map_name']); ?></td>
<td><?php echo $r['map_file'] ? '<a href="map_contest_file.php?id=' . (int)$r['id'] . '&amp;f=map">Download</a>' : '&ndash;'; ?></td>
<td class="actions">
<a href="map_contest_view.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-primary btn-small">View</a>
<button type="button" class="btn btn-danger btn-small mc-delete" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo $h($r['full_name'] . ' - ' . $r['map_name']); ?>">Delete</button>
</td>
</tr>
<?php endforeach; ?>
</table>

<?php if ($pages > 1): ?>
<div class="pagination" style="margin-top:12px;">
<?php if ($page > 1): ?><a class="btn btn-small" href="?p=<?php echo $page - 1; ?>">&laquo; Prev</a><?php endif; ?>
<?php foreach (mc_admin_page_links($page, $pages) as $l): ?>
<?php if ($l === '...'): ?><span>...</span>
<?php elseif ($l === $page): ?><strong class="btn btn-small active"><?php echo $l; ?></strong>
<?php else: ?><a class="btn btn-small" href="?p=<?php echo $l; ?>"><?php echo $l; ?></a><?php endif; ?>
<?php endforeach; ?>
<?php if ($page < $pages): ?><a class="btn btn-small" href="?p=<?php echo $page + 1; ?>">Next &raquo;</a><?php endif; ?>
</div>
<?php endif; ?>

<div id="mc-delete-modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:1000;justify-content:center;align-items:center;" role="dialog" aria-modal="true">
<div class="modal" style="background:#fff;border-radius:8px;width:90%;max-width:460px;box-shadow:0 4px 12px rgba(0,0,0,0.3);color:#222;padding:20px;">
<h3 style="margin-top:0;">Delete entry?</h3>
<p>This permanently deletes the entry <strong id="mc-delete-name"></strong> and its uploaded map, source and screenshot files.</p>
<p style="text-align:right;margin-bottom:0;">
<button type="button" class="btn btn-secondary" id="mc-delete-cancel">Cancel</button>
<button type="button" class="btn btn-danger" id="mc-delete-confirm">Delete</button>
</p>
</div>
</div>

<script>
(function () {
    var csrf = <?php echo json_encode(cms_get_csrf_token()); ?>;
    var msg = document.getElementById('mc-msg');
    function notify(text, ok) {
        msg.textContent = text;
        msg.style.display = 'block';
        msg.style.background = ok ? '#e6f4ea' : '#fde8e8';
        msg.style.color = ok ? '#1e6b34' : '#8a1f1f';
    }
    function post(data) {
        data.csrf_token = csrf;
        return fetch('map_contest_submissions.php', {
            method: 'POST', body: new URLSearchParams(data),
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (r) { return r.json(); }).catch(function () { return {ok: false, message: 'Request failed.'}; });
    }

    document.getElementById('endContest').addEventListener('change', function () {
        var box = this;
        post({mc_action: 'set_closed', closed: box.checked ? '1' : '0'}).then(function (res) {
            if (!res.ok) { box.checked = !box.checked; }
            notify(res.message, res.ok);
        });
    });

    var modal = document.getElementById('mc-delete-modal'), pending = null;
    function closeModal() { modal.style.display = 'none'; pending = null; }
    document.querySelectorAll('.mc-delete').forEach(function (b) {
        b.addEventListener('click', function () {
            pending = b.getAttribute('data-id');
            document.getElementById('mc-delete-name').textContent = b.getAttribute('data-name');
            modal.style.display = 'flex';
        });
    });
    modal.addEventListener('click', function (e) { if (e.target === modal) { closeModal(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); } });
    document.getElementById('mc-delete-cancel').addEventListener('click', closeModal);
    document.getElementById('mc-delete-confirm').addEventListener('click', function () {
        var id = pending;
        closeModal();
        post({mc_action: 'delete', id: id}).then(function (res) {
            if (res.ok) {
                var row = document.getElementById('mc-row-' + id);
                if (row) { row.remove(); }
            }
            notify(res.message, res.ok);
        });
    });
})();
</script>
<?php include 'admin_footer.php'; ?>
