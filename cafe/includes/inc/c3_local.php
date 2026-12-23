<?php
/**
 * Local implementation of the C3 account service the café site was built on.
 *
 * C3_Wrapper::Wrapper() used to send every call to a SOAP endpoint
 * (c3accounts.asmx). It now hands the same function name and named
 * parameters to C3Local::call(), which answers from the cafe_* tables in the
 * CMS database (see cms/cafe_accounts.php). Results keep the shapes the pages
 * were written against -- objects with s- and n-prefixed properties, and lists under
 * ->diffgram->NewDataSet (or ->diffgram->dsDevice for PCs).
 *
 * Every call that touches an account is authenticated with the café ID and
 * the secret the café site holds for the login (a session token; a password
 * works too), and every location or PC it names must belong to that café.
 */

require_once dirname( dirname( dirname( dirname( __FILE__ ) ) ) ) . '/cms/cafe_accounts.php';

class C3LocalError extends Exception {}

class C3Local
{
	/** @var PDO */
	private $db;

	function __construct( PDO $db )
	{
		$this->db = $db;
		cafe_accounts_ensure_schema( $db );
	}

	/**
	 * Run one C3 function. Throws C3LocalError with the message the café
	 * pages should show when the call fails.
	 */
	function call( $function, array $p )
	{
		$method = 'fn_' . $function;
		if ( !method_exists( $this, $method ) )
		{
			throw new C3LocalError( "$function is not available." );
		}
		return $this->$method( $p );
	}

	// ------------------------------------------------------------------
	// helpers
	// ------------------------------------------------------------------

	/** First non-empty value among the given parameter names. */
	private function p( array $p, array $names, $default = '' )
	{
		foreach ( $names as $n )
		{
			if ( array_key_exists( $n, $p ) && $p[ $n ] !== null && $p[ $n ] !== '' )
			{
				return $p[ $n ];
			}
		}
		return $default;
	}

	/** The café account the call is made for, or an error. */
	private function auth( array $p )
	{
		$id     = (string)$this->p( $p, array( 'sAccountIdIn', 'sAccountId', 'sAccountID', 'sCafeAccountID', 'sCafeAccountid', 'sParentAccountID' ) );
		$secret = (string)$this->p( $p, array( 'sPasswordIn', 'sPassword', 'sCurrentPasswordIn' ) );
		$res    = cafe_account_authenticate( $this->db, $id, $secret );
		if ( !$res )
		{
			throw new C3LocalError( "The Account ID '" . $id . "' does not exist or password provided is invalid" );
		}
		return $res[ 0 ];
	}

	/** All rows (café first, then its locations) belonging to a café. */
	private function locations( array $acct, $include_closed = true )
	{
		$sql = 'SELECT * FROM cafe_accounts WHERE (id = ? OR parent_id = ?)'
			. ( $include_closed ? '' : " AND status <> 'Closed'" )
			. ' ORDER BY (parent_id IS NOT NULL), id';
		$stmt = $this->db->prepare( $sql );
		$stmt->execute( array( $acct[ 'id' ], $acct[ 'id' ] ) );
		return $stmt->fetchAll( PDO::FETCH_ASSOC );
	}

	/**
	 * A location of this café, named by numeric id or by its café ID string.
	 * An empty reference means the café's own (primary) location.
	 */
	private function location( array $acct, $ref )
	{
		$ref = trim( (string)$ref );
		if ( $ref === '' || $ref === '0' )
		{
			return $acct;
		}
		foreach ( $this->locations( $acct ) as $row )
		{
			if ( ( ctype_digit( $ref ) && (int)$row[ 'id' ] === (int)$ref )
				|| strcasecmp( $row[ 'cafe_account_id' ], $ref ) === 0 )
			{
				return $row;
			}
		}
		throw new C3LocalError( 'That location does not belong to this account.' );
	}

