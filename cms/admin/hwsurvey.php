<?php
/**
 * Admin > Stats Management > Hardware Survey (2008+): the Steam Hardware
 * Survey pages (hwsurvey/, cms/hwsurvey.php).
 *
 *  - Data source shown on the site: Valve's official results or the server's
 *    own survey data (stmserver), how often server data is regenerated, and a
 *    "regenerate now" button.
 *  - Months: pick one, lock it (regeneration leaves it alone), publish it
 *    (can be the site's current survey), create a month (optionally copying
 *    another), delete it.
 *  - Categories: title, overview position, detail page and section title,
 *    vendor icons, item cap for server data.
 *  - Items of a month + category: add / edit in a modal, delete, drag to
 *    reorder, recalculate percentages from sample counts. Editing a server
 *    month locks it so the next regeneration does not overwrite the change.
 *
 * Every change is AJAX (JSON) and clears the survey pages from the page cache.
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../hwsurvey.php';

$db = cms_get_db();
const HWS_ADMIN_PER_PAGE = 25;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hws_action'])) {
    header('Content-Type: application/json');
    $fail = static function (string $msg, int $code = 400) {
        http_response_code($code);
        echo json_encode(['ok' => false, 'message' => $msg]);
        exit;
    };
    if (!cms_has_permission('manage_game_stats')) {
        $fail('Access denied.', 403);
    }
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        $fail('Invalid CSRF token.');
    }
    $int = static fn($k) => (int)($_POST[$k] ?? 0);
    $monthRow = static function (int $id) use ($db, $fail): array {
        $s = $db->prepare('SELECT * FROM hwsurvey_months WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: $fail('Unknown survey month.');
    };
    // Admin edits to server data must survive the next regeneration.
    $lockIfServer = static function (array $m) use ($db): bool {
        if ($m['source'] === 'server' && !$m['locked']) {
            $db->prepare('UPDATE hwsurvey_months SET locked = 1 WHERE id = ?')->execute([$m['id']]);
            return true;
        }
        return false;
    };
    $out = ['ok' => true];

    switch ($_POST['hws_action']) {
        case 'set_source':
            $source = ($_POST['source'] ?? '') === 'official' ? 'official' : 'server';
            cms_set_setting('hwsurvey_source', $source);
            cms_admin_log('Hardware survey source set to ' . $source);
            $out['message'] = 'The survey pages now show ' . ($source === 'official' ? "Valve's official results." : "the server's own survey data.");
            break;

        case 'set_refresh':
            $minutes = max(1, min(10080, $int('minutes')));
            cms_set_setting('hwsurvey_refresh_minutes', (string)$minutes);
            $out['message'] = "Server data is regenerated at most every $minutes minutes.";
            break;

        case 'generate':
            $out = cms_hws_generate(null, !empty($_POST['force']));
            cms_admin_log('Regenerated hardware survey from server data: ' . $out['message']);
            break;

        case 'toggle_month':
            $m = $monthRow($int('month_id'));
            $field = ($_POST['field'] ?? '') === 'published' ? 'published' : 'locked';
            $value = $m[$field] ? 0 : 1;
            $db->prepare("UPDATE hwsurvey_months SET $field = ? WHERE id = ?")->execute([$value, $m['id']]);
            cms_admin_log("Hardware survey month {$m['source']} {$m['month']}: $field=$value");
            $out += ['field' => $field, 'value' => $value];
            break;

        case 'create_month':
            $source = ($_POST['source'] ?? '') === 'official' ? 'official' : 'server';
            if (!preg_match('/^(\d{4})-(\d{2})$/', (string)($_POST['month'] ?? ''), $mm) || (int)$mm[2] < 1 || (int)$mm[2] > 12) {
                $fail('Enter the month as YYYY-MM.');
            }
            $month = $mm[0] . '-01';
            $exists = $db->prepare('SELECT id FROM hwsurvey_months WHERE source = ? AND month = ?');
            $exists->execute([$source, $month]);
            if ($exists->fetchColumn()) {
                $fail('That month already exists for this source.');
            }
            $db->prepare('INSERT INTO hwsurvey_months (month, source, samples, generated_at, locked, published) VALUES (?, ?, 0, NOW(), 1, 1)')
                ->execute([$month, $source]);
            $newId = (int)$db->lastInsertId();
            if ($copy = $int('copy_from')) {
                $db->prepare('INSERT INTO hwsurvey_entries (month_id, category_id, label, percentage, samples, ord, vendor)
                              SELECT ?, category_id, label, percentage, samples, ord, vendor FROM hwsurvey_entries WHERE month_id = ?')
                    ->execute([$newId, $copy]);
            }
            cms_admin_log("Created hardware survey month $source $month");
            $out += ['month_id' => $newId];
            break;

        case 'delete_month':
            $m = $monthRow($int('month_id'));
            $db->prepare('DELETE FROM hwsurvey_months WHERE id = ?')->execute([$m['id']]);
            cms_admin_log("Deleted hardware survey month {$m['source']} {$m['month']}");
            break;

        case 'save_category':
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') {
                $fail('The category needs a title.');
            }
            $page = (string)($_POST['page'] ?? '');
            $page = isset(CMS_HWS_PAGES[$page]) ? $page : null;
            $ov = trim((string)($_POST['overview_ord'] ?? ''));
            $db->prepare('UPDATE hwsurvey_categories SET title = ?, overview_ord = ?, page = ?, page_ord = ?, page_title = ?, vendor_icons = ?, max_items = ? WHERE id = ?')
                ->execute([$title, $ov === '' ? null : (int)$ov, $page, $int('page_ord'), trim((string)($_POST['page_title'] ?? '')) ?: null,
                           empty($_POST['vendor_icons']) ? 0 : 1, max(0, $int('max_items')), $int('category_id')]);
            cms_admin_log('Updated hardware survey category ' . $int('category_id'));
            break;

        case 'get_entry':
            $s = $db->prepare('SELECT * FROM hwsurvey_entries WHERE id = ?');
            $s->execute([$int('id')]);
            $out['entry'] = $s->fetch(PDO::FETCH_ASSOC) ?: $fail('Unknown item.');
            break;

        case 'save_entry':
            $m = $monthRow($int('month_id'));
            $label = trim((string)($_POST['label'] ?? ''));
            if ($label === '') {
                $fail('The item needs a label.');
            }
            $pct = round((float)str_replace(['%', ','], ['', '.'], (string)($_POST['percentage'] ?? '0')), 2);
            if ($pct < 0 || $pct > 100) {
                $fail('The percentage must be between 0 and 100.');
            }
            $vendor = in_array($_POST['vendor'] ?? '', ['nvidia', 'ati', 'intel', 's3'], true) ? $_POST['vendor'] : null;
            $id = $int('id');
            try {
                if ($id) {
                    $db->prepare('UPDATE hwsurvey_entries SET label = ?, percentage = ?, samples = ?, vendor = ? WHERE id = ? AND month_id = ?')
                        ->execute([$label, $pct, max(0, $int('samples')), $vendor, $id, $m['id']]);
                } else {
                    $ord = $db->prepare('SELECT COALESCE(MAX(ord) + 1, 0) FROM hwsurvey_entries WHERE month_id = ? AND category_id = ?');
                    $ord->execute([$m['id'], $int('category_id')]);
                    $db->prepare('INSERT INTO hwsurvey_entries (month_id, category_id, label, percentage, samples, ord, vendor) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$m['id'], $int('category_id'), $label, $pct, max(0, $int('samples')), (int)$ord->fetchColumn(), $vendor]);
                    $id = (int)$db->lastInsertId();
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $fail('This category already has an item with that label in this month.');
                }
                throw $e;
            }
            $s = $db->prepare('SELECT * FROM hwsurvey_entries WHERE id = ?');
            $s->execute([$id]);
            $out['entry'] = $s->fetch(PDO::FETCH_ASSOC);
            $out['locked_now'] = $lockIfServer($m);
            cms_admin_log("Saved hardware survey item \"$label\" ({$m['source']} {$m['month']})");
            break;

        case 'delete_entry':
            $s = $db->prepare('SELECT e.*, m.source, m.month, m.locked FROM hwsurvey_entries e JOIN hwsurvey_months m ON m.id = e.month_id WHERE e.id = ?');
            $s->execute([$int('id')]);
            $e = $s->fetch(PDO::FETCH_ASSOC) ?: $fail('Unknown item.');
            $db->prepare('DELETE FROM hwsurvey_entries WHERE id = ?')->execute([$e['id']]);
            $out['locked_now'] = $lockIfServer(['id' => $e['month_id'], 'source' => $e['source'], 'locked' => $e['locked']]);
            cms_admin_log("Deleted hardware survey item \"{$e['label']}\" ({$e['source']} {$e['month']})");
            break;

        case 'reorder':
            $m = $monthRow($int('month_id'));
            $ids = array_values(array_filter(array_map('intval', explode(',', (string)($_POST['order'] ?? '')))));
            $offset = max(0, $int('offset'));
            $u = $db->prepare('UPDATE hwsurvey_entries SET ord = ? WHERE id = ? AND month_id = ?');
            $db->beginTransaction();
            foreach ($ids as $i => $id) {
                $u->execute([$offset + $i, $id, $m['id']]);
            }
            $db->commit();
            $out['locked_now'] = $lockIfServer($m);
            break;

        case 'recalc':
            $m = $monthRow($int('month_id'));
            $s = $db->prepare('SELECT id, samples FROM hwsurvey_entries WHERE month_id = ? AND category_id = ?');
            $s->execute([$m['id'], $int('category_id')]);
            $rows = $s->fetchAll(PDO::FETCH_ASSOC);
            $total = array_sum(array_column($rows, 'samples'));
            if ($total <= 0) {
                $fail('None of these items has a sample count to work from.');
            }
            $u = $db->prepare('UPDATE hwsurvey_entries SET percentage = ? WHERE id = ?');
            foreach ($rows as $r) {
                $u->execute([round($r['samples'] * 100 / $total, 2), $r['id']]);
            }
            $out['locked_now'] = $lockIfServer($m);
            $out['message'] = 'Percentages recalculated from ' . number_format($total) . ' samples.';
            break;

        default:
            $fail('Unknown action.');
    }
    cms_hws_clear_page_cache();
    echo json_encode($out);
    exit;
}

require_once 'admin_header.php';
cms_require_permission('manage_game_stats');
$csrf = cms_get_csrf_token();

$source = cms_hws_source();
$months = $db->query('SELECT m.*, (SELECT COUNT(*) FROM hwsurvey_entries e WHERE e.month_id = m.id) AS items
                      FROM hwsurvey_months m ORDER BY m.source, m.month')->fetchAll(PDO::FETCH_ASSOC);
$monthId = (int)($_GET['month'] ?? 0);
$month = null;
foreach ($months as $m) {
    if ((int)$m['id'] === $monthId) {
        $month = $m;
    }
}
if (!$month) {
    // Default: the latest published month of the active source.
    foreach ($months as $m) {
        if ($m['source'] === $source && $m['published']) {
            $month = $m;
        }
    }
    $month ??= end($months) ?: null;
}
$cats = cms_hws_categories();
$catSlug = (string)($_GET['cat'] ?? '');
$cat = $cats[$catSlug] ?? reset($cats);

$entries = [];
$total = 0;
$page = max(1, (int)($_GET['p'] ?? 1));
$pages = 1;
$counts = [];
if ($month) {
    $s = $db->prepare('SELECT category_id, COUNT(*) FROM hwsurvey_entries WHERE month_id = ? GROUP BY category_id');
    $s->execute([$month['id']]);
    $counts = $s->fetchAll(PDO::FETCH_KEY_PAIR);
    $total = (int)($counts[$cat['id']] ?? 0);
    $pages = max(1, (int)ceil($total / HWS_ADMIN_PER_PAGE));
    $page = min($page, $pages);
    $s = $db->prepare('SELECT * FROM hwsurvey_entries WHERE month_id = ? AND category_id = ? ORDER BY ord, id LIMIT ' . HWS_ADMIN_PER_PAGE . ' OFFSET ' . (($page - 1) * HWS_ADMIN_PER_PAGE));
    $s->execute([$month['id'], $cat['id']]);
    $entries = $s->fetchAll(PDO::FETCH_ASSOC);
}
$sum = 0.0;
if ($month) {
    $s = $db->prepare('SELECT SUM(percentage) FROM hwsurvey_entries WHERE month_id = ? AND category_id = ?');
    $s->execute([$month['id'], $cat['id']]);
    $sum = (float)$s->fetchColumn();
}
$serverCount = cms_hws_server_machine_count();
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$url = static fn(array $q) => 'hwsurvey.php?' . http_build_query(array_filter($q + ['month' => $month['id'] ?? null, 'cat' => $cat['slug'] ?? null]));
$vendorIcon = static fn($v) => $v ? '<img src="' . cms_root_path() . '/themes/2008/images/hwsurvey/hws_' . $v . '.gif" alt="' . $v . '" style="vertical-align:middle;"> ' : '';

/** Page links: Prev, the five pages before the current one, the current one, ..., the last five, Next. */
function hws_admin_page_links(int $page, int $pages): array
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
<h2>Hardware Survey (2008+)</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">
    The Steam Hardware Survey pages (<a href="<?php echo $h(cms_root_path()); ?>/hwsurvey/" target="_blank">hwsurvey/</a>):
    pick whether they show Valve's official results or your server's own survey data, and correct any survey item.
    The data source also applies to the older survey page (<a href="survey_stats.php">Survey Stats</a>).
