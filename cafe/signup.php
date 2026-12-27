<?php
	session_start();
	session_set_cookie_params (0);
	

	function s_var_dump($var)
	{
		ob_start();
		var_dump($var);
		$dump = ob_get_contents();
		ob_end_clean();
		return $dump;
	}
	
	
	$expiry = 60*15;
	setcookie(session_name(),session_id(), 0, "/");
	
	//echo "Session id: ".session_id();
	
	//print_r(session_get_cookie_params());
	
	include_once( 'includes/inc/header.php' );
	include_once( 'includes/inc/cafeuser.php' );
	
/** Text of the visitor for HTML and attributes. */
function cafe_h($text)
{
	return is_scalar($text) ? htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE) : '';
}
/** The same for a script: a quoted string. */
function cafe_js($text)
{
	return json_encode(is_scalar($text) ? (string)$text : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}
/** A quantity; nothing typed stays nothing. */
function cafe_number($text)
{
	if (!is_scalar($text)) return '';
	return $text === '' || is_numeric($text) ? (string)$text : (string)(int)$text;
}
foreach (array_keys($_REQUEST) as $key)
{
	if (preg_match('/^(time_\w+|seats|annual_seats|onetime_seats|onetime_months|tournament_seats|tournament_days|idiscount)$/', $key))
	{
		$_REQUEST[$key] = cafe_number($_REQUEST[$key]);
		if (isset($_POST[$key])) $_POST[$key] = cafe_number($_POST[$key]);
	}
}

$page = isset($_GET['page']) && is_string($_GET['page']) ? preg_replace('/[^A-Za-z0-9]/', '', $_GET['page']) : "";
	$country = isset($_GET['country']) && is_string($_GET['country']) ? preg_replace('/[^A-Za-z0-9_-]/', '', $_GET['country']) : "";

	// Each of these is only assigned inside the branch for the plan the
	// visitor picked, so reaching page 1 with a session that holds no plan
	// left all three unset. They are summed together further down, and PHP 8
	// raises a TypeError as soon as one of them meets the "" that
	// preg_replace() returns for an unset value.
	$seat_cost = 0;
	$tourney_cost = 0;
	$total_time_cost = 0;
	
	//if signup is ready to roll, set $show = 1 otherwise set it to 0
	$show = 1;
	
	if ($show != 1){
	$DISPLAY[ 'reload' ] = "http://storefront.steampowered.com/v/?area=cafe_signup";
	}
	
	if((isset($_GET['bypassrep']) && $_GET['bypassrep'] == 1) || (isset($_POST['bypassrep']) && $_POST['bypassrep'] == 1))
	{
		$bypassrep = 1;
	}
	else 
	{
		$bypassrep = 0;
	}
	
	if ($country && !$page){
		$page = 1;
	}
	if (!$country){
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/program";
		
	} elseif ($show == 1) {

	if(!isset($_SESSION['extPaymentDescription']) || $page == 2)
	{
		$_SESSION['extPaymentDescription'] = "Country: $country. \n";
	}


	$c3 = new C3_Wrapper();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<title>Caf&eacute; Signup - Valve Cyber Caf&eacute; Program</title>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta http-equiv="pragma" content="no-cache">
	<meta name="ROBOTS" content="ALL">
	<meta name="DESCRIPTION" content="SteamPowered">
	<meta name="KEYWORDS" content="Steam, account, account creation, signup">
	<meta name="AUTHOR" content="Valve LLC">
	<link rel="stylesheet" type="text/css" href="includes/css/steampowered.css">
	<link rel="stylesheet" type="text/css" href="includes/css/cafePilot_c3.css">
	<link rel="stylesheet" type="text/css" href="includes/css/styles_cafe.css">
	<link rel="Shortcut Icon" type="image/png" href="webicon.png">
	<script>
	hasChanged=false;
	isSubmitting=false;
	function saveAll(loading){
	  hasChanged=false; // when page is reloaded
	  var frms = document.forms;
	  for (j=0;j<frms.length;j++){
	    var changedList = "";
	    var elems = frms[j].elements;
	    for (i=0;i<elems.length;i++){
	      var elem = elems[i];
	      if (elem.type  && elem.type == 'text') {
	        if (loading) { // only onLoad
	          elem.onchange=findchange; 
	          elem.onblur=findchange; 
	        }
	        if (elem.value!=elem.defaultValue) {
	          hasChanged=true;
	          changedList += ','+elem.name;
	        }
	      }
	    }
	    if (changedList.length>0) frms[j].change.value=changedList.substring(1);
	  }
	
	}
	
	function findchange(){
	  if (this.value!=this.defaultValue) hasChanged=true;
	}
	
	function subIt(theForm) {
	  isSubmitting=true;
	  saveAll()
	}
	</script>
</head>

<body onload="saveAll(1)" onbeforeUnload="saveAll();if (!isSubmitting && hasChanged) return 'You have unsaved changes on this page.'">
<?php echo cafe_cms_header_html(); ?>

<SCRIPT TYPE="text/javascript" src=validation.js></SCRIPT>
<SCRIPT TYPE="text/javascript" src=duplicate.js></SCRIPT>
<script language="JavaScript">
	
  var needToConfirm = true;
  
  //window.onbeforeunload = confirmExit;
  function confirmExit()
  {
    //if (needToConfirm)
      //return "You will lose information if it has not already been saved.";
  }
  
  function notChecked( box ){
    if( box.checked ){
        return false;
    }
    else{
        return true;
    }
	}
	function popUp(URL) {
		day = new Date();
		id = day.getTime();
		eval("page" + id + " = window.open(URL, '" + id + "', 'toolbar=0,scrollbars=0,location=0,statusbar=0,menubar=0,resizable=1,width=640,height=480');");
	}
</script>
<center>
<div class="fullContentBG_sm">
<div class="fullHeaderBG_sm">

<!-- Left Collumn Content -->
<div class="fullCol">
<div class="leftHeader_signUp">
<h1>CAF&Eacute; DIRECTORY SIGN-UP </h1>
<h3>VALVE CYBER CAF&Eacute; PROGRAM </h3>
</div>
<div class="leftBody">
<?php

if ($_COOKIE[session_name()]){
//Web Service Functions
$GetCountryInfo = $c3->GetCountryInfo( $country );
$GetCountryInfo = $GetCountryInfo->diffgram->NewDataSet;
$GetOrigCountryInfo = $GetCountryInfo->diffgram->NewDataSet;
$GetUSInfo = $c3->GetCountryInfo( "US" );
$GetUSInfo = $GetUSInfo->diffgram->NewDataSet;
//$user = $c3-> AddCafe( $accountRecord, $dblOneTimeAmount, $sPaymentDescription, $sCCV2, $sPassword);				
 //print_r($GetCountryInfo);			
				
//$error = $c3->error;

if ($error){			
	echo "<h1>An error was encountered while processing your request.</h1>";
	echo "<font color=red><b>Error Message: ".$error."</b></font><br>";
			}
if ($GetCountryInfo != NULL){
	$time_found = 0;
	$seats_found = 0;
	if($bypassrep == 1)
	{
		$GetCountryInfo = $GetUSInfo;
	}
	foreach ( $GetCountryInfo as $CountryInfo )
	{
		if ($CountryInfo->Type == "TIME"){
			$time_found = 1;
		}
		if ($CountryInfo->Type == "SEATS"){
			$seats_found = 1;
		}
	}
	$prepaid_input .= '<div align="right"><table width="500" cellpadding="0" cellspacing="0" border="0" class="borderless">';
	$prepaid_input .= '<tr><td>&nbsp;</td><td align="center">quantity</td><td align="right">subtotal</td></tr>';
	$seats_input .= '<div align="right"><table width="500" cellpadding="0" cellspacing="0" border="0" class="borderless">';
	foreach ( $GetCountryInfo as $CountryInfo )
	{
		if ($CountryInfo->Type == "SEATS"){
			$seat_pricing = $CountryInfo->Price;
		}
	}
		
	if ($_SESSION['recurring'] == "YEAR" && $page == 1){
	$annual_check = "checked";
	$run_it = 'showannualSeats();';
	} elseif ($_SESSION['recurring'] == "QTER" && $page == 1){
	$quarter_check = "checked";
	$run_it = 'showSeats();';
	} elseif ($_SESSION['recurring'] == "MONT" && $page == 1){
	$month_check = "checked";
	$run_it = 'showOnetimeSeats();';
	} else {
	//$run_it = 'showannualSeats();';
	}
	
	$seats_input .= '<tr><td><font class="textTight_NoMargin" style="position: relative; bottom: 8px;">Select how often you wish to be billed:</font></td><td colspan="2" align="left">';
	$seats_input .= '<input onblur="updateTotal();" name="recurring" '.$month_check.' value="MONT" type="radio" onclick="document.forms.NewCafe.seats.value = 0;document.forms.NewCafe.annual_seats.value = 0;document.forms.NewCafe.seats.disabled = true;document.forms.NewCafe.annual_seats.disabled = true;document.forms.NewCafe.onetime_seats.disabled = false;totalannualseats(document.forms.NewCafe.annual_seats.value, '.((substr($seat_pricing, 0, -5) * 12) - ((substr($seat_pricing, 0, -5) * 12) * 0.10)).');totalseats(document.forms.NewCafe.seats.value, '.(substr($seat_pricing, 0, -5) * 3).');updateTotal();document.getElementById(\'seats_onetime\').style.display=\'block\';document.getElementById(\'seats_quarterly\').style.display=\'none\';document.getElementById(\'seats_annual\').style.display=\'none\';document.getElementById(\'onetime_text\').style.display=\'block\';"> <font style="position: relative; bottom: 2px;">One time</font><br />';
	$seats_input .= '<input onblur="updateTotal();" name="recurring" '.$quarter_check.' value="QTER" type="radio" onclick="document.forms.NewCafe.onetime_seats.value = 0;document.forms.NewCafe.annual_seats.value = 0;document.forms.NewCafe.onetime_seats.disabled = true;document.forms.NewCafe.annual_seats.disabled = true;document.forms.NewCafe.seats.disabled = false;totalonetimeseats(document.forms.NewCafe.onetime_seats.value, '.substr($seat_pricing, 0, -5).');totalannualseats(document.forms.NewCafe.annual_seats.value, '.((substr($seat_pricing, 0, -5) * 12) - ((substr($seat_pricing, 0, -5) * 12) * 0.10)).');updateTotal();document.getElementById(\'seats_quarterly\').style.display=\'block\';document.getElementById(\'seats_onetime\').style.display=\'none\';document.getElementById(\'seats_annual\').style.display=\'none\';document.getElementById(\'onetime_text\').style.display=\'none\';"> <font style="position: relative; bottom: 2px;">Quarterly</font><br />';
	$seats_input .= '<input onblur="updateTotal();" name="recurring" '.$annual_check.' value="YEAR" type="radio" onclick="document.forms.NewCafe.onetime_seats.value = 0;document.forms.NewCafe.seats.value = 0;document.forms.NewCafe.onetime_seats.disabled = true;document.forms.NewCafe.seats.disabled = true;document.forms.NewCafe.annual_seats.disabled = false;totalonetimeseats(document.forms.NewCafe.onetime_seats.value, '.substr($seat_pricing, 0, -5).');totalseats(document.forms.NewCafe.seats.value, '.(substr($seat_pricing, 0, -5) * 3).');updateTotal();document.getElementById(\'seats_annual\').style.display=\'block\';document.getElementById(\'seats_onetime\').style.display=\'none\';document.getElementById(\'seats_quarterly\').style.display=\'none\';document.getElementById(\'onetime_text\').style.display=\'none\';"> <font style="position: relative; bottom: 2px;">Yearly (10% discount)</font><br />&nbsp;</td></tr>';
	$seats_input .= '</table>';
	$selected_plan .= '<table width="550" cellpadding="0" cellspacing="0" border="0" class="borderless">';
	$selected_plan .= '	<tr>';
	$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
	$selected_plan .= '		<td width="125"><b>Plan Type</b></td>';
	$selected_plan .= '		<td width="200" align="left"><b>Quantity</b></td>';
	$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
	$selected_plan .= '		<td align="left"><b>Subtotal</b></td>';
	$selected_plan .= '<td><img src="img/_spacer.gif" height="1" width="5"></td>';
	$selected_plan .= '	</tr>';
	$selected_plan .= '</table>';
	
	if ($time_found == 0){
		$CountryArray = $GetUSInfo;
	} else {
		$CountryArray = $GetCountryInfo;
	}
	//get time
	foreach ( $CountryArray as $CountryInfo )
		{
			if ($CountryInfo->Type == "TIME"){
				$time_array[] = $CountryInfo->Hours;
				$show_prepaid = 1;
				$prepaid_input .= '<script>';
				$prepaid_input .= 'function total_time'.$CountryInfo->Hours.'(qty, price){';
				$prepaid_input .= 'if(qty < 0) { qty = 0; document.forms.NewCafe.time_'.$CountryInfo->Hours.'.value = 0; }';
				$prepaid_input .= 'if(qty != Math.round(qty)) { qty = Math.round(qty); document.forms.NewCafe.time_'.$CountryInfo->Hours.'.value = qty; }';
				$prepaid_input .= 'sTotal = qty * price;';
				$prepaid_input .= 'sTotal = sTotal.toFixed(2);';
				$prepaid_input .= 'document.forms.NewCafe.total_time_'.$CountryInfo->Hours.'.value = sTotal;';
				$prepaid_input .= 'document.getElementById(\'total_time_'.$CountryInfo->Hours.'_sub\').innerHTML = "$" + sTotal';
				
				$prepaid_input .= '}';
				$prepaid_input .= '</script>';
				$prepaid_input .= '<tr>';
				$this_time_value = $_SESSION['time_'.$CountryInfo->Hours];
				if (!$this_time_value){
					$this_time_value = 0;
				} else {
					$this_time_value = $_SESSION['time_'.$CountryInfo->Hours];
				}
				$prepaid_input .= '<td><font style="position: relative; bottom: 2px;">$'.substr($CountryInfo->Price, 0, -2).' USD / '.$CountryInfo->Hours.'hrs</font></td>';
				$prepaid_input .= '<td width="75" align="center"><input onkeyup="total_time'.$CountryInfo->Hours.'(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();" onchange="total_time'.$CountryInfo->Hours.'(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();" onblur="total_time'.$CountryInfo->Hours.'(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();" name="time_'.$CountryInfo->Hours.'" type="Text" value="'.$this_time_value.'" size="4" onkeyup="allow_numeric(this);" class="formTextInput"></td>';
				$prepaid_input .= '<td width="100" align="right"><div class="textTight_NoMargin" style="position: relative; bottom: 9px;" name="total_time_'.$CountryInfo->Hours.'_sub" id="total_time_'.$CountryInfo->Hours.'_sub">$0.00</div><input disabled name="total_time_'.$CountryInfo->Hours.'" type="hidden" size="8" class="formTextInput"></td>';
				$prepaid_input .= '<td><img src="img/_spacer.gif" height="1" width="5"></td>';
				$prepaid_input .= '</tr>';
				$prepaid_input .= '<script>total_time'.$CountryInfo->Hours.'(document.forms.NewCafe.time_'.$CountryInfo->Hours.'.value, '.substr($CountryInfo->Price, 0, -5).');</script>';
				
				$prepaid_js .= 'var total_time_'.$CountryInfo->Hours.' = document.forms.NewCafe.total_time_'.$CountryInfo->Hours.';';
				
				//firefox doesnt like this
				//$prepaid_js .= 'var total_time_'.$CountryInfo->Hours.' = document.getElementById (\'total_time_'.$CountryInfo->Hours.'\');';
				$prepaid_js .= 'total_time_'.$CountryInfo->Hours.' = total_time_'.$CountryInfo->Hours.'.value;';
				$prepaid_js .= 'total_time_'.$CountryInfo->Hours.' = strrev(total_time_'.$CountryInfo->Hours.');';
				$prepaid_js .= 'total_time_'.$CountryInfo->Hours.' = total_time_'.$CountryInfo->Hours.'.substr(3, total_time_'.$CountryInfo->Hours.'.length);';
				$prepaid_js .= 'total_time_'.$CountryInfo->Hours.' = strrev(total_time_'.$CountryInfo->Hours.');';
				$prepaid_js .= 'total_time_'.$CountryInfo->Hours.' = Number(total_time_'.$CountryInfo->Hours.');';
				$prepaid_js .= 'if(total_time_'.$CountryInfo->Hours.' < 0) total_time_'.$CountryInfo->Hours.' = 0;'; 
				$subtotal_array[] = 'total_time_'.$CountryInfo->Hours;
			}
			if ($CountryInfo->Type == "TIME" && $_REQUEST['time_'.$CountryInfo->Hours] != NULL)
			{
				if($_REQUEST['time_'.$CountryInfo->Hours] != round($_REQUEST['time_'.$CountryInfo->Hours]))
				{
					$_REQUEST['time_'.$CountryInfo->Hours] = round($_REQUEST['time_'.$CountryInfo->Hours]);
				}
				$_SESSION['time_'.$CountryInfo->Hours] = $_REQUEST['time_'.$CountryInfo->Hours];
				$prepaid_input_hidden .= '<input name="time_'.$CountryInfo->Hours.'" value="'.$_REQUEST['time_'.$CountryInfo->Hours].'" type="hidden" size="3" class="formTextInput">';
			}
			if ($CountryInfo->Type == "TIME" && $_SESSION['time_'.$CountryInfo->Hours])
			{
				if($_SESSION['time_'.$CountryInfo->Hours] != round($_SESSION['time_'.$CountryInfo->Hours]))
				{
					$_SESSION['time_'.$CountryInfo->Hours] = round($_SESSION['time_'.$CountryInfo->Hours]);
				}
				
				$time_cost = ($_SESSION['time_'.$CountryInfo->Hours] * substr($CountryInfo->Price, 0, -2));
				if($page == 2) $_SESSION['extPaymentDescription'] .= $_SESSION['time_'.$CountryInfo->Hours] . ' blocks of ' . $CountryInfo->Hours . ' hours requested, at $' . number_format($CountryInfo->Price, 2) . ' per block, totalling $' . $time_cost . ". \n";

				$total_hours = $total_hours + $CountryInfo->Hours;
				if ($page == 2)
				{
					unset($_SESSION['hour_block']);
					$_SESSION['hour_block'][$_SESSION['time_'.$CountryInfo->Hours]] = $CountryInfo->Hours;
					foreach ($_SESSION['hour_block'] as $key => $value)
					{
						//echo $key.'=>'.$value.'<br>';
						$this_hours = $this_hours + ($key * $value);
						//echo "total hours ".$this_hours."<br>";
					}
					$_SESSION['overall_total_hours'] = $this_hours;
				}
				
				//print_r($_SESSION['hour_block']);
				
				$selected_plan .= '<table width="600" cellpadding="0" cellspacing="0" border="0" class="borderless">';
				$selected_plan .= '	<tr>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td width="125">Pre-Paid Time:</td>';
				$selected_plan .= '		<td width="225" align="left">'.$_SESSION['time_'.$CountryInfo->Hours].' x $'.substr($CountryInfo->Price, 0, -2).' ('.($_SESSION['time_'.$CountryInfo->Hours] * $CountryInfo->Hours).' Total Hours)</td>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td align="left">$'.number_format($time_cost, 2).'</td>';
				$selected_plan .= '	</tr>';
				$selected_plan .= '</table>';
				$total_time_cost = $total_time_cost + $time_cost;
				$_SESSION['total_hours'] = $total_hours;
			}
		}

		if ($seats_found == 0){
			$CountryArray = $GetUSInfo;
		} else {
			$CountryArray = $GetCountryInfo;
		}
		//get seats
		foreach ( $CountryArray as $CountryInfo )
		{
			if ($CountryInfo->Type == "SEATS" && $show_seats != 1){
				$show_seats = 1;
				$seats_input .= '<script>';
				$seats_input .= 'function totalseats(qty, price){';
				$seats_input .= 'if(qty < 0) qty = 0;';
				$seats_input .= 'sTotal = qty * price;';
				$seats_input .= 'sTotal = sTotal.toFixed(2);';
				//$seats_input .= 'alert(sTotal);';
				$seats_input .= 'document.forms.NewCafe.total_seats.value = sTotal;';
				$seats_input .= 'document.getElementById(\'total_seats_sub\').innerHTML = "$" + sTotal';
				$seats_input .= '}';
				$seats_input .= 'function totalannualseats(qty, price){';
				$seats_input .= 'sTotal = qty * price;';
				$seats_input .= 'sTotal = sTotal.toFixed(2);';
				//$seats_input .= 'alert(sTotal);';
				$seats_input .= 'document.forms.NewCafe.total_annual_seats.value = sTotal;';
				$seats_input .= 'document.getElementById(\'total_annual_seats_sub\').innerHTML = "$" + sTotal';
				$seats_input .= '}';
				$seats_input .= 'function totalonetimeseats(qty, price){';
				$seats_input .= 'var qty = Number(document.forms.NewCafe.onetime_seats.value);';
				$seats_input .= 'var months = Number(document.forms.NewCafe.onetime_months.value);';
				$seats_input .= 'sTotal = qty * price * months;';
				$seats_input .= 'sTotal = sTotal.toFixed(2);';
				//$seats_input .= 'alert(sTotal);';
				$seats_input .= 'document.forms.NewCafe.total_onetime_seats.value = sTotal;';
				$seats_input .= 'document.getElementById(\'total_onetime_seats_sub\').innerHTML = "$" + sTotal';
				$seats_input .= '}';
				$seats_input .= '</script>';
				$seats_input .= '<table width="500" cellpadding="0" cellspacing="0" border="0" class="borderless">';
				//$seats_input .= '<tr><td>&nbsp;</td><td align="center">quantity</td><td align="right">subtotal</td><td></td></tr>';
				$seats_input .= '<tr name="seats_onetime" id="seats_onetime" style="display: none">';
				$seats_input .= '<td><br><font style="position: relative; bottom: 5px;">$'.substr($CountryInfo->Price, 0, -5).' USD per seat per month</font></td>';
				$seats_input .= '<td width="200" align="right" valign="top"><br><input disabled onkeyup="allow_numeric(this);totalonetimeseats(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();" onchange="checkSeatnum();totalonetimeseats(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();" onblur="checkSeatnum();totalonetimeseats(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();" name="onetime_seats" id="onetime_seats" type="Text" value="'.$_SESSION['onetime_seats'].'" size="4" class="formTextInput"> <font style="position: relative; bottom: 2px;">Seats</font>&nbsp;&nbsp;';
				$seats_input .= '<select name="onetime_months" width="65" style="width: 65px" onchange="totalonetimeseats(this.value, '.substr($CountryInfo->Price, 0, -5).');updateTotal();">';
				
				$i = 1;
				while ($i <= 11){
					$seats_input .= '<option';
					if ((!isset($_SESSION['onetime_months']) && $i == 3) || $_SESSION['onetime_months'] == $i){
						$seats_input .= ' selected ';
					} else {
						$seats_input .= ' ';
					}
					$seats_input .= 'value="'.$i.'">'.$i.'</option>';
					$i++;
				}
				$seats_input .= '</select> <font style="position: relative; bottom: 2px;">Months</font>';
				$seats_input .= '<input disabled type="hidden" size="4" name="onetime_seat_cost" value="'.substr($CountryInfo->Price, 0, -5).'">';
				$seats_input .= '</td>';
				$seats_input .= '<td width="75" align="right" valign="top">subtotal<br><div class="textTight_NoMargin" style="position: relative; bottom: 12px;" name="total_onetime_seats_sub" id="total_onetime_seats_sub">$0.00</div><input disabled name="total_onetime_seats" id="total_onetime_seats" type="hidden" size="8" class="formTextInput"></td>';
				$seats_input .= '<td><img src="img/_spacer.gif" height="1" width="5"></td>';
				$seats_input .= '</tr>';
				$seats_input .= '<tr name="seats_quarterly" id="seats_quarterly" style="display: none">';
				$seats_input .= '<td><br><font style="position: relative; bottom: 6px;">$'.(substr($CountryInfo->Price, 0, -5) * 3).' USD per seat per quarter</font></td>';
				$seats_input .= '<td width="75" align="center" valign="top"><br><input disabled onkeyup="allow_numeric(this);totalseats(this.value, '.(substr($CountryInfo->Price, 0, -5) * 3).');updateTotal();" onchange="checkSeatnum();totalseats(this.value, '.(substr($CountryInfo->Price, 0, -5) * 3).');updateTotal();" onblur="checkSeatnum();totalseats(this.value, '.(substr($CountryInfo->Price, 0, -5) * 3).');updateTotal();" name="seats" id="seats" type="Text" value="'.$_SESSION['seats'].'" size="4" class="formTextInput"><input disabled type="hidden" size="4" name="seat_cost" value="'.(substr($CountryInfo->Price, 0, -5) * 3).'"> <font style="position: relative; bottom: 2px;">Seats</font></td>';
				$seats_input .= '<td width="100" align="right" valign="top">subtotal<br><div class="textTight_NoMargin" style="position: relative; bottom: 12px;" name="total_seats_sub" id="total_seats_sub">$0.00</div><input disabled name="total_seats" id="total_seats" type="hidden" size="8" class="formTextInput"></td>';
				$seats_input .= '<td><img src="img/_spacer.gif" height="1" width="5"></td>';
				$seats_input .= '</tr>';
				$seats_input .= '<tr name="seats_annual" id="seats_annual" style="display: none">';
				$seats_input .= '<td><br><font style="position: relative; bottom: 6px;">$'.number_format(((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)), 2, '.', '').' USD per seat per year</font></td>';
				$seats_input .= '<td width="75" align="center" valign="top"><br><input onkeyup="allow_numeric(this);totalannualseats(this.value, '.((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)).');updateTotal();" onchange="checkSeatnum();totalannualseats(this.value, '.((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)).');updateTotal();" onblur="checkSeatnum();totalannualseats(this.value, '.((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)).');updateTotal();" name="annual_seats" id="annual_seats" type="Text" value="'.$_SESSION['annual_seats'].'" size="4" class="formTextInput"><input disabled type="hidden" size="4" name="annual_seat_cost" value="'.((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)).'"> <font style="position: relative; bottom: 2px;">Seats</font></td>';
				$seats_input .= '<td width="100" align="right" valign="top">subtotal<br><div class="textTight_NoMargin" style="position: relative; bottom: 12px;" name="total_annual_seats_sub" id="total_annual_seats_sub">$0.00</div><input disabled name="total_annual_seats" id="total_annual_seats" type="hidden" size="8" class="formTextInput"></td>';
				$seats_input .= '<td><img src="img/_spacer.gif" height="1" width="5"></td>';
				$seats_input .= '</tr>';
				
				$seats_input .= '<script>totalonetimeseats(document.forms.NewCafe.onetime_seats.value, '.substr($CountryInfo->Price, 0, -5).');</script>';
				$seats_input .= '<script>totalseats(document.forms.NewCafe.seats.value, '.(substr($CountryInfo->Price, 0, -5) * 3).');</script>';
				$seats_input .= '<script>totalannualseats(document.forms.NewCafe.annual_seats.value, '.((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)).');</script>';
				
				//bad firefox!
				//$seats_js .= "var total_onetime_seats = document.getElementById ('total_onetime_seats');";
				$seats_js .= 'var total_onetime_seats = document.forms.NewCafe.total_onetime_seats;';
				$seats_js .= 'total_onetime_seats = total_onetime_seats.value;';
				$seats_js .= 'total_onetime_seats = strrev(total_onetime_seats);';
				$seats_js .= 'total_onetime_seats = total_onetime_seats.substr(3, total_onetime_seats.length);';
				$seats_js .= 'total_onetime_seats = strrev(total_onetime_seats);';
				$seats_js .= 'total_onetime_seats = Number(total_onetime_seats);';
				
				//bad firefox!
				//$seats_js .= "var total_seats = document.getElementById ('total_seats');";
				$seats_js .= 'var total_seats = document.forms.NewCafe.total_seats;';
				$seats_js .= 'total_seats = total_seats.value;';
				$seats_js .= 'total_seats = strrev(total_seats);';
				$seats_js .= 'total_seats = total_seats.substr(3, total_seats.length);';
				$seats_js .= 'total_seats = strrev(total_seats);';
				$seats_js .= 'total_seats = Number(total_seats);';
				
				//bad bad firefox!!
				//$seats_js .= "var total_annual_seats = document.getElementById ('total_annual_seats');";
				$seats_js .= 'var total_annual_seats = document.forms.NewCafe.total_annual_seats;';
				$seats_js .= 'total_annual_seats = total_annual_seats.value;';
				$seats_js .= 'total_annual_seats = strrev(total_annual_seats);';
				$seats_js .= 'total_annual_seats = total_annual_seats.substr(3, total_annual_seats.length);';
				$seats_js .= 'total_annual_seats = strrev(total_annual_seats);';
				$seats_js .= 'total_annual_seats = Number(total_annual_seats);';

				$seats_js .= 'if(total_onetime_seats < 0) total_onetime_seats = 0;';
				$seats_js .= 'if(total_seats < 0) total_seats = 0;';
				$seats_js .= 'if(total_annual_seats < 0) total_annual_seats = 0;';
				
				$subtotal_array[] = 'total_onetime_seats';
				$subtotal_array[] = 'total_seats';
				$subtotal_array[] = 'total_annual_seats';
			}
			if ($CountryInfo->Type == "SEATS" && ($_REQUEST['seats'] != NULL || $_REQUEST['annual_seats'] != NULL || $_REQUEST['onetime_seats'] != NULL)){
				$_SESSION['onetime_seats'] = $_REQUEST['onetime_seats'];
				$_SESSION['onetime_months'] = $_REQUEST['onetime_months'];
				$_SESSION['seats'] = $_REQUEST['seats'];
				$_SESSION['annual_seats'] = $_REQUEST['annual_seats'];
				$_SESSION['recurring'] = $_REQUEST['recurring'];
				
				//$seats_input_hidden .= '<input name="seats" value="'.$_REQUEST[seats].'" type="hidden" size="3" class="formTextInput"> <font style="position: relative; bottom: 2px;">';
			} 
			if ($CountryInfo->Type == "SEATS" && ($_SESSION['seats'] || $_SESSION['annual_seats'] || $_SESSION['onetime_seats'])){
				
				if ($_SESSION['seats']){
				$seats = $_SESSION['seats'];
				$seat_price = number_format((substr($CountryInfo->Price, 0, -5) * 3), 2);
				if($page == 2) $_SESSION['extPaymentDescription'] .= "$seats quarterly seats requested at \$$seat_price per seat per quarter, totalling \$" . ($seats * $seat_price) . ". \n";
				} elseif ($_SESSION['annual_seats']) {
				$seats = $_SESSION['annual_seats'];
				$seat_price = number_format( ((substr($CountryInfo->Price, 0, -5) * 12) - ((substr($CountryInfo->Price, 0, -5) * 12) * 0.10)), 2);
				if($page == 2) $_SESSION['extPaymentDescription'] .= "$seats annual seats requested at \$$seat_price per seat per year, totalling \$" . ($seats * $seat_price) . ". \n";
				} elseif ($_SESSION['onetime_seats']){
				$seats = $_SESSION['onetime_seats'];
				$seat_price = number_format(substr($CountryInfo->Price, 0, -5), 2);
				if($page == 2) $_SESSION['extPaymentDescription'] .= "$seats one-time seats requested for " . $_SESSION['onetime_months'] . " months each at \$$seat_price per seat per month, totalling \$" . ($seats * $seat_price * $_SESSION['onetime_months']) . ". \n";
				}
				
				if ($_SESSION['annual_seats']){
				$seat_cost = ($_SESSION['annual_seats'] * $seat_price);
				} elseif ($_SESSION['onetime_seats']) {
				$seat_cost = ($_SESSION['onetime_seats'] * $seat_price * $_SESSION['onetime_months']);
				} else {
				$seat_cost = ($_SESSION['seats'] * $seat_price);
				}
				$seat_cost = number_format($seat_cost, 2);
				$selected_plan .= '<table width="600" cellpadding="0" cellspacing="0" border="0" class="borderless">';
				$selected_plan .= '	<tr>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				
				if ($_SESSION['onetime_seats']) {
				$selected_plan .= '		<td width="125">Monthly Seats:</td>';
				$selected_plan .= '		<td width="210" align="left">'.$seats.' Seats x '.$_SESSION['onetime_months'].' Months x $'.$seat_price.'</td>';
				} else {
					if($_SESSION['annual_seats'])
					{
						$selected_plan .= '		<td width="125">Annual Seats:</td>';
					}
					else 
					{
						$selected_plan .= '		<td width="125">Quarterly Seats:</td>';
					}
					$selected_plan .= '		<td width="210" align="left">'.$seats.' Seats x $'.$seat_price.'</td>';
				}
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td align="left">$'.$seat_cost.'</td>';
				$selected_plan .= '	</tr>';
				$selected_plan .= '</table>';
			}
		}
		//get tournaments
		foreach ( $GetCountryInfo as $CountryInfo )
		{
			if ($CountryInfo->Type == "TOURNAMENT"){
				$tournament_input .= '<input name="tournament_seats" type="Text" value="'.cafe_h($_SESSION['tournament_seats']).'" size="3" class="formTextInput"><font style="position: relative; bottom: 2px;"> seats x </font><input name="tournament_days" type="Text" value="'.cafe_h($_SESSION['tournament_days']).'" size="3" class="formTextInput"><font style="position: relative; bottom: 2px;"> days x $'.substr($CountryInfo->Price, 0, -2).'</font><br>';
			}

			if ($CountryInfo->Type == "TOURNAMENT" && $_REQUEST['tournament_seats'] != NULL){
				$_SESSION['tournament_seats'] = $_REQUEST['tournament_seats'];
				$_SESSION['tournament_days'] = $_REQUEST['tournament_days'];
				$tournament_input_hidden .= '<input name="tournament_seats" value="'.cafe_h($_REQUEST['tournament_seats']).'" type="hidden" size="3" class="formTextInput">';
				$tournament_input_hidden .= '<input name="tournament_days" value="'.cafe_h($_REQUEST['tournament_days']).'" type="hidden" size="3" class="formTextInput">';
			} if ($CountryInfo->Type == "TOURNAMENT" && $_SESSION['tournament_seats'] && $_SESSION['tournament_days']){
				$tourney_cost = ($_SESSION['tournament_seats'] * $_SESSION['tournament_days']) * 6;
				$selected_plan .= '<table width="600" cellpadding="0" cellspacing="0" border="0">';
				$selected_plan .= '	<tr>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td width="125">Tournament:</td>';
				$selected_plan .= '		<td width="210" align="left">'.$_SESSION['tournament_seats'].' Seats x '.$_SESSION['tournament_days'].' days x $6.00</td>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td align="left">$'.$tourney_cost.'</td>';
				$selected_plan .= '	</tr>';
				$selected_plan .= '</table>';
			}
		}
		//get rep info
		foreach ( $GetCountryInfo as $CountryInfo )
		{
			//Has rep info
			if ($CountryInfo->type == "Rep"){
				$rep_info .= '<script>needToConfirm = false;</script>';
				$rep_info .= '<blockquote>';
				$rep_info .= 'In order to sign up for the Valve Cyber Cafe Program, we recommend you contact the representative for your country for local pricing and support information.<br>';
				$rep_info .= '<br>Representative for '.$country_name.'<br>';
				if ($CountryInfo->phone){
						//trim out ( ) - and spaces
						$standard_phone = preg_replace('/ /', '.', $CountryInfo->phone);
						$standard_phone = preg_replace('/-/', '.', $standard_phone);
						$standard_phone = preg_replace('/\(/', '', $standard_phone);
						$standard_phone = preg_replace('/\)/', '.', $standard_phone);
						$standard_phone = preg_replace('/\.\./', '.', $standard_phone);
						$cafe_phone = '<span style="font-size: 10px; color: #999999;" title="phone number"><font face="wingdings">(</font> '.$standard_phone.'</span>';
				}
				if ($CountryInfo->URL){
					$rep_info .=	'<a href="'.$CountryInfo->URL.'" class="h7_NoMargin" target="_blank">'.trim($CountryInfo->cafeName).'</a> '.$cafe_phone.'</li><br>';
				} else {
					$rep_info .=	'<font class="h7_NoMargin">'.trim($CountryInfo->cafeName).' '.$cafe_phone.'</font></li><br>';
				}
				if ($CountryInfo->email){
					$rep_info .= '<a href="mailto:'.$CountryInfo->email.'">'.$CountryInfo->email.'</a><br>';
				}
				if ($CountryInfo->address1){
					$rep_info .= $CountryInfo->address1.'<br>';
				}
				if ($CountryInfo->address2){
					$rep_info .= $CountryInfo->address2.'<br>';
				}
				if ($CountryInfo->city){
					$rep_info .=	$CountryInfo->city;
				}
				if ($CountryInfo->city && $CountryInfo->state){
					$rep_info .=	', ';
				}
				if ($CountryInfo->state){
					$rep_info .=	$CountryInfo->state;
				}
				if ($CountryInfo->state || $CountryInfo->city){
					$rep_info .=	'<br>';
				}
				if ($CountryInfo->postalCode){
					$rep_info .=	$CountryInfo->postalCode;
				}
				if ($CountryInfo->postalCode && $CountryInfo->country){
					$rep_info .=	' ';
				}
				if ($CountryInfo->country){
					$rep_info .=	$CountryInfo->country;
				}
				if ($CountryInfo->postalCode || $CountryInfo->country){
					$rep_info .=	'<br>';
				}	
				$rep_info .=	'<br><table height="19" border="0" align="left" cellpadding="0" cellspacing="0" class="tableButton">';
				$rep_info .=	'<tr>';
				$rep_info .=	'	<td width="10" height="19"><img src="img/btn_endLeft.gif" width="10" height="19"></td>';
				$rep_info .=	'	<td height="19"><a href="javascript:history.go(-1);" class="tableButtonText"> Back </a></td>';
				$rep_info .=	'	<td width="10" height="19"><img src="img/btn_endRight.gif" width="10" height="19"></td>';
				$rep_info .=	'</tr>';
				$rep_info .=	'</table><br>';
				
				if($country != 'PT')
				{
					$rep_info .= '<br><br>Alternatively, you may sign-up directly with Valve for the Cyber Cafe program. However, all prices and payments are in U.S. Dollars using a major credit card. (Visa, MC, American Express, JCB, or Discover).<br><br>';
				
					$rep_info .=	'<table height="19" border="0" align="left" cellpadding="0" cellspacing="0" class="tableButton">';
					$rep_info .=	'<tr>';
					$rep_info .=	'	<td width="10" height="19"><img src="img/btn_endLeft.gif" width="10" height="19"></td>';
					$rep_info .=	'	<td height="19"><a href="index.php?area=cafe/signup&country=' . $country . '&page=1&bypassrep=1" class="tableButtonText"> Continue to Sign-up </a></td>';
					$rep_info .=	'	<td width="10" height="19"><img src="img/btn_endRight.gif" width="10" height="19"></td>';
					$rep_info .=	'</tr>';
					$rep_info .=	'</table><br>';
				}
				$rep_info .= '</blockquote>';
			} else {
				$rep_info = "NO REP";
			}
		}
		
		$prepaid_input .= '</table></div>';
		$seats_input .= '</table></div>';
		$seats_input .= '<div name="onetime_text" id="onetime_text" class="textTight" style="display: none;"><!--You will be sent a reminder when your subscriptions are about to expire. If you do not renew before the expiration date, your subscriptions will be deactivated on the expiration date.--></div>';

		$seat_cost = preg_replace('/,/', '', $seat_cost);
		
		$total_cost = $seat_cost + $tourney_cost + $total_time_cost;
		$selected_plan .= '<br><table width="600" cellpadding="0" cellspacing="0" border="0" class="borderless">';
		
		//discount handler
		$actualdiscount = 0;
		if (isset($_POST['discount_code']) || $_SESSION['discount_code'] != NULL)
		{
			$dcode = (isset($_POST['discount_code'])) ? $_POST['discount_code'] : $_SESSION['discount_code'];
			$thisDiscount = $c3->GetDiscount($dcode);
			if($thisDiscount && $thisDiscount->nDiscount)
			{
				$actualdiscount = $thisDiscount->nDiscount;
				$_SESSION['actualdiscount'] = $actualdiscount;
				$_SESSION['discount_code'] = $dcode;
			}
			if($actualdiscount)
			{
				if($page == 2) $_SESSION['extPaymentDescription'] .= "The discount code '$dcode' was used for a $actualdiscount% discount. \n";
				$discountamount = ($seat_cost * ($actualdiscount / 100)) + ($total_time_cost * ($actualdiscount / 100));
				$friendly_discount = "-$".number_format($discountamount, 2);
				if($page == 2) $_SESSION['extPaymentDescription'] .= "A discount of \$$discountamount will be applied to the total of \$$total_cost, resulting in a new total of \$";
				$total_cost = ($total_cost - $discountamount);
				if($page == 2) $_SESSION['extPaymentDescription'] .= "$total_cost. \n";
				$selected_plan .= '	<tr>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td width="125">Discount:</td>';
				$selected_plan .= '		<td width="210" align="left">(Code: '.cafe_h($_SESSION['discount_code']).')</td>';
				$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
				$selected_plan .= '		<td align="left">'.$friendly_discount.'</td>';
				$selected_plan .= '	</tr>';
			}
		}
		
		$selected_plan .= '	<tr>';
		$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
		$selected_plan .= '		<td width="125"><b>Total Charge Today:</td>';
		$selected_plan .= '		<td width="210" align="left"></td>';
		$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
		$selected_plan .= '		<td align="left"><b>$'.number_format($total_cost, 2).'</b></td>';
		$selected_plan .= '	</tr>';
		$_SESSION['charge_today'] = $total_cost;
		if($page == 2 && $total_cost && $total_cost > 0)
		{
			$_SESSION['extPaymentDescription'] .= "The total cost of seats and/or time is \$$total_cost. \n";
		}

		if ($seat_cost != 0)
		{
			$selected_plan .= '	<tr>';
			$selected_plan .= '		<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>';
			$seat_cost = $seat_cost - ($seat_cost * ($actualdiscount / 100));
			$_SESSION['recurring_cost'] = $seat_cost;
			if($_SESSION['onetime_seats'] > 0)
			{
				$rgExp = explode('/', $_SESSION['next_charge']);
				if($rgExp[0] < 10 && strlen($rgExp[0]) == 1)
				{
					$rgExp[0] = '0'.$rgExp[0];
				}
				if($rgExp[1] < 10 && strlen($rgExp[1]) == 1)
				{
					$rgExp[1] = '0'.$rgExp[1];
				}
				$exp = date('F j, Y', strtotime($rgExp[2].$rgExp[0].$rgExp[1]));
				$selected_plan .= ' <td colspan="4"><b>Your seat subscription will expire on '.$exp.'</b></td>';
			}
			else
			{
				$selected_plan .= '		<td colspan="4"><b>Your next charge of <b>$'.number_format($seat_cost, 2).'</b> will be on <b>'.$_SESSION['next_charge'].'</b></td>';
			}
			$selected_plan .= '	</tr>';
		}
		$selected_plan .= '</table>';
	}

		if ($_SESSION['recurring'] == "QTER")
		{
			$the_future = date('m/d/Y', mktime(date('H'),date('i'),date('s'),(date('m')+3),date('d'),date('Y')));
		} 
		elseif ($_SESSION['recurring'] == "YEAR")
		{
			$the_future = date('m/d/Y', mktime(date('H'),date('i'),date('s'),date('m'),date('d'),(date('Y')+1)));
		} 
		else 
		{
			$this_year = date('Y');
			if ($_SESSION['onetime_months'] > 0)
			{
				$the_future = date('m/d/Y', mktime(date('H'),date('i'),date('s'),(date('m')+$_SESSION['onetime_months']),date('d'),date('Y')));
			} 
			else 
			{
				$the_future = date('m/d/Y', mktime(date('H'),date('i'),date('s'),(date('m')+1),date('d'),date('Y')));
			}
		}


	if ($page == 2)
	{
		if (!$_POST['seats'])
		{
			$recurring_seats = 0;
		} 
		else 
		{
			$recurring_seats = $_POST['seats'];
		}
		
		if (!$_POST['annual_seats'])
		{
			$recurring_annual_seats = 0;
		} 
		else 
		{
			$recurring_annual_seats = $_POST['annual_seats'];
		}
		
		if ($recurring_seats == 0 && $recurring_annual_seats == 0)
		{
			$_SESSION['recurring_cost'] = 0;
		}
		else 
		{
			$_SESSION['recurring_cost'] = $seat_cost;
		}
	}
		
		$_SESSION['next_charge'] = $the_future;
		
if ($_REQUEST['sCafeName']){
	$contact_input_hidden .= '<input type="hidden" name="sCafeName" value="'.cafe_h($_REQUEST['sCafeName']).'">';
	$_SESSION['sCafeName'] = $_REQUEST['sCafeName'];
}
if ($_REQUEST['sAddress1']){	
	$contact_input_hidden .= '<input type="hidden" name="sAddress1" value="'.cafe_h($_REQUEST['sAddress1']).'">';
	$_SESSION['sAddress1'] = $_REQUEST['sAddress1'];
}
if ($_REQUEST['sAddress2']){	
	$contact_input_hidden .= '<input type="hidden" name="sAddress2" value="'.cafe_h($_REQUEST['sAddress2']).'">';
	$_SESSION['sAddress2'] = $_REQUEST['sAddress2'];
}
if ($_REQUEST['sCity']){	
	$contact_input_hidden .= '<input type="hidden" name="sCity" value="'.cafe_h($_REQUEST['sCity']).'">';
	$_SESSION['sCity'] = $_REQUEST['sCity'];
}
if ($_REQUEST['sState']){
	$contact_input_hidden .= '<input type="hidden" name="sState" value="'.cafe_h($_REQUEST['sState']).'">';
	$_SESSION['sState'] = $_REQUEST['sState'];
}
if ($_REQUEST['country']){	
	$contact_input_hidden .= '<input type="hidden" name="country" value="'.cafe_h($_REQUEST['country']).'">';
	$_SESSION['country'] = $_REQUEST['country'];
}
if ($_REQUEST['sPostalCode']){	
	$contact_input_hidden .= '<input type="hidden" name="sPostalCode" value="'.cafe_h($_REQUEST['sPostalCode']).'">';
	$_SESSION['sPostalCode'] = $_REQUEST['sPostalCode'];
}
if ($_REQUEST['bDirectory']){	
	$contact_input_hidden .= '<input type="hidden" name="bDirectory" value="'.cafe_h($_REQUEST['bDirectory']).'">';
	$_SESSION['bDirectory'] = $_REQUEST['bDirectory'];
}
if ($_REQUEST['sURL']){	
	$contact_input_hidden .= '<input type="hidden" name="sURL" value="'.cafe_h($_REQUEST['sURL']).'">';
	$_SESSION['sURL'] = $_REQUEST['sURL'];
}
if ($_REQUEST['sEmail']){	
	$contact_input_hidden .= '<input type="hidden" name="sEmail" value="'.cafe_h($_REQUEST['sEmail']).'">';
	$_SESSION['sEmail'] = $_REQUEST['sEmail'];
}
if ($_REQUEST['sCafeOwner']){	
	$contact_input_hidden .= '<input type="hidden" name="sCafeOwner" value="'.cafe_h($_REQUEST['sCafeOwner']).'">';
	$_SESSION['sCafeOwner'] = $_REQUEST['sCafeOwner'];
}
if ($_REQUEST['sCafeName']){	
	$contact_input_hidden .= '<input type="hidden" name="sCafeName" value="'.cafe_h($_REQUEST['sCafeName']).'">';
	$_SESSION['sCafeName'] = $_REQUEST['sCafeName'];
}
if ($_REQUEST['sContactEmail']){	
	$contact_input_hidden .= '<input type="hidden" name="sContactEmail" value="'.cafe_h($_REQUEST['sContactEmail']).'">';
	$_SESSION['sContactEmail'] = $_REQUEST['sContactEmail'];
}
if ($_REQUEST['sContactEmail2']){	
	$contact_input_hidden .= '<input type="hidden" name="sContactEmail2" value="'.cafe_h($_REQUEST['sContactEmail2']).'">';
	$_SESSION['sContactEmail2'] = $_REQUEST['sContactEmail2'];
}
if ($_REQUEST['sContactPhone']){	
	$contact_input_hidden .= '<input type="hidden" name="sContactPhone" value="'.cafe_h($_REQUEST['sContactPhone']).'">';
	$_SESSION['sContactPhone'] = $_REQUEST['sContactPhone'];
}
if ($_REQUEST['sContactAltPhone']){	
	$contact_input_hidden .= '<input type="hidden" name="sContactAltPhone" value="'.cafe_h($_REQUEST['sContactAltPhone']).'">';
	$_SESSION['sContactAltPhone'] = $_REQUEST['sContactAltPhone'];
}
if ($_REQUEST['sContactFax']){	
	$contact_input_hidden .= '<input type="hidden" name="sContactFax" value="'.cafe_h($_REQUEST['sContactFax']).'">';
	$_SESSION['sContactFax'] = $_REQUEST['sContactFax'];
}
if ($_REQUEST['sTechContactName']){	
	$contact_input_hidden .= '<input type="hidden" name="sTechContactName" value="'.cafe_h($_REQUEST['sTechContactName']).'">';
	$_SESSION['sTechContactName'] = $_REQUEST['sTechContactName'];
}
if ($_REQUEST['sTechContactEmail']){	
	$contact_input_hidden .= '<input type="hidden" name="sTechContactEmail" value="'.cafe_h($_REQUEST['sTechContactEmail']).'">';
	$_SESSION['sTechContactEmail'] = $_REQUEST['sTechContactEmail'];
}
if ($_REQUEST['sTechContactEmail2']){	
	$contact_input_hidden .= '<input type="hidden" name="sTechContactEmail2" value="'.cafe_h($_REQUEST['sTechContactEmail2']).'">';
	$_SESSION['sTechContactEmail2'] = $_REQUEST['sTechContactEmail2'];
}
if ($_REQUEST['sTechContactPhone']){	
	$contact_input_hidden .= '<input type="hidden" name="sTechContactPhone" value="'.cafe_h($_REQUEST['sTechContactPhone']).'">';
	$_SESSION['sTechContactPhone'] = $_REQUEST['sTechContactPhone'];
}
if ($_REQUEST['sTechContactAltPhone']){	
	$contact_input_hidden .= '<input type="hidden" name="sTechContactAltPhone" value="'.cafe_h($_REQUEST['sTechContactAltPhone']).'">';
	$_SESSION['sTechContactAltPhone'] = $_REQUEST['sTechContactAltPhone'];
}
if ($_REQUEST['sTechContactFax']){	
	$contact_input_hidden .= '<input type="hidden" name="sTechContactFax" value="'.cafe_h($_REQUEST['sTechContactFax']).'">';
	$_SESSION['sTechContactFax'] = $_REQUEST['sTechContactFax'];
}

if ($_REQUEST['sPassword']){	
	$billing_input_hidden .= '<input type="hidden" name="sPassword" value="'.htmlspecialchars((string)$_REQUEST['sPassword']).'">';
	$_SESSION['sPassword'] = $_REQUEST['sPassword'];
}

if ($_REQUEST['CardHolder']){	
	$billing_input_hidden .= '<input type="hidden" name="CardHolder" value="'.cafe_h($_REQUEST['CardHolder']).'">';
	$_SESSION['CardHolder'] = $_REQUEST['CardHolder'];
}
if ($_REQUEST['CardNumber']){	
	$billing_input_hidden .= '<input type="hidden" name="CardNumber" value="'.cafe_h($_REQUEST['CardNumber']).'">';
	$_SESSION['CardNumber'] = $_REQUEST['CardNumber'];
}
if ($_REQUEST['CCV']){	
	$billing_input_hidden .= '<input type="hidden" name="CCV" value="'.cafe_h($_REQUEST['CCV']).'">';
	$_SESSION['CCV'] = $_REQUEST['CCV'];
}
if ($_REQUEST['CardType']){	
	$billing_input_hidden .= '<input type="hidden" name="CardType" value="'.cafe_h($_REQUEST['CardType']).'">';
	$_SESSION['CardType'] = $_REQUEST['CardType'];
}
if ($_REQUEST['cc_year']){	
	$billing_input_hidden .= '<input type="hidden" name="cc_year" value="'.cafe_h($_REQUEST['cc_year']).'">';
	$_SESSION['cc_year'] = $_REQUEST['cc_year'];
}
if ($_REQUEST['cc_month']){	
	$billing_input_hidden .= '<input type="hidden" name="cc_month" value="'.cafe_h($_REQUEST['cc_month']).'">';
	$_SESSION['cc_month'] = $_REQUEST['cc_month'];
}
if ($_REQUEST['BillingAddress1']){	
	$billing_input_hidden .= '<input type="hidden" name="BillingAddress1" value="'.cafe_h($_REQUEST['BillingAddress1']).'">';
	$_SESSION['BillingAddress1'] = $_REQUEST['BillingAddress1'];
}
if ($_REQUEST['BillingAddress2']){	
	$billing_input_hidden .= '<input type="hidden" name="BillingAddress2" value="'.cafe_h($_REQUEST['BillingAddress2']).'">';
	$_SESSION['BillingAddress2'] = $_REQUEST['BillingAddress2'];
}
if ($_REQUEST['BillingCity']){	
	$billing_input_hidden .= '<input type="hidden" name="BillingCity" value="'.cafe_h($_REQUEST['BillingCity']).'">';
	$_SESSION['BillingCity'] = $_REQUEST['BillingCity'];
}
if ($_REQUEST['BillingStateProv']){	
	$billing_input_hidden .= '<input type="hidden" name="BillingStateProv" value="'.cafe_h($_REQUEST['BillingStateProv']).'">';
	$_SESSION['BillingStateProv'] = $_REQUEST['BillingStateProv'];
}
if ($_REQUEST['BillingCountry']){	
	$billing_input_hidden .= '<input type="hidden" name="BillingCountry" value="'.cafe_h($_REQUEST['BillingCountry']).'">';
	$_SESSION['BillingCountry'] = $_REQUEST['BillingCountry'];
}
if ($_REQUEST['BillingZip']){	
	$billing_input_hidden .= '<input type="hidden" name="BillingZip" value="'.cafe_h($_REQUEST['BillingZip']).'">';
	$_SESSION['BillingZip'] = $_REQUEST['BillingZip'];
}
if ($_POST['discount_code']){
	$_SESSION['discount_code'] = $_POST['discount_code'];
}

//upload handler
/**
 * The logo as a new small picture in tmp/. The file that was sent, its name and
 * its bytes never get into the web folder: it is decoded where PHP put it, and
 * only the scaled copy is written. Returns the path, '' when no file was sent, or
 * throws a DomainException with a message for the visitor.
 */
function cafe_save_logo($file)
{
	$error = is_array($file) && is_int($file['error'] ?? NULL) ? $file['error'] : (is_array($file) ? UPLOAD_ERR_EXTENSION : UPLOAD_ERR_NO_FILE);
	if ($error === UPLOAD_ERR_NO_FILE)
	{
		return '';
	}
	if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($error === UPLOAD_ERR_OK && filesize($file['tmp_name']) > 2 * 1024 * 1024))
	{
		throw new DomainException('Your logo is too large. The limit is 2 MB.');
	}
	if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']))
	{
		throw new DomainException('Your logo could not be uploaded.');
	}
	$endings = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png');
	$info = @getimagesize($file['tmp_name']);
	if (!$info || !isset($endings[$info[2]]))
	{
		throw new DomainException('Your logo must be a JPEG or PNG picture.');
	}
	list($width, $height, $type) = $info;
	// Before decoding: a small file can claim to be huge and use up the memory.
	if ($width < 1 || $height < 1 || $width > 4000 || $height > 4000)
	{
		throw new DomainException('Your logo must not be larger than 4000 x 4000 pixels.');
	}
	$picture = $type === IMAGETYPE_JPEG ? @imagecreatefromjpeg($file['tmp_name']) : @imagecreatefrompng($file['tmp_name']);
	if (!$picture)
	{
		throw new DomainException('Your logo must be a JPEG or PNG picture.');
	}
	$scale = 100 / max($width, $height);
	$new_width = max(1, (int)round($width * $scale));
	$new_height = max(1, (int)round($height * $scale));
	$small = imagecreatetruecolor($new_width, $new_height);
	imagealphablending($small, FALSE);
	imagesavealpha($small, TRUE);
	imagecopyresampled($small, $picture, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
	// Logos of sign-ups that nobody finished. Only names of the pattern below.
	foreach (glob(__DIR__ . '/tmp/*') ?: array() as $old)
	{
		if (preg_match('~^[0-9a-f]{32}\.(?:jpg|png)$~D', basename($old)) && filemtime($old) < time() - 86400)
		{
			@unlink($old);
		}
	}
	$target = 'tmp/' . bin2hex(random_bytes(16)) . '.' . $endings[$type];
	$written = $type === IMAGETYPE_JPEG ? @imagejpeg($small, __DIR__ . '/' . $target, 90) : @imagepng($small, __DIR__ . '/' . $target);
	if (!$written)
	{
		throw new DomainException('Your logo could not be saved.');
	}
	return $target;
}
$logo_error = '';
try
{
	$target = cafe_save_logo($_FILES['uploaded'] ?? NULL);
	if ($target !== '')
	{
		// One picture per visitor: the one before goes.
		if (preg_match('~"(tmp/[0-9a-f]{32}\.(?:jpg|png))"~', (string)($_SESSION['cafe_logo'] ?? ''), $before))
		{
			@unlink(__DIR__ . '/' . $before[1]);
		}
		$_SESSION['cafe_logo'] = '<img src="' . $target . '">';
	}
}
catch (DomainException $e)
{
	$logo_error = $e->getMessage() . ' You can go on without it.';
}

$GetCountries = $c3->GetCountries( $sRepID );
$GetCountries = $GetCountries->diffgram->NewDataSet;
$signup_locations .= '<select name="signup_country" class="formTextInput" onchange="window.location.href=this.value;">';
$signup_locations .= '<option>--Select Country--</option>';
$signup_locations .= '<option value="index.php?area=cafe/signup&country=US&page=1">United States</option>';
$locations .= '<select name="country" class="formTextInput">';
$locations .= '<option>--Select Country--</option>';
$locations .= '<option value="US">United States</option>';
$billing_country .= '<select name="BillingCountry" class="formTextInput" onBlur="validatePresent(this, \'billing_country_error\', true);">';
$billing_country .= '<option value="">--Select Country--</option>';
if ($GetCountries != NULL){
foreach ( $GetCountries as $GetCountry )
	{
		$signup_locations .= " <option ";
		$locations .= " <option ";
		if ($GetCountry->code == $GetLocationDetail->sCountry){
			$locations .= " selected ";
		} elseif ($country == $GetCountry->code){
			$locations .= " selected ";
		}
		
		$signup_locations .= 'value="index.php?area=cafe/signup&country='.$GetCountry->code.'&page=1">'.$GetCountry->description.'</option>';	
		$locations .= 'value="'.$GetCountry->code.'">'.$GetCountry->description.'</option>';
		
		$billing_country .= '<option ';
		if ($country == $GetCountry->code){
			$billing_country .= " selected ";
		}
		$billing_country .= ' value="'.$GetCountry->code.'">'.$GetCountry->description.'</option>';		
	}
}
	$signup_locations .= "</select>";
	$locations .= "</select>";
	$billing_country .= "</select>";
	
//start content
if ($rep_info == "NO REP" || $bypassrep == 1){
?>
			<?php if ($page != "save"){ ?>
			<table cellpadding="0" cellspacing="0" border="0" width="675" height="30">
				<tr>
					<td height="8" bgcolor="<?php echo ($page == 1) ? '#eda312' : '#4c5844'; ?>" width="120"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" bgcolor="<?php echo ($page == 2) ? '#eda312' : '#4c5844'; ?>" width="120"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" bgcolor="<?php echo ($page == 3) ? '#eda312' : '#4c5844'; ?>" width="120"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" bgcolor="<?php echo ($page == 4) ? '#eda312' : '#4c5844'; ?>" width="120"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td height="8" bgcolor="<?php echo ($page == 5) ? '#eda312' : '#4c5844'; ?>" width="120"><img src="img/_spacer.gif" height="1" width="5"></td>
				</tr>
				<tr>
					<td height="22" valign="top" align="center" <?php if ($page == 1) { echo 'class="signupActive"';} else { echo 'class="signupInactive"';} ?>><A href="index.php?area=cafe/signup&country=<?=$country;?>&page=1" onclick="needToConfirm = true;" class="signupActive" style="text-decoration: none;">Billing Plan</a></td>
					<td valign="top"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td valign="top" align="center" <?php if ($page == 2) { echo 'class="signupActive"';} else { echo 'class="signupInactive"';} ?>>
						<?php
						if ($_SESSION['highest_page'] >= 2){
						?>
						<A href="index.php?area=cafe/signup&country=<?=$country;?>&page=2<?= ($bypassrep == 1) ? '&bypassrep=1' : ''; ?>" onclick="needToConfirm = true;" class="signupActive" style="text-decoration: none;">Terms of Use</a>
						<?php
						} else {
						?>
						<font class="signupInactive">Terms of Use</font>
						<?php
						}
						?>
					</td>
					<td valign="top"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td valign="top" align="center" <?php if ($page == 3) { echo 'class="signupActive"';} else { echo 'class="signupInactive"';} ?>>
						<?php
						if ($_SESSION['highest_page'] >= 3){
						?>
						<A href="index.php?area=cafe/signup&country=<?=$country;?>&page=3<?= ($bypassrep == 1) ? '&bypassrep=1' : ''; ?>" onclick="needToConfirm = true;" class="signupActive" style="text-decoration: none;">Contact Info</a>
						<?php
						} else {
						?>
						<font class="signupInactive">Contact Info</font>
						<?php
						}
						?>
					</td>
					<td valign="top"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td valign="top" align="center" <?php if ($page == 4) { echo 'class="signupActive"';} else { echo 'class="signupInactive"';} ?>>
						<?php
						if ($_SESSION['highest_page'] >= 4){
						?>
						<A href="index.php?area=cafe/signup&country=<?=$country;?>&page=4<?= ($bypassrep == 1) ? '&bypassrep=1' : ''; ?>" onclick="needToConfirm = true;" class="signupActive" style="text-decoration: none;">Payment Info</a>
						<?php
						} else {
						?>
						<font class="signupInactive">Payment Info</font>
						<?php
						}
						?>
					</td>
					<td valign="top"><img src="img/_spacer.gif" height="1" width="5"></td>
					<td valign="top" align="center" <?php if ($page == 5) { echo 'class="signupActive"';} else { echo 'class="signupInactive"';} ?>>
						<?php
						if ($_SESSION['highest_page'] >= 5){
						?>
						<A href="index.php?area=cafe/signup&country=<?=$country;?>&page=5<?= ($bypassrep == 1) ? '&bypassrep=1' : ''; ?>" onclick="needToConfirm = true;" class="signupActive" style="text-decoration: none;">Purchase Review</a>
						<?php
						} else {
						?>
						<font class="signupInactive">Purchase Review</font>
						<?php
						}
						?>
					</td>
				</tr>
		  </table>
				<?php
			}
					if ($page == 1){
						if ($_SESSION['highest_page'] <= $page){
							$_SESSION['highest_page'] = $page;
						}
						
				?>
					<script>
						function strrev(str) {
					   if (!str) return '';
					   var revstr='';
					   for (i = str.length-1; i>=0; i--)
					       revstr+=str.charAt(i)
					   return revstr;
						}
						
						function updateTotal(){
							<?=$seats_js;?>
							<?=$prepaid_js;?>
							<?php
								echo "SubTotal = (";
								$count = count($subtotal_array);
							   foreach($subtotal_array AS $key => $value){
										echo "$value";
									if ($count >= 2){
									echo " + ";
									}
									$count--;
							   }
							   echo ");";
							?>
							SubTotal = SubTotal.toFixed(2);
							
							//subTotals = total_time_100.value + total_time_500.value + total_time_1000.value + total_time_3000.value + total_seats.value;
							document.forms.NewCafe.subtotal.value = "$" + SubTotal;
							document.getElementById('subtotal_text').innerHTML = "$" + SubTotal;
							//document.getElementById ('subtotal').value = "$" + SubTotal;
							if (document.forms.NewCafe.idiscount.value > 0 ){
							//if (document.getElementById ('idiscount').value > 0 ){								
								var discount = Number(document.forms.NewCafe.idiscount.value);
								//var discount = Number(document.getElementById ('idiscount').value);
								
								var onetime_seats = Number(document.forms.NewCafe.onetime_seats.value);
								var seats = Number(document.forms.NewCafe.seats.value);
								var annual_seats = Number(document.forms.NewCafe.annual_seats.value);
								
								if (seats > 0){
									var seat_cost = Number(document.forms.NewCafe.seat_cost.value);
									var total_seats = seat_cost * seats;
								} else if (annual_seats > 0){
									var seat_cost = Number(document.forms.NewCafe.annual_seat_cost.value);
									var total_seats = seat_cost * annual_seats;
								} else if (onetime_seats > 0){
									var seat_cost = Number(document.forms.NewCafe.onetime_seat_cost.value);
									var months = Number(document.forms.NewCafe.onetime_months.value);
									var total_seats = seat_cost * onetime_seats * months;
								} else {
									var seat_cost = 0;
									var total_seats = seat_cost * 0;
								}
								
								var discountamount = (total_seats * discount);
								//var friendly_discount = "-$" + discountamount.toFixed(2) + " (" + (discount * 100) + "% off)";
								var friendly_discount = "-$" + discountamount.toFixed(2);
								var new_total = (SubTotal - discountamount).toFixed(2);
								document.forms.NewCafe.discount.value = friendly_discount;
								document.getElementById('discount_text').innerHTML = friendly_discount;
								//document.forms.NewCafe.total_text.innerHTML = "$" + new_total;
								//document.getElementById ('discount').value = friendly_discount;
								document.getElementById('total_text').innerHTML = "$" + new_total;
							} else {
								//document.forms.NewCafe.total_text.innerHTML = "$" + SubTotal;
								document.getElementById('total_text').innerHTML = "$" + SubTotal;
							}
						}
						window.onload = updateTotal;
						function checkSeatnum(){
								var somNum = 3;
								
								if (document.forms.NewCafe.onetime_seats.value <= 3 && document.forms.NewCafe.onetime_seats.value != 0 && document.forms.NewCafe.onetime_seats.disabled == false){
								//if (document.getElementById ('seats').value <= 3 && document.getElementById ('seats').value != 0 && document.getElementById ('seats').disabled == false){
								alert('There is a 4 seat minimum');
								needToConfirm = true;
								return false;
								}
								
								if (document.forms.NewCafe.seats.value <= 3 && document.forms.NewCafe.seats.value != 0 && document.forms.NewCafe.seats.disabled == false){
								//if (document.getElementById ('seats').value <= 3 && document.getElementById ('seats').value != 0 && document.getElementById ('seats').disabled == false){
								alert('There is a 4 seat minimum');
								needToConfirm = true;
								return false;
								}
								
								if (document.forms.NewCafe.annual_seats.value <= 3 && document.forms.NewCafe.annual_seats.value != 0 && document.forms.NewCafe.annual_seats.disabled == false){
								//if (document.getElementById ('annual_seats').value <= 3 && document.getElementById ('annual_seats').value != 0 && document.getElementById ('annual_seats').disabled == false){
								alert('There is a 4 seat minimum');
								needToConfirm = true;
								return false;
								}
								return true;
								
							}
							function testing(){
								
								var discount = document.forms.NewCafe.discount.value;
								var subtotal = document.forms.NewCafe.subtotal.value;
								//var discount = document.getElementById ('discount').value;
								//var subtotal = document.getElementById ('subtotal').value;
								
								//trim off the %
								discount = strrev(discount);
								discount = discount.substr(1, discount.length);
								discount = strrev(discount);
								
								//trim off the $
								subtotal = subtotal.substr(1, subtotal.length);
								//now trim off the .00
								subtotal = strrev(subtotal);
								subtotal = subtotal.substr(3, subtotal.length);
								subtotal = strrev(subtotal);
								//convert to numbers for math functions
								discount = Number(discount);
								subtotal = Number(subtotal);

								var discountamount = (subtotal * (discount / 100));
								//200 x .25
								//var friendly_discount = "-$" + discountamount + " (" + discount + "% off)";
								var friendly_discount = "-$" + discountamount.toFixed(2);
								var new_total = (subtotal - discountamount);
								
								
								document.forms.NewCafe.discount.value = friendly_discount;
								document.getElementById('discount_text').innerHTML = friendly_discount;
								document.forms.NewCafe.idiscount.value = (discount / 100);
								//document.forms.NewCafe.total_text.innerHTML = "$" + new_total;
								//document.getElementById ('discount').value = friendly_discount;
								//document.getElementById ('idiscount').value = (discount / 100);
								document.getElementById('total_text').innerHTML = "$" + new_total.toFixed(2);
								//alert(friendly_discount);
							}
							function get_total(){
							var total_spent = document.getElementById('total_text').innerHTML;
							var maxallowed = 5000;
							//trim the $
							total_spent = total_spent.substr(1, total_spent.length);
							//now trim off the .00
							total_spent = strrev(total_spent);
							total_spent = total_spent.substr(3, total_spent.length);
							total_spent = strrev(total_spent);
							total_spent = Number(total_spent);
							
							if (total_spent > maxallowed){
							alert('Currently we do not allow purchases over $'+maxallowed.toFixed(2));
							needToConfirm = true;
							return false;
							}
							if (total_spent <= 0){
							alert('Please specify how many seats or hours you wish to purchase.');
							needToConfirm = true;
							return false;
							}
							needToConfirm = false;
							isSubmitting=true;
							return true;
							
							}
					</script>
					<form action="index.php?area=cafe/signup&country=<?=$country;?>&page=2" method="post" onsubmit="return get_total();checkSeatnum();subIt(this);" name="NewCafe" class="form">
					<?php if($bypassrep) { ?><input type="hidden" name="bypassrep" value="1" /><?php } ?>
					<input type="hidden" name="_event" value="newaccount">
							<br />
							<br />
							<?php
									if ($_SESSION['onetime_seats'] > 0 || $_SESSION['seats'] > 0 || $_SESSION['annual_seats'] > 0){
									$seat_check = " checked ";
									$show_div = "show_seats_div();";
									}
									
									//print_r($time_array);
									foreach ($time_array as $time_slot){
										if ($_SESSION['time_'.$time_slot] > 0){
										$prepaid_check = " checked ";
										$show_div = "show_prepaid_div();";
										}
									}
									if($seats_found && !$time_found)
									{
										$seat_check = " checked ";
									}
									elseif(!$seats_found && $time_found)
									{
										$prepaid_check = " checked ";
									}
							?>
							<h1>SELECT YOUR BILLING PLAN</h1>
							<p>Select your preferred billing plan based on usage within your cafe.
								We offer two types of billing plans, please select one of them:</p>
								<ul class="textTight">
								<ul class="textTight">
									<ul class="textTight">
									<?php if($seats_found) { ?>
									<input type="radio" <?=$seat_check;?> name="billing_plan" value="seats" onclick="show_seats_div();" style="position: relative; bottom: -3px;"> <b>Seat Subscriptions</b><br>
										&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Unlimited gameplay for a set number of PCs.<br> <?php } ?>
									<?php if($time_found) { ?><input type="radio" <?=$prepaid_check;?> name="billing_plan" value="prepaid" onclick="show_prepaid_div();" style="position: relative; bottom: -3px;"> <b>Pre-Paid Time</b><br>
										&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Unlimited PCs for a set number of hours.<?php } ?>
								</ul>
								</ul>
								</ul>
								<!--<p>Currently, you may only use one type of billing plan for a cafe. In the future, you will be able to combine billing types.</p>-->

							<br><hr>
							<div name="prepaid_div" id="prepaid_div" style="display: none;">
							<?php if ($show_prepaid == 1) { ?>
							<H1>PRE-PAID TIME</h1>
							<p>Your credit card will be charged now for the number of hours you select below. Pre-paid time does not expire. Time is deducted from your account balance from the
							minute your customer logs into a game until the minute they log off.</p>
							<p><?=$prepaid_input;?></p>
							<br><hr>
							<?php } else { ?>
							<p><b>No pre-paid pricing information is available for your selected country.</b></p>
							<?php } ?>
							</div>
							<div name="seats_div" id="seats_div" style="display: none;">
							<?php if ($show_seats == 1) { ?>
							<h1>SEAT SUBSCRIPTIONS</h1>
							<p>Your credit card will be charged for the number of seat subscriptions you select. You will then have unlimited gameplay on that number of PCs in your caf&eacute; at any given time (4 seat minimum required).</p>
							<p>Quarterly and Annual Seat subscriptions are based on a recurring payment plan and will be automatically charged to your card at the beginning of each subscription period you select below:</p>
							<p><?=$seats_input;?></p>
							<br><hr>
							<script>
								function showannualSeats(){
									document.forms.NewCafe.seats.disabled = true;
									document.forms.NewCafe.onetime_seats.disabled = true;
									document.getElementById('seats_annual').style.display='block';	
									document.getElementById('seats_quarterly').style.display='none';
									document.getElementById('seats_onetime').style.display='none';
									document.forms.NewCafe.annual_seats.disabled = false;
								}
								function showSeats(){
									document.forms.NewCafe.annual_seats.disabled = true;
									document.forms.NewCafe.onetime_seats.disabled = true;
									document.getElementById('seats_annual').style.display='none';	
									document.getElementById('seats_onetime').style.display='none';
									document.getElementById('seats_quarterly').style.display='block';
									document.forms.NewCafe.seats.disabled = false;
								}
								function showOnetimeSeats(){
									document.forms.NewCafe.seats.disabled = true;
									document.forms.NewCafe.annual_seats.disabled = true;
									document.getElementById('seats_onetime').style.display='block';	
									document.getElementById('seats_quarterly').style.display='none';
									document.getElementById('seats_annual').style.display='none';
									document.forms.NewCafe.onetime_seats.disabled = false;
								}
								
								<?=$run_it;?>									
							</script>
							<?php } else { ?>
							<p><b>No seat subscription pricing information is available for your selected country.</b></p>
							<?php } ?>
							</div>
							<!--//<h1>TOURNAMENT LICENSES</h1>
							<p>You will be billed now for the number of seats you need for the number of days. Tournament Licenses give you unlimited gameplay on the number of seats you have for the time period specified.</p>
							<p>NOTE: If your face is already part of the Valve Cyber Caf&eacute; Program, please purchase tournnnament licenses from within your caf&eacute; management site. (<a href="http://cafe.steampowered.com" target="_blank">http://cafe.steampowered.com</a>)</p>
							<br><br>
							<?=$tournament_input;?>
							//-->
							<table width="675" cellpadding="0" cellspacing="0" border="0" class="borderless">
								<tr>
									<td>
										<iframe src="discount.php?method=iframe" width="300" height="80" align="center" frameborder="0">
										<p><A HREF="javascript:popUp('discount.php')" onclick="needToConfirm = false;" class="signupInactive">Use Discount Code</a></p>
										</iframe>
										<?php
										//include_once("discount_codes.php");
										//echo "Current Discounts: (Showing for diagnostics only)<br>";
										//foreach($discounts AS $dcode => $discount){
										//	echo "Code: $dcode :: Discount: $discount%<br>";
										//}
										?>
									</td>
									<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
									<td width="325" align="right">
										<table width="325" cellpadding="0" cellspacing="0" border="0" class="borderless">
											<tr>
												<td align="center">Subtotal</td>
												<td align="right"><input disabled type="hidden" name="subtotal" id="subtotal" size="15" class="formTextInput"/><div class="textTight_NoMargin" align="right" style="position: relative; bottom: 9px;" name="subtotal_text" id="subtotal_text">$0.00</div></td>
												<td width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
											</tr>
											<tr>
												<td align="center" valign="top">Discount</td>
												<td valign="top" width="100" align="center"><div class="textTight_NoMargin" align="right" style="position: relative; bottom: 9px;" name="discount_text" id="discount_text">$0.00</div><input type="hidden" name="discount_code" id="discount_code" value="<?=cafe_h($_SESSION['discount_code']);?>" size="4" class="formTextInput"><input disabled type="hidden" name="discount" id="discount" size="15" class="formTextInput"><input type="hidden" name="idiscount" id="idiscount" size="2" value="<?=cafe_h($_SESSION['idiscount']);?>" class="formTextInput"></td>
												<td><img src="img/_spacer.gif" height="1" width="5"></td>
											</tr>
											<tr>
												<td align="center"><br><b>Total</b></td>
												<td align="right"><Br><div id="total_text" name="total_text">$0.00</div></td>
												<td><img src="img/_spacer.gif" height="1" width="5"></td>
											</tr>
										</table>
									</td>
								</tr>
							</table>
									
							<script>
									function show_seats_div(){
										//clear out all prepaid values
										<?php
										foreach ($time_array as $time_slot){
											echo 'if (document.forms.NewCafe.time_'.$time_slot.'){';
											echo 'document.forms.NewCafe.time_'.$time_slot.'.value = 0;';
											echo 'total_time'.$time_slot.'(0,0);';
											echo '}';
										}
										?>
										//update total
										updateTotal();
										//now hide it
										document.getElementById('prepaid_div').style.display='none';
										//okay, all is well show seats
										document.getElementById('seats_div').style.display='block';
									}
									function show_prepaid_div(){
										//clear seat values and update subtotals
										if (document.forms.NewCafe.onetime_seats){
											document.forms.NewCafe.onetime_seats.value = 0;
											totalonetimeseats(0,0);
										}
										if (document.forms.NewCafe.seats){
											document.forms.NewCafe.seats.value = 0;
											totalseats(0,0);
										}
										if (document.forms.NewCafe.annual_seats){
											document.forms.NewCafe.annual_seats.value = 0;
											totalannualseats(0,0);
										}
										//update total
										updateTotal();
											document.getElementById('seats_div').style.display='none';
											document.getElementById('prepaid_div').style.display='block';
									}
									<?=$show_div;?>
									<?php
										if($seats_found && !$time_found)
										{
											echo "show_seats_div();\n";
										}
										elseif(!$seats_found && $time_found)
										{
											echo "show_prepaid_div();\n";
										}
									?>
									</script>
							<br><hr>
							<table width="675" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td align="right" colspan="2"><font class="textTight_NoMargin">All prices shown are in US Dollars</font></td>
								</tr>
								<tr>
									<td align="left" valign="top"><a href="index.php?area=cafe/signup&country=<?=$country;?>&page=<?=($page-1);?>" onclick="needToConfirm = false;"><img src="img/back.gif" alt="Back" width="102" height="16" border="0" ></a></td>
									<td align="right" valign="top"><input type="hidden" name="change" id="change"><input name="submit" type="image" class="tableButtonText" title="Continue" onclick="needToConfirm = false;return checkSeatnum();" value="Continue" src="img/continue2.gif" alt="Continue" width="102" height="16" ></td>
								</tr>
					  </table>
							<br />
				</form>
							<?php
						} elseif ($page == 2){
							if ($_POST['idiscount']){
								$_SESSION['idiscount'] = $_POST['idiscount'];
							}
							if ($_SESSION['highest_page'] <= $page){
								$_SESSION['highest_page'] = $page;
							}
							
							?>
							<script language="JavaScript">
							function checkForm( form ){
							    //now let's check if checkbox is checked. This field name is "subscribe"
							    if( notChecked( form.subscriber_agreement ) ){
							        alert( 'You must agree to the Steam Subscriber Agreement.' );
							        return false;
							    }
							    if( notChecked( form.tournament_license ) ){
							        alert( 'You must agree to the Cyber Cafe Agreement.' );
							        return false;
							    }
							
							    return true;
							}
							</script>
							
							<form action="index.php?area=cafe/signup&country=<?=$country;?>&page=3" method="post" name="NewCafe" class="form" onsubmit="subIt(this);">
							<?php if($bypassrep) { ?><input type="hidden" name="bypassrep" value="1" /><?php } ?>
							<input type="hidden" name="_event" value="newaccount">
							
							<br />
							<br />
							
							
							<h1>STEAM SUBSCRIBER AGREEMENT</h1>
							<?php
							if ($_SESSION['subscriber_agreement']){
								$sos = "disabled checked";
							}
							if ($_SESSION['tournament_license']){
								$tos = "disabled checked";
							}
							
							?>
							<p><input <?=$sos;?> type="checkbox" name="subscriber_agreement" style="position: relative; bottom: -3px;" />
							I AGREE TO THE TERMS AND CONDITIONS OF <a href="http://www.steampowered.com/index.php?area=subscriber_agreement" target="_blank">THE STEAM SUBSCRIBER AGREEMENT</a>.
							By checking this box, I confirm that I have read and understand the terms and conditions set forth in the Steam Subscriber Agreement.</p>
							<br><hr>
							
							<h1>CYBER CAFE AGREEMENT</h1>
							<p><input <?=$tos;?> type="checkbox" name="tournament_license" style="position: relative; bottom: -3px;">
							I AGREE TO THE TERMS AND CONDITIONS OF <a href="http://www.steampowered.com/?area=cybercafe_agreement" target="_blank">SUBSCRIPTION TERMS FOR LICENSED CYBERCAFE OPERATORS</a>.
							By checking this box, I confirm that I have read and understand the terms and conditions set forth in the SUBSCRIPTION TERMS FOR LICENSED CYBERCAFE OPERATORS.</p>
							<!--//
							<?=$prepaid_input_hidden;?>
							<?=$seats_input_hidden;?>
							<?=$tournament_input_hidden;?>
							//-->
							<br><hr>
							<table width="675" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td align="left" valign="top"><a href="index.php?area=cafe/signup&country=<?=$country;?>&page=<?=($page-1);?>" onclick="needToConfirm = false;"><img src="img/back.gif" alt="Back" width="102" height="16" border="0"></a></td>
									<td align="right" valign="top"><input type="hidden" name="change" id="change"><input name="submit" type="image" class="tableButtonText" title="Continue" onclick="needToConfirm = false;return checkForm(this.form);" value="Continue" src="img/continue2.gif" alt="Continue" width="102" height="16"></td>
								</tr>
							</table>
							<br />
							</form>
					<?php
						} elseif ($page == 3){
							$_SESSION['subscriber_agreement'] = $_POST['subscriber_agreement'];
							$_SESSION['tournament_license'] = $_POST['tournament_license'];
							
							
							if ($_SESSION['highest_page'] <= $page){
								$_SESSION['highest_page'] = $page;
							}
							
					?>
					<SCRIPT TYPE="text/javascript">
					// Only script specific to this form goes here.
					// General-purpose routines are in a separate file.
					  function validateOnSubmit() {
					    var elem;
					    var errs=0;
					    // execute all element validations in reverse order, so focus gets
					    // set to the first one in error.
					    if (!validatePresent(document.forms.NewCafe.sCafeName,  'cafe_name_error', true))        errs += 1; 
							if (!validatePresent(document.forms.NewCafe.sAddress1,  'cafe_address_error', true))        errs += 1; 
							if (!validatePresent(document.forms.NewCafe.sCity,  'cafe_city_error', true))        errs += 1; 
					   	
					   	if (!validatePresent  (document.forms.NewCafe.sTechContactPhone, 'tech_phone_error', true)) errs += 1; 
					    if (!validateEmail2  (document.forms.NewCafe.sTechContactEmail2, 'tech_email_error2', true, 'sTechContactEmail')) errs += 1;
					    if (!validateEmail  (document.forms.NewCafe.sTechContactEmail, 'tech_email_error', true)) errs += 1;
					    if (!validatePresent(document.forms.NewCafe.sTechContactName,  'tech_name_error', true))        errs += 1; 
					    if (!validatePresent  (document.forms.NewCafe.sContactPhone, 'contact_phone_error', true)) errs += 1; 
					    if (!validateEmail2  (document.forms.NewCafe.sContactEmail2, 'contact_email_error2', true, 'sContactEmail')) errs += 1;
					    if (!validateEmail  (document.forms.NewCafe.sContactEmail, 'contact_email_error', true)) errs += 1;
					    if (!validatePresent(document.forms.NewCafe.sCafeOwner,  'contact_name_error', true))        errs += 1; 
							
							if (!validatePassword(document.forms.NewCafe.sPassword,  'billing_password_error', true))        errs += 1;
							if (!validatePassword2(document.forms.NewCafe.sPassword2,  'billing_password2_error', true, 'sPassword'))        errs += 1;
							
					    if (errs>1)  alert('Please correct all errors before saving changes.');
					    if (errs==1) alert('Please correct all errors before saving changes.');
					
					    return (errs==0);
					  };
					</SCRIPT>
					
						<br /><br />
						<h1>CAFE INFORMATION</h1>
						<br>
						
							<form action="index.php?area=cafe/signup&country=<?=$country;?>&page=4" method="post" name="NewCafe" class="form" onsubmit="subIt(this);return validateOnSubmit();" enctype="multipart/form-data">
							<?php if($bypassrep) { ?><input type="hidden" name="bypassrep" value="1" /><?php } ?>
							<input type="hidden" name="MAX_FILE_SIZE" value="250000">
							<input type="hidden" name="country" value="<?= $country; ?>" />
							<input type="hidden" name="_event" value="newaccount">
							<table width="675" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Cafe Name:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="text" maxlength="50" size="50" name="sCafeName" id="sCafeName" value="<?=cafe_h($_SESSION['sCafeName']);?>" onBlur="validatePresent(this, 'cafe_name_error', true);" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="cafe_name_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Street Address 1:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="text" maxlength="50" size="50" name="sAddress1" id="sAddress1" value="<?=cafe_h($_SESSION['sAddress1']);?>" onBlur="validatePresent(this, 'cafe_address_error', true);" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="cafe_address_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Street Address 2:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="text" maxlength="50" size="50" name="sAddress2" value="<?=cafe_h($_SESSION['sAddress2']);?>" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">City:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="text" maxlength="50" size="50" name="sCity" id="sCity" value="<?=cafe_h($_SESSION['sCity']);?>" onBlur="validatePresent(this, 'cafe_city_error', true);" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="cafe_city_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<?php
								if($country == "US")
								{
									?>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">State/Territory:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><select name="sState"><option value="">--Select--</option><option value="AL">ALABAMA</option><option value="AK">ALASKA</option><option value="AS">AMERICAN SAMOA</option><option value="AZ">ARIZONA</option><option value="AR">ARKANSAS</option><option value="CA">CALIFORNIA</option><option value="CO">COLORADO</option><option value="CT">CONNECTICUT</option><option value="DE">DELAWARE</option><option value="DC">DISTRICT OF COLUMBIA</option><option value="FM">FEDERATED STATES OF MICRONESIA</option><option value="FL">FLORIDA</option><option value="GA">GEORGIA</option><option value="GU">GUAM</option><option value="HI">HAWAII</option><option value="ID">IDAHO</option><option value="IL">ILLINOIS</option><option value="IN">INDIANA</option><option value="IA">IOWA</option><option value="KS">KANSAS</option><option value="KY">KENTUCKY</option><option value="LA">LOUISIANA</option><option value="ME">MAINE</option><option value="MH">MARSHALL ISLANDS</option><option value="MD">MARYLAND</option><option value="MA">MASSACHUSETTS</option><option value="MI">MICHIGAN</option><option value="MN">MINNESOTA</option><option value="MS">MISSISSIPPI</option><option value="MO">MISSOURI</option><option value="MT">MONTANA</option><option value="NE">NEBRASKA</option><option value="NV">NEVADA</option><option value="NH">NEW HAMPSHIRE</option><option value="NJ">NEW JERSEY</option><option value="NM">NEW MEXICO</option><option value="NY">NEW YORK</option><option value="NC">NORTH CAROLINA</option><option value="ND">NORTH DAKOTA</option><option value="MP">NORTHERN MARIANA ISLANDS</option><option value="OH">OHIO</option><option value="OK">OKLAHOMA</option><option value="OR">OREGON</option><option value="PW">PALAU</option><option value="PA">PENNSYLVANIA</option><option value="PR">PUERTO RICO</option><option value="RI">RHODE ISLAND</option><option value="SC">SOUTH CAROLINA</option><option value="SD">SOUTH DAKOTA</option><option value="TN">TENNESSEE</option><option value="TX">TEXAS</option><option value="UT">UTAH</option><option value="VT">VERMONT</option><option value="VI">VIRGIN ISLANDS</option><option value="VA">VIRGINIA</option><option value="WA">WASHINGTON</option><option value="WV">WEST VIRGINIA</option><option value="WI">WISCONSIN</option><option value="WY">WYOMING</option></select></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
									<?php
								}
								elseif($country == "CA")
								{
									?>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Province:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><select name="sState"><option value="">--Select--</option><option value="AB">Alberta</option><option value="BC">British Columbia</option><option value="MB">Manitoba</option><option value="NB">New Brunswick</option><option value="NL">Newfoundland & Labrador</option><option value="NS">Nova Scotia</option><option value="NT">Northwest Territories</option><option value="NU">Nunavut</option><option value="ON">Ontario</option><option value="PE">Prince Edward Island</option><option value="QC">Quebec</option><option value="SK">Saskatchewan</option><option value="YT">Yukon Territory</option></select></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
									<?php
								}
								elseif($country == "AU")
								{
									?>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">State/Territory:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><select name="sState"><option value="">--Select--</option><option value="ACT">Australian Capital Territory</option><option value="NSW">New South Wales</option><option value="QLD">Queensland</option><option value="SA">South Australia</option><option value="TAS">Tasmania</option><option value="VIC">Victoria</option><option value="WA">Western Australia</option></select></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
									<?php
								}
								else 
								{
									?>
								<!--<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">State/Locale:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><select name="sState" size="50" maxlength="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>-->
									<?php
								}
								?>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Country:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><?=$country;?><!--<?=$locations;?>--></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Zip/Postal Code:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="text" maxlength="50" size="50" name="sPostalCode" value="<?=cafe_h($_SESSION['sPostalCode']);?>" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Web URL:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="text" size="50" name="sURL" value="<?=cafe_h($_SESSION['sURL']);?>" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td><img src="img/_spacer.gif" height="1" width="1"></td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<!--//
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Logo or Image:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input type="file" size="36" name="uploaded" value="<?=cafe_h($_SESSION['uploaded']);?>" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" >(Image will appear with listing in Caf&eacute; Directory)
										<br><?=$_SESSION['cafe_logo'];?>
								  </td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								//-->
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="1"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" colspan="3"><input type="checkbox" name="bDirectory" <?php if ($_SESSION['bDirectory'] == "on"){ echo "checked"; } ?> style="position: relative; bottom: -2px;" /> (Include information above in <a href="index.php?area=cafe/directory" target="_blank">Caf&eacute; Directory</a>)</td>
								</tr>
								<tr>
									<td colspan="4"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<!--
								<tr>
									<td colspan="2">&nbsp;</td><td colspan="3"><b><i>A password will be mailed to you upon account approval</i></b></td>
								</tr>
								-->
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Account Password</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5" border="1"></td>
									<td valign="center" width="50"><input type="password" size="50" value="<?=htmlspecialchars((string)$_SESSION['sPassword']);?>" name="sPassword" id="sPassword" onBlur="validatePassword(this, 'billing_password_error', true);" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center"  align="left" id="billing_password_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="2">&nbsp;</td><td colspan="3">Password must contain both upper<br /> and lower case letters and no symbols.</td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Repeat Password</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5" border="1"></td>
									<td valign="center" width="50"><input type="password" size="50" value="<?=htmlspecialchars((string)$_SESSION['sPassword']);?>" name="sPassword2" id="sPassword2" onBlur="validatePassword2(this, 'billing_password2_error', true, 'sPassword');" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center"  align="left" id="billing_password2_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="2" align="left">&nbsp;</td><td colspan="3">Choose a password easy to remember<br />to login to your Steam for Caf&eacute;s Account.</td>
								</tr>
							</table>
							<br /><hr />
	
							<a name="primary"></a><h1>PRIMARY CONTACT INFORMATION</h1>
							<br>
							<table cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Contact Name:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sCafeOwner']);?>" onBlur="validatePresent(this, 'contact_name_error', true);" OnChange="javascript:duplicate_data_update(this.form);" name="sCafeOwner" id="sCafeOwner" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="contact_name_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Email:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sContactEmail']);?>" onBlur="validateEmail(this, 'contact_email_error', true);" OnChange="javascript:duplicate_data_update(this.form);" name="sContactEmail" id="sContactEmail" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="contact_email_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Verify Email:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sContactEmail2']);?>" onBlur="validateEmail2(this, 'contact_email_error2', true, 'sContactEmail');" OnChange="javascript:duplicate_data_update(this.form);" name="sContactEmail2" id="sContactEmail2" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="contact_email_error2" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Phone:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sContactPhone']);?>" onBlur="validatePresent(this, 'contact_phone_error', true);" OnChange="javascript:duplicate_data_update(this.form);" name="sContactPhone" id="sContactPhone" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="contact_phone_error" class="textTight_NoMargin">Required - Include Country Code</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Alternate Phone:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sContactAltPhone']);?>" OnChange="javascript:duplicate_data_update(this.form);" name="sContactAltPhone" id="sContactAltPhone" size="50" class="formTextInput"></td>
									<td valign="center" align="left" id="contact_alt_phone_error" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" width="5" colspan="2"><img src="img/_spacer.gif" height="1" width="5"></td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Fax:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sContactFax']);?>" OnChange="javascript:duplicate_data_update(this.form);" name="sContactFax" id="sContactFax" size="50" class="formTextInput"></td>
									<td valign="center" align="left" id="contact_fax_error" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" width="5" colspan="2"><img src="img/_spacer.gif" height="1" width="5"></td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
							</table>
							<br /><hr />
							
							<a name="technical"></a><h1 class="h1_noMargin">TECHNICAL CONTACT INFORMATION</h1>
							<br>
							<input type="checkbox" name="copy" OnClick="javascript:duplicate_data(this.form);validateOnSubmit();" value="checkbox" style="position: relative; left: -4px; bottom: -3px;"><font class="textTight_NoMargin">Check to use Primary Contact Information</font> 

							<table cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Contact Name:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sTechContactName']);?>" onBlur="validatePresent(this, 'tech_name_error', true);" OnChange="javascript:duplicate_data_update(this.form);" name="sTechContactName" id="sTechContactName" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="tech_name_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Email:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sTechContactEmail']);?>" onBlur="validateEmail(this, 'tech_email_error', true);" OnChange="javascript:duplicate_data_update(this.form);" name="sTechContactEmail" id="sTechContactEmail" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="tech_email_error" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Verify Email:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sTechContactEmail2']);?>" onBlur="validateEmail2(this, 'tech_email_error2', true, 'sTechContactEmail');" OnChange="javascript:duplicate_data_update(this.form);" name="sTechContactEmail2" id="sTechContactEmail2" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="tech_email_error2" class="textTight_NoMargin">Required</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Phone:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sTechContactPhone']);?>" onBlur="validatePresent(this, 'tech_phone_error', true);" OnChange="javascript:duplicate_data_update(this.form);" name="sTechContactPhone" id="sTechContactPhone" size="50" class="formTextInput"></td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" align="left" id="tech_phone_error" class="textTight_NoMargin">Required - Include Country Code</td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Alternate Phone:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sTechContactAltPhone']);?>" OnChange="javascript:duplicate_data_update(this.form);" name="sTechContactAltPhone" id="sTechContactAltPhone" size="50" class="formTextInput"></td>
									<td valign="center" align="left" id="tech_alt_phone_error" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" width="5" colspan="2"><img src="img/_spacer.gif" height="1" width="5"></td>
								</tr>
								<tr>
									<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
								</tr>
								<tr>
									<td valign="center" width="150" align="right" class="textTight_NoMargin">Fax:</td>
									<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
									<td valign="center" width="50"><input maxlength="50" type="text" value="<?=cafe_h($_SESSION['sTechContactFax']);?>" OnChange="javascript:duplicate_data_update(this.form);" name="sTechContactFax" id="sTechContactFax" size="50" class="formTextInput"></td>
									<td valign="center" align="left" id="tech_fax_error" class="textTight_NoMargin"><img src="img/_spacer.gif" height="1" width="5"></td>
									<td valign="center" width="5" colspan="2"><img src="img/_spacer.gif" height="1" width="5"></td>
								</tr>
								<tr>
									<td colspan="5">
										<?=$prepaid_input_hidden;?>
										<?=$seats_input_hidden;?>
										<?=$tournament_input_hidden;?>
								  </td>
								</tr>
							</table>
							<br /><hr />
							<table width="675" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td align="left" valign="top"><a href="index.php?area=cafe/signup&country=<?=$country;?>&page=<?=($page-1);?>" onclick="needToConfirm = false;"><img src="img/back.gif" alt="Back" width="102" height="16" border="0"></a></td>
									<td align="right" valign="top"><input type="hidden" name="change" id="change"><input name="submit" type="image" class="tableButtonText" title="Continue" onclick="needToConfirm = false;" value="Continue" src="img/continue2.gif" alt="Continue" width="102" height="16"></td>
								</tr>
							</table>
							<br />
				</form>
							<?php
						} elseif ($page == 4){
							if ($_SESSION['highest_page'] <= $page){
								$_SESSION['highest_page'] = $page;
							}
							
							?>
					<SCRIPT TYPE="text/javascript">
					// Only script specific to this form goes here.
					// General-purpose routines are in a separate file.
					  function validateOnSubmit() {
					    var elem;
					    var errs=0;
					    // execute all element validations in reverse order, so focus gets
					    // set to the first one in error.
							if (!validatePresent(document.forms.NewCafe.BillingZip,  'billing_zip_error', true))        errs += 1; 
							if (!validatePresent(document.forms.NewCafe.BillingCity,  'billing_city_error', true))        errs += 1;
							if (!validatePresent(document.forms.NewCafe.BillingAddress1,  'billing_address_error', true))        errs += 1;
							
							if (!validatePresent(document.forms.NewCafe.cc_year,  'billing_expiry_error', true))        errs += 1;
							if (!validatePresent(document.forms.NewCafe.cc_month,  'billing_expiry_error', true))        errs += 1;
							if (!validatePresent(document.forms.NewCafe.CCV,  'billing_ccv_error', true))        errs += 1;
							//if (!checkCreditCard(document.forms.NewCafe.CardNumber, document.forms.NewCafe.CardType.value, 'billing_cardnum_error', true))        errs += 1;
							if (!checkCreditCard(document.forms.NewCafe.CardNumber.value, document.forms.NewCafe.CardType.options[document.forms.NewCafe.CardType.selectedIndex].value, 'billing_cardnum_error', true))        errs += 1;

							if (!validatePresent(document.forms.NewCafe.CardType,  'billing_cardtype_error', true))        errs += 1;
							if (!validatePresent(document.forms.NewCafe.CardHolder,  'billing_cardholder_error', true))        errs += 1;
					    if (errs>1)  alert('Please correct all errors before saving changes.');
					    if (errs==1) alert('Please correct all errors before saving changes.');
					
					    return (errs==0);
					  };
					  var BillingAddress1 = "";
						var BillingAddress2 = "";
						var BillingCity = "";
						var BillingCountry = "";
						var BillingZip = "";
						
						function InitSaveVariables_session(form) {
							BillingAddress1 = form.BillingAddress1.value;
							BillingAddress2 = form.BillingAddress2.value;
							BillingCity = form.BillingCity.value;
							BillingZip = form.BillingZip.value;
						}

					  function duplicate_session_data(form) {
							if (form.copy.checked) {
								InitSaveVariables_session(form);
								form.BillingAddress1.value = <?=cafe_js($_SESSION['sAddress1']);?>;
								form.BillingAddress2.value = <?=cafe_js($_SESSION['sAddress2']);?>;
								form.BillingCity.value = <?=cafe_js($_SESSION['sCity']);?>;
								form.BillingZip.value = <?=cafe_js($_SESSION['sPostalCode']);?>;
							}	else {
								form.BillingAddress1.value = BillingAddress1;
								form.BillingAddress2.value = BillingAddress2;
								form.BillingCity.value = BillingCity;
								form.BillingZip.value = BillingZip;
							}
						}
					</SCRIPT>
					
				<br /><br />
				<h1>BILLING INFORMATION</h1><br>
				<?php if($logo_error !== '') { ?>
				<center><p align="center" style="text-align:center; font-size:13px; font-weight:bolder; color:#ff0000;"><?= cafe_h($logo_error); ?></p></center>
				<?php } ?>
				<?php if(isset($_GET['ccErr'])) { ?>
				<center><p align="center" style="text-align:center; font-size:13px; font-weight:bolder; color:#ff0000;">We were unable to process your creditcard information.<br />Please re-check your billing details and try again.</span></p>
				<?php } ?>
					
				<form action="index.php?area=cafe/signup&country=<?=$country;?>&page=5" method="post" name="NewCafe" class="form" onsubmit="subIt(this);return validateOnSubmit();">
				<?php if($bypassrep) { ?><input type="hidden" name="bypassrep" value="1" /><?php } ?>
				<input type="hidden" name="BillingCountry" value="<?=$country;?>" />
				<input type="hidden" name="_event" value="newaccount">
				<table cellpadding="0" cellspacing="0" border="0" id="credit" style="display:block; text-align:left;">
					<!--// Begin Credit Card Info //-->

					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Name on Card:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5" border="1"></td>
						<td valign="center" width="50"><input type="text" maxlength="50" size="50" value="<?=cafe_h($_SESSION['CardHolder']);?>" name="CardHolder" id="Cardholder" onchange="validatePresent(this, 'billing_cardholder_error', true);" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center"  align="left" id="billing_cardholder_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Card Type:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50">
							<select name="CardType" onBlur="validatePresent(this, 'billing_cardtype_error', true);">
								<option value="">--Select Card Type--</option>
								<option <?php if ($_SESSION['CardType'] == "Visa") { echo "selected"; } ?> value="Visa">Visa</option>
								<option <?php if ($_SESSION['CardType'] == "Mastercard") { echo "selected"; } ?> value="Mastercard">Mastercard</option>
								<!--<option <?php if ($_SESSION['CardType'] == "AmEx") { echo "selected"; } ?> value="AmEx">American Express</option>-->
								<option <?php if ($_SESSION['CardType'] == "Discover") { echo "selected"; } ?> value="Discover">Discover</option>
								<option <?php if ($_SESSION['CardType'] == "JCB") { echo "selected"; } ?> value="JCB">JCB</option>
							</select>
					  </td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center"  align="left" id="billing_cardtype_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Card Number:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><input type="text" maxlength="19" onkeyup="allow_numeric(this);" size="50" value=""  name="CardNumber" id="CardNumber" onBlur="checkCreditCard(document.forms.NewCafe.CardNumber.value, document.forms.NewCafe.CardType.options[document.forms.NewCafe.CardType.selectedIndex].value, 'billing_cardnum_error', true)" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center"  align="left" id="billing_cardnum_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<SCRIPT LANGUAGE="JavaScript">
						function checkCCexpiry(){
								var month = <?=date("m");?>;
								var this_year = <?=date("Y");?>;
								
								if (document.forms.NewCafe.cc_month.value < month && document.forms.NewCafe.cc_year.value == this_year){
								//if (document.getElementById ('cc_month').value < month && document.getElementById ('cc_year').value == 2006){
								//if (somNum <= 3){
								alert('This credit card has expired, please use a different credit card.');
								needToConfirm = true;
								return false;
								} else {
								return true;
								}
							}
							
						</script>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Security Code (<A HREF="javascript:popUp('includes/cafe/ccv.html')" onclick="needToConfirm = false;" class="signupInactive">?</A>):</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><input type="text" maxlength="4" onkeyup="allow_numeric(this);" size="5" value=""  name="CCV" id="CCV" onBlur="validatePresent(this, 'billing_ccv_error', true);" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center"  align="left" id="billing_ccv_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Expiration Date:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="240">
							<select size="1" width="120" style="width: 120px;" name="cc_month" onBlur="validatePresent(this, 'billing_expiry_error', true);">
								<option value="">--Select Month--</option>
								<option <?php if ($_SESSION['cc_month'] == "01") { echo "selected"; } ?> value="01">1 - January</option>
								<option <?php if ($_SESSION['cc_month'] == "02") { echo "selected"; } ?> value="02">2 - February</option>
								<option <?php if ($_SESSION['cc_month'] == "03") { echo "selected"; } ?> value="03">3 - March</option>
								<option <?php if ($_SESSION['cc_month'] == "04") { echo "selected"; } ?> value="04">4 - April</option>
								<option <?php if ($_SESSION['cc_month'] == "05") { echo "selected"; } ?> value="05">5 - May</option>
								<option <?php if ($_SESSION['cc_month'] == "06") { echo "selected"; } ?> value="06">6 - June</option>
								<option <?php if ($_SESSION['cc_month'] == "07") { echo "selected"; } ?> value="07">7 - July</option>
								<option <?php if ($_SESSION['cc_month'] == "08") { echo "selected"; } ?> value="08">8 - August</option>
								<option <?php if ($_SESSION['cc_month'] == "09") { echo "selected"; } ?> value="09">9 - September</option>
								<option <?php if ($_SESSION['cc_month'] == "10") { echo "selected"; } ?> value="10">10 - October</option>
								<option <?php if ($_SESSION['cc_month'] == "11") { echo "selected"; } ?> value="11">11 - November</option>
								<option <?php if ($_SESSION['cc_month'] == "12") { echo "selected"; } ?> value="12">12 - December</option>
							</select><select size="1" width="120" style="width: 120px;" name="cc_year" onBlur="validatePresent(this, 'billing_expiry_error', true);">
								<option value="">--Select Year--</option>
								<option <?php if ($_SESSION['cc_year'] == date("Y")) { echo "selected"; } ?> value="<?=date("Y");?>"><?=date("Y");?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 1)) { echo "selected"; } ?> value="<?=(date("Y") + 1);?>"><?=(date("Y") + 1);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 2)) { echo "selected"; } ?> value="<?=(date("Y") + 2);?>"><?=(date("Y") + 2);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 3)) { echo "selected"; } ?> value="<?=(date("Y") + 3);?>"><?=(date("Y") + 3);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 4)) { echo "selected"; } ?> value="<?=(date("Y") + 4);?>"><?=(date("Y") + 4);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 5)) { echo "selected"; } ?> value="<?=(date("Y") + 5);?>"><?=(date("Y") + 5);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 6)) { echo "selected"; } ?> value="<?=(date("Y") + 6);?>"><?=(date("Y") + 6);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 7)) { echo "selected"; } ?> value="<?=(date("Y") + 7);?>"><?=(date("Y") + 7);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 8)) { echo "selected"; } ?> value="<?=(date("Y") + 8);?>"><?=(date("Y") + 8);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 9)) { echo "selected"; } ?> value="<?=(date("Y") + 9);?>"><?=(date("Y") + 9);?></option>
								<option <?php if ($_SESSION['cc_year'] == (date("Y") + 10)) { echo "selected"; } ?> value="<?=(date("Y") + 10);?>"><?=(date("Y") + 10);?></option>
							</select>
						</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center" align="left" id="billing_expiry_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="15" width="1"></td>
					</tr>
					<!--// End Credit Card Info //-->
				</table>
				<table cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td colspan="5" align="left" valign="center">
							<img src="img/_spacer.gif" height="1" width="155"><input type="checkbox" name="copy" OnClick="javascript:duplicate_session_data(this.form);validateOnSubmit();" value="checkbox" style="position: relative; left: -4px; bottom: -1px;"><font class="textTight_NoMargin">Check to use cafe address information.</font> 
						</td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Street Address 1:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><input type="text" maxlength="50" size="50" value="<?=cafe_h($_SESSION['BillingAddress1']);?>"  name="BillingAddress1" id="BillingAddress1" onBlur="validatePresent(this, 'billing_address_error', true);" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center"  align="left" id="billing_address_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Street Address 2:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><input type="text" maxlength="50" size="50" value="<?=cafe_h($_SESSION['BillingAddress2']);?>"  name="BillingAddress2" class="formTextInput"></td>
						<td valign="center" colspan="2"><img src="img/_spacer.gif" height="1" width="1"></td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">City:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><input type="text" maxlength="50" size="50" value="<?=cafe_h($_SESSION['BillingCity']);?>"  name="BillingCity" id="BillingCity" onBlur="validatePresent(this, 'billing_city_error', true);" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center"  align="left" id="billing_city_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<?php
					if($country == "US")
					{
						?>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">State/Territory:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><select name="BillingStateProv"><option value="">--Select--</option><?php
						$states = array('AL' => 'ALABAMA', 'AK' => 'ALASKA', 'AS' => 'AMERICAN SAMOA', 'AZ' => 'ARIZONA', 'AR' => 'ARKANSAS', 'CA' => 'CALIFORNIA', 'CO' => 'COLORADO', 'CT' => 'CONNECTICUT', 'DE' => 'DELAWARE', 'DC' => 'DISTRICT OF COLUMBIA', 'FM' => 'FEDERATED STATES OF MICRONESIA', 'FL' => 'FLORIDA', 'GA' => 'GEORGIA', 'GU' => 'GUAM', 'HI' => 'HAWAII', 'ID' => 'IDAHO', 'IL' => 'ILLINOIS', 'IN' => 'INDIANA', 'IA' => 'IOWA', 'KS' => 'KANSAS', 'KY' => 'KENTUCKY', 'LA' => 'LOUISIANA', 'ME' => 'MAINE', 'MH' => 'MARSHALL ISLANDS', 'MD' => 'MARYLAND', 'MA' => 'MASSACHUSETTS', 'MI' => 'MICHIGAN', 'MN' => 'MINNESOTA', 'MS' => 'MISSISSIPPI', 'MO' => 'MISSOURI', 'MT' => 'MONTANA', 'NE' => 'NEBRASKA', 'NV' => 'NEVADA', 'NH' => 'NEW HAMPSHIRE', 'NJ' => 'NEW JERSEY', 'NM' => 'NEW MEXICO', 'NY' => 'NEW YORK', 'NC' => 'NORTH CAROLINA', 'ND' => 'NORTH DAKOTA', 'MP' => 'NORTHERN MARIANA ISLANDS', 'OH' => 'OHIO', 'OK' => 'OKLAHOMA', 'OR' => 'OREGON', 'PW' => 'PALAU', 'PA' => 'PENNSYLVANIA', 'PR' => 'PUERTO RICO', 'RI' => 'RHODE ISLAND', 'SC' => 'SOUTH CAROLINA', 'SD' => 'SOUTH DAKOTA', 'TN' => 'TENNESSEE', 'TX' => 'TEXAS', 'UT' => 'UTAH', 'VT' => 'VERMONT', 'VI' => 'VIRGIN ISLANDS', 'VA' => 'VIRGINIA', 'WA' => 'WASHINGTON', 'WV' => 'WEST VIRGINIA', 'WI' => 'WISCONSIN', 'WY' => 'WYOMING');
						foreach($states as $abbr => $full)
						{
							echo '<option value="'.$abbr.'"';
							if($_SESSION['sState'] == $abbr)
							{
								echo ' selected';
							}
							echo '>'.$full.'</option>';
						}
						?></select></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td><img src="img/_spacer.gif" height="1" width="1"></td>
					</tr>
						<?php
					}
					elseif($country == "CA")
					{
						?>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Province:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><select name="BillingStateProv"><option value="">--Select--</option><?php
						$provs = array('AB' => 'Alberta', 'BC' => 'British Columbia', 'MB' => 'Manitoba', 'NB' => 'New Brunswick', 'NL' => 'Newfoundland & Labrador', 'NS' => 'Nova Scotia', 'NT' => 'Northwest Territories', 'NU' => 'Nunavut', 'ON' => 'Ontario', 'PE' => 'Prince Edward Island', 'QC' => 'Quebec', 'SK' => 'Saskatchewan', 'YT' => 'Yukon Territory');
						foreach($provs as $abbr => $full)
						{
							echo '<option value="'.$abbr.'"';
							if($_SESSION['sState'] == $abbr)
							{
								echo ' selected';
							}
							echo '>'.$full.'</option>';
						}
						?></select></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td><img src="img/_spacer.gif" height="1" width="1"></td>
					</tr>
						<?php
					}
					elseif($country == "AU")
					{
						?>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">State/Territory:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><select name="BillingStateProv"><option value="">--Select--</option><?php
						$states = array('ACT' => 'Australian Capital Territory', 'NSW' => 'New South Wales', 'QLD' => 'Queensland', 'SA' => 'South Australia', 'TAS' => 'Tasmania', 'VIC' => 'Victoria', 'WA' => 'Western Australia');
						foreach($states as $abbr => $full)
						{
							echo '<option value="'.$abbr.'"';
							if($_SESSION['sState'] == $abbr)
							{
								echo ' selected';
							}
							echo '>'.$full.'</option>';
						}
						?></select></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td><img src="img/_spacer.gif" height="1" width="1"></td>
					</tr>
						<?php
					}
					else 
					{
						?>
					<!--<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">State/Locale:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><select name="sState" size="50" maxlength="50" value="<?=cafe_h($_SESSION['BillingStateProv']);?>" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td><img src="img/_spacer.gif" height="1" width="1"></td>
					</tr>-->
						<?php
					}
					?>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Country:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><?=$country;?><!--<?=$billing_country;?>--></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center" align="left" id="billing_country_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5"><img src="img/_spacer.gif" height="5" width="1"></td>
					</tr>
					<tr>
						<td valign="center" width="150" align="right" class="textTight_NoMargin">Zip/Postal Code:</td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="25" width="5"></td>
						<td valign="center" width="50"><input type="text" maxlength="50" size="50" value="<?=cafe_h($_SESSION['BillingZip']);?>"  name="BillingZip" onBlur="validatePresent(this, 'billing_zip_error', true);" class="formTextInput"></td>
						<td valign="center" width="5"><img src="img/_spacer.gif" height="1" width="5"></td>
						<td valign="center" align="left" id="billing_zip_error" class="textTight_NoMargin">Required</td>
					</tr>
					<tr>
						<td colspan="5">
							<?=$prepaid_input_hidden;?>
							<?=$seats_input_hidden;?>
							<?=$tournament_input_hidden;?>
							<?=$contact_input_hidden;?>
					  </td>
					</tr>
				</table>
				<br /><hr />
				<table width="675" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td align="left" valign="top"><a href="index.php?area=cafe/signup&country=<?=$country;?>&page=<?=($page-1);?>" onclick="needToConfirm = false;"><img src="img/back.gif" alt="Back" width="102" height="16" border="0"></a></td>
						<td align="right" valign="top"><input type="hidden" name="change" id="change"><input name="submit" type="image" class="tableButtonText" title="Continue" onclick="needToConfirm = false;return checkCCexpiry();" value="Continue" src="img/continue2.gif" alt="Continue" width="102" height="16"></td>
					</tr>
				</table>
				<br />
				</form>
							<?php
						} elseif ($page == 5){
							if ($_SESSION['highest_page'] <= $page){
								$_SESSION['highest_page'] = $page;
							}
							
							?>
					<form action="index.php?area=cafe/signup&country=<?=$country;?>&page=save" onsubmit="disableForm(this);" method="post" name="NewCafe" onsubmit="subIt(this);" class="form">
					<?php if($bypassrep) { ?><input type="hidden" name="bypassrep" value="1" /><?php } ?>
					<input type="hidden" name="_event" value="newaccount">
						
						<div class="summaryFloat">
						<h1>Selected Plan <font style="font-weight: none; font-size: 10px; color: #ffffff; position: relative; bottom: 2px; text-decoration: none;">( <a href="index.php?area=cafe/signup&country=<?=$country;?>&page=1" onclick="needToConfirm = false;">edit</a> )</font></h1>
						<?=$selected_plan;?>
						</div>
						<br clear="all" />
						<hr />
					  <div class="summaryFloat">
						<h1>CAFE INFO <font style="font-weight: none; font-size: 10px; color: #ffffff; position: relative; bottom: 2px; text-decoration: none;">( <a href="index.php?area=cafe/signup&country=<?=$country;?>&page=3" onclick="needToConfirm = false;">edit</a> )</font></h1>
						<table width="300" cellpadding="0" cellspacing="0" border="0" class="borderless">
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="8" width="10"></td>
								<td width="125" align="right">Cafe Name:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sCafeName']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Street Address 1:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sAddress1']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Street Address 2:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sAddress2']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">City:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sCity']);?></td>
							</tr>
