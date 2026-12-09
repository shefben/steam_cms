<?php
/**
 * Plugin manager - inventory plus the sanctioned entry point for plugin schema DDL.
 *
 * PERFORMANCE: plugins register migrations and table schemas at include time, but
 * executing that DDL on every front-end request cost 2-6 seconds per page view
 * (a failing CREATE TABLE is 300-1000ms of InnoDB work, repeated forever because
 * nothing recorded the failure). cms_plugin_ddl_allowed() now blocks DDL unless
 * CMS_ALLOW_PLUGIN_DDL is defined, which only this page, the installer and CLI do.
 */
define('CMS_ALLOW_PLUGIN_DDL', true);

require_once 'admin_header.php';
cms_require_permission('manage_settings');
require_once __DIR__ . '/../plugin_api.php';

$isAjax = isset($_POST['ajax']);
$action = $_POST['action'] ?? '';
$target = isset($_POST['plugin']) && $_POST['plugin'] !== '' ? preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['plugin']) : null;

if ($action !== '') {
    $report = [];

    if ($action === 'reset') {
        cms_plugin_schema_state_reset($target);
        $report[] = ['status' => 'success', 'message' => 'Applied-schema record cleared' . ($target ? " for {$target}" : ''), 'table' => '', 'plugin' => (string) $target];
    }

    if ($action === 'run' || $action === 'reset') {
        // Make sure every plugin's registrations are in memory before running DDL.
        cms_load_plugins();
        foreach (cms_execute_plugin_migrations($target) as $r) {
            $report[] = $r + ['table' => '(migration ' . ($r['version'] ?? '?') . ')'];
        }
        foreach (cms_create_plugin_tables($target) as $r) {
            $report[] = $r;
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'results' => $report]);
        exit;
    }
}

cms_load_plugins();
$state = cms_plugin_schema_state();

$pluginDir = dirname(__DIR__, 2) . '/plugins';
$plugins = [];
foreach (glob($pluginDir . '/*/plugin.php') ?: [] as $path) {
    $name = basename(dirname($path));
    $plugins[$name] = [
        'name'   => $name,
        'size'   => filesize($path),
        'tables' => array_keys($GLOBALS['cms_plugins']['table_schemas'][$name] ?? []),
    ];
}
?>
<h2>Plugins</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Installed plugins and the state of their database schemas. Schema DDL only runs from this page, the installer, or CLI - never on a front-end page view.</p>

<div id="plugin-ddl-report" style="margin-bottom:15px;"></div>

<table class="admin-table" cellpadding="6" cellspacing="0" border="0" style="width:100%;">
    <thead>
        <tr>
            <th align="left">Plugin</th>
            <th align="left">Registered tables</th>
            <th align="left">Schema state</th>
            <th align="left">Actions</th>
        </tr>
    </thead>
    <tbody>
<?php foreach ($plugins as $p): ?>
        <tr>
            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
            <td>
<?php if ($p['tables']): ?>
                <?= htmlspecialchars(implode(', ', $p['tables'])) ?>
<?php else: ?>
                <em style="color:#888;">none</em>
<?php endif; ?>
            </td>
            <td>
<?php
            $rows = [];
            foreach ($p['tables'] as $t) {
                $entry = $state['tables'][$p['name'] . '.' . $t] ?? null;
                if ($entry === null) {
                    $rows[] = '<span style="color:#888;">' . htmlspecialchars($t) . ': not applied</span>';
                } elseif (($entry['status'] ?? '') === 'ok') {
                    $rows[] = '<span style="color:#2a7;">' . htmlspecialchars($t) . ': ok</span>';
                } else {
                    $rows[] = '<span style="color:#c33;">' . htmlspecialchars($t) . ': ' . htmlspecialchars((string) ($entry['message'] ?? 'error')) . '</span>';
                }
            }
            echo $rows ? implode('<br>', $rows) : '<em style="color:#888;">n/a</em>';
?>
            </td>
            <td>
                <button type="button" class="plugin-ddl" data-action="run" data-plugin="<?= htmlspecialchars($p['name']) ?>">Apply schema</button>
                <button type="button" class="plugin-ddl" data-action="reset" data-plugin="<?= htmlspecialchars($p['name']) ?>">Retry from scratch</button>
            </td>
        </tr>
<?php endforeach; ?>
    </tbody>
</table>

<p style="margin-top:15px;">
    <button type="button" class="plugin-ddl" data-action="run" data-plugin="">Apply all plugin schemas</button>
    <button type="button" class="plugin-ddl" data-action="reset" data-plugin="">Retry all from scratch</button>
</p>
<p><a href="index.php">Back</a></p>

<script>
document.querySelectorAll('.plugin-ddl').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var out = document.getElementById('plugin-ddl-report');
        out.innerHTML = '<em>Working...</em>';
        var body = new URLSearchParams();
        body.set('ajax', '1');
        body.set('action', btn.dataset.action);
        body.set('plugin', btn.dataset.plugin || '');
        fetch(window.location.pathname, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (!data.results || !data.results.length) {
                out.innerHTML = '<p>Nothing to do.</p>';
                return;
            }
            var html = '<table cellpadding="4" cellspacing="0" border="0" style="width:100%;">';
            data.results.forEach(function (r) {
                var color = r.status === 'success' ? '#2a7' : (r.status === 'deferred' ? '#888' : '#c33');
                html += '<tr><td>' + (r.plugin || '') + '</td><td>' + (r.table || '') + '</td>'
                     + '<td style="color:' + color + ';">' + r.status + (r.cached ? ' (cached)' : '') + '</td>'
                     + '<td>' + (r.message ? r.message : '') + '</td></tr>';
            });
            out.innerHTML = html + '</table>';
        }).catch(function (e) {
            out.innerHTML = '<p style="color:#c33;">Request failed: ' + e + '</p>';
        });
    });
});
</script>
<?php include 'admin_footer.php'; ?>