</p>
<div id="hws-msg" style="display:none;margin-bottom:12px;padding:8px 12px;border-radius:4px;"></div>

<div class="card" style="padding:12px 15px;margin-bottom:15px;">
    <h3 style="margin-top:0;">Data source</h3>
    <label style="margin-right:20px;"><input type="radio" name="hws-source" value="official"<?php echo $source === 'official' ? ' checked' : ''; ?>> Valve's official results (July 2008 &ndash; March 2009)</label>
    <label><input type="radio" name="hws-source" value="server"<?php echo $source === 'server' ? ' checked' : ''; ?>> This server's survey data</label>
    <p style="margin:10px 0 0;color:#666;">
        Server data: <?php echo number_format($serverCount); ?> survey submission<?php echo $serverCount === 1 ? '' : 's'; ?> in <code>stmserver.steam3_survey_data</code> / <code>survey_raw</code>.
        Regenerate at most every
        <input type="number" id="hws-refresh" min="1" max="10080" style="width:70px;" value="<?php echo (int)cms_get_setting('hwsurvey_refresh_minutes', '60'); ?>"> minutes
        <button type="button" class="btn btn-small" id="hws-refresh-save">Save</button>
        <button type="button" class="btn btn-primary btn-small" id="hws-generate">Regenerate this month now</button>
    </p>
