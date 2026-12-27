<?php
// For the command line only: it logs in with a fixed cafe ID, which would count as a
// wrong password of whoever opens it.
if ( PHP_SAPI !== 'cli' )
{
	http_response_code( 404 );
	exit;
}

error_reporting( 0 );
include( '../includes/inc/c3_wrapper.php' );

function generate_data_array( $sAccountIdIn, $sPasswordIn )
{
	$C3 = new C3_Wrapper();
	
	$sEndTime = time();
	$sStartTime = $sEndTime - ( 3600 * 24 * 30 );

	$sEndDate = date( "m/d/Y", $sEndTime );
	$sStartDate = date( "m/d/Y", $sStartTime );

	$Data = $C3->GetDailyStats( $sAccountIdIn, $sPasswordIn, $sStartDate, $sEndDate );
	$Data = $Data->diffgram->NewDataSet;

	class Container { }
	$arData = array();

	$time = $sStartTime;
	$count = 0;

	for ( $i = 0; $i < 30; $i++ )
	{
		$arData[ strtotime( date("m/d/Y", $time ) ) ] = 0;
		$time += ( 3600 * 24 );
	}

	foreach ( $Data as $data )
	{
		$arData[ strtotime( $data->playDate ) ] = $data->minutes;
	}

	return $arData;
}

$arData = generate_data_array( "cr0001-001", "password" );


echo "<pre>";
print_r( $arData );
echo "</pre>";


?>