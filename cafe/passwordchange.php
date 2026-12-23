<?php

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

define( "PWD_CHANGE_SUCCESS", 1 );
define( "PWD_CHANGE_FIELDS", 2 );
define( "PWD_CHANGE_MISMATCH", 3 );
define( "PWD_CHANGE_INVALID", 4 );
define( "PWD_CHANGE_UNKNOWN", 99 );

function password_is_valid( $password )
{
	// must be 8 or more characters
	if ( strlen( $password ) < 8 )
		return FALSE;

	// must contain at least one uppercase letter
	if ( !preg_match( "/[A-Z]/", $password) )
		return FALSE;

	// must contain at least one lowercase letter
	if ( !preg_match( "/[a-z]/", $password) )
		return FALSE;

	// must contain at least one number
	if ( !preg_match( "/[0-9]/", $password) )
		return FALSE;

	return TRUE;
}


if ( $user->bAuthenticated && $_event == "passwordChange" )
{
	if ( $sNewPasswordIn == "" || $sConfirmNewPasswordIn == "" )
	{
		// reload with message about filling in both fields
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange&result=".PWD_CHANGE_FIELDS;
	}

	elseif ( $sNewPasswordIn != $sConfirmNewPasswordIn )
	{
		// reload with message about passwords not matching
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange&result=".PWD_CHANGE_MISMATCH;
	}
	
	elseif ( $sNewPasswordIn == $sConfirmNewPasswordIn && !password_is_valid( $sNewPasswordIn) )
	{
		// reload with message about passwords not matching
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange&result=".PWD_CHANGE_INVALID;
	}
	
	elseif ( $sNewPasswordIn != "" && $sConfirmNewPasswordIn != "" && $sNewPasswordIn == $sConfirmNewPasswordIn )
	{
		// success!

		$C3 = new C3_Wrapper();
		$test = $C3->UpdateAccountPassword( $user->sAccountId, $user->sPassword, $sNewPasswordIn );
		// The login cookie holds a session token, not the password, and the
		// token outlives the change -- so the cookie is left as it is. (This
		// used to write the new password into it.)
		if ( $test === FALSE )
		{
			$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange&result=" . urlencode( $C3->error );
		}
		else
		{
			// redirect to the main page
			$DISPLAY[ 'reload' ] = "index.php?area=cafe/myCafe";
		}
	}
	
	else
	{
		// i don't think this will ever get hit, but just in case...
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange&result=".PWD_CHANGE_UNKNOWN;
	}
}
elseif ( $user->bAuthenticated )
{
	$DISPLAY['content'] = file_get_contents('includes/cafe/passwordchange.html');
	$DISPLAY['title'] = "Change Password - Valve Cyber Caf&eacute; Program";

	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", strtoupper( $user->sCafeAccountId ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", ucwords( strtolower( $user->sCafeName ) ), $DISPLAY[ 'content' ] );

	if ( $result == PWD_CHANGE_SUCCESS )
		$result_message = "Your password was successfully updated.";

	elseif ( $result == PWD_CHANGE_FIELDS )
		$result_message = "Please fill in all of the fields.";

	elseif ( $result == PWD_CHANGE_MISMATCH )
		$result_message = "The passwords did not match.";

	elseif ( $result == PWD_CHANGE_INVALID )
	{
		$result_message  = "Your new password does not match the required criteria. Please check the criteria to the left and try again.";
	}

	elseif ( $result == PWD_CHANGE_UNKNOWN )
		$result_message = "There was an unknown.  Your password has not been changed.";

	// a message from the café service, passed through the redirect
	elseif ( !empty( $result ) && !is_numeric( $result ) )
		$result_message = htmlspecialchars( (string)$result ) . " Your password has not been changed.";

	else
		$result_message = "";

	// if there is a message, wrap in box
	if ( $result_message != "" && $result == PWD_CHANGE_SUCCESS )
		$result_message = '<p style="color: Green;"><br><b>'.$result_message.'</b></p>';

	elseif ( $result_message != "" )
		$result_message = '<p style="color: Red;"><br><b>'.$result_message.'</b></p>';

	$DISPLAY[ 'content' ] = preg_replace( "/%result_message%/", $result_message, $DISPLAY[ 'content' ] );
}

else
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=passwordChange";
}

?>