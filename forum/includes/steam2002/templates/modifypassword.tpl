<center>
<form action="profile.php?do=updatepassword" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">Current Password</font></td>
<td width="80%"><input name="currentpassword" size="20" type="password"/><font face="Arial" size="1"> (required to change your details)</font></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">New Password</font></td>
<td width="80%"><input name="newpassword" size="20" type="password"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Confirm Password</font></td>
<td width="80%"><input name="newpasswordconfirm" size="20" type="password"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Email</font></td>
<td width="80%"><input name="email" size="30" type="text" value="{vb:raw bbuserinfo.email}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Confirm Email</font></td>
<td width="80%"><input name="emailconfirm" size="30" type="text" value="{vb:raw bbuserinfo.email}"/></td>
</tr>
</table>
<p align="center"><input name="submit" type="submit" value="Save Changes"/></p>
<input name="do" type="hidden" value="updatepassword"/>
<input name="s" type="hidden" value="{vb:raw session.sessionhash}"/>
<input name="securitytoken" type="hidden" value="{vb:raw bbuserinfo.securitytoken}"/>
</form>
</center>
