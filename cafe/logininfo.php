<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
define( "PWD_RESET_SUCCESS", 1 );
define( "PWD_RESET_EMPTY", 2 );
define( "PWD_RESET_INVALID", 3 );
if ( !$user->bAuthenticated && $_event == "passwordReset" )
{
	if ( $sAccountIdIn == "" || $sEmailIn == "" )
	{
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/loginInfo&result=".PWD_RESET_EMPTY;
	}	elseif ( $sAccountIdIn != "" && $sEmailIn != "" )	{
		$C3 = new C3_Wrapper();

// password reset currently disabled
		$DISPLAY['reload'] = "index.php?area=cafe/loginInfo&result=".urlencode("Resetting of passwords is currently disabled. Please mail support to retrieve your information.");
		
/*
		$test = $C3->ResetAccountPassword( $sAccountIdIn, $sEmailIn );
		if ( $test == "true")
		{
			// account was reset
			$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordReset&email=$sEmailIn";
		} else {
			$DISPLAY[ 'reload' ] = "index.php?area=cafe/loginInfo&result=".PWD_RESET_INVALID;
		}
*/

	}
} elseif ( $user->bAuthenticated ) {
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
} else {
	$DISPLAY[ 'content' ] = file_get_contents( 'includes/cafe/logininfo.html' );
	$DISPLAY[ 'title' ] = "Login Info - Valve Cyber Caf&eacute; Program";
	if ( $result == PWD_RESET_EMPTY ){
		$result_message = "Please enter a Cafe Id and email address.";
	} elseif ( $result == PWD_RESET_INVALID ) {
		$result_message = "The Cafe Id or email address you entered could not be found in our records.";
	} else {
		$result_message = htmlspecialchars(urldecode((string)$result), ENT_QUOTES);
		// if there is a message, wrap in box
		if ( $result_message != "" && $result != PWD_RESET_SUCCESS ){
		$result_message = '<p style="color: Red;"><b>'.$result_message.'</b></p>';
		}
	}
}
$DISPLAY[ 'content' ] = preg_replace( "/%result_message%/", $result_message, $DISPLAY[ 'content' ] );
?>