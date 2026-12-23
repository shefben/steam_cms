@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<p align="right"><a href="{vb:raw cb.return}"><img border="0" height="19" src="2002_images/returntoboard.gif" width="88"/></a></p>
<p align="left"><b><font color="#FFFFFF" face="Arial" size="5">Search Board</font></b><br/>
<font face="Arial" size="2">You can search through this board for messages
containing specific text, from specific people, and within specific timeframes. Please enter each of your selected criteria in the boxes
below and click search. <b>{vb:raw cb.errors}</b></font></p>
<center>
<form action="search.php?do=process" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">Search for</font></td>
<td width="80%"><input name="search" size="20" type="text"/><select name="how" size="1"><option value="phrase">Phrase</option><option value="all">All Words</option><option value="any">Any Word</option></select></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Search on</font></td>
<td width="80%"><select name="which" size="1">{vb:raw cb.boards}
</select></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Search in</font></td>
<td width="80%"><select name="where" size="1">
<option value="subject">Subject Only</option>
<option value="message">Message Text Only</option>
<option value="both">Subject and Message Text</option>
</select></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Posted by</font></td>
<td width="80%"><input name="poster" size="20" type="text"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Only posts... </font></td>
<td width="80%"><font face="Arial" size="2"><input name="within" type="checkbox" value="ON"/>
        Posted within the last <select name="days" size="1">
<option value="2">2</option>
<option value="3">3</option>
<option value="5">5</option>
<option value="7">7</option>
<option value="14">14</option>
<option value="21">21</option>
<option value="30">30</option>
</select> days<br/>
</font></td>
</tr>
</table>
<p align="center"><input name="submit" type="submit" value="Search"/></p>
<input name="chatbearsearch" type="hidden" value="1"/>
<input name="root" type="hidden" value="{vb:raw cb.root}"/>
<input name="securitytoken" type="hidden" value="{vb:raw cb.token}"/>
</form>
</center></td></tr>
</table>
</div>
@@close@@
