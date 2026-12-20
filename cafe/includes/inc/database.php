<?php

include_once 'includes/inc/c3_wrapper.php';

class Database {

	var $resource;
	var $query;
	var $result; 
	var $error;

	function echo_error( $error, $string )
	{
		if ( $error != "" )
		{
			echo "<!-- $string -->\n";
			echo "<!-- $error -->\n\n";
		}
	}

	function Connect( $db )
	{
		$connect = FALSE;

		if ( $db == "news" )
		{
			$connect = TRUE;

			$user = "*******";
			$password = "*******";
			$host = "*******";
			$database = "*******";
		}

		if ( $connect )
		{
			$E_ERROR = error_reporting( E_NONE );

			$this->resource = mysql_connect( $host, $user, $password );
			$this->echo_error( mysql_error(), "mysql_connect( $host, $user, $password );" );

			mysql_select_db( $database );
			$this->echo_error( mysql_error(), "mysql_select_db( $database );" );

			error_reporting( $E_ERROR );

		}

		return $this->resource;
	}

	function Query( $query )
	{
		$E_ERROR = error_reporting( E_NONE );
		$this->query = $query;
		$this->result = mysql_query( $query );
		$this->error = mysql_error( );
		$this->echo_error( $this->error, "mysql_query( $query );" );
		error_reporting( $E_ERROR );

		return $this->result;
	}

	function Close()
	{
		$E_ERROR = error_reporting( E_NONE );
		mysql_close( $this->resource );
		$this->echo_error( mysql_error(), "mysql_close( $this->resource );" );
		error_reporting( $E_ERROR );
	}

}