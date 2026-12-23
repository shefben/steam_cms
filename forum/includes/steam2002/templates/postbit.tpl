<div align="center">
<center>
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td align="center" bgcolor="@@head@@" width="5%"><a name="post{vb:raw post.postid}"></a><font color="@@headtext@@" face="Arial" size="2">{vb:raw post.postcount}.</font></td>
<td bgcolor="@@head@@" width="55%"><b><font color="@@headtext@@" face="Arial" size="2">{vb:raw post.cb_title}</font></b></td>
<td bgcolor="@@head@@" width="20%"><font color="@@headtext@@" face="Arial" size="2">{vb:raw post.cb_date}</font></td>
<td align="right" bgcolor="@@head@@" width="20%"><font face="Arial" size="2">{vb:raw post.cb_author}</font></td>
</tr>
<tr>
<td align="center" bgcolor="@@row@@" valign="top" width="5%"><font face="Arial" size="2"></font></td>
<td bgcolor="@@row@@" colspan="3" valign="top" width="95%"><font face="Arial" size="2">{vb:raw post.message}<br/> <br/> {vb:raw post.signature}</font></td>
</tr>
</table>
</center>
</div>
<vb:if condition="$post['cb_buttons']"><div align="center">
<center>
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="50%"><font face="Arial" size="2">{vb:raw post.cb_left}</font></td>
<td align="right" width="50%"><font face="Arial" size="2">{vb:raw post.cb_buttons}</font></td>
</tr>
<tr>
<td colspan="2" width="100%"><font color="@@dot@@" face="Arial" size="2">.</font></td>
</tr>
</table>
</center>
</div>
</vb:if>