<?php if($country == "US" || $country == "AU" || $country == "CA") { ?>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">State/Province:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sState']);?></td>
							</tr>
<?php } ?>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Country:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['country']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Zip/Postal Code:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sPostalCode']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">List in Directory:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?= ($_SESSION['bDirectory'] == 'on') ? 'Yes' : 'No';?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Web URL:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sURL']);?></td>
							</tr>
							<!--//
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right" valign="top">Logo or Image:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=$_SESSION['cafe_logo'];?></td>
							</tr>
							//-->
					  </table>
						</div>
					  <div class="summaryFloat">
						<h1>PRIMARY CONTACT INFO <font style="font-weight: none; font-size: 10px; color: #ffffff; position: relative; bottom: 2px; text-decoration: none;">( <a href="index.php?area=cafe/signup&country=<?=$country;?>&page=3#primary" onclick="needToConfirm = false;">edit</a> )</font></h1>
						<table width="300" cellpadding="0" cellspacing="0" border="0" class="borderless">
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Contact Name:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sCafeOwner']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Email:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sContactEmail']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Phone:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sContactPhone']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Alternate Phone:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sContactAltPhone']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Fax:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sContactFax']);?></td>
							</tr>
					  </table>
						</div>
						<div class="summaryFloat">
						<h1>TECHNICAL CONTACT INFO <font style="font-weight: none; font-size: 10px; color: #ffffff; position: relative; bottom: 2px; text-decoration: none;">( <a href="index.php?area=cafe/signup&country=<?=$country;?>&page=3#technical" onclick="needToConfirm = false;">edit</a> )</font></h1>
						<table width="300" cellpadding="0" cellspacing="0" border="0" class="borderless">
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Contact Name:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sTechContactName']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Email:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sTechContactEmail']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Phone:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sTechContactPhone']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Alternate Phone:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sTechContactAltPhone']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Fax:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sTechContactFax']);?></td>
							</tr>
					  </table>
						</div>
						<br clear="all" />&nbsp;
						<hr />
						<div class="summaryFloat">
						<h1>BILLING INFO <font style="font-weight: none; font-size: 10px; color: #ffffff; position: relative; bottom: 2px; text-decoration: none;">( <a href="index.php?area=cafe/signup&country=<?=$country;?>&page=4" onclick="needToConfirm = false;">edit</a> )</font></h1>
						<table width="300" cellpadding="0" cellspacing="0" border="0" class="borderless">
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Street Address 1:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['BillingAddress1']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Street Address 2:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['BillingAddress2']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">City:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['BillingCity']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">State/Province:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['BillingStateProv']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Country:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['BillingCountry']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Zip/Postal Code:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['BillingZip']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Billing Fax:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['sTechContactFax']);?></td>
							</tr>
					  </table>
						</div>
						<div class="summaryFloat">
						<h1>Payment Method  <font style="font-weight: none; font-size: 10px; color: #ffffff; position: relative; bottom: 2px; text-decoration: none;">( <a href="index.php?area=cafe/signup&country=<?=$country;?>&page=4" onclick="needToConfirm = false;">edit</a> )</font></h1>
						<table width="300" cellpadding="0" cellspacing="0" border="0" class="borderless">
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Card Holder:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['CardHolder']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Card Type:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['CardType']);?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Card Number:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?php 
									$count = (strlen($_SESSION['CardNumber']) - 4);
									while ($count >= 1){
									echo "#";
									$count--;
									}
									echo substr($_SESSION['CardNumber'], -4);
									?></td>
							</tr>
							<tr>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td width="125" align="right">Card Expiration:</td>
								<td width="10"><img src="img/_spacer.gif" height="1" width="10"></td>
								<td align="left"><?=cafe_h($_SESSION['cc_month']);?> / <?=cafe_h($_SESSION['cc_year']);?></td>
							</tr>
					  </table>
						</div>
						<br clear="all" />&nbsp;
				<table width="675" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td align="left" valign="top"><a href="index.php?area=cafe/signup&country=<?=$country;?>&page=<?=($page-1);?>" onclick="needToConfirm = false;"><img src="img/back.gif" alt="Back" width="102" height="16" border="0"></a></td>
						<td align="right" valign="top"><input name="submit" id="submit" type="image" class="tableButtonText" title="Purchase" onclick="needToConfirm = false;doSubmit(this);this.disabled=true;" src="img/continue2.gif" alt="Purchase" width="102" height="16"></td>
					</tr>
				</table>
				<br />
				</form>
				<!-- <?=cafe_h($_SESSION['extPaymentDescription']);?> -->
							<?php
						} elseif ($page == "save"){
								$_SESSION['highest_page'] = 6;
			   //get values from $_SESSION for the accountRecord
			   	//ignore //$nAccountId = $_SESSION['nAccountId'];													//int
	        //ignore //$nVttId = $_SESSION['nVttId'];																	//int
	        //ignore //$sType = $_SESSION['sType'];																		//string
	        //ignore //$sStatus = $_SESSION['sStatus'];																//string
	        $sEmail = $_SESSION['sEmail'];																						//string
	        //ignore //$sCafeAccountId = $_SESSION['sCafeAccountId'];									//string
	        //Number of seats, 0 if they choose a time-based plan
	        if ($_SESSION['seats']){
	        	$con_seats = $_SESSION['seats'];
	        }
	        if ($_SESSION['annual_seats']){
	        	$con_seats = $_SESSION['annual_seats'];
	        }
	        if ($_SESSION['onetime_seats']){
	        	$con_seats = $_SESSION['onetime_seats'];
	        }
	        
	        if ($con_seats >= 1){
	        $nConcurrentSteamConnections = $con_seats;												//int
	      	} else {
	      	$nConcurrentSteamConnections = 0;																					//int
	      	} 
	        //ignore //$bAuthenticated = $_SESSION['bAuthenticated'];									//boolean
	        //ignore //$bAdministrator = $_SESSION['bAdministrator'];									//boolean
	        //ignore //$nBetaSeats = $_SESSION['nBetaSeats'];													//int
	        $sCafeName = $_SESSION['sCafeName'];																			//string
	        $sCafeOwner = $_SESSION['sCafeOwner'];																		//string
	        //ignore //$dPasswordLastChanged = $_SESSION['dPasswordLastChanged'];			//dateTime
	        $sAddress1 = $_SESSION['sAddress1'];																			//string
	        $sAddress2 = $_SESSION['sAddress2'];																			//string
	        $sCity = trim(ucwords($_SESSION['sCity']));																							//string
	        $sState = $_SESSION['sState'];																						//string
	        $sCountry = $_SESSION['country'];																					//string
	        $sPostalCode = $_SESSION['sPostalCode'];																	//string
	        $sPhone = $_SESSION['sContactPhone'];																			//string
	        //ignore //$nEnabled = $_SESSION['nEnabled'];															//int
	        //Heck if I know what license version it is :-)
	        $sLicenseVersion = "1.0";																									//string
	        if ($_SESSION['bDirectory'] == "on"){
	        $nDirectory = 1;																													//int
	        } else {
	        $nDirectory = 0;																													//int
	        }
	        $sURL = $_SESSION['sURL'];																								//string
	        //ignore //$srepAccountID = $_SESSION['srepAccountID'];										//string
	        //ignore //$sOwnerAccountID = $_SESSION['sOwnerAccountID'];								//string
	        //ignore //$sAccountExpiration = $_SESSION['sAccountExpiration'];					//string
	        //The amount of time purchased in hours. 0 if they chose a seat based plan.	        
	        if ($_SESSION['total_hours'] >= 1){
	        $nRemainingTime = ($_SESSION['overall_total_hours'] * 60); //$_SESSION['total_hours'];																//int
	      	} else {
	      	$nRemainingTime = 0;
	      	}
					//SEATS ONLY
					if (($_SESSION['seats'] || $_SESSION['annual_seats'] || $_SESSION['onetime_seats']) && !$_SESSION['total_hours']){
						$nBillType = 2;	
					}
					//TIME
					if (($_SESSION['total_hours']) && !$_SESSION['seats'] && !$_SESSION['annual_seats']){
						$nBillType = 1;	
					}
					//SEATS + TIME
					if (($_SESSION['total_hours']) && ($_SESSION['seats'] || $_SESSION['annual_seats'])){
						$nBillType = 6;	
					}
	        $sBillAddress1 = $_SESSION['BillingAddress1'];														//string
	        $sBillAddress2 = $_SESSION['BillingAddress2'];														//string
	        $sBillCity = $_SESSION['BillingCity'];																		//string
	        $sBillState = $_SESSION['BillingStateProv'];															//string
	        $sBillCountry = $_SESSION['BillingCountry'];															//string
	        $sBillPostalCode = $_SESSION['BillingZip'];																//string
	        $sContactEmail = $_SESSION['sContactEmail'];															//string
	        $sContactPhone = $_SESSION['sContactPhone'];															//string
	        $sContactAltPhone = $_SESSION['sContactAltPhone'];												//string
	        $sContactFax = $_SESSION['sContactFax'];																	//string
	        $sTechContactName = $_SESSION['sTechContactName'];												//string
	        $sTechContactEmail = $_SESSION['sTechContactEmail'];											//string
	        $sTechContactPhone = $_SESSION['sTechContactPhone'];											//string
	        $sTechContactAltPhone = $_SESSION['sTechContactAltPhone'];								//string
	        $sTechContactFax = $_SESSION['sTechContactFax'];													//string
	        $sWireTransfer = 0;																												//string
	        $sBillingFax = $_SESSION['sBillingFax'];																	//string
	        $sNameOnCard = $_SESSION['CardHolder'];																		//string
	        $sCardType = $_SESSION['CardType'];																				//string
	        $sCardNumber = $_SESSION['CardNumber'];																		//string
	        $sCardExpiration = $_SESSION['cc_month'].substr($_SESSION['cc_year'], 2);				//string
	        //ignore //$sStartDate = $_SESSION['sStartDate'];													//string
	        //ignore //$sDateClosed = $_SESSION['sDateClosed'];												//string
	        //ignore //$sTerms = $_SESSION['sTerms'];																	//string
	        //$sPublicEmail = $_SESSION['sEmail'];																		//string
	        $sPayPal = 0;																															//string
	        $sOther = 0;																															//string
	        //ignore //$sRecurringProfileID = $_SESSION['sRecurringProfileID'];				//string
	        //WEEK MONT QTER SMYR YEAR
	        if (!$_SESSION['recurring']){
	        $sRecurringFrequency = "MONT";																						//string
	        } else {
	        $sRecurringFrequency = $_SESSION['recurring'];														//string
	      	}
	        $dblRecurringAmount = $_SESSION['recurring_cost'];												//double
	        //ignore //$sLastPaymentStatus = $_SESSION['sLastPaymentStatus'];					//string
	        //ignore //$sRecurringStatus = $_SESSION['sRecurringStatus'];							//string
	        $sNextPayment = $_SESSION['next_charge'];																	//string
					if($_SESSION['onetime_seats'] > 0)
					{
						$rgExp = explode('/', $_SESSION['next_charge']);
						if($rgExp[0] < 10 && strlen($rgExp[0]) == 1)
						{
							$rgExp[0] = '0'.$rgExp[0];
						}
						if($rgExp[1] < 10 && strlen($rgExp[1]) == 1)
						{
							$rgExp[1] = '0'.$rgExp[1];
						}
						$exp = date('F j, Y', strtotime($rgExp[2].$rgExp[0].$rgExp[1]));
					}
	        $sLastPayment = date("m/d/Y");																							//string
	        $sAttention = $_SESSION['sCafeOwner']; 																		//string
	        //ignore //$sPromoExpiration = $_SESSION['sPromoExpiration']; 						//string
			  
class accountRecord {
			function accountRecord(){
	      }
				}
				
				$provisionInfo = array();
				
				$accountRecord = new accountRecord;
				 	//$accountRecord->nAccountId = $nAccountId;
	        //$accountRecord->nVttId = $nVttId;																						//int
	        $accountRecord->sType = "Cafe";																								//string
	        //$accountRecord->sStatus = $sStatus;																					//string
	        $accountRecord->sEmail = $sEmail;																							//string
	        //$accountRecord->sCafeAccountId = $sCafeAccountId;														//string
	        $accountRecord->nConcurrentSteamConnections = 0;		//int
	        $provisionInfo['seats'] = $nConcurrentSteamConnections;
	        //$accountRecord->bAuthenticated = $bAuthenticated;														//boolean
	        //$accountRecord->bAdministrator = $bAdministrator;														//boolean
	        //$accountRecord->nBetaSeats = $nBetaSeats;																		//int
	        $accountRecord->sCafeName = $sCafeName;																				//string
	        $accountRecord->sCafeOwner = $sCafeOwner;																			//string
	        //$accountRecord->dPasswordLastChanged = $dPasswordLastChanged;								//dateTime
	        $accountRecord->sAddress1 = $sAddress1;																				//string
	        $accountRecord->sAddress2 = $sAddress2;																				//string
	        $accountRecord->sCity = $sCity;																								//string
	        $accountRecord->sState = $sState;																							//string
	        $accountRecord->sCountry = $sCountry;																					//string
	        $accountRecord->sPostalCode = $sPostalCode;																		//string
	        $accountRecord->sPhone = $sPhone;																							//string
	        //$accountRecord->nEnabled = $nEnabled;																				//int
	        $accountRecord->sLicenseVersion = $sLicenseVersion;														//string
	        $accountRecord->nDirectory = $nDirectory;																			//int
	        if($sURL != '')
	        {
	        	if(strpos($sURL, 'http://') !== 0)
	        	{
	        		$sURL = 'http://' . $sURL;
						}
					}
	        $accountRecord->sURL = $sURL;																									//string
	        //$accountRecord->srepAccountID = $srepAccountID;															//string
	        //$accountRecord->sOwnerAccountID = $sOwnerAccountID;													//string
//	        if ($_SESSION['onetime_seats'] > 0){
//	        $accountRecord->sAccountExpiration = $sNextPayment;														//string
//	        } else {
	        $accountRecord->sAccountExpiration = '';														//string
//	        }
	        $accountRecord->nRemainingTime = 0;															//int
					$provisionInfo['time'] = $nRemainingTime;
	        $accountRecord->nBillType = $nBillType;																				//int
	        $accountRecord->sBillAddress1 = $sBillAddress1;																//string
	        $accountRecord->sBillAddress2 = $sBillAddress2;																//string
	        $accountRecord->sBillCity = $sBillCity;																				//string
	        $accountRecord->sBillState = $sBillState;																			//string
	        $accountRecord->sBillCountry = $sBillCountry;																	//string
	        $accountRecord->sBillPostalCode = $sBillPostalCode;														//string
	        $accountRecord->sContactEmail = $sContactEmail;																//string
	        $accountRecord->sContactPhone = $sContactPhone;																//string
	        $accountRecord->sContactAltPhone = $sContactAltPhone;													//string
	        $accountRecord->sContactFax = $sContactFax;																		//string
	        $accountRecord->sTechContactName = $sTechContactName;													//string
	        $accountRecord->sTechContactEmail = $sTechContactEmail;												//string
	        $accountRecord->sTechContactPhone = $sTechContactPhone;												//string
	        $accountRecord->sTechContactAltPhone = $sTechContactAltPhone;									//string
	        $accountRecord->sTechContactFax = $sTechContactFax;														//string
	        $accountRecord->sWireTransfer = "false";																			//string
	        $accountRecord->sNameOnCard = $sNameOnCard;																		//string
	        $accountRecord->sCardType = $sCardType;																				//string
	        $accountRecord->sCardNumber = $sCardNumber;																		//string
	        $accountRecord->sCardExpiration = $sCardExpiration;														//string
	        $accountRecord->sPayPal = "false";																						//string
	        $accountRecord->sOther = "false";																							//string
	        $accountRecord->sRecurringFrequency = $sRecurringFrequency;										//string
					$provisionInfo['recurFrequency'] = $sRecurringFrequency;

	        $accountRecord->dblRecurringAmount = 0;											//double
	        
	        $accountRecord->sNextPayment = $sNextPayment;																	//string
	        $accountRecord->sLastPayment = $sLastPayment;																//string
	        $accountRecord->sAttention = $sAttention; 																		//string
				
				$dblOneTimeAmount = $_SESSION['charge_today'];
				$provisionInfo['todaysCharge'] = $_SESSION['charge_today'];
				
				$recurDesc = false;
				$sPaymentDescription = false;
				if($nConcurrentSteamConnections > 0)
				{
					//have to split it up until we can do true seats + time, until then it's just seats OR time.
					//WEEK MONT QTER SMYR YEAR
					if($sRecurringFrequency == "YEAR")
					{
						$recurDesc = "annually";
					}
					elseif($sRecurringFrequency == "SMYR")
					{
						$recurDesc = "semi-annually";
					}
					elseif($sRecurringFrequency == "QTER")
					{
						$recurDesc = "quarterly";
					}
					elseif($sRecurringFrequency == "MONT")
					{
						$recurDesc = "monthly";
					}
					elseif($sRecurringFrequency == "WEEK")
					{
						$recurDesc = "weekly";
					}
					$sPaymentDescription = $nConcurrentSteamConnections.' seats, billed '.$recurDesc;
				}
				else
				{
					$sPaymentDescription = (round($nRemainingTime / 60, 2)).' hours';
				}
				if($nConcurrentSteamConnections > 0 && $_SESSION['onetime_seats'] > 0)
				{
					$sPaymentDescription = $nConcurrentSteamConnections . ' seats for ' . $_SESSION['onetime_months'] . ' months, expiring '.$exp;
				}
				$provisionInfo['paymentDescription'] = $sPaymentDescription;
				
				//$sPaymentDescription = $nRemainingTime.' hours and '.$nConcurrentSteamConnections.' seats '.$recurringtext;
				$sCCV2 = $_SESSION['CCV'];
				$sPassword = $_SESSION['sPassword'];
				//$sPassword = mt_rand(0,10000000);
				
				// Valve's save step created the account in C3 over SOAP, mirrored it
				// into its MSSQL database and opened a NetSuite customer for billing.
				// None of those exist on an emulator. AddCafe now files the request
				// in ccafe_registration (Admin > Cafe Management > Cafe Signup
				// Requests) and opens the café account in the CMS database in one
				// step, so the café ID shown below logs in, once
				// approved if signups need approval. Card
				// details are deliberately not stored.
				// (The duplicate-account check went with C3; the block is kept so
				// the "account already exists" branch below still pairs with it.)
				$check = 0;
				if ( $check <= 0 ) {
				$c3Success = false;
				$netsuiteSuccess = false;
				$netsuiteDupe = false;
				$c3accountID = '';
				$c3 = new C3_Wrapper();
				$accountRecord->nSeats = (int)$nConcurrentSteamConnections;
				$accountRecord->nMinutes = (int)$nRemainingTime;
				$created = $c3->AddCafe( $accountRecord, $dblOneTimeAmount, (string)$sPaymentDescription, '', (string)$sPassword );
				$user = is_object( $created ) ? $created : new stdClass();
				$user->error = $c3->error;
				if ( is_object( $created ) && !empty( $created->sCafeAccountId ) )
				{
					$c3accountID = $created->sCafeAccountId;
					// The plan picked on page 1: seats, prepaid time or both.
					$c3->SetProvision( $c3accountID, (int)$nConcurrentSteamConnections, (int)$nRemainingTime, (int)$nBillType );
					if ( !empty( $created->sGeneratedPassword ) )
					{
						$sPassword = $created->sGeneratedPassword;
					}
					$c3Success = true;
					$netsuiteSuccess = true;
				}
				$allErrors = $user->error;
				
				
				
				

//				echo "user-error: ".$user->error."\nuser-sMessage: ".$user->sMessage."\n\n\n\n\n\n-->";
//				die();
								
				if (!$c3Success || !$netsuiteSuccess)
				{
					// The original wrote the whole account record -- password
					// included -- to errors/signup/*.html under the web root.
					// The reason is shown on the page instead.
					if($netsuiteDupe)
					{
						?>
				<br /><br />
				<h1>Sorry!</h1>
				<b><p>It appears we already have an account with similar information in our system. This is usually because you signed up with us in the past
				or are trying to buy more time for an existing caf&eacute;.<br /><br />
				Please contact the Valve Cyber Caf&eacute; Team at <a href="mailto:cybercafes@valvesoftware.com">cybercafes@valvesoftware.com</a> for support
				with this issue.</p>
				<p>Sorry for the inconvenience!</p></b>
						<?php
					}
					else
					{

						?>
				<br /><br />
				<h1>Sorry!</h1>
				<b><p>There was an error creating your account<?php if ( $user->error !== '' ) { echo ': ' . htmlspecialchars( (string)$user->error ); } ?></p>
				<p>Please go back through the form and try again. If you see this error again, please mail 
				the Valve Cyber Caf&eacute; Team at <a href="mailto:cybercafes@valvesoftware.com">cybercafes@valvesoftware.com</a>.</p>
				<p>Sorry for the inconvenience!</p></b>
				<br />
						<?php
					}
				
				} else {
				?>
				<br /><br />
				<?php $waiting = $user->sStatus === 'Pending'; // an administrator has to accept it first ?>
				<h1><?= $waiting ? 'Thank you!' : 'Congratulations!'; ?></h1>
				<p><?= $waiting ? 'Your request to join the Valve Cyber Caf&eacute; Program has been received and is waiting for approval.' : 'Thank you for joining the Valve Cyber Caf&eacute; Program!'; ?></p>
				<?php
				
				//prepare login service
				$sAccountIdIn = $user->sCafeAccountId;
				$_SESSION['sAccountIdIn'] = $sAccountIdIn;
				$shown_email = (string)$_SESSION['sContactEmail'];
				// The signup is finished: don't keep the password (or the rest
				// of the form) in the session any longer than needed.
				foreach ( array( 'sPassword', 'CardNumber', 'CCV' ) as $k )
				{
					unset( $_SESSION[ $k ] );
				}
				
				?>
				<p>Your Caf&eacute; ID is: <b><?= htmlspecialchars( $c3accountID ); ?></b></p>
				<?php if ( !empty( $created->sGeneratedPassword ) ) { ?>
				<p>Your Caf&eacute; Password is: <b><?= htmlspecialchars( $sPassword ); ?></b> (you will be asked to change it when you first log in)</p>
				<?php } else { ?>
				<p>Your Caf&eacute; Password is the one you chose on the Billing page.</p>
				<?php } ?>
				<p>Your Caf&eacute; email address is: <?= htmlspecialchars( $shown_email ); ?></p>
				
				<p><b>Please write down your Caf&eacute; ID: you will need it with your password to log in to the caf&eacute; site.</b></p>
				
				<?php if ( $waiting ) { ?>
				<p>You will be able to log in as soon as your sign-up has been approved.</p>
				<?php } else { ?>
				<p>Your account is ready. Click Continue to log in to your Steam for Caf&eacute;s Account and set up your PCs.</p>
				<?php } ?>
				
				<br />
				<table width="675" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td align="left" valign="top"><a href="index.php?area=cafe/loggedOut&_event=logout">Log-out</a></td>
						<td align="right" valign="top"><input type="hidden" name="change" id="change"><input onclick="needToConfirm = false;window.location = 'index.php?area=cafe/<?= $waiting ? 'cafeHome' : 'cafeLogin'; ?>';" type="image" class="tableButtonText" src="img/continue2.gif" value="Continue" alt="Continue" name="submit" title="Continue" onclick="needToConfirm = false;"></td>
					</tr>
				</table>
				<br />
				<?php
				}
				$print_diags = 0;
				if ($print_diags == 1)
				{
					echo "<hr><font color=red><b>Diagnostics</b></font>";
					echo "<br><br>returned object (This is what C3 reports back)<Br>";
					foreach($user AS $key => $value){
						echo $key.'=>'.$value.'<br>';
				   }
					//echo "session diagnostics<br>";
					//foreach($_SESSION AS $key => $value){
					//	echo $key.'=>'.$value.'<br>';
				  // }
				   
					echo "<br><br>sent object (This is what we're sending to C3)<Br>";
					foreach($accountRecord AS $key => $value){
						echo $key.'=>'.$value.'<br>';
				   }
				   echo "<br>";
				   echo "dblOneTimeAmount=>".$dblOneTimeAmount."<br>";
					 echo "sPaymentDescription=>".$sPaymentDescription."<br>";
					 echo "sCCV2=>".$sCCV2."<br>";
					 echo "sPassword=>".$sPassword."<br>";
				}
			} 
			else
			{
				//account already exists
				?>
<!--				<p>It appears that you have already signed up for our Cafe Program, if you wish to make changes to your account please login <a href="index.php?area=cafe/cafeLogin">here</a>. If you do not remember your Cafe ID or password then please go <a href="index.php?area=cafe/loginInfo">here</a></p>

				<br />
				<table width="675" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td align="left" valign="top"></td>
						<td align="right" valign="top"><input type="hidden" name="change" id="change"><input onclick="needToConfirm = false;window.location = 'index.php?area=cafe/cafeLogin';" type="image" class="tableButtonText" src="img/continue2.gif" value="Continue" alt="Continue" name="submit" title="Continue" onclick="needToConfirm = false;"></td>
					</tr>
				</table>
				<br /> -->
				<?php
			
		}
			
	}
						?>
				<!--// %pricing_info% //-->
