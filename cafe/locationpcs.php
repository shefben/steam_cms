<?php
// Contents of the "LOCATION PCs" frame on the location details page.
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
include_once( 'includes/inc/pcframe.php' );

$DISPLAY[ 'content' ] = cafe_pc_frame( $user, isset( $_REQUEST[ 'loc' ] ) ? (string)$_REQUEST[ 'loc' ] : "", false );
?>
