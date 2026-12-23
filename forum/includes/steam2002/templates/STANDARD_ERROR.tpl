@@open@@<div align="center">
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%">
<p align="right"><a href="index.php"><img border="0" height="19" src="2002_images/returntoboard.gif" width="88"/></a></p>
<p align="left"><b><font color="#FFFFFF" face="Arial" size="5"><vb:if condition="$show['permission_error']">Login<vb:else />Message</vb:if></font></b><br/>
<font face="Arial" size="2"><vb:if condition="$show['permission_error'] AND !$show['specificerror']"><vb:if condition="$cb['login']">You must be a registered user to use this page. Please enter your email address and password. If you don't already have an account, you can <a href="register.php?do=signup">signup for one here</a>.<vb:else />You do not have permission to use this page.</vb:if><vb:else />{vb:raw errormessage}</vb:if></font></p>
<vb:if condition="$show['permission_error']">{vb:raw cb.login}</vb:if></td></tr>
</table>
</div>
@@close@@
