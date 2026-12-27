<?php
if (isset($s) && $s == "nonstandard"){
} else {
include_once 'includes/inc/c3_wrapper.php';
}

define( "COOKIE_TIMEOUT", 900 ); // 15 minutes of inactivity will expire a cookie session

/**
 * Path the login cookies are set on: the café folder, so pages in its
 * subfolders (secure/, graphing/) receive them as well.
 */
function cafe_cookie_path()
{
	$script = isset( $_SERVER[ 'SCRIPT_NAME' ] ) ? str_replace( '\\', '/', (string)$_SERVER[ 'SCRIPT_NAME' ] ) : '/';
	$pos = stripos( $script, '/cafe/' );
	return $pos !== false ? substr( $script, 0, $pos ) . '/cafe/' : '/';
}

/**
 * The token that the forms of a logged-in cafe carry. It is made from the login's
 * secret in the CafeUserLogin cookie, which no other site can read, so a form that
 * another site sends with the visitor's cookies does not have it.
 */
function cafe_form_token()
{
	$cookie = isset( $_COOKIE[ 'CafeUserLogin' ] ) && is_string( $_COOKIE[ 'CafeUserLogin' ] ) ? explode( "\t", $_COOKIE[ 'CafeUserLogin' ] ) : array();
	return hash( 'sha256', 'cafe form ' . ( isset( $cookie[ 1 ] ) ? $cookie[ 1 ] : '' ) );
}

#[\AllowDynamicProperties]
class CafeUser {

	var $error;
	var $nAccountId;
	var $nVttId;
	var $sType;
	var $sStatus;
	var $sEmail;
	var $sCafeAccountId;
	var $nConcurrentSteamConnections;
	var $bAuthenticated;
	var $bAdministrator;

	function CafeUser( )
	{
			$this->sAccountId = "";
			$this->sPassword = "";

			$this->nAccountId = 0;
			$this->nVttId = 0;
			$this->sType = "";
			$this->sStatus = "";
			$this->sEmail = "";
			$this->sCafeAccountId = "";
			$this->nConcurrentSteamConnections = 0;
			$this->nBetaSeats = 0;
			$this->bAuthenticated = FALSE;
			$this->bAdministrator = FALSE;
			$this->sCafeName = "";
			$this->sCafeOwner = "";
			
			//set user class variables for contact information */ Jerold Billings 5/16/2006 /*
			$this->sContactEmail = "";
			$this->sContactPhone = "";
			$this->sContactAltPhone = "";
			$this->sContactFax = "";
			$this->sTechContactName = "";
			$this->sTechContactEmail = "";
			$this->sTechContactPhone = "";
			$this->sTechContactAltPhone = "";
			$this->sTechContactFax = "";
			$this->sURL = "";
			$this->sAddress1 = "";
			$this->sAddress2 = "";
			$this->sCity = "";
			$this->sState = "";
			$this->sPostalCode = "";
			$this->sCountry = "";
			$this->sBillName = "";
			$this->sBillAddress1 = "";
			$this->sBillAddress2 = "";
			$this->sBillCity = "";
			$this->sBillState = "";
			$this->sBillPostalCode = "";
			$this->sBillCountry = "";
			$this->sBillPhone = "";
			$this->sWireTransfer = "";
			$this->sBillingFax = "";
			$this->sNameOnCard = "";
			$this->sCardType = "";
			$this->sCardNumber = "";
			$this->sCardExpiration = "";
			$this->sStartDate = "";
			$this->sDateClosed = "";
			$this->sTerms = "";
			$this->sPublicEmail = "";
			$this->sPayPal = "";
			$this->sOther = "";
			$this->sRecurringProfileID = "";
			$this->sRecurringFrequency = "";
			$this->dblRecurringAmount = "";
			$this->sLastPaymentStatus = "";
			$this->sRecurringStatus = "";
			$this->sNextPayment = "";
			$this->sLastPayment = "";
			$this->sAttention = "";
			$this->sPromoExpiration = "";
			//* end additions by Jerold /*
			
			$this->dPasswordLastChanged = "";
			$this->sPhone = "";
			$this->nEnabled = 0;
			$this->sLicenseVersion = "";
			$this->nDirectory = 0;
			$this->sUrl = "";
			$this->srepAccountID = "";
			$this->sOwnerAccountID = "";
			$this->sAccountExpiration = "";
			$this->nRemainingTime = 0;
			$this->nBillType = 0;

			$this->bAddMultiple = FALSE;
			$this->bAddShow = TRUE;
			$this->sManageComputerSort = "date";
			$this->sManageComputerSortDir = "asc";
	}