</div>

<div class="card" style="padding:12px 15px;margin-bottom:15px;">
    <h3 style="margin-top:0;">Survey month</h3>
    <form method="get" style="display:inline;">
        <select name="month" onchange="this.form.submit()">
            <?php foreach ($months as $m): ?>
            <option value="<?php echo (int)$m['id']; ?>"<?php echo $month && $m['id'] == $month['id'] ? ' selected' : ''; ?>>
                <?php echo $h(($m['source'] === 'official' ? 'Official' : 'Server') . ' - ' . date('F Y', strtotime($m['month'])) . ' (' . $m['items'] . ' items' . ($m['published'] ? '' : ', history only') . ($m['locked'] ? ', locked' : '') . ')'); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="cat" value="<?php echo $h($cat['slug'] ?? ''); ?>">
    </form>
    <?php if ($month): ?>
    <label style="margin-left:15px;"><input type="checkbox" class="hws-toggle" data-field="locked"<?php echo $month['locked'] ? ' checked' : ''; ?>> Locked (regeneration leaves it alone)</label>
    <label style="margin-left:15px;"><input type="checkbox" class="hws-toggle" data-field="published"<?php echo $month['published'] ? ' checked' : ''; ?>> Published (can be the current survey)</label>
    <button type="button" class="btn btn-danger btn-small" id="hws-delete-month" style="margin-left:15px;">Delete month</button>
    <?php if ($month['source'] === 'server'): ?>
    <p style="margin:8px 0 0;color:#666;">Generated <?php echo $h($month['generated_at']); ?> from <?php echo number_format((int)$month['samples']); ?> machines. Editing an item locks the month.</p>
    <?php endif; ?>
    <?php endif; ?>
    <button type="button" class="btn btn-small" id="hws-new-month" style="margin-left:15px;">New month&hellip;</button>
