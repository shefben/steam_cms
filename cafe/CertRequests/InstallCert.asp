<%

'----- GET THE COOKIES -----
myCafeID = Request.Cookies("CafeID")
myCafeName = Request.Cookies("CafeName")
password = Request.Cookies("CafeUserLogin")
VTTID = Request.Cookies("VTTID")
AccountID = Request.Cookies("nAccountID")

'----- MAKE SURE THEY ARE LOGGED IN ------
if myCafeID = "" or myCafeName = "" or password = "" then
	Response.Redirect("../index.php?area=cafe/cafeLogin")
else
	myarray = split(password,chr(9))
	password = trim(myarray(1))
end if

'----- MAKE SURE THEY'RE COMING FROM THE CERT REQUEST PAGE -------
if Request.Form("CertRequest") = "" then
	Response.Redirect("../index.php?area=cafe/manage")
end if

'----- MAKE SURE THEY'RE USING A RECENT VERSION OF IE --------
myUA = Request.ServerVariables("HTTP_USER_AGENT") 
    ua = lcase(myUA)     
    ie4 = instr(ua,"msie 4") 
    ie5 = instr(ua,"msie 5") 
    ie6 = instr(ua,"msie 6") 
    ie7 = instr(ua,"msie 7") 
    ie8 = instr(ua,"msie 8")

if ie5 = 0 and ie6 = 0 and ie7 = 0 and ie8 = 0 then 'they can't use this feature.
	Response.Redirect("ieRequired.htm")
end if

%>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<title>INSTALL A CERTIFICATE ON THIS PC</title>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta http-equiv="pragma" content="no-cache">
	<meta name="ROBOTS" content="ALL">
	<meta name="DESCRIPTION" content="SteamPowered">
	<meta name="KEYWORDS" content="Steam, account, account creation, signup">
	<meta name="AUTHOR" content="Valve LLC">
	<link rel="stylesheet" type="text/css" href="/includes/css/steampowered.css">
	<link rel="stylesheet" type="text/css" href="/includes/css/cafePilot_c3.css">
	<link rel="stylesheet" type="text/css" href="/includes/css/styles_cafe.css">
	<link rel="Shortcut Icon" type="image/png" href="webicon.png">
	
	<Script Language="JavaScript">
	//----------------------------------------------------------------
	// Show the message in the status bar and in the middle of the screen (DHTML only)
	function ShowTransientMessage(sMessage) 
	{
		window.status=sMessage;
		spnWorkingMsg.innerText=sMessage;
		tblWorkingMsg.style.display='';
		tblWorkingMsg.style.pixelTop=
			(document.body.clientHeight/2)-(tblWorkingMsg.offsetHeight/2)+(document.body.scrollTop);
		tblWorkingMsg.style.pixelLeft=
			(document.body.clientWidth/2)-(tblWorkingMsg.offsetWidth/2)+(document.body.scrollLeft);
	}

	//----------------------------------------------------------------
	// hide the message box
	function HideTransientMessage() {
		window.status="";
		tblWorkingMsg.style.display='none';
	}
</Script>

</head>
<body onload="loadXEnroll();">
	<!-- begin header -->