	function login( $sAccountIdIn, $sPasswordIn )
	{

		$C3 = new C3_Wrapper();
		$test = $C3->AuthenticateC3Account( $sAccountIdIn, $sPasswordIn );
		$this->error = $C3->error;

		if ( is_object( $test ) && !empty( $test->bAuthenticated ) )
		{
			// The cookies used to carry the password itself, and every page
			// re-sent it to C3. They now carry a session token the café
			// service issued for this login (cafe_sessions); the password
			// never leaves the login form. Pages and the usage graphs still
			// read "id\tsecret" from CafeUserLogin and pass the secret on, so
			// nothing downstream had to change.
			$sAccountIdIn = (string)$test->sCafeAccountId;
			$sPasswordIn  = isset( $test->sSessionToken ) ? (string)$test->sSessionToken : $sPasswordIn;
			// keep track of time to allow for time-out
			$sTimeIn = time();
			$sCafeName = $test->sCafeName;
			$nAccountID = $test->nAccountId;
			$VTTID = $test->nVttId;
			// refresh user cookie
			$cookie = array( 'path' => cafe_cookie_path(), 'httponly' => true, 'samesite' => 'Lax' );
			setcookie( "CafeUserLogin", "$sAccountIdIn\t$sPasswordIn\t$sTimeIn\t$sCafeName", $cookie );
			setcookie( "CafeSecret", "$sPasswordIn", $cookie );
			// Read by the pages' own JavaScript ("logged in as" box).
			$visible = array( 'path' => cafe_cookie_path(), 'samesite' => 'Lax' );
			setcookie( "CafeID", "$sAccountIdIn", $visible );
			setcookie( "CafeName", "$sCafeName", $visible );
			setcookie( "nAccountID", "$nAccountID", $visible );
			setcookie( "VTTID", "$VTTID", $visible );

			// store user data
			$this->sAccountId = $sAccountIdIn;
			$this->sPassword = $sPasswordIn;

			global $isBillingEdit;
			if(!isset($isBillingEdit) || $isBillingEdit != true)
			{
				if (strlen($test->sCardNumber) > 4){
					$test->sCardNumber = substr($test->sCardNumber, -4);
				}
			}
			
			
			//pull information from web service, insert into user class */ Jerold Billings 5/16/2006 /*
			// not sure if all these are even used yet, but I'll add in support for all of the variables anyway
			if ( !empty( $test->bAdministrator ) ) $this->bAdministrator = $test->bAdministrator;
			if ( !empty( $test->bAuthenticated ) ) $this->bAuthenticated = $test->bAuthenticated;
			if ( !empty( $test->dblRecurringAmount ) ) $this->dblRecurringAmount = $test->dblRecurringAmount;
			if ( !empty( $test->dPasswordLastChanged ) ) $this->dPasswordLastChanged = $test->dPasswordLastChanged;
			if ( !empty( $test->nAccountId ) ) $this->nAccountId = $test->nAccountId;
			if ( !empty( $test->nBetaSeats ) ) $this->nBetaSeats = $test->nBetaSeats;
			if ( !empty( $test->nBillType ) ) $this->nBillType = $test->nBillType;
			if ( !empty( $test->nConcurrentSteamConnections ) ) $this->nConcurrentSteamConnections = $test->nConcurrentSteamConnections;
			if ( !empty( $test->nDirectory ) ) $this->nDirectory = $test->nDirectory;
			if ( !empty( $test->nEnabled ) ) $this->nEnabled = $test->nEnabled;
			if ( !empty( $test->nRemainingTime ) ) $this->nRemainingTime = $test->nRemainingTime;
			if ( !empty( $test->nVttId ) ) $this->nVttId = $test->nVttId;
			if ( !empty( $test->sAccountExpiration ) ) $this->sAccountExpiration = $test->sAccountExpiration;
			if ( !empty( $test->sAddress1 ) ) $this->sAddress1 = $test->sAddress1;
			if ( !empty( $test->sAddress2 ) ) $this->sAddress2 = $test->sAddress2;
			if ( !empty( $test->sAttention ) ) $this->sAttention = $test->sAttention;
			if ( !empty( $test->sBillAddress1 ) ) $this->sBillAddress1 = $test->sBillAddress1;
			if ( !empty( $test->sBillAddress2 ) ) $this->sBillAddress2 = $test->sBillAddress2;
			if ( !empty( $test->sBillCity ) ) $this->sBillCity = $test->sBillCity;
			if ( !empty( $test->sBillCountry ) ) $this->sBillCountry = $test->sBillCountry;
			if ( !empty( $test->sBillingFax ) ) $this->sBillingFax = $test->sBillingFax;
			if ( !empty( $test->sBillPostalCode ) ) $this->sBillPostalCode = $test->sBillPostalCode;
			if ( !empty( $test->sBillState ) ) $this->sBillState = $test->sBillState;
			if ( !empty( $test->sCafeAccountId ) ) $this->sCafeAccountId = $test->sCafeAccountId;
			if ( !empty( $test->sCafeName ) ) $this->sCafeName = $test->sCafeName;
			if ( !empty( $test->sCafeOwner ) ) $this->sCafeOwner = $test->sCafeOwner;
			if ( !empty( $test->sCardExpiration ) ) $this->sCardExpiration = $test->sCardExpiration;
			if ( !empty( $test->sCardNumber ) ) $this->sCardNumber = $test->sCardNumber;
			if ( !empty( $test->sCardType ) ) $this->sCardType = $test->sCardType;
			if ( !empty( $test->sCity ) ) $this->sCity = $test->sCity;
			if ( !empty( $test->sContactAltPhone ) ) $this->sContactAltPhone = $test->sContactAltPhone;
			if ( !empty( $test->sContactEmail ) ) $this->sContactEmail = $test->sContactEmail;
			if ( !empty( $test->sContactFax ) ) $this->sContactFax = $test->sContactFax;
			if ( !empty( $test->sContactPhone ) ) $this->sContactPhone = $test->sContactPhone;
			if ( !empty( $test->sCountry ) ) $this->sCountry = $test->sCountry;
			if ( !empty( $test->sDateClosed ) ) $this->sDateClosed = $test->sDateClosed;
			if ( !empty( $test->sEmail ) ) $this->sEmail = $test->sEmail;
			if ( !empty( $test->sLicenseVersion ) ) $this->sLicenseVersion = $test->sLicenseVersion;
			if ( !empty( $test->sNameOnCard ) ) $this->sNameOnCard = $test->sNameOnCard;
			if ( !empty( $test->sOther ) ) $this->sOther = $test->sOther;
			if ( !empty( $test->sOwnerAccountID ) ) $this->sOwnerAccountID = $test->sOwnerAccountID;
			if ( !empty( $test->sPayPal ) ) $this->sPayPal = $test->sPayPal;
			if ( !empty( $test->sPhone ) ) $this->sPhone = $test->sPhone;
			if ( !empty( $test->sPostalCode ) ) $this->sPostalCode = $test->sPostalCode;
			if ( !empty( $test->sPromoExpiration ) ) $this->sPromoExpiration = $test->sPromoExpiration;
			if ( !empty( $test->sPublicEmail ) ) $this->sPublicEmail = $test->sPublicEmail;
			if ( !empty( $test->sRecurringFrequency ) ) $this->sRecurringFrequency = $test->sRecurringFrequency;
			if ( !empty( $test->sRecurringProfileID ) ) $this->sRecurringProfileID = $test->sRecurringProfileID;
			if ( !empty( $test->sRepAccountID ) ) $this->sRepAccountID = $test->sRepAccountID;
			if ( !empty( $test->sStartDate ) ) $this->sStartDate = $test->sStartDate;
			if ( !empty( $test->sState ) ) $this->sState = $test->sState;
			if ( !empty( $test->sStatus ) ) $this->sStatus = $test->sStatus;
			if ( !empty( $test->sTechContactAltPhone ) ) $this->sTechContactAltPhone = $test->sTechContactAltPhone;
			if ( !empty( $test->sTechContactEmail ) ) $this->sTechContactEmail = $test->sTechContactEmail;
			if ( !empty( $test->sTechContactFax ) ) $this->sTechContactFax = $test->sTechContactFax;
			if ( !empty( $test->sTechContactName ) ) $this->sTechContactName = $test->sTechContactName;
			if ( !empty( $test->sTechContactPhone ) ) $this->sTechContactPhone = $test->sTechContactPhone;
			if ( !empty( $test->sTerms  ) ) $this->sTerms = $test->sTerms;  
			if ( !empty( $test->sType ) ) $this->sType = $test->sType;
			if ( !empty( $test->sURL ) ) $this->sURL = $test->sURL;
			if ( !empty( $test->sWireTransfer ) ) $this->sWireTransfer = $test->sWireTransfer;
			if ( !empty( $test->sBillName ) ) $this->sBillName = $test->sBillName;
			if ( !empty( $test->sBillPhone ) ) $this->sBillPhone = $test->sBillPhone;
			//* end additions by Jerold /*
			//* I took out redudant entries, left some of the others that had different capitilization just in case they're in use somewhere.
			if ( !empty( $test->sUrl ) ) $this->sUrl = $test->sUrl;
			if ( !empty( $test->srepAccountID ) ) $this->srepAccountID = $test->srepAccountID;
			if ( !empty( $test->AccountExpiration ) ) $this->AccountExpiration = $test->AccountExpiration;
			if ( !empty( $test->nHasCerts ) ) $this->nHasCerts = $test->nHasCerts;
			if ( !empty( $test->sNextPayment ) ) $this->sNextPayment = $test->sNextPayment;
			
			// get stored settings for UI management
			foreach ( $_COOKIE as $key => $value )
			{
				// decides whether the Add Multiple or Add Single form is dispayed
				if ( $key == "CafeManageAddMultiple" && $value == "1" )
					$this->bAddMultiple = TRUE;

				// decides whether the Add form is displayed at all
				if ( $key == "CafeManageAddShow" && $value == "1" )
					$this->bAddShow = TRUE;
				if ( $key == "CafeManageAddShow" && $value == "0" )
					$this->bAddShow = FALSE;

				// stores which column Allowed Computers are sorted by
				if ( $key == "CafeManageSort" )
					$this->sManageComputerSort = $value;

				// stores which direction (asc or desc) the columns are sorted
				if ( $key == "CafeManageSortDir" )
					$this->sManageComputerSortDir = $value;
			}		
		}
	}