<?php
} else {
	echo $rep_info;
}
} else {
	echo "<p>We encountered a problem with your session, please refresh this page to try again. If you continue to see this message then session cookies may be disabled, in order to access our signup forms session cookies are required.</p>";
}
?>
<center><span style="font-family:verdana; font-size:10px;">If you experience any technical difficulties with the sign up form, please email <a href="mailto:cybercafes@valvesoftware.com">cybercafes@valvesoftware.com</a></span></center>
</div>
</div>
<!-- End Left Collumn Content -->

</div>
<br clear="left" />

</div>
<div class="footer" align="center">
<table width="706px"  border="0" cellpadding="0" cellspacing="0" background="img/img_footer_bg.jpg">
	<tr>
  	<td width="12" height="73" background="img/img_footer_l.jpg">&nbsp;</td>
  	<td width="110" align="center"><a href="http://www.valvesoftware.com"><img src="img/logo_valve_footer.jpg" alt="link: Valve Software" width="92" height="26" border="0" /></a></td>
  	<td><div class="legal">&copy; 2006 Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries.<br />
    <a href="http://www.valvesoftware.com/privacy.htm"> Privacy Policy.</a> <a href="http://www.valvesoftware.com/legal.htm">Legal.</a> <a href="http://www.steampowered.com/index.php?area=subscriber_agreement">Steam Subscriber Agreement.</a></div></td>
  	<td width="14" height="73" background="img/img_footer_r.jpg">&nbsp;</td>
	</tr>
</table>
</div>
<br />
</center>
</body>
</html>
<?php } ?>