<div class="header">
<div class="globalHeadBar" align="center">
<div class="globalNavItem"><a href="http://storefront.steampowered.com/v2/"><span class="globalNavLink">GAMES</span></a></div>
<div class="globalNavItem"><a href="http://www.steampowered.com/index.php?area=news"><span class="globalNavLink">NEWS</span></a></div>
<div class="globalNavItem"><a href="http://www.steampowered.com/index.php?area=getsteamnow"><span class="globalNavLink">GET STEAM NOW</span></a></div>
<div class="globalNavItem"><a href="/"><span class="globalNavLink">CYBER CAF&Eacute;S</span></a></div>
<div class="globalNavItem"><a href="http://support.steampowered.com/"><span class="globalNavLink">SUPPORT</span></a></div>
<div class="globalNavItem"><a href="http://steampowered.com/index.php?area=forums"><span class="globalNavLink">FORUMS</span></a></div>
<div class="globalNavItem"><a href="http://steampowered.com/status/status.html"><span class="globalNavLink">STATUS</span></a></div>
</div>
</nobr>
</div>
<table width="100%" border="0" cellspacing="0" cellpadding="0">
<tr>
	<td height="175" align="center" valign="top">
		<table width="760" height="102" border="0" cellpadding="0" cellspacing="5" background="/img/img_head_top.jpg" cool gridx="16" gridy="16" showgridx showgridy>
		<tr >
			<!-- InstanceBeginEditable name="header" -->
			<td width="493">
				<h4 align="left">INSTALL A CERTIFICATE</h4>
				<h5 align="left">VALVE CYBER CAF&Eacute; PROGRAM</h5>
			</td>
			<!-- InstanceEndEditable -->
			<!-- InstanceBeginEditable name="loginInfo" -->
			<td width="267" align="center" valign="bottom">
				<table width="250" border="0" cellpadding="0" cellspacing="0">
				<tr>
					<td height="30" colspan="2" class="logInTitle">Cyber Caf&eacute; Program</td>
				</tr>
				<tr>
					<td width="90" class="textTight"><div align="right">logged in as:&nbsp;</div></td>
					<td width="154" class="textTight"><div id="CafeName" name="CafeName"></div></td>
				</tr>
				<tr>
					<td class="textTight"><div align="right">Caf&eacute; ID:&nbsp;</div></td>
					<td class="textTight"><div id="CafeID" name="CafeID"></div></td>
				</tr>
				<tr>
					<td colspan="2" class="textTight"><div align="center"><a href="/index.php?area=cafe/loggedOut&_event=logout">log-out</a></div></td>
				</tr>
				</table>
			</td>
		</tr>
		</table>
		<img src="/img/img_pg_btm.jpg" width="760" height="11">

		
		<table width="760"  border="0" cellpadding="0" cellspacing="0" class="tablePage">
		<tr>
			<td height="11" colspan="2"><img src="/img/img_pg_top.jpg" width="760" height="11"></td>
		</tr>
		<tr>
			<td colspan="2" bgcolor="#282b1d" valign="top">
				<table width="760" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td valign="top" width="700">
						
						<p class="textTight">
						
						<% 
						If Request("CertRequest") <> "" then
						
						    Const CR_IN_BASE64HEADER=&H0000
						    Const CR_IN_BASE64=&H0001
						    Const CR_IN_BINARY=&H0002
						    Const CR_IN_FORMATANY=&H0000
						    Const CR_IN_PKCS10=&H0100
						    Const CR_IN_KEYGEN=&H0200
						    Const CR_IN_PKCS7=&H0300
						    Const CR_IN_RPC=&H20000
						    
						    Const CR_OUT_BASE64HEADER=&H00000000
						    Const CR_OUT_BASE64=&H00000001
						    Const CR_OUT_BINARY=&H00000002
						    Const CR_OUT_CHAIN=&H00000100
						    
						    Const CR_DISP_INCOMPLETE        =0
						    Const CR_DISP_ERROR             =1
						    Const CR_DISP_DENIED            =2
						    Const CR_DISP_ISSUED            =3
						    Const CR_DISP_ISSUED_OUT_OF_BAND=4
						    Const CR_DISP_UNDER_SUBMISSION  =5
						    Const CR_DISP_REVOKED           =6
						    Const no_disp=-1
							Const FR_PROP_FULLRESPONSE =&H00000001
							Const PROPTYPE_BINARY      =&H00000003
						    	
						    Set CertRequest = CreateObject( "CertificateAuthority.Request" )
						    
						    'Response.write("Object created....<BR><BR>")
						
						    sRequest = request("CertRequest")
						    
						    'Response.write( "<BR>" & sRequest & "<BR><BR><BR>")
						
						    Disposition = CertRequest.Submit( CR_IN_PKCS10, sRequest, sAttributes, "207.173.176.131\Valve Cyber Cafe Program" ) 
						    
						    
						      
						    ID = CertRequest.GetRequestId
						
						    'Response.Write( "Request Id = " + cstr(ID))
						
						    If Disposition = CR_DISP_ISSUED Then

						        
						        
						    sCertificate=CertRequest.GetFullResponseProperty(FR_PROP_FULLRESPONSE, 0, PROPTYPE_BINARY, CR_OUT_BASE64)
								sPKCS7=FormatBigString(sCertificate, "	sPKCS7=sPKCS7 & ")
								
								sCert = CertRequest.GetCertificate( CR_OUT_BASE64 )
								
																
								'response.write "<HR><BR>" & sCert & "<BR><HR><BR>"
								
								'------ NOW LETS TALK WEB SERVICES AND UPDATE C3 AND VTT WITH THE CERT  ----------------
								
								Dim oSOAP
								on error resume next
								Set oSOAP = Server.CreateObject("MSSOAP.SoapClient")
																
								oSOAP.ClientProperty("ServerHTTPRequest") = True
								oSOAP.mssoapinit("http://localhost/c3WS/C3Accounts.asmx?wsdl")

								

