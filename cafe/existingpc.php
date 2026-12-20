<?php
session_start();

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );


if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$c3 = new C3_Wrapper();
	if (!$_REQUEST['loc']){
	$loc = $user->nAccountId;
	}
	$DISPLAY['content'] = file_get_contents('includes/cafe/existingPC.html');
	$DISPLAY['title'] = "Add Certificate To This PC - Valve Cyber Caf&eacute; Program";
	$show_add_error_single = "none";
	$single_error_icon = "";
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

		$locations .= '<option value="'.$AccountLocation->locationID.'"'.$is_selected.'>'.$AccountLocation->locationName.$default_note.'</option>'."\n";
	}
	}
	$AllPCs = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $loc );
	$AllPCs = $AllPCs->diffgram->dsDevice;
		$temp = array();
		if ($AllPCs != NULL){
		$stop = 0;
		foreach ( $AllPCs as $PC )
		{
			//echo "PC: ".$PC->vttPCID." Name: ".$PC->deviceName." PC Loc: ".$PC->locationID." (Looking for: ".$loc.") Status: ".$PC->Enabled."<br>";
			
			if ( $PC->locationID == $loc && $PC->Enabled == "True" ){
				if ($PC->vttPCID == $_REQUEST['edit']){
				$stop = 1;
				$pcname = $PC->deviceName;
				$pcipaddress = $PC->IPAddress;
				$pcmacaddress = $PC->MACAddress;
				$VTTPCID = $PC->vttPCID;
				}
			} elseif ($stop == 0) {
				$pcname = "INVALID PC SELECTED";
				$pcipaddress = "";
				$pcmacaddress = "";
				$VTTPCID = "";
			}
		}
		}
	$DISPLAY[ 'content' ] = preg_replace( "/%VTTPCID%/", strtoupper( $VTTPCID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pcname%/", strtoupper( $pcname ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pcipaddress%/", strtoupper( $pcipaddress ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pcmacaddress%/", strtoupper( $pcmacaddress ), $DISPLAY[ 'content' ] );
	
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", strtoupper( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
	if ( empty( $single_error_icon ) ) { $single_error_icon = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%single_error_icon%/", $single_error_icon, $DISPLAY[ 'content' ] );
	if ( empty( $single_error_message ) ) { $single_error_message = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%single_error_message%/", $single_error_message, $DISPLAY[ 'content' ] );
	if ( empty( $show_add_error_single ) ) { $show_add_error_single = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%show_add_error_single%/", $show_add_error_single, $DISPLAY[ 'content' ] );
	if ( empty( $name ) ) { $name = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%sname%/", $name, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%adds_locations%/", $locations, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=existingPC";
}

?>