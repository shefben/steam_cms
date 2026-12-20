<?php
// WSDL
define( "C3_WSDL", "http://localhost/c3ws/c3accounts.asmx?WSDL" );
//define( "C3_WSDL", "http://troy/c3bl/c3accounts.asmx?WSDL" );
// Namespace
define( "C3_NAMESPACE", "http://C3BL.com/webservices/" );
// wrapper return codes
define( "C3_RETURN_VALUE", FALSE );	// method returns value
define( "C3_RETURN_VOID", TRUE );	// no return value (will return TRUE / FALSE on success/failure
// Read-only access to the CMS database for the café directory. The café
// application has no database layer of its own any more (includes/inc/database.php
// is the old mysql_* class and its credentials were stripped), so open the
// connection from the CMS config and keep it for the request.
// The connection itself; also used by the signup form to file a request.
// Returns false when the CMS config or the database is unavailable.
function cafe_db()
{
	static $db = null;
	if ( $db !== null )
	{
		return $db;
	}
	$config = dirname( dirname( dirname( dirname( __FILE__ ) ) ) ) . '/cms/config.php';
	if ( !is_file( $config ) )
	{
		return $db = false;
	}
	$c = require $config;
	try {
		$db = new PDO(
			'mysql:host=' . $c['host'] . ';port=' . ( $c['port'] ?? 3306 ) .
			';dbname=' . $c['dbname'] . ';charset=utf8mb4',
			$c['user'], $c['pass'],
			array( PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION )
		);
	} catch ( Exception $e ) {
		$db = false;
	}
	return $db;
}

require_once dirname( __FILE__ ) . '/c3_local.php';

function cafe_directory_query( $sql, $params = array() )
{
	$db = cafe_db();
	if ( !$db )
	{
		return array();
	}
	try {
		$stmt = $db->prepare( $sql );
		$stmt->execute( $params );
		return $stmt->fetchAll( PDO::FETCH_ASSOC );
	} catch ( Exception $e ) {
		return array();
	}
}

function xml2array ($xml)
	{
	   $xmlary = array ();
	   if ((strlen ($xml) < 256) && is_file ($xml))
	     $xml = file_get_contents ($xml);
	  
	   $ReElements = '/<(\w+)\s*([^\/>]*)\s*(?:\/>|>(.*?)<(\/\s*\1\s*)>)/s';
	   $ReAttributes = '/(\w+)=(?:"|\')([^"\']*)(:?"|\')/';
	  
	   preg_match_all ($ReElements, $xml, $elements);
	   foreach ($elements[1] as $ie => $xx) {
	   $xmlary[$ie]["name"] = $elements[1][$ie];
	     if ( $attributes = trim($elements[2][$ie])) {
	         preg_match_all ($ReAttributes, $attributes, $att);
	         foreach ($att[1] as $ia => $xx)
	           // all the attributes for current element are added here
	           $xmlary[$ie]["attributes"][$att[1][$ia]] = $att[2][$ia];
	     } // if $attributes
	     
	     // get text if it's combined with sub elements
	   $cdend = strpos($elements[3][$ie],"<");
	   if ($cdend > 0) {
	           $xmlary[$ie]["text"] = substr($elements[3][$ie],0,$cdend -1);
	       } // if cdend
	       
	     if (preg_match ($ReElements, $elements[3][$ie])){        
	         $xmlary[$ie]["elements"] = xml2array ($elements[3][$ie]);
	         } else if (isset($elements[3][$ie])){
	         $xmlary[$ie]["text"] = $elements[3][$ie];
	         }
	     //$xmlary[$ie]["closetag"] = $elements[4][$ie];
	   }//foreach ?
	   return $xmlary;
	}
class C3_Wrapper {
	var $error; // holds SOAP error, if present
	var $c3 = null;
	// C3 was a SOAP service (C3_WSDL). It is answered locally from the CMS
	// database now -- see includes/inc/c3_local.php. This used to be a PHP 4
	// style constructor named C3_Wrapper(), which PHP 8 never calls, so every
	// call failed with "SOAP client not initialized".
	function __construct( )
	{
		$db = cafe_db();
		if ( !$db )
		{
			$this->error = "The cafe database is unavailable.";
			return;
		}
		try {
			$this->c3 = new C3Local( $db );
		} catch ( Throwable $e ) {
			$this->error = $e->getMessage();
		}
	}

	// Sign the current login out (drops its session token).
	function Logout( $sAccountIdIn, $sPasswordIn )
	{
		return $this->Wrapper( "Logout", array( "sAccountIdIn" => $sAccountIdIn, "sPasswordIn" => $sPasswordIn ), C3_RETURN_VOID );
	}

