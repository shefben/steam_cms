<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$c3 = new C3_Wrapper();

	$primary = (isset($_REQUEST['primary'])) ? $_REQUEST['primary'] : 0;
	if(!$loc || $primary)
	{
		$loc = $user->sCafeAccountId;
	}
	$GetLocationDetail = $c3->GetLocationDetails( $user->sAccountId, $user->sPassword, $loc );
	if ( !is_object( $GetLocationDetail ) )
	{
		// Not one of this café's locations (or no longer there).
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/locations";
		return;
	}
	$GetLocationDetail->error = $c3->error;
	
	$DISPLAY['content'] = file_get_contents('includes/cafe/addressedit.html');
	$DISPLAY['title'] = "Edit Info - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", strtoupper( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_id%/", strtoupper( $GetLocationDetail->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CAFE_NAME%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_name%/", ucwords( strtolower( $GetLocationDetail->sCafeName ) ), $DISPLAY[ 'content' ] );

//	ob_start();
//	var_dump($GetLocationDetail);
//	$x = ob_get_contents();
//	ob_end_clean();
//	$DISPLAY['content'] = str_replace('%debug%', "<pre>$x</pre>", $DISPLAY['content']);
	
	//is location listed in directory?
	if (strtolower( $GetLocationDetail->nDirectory ) == 1){
		$bDirectory_status = "checked";
	} else {
		$bDirectory_status = "";
	}
	//echo "directory".$bDirectory_status."/".$GetLocationDetail->bDirectory."/".$GetLocationDetail->nDirectory;
	$DISPLAY[ 'content' ] = preg_replace( "/%bDirectory_status%/", $bDirectory_status, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%bAdministrator%/", $user->bAdministrator, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%bAuthenticated%/", $user->bAuthenticated, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dblRecurringAmount%/", $user->dblRecurringAmount, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dPasswordLastChanged%/", $user->dPasswordLastChanged, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nAccountId%/", $user->nAccountId, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBetaSeats%/", $user->nBetaSeats, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBillType%/", $user->nBillType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nConcurrentSteamConnections%/", $user->nConcurrentSteamConnections, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nDirectory%/", $user->nDirectory, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nEnabled%/", $user->nEnabled, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nRemainingTime%/", $user->nRemainingTime, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nVttId%/", $user->nVttId, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAccountExpiration%/", $user->sAccountExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress1%/", $GetLocationDetail->sAddress1, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress2%/", $GetLocationDetail->sAddress2, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAttention%/", $user->sAttention, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress1%/", $user->sBillAddress1, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress2%/", $user->sBillAddress2, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCity%/", $user->sBillCity, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCountry%/", $user->sBillCountry, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillingFax%/", $user->sBillingFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPostalCode%/", $user->sBillPostalCode, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillState%/", $user->sBillState, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeAccountId%/", $user->sCafeAccountId, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeName%/", $user->sCafeName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeOwner%/", $user->sCafeOwner, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardExpiration%/", $user->sCardExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardNumber%/", $user->sCardNumber, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardType%/", $user->sCardType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCity%/", $GetLocationDetail->sCity, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactAltPhone%/", $user->sContactAltPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactEmail%/", $user->sContactEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactFax%/", $user->sContactFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactPhone%/", $user->sContactPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCountry%/", $GetLocationDetail->sCountry, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sDateClosed%/", $user->sDateClosed, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sEmail%/", $user->sEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sLicenseVersion%/", $user->sLicenseVersion, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sNameOnCard%/", $user->sNameOnCard, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOther%/", $user->sOther, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOwnerAccountID%/", $user->sOwnerAccountID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPayPal%/", $user->sPayPal, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPhone%/", $GetLocationDetail->sPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPostalCode%/", $GetLocationDetail->sPostalCode, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPromoExpiration%/", $user->sPromoExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPublicEmail%/", $user->sPublicEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringFrequency%/", $user->sRecurringFrequency, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringProfileID%/", $user->sRecurringProfileID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRepAccountID%/", $user->sRepAccountID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStartDate%/", $user->sStartDate, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sState%/", $GetLocationDetail->sState, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStatus%/", $user->sStatus, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactAltPhone%/", $user->sTechContactAltPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactEmail%/", $user->sTechContactEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactFax%/", $user->sTechContactFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactName%/", $user->sTechContactName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactPhone%/", $user->sTechContactPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTerms%/", $user->sTerms, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sType%/", $user->sType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", $GetLocationDetail->sURL, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", $user->sWireTransfer, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", $user->sBillName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", $user->sBillPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%primary%/", $primary, $DISPLAY[ 'content' ] );

if ( $user->bAuthenticated && !empty( $_event ) && $_event == "updateaddress" && $loc){

// intialize C3 methods
$C3 = new C3_Wrapper();
//if this the primary location?
if (strtoupper($GetLocationDetail->sCafeAccountId) == strtoupper($user->sCafeAccountId)){
	if (!$bDirectory){
	$bDirectory = "false";
	}
$test = $C3-> UpdateCafeDetails( $user->sAccountId, $user->sPassword, $sAddress1, $sAddress2, $sCity, $sState, $sPostalCode, $sCountry, $sPhone, $sCafeName, $sURL, $bDirectory );
} else {
	if (!$bDirectory){
	$bDirectory = "false";
	}
	$test = $C3-> UpdateLocationDetails( $user->sAccountId, $user->sPassword, $GetLocationDetail->sCafeAccountId, $sAddress1, $sAddress2, $sCity, $sState, $sPostalCode, $sCountry, $sPhone, $sCafeName, $sURL, $bDirectory );
}

// (C3 calls return TRUE/FALSE here; setting ->error on that is fatal in PHP 8.)

//echo "<font color=red><b>error: ".$test->error."</b></font><br>";

if($primary)
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
}
else 
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/locationDetails&loc=".$loc;
}

}
if ($user->sRepAccountID == NULL){
	$sRepID = 0;
} else {
	$sRepID = $user->sRepAccountID;
}

$c3 = new C3_Wrapper();
$GetCountries = $c3->GetCountries( $sRepID );
$GetCountries = $GetCountries->diffgram->NewDataSet;
$locations .= "<select name=\"sCountry\" class=\"formTextInput\">";
if ($GetCountries != NULL){
foreach ( $GetCountries as $GetCountry )
	{
		$locations .= " <option ";
		if ($GetCountry->code == $GetLocationDetail->sCountry){
			$locations .= " selected ";
		}
		$locations .= "value=\"$GetCountry->code\">$GetCountry->description</option>";				
	}
}
	$locations .= "</select>";
	$DISPLAY[ 'content' ] = preg_replace( "/%country_listing%/", $locations, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=addressEdit&loc=".$loc;
}

?>