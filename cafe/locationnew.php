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

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );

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
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress1%/", cafe_html( $user->sAddress1 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress2%/", cafe_html( $user->sAddress2 ), $DISPLAY[ 'content' ] );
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
	$DISPLAY[ 'content' ] = preg_replace( "/%sCity%/", cafe_html( $user->sCity ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactAltPhone%/", cafe_html( $user->sContactAltPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactEmail%/", cafe_html( $user->sContactEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactFax%/", cafe_html( $user->sContactFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactPhone%/", cafe_html( $user->sContactPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCountry%/", cafe_html( $user->sCountry ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sDateClosed%/", cafe_html( $user->sDateClosed ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sEmail%/", cafe_html( $user->sEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sLicenseVersion%/", cafe_html( $user->sLicenseVersion ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sNameOnCard%/", cafe_html( $user->sNameOnCard ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOther%/", cafe_html( $user->sOther ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOwnerAccountID%/", cafe_html( $user->sOwnerAccountID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPayPal%/", cafe_html( $user->sPayPal ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPhone%/", cafe_html( $user->sPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPostalCode%/", cafe_html( $user->sPostalCode ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPromoExpiration%/", cafe_html( $user->sPromoExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPublicEmail%/", cafe_html( $user->sPublicEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringFrequency%/", cafe_html( $user->sRecurringFrequency ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringProfileID%/", cafe_html( $user->sRecurringProfileID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRepAccountID%/", cafe_html( $user->sRepAccountID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStartDate%/", cafe_html( $user->sStartDate ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sState%/", cafe_html( $user->sState ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStatus%/", cafe_html( $user->sStatus ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactAltPhone%/", cafe_html( $user->sTechContactAltPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactEmail%/", cafe_html( $user->sTechContactEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactFax%/", cafe_html( $user->sTechContactFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactName%/", cafe_html( $user->sTechContactName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactPhone%/", cafe_html( $user->sTechContactPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTerms%/", cafe_html( $user->sTerms ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sType%/", cafe_html( $user->sType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", cafe_html( $user->sURL ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", cafe_html( $user->sWireTransfer ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", cafe_html( $user->sBillName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", cafe_html( $user->sBillPhone ), $DISPLAY[ 'content' ] );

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