</div>

<?php if ($month && $cat): ?>
<div style="display:flex;gap:15px;align-items:flex-start;">
    <div class="card" style="padding:10px;min-width:260px;max-height:640px;overflow-y:auto;">
        <h3 style="margin-top:0;">Categories</h3>
        <ul style="list-style:none;margin:0;padding:0;">
            <?php foreach ($cats as $c): ?>
            <li style="padding:3px 0;<?php echo $c['id'] == $cat['id'] ? 'font-weight:bold;' : ''; ?>">
                <a href="<?php echo $h($url(['cat' => $c['slug']])); ?>"><?php echo $h($c['title']); ?></a>
                <span style="color:#999;">(<?php echo (int)($counts[$c['id']] ?? 0); ?>)</span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div style="flex:1;">
        <h3 style="margin-top:0;"><?php echo $h($cat['title']); ?>
            <button type="button" class="btn btn-small" id="hws-edit-cat">Category settings</button>
        </h3>
        <p>
            <button type="button" class="btn btn-primary" id="hws-add">Add item</button>
            <button type="button" class="btn" id="hws-recalc">Recalculate % from samples</button>
            <span style="color:#666;margin-left:10px;"><?php echo $total; ?> items, shares add up to <?php echo number_format($sum, 2); ?>%</span>
        </p>
        <table class="data-table" id="hws-table">
            <thead><tr><th style="width:24px;"></th><th>Item</th><th>Share</th><th>Samples</th><th>Actions</th></tr></thead>
            <tbody id="hws-body">
            <?php foreach ($entries as $e): ?>
            <tr data-id="<?php echo (int)$e['id']; ?>">
                <td class="handle" style="cursor:move;" title="Drag to reorder">&#9776;</td>
                <td class="hws-label"><?php echo $vendorIcon($e['vendor']) . $h($e['label']); ?></td>
                <td class="hws-pct"><?php echo number_format((float)$e['percentage'], 2); ?>%</td>
                <td class="hws-samples"><?php echo number_format((int)$e['samples']); ?></td>
                <td>
                    <button type="button" class="btn btn-small hws-edit" data-id="<?php echo (int)$e['id']; ?>">Edit</button>
                    <button type="button" class="btn btn-danger btn-small hws-del" data-id="<?php echo (int)$e['id']; ?>">Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$entries): ?>
            <tr class="hws-empty"><td colspan="5" style="color:#999;">No items in this category for this month.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php if ($pages > 1): ?>
        <div class="pagination" style="margin-top:12px;">
            <?php if ($page > 1): ?><a class="btn btn-small" href="<?php echo $h($url(['p' => $page - 1])); ?>">&laquo; Prev</a><?php endif; ?>
            <?php foreach (hws_admin_page_links($page, $pages) as $l): ?>
                <?php if ($l === '...'): ?><span>&hellip;</span>
                <?php else: ?><a class="btn btn-small<?php echo $l === $page ? ' btn-primary current' : ''; ?>" href="<?php echo $h($url(['p' => $l])); ?>"><?php echo $l; ?></a><?php endif; ?>
            <?php endforeach; ?>
            <?php if ($page < $pages): ?><a class="btn btn-small" href="<?php echo $h($url(['p' => $page + 1])); ?>">Next &raquo;</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php
