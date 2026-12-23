<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/locationnew.html');
	$DISPLAY['title'] = "Add Location - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", strtoupper( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );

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
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress1%/", $user->sAddress1, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress2%/", $user->sAddress2, $DISPLAY[ 'content' ] );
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
	$DISPLAY[ 'content' ] = preg_replace( "/%sCity%/", $user->sCity, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactAltPhone%/", $user->sContactAltPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactEmail%/", $user->sContactEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactFax%/", $user->sContactFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactPhone%/", $user->sContactPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCountry%/", $user->sCountry, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sDateClosed%/", $user->sDateClosed, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sEmail%/", $user->sEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sLicenseVersion%/", $user->sLicenseVersion, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sNameOnCard%/", $user->sNameOnCard, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOther%/", $user->sOther, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOwnerAccountID%/", $user->sOwnerAccountID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPayPal%/", $user->sPayPal, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPhone%/", $user->sPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPostalCode%/", $user->sPostalCode, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPromoExpiration%/", $user->sPromoExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPublicEmail%/", $user->sPublicEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringFrequency%/", $user->sRecurringFrequency, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringProfileID%/", $user->sRecurringProfileID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRepAccountID%/", $user->sRepAccountID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStartDate%/", $user->sStartDate, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sState%/", $user->sState, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStatus%/", $user->sStatus, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactAltPhone%/", $user->sTechContactAltPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactEmail%/", $user->sTechContactEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactFax%/", $user->sTechContactFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactName%/", $user->sTechContactName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactPhone%/", $user->sTechContactPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTerms%/", $user->sTerms, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sType%/", $user->sType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", $user->sURL, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", $user->sWireTransfer, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", $user->sBillName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", $user->sBillPhone, $DISPLAY[ 'content' ] );

if ( $user->bAuthenticated && !empty( $_event ) && $_event == "newlocation" ){
// intialize C3 methods
$c3 = new C3_Wrapper();
//$test = $c3-> UpdateCafeLocation( $user->nAccountId, $user->sAccountId, $user->sPassword, $user->sCafeName, $sAddress1, $sAddress2, $sCity, $sState, $sCountry, $sPostalCode, $user->sPhone, $user->nVttId, $user->nDirectory, $sURL, $user->sRepAccountID, $user->sOwnerAccountID, $user->sAttention );
$bDirectory = "true";
//first we add the location
$test = $c3-> AddCafeLocation( $user->sCafeAccountId, $user->sPassword, $sCafeName, $sAddress1, $sAddress2, $sCity, $sState, $sCountry, $sPostalCode, $sPhone, $bDirectory, $sURL, $user->sRepAccountID, $user->nVttId, $user->sAttention );
// (C3 calls return FALSE on failure; setting ->error on that is fatal in PHP 8.)

//echo "<font color=red><b>error: ".$test->error."</b></font><br>";

//now we get the new location nAccountId
	$AccountLocations = $c3->GetAccountLocations( $user->sAccountId, $user->sPassword, $user->nAccountId );
	$AccountLocations = $AccountLocations->diffgram->NewDataSet;
	foreach ( $AccountLocations as $AccountLocation )
	{
		if (strtoupper($AccountLocation->locationName) == strtoupper($sCafeName)){
			$location_id = $AccountLocation->locationID;
		}
	}
//now we can add in the contact information
$test = $c3->UpdateContacts( $user->sAccountId, $user->sPassword, $location_id, $sCafeOwner, $sContactEmail, $sContactPhone, $sContactAltPhone, $sContactFax, $sTechContactName, $sTechContactEmail, $sTechContactPhone, $sTechContactAltPhone, $sTechContactFax);

$DISPLAY[ 'reload' ] = "index.php?area=cafe/locations";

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
		if ($GetCountry->code == $user->sCountry){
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
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=locationNew";
}
?>