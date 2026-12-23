<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
if ( $user->bAuthenticated )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
} else {
	$DISPLAY[ 'content' ] = file_get_contents( 'includes/cafe/cafelogin.html' );
	if ($user->error) {
		$DISPLAY[ 'content' ] = str_replace('<!-- Right Collumn Content -->', '<!-- Right Collumn Content --><div style="color:red; font-weight:bold;">Login Failed: ' . htmlspecialchars($user->error) . '</div>', $DISPLAY[ 'content' ]);
	}
	$DISPLAY[ 'title' ] = "Caf&eacute; Login - Valve Cyber Caf&eacute; Program";
}
?>