$overlay = 'display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:1000;justify-content:center;align-items:center;';
$box = 'background:#fff;border-radius:8px;width:90%;max-width:520px;box-shadow:0 4px 12px rgba(0,0,0,0.3);color:#222;';
$row = 'margin-bottom:12px;';
$lab = 'display:block;margin-bottom:4px;font-weight:bold;';
$inp = 'width:100%;padding:8px;box-sizing:border-box;';
?>
<div id="hws-entry-modal" class="hws-modal" style="<?php echo $overlay; ?>" role="dialog" aria-modal="true">
<div class="modal" style="<?php echo $box; ?>">
<form id="hws-entry-form">
    <div style="padding:16px 20px;border-bottom:1px solid #ddd;"><h3 id="hws-entry-title" style="margin:0;">Add item</h3></div>
    <div style="padding:20px;">
        <input type="hidden" name="id" id="hws-entry-id">
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Item</label><input type="text" name="label" id="hws-entry-label" style="<?php echo $inp; ?>" required></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Share (%)</label><input type="number" step="0.01" min="0" max="100" name="percentage" id="hws-entry-pct" style="<?php echo $inp; ?>" required></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Samples (machines)</label><input type="number" min="0" name="samples" id="hws-entry-samples" style="<?php echo $inp; ?>"></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Vendor icon</label>
            <select name="vendor" id="hws-entry-vendor" style="<?php echo $inp; ?>">
                <option value="">None</option><option value="nvidia">NVIDIA</option><option value="ati">ATI</option><option value="intel">Intel</option><option value="s3">S3 / VIA</option>
            </select>
        </div>
    </div>
    <div style="padding:14px 20px;border-top:1px solid #ddd;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn hws-cancel">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
