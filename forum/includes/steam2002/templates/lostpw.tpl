@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<p align="right"><a href="index.php"><img border="0" height="19" src="2002_images/returntoboard.gif" width="88"/></a></p>
<p align="left"><b><font color="#FFFFFF" face="Arial" size="5">Forgotten Password</font></b><br/>
<font face="Arial" size="2">If you have forgotten your password, enter the email address you signed up with and instructions for choosing a new one will be sent to you. <b>{vb:raw errormessage}</b></font></p>
<center>
<form action="login.php?do=emailpassword" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">Email</font></td>
<td width="80%"><input name="email" size="20" type="text" value="{vb:raw email}"/></td>
</tr>
</table>
{vb:raw human_verify}
<p align="center"><input name="submit" type="submit" value="Send Password"/></p>
<input name="do" type="hidden" value="emailpassword"/>
<input name="url" type="hidden" value="index.php"/>
<input name="s" type="hidden" value="{vb:raw session.sessionhash}"/>
<input name="securitytoken" type="hidden" value="{vb:raw bbuserinfo.securitytoken}"/>
</form>
</center></td></tr>
</table>
</div>
@@close@@
