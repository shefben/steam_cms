@@open@@<form action="showthread.php" method="GET">
<div align="center">
<center>
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="50%"><font face="Arial" size="2">View <select name="view" size="1">
{vb:raw cb.options}</select><input type="submit" value="Change"/></font></td>
<td width="50%">
<p align="right"><font face="Arial" size="2">{vb:raw cb.nav}</font></p></td>
</tr>
</table>
</center>
</div>
<input name="t" type="hidden" value="{vb:raw cb.threadid}"/>
</form>
{vb:raw postbits}{vb:raw cb.tree}{vb:raw cb.pager}@@close@@
