@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<p align="right"><a href="index.php"><img border="0" height="19" src="2002_images/returntoboard.gif" width="88"/></a></p>
<p align="left"><b><font color="#FFFFFF" face="Arial" size="5">@@signup@@</font></b><br/>
<font face="Arial" size="2">Enter your details in the boxes below and click the button at the bottom of the form to create your account. <b>{vb:raw errorlist}</b></font></p>
<center>
<form action="register.php?do=addmember" method="POST" name="register">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">Name</font></td>
<td width="80%"><input name="username" size="20" type="text" value="{vb:raw username}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Email</font></td>
<td width="80%"><input name="email" size="20" type="text" value="{vb:raw email}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Confirm Email</font></td>
<td width="80%"><input name="emailconfirm" size="20" type="text" value="{vb:raw emailconfirm}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Password</font></td>
<td width="80%"><input name="password" size="20" type="password" value=""/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Confirm Password</font></td>
<td width="80%"><input name="passwordconfirm" size="20" type="password" value=""/></td>
</tr>
<tr>
<td colspan="2" width="100%"><font face="Arial" size="2">{vb:raw human_verify}</font></td>
</tr>
<tr>
<td width="20%"></td>
<td width="80%"><font face="Arial" size="2"><input name="agree" type="checkbox" value="1"/> I agree to the <a href="misc.php?do=chatbear&amp;page=terms" target="_blank">Terms and Conditions</a></font></td>
</tr>
</table>
<p align="center"><input name="submit" type="submit" value="@@signup@@"/></p>
<input name="do" type="hidden" value="addmember"/>
<input name="url" type="hidden" value="index.php"/>
<input name="s" type="hidden" value="{vb:raw session.sessionhash}"/>
<input name="securitytoken" type="hidden" value="{vb:raw bbuserinfo.securitytoken}"/>
</form>
</center></td></tr>
</table>
</div>
@@close@@
