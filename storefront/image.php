<?php
// The id becomes part of a file name.
if (isset($_GET['id']) && is_string($_GET['id']) && preg_match('/\A[A-Za-z0-9_-]+\z/', $_GET['id'])) {
	$area = $_GET['id'];
}
else { $area = "notfound"; }

if (file_exists("image_".$area.".php") == true) {
	$area = "image_".$area;
}
else { $area = "image_notfound"; }

include $area.".php";
?>