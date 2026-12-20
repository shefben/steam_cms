<?php

define('USE_PROXY', false);

class soap_req
{
	var $content = '';
	var $ch = false;
	var $results = false;
	var $loginParams = '';
	
	function soap_req()
	{
		$this->ch = curl_init();
		if(USE_PROXY)
		{
			curl_setopt($this->ch, CURLOPT_PROXY, '207.173.178.2');
			curl_setopt($this->ch, CURLOPT_PROXYPORT, 80);
		}
		curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($this->ch, CURLOPT_HEADER, 1);
		curl_setopt($this->ch, CURLOPT_SSL_VERIFYPEER, 0);
		curl_setopt($this->ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($this->ch, CURLOPT_URL, 'https://webservices.netsuite.com/services/NetSuitePort_2_5');
		curl_setopt($this->ch, CURLOPT_POST, 1);
		curl_setopt($this->ch, CURLOPT_COOKIEJAR, 'cookies.txt');
		curl_setopt($this->ch, CURLOPT_COOKIEFILE, 'cookies.txt');
		$this->loginParams = array(
			'email' => '*******@valvesoftware.com',
			'password' => '*******',
			'account' => '*******',
			'role' => array(
				'attribs' => array(
					'internalId' => '18'
				)
			)
		);
	}
	
	function send($action)
	{
		$this->content = '<?xml version="1.0" encoding="UTF-8"?><SOAP-ENV:Envelope SOAP-ENV:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/" xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:SOAP-ENC="http://schemas.xmlsoap.org/soap/encoding/"><SOAP-ENV:Body>'.$this->content.'</SOAP-ENV:Body></SOAP-ENV:Envelope>';
		$this->content = str_replace("\n", '', str_replace("\r", '', str_replace("\t", '', $this->content)));
		
		$cheaders = array();
		$cheaders[] = "Host: webservices.netsuite.com";
		$cheaders[] = "Content-Type: text/xml; charset=UTF-8";
		$cheaders[] = "SOAPAction: \"$action\"";
		$cheaders[] = "Content-Length: " . strlen($this->content);
		
		curl_setopt($this->ch, CURLOPT_HTTPHEADER, $cheaders);
		curl_setopt($this->ch, CURLOPT_POSTFIELDS, $this->content);
		$this->results = curl_exec($this->ch);
	}

	function login($params=false)
	{
		if(!$params)
		{
			$params = $this->loginParams;
		}
		$this->content = "<login><passport>";
		$this->content .= $this->createXML($params);
		$this->content .= "</passport></login>";
		$this->send('login');
	}
	
	function addCustomer($externalId, $params)
	{
		$this->content = "<add><record externalId=\"$externalId\" xmlns:ns2529=\"urn:relationships_2_5.lists.webservices.netsuite.com\" xsi:type=\"nsRecord:Customer\" xmlns:nsRecord=\"urn:relationships_2_5.lists.webservices.netsuite.com\">";
		$this->content .= "<category internalId=\"7\"/>";
		$this->content .= $this->createXML($params);
		$this->content .= "</record></add>";
		$this->send('add');
	}

	function addContact($customerId, $params)
	{
		$this->content = "<add><record xmlns:ns2529=\"urn:relationships_2_5.lists.webservices.netsuite.com\" xsi:type=\"nsRecord:Contact\" xmlns:nsRecord=\"urn:relationships_2_5.lists.webservices.netsuite.com\">";
		$params['company'] = array(
			'attribs' => array(
				'internalId' => $customerId
			)
		);
		$this->content .= $this->createXML($params);
		$this->content .= "</record></add>";
		$this->send('add');
	}
	
	function updateCustomer($externalId, $params)
	{
		$this->content = "<update><record externalId=\"$externalId\" xmlns:ns2529=\"urn:relationships_2_5.lists.webservices.netsuite.com\" xsi:type=\"nsRecord:Customer\" xmlns:nsRecord=\"urn:relationships_2_5.lists.webservices.netsuite.com\">";
		$this->content .= $this->createXML($params);
		$this->content .= "</record></update>";
		$this->send('update');
	}
	
	function createXML($params)
	{
		$xml = '';
		foreach($params as $key => $val)
		{
			if(is_array($val))
			{
				if(!empty($val['attribs']))
				{
					$xml .= "<$key";
					foreach($val['attribs'] as $attrib => $aval)
					{
						$xml .= " $attrib=\"$aval\"";
					}
					unset($val['attribs']);
					if(empty($val))
					{
						$xml .= "/>";
					}
					else
					{
						$xml .= ">";
						if(array_key_exists(0, $val))
						{
							$xml .= $val[0];
						}
						else
						{
							$xml .= $this->createXML($val);
						}
						$xml .= "</$key>";
					}
				}
				else
				{
					if(array_key_exists(0, $val) && array_key_exists(1, $val))
					{
						foreach($val as $subVal)
						{
							$xml .= $this->createXML(array($key => $subVal));
						}
					}
					else
					{
						$xml .= "<$key>";
						$xml .= $this->createXML($val);
						$xml .= "</$key>";
					}
				}
			}
			else
			{
				$xml .= "<$key>".htmlspecialchars($val, ENT_QUOTES)."</$key>";
			}
		}
		return $xml;
	}
}
$nsPayTypes = array(
	'VISA' => 5,
	'MASTERCARD' => 5,
	'DISCOVER' => 3,
	'AMEX' => 6,
	'JCB' => 10
);
$nsCountries = array(
	'AE' => 75,
	'AF' => 70,
	'AG' => 92,
	'AL' => 89,
	'AO' => 113,
	'AR' => 4,
	'AT' => 114,
	'AU' => 5,
	'BB' => 111,
	'BE' => 6,
	'BG' => 86,
	'BN' => 8,
	'BO' => 56,
	'BR' => 7,
	'BZ' => 95,
	'CA' => 9,
	'CH' => 28,
	'CL' => 10,
	'CN' => 53,
	'CO' => 66,
	'CR' => 65,
	'CS' => 25,
	'CY' => 63,
	'CZ' => 62,
	'DE' => 35,
	'DK' => 11,
	'DO' => 46,
	'DZ' => 3,
	'EC' => 94,
	'EE' => 12,
	'EG' => 51,
	'ES' => 26,
	'FI' => 57,
	'FO' => 50,
	'FR' => 13,
	'FWI' => 78,
	'GF' => 87,
	'GP' => 79,
	'GR' => 44,
	'GT' => 14,
	'GU' => 73,
	'GY' => 96,
	'HK' => 69,
	'HN' => 97,
	'HR' => 98,
	'HU' => 15,
	'ID' => 17,
	'IE' => 84,
	'IL' => 88,
	'IN' => 16,
	'IR' => 68,
	'IS' => 106,
	'IS' => 105,
	'IT' => 76,
	'JO' => 64,
	'JP' => 18,
	'KR' => 38,
	'KW' => 72,
	'KZ' => 115,
	'LB' => 91,
	'LT' => 83,
	'LU' => 90,
	'LV' => 80,
	'MA' => 104,
	'MD' => 85,
	'MK' => 61,
	'MN' => 20,
	'MX' => 47,
	'MY' => 19,
	'NA' => 112,
	'NG' => 40,
	'NI' => 99,
	'NL' => 37,
	'NO' => 60,
	'NP' => 74,
	'NZ' => 45,
	'PA' => 77,
	'PE' => 21,
	'PF' => 71,
	'PH' => 22,
	'PK' => 59,
	'PL' => 41,
	'PR' => 36,
	'PT' => 2,
	'PY' => 101,
	'RO' => 58,
	'RU' => 24,
	'SA' => 107,
	'SB' => 52,
	'SE' => 27,
	'SG' => 42,
	'SI' => 110,
	'SK' => 67,
	'SR' => 100,
	'SS' => 39,
	'SV' => 102,
	'TH' => 29,
	'TR' => 43,
	'TU' => 108,
	'TW' => 81,
	'UA' => 48,
	'UK' => 31,
	'US' => 1,
	'UY' => 82,
	'VE' => 33,
	'VN' => 103,
	'YU' => 93,
	'ZA' => 55
);
?>
