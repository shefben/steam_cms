<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/locations.html');
	$DISPLAY['title'] = "Manage Caf&eacute; Locations - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );

// locations		
	$c3 = new C3_Wrapper();
	$AccountLocations = $c3->GetAccountLocations( $user->sAccountId, $user->sPassword, $user->nAccountId );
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
	$num_locations = count($AccountLocations);
	
	$y = 25;
	if (isset($_REQUEST['n']) && is_string($_REQUEST['n']) && ctype_digit($_REQUEST['n']) && (int)$_REQUEST['n'] > 0){
	$n = (int)$_REQUEST['n'];
	if ($n > 1){
	$prev_link = '<a href="index.php?area=cafe/locations&n='.($n - $y).'">Previous '.$y.'</a>';
	}
	} else {
	$n = 1;
	}
	if ($n == 1){
		//$n = 0;
	}
	$a = $y + ($n - 1);
	$z = 1;
	$closed_accounts = 0;
	foreach ( $AccountLocations as $AccountLocation )
	{
		if (strtolower($AccountLocation->status) == "closed"){
			$closed_accounts++;
		}
		if (strtolower($AccountLocation->status) != "closed"){
			//$AccountLocation->arraycount = $z;
		if ($z <= $a){
			if ($z >= $n){
		if (strtoupper($AccountLocation->cafeAccountID) == strtoupper($user->sCafeAccountId)){
			$primary_text = "(PRIMARY)";
		} else {
			$primary_text = "";
		}
		
		if ( $bgcolor != "#424830" )
			$bgcolor = "#424830";
		else
			$bgcolor = "";
		//if ($x <= 4){
		
		
		
		$GetAccountPCs = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $AccountLocation->locationID );
		$GetAccountPCs = $GetAccountPCs->diffgram->dsDevice;
		$pc_count = 0;
		
		if ($GetAccountPCs != NULL){
		foreach ( $GetAccountPCs as $GetAccountPC )
		{
			if ($GetAccountPC->locationID == $AccountLocation->locationID && $GetAccountPC->Enabled == "True"){
					$pc_count++;
			}
		}
		}
		
		$sStartDate = "01/01/".date("Y");
		$sEndDate = date("m/d/Y");
		//$sEndDate = "05/23/2006";	

		
			$hours_used = $c3->getSumGameplay( $user->sAccountId, $user->sPassword, $AccountLocation->cafeAccountID, $sStartDate, $sEndDate );
			
		if (!$hours_used){
			$hours_used = 0;
		}
			$hours_used = $hours_used." Minutes";

		$locations .= '<tr bgcolor="'.$bgcolor.'">'."\n";
		$locations .= '	<td height="20" width="340" align="left"><span class="textTight"><a href="index.php?area=cafe/locationDetails&loc='.$AccountLocation->cafeAccountID.'&nid='.$AccountLocation->locationID.'">'.cafe_html(shortenstr(30, $AccountLocation->locationName)).'</a>&nbsp;'.$primary_text.'</span></td>';
		$locations .= '	<td width="5"><img src="img/_spacer.gif" height="1" width="5"></td>';
		$locations .= '	<td width="140" class="textTight_NoMargin" align="center">'.$pc_count.'</td>';
		$locations .= '	<td width="5"><img src="img/_spacer.gif" height="1" width="5"></td>';
		$locations .= '	<td width="140" class="textTight_NoMargin" align="center">'.$hours_used.'</td>';
		$locations .= '	<td width="5"><img src="img/_spacer.gif" height="1" width="5"></td>';
		$locations .= '	<td width="80" align="right"><font class="textTight_NoMargin"><a href="index.php?area=cafe/manage&loc='.$AccountLocation->locationID.'&nid='.$AccountLocation->locationID.'" class="tableButtonText">manage PCs</a></font></td>';
		$locations .= '</tr>'."\n";
		//}
		}
		$z++;
		}
		$x++;
	}
	

}
//}
		//used for other pages, not locations.php
		$num_locations = $num_locations - $closed_accounts;
		
		if ($x <= $y){
			$y = $x;
		} elseif ($n < $num_locations) {
		//next link
		$next_link = '<a href="index.php?area=cafe/locations&n='.($n + $y).'">Next '.$y.'</a>';
		}
		
		if ($n >= $num_locations){
			$t = $num_locations;
		} else {
			$t = ($y + ($n - 1));
		}
		
		
		$locations .= '<tr>'."\n";
		$locations .= '	<td align="left" colspan="7">';
		$locations .= ' <hr style="border: 1px groove #475232; width: 100%; text-align: center; margin-top: 0px;margin-bottom: 0px;"><font class="textTight"><b>Showing '.$n.'-'.$t.' of '.$x.' locations. '.$prev_link.' '.$next_link.'</b><br><br>';
		$locations .= '</td>'."\n";	
		$locations .= '</tr>'."\n";
		
		$locations .= '<tr>'."\n";
		$locations .= '	<td align="right" colspan="7">'."\n";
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
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=locations";
}

?>