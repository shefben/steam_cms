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
	$C3 = new C3_Wrapper();
	$GetLocationDetail = $C3->GetLocationDetails( $user->sAccountId, $user->sPassword, $loc );
	if ( !is_object( $GetLocationDetail ) )
	{
		// Not one of this café's locations (or no longer there).
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/locations";
		return;
	}
	$GetLocationDetail->error = $C3->error;

	//echo "diags: $user->sAccountId - $user->sPassword - US10025";
	//echo $GetLocationDetail->error;
	$DISPLAY['content'] = file_get_contents('includes/cafe/locationDetails.html');
	$DISPLAY['title'] = "Location Details - Valve Cyber Caf&eacute; Program";
	
	if (strtoupper($GetLocationDetail->sCafeAccountId) == strtoupper($user->sCafeAccountId)){
	$DISPLAY[ 'content' ] = preg_replace( "/%primary_text%/", "(PRIMARY)", $DISPLAY[ 'content' ] );
	} else {
	$DISPLAY[ 'content' ] = preg_replace( "/%primary_text%/", " ", $DISPLAY[ 'content' ] );
	}
	
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", strtoupper( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_id%/", strtoupper( $GetLocationDetail->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CAFE_NAME%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_name%/", ucwords( strtolower( $GetLocationDetail->sCafeName ) ), $DISPLAY[ 'content' ] );
	$_SESSION['locationID'] = $GetLocationDetail->nAccountId;
	//$DISPLAY[ 'content' ] = preg_replace( "/%bAdministrator%/", $GetLocationDetail->bAdministrator, $DISPLAY[ 'content' ] );
	//$DISPLAY[ 'content' ] = preg_replace( "/%bAuthenticated%/", $GetLocationDetail->bAuthenticated, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dblRecurringAmount%/", $GetLocationDetail->dblRecurringAmount, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dPasswordLastChanged%/", $GetLocationDetail->dPasswordLastChanged, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nAccountId%/", $GetLocationDetail->nAccountId, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBetaSeats%/", $GetLocationDetail->nBetaSeats, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBillType%/", $GetLocationDetail->nBillType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nConcurrentSteamConnections%/", $GetLocationDetail->nConcurrentSteamConnections, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nDirectory%/", $GetLocationDetail->nDirectory, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nEnabled%/", $GetLocationDetail->nEnabled, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nRemainingTime%/", $GetLocationDetail->nRemainingTime, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nVttId%/", $GetLocationDetail->nVttId, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAccountExpiration%/", $GetLocationDetail->sAccountExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress1%/", $GetLocationDetail->sAddress1, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress2%/", $GetLocationDetail->sAddress2, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAttention%/", $GetLocationDetail->sAttention, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress1%/", $GetLocationDetail->sBillAddress1, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress2%/", $GetLocationDetail->sBillAddress2, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCity%/", $GetLocationDetail->sBillCity, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCountry%/", $GetLocationDetail->sBillCountry, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillingFax%/", $GetLocationDetail->sBillingFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPostalCode%/", $GetLocationDetail->sBillPostalCode, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillState%/", $GetLocationDetail->sBillState, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeAccountId%/", $GetLocationDetail->sCafeAccountId, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeName%/", $GetLocationDetail->sCafeName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeOwner%/", $GetLocationDetail->sCafeOwner, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardExpiration%/", $GetLocationDetail->sCardExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardNumber%/", $GetLocationDetail->sCardNumber, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardType%/", $GetLocationDetail->sCardType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCity%/", $GetLocationDetail->sCity, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactAltPhone%/", $GetLocationDetail->sContactAltPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactEmail%/", $GetLocationDetail->sContactEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactFax%/", $GetLocationDetail->sContactFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactPhone%/", $GetLocationDetail->sContactPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCountry%/", $GetLocationDetail->sCountry, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sDateClosed%/", $GetLocationDetail->sDateClosed, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sEmail%/", $GetLocationDetail->sEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sLicenseVersion%/", $GetLocationDetail->sLicenseVersion, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sNameOnCard%/", $GetLocationDetail->sNameOnCard, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOther%/", $GetLocationDetail->sOther, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOwnerAccountID%/", $GetLocationDetail->sOwnerAccountID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPayPal%/", $GetLocationDetail->sPayPal, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPhone%/", $GetLocationDetail->sPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPostalCode%/", $GetLocationDetail->sPostalCode, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPromoExpiration%/", $GetLocationDetail->sPromoExpiration, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPublicEmail%/", $GetLocationDetail->sPublicEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringFrequency%/", $GetLocationDetail->sRecurringFrequency, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringProfileID%/", $GetLocationDetail->sRecurringProfileID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRepAccountID%/", $GetLocationDetail->sRepAccountID, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStartDate%/", $GetLocationDetail->sStartDate, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sState%/", $GetLocationDetail->sState, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStatus%/", $GetLocationDetail->sStatus, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactAltPhone%/", $GetLocationDetail->sTechContactAltPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactEmail%/", $GetLocationDetail->sTechContactEmail, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactFax%/", $GetLocationDetail->sTechContactFax, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactName%/", $GetLocationDetail->sTechContactName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactPhone%/", $GetLocationDetail->sTechContactPhone, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTerms%/", $GetLocationDetail->sTerms, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sType%/", $GetLocationDetail->sType, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", $GetLocationDetail->sURL, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", $GetLocationDetail->sWireTransfer, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", $GetLocationDetail->sBillName, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", $GetLocationDetail->sBillPhone, $DISPLAY[ 'content' ] );
	//}

if ( $user->bAuthenticated && !empty( $_event ) && $_event == "updateaddress" ){
// intialize C3 methods
//$c3 = new C3_Wrapper();
//$test = $c3-> UpdateCafeLocation( $user->nAccountId, $user->sAccountId, $user->sPassword, $user->sCafeName, $sAddress1, $sAddress2, $sCity, $sState, $sCountry, $sPostalCode, $user->sPhone, $user->nVttId, $user->nDirectory, $sURL, $user->sRepAccountID, $user->sOwnerAccountID, $user->sAttention );

//$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";

}
	$c3 = new C3_Wrapper();
	//get computer count
	$GetAccountPCs = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $GetLocationDetail->nAccountId );
	$GetAccountPCs = $GetAccountPCs->diffgram->dsDevice;
	$pc_count = 0;
	if ($GetAccountPCs != NULL){
	foreach ( $GetAccountPCs as $GetAccountPC )
	{
		if ($GetAccountPC->locationID == $GetLocationDetail->nAccountId){
		$pc_count++;
		}
	}
	}
	$DISPLAY[ 'content' ] = preg_replace( "/%pc_count%/", $pc_count, $DISPLAY[ 'content' ] );
	
	//countries
	if ($user->sRepAccountID == NULL){
	$sRepID = 0;
	} else {
		$sRepID = $user->sRepAccountID;
	}
	
	$c3 = new C3_Wrapper();
	$GetCountries = $c3->GetCountries( $sRepID );
	$GetCountries = $GetCountries->diffgram->NewDataSet;
	if ($GetCountries != NULL){
	foreach ( $GetCountries as $GetCountry )
		{
	
			if ($GetCountry->code == $GetLocationDetail->sCountry){
				$address_country = $GetCountry->description;
			}
			if ($GetCountry->code == $GetLocationDetail->sBillCountry){
				$billing_country = $GetCountry->description;
			}
		}
	}
	$DISPLAY[ 'content' ] = preg_replace( "/%display_country%/", $address_country, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%display_billing_country%/", $billing_country, $DISPLAY[ 'content' ] );
	
	$j_diag = 0;
	if ($j_diag == 1){
	echo "diagnostics<br>";
	echo $user->sAccountId."<br>";
	echo $user->sPassword."<br>";
	echo $user->nAccountId."<br>";
	}
	
	$AccountLocations = $C3->GetAccountLocations( $user->sAccountId, $user->sPassword, $user->nAccountId );
	$AccountLocations = $AccountLocations->diffgram->NewDataSet;

	$locations = "";
	$bgcolor = "";

	$x = 0;
	function shortenstr($limit, $var){
	$varlength = strlen($var); // count number of characters 
	if ($varlength > $limit) { // if character number if more than character limit 
	$var = substr($var,0,$limit); // display string up to character limit, add dots 
	}
	return $var;
	}
	foreach ( $AccountLocations as $AccountLocation )
	{
		if (strtolower($AccountLocation->status) != "closed"){
		if (strtoupper($AccountLocation->cafeAccountID) == strtoupper($user->sCafeAccountId)){
			$primary_text = "(PRIMARY)";
		} else {
			$primary_text = "";
		}
		
		if ( $bgcolor != "#424830" )
			$bgcolor = "#424830";
		else
			$bgcolor = "";
		if ($x <= 4){
		$locations .= '<tr bgcolor="'.$bgcolor.'">'."\n";
		$locations .= '	<td height="20" align="left"><span class="textTight"><a href="index.php?area=cafe/locationDetails&loc='.$AccountLocation->cafeAccountID.'&nid='.$AccountLocation->locationID.'">'.shortenstr(30, $AccountLocation->locationName).'</a>&nbsp;'.$primary_text.'</span></td><td align="right"><font class="textTight_NoMargin"><a href="index.php?area=cafe/manage&loc='.$AccountLocation->locationID.'" class="tableButtonText">manage PCs</a></font></td>'."\n";
							
		//<span class="textTight">(<a href="">manage PCs</a>)</span>
		$locations .= '</tr>'."\n";
		}
		$x++;
	}
}

		$y = 5;
		if ($x <= 5){
			$y = $x;
		}
		
		$locations .= '<tr>'."\n";
		$locations .= '	<td align="left" colspan="2">'."\n";
		$locations .= ' <font class="textTight"><b>Showing '.$y.' of '.$x.' locations.</b> <a href="index.php?area=cafe/locations">Click here to view all locations</a>.<br><br>';
		$locations .= '</td>'."\n";	
		$locations .= '</tr>'."\n";
		$locations .= '<tr>'."\n";
		$locations .= '	<td align="right" colspan="2">'."\n";
		$locations .= '	<table height="19" border="0" align="right" cellpadding="0" cellspacing="0" class="tableButton">'."\n";	
		$locations .= '	<tr>'."\n";	
		$locations .= '		<td width="10" height="19"><img src="img/btn_endLeft.gif" width="10" height="19"></td>'."\n";	
		$locations .= '		<td height="19"><a href="index.php?area=cafe/locationNew" class="tableButtonText">+ Add a New Location </a></td>'."\n";	
		$locations .= '		<td width="10" height="19"><img src="img/btn_endRight.gif" width="10" height="19"></td>'."\n";	
		$locations .= '	</tr>'."\n";	
		$locations .= '	</table>'."\n";	
		$locations .= '</td>'."\n";	
		$locations .= '</tr>'."\n";
	$DISPLAY[ 'content' ] = preg_replace( "/%locations%/", $locations, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=locationDetails&loc=".$loc;
}
?>