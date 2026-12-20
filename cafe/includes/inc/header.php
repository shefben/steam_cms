<?php
header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Date in the past

// Every cafe page is routed through one of the scripts that include this
// file, so the bridge to the CMS theme header is loaded here rather than
// repeated in each of them.
require_once __DIR__ . '/cmsheader.php'; 
?>