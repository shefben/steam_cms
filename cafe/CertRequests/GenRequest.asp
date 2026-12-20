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

'----- MAKE SURE THEY'RE COMING FROM THE MANAGE PCS PAGE -------
if Request.Form("add_name") = "" then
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


'------ NOW LETS TALK WEB SERVICES

Dim oSOAP
on error resume next
Set oSOAP = Server.CreateObject("MSSOAP.SoapClient")

oSOAP.ClientProperty("ServerHTTPRequest") = True
oSOAP.mssoapinit("http://localhost/c3WS/C3Accounts.asmx?wsdl")

'Response.Write "CafeID: " & myCafeID & "<BR>AccountID: " & AccountID & "<BR>VTTID: " & VTTID & "<BR>NAME: " & Request.Form("add_name")

VTTPCID = oSOAP.AddPC( myCafeID, password, AccountID, VTTID, Request.Form("add_name"), "" )

'response.write "<BR>VTTPCID: " & vttpcid

set oSOAP = nothing

'if err.number <> 0 then
	'response.write err.description
'end if

%>
<HTML>
<HEAD>
<TITLE></TITLE>
<% if err.number = 0 AND VTTPCID > 0 then %>
<Object	ClassID="clsid:127698e4-e730-4e5c-a2b1-21490a70c8a1" 	Codebase="/CertControl/xenrlinf.cab#Version=5,131,3686,0" 	ID=XEnroll></Object>



<SCRIPT LANGUAGE="VBSCRIPT">
on error resume next
sub CertRequestSub
	 ' Create the data string.
	 sVTTPCID = "<%=VTTPCID%>"
	 sPCName = "<%=Request.Form("add_name")%>"
	 sCafeName = "<%=Request.Cookies("CafeName")%>"
	 sCountry = "<%=left(Request.Cookies("CafeID"),2)%>"
	 

	 DNName = "CN=" & sVTTPCID & ",OU=""" & sPCName & """,O=""" & sCafeName & """,C=" & sCountry & ",2.5.4.5=" & sVTTPCID

   SetKeySize()
	 document.RequestForm.CertRequest.value = XEnroll.CreateRequest(1, DNName, "1.3.6.1.5.5.7.3.2")		
	 Document.GetElementByID("RequestForm").Submit()		
end sub
</SCRIPT>

</HEAD>
<BODY  onload="CertRequestSub" bgcolor="#4C5844">
<% Else %>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta http-equiv="pragma" content="no-cache">
	<meta name="ROBOTS" content="ALL">
	<meta name="DESCRIPTION" content="SteamPowered">
	<meta name="KEYWORDS" content="Steam, account, account creation, signup">
	<meta name="AUTHOR" content="Valve LLC">
	<link rel="stylesheet" type="text/css" href="https://cafe.steampowered.com/includes/css/steampowered.css">
	<link rel="stylesheet" type="text/css" href="https://cafe.steampowered.com/includes/css/cafePilot_c3.css">
	<link rel="stylesheet" type="text/css" href="https://cafe.steampowered.com/includes/css/styles_cafe.css">
	<link rel="Shortcut Icon" type="image/png" href="https://cafe.steampowered.com/webicon.png">
</HEAD>
<Body bgcolor="#4C5844">
<center>
<!-- InstanceBeginEditable name="mainContent" -->
		<table width="760"  border="0" cellpadding="0" cellspacing="0" class="tablePage">
		<tr>
			<td height="11"><img src="https://cafe.steampowered.com/img/img_pg_top.jpg" width="760" height="11"></td>
		</tr>
		<tr>
			<td bgcolor="#282b1d">
			
				<table width="760" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td>
						<p class="textTight">
						<table border="0" cellspacing="0" cellpadding="0">
						<tr>
							<td valign="top" class="justlikeH6" align="left">ERROR</td>
						</tr>

						</table>
						</p>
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
						<% elseif VTTPCID < 1 & err.number = 0 then%>
						For your protection, there is a limit to the number of computers that can be assigned to any one cafe. This account has reached the maximum number of computers allowed. Please verify your PC list is correct and delete any unused or unknown computers. If your PC list is correct and you wish to add more computers, please contact Valve Support.
						<BR><BR>
							<table width="115" border="0" align="left" cellpadding="0" cellspacing="0" class="tableButton" style="cursor:pointer;">
								<tr>
									<td width="10"><img src="../img/btn_endLeft.gif" width="10" height="19"></td>
									<td><a class="tableButtonText" onClick="location.href='/index.php?area=cafe/missingCert'" style="position:relative; top: 2px;">View PC List</a></td>
									<td width="10"><img src="../img/btn_endRight.gif" width="10" height="19"></td>
								</tr>
							</table>
						<%else%>
						An error occured. Please verify your data and try again. If the problem continues, please contact Valve support.<BR><BR><%=err.description%>
						<BR><BR>
						<table width="175" border="0" align="left" cellpadding="0" cellspacing="0" class="tableButton" style="cursor:pointer;">
								<tr>
									<td width="10"><img src="../img/btn_endLeft.gif" width="10" height="19"></td>
									<td><a class="tableButtonText" onClick="history.back();" style="position:relative; top: 2px;">Go Back and Try Again</a></td>
									<td width="10"><img src="../img/btn_endRight.gif" width="10" height="19"></td>
								</tr>
							</table>
						<% end if %>
						</p>
					</td>

				</tr>
				</table>
				
			</td>
		</tr>
		<tr>
			<td height="11"><img src="https://cafe.steampowered.com/img/img_pg_btm.jpg" width="760" height="11"></td>
		</tr>
		</table>
		<!-- InstanceEndEditable -->
		</center>
<% End IF %>



<FORM NAME="RequestForm" METHOD="POST" ACTION="InstallCert.asp">
	<Input type="hidden" NAME="CertRequest" />
	<Input type="hidden" NAME="add_name" value="<%=Request.Form("add_name")%>">
	<Input type="hidden" NAME="VTTPCID" value="<%=VTTPCID%>">
</FORM>

<script language="javascript">
function SetKeySize()
{
	XEnroll.GenKeyFlags=1024<<16;	

}
</script>

</BODY>
</HTML>