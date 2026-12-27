<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
function shortenstr($limit, $var){
		$varlength = strlen($var); // count number of characters 
		if ($varlength > $limit) { // if character number if more than character limit 
		$var = substr($var,0,$limit); // display string up to character limit, add dots 
		}
		return $var;
}
if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
} elseif ( $user->bAuthenticated ) {
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
}
	$DISPLAY['content'] = file_get_contents('includes/cafe/directory.html');
	$DISPLAY['title'] = "Caf&eacute; Directory - Valve Cyber Caf&eacute; Program";
$c3 = new C3_Wrapper();
//get cafe directory countries
$GetDirectoryCountries = $c3->GetDirectoryCountries();
$GetDirectoryCountries = $GetDirectoryCountries->diffgram->NewDataSet;
$directory_country_listing .= '<select name="sCountry" class="formTextInput" onchange="window.location.href=this.value;">';
$directory_country_listing .= '<option value="index.php?area=cafe/directory">--Select Country--</option>';
foreach ( $GetDirectoryCountries as $GetDirectoryCountry )
	{
		$directory_country_listing .= ' <option ';
		if (strtoupper(trim((string)$GetDirectoryCountry->country)) == strtoupper(trim((string)$country))){
		$directory_country_listing .= ' selected ';
		$country_name = $GetDirectoryCountry->description;
		}
		$directory_country_listing .= 'value="index.php?area=cafe/directory&country='.strtoupper($GetDirectoryCountry->country).'">'.$GetDirectoryCountry->description.'</option>';	
	}
