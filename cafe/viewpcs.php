<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
include_once( 'includes/inc/misc.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
} // if a request has been made to delete computers ...
elseif ( $user->bAuthenticated && !empty( $_event ) && $_event == "delete" )
{
	$c3 = new C3_Wrapper();
	if ( $loc != "" ) 
		$loc = "&loc=".$loc;

	if ( $computerSelected )
		foreach ( $computerSelected as $computer )
			$test = $c3->DeletePC( $user->sAccountId, $user->sPassword, $computer );

	if ( $page != "1")
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/viewpcs&page=".$page.$loc;
	else
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/viewpcs$loc";
}

elseif ( $user->bAuthenticated && !empty( $_event ) && $_event == "savename" )
{
	$c3 = new C3_Wrapper();
	if ( $loc != "" ) 
		$loc = "&loc=".$loc;

	if ( $page != "" ) 
		$page = "&page=".$page;
	//UpdatePC( $sAccountIdIn, $sPasswordIn, $sCert, $nAccountID, $nVTTID, $nVTTPCID, $sPCName, $sIPAddress )
	$test = $c3->UpdatePC( $user->sAccountId, $user->sPassword, $sCert, $_POST['nLocationID'], $_POST['nVTTID'], $_POST['sVttPcIdIn'], $_POST['deviceName'], $_POST['sIPAddress'] );
	//print_r($_POST);
	//die();
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/viewpcs".$loc.$page;
}
elseif ( $user->bAuthenticated && !empty( $_event ) && $_event == "delete" )
{
	
	if ( $loc != "" ) 
		$loc = "&loc=".$loc;
	$c3 = new C3_Wrapper();
	if ( $computerSelected )
		foreach ( $computerSelected as $computer )
			$test = $c3->DeletePC( $user->sAccountId, $user->sPassword, $computer );

	if ( $page != "1")
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/viewpcs&page=".$page.$loc;
	else
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/viewpcs$loc";

} elseif ( $user->bAuthenticated )
{
	if (!$_REQUEST['if_page']){
		$if_page = "page=0";
	}
	define( "PCS_PER_PAGE", 10 );
	function output_spacer( $bgcolor )
{
	$computer  = '<tr>'."\n";
	$computer .= '	<td align="left"'.$bgcolor.' height="19">&nbsp;</td>'."\n";
	$computer .= '</tr>'."\n";

	return $computer;
}

function computer_output( $bgcolor, $vttPCID, $ipaddress, $macaddress, $cert, $deviceName, $locationName, $time, $if_page, $loc)
{
	if ($if_page == ""){
		$if_page = "page=0";
	}
	if ( $loc != "" )
		$loc = "&loc=".$loc;
		
		if ($cert == "True"){
			$cert = "Yes";
		} else {
			$cert = 'No <a href="index.php?area=cafe/existingPC&edit='.$vttPCID.$loc.'">Install</a>';
		}
	
	$computer  = '<tr>'."\n";
	$computer .= '	<td align="left"'.$bgcolor.'>'."\n";
	$computer .= "\n";
	$computer .= '		<table width="720" border="0" cellspacing="0" cellpadding="0">'."\n";
	$computer .= '		<tr>'."\n";
	$computer .= '			<td width="50" align="left">&nbsp;<input name="computerSelected[]" id="cb_'.$vttPCID.'" type="checkbox" class="checkBox" value="'.$vttPCID.'"></td>'."\n";
	$computer .= '			<td width="100" align="left" class="textTight_NoMargin">'.$ipaddress.'</td>'."\n";
	$computer .= '			<td width="140" class="textTight_NoMargin" align="left">'.$macaddress.'</td>'."\n";
	$computer .= '			<td width="100" align="left" class="textTight_NoMargin">'.cafe_html($deviceName).'</td>'."\n";
	$computer .= '			<td width="120" align="left" class="textTight_NoMargin">'.cafe_html($locationName).'</td>'."\n";
	$computer .= '			<td width="60" align="center" class="textTight_NoMargin" nowrap>'.$cert.'</td>'."\n";
	$computer .= '			<td width="105" align="right" class="textTight_NoMargin" nowrap>'.$time.' (<a href="index.php?area=cafe/viewpcs&edit='.$vttPCID.'&page=0'.$loc.'" class="textTight_NoMargin">edit</a>)</td>'."\n";
	//$computer .= '			<td align="right" class="textTight_NoMargin">(<a href="index.php?area=cafe/viewpcs&edit='.$vttPCID.$if_page.$loc.'">edit</a>)</td>'."\n";
	$computer .= '		</tr>'."\n";
	$computer .= '		</table>'."\n";
	$computer .= "\n";
	$computer .= '	</td>'."\n";
	$computer .= '</tr>'."\n";

	return $computer;
}

function computer_output_edit( $bgcolor, $ipaddress, $macaddress, $cert, $edit, $deviceName, $SelectLocations, $if_page, $loc, $nVttID )
{
	if ( !empty( $loc ) )
		$loc_inline = "&loc=".$loc;
	else
		$loc_inline = '';

	$computer  = '<tr>'."\n";
	$computer .= '	<td align="left"'.$bgcolor.'>'."\n";
	$computer .= "\n";
	$computer .= '		<table width="730" border="0" cellpadding="0" cellspacing="0" bgcolor="#000000">'."\n";
	$computer .= '		<tr>'."\n";
	$computer .= '			<td width="42" align="left">&nbsp;</td>'."\n";
	$computer .= '			<td width="112" align="left" class="textTight"><input name="sIPAddress" type="text" class="formTextInput_NoMargin" value="'.cafe_html($ipaddress).'" size="19" maxlength="50"></td>'."\n";
	$computer .= '			<td width="125" align="left" class="textTight"><input name="sMACAddress" type="hidden" class="formTextInput_NoMargin" value="'.cafe_html($macaddress).'" size="21" maxlength="50">'.cafe_html($macaddress).'</td>'."\n";
	$computer .= '			<td width="165" align="left"><input type="hidden" name="nVTTID" value="'.$nVttID.'"><input type="hidden" name="sVttPcIdIn" value="'.$edit.'"><input name="deviceName" type="text" class="formTextInput_NoMargin" value="'.cafe_html($deviceName).'" size="25" maxlength="50"></td>'."\n";
	$computer .= '			<td width="180" align="left">'."\n";
	$computer .= '				<select id="nLocationID" name="nLocationID" size="1" class="formTextInput_NoMargin" style="width: 155px;">'."\n";
	$computer .=				$SelectLocations;
	$computer .= '				</select>'."\n";
	$computer .= '			</td>'."\n";
	$computer .= '			<td width="115" align="right" colspan="3">'."\n";
	$computer .= "\n";
	$computer .= '				<table border="0" align="right" cellpadding="0" cellspacing="0" class="tableButtonInline">'."\n";
	$computer .= '				<tr>'."\n";
	$computer .= '					<td width="10"><img src="img/btn_endLeft_inline.gif" width="10" height="19"></td>'."\n";
	$computer .= '					<td background="img/btn_bg.gif"><a href="index.php?area=cafe/viewpcs'.$if_page.$loc_inline.'" class="tableButtonText">Cancel</a></td>'."\n";
	$computer .= '					<td width="10"><img src="img/btn_endRight_inline.gif" width="10" height="19"></td>'."\n";
	$computer .= '				</tr>'."\n";
	$computer .= '				</table>'."\n";
	$computer .= "\n";
	$computer .= '				<table border="0" align="right" cellpadding="0" cellspacing="0" class="tableButtonInline">'."\n";
	$computer .= '				<tr>'."\n";
	$computer .= '					<td width="10"><img src="img/btn_endLeft_inline.gif" width="10" height="19"></td>'."\n";
	$computer .= '					<td background="img/btn_bg.gif"><a href="#savename" class="tableButtonText" onClick="document.formAllowedComputers.loc.value=\''.$loc.'\'; document.formAllowedComputers._event.value=\'savename\'; document.formAllowedComputers.submit();">Save</a></td>'."\n";
	$computer .= '					<td width="10"><img src="img/btn_endRight_inline.gif" width="10" height="19"></td>'."\n";
	$computer .= '				</tr>'."\n";
	$computer .= '				</table>'."\n";
	$computer .= "\n";
	$computer .= '			</td>'."\n";
	$computer .= '		</tr>'."\n";
	$computer .= '<!--'."\n";
	$computer .= '		<tr>'."\n";
	$computer .= '			<td align="left">&nbsp;</td>'."\n";
	$computer .= '			<td colspan="6" align="left" class="textTight"><img src="img/ico_alert.gif" width="18" height="15" align="top">&nbsp;&lt;error message&gt; </td>'."\n";
	$computer .= '		</tr>'."\n";
	$computer .= '-->'."\n";
	$computer .= '		</table>'."\n";
	$computer .= "\n";
	$computer .= '	</td>'."\n";
	$computer .= '</tr>'."\n";

	return $computer;
}
		
	$DISPLAY['content'] = file_get_contents('includes/cafe/viewpcs.html');
	$DISPLAY['title'] = "Edit Info - Valve Cyber Caf&eacute; Program";
	$c3 = new C3_Wrapper();
	if (!$_GET['loc']){
	$loc = $user->nAccountId;
	}
	$locations = "";
	$pc_listing = "";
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

		$locations .= '<option value="'.$AccountLocation->locationID.'"'.$is_selected.'>'.cafe_html($AccountLocation->locationName).$default_note.'</option>'."\n";
	}
	}
	// Allowed Computers sorting
	//if ( !empty( $sortby ) )
	//{
		// set sort type, and cookie
		setcookie( "CafeManageSort", $sortby, time() + 31536000 );
		$sort = $sortby;

		// set sort direction and cookie
		if ( $user->sManageComputerSort == $sortby )
		{
			//$sort_dir = trim( $user->sManageComputerSortDir );
			if ($sort_dir == "asc"){
				$sort_dir = "desc";
				$sort_done = 1;
			}
			if ($sort_dir == "desc" && $sort_done != 1){
				$sort_dir = "asc";
			}
			if (!$sort_dir){
				$sort_dir = "asc";
			}
		}
		else
		{
			$sort_dir = "asc";
		}
		
		setcookie( "CafeManageSortDir", trim( $sort_dir ), time() + 31536000 );	
	//}
	//else
	//{
		// use stored sort type (defaults to date)
		//$sort = $user->sManageComputerSort;
		//$sort_dir = $user->sManageComputerSortDir;
	//}
		//setcookie( "CafeManageSortDir", trim( $sort_dir ), time() + 31536000 );	

	
	if ( $sort_dir == "asc" )
		if ($browser == "iewin"){
		$sort_icon = '<font face="Wingdings 3" style="font-family: Wingdings 3; font-size: 9px;">&#112;</font>';
		} else {
		$sort_icon = '&#8657';
		}
	else
		if ($browser == "iewin"){
		$sort_icon = '<font face="Wingdings 3" style="font-family: Wingdings 3; font-size: 9px;">&#113;</font>';
		} else {
		$sort_icon = '&#8659';
		}
		
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_dir%/", $sort_dir, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_by_".preg_quote( (string)$sort, "/" )."%/", $sort_icon, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_by_ipaddress%/", '', $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_by_macaddress%/", '', $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_by_name%/", '', $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_by_loc%/", '', $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%sort_by_date%/", '', $DISPLAY[ 'content' ] );
	
	$AllPCs = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $loc );
	$AllPCs = $AllPCs->diffgram->dsDevice;
	
	$AllPC = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $loc );
	$AllPC = $AllPC->diffgram->dsDevice;
	if ( $page != "" && $page != "1" ){
		$if_page = "&page=".$page;
	} else {
		$if_page = "";
	}
		
	if ($AllPC != NULL){
	
	foreach ( $AllPC as $PC ){
	if ( $PC->locationID == $loc && $PC->Enabled == "True"){
		$macaddress = cafe_html($PC->MACAddress);
		$ipaddress = cafe_html($PC->IPAddress);
		$time = $PC->created;
		$cert = $PC->publicKey;
		$this_time = substr( $time, 0, 19 );
		$this_time = preg_replace( "/T/", " ", $this_time );
		$this_time = strtotime( $this_time );
		$this_time = date( "m/d/Y", $this_time );
		
		if ($cert == "True"){
			$cert = "&nbsp;&nbsp;&nbsp;<a href=\"index.php?area=cafe/existingPC&edit=$PC->vttPCID&loc=$loc\" target=\"_top\">Re-Issue</a>";
		} else {
			$cert = "&nbsp;&nbsp;&nbsp;<a href=\"index.php?area=cafe/existingPC&edit=$PC->vttPCID&loc=$loc\" target=\"_top\">Install</a>";
		}
		if (!$macaddress){
			$macaddress = "&nbsp;";
		}
		if (!$ipaddress){
			$ipaddress = "&nbsp;";
		}
		if ( $loc != "" ) 
		$locd = "&loc=".$loc;
		if ($if_page == ""){
		$if_page = "&page=0";
		}
	
		$pc_list .= '		<tr>'."\n";
		$pc_list .= '			<td align="left" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="1"></td>'."\n";
		$pc_list .= '			<td width="50" align="left">&nbsp;<input name="computerSelected[]" id="cb_'.$PC->vttPCID.'" type="checkbox" class="checkBox" value="'.$PC->vttPCID.'"></td>'."\n";
		$pc_list .= '			<td width="100" align="left" class="textTight_NoMargin">'.$ipaddress.'</td>'."\n";
		$pc_list .= '			<td width="140" class="textTight_NoMargin" align="left">'.$macaddress.'</td>'."\n";
		$pc_list .= '			<td width="100" align="left" class="textTight_NoMargin">'.cafe_html($PC->deviceName).'</td>'."\n";
		$pc_list .= '			<td width="120" align="left" class="textTight_NoMargin">'.cafe_html($PC->locationName).'</td>'."\n";
		$pc_list .= '			<td width="70" align="center" class="textTight_NoMargin" nowrap>'.$cert.'</td>'."\n";
		$pc_list .= '			<td width="105" align="right" class="textTight_NoMargin" nowrap>'.$this_time.' (<a href="index.php?area=cafe/viewpcs&edit='.$PC->vttPCID.$if_page.$locd.'" class="textTight_NoMargin">edit</a>)</td>'."\n";
		//$computer .= '			<td align="right" class="textTight_NoMargin">(<a href="index.php?area=cafe/viewpcs&edit='.$vttPCID.$if_page.$loc.'">edit</a>)</td>'."\n";
		$pc_list .= '		</tr>'."\n";
	}
	}
	}
	
		$pc_list_table .= '		<table width="710" border="0" cellpadding="0" cellspacing="0" class="sortable autostripe">'."\n";
		$pc_list_table .= '		<thead>'."\n";		
		$pc_list_table .= '		<tr>
														<td colspan="8" height="8"><img src="img/img_tbl_top_710.jpg" height="10"></td>
													</tr>';
		$pc_list_table .= '		<tr>'."\n";
		$pc_list_table .= '			<th align="left" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="1"></th>'."\n";
		$pc_list_table .= '			<th align="left" class="textTight_NoMargin"><input name="checkAll" id="checkAll" type="checkbox" class="checkBox" value="checkbox" onClick="selectAllComputers();"></th>'."\n";
		$pc_list_table .= '			<th width="100" align="center">IP Address</th>'."\n";
		$pc_list_table .= '			<th width="140" align="center">MAC Address</th>'."\n";
		$pc_list_table .= '			<th width="100" align="center">PC Name</th>'."\n";
		$pc_list_table .= '			<th width="125" align="center">Location</th>'."\n";
		$pc_list_table .= '			<th width="90" align="center">Certificate</th>'."\n";
		$pc_list_table .= '			<th width="120" align="center">Date Created</th>'."\n";
		$pc_list_table .= '		</tr>'."\n";
		$pc_list_table .= '		</thead>'."\n";		
		$pc_list_table .= '		<tfoot>'."\n";	
		$pc_list_table .= '<tr>
												<td colspan="8" height="8"><img src="img/img_tbl_btm_710.jpg" height="10"></td>
											</tr>';
		$pc_list_table .= '		</tfoot>'."\n";
		$pc_list_table .= '		<tbody>'."\n";
		$pc_list_table .= $pc_list;
		$pc_list_table .= '		</tbody>'."\n";	
		$pc_list_table .= '</table>';
	
		$DISPLAY[ 'content' ] = preg_replace( "/%pc_list_table%/", $pc_list_table, $DISPLAY[ 'content' ] );
	if ( !empty( $loc ) )
	{
		$temp = array();
		if ($AllPCs != NULL){
		foreach ( $AllPCs as $PC )
		{
			if ( $PC->locationID == $loc && $PC->Enabled == "True" )
				$temp[] = $PC;
		}
		}

		$AllPCs = $temp;
	}
	// results / page counts

	$pc_count = count( $AllPCs );
	$pages_max = ceil( $pc_count / PCS_PER_PAGE );

	if ( !isset( $page ) )
		$page = 1;

	if ( $pages_max == 0 )
	{
		$page = 1;
		$page_next = 1;
		$page_last = 1;

		$pc_from = 0;
		$pc_to = 0;
	}
	elseif ( $page == 0 )
	{
		$page = 0;
		$page_next = 1;
		$page_last = 1;
		$pc_from = 1;
		$pc_to = $pc_count;

	}
	else
	{
		if ( $page > $pages_max )
			$page = $pages_max;

		if ( $page > 1 )
			$page_last = $page - 1;
		else
			$page_last = $page;

		if ( $page < $pages_max )
			$page_next = $page + 1;
		else
			$page_next = $page;

		$pc_from = ( ( $page -1 ) * PCS_PER_PAGE ) + 1;
		$pc_to = $page * PCS_PER_PAGE;

		if ( $pc_to > $pc_count)
			$pc_to = $pc_count;
	}

	$DISPLAY[ 'content' ] = preg_replace( "/%page%/", $page, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%page_next%/", $page_next, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%page_last%/", $page_last, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pc_from%/", $pc_from, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pc_to%/", $pc_to, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pc_count%/", $pc_count, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pc_per%/", PCS_PER_PAGE, $DISPLAY[ 'content' ] );
	
	if ( !empty( $count ) && $count > 0 )
		$DISPLAY[ 'content' ] = preg_replace( "/%results_start%/", "1", $DISPLAY[ 'content' ] );
	else
		$DISPLAY[ 'content' ] = preg_replace( "/%results_start%/", "0", $DISPLAY[ 'content' ] );

	$DISPLAY[ 'content' ] = preg_replace( "/%results_end%/", count( $AllPCs ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%results_total%/", count( $AllPCs ), $DISPLAY[ 'content' ] );
	
	// put computers into a sorted array

	$sortedAllPCs = array();
	$count = 0;
	if ( $AllPCs )
		foreach ( $AllPCs as $computer )
		{
			if ( $computer->Enabled == "True" )
			{
				$sortedAllPCs[$count]['created'] = $computer->created;
				

					$sortedAllPCs[$count]['ipaddress'] = $computer->IPAddress;
				

					$sortedAllPCs[$count]['macaddress'] = $computer->MACAddress;

				if ( !empty( $computer->deviceName ) ) $sortedAllPCs[$count]['deviceName'] = $computer->deviceName;
				$sortedAllPCs[$count]['vttPCID'] = $computer->vttPCID;
				$sortedAllPCs[$count]['enabled'] = $computer->Enabled;
				$sortedAllPCs[$count]['locationName'] = $computer->locationName;
				$sortedAllPCs[$count]['publicKey'] = $computer->publicKey;
				$sortedAllPCs[$count]['locationID'] = $computer->locationID;

				$count++;
			}
		}

	if ( $sort == "name" )
		//function sort_by_index ( $array, $index, $order = 'asc', $natsort = FALSE, $case_sensitive = FALSE ) 
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "deviceName", $sort_dir, TRUE, FALSE );
	elseif ( $sort == "loc" )
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "locationName", $sort_dir, TRUE, FALSE );
	elseif ( $sort == "date" )
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "created", $sort_dir, FALSE, FALSE );
	elseif ( $sort == "ip" )
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "ipaddress", $sort_dir, FALSE, FALSE );
	elseif ( $sort == "macaddress" ) 
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "macaddress", $sort_dir, FALSE, FALSE );
	elseif ( $sort == "cert" ) 
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "publicKey", $sort_dir, FALSE, FALSE );
	else
		$sortedAllPCs = sort_by_index( $sortedAllPCs, "ipaddress", $sort_dir, FALSE, FALSE );
		
	$sortedAllPCsCount = count( $sortedAllPCs );

	if ( $sortedAllPCsCount == 0 )
	{
		// no machines
		$empty_message  = '<tr>';
		$empty_message .= '	<td align="left" class="textTight">&nbsp;&nbsp;There are no IP / MAC addresses registered for your account. Use the form above to add one or more new addresses.</td>';
		$empty_message .= '</tr>';

		$all_computers = "";
		$showIfPCs = "none";

	}
	else
	{
		$showIfPCs = "display";
		$sortedAllPCs = array_slice( $sortedAllPCs, $pc_from - 1, $pc_to - $pc_from + 1 );
		
		if ( $pages_max > 1 )
			$showIfPages = "display";
		else
			$showIfPages = "none";
// build locations choice data
//		$AccountLocations = $c3->GetAccountLocations( $user->sAccountId, $user->sPassword, $user->nAccountId );
//		$AccountLocations = $AccountLocations->diffgram->NewDataSet;
		$empty_message = "";
		$this_bgcolor = '';

		foreach ( $sortedAllPCs as $computer )
		{
			$this_time = substr( $computer['created'], 0, 19 );
			$this_time = preg_replace( "/T/", " ", $this_time );
			$this_time = strtotime( $this_time );
			$this_time = date( "m/d/Y", $this_time );

			$this_ip_address = $computer['ipaddress'];
			$this_mac_address = $computer['macaddress'];
			
			// build locations choice data for this PC
			$SelectLocations = "";
			foreach ( $AccountLocations as $AccountLocation )
			{
				if (strtolower($AccountLocation->status) != "closed"){
				if ( $AccountLocation->locationID == $user->nAccountId )
					$default_note = " (default)";
				else
					$default_note = "";

				if ( $AccountLocation->locationID == $computer['locationID'] )
					$SelectLocations .= '<option value="'.$AccountLocation->locationID.'" SELECTED>'.cafe_html($AccountLocation->locationName).$default_note.'</option>';
				else
					$SelectLocations .= '<option value="'.$AccountLocation->locationID.'">'.cafe_html($AccountLocation->locationName).$default_note.'</option>';
			}
			}

			if ( $computer['enabled'] == 'True' )
			{
				if ( empty( $this_bgcolor ) )
					$this_bgcolor = ' bgcolor="#3E472C"';
				else
					$this_bgcolor = '';
				
				$edit_count = 0;
				if ( empty( $edit ) || ( !empty( $edit ) && $edit != $computer['vttPCID'] ) )
				{
					if ( empty( $computer[ 'deviceName' ] ) ) $computer[ 'deviceName' ] = '';
					if ( empty( $loc ) ) $loc = '';

					//$this_computer = computer_output( $this_bgcolor, $computer['vttPCID'], $this_ip_address, $this_mac_address, $computer['publicKey'], $computer['deviceName'], $computer['locationName'], $this_time, $if_page, $loc );
				}

				else
				{
					if ( empty( $computer[ 'deviceName' ] ) ) $computer[ 'deviceName' ] = '';
					if ( empty( $loc ) ) $loc = '';
				if ($edit_count == 0){
					$all_computers .= computer_output_edit( $this_bgcolor, $this_ip_address, $this_mac_address, $computer['publicKey'], $edit, $computer['deviceName'], $SelectLocations, $if_page, $loc, $user->nVttId );
				}
				$edit_count++;
				}

				//$all_computers .= $this_computer;
			}
		}
	}
	$loc_param = ( !empty( $loc ) ) ? "&loc=$loc" : '';

	if ( empty( $loc ) ) $loc = '';
	 if (getenv('HTTP_CLIENT_IP')) {

                   $ip = getenv('HTTP_CLIENT_IP');

             }

             elseif (getenv('HTTP_X_FORWARDED_FOR')) {

                   $ip = getenv('HTTP_X_FORWARDED_FOR');

             }

             elseif (getenv('HTTP_X_FORWARDED')) {

                   $ip = getenv('HTTP_X_FORWARDED');

             }

             elseif (getenv('HTTP_FORWARDED_FOR')) {

                   $ip = getenv('HTTP_FORWARDED_FOR');

             }

             elseif (getenv('HTTP_FORWARDED')) {

                   $ip = getenv('HTTP_FORWARDED');

             }

             else {

                   $ip = $_SERVER['REMOTE_ADDR'];

             }
             
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%adds_locations%/", $locations, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%pc_listing%/", $all_computers, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%loc_param%/", $loc_param, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%loc%/", $loc, $DISPLAY[ 'content' ] );
	
	if ( $page != "" && $page != "1" )
		$if_page = "&page=".$page;
	else
		$if_page = "";
		
	$DISPLAY[ 'content' ] = preg_replace( "/%if_page%/", $if_page, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=viewpcs";
}

?>