<?php
$path = "./";
$image_count = 6;
srand ((double) microtime( )*1000000);
$random_number = rand(1,$image_count);

$dir_handle = opendir($path) or die("Unable to open directory $path");

$count = 1;
while ($file = readdir($dir_handle)) {
$filetyp = substr($file, -3);
if ($filetyp == 'gif' OR $filetyp == 'jpg' && $file != 'header_hl01_885.jpg') {
$handle = fopen($path . "/" . $file,'r');
$file_content = fread($handle,filesize($path . "/" . $file));
fclose($handle);
//this bit of code is used when you want to prepare the image content for insertion into a database
//$encoded = chunk_split(base64_encode($file_content)); 

if ($count == $random_number){
	//decodes the database image content
	//echo base64_decode($encoded);
	echo $file_content;
}
$count++;
}
}

closedir($dir_handle);
?>