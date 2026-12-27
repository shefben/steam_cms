<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
include_once("includes/inc/misc.php");
include_once("includes/inc/app.php");
application_start();
$ip = userIP();
unset($_APP["bad_ip"][$ip]);
//if too many failed logins, don't allow access
if ($_APP["bad_ip"][$ip]["count"] >= 10){
	//check timestamp
	$timestamp = date('m-d-Y H:i:s', $_APP["bad_ip"][$ip]["date"]);
	
	$now = time();
	$then = $_APP["bad_ip"][$ip]["date"];
	$future = $then + 1800;
?>
<html>
<head>
<title>Too many login attempts</title>
<meta http-equiv="content-type" content="text/html; charset=utf-8">
<script type="text/javascript" src="includes/js/countdown.js" defer="defer"></script>
<meta scheme="countdown1" name="event_redirecturl" content="index.php?area=cafe/cafeLogin">
<meta scheme="countdown1" name="d_hidezero" content="1">
<meta scheme="countdown1" name="h_hidezero" content="1">
<meta scheme="countdown1" name="m_hidezero" content="1">
<meta scheme="countdown1" name="s_hidezero" content="1">
</head>
<body>
<?php
echo "<br><br>Too many login attempts from $ip. ";
echo "You are unable to attempt another login for another ";
echo '<span id="countdown1">'.date('Y-m-d H:i:s', $future).' GMT-07:00</span>';
if ((1800 - ($now - $then)) <= 0){
	unset($_APP["bad_ip"][$ip]);
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/cafeLogin";
} else {
	echo "</body>";
die();
}
}
if ( $user->bAuthenticated )
{
	if ( $goto == "" ){
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
	} else {
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/".$goto;
	}
} elseif ( $_event == "login" ) {
	// the right password for an account no administrator has accepted yet
	$pending = strpos( (string)$user->error, 'waiting for approval' ) !== false ? '&err=pending' : '';
	if ( $goto == "" ){
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/loginFailure".$pending;
	} else {
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/loginFailure&goto=".$goto.$pending;
	}
} else {
	if ( $err == "login" || $err == "" )
	{
		$msg_title = "LOG-IN FAILED.";
		$msg = "Your cafe id and password do not match any that we have on file,<br>or there were too many wrong attempts. Please try again later.";
	} elseif ( $err == "pending" ) {
		$msg_title = "ACCOUNT NOT APPROVED YET.";
		$msg = "Your cyber caf&eacute; sign-up has been received and is waiting for approval.<br>You will be able to log in as soon as it has been approved.";
	}	else {
		$msg_title = "SYSTEM ERROR.";
		$msg = 'The system encountered an error.  Please try logging in<br>again.  If this problem persists, please <a href="http://support.steampowered.com/cgi-bin/cafesupport.cfg/php/enduser/std_alp.php">contact Valve</a>.';
	}
	$DISPLAY[ 'content' ] = file_get_contents('includes/cafe/loginfailure.html');
	$DISPLAY[ 'title' ] = "Logged Out - Valve Cyber Caf&eacute; Program";
	$DISPLAY[ 'content' ] = preg_replace( "/%goto%/", (string)$goto, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%msg%/", (string)$msg, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%msg_title%/", (string)$msg_title, $DISPLAY[ 'content' ] );
}
application_end();
?>