	// Record the seats / prepaid minutes a new signup chose.
	function SetProvision( $sCafeAccountID, $nSeats, $nMinutes, $nBillType )
	{
		return $this->Wrapper( "SetProvision", array( "sCafeAccountID" => $sCafeAccountID, "nSeats" => $nSeats,
			"nMinutes" => $nMinutes, "nBillType" => $nBillType ), C3_RETURN_VOID );
	}

	// error logger
	function Error_Logger( $function, $params, $error )
	{
		if ( isset($params[ 'sPassword' ]) && $params[ 'sPassword' ] != "" )
			$params[ 'sPassword' ] = "********";

		if ( isset($params[ 'sPasswordIn' ]) && $params[ 'sPasswordIn' ] != "" )
			$params[ 'sPasswordIn' ] = "********";

		$msg = "Time:\n";
		$msg .= date( "r" )."\n\n";
		$msg .= "Host:\n";
		$msg .= $_SERVER["HTTP_HOST"]."\n\n";
		$msg .= "Remote Address:\n";
		$msg .= $_SERVER[ 'REMOTE_ADDR' ]."\n\n";
		$msg .= "Browser:\n";
		$msg .= $_SERVER["HTTP_USER_AGENT"]."\n\n";
		$msg .= "Function:\n";
		$msg .= $function."\n\n";
		$msg .= "Parameters:\n";
		$msg .= trim( print_r( $params, TRUE ) )."\n\n";
		$msg .= "Error:\n";
		$msg .= $error."\n\n";
		$msg .= "--------------------------------------------------------------------------------\n\n";

		// turn off error reporting for a second
		$old_error_level = error_reporting( 0 );
		if ( !preg_match( "/does not exist or password provided is invalid$/", trim( $error ) ) )
		{
			if ( !file_exists( 'errors' ) )
				mkdir( 'errors' );

			$string = "";
			$filename = "errors/".date( "Y_m_d" ).".txt";

			if ( file_exists( $filename ) )
			{
				$string = file_get_contents( $filename );
			}

			$string = $msg . $string;

			$file = fopen( $filename, "w" );
			flock( $file, 2 );
			fwrite( $file, $string );
			fclose( $file );
		}
		error_reporting( $old_error_level );
	}

	// Generic Method
	function Wrapper( $function, $params, $return_type )
	{
		$is_error = false;
		$ret = null;
		
		try {
			if ($this->c3) {
				$ret = $this->c3->call($function, $params);
			} else {
				throw new Exception("The cafe service is unavailable: " . $this->error);
			}
		} catch (C3LocalError $e) {
			// A refusal meant for the visitor (bad login, invalid IP, ...):
			// shown on the page, not written to the error log.
			$this->error = $e->getMessage();
			return FALSE;
		} catch (Throwable $e) {
			$is_error = true;
			$this->error = $e->getMessage();
		}

		if ( !empty( $params['sPasswordIn'] ) ) $params['sPasswordIn'] = "********";
		if ( !empty( $params['sPassword'] ) ) $params['sPassword'] = "********";
		if ( !empty( $params['sCurrentPasswordIn'] ) ) $params['sCurrentPasswordIn'] = "********";
		if ( !empty( $params['sNewPasswordIn'] ) ) $params['sNewPasswordIn'] = "********";
		unset( $params['accountRecord'] );

		// error detection and value return
		if ( $is_error )
		{
			$this->Error_Logger( $function, $params, $this->error );
			// Database faults stay in the log; the page gets a plain message.
			$this->error = "The cafe service is temporarily unavailable.";
			return FALSE;
		}
		elseif ( $return_type ) 
		{
			$this->error = "";
			return TRUE;
		}
		else 
		{
			$this->error = "";
			$result_key = $function . 'Result';
			if (is_object($ret) && isset($ret->$result_key)) {
				return $ret->$result_key;
			}
			return $ret;
		}
	}


	// return error message
	function Error( )
	{
		if ( $this->error != "" )
			return "<pre>".$this->error."</pre>";
		else
			return FALSE;
	}


	// +----------------------------------------------------------------------+
	// | C3 ACCOUNTS METHODS                                                  |
	// +----------------------------------------------------------------------+