	/** A PC registered to one of this café's locations. */
	private function pc( array $acct, $pc_id )
	{
		$stmt = $this->db->prepare(
			'SELECT p.* FROM cafe_pcs p JOIN cafe_accounts a ON a.id = p.location_id
			  WHERE p.id = ? AND (a.id = ? OR a.parent_id = ?)' );
		$stmt->execute( array( (int)$pc_id, $acct[ 'id' ], $acct[ 'id' ] ) );
		$row = $stmt->fetch( PDO::FETCH_ASSOC );
		if ( !$row )
		{
			throw new C3LocalError( 'That PC does not belong to this account.' );
		}
		return $row;
	}

	private static function dataset( array $rows, $key = 'NewDataSet' )
	{
		$obj = new stdClass();
		$obj->diffgram = new stdClass();
		$obj->diffgram->$key = $rows;
		return $obj;
	}

	/** .NET-style timestamp, which is what C3 returned and the pages slice. */
	private static function dotnet_time( $mysql )
	{
		if ( !$mysql )
		{
			return '';
		}
		return date( 'Y-m-d\TH:i:s', strtotime( $mysql ) ) . '.0000000-08:00';
	}

	/** The C3 account record for a café or location row. */
	private function record( array $row )
	{
		$parent = null;
		if ( $row[ 'parent_id' ] !== null )
		{
			$stmt = $this->db->prepare( 'SELECT cafe_account_id FROM cafe_accounts WHERE id = ?' );
			$stmt->execute( array( $row[ 'parent_id' ] ) );
			$parent = $stmt->fetchColumn();
		}
		$o = new stdClass();
		$o->bAuthenticated = true;
		$o->bAdministrator = $row[ 'parent_id' ] === null;
		$o->nAccountId     = (int)$row[ 'id' ];
		$o->nVttId         = (int)$row[ 'id' ];
		$o->sCafeAccountId = $row[ 'cafe_account_id' ];
		$o->sType          = 'Cafe';
		$o->sStatus        = $row[ 'status' ];
		$o->nEnabled       = in_array( strtolower( $row[ 'status' ] ), array( 'closed', 'pending' ), true ) ? 0 : 1;
		$o->sCafeName      = $row[ 'name' ];
		$o->sCafeOwner     = $row[ 'owner' ];
		$o->sAttention     = $row[ 'owner' ];
		$o->sEmail         = $row[ 'email' ];
		$o->sPublicEmail   = $row[ 'email' ];
		$o->sAddress1      = $row[ 'address1' ];
		$o->sAddress2      = $row[ 'address2' ];
		$o->sCity          = $row[ 'city' ];
		$o->sState         = $row[ 'state' ];
		$o->sPostalCode    = $row[ 'postal_code' ];
		$o->sCountry       = $row[ 'country' ];
		$o->sPhone         = $row[ 'phone' ];
		$o->sURL           = $row[ 'url' ];
		$o->sUrl           = $row[ 'url' ];
		$o->nDirectory     = (int)$row[ 'directory' ];
		$o->bDirectory     = (int)$row[ 'directory' ] ? 'true' : 'false';
		$o->sContactEmail  = $row[ 'contact_email' ];
		$o->sContactPhone  = $row[ 'contact_phone' ];
		$o->sContactAltPhone = $row[ 'contact_alt_phone' ];
		$o->sContactFax    = $row[ 'contact_fax' ];
		$o->sTechContactName  = $row[ 'tech_name' ];
		$o->sTechContactEmail = $row[ 'tech_email' ];
		$o->sTechContactPhone = $row[ 'tech_phone' ];
		$o->sTechContactAltPhone = $row[ 'tech_alt_phone' ];
		$o->sTechContactFax   = $row[ 'tech_fax' ];
		$o->sBillName      = $row[ 'bill_name' ];
		$o->sBillAddress1  = $row[ 'bill_address1' ];
		$o->sBillAddress2  = $row[ 'bill_address2' ];
		$o->sBillCity      = $row[ 'bill_city' ];
		$o->sBillState     = $row[ 'bill_state' ];
		$o->sBillPostalCode = $row[ 'bill_postal_code' ];
		$o->sBillCountry   = $row[ 'bill_country' ];
		$o->sBillPhone     = $row[ 'bill_phone' ];
		$o->sBillingFax    = $row[ 'bill_fax' ];
		$o->nBillType      = (int)$row[ 'bill_type' ];
		$o->nConcurrentSteamConnections = (int)$row[ 'seats' ];
		$o->nBetaSeats     = 0;
		$o->nRemainingTime = (int)$row[ 'remaining_minutes' ];
		$o->sRecurringFrequency = $row[ 'recurring_frequency' ];
		$o->dblRecurringAmount  = (float)$row[ 'recurring_amount' ];
		$o->sNextPayment   = $row[ 'next_payment' ];
		$o->sLastPayment   = '';
		$o->sRecurringProfileID = '';
		$o->sAccountExpiration  = $row[ 'expiration' ] ? $row[ 'expiration' ] . 'T00:00:00' : '';
		$o->AccountExpiration   = $o->sAccountExpiration;
		$o->sLicenseVersion = $row[ 'license_version' ];
		$o->sStartDate     = self::dotnet_time( $row[ 'created' ] );
		$o->sDateClosed    = self::dotnet_time( $row[ 'closed' ] );
		$o->dPasswordLastChanged = $row[ 'password_changed' ]
			? self::dotnet_time( $row[ 'password_changed' ] ) : CAFE_PASSWORD_UNSET;
		$o->sOwnerAccountID = $parent ? $parent : '';
		$o->sRepAccountID  = '';
		$o->srepAccountID  = '';
		$o->sPromoExpiration = '';
		$o->sTerms         = '';
		// No card data is kept: billing was Valve's, and an emulator has no
		// business storing card numbers.
		$o->sNameOnCard = $o->sCardType = $o->sCardNumber = $o->sCardExpiration = '';
		$o->sWireTransfer = $o->sPayPal = $o->sOther = 'false';
		$stmt = $this->db->prepare( 'SELECT COUNT(*) FROM cafe_pcs WHERE location_id = ? AND has_cert = 1' );
		$stmt->execute( array( $row[ 'id' ] ) );
		$o->nHasCerts = (int)$stmt->fetchColumn();
		return $o;
	}

	/** Write address/contact fields given as column => value. */
	private function update_row( $id, array $fields )
	{
		$fields = array_intersect_key( $fields, array_flip( cafe_account_columns() ) );
		if ( !$fields )
		{
			return;
		}
		if ( isset( $fields[ 'country' ] ) )
		{
			$fields[ 'country' ] = cafe_country_code( $this->db, (string)$fields[ 'country' ] );
		}
		$set = array();
		foreach ( array_keys( $fields ) as $c )
		{
			$set[] = "$c = ?";
		}
		$vals   = array_values( $fields );
		$vals[] = $id;
		$this->db->prepare( 'UPDATE cafe_accounts SET ' . implode( ', ', $set ) . ' WHERE id = ?' )->execute( $vals );
	}

	private static function truthy( $v )
	{
		return in_array( strtolower( trim( (string)$v ) ), array( '1', 'true', 'on', 'yes' ), true ) ? 1 : 0;
	}

	/** Address fields as the Update* calls pass them. */
	private function address_fields( array $p )
	{
		$f = array();
		$map = array( 'sCafeName' => 'name', 'sAddress1' => 'address1', 'sAddress2' => 'address2',
			'sCity' => 'city', 'sState' => 'state', 'sPostalCode' => 'postal_code', 'sPhone' => 'phone',
			'sURL' => 'url' );
		foreach ( $map as $k => $c )
		{
			if ( array_key_exists( $k, $p ) && $p[ $k ] !== null )
			{
				$f[ $c ] = trim( (string)$p[ $k ] );
			}
		}
		$country = $this->p( $p, array( 'sCountryCode', 'sCountry' ), null );
		if ( $country !== null )
		{
			$f[ 'country' ] = $country;
		}
		$dir = $this->p( $p, array( 'bDirectory', 'nDirectory' ), null );
		if ( $dir !== null )
		{
			$f[ 'directory' ] = self::truthy( $dir );
		}
		if ( isset( $f[ 'name' ] ) && $f[ 'name' ] === '' )
		{
			unset( $f[ 'name' ] );
		}
		return $f;
	}

	private function pc_record( array $row, array $loc_names )
	{
		$o = new stdClass();
		$o->vttPCID      = (int)$row[ 'id' ];
		$o->deviceName   = $row[ 'name' ];
		$o->IPAddress    = $row[ 'ip_address' ];
		$o->MACAddress   = $row[ 'mac_address' ];
		$o->locationID   = (int)$row[ 'location_id' ];
		$o->locationName = isset( $loc_names[ $row[ 'location_id' ] ] ) ? $loc_names[ $row[ 'location_id' ] ] : '';
		$o->publicKey    = $row[ 'has_cert' ] ? 'True' : 'False';
		$o->Enabled      = $row[ 'enabled' ] ? 'True' : 'False';
		$o->created      = self::dotnet_time( $row[ 'created' ] );
		return $o;
	}

	private function add_pc( array $acct, $loc_ref, $name, $ip, $mac = '' )
	{
		$loc  = $this->location( $acct, $loc_ref );
		$ip   = trim( (string)$ip );
		$mac  = strtoupper( trim( (string)$mac ) );
		$name = trim( (string)$name );
		if ( $ip !== '' && !filter_var( $ip, FILTER_VALIDATE_IP ) )
		{
			throw new C3LocalError( "'$ip' is not a valid IP address." );
		}
		if ( $ip === '' && $mac === '' )
		{
			throw new C3LocalError( 'An IP address is required.' );
		}
		if ( $ip !== '' )
		{
			$stmt = $this->db->prepare(
				'SELECT COUNT(*) FROM cafe_pcs p JOIN cafe_accounts a ON a.id = p.location_id
				  WHERE p.ip_address = ? AND p.enabled = 1 AND (a.id = ? OR a.parent_id = ?)' );
			$stmt->execute( array( $ip, $acct[ 'id' ], $acct[ 'id' ] ) );
			if ( $stmt->fetchColumn() )
			{
				throw new C3LocalError( "A PC with the IP address $ip is already registered." );
			}
		}
		$this->db->prepare( 'INSERT INTO cafe_pcs (location_id, name, ip_address, mac_address, has_cert, enabled, created)
		                     VALUES (?, ?, ?, ?, 0, 1, NOW())' )
			->execute( array( $loc[ 'id' ], $name, $ip, $mac ) );
		return (int)$this->db->lastInsertId();
	}

	// ------------------------------------------------------------------
	// accounts
	// ------------------------------------------------------------------

	function fn_AuthenticateC3Account( array $p )
	{
		$id     = (string)$this->p( $p, array( 'sAccountIdIn' ) );
		$secret = (string)$this->p( $p, array( 'sPasswordIn' ) );
		$res    = cafe_account_authenticate( $this->db, $id, $secret );
		if ( !$res && cafe_account_is_pending( $this->db, $id, $secret ) )
		{
			throw new C3LocalError( 'This account is waiting for approval.' );
		}
		if ( !$res )
		{
			throw new C3LocalError( "The Account ID '" . $id . "' does not exist or password provided is invalid" );
		}
		$o = $this->record( $res[ 0 ] );
		// The secret the café site should keep for this login from now on.
		$o->sSessionToken = $res[ 1 ];
		return $o;
	}

	function fn_Logout( array $p )
	{
		cafe_account_logout( $this->db, (string)$this->p( $p, array( 'sPasswordIn' ) ) );
		return true;
	}

	function fn_UpdateAccountPassword( array $p )
	{
		$acct = $this->auth( $p );
		$new  = (string)$this->p( $p, array( 'sNewPasswordIn' ) );
		if ( !cafe_password_is_valid( $new ) )
		{
			throw new C3LocalError( 'The new password does not meet the password requirements.' );
		}
		cafe_account_set_password( $this->db, (int)$acct[ 'id' ], $new );
		return 'true';
	}

	function fn_ResetAccountPassword( array $p )
	{
		// Password resets are mailed in C3; the café site has them switched
		// off, and an emulator has no mail to send them with.
		throw new C3LocalError( 'Resetting of passwords is currently disabled.' );
	}

	function fn_UpdateLicenseAgreement( array $p )
	{
		$acct = $this->auth( $p );
		$this->update_row( $acct[ 'id' ], array( 'license_version' => (string)$this->p( $p, array( 'sLicenseVersion' ), '1.0' ) ) );
		return true;
	}

	function fn_DoesAccountExist( array $p )
	{
		cafe_accounts_ensure_schema( $this->db );
		$stmt = $this->db->prepare( "SELECT COUNT(*) FROM cafe_accounts WHERE parent_id IS NULL AND status <> 'Closed'
		                              AND (email = ? OR (name = ? AND owner = ?))" );
		$stmt->execute( array( (string)$p[ 'sContactEmail' ], (string)$p[ 'sCafeName' ], (string)$p[ 'sContactName' ] ) );
		return (int)$stmt->fetchColumn();
	}

	/**
	 * The café site's own signup. The record arrives as the accountRecord
	 * object signup.php builds; the request is filed and the account opened
	 * in one step, like the CMS form does (Pending unless signups are approved
	 * automatically).
	 */
	function fn_AddCafe( array $p )
	{
		$r = (array)$p[ 'accountRecord' ];
		$get = function ( $k ) use ( $r ) { return isset( $r[ $k ] ) ? trim( (string)$r[ $k ] ) : ''; };
		if ( $get( 'sCafeName' ) === '' || $get( 'sContactEmail' ) === '' )
		{
			throw new C3LocalError( 'The cafe name and contact email are required.' );
		}
		$password = (string)$this->p( $p, array( 'sPassword' ) );
		if ( $password !== '' && !cafe_password_is_valid( $password ) )
		{
			throw new C3LocalError( 'The password must be at least 8 characters with an upper case letter, a lower case letter and a number.' );
		}
		$owner = preg_split( '/\s+/', $get( 'sCafeOwner' ), 2 );
		$res = cafe_account_register( $this->db, array(
			'company'       => $get( 'sCafeName' ),
			'address1'      => $get( 'sAddress1' ),
			'address2'      => $get( 'sAddress2' ),
			'city'          => $get( 'sCity' ),
			'state'         => $get( 'sState' ),
			'zip'           => $get( 'sPostalCode' ),
			'country'       => $get( 'sCountry' ),
			'firstname'     => count( $owner ) > 1 ? $owner[ 0 ] : '',
			'lastname'      => count( $owner ) > 1 ? $owner[ 1 ] : $owner[ 0 ],
			'email'         => $get( 'sContactEmail' ),
			'phone'         => $get( 'sContactPhone' ),
			'fax'           => $get( 'sContactFax' ),
			'locations'     => 1,
			'seats'         => (int)$get( 'nSeats' ),
			'prepaid_hours' => (string)round( (int)$get( 'nMinutes' ) / 60, 2 ),
			'ship_name'     => $get( 'sNameOnCard' ),
			'ship_address1' => $get( 'sBillAddress1' ),
			'ship_address2' => $get( 'sBillAddress2' ),
			'ship_city'     => $get( 'sBillCity' ),
			'ship_state'    => $get( 'sBillState' ),
			'ship_zip'      => $get( 'sBillPostalCode' ),
			'ship_country'  => $get( 'sBillCountry' ),
			'directory'     => $get( 'nDirectory' ) ? 'yes' : 'no',
			'contact_email' => $get( 'sTechContactEmail' ),
			'ship_phone'    => $get( 'sTechContactPhone' ),
			'wire_transfer' => 'no',
		), array(
			'owner'             => $get( 'sCafeOwner' ),
			'email'             => $get( 'sEmail' ) !== '' ? $get( 'sEmail' ) : $get( 'sContactEmail' ),
			'url'               => $get( 'sURL' ),
			'contact_alt_phone' => $get( 'sContactAltPhone' ),
			'tech_name'         => $get( 'sTechContactName' ),
			'tech_phone'        => $get( 'sTechContactPhone' ),
			'tech_alt_phone'    => $get( 'sTechContactAltPhone' ),
			'tech_fax'          => $get( 'sTechContactFax' ),
			'bill_fax'          => $get( 'sBillingFax' ),
			'bill_type'         => (int)$get( 'nBillType' ) ?: 2,
			'recurring_frequency' => $get( 'sRecurringFrequency' ),
			'next_payment'      => $get( 'sNextPayment' ),
		), $password !== '' ? $password : null );

		if ( function_exists( 'cms_create_notification' ) )
		{
			try {
				cms_create_notification( 'Cafe Signup', 'New cyber cafe signup from ' . $get( 'sCafeName' ) . ( $res[ 'status' ] === 'Pending' ? ' (waiting for approval)' : '' ) );
			} catch ( Throwable $e ) {
			}
		}
		$acct = cafe_account_by_login( $this->db, $res[ 'cafe_account_id' ] );
		$o = $this->record( $acct );
		$o->sGeneratedPassword = $res[ 'password' ];
		return $o;
	}

	/** Seats / prepaid time chosen at signup land on the account here. */
	function fn_SetProvision( array $p )
	{
		$acct = cafe_account_by_login( $this->db, (string)$p[ 'sCafeAccountID' ] );
		if ( !$acct )
		{
			throw new C3LocalError( 'Unknown account.' );
		}
		$this->update_row( $acct[ 'id' ], array(
			'seats'             => (int)$p[ 'nSeats' ],
			'remaining_minutes' => (int)$p[ 'nMinutes' ],
			'bill_type'         => (int)$p[ 'nBillType' ],
		) );
		return true;
	}

	function fn_UpdateCafeBilling( array $p )
	{
		$acct = $this->auth( $p );
		$this->update_row( $acct[ 'id' ], array(
			'bill_address1'    => (string)$p[ 'sBillAddress1' ],
			'bill_address2'    => (string)$p[ 'sBillAddress2' ],
			'bill_city'        => (string)$p[ 'sBillCity' ],
			'bill_state'       => (string)$p[ 'sBillState' ],
			'bill_country'     => cafe_country_code( $this->db, (string)$p[ 'sBillCountry' ] ),
			'bill_postal_code' => (string)$p[ 'sBillZip' ],
			'bill_fax'         => (string)$p[ 'sBillingFax' ],
		) );
		return true;
	}

	function fn_SetBillType( array $p )
	{
		$acct = $this->auth( $p );
		$this->update_row( $acct[ 'id' ], array( 'bill_type' => (int)$p[ 'nBillingType' ] ) );
		return true;
	}

	function fn_GetBillTypes( array $p )
	{
		$rows = array();
		foreach ( array( 1 => 'Prepaid Time', 2 => 'Subscription Seats', 3 => 'Pay as you go',
			4 => 'Prepaid Time, then Pay as you go', 5 => 'Korea Contest', 6 => 'Seats plus Time' ) as $id => $d )
		{
			$o = new stdClass();
			$o->ID = $id;
			$o->code = $d;
			$o->description = $d;
			$rows[] = $o;
		}
		return self::dataset( $rows );
	}

	function fn_GetCountries( array $p )
	{
		$rows = array();
		foreach ( cafe_country_list( $this->db ) as $code => $name )
		{
			$o = new stdClass();
			$o->code = $code;
			$o->description = $name;
			$rows[] = $o;
		}
		return self::dataset( $rows );
	}

	// ------------------------------------------------------------------
	// locations
	// ------------------------------------------------------------------

	function fn_GetAccountLocations( array $p )
	{
		$acct = $this->auth( $p );
		$rows = array();
		foreach ( $this->locations( $acct ) as $row )
		{
			$o = $this->record( $row );
			$o->locationID    = (int)$row[ 'id' ];
			$o->cafeAccountID = $row[ 'cafe_account_id' ];
			$o->locationName  = $row[ 'name' ];
			$o->status        = $row[ 'status' ];
			$o->bPrimaryLocation = $row[ 'parent_id' ] === null;
			$rows[] = $o;
		}
		return self::dataset( $rows );
	}

	function fn_GetLocationDetails( array $p )
	{
		$acct = $this->auth( $p );
		return $this->record( $this->location( $acct, $this->p( $p, array( 'sLocationAccountIdIn' ) ) ) );
	}

	function fn_AddCafeLocation( array $p )
	{
		$acct = $this->auth( $p );
		$f = $this->address_fields( $p );
		if ( empty( $f[ 'name' ] ) )
		{
			throw new C3LocalError( 'A location name is required.' );
		}
		$f += array( 'owner' => (string)$this->p( $p, array( 'sAttention' ), $acct[ 'owner' ] ),
			'email' => $acct[ 'email' ], 'bill_type' => $acct[ 'bill_type' ] );
		$id = cafe_account_insert( $this->db, $f, (int)$acct[ 'id' ] );
		$stmt = $this->db->prepare( 'SELECT * FROM cafe_accounts WHERE id = ?' );
		$stmt->execute( array( $id ) );
		return $this->record( $stmt->fetch( PDO::FETCH_ASSOC ) );
	}

	function fn_UpdateCafeDetails( array $p )
	{
		$acct = $this->auth( $p );
		$this->update_row( $acct[ 'id' ], $this->address_fields( $p ) );
		return true;
	}

	function fn_UpdateLocationDetails( array $p )
	{
		$acct = $this->auth( $p );
		$loc  = $this->location( $acct, $this->p( $p, array( 'sLocationAccountID' ) ) );
		$this->update_row( $loc[ 'id' ], $this->address_fields( $p ) );
		return true;
	}

	function fn_UpdateCafeLocation( array $p )
	{
		$acct = $this->auth( $p );
		$loc  = $this->location( $acct, $this->p( $p, array( 'nAccountID' ) ) );
		$f = $this->address_fields( $p );
		if ( array_key_exists( 'sAttention', $p ) && $p[ 'sAttention' ] !== null )
		{
			$f[ 'owner' ] = (string)$p[ 'sAttention' ];
		}
		$this->update_row( $loc[ 'id' ], $f );
		return true;
	}

	function fn_UpdateContacts( array $p )
	{
		$acct = $this->auth( $p );
		$loc  = $this->location( $acct, $this->p( $p, array( 'nAccountID' ) ) );
		$map = array( 'sContactName' => 'owner', 'sContactEmail' => 'contact_email',
			'sContactPhone' => 'contact_phone', 'sContactAltPhone' => 'contact_alt_phone',
			'sContactFax' => 'contact_fax', 'sTechContact' => 'tech_name',
			'sTechContactEmail' => 'tech_email', 'sTechContactPhone' => 'tech_phone',
			'sTechContactAltPhone' => 'tech_alt_phone', 'sTechContactFax' => 'tech_fax' );
		$f = array();
		foreach ( $map as $k => $c )
		{
			if ( array_key_exists( $k, $p ) && $p[ $k ] !== null )
			{
				$f[ $c ] = trim( (string)$p[ $k ] );
			}
		}
		$this->update_row( $loc[ 'id' ], $f );
		return true;
	}

	// ------------------------------------------------------------------
	// PCs
	// ------------------------------------------------------------------

	function fn_GetAllPCs( array $p )
	{
		$acct  = $this->auth( $p );
		$names = array();
		foreach ( $this->locations( $acct ) as $row )
		{
			$names[ $row[ 'id' ] ] = $row[ 'name' ];
		}
		$ref = $this->p( $p, array( 'nAccountID' ) );
		if ( $ref === '' )
		{
			$ids = array_keys( $names );
		}
		else
		{
			$loc = $this->location( $acct, $ref );
			$ids = array( (int)$loc[ 'id' ] );
		}
		$stmt = $this->db->prepare( 'SELECT * FROM cafe_pcs WHERE location_id IN ('
			. implode( ',', array_map( 'intval', $ids ) ) . ') AND enabled = 1 ORDER BY id' );
		$stmt->execute();
		$rows = array();
		foreach ( $stmt->fetchAll( PDO::FETCH_ASSOC ) as $row )
		{
			$rows[] = $this->pc_record( $row, $names );
		}
		return self::dataset( $rows, 'dsDevice' );
	}

	function fn_AddPC( array $p )
	{
		$acct = $this->auth( $p );
		return $this->add_pc( $acct, $this->p( $p, array( 'nAccountID', 'nLocationID' ) ),
			$this->p( $p, array( 'sPCName' ) ), $this->p( $p, array( 'sIPAddress' ) ),
			$this->p( $p, array( 'sMacAddress' ) ) );
	}

	function fn_AddPCbyIP( array $p )
	{
		$acct = $this->auth( $p );
		return $this->add_pc( $acct, $this->p( $p, array( 'nLocationID' ) ),
			$this->p( $p, array( 'sPCName' ) ), $this->p( $p, array( 'sIPAddress' ) ) );
	}

	function fn_AddPCbyMAC( array $p )
	{
		$acct = $this->auth( $p );
		return $this->add_pc( $acct, $this->p( $p, array( 'nLocationID' ) ),
			$this->p( $p, array( 'sPCName' ) ), '', $this->p( $p, array( 'sMACAddress' ) ) );
	}

	function fn_AddPCsbyIPRange( array $p )
	{
		$acct  = $this->auth( $p );
		$start = ip2long( (string)$p[ 'sIPAddressStart' ] );
		$end   = ip2long( (string)$p[ 'sIPAddressEnd' ] );
		if ( $start === false || $end === false || $end < $start || $end - $start > 1024 )
		{
			throw new C3LocalError( 'The IP address range is not valid.' );
		}
		for ( $ip = $start; $ip <= $end; $ip++ )
		{
			try {
				$this->add_pc( $acct, '', '', long2ip( $ip ) );
			} catch ( C3LocalError $e ) {
				// Already registered: skip it, as C3 did.
			}
		}
		return true;
	}

	function fn_UpdatePC( array $p )
	{
		$acct = $this->auth( $p );
		$pc   = $this->pc( $acct, $this->p( $p, array( 'nVTTPCID' ) ) );
		$f    = array();
		$loc_ref = $this->p( $p, array( 'nAccountID' ) );
		if ( $loc_ref !== '' )
		{
			$f[ 'location_id' ] = (int)$this->location( $acct, $loc_ref )[ 'id' ];
		}
		if ( trim( (string)$this->p( $p, array( 'sPCName' ) ) ) !== '' )
		{
			$f[ 'name' ] = trim( (string)$p[ 'sPCName' ] );
		}
		$ip = trim( (string)$this->p( $p, array( 'sIPAddress' ) ) );
		if ( $ip !== '' )
		{
			if ( !filter_var( $ip, FILTER_VALIDATE_IP ) )
			{
				throw new C3LocalError( "'$ip' is not a valid IP address." );
			}
			$f[ 'ip_address' ] = $ip;
		}
		if ( $f )
		{
			$set = implode( ', ', array_map( function ( $c ) { return "$c = ?"; }, array_keys( $f ) ) );
			$vals = array_values( $f );
			$vals[] = $pc[ 'id' ];
			$this->db->prepare( "UPDATE cafe_pcs SET $set WHERE id = ?" )->execute( $vals );
		}
		return true;
	}

	function fn_DeletePC( array $p )
	{
		$acct = $this->auth( $p );
		$pc   = $this->pc( $acct, $this->p( $p, array( 'nVttPcIdIn' ) ) );
		$this->db->prepare( 'DELETE FROM cafe_pcs WHERE id = ?' )->execute( array( $pc[ 'id' ] ) );
		return true;
	}

	function fn_UpdateCertStatus( array $p )
	{
		$acct = $this->auth( $p );
		$pc   = $this->pc( $acct, $this->p( $p, array( 'nVTTPCID' ) ) );
		$this->db->prepare( 'UPDATE cafe_pcs SET has_cert = ? WHERE id = ?' )
			->execute( array( (int)$p[ 'nStatus' ] ? 1 : 0, $pc[ 'id' ] ) );
		$o = new stdClass();
		$o->bSuccess = true;
		$o->nVTTPCID = (int)$pc[ 'id' ];
		return $o;
	}

	// ------------------------------------------------------------------
	// usage
	// ------------------------------------------------------------------

	/** Location ids a stats call covers: one location, or the whole café. */
	private function stat_locations( array $acct, $ref )
	{
		if ( (string)$ref === '' )
		{
			return array_map( function ( $r ) { return (int)$r[ 'id' ]; }, $this->locations( $acct ) );
		}
		return array( (int)$this->location( $acct, $ref )[ 'id' ] );
	}

	private static function us_date( $d )
	{
		$t = strtotime( (string)$d );
		if ( $t === false )
		{
			throw new C3LocalError( "'$d' is not a valid date." );
		}
		return date( 'Y-m-d', $t );
	}

	private function hourly( array $ids, $date )
	{
		$day  = self::us_date( $date );
		$stmt = $this->db->prepare( 'SELECT HOUR(hour_start) AS h, SUM(minutes) AS m FROM cafe_usage
			WHERE location_id IN (' . implode( ',', $ids ) . ') AND hour_start >= ? AND hour_start < DATE_ADD(?, INTERVAL 1 DAY)
			GROUP BY HOUR(hour_start) ORDER BY h' );
		$stmt->execute( array( $day, $day ) );
		$rows = array();
		foreach ( $stmt->fetchAll( PDO::FETCH_ASSOC ) as $r )
		{
			$o = new stdClass();
			$o->hour    = sprintf( '%02d', $r[ 'h' ] );
			$o->minutes = (int)$r[ 'm' ];
			$rows[] = $o;
		}
		return self::dataset( $rows );
	}

	private function daily( array $ids, $start, $end )
	{
		$stmt = $this->db->prepare( 'SELECT DATE(hour_start) AS d, SUM(minutes) AS m FROM cafe_usage
			WHERE location_id IN (' . implode( ',', $ids ) . ') AND hour_start >= ? AND hour_start < DATE_ADD(?, INTERVAL 1 DAY)
			GROUP BY DATE(hour_start) ORDER BY d' );
		$stmt->execute( array( self::us_date( $start ), self::us_date( $end ) ) );
		$rows = array();
		foreach ( $stmt->fetchAll( PDO::FETCH_ASSOC ) as $r )
		{
			$o = new stdClass();
			$o->playDate = date( 'm/d/Y', strtotime( $r[ 'd' ] ) );
			$o->minutes  = (int)$r[ 'm' ];
			$rows[] = $o;
		}
		return self::dataset( $rows );
	}

	function fn_GetHourlyStats( array $p )
	{
		$acct = $this->auth( $p );
		return $this->hourly( $this->stat_locations( $acct, '' ), $p[ 'sDate' ] );
	}

	function fn_GetHourlyStatsForLocation( array $p )
	{
		$acct = $this->auth( $p );
		return $this->hourly( $this->stat_locations( $acct, (string)$p[ 'nLocationID' ] ), $p[ 'sDate' ] );
	}

	function fn_GetDailyStats( array $p )
	{
		$acct = $this->auth( $p );
		// GetDailyStatsLocation sends nAccountId (one location); GetDailyStats
		// sends nVttID, which C3 used for the whole café.
		$ref = isset( $p[ 'nAccountId' ] ) ? (string)$p[ 'nAccountId' ] : '';
		return $this->daily( $this->stat_locations( $acct, $ref ), $p[ 'sStartDate' ], $p[ 'sEndDate' ] );
	}

	function fn_getSumGameplay( array $p )
	{
		$acct = $this->auth( $p );
		$ids  = $this->stat_locations( $acct, (string)$p[ 'sLocationID' ] );
		$stmt = $this->db->prepare( 'SELECT COALESCE(SUM(minutes), 0) FROM cafe_usage
			WHERE location_id IN (' . implode( ',', $ids ) . ') AND hour_start >= ? AND hour_start < DATE_ADD(?, INTERVAL 1 DAY)' );
		$stmt->execute( array( self::us_date( $p[ 'sStartDate' ] ), self::us_date( $p[ 'sEndDate' ] ) ) );
		return (int)$stmt->fetchColumn();
	}

	// ------------------------------------------------------------------
	// billing calls the signup form makes; there is nothing to charge
	// ------------------------------------------------------------------

	function fn_AddRecurringbilling( array $p ) { return true; }
	function fn_EditRecurringbilling( array $p ) { return true; }
	function fn_BuySeatsNonRecurring( array $p ) { return true; }
	function fn_BuyTime( array $p ) { return true; }
	function fn_ReturnString( array $p ) { return (string)$p[ 'sStringIn' ]; }
	function fn_ReturnStringInt( array $p ) { return (int)$p[ 'nIntIn' ]; }
	function fn_IncrementCounter( array $p ) { return 1; }
}
