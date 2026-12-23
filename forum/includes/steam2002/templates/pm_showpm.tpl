{vb:raw postbit}
<form action="private.php?do=managepm&amp;dowhat=delete&amp;pmid={vb:raw pm.pmid}" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td align="right" width="100%"><font face="Arial" size="2"><a href="private.php?do=newpm&amp;pmid={vb:raw pm.pmid}"><img border="0" height="19" src="2002_images/postreply.gif" width="66"/></a>
<input alt="Delete" border="0" height="19" src="2002_images/delete.gif" type="image" width="49"/></font></td>
</tr>
</table>
<input name="pm[{vb:raw pm.pmid}]" type="hidden" value="true"/>
<input name="dowhat" type="hidden" value="delete"/>
<input name="do" type="hidden" value="managepm"/>
<input name="s" type="hidden" value="{vb:raw session.sessionhash}"/>
<input name="securitytoken" type="hidden" value="{vb:raw bbuserinfo.securitytoken}"/>
</form>
