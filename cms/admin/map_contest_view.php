<?php
/**
 * One Half-Life 2: Deathmatch Map Making Contest entry: the entrant's details,
 * map details, file downloads and screenshots (served by map_contest_file.php
 * from private storage; a click opens the full image in an overlay).
 */
require_once 'admin_header.php';
cms_require_permission('manage_pages');
$db = cms_get_db();
$id = (int)($_GET['id'] ?? 0);
$st = $db->prepare('SELECT * FROM map_contest_entries WHERE id = ?');
$st->execute([$id]);
$entry = $st->fetch(PDO::FETCH_ASSOC);
if (!$entry) {
    echo '<p>Entry not found.</p>';
    include 'admin_footer.php';
    exit;
}
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$file = static fn(string $f) => 'map_contest_file.php?id=' . $id . '&amp;f=' . $f;
$labels = [
    'created' => 'Submitted', 'full_name' => 'Full legal name', 'address' => 'Address', 'city' => 'City', 'state' => 'State/Province',
    'country' => 'Country', 'zip' => 'Zip or Postal Code', 'dob' => 'Date of Birth', 'phone' => 'Phone', 'email' => 'Email',
    'group_name' => 'Group Name', 'group_member1' => 'Group member 1', 'group_member2' => 'Group member 2', 'group_member3' => 'Group member 3',
    'group_member4' => 'Group member 4', 'map_name' => 'Map Name', 'map_description' => 'Map Description',
    'recommended_players' => 'Recommended Players', 'game_mode' => 'Game Mode', 'development_time' => 'Development Time',
    'tools' => 'Tools Used', 'inspiration' => 'Inspiration/References', 'previous_experience' => 'Previous Mapping Experience',
    'additional_comments' => 'Additional Comments', 'how_did_you_hear' => 'How did you hear about this contest?',
];
$agreed = ['original_work' => 'Original work', 'agree_rules' => 'Agreed to rules', 'agree_license' => 'Granted license', 'confirm_age' => '13 or older'];
?>
<h2>Map Contest Submission</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;"><a href="map_contest_submissions.php">&laquo; Back to all submissions</a></p>
<table class="data-table">
<?php foreach ($labels as $k => $label): if ((string)$entry[$k] === '') continue; ?>
<tr><th style="width:240px;"><?php echo $h($label); ?></th><td><?php echo nl2br($h($entry[$k])); ?></td></tr>
<?php endforeach; ?>
<tr><th>Confirmations</th><td><?php echo $h(implode(', ', array_map(fn($k) => $agreed[$k] . ': ' . ($entry[$k] ? 'yes' : 'no'), array_keys($agreed)))); ?></td></tr>
<tr><th>Files</th><td>
<?php echo $entry['map_file'] ? '<a class="btn btn-primary btn-small" href="' . $file('map') . '">Download map</a> ' : 'No map file. '; ?>
<?php echo $entry['source_files'] ? '<a class="btn btn-secondary btn-small" href="' . $file('source') . '">Download source files</a>' : ''; ?>
</td></tr>
</table>
<?php $shots = array_filter(['ss1' => $entry['screenshot1'], 'ss2' => $entry['screenshot2'], 'ss3' => $entry['screenshot3']]); ?>
<?php if ($shots): ?>
<h3>Screenshots</h3>
<div class="screens">
<?php foreach (array_keys($shots) as $f): ?>
<img src="<?php echo $file($f); ?>" class="mc-thumb" width="150" style="cursor:pointer;margin-right:8px;border:1px solid #ccc;" alt="">
<?php endforeach; ?>
</div>
<div id="shotModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.8);z-index:1000;justify-content:center;align-items:center;">
<img id="shotFull" style="max-width:90%;max-height:90%;" alt="">
</div>
<script>
(function () {
    var modal = document.getElementById('shotModal');
    document.querySelectorAll('.mc-thumb').forEach(function (img) {
        img.addEventListener('click', function () {
            document.getElementById('shotFull').src = img.src;
            modal.style.display = 'flex';
        });
    });
    modal.addEventListener('click', function () { modal.style.display = 'none'; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { modal.style.display = 'none'; } });
})();
</script>
<?php endif; ?>
<?php include 'admin_footer.php'; ?>
