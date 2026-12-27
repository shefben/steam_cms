<?php
/**
 * The content servers of the status pages: Valve's own list of 2004, as it stood on
 * steampowered.com (sql/content_servers_seed.php), and the servers added here.
 * content_servers.source tells them apart; the setting content_server_source says
 * whether the site shows both or only the own ones (get_servers()).
 */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_settings']);
require_once dirname(__DIR__, 2) . '/cms/utilities/functions.php';
require_once __DIR__ . '/admin_popup.php';
$db = cms_get_db();

/** Reads the form of a server. */
function cms_content_server_input(bool $valve): array
{
    $text = static fn(string $key, int $length): string => mb_substr(trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : ''), 0, $length);
    $row = ['name' => $text('name', 255), 'ip' => $text('ip', 100) ?: null, 'port' => (int)$text('port', 10) ?: null, 'total_capacity' => max(0, (int)$text('capacity', 10)),
        'region' => $text('region', 100), 'website' => $text('website', 255) ?: null, 'filtered' => empty($_POST['filtered']) ? 0 : 1];
    if ($row['name'] === '') {
        throw new DomainException('Please enter a name.');
    }
    // Valve's page did not show addresses, so its servers have none.
    if (!$valve && (!$row['ip'] || !$row['port'])) {
        throw new DomainException('Please enter the address and the port.');
    }
    if ($row['port'] !== null && ($row['port'] < 1 || $row['port'] > 65535)) {
        throw new DomainException('The port must be between 1 and 65535.');
    }
    if ($row['website'] !== null && !preg_match('~^https?://~i', $row['website'])) {
        throw new DomainException('The website must start with http:// or https://.');
    }
    return $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_answer(function () use ($db): ?array {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($_POST['save_server'])) {
            $source = 'own';
            if ($id) {
                $stmt = $db->prepare('SELECT source FROM content_servers WHERE id = ?');
                $stmt->execute([$id]);
                $source = $stmt->fetchColumn();
                if ($source === false) {
                    throw new DomainException('This server is gone. Please reload the page.');
                }
            }
            $row = cms_content_server_input($source === 'valve');
            if ($id) {
                $db->prepare('UPDATE content_servers SET ' . implode(' = ?, ', array_keys($row)) . ' = ? WHERE id = ?')->execute([...array_values($row), $id]);
                cms_admin_log('Updated content server ' . $id);
            } else {
                $db->prepare('INSERT INTO content_servers (' . implode(', ', array_keys($row)) . ", source) VALUES (?, ?, ?, ?, ?, ?, ?, 'own')")->execute(array_values($row));
                cms_admin_log('Added content server ' . $row['name']);
            }
        } elseif (isset($_POST['delete'])) {
            $id = (int)$_POST['delete'];
            $db->prepare('DELETE FROM content_servers WHERE id = ?')->execute([$id]);
            $db->prepare('DELETE FROM server_stats WHERE server_id = ?')->execute([$id]);
            cms_admin_log('Deleted content server ' . $id);
        } elseif (isset($_POST['set_source'])) {
            cms_set_setting('content_server_source', ($_POST['source'] ?? '') === 'own' ? 'own' : 'valve');
            cms_admin_log('Content servers shown: ' . (($_POST['source'] ?? '') === 'own' ? 'own' : 'Valve and own'));
        } elseif (isset($_POST['restore_valve'])) {
            $db->beginTransaction();
            $db->exec("DELETE FROM server_stats WHERE server_id IN (SELECT id FROM content_servers WHERE source = 'valve')");
            $db->exec("DELETE FROM content_servers WHERE source = 'valve'");
            (static function (PDO $pdo): void {
                require CMS_ROOT . '/sql/install_content_servers.php';
            })($db);
            $db->commit();
            cms_admin_log('Restored the content servers of Valve');
        } elseif (isset($_POST['set_main_server'])) {
            $stmt = $db->prepare('SELECT ip, port FROM content_servers WHERE id = ? AND ip IS NOT NULL');
            $stmt->execute([(int)($_POST['main_server'] ?? 0)]);
            if (!$main = $stmt->fetch(PDO::FETCH_ASSOC)) {
                throw new DomainException('Please choose a server that has an address.');
            }
            cms_set_setting('main_network_ip', $main['ip']);
            cms_set_setting('main_network_port', $main['port']);
            cms_admin_log('Default content server set to ' . $main['ip'] . ':' . $main['port']);
        } else {
            throw new DomainException('Unknown action.');
        }
        cms_clear_selective_cache('templates');
        return null;
    });
}