	// Add a PC using its MAC address and returns the Vtt PCId.
	function AddPCbyMAC( $sAccountIdIn, $sPasswordIn, $sMACAddress, $sPCName, $nLocationID )
	{
		return $this->Wrapper( 
			"AddPCbyMAC", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"sMACAddress" => $sMACAddress, 
				"sPCName" => $sPCName,
				"nLocationID" => $nLocationID
			),
			C3_RETURN_VALUE 
		);
	}

	// Add a cafe location
	function AddCafeLocation( $sParentAccountID, $sPassword, $sCafeName, $sAddress1, $sAddress2, $sCity, $sState, $sCountryCode, $sPostalCode, $sPhone, $bDirectory, $sURL, $sRepAccountID, $nParentVTTID, $sAttention )
	{
		return $this->Wrapper( 
			"AddCafeLocation", 
			$params = array( 
				"sParentAccountID" => $sParentAccountID,
				"sPassword" => $sPassword,
				"sCafeName" => $sCafeName, 
				"sAddress1" => $sAddress1,
				"sAddress2" => $sAddress2,
				"sCity" => $sCity,
				"sState" => $sState,
				"sCountryCode" => $sCountryCode,
				"sPostalCode" => $sPostalCode,
				"sPhone" => $sPhone,
				"bDirectory" => $bDirectory,
				"sURL" => $sURL,
				"sRepAccountID" => $sRepAccountID,
				"nParentVTTID" => $nParentVTTID,
				"sAttention" => $sAttention
			),
			C3_RETURN_VALUE 
		);
	}
	function AuthenticateC3Account( $sAccountIdIn, $sPasswordIn )
	{
		// $sPasswordIn is the password at the login form, and the session
		// token the café site keeps afterwards; the result carries the token
		// to use from then on in ->sSessionToken.
		$ret = $this->Wrapper(
			"AuthenticateC3Account",
			array( "sAccountIdIn" => $sAccountIdIn, "sPasswordIn" => $sPasswordIn ),
			C3_RETURN_VALUE
		);
		if ( !is_object( $ret ) )
		{
			$ret = new stdClass();
			$ret->bAuthenticated = false;
		}
		return $ret;
	}

	// Retrieve all billing types. 
	function GetBillTypes(  )
	{
		return $this->Wrapper( 
			"GetBillTypes", 
			$params = array( 
			), 
			C3_RETURN_VALUE 
		);
	}
	
	// Retrieve All C3 Accounts irregardless of status or type. 
	// (Callers pass a rep id; C3 ignored it for the country list.)
	function GetCountries( $sRepID = 0 )
	{
		return $this->Wrapper( "GetCountries", array(), C3_RETURN_VALUE );
	}
	
	// Retrieve All C3 Accounts irregardless of status or type. 
	function GetAllAccounts(  )
	{
		return $this->Wrapper( 
			"GetAllAccounts", 
			$params = array( 
			), 
			C3_RETURN_VALUE 
		);
	}

	// Updates the Account Contact Information. 
	function UpdateContacts( $sAccountID, $sPassword, $nAccountID, $sContactName, $sContactEmail, $sContactPhone, $sContactAltPhone, $sContactFax, $sTechContact, $sTechContactEmail, $sTechContactPhone, $sTechContactAltPhone, $sTechContactFax )
	{
		return $this->Wrapper( 
			"UpdateContacts", 
			$params = array( 
				 	"sAccountID" => $sAccountID,
		   		"sPassword" => $sPassword,
		   		"nAccountID" => $nAccountID,
		   		"sContactName" => $sContactName,
		   		"sContactEmail" => $sContactEmail,
		   		"sContactPhone" => $sContactPhone,
		   		"sContactAltPhone" => $sContactAltPhone,
		   		"sContactFax" => $sContactFax,
		   		"sTechContact" => $sTechContact,
		   		"sTechContactEmail" => $sTechContactEmail,
		   		"sTechContactPhone" => $sTechContactPhone,
		   		"sTechContactAltPhone" => $sTechContactAltPhone,
		   		"sTechContactFax" => $sTechContactFax
			),
			C3_RETURN_VALUE 
		);
	}
	//Update primary location address
	function UpdateCafeDetails( $sAccountID, $sPassword, $sAddress1, $sAddress2, $sCity, $sState, $sPostalCode, $sCountry, $sPhone, $sCafeName, $sURL, $bDirectory )
	{
		return $this->Wrapper( 
			"UpdateCafeDetails", 
			$params = array( 
			   "sCafeAccountID" => $sAccountID,
			   "sPassword" => $sPassword,
			   "sAddress1" => $sAddress1,
			   "sAddress2" => $sAddress2,
			   "sCity" => $sCity,
			   "sState" => $sState,
			   "sPostalCode" => $sPostalCode,
			   "sCountryCode" => $sCountry,
			   "sPhone" => $sPhone,
			   "sCafeName" => $sCafeName,
			   "sURL" => $sURL,
			   "bDirectory" => $bDirectory,
			),
			C3_RETURN_VALUE 
		);
	}
	//Update child location address information
	function UpdateLocationDetails( $sCafeAccountID, $sPassword, $sLocationAccountID, $sAddress1, $sAddress2, $sCity, $sState, $sPostalCode, $sCountryCode, $sPhone, $sCafeName, $sURL, $bDirectory )
	{
		return $this->Wrapper( 
			"UpdateLocationDetails", 
			$params = array( 
				 "sCafeAccountID" => $sCafeAccountID,
			   "sPassword" => $sPassword,
			   "sLocationAccountID" => $sLocationAccountID,
			   "sAddress1" => $sAddress1,
			   "sAddress2" => $sAddress2,
			   "sCity" => $sCity,
			   "sState" => $sState,
			   "sPostalCode" => $sPostalCode,
			   "sCountryCode" => $sCountryCode,
			   "sPhone" => $sPhone,
			   "sCafeName" => $sCafeName,
			   "sURL" => $sURL,
			   "bDirectory" => $bDirectory
			),
			C3_RETURN_VALUE 
		);
	}
	
	// Updates the Account Address Information. //depreciated
	function UpdateCafeLocation( $nAccountID, $sAccountID, $sPassword, $sCafeName, $sAddress1, $sAddress2, $sCity, $sState, $sCountry, $sPostalCode, $sPhone, $nVttID, $bDirectory, $sURL, $sRepAccountID, $sOwnerAccountID, $sAttention )
	{
		return $this->Wrapper( 
			"UpdateCafeLocation", 
			$params = array( 
				 "nAccountID" => $nAccountID,
			   "sAccountID" => $sAccountID,
			   "sPassword" => $sPassword,
			   "sCafeName" => $sCafeName,
			   "sAddress1" => $sAddress1,
			   "sAddress2" => $sAddress2,
			   "sCity" => $sCity,
			   "sState" => $sState,
			   "sCountry" => $sCountry,
			   "sPostalCode" => $sPostalCode,
			   "sPhone" => $sPhone,
			   "nVttId" => $nVttId,
			   "nDirectory" => $nDirectory,
			   "sURL" => $sURL,
			   "sRepAccountID" => $sRepAccountID,
			   "sOwnerAccountID" => $sOwnerAccountID,
			   "sAttention" => $sAttention
			),
			C3_RETURN_VALUE 
		);
	}
	
	// Updates the Account with a new password. 
	function UpdateAccountPassword( $sAccountIdIn, $sCurrentPasswordIn, $sNewPasswordIn )
	{
		return $this->Wrapper( 
			"UpdateAccountPassword", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sCurrentPasswordIn" => $sCurrentPasswordIn,
				"sNewPasswordIn" => $sNewPasswordIn
			),
			C3_RETURN_VALUE 
		);
	}


	// Add a PC using its IP address and returns the Vtt PCId.
	function AddPCbyIP( $sAccountIdIn, $sPasswordIn, $sIPAddress, $sPCName, $nLocationID )
	{
		return $this->Wrapper( 
			"AddPCbyIP", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"sIPAddress" => $sIPAddress, 
				"sPCName" => $sPCName,
				"nLocationID" => $nLocationID
			),
			C3_RETURN_VALUE 
		);
	}


	// Delete a PC using its Vtt PC Id.
	function DeletePC( $sAccountIdIn, $sPasswordIn, $nVttPcIdIn )
	{
		return $this->Wrapper( 
			"DeletePC", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"nVttPcIdIn" => $nVttPcIdIn 
			),
			C3_RETURN_VOID 
		);
	}


	// Get all PCs for an Account
	function GetAllPCs( $sAccountIdIn, $sPasswordIn, $nAccountID )
	{
		return $this->Wrapper( 
			"GetAllPCs", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"nAccountID" => $nAccountID
			),
			C3_RETURN_VALUE 
		);
	}
	function GetAccountLocationss( $sAccountId, $sPassword, $nAccountID )
	{
		return $this->Wrapper( 
			"GetAccountLocations", 
			$params = array( 
				"sAccountId" => $sAccountId,
				"sPassword" => $sPassword,
				"nAccountID" => $nAccountID
			),
			C3_RETURN_VALUE 
		);
	}
	// Get all details about a cafe location
	function GetLocationDetails( $sAccountIdIn, $sPasswordIn, $sLocationAccountIdIn )
	{
		return $this->Wrapper( 
			"GetLocationDetails", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"sLocationAccountIdIn" => $sLocationAccountIdIn
			),
			C3_RETURN_VALUE 
		);
	}

	function AddPC( $sAccountIdIn, $sPasswordIn, $nAccountID, $nVTTID, $sPCName, $sIPAddress )
	{
		return $this->Wrapper( 
			"AddPC", 
			$params = array( 
				"sCafeAccountID" => $sAccountIdIn,
				"sPassword" => $sPasswordIn,
				"nAccountID" => $nAccountID,
				"nVTTID" => $nVTTID,
				"sPCName" => $sPCName,
				"sIPAddress" => $sIPAddress
			),
			// addip.php checks for the new PC's numeric id.
			C3_RETURN_VALUE
		);
	}
	// Add multiple PCs using a range of IP addresses.
	function AddPCsbyIPRange( $sAccountIdIn, $sPasswordIn, $sIPAddressStart, $sIPAddressEnd )
	{
		return $this->Wrapper( 
			"AddPCsbyIPRange", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"sIPAddressStart" => $sIPAddressStart,
				"sIPAddressEnd" => $sIPAddressEnd 
			),
			C3_RETURN_VOID 
		);
	}


	// Return the String passed In.
	function ReturnString( $sStringIn )
	{
		return $this->Wrapper( 
			"ReturnString", 
			$params = array( 
				"sStringIn" => $sStringIn,
			),
			C3_RETURN_VALUE 
		);
	}


	// Update a PC using its Vtt PC Id.
	function UpdatePC( $sAccountIdIn, $sPasswordIn, $sCert, $nAccountID, $nVTTID, $nVTTPCID, $sPCName, $sIPAddress )
	{
		return $this->Wrapper( 
			"UpdatePC", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"sCert" => $sCert,
				"nAccountID" => $nAccountID,
				"nVTTID" => $nVTTID,
				"nVTTID" => $nVTTID,
				"nVTTPCID" => $nVTTPCID,
				"sPCName" => $sPCName,
				"sIPAddress" => $sIPAddress
			),
			C3_RETURN_VALUE 
		);
	}


	// Resets the Accounts Password and sends an email. The Email passed in 
	// must match the Accounts current email address.
	function ResetAccountPassword( $sAccountIdIn, $sEmailIn )
	{
		return $this->Wrapper( 
			"ResetAccountPassword", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sEmailIn" => $sEmailIn
			),
			C3_RETURN_VALUE 
		);
	}

	
	// Delete a PC using its Vtt PC Id.
	function IncrementCounter( )
	{
		return $this->Wrapper( 
			"IncrementCounter", 
			$params = array( 
			),
			C3_RETURN_VALUE 
		);
	}


	// Delete a PC using its Vtt PC Id.
	function ReturnStringInt( $nIntIn )
	{
		return $this->Wrapper( 
			"ReturnStringInt", 
			$params = array( 
				"nIntIn" => $nIntIn
			),
			C3_RETURN_VALUE 
		);
	}


	// Delete a PC using its Vtt PC Id.
	function UpdateLicenseAgreement( $sAccountIdIn, $sPasswordIn, $sLicenseVersion )
	{
		return $this->Wrapper( 
			"UpdateLicenseAgreement", 
			$params = array( 
				"sAccountIdIn" => $sAccountIdIn,
				"sPasswordIn" => $sPasswordIn,
				"sLicenseVersion" => $sLicenseVersion
			),
			C3_RETURN_VALUE 
		);
	}


	// Returns a dataset with daily gameplay stats for the given account and 
	// date range.
	function GetDailyStats( $sAccountId, $sPassword, $sStartDate, $sEndDate, $nVttID)
	{
		return $this->Wrapper( 
			"GetDailyStats", 
			$params = array( 
				"sAccountId" => $sAccountId,
				"sPassword" => $sPassword,
				"sStartDate" => $sStartDate,
				"sEndDate" => $sEndDate,
				"nVttID" => $nVttID
			),
			C3_RETURN_VALUE 
		);
	}
	
	function GetDailyStatsLocation( $sAccountId, $sPassword, $sStartDate, $sEndDate, $nAccountId)
	{
		return $this->Wrapper( 
			"GetDailyStats", 
			$params = array( 
				"sAccountId" => $sAccountId,
				"sPassword" => $sPassword,
				"sStartDate" => $sStartDate,
				"sEndDate" => $sEndDate,
				"nAccountId" => $nAccountId
			),
			C3_RETURN_VALUE 
		);
	}


	// Returns a dataset with daily gameplay stats for the given account and
	// date range. (Date MUST be in MM/DD/YYYY format)
	function GetHourlyStats( $sAccountId, $sPassword, $sDate )
	{
		return $this->Wrapper( 
			"GetHourlyStats", 
			$params = array( 
				"sAccountId" => $sAccountId,
				"sPassword" => $sPassword,
				"sDate" => $sDate
			),
			C3_RETURN_VALUE 
		);
	}
	function GetHourlyStatsForLocation( $sAccountId, $sPassword, $sDate, $nLocationID )
	{
		return $this->Wrapper( 
			"GetHourlyStatsForLocation", 
			$params = array( 
				"sAccountId" => $sAccountId,
				"sPassword" => $sPassword,
				"sDate" => $sDate,
				"nLocationID" => $nLocationID
			),
			C3_RETURN_VALUE 
		);
	}


	// Returns a dataset with daily gameplay stats for the given account and
	// date range. (Date MUST be in MM/DD/YYYY format)
	// All locations of the café, the café's own (primary) location first.
	function GetAccountLocations( $sAccountIdIn, $sPasswordIn, $nAccountID )
	{
		$ret = $this->Wrapper(
			"GetAccountLocations",
			array( "sAccountId" => $sAccountIdIn, "sPassword" => $sPasswordIn, "nAccountID" => $nAccountID ),
			C3_RETURN_VALUE
		);
		// The pages iterate ->diffgram->NewDataSet without checking, so a
		// failed call still answers with an empty list.
		if ( !is_object( $ret ) )
		{
			$ret = new stdClass();
			$ret->diffgram = new stdClass();
			$ret->diffgram->NewDataSet = array();
		}
		return $ret;
	}
	
	// Add a PC
	function AddPC_old( $sAccountID, $sPassword, $sIPAddress, $sMacAddress, $sPCName, $nVttID, $nLocationID  )
	{
		return $this->Wrapper( 
			"AddPC", 
			$params = array( 
				"sAccountID" => $sAccountID,
				"sPassword" => $sPassword,
				"sIPAddress" => $sIPAddress, 
				"sMacAddress" => $sMacAddress,
				"sPCName" => $sPCName,
				"nVttID" => $nVttID,
				"nLocationID" => $nLocationID
			),
			C3_RETURN_VALUE 
		);
	}
	// Retrieve cafe directory. 
	function GetCafeDirectory(  )
	{
		return $this->Wrapper( 
			"GetCafeDirectory", 
			$params = array( 
			), 
			C3_RETURN_VALUE 
		);
	}
	// The three directory calls below used to go out to the C3 web service,
	// which held the café list. There is no C3 server here, so they read the
	// list the CMS already keeps in cafe_directory / cafe_directory_names --
	// the same 731 cafés and 30 countries the admin panel and
	// cafe_directory.php work from -- and hand it back in the shape the SOAP
	// response had, so directory.php and cafeHome.php are untouched.
	// Retrieve cafe directory countries. 
	function GetDirectoryCountries()
	{
		$obj = new stdClass();
		$obj->diffgram = new stdClass();
		$obj->diffgram->NewDataSet = array();

		// Only countries that actually have cafés: the dropdown is a jump menu,
		// so an entry with nothing behind it is a dead end.
		$rows = cafe_directory_query(
			"SELECT d.country AS code, COALESCE(n.name, d.country) AS name
			   FROM (SELECT DISTINCT country FROM cafe_directory WHERE country <> '') d
			   LEFT JOIN cafe_directory_names n
			          ON n.type = 'country' AND n.country_code = d.country
			  ORDER BY name"
		);
		foreach ( $rows as $row )
		{
			$country = new stdClass();
			$country->country     = $row['code'];
			$country->description = $row['name'];
			$obj->diffgram->NewDataSet[] = $country;
		}

		return $obj;
	}
	// Retrieve cafe directory. 
	function GetDirectoryStates( $sCountry )
	{
		$obj = new stdClass();
		$obj->diffgram = new stdClass();
		$obj->diffgram->NewDataSet = array();

		$rows = cafe_directory_query(
			"SELECT DISTINCT COALESCE(state, '') AS state
			   FROM cafe_directory
			  WHERE country = ?
			  ORDER BY state",
			array( strtoupper( trim( (string)$sCountry ) ) )
		);
		foreach ( $rows as $row )
		{
			$state = new stdClass();
			$state->state = $row['state'];
			$obj->diffgram->NewDataSet[] = $state;
		}

		return $obj;
	}
	// Retrieve cafe directory. 
	function GetDirectoryForState( $sState, $sCountry )
	{
		$obj = new stdClass();
		$obj->diffgram = new stdClass();
		$obj->diffgram->NewDataSet = array();

		$rows = cafe_directory_query(
			"SELECT url, name, phone, address, city_state, zip, country
			   FROM cafe_directory
			  WHERE country = ? AND COALESCE(state, '') = ?
			  ORDER BY ord, id",
			array( strtoupper( trim( (string)$sCountry ) ), strtoupper( trim( (string)$sState ) ) )
		);
		foreach ( $rows as $row )
		{
			$cafe = new stdClass();
			$cafe->CafeName   = $row['name'];
			$cafe->url        = $row['url'];
			$cafe->phone      = $row['phone'];
			$cafe->Address1   = $row['address'];
			// The archived listing split the street over two lines; the stored
			// rows keep it in one field, so there is no second line to give.
			$cafe->Address2   = '';
			// city_state is stored the way the directory printed it ("Auburn, AL"),
			// so the separate State field stays empty or the code appears twice.
			$cafe->City       = $row['city_state'];
			$cafe->State      = '';
			$cafe->postalCode = $row['zip'];
			$cafe->country    = $row['country'];
			$cafe->logo       = '';
			$obj->diffgram->NewDataSet[] = $cafe;
		}

		return $obj;
	}
	function getSumGameplay( $sAccountID, $sPassword, $sLocationID, $sStartDate, $sEndDate )
	{
		return $this->Wrapper( 
			"getSumGameplay", 
			$params = array( 
				"sAccountID" => $sAccountID,
				"sPassword" => $sPassword,
				"sLocationID" => $sLocationID,
				"sStartDate" => $sStartDate,
				"sEndDate" => $sEndDate
			), 
			C3_RETURN_VALUE 
		);
	}
	// Retrieve country pricing/rep info
		function GetCountryInfo( $sCountryCode )
		{
			$obj = new stdClass();
			$obj->diffgram = new stdClass();
			$obj->diffgram->NewDataSet = array();
			
			$seats = new stdClass();
			$seats->Type = "SEATS";
			$seats->Price = "10.0000";
			$seats->Hours = "";

			$time = new stdClass();
			$time->Type = "TIME";
			$time->Hours = "100";
			$time->Price = "20.0000";

			$obj->diffgram->NewDataSet[] = $seats;
			$obj->diffgram->NewDataSet[] = $time;
			
			return $obj;
		}
		
		function AddCafe( $accountRecord, $dblOneTimeAmount, $sPaymentDescription, $sCCV2, $sPassword )
		{
			// Files the signup and opens the café account; see
			// C3Local::fn_AddCafe. An empty $sPassword gets a generated one,
			// returned in ->sGeneratedPassword.
			return $this->Wrapper(
				"AddCafe",
				array(
					"accountRecord"       => $accountRecord,
					"dblOneTimeAmount"    => $dblOneTimeAmount,
					"sPaymentDescription" => $sPaymentDescription,
					"sCCV2"               => $sCCV2,
					"sPassword"           => $sPassword
				),
				C3_RETURN_VALUE
			);
		}
		//Update Billing Info
		function UpdateCafeBilling( $sAccountID, $sPassword, $nAccountID, $sBillAddress1, $sBillAddress2, $sBillCity, $sBillState, $sBillCountry, $sBillPostalCode, $bWireTransfer, $bPayPal, $bOther, $sAccountExpiration, $sBillingFax )
		{
		return $this->Wrapper( 
			"UpdateCafeBilling", 
			$params = array( 
			   "sAccountID" => $sAccountID,
			   "sPassword" => $sPassword,
			   "nAccountID" => $nAccountID,
			   "sBillAddress1" => $sBillAddress1,
			   "sBillAddress2" => $sBillAddress2,
			   "sBillCity" => $sBillCity,
			   "sBillState" => $sBillState,
			   "sBillCountry" => $sBillCountry,
			   "sBillZip" => $sBillPostalCode,
			   "bWireTransfer" => $bWireTransfer,
			   "bPayPal" => $bPayPal,
			   "bOther" => $bOther,
			   "sAccountExpiration" => $sAccountExpiration,
			   "sBillingFax" => $sBillingFax
			),
			C3_RETURN_VALUE 
		);
	}
	
	function DoesAccountExist( $sContactEmail, $sContactName, $sCafeName )
	{
		return $this->Wrapper( 
			"DoesAccountExist", 
			$params = array( 
				"sContactEmail" => $sContactEmail,
				"sContactName" => $sContactName,
				"sCafeName" => $sCafeName
			),
			C3_RETURN_VALUE 
		);
	}
	function AddRecurringbilling_old( $dblRecurringAmount, $dblOneTimeAmount, $sDescription, $sFrequency, $sAddress, $sZipPostal, $sNameOnCard, $sCardNumber, $sCardExpiration, $sCVV2, $sStartDate, $bChargeNow, $sCafeID, $sEmail, $sCardType, $nAccountID )
	{
		return $this->Wrapper( 
			"AddRecurringbilling", 
			$params = array( 
				"dblRecurringAmount" => $dblRecurringAmount, 
				"dblOneTimeAmount" => $dblOneTimeAmount, 
				"sDescription" => $sDescription, 
				"sFrequency" => $sFrequency, 
				"sAddress" => $sAddress, 
				"sZipPostal" => $sZipPostal, 
				"sNameOnCard" => $sNameOnCard, 
				"sCardNumber" => $sCardNumber, 
				"sCardExpiration" => $sCardExpiration, 
				"sCVV2" => $sCVV2, 
				"sStartDate" => $sStartDate, 
				"bChargeNow" => $bChargeNow, 
				"sCafeID" => $sCafeID, 
				"sEmail" => $sEmail, 
				"sCardType" => $sCardType, 
				"nAccountID" => $nAccountID
			),
			C3_RETURN_VALUE 
		);
	}
	function EditRecurringbilling_old( $sCafeAccountID, $sPassword, $CafeID, $sAdminPassword, $dblOneTimeAmount, $dblAmount, $sDescription, $sFrequency, $sAddress, $sZipPostal, $sNameOnCard, $sCardNumber, $sCardExpiration, $sCVV2, $sStartDate, $sEmail, $sProfileID, $sCardType, $nAccountID )
	{
		return $this->Wrapper( 
			"EditRecurringbilling", 
			$params = array( 
				"sCafeAccountID" => $sCafeAccountID, 
				"sPassword" => $sPassword, 
				"CafeID" => $CafeID, 
				"sAdminPassword" => $sAdminPassword, 
				"dblOneTimeAmount" => $dblOneTimeAmount, 
				"dblAmount" => $dblAmount, 
				"sDescription" => $sDescription, 
				"sFrequency" => $sFrequency, 
				"sAddress" => $sAddress, 
				"sZipPostal" => $sZipPostal, 
				"sNameOnCard" => $sNameOnCard, 
				"sCardNumber" => $sCardNumber, 
				"sCardExpiration" => $sCardExpiration, 
				"sCVV2" => $sCVV2, 
				"sStartDate" => $sStartDate, 
				"sEmail" => $sEmail, 
				"sProfileID" => $sProfileID, 
				"sCardType" => $sCardType, 
				"nAccountID" => $nAccountID
			),
			C3_RETURN_VALUE 
		);
	}
	
	function BuySeatsNonRecurring( $sPassword, $dblOneTimeAmount, $sDescription, $sCVV2, $accountRecord )
	{
		return $this->Wrapper( 
			"BuySeatsNonRecurring", 
			$params = array( 
				"sPassword" => $sPassword, 
				"dblOneTimeAmount" => $dblOneTimeAmount, 
				"sDescription" => $sDescription, 
				"sCVV2" => $sCVV2, 
				"accountRecord" => $accountRecord
			),
			C3_RETURN_VALUE 
		);
	}
	
	function AddRecurringbilling( $sPassword, $dblOneTimeAmount, $sDescription, $sCVV2, $bChargeNow, $accountRecord )
	{
		return $this->Wrapper( 
			"AddRecurringbilling", 
			$params = array( 
				"sPassword" => $sPassword, 
				"dblOneTimeAmount" => $dblOneTimeAmount, 
				"sDescription" => $sDescription, 
				"sCVV2" => $sCVV2, 
				"bChargeNow" => $bChargeNow, 
				"accountRecord" => $accountRecord
			),
			C3_RETURN_VALUE 
		);
	}
	
	
	function EditRecurringbilling( $sPassword, $dblOneTimeAmount, $sDescription, $sCVV2, $nOldSeatCount, $accountRecord )
	{
		return $this->Wrapper( 
			"EditRecurringbilling", 
			$params = array( 
				"accountRecord" => $accountRecord,
				"sPassword" => $sPassword, 
				"dblOneTimeAmount" => $dblOneTimeAmount, 
				"sDescription" => $sDescription, 
				"sCVV2" => $sCVV2, 
				"sDescription" => $sDescription, 
				"nOldSeatCount" => $nOldSeatCount
			),
			C3_RETURN_VALUE 
		);
	}
	
	function BuyTime( $sPassword, $nMinutes, $dblAmount, $sDescription, $sCVV2, $accountRecord )
	{
		return $this->Wrapper( 
			"BuyTime", 
			$params = array( 
				"sPassword" => $sPassword, 
				"nMinutes" => $nMinutes, 
				"dblAmount" => $dblAmount, 
				"sDescription" => $sDescription, 
				"sCVV2" => $sCVV2, 
				"accountRecord" => $accountRecord
			),
			C3_RETURN_VALUE 
		);
	}
	
	function SetBillType( $sCafeAccountID, $sPassword, $nVTTID, $nBillingType )
	{
		return $this->Wrapper( 
			"SetBillType", 
			$params = array( 
				"sCafeAccountID" => $sCafeAccountID,
				"sPassword" => $sPassword,
				"nVTTID" => $nVTTID,
				"nBillingType" => $nBillingType
			),
			C3_RETURN_VALUE 
		);
	}
	function GetDiscount( $sPromoCode )
	{
		// The promotion codes the café site shipped with (discount_codes.php).
		// discount.php reads ->nDiscount (a percentage) and ->sDescription,
		// and treats FALSE as an unknown code.
		$discounts = array();
		include dirname( dirname( dirname( __FILE__ ) ) ) . '/discount_codes.php';
		$code = strtolower( trim( (string)$sPromoCode ) );
		if ( $code === '' || !isset( $discounts[ $code ] ) )
		{
			return FALSE;
		}
		$obj = new stdClass();
		$obj->sPromoCode   = $code;
		$obj->nDiscount    = (int)$discounts[ $code ];
		$obj->sDescription = $obj->nDiscount . '% discount applied.';
		return $obj;
	}
	function UpdateCertStatus( $sCafeAccountid, $sPassword, $nVTTPCID, $nStatus )
	{
		return $this->Wrapper( 
			"UpdateCertStatus", 
			$params = array( 
				"sCafeAccountid" => $sCafeAccountid,
				"sPassword" => $sPassword,
				"nVTTPCID" => $nVTTPCID,
				"nStatus" => $nStatus
			),
			C3_RETURN_VALUE 
		);
	}
	
}

?>