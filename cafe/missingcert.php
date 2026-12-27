<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
define( "PCS_PER_PAGE", 50 );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/missingcert.html');
	$DISPLAY['title'] = "Missing Certificates - Valve Cyber Caf&eacute; Program";

	if ($_SESSION['certed'] == "YES" || $_COOKIE['certed'] == "YES"){
	$button_title = "MOVE ON TO NEXT PC";
	$button_desc = "A cert has been added to THIS PC.";
	} else {
	$button_title = "ADD THIS PC";
	$button_desc = "Add certificate to THIS PC.";
	}

	$DISPLAY[ 'content' ] = preg_replace( "/%button_title%/",  $button_title , $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%button_desc%/",  $button_desc , $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%nAccountId%/", cafe_html( strtoupper( $user->nAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	
	if (!$loc){
	$loc = $user->nAccountId;
	}
	$c3 = new C3_Wrapper();
	$AllPCs = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $loc );
	$AllPCs = $AllPCs->diffgram->dsDevice;
	if ( !empty( $loc ) )
	{
		$temp = array();
		if ($AllPCs != NULL){
		foreach ( $AllPCs as $PC )
		{
			if ( $PC->Enabled == "True" )
				$temp[] = $PC;
		}
		}
		$AllPCs = $temp;
	}
	// results / page counts
	$pc_count = count( $AllPCs );
	$pages_max = ceil( $pc_count / PCS_PER_PAGE );
	if ( !empty( $page ) && $page != "1" ){
			$if_page = "&page=".$page;
		} else {
			$if_page = "";
		}
		$loc_id = $loc;
		if ( $loc != "" ){
			$loc = "&loc=".$loc;
		}
	foreach ( $AllPCs as $PC )
		{
		if ($PC->Enabled == "True"){
		$deviceName = $PC->deviceName;
		$vttPCID = $PC->vttPCID;
		$locationName = $PC->locationName;
		
		$sortedAllPCs = $PC->locationID;
		$macaddress = cafe_html($PC->MACAddress);
		$ipaddress = cafe_html($PC->IPAddress);
		$time = $PC->created;
		
		$cert = $PC->publicKey;
		$this_time = substr( $time, 0, 19 );
		$this_time = preg_replace( "/T/", " ", $this_time );
		$this_time = strtotime( $this_time );
		$this_time = date( "m/d/Y", $this_time );
		
		if ($cert == "True"){
			$cert = "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Yes";
		} else {
			$cert = "&nbsp;&nbsp;&nbsp;<a href=\"index.php?area=cafe/existingPC&edit=$vttPCID&loc=$loc_id\" target=\"_top\">Install</a>";
		}
		if (!$macaddress){
			$macaddress = "&nbsp;";
		}
		if (!$ipaddress){
			$ipaddress = "&nbsp;";
		}
		$computer .= '		<tr>'."\n";
		$computer .= '			<td align="left" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="1"></td>'."\n";
		$computer .= '			<td align="left" class="textTight_NoMargin">'.cafe_html($deviceName).'</td>'."\n";
		$computer .= '			<td align="left" class="textTight_NoMargin">'.cafe_html($locationName).'</td>'."\n";
		$computer .= '			<td align="left" class="textTight_NoMargin" nowrap>'.$cert.'</td>'."\n";
		$computer .= '			<td align="left" class="textTight_NoMargin">'.$ipaddress.'</td>'."\n";
		$computer .= '			<td class="textTight_NoMargin" align="left">'.$macaddress.'</td>'."\n";
		$computer .= '			<td align="left" class="textTight_NoMargin" nowrap>'.$this_time.'</td>'."\n";
		//$computer .= '			<td align="right" class="textTight_NoMargin">(<a href="index.php?area=cafe/viewpcs&edit='.$vttPCID.$if_page.$loc.'">edit</a>)</td>'."\n";
		$computer .= '		</tr>'."\n";
		}
		}
		
		$all_computers .= '		<table width="710" border="0" cellpadding="0" cellspacing="0" class="sortable autostripe">'."\n";
		$all_computers .= '		<thead>'."\n";		
		$all_computers .= '		<tr>
														<td colspan="7" height="8"><img src="img/img_tbl_top_710.jpg" height="10"></td>
													</tr>';
		$all_computers .= '		<tr>'."\n";
		$all_computers .= '			<th align="left" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="1"></th>'."\n";
		$all_computers .= '			<th width="100" align="center">PC Name '.$sort_by_name.'</th>'."\n";
		$all_computers .= '			<th width="125" align="center">Location '.$sort_by_loc.'</th>'."\n";
		$all_computers .= '			<th width="90" align="center">Certificate'.$sort_by_cert.'</th>'."\n";
		$all_computers .= '			<th width="100" align="center">IP Address '.$sort_by_ipaddress.'</th>'."\n";
		$all_computers .= '			<th width="140" align="center">MAC Address '.$sort_by_macaddress.'</th>'."\n";
		$all_computers .= '			<th width="120" align="center">Date Created '.$sort_by_date.'</th>'."\n";
		$all_computers .= '		</tr>'."\n";
		$all_computers .= '		</thead>'."\n";		
		$all_computers .= '		<tfoot>'."\n";	
		$all_computers .= '<tr>
												<td colspan="7" height="8"><img src="img/img_tbl_btm_710.jpg" height="10"></td>
											</tr>';
		$all_computers .= '		</tfoot>'."\n";
		$all_computers .= '		<tbody>'."\n";
		$all_computers .= $computer;
		$all_computers .= '		</tbody>'."\n";	
		$all_computers .= '</table>';
	

	$DISPLAY[ 'content' ] = preg_replace( "/%pc_listing%/",  $all_computers , $DISPLAY[ 'content' ] );

}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=missingCert";
}

?>