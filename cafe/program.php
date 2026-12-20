<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
} elseif ( $user->bAuthenticated )
{
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", strtoupper( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );
}
	$DISPLAY['content'] = file_get_contents('includes/cafe/program.html');
	$DISPLAY['title'] = "Caf&eacute; Signup - Valve Cyber Caf&eacute; Program";
	$c3 = new C3_Wrapper();
	//get all countries in C3
	$GetCountries = $c3->GetCountries( $sRepID );
	$GetCountries = $GetCountries->diffgram->NewDataSet;
	$signup_locations .= '<select name="signup_country" class="formTextInput" onchange="window.location.href=this.value;">';
	//$signup_locations .= '<select name="signup_country" class="formTextInput" onchange="window.location.href=\'http://storefront.steampowered.com/v/?area=cafe_representatives\';">';
	
	$signup_locations .= '<option>--Select Country--</option>';
	$signup_locations .= '<option value="index.php?area=cafe/signup&country=US&page=1">United States</option>';
	if ($GetCountries != NULL){
	foreach ( $GetCountries as $GetCountry )
		{

			$signup_locations .= " <option ";
			$signup_locations .= 'value="index.php?area=cafe/signup&country='.$GetCountry->code.'&page=1">'.$GetCountry->description.'</option>';	

		}
	}
	$signup_locations .= "</select>";
	$DISPLAY[ 'content' ] = preg_replace( "/%signup_country_listing%/", $signup_locations, $DISPLAY[ 'content' ] );
	
	// Game list added 10/19/06 - Troy
	$Games = file_get_contents('includes/ProductList.inc');
	$DISPLAY[ 'content' ] = preg_replace( "/%product_list%/", $Games, $DISPLAY[ 'content' ] );
		
?>