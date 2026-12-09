<?php
// Target of the mod_rewrite fallback in Steam/.htaccess: the address bar shows
// the requested path, so build a mount-point-absolute base for the logo
// (/<mount>/Steam/index.php -> /<mount>).
$cms_base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/Steam/index.php'))), '/');
$missing_path = htmlspecialchars((string)($_GET['path'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"> 
<html> 
<head> 
	<title>Steam - Marketing Message</title> 
<style> 
body {
	background-color: #4C5844;
	font-family: Verdana, Arial, Helvetica, sans-serif;
	color: #FFFFFF;
	font-size:75%;
	margin:80px 0px 0px 0px;
	line-height:1.4em;
}
a {
	color:white;
}
</style> 
</head> 
<body> 
<center> 
<br> 
<img src="<?php echo $cms_base; ?>/images/steamLogoOldGreen.jpg" alt="Steam Logo"><br> 
<br><br> 
<div style="background:#333d33;width:400px;padding:20px;"> 
<b style="color:#C4B550;">This marketing message is missing.</b><br> 
<br> 
Missing path:
<br>
Steam/<?php echo $missing_path; ?>index.html<br> 
</div> 
<br><br> 
Really sorry about that,<br>please return to Steam now.</center> 
 
</body> 
</html> 