<p align="left"><font face="Arial" size="2"><b>{vb:raw postpreview}</b></font></p>
<form action="private.php?do=insertpm&amp;pmid={vb:raw pm.pmid}" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">To</font></td>
<td width="80%"><input name="recipients" size="30" type="text" value="{vb:raw pm.recipients}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Subject</font></td>
<td width="80%"><input maxlength="85" name="title" size="30" type="text" value="{vb:raw pm.title}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Message</font></td>
<td width="80%"><textarea cols="60" name="message" rows="8" wrap="virtual">{vb:raw pm.message}</textarea></td>
</tr>
</table>
<p align="center"><input name="sbutton" type="submit" value="Send Message"/></p>
<input name="chatbear" type="hidden" value="1"/>
<input name="savecopy" type="hidden" value="1"/>
<input name="signature" type="hidden" value="1"/>
<input name="parseurl" type="hidden" value="1"/>
<input name="do" type="hidden" value="insertpm"/>
<input name="pmid" type="hidden" value="{vb:raw pm.pmid}"/>
<input name="s" type="hidden" value="{vb:raw session.sessionhash}"/>
<input name="securitytoken" type="hidden" value="{vb:raw bbuserinfo.securitytoken}"/>
</form>
