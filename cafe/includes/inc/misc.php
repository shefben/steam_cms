<?php

// convert a mac address to a standard 01-23-45-67-89-0a format
function mac_conversion( $address )
{
	$address = strtolower( $address );
	$address = preg_replace( "/[^0123456789abcdef]*/", "", $address );

	$return = 
		substr($address, 0, 2)."-".
		substr($address, 2, 2)."-".
		substr($address, 4, 2)."-".
		substr($address, 6, 2)."-".
		substr($address, 8, 2)."-".
		substr($address, 10, 2);

	return $return;
	
}

// checks if a string is one of the following valid MAC address formats:
//
//    01-23-45-67-89-ab
//    01:23:45:67:89:ab
//    0123.4567.89ab
//
function is_valid_mac_address( $address )
{
	$reg = "/^[0-9A-F][0-9A-F][:]{0,1}[-]{0,1}[0-9A-F][0-9A-F][:]{0,1}[-]{0,1}[\.]{0,1}[0-9A-F][0-9A-F][:]{0,1}[-]{0,1}[0-9A-F][0-9A-F][:]{0,1}[-]{0,1}[\.]{0,1}[0-9A-F][0-9A-F][:]{0,1}[-]{0,1}[0-9A-F][0-9A-F]$/i";
	$result = preg_match( $reg, $address );

	if( $result )
		return TRUE;
	else
		return FALSE;
}


// check for valid IP address
function is_valid_ip_address( $address )
{
	$address = explode( ".", (string)$address );

	if ( count( $address ) != 4 )
		return FALSE;

	foreach ( $address as $number )
		if ( $number < 0 || $number > 255 )
			return FALSE;

	return TRUE;
}


// sort complex array by specified index
function sort_by_index ( $array, $index, $order = 'asc', $natsort = FALSE, $case_sensitive = FALSE ) 
{
	if( is_array( $array ) && count( $array ) > 0 ) 
	{
		foreach( array_keys( $array ) as $key )
			$temp[ $key ] = $array[ $key ][ $index ];
		
		if( !$natsort ) 
			( $order=='asc' ) ? asort( $temp ) : arsort( $temp );
		else 
		{
			( $case_sensitive ) ? natsort( $temp ) : natcasesort( $temp );
			if ( $order!='asc' ) 
				$temp = array_reverse( $temp, TRUE );
		}

		foreach( array_keys( $temp ) as $key ) 
			( is_numeric( $key ) ) ? $sorted[ ] = $array[ $key ] : $sorted[ $key ] = $array[ $key ];

		return $sorted;
	}
	return $array;
}

function microtime_float()
{
   list($usec, $sec) = explode(" ", microtime());
   return ((float)$usec + (float)$sec);
}

function page_alert( $string )
{
	echo "<script>alert('$string');</script>";
}

function userIP(){
if (getenv('HTTP_CLIENT_IP')) {
     $ip = getenv('HTTP_CLIENT_IP');
} elseif (getenv('HTTP_X_FORWARDED_FOR')) {
     $ip = getenv('HTTP_X_FORWARDED_FOR');
} elseif (getenv('HTTP_X_FORWARDED')) {
     $ip = getenv('HTTP_X_FORWARDED');
} elseif (getenv('HTTP_FORWARDED_FOR')) {
     $ip = getenv('HTTP_FORWARDED_FOR');
} elseif (getenv('HTTP_FORWARDED')) {
     $ip = getenv('HTTP_FORWARDED');
} else {
     $ip = $_SERVER['REMOTE_ADDR'];
}
return $ip;
}
?>