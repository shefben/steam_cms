<?php
// addPC sends any browser that is not IE 5+ here: the certificate install used
// the xenroll ActiveX control. The page never had a script of its own, so the
// redirect used to fall through to the café home page (or bounce to My Café
// when logged in) and the visitor never learned why. The markup is the
// archived CertRequests/ieRequired.htm with the links pointed at this install.
include_once( 'includes/inc/header.php' );

$DISPLAY[ 'content' ] = file_get_contents( 'includes/cafe/ierequired.html' );
$DISPLAY[ 'title' ]   = "Internet Explorer Required - Valve Cyber Caf&eacute; Program";
?>