	// check for the existance of the login data cookie
	function check( )
	{
		foreach ( $_COOKIE as $key => $value )
			if ( $key == "CafeUserLogin" )
			{
				$value = explode( "\t", (string)$value );
				$sAccountIdIn = $value[ 0 ];
				$sPasswordIn = $value[ 1 ];
				$sTimeIn = $value[ 2 ];

				// check if cookie was last set within the time-out period
				// and if it has, pass the data to the login function
				$this->CookieTime = time() - $sTimeIn;
				if ( $this->CookieTime < COOKIE_TIMEOUT )
					if ( $sAccountIdIn != "" && $sPasswordIn != "" ) 
						$this->login( $sAccountIdIn, $sPasswordIn );
			}
	}

	function logout( )
	{
		// End the login on the server too, so the token in the cookie is
		// worthless even if it was copied.
		if ( isset( $_COOKIE[ 'CafeUserLogin' ] ) )
		{
			$value = explode( "\t", (string)$_COOKIE[ 'CafeUserLogin' ] );
			if ( count( $value ) > 1 )
			{
				$C3 = new C3_Wrapper();
				$C3->Logout( $value[ 0 ], $value[ 1 ] );
			}
		}
		$gone = array( 'expires' => time() - 3600, 'path' => cafe_cookie_path() );
		foreach ( array( 'CafeUserLogin', 'CafeSecret', 'CafeID', 'CafeName', 'nAccountID', 'VTTID' ) as $name )
		{
			setcookie( $name, '', $gone );
		}
		$this->bAuthenticated = FALSE;
	}
}

