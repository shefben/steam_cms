<?php




include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/mycafe.html');
	$DISPLAY['title'] = "My Cafe - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_owner%/", cafe_html( ucwords( strtolower( $user->sCafeOwner ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CAFE_NAME%/", cafe_html( strtoupper( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%email_address%/", cafe_html( $user->sEmail ), $DISPLAY[ 'content' ] );
	//display information in template, pull from user class */ Jerold Billings 5/16/2006 /*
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
	$DISPLAY[ 'content' ] = preg_replace( "/%sAccountExpiration%/", cafe_html( substr($user->sAccountExpiration, 0, 10) ), $DISPLAY[ 'content' ] );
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
	$DISPLAY[ 'content' ] = preg_replace( "/%sURL%/", cafe_html( cafe_link( $user->sURL ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sWireTransfer%/", cafe_html( $user->sWireTransfer ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillName%/", cafe_html( $user->sBillName ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sBillPhone%/", cafe_html( $user->sBillPhone ), $DISPLAY[ 'content' ] );
	// * end additions by Jerold Billings /*

	if(!empty($user->sRepAccountID))
	{
		$hideResellerInfo = 'display:none;';
	}
	else 
	{
		$hideResellerInfo = '';
	}
	$DISPLAY['content'] = str_replace('%hideResellerInfo%', $hideResellerInfo, $DISPLAY['content']);

	
//	$AllPCs = $c3->GetAllPCs( $user->sAccountId, $user->sPassword );
//	$AllPCs = $AllPCs->diffgram->dsDevice;
//	$DISPLAY[ 'content' ] = preg_replace( "/%pc_count%/", count( $AllPCs ), $DISPLAY[ 'content' ] );

	//$c3 = new C3_Wrapper();
	//$GetBillTypes = $c3->GetBillTypes( );
	//$GetBillTypes = $GetBillTypes->diffgram->NewDataSet;
	//if ($GetBillTypes != NULL){
	//foreach ( $GetBillTypes as $GetBillType )
	//	{
	//		echo $GetBillType->ID." ".$GetBillType->code." ".$GetBillType->description."<br>";
	//		if ($GetBillType->ID == $user->nBillType){
	//			$billing_type = $GetBillType->code;
	//		}
	//			
	//			//$billing_type .= $GetBillType->code;
  //
	//	}
	//}
	
	if ($user->nBillType == 1){
		$billing_type = "Prepaid Time";
	} elseif ($user->nBillType == 2){
		$billing_type = "Subscription Seats";
	} elseif ($user->nBillType == 3){
		$billing_type = "Pay as you go";
	} elseif ($user->nBillType == 4){
		$billing_type = "Prepaid Time, then Pay as you go";
	} elseif ($user->nBillType == 5){
		$billing_type = "Korea Contest";
	} elseif ($user->nBillType == 6){
		$billing_type = "Seats plus Time";
	}
	
	if ($user->nRemainingTime > 0){
	$sRemainingHours = sprintf( "%0.2f", $user->nRemainingTime / 60 );
	$sRemainingHours = preg_replace( "/\.00/", "", $sRemainingHours );
	}
	
	//$DISPLAY[ 'content' ] = preg_replace( "/%subscription_type%/", $billing_type, $DISPLAY[ 'content' ] );
	
	// subscription information based on billing type
		$subscription_information .= '			<br><table width="300" cellpadding="0" cellspacing="0" border="0" style="cell-spacing:0px; cell-padding:0px; margin:0px 0px 0px 0px; border:0px;	padding:0px;">';
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Account Type:</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$billing_type.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		//seats
		if ($user->nBillType == 2 || $user->nBillType == 6){
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Seats:</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$user->nConcurrentSteamConnections.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		}
		//promotional seats
		if ( $user->nBetaSeats > 0 ){
		if ($user->nBillType == 2){
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Promotional Seats:</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$user->nBetaSeats.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		}
		}
		//time
		if ($user->nBillType == 1 || $user->nBillType == 6){
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Remaining Hours:</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$sRemainingHours.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		}
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Expiration:</font>';		
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.substr($user->sAccountExpiration, 0, 10).'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		//recurring info
		if ($user->dblRecurringAmount > 0){
		if ($user->sNextPayment){
			$thisDTStr = false;
			if(strpos($user->sNextPayment, '/') === false && strlen($user->sNextPayment) == 8)
			{
				// must be the format mmddYYYY
				$thisMonth = substr($user->sNextPayment, 0, 2);
				$thisDate = substr($user->sNextPayment, 2, 2);
				$thisYear = substr($user->sNextPayment, 4);
				$thisDTStr = $thisYear.$thisMonth.$thisDate;
			}
			elseif(strpos($user->sNextPayment, '/') !== false)
			{
				// should be the format mm/dd/YYYY
				$thisMonth = substr($user->sNextPayment, 0, 2);
				$thisDate = substr($user->sNextPayment, 3, 2);
				$thisYear = substr($user->sNextPayment, 6);
				$thisDTStr = $thisYear.$thisMonth.$thisDate;
			}
			if($thisDTStr)
			{
				$sNextPayment = date('F j, Y', strtotime($thisDTStr));
			}
			else 
			{
				$sNextPayment = $user->sNextPayment;
			}

		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Next Charge:</font>';		
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$sNextPayment.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		}
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Charge Amount:</font>';		
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">\$'.number_format($user->dblRecurringAmount, 2).'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		if ($user->sLastPayment){
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="125" valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Last Charge:</font>';		
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$user->sLastPayment.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		}
		if ($user->sRecurringFrequency == "YEAR"){
			$frequency = "Annual";
		} elseif ($user->sRecurringFrequency == "MONT"){
			$frequency = "Monthly";
		} elseif ($user->sRecurringFrequency == "QTER"){
			$frequency = "Quarterly";
		}
		$subscription_information .= '					<tr>';
		$subscription_information .= '						<td width="150"valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin" style="margin-left: 14px;">Frequency:</font>';		
		$subscription_information .= '						</td>';
		$subscription_information .= '						<td valign="top" align="left">';
		$subscription_information .= '						<font class="textTight_NoMargin">'.$frequency.'</font>';
		$subscription_information .= '						</td>';
		$subscription_information .= '					</tr>';
		}	
		$subscription_information .= '			</table>';
		



	//$DISPLAY[ 'content' ] = preg_replace( "/%subscription_type%/", $subscription_type, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%subscription_information%/", $subscription_information, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nConcurrentSteamConnections%/", cafe_html( $user->nConcurrentSteamConnections ), $DISPLAY[ 'content' ] );

	$DISPLAY[ 'content' ] = preg_replace( "/%CardType%/", cafe_html( $user->sCardType ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CardNumber%/", cafe_html( $user->sCardNumber ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%CardHolder%/", cafe_html( $user->sNameOnCard ), $DISPLAY[ 'content' ] );

	$cc_month = substr($user->sCardExpiration, 0, 2);
	$cc_year = '20'.substr($user->sCardExpiration, 2, 4);
	$DISPLAY[ 'content' ] = preg_replace( "/%cc_month%/", $cc_month, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cc_year%/", $cc_year, $DISPLAY[ 'content' ] );
	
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
	
			if ($GetCountry->code == $user->sCountry){
				$address_country = $GetCountry->description;
			}
			if ($GetCountry->code == $user->sBillCountry){
				$billing_country = $GetCountry->description;
			}
		}
	}
	$DISPLAY[ 'content' ] = preg_replace( "/%display_country%/", $address_country, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%display_billing_country%/", $billing_country, $DISPLAY[ 'content' ] );
	
	// locations
	$AccountLocations = $c3->GetAccountLocations( $user->sAccountId, $user->sPassword, $user->nAccountId );
	$AccountLocations = $AccountLocations->diffgram->NewDataSet;

	$locations = "";
	$bgcolor = "";

	$j_diag = 0;
	if ($j_diag == 1){
	echo "diagnostics<br>";
	echo $user->sAccountId."<br>";
	echo $user->sPassword."<br>";
	echo $user->nAccountId."<br>";
	}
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
			$sPrimaryLocName = shortenstr(30, $AccountLocation->locationName);
		} else {
			$primary_text = "";
		}
		
		if ( $bgcolor != "#424830" )
			$bgcolor = "#424830";
		else
			$bgcolor = "";
		if ($x <= 4){
		$locations .= '<tr bgcolor="'.$bgcolor.'">'."\n";
		$locations .= '	<td height="20" align="left"><span class="textTight"><a href="index.php?area=cafe/locationDetails&loc='.$AccountLocation->cafeAccountID.'&nid='.$AccountLocation->locationID.'" class="textTight_NoMargin">'.cafe_html(shortenstr(30, $AccountLocation->locationName)).'</a>&nbsp;'.$primary_text.'</span></td><td align="right"><font class="textTight_NoMargin"><a href="index.php?area=cafe/manage&loc='.$AccountLocation->locationID.'&nid='.$AccountLocation->locationID.'" class="tableButtonText">manage PCs</a></font></td>'."\n";
							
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
		
		//if ($x >= 2){
		$locations .= '<tr>'."\n";
		$locations .= '	<td align="left" colspan="2">'."\n";
		$locations .= ' <font class="textTight"><b>Showing '.$y.' of '.$x.' locations.</b> <a href="index.php?area=cafe/locations" class="textTight_NoMargin">Click here to view all locations</a>.<br><br>';
		$locations .= '</td>'."\n";	
		$locations .= '</tr>'."\n";
		//}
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
		
		
	if (!$user->sRecurringProfileID){
		$killIt .= 'document.getElementById(\'cc_info\').style.display=\'none\';';
		$killIt .= 'document.getElementById(\'cc_titles\').style.display=\'none\';';
	}
	$DISPLAY[ 'content' ] = str_replace('%sPrimaryLocName%', cafe_html($sPrimaryLocName), $DISPLAY['content']);
	$DISPLAY[ 'content' ] = preg_replace( "/%killIt%/", $killIt, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%locations%/", $locations, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=myCafe";
}
?>