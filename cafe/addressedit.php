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

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_id%/", cafe_html( strtoupper( $GetLocationDetail->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CAFE_NAME%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_name%/", cafe_html( ucwords( strtolower( $GetLocationDetail->sCafeName ) ) ), $DISPLAY[ 'content' ] );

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
	$DISPLAY[ 'content' ] = preg_replace( "/%bAdministrator%/", cafe_html( $user->bAdministrator ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%bAuthenticated%/", cafe_html( $user->bAuthenticated ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dblRecurringAmount%/", cafe_html( $user->dblRecurringAmount ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dPasswordLastChanged%/", cafe_html( $user->dPasswordLastChanged ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nAccountId%/", cafe_html( $user->nAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBetaSeats%/", cafe_html( $user->nBetaSeats ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBillType%/", cafe_html( $user->nBillType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nConcurrentSteamConnections%/", cafe_html( $user->nConcurrentSteamConnections ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nDirectory%/", cafe_html( $user->nDirectory ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nEnabled%/", cafe_html( $user->nEnabled ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nRemainingTime%/", cafe_html( $user->nRemainingTime ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nVttId%/", cafe_html( $user->nVttId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAccountExpiration%/", cafe_html( $user->sAccountExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress1%/", cafe_html( $GetLocationDetail->sAddress1 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress2%/", cafe_html( $GetLocationDetail->sAddress2 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAttention%/", cafe_html( $user->sAttention ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress1%/", cafe_html( $user->sBillAddress1 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress2%/", cafe_html( $user->sBillAddress2 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCity%/", cafe_html( $user->sBillCity ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCountry%/", cafe_html( $user->sBillCountry ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillingFax%/", cafe_html( $user->sBillingFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPostalCode%/", cafe_html( $user->sBillPostalCode ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillState%/", cafe_html( $user->sBillState ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeAccountId%/", cafe_html( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeName%/", cafe_html( $user->sCafeName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeOwner%/", cafe_html( $user->sCafeOwner ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardExpiration%/", cafe_html( $user->sCardExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardNumber%/", cafe_html( $user->sCardNumber ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardType%/", cafe_html( $user->sCardType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCity%/", cafe_html( $GetLocationDetail->sCity ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactAltPhone%/", cafe_html( $user->sContactAltPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactEmail%/", cafe_html( $user->sContactEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactFax%/", cafe_html( $user->sContactFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactPhone%/", cafe_html( $user->sContactPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCountry%/", cafe_html( $GetLocationDetail->sCountry ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sDateClosed%/", cafe_html( $user->sDateClosed ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sEmail%/", cafe_html( $user->sEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sLicenseVersion%/", cafe_html( $user->sLicenseVersion ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sNameOnCard%/", cafe_html( $user->sNameOnCard ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOther%/", cafe_html( $user->sOther ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOwnerAccountID%/", cafe_html( $user->sOwnerAccountID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPayPal%/", cafe_html( $user->sPayPal ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPhone%/", cafe_html( $GetLocationDetail->sPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPostalCode%/", cafe_html( $GetLocationDetail->sPostalCode ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPromoExpiration%/", cafe_html( $user->sPromoExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPublicEmail%/", cafe_html( $user->sPublicEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringFrequency%/", cafe_html( $user->sRecurringFrequency ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringProfileID%/", cafe_html( $user->sRecurringProfileID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRepAccountID%/", cafe_html( $user->sRepAccountID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStartDate%/", cafe_html( $user->sStartDate ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sState%/", cafe_html( $GetLocationDetail->sState ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStatus%/", cafe_html( $user->sStatus ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactAltPhone%/", cafe_html( $user->sTechContactAltPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactEmail%/", cafe_html( $user->sTechContactEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactFax%/", cafe_html( $user->sTechContactFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactName%/", cafe_html( $user->sTechContactName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactPhone%/", cafe_html( $user->sTechContactPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTerms%/", cafe_html( $user->sTerms ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sType%/", cafe_html( $user->sType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", cafe_html( $GetLocationDetail->sURL ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", cafe_html( $user->sWireTransfer ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", cafe_html( $user->sBillName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", cafe_html( $user->sBillPhone ), $DISPLAY[ 'content' ] );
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