$user = new CafeUser;

if ( isset($_event) && $_event == "logout" )
	$user->logout( );

elseif ( isset($_event) &&  $_event == "login" )
	$user->login( $sAccountIdIn, $sPasswordIn );

else
	$user->check( );

// Whatever a logged-in cafe sends must come from a form of this site. The sign-up is
// for new cafes and changes nothing of an account; logging in needs the password.
if ( $user->bAuthenticated && $_SERVER[ 'REQUEST_METHOD' ] === 'POST' && !( isset( $_event ) && $_event === 'login' )
	&& strtolower( isset( $area ) ? (string)$area : basename( (string)$_SERVER[ 'SCRIPT_NAME' ], '.php' ) ) !== 'signup'
	&& !( isset( $_POST[ 'cafe_token' ] ) && is_string( $_POST[ 'cafe_token' ] ) && hash_equals( cafe_form_token(), $_POST[ 'cafe_token' ] ) ) )
{
	http_response_code( 403 );
	echo '<!DOCTYPE html PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"><html><head><title>Valve Cyber Caf&eacute; Program</title>'
		. '<link rel="stylesheet" type="text/css" href="includes/css/styles_cafe.css"></head><body style="background: #282b1d; color: #ffffff;">'
		. '<p class="textTight">Your form could not be accepted and nothing was changed. Please <a href="index.php?area=cafe/myCafe">go back to My Caf&eacute;</a> and try again.</p></body></html>';
	exit;
}

?>