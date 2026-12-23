@@open@@<div align="center">
<center>
<table border="0" cellspacing="0" width="@@width@@">
<tr>
<td width="100%"><b><font color="#FFFFFF" face="Arial" size="5">{vb:raw cb.title}
			Message</font><font face="Arial" size="2"><br/>
</font></b><font face="Arial" size="2">Enter the details of the
			message you'd like to post in the boxes below and click the button at
			the bottom of the form. <b>{vb:raw cb.errors}</b></font>
<p><font face="Arial" size="2"></font></p>
<form action="{vb:raw cb.action}" enctype="multipart/form-data" method="POST">
<table border="0" cellspacing="0" width="100%">
<tr>
<td width="20%"><font face="Arial" size="2">Subject</font></td>
<td width="80%"><input maxlength="{vb:raw cb.max}" name="{vb:raw cb.subjectfield}" size="30" type="text" value="{vb:raw cb.subject}"/></td>
</tr>
<tr>
<td width="20%"><font face="Arial" size="2">Message</font></td>
<td width="80%"><textarea cols="60" name="message" rows="8" wrap="virtual">{vb:raw cb.message}</textarea></td>
</tr>
<vb:if condition="$cb['notify']"><tr>
<td width="20%"><font face="Arial" size="2">Notify</font></td>
<td width="80%"><font face="Arial" size="2"><input name="alert" type="checkbox" value="ON"/>
<a href="subscription.php" target="_blank">Bearkey
                    Alert</a> me when this topic is updated (registered users only)<br/>
<input name="notify" type="checkbox" value="ON"/>
                    Email me when this topic is updated (registered users only)</font></td>
</tr>
</vb:if><tr>
<td colspan="2" width="100%"><font color="@@dot@@" face="Arial" size="2">.</font></td>
</tr>
<tr>
<td width="20%"></td>
<td width="80%"><font face="Arial" size="2">Email </font><input name="email" size="10" type="text" value="{vb:raw cb.email}"/>
<font face="Arial" size="2">Password </font><input name="password" size="8" type="password" value=""/>
<input name="rememberme" type="checkbox" value="ON"/><font face="Arial" size="2">
					Remember Me</font></td>
</tr>
<tr>
<td width="20%"></td>
<td width="80%"><font face="Arial" size="2">If you don't
                    already have a Bearkey account, you can <a href="register.php?do=signup">signup
                    for one here</a>.<br/>
                    If you have a
					signature setup, it will be automatically appended to your
					message.</font></td>
</tr>
</table>
<p align="center"><center><font face="Arial" size="2"><input name="postlogin" type="submit" value="{vb:raw cb.button}"/></font>
{vb:raw cb.hidden}</center></p>
</form>
</td></tr></table></center>
<p align="left"><b><font face="Arial" size="2">Special Codes</font></b>
<ul type="square">
<li>
<font face="Arial" size="2">b[<b>bold text</b>]b</font></li>
<li>
<font face="Arial" size="2">i[<i>italic text</i>]i</font></li>
<li>
<font face="Arial" size="2">u[<u>underline text</u>]u</font></li>
<li>
<font face="Arial" size="2">-[<strike>strikethrough text</strike>]-</font></li>
<li>
<font face="Arial" size="2">q[quote text (indented)]q</font></li>
<li>
<font face="Arial" size="2">+[bullet point]+</font></li>
<li>
<font face="Arial" size="2">c[code text]c</font></li>
<li>
<font face="Arial" size="2">1{<font color="#d6e4e2">coloured text 1</font>}1</font></li>
<li>
<font face="Arial" size="2">2{<font color="#eecfcc">coloured text 2</font>}2</font></li>
<li>
<font face="Arial" size="2">3{<font color="#cceed2">coloured text 3</font>}3</font></li>
<li>
<font face="Arial" size="2">4{<font color="#cfd5f5">coloured text 4</font>}4</font></li>
</ul>
<center>
</center></p></div>@@postclose@@
