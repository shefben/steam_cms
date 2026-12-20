<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
if ( $user->bAuthenticated )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
} else {
	$DISPLAY[ 'content' ] = file_get_contents( 'includes/cafe/cafeHome.html' );
	$DISPLAY[ 'title' ] = "Home - Valve Cyber Caf&eacute; Program";
	$c3 = new C3_Wrapper();
	//Get countries for directory
	$GetDirectoryCountries = $c3->GetDirectoryCountries();
	if (is_object($GetDirectoryCountries) && isset($GetDirectoryCountries->diffgram) && isset($GetDirectoryCountries->diffgram->NewDataSet)) {
		$GetDirectoryCountries = $GetDirectoryCountries->diffgram->NewDataSet;
	} else {
		$GetDirectoryCountries = array();
	}
	$directory_country_listing = '<select name="sCountry" class="formTextInput" onchange="window.location.href=this.value;" style="position: relative; left: -15px;">';
	$directory_country_listing .= '<option>--Select Country--</option>';
	foreach ( $GetDirectoryCountries as $GetDirectoryCountry )
		{
			$directory_country_listing .= ' <option ';
			if (strtoupper(trim((string)$GetDirectoryCountry->country)) == strtoupper(trim((string)$country))){
			$directory_country_listing .= ' selected ';
			}
			$directory_country_listing .= 'value="index.php?area=cafe/directory&country='.strtoupper((string)$GetDirectoryCountry->country).'">'.$GetDirectoryCountry->description.'</option>';	
		}
	$directory_country_listing .= "</select>";
	}
	$DISPLAY[ 'content' ] = preg_replace( "/%directory_country_listing%/", $directory_country_listing, $DISPLAY[ 'content' ] );
?>