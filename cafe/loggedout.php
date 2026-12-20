<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
if ( $user->bAuthenticated )
{
	if ( $goto == "" )
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
	else
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/".$goto;
} elseif ( $_event == "login" ){
	if ( $goto == "" )
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/loginFailure";
	else
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/loginFailure&goto=".$goto;
} elseif ( $_event == "logout" ){
	session_destroy();
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/cafeHome";

} else {
	session_destroy();
	$DISPLAY[ 'content' ] = file_get_contents('includes/cafe/loggedOut.html');
	$DISPLAY[ 'title' ] = "Logged Out - Valve Cyber Caf&eacute; Program";
	
	if ($loc){
	$goto=$goto."&loc=".$loc;
	}
	$DISPLAY[ 'content' ] = preg_replace( "/%goto%/", (string)$goto, $DISPLAY[ 'content' ] );
}
  
?>