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
	$DISPLAY['content'] = file_get_contents('includes/cafe/locationdetails.html');
	$DISPLAY['title'] = "Location Details - Valve Cyber Caf&eacute; Program";
	
	if (strtoupper($GetLocationDetail->sCafeAccountId) == strtoupper($user->sCafeAccountId)){
	$DISPLAY[ 'content' ] = preg_replace( "/%primary_text%/", "(PRIMARY)", $DISPLAY[ 'content' ] );
	} else {
	$DISPLAY[ 'content' ] = preg_replace( "/%primary_text%/", " ", $DISPLAY[ 'content' ] );
	}
	
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_id%/", cafe_html( strtoupper( $GetLocationDetail->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CAFE_NAME%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%location_name%/", cafe_html( ucwords( strtolower( $GetLocationDetail->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$_SESSION['locationID'] = $GetLocationDetail->nAccountId;
	//$DISPLAY[ 'content' ] = preg_replace( "/%bAdministrator%/", $GetLocationDetail->bAdministrator, $DISPLAY[ 'content' ] );
	//$DISPLAY[ 'content' ] = preg_replace( "/%bAuthenticated%/", $GetLocationDetail->bAuthenticated, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dblRecurringAmount%/", cafe_html( $GetLocationDetail->dblRecurringAmount ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%dPasswordLastChanged%/", cafe_html( $GetLocationDetail->dPasswordLastChanged ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nAccountId%/", cafe_html( $GetLocationDetail->nAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBetaSeats%/", cafe_html( $GetLocationDetail->nBetaSeats ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nBillType%/", cafe_html( $GetLocationDetail->nBillType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nConcurrentSteamConnections%/", cafe_html( $GetLocationDetail->nConcurrentSteamConnections ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nDirectory%/", cafe_html( $GetLocationDetail->nDirectory ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nEnabled%/", cafe_html( $GetLocationDetail->nEnabled ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nRemainingTime%/", cafe_html( $GetLocationDetail->nRemainingTime ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nVttId%/", cafe_html( $GetLocationDetail->nVttId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAccountExpiration%/", cafe_html( $GetLocationDetail->sAccountExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress1%/", cafe_html( $GetLocationDetail->sAddress1 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAddress2%/", cafe_html( $GetLocationDetail->sAddress2 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sAttention%/", cafe_html( $GetLocationDetail->sAttention ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress1%/", cafe_html( $GetLocationDetail->sBillAddress1 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillAddress2%/", cafe_html( $GetLocationDetail->sBillAddress2 ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCity%/", cafe_html( $GetLocationDetail->sBillCity ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillCountry%/", cafe_html( $GetLocationDetail->sBillCountry ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillingFax%/", cafe_html( $GetLocationDetail->sBillingFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPostalCode%/", cafe_html( $GetLocationDetail->sBillPostalCode ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillState%/", cafe_html( $GetLocationDetail->sBillState ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeAccountId%/", cafe_html( $GetLocationDetail->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeName%/", cafe_html( $GetLocationDetail->sCafeName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCafeOwner%/", cafe_html( $GetLocationDetail->sCafeOwner ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardExpiration%/", cafe_html( $GetLocationDetail->sCardExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardNumber%/", cafe_html( $GetLocationDetail->sCardNumber ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCardType%/", cafe_html( $GetLocationDetail->sCardType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCity%/", cafe_html( $GetLocationDetail->sCity ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactAltPhone%/", cafe_html( $GetLocationDetail->sContactAltPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactEmail%/", cafe_html( $GetLocationDetail->sContactEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactFax%/", cafe_html( $GetLocationDetail->sContactFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sContactPhone%/", cafe_html( $GetLocationDetail->sContactPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sCountry%/", cafe_html( $GetLocationDetail->sCountry ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sDateClosed%/", cafe_html( $GetLocationDetail->sDateClosed ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sEmail%/", cafe_html( $GetLocationDetail->sEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sLicenseVersion%/", cafe_html( $GetLocationDetail->sLicenseVersion ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sNameOnCard%/", cafe_html( $GetLocationDetail->sNameOnCard ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOther%/", cafe_html( $GetLocationDetail->sOther ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sOwnerAccountID%/", cafe_html( $GetLocationDetail->sOwnerAccountID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPayPal%/", cafe_html( $GetLocationDetail->sPayPal ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPhone%/", cafe_html( $GetLocationDetail->sPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPostalCode%/", cafe_html( $GetLocationDetail->sPostalCode ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPromoExpiration%/", cafe_html( $GetLocationDetail->sPromoExpiration ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sPublicEmail%/", cafe_html( $GetLocationDetail->sPublicEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringFrequency%/", cafe_html( $GetLocationDetail->sRecurringFrequency ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRecurringProfileID%/", cafe_html( $GetLocationDetail->sRecurringProfileID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sRepAccountID%/", cafe_html( $GetLocationDetail->sRepAccountID ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStartDate%/", cafe_html( $GetLocationDetail->sStartDate ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sState%/", cafe_html( $GetLocationDetail->sState ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sStatus%/", cafe_html( $GetLocationDetail->sStatus ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactAltPhone%/", cafe_html( $GetLocationDetail->sTechContactAltPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactEmail%/", cafe_html( $GetLocationDetail->sTechContactEmail ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactFax%/", cafe_html( $GetLocationDetail->sTechContactFax ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactName%/", cafe_html( $GetLocationDetail->sTechContactName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTechContactPhone%/", cafe_html( $GetLocationDetail->sTechContactPhone ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sTerms%/", cafe_html( $GetLocationDetail->sTerms ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sType%/", cafe_html( $GetLocationDetail->sType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", cafe_html( cafe_link( $GetLocationDetail->sURL ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", cafe_html( $GetLocationDetail->sWireTransfer ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", cafe_html( $GetLocationDetail->sBillName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", cafe_html( $GetLocationDetail->sBillPhone ), $DISPLAY[ 'content' ] );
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
		$locations .= '	<td height="20" align="left"><span class="textTight"><a href="index.php?area=cafe/locationDetails&loc='.$AccountLocation->cafeAccountID.'&nid='.$AccountLocation->locationID.'">'.cafe_html(shortenstr(30, $AccountLocation->locationName)).'</a>&nbsp;'.$primary_text.'</span></td><td align="right"><font class="textTight_NoMargin"><a href="index.php?area=cafe/manage&loc='.$AccountLocation->locationID.'" class="tableButtonText">manage PCs</a></font></td>'."\n";
							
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