</div>
</div>

<div id="hws-cat-modal" class="hws-modal" style="<?php echo $overlay; ?>" role="dialog" aria-modal="true">
<div class="modal" style="<?php echo $box; ?>">
<form id="hws-cat-form">
    <div style="padding:16px 20px;border-bottom:1px solid #ddd;"><h3 style="margin:0;">Category settings</h3></div>
    <div style="padding:20px;">
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Title</label><input type="text" name="title" style="<?php echo $inp; ?>" value="<?php echo $h($cat['title'] ?? ''); ?>" required></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Position on the overview (empty = not listed)</label><input type="number" name="overview_ord" style="<?php echo $inp; ?>" value="<?php echo $h($cat['overview_ord'] ?? ''); ?>"></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Detail page</label>
            <select name="page" style="<?php echo $inp; ?>">
                <option value="">None</option>
                <?php foreach (CMS_HWS_PAGES as $p => $t): ?><option value="<?php echo $p; ?>"<?php echo ($cat['page'] ?? '') === $p ? ' selected' : ''; ?>><?php echo $h(html_entity_decode($t)); ?></option><?php endforeach; ?>
            </select>
        </div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Position on the detail page</label><input type="number" name="page_ord" style="<?php echo $inp; ?>" value="<?php echo (int)($cat['page_ord'] ?? 0); ?>"></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Section title on the detail page (empty = title)</label><input type="text" name="page_title" style="<?php echo $inp; ?>" value="<?php echo $h($cat['page_title'] ?? ''); ?>"></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Items kept from server data (0 = all; the rest become "Other")</label><input type="number" min="0" name="max_items" style="<?php echo $inp; ?>" value="<?php echo (int)($cat['max_items'] ?? 0); ?>"></div>
        <label><input type="checkbox" name="vendor_icons" value="1"<?php echo !empty($cat['vendor_icons']) ? ' checked' : ''; ?>> Show vendor icons</label>
    </div>
    <div style="padding:14px 20px;border-top:1px solid #ddd;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn hws-cancel">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
</div>
</div>

<div id="hws-month-modal" class="hws-modal" style="<?php echo $overlay; ?>" role="dialog" aria-modal="true">
<div class="modal" style="<?php echo $box; ?>">
<form id="hws-month-form">
    <div style="padding:16px 20px;border-bottom:1px solid #ddd;"><h3 style="margin:0;">New survey month</h3></div>
    <div style="padding:20px;">
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Source</label>
            <select name="source" style="<?php echo $inp; ?>"><option value="official">Official</option><option value="server"<?php echo $source === 'server' ? ' selected' : ''; ?>>Server</option></select>
        </div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Month (YYYY-MM)</label><input type="text" name="month" pattern="\d{4}-\d{2}" placeholder="2009-04" style="<?php echo $inp; ?>" required></div>
        <div style="<?php echo $row; ?>"><label style="<?php echo $lab; ?>">Start from a copy of</label>
            <select name="copy_from" style="<?php echo $inp; ?>">
                <option value="">Nothing (empty month)</option>
                <?php foreach ($months as $m): ?><option value="<?php echo (int)$m['id']; ?>"<?php echo $month && $m['id'] == $month['id'] ? ' selected' : ''; ?>><?php echo $h(ucfirst($m['source']) . ' - ' . date('F Y', strtotime($m['month']))); ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div style="padding:14px 20px;border-top:1px solid #ddd;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn hws-cancel">Cancel</button>
        <button type="submit" class="btn btn-primary">Create</button>
    </div>