$perPage = 25;
$total = (int)$db->query('SELECT COUNT(*) FROM content_servers')->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
// The own servers first: there are few of them.
$servers = $db->query("SELECT * FROM content_servers ORDER BY source = 'valve', id LIMIT $perPage OFFSET " . ($page - 1) * $perPage)->fetchAll(PDO::FETCH_ASSOC);
$source = cms_get_setting('content_server_source', 'valve') === 'own' ? 'own' : 'valve';
$counts = $db->query("SELECT source = 'valve', COUNT(*) FROM content_servers GROUP BY 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$main_ip = (string)cms_get_setting('main_network_ip', '');
$main_port = (int)cms_get_setting('main_network_port', '');
$h = static fn($text): string => htmlspecialchars((string)$text);

require_once __DIR__ . '/admin_header.php';
echo cms_admin_popup_assets();
?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<h2>Content Servers</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">The content servers shown on the status pages of the site.</p>
<style>
.cs-source{border:2px solid #3498db;border-radius:6px;background:#eef6fc;color:#222;padding:12px 16px;margin-bottom:20px}
.cs-source h3{margin:0 0 8px;color:#222}
.cs-source label{display:block;margin:8px 0;color:#222;font-weight:normal}
.cs-source label input{display:inline-block;width:auto;margin-right:8px}
.cs-valve{color:#555}
</style>
<div class="cs-source">
<h3>Servers shown on the site</h3>
<label><input type="radio" name="source" value="valve"<?php echo $source === 'valve' ? ' checked' : ''; ?>><strong>Valve's servers</strong> as listed on the Steam website in 2004 (<?php echo (int)($counts[1] ?? 0); ?>), together with the servers you add</label>
<label><input type="radio" name="source" value="own"<?php echo $source === 'own' ? ' checked' : ''; ?>><strong>Only your own servers</strong> (<?php echo (int)($counts[0] ?? 0); ?>)</label>
<button type="button" class="btn btn-primary" id="saveSource">Save</button>
<button type="button" class="btn btn-secondary" id="restoreValve">Restore Valve's servers</button>
</div>
<p role="status" id="message" style="color:#a00000;font-weight:bold"></p>
<p><button type="button" id="addBtn" class="btn btn-primary">Add Content Server</button></p>
<table class="data-table">
<tr><th>Default</th><th>Name</th><th>From</th><th>IP</th><th>Port</th><th>Capacity (Mbps)</th><th>Region</th><th>Website</th><th>Filtered</th><th>Actions</th></tr>
<?php foreach ($servers as $s) : ?>
<tr data-row="<?php echo $h(json_encode(['id' => (int)$s['id']] + $s)); ?>">
<td><?php if ($s['ip']) : ?><input type="radio" name="main_server" value="<?php echo (int)$s['id']; ?>" aria-label="Default server"<?php echo $s['ip'] === $main_ip && (int)$s['port'] === $main_port ? ' checked' : ''; ?>><?php endif; ?></td>
<td><?php echo $h($s['name']); ?></td>
<td class="<?php echo $s['source'] === 'valve' ? 'cs-valve' : ''; ?>"><?php echo $s['source'] === 'valve' ? 'Valve' : 'Own'; ?></td>
<td><?php echo $h($s['ip'] ?? '') ?: '&ndash;'; ?></td>
<td><?php echo $h($s['port'] ?? '') ?: '&ndash;'; ?></td>
<td><?php echo (int)$s['total_capacity']; ?></td>
<td><?php echo $h($s['region'] ?? ''); ?></td>
<td style="word-break:break-all"><?php echo $h($s['website'] ?? ''); ?></td>
<td><?php echo $s['filtered'] ? 'Yes' : 'No'; ?></td>
<td style="white-space:nowrap"><button type="button" class="btn btn-primary btn-small edit-btn">Edit</button> <button type="button" class="btn btn-danger btn-small delete-btn">Delete</button></td>
</tr>
<?php endforeach; ?>
<?php if (!$servers) : ?><tr><td colspan="10">There are no servers yet.</td></tr><?php endif; ?>
</table>
<?php echo cms_admin_pagination($page, $pages); ?>
<p><button type="button" class="btn btn-primary" id="saveMain">Save Default Server</button> The default server is the one the status page checks. Only servers with an address can be chosen.</p>
<template id="serverPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="serverTitle">
<div class="cms-popup-box">
<h3 id="serverTitle">Add content server</h3>
<form>
<input type="hidden" name="id">
<label>Name <input type="text" name="name" maxlength="255" required></label>
<label>IP or host name <input type="text" name="ip" maxlength="100"></label>
<label>Port <input type="number" name="port" min="1" max="65535"></label>
<label>Capacity (Mbps) <input type="number" name="capacity" min="0" required></label>
<label>Region <input type="text" name="region" maxlength="100"></label>
<label>Website <input type="text" name="website" maxlength="255" placeholder="http://"></label>
<label><input type="checkbox" name="filtered" value="1"> Filtered (only for some networks)</label>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit">Save</button> <button type="button" class="cms-popup-close">Cancel</button></p>
</form>
</div>
</div>
</template>
</div>
<script>
$(function () {
    var token = <?php echo json_encode(cms_get_csrf_token()); ?>, popup = adminPopup('serverPopup'), $form = popup.$.find('form'), $message = $('#message');
    function send(fields, $where) { adminPost('content_servers.php', fields, token, $where || $message).done(function () { location.reload(); }); }
    function edit(row) {
        $form[0].reset();
        $('#serverTitle').text(row ? 'Edit content server' : 'Add content server');
        var fields = { id: 'id', name: 'name', ip: 'ip', port: 'port', capacity: 'total_capacity', region: 'region', website: 'website' };
        $.each(fields, function (field, column) { $form.find('[name=' + field + ']').val(row && row[column] !== null ? row[column] : ''); });
        $form.find('[name=filtered]').prop('checked', !!row && Number(row.filtered) === 1);
        // Valve's page showed no addresses.
        $form.find('[name=ip],[name=port]').prop('required', !row || row.source !== 'valve');
        popup.open();
    }
    $('#addBtn').on('click', function () { edit(null); });
    $('.edit-btn').on('click', function () { edit($(this).closest('tr').data('row')); });
    $form.on('submit', function (e) { e.preventDefault(); send($form.serialize() + '&save_server=1', popup.$.find('.cms-popup-message')); });
    $('.delete-btn').on('click', function () {
        var row = $(this).closest('tr').data('row');
        if (confirm('Delete the server "' + row.name + '"?')) send({ 'delete': row.id });
    });
    $('#saveSource').on('click', function () { send({ set_source: 1, source: $('input[name=source]:checked').val() }); });
    $('#restoreValve').on('click', function () {
        if (confirm("Put Valve's list back as it was? Changes to Valve's servers are lost; your own servers stay.")) send({ restore_valve: 1 });
    });
    $('#saveMain').on('click', function () { send({ set_main_server: 1, main_server: $('input[name=main_server]:checked').val() || 0 }); });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
