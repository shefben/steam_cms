<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
include_once( 'includes/inc/misc.php' );

function inAgent($agent) {
global $HTTP_USER_AGENT;
return (strpos($_SERVER['HTTP_USER_AGENT'], $agent) === false) ? false : true;
}
switch (inAgent('MSIE')) {
case true:
if ( inAgent('Mac') ) {
$browser = inAgent('MSIE 5') ? 'ie5mac' : 'ie4mac';
} elseif ( inAgent('Win') ) {
$browser = 'iewin';
}
break;

case false:
if (inAgent('Mozilla/5')) {
$browser = 'ns6';
} elseif (inAgent('Mozilla/4')) {
if ( inAgent('Mac')) {
$browser = 'nsmac';
} else {
$browser = (inAgent('Win')) ? 'nswin' : 'nsunix';
}
} else {
$browser = "unknown";
}
break;
}

define( "PCS_PER_PAGE", 10 );

// error definitions
define( "ADD_ERROR_NOERROR", 1 );
define( "ADD_ERROR_EMPTY", 100 );
define( "ADD_ERROR_FORMAT", 101 );
define( "ADD_ERROR_DUPLICATE", 102 );
define( "ADD_ERROR_PRIVATE", 103 );
$ErrorMessages = array();
$ErrorMessages[ ADD_ERROR_NOERROR ] = 'Your computer has been added to your account.  <br>You will need to install the newest version of <a href="http://cafe.steampowered.com/cac/steamcafe_install.exe">Steam For Cafes</a> on each of these computers to complete the process.';
$ErrorMessages[ ADD_ERROR_EMPTY ] = "No address was specified.";
$ErrorMessages[ ADD_ERROR_FORMAT ] = "Incorrect format for IP/MAC address.";
$ErrorMessages[ ADD_ERROR_DUPLICATE ] = "Duplicate IP/MAC addresses found";
$ErrorMessages[ ADD_ERROR_PRIVATE ] = 'You entered a Private IP Address. Please use Public IPs only, or leave the IP Address blank.<br> <a href="#" onclick="show_private_public();">Click here To learn more about Public and Private IPs.</a>';

// intialize C3 methods
$c3 = new C3_Wrapper();
if (!$_GET['loc']){
$loc = $user->nAccountId;
}
function output_spacer( $bgcolor )
{
	$computer  = '<tr>'."\n";
	$computer .= '	<td align="left"'.$bgcolor.' height="19">&nbsp;</td>'."\n";
	$computer .= '</tr>'."\n";

	return $computer;
}




if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}


if ( $user->bAuthenticated && !empty( $_event ) && $_event == "addsingle" )
{
	if ( $page != "" && $page != "1" )
		$if_page = "&page=".$page;
	else
		$if_page = "";

	$add_ip_address = trim( $add_ip_address );
	$add_ip_address = preg_replace('/ /', '.', $add_ip_address);
	$add_ip_address = preg_replace('/-/', '.', $add_ip_address);
	
	$add_mac_address = trim( $add_mac_address );
	$add_mac_address = preg_replace('/ /', '-', $add_mac_address);
	$add_mac_address = preg_replace('/:/', '-', $add_mac_address);

	if ( $add_ip_address != "" )
	{
		
		if ( is_valid_ip_address( $add_ip_address ) )
		{
			$ip_error = 0;
		}
		
		// C3 turned private addresses (10.x, 192.168.x, 172.16.x) away: the
		// live service had to see each café PC's public IP. An emulator
		// usually runs on the café's own LAN, where the PCs reach it from
		// exactly those private addresses, so they are accepted here. (The old
		// check also carried on and added the PC after "rejecting" it.)
		$test = $c3->AddPC( $user->sCafeAccountId, $user->sPassword, $add_loc, $user->nVttId, $add_name, $add_ip_address );

		if ( !is_numeric( $test ) )
		{
			// The café service's message, shown by the error box on the page.
			$DISPLAY[ 'reload' ] = "index.php?area=cafe/addip".$if_page."&ipaddress=".urlencode( $add_ip_address )
				."&macaddress=".urlencode( (string)$add_mac_address )."&name=".urlencode( (string)$add_name )
				."&adderror=".urlencode( $c3->error !== "" ? $c3->error : "The PC could not be added." );
		}
		else
		{
			$DISPLAY[ 'reload' ] = "index.php?area=cafe/addip".$if_page."&adderror=".ADD_ERROR_NOERROR;
		}
		
	}
	else
	{
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/addip".$if_page;
	}
}



