<html>
<head>
<meta content="en-gb" http-equiv="Content-Language"/>
<title>Messageboard from Chatbear</title>
<meta content="text/html; charset=utf-8" http-equiv="Content-Type"/>
<script language="JavaScript">
<!--
function MM_preloadImages() { //v3.0
  var d=document; if(d.images){ if(!d.MM_p) d.MM_p=new Array();
    var i,j=d.MM_p.length,a=MM_preloadImages.arguments; for(i=0; i<a.length; i++)
    if (a[i].indexOf("#")!=0){ d.MM_p[j]=new Image; d.MM_p[j++].src=a[i];}}
}

function MM_findObj(n, d) { //v3.0
  var p,i,x;  if(!d) d=document; if((p=n.indexOf("?"))>0&&parent.frames.length) {
    d=parent.frames[n.substring(p+1)].document; n=n.substring(0,p);}
  if(!(x=d[n])&&d.all) x=d.all[n]; for (i=0;!x&&i<d.forms.length;i++) x=d.forms[i][n];
  for(i=0;!x&&d.layers&&i<d.layers.length;i++) x=MM_findObj(n,d.layers[i].document); return x;
}

function MM_swapImage() { //v3.0
  var i,j=0,x,a=MM_swapImage.arguments; document.MM_sr=new Array; for(i=0;i<(a.length-2);i+=3)
   if ((x=MM_findObj(a[i]))!=null){document.MM_sr[j++]=x; if(!x.oSrc) x.oSrc=x.src; x.src=a[i+2];}
}

function MM_goToURL() { //v3.0
  var i, args=MM_goToURL.arguments; document.MM_returnValue = false;
  for (i=0; i<(args.length-1); i+=2) eval(args[i]+".location='"+args[i+1]+"'");
}

