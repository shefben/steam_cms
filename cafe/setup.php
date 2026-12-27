<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
$DISPLAY[ 'reload' ] = "index.php?area=cafe/cafeManual";
if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/setupauthed.html');
	$DISPLAY['title'] = "Setup - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( $user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( $user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%content%/", file_get_contents('includes/cafe/setup.html'), $DISPLAY[ 'content' ] );
}

else // display the non-authed version of the page
{
	$DISPLAY[ 'content' ] = file_get_contents('includes/cafe/setupnotauthed.html');
	$DISPLAY[ 'content' ] = preg_replace( "/%content%/", file_get_contents('includes/cafe/setup.html'), $DISPLAY[ 'content' ] );
}
$c3 = new C3_Wrapper();
//get all countries in C3
$GetCountries = $c3->GetCountries( $sRepID );
$GetCountries = $GetCountries->diffgram->NewDataSet;
$locations .= '<select name="signup_country" class="formTextInput" onchange="window.location.href=this.value;">';
$locations .= '<option>--Select Country--</option>';
if ($GetCountries != NULL){
foreach ( $GetCountries as $GetCountry )
	{
		$locations .= " <option ";
		if ($GetCountry->code == $GetLocationDetail->sCountry){
			$locations .= " selected ";
		}
		$locations .= 'value="index.php?area=cafe/signup&country='.$GetCountry->code.'">'.$GetCountry->description.'</option>';				
	}
}
	$locations .= "</select>";
	$DISPLAY[ 'content' ] = preg_replace( "/%country_listing%/", $locations, $DISPLAY[ 'content' ] );


?>