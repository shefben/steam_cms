<?php
	
	// Set this to TRUE to enable XML file caching
	$xml_caching = TRUE;

	error_reporting( 0 );
	include( '../includes/inc/c3_wrapper.php' );

	function string2file($filename, $string)
	{
		if (isset($filename) && isset($string)) 
		{
			$filename = str_replace("\\", "/", $filename); // consistent win32 paths (ereg_replace() was removed in PHP 7)

			$file = fopen($filename, "wt");
			flock($file, 2);
			fwrite($file, $string);
			fclose($file);

			return TRUE;
		}

		return FALSE;
	}


	function generate_data_array( $sAccountIdIn, $sPasswordIn )
	{
		$C3 = new C3_Wrapper();
		$test = $C3->AuthenticateC3Account( $sAccountIdIn, $sPasswordIn );
		
		$nVttId = $test->nVttId;
	
		$sEndTime = time();
		$sStartTime = $sEndTime - ( 3600 * 24 * 30 );

		$sEndDate = date( "m/d/Y", $sEndTime );
		$sStartDate = date( "m/d/Y", $sStartTime );

		$Data = $C3->GetDailyStats( $sAccountIdIn, $sPasswordIn, $sStartDate, $sEndDate, $nVttId);
		$Data = $Data->diffgram->NewDataSet;

		class Container { }
		$arData = array();

		$time = $sStartTime;
		$count = 0;

		for ( $i = 0; $i < 30; $i++ )
		{
			$arData[ date("m/d/Y", $time ) ] = 0;
			$time += ( 3600 * 24 );
		}

		foreach ( $Data as $data )
		{
			$arData[ $data->playDate ] = $data->minutes;
		}

		return $arData;
	}

	function generate_xml_data( $sAccountIdIn, $sPasswordIn, $arData )
	{
		$C3 = new C3_Wrapper();
		$test = $C3->AuthenticateC3Account( $sAccountIdIn, $sPasswordIn );
		
		$nVttId = $test->nVttId;
	
		$sEndTime = time();
		$sStartTime = $sEndTime - ( 3600 * 24 * 30 );

		$sEndDate = date( "m/d/Y", $sEndTime );
		$sStartDate = date( "m/d/Y", $sStartTime );
		
		// graph settings
		$_description = "minutes and PCs usage data for the last 30 days";
		$_spacing = "20";
		$_disp = "month";
		$_labFreq = "2";
		
		// begin XML output string
		$string  = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
		$string .= '<!-- '.$_description.' -->'."\n";
		$string .= '<!-- Command: GetDailyStats( '.$sAccountIdIn.', ********, '.$sStartDate.', '.$sEndDate.', '.$nVttId.') -->'."\n";
		$string .= '<dataNode>'."\n";
		$string .= '	<settingsNode spacing="'.$_spacing.'" disp="'.$_disp.'" labFreq="'.$_labFreq.'" />'."\n";
		$string .= '	<minuteNode maxMins="%maxMins%">'."\n";
		
		// loop through nodes, generating random 
		// minutes data based on above settings
		$maxMins = 0;
		foreach ( $arData as $day => $minutes )
		{
			$time = strtotime( $day );
			$day = date( "M j", $time );
			$realday = date( "j", $time );

			if ( $minutes > $maxMins ) { $maxMins = $minutes; }
			
			if ( $realday == "1" )
				$first = 'first="true" ';
			else
				$first = '';

			// insert line into XML output string
			$string .= '		<node mins="'.$minutes.'" hour="0" day="'.$day.'" '.$first.'/>'."\n";
		}		

		// insert maximum minutes value and 
		// continue XML output string
		$string = str_replace( "%maxMins%", "$maxMins", $string );
		$string .= '	</minuteNode>'."\n";
		$string .= '	<pcNode maxPCs="%maxPCs%">'."\n";


		// reset time to 7 days ago, midnight, 
		// for second part of XML data
		$time = $_time;

		
		// loop through nodes, generating random 
		// PCs data based on above settings
		$maxPCs = 0;
		for ( $i = 0; $i < $nodes; $i++ )
		{
			$pcs = mt_rand( $_minPCs, $_maxPCs );
			if ( $pcs > $maxPCs ) { $maxPCs = $pcs; }

			$hour = date( "G", $time ); // 0 - 23
			$day = date( "M j", $time ); // d/m/yyyy
			$realday = date( "j", $time ); // d (day)

			if ( $realday == "1" )
				$first = 'first="true" ';
			else
				$first = '';

			// insert line into XML output string
			$string .= '		<node pcs="'.$pcs.'" hour="'.$hour.'" day="'.$day.'" '.$first.'/>'."\n";

			$time += ( 3600 * $separation ); // go forward 1 unit of separation
		}


		// insert maximum PCs value and finish 
		// XML output string
		$string = str_replace( "%maxPCs%", "$maxPCs", $string );
		$string .= '	</pcNode>'."\n";
		$string .= '</dataNode>'."\n";

		return $string;
	}





	$sAccountIdIn = "";
	foreach ( $_COOKIE as $key => $value )
		if ( $key == "CafeUserLogin" )
		{
			$value = explode( "\t", (string)$value );
			$sAccountIdIn = $value[ 0 ];
			$sPasswordIn = $value[ 1 ];
		}
	
	$C3 = new C3_Wrapper();
	$test = $C3->AuthenticateC3Account( $sAccountIdIn, $sPasswordIn );

	if ( $test->bAuthenticated )
	{
		$sAccountIdIn = $test->sCafeAccountId;	// as stored, not as sent: it names a folder
		$code = substr( $sAccountIdIn, 0, 2 );

		$xml_file = "data/$code/$sAccountIdIn/30days.xml";
		$curtime = time();
		$filemtime = filemtime( $xml_file );
		$difftime = $curtime - $filemtime;

		$filemtime = date( "m/d/Y", $filemtime );
		$curtime = date( "m/d/Y", $curtime );

		if ( file_exists( $xml_file ) && $filemtime == $curtime && $xml_caching ) // generate once a day
		{
			// read file into string
			$string = file_get_contents( $xml_file );
			$string .= "<!-- generated $difftime seconds ago -->";
		}
		else
		{
			$arData = generate_data_array( $sAccountIdIn, $sPasswordIn );

			// generate new xml data
			$string = generate_xml_data( $sAccountIdIn, $sPasswordIn, $arData );

			// save string to file
			mkdir( "data" );;
			mkdir( "data/$code" );;
			mkdir( "data/$code/$sAccountIdIn" );;
			string2file( $xml_file, $string );
			$string .= "<!-- generated now -->";
	
			if ( !file_exists( "data" ) )
				$string .= "<!-- xml data dir not created -->";
	}
	}
	else
	{
		$string = "No valid account data was found.";
	}

	// display output
	echo $string;
?>