$directory_country_listing .= "</select>";
//now get cafe directory states/provinces for selected country
$GetDirectoryStates = $c3->GetDirectoryStates( $country );
$GetDirectoryStates = $GetDirectoryStates->diffgram->NewDataSet;
//if ($GetDirectoryStates){
$directory_listings .= '<ul><ul>';
$directory_listings_states .= '<select name="sState" class="formTextInput" onchange="window.location.href=this.value;">';
$directory_listings_states .= '<option value="index.php?area=cafe/directory&country='.$country.'">--Select State/Province--</option>';
$directory_listings_states .= '<option value="index.php?area=cafe/directory&country='.$country.'">SHOW ALL</option>';
$directory_listings_states .= '<option value="index.php?area=cafe/directory&country='.$country.'&state=UNSPECIFIED">UNSPECIFIED</option>';
if ($GetDirectoryStates){
foreach ( $GetDirectoryStates as $GetDirectoryState )
	{
		$directory_listings_states .= ' <option ';
		if (strtoupper(trim($GetDirectoryState->state)) == strtoupper(trim($state))){
		$directory_listings_states .= ' selected ';
		}
		//hard code in US State names
		if ($country == "US"){
			if (strtoupper($GetDirectoryState->state) == "AL") { $state_name = "Alabama"; }
			if (strtoupper($GetDirectoryState->state) == "AK") { $state_name = "Alaska"; }
			if (strtoupper($GetDirectoryState->state) == "AS") { $state_name = "American Samoa"; }
			if (strtoupper($GetDirectoryState->state) == "AZ") { $state_name = "Arizona"; }
			if (strtoupper($GetDirectoryState->state) == "AR") { $state_name = "Arkansas"; }
			if (strtoupper($GetDirectoryState->state) == "CA") { $state_name = "California"; }
			if (strtoupper($GetDirectoryState->state) == "CO") { $state_name = "Colorado"; }
			if (strtoupper($GetDirectoryState->state) == "CT") { $state_name = "Connecticut"; }
			if (strtoupper($GetDirectoryState->state) == "DE") { $state_name = "Delaware"; }
			if (strtoupper($GetDirectoryState->state) == "DC") { $state_name = "Dist. of Columbia"; }
			if (strtoupper($GetDirectoryState->state) == "FL") { $state_name = "Florida"; }
			if (strtoupper($GetDirectoryState->state) == "GA") { $state_name = "Georgia"; }
			if (strtoupper($GetDirectoryState->state) == "GU") { $state_name = "Guam"; }
			if (strtoupper($GetDirectoryState->state) == "HI") { $state_name = "Hawaii"; }
			if (strtoupper($GetDirectoryState->state) == "ID") { $state_name = "Idaho"; }
			if (strtoupper($GetDirectoryState->state) == "IL") { $state_name = "Illinois"; }
			if (strtoupper($GetDirectoryState->state) == "IN") { $state_name = "Indiana"; }
			if (strtoupper($GetDirectoryState->state) == "IA") { $state_name = "Iowa"; }
			if (strtoupper($GetDirectoryState->state) == "KS") { $state_name = "Kansas"; }
			if (strtoupper($GetDirectoryState->state) == "KY") { $state_name = "Kentucky"; }
			if (strtoupper($GetDirectoryState->state) == "LA") { $state_name = "Louisiana"; }
			if (strtoupper($GetDirectoryState->state) == "ME") { $state_name = "Maine"; }
			if (strtoupper($GetDirectoryState->state) == "MD") { $state_name = "Maryland"; }
			if (strtoupper($GetDirectoryState->state) == "MH") { $state_name = "Marshall Islands"; }
			if (strtoupper($GetDirectoryState->state) == "MA") { $state_name = "Massachusetts"; }
			if (strtoupper($GetDirectoryState->state) == "MI") { $state_name = "Michigan"; }
			if (strtoupper($GetDirectoryState->state) == "FM") { $state_name = "Micronesia"; }
			if (strtoupper($GetDirectoryState->state) == "MN") { $state_name = "Minnesota"; }
			if (strtoupper($GetDirectoryState->state) == "MS") { $state_name = "Mississippi"; }
			if (strtoupper($GetDirectoryState->state) == "MO") { $state_name = "Missouri"; }
			if (strtoupper($GetDirectoryState->state) == "MT") { $state_name = "Montana"; }
			if (strtoupper($GetDirectoryState->state) == "NE") { $state_name = "Nebraska"; }
			if (strtoupper($GetDirectoryState->state) == "NV") { $state_name = "Nevada"; }
			if (strtoupper($GetDirectoryState->state) == "NH") { $state_name = "New Hampshire"; }
			if (strtoupper($GetDirectoryState->state) == "NJ") { $state_name = "New Jersey"; }
			if (strtoupper($GetDirectoryState->state) == "NM") { $state_name = "New Mexico"; }
			if (strtoupper($GetDirectoryState->state) == "NY") { $state_name = "New York"; }
			if (strtoupper($GetDirectoryState->state) == "NC") { $state_name = "North Carolina"; }
			if (strtoupper($GetDirectoryState->state) == "ND") { $state_name = "North Dakota"; }
			if (strtoupper($GetDirectoryState->state) == "MP") { $state_name = "Northern Marianas"; }
			if (strtoupper($GetDirectoryState->state) == "OH") { $state_name = "Ohio"; }
			if (strtoupper($GetDirectoryState->state) == "OK") { $state_name = "Oklahoma"; } 
			if (strtoupper($GetDirectoryState->state) == "OR") { $state_name = "Oregon"; }
			if (strtoupper($GetDirectoryState->state) == "PW") { $state_name = "Palau"; }
			if (strtoupper($GetDirectoryState->state) == "PA") { $state_name = "Pennsylvania"; }
			if (strtoupper($GetDirectoryState->state) == "PR") { $state_name = "Puerto Rico"; }
			if (strtoupper($GetDirectoryState->state) == "RI") { $state_name = "Rhode Island"; }
			if (strtoupper($GetDirectoryState->state) == "SC") { $state_name = "South Carolina"; }
			if (strtoupper($GetDirectoryState->state) == "SD") { $state_name = "South Dakota"; }
			if (strtoupper($GetDirectoryState->state) == "TN") { $state_name = "Tennessee"; }
			if (strtoupper($GetDirectoryState->state) == "TX") { $state_name = "Texas"; }
			if (strtoupper($GetDirectoryState->state) == "UT") { $state_name = "Utah"; }
			if (strtoupper($GetDirectoryState->state) == "VT") { $state_name = "Vermont"; }
			if (strtoupper($GetDirectoryState->state) == "VA") { $state_name = "Virginia"; }
			if (strtoupper($GetDirectoryState->state) == "VI") { $state_name = "Virgin Islands"; }
			if (strtoupper($GetDirectoryState->state) == "WA") { $state_name = "Washington"; }
			if (strtoupper($GetDirectoryState->state) == "WV") { $state_name = "West Virginia"; }
			if (strtoupper($GetDirectoryState->state) == "WI") { $state_name = "Wisconsin"; }
			if (strtoupper($GetDirectoryState->state) == "WY") { $state_name = "Wyoming"; }
		} else {
		$state_name = strtoupper($GetDirectoryState->state);
		}
		$directory_listings_states .= 'value="index.php?area=cafe/directory&country='.$country.'&state='.strtoupper($GetDirectoryState->state).'">'.$state_name.'</option>';	
		//display state names
		if (!$state){
		$GetDirectoryForState = $c3->GetDirectoryForState( $GetDirectoryState->state, $country );
		$GetDirectoryForState = $GetDirectoryForState->diffgram->NewDataSet;
		$directory_listings .=	'<a name="'.$GetDirectoryState->state.'"><font class="h6_NoMargin" style="color:#BFBA50;">'.$state_name.'</font></a><br>';
		$directory_listings .= '<table cellpadding="0" cellspacing="0" border="0" width="500">';
		$directory_listings .= '<ul>';
		$cafe_cities = array();
		foreach ( $GetDirectoryForState as $GetDirectoryForStateCafe )
			{	
				$cafe_cities[] = $GetDirectoryForStateCafe->City;
			}
			$unique_cities = array_unique($cafe_cities);
			foreach ( $unique_cities as $key => $value )
			{
				$directory_listings .= '<tr><td>';
				$directory_listings .= '<font class="h7_NoMargin" style="color:#BFBA50;">'.$value.'</font>';
				$directory_listings .= '</tr></td>';
		foreach ( $GetDirectoryForState as $GetDirectoryForStateCafe )
			{	
				if ($value == $GetDirectoryForStateCafe->City){
					$directory_listings .= '<tr><td>';
				if ($GetDirectoryForStateCafe->phone){
					//trim out ( ) - and spaces
					$standard_phone = preg_replace('/ /', '.', $GetDirectoryForStateCafe->phone);
					$standard_phone = preg_replace('/-/', '.', $standard_phone);
					$standard_phone = preg_replace('/\(/', '', $standard_phone);
					$standard_phone = preg_replace('/\)/', '.', $standard_phone);
					$standard_phone = preg_replace('/\.\./', '.', $standard_phone);
					$standard_phone = strtoupper($standard_phone);
				$cafe_phone = '<span style="font-size: 10px; color: #999999;" title="phone number"><font face="wingdings">(</font> '.$standard_phone.'</span>';
				}
				if ($GetDirectoryForStateCafe->url){
					$pattern = "/http:\/\//";
					$replacement = "";
					$cafe_url = preg_replace($pattern, $replacement, $GetDirectoryForStateCafe->url);
					$directory_listings .=	'<a href="http://'.$cafe_url.'" class="h7_NoMargin" target="_blank">'.trim(shortenstr(40, $GetDirectoryForStateCafe->CafeName)).'</a> '.$cafe_phone.'<br>';
				} else {
					$directory_listings .=	'<font class="h7_NoMargin">'.trim(shortenstr(40, $GetDirectoryForStateCafe->CafeName)).' '.$cafe_phone.'</font><br>';
				}
				if ($GetDirectoryForStateCafe->Address1){
				$directory_listings .= $GetDirectoryForStateCafe->Address1.'<br>';
				}
				if ($GetDirectoryForStateCafe->Address2){
					$directory_listings .= $GetDirectoryForStateCafe->Address2.'<br>';
				}
				if ($GetDirectoryForStateCafe->City){
				$directory_listings .=	$GetDirectoryForStateCafe->City;
				}
				if ($GetDirectoryForStateCafe->City && $GetDirectoryForStateCafe->State){
				$directory_listings .=	', ';
				}
				if ($GetDirectoryForStateCafe->State){
				$directory_listings .=	$GetDirectoryForStateCafe->State;
				}
				if ($GetDirectoryForStateCafe->State || $GetDirectoryForStateCafe->City){
				$directory_listings .=	'<br>';
				}
				if ($GetDirectoryForStateCafe->postalCode){
				$directory_listings .=	$GetDirectoryForStateCafe->postalCode;
				}
				if ($GetDirectoryForStateCafe->postalCode && $GetDirectoryForStateCafe->country){
				$directory_listings .=	' ';
				}
				if ($GetDirectoryForStateCafe->country){
				$directory_listings .=	$GetDirectoryForStateCafe->country;
				}
				if ($GetDirectoryForStateCafe->postalCode || $GetDirectoryForStateCafe->country){
				$directory_listings .=	'<br>';
				}
				$directory_listings .=	'<br>';
				if ($GetDirectoryForStateCafe->logo){ 
				$directory_listings .= '</td><td width="110" valign="center" align="center">';
				$directory_listings .= '<img src="'.$GetDirectoryForStateCafe->logo.'">';
				}
				
				$directory_listings .= '</td></tr>';
			}
		}
		}
			$directory_listings .= '</ul>';
			$directory_listings .= '</table>';
		}
		$state_listing .=	'<a href="index.php?area=cafe/directory&country='.$country.'#'.$GetDirectoryState->state.'"><font class="textTight_NoMargin">'.$GetDirectoryState->state.'</font></a><br>';
	}
	}
	//now get the cafes with unspecified states
	if (!$state){
		//unspecified
		if ($state_name){
	$directory_listings .=	'<a name="UNSPECIFIED"><font class="h7_NoMargin" style="color:#BFBA50;">NO STATE/PROVINCE SPECIFIED</font></a><br>';
		}
		$GetDirectoryForState = $c3->GetDirectoryForState( $null_state, $country );
		$GetDirectoryForState = $GetDirectoryForState->diffgram->NewDataSet;
		if ($GetDirectoryForState){
			$directory_listings .= '<table cellpadding="0" cellspacing="0" border="0" width="500">';
			$directory_listings .= '<ul>';
		foreach ( $GetDirectoryForState as $GetDirectoryForStateCafe )
			{	
				$cafe_cities[] = $GetDirectoryForStateCafe->City;
			}
			$unique_cities = array_unique($cafe_cities);
			foreach ( $unique_cities as $key => $value )
			{
				$directory_listings .= '<tr><td>';
				$directory_listings .= '<font class="h7_NoMargin" style="color:#BFBA50;">'.$value.'</font>';
				$directory_listings .= '</tr></td>';
		foreach ( $GetDirectoryForState as $GetDirectoryForStateCafe )
			{
				if ($value == $GetDirectoryForStateCafe->City){
					$directory_listings .= '<tr><td>';
				if ($GetDirectoryForStateCafe->phone){

					//trim out ( ) - and spaces
					$standard_phone = preg_replace('/ /', '.', $GetDirectoryForStateCafe->phone);
					$standard_phone = preg_replace('/-/', '.', $standard_phone);
					$standard_phone = preg_replace('/\(/', '', $standard_phone);
					$standard_phone = preg_replace('/\)/', '.', $standard_phone);
					$standard_phone = preg_replace('/\.\./', '.', $standard_phone);
					$standard_phone = strtoupper($standard_phone);
					
				$cafe_phone = '<span style="font-size: 10px; color: #999999;" title="phone number"><font face="wingdings">(</font> '.$standard_phone.'</span>';
				}
				if ($GetDirectoryForStateCafe->url){
					$pattern = "/http:\/\//";
					$replacement = "";
					$cafe_url = preg_replace($pattern, $replacement, $GetDirectoryForStateCafe->url);
					$directory_listings .=	'<a href="http://'.$cafe_url.'" class="h7_NoMargin" target="_blank">'.trim(shortenstr(40, $GetDirectoryForStateCafe->CafeName)).'</a> '.$cafe_phone.'<br>';
				} else {
					$directory_listings .=	'<font class="h7_NoMargin">'.trim(shortenstr(40, $GetDirectoryForStateCafe->CafeName)).' '.$cafe_phone.'</font><br>';
				}
				if ($GetDirectoryForStateCafe->Address1){
				$directory_listings .= $GetDirectoryForStateCafe->Address1.'<br>';
				}
				if ($GetDirectoryForStateCafe->Address2){
					$directory_listings .= $GetDirectoryForStateCafe->Address2.'<br>';
				}
				if ($GetDirectoryForStateCafe->City){
				$directory_listings .=	$GetDirectoryForStateCafe->City;
				}
				if ($GetDirectoryForStateCafe->City && $GetDirectoryForStateCafe->State){
				$directory_listings .=	', ';
				}
				if ($GetDirectoryForStateCafe->State){
				$directory_listings .=	$GetDirectoryForStateCafe->State;
				}
				if ($GetDirectoryForStateCafe->State || $GetDirectoryForStateCafe->City){
				$directory_listings .=	'<br>';
				}
				if ($GetDirectoryForStateCafe->postalCode){
				$directory_listings .=	$GetDirectoryForStateCafe->postalCode;
				}
				if ($GetDirectoryForStateCafe->postalCode && $GetDirectoryForStateCafe->country){
				$directory_listings .=	' ';
				}
				if ($GetDirectoryForStateCafe->country){
				$directory_listings .=	$GetDirectoryForStateCafe->country;
				}
				if ($GetDirectoryForStateCafe->postalCode || $GetDirectoryForStateCafe->country){
				$directory_listings .=	'<br>';
				}
				$directory_listings .=	'<br>';
				
				if ($GetDirectoryForStateCafe->logo){ 
				$directory_listings .= '</td><td width="110" valign="center" align="center">';
				$directory_listings .= '<img src="'.$GetDirectoryForStateCafe->logo.'">';
				}
				
				$directory_listings .= '</td></tr>';
			}
		}
		}
			$directory_listings .= '</ul>';
			$directory_listings .= '</table>';
		}
	}
	$state_listing .=	'<a href="index.php?area=cafe/directory&country='.$country.'#UNSPECIFIED"><font class="textTight_NoMargin">Unspecified</font></a><br>';
	
