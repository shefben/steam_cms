<?php
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );

if ( $user->bAuthenticated && $user->dPasswordLastChanged == "1900-01-01T00:00:00.0000000-08:00" )
{
	$DISPLAY[ 'reload' ] = "index.php?area=cafe/passwordChange";
}

// Which chapter of the manual to show. index.php only sanitises "area", so the
// chapter name has to be checked here: it is pasted straight into a path, and
// a value like "../../../index" would otherwise read a file outside the manual
// directory. Anything that is not a plain chapter name falls back to the
// contents page, which is also what a bare index.php?area=cafe/cafeManual asks
// for.
$page = isset( $_REQUEST[ 'page' ] ) ? (string)$_REQUEST[ 'page' ] : "";
if ( !preg_match( '/^[A-Za-z0-9_-]+$/', $page ) )
{
	$page = "manual";
}

$page_file = 'includes/cafe/manual/' . strtolower( $page ) . '.html';
if ( !is_file( $page_file ) )
{
	// Several chapters the contents page links to were never recovered. Show
	// the contents rather than the empty page an unreadable file produced.
	$page_file = 'includes/cafe/manual/manual.html';
}

$DISPLAY[ 'content' ]  = file_get_contents( 'includes/cafe/manual/header.html' );
if ( $user->bAuthenticated && is_file( 'includes/inc/cafemanualmenu.html' ) )
{
	$DISPLAY[ 'content' ] .= file_get_contents( 'includes/inc/cafemanualmenu.html' );
}
$DISPLAY[ 'content' ] .= file_get_contents( $page_file );
$DISPLAY[ 'content' ] .= file_get_contents( 'includes/cafe/manual/footer.html' );
$DISPLAY[ 'title' ]    = "Caf&eacute; Manual - Valve Cyber Caf&eacute; Program";

if ( $user->bAuthenticated )
{
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_id%/", cafe_html( strtoupper( (string)$user->sCafeAccountId ) ), $DISPLAY[ 'content' ] );
	$DISPLAY[ 'content' ] = preg_replace( "/%cafe_name%/", cafe_html( ucwords( strtolower( (string)$user->sCafeName ) ) ), $DISPLAY[ 'content' ] );
}
?>