elseif ( $user->bAuthenticated )
{

	if ( !empty( $page ) && $page != "1" )
		$if_page = "&page=".$page;
	else
		$if_page = "";
	
	$DISPLAY['content'] = file_get_contents('includes/cafe/addip.html');
	$DISPLAY['title'] = "Add PC BY IP ADDRESS - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );

	
	// add machine errors
	if ( !empty( $adderror ) && $adderror != ADD_ERROR_NOERROR )
	{
		$show_add_error_single = "block";
		if ( !is_numeric( $adderror ) )	{
			// Arrives in the query string, so it is escaped before display.
			$single_error_message = htmlspecialchars( (string)$adderror );
		} else {
			$single_error_message = $ErrorMessages[ $adderror ];
		}
		$single_error_icon = "img/ico_alert.gif";
	}
	elseif ( !empty( $adderror ) && $adderror == ADD_ERROR_NOERROR )
	{
		$show_add_error_single = "block";
		$single_error_message = $ErrorMessages[ $adderror ];
		$single_error_icon = "img/ico_confirm.gif";
	}
	else
	{
		if( $name != "" )
		{
		$show_add_error_single = "block";
		$single_error_message = $ErrorMessages[ ADD_ERROR_NOERROR ];
		$single_error_icon = "img/ico_confirm.gif";
		$DISPLAY[ 'content' ] = preg_replace( "/%sname%/", "", $DISPLAY[ 'content' ] );
		}
		else
		{
			$show_add_error_single = "none";
		}
	}

	if ( empty( $name ) ) { $name = ""; } $DISPLAY[ 'content' ] = str_replace( "%sname%", htmlspecialchars( (string)$name, ENT_QUOTES ), $DISPLAY[ 'content' ] );
	if ( empty( $show_add_error_single ) ) { $show_add_error_single = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%show_add_error_single%/", $show_add_error_single, $DISPLAY[ 'content' ] );
	if ( empty( $single_error_icon ) ) { $single_error_icon = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%single_error_icon%/", $single_error_icon, $DISPLAY[ 'content' ] );
	if ( empty( $single_error_message ) ) { $single_error_message = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%single_error_message%/", $single_error_message, $DISPLAY[ 'content' ] );

	if ( !empty( $adderrors ) && $adderrors != ADD_ERROR_NOERROR )
	{
		$show_add_error_multiple = "block";
		$multiple_errors = "";
		$adderrors = explode( ",", (string)$adderrors );
		foreach ( $adderrors as $error )
			$multiple_errors .= '<li class="BulletListErrors">'.$ErrorMessages[ $error ].'</li>';
		$multiple_error_icon = "img/img_error_bg.gif";
	}
	elseif ( !empty( $adderrors) && $adderrors == ADD_ERROR_NOERROR )
	{
		
		$show_add_error_multiple = "block";
		$multiple_errors .= '<li class="BulletListErrors">'.$ErrorMessages[ $adderrors ].'</li>';
		$multiple_error_icon = "img/img_confirm_bg.gif";
	}
	else
	{
		$show_add_error_multiple = "none";
		$multiple_errors = "";
	}

	// add multiple machines stuff
	if ( !empty( $addresses ) )
		$addresses = preg_replace( "/,/", "\n", $addresses );

	if ( empty( $addresses ) ) { $addresses = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%addresses%/", $addresses, $DISPLAY[ 'content' ] );
	if ( empty( $multiple_errors ) ) { $multiple_errors = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%multiple_errors%/", $multiple_errors, $DISPLAY[ 'content' ] );
	if ( empty( $multiple_error_icon ) ) { $multiple_error_icon = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%multiple_error_icon%/", $multiple_error_icon, $DISPLAY[ 'content' ] );
	if ( empty( $show_add_error_multiple ) ) { $show_add_error_multiple = ""; } $DISPLAY[ 'content' ] = preg_replace( "/%show_add_error_multiple%/", $show_add_error_multiple, $DISPLAY[ 'content' ] );


	// add computers / location stuff
	$locations = "";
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

	$DISPLAY[ 'content' ] = preg_replace( "/%adds_locations%/", $locations, $DISPLAY[ 'content' ] );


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

	



	if (!$loc){
	$loc = $user->nVttId;
	//echo $user->nVttId;
	}
	
	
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
	$ip = htmlspecialchars( (string)$ip, ENT_QUOTES ); // may come from a request header
             
	if ($multiple == "no" || !$multiple){
		$DISPLAY[ 'content' ] = preg_replace( "/%display_add%/", "inline-block", $DISPLAY[ 'content' ] );
		$DISPLAY[ 'content' ] = preg_replace( "/%display_single%/", "inline-block", $DISPLAY[ 'content' ] );
	} else {
		$DISPLAY[ 'content' ] = preg_replace( "/%display_add%/", "inline-block", $DISPLAY[ 'content' ] );
		$DISPLAY[ 'content' ] = preg_replace( "/%display_multiple%/", "block", $DISPLAY[ 'content' ] );
	}
	
	if ( empty( $ipaddress ) ) { $ipaddress = $ip; } $DISPLAY[ 'content' ] = preg_replace( "/%ipaddress%/", $ipaddress, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%external_ip%/", $ip, $DISPLAY[ 'content' ] );
	
	$DISPLAY[ 'content' ] = preg_replace( "/%page%/", $page, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%showIfPCs%/", $showIfPCs, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%showIfPages%/", $showIfPages, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%empty_message%/", $empty_message, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%all_computers%/", $all_computers, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%if_page%/", $if_page, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%loc%/", $loc, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%loc_param%/", $loc_param, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=addip";
}

?>