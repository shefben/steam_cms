<?php
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_pages']);
require_once 'admin_header.php';
?>
<h2>Troubleshooter Administration</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Configure troubleshooter tool settings.</p>
<ul>
  <li><a href="troubleshooter_manage.php">Manage Troubleshooter</a></li>
  <li><a href="troubleshooter_requests.php">Support Requests</a></li>
</ul>
<?php include 'admin_footer.php'; ?>
