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
		
		$nAccountId = $test->nAccountId;
		
		$time = time();
		$time -= ( 3600 * 48 );

		class Container { }
		$arData = array();
		$this_day = "";
		for ( $i = 0; $i < 48; $i++ )
		{
			$time += 3600;

			$day = date( "M j", $time );
		
			if ( $this_day != $day )
			{
				$sDate = date( "m/d/Y", $time );

				$hours = $C3->GetHourlyStatsForLocation( $sAccountIdIn, $sPasswordIn, $sDate, $nAccountId );
				$hours = $hours->diffgram->NewDataSet;

				$h = array( 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0 );

				foreach ( $hours as $hour )
					$h[ intval( $hour->hour ) ] = $hour->minutes;
			}

			$hour = date( "G", $time );

			// Was $this, which PHP 4 allowed outside a class and PHP 7 made a
			// fatal ("Cannot re-assign $this").
			$point = new Container;
			$point->hour = $hour;
			$point->minutes = isset( $h[ $hour ] ) ? $h[ $hour ] : 0;
			$point->day = $day;

			$arData[] = $point;

		}

		return $arData;
	}

	function generate_xml_data( $sAccountIdIn, $arData )
	{
		// get time, 48 hours ago
		$time = strtotime( "-48 hours" );
		$_time = $time;

		// graph settings
		$_description = "minutes and PCs usage data for the last 48 hours";
		$_spacing = "12";
		$_disp = "";
		$_labFreq = "2";
		
		$sGenerationTime = date( "r" );
		
		// begin XML output string
		$string  = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
		$string .= '<!-- '.$sAccountIdIn.' : '.$_description.' -->'."\n";
		$string .= '<!-- generated on '.$sGenerationTime.' -->'."\n";
		$string .= '<dataNode>'."\n";
		$string .= '	<settingsNode spacing="'.$_spacing.'" disp="'.$_disp.'" labFreq="'.$_labFreq.'" />'."\n";
		$string .= '	<minuteNode maxMins="%maxMins%">'."\n";
		
		$maxMins = 0;
		foreach ( $arData as $data )
		{
			$minutes = $data->minutes;
			if ( $minutes > $maxMins ) { $maxMins = $minutes; }

			$hour = $data->hour;
			$day = $data->day;

			// insert line into XML output string
			$string .= '		<node mins="'.$minutes.'" hour="'.$hour.'" day="'.$day.'" />'."\n";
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

			// insert line into XML output string
			$string .= '		<node pcs="'.$pcs.'" hour="'.$hour.'" day="'.$day.'" />'."\n";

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
	$nAccountId = $test->nAccountId;
	if ( $test->bAuthenticated )
	{
		$sAccountIdIn = $test->sCafeAccountId;	// as stored, not as sent: it names a folder
		$code = substr( $sAccountIdIn, 0, 2 );

		$xml_file = "data/$code/$sAccountIdIn/2days_$nAccountId.xml";
		$curtime = time();
		$filemtime = filemtime( $xml_file );
		$difftime = $curtime - $filemtime;

		if ( file_exists( $xml_file ) && $difftime < 3600 && $xml_caching ) // generate once an hour
		{
			// read file into string
			$string = file_get_contents( $xml_file );
			$string .= "<!-- generated $difftime seconds ago -->";
		}
		else
		{
			$arData = generate_data_array( $sAccountIdIn, $sPasswordIn );

			// generate new xml data
			$string = generate_xml_data( $sAccountIdIn, $arData );

			// save string to file
			mkdir( "data" );
			mkdir( "data/$code" );
			mkdir( "data/$code/$sAccountIdIn" );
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