</form>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrf = <?php echo json_encode($csrf); ?>;
    var monthId = <?php echo (int)($month['id'] ?? 0); ?>;
    var catId = <?php echo (int)($cat['id'] ?? 0); ?>;
    var offset = <?php echo ($page - 1) * HWS_ADMIN_PER_PAGE; ?>;
    var root = <?php echo json_encode(cms_root_path()); ?>;
    var msg = document.getElementById('hws-msg');

    function say(text, ok) {
        msg.textContent = text;
        msg.style.display = 'block';
        msg.style.background = ok ? '#d4edda' : '#f8d7da';
        msg.style.color = ok ? '#155724' : '#721c24';
    }
    function post(action, data) {
        var fd = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData)) {
            Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
        }
        fd.append('hws_action', action);
        fd.append('csrf_token', csrf);
        return fetch('hwsurvey.php', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.ok) { say(res.message || 'Request failed.', false); throw res; }
                if (res.locked_now) { say('Saved. This server month is now locked so regeneration keeps your change.', true); }
                return res;
            });
    }
    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModals() { document.querySelectorAll('.hws-modal').forEach(function (m) { m.style.display = 'none'; }); }
    document.querySelectorAll('.hws-modal').forEach(function (m) {
        m.addEventListener('click', function (e) { if (e.target === m) { closeModals(); } });   // outside click
    });
    document.querySelectorAll('.hws-cancel').forEach(function (b) { b.addEventListener('click', closeModals); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModals(); } });

    document.querySelectorAll('input[name="hws-source"]').forEach(function (r) {
        r.addEventListener('change', function () { post('set_source', { source: r.value }).then(function (res) { say(res.message, true); }); });
    });
    document.getElementById('hws-refresh-save').addEventListener('click', function () {
        post('set_refresh', { minutes: document.getElementById('hws-refresh').value }).then(function (res) { say(res.message, true); });
    });
    document.getElementById('hws-generate').addEventListener('click', function () {
        var btn = this;
        btn.disabled = true;
        post('generate', {}).then(function (res) { say(res.message, true); setTimeout(function () { location.reload(); }, 900); })
            .catch(function () {}).then(function () { btn.disabled = false; });
    });
    document.querySelectorAll('.hws-toggle').forEach(function (c) {
        c.addEventListener('change', function () {
            post('toggle_month', { month_id: monthId, field: c.dataset.field })
                .then(function (res) { c.checked = !!res.value; say('Month ' + res.field + ': ' + (res.value ? 'yes' : 'no') + '.', true); })
                .catch(function () { c.checked = !c.checked; });
        });
    });
    var delMonth = document.getElementById('hws-delete-month');
    if (delMonth) {
        delMonth.addEventListener('click', function () {
            if (!confirm('Delete this survey month and all of its items? This cannot be undone.')) { return; }
            post('delete_month', { month_id: monthId }).then(function () { location.href = 'hwsurvey.php'; });
        });
    }
    document.getElementById('hws-new-month').addEventListener('click', function () { openModal('hws-month-modal'); });
    document.getElementById('hws-month-form').addEventListener('submit', function (e) {
        e.preventDefault();
        post('create_month', new FormData(this)).then(function (res) { location.href = 'hwsurvey.php?month=' + res.month_id; });
    });

    if (!catId) { return; }
    var body = document.getElementById('hws-body');
    var form = document.getElementById('hws-entry-form');
    var icons = { nvidia: 1, ati: 1, intel: 1, s3: 1 };
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function labelHtml(e) {
        return (icons[e.vendor] ? '<img src="' + root + '/themes/2008/images/hwsurvey/hws_' + e.vendor + '.gif" alt="' + e.vendor + '" style="vertical-align:middle;"> ' : '') + esc(e.label);
    }
    function rowFor(e) {
        var tr = document.createElement('tr');
        tr.dataset.id = e.id;
        tr.innerHTML = '<td class="handle" style="cursor:move;" title="Drag to reorder">&#9776;</td><td class="hws-label"></td><td class="hws-pct"></td><td class="hws-samples"></td>'
            + '<td><button type="button" class="btn btn-small hws-edit" data-id="' + e.id + '">Edit</button> '
            + '<button type="button" class="btn btn-danger btn-small hws-del" data-id="' + e.id + '">Delete</button></td>';
        return tr;
    }
    function fill(tr, e) {
        tr.querySelector('.hws-label').innerHTML = labelHtml(e);
        tr.querySelector('.hws-pct').textContent = parseFloat(e.percentage).toFixed(2) + '%';
        tr.querySelector('.hws-samples').textContent = parseInt(e.samples, 10).toLocaleString();
    }
    function editEntry(e) {
        document.getElementById('hws-entry-title').textContent = e ? 'Edit item' : 'Add item';
        document.getElementById('hws-entry-id').value = e ? e.id : '';
        document.getElementById('hws-entry-label').value = e ? e.label : '';
        document.getElementById('hws-entry-pct').value = e ? parseFloat(e.percentage).toFixed(2) : '';
        document.getElementById('hws-entry-samples').value = e ? e.samples : 0;
        document.getElementById('hws-entry-vendor').value = e && e.vendor ? e.vendor : '';
        openModal('hws-entry-modal');
        document.getElementById('hws-entry-label').focus();
    }
    document.getElementById('hws-add').addEventListener('click', function () { editEntry(null); });
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var fd = new FormData(form);
        fd.append('month_id', monthId);
        fd.append('category_id', catId);
        post('save_entry', fd).then(function (res) {
            var e = res.entry;
            var tr = body.querySelector('tr[data-id="' + e.id + '"]');
            if (!tr) {
                var empty = body.querySelector('.hws-empty');
                if (empty) { empty.remove(); }
                tr = rowFor(e);
                body.appendChild(tr);
            }
            fill(tr, e);
            closeModals();
            if (!res.locked_now) { say('Saved "' + e.label + '".', true); }
        }).catch(function () {});
    });
    body.addEventListener('click', function (ev) {
        var btn = ev.target.closest('button');
        if (!btn) { return; }
        var id = btn.dataset.id;
        if (btn.classList.contains('hws-edit')) {
            post('get_entry', { id: id }).then(function (res) { editEntry(res.entry); });
        } else if (btn.classList.contains('hws-del')) {
            if (!confirm('Delete this item?')) { return; }
            post('delete_entry', { id: id }).then(function (res) {
                btn.closest('tr').remove();
                if (!res.locked_now) { say('Item deleted.', true); }
            });
        }
    });
    if (window.Sortable && body.querySelector('tr[data-id]')) {
        Sortable.create(body, {
            handle: '.handle',
            animation: 150,
            onEnd: function () {
                var ids = Array.prototype.map.call(body.querySelectorAll('tr[data-id]'), function (tr) { return tr.dataset.id; });
                post('reorder', { month_id: monthId, order: ids.join(','), offset: offset }).then(function (res) {
                    if (!res.locked_now) { say('Order saved.', true); }
                });
            }
        });
    }
    document.getElementById('hws-recalc').addEventListener('click', function () {
        if (!confirm('Replace every share in this category with its sample count over the category total?')) { return; }
        post('recalc', { month_id: monthId, category_id: catId }).then(function (res) { say(res.message, true); setTimeout(function () { location.reload(); }, 900); });
    });
    document.getElementById('hws-edit-cat').addEventListener('click', function () { openModal('hws-cat-modal'); });
    document.getElementById('hws-cat-form').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var fd = new FormData(this);
        fd.append('category_id', catId);
        post('save_category', fd).then(function () { location.reload(); });
    });
});
</script>
<?php include 'admin_footer.php'; ?>
