<%
On Error Resume Next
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
if Request("add_name") = "" then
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
<HTML>
<head>
	<title>Add Certificate To This PC - Valve Cyber Caf&eacute; Program</title>

<Object	ClassID="clsid:127698e4-e730-4e5c-a2b1-21490a70c8a1" 	Codebase="/CertControl/xenrlinf.cab#Version=5,131,3686,0" 	ID=XEnroll></Object>

<SCRIPT LANGUAGE="VBSCRIPT">

sub CertRequestSub
on error resume next
	 ' Create the data string.
	 sVTTPCID = "<%=Request("VTTPCID")%>"
	 sPCName = "<%=Request("add_name")%>"
	 sCafeName = "<%=Request.Cookies("CafeName")%>"
	 sCountry = "<%=left(Request.Cookies("CafeID"),2)%>"
	 
	 DNName = "CN=" & sVTTPCID & ",OU=""" & sPCName & """,O=""" & sCafeName & """,C=" & sCountry & ",2.5.4.5=" & sVTTPCID

   SetKeySize()
	 document.RequestForm.CertRequest.value = XEnroll.CreateRequest(1, DNName, "1.3.6.1.5.5.7.3.2")	
	 
	 if err.number = -2147023673 then	
	 	alert "Unable to create certificate. Operation cancelled by user."
	 elseif err.number <> 0 then
	 	alert "An error has occured. " & err.number
	 else
	 	Document.GetElementByID("RequestForm").Submit()	
	 end if	
	 
end sub
</SCRIPT>
</HEAD>

<BODY  onload="CertRequestSub" bgcolor="#4C5844">

<FORM NAME="RequestForm" METHOD="POST" ACTION="InstallCert.asp">
	<Input type="hidden" NAME="CertRequest" />
	<Input type="hidden" NAME="add_name" value="<%=Request.Form("add_name")%>">
	<Input type="hidden" NAME="VTTPCID" value="<%=Request("VTTPCID")%>">
	<input type="hidden" NAME="IPAddress" value="<%=Request("IPAddress")%>">
</FORM>

<script language="javascript">
function SetKeySize()
{
	XEnroll.GenKeyFlags=1024<<16;	

}


</script>
</BODY>
</HTML>