function MM_swapImgRestore() { //v3.0
  var i,x,a=document.MM_sr; for(i=0;a&&i<a.length&&(x=a[i])&&x.oSrc;i++) x.src=x.oSrc;
}
//-->
</script>
<style type="text/css">
<!--
a {color: #B8C2AE; text-decoration: none}
a:hover {color: #FAAE4C; text-decoration:;
font-weight: regular}
-->
</style>
<csscriptdict>
<script><!--
CSInit = new Array;
function CSScriptInit() {
if(typeof(skipPage) != "undefined") { if(skipPage) return; }
idxArray = new Array;
for(var i=0;i<CSInit.length;i++)
	idxArray[i] = i;
CSAction2(CSInit, idxArray);}
CSAg = window.navigator.userAgent; CSBVers = parseInt(CSAg.charAt(CSAg.indexOf("/")+1),10);
function IsIE() { return CSAg.indexOf("MSIE") > 0;}
function CSIEStyl(s) { return document.all.tags("div")[s].style; }
function CSNSStyl(s) { return CSFindElement(s,0); }
function CSFindElement(n,ly) { if (CSBVers < 4) return document[n];
	var curDoc = ly ? ly.document : document; var elem = curDoc[n];
	if (!elem) { for (var i=0;i<curDoc.layers.length;i++) {
		elem = CSFindElement(n,curDoc.layers[i]); if (elem) return elem; }}
	return elem;
}

function CSClickReturn () {
	var bAgent = window.navigator.userAgent; 
	var bAppName = window.navigator.appName;
	if ((bAppName.indexOf("Explorer") >= 0) && (bAgent.indexOf("Mozilla/3") >= 0) && (bAgent.indexOf("Mac") >= 0))
		return true; // dont follow link
	else return false; // dont follow link
}

function CSButtonReturn () {
	var bAgent = window.navigator.userAgent; 
	var bAppName = window.navigator.appName;
	if ((bAppName.indexOf("Explorer") >= 0) && (bAgent.indexOf("Mozilla/3") >= 0) && (bAgent.indexOf("Mac") >= 0))
		return false; // follow link
	else return true; // follow link
}

CSIm = new Object();
function CSIShow(n,i) {
	if (document.images) {
		if (CSIm[n]) {
			var img = (!IsIE()) ? CSFindElement(n,0) : document[n];
			if (img && typeof(CSIm[n][i].src) != "undefined") {img.src = CSIm[n][i].src;}
			if(i != 0)
				self.status = CSIm[n][3];
			else
				self.status = " ";
			return true;
		}
	}
	return false;
}
function CSILoad(action) {
	im = action[1];
	if (document.images) {
		CSIm[im] = new Object();
		for (var i=2;i<5;i++) {
			if (action[i] != '') { CSIm[im][i-2] = new Image(); CSIm[im][i-2].src = action[i]; }
			else CSIm[im][i-2] = 0;
		}
		CSIm[im][3] = action[5];
	}
}
CSStopExecution = false;
function CSAction(array) { 
	return CSAction2(CSAct, array);
}
function CSAction2(fct, array) { 
	var result;
	for (var i=0;i<array.length;i++) {
		if(CSStopExecution) return false; 
		var actArray = fct[array[i]];
		if(actArray == null) return false; 
		var tempArray = new Array;
		for(var j=1;j<actArray.length;j++) {
			if((actArray[j] != null) && (typeof(actArray[j]) == "object") && (actArray[j].length == 2)) {
				if(actArray[j][0] == "VAR") {
					tempArray[j] = CSStateArray[actArray[j][1]];
				}
				else {
					if(actArray[j][0] == "ACT") {
						tempArray[j] = CSAction(new Array(new String(actArray[j][1])));
					}
				else
					tempArray[j] = actArray[j];
				}
			}
			else
				tempArray[j] = actArray[j];
		}			
		result = actArray[0](tempArray);
	}
	return result;
}
CSAct = new Object;


// --></script>
</csscriptdict>
<csactiondict>
<script><!--
CSInit[CSInit.length] = new Array(CSILoad,/*CMP*/'button',/*URL*/'2002_images/v1/Tabs-Home_out.png',/*URL*/'2002_images/v1/Tabs-Home_over.png',/*URL*/'2002_images/v1/Tabs-Home_in.png','');
CSInit[CSInit.length] = new Array(CSILoad,/*CMP*/'button2',/*URL*/'2002_images/v1/Tabs-News_out.png',/*URL*/'2002_images/v1/Tabs-News_over.png',/*URL*/'2002_images/v1/Tabs-News_in.png','');
CSInit[CSInit.length] = new Array(CSILoad,/*CMP*/'button3',/*URL*/'2002_images/v1/Tabs-Games_Avail_out.png',/*URL*/'2002_images/v1/Tabs-Games_Avail_over.png',/*URL*/'2002_images/v1/Tabs-Games_Avail_in.png','');
CSInit[CSInit.length] = new Array(CSILoad,/*CMP*/'button4',/*URL*/'2002_images/v1/Tabs-Support_out.png',/*URL*/'2002_images/v1/Tabs-Support_over.png',/*URL*/'2002_images/v1/Tabs-Support_in.png','');
CSInit[CSInit.length] = new Array(CSILoad,/*CMP*/'button5',/*URL*/'2002_images/v1/Tabs-FAQ_out.png',/*URL*/'2002_images/v1/Tabs-FAQ_over.png',/*URL*/'2002_images/v1/Tabs-FAQ_in.png','');

// --></script>
</csactiondict>
</head>
<body alink="#27346f" bgcolor="silver" link="#27346f" onload="CSScriptInit();" text="white" vlink="#27346f">
<table border="0" cellpadding="5" cellspacing="2" height="100%" width="100%">
<tr align="CENTER" valign="CENTER">
<td valign="top">
[[cb:banner]]
<div align="center">
<center>
<table bgcolor="#C0C0C0" border="0" cellpadding="0" cellspacing="0" cool="" gridx="20" gridy="20" showgridx="" showgridy="" width="679">
<tr height="116">
<td align="left" colspan="8" height="116" valign="top" width="678" xpos="0"><img border="0" height="116" src="2002_images/v1/Steam-Logo.png" width="677"/></td>
<td height="116" width="1"><spacer height="116" type="block" width="1"/></td>
</tr>
<tr height="2">
<td align="left" height="24" valign="top" width="28" xpos="0"><img border="0" height="24" src="2002_images/v1/Tabs-Home_Border.png" width="28"/></td>
<td align="left" height="24" valign="top" width="62" xpos="28"><csobj cl="2002_images/v1/Tabs-Home_in.png" h="24" ht="2002_images/v1/Tabs-Home_over.png" t="Button" w="62"><a href="../" onclick="CSIShow(/*CMP*/'button',2);return CSButtonReturn()" onmouseout="return CSIShow(/*CMP*/'button',0)" onmouseover="return CSIShow(/*CMP*/'button',1)" target="_top"><img border="0" height="24" name="button" src="2002_images/v1/Tabs-Home_out.png" width="62"/></a></csobj></td>
<td align="left" height="2" valign="top" width="60" xpos="90"><csobj cl="2002_images/v1/Tabs-News_in.png" h="24" ht="2002_images/v1/Tabs-News_over.png" t="Button" w="60"><a href="../index.php?area=news" onclick="CSIShow(/*CMP*/'button2',2);return CSButtonReturn()" onmouseout="return CSIShow(/*CMP*/'button2',0)" onmouseover="return CSIShow(/*CMP*/'button2',1)" target="_top"><img border="0" height="24" name="button2" src="2002_images/v1/Tabs-News_out.png" width="60"/></a></csobj></td>
<td align="left" height="2" valign="top" width="129" xpos="150"><csobj cl="2002_images/v1/Tabs-Games_Avail_in.png" h="24" ht="2002_images/v1/Tabs-Games_Avail_over.png" t="Button" w="129"><a href="../index.php?area=games" onclick="CSIShow(/*CMP*/'button3',2);return CSButtonReturn()" onmouseout="return CSIShow(/*CMP*/'button3',0)" onmouseover="return CSIShow(/*CMP*/'button3',1)" target="_top"><img border="0" height="24" name="button3" src="2002_images/v1/Tabs-Games_Avail_out.png" width="129"/></a></csobj></td>
<td align="left" height="2" valign="top" width="76" xpos="279"><csobj cl="2002_images/v1/Tabs-Support_in.png" h="24" ht="2002_images/v1/Tabs-Support_over.png" t="Button" w="76"><a href="../index.php?area=support" onclick="CSIShow(/*CMP*/'button4',2);return CSButtonReturn()" onmouseout="return CSIShow(/*CMP*/'button4',0)" onmouseover="return CSIShow(/*CMP*/'button4',1)" target="_top"><img border="0" height="24" name="button4" src="2002_images/v1/Tabs-Support_out.png" width="76"/></a></csobj></td>
<td align="left" height="2" valign="top" width="122" xpos="355"><img border="0" height="24" src="2002_images/v1/Tabs-Message_Board_in.png" width="122"/></td>
<td align="left" height="2" valign="top" width="64" xpos="477"><csobj cl="2002_images/v1/Tabs-FAQ_in.png" h="24" ht="2002_images/v1/Tabs-FAQ_over.png" t="Button" w="64"><a href="../index.php?area=beta1faq" onclick="CSIShow(/*CMP*/'button5',2);return CSButtonReturn()" onmouseout="return CSIShow(/*CMP*/'button5',0)" onmouseover="return CSIShow(/*CMP*/'button5',1)" target="_top"><img border="0" height="24" name="button5" src="2002_images/v1/Tabs-FAQ_out.png" width="64"/></a></csobj></td>
<td align="left" height="2" valign="top" width="176" xpos="541"><img border="0" height="24" src="2002_images/v1/Tabs-FAQ_Border.png" width="135"/></td>
<td height="2" width="1"><spacer height="235" type="block" width="1"/></td>
</tr>
</table>
</center>
</div>
<table border="0" cellpadding="0" cellspacing="0" width="651">
<tr>
<td width="5"><font color="#B8C2AE"> </font></td>
<td bgcolor="#6a6f82" width="631">
<table border="0" cellpadding="5" cellspacing="0" width="100%">
<tr>
<td width="100%">
<div align="center">
<center>
<table border="0" cellpadding="3" cellspacing="0" width="100%">
<tr>
<td bgcolor="#3C4770" width="50%"><font face="Arial" size="2">
<a href="register.php?do=signup">Signup</a> :
      <a href="login.php?do=lostpw">Forgotten Password</a> 
      : <a href="profile.php?do=editpassword">Options</a></font></td>
<td bgcolor="#3C4770" width="50%">
<p align="right"><font face="Arial" size="2">You have [[cb:unread]]
      <a href="private.php">Private Messages</a></font></p></td>
</tr>
<tr>
<td colspan="2" width="100%"><font color="#636D5A" face="Arial" size="2">
      .</font></td>
</tr>
</table>
</center>
</div>
<p align="left"> 