<?php
session_start();

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
include_once( 'includes/inc/browser_detection.php' );

if ($_SESSION['certed'] == "YES" || $_COOKIE['certed'] == "YES"){
	//$DISPLAY[ 'reload' ] = "index.php?area=cafe/Certed";
}

// The live site generated the PC's client certificate with IE's XEnroll
// ActiveX control, so every other browser was sent to IERequired. The emulator
// identifies a café PC by its address instead (see genrequest.php), which any
// browser can do, so the IE check is gone.


if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$c3 = new C3_Wrapper();
	if (!$_GET['loc']){
	$loc = $user->nAccountId;
	}

	$DISPLAY['content'] = file_get_contents('includes/cafe/addpc.html');

	$DISPLAY['title'] = "Add Computer - Valve Cyber Caf&eacute; Program";
	$show_add_error_single = "none";
	$single_error_icon = "";
	// genrequest.php sends a refusal back as ?adderror=<message>.
	if ( isset( $_GET[ 'adderror' ] ) && $_GET[ 'adderror' ] !== "" )
	{
		$show_add_error_single = "block";
		$single_error_icon = "img/ico_alert.gif";
		$single_error_message = htmlspecialchars( (string)$_GET[ 'adderror' ] );
	}
	$name = htmlspecialchars( isset( $_GET[ 'name' ] ) ? (string)$_GET[ 'name' ] : "" );
	// add computers / location stuff
	$locations = "";
	$AccountLocations = $c3->GetAccountLocations( $user->sAccountId, $user->sPassword, $user->nAccountId );
	$AccountLocations = $AccountLocations->diffgram->NewDataSet;

	foreach ( $AccountLocations as $AccountLocation )
	{
		if (strtolower($AccountLocation->status) != "closed"){
		if ( $AccountLocation->locationID == $user->nAccountId )
			$default_note = " (default)";
		else
			$default_note = "";

		if ( !empty( $loc ) && $loc == $AccountLocation->locationID )
			$is_selected = " SELECTED";
		else
			$is_selected = "";

		$locations .= '<option value="'.$AccountLocation->locationID.'"'.$is_selected.'>'.cafe_html($AccountLocation->locationName).$default_note.'</option>'."\n";
	}
	}
	
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	if ( empty( $single_error_icon ) ) { $single_error_icon = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%single_error_icon%/", $single_error_icon, $DISPLAY[ 'content' ] );
	if ( empty( $single_error_message ) ) { $single_error_message = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%single_error_message%/", $single_error_message, $DISPLAY[ 'content' ] );
	if ( empty( $show_add_error_single ) ) { $show_add_error_single = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%show_add_error_single%/", $show_add_error_single, $DISPLAY[ 'content' ] );
	if ( empty( $name ) ) { $name = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%sname%/", $name, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%adds_locations%/", $locations, $DISPLAY[ 'content' ] );
	
	
	//break down the url and count it (building out beta link)
   $pieces = explode("/", $_SERVER['PHP_SELF']);
   $count = (count($pieces) - 1);
   //build out the path
   $x = 1;
   $path = '';
   while ($x < $count){
  	$path .= "/".$pieces[$x]; 
  	$x++;
  	}
  	$DISPLAY[ 'content' ] = preg_replace( "/%path%/", $path, $DISPLAY[ 'content' ] );

	
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=managepcs";
}

?>