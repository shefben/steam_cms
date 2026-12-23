@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<p align="right"><a href="index.php"><img border="0" height="19" src="2002_images/returntoboard.gif" width="88"/></a></p>
<p align="left"><b><font color="#FFFFFF" face="Arial" size="5">@@signup@@</font></b><br/>
<font face="Arial" size="2">To protect younger users, we need to know when you were born before you create an account.</font></p>
<center>
<form action="register.php?do=checkdate" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">Date of birth</font></td>
<td width="80%"><font face="Arial" size="2">Month <input maxlength="2" name="month" size="2" type="text"/> Day <input maxlength="2" name="day" size="2" type="text"/> Year <input maxlength="4" name="year" size="4" type="text"/></font></td>
</tr>
</table>
<p align="center"><input name="submit" type="submit" value="Continue"/></p>
<input name="do" type="hidden" value="checkdate"/>
<input name="url" type="hidden" value="index.php"/>
<input name="s" type="hidden" value="{vb:raw session.sessionhash}"/>
<input name="securitytoken" type="hidden" value="{vb:raw bbuserinfo.securitytoken}"/>
</form>
</center></td></tr>
</table>
</div>
@@close@@
