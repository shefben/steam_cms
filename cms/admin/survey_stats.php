<?php
/** Hardware survey of the 2004 - 2007 themes: its categories, and the entries of each in a pop-up. */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_game_stats']);
require_once __DIR__ . '/../survey_classic.php';
require_once __DIR__ . '/admin_popup.php';
$db = cms_get_db();

/** The entries of a category, as the pop-up shows them. */
function cms_survey_entries(PDO $db, int $category): array
{
    $stmt = $db->prepare('SELECT id, label, percentage, count FROM survey_entries WHERE category_id = ? ORDER BY ord, id');
    $stmt->execute([$category]);
    return array_map(static fn(array $r): array => ['id' => (int)$r['id'], 'label' => (string)$r['label'],
        'percentage' => $r['percentage'] === null ? '' : (string)$r['percentage'], 'count' => (int)$r['count']], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/** Label, count and percentage of the form; an empty percentage is null: worked out from the counts. */
function cms_survey_input(): array
{
    $text = static fn(string $key): string => trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
    $label = mb_substr($text('label'), 0, 255);
    $percentage = str_replace(',', '.', rtrim($text('percentage'), '% '));
    if ($label === '') {
        throw new DomainException('Please enter a label.');
    }
    if (!ctype_digit($text('count') ?: '0')) {
        throw new DomainException('The count must be a whole number.');
    }
    if ($percentage !== '' && (!is_numeric($percentage) || $percentage < 0 || $percentage > 100)) {
        throw new DomainException('The percentage must be between 0 and 100.');
    }
    return [$label, min(2147483647, (int)$text('count')), $percentage === '' ? null : round((float)$percentage, 2)];
}

/** Works out percentages from the counts: of one entry, or of all in the category. */
function cms_survey_recalc(PDO $db, int $category, ?int $entry = null): void
{
    $stmt = $db->prepare('SELECT COALESCE(SUM(count), 0) FROM survey_entries WHERE category_id = ?');
    $stmt->execute([$category]);
    $total = (int)$stmt->fetchColumn();
    $db->prepare('UPDATE survey_entries SET percentage = ' . ($total ? 'ROUND(count / ' . $total . ' * 100, 2)' : '0') . ' WHERE category_id = ?' . ($entry ? ' AND id = ?' : ''))
        ->execute($entry ? [$category, $entry] : [$category]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_answer(function () use ($db): ?array {
        // Whatever changes here, the public survey pages must not keep the old copy.
        cms_hws_clear_page_cache();
        $category = (int)($_POST['category_id'] ?? 0);
        $entry = (int)($_POST['entry_id'] ?? 0);
        if (isset($_POST['set_source'])) {
            $source = ($_POST['source'] ?? '') === 'official' ? 'official' : 'server';
            cms_set_setting('hwsurvey_source', $source);
            cms_admin_log('Hardware survey source set to ' . $source);
            return null;
        }
        if (isset($_POST['add_category'])) {
            $slug = trim((string)($_POST['slug'] ?? ''));
            $title = trim((string)($_POST['title'] ?? ''));
            if ($slug === '' || $title === '') {
                throw new DomainException('Please enter an ID and a title.');
            }
            $stmt = $db->prepare('SELECT 1 FROM survey_categories WHERE slug = ?');
            $stmt->execute([$slug]);
            if ($stmt->fetchColumn()) {
                throw new DomainException('There is a category with this ID already.');
            }
            $db->prepare('INSERT INTO survey_categories (slug, title) VALUES (?, ?)')->execute([$slug, $title]);
            cms_admin_log('Added survey category ' . $slug);
            return null;
        }
        if (isset($_POST['delete_category'])) {
            $db->prepare('DELETE FROM survey_entries WHERE category_id = ?')->execute([$category]);
            $db->prepare('DELETE FROM survey_categories WHERE id = ?')->execute([$category]);
            cms_admin_log('Deleted survey category ' . $category);
            return null;
        }
        if ($entry) {
            $stmt = $db->prepare('SELECT category_id FROM survey_entries WHERE id = ?');
            $stmt->execute([$entry]);
            $category = (int)$stmt->fetchColumn();
            if (!$category) {
                throw new DomainException('This entry is gone. Please reload the page.');
            }
        }
        if (isset($_POST['add_entry'])) {
            $stmt = $db->prepare('SELECT 1 FROM survey_categories WHERE id = ?');
            $stmt->execute([$category]);
            if (!$stmt->fetchColumn()) {
                throw new DomainException('This category is gone. Please reload the page.');
            }
            [$label, $count, $percentage] = cms_survey_input();
            $stmt = $db->prepare('SELECT COALESCE(MAX(ord), 0) + 1 FROM survey_entries WHERE category_id = ?');
            $stmt->execute([$category]);
            $db->prepare('INSERT INTO survey_entries (category_id, label, count, percentage, ord) VALUES (?, ?, ?, ?, ?)')->execute([$category, $label, $count, $percentage, (int)$stmt->fetchColumn()]);
            if ($percentage === null) {
                cms_survey_recalc($db, $category, (int)$db->lastInsertId());
            }
            cms_admin_log('Added survey entry to category ' . $category);
        } elseif (isset($_POST['save_entry']) && $entry) {
            [$label, $count, $percentage] = cms_survey_input();
            $db->prepare('UPDATE survey_entries SET label = ?, count = ?, percentage = ? WHERE id = ?')->execute([$label, $count, $percentage, $entry]);
            if ($percentage === null) {
                cms_survey_recalc($db, $category, $entry);
            }
            cms_admin_log('Updated survey entry ' . $entry);
        } elseif (isset($_POST['delete_entry']) && $entry) {
            $db->prepare('DELETE FROM survey_entries WHERE id = ?')->execute([$entry]);
            cms_admin_log('Deleted survey entry ' . $entry);
        } elseif (isset($_POST['recalculate'])) {
            cms_survey_recalc($db, $category);
            cms_admin_log('Recalculated percentages of survey category ' . $category);
        } else {
            throw new DomainException('Unknown action.');
        }
        return ['entries' => cms_survey_entries($db, $category)];
    });
}
if (isset($_GET['entries'])) {
    header('Content-Type: application/json');
    exit(json_encode(['ok' => true, 'entries' => cms_survey_entries($db, (int)$_GET['entries'])], JSON_INVALID_UTF8_SUBSTITUTE));
}

$categories = $db->query('SELECT c.id, c.title, (SELECT COUNT(*) FROM survey_entries e WHERE e.category_id = c.id) AS entries FROM survey_categories c ORDER BY c.ord, c.id')->fetchAll(PDO::FETCH_ASSOC);
$surveySource = cms_hws_source();
$surveyMachines = cms_hws_server_machine_count();
require_once __DIR__ . '/admin_header.php';
echo cms_admin_popup_assets();
?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<style>
.survey-source{border:2px solid #3498db;border-left-width:8px;border-radius:6px;background:#eef6fc;color:#222;padding:14px 18px;margin-bottom:24px}
.survey-source h3{margin:0 0 10px;font-size:18px;color:#222}
.survey-source label{display:block;margin:0 0 10px;padding:8px 10px;background:#fff;border:1px solid #b9d7ec;border-radius:4px;color:#222;font-weight:normal;cursor:pointer}
.survey-source label input{display:inline-block;width:auto;margin-right:8px}
.survey-source p{margin:10px 0 0;color:#444}
.survey-line{border:0;border-top:2px solid #999;margin:28px 0 18px}
.survey-add input{width:auto!important;display:inline-block;padding:6px}
.survey-popup .cms-popup-box{max-width:820px}
.survey-popup table{width:100%;border-collapse:collapse;background:#fff}
.survey-popup :is(th,td){border:1px solid #ccc;padding:5px 8px;color:#222;text-align:left;background:#fff}
.survey-popup th{background:#e4e4e4}
.survey-popup td:last-child{white-space:nowrap;width:1%}
.survey-rows{max-height:45vh;overflow:auto;border:1px solid #ccc}
.survey-popup .cms-popup-box .survey-new{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
.survey-popup .cms-popup-box .survey-new label{margin:0;flex:1 1 110px}
.survey-popup .cms-popup-box .survey-new label:first-child{flex-basis:240px}
</style>
<h2>Survey Statistics</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">The hardware survey page of the 2004 - 2007 themes (status/survey.html). The 2008+ pages are under <a href="hwsurvey.php">Hardware Survey (2008+)</a>.</p>
<div class="survey-source">
<h3>Data source (all survey pages)</h3>
<label><input type="radio" name="source" value="official"<?php echo $surveySource === 'official' ? ' checked' : ''; ?>><strong>Valve's published results</strong><br>2004 for themes before 2006, 2006 for the 2006 themes, the categories below for 2007</label>
<label><input type="radio" name="source" value="server"<?php echo $surveySource === 'server' ? ' checked' : ''; ?>><strong>This server's survey data</strong><br><?php echo number_format($surveyMachines); ?> received from Steam2 and Steam3 clients</label>
<button type="button" class="btn btn-primary" id="saveSource">Save data source</button>
<?php if ($surveySource === 'server') : ?>
<p>The site shows the server's data now; the categories and entries below are only shown when Valve's results are selected.</p>
<?php endif; ?>
</div>
<p role="status" id="message" style="color:#a00000;font-weight:bold"></p>
<h3>Categories</h3>
<table class="data-table">
<tr><th>Title</th><th style="width:1%">Entries</th><th style="width:1%">Actions</th></tr>
<?php foreach ($categories as $c) : ?>
<tr data-id="<?php echo (int)$c['id']; ?>" data-title="<?php echo htmlspecialchars((string)$c['title']); ?>">
<td><?php echo htmlspecialchars((string)$c['title']); ?></td>
<td class="survey-count"><?php echo (int)$c['entries']; ?></td>
<td style="white-space:nowrap"><button type="button" class="btn btn-primary btn-small edit-category">Edit</button> <button type="button" class="btn btn-danger btn-small delete-category">Delete</button></td>
</tr>
<?php endforeach; ?>
</table>
<hr class="survey-line">
<h3>Add Category</h3>
<form id="addCategory" class="survey-add">
<input type="text" name="slug" placeholder="ID" aria-label="ID" required>
<input type="text" name="title" placeholder="Title" aria-label="Title" required>
<button class="btn btn-primary">Add</button>
</form>
<template id="entriesPopup">
<div class="cms-popup survey-popup" role="dialog" aria-modal="true" aria-labelledby="entriesTitle">
<div class="cms-popup-box">
<h3 id="entriesTitle"></h3>
<div class="survey-rows"><table><thead><tr><th>Label</th><th>Percent</th><th>Count</th><th>Actions</th></tr></thead><tbody></tbody></table></div>
<p class="cms-popup-message" role="alert"></p>
<h3 style="margin-top:16px">Add entry</h3>
<form class="survey-new">
<label>Label <input type="text" name="label" maxlength="255" required></label>
<label>Percent <input type="number" name="percentage" min="0" max="100" step="0.01" placeholder="from the count"></label>
<label>Count <input type="number" name="count" min="0" step="1" required></label>
<button type="submit">Add</button>
</form>
<p>Leave the percentage empty to have it worked out from the counts.</p>
<p><button type="button" class="recalculate">Work out all percentages from the counts</button> <button type="button" class="cms-popup-close">Close</button></p>
</div>
</div>
</template>
</div>
<script>
$(function () {
    var token = <?php echo json_encode(cms_get_csrf_token()); ?>, popup = adminPopup('entriesPopup'), $box = popup.$, $body = $box.find('tbody'), $said = $box.find('.cms-popup-message'), $row, category;
    function send(fields) { return adminPost('survey_stats.php', fields, token, $('#message')); }
    function reload() { location.reload(); }
    function button(label, name) { return $('<button type="button">').text(label).addClass(name); }
    function show(entries) {
        $body.empty();
        entries.forEach(function (entry) {
            $('<tr>').data('entry', entry).append($('<td>').text(entry.label), $('<td>').text(entry.percentage === '' ? '' : entry.percentage + '%'), $('<td>').text(entry.count),
                $('<td>').append(button('Edit', 'edit-entry'), button('Delete', 'delete-entry'), button('Save', 'save-entry').hide(), button('Cancel', 'cancel-entry').hide())).appendTo($body);
        });
        if (!entries.length) $body.append('<tr><td colspan="4">There are no entries yet.</td></tr>');
        $row.find('.survey-count').text(entries.length);
    }
    function change(fields) { return adminPost('survey_stats.php', fields, token, $said).done(function (answer) { show(answer.entries); }); }
    // Between text and text boxes.
    function editing($tr, on) {
        var entry = $tr.data('entry'), $cells = $tr.children();
        if (on) {
            $cells.eq(0).empty().append($('<input type="text" maxlength="255" aria-label="Label">').val(entry.label));
            $cells.eq(1).empty().append($('<input type="number" min="0" max="100" step="0.01" aria-label="Percent">').val(entry.percentage));
            $cells.eq(2).empty().append($('<input type="number" min="0" step="1" aria-label="Count">').val(entry.count));
            $cells.eq(0).find('input').trigger('focus');
        } else {
            $cells.eq(0).text(entry.label);
            $cells.eq(1).text(entry.percentage === '' ? '' : entry.percentage + '%');
            $cells.eq(2).text(entry.count);
        }
        $tr.find('.edit-entry,.delete-entry').toggle(!on);
        $tr.find('.save-entry,.cancel-entry').toggle(on);
    }
    $('.edit-category').on('click', function () {
        $row = $(this).closest('tr');
        category = $row.data('id');
        $('#message').text('');
        $.getJSON('survey_stats.php', { entries: category }).done(function (answer) {
            $('#entriesTitle').text($row.data('title'));
            $box.find('form')[0].reset();
            show(answer.entries);
            popup.open();
        }).fail(function () { adminSay($('#message'), window.CMS_POPUP_FAILED); });
    });
    $body.on('click', '.edit-entry', function () { editing($(this).closest('tr'), true); });
    $body.on('click', '.cancel-entry', function () { $said.text(''); editing($(this).closest('tr'), false); });
    $body.on('click', '.save-entry', function () {
        var $tr = $(this).closest('tr'), $fields = $tr.find('input');
        change({ save_entry: 1, entry_id: $tr.data('entry').id, label: $fields.eq(0).val(), percentage: $fields.eq(1).val(), count: $fields.eq(2).val() });
    });
    $body.on('keydown', 'input', function (e) {
        if (e.key === 'Enter') $(this).closest('tr').find('.save-entry').trigger('click');
    });
    $body.on('click', '.delete-entry', function () {
        var entry = $(this).closest('tr').data('entry');
        if (confirm('Delete the entry "' + entry.label + '"?')) change({ delete_entry: 1, entry_id: entry.id });
    });
    $box.find('form').on('submit', function (e) {
        e.preventDefault();
        var form = this;
        change($(form).serialize() + '&add_entry=1&category_id=' + category).done(function () { form.reset(); $box.find('.survey-rows').scrollTop(1e6); });
    });
    $box.find('.recalculate').on('click', function () {
        if (confirm('Replace all percentages of this category with those worked out from the counts?')) change({ recalculate: 1, category_id: category });
    });
    $('.delete-category').on('click', function () {
        var $tr = $(this).closest('tr');
        if (confirm('Delete the category "' + $tr.data('title') + '" with its entries?')) send({ delete_category: 1, category_id: $tr.data('id') }).done(reload);
    });
    $('#addCategory').on('submit', function (e) { e.preventDefault(); send($(this).serialize() + '&add_category=1').done(reload); });
    $('#saveSource').on('click', function () { send({ set_source: 1, source: $('input[name=source]:checked').val() }).done(reload); });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