$directory_listings_states .= "</select>";
if ($GetDirectoryStates){
foreach ( $GetDirectoryStates as $GetDirectoryState )
	{
		$directory_state_listing .= '<a href="#UNSPECIFIED">Unspecified</a><br>';
		$directory_state_listing .= '<a href="#'.strtoupper($GetDirectoryState->state).'">'.strtoupper($GetDirectoryState->state).'</a><br>';
		//now get cafe list for the state
	}
	}
		if ($state){
			if ($state == "UNSPECIFIED"){
				$state = "";
			}
		$GetDirectoryForState = $c3->GetDirectoryForState( $state, $country );
		$GetDirectoryForState = $GetDirectoryForState->diffgram->NewDataSet;
		if ($GetDirectoryForState){
		$directory_listings .= '<table cellpadding="0" cellspacing="0" border="0" width="500">';
		$directory_listings .= '<ul>';
		foreach ( $GetDirectoryForState as $GetDirectoryForStateCafe )
			{	
				$cafe_cities[] = $GetDirectoryForStateCafe->City;
			}
			$unique_cities = array_unique($cafe_cities);
			foreach ( $unique_cities as $key => $value )
			{
				$directory_listings .= '<tr><td>';
				$directory_listings .= '<font class="h7_NoMargin" style="color:#BFBA50;">'.$value.'</font>';
				$directory_listings .= '</tr></td>';
		foreach ( $GetDirectoryForState as $GetDirectoryForStateCafe )
			{
				if ($value == $GetDirectoryForStateCafe->City){
				$directory_listings .= '<tr><td>';
				if ($GetDirectoryForStateCafe->phone){

					//trim out ( ) - and spaces
					$standard_phone = preg_replace('/ /', '.', $GetDirectoryForStateCafe->phone);
					$standard_phone = preg_replace('/-/', '.', $standard_phone);
					$standard_phone = preg_replace('/\(/', '', $standard_phone);
					$standard_phone = preg_replace('/\)/', '.', $standard_phone);
					$standard_phone = preg_replace('/\.\./', '.', $standard_phone);
					$standard_phone = strtoupper($standard_phone);
					
				$cafe_phone = '<span style="font-size: 10px; color: #999999;" title="phone number"><font face="wingdings">(</font> '.$standard_phone.'</span>';
				}
				
				if ($GetDirectoryForStateCafe->url){
					$pattern = "/http:\/\//";
					$replacement = "";
					$cafe_url = preg_replace($pattern, $replacement, $GetDirectoryForStateCafe->url);
					$directory_listings .=	'<a href="http://'.$cafe_url.'" class="h7_NoMargin" target="_blank">'.trim(shortenstr(40, $GetDirectoryForStateCafe->CafeName)).'</a> '.$cafe_phone.'<br>';
				} else {
					$directory_listings .=	'<font class="h7_NoMargin">'.trim(shortenstr(40, $GetDirectoryForStateCafe->CafeName)).' '.$cafe_phone.'</font><br>';
				}
				if ($GetDirectoryForStateCafe->Address1){
				$directory_listings .= $GetDirectoryForStateCafe->Address1.'<br>';
				}
				if ($GetDirectoryForStateCafe->Address2){
					$directory_listings .= $GetDirectoryForStateCafe->Address2.'<br>';
				}
				if ($GetDirectoryForStateCafe->City){
				$directory_listings .=	$GetDirectoryForStateCafe->City;
				}
				if ($GetDirectoryForStateCafe->City && $GetDirectoryForStateCafe->State){
				$directory_listings .=	', ';
				}
				if ($GetDirectoryForStateCafe->State){
				$directory_listings .=	$GetDirectoryForStateCafe->State;
				}
				if ($GetDirectoryForStateCafe->State || $GetDirectoryForStateCafe->City){
				$directory_listings .=	'<br>';
				}
				if ($GetDirectoryForStateCafe->postalCode){
				$directory_listings .=	$GetDirectoryForStateCafe->postalCode;
				}
				if ($GetDirectoryForStateCafe->postalCode && $GetDirectoryForStateCafe->country){
				$directory_listings .=	' ';
				}
				if ($GetDirectoryForStateCafe->country){
				$directory_listings .=	$GetDirectoryForStateCafe->country;
				}
				if ($GetDirectoryForStateCafe->postalCode || $GetDirectoryForStateCafe->country){
				$directory_listings .=	'<br>';
				}
				$directory_listings .=	'<br>';
				
				if ($GetDirectoryForStateCafe->logo){
				$directory_listings .= '</td><td width="110" valign="center" align="center">';
				$directory_listings .= '<img src="'.$GetDirectoryForStateCafe->logo.'">';
				}
				
				$directory_listings .= '</td></tr>';
			}
		}
		}
			$directory_listings .= '</ul>';
	$directory_listings .= '</ul></ul>';
	$directory_listings .= '</table>';
} else {
	$directory_listings .= 'There are no cafes listed for this State/Province.';
}
}
$c3 = new C3_Wrapper();
//Get countries
	
	if (!$country){
	$GetDirectoryCountries = $c3->GetDirectoryCountries();
	$GetDirectoryCountries = $GetDirectoryCountries->diffgram->NewDataSet;
	//clear it out
	$directory_listings = '<h1>Please select your country</h1><br>';
	$directory_listings .= '<table width="500" cellpadding="0" cellspacing="0" border="0">';
	$directory_listings .= '<tr>';
	$directory_listings .= '<td valign="top"><img src="img/_spacer.gif" height="1" width="25"></td>';
	$directory_listings .= '<td valign="top" class="textTight">';
	$count = 0;
	foreach ( $GetDirectoryCountries as $GetDirectoryCountry )
		{
			$count++;
			if ($count <= 25){
			$directory_listings .= '<a href="index.php?area=cafe/directory&country='.strtoupper(trim((string)$GetDirectoryCountry->country)).'">'.strtoupper(trim((string)$GetDirectoryCountry->description)).'</a><br>';
			}
		}
	$directory_listings .= '</td>';
	
	$directory_listings .= '<td valign="top" class="textTight">';
	$count = 0;
	foreach ( $GetDirectoryCountries as $GetDirectoryCountry )
		{
			$count++;
			if ($count >= 26){
			$directory_listings .= '<a href="index.php?area=cafe/directory&country='.strtoupper(trim((string)$GetDirectoryCountry->country)).'">'.strtoupper(trim((string)$GetDirectoryCountry->description)).'</a><br>';
			}
			
		}
	$directory_listings .= '</td>';
	
	$directory_listings .= '</tr>';
	$directory_listings .= '</table>';
	}
	if ($state){
		if ($country == "US"){
			if (strtoupper($state) == "AL") { $state_name = "Alabama"; }
			if (strtoupper($state) == "AK") { $state_name = "Alaska"; }
			if (strtoupper($state) == "AS") { $state_name = "American Samoa"; }
			if (strtoupper($state) == "AZ") { $state_name = "Arizona"; }
			if (strtoupper($state) == "AR") { $state_name = "Arkansas"; }
			if (strtoupper($state) == "CA") { $state_name = "California"; }
			if (strtoupper($state) == "CO") { $state_name = "Colorado"; }
			if (strtoupper($state) == "CT") { $state_name = "Connecticut"; }
			if (strtoupper($state) == "DE") { $state_name = "Delaware"; }
			if (strtoupper($state) == "DC") { $state_name = "Dist. of Columbia"; }
			if (strtoupper($state) == "FL") { $state_name = "Florida"; }
			if (strtoupper($state) == "GA") { $state_name = "Georgia"; }
			if (strtoupper($state) == "GU") { $state_name = "Guam"; }
			if (strtoupper($state) == "HI") { $state_name = "Hawaii"; }
			if (strtoupper($state) == "ID") { $state_name = "Idaho"; }
			if (strtoupper($state) == "IL") { $state_name = "Illinois"; }
			if (strtoupper($state) == "IN") { $state_name = "Indiana"; }
			if (strtoupper($state) == "IA") { $state_name = "Iowa"; }
			if (strtoupper($state) == "KS") { $state_name = "Kansas"; }
			if (strtoupper($state) == "KY") { $state_name = "Kentucky"; }
			if (strtoupper($state) == "LA") { $state_name = "Louisiana"; }
			if (strtoupper($state) == "ME") { $state_name = "Maine"; }
			if (strtoupper($state) == "MD") { $state_name = "Maryland"; }
			if (strtoupper($state) == "MH") { $state_name = "Marshall Islands"; }
			if (strtoupper($state) == "MA") { $state_name = "Massachusetts"; }
			if (strtoupper($state) == "MI") { $state_name = "Michigan"; }
			if (strtoupper($state) == "FM") { $state_name = "Micronesia"; }
			if (strtoupper($state) == "MN") { $state_name = "Minnesota"; }
			if (strtoupper($state) == "MS") { $state_name = "Mississippi"; }
			if (strtoupper($state) == "MO") { $state_name = "Missouri"; }
			if (strtoupper($state) == "MT") { $state_name = "Montana"; }
			if (strtoupper($state) == "NE") { $state_name = "Nebraska"; }
			if (strtoupper($state) == "NV") { $state_name = "Nevada"; }
			if (strtoupper($state) == "NH") { $state_name = "New Hampshire"; }
			if (strtoupper($state) == "NJ") { $state_name = "New Jersey"; }
			if (strtoupper($state) == "NM") { $state_name = "New Mexico"; }
			if (strtoupper($state) == "NY") { $state_name = "New York"; }
			if (strtoupper($state) == "NC") { $state_name = "North Carolina"; }
			if (strtoupper($state) == "ND") { $state_name = "North Dakota"; }
			if (strtoupper($state) == "MP") { $state_name = "Northern Marianas"; }
			if (strtoupper($state) == "OH") { $state_name = "Ohio"; }
			if (strtoupper($state) == "OK") { $state_name = "Oklahoma"; } 
			if (strtoupper($state) == "OR") { $state_name = "Oregon"; }
			if (strtoupper($state) == "PW") { $state_name = "Palau"; }
			if (strtoupper($state) == "PA") { $state_name = "Pennsylvania"; }
			if (strtoupper($state) == "PR") { $state_name = "Puerto Rico"; }
			if (strtoupper($state) == "RI") { $state_name = "Rhode Island"; }
			if (strtoupper($state) == "SC") { $state_name = "South Carolina"; }
			if (strtoupper($state) == "SD") { $state_name = "South Dakota"; }
			if (strtoupper($state) == "TN") { $state_name = "Tennessee"; }
			if (strtoupper($state) == "TX") { $state_name = "Texas"; }
			if (strtoupper($state) == "UT") { $state_name = "Utah"; }
			if (strtoupper($state) == "VT") { $state_name = "Vermont"; }
			if (strtoupper($state) == "VA") { $state_name = "Virginia"; }
			if (strtoupper($state) == "VI") { $state_name = "Virgin Islands"; }
			if (strtoupper($state) == "WA") { $state_name = "Washington"; }
			if (strtoupper($state) == "WV") { $state_name = "West Virginia"; }
			if (strtoupper($state) == "WI") { $state_name = "Wisconsin"; }
			if (strtoupper($state) == "WY") { $state_name = "Wyoming"; }
		} else {
		$state_name = strtoupper($state);
		}
		$state_name_display = ":: ".cafe_html($state_name);
		}
	$DISPLAY[ 'content' ] = preg_replace( "/%directory_country_listing%/", (string)$directory_country_listing, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%directory_listings_states%/", (string)$directory_listings_states, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%country_name%/", (string)$country_name, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%state_name%/", (string)$state_name_display, $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%directory_listings%/", (string)$directory_listings, $DISPLAY[ 'content' ] );
?>