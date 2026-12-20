<?php
/**
 * "Add this PC" / "Install" -- the certificate step, in place of
 * CertRequests/GenRequest.asp and GenRequestExisting.asp.
 *
 * On the live site those ASP pages registered the PC with C3, had IE's
 * XEnroll ActiveX control generate a key pair and request a client
 * certificate from Valve's café CA, and secure/ then checked the installed
 * certificate over client-authenticated SSL. None of that can run here: Apache
 * does not execute ASP, browsers dropped ActiveX, and there is no Valve CA.
 *
 * What the certificate proved was "this request comes from that café PC".
 * The emulator identifies café PCs by address, so this step registers the
 * visiting PC under its address (or, for an existing PC, records its current
 * address) and marks it certified, then shows the same "Client Certificate
 * Verified" page the original flow ended on.
 */
session_start();

include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( !$user->bAuthenticated )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/loggedOut&goto=addPC";
	return;
}
if ( $_SERVER[ 'REQUEST_METHOD' ] !== 'POST' )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/addPC";
	return;
}

$c3      = new C3_Wrapper();
$ip      = isset( $_SERVER[ 'REMOTE_ADDR' ] ) ? (string)$_SERVER[ 'REMOTE_ADDR' ] : '';
$pc_name = trim( isset( $_POST[ 'add_name' ] ) ? (string)$_POST[ 'add_name' ] : '' );
$pc_id   = isset( $_POST[ 'VTTPCID' ] ) ? (int)$_POST[ 'VTTPCID' ] : 0;

if ( $pc_id > 0 )
{
	// "Install" beside a PC already in the list: this browser's address
	// becomes the PC's address.
	if ( $c3->UpdatePC( $user->sAccountId, $user->sPassword, "", "", "", $pc_id, $pc_name, $ip ) === FALSE )
	{
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/viewpcs";
		return;
	}
}
else
{
	if ( $pc_name === '' )
	{
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/addPC&adderror=" . urlencode( "Please enter a name for this PC." );
		return;
	}
	$loc   = isset( $_POST[ 'add_loc' ] ) ? (string)$_POST[ 'add_loc' ] : "";
	$pc_id = $c3->AddPC( $user->sAccountId, $user->sPassword, $loc, $user->nVttId, $pc_name, $ip );
	if ( !is_numeric( $pc_id ) )
	{
		$DISPLAY[ 'reload' ] = "index.php?area=cafe/addPC&name=" . urlencode( $pc_name )
			. "&adderror=" . urlencode( $c3->error !== "" ? $c3->error : "This PC could not be added." );
		return;
	}
}

if ( !is_object( $c3->UpdateCertStatus( $user->sAccountId, $user->sPassword, $pc_id, 1 ) ) )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/addPC&adderror=" . urlencode( $c3->error );
	return;
}

// Read by secure/index.php for the certificate details it used to take from
// the SSL client certificate.
$_SESSION[ 'cafe_certified_pc' ] = array(
	'id'   => (int)$pc_id,
	'name' => $pc_name,
	'ip'   => $ip,
	'cafe' => $user->sCafeName,
);
$_SESSION[ 'certed' ] = "YES";
$DISPLAY[ 'reload' ] = "secure/index.php";
