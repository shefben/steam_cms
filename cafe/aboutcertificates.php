<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}
	$DISPLAY['content'] = file_get_contents('includes/cafe/aboutcertificates.html');
	$DISPLAY['title'] = "Cyber Caf&eacute; Online Management - Valve Cyber Caf&eacute; Program";
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( (string)$user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( (string)$user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
?>