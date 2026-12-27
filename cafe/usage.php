<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/usage.html');
	$DISPLAY['title'] = "Usage - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );

	if ($_GET['loc']){
	$_SESSION['loc_vtt'] = (int)$_GET['loc']; // graphing/ names a file after it
	$DISPLAY[ 'content' ] = preg_replace( "/%first_xml%/", "xml_2_days_loc", $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%second_xml%/", "xml_7_days_loc", $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%third_xml%/", "xml_30_days_loc", $DISPLAY[ 'content' ] );
	} else {
	$DISPLAY[ 'content' ] = preg_replace( "/%first_xml%/", "xml_2_days", $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%second_xml%/", "xml_7_days", $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%third_xml%/", "xml_30_days", $DISPLAY[ 'content' ] );
	}
	
/*
	$code = substr( $user->sCafeAccountId, 0, 2 );
	$xml_file = "graphing/data/".$code."/".$user->sCafeAccountId."/2days.xml";
	if ( file_exists( $xml_file ) )
		$last_update_2d = "<i>Last updated on: ".date( "D M j, g:ia", filemtime( $xml_file ) )."</i>";

	// last updated time for the 2day graph
	$DISPLAY[ 'content' ] = preg_replace( "/%last_updated_2d%/", $last_update_2d, $DISPLAY[ 'content' ] );
*/
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=usage";
}

?>