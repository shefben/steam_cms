<?php
//break down the url and count it (building out beta link)
   $pieces = explode("/", $_SERVER['PHP_SELF']);
   $count = (count($pieces) - 2);
   //build out the path
   $x = 1;
   $path = '';
   while ($x < $count){
  	$path .= "/".$pieces[$x]; 
  	$x++;
  	}
  	$path .= "/";
?>