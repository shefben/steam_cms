@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<p align="right"><a href="search.php"><img border="0" height="19" src="2002_images/search.gif" width="48"/></a></p>
<p align="left"><b><font color="#FFFFFF" face="Arial" size="5">Search Results</font></b><br/>
<font face="Arial" size="2"><vb:if condition="$show['results']">Topics {vb:raw first} to {vb:raw last} of {vb:raw total}.<vb:else />No messages matched your search.</vb:if></font></p>
</td></tr>
</table>
</div>
<vb:if condition="$show['results']"><div align="center">
<center>
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="2%"><font color="@@dot@@" size="1">.</font></td>
<td bgcolor="@@head@@" width="48%"><b><font color="@@headtext@@" face="Arial" size="2">Subject</font></b></td>
<td align="center" bgcolor="@@head@@" width="10%"><b><font color="@@headtext@@" face="Arial" size="2">Posts</font></b></td>
<td align="left" bgcolor="@@head@@" width="20%"><b><font color="@@headtext@@" face="Arial" size="2">Updated</font></b></td>
<td align="right" bgcolor="@@head@@" width="20%"><b><font color="@@headtext@@" face="Arial" size="2">Author</font></b></td>
</tr>
</table>
</center>
</div>
{vb:raw searchbits}
<vb:if condition="$pagenav"><p align="center"><font face="Arial" size="2">{vb:raw pagenav}</font></p></vb:if></vb:if>@@close@@
