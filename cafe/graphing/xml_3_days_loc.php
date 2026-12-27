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
		
		//$nAccountId = $test->nAccountId;
		$nAccountId = $_GET['nid'];

		$D = array();
		$time = strtotime( "-4 days" );

		for ( $i = 0; $i < 4; $i++ )
		{
			$sDate = date( "m/d/Y", $time );

			$data = $C3->GetHourlyStatsForLocation( $sAccountIdIn, $sPasswordIn, $sDate, $nAccountId );
			$data = $data->diffgram->NewDataSet;
			$temp = array();
			if ( $data )
			{
				foreach ( $data as $hours )
					$temp[ $hours->hour ] = $hours->minutes;

				for ( $j = 0; $j < 24; $j++ )
				{
					$day = sprintf("%02d", $j);
					if ( $temp["$day"] == "" )
						$temp["$day"] = 0;
				}
			}
			ksort( $temp );
			$D[] = $temp;

			$time += ( 3600 * 24 ); // add a day
		}

		$arData = array();

		$arData[] = $D[0]["20"] + $D[0]["21"] + $D[0]["22"] + $D[0]["23"];

		$arData[] = $D[1]["00"] + $D[1]["01"] + $D[1]["02"] + $D[1]["03"];
		$arData[] = $D[1]["04"] + $D[1]["05"] + $D[1]["06"] + $D[1]["07"];
		$arData[] = $D[1]["08"] + $D[1]["09"] + $D[1]["10"] + $D[1]["11"];
		$arData[] = $D[1]["12"] + $D[1]["13"] + $D[1]["14"] + $D[1]["15"];
		$arData[] = $D[1]["16"] + $D[1]["17"] + $D[1]["18"] + $D[1]["19"];
		$arData[] = $D[1]["20"] + $D[1]["21"] + $D[1]["22"] + $D[1]["23"];

		$arData[] = $D[2]["00"] + $D[2]["01"] + $D[2]["02"] + $D[2]["03"];
		$arData[] = $D[2]["04"] + $D[2]["05"] + $D[2]["06"] + $D[2]["07"];
		$arData[] = $D[2]["08"] + $D[2]["09"] + $D[2]["10"] + $D[2]["11"];
		$arData[] = $D[2]["12"] + $D[2]["13"] + $D[2]["14"] + $D[2]["15"];
		$arData[] = $D[2]["16"] + $D[2]["17"] + $D[2]["18"] + $D[2]["19"];
		$arData[] = $D[2]["20"] + $D[2]["21"] + $D[2]["22"] + $D[2]["23"];

		$arData[] = $D[3]["00"] + $D[3]["01"] + $D[3]["02"] + $D[3]["03"];
		$arData[] = $D[3]["04"] + $D[3]["05"] + $D[3]["06"] + $D[3]["07"];
		$arData[] = $D[3]["08"] + $D[3]["09"] + $D[3]["10"] + $D[3]["11"];
		$arData[] = $D[3]["12"] + $D[3]["13"] + $D[3]["14"] + $D[3]["15"];
		$arData[] = $D[3]["16"] + $D[3]["17"] + $D[3]["18"] + $D[3]["19"];
		$arData[] = $D[3]["20"] + $D[3]["21"] + $D[3]["22"] + $D[3]["23"];

		return $arData;
	}

	function generate_xml_data( $sAccountIdIn, $arData )
	{
		// graph settings
		$_description = "minutes and PCs usage data for the last 3 days";
		$_spacing = "15";
		$_disp = "";
		
		$sGenerationTime = date( "r" );
		
		// begin XML output string
		$string  = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
		$string .= '<!-- '.$sAccountIdIn.' : '.$_description.' -->'."\n";
		$string .= '<!-- generated on '.$sGenerationTime.' -->'."\n";
		$string .= '<dataNode>'."\n";
		$string .= '	<settingsNode spacing="'.$_spacing.'" disp="'.$_disp.'" />'."\n";
		$string .= '	<minuteNode maxMins="%maxMins%">'."\n";
		

		$time = strtotime( "-3 days" );

		// set time to midnight, start of day
		$time = strtotime( date( "D, j M Y 00:00:00", $time ) );

		$maxMins = 0;
		foreach ( $arData as $minutes )
		{
			if ( $minutes > $maxMins ) { $maxMins = $minutes; }
			
			$hour = date( "G", $time ); // 0 - 23
			$day = date( "M j", $time ); // d/m/yyyy

			// insert line into XML output string
			$string .= '		<node mins="'.$minutes.'" hour="'.$hour.'" day="'.$day.'" />'."\n";

			$time += ( 3600 * 4 ); // add 4 days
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

		$xml_file = "data/$code/$sAccountIdIn/3days_$nAccountId.xml";
		$curtime = time();
		$filemtime = filemtime( $xml_file );

		$difftime = $curtime - $filemtime;
//		if ( file_exists( $xml_file ) && $difftime < 3600 ) // generate once an hour

		$filemtime = date( "m/d/Y", $filemtime );
		$curtime = date( "m/d/Y", $curtime );

		if ( file_exists( $xml_file ) && $filemtime == $curtime && $xml_caching ) // generate once a day
		{
			// read file into string
			$string = file_get_contents( $xml_file );
			$string .= "<!-- file: $filemtime  today: $curtime -->";
			$string .= "<!-- generated $difftime seconds ago -->";
		}
		else
		{
			$arData = generate_data_array( $sAccountIdIn, $sPasswordIn );

			// generate new xml data
			$string = generate_xml_data( $sAccountIdIn, $arData );

			// save string to file
			mkdir( "data" );;
			mkdir( "data/$code" );;
			mkdir( "data/$code/$sAccountIdIn" );;
			string2file( "data/$code/$sAccountIdIn/3days_$nAccountId.xml", $string );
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
