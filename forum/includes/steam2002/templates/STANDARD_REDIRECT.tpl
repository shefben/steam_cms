@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<form action="{vb:raw formfile}" method="post" name="postvarform">
<p align="center"><font face="Arial" size="2"><br/><b>{vb:raw errormessage}</b><br/><br/>
<vb:if condition="$postvars">{vb:raw postvars}<input id="proceed_button" type="submit" value="Continue"/><vb:else /><a href="{vb:raw url}">Click here if your browser does not automatically redirect you.</a></vb:if><br/><br/></font></p>
</form></td></tr>
</table>
</div>
<script type="text/javascript">
<!--
<vb:if condition="$postvars">setTimeout("document.forms.postvarform.submit();", 1500);<vb:else />setTimeout("window.location = \"{vb:raw js_url}\";", 1500);</vb:if>
//-->
</script>
@@close@@
