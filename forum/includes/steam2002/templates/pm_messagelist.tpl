<table border="0" cellspacing="0" width="100%">
<tr>
<td width="2%"><font color="@@dot@@" size="1">.</font></td>
<td bgcolor="@@head@@" width="58%"><b><font color="@@headtext@@" face="Arial" size="2">Subject</font></b></td>
<td align="left" bgcolor="@@head@@" width="20%"><b><font color="@@headtext@@" face="Arial" size="2">Date</font></b></td>
<td align="right" bgcolor="@@head@@" width="20%"><b><font color="@@headtext@@" face="Arial" size="2"><vb:if condition="$folderid == -1">To<vb:else />From</vb:if></font></b></td>
</tr>
<vb:if condition="$show['messagelist']">{vb:raw messagelist_periodgroups}<vb:else /><tr>
<td width="2%"></td>
<td colspan="3" width="98%"><font face="Arial" size="2">You have no messages.</font></td>
</tr>
</vb:if></table>
<p align="center"><font face="Arial" size="2"><b>{vb:raw totalmessages} Message(s).</b><br/>{vb:raw pagenav}</font></p>
<p align="left"><font face="Arial" size="1"><font color="red">*</font> New message.</font></p>
