@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td align="left" width="50%">
<font color="#FFFFFF" face="Arial" size="4"><b>{vb:raw cb.title}</b></font><br/>
<font face="Arial" size="1">Last Visit: {vb:raw cb.visit} -- Currently: {vb:raw cb.now}</font>
</td>
<td width="50%">
<p align="right"><font face="Arial" size="2"><a href="newthread.php?do=newthread&amp;f={vb:raw cb.forumid}"><img border="0" height="19" src="2002_images/postnewtopic.gif" width="88"/></a>
<a href="index.php"><img border="0" height="19" src="2002_images/boardlistings.gif" width="82"/></a>
<a href="search.php?f={vb:raw cb.forumid}"><img border="0" height="19" src="2002_images/search.gif" width="48"/>
</a></font></p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<font color="@@baredot@@" face="Arial" size="1">.</font>
</td>
</tr>
</table>
</div>
<div align="center">
<center>
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="2%"><font color="@@dot@@" size="1">.<font></font></font></td>
<td bgcolor="@@head@@" width="48%"><b><font color="@@headtext@@" face="Arial" size="2">Subject</font></b></td>
<td align="center" bgcolor="@@head@@" width="10%"><b><font color="@@headtext@@" face="Arial" size="2">Posts</font></b></td>
<td align="left" bgcolor="@@head@@" width="20%"><b><font color="@@headtext@@" face="Arial" size="2">Updated</font></b></td>
<td align="right" bgcolor="@@head@@" width="20%"><b><font color="@@headtext@@" face="Arial" size="2">Author</font></b></td>
</tr>
</table>
</center>
</div>
{vb:raw threadbits_sticky}{vb:raw threadbits}<br/>{vb:raw cb.pager}<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="50%"><font color="@@dot@@" face="Arial" size="1">.</font></td>
<td width="50%"><font color="@@dot@@" face="Arial" size="1">.</font></td>
</tr>
<tr>
<td align="right" width="50%">
<p align="left"><font face="Arial" size="1"></font></p></td>
<td align="right" width="50%"><font face="Arial"><font size="1"><b>Moderators
		on this board:<br/>
</b></font><font face="Arial" size="1">{vb:raw cb.moderators}</font></font></td>
</tr>
<tr>
<td colspan="2" width="100%">
<br/><font face="Arial" size="1"><font color="red">*</font> Updated or new since last visit.</font>
</td>
</tr>
</table>
</div>
@@close@@
