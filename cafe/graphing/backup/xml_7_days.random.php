<?php

	// ---- SETTINGS ----

	// generate 43 nodes at 4 hour separations
	$nodes = 43;
	$separation = 4;

	// minimum and maximum minutes for random generation
	$_minMins = 100;
	$_maxMins = 500;

	// minimum and maximum PCs for random generation
	$_minPCs = 10;
	$_maxPCs = 30;
	
	// get time, 7 full days ago, starting at 12am
	$time = strtotime( "-1 week" );
	$date = date( "D, d M Y 00:00:00", $time );
	$time = strtotime( $date );
	$_time = $time;
	
	// graph settings
	$_description = "minutes and PCs usage data for the last 7 days";
	$_spacing = "15";
	$_disp = "";
	$_labFreq = "2";
	
	// --------

	
	// begin XML output string
	$string  = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
	$string .= '<!-- '.$_description.' -->'."\n";
	$string .= '<dataNode>'."\n";
	$string .= '	<settingsNode spacing="'.$_spacing.'" disp="'.$_disp.'" labFreq="'.$_labFreq.'" />'."\n";
	$string .= '	<minuteNode maxMins="%maxMins%">'."\n";
	

	// loop through nodes, generating random 
	// minutes data based on above settings
	$maxMins = 0;
	for ( $i = 0; $i < $nodes; $i++ )
	{
		$minutes = mt_rand( $_minMins, $_maxMins );
		if ( $minutes > $maxMins ) { $maxMins = $minutes; }

		$hour = date( "G", $time ); // 0 - 23
		$day = date( "M j", $time ); // d/m/yyyy

		// insert line into XML output string
		$string .= '		<node mins="'.$minutes.'" hour="'.$hour.'" day="'.$day.'" />'."\n";

		$time += ( 3600 * $separation ); // go forward 1 unit of separation
	}
	
	
	// insert maximum minutes value and 
	// continue XML output string
	$string = ereg_replace( "%maxMins%", "$maxMins", $string );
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
	$string = ereg_replace( "%maxPCs%", "$maxPCs", $string );
	$string .= '	</pcNode>'."\n";
	$string .= '</dataNode>'."\n";


	// display output
	echo $string;
?>
