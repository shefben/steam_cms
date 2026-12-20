<?php
// Contents of the frame the missing-certificate page used to embed. The page
// now prints the list inline, but the area stays answerable so an old link or
// a restored template cannot pull the whole site into a frame.
include_once( 'includes/inc/header.php' );
include_once( 'includes/inc/cafeuser.php' );
include_once( 'includes/inc/pcframe.php' );

$DISPLAY[ 'content' ] = cafe_pc_frame( $user, isset( $_REQUEST[ 'loc' ] ) ? (string)$_REQUEST[ 'loc' ] : "", true );
?>