'Response.write "cafeid: " & myCafeID & "<BR>sCert: " & sCert & "<BR>AccountID: " & accountID & "<BR>VTTID: " & VTTID & "<BR>VTTPCID: " & Request.Form("VTTPCID") & "<BR>PC NAME: " & Request.Form("add_name")
								
								bSuccess = oSOAP.UpdatePC( myCafeID, password, sCert, AccountID, VTTID, Request.Form("VTTPCID"), Request.Form("add_name"), Request.Form("IPAddress") )
								
								set oSOAP = nothing
								
								if err.number <> 0 then
									error = err.DESCRIPTION
								else
									error = ""
								end if
								
								
								'----------------------------------------------------------------------------------------

								
								'Response.Write sCertificate & "<BR><BR>"
								'Response.Write sPKCS7
								
								Response.Write("<Script Language=""VBScript"">" + VBCRLF)
						    Response.Write("Public sPKCS7" + VBCRLF)
						    Response.Write("sPKCS7=""""" + VBCRLF)
						    Response.Write(sPKCS7)
						    Response.Write( VBCRLF + "</Script>")
								
								
						    Else
						        'Response.Write( "Disposition = " + cstr( Disposition ) )
						        
						        If CertRequest.GetLastStatus <> 0 Then
						            Response.Write( "Error : " + cstr( CertRequest.GetErrorMessageText( CertRequest.GetLastStatus, CR_GEMT_HRESULT_STRING )) )
						        End If
						    End If
						
						End If
						
						
						
						'-----------------------------------------------------------------
							' Format the big string as a concatenated VB string, breaking at the embedded newlines
							Function FormatBigString(sSource, sLinePrefix)
								Dim sResult, bCharsLeft, nStartChar, nStopChar, chQuote
								sResult=""
								chQuote=chr(34)
								bCharsLeft=True
								nStopChar=1
						
								While (bCharsLeft)
									nStartChar=nStopChar
									nStopChar=InStr(nStopChar, sSource, vbNewLine)
						
									If (nStopChar>0) Then
										sResult=sResult & sLinePrefix & chQuote & Mid(sSource, nStartChar, nStopChar-nStartChar) & chQuote & " & vbNewLine"
						
										If (nStopChar>=Len(sSource)-Len(vbNewLine)) Then
											bCharsLeft=False
										End If
						
									Else
										bCharsLeft=False
									End if
									sResult=sResult & vbNewLine
									nStopChar=nStopChar+Len(vbNewLine)
								Wend
								FormatBigString=sResult
							End Function
						
						%>
						
						<!-------------------------------------------------------------------------------------------//-->
						
						<Script Language="VBScript">
	
						'-----------------------------------------------------------------
						' Install the certificate
						Sub Install()
																
						L_StillLoading_ErrorMessage="This page has not finished loading yet. Please wait a few seconds and try again."
						L_NoPrivKey_ErrorMessage="The certificate has probably been installed already." & vbcrlf & vbcrlf & "(Unable to install the certificate: The private key" & vbcrlf & "corresponding with this certificate could not be found.)"
						L_CannotAddRoot_ErrorMessage="The certificate has been installed." & vbcrlf & "However you cannot add a root certificate into your local store." & vbcrlf & "This may be because of the domain group policy." & vbcrlf & vbcrlf & "Please contact the CA administrators if you see any chain" & vbcrlf & "verification failure on the certificate."
						L_Cancelled_ErrorMessage="The operation was canceled by the user."
					
					
							Dim sMessage
							On Error Resume Next
					
					'		If False=g_bOkToInstall Then
					'			Alert "L_StillLoading_ErrorMessage"
					'			Exit Sub
					'		End If
					
							XEnroll.SPCFileName=""
							XEnroll.acceptResponse(sPKCS7)
					
							If 0=Err.Number Or &H80095001=Err.Number Then
								If &H80095001=Err.Number Then
									'inform user about root cert install failure
									Alert L_CannotAddRoot_ErrorMessage
									Document.body.style.cursor = "Default" 
								End If
								' Certificate has been successfully installed. Go to 'success' page
								markInstalled
								document.SubmittedData.submit
								' Redirect to test page
								redirect()
							Else
								If Err.Number=&H80092004 Then 'CRYPT_E_NOT_FOUND
									' the private key was not found - most likely this is an attempt to reinstall
									sMessage=L_NoPrivKey_ErrorMessage
								ElseIf Err.Number=&H800704C7 Then 'ERROR_CANCELLED
					                                ' The operation was canceled by the user.
					                                sMessage=L_Cancelled_ErrorMessage
								Else
									' unknown error
									sMessage="0x" & Hex(Err.Number)
								End If
								'don't popup if cancel, downlevel OS such as NT4 returns H80070002 in case of dlg cancel
								If &H800704c7<>Err.Number And &H8010006e<>Err.Number And &H80070002<>Err.Number Then
									Alert "Error: " & sMessage & " " & Err.number & " " & Err.Description & " " & err.Source
									Document.body.style.cursor = "Default" 

								End If
								
							End If
							
						End Sub
					</Script>
					
					
					<script language="JavaScript">
						function redirect()
						{
							window.location='../secure';
						}
					</script>
					
					<Script Language="JavaScript">
					
						//----------------------------------------------------------------
						// IE SPECIFIC:
						// Download the appropriate version of XEnroll if the local 
						// version is too old, and wait for the control to finish downloading.
						// sContinueCmd will be executed when the control is ready
						function loadXEnroll() 
						{
					
							// clear the current control, if there is one
							spnXEnroll.innerHTML="";
							
							// determine the file name from the CPU type.
							var sCPU=navigator.cpuClass.toLowerCase();
							if ("x86"!=sCPU && "ia64"!=sCPU && "amd64"!=sCPU && "x64"!=sCPU) {
								alert(eval(L_BadCPU_ErrorMessage));
								g_fnOnLoadFail();
								return;
							}
					
							// load the control
							var sControl="<Object \n"
								+ "  ClassID=\"clsid:127698e4-e730-4e5c-a2b1-21490a70c8a1\"\n"
								+ "  Codebase=\"/CertControl/xenrlinf.cab#Version=5,131,3686,0\"\n"
								+ "  ID=XEnroll\n"
								+ "></Object>";
							// alert("About to create:\n" + sControl);
							spnXEnroll.innerHTML=sControl;
					
							// begin polling to see if the control is loaded
							setTimeout("loadXEnrollPhase2()", 1);
						}
						
						
						function loadXEnrollPhase2() 
						{
							// continued from above
					
							// is the control loaded?
							if (4!=XEnroll.readyState) { // 4=READYSTATE_COMPLETE
								// no, show a message and wait a while
								//ShowTransientMessage(L_DownloadingControl_Message);
								setTimeout("loadXEnrollPhase2(\""+sContinueCmd+"\")", 500);
							} else {
								// yes, hide the message
								//HideTransientMessage();
					
								// smoke test the control
								var nResult=ConfirmXEnrollLoaded();
								if (0!=nResult) {
									if (438==nResult) {
										alert(L_ControlLoadFailed_ErrorMessage);
									} else {
										var sErrorNumber="0x"+toHex(nResult);
										alert(eval(L_ControlLoadFailedEx_ErrorMessage));
									}
									g_fnOnLoadFail();
									return;
								}
					
								// Continue with what the caller wanted us to do
								//execScript(sContinueCmd, "JavaScript");
							}
						}
					
					</Script>
					
					<Script Language="VBScript">
						'-----------------------------------------------------------------
						' Strings to be localized
						Const L_BadCPU_ErrorMessage="""Your CPU (""+sCPU+"") is not supported."""
						Const L_DownloadingControl_Message="Downloading ActiveX control..."
						Const L_ControlLoadFailed_ErrorMessage="The proper version of the ActiveX control failed to download and install. You may not have sufficient permissions. Please ask your system administrator for assistance."
						Const L_ControlLoadFailedEx_ErrorMessage="""An unexpected error (""+sErrorNumber+"") occurred while downloading and installing the proper version of the ActiveX control. Please ask your system administrator for assistance."""
					
						'-----------------------------------------------------------------
						' IE SPECIFIC:
						' Test to make sure XEnroll loaded properly by calling a method on it.
						' For best results, the method we call should only be available in the 
						' most recent version of the control, however any method will detect
						' failure to create the object.
						Function ConfirmXEnrollLoaded()
							On Error Resume Next
							Dim nTest
							nTest=XEnroll.HashAlgID
							ConfirmXEnrollLoaded=Err.Number
						End Function
					</Script>
					
					<%
					if error = "" Then
					%>
					<H6>INSTALL A CERTIFICATE ON THIS PC</H6>
					<p class="textTight">Valve has generated the certificate for this computer. Please click the button below to install the certificate.
					<BR><BR>
					

					<div id="InstallButton" style="background-image: url(/img/big_btn.gif);	height: 46px;	width: 235px;" onclick="ChangeLabel();" onMouseOver="this.style.background='url(/img/big_btn_over.gif)';" onMouseOut="this.style.background='url(/img/big_btn.gif)';" style="cursor:pointer; ">
							<table width="235" border="0" cellspacing="0" cellpadding="0">
						  <tr>
						    <td width="25" height="46">&nbsp;</td>
						    <td width="172"> <span style="font-family: Trebuchet MS, Arial Narrow, HelveticaNeue-Thin, Helvetica-Light;	font-size: 16px; font-weight: bold; text-transform: uppercase; color: #FFFFFF;" ID=buttontext>INSTALL CERTIFICATE</span><br />
							Install Certificate On This PC</td>
						  </tr>
						</table>
				  </div>
				  
				  <div id="PleaseWait" style="display: none;">
				  	<span style="font-family: Trebuchet MS, Arial Narrow, HelveticaNeue-Thin, Helvetica-Light;	font-size: 16px; font-weight: bold; text-transform: uppercase; color: #FFFFFF;" ID=buttontext>Installing..... Please Wait.</span>
				  </div>
				  
				  <BR><BR><BR>
				  <p class="textTight">
				  After clicking the button you will see the two alerts below. Click "Yes" for each alert.
				  <BR><BR>
				  <img src="install1.gif" width="650">
				  <BR><BR>
				  <img src="install2.gif" width="650">
				  </p>
				  
				  <%
						else
					%>
					<H6>ERROR</H6>
								
					<p class="textTight">
					<% if instr( err.description, "already exists" ) > 0 then %>
						You already have a computer with this name. Each PC must have a unique name. If you are trying to add a certificate to an existing PC then please click "Install" next to the PC in your PC list.
						<BR><BR>
						<table width="175" border="0" align="left" cellpadding="0" cellspacing="0" class="tableButton" style="cursor:pointer;">
							<tr>
								<td width="10"><img src="../img/btn_endLeft.gif" width="10" height="19"></td>
								<td><a class="tableButtonText" onClick="history.back();" style="position:relative; top: 2px;">Go Back and Change PC Name</a></td>
								<td width="10"><img src="../img/btn_endRight.gif" width="10" height="19"></td>
							</tr>
						</table>
					<% else %>
					 An error has occured. Please check your data and try again. If the problem continues, please contact Valve support.<BR><BR><%=err.description%>
					<% end if%>
					
					<%
						End if
					%>
					
					<script>
						function ChangeLabel()
						{
							document.getElementById('InstallButton').style.display='none';
							document.getElementById('PleaseWait').style.display='';
						
							document.body.style.cursor = "wait";
							Install();
						}
											

					</script>


							<!-- IE SPECIFIC:  -->
							<Span ID=spnXEnroll Style="display:none">
								<!-- XEnroll will be inserted here -->
							</Span>
					
							
							<!-- A DHTML alert box, for the transient message routines -->
							<Table Border=0 CellSpacing=0 CellPadding=0 ID=tblWorkingMsg Style="display:none; position:absolute;">
							<TR>
								<TD BgColor=#000000 Height=3 ColSpan=3></TD>
							</TR> <TR>
								<TD BgColor=#000000 Width=3></TD>
								<TD BgColor=#008000><Font Color=#FFFFFF><B><BR>&nbsp;&nbsp;&nbsp;&nbsp;<Span ID=spnWorkingMsg></Span>&nbsp;&nbsp;&nbsp;&nbsp;<BR><BR></B></Font></TD>
								<TD BgColor=#000000 Width=3></TD>
							</TR> <TR>
								<TD BgColor=#000000 Height=3 ColSpan=3></TD>
							</TR>
							</Table>
						
						<!-------------------------------------------------------------------------------------------//-->
							
							

							</p>
					</td>
				</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td colspan="2" height="11"><img src="/img/img_pg_btm.jpg" width="760" height="11"></td>
		</tr>
		</table>
		<!-- InstanceEndEditable -->
	</td>
</tr>
</table>
<div class="footer" align="center">
	<table cellpadding="0" cellspacing="0" width="760">
		<tr>
			<td><a href="http://www.valvesoftware.com"><img src="/img/valve_greenlogo.gif"></a></td>
			<td>&nbsp;</td>
			<td><span class="footerfix">&copy; 2006 Valve Corporation. All rights reserved. Valve, the Valve logo, Half-Life, the Half-Life logo, the Lambda logo, Steam, the Steam logo, Team Fortress, the Team Fortress logo, Opposing Force, Day of Defeat, the Day of Defeat logo, Counter-Strike, the Counter-Strike logo, Source, the Source logo and Counter-Strike: Condition Zero are trademarks and/or registered trademarks of Valve Corporation. <a href="http://www.valvesoftware.com/privacy.htm">Privacy Policy</a>. <a href="http://www.valvesoftware.com/legal.htm">Legal</a>. <a href="http://www.steampowered.com/index.php?area=subscriber_agreement">Steam Subscriber Agreement</a>.</span></td>
			<td width="5">&nbsp;</td>
		</tr>
	</table>
	</div>
<br />
</center>
<script>
		function get_cookie ( cookie_name )
		{
		  var results = document.cookie.match ( cookie_name + '=(.*?)(;|$)' );
		
		  if ( results )
		    return ( unescape ( results[1] ) );
		  else
		    return null;
		}
		var CafeName = get_cookie ( "CafeName" );
		var CafeID = get_cookie ( "CafeID" );
		var splitCafe = CafeName.split("+");
		var joinCafe = splitCafe.join(" ");
		document.getElementById('CafeName').innerHTML = joinCafe;
		document.getElementById('CafeID').innerHTML = CafeID;
		</script>
</body>
</html>