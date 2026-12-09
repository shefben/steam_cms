CREATE TABLE IF NOT EXISTS troubleshooter_edges(
    id INT AUTO_INCREMENT PRIMARY KEY,
    lang VARCHAR(8) NOT NULL,
    from_slug VARCHAR(64) NOT NULL,
    to_slug VARCHAR(64) NOT NULL,
    label VARCHAR(256),
    UNIQUE KEY(lang, from_slug, to_slug)
);
TRUNCATE TABLE troubleshooter_pages;
TRUNCATE TABLE troubleshooter_edges;
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_01', 's_acct_02', 'I can''t log in to my Steam account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_01', 's_acct_03', 'I''m having trouble with my account''s email address.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_01', 's_acct_04', 'I want to delete my account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_01', 's_acct_05', 'I want to change the name of my account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_01', 's_acct_06', 'Somebody has stolen my account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_01', 's_acct_07', 'A different account problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_01', 'I''m having trouble with my Steam account.', '<h1>I''m having trouble with my Steam account.</h1>
<hr/>
<p>What kind of problem are you having?</p>
<ul>
<li> <a href="s_acct_02.php">I can''t log in to my Steam account.</a>
<li> <a href="s_acct_03.php">I''m having trouble with my account''s email address.</a>
<li> <a href="s_acct_04.php">I want to delete my account.</a>
<li> <a href="s_acct_05.php">I want to change the name of my account.</a>
<li> <a href="s_acct_06.php">Somebody has stolen my account.</a>
<li> <a href="s_acct_07.php">A different account problem.</a>
</li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_02', 's_acct_10', 'I can''t remember my account name.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_02', 's_acct_11', 'I know my account name, but I can''t remember my password.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_02', 's_acct_06', 'Somebody has stolen my account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_02', 's_acct_12', 'Even after using the account recovery tools, I still can''t log in.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_02', 'I can''t log in to my Steam account.', '<h1>I can''t log in to my Steam account.</h1>
<hr/>
<p>In order to log in to your Steam account, you''ll need to know your account name and password. If you can''t remember them, Steam can help you recover your account.</p>
<ul>
<li> <a href="s_acct_10.php">I can''t remember my account name.</a>
<li> <a href="s_acct_11.php">I know my account name, but I can''t remember my password.</a>
<li> <a href="s_acct_06.php">Somebody has stolen my account.</a>
<li> <a href="s_acct_12.php">Even after using the account recovery tools, I still can''t log in.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_03', 's_mail_01', 'I''m having trouble verifying my email address.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_03', 's_acct_08', 'I need to change my email address.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_03', 'I''m having trouble with my account''s email address.', '<h1>I''m having trouble with my account''s email address.</h1>
<hr/>
<p>What are you having trouble with?</p>
<ul>
<li> <a href="s_mail_01.php">I''m having trouble verifying my email address.</a>
<li> <a href="s_acct_08.php">I need to change my email address.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_04', 's_acct_09', 'I still want to delete my account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_04', 's_acct_02', 'I need help logging in to my account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_04', 's_cd_06', 'I can''t access this account, but my CD key is registered to it. What can I do?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_04', 'I want to delete my Steam account.', '<h1>I want to delete my Steam account.</h1>
<hr/>
<p>In general, you don''t need to delete your Steam account. If you no longer wish to use Steam, you can simply uninstall it from your computer.<br/><br/>Note that deleting an account will not free up any CD keys associated with that account.</p>
<ul>
<li> <a href="s_acct_09.php">I still want to delete my account.</a>
<li> <a href="s_acct_02.php">I need help logging in to my account.</a>
<li> <a href="s_cd_06.php">I can''t access this account, but my CD key is registered to it. What can I do?</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_05', 's_acct_08', 'I want to change my email address.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_05', 's_acct_05_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_05', 'I want to change my account name.', '<h1>I want to change my account name.</h1>
<hr/>
<p>We don''t currently have a way to change account names, although we''ll be adding this functionality in the future. You can, however, change your email address.</p>
<ul>
<li> <a href="s_acct_08.php">I want to change my email address.</a>
<li> <a href="s_acct_05_f.php">This didn''t resolve my problem.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_05_f', 'I want to change my account name.', '<h1>I want to change my account name.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_05_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_06', 's_acct_11', 'Tell me how to reset my password.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_06', 's_cd_06', 'I want to mail in my CD key and have it reset.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_06', 's_acct_06_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_06', 'Somebody has stolen my Steam account.', '<h1>Somebody has stolen my Steam account.</h1>
<hr/>
<p>If somebody else has stolen your Steam account, you can try resetting the account''s password. Unfortunately, we are unable to reclaim stolen accounts, as we have no way of determining who the rightful account owner is.<br/><br/>If your CD key is registered to the stolen account, you may be able to mail it to us and have us reset it.</p>
<ul>
<li> <a href="s_acct_11.php">Tell me how to reset my password.</a>
<li> <a href="s_cd_06.php">I want to mail in my CD key and have it reset.</a>
<li> <a href="s_acct_06_f.php">This didn''t resolve my problem.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_06_f', 'Somebody has stolen my Steam account.', '<h1>Somebody has stolen my Steam account.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_06_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_07', 'I have an account problem that isn''t addressed by the troubleshooter.', '<h1>I have an account problem that isn''t addressed by the troubleshooter.</h1>
<hr/>
<p>Please tell us about your problem.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_07"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_08', 's_acct_08_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_08', 'I want to change my email address.', '<h1>I want to change my email address.</h1>
<hr/>
<p>To change your email address in Steam:<br/><br/>1. Go to the settings dialog. You can do this by right-clicking on the Steam icon in your taskbar and choosing "Settings", or by pressing the "Settings" button on the Steam startup page.<br/>2. Press the "Change contact email..." button</p>
<ul>
<li> <a href="s_acct_08_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_08_f', 'I want to change my email address.', '<h1>I want to change my email address.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_08_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_09', 'I really want to delete my account.', '<h1>I really want to delete my account.</h1>
<hr/>
<p>We''ll need some information from you to complete your request.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_09"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam password:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_9" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Is there anything else we should know?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_10', 's_acct_10_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_10', 'I don''t remember my account name', '<h1>I don''t remember my account name</h1>
<hr/>
<p>In many cases, your steam account name will be the same as your email address. In addition to trying your current email address, try using any old email addresses that you might have used when you created your account.<br/><br/>If you''re still unable to remember your account name, Steam may be able to retrieve it for you. If you can remember the email address that you used when you created the account or a CD key that you registered with the account, Steam can mail you your account name:<br/><br/>1. From the login screen, press the "Retrieve a lost account..." button<br/><br/>2. Select "I don''t know my account name" and press "Next"<br/><br/>3. Select the appropriate option from the next screen, and press "Next"<br/><br/>4. Enter the appropriate information (either your email address or your CD key), and press "Next"<br/><br/>Steam will now email you your account name. It may take up to 20 minutes for the mail to arrive.<br/><br/>If you don''t remember either the email address you used to create the account or a CD key registered with the account, we are unable to retrieve your account.</p>
<ul>
<li> <a href="s_acct_10_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_10_f', 'I don''t remember my account name', '<h1>I don''t remember my account name</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_10_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_11', 's_cd_06', 'I''m unable to unlock my account, but my CD key is registered to the account. Is there any way I can get it back?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_11', 's_acct_11_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_11', 'I know my account name, but I don''t remember my password', '<h1>I know my account name, but I don''t remember my password</h1>
<hr/>
<p>If you''ve lost your password, Steam can help you retrieve it.<br/><br/>1. From the login screen, press the "Retrieve a lost account..." button<br/><br/>2. Select "I know my account name" and press "Next"<br/><br/>3. Enter your account name and press "Next"<br/><br/>4. Steam will now email you a verification code and the secret question that you selected when you created your account. It may take up to 20 minutes for this mail to arrive.<br/><br/>5. When you get the email, enter the verification code and the ANSWER to the secret question.<br/><br/>If you can''t remember the answer to your secret question, or if you no longer have access to the email address associated with your account, we are unable to unlock your account.</p>
<ul>
<li> <a href="s_cd_06.php">I''m unable to unlock my account, but my CD key is registered to the account. Is there any way I can get it back?</a>
<li> <a href="s_acct_11_f.php">This didn''t resolve my problem.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_11_f', 'I know my account name, but I don''t remember my password', '<h1>I know my account name, but I don''t remember my password</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_11_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_12', 's_acct_10', 'I want to try retrieving my account name.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_12', 's_acct_11', 'I want to try recovering my password.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_12', 's_cd_06', 'I''m unable to unlock my account, but my CD key is registered to the account. Is there any way I can get it back?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_acct_12', 's_acct_12_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_12', 'I''ve tried everything, but I still can''t log in to my account.', '<h1>I''ve tried everything, but I still can''t log in to my account.</h1>
<hr/>
<p>If you''re unable to log in to your account even after trying to recover your account name and password, we are unable to retrieve your account.</p>
<ul>
<li> <a href="s_acct_10.php">I want to try retrieving my account name.</a>
<li> <a href="s_acct_11.php">I want to try recovering my password.</a>
<li> <a href="s_cd_06.php">I''m unable to unlock my account, but my CD key is registered to the account. Is there any way I can get it back?</a>
<li> <a href="s_acct_12_f.php">This didn''t resolve my problem.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_acct_12_f', 'I''ve tried everything, but I still can''t log in to my account.', '<h1>I''ve tried everything, but I still can''t log in to my account.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_12_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_bill_02', 'I have a general question about Steam and credit cards.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_bill_03', 'Can I get a refund for a game I purchased through Steam?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_bill_04', 'My purchase was denied, but my bank says my credit card was charged.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_bill_05', 'My billing information has non-English characters in it.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_bill_06', 'After I bought a game, I was able to play for a little while, but now Steam is asking me to purchase the game again.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_mail_01', 'Steam won''t let me purchase a game because I haven''t verified my email address.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_01', 's_bill_07', 'I have a different credit card problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_01', 'I''m having trouble with a credit card purchase.', '<h1>I''m having trouble with a credit card purchase.</h1>
<hr/>
<p>What kind of problem are you having?</p>
<ul>
<li> <a href="s_bill_02.php">I have a general question about Steam and credit cards.</a>
<li> <a href="s_bill_03.php">Can I get a refund for a game I purchased through Steam?</a>
<li> <a href="s_bill_04.php">My purchase was denied, but my bank says my credit card was charged.</a>
<li> <a href="s_bill_05.php">My billing information has non-English characters in it.</a>
<li> <a href="s_bill_06.php">After I bought a game, I was able to play for a little while, but now Steam is asking me to purchase the game again.</a>
<li> <a href="s_mail_01.php">Steam won''t let me purchase a game because I haven''t verified my email address.</a>
<li> <a href="s_bill_07.php">I have a different credit card problem.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_02', 's_bill_02_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_02', 'General information about Steam credit card purchases', '<h1>General information about Steam credit card purchases</h1>
<hr/>
<p><b>Is entering my credit card information in Steam safe?</b> Yes, all billing information is encrypted both for transmission and storage. Your security code (CVV2) is stored only until the credit card is charged and then it is deleted.<br/><br/><b>Will I get a physical copy of a game I purchase through Steam?</b> If you order the game through Steam you will not receive a CD or a CD key. You won''t need them! Once you''ve purchased the game through Steam, it is permanently available through your Steam account. Steam will automatically install it and keep it updated on whatever computer you run your Steam account from. Please note that you will not be able log into your Steam account and play a game from more than computer at a time.<br/><br/><b>Can I use an American Express (or other type of credit card) to purchase the game through Steam?</b> No, Steam only accepts Visa and MasterCard.</p>
<ul>
<li> <a href="s_bill_02_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_02_f', 'General information about Steam credit card purchases', '<h1>General information about Steam credit card purchases</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_02_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_03', 's_bill_03_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_03', 'Can I get a refund for a game I purchased through Steam?', '<h1>Can I get a refund for a game I purchased through Steam?</h1>
<hr/>
<p>We do not offer refunds for online purchases.</p>
<ul>
<li> <a href="s_bill_03_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_03_f', 'Can I get a refund for a game I purchased through Steam?', '<h1>Can I get a refund for a game I purchased through Steam?</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_03_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_04', 's_bill_04_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_04', 'Steam denied my credit card purchase, but my bank says that my card was charged.', '<h1>Steam denied my credit card purchase, but my bank says that my card was charged.</h1>
<hr/>
<p>Depending on the policies of your credit card company, even though the purchase attempt was declined it''s possible that a temporary transaction may show up on your account. This temporary transaction will NOT result in funds actually being charged to you, and it will be removed from your account by your credit card company within a few days. Rest assured that that your credit card will not be charged for a denied purchase attempt.</p>
<ul>
<li> <a href="s_bill_04_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_04_f', 'Steam denied my credit card purchase, but my bank says that my card was charged.', '<h1>Steam denied my credit card purchase, but my bank says that my card was charged.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_04_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_05', 's_bill_05_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_05', 'My billing information has non-English characters in it.', '<h1>My billing information has non-English characters in it.</h1>
<hr/>
<p>Use the closest standard English letter equivalent.</p>
<ul>
<li> <a href="s_bill_05_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_05_f', 'My billing information has non-English characters in it.', '<h1>My billing information has non-English characters in it.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_05_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_bill_06', 's_bill_06_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_06', 'After I bought a game, I was able to play for a little while, but now Steam is asking me to purchase the game again.', '<h1>After I bought a game, I was able to play for a little while, but now Steam is asking me to purchase the game again.</h1>
<hr/>
<p>You are allowed to play the game while Steam is authorizing your credit card. If your credit card purchase is declined, Steam will remove the game from the "My Games" list. The next time you try to play the game, you will be asked if you want to purchase it.</p>
<ul>
<li> <a href="s_bill_06_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_06_f', 'After I bought a game, I was able to play for a little while, but now Steam is asking me to purchase the game again.', '<h1>After I bought a game, I was able to play for a little while, but now Steam is asking me to purchase the game again.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_06_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_bill_07', 'I''m having a billing problem that isn''t covered by the troubleshooter.', '<h1>I''m having a billing problem that isn''t covered by the troubleshooter.</h1>
<hr/>
<p>Please tell us about the problem you''re having.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_07"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_01', 's_cd_02', 'I have a valid CD key, but when I try to register it, Steam says it''s already in use.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_01', 's_cd_03', 'I have a copy of the game, but I can''t find my CD key.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_01', 's_cd_04', 'I don''t know what a CD key is, or I don''t have a CD key.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_01', 'I''m having trouble registering a CD key.', '<h1>I''m having trouble registering a CD key.</h1>
<hr/>
<p>What kind of problem are you having?</p>
<ul>
<li> <a href="s_cd_02.php">I have a valid CD key, but when I try to register it, Steam says it''s already in use.</a>
<li> <a href="s_cd_03.php">I have a copy of the game, but I can''t find my CD key.</a>
<li> <a href="s_cd_04.php">I don''t know what a CD key is, or I don''t have a CD key.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_02', 's_cd_05', 'I''ve used this CD key in Steam before.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_02', 's_cd_07', 'I''ve had this CD key for a while, but I haven''t used it in Steam before.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_02', 's_cd_08', 'I got this CD key from a game that I bought used.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_02', 's_cd_09', 'I got this CD key from a friend or website.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_02', 's_cd_10', 'I got this CD key from a game that I just bought new.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_02', 'When I try to register my CD key, Steam says it''s already in use.', '<h1>When I try to register my CD key, Steam says it''s already in use.</h1>
<hr/>
<p>This error message means that somebody has already registered your CD key using a different Steam account.</p>
<ul>
<li> <a href="s_cd_05.php">I''ve used this CD key in Steam before.</a>
<li> <a href="s_cd_07.php">I''ve had this CD key for a while, but I haven''t used it in Steam before.</a>
<li> <a href="s_cd_08.php">I got this CD key from a game that I bought used.</a>
<li> <a href="s_cd_09.php">I got this CD key from a friend or website.</a>
<li> <a href="s_cd_10.php">I got this CD key from a game that I just bought new.</a>
</li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_03', 's_cd_03_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_03', 'I own a copy of the game, but I can''t find my CD key.', '<h1>I own a copy of the game, but I can''t find my CD key.</h1>
<hr/>
<p>The CD key is a serial number that uniquely identifies your copy of the game. It''s usually printed on the CD case, or on the cover of the game manual.<br/><br/>If you no longer have your CD key, you won''t be able to play the game under Steam unless you buy a new copy.</p>
<ul>
<li> <a href="s_cd_03_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_03_f', 'I own a copy of the game, but I can''t find my CD key.', '<h1>I own a copy of the game, but I can''t find my CD key.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_03_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_04', 's_cd_04_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_04', 'I don''t have a CD key, or I don''t know what a CD key is.', '<h1>I don''t have a CD key, or I don''t know what a CD key is.</h1>
<hr/>
<p>Although Steam itself is free, you need to buy the games you play under Steam. You can buy them at your local software store. When you buy a game, it''ll come with a CD key that you can use to play the game with Steam. The CD key is a 13, 20, or 25 digit serial number printed on the CD case or the manual.</p>
<ul>
<li> <a href="s_cd_04_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_04_f', 'I don''t have a CD key, or I don''t know what a CD key is.', '<h1>I don''t have a CD key, or I don''t know what a CD key is.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_04_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_05', 's_acct_02', 'I need help accessing the account that I registered this CD key with.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_05', 's_cd_06', 'I''ve tried getting help with accessing my old account, but wasn''t successful. What are my options?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_05', 'I''ve already used this CD key with another Steam account.', '<h1>I''ve already used this CD key with another Steam account.</h1>
<hr/>
<p>A CD key can only be used with a single Steam account. If you''ve already registered this CD key with another Steam account, you''ll need to use that account to play your game. Note that you can use the same Steam account on several computers (but only one at a time).</p>
<ul>
<li> <a href="s_acct_02.php">I need help accessing the account that I registered this CD key with.</a>
<li> <a href="s_cd_06.php">I''ve tried getting help with accessing my old account, but wasn''t successful. What are my options?</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_06', 's_cd_06_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_06', 'I''ve tried all of my other options, and haven''t been able to register my CD key.', '<h1>I''ve tried all of my other options, and haven''t been able to register my CD key.</h1>
<hr/>
<p>If everything else has failed, your last option is to mail in your CD key and have us reset it. This is a slow and potentially expensive process, and we don''t recommend that you do this except as a last resort.<br/><br/>Please note that when we reset your CD key, we''ll remove it from the account that has currently registered it. In addition, please note that we are unable to reset CD keys that have been banned by VAC.<br/><br/>To have us reset your CD key, please mail us the following (by postal mail, not email):<br/>- The original printed CD key (ie, just the jewel case or cardboard sleeve with the CD key printed on it, not the whole package, and not the CD itself)<br/>- Your email address<br/>- The Steam account you want the CD key assigned to<br/><br/>Send your package to:<br/>CD key reset<br/>Valve Software<br/>PO Box 1688<br/>Bellevue WA 98009<br/>USA<br/><br/>We are unable to return anything you mail to us.</p>
<ul>
<li> <a href="s_cd_06_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_06_f', 'I''ve tried all of my other options, and haven''t been able to register my CD key.', '<h1>I''ve tried all of my other options, and haven''t been able to register my CD key.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_06_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_07', 's_cd_06', 'Tell me how to mail in my CD key.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_07', 's_cd_07_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_07', 'I''ve had this CD key for a while, but I haven''t used it with Steam before.', '<h1>I''ve had this CD key for a while, but I haven''t used it with Steam before.</h1>
<hr/>
<p>If you''re sure that you haven''t used this key in Steam before, it must be in use by someone else. This can happen if somebody else has copied your CD key, or if a virus has stolen it from your computer.<br/><br/>At this point, your only option is to mail in your CD key and have us reset it.</p>
<ul>
<li> <a href="s_cd_06.php">Tell me how to mail in my CD key.</a>
<li> <a href="s_cd_07_f.php">This didn''t resolve my problem.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_07_f', 'I''ve had this CD key for a while, but I haven''t used it with Steam before.', '<h1>I''ve had this CD key for a while, but I haven''t used it with Steam before.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_07_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_08', 's_cd_06', 'Tell me how to mail in my CD key.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_08', 's_cd_08_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_08', 'I got my CD key from a game that I bought used.', '<h1>I got my CD key from a game that I bought used.</h1>
<hr/>
<p>The person who sold you the game has probably already registered this CD key.<br/><br/>At this point, your only option is to mail in your CD key and have us reset it.</p>
<ul>
<li> <a href="s_cd_06.php">Tell me how to mail in my CD key.</a>
<li> <a href="s_cd_08_f.php">This didn''t resolve my problem.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_08_f', 'I got my CD key from a game that I bought used.', '<h1>I got my CD key from a game that I bought used.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_08_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_09', 's_cd_09_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_09', 'I got this CD key from a friend, or from the internet.', '<h1>I got this CD key from a friend, or from the internet.</h1>
<hr/>
<p>Each CD key can only be used once. You need to buy your own copy of the game.</p>
<ul>
<li> <a href="s_cd_09_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_09_f', 'I got this CD key from a friend, or from the internet.', '<h1>I got this CD key from a friend, or from the internet.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_09_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="action" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_cd_10', 's_cd_10_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_10', 'I just bought this game new, and haven''t used the CD key in Steam before.', '<h1>I just bought this game new, and haven''t used the CD key in Steam before.</h1>
<hr/>
<p>It''s possible that the CD key that came with your game was accidentally double-printed. To resolve this issue, you''ll need to contact Sierra.<br/><br/>They will require a JPG picture of the CD, the CD key, and your receipt.<br/><br/>The email address to use is <br/><a href="mailto:halflifekeys@vugames.com">halflifekeys@vugames.com</a></p>
<ul>
<li> <a href="s_cd_10_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_cd_10_f', 'I just bought this game new, and haven''t used the CD key in Steam before.', '<h1>I just bought this game new, and haven''t used the CD key in Steam before.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_10_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your CD key:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_form_01', 'Submit Support Request', '<h1>Submit Support Request</h1>
<hr/>
<p>If you''re having a problem that isn''t addressed by the troubleshooter, you can use this page to submit a support request.<br/><br/>Please note that if your issue is covered by the troubleshooter, you''ll receive faster and more accurate help by using it.<br/><br/>We''ll need some information from you in order to help you. Please give us as much specific information as you can, including the exact text of an error messages you''re encountering.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_form_01"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_02', 'I''m getting a "bad auth server" error.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_03', 'My gameplay is laggy (I have a high ping).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_04', 'I''m experiencing an in-game crash or hang.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_05', 'I''ve changed my resolution to a setting my screen can''t display, and I can''t change it back.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_06', 'The in-game voice features aren''t working very well.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_07', 'I''m having trouble with my microphone.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_08', 'The game is missing a .wad file when loading a map.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_09', 'I can''t use right-handed view models.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_10', 'I get a "client.dll mismatch" error when joining a game server.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_11', 'I''m having video problems.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_01', 's_game_12', 'I''m having a different game problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_01', 'I''m having trouble with a game.', '<h1>I''m having trouble with a game.</h1>
<hr/>
<p>What kind of trouble are you having?</p>
<ul>
<li> <a href="s_game_02.php">I''m getting a "bad auth server" error.</a>
<li> <a href="s_game_03.php">My gameplay is laggy (I have a high ping).</a>
<li> <a href="s_game_04.php">I''m experiencing an in-game crash or hang.</a>
<li> <a href="s_game_05.php">I''ve changed my resolution to a setting my screen can''t display, and I can''t change it back.</a>
<li> <a href="s_game_06.php">The in-game voice features aren''t working very well.</a>
<li> <a href="s_game_07.php">I''m having trouble with my microphone.</a>
<li> <a href="s_game_08.php">The game is missing a .wad file when loading a map.</a>
<li> <a href="s_game_09.php">I can''t use right-handed view models.</a>
<li> <a href="s_game_10.php">I get a "client.dll mismatch" error when joining a game server.</a>
<li> <a href="s_game_11.php">I''m having video problems.</a>
<li> <a href="s_game_12.php">I''m having a different game problem.</a>
</li></li></li></li></li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_02', 's_game_02_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_02', 'I''m getting a "bad auth server" error.', '<h1>I''m getting a "bad auth server" error.</h1>
<hr/>
<p>Try logging out of Steam and then logging back in again. Right click on the Steam icon in the system tray and choose the "Exit and Logout" option.<br/><br/>Note: You will be required to enter your account password when you login again.</p>
<ul>
<li> <a href="s_game_02_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_02_f', 'I''m getting a "bad auth server" error.', '<h1>I''m getting a "bad auth server" error.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_02_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_03', 's_game_03_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_03', 'My gameplay is laggy (I have a high ping).', '<h1>My gameplay is laggy (I have a high ping).</h1>
<hr/>
<p>Make sure you have the correct value selected for your "Internet connection speed". Right click on the Steam icon in the system tray, select "Settings", then click on the "Internet" tab.</p>
<ul>
<li> <a href="s_game_03_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_03_f', 'My gameplay is laggy (I have a high ping).', '<h1>My gameplay is laggy (I have a high ping).</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_03_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_04', 's_game_04_f', 'Click here to submit your problem report.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_04', 'I''m experiencing an in-game crash or hang.', '<h1>I''m experiencing an in-game crash or hang.</h1>
<hr/>
<p>Please exit and restart your game and steam.<br/><br/>If you experienced a repeated crash or hang, please send us your hardware configuration and problem description.</p>
<ul>
<li> <a href="s_game_04_f.php">Click here to submit your problem report.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_04_f', 'I''m experiencing an in-game crash or hang.', '<h1>I''m experiencing an in-game crash or hang.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_04_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_05', 's_game_05_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_05', 'I''ve changed my resolution to a setting my screen can''t display, and I can''t change it back.', '<h1>I''ve changed my resolution to a setting my screen can''t display, and I can''t change it back.</h1>
<hr/>
<p>To run your game in a different resolution, you can add "-w <width> -h <height>" to the command line used when your game starts. Right-click on the game in your "Games" list, select "Properties", and select "Launch Options" to enter command line parameters.<br/><br/>For example: -w 1024 -h 768<br/><br/>To run your game using a different video mode, you can add "-soft" to start in Software mode, "-gl" to start in OpenGL mode, or "-d3d" to start in Direct3D mode.<br/><br/>Once your game is running successfully, you can remove these settings.</height></width></p>
<ul>
<li> <a href="s_game_05_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_05_f', 'I''ve changed my resolution to a setting my screen can''t display, and I can''t change it back.', '<h1>I''ve changed my resolution to a setting my screen can''t display, and I can''t change it back.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_05_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_06', 's_game_06_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_06', 'The in-game voice features aren''t working very well.', '<h1>The in-game voice features aren''t working very well.</h1>
<hr/>
<p>Try starting the game with "+voice_dsound 0" in the command line to see if that makes a difference. Right-click on the game in your "Games" list, select "Properties", and select "Launch Options" to enter command line parameters.</p>
<ul>
<li> <a href="s_game_06_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_06_f', 'The in-game voice features aren''t working very well.', '<h1>The in-game voice features aren''t working very well.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_06_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_07', 's_game_07_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_07', 'I''m having trouble with my microphone.', '<h1>I''m having trouble with my microphone.</h1>
<hr/>
<p>You can adjust your microphone settings using the Options-&gt;Voice tab from the main menu while playing. You can test if your microphone is working in-game by typing "voice_loopback 1" in the console. You can get access to the console while playing by hitting the "~" key. You should be able to hear your own voice with voice_loopback set to 1.<br/><br/>You might also try starting the game with "+voice_dsound 0" in the command line to see if that makes a difference. Right-click on the game in your "Games" list, select "Properties", and select "Launch Options" to enter command line parameters.</p>
<ul>
<li> <a href="s_game_07_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_07_f', 'I''m having trouble with my microphone.', '<h1>I''m having trouble with my microphone.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_07_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_08', 's_game_08_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_08', 'The game is missing a .wad file when loading a map.', '<h1>The game is missing a .wad file when loading a map.</h1>
<hr/>
<p>.wad files are used to store textures for maps. If the .wad file is missing for a custom map you''ve installed, the map will fail to load. You should be able to find a place to download this file using a quick Internet search. Once you have the .wad file, place it in the game''s root folder (e.g. <steam install="">\SteamApps\<account name="">\counter-strike\cstrike).</account></steam></p>
<ul>
<li> <a href="s_game_08_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_08_f', 'The game is missing a .wad file when loading a map.', '<h1>The game is missing a .wad file when loading a map.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_08_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_09', 's_game_09_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_09', 'I can''t use right-handed view models.', '<h1>I can''t use right-handed view models.</h1>
<hr/>
<p>Make sure you''re not running the game in "Software" mode (video mode). Software mode doesn''t support the right-hand view models.</p>
<ul>
<li> <a href="s_game_09_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_09_f', 'I can''t use right-handed view models.', '<h1>I can''t use right-handed view models.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_09_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_10', 's_game_10_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_10', 'I get a "client.dll mismatch" error when joining a game server.', '<h1>I get a "client.dll mismatch" error when joining a game server.</h1>
<hr/>
<p>This error happens when the client''s version of the "client.dll" file doesn''t match the version the server is using. If you''re playing a third-party game (games listed in your "Games" list under "Third Party Games"), make sure you have the latest version of the game.</p>
<ul>
<li> <a href="s_game_10_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_10_f', 'I get a "client.dll mismatch" error when joining a game server.', '<h1>I get a "client.dll mismatch" error when joining a game server.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_10_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_game_11', 's_game_11_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_11', 'I''m having video problems.', '<h1>I''m having video problems.</h1>
<hr/>
<p>Double-check that you have the latest video drivers for your video card.</p>
<ul>
<li> <a href="s_game_11_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_11_f', 'I''m having video problems.', '<h1>I''m having video problems.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_11_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_game_12', 'I''m having a different game problem.', '<h1>I''m having a different game problem.</h1>
<hr/>
<p>Please give us some information about the problem.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_12"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_mail_01', 's_mail_02', 'I haven''t received my verification email.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_mail_01', 's_mail_03', 'I''ve received my verification email, but the verification code doesn''t work.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_mail_01', 'I''m having trouble verifying my email address.', '<h1>I''m having trouble verifying my email address.</h1>
<hr/>
<p>Steam requires that you verify that you are the owner of the email address listed on your account. When you create your account or change your email address, Steam will email you a verification code. You need to enter this code into Steam to verify your email address.</p>
<ul>
<li> <a href="s_mail_02.php">I haven''t received my verification email.</a>
<li> <a href="s_mail_03.php">I''ve received my verification email, but the verification code doesn''t work.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_mail_02', 's_mail_04', 'I''ve tried all the suggestions, but I still haven''t received my verification email.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_mail_02', 'I haven''t received my verification email.', '<h1>I haven''t received my verification email.</h1>
<hr/>
<p>Verification email should arrive within 20 minutes. If you haven''t received it yet, you can resend it using the "Verify email address..." button on the Settings dialog.<br/><br/>If you still don''t receive the validation email, try the following:<br/><br/>1. Check that your email address is spelled correctly.<br/><br/>2. It''s possible that your Spam-filtering software is blocking the email. Try looking in your junk mail folder.<br/><br/>3. It''s possible that your ISP''s junk mail filter is blocking the validation email. Try contacting your ISP for help.</p>
<ul>
<li> <a href="s_mail_04.php">I''ve tried all the suggestions, but I still haven''t received my verification email.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_mail_03', 's_mail_03_f', 'This didn''t resolve my problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_mail_03', 'My email verification code doesn''t work.', '<h1>My email verification code doesn''t work.</h1>
<hr/>
<p>The verification code that you received in email is for verifying that your email address is correct. It''s different from your Steam password and your CD key. Please be sure that you''re entering the validation code in the right location (you can get there by pressing the "Verify email address..." button in the Settings dialog.<br/><br/>Also, please check that you''re entering the exact code that you received in email. A good way to check this is to copy and paste the code from the email directly into the validation dialog, being sure not to include any extra spaces or text at the beginning or end of the code.</p>
<ul>
<li> <a href="s_mail_03_f.php">This didn''t resolve my problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_mail_03_f', 'My email verification code doesn''t work.', '<h1>My email verification code doesn''t work.</h1>
<hr/>
<p>If you need further help with this issue, please fill out and submit this form. Please note that while our support staff can answer questions and help with special situations, they can''t change our policies.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_03_f"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_mail_04', 'I still haven''t received my verification email.', '<h1>I still haven''t received my verification email.</h1>
<hr/>
<p>Please give us some more information, and we''ll investigate the problem.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_04"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Is there anything else we should know?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_cd_01', 'I''m having trouble registering a CD key.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_acct_01', 'I''m having trouble with my Steam account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_bill_01', 'I''m having trouble with a credit card purchase.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_vac_01', 'I''m having trouble with VAC ("You have been banned for past cheating violations.")');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_mail_01', 'I''m having trouble verifying my email address.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_game_01', 'I''m having trouble with a game.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_main', 's_form_01', 'I''m having a different problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_main', 'Steam Troubleshooter', '<h1>Steam Troubleshooter</h1>
<hr/>
<p>What area are you having trouble with?</p>
<ul>
<li> <a href="s_cd_01.php">I''m having trouble registering a CD key.</a>
<li> <a href="s_acct_01.php">I''m having trouble with my Steam account.</a>
<li> <a href="s_bill_01.php">I''m having trouble with a credit card purchase.</a>
<li> <a href="s_vac_01.php">I''m having trouble with VAC ("You have been banned for past cheating violations.")</a>
<li> <a href="s_mail_01.php">I''m having trouble verifying my email address.</a>
<li> <a href="s_game_01.php">I''m having trouble with a game.</a>
<li> <a href="s_form_01.php">I''m having a different problem.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('en', 's_vac_01', 's_vac_02', 'I want to report a possible VAC problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_vac_01', 'I''m having trouble with VAC.', '<h1>I''m having trouble with VAC.</h1>
<hr/>
<p>Valve''s Anti-Cheat system (VAC) is automatically detects programs and other methods used to cheat in Valve''s games. If your account has been banned for past cheating violations, VAC has detected that someone using your account used an illegal cheat while connecting to a secure (VAC-enabled) server.<br/><br/>If VAC has determined that your account was used to cheat, you will be banned for one year from playing Valve''s games on VAC-enabled game servers. However, you will still be able to play on game servers that are not VAC-enabled.<br/><br/>Under no circumstances will we unban an account that was detected cheating. Even if someone else was using your account when the cheating took place, you are responsible for ensuring that your account is used in accordance with Valve''s anti-cheating policies.<br/><br/>In the extremely unlikely event of VAC erroneously banning innocent players, we will automatically unban all affected accounts.</p>
<ul>
<li> <a href="s_vac_02.php">I want to report a possible VAC problem.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('en', 's_vac_02', 'I want to report a possible VAC bug.', '<h1>I want to report a possible VAC bug.</h1>
<hr/>
<p>You can use this form to report a possible bug in VAC. We use these reports to watch for trends that might indicate a bug in VAC. Please note, however, that in most cases we don''t respond to individual reports.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_vac_02"/>
<input name="f_language" type="hidden" value="English"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Your email address:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Steam account name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Your Operating System:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_10" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Please tell us about the problem you''re experiencing:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_01', 's_acct_02', 'Je n''arrive pas à me connecter à mon compte Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_01', 's_acct_03', 'J''ai un problème au niveau de l''adresse e-mail de mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_01', 's_acct_04', 'Je souhaite supprimer mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_01', 's_acct_05', 'Je souhaite renommer mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_01', 's_acct_06', 'Quelqu''un s''est approprié mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_01', 's_acct_07', 'Autre problème lié au compte.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_01', 'J''ai des problèmes au niveau de mon compte Steam.', '<h1>J''ai des problèmes au niveau de mon compte Steam.</h1>
<hr/>
<p>Quel type de problème rencontrez-vous ?</p>
<ul>
<li> <a href="s_acct_02.php">Je n''arrive pas à me connecter à mon compte Steam.</a>
<li> <a href="s_acct_03.php">J''ai un problème au niveau de l''adresse e-mail de mon compte.</a>
<li> <a href="s_acct_04.php">Je souhaite supprimer mon compte.</a>
<li> <a href="s_acct_05.php">Je souhaite renommer mon compte.</a>
<li> <a href="s_acct_06.php">Quelqu''un s''est approprié mon compte.</a>
<li> <a href="s_acct_07.php">Autre problème lié au compte.</a>
</li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_02', 's_acct_10', 'J''ai oublié mon nom de compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_02', 's_acct_11', 'Je connais mon nom de compte, mais j''ai oublié mon mot de passe.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_02', 's_acct_06', 'Quelqu''un s''est approprié mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_02', 's_acct_12', 'Après avoir utilisé les outils de récupération de compte, je n''arrive toujours pas à me connecter.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_02', 'Je n''arrive pas à me connecter à mon compte Steam.', '<h1>Je n''arrive pas à me connecter à mon compte Steam.</h1>
<hr/>
<p>Pour vous connecter à votre compte Steam, vous devez disposer de votre nom de compte et de votre mot de passe. Si vous avez oublié ces informations, Steam peut vous aider à récupérer votre compte.</p>
<ul>
<li> <a href="s_acct_10.php">J''ai oublié mon nom de compte.</a>
<li> <a href="s_acct_11.php">Je connais mon nom de compte, mais j''ai oublié mon mot de passe.</a>
<li> <a href="s_acct_06.php">Quelqu''un s''est approprié mon compte.</a>
<li> <a href="s_acct_12.php">Après avoir utilisé les outils de récupération de compte, je n''arrive toujours pas à me connecter.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_03', 's_mail_01', 'J''ai des problèmes lors de la vérification de mon adresse e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_03', 's_acct_08', 'Je dois changer d''adresse e-mail.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_03', 'J''ai un problème au niveau de l''adresse e-mail de mon compte.', '<h1>J''ai un problème au niveau de l''adresse e-mail de mon compte.</h1>
<hr/>
<p>Qu''est-ce qui vous pose problème ?</p>
<ul>
<li> <a href="s_mail_01.php">J''ai des problèmes lors de la vérification de mon adresse e-mail.</a>
<li> <a href="s_acct_08.php">Je dois changer d''adresse e-mail.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_04', 's_acct_09', 'Je souhaite quand même supprimer mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_04', 's_acct_02', 'J''ai besoin d''aide pour me connecter à mon compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_04', 's_cd_06', 'Je n''arrive pas à accéder à ce compte, mais ma clé CD est enregistré pour ce dernier. Que puis-je faire ?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_04', 'Je souhaite supprimer mon compte Steam.', '<h1>Je souhaite supprimer mon compte Steam.</h1>
<hr/>
<p>En général, il n''est pas nécessaire de supprimer son compte Steam. Si vous ne souhaitez plus l''utiliser, désinstallez-le.<br/><br/>La suppression d''un compte n''entraîne pas la libération des clés CD correspondant à ce compte.</p>
<ul>
<li> <a href="s_acct_09.php">Je souhaite quand même supprimer mon compte.</a>
<li> <a href="s_acct_02.php">J''ai besoin d''aide pour me connecter à mon compte.</a>
<li> <a href="s_cd_06.php">Je n''arrive pas à accéder à ce compte, mais ma clé CD est enregistré pour ce dernier. Que puis-je faire ?</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_05', 's_acct_08', 'Je souhaite changer d''adresse e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_05', 's_acct_05_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_05', 'Je souhaite renommer mon compte.', '<h1>Je souhaite renommer mon compte.</h1>
<hr/>
<p>Nous ne sommes actuellement pas en mesure de renommer les comptes, mais cette fonctionnalité sera ajoutée à l''avenir. Vous pouvez, cependant, changer d''adresse e-mail.</p>
<ul>
<li> <a href="s_acct_08.php">Je souhaite changer d''adresse e-mail.</a>
<li> <a href="s_acct_05_f.php">Le problème n''a pas été résolu.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_05_f', 'Je souhaite renommer mon compte.', '<h1>Je souhaite renommer mon compte.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_05_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_06', 's_acct_11', 'Comment puis-je réinitialiser mon mot de passe ?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_06', 's_cd_06', 'Je veux vous faire parvenir ma clé CD pour la réinitialiser.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_06', 's_acct_06_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_06', 'Quelqu''un s''est approprié mon compte Steam.', '<h1>Quelqu''un s''est approprié mon compte Steam.</h1>
<hr/>
<p>Si quelqu''un s''est approprié votre compte Steam, essayez d''en réinitialiser le mot de passe. Nous ne pouvons pas intervenir, car nous ne sommes pas en mesure de déterminer avec certitude qui est le propriétaire légal.<br/><br/>Si votre clé CD est associée à ce compte, faites-la nous parvenir pour réinitialisation.</p>
<ul>
<li> <a href="s_acct_11.php">Comment puis-je réinitialiser mon mot de passe ?</a>
<li> <a href="s_cd_06.php">Je veux vous faire parvenir ma clé CD pour la réinitialiser.</a>
<li> <a href="s_acct_06_f.php">Le problème n''a pas été résolu.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_06_f', 'Quelqu''un s''est approprié mon compte Steam.', '<h1>Quelqu''un s''est approprié mon compte Steam.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_06_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_07', 'J''ai un problème lié au compte qui n''a pas été résolu par le module de dépannage.', '<h1>J''ai un problème lié au compte qui n''a pas été résolu par le module de dépannage.</h1>
<hr/>
<p>Donnez-nous plus de détails sur ce problème.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_07"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_08', 's_acct_08_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_08', 'Je souhaite changer d''adresse e-mail.', '<h1>Je souhaite changer d''adresse e-mail.</h1>
<hr/>
<p>Pour changer d''adresse e-mail dans Steam :<br/><br/>1. Ouvrez la boîte de dialogue "Paramètres". Pour ce faire, cliquez avec le bouton droit de la souris sur l''icône Steam dans la barre des tâches et choisissez "Paramètres" ou sélectionnez "Paramètres" à la page de démarrage de Steam.<br/>2. Choisissez "Modifier l''adresse e-mail de contact...".</p>
<ul>
<li> <a href="s_acct_08_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_08_f', 'Je souhaite changer d''adresse e-mail.', '<h1>Je souhaite changer d''adresse e-mail.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_08_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_09', 'Je souhaite vraiment supprimer mon compte.', '<h1>Je souhaite vraiment supprimer mon compte.</h1>
<hr/>
<p>Nous avons besoin d''un certain nombre d''informations pour traiter votre requête.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_09"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre mot de passe Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_9" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Souhaitez-vous nous communiquer d''autres informations ?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_10', 's_acct_10_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_10', 'J''ai oublié mon nom de compte', '<h1>J''ai oublié mon nom de compte</h1>
<hr/>
<p>Dans la plupart des cas, le nom de compte Steam correspond à votre adresse e-mail. Essayez non seulement votre adresse e-mail actuelle, mais aussi les anciennes adresses que vous avez utilisées lors de la création du compte.<br/><br/>Si vous ne parvenez toujours pas à retrouver votre nom de compte, Steam peut vous aider. Si vous vous souvenez de l''adresse e-mail utilisée lors de la création du compte ou d''une clé CD associée au compte, Steam peut vous faire parvenir le nom de compte :<br/><br/>1. A l''écran de connexion, sélectionnez "Récupérer un compte perdu..."<br/><br/>2. Sélectionnez "Je ne connais pas le nom de mon compte" et appuyez sur "Suivant"<br/><br/>3. Sélectionnez l''option voulue à l''écran suivant et appuyez sur "Suivant"<br/><br/>4. Tapez les informations nécessaires (votre adresse e-mail ou votre clé CD), puis appuyez sur "Suivant"<br/><br/>Steam vous enverra alors votre nom de compte par e-mail sous 20 minutes.<br/><br/>Si vous avez oublié l''adresse e-mail de création ou la clé CD associée au compte, nous ne sommes pas en mesure de restaurer ce dernier.</p>
<ul>
<li> <a href="s_acct_10_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_10_f', 'J''ai oublié mon nom de compte', '<h1>J''ai oublié mon nom de compte</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_10_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_11', 's_cd_06', 'Je n''arrive pas à déverrouiller mon compte, mais ma clé CD est associée à ce dernier. Comment puis-je la récupérer ?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_11', 's_acct_11_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_11', 'Je connais mon nom de compte, mais j''ai oublié mon mot de passe.', '<h1>Je connais mon nom de compte, mais j''ai oublié mon mot de passe.</h1>
<hr/>
<p>Si vous avez perdu votre mot de passe, Steam peut vous aider à le retrouver.<br/><br/>1. A l''écran de connexion, sélectionnez "Récupérer un compte perdu...".<br/><br/>2. Sélectionnez "Je connais le nom de mon compte" et appuyez sur "Suivant".<br/><br/>3. Tapez votre nom de compte et appuyez sur "Suivant"<br/><br/>4. Vous recevrez sous 20 minutes un message contenant un code de vérification et la question secrète sélectionnée lors de la création du compte.<br/><br/>5. Tapez le code vérification et REPONDEZ à la question secrète.<br/><br/>Si vous ignorez la réponse à cette question ou si vous n''avez plus accès à l''adresse e-mail associée au compte, nous ne pouvons pas déverrouiller votre compte.</p>
<ul>
<li> <a href="s_cd_06.php">Je n''arrive pas à déverrouiller mon compte, mais ma clé CD est associée à ce dernier. Comment puis-je la récupérer ?</a>
<li> <a href="s_acct_11_f.php">Le problème n''a pas été résolu.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_11_f', 'Je connais mon nom de compte, mais j''ai oublié mon mot de passe.', '<h1>Je connais mon nom de compte, mais j''ai oublié mon mot de passe.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_11_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_12', 's_acct_10', 'Je veux essayer de récupérer mon nom de compte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_12', 's_acct_11', 'Je veux essayer de récupérer mon mot de passe.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_12', 's_cd_06', 'Je n''arrive pas à déverrouiller mon compte, mais ma clé CD est associée à ce dernier. Comment puis-je la récupérer ?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_acct_12', 's_acct_12_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_12', 'J''ai tout essayé, mais je ne parviens toujours pas à me connecter à mon compte.', '<h1>J''ai tout essayé, mais je ne parviens toujours pas à me connecter à mon compte.</h1>
<hr/>
<p>Si vous ne parvenez toujours pas à vous connecter à votre compte après avoir tenté de récupérer votre nom de compte et votre mot de passe, nous ne sommes pas en mesure de récupérer votre compte.</p>
<ul>
<li> <a href="s_acct_10.php">Je veux essayer de récupérer mon nom de compte.</a>
<li> <a href="s_acct_11.php">Je veux essayer de récupérer mon mot de passe.</a>
<li> <a href="s_cd_06.php">Je n''arrive pas à déverrouiller mon compte, mais ma clé CD est associée à ce dernier. Comment puis-je la récupérer ?</a>
<li> <a href="s_acct_12_f.php">Le problème n''a pas été résolu.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_acct_12_f', 'J''ai tout essayé, mais je ne parviens toujours pas à me connecter à mon compte.', '<h1>J''ai tout essayé, mais je ne parviens toujours pas à me connecter à mon compte.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_12_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_bill_02', 'Je voudrais poser une question générale sur l''utilisation des cartes de crédit dans Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_bill_03', 'Puis-je me faire rembourser un jeu acheté avec Steam ?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_bill_04', 'Mon achat a été refusé, mais mon relevé bancaire indique que ma carte de crédit a été débitée.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_bill_05', 'Mes informations de facturation comportent des caractères non-anglais.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_bill_06', 'Après avoir acheté un jeu, j''ai pu jouer pendant quelques instants, mais maintenant Steam me demande d''acheter le jeu de nouveau.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_mail_01', 'Steam ne me permet pas d''acheter un jeu parce que mon adresse e-mail n''a pas été confirmée.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_01', 's_bill_07', 'J''ai un autre problème de type carte de crédit.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_01', 'J''ai des problèmes au niveau d''un achat avec ma carte de crédit.', '<h1>J''ai des problèmes au niveau d''un achat avec ma carte de crédit.</h1>
<hr/>
<p>Quel type de problème rencontrez-vous ?</p>
<ul>
<li> <a href="s_bill_02.php">Je voudrais poser une question générale sur l''utilisation des cartes de crédit dans Steam.</a>
<li> <a href="s_bill_03.php">Puis-je me faire rembourser un jeu acheté avec Steam ?</a>
<li> <a href="s_bill_04.php">Mon achat a été refusé, mais mon relevé bancaire indique que ma carte de crédit a été débitée.</a>
<li> <a href="s_bill_05.php">Mes informations de facturation comportent des caractères non-anglais.</a>
<li> <a href="s_bill_06.php">Après avoir acheté un jeu, j''ai pu jouer pendant quelques instants, mais maintenant Steam me demande d''acheter le jeu de nouveau.</a>
<li> <a href="s_mail_01.php">Steam ne me permet pas d''acheter un jeu parce que mon adresse e-mail n''a pas été confirmée.</a>
<li> <a href="s_bill_07.php">J''ai un autre problème de type carte de crédit.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_02', 's_bill_02_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_02', 'Informations générales sur les achats par carte de crédit auprès de Steam', '<h1>Informations générales sur les achats par carte de crédit auprès de Steam</h1>
<hr/>
<p><b>Est-ce que la saisie d''informations sur la carte de crédit est sécurisée dans Steam ?</b> Oui, toutes les informations de facturation sont codées pour la transmission et le stockage. Votre code de sécurité (CVV2) est conservé jusqu''à ce que la carte soit débitée, puis est supprimé.<br/><br/><b>Vais-je recevoir un exemplaire physique du jeu commandé par l''intermédiaire de Steam ?</b> Si vous avez commandé un jeu par l''intermédiaire de Steam, vous ne recevrez pas de CD ni de clé CD, car vous n''en aurez pas besoin ! Les jeux achetés sont disponibles en permanence par l''intermédiaire de votre compte Steam. Steam les installe et les met à jour automatiquement, quel que soit l''ordinateur sur lequel vous exécutez votre compte Steam. Attention, vous ne pouvez vous connecter à votre compte et jouer qu''à partir d''un seul ordinateur à la fois.<br/><br/><b>Puis-je utiliser une carte American Express (ou tout autre type de carte de crédit) pour acheter un jeu par l''intermédiaire de Steam ?</b> Non, Steam accepte uniquement les cartes Visa et MasterCard.</p>
<ul>
<li> <a href="s_bill_02_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_02_f', 'Informations générales sur les achats par carte de crédit auprès de Steam', '<h1>Informations générales sur les achats par carte de crédit auprès de Steam</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_02_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_03', 's_bill_03_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_03', 'Puis-je me faire rembourser un jeu acheté avec Steam ?', '<h1>Puis-je me faire rembourser un jeu acheté avec Steam ?</h1>
<hr/>
<p>Nous ne remboursons pas les achats effectués en ligne.</p>
<ul>
<li> <a href="s_bill_03_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_03_f', 'Puis-je me faire rembourser un jeu acheté avec Steam ?', '<h1>Puis-je me faire rembourser un jeu acheté avec Steam ?</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_03_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_04', 's_bill_04_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_04', 'Steam a refusé mon achat par carte de crédit, mais mon relevé bancaire indique que la carte a été débitée.', '<h1>Steam a refusé mon achat par carte de crédit, mais mon relevé bancaire indique que la carte a été débitée.</h1>
<hr/>
<p>Certains fournisseurs de cartes de crédit affichent une transaction temporaire même si la tentative d''achat a été refusée. Cette transaction temporaire n''entraîne PAS de débit de fonds et disparaît au bout de quelques jours. Nous ne prélevons aucun paiement pour tout achat refusé.</p>
<ul>
<li> <a href="s_bill_04_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_04_f', 'Steam a refusé mon achat par carte de crédit, mais mon relevé bancaire indique que la carte a été débitée.', '<h1>Steam a refusé mon achat par carte de crédit, mais mon relevé bancaire indique que la carte a été débitée.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_04_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_05', 's_bill_05_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_05', 'Mes informations de facturation comportent des caractères non-anglais.', '<h1>Mes informations de facturation comportent des caractères non-anglais.</h1>
<hr/>
<p>Utilisez l''équivalent anglais le plus proche.</p>
<ul>
<li> <a href="s_bill_05_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_05_f', 'Mes informations de facturation comportent des caractères non-anglais.', '<h1>Mes informations de facturation comportent des caractères non-anglais.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_05_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_bill_06', 's_bill_06_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_06', 'Après avoir acheté un jeu, j''ai pu jouer pendant quelques instants, mais maintenant Steam me demande d''acheter le jeu de nouveau.', '<h1>Après avoir acheté un jeu, j''ai pu jouer pendant quelques instants, mais maintenant Steam me demande d''acheter le jeu de nouveau.</h1>
<hr/>
<p>Vous pouvez jouer pendant la procédure d''autorisation de la carte de crédit par Steam. Si votre achat est refusé, Steam supprime le jeu de la liste "Mes jeux". Si vous souhaitez jouer de nouveau, une demande d''achat s''affiche.</p>
<ul>
<li> <a href="s_bill_06_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_06_f', 'Après avoir acheté un jeu, j''ai pu jouer pendant quelques instants, mais maintenant Steam me demande d''acheter le jeu de nouveau.', '<h1>Après avoir acheté un jeu, j''ai pu jouer pendant quelques instants, mais maintenant Steam me demande d''acheter le jeu de nouveau.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_06_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_bill_07', 'J''ai un problème de facturation qui n''est pas couvert par le module de dépannage.', '<h1>J''ai un problème de facturation qui n''est pas couvert par le module de dépannage.</h1>
<hr/>
<p>Décrivez le problème rencontré :</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_07"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_01', 's_cd_02', 'J''ai une clé CD valide, mais lorsque j''essaye de l''enregistrer, Steam indique qu''elle est déjà en cours d''utilisation.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_01', 's_cd_03', 'J''ai un exemplaire du jeu, mais je ne trouve pas ma clé CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_01', 's_cd_04', 'Je ne sais pas ce qu''est une clé CD ou je n''en ai pas.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_01', 'J''ai des problèmes lors de l''enregistrement de la clé CD.', '<h1>J''ai des problèmes lors de l''enregistrement de la clé CD.</h1>
<hr/>
<p>Quel type de problème rencontrez-vous ?</p>
<ul>
<li> <a href="s_cd_02.php">J''ai une clé CD valide, mais lorsque j''essaye de l''enregistrer, Steam indique qu''elle est déjà en cours d''utilisation.</a>
<li> <a href="s_cd_03.php">J''ai un exemplaire du jeu, mais je ne trouve pas ma clé CD.</a>
<li> <a href="s_cd_04.php">Je ne sais pas ce qu''est une clé CD ou je n''en ai pas.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_02', 's_cd_05', 'J''ai utilisé cette clé CD dans Steam auparavant.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_02', 's_cd_07', 'Je possède cette clé CD depuis quelques temps, mais je ne l''ai pas utilisée dans Steam auparavant.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_02', 's_cd_08', 'J''ai obtenu cette clé CD à partir d''un jeu que j''ai acheté d''occasion.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_02', 's_cd_09', 'J''ai obtenu cette clé CD auprès d''un ami ou à partir d''un site Web.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_02', 's_cd_10', 'J''ai obtenu cette clé CD à partir d''un jeu que j''ai acheté neuf.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_02', 'Lorsque je tente d''enregistrer ma clé CD, Steam indique qu''elle est déjà utilisée.', '<h1>Lorsque je tente d''enregistrer ma clé CD, Steam indique qu''elle est déjà utilisée.</h1>
<hr/>
<p>Ce message d''erreur indique que quelqu''un a déjà enregistré cette clé CD pour un autre compte Steam.</p>
<ul>
<li> <a href="s_cd_05.php">J''ai utilisé cette clé CD dans Steam auparavant.</a>
<li> <a href="s_cd_07.php">Je possède cette clé CD depuis quelques temps, mais je ne l''ai pas utilisée dans Steam auparavant.</a>
<li> <a href="s_cd_08.php">J''ai obtenu cette clé CD à partir d''un jeu que j''ai acheté d''occasion.</a>
<li> <a href="s_cd_09.php">J''ai obtenu cette clé CD auprès d''un ami ou à partir d''un site Web.</a>
<li> <a href="s_cd_10.php">J''ai obtenu cette clé CD à partir d''un jeu que j''ai acheté neuf.</a>
</li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_03', 's_cd_03_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_03', 'J''ai un exemplaire du jeu, mais je ne trouve pas ma clé CD.', '<h1>J''ai un exemplaire du jeu, mais je ne trouve pas ma clé CD.</h1>
<hr/>
<p>La clé CD est un numéro de série qui identifie votre exemplaire du jeu de façon unique. Elle est généralement imprimée sur la boîte du CD ou sur la couverture du manuel de jeu.<br/><br/>Si vous ne disposez plus de votre clé CD, vous devez acheter un nouvel exemplaire pour pouvoir jouer.</p>
<ul>
<li> <a href="s_cd_03_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_03_f', 'J''ai un exemplaire du jeu, mais je ne trouve pas ma clé CD.', '<h1>J''ai un exemplaire du jeu, mais je ne trouve pas ma clé CD.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_03_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_04', 's_cd_04_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_04', 'Je ne sais pas ce qu''est une clé CD ou je n''en ai pas.', '<h1>Je ne sais pas ce qu''est une clé CD ou je n''en ai pas.</h1>
<hr/>
<p>Bien que l''accès à Steam soit gratuit, vous devez acheter les jeux que vous utilisez sur le site Steam. Vous pouvez les acheter auprès de votre revendeur local. Ces jeux sont accompagnés d''une clé CD qui permet de jouer sur le site Steam. La clé CD est un numéro à 13, 20 ou 25 chiffres imprimé sur la boîte du CD ou le manuel.</p>
<ul>
<li> <a href="s_cd_04_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_04_f', 'Je ne sais pas ce qu''est une clé CD ou je n''en ai pas.', '<h1>Je ne sais pas ce qu''est une clé CD ou je n''en ai pas.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_04_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_05', 's_acct_02', 'J''ai besoin d''aide pour accéder au compte associé à cette clé CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_05', 's_cd_06', 'J''ai essayé d''obtenir de l''aide pour accéder à mon ancien compte, mais sans succès. Quelles sont les possibilités restantes ?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_05', 'J''ai déjà utilisé cette clé CD avec un autre compte Steam.', '<h1>J''ai déjà utilisé cette clé CD avec un autre compte Steam.</h1>
<hr/>
<p>Une clé CD n''est valide que pour un seul compte Steam. Si vous avez déjà enregistré cette clé pour un autre compte Steam, vous devez utiliser ce compte pour jouer. Vous pouvez utiliser le même compte Steam sur plusieurs ordinateurs (un seul à la fois).</p>
<ul>
<li> <a href="s_acct_02.php">J''ai besoin d''aide pour accéder au compte associé à cette clé CD.</a>
<li> <a href="s_cd_06.php">J''ai essayé d''obtenir de l''aide pour accéder à mon ancien compte, mais sans succès. Quelles sont les possibilités restantes ?</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_06', 's_cd_06_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_06', 'J''ai essayé toutes les autres options et n''ai pas réussi à enregistrer ma clé CD.', '<h1>J''ai essayé toutes les autres options et n''ai pas réussi à enregistrer ma clé CD.</h1>
<hr/>
<p>Si toutes les options proposées ont échoué, renvoyez-nous votre clé CD par courrier pour que nous la réinitialisions. Cette procédure est lente et potentiellement onéreuse. Utilisez-la uniquement en dernier recours.<br/><br/>Lorsque nous réinitialisons la clé CD, nous la supprimons du compte auquel elle est associée. Nous ne sommes pas en mesure de réinitialiser les clés interdites par le VAC.<br/><br/>Pour réinitialiser votre clé CD, envoyez-nous les informations suivantes par courrier (pas par e-mail) :<br/>- La clé CD imprimée d''origine (c''est-à-dire le boîtier ou la jaquette du CD, et non pas l''ensemble du boîtier ou le CD)<br/>- Votre adresse e-mail<br/>- Le compte Steam auquel vous souhaitez associer la clé CD<br/><br/>Utilisez l''adresse suivante :<br/>CD key reset<br/>Valve Software<br/>PO Box 1688<br/>Bellevue WA 98009<br/>Etats-Unis<br/><br/>Nous ne sommes pas en mesure de renvoyer ce qui nous est envoyé par courrier.</p>
<ul>
<li> <a href="s_cd_06_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_06_f', 'J''ai essayé toutes les autres options et n''ai pas réussi à enregistrer ma clé CD.', '<h1>J''ai essayé toutes les autres options et n''ai pas réussi à enregistrer ma clé CD.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_06_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_07', 's_cd_06', 'Procédure d''envoi de la clé CD par courrier.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_07', 's_cd_07_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_07', 'Je possède cette clé CD depuis quelques temps, mais je ne l''ai jamais utilisée dans Steam.', '<h1>Je possède cette clé CD depuis quelques temps, mais je ne l''ai jamais utilisée dans Steam.</h1>
<hr/>
<p>Si vous êtes sûr de ne jamais avoir utilisé cette clé dans Steam, elle appartient probablement à quelqu''un d''autre. Cette situation peut se produire lorsque quelqu''un a copié votre clé CD ou si un virus l''a volée.<br/><br/>A ce stade, votre seule option consiste à nous envoyer votre clé CD par courrier pour que nous la réinitialisions.</p>
<ul>
<li> <a href="s_cd_06.php">Procédure d''envoi de la clé CD par courrier.</a>
<li> <a href="s_cd_07_f.php">Le problème n''a pas été résolu.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_07_f', 'Je possède cette clé CD depuis quelques temps, mais je ne l''ai jamais utilisée dans Steam.', '<h1>Je possède cette clé CD depuis quelques temps, mais je ne l''ai jamais utilisée dans Steam.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_07_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_08', 's_cd_06', 'Procédure d''envoi de la clé CD par courrier.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_08', 's_cd_08_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_08', 'J''ai obtenu ma clé CD à partir d''un jeu que j''ai acheté d''occasion.', '<h1>J''ai obtenu ma clé CD à partir d''un jeu que j''ai acheté d''occasion.</h1>
<hr/>
<p>La personne qui vous a vendu le jeu a probablement déjà enregistré cette clé CD.<br/><br/>A ce stade, votre seule option consiste à nous envoyer votre clé CD par courrier pour que nous la réinitialisions.</p>
<ul>
<li> <a href="s_cd_06.php">Procédure d''envoi de la clé CD par courrier.</a>
<li> <a href="s_cd_08_f.php">Le problème n''a pas été résolu.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_08_f', 'J''ai obtenu ma clé CD à partir d''un jeu que j''ai acheté d''occasion.', '<h1>J''ai obtenu ma clé CD à partir d''un jeu que j''ai acheté d''occasion.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_08_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_09', 's_cd_09_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_09', 'J''ai obtenu cette clé CD auprès d''un ami ou sur Internet.', '<h1>J''ai obtenu cette clé CD auprès d''un ami ou sur Internet.</h1>
<hr/>
<p>Toute clé CD ne peut être utilisée qu''une seule fois. Vous devez acheter votre propre exemplaire du jeu.</p>
<ul>
<li> <a href="s_cd_09_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_09_f', 'J''ai obtenu cette clé CD auprès d''un ami ou sur Internet.', '<h1>J''ai obtenu cette clé CD auprès d''un ami ou sur Internet.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_09_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_cd_10', 's_cd_10_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_10', 'Je viens d''acheter un jeu neuf et n''ai pas encore utilisé la clé CD dans Steam.', '<h1>Je viens d''acheter un jeu neuf et n''ai pas encore utilisé la clé CD dans Steam.</h1>
<hr/>
<p>Il est possible que la clé CD figurant sur votre jeu ait accidentellement été imprimée en double. Pour résoudre ce problème, vous devez contacter Sierra.<br/><br/>Sierra vous demandera une image du CD au format JPG, la clé CD et votre reçu.<br/><br/><a href="mailto:halflifekeys@vugames.com">halflifekeys@vugames.com</a></p>
<ul>
<li> <a href="s_cd_10_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_cd_10_f', 'Je viens d''acheter un jeu neuf et n''ai pas encore utilisé la clé CD dans Steam.', '<h1>Je viens d''acheter un jeu neuf et n''ai pas encore utilisé la clé CD dans Steam.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_10_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre clé CD :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_form_01', 'Envoi d''une demande d''assistance', '<h1>Envoi d''une demande d''assistance</h1>
<hr/>
<p>Si vous rencontrez un problème qui n''est pas résolu par le module de dépannage, utilisez cette page pour envoyer une demande d''assistance.<br/><br/>N''oubliez pas que si le problème est traité par le module de dépannage, vous bénéficiez d''une aide plus précise et rapide dans ce dernier.<br/><br/>Vous devrez fournir un certain nombre d''informations. Soyez aussi spécifique que possible et incluez le texte exact des messages d''erreur que vous recevez.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_form_01"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_02', 'Je reçois une erreur du type "bad auth server" (Serveur d''authentification incorrect).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_03', 'Le jeu est lent (j''ai un ping élevé).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_04', 'Le jeu se bloque ou plante.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_05', 'Mon écran ne parvient pas à afficher la nouvelle résolution et je n''arrive pas à rétablir la résolution d''origine.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_06', 'La partie audio du jeu ne fonctionne pas très bien.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_07', 'J''ai des problèmes avec mon micro.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_08', 'Le jeu indique qu''un fichier .wad est manquant lorsque je charge une carte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_09', 'Je n''arrive pas à utiliser les modèles avec vue pour droitiers.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_10', 'Je reçois une erreur du type "client.dll mismatch" (Non concordance de client.dll) lorsque je me connecte à un serveur de jeux.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_11', 'Je rencontre des problèmes avec la vidéo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_01', 's_game_12', 'Je rencontre un autre type de problème de jeu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_01', 'J''ai des problèmes avec un jeu.', '<h1>J''ai des problèmes avec un jeu.</h1>
<hr/>
<p>Quel type de problème rencontrez-vous ?</p>
<ul>
<li> <a href="s_game_02.php">Je reçois une erreur du type "bad auth server" (Serveur d''authentification incorrect).</a>
<li> <a href="s_game_03.php">Le jeu est lent (j''ai un ping élevé).</a>
<li> <a href="s_game_04.php">Le jeu se bloque ou plante.</a>
<li> <a href="s_game_05.php">Mon écran ne parvient pas à afficher la nouvelle résolution et je n''arrive pas à rétablir la résolution d''origine.</a>
<li> <a href="s_game_06.php">La partie audio du jeu ne fonctionne pas très bien.</a>
<li> <a href="s_game_07.php">J''ai des problèmes avec mon micro.</a>
<li> <a href="s_game_08.php">Le jeu indique qu''un fichier .wad est manquant lorsque je charge une carte.</a>
<li> <a href="s_game_09.php">Je n''arrive pas à utiliser les modèles avec vue pour droitiers.</a>
<li> <a href="s_game_10.php">Je reçois une erreur du type "client.dll mismatch" (Non concordance de client.dll) lorsque je me connecte à un serveur de jeux.</a>
<li> <a href="s_game_11.php">Je rencontre des problèmes avec la vidéo.</a>
<li> <a href="s_game_12.php">Je rencontre un autre type de problème de jeu.</a>
</li></li></li></li></li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_02', 's_game_02_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_02', 'Je reçois une erreur du type "bad auth server" (Serveur d''authentification incorrect).', '<h1>Je reçois une erreur du type "bad auth server" (Serveur d''authentification incorrect).</h1>
<hr/>
<p>Essayez de vous déconnecter de Steam, puis de vous connecter de nouveau. Cliquez avec le bouton droit de la souris sur l''icône Steam dans la barre d''état système, puis choisissez l''option "Quitter et se déconnecter".<br/><br/>Remarque : vous devez entrer de nouveau votre mot de passe lorsque vous vous connectez.</p>
<ul>
<li> <a href="s_game_02_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_02_f', 'Je reçois une erreur du type "bad auth server" (Serveur d''authentification incorrect).', '<h1>Je reçois une erreur du type "bad auth server" (Serveur d''authentification incorrect).</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_02_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_03', 's_game_03_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_03', 'Le jeu est lent (j''ai un ping élevé).', '<h1>Le jeu est lent (j''ai un ping élevé).</h1>
<hr/>
<p>Assurez-vous que vous utilisez une valeur appropriée pour la "vitesse de connexion Internet". Cliquez avec le bouton droit de la souris sur l''icône Steam dans la barre d''état système, sélectionnez "Paramètres", puis cliquez sur l''onglet "Internet".</p>
<ul>
<li> <a href="s_game_03_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_03_f', 'Le jeu est lent (j''ai un ping élevé).', '<h1>Le jeu est lent (j''ai un ping élevé).</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_03_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_04', 's_game_04_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_04', 'Le jeu se bloque ou plante.', '<h1>Le jeu se bloque ou plante.</h1>
<hr/>
<p>Faites-nous parvenir une liste des composants matériels de votre système, le fichier "steam.log" situé dans le répertoire où vous avez installé Steam et tous les fichiers contenus dans le répertoire "errorlogs".<br/><br/>Envoyez ces fichiers par e-mail à bugreport@steampowered.com.</p>
<ul>
<li> <a href="s_game_04_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_04_f', 'Le jeu se bloque ou plante.', '<h1>Le jeu se bloque ou plante.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_04_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_05', 's_game_05_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_05', 'Mon écran ne parvient pas à afficher la nouvelle résolution et je n''arrive pas à rétablir la résolution d''origine.', '<h1>Mon écran ne parvient pas à afficher la nouvelle résolution et je n''arrive pas à rétablir la résolution d''origine.</h1>
<hr/>
<p>Pour modifier la résolution de jeu, vous pouvez ajouter l''option "-w <largeur> -h <hauteur>" à la ligne de commandes lorsque vous démarrez le jeu. Cliquez avec le bouton droit sur le jeu dans votre liste "Jeux", sélectionnez "Propriétés" et "Options de lancement" pour activer les paramètres de la ligne de commande.<br/><br/>Par exemple : -w 1024 -h 768<br/><br/>Pour exécuter le jeu sous un autre mode vidéo, ajoutez "-soft" pour démarrer en mode Logiciel, "-gl" pour démarrer en mode OpenGL ou "-d3d" pour démarrer en mode Direct3D.<br/><br/>Lorsque le jeu s''exécute de façon satisfaisante, vous pouvez supprimer ces paramètres.</hauteur></largeur></p>
<ul>
<li> <a href="s_game_05_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_06', 's_game_06_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_06', 'La partie audio du jeu ne fonctionne pas très bien.', '<h1>La partie audio du jeu ne fonctionne pas très bien.</h1>
<hr/>
<p>Essayez de démarrer le jeu avec l''option "+voice_dsound 0" dans la ligne de commande pour voir si cela fait une différence. Cliquez avec le bouton droit sur votre liste "Jeux", sélectionnez "Propriétés", puis "Options de lancement" pour saisir les paramètres de ligne de commande.</p>
<ul>
<li> <a href="s_game_06_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_06_f', 'La partie audio du jeu ne fonctionne pas très bien.', '<h1>La partie audio du jeu ne fonctionne pas très bien.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_06_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_07', 's_game_07_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_07', 'J''ai des problèmes avec mon micro.', '<h1>J''ai des problèmes avec mon micro.</h1>
<hr/>
<p>Réglez votre microphone dans l''onglet Options-&gt;Voix du menu principal pendant le jeu. Vous pouvez tester le fonctionnement du micro en cours de jeu en tapant "voice_loopback 1" dans la console. Appuyez sur la touche "2" (à l''extrême gauche du clavier) pour accéder à la console en cours de jeu. Vous devez pouvoir entendre votre voix lorsque voice_loopback est réglé sur 1.<br/><br/>Vous pouvez également démarrer le jeu en tapant "+voice_dsound 0" dans la ligne de commandes pour comparaison. Cliquez avec le bouton droit de la souris sur votre liste "Jeux", sélectionnez "Propriétés", puis "Options de lancement" pour taper les paramètres sur la ligne de commandes.</p>
<ul>
<li> <a href="s_game_07_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_07_f', 'J''ai des problèmes avec mon micro.', '<h1>J''ai des problèmes avec mon micro.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_07_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="action" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_08', 's_game_08_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_08', 'Le jeu indique qu''un fichier .wad est manquant lorsque je charge une carte.', '<h1>Le jeu indique qu''un fichier .wad est manquant lorsque je charge une carte.</h1>
<hr/>
<p>Les fichiers .wad contiennent les textures des cartes. Si le fichier .wad correspondant à une carte installée est introuvable, la carte correspondante ne se chargera pas. Il est généralement possible de trouver un site de téléchargement de ce type de fichier sur Internet. Téléchargez le fichier .wad dans le dossier racine du jeu (par exemple <installation steam="">\SteamApps\<nom compte="" du="">\counter-strike\cstrike).</nom></installation></p>
<ul>
<li> <a href="s_game_08_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_08_f', 'Le jeu indique qu''un fichier .wad est manquant lorsque je charge une carte.', '<h1>Le jeu indique qu''un fichier .wad est manquant lorsque je charge une carte.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_08_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_09', 's_game_09_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_09', 'Je n''arrive pas à utiliser les modèles avec vue pour droitiers.', '<h1>Je n''arrive pas à utiliser les modèles avec vue pour droitiers.</h1>
<hr/>
<p>Assurez-vous que vous n''exécutez pas le logiciel en mode "Logiciel" (mode vidéo). Ce mode ne prend pas en charge les modèles avec vue pour droitiers.</p>
<ul>
<li> <a href="s_game_09_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_09_f', 'Je n''arrive pas à utiliser les modèles avec vue pour droitiers.', '<h1>Je n''arrive pas à utiliser les modèles avec vue pour droitiers.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_09_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_10', 's_game_10_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_10', 'Je reçois une erreur du type "client.dll mismatch" (Non concordance de client.dll) lorsque je me connecte à un serveur de jeux.', '<h1>Je reçois une erreur du type "client.dll mismatch" (Non concordance de client.dll) lorsque je me connecte à un serveur de jeux.</h1>
<hr/>
<p>Cette erreur se produit lorsque la version client du fichier "client.dll" ne correspond pas à la version serveur. Si vous exécutez un jeu d''un éditeur tiers (jeux figurant dans la section "Autres jeux" de votre liste "Jeux"), assurez-vous que vous disposez de la version la plus récente.</p>
<ul>
<li> <a href="s_game_10_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_10_f', 'Je reçois une erreur du type "client.dll mismatch" (Non concordance de client.dll) lorsque je me connecte à un serveur de jeux.', '<h1>Je reçois une erreur du type "client.dll mismatch" (Non concordance de client.dll) lorsque je me connecte à un serveur de jeux.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_10_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_game_11', 's_game_11_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_11', 'Je rencontre des problèmes avec la vidéo.', '<h1>Je rencontre des problèmes avec la vidéo.</h1>
<hr/>
<p>Vérifiez à nouveau que vous disposez des pilotes vidéo les plus récents.</p>
<ul>
<li> <a href="s_game_11_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_11_f', 'Je rencontre des problèmes avec la vidéo.', '<h1>Je rencontre des problèmes avec la vidéo.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_11_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_game_12', 'Je rencontre un autre type de problème de jeu.', '<h1>Je rencontre un autre type de problème de jeu.</h1>
<hr/>
<p>Donnez-nous plus de détails sur le problème.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_12"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_mail_01', 's_mail_02', 'Je n''ai pas reçu mon e-mail de vérification.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_mail_01', 's_mail_03', 'J''ai reçu mon e-mail de vérification, mais le code de vérification ne fonctionne pas.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_mail_01', 'J''ai des problèmes lors de la vérification de mon adresse e-mail.', '<h1>J''ai des problèmes lors de la vérification de mon adresse e-mail.</h1>
<hr/>
<p>Steam doit s''assurer que vous êtes bien le titulaire de l''adresse e-mail de votre compte. Lorsque vous créez un compte ou changez d''adresse e-mail, Steam vous transmet un code de vérification. Vous devez entrer ce code dans Steam pour vérifier votre adresse e-mail.</p>
<ul>
<li> <a href="s_mail_02.php">Je n''ai pas reçu mon e-mail de vérification.</a>
<li> <a href="s_mail_03.php">J''ai reçu mon e-mail de vérification, mais le code de vérification ne fonctionne pas.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_mail_02', 's_mail_04', 'J''ai tout essayé, mais je n''ai toujours pas reçu mon message de vérification.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_mail_02', 'Je n''ai pas reçu mon e-mail de vérification.', '<h1>Je n''ai pas reçu mon e-mail de vérification.</h1>
<hr/>
<p>L''e-mail de vérification arrivera dans les 20 prochaines minutes. Si vous ne le recevez pas, cliquez de nouveau sur "Vérifier l''adresse e-mail..." dans la boîte de dialogue Paramètres.<br/><br/>Si vous ne recevez toujours pas le message de confirmation, procédez comme suit :<br/><br/>1. Vérifiez l''orthographe de votre adresse e-mail.<br/><br/>2. Il est possible que votre logiciel de filtrage du courrier indésirable bloque ce message. Vérifiez le contenu du dossier contenant ce type de courrier.<br/><br/>3. Il est possible que le filtre de courrier de votre FAI bloque le message de confirmation. Contactez votre FAI pour plus de détails.</p>
<ul>
<li> <a href="s_mail_04.php">J''ai tout essayé, mais je n''ai toujours pas reçu mon message de vérification.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_mail_03', 's_mail_03_f', 'Le problème n''a pas été résolu.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_mail_03', 'Mon de code de vérification ne fonctionne pas.', '<h1>Mon de code de vérification ne fonctionne pas.</h1>
<hr/>
<p>Le code de vérification que vous avez reçu par e-mail permet de s''assurer que votre adresse est correcte. Il n''a rien à voir avec le mot de passe Steam ni avec votre clé CD. Assurez-vous que vous tapez le code de validation au bon endroit (pour ce faire, sélectionnez "Vérifier l''adresse e-mail..." dans la boîte de dialogue Paramètres.<br/><br/>Assurez-vous également que vous tapez le code tel qu''il apparaît dans le message que vous avez reçu. Il est préférable de copier/coller ce code dans la boîte de dialogue de confirmation en veillant à ne pas ajouter d''espaces ou de caractères au début ou à la fin du code.</p>
<ul>
<li> <a href="s_mail_03_f.php">Le problème n''a pas été résolu.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_mail_03_f', 'Mon de code de vérification ne fonctionne pas.', '<h1>Mon de code de vérification ne fonctionne pas.</h1>
<hr/>
<p>Si vous avez encore besoin d''aide, complétez et envoyez ce formulaire. Notre personnel doit répondre aux questions et traiter les cas particuliers dans le cadre de notre stratégie d''assistance.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_03_f"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_mail_04', 'Je n''ai toujours pas reçu mon e-mail de vérification.', '<h1>Je n''ai toujours pas reçu mon e-mail de vérification.</h1>
<hr/>
<p>Veuillez nous donner plus de détails pour nous permettre d''analyser le problème.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_04"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Souhaitez-vous nous communiquer d''autres informations ?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_cd_01', 'J''ai des problèmes lors de l''enregistrement de la clé CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_acct_01', 'J''ai des problèmes au niveau de mon compte Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_bill_01', 'J''ai des problèmes au niveau d''un achat avec ma carte de crédit.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_vac_01', 'J''ai des problèmes liés au VAC (système anti-triche) ("Vous avez été exclu pour avoir triché auparavant.")');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_mail_01', 'J''ai des problèmes lors de la vérification de mon adresse e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_game_01', 'J''ai des problèmes avec un jeu.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_main', 's_form_01', 'J''ai un autre type de problème.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_main', 'Steam - Module de dépannage', '<h1>Steam - Module de dépannage</h1>
<hr/>
<p>Dans quels domaines rencontrez-vous des problèmes ?</p>
<ul>
<li> <a href="s_cd_01.php">J''ai des problèmes lors de l''enregistrement de la clé CD.</a>
<li> <a href="s_acct_01.php">J''ai des problèmes au niveau de mon compte Steam.</a>
<li> <a href="s_bill_01.php">J''ai des problèmes au niveau d''un achat avec ma carte de crédit.</a>
<li> <a href="s_vac_01.php">J''ai des problèmes liés au VAC (système anti-triche) ("Vous avez été exclu pour avoir triché auparavant.")</a>
<li> <a href="s_mail_01.php">J''ai des problèmes lors de la vérification de mon adresse e-mail.</a>
<li> <a href="s_game_01.php">J''ai des problèmes avec un jeu.</a>
<li> <a href="s_form_01.php">J''ai un autre type de problème.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('fr', 's_vac_01', 's_vac_02', 'Je veux signaler un problème VAC potentiel.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_vac_01', 'J''ai des problèmes avec le système anti-triche (VAC).', '<h1>J''ai des problèmes avec le système anti-triche (VAC).</h1>
<hr/>
<p>Le système anti-triche de Valve (VAC) détecte automatiquement les programmes et autres méthodes de triche dans les jeux Valve. Votre compte peut avoir été bloqué si le système VAC a détecté que quelqu''un utilisant votre compte a triché lors d''une connexion à un serveur sécurisé (VAC).<br/><br/>Si le VAC détermine que votre compte a été utilisé pour tricher, vous ne pourrez plus jouer aux jeux Valve pendant un an sur des serveurs VAC. Vous pouvez cependant continuer à jouer sur les serveurs non VAC.<br/><br/>Nous n''acceptons aucune exception à cette règle. Même si quelqu''un d''autre utilisait votre compte pour tricher, vous êtes personnellement responsable du respect des règlements anti-triche de Valve.<br/><br/>A titre exceptionnel, lorsque le système VAC exclut par erreur des joueurs innocents, nous rétablissons tous les comptes affectés.</p>
<ul>
<li> <a href="s_vac_02.php">Je veux signaler un problème VAC potentiel.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('fr', 's_vac_02', 'Je veux signaler un bogue VAC potentiel.', '<h1>Je veux signaler un bogue VAC potentiel.</h1>
<hr/>
<p>Utilisez ce formulaire pour signaler les bogues VAC potentiels. Nous utilisons ces rapports pour détecter les tendances pouvant indiquer un bogue du système anti-triche. Nous ne répondons à ces rapports que de façon exceptionnelle.</p>
<p><strong><em><span class="maize">Steam ne fournit de l''assistance qu''en anglais et espagnol.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_vac_02"/>
<input name="f_language" type="hidden" value="French"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Votre adresse e-mail :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre compte Steam :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Votre système d''exploitation :</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_10" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Décrivez le problème rencontré :</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_01', 's_acct_02', 'Ich kann mich nicht bei meinem Account anmelden.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_01', 's_acct_03', 'Ich habe ein Problem mit der E-Mail-Adresse meines Accounts.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_01', 's_acct_04', 'Ich möchte meinen Account löschen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_01', 's_acct_05', 'Ich möchte den Namen meines Accounts ändern.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_01', 's_acct_06', 'Jemand benutzt meinen Account widerrechtlich.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_01', 's_acct_07', 'Ich habe ein anderes Problem mit meinem Account.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_01', 'Ich habe ein Problem mit meinem Steam-Account.', '<h1>Ich habe ein Problem mit meinem Steam-Account.</h1>
<hr/>
<p>Welche Art von Problem haben Sie?</p>
<ul>
<li> <a href="s_acct_02.php">Ich kann mich nicht bei meinem Account anmelden.</a>
<li> <a href="s_acct_03.php">Ich habe ein Problem mit der E-Mail-Adresse meines Accounts.</a>
<li> <a href="s_acct_04.php">Ich möchte meinen Account löschen.</a>
<li> <a href="s_acct_05.php">Ich möchte den Namen meines Accounts ändern.</a>
<li> <a href="s_acct_06.php">Jemand benutzt meinen Account widerrechtlich.</a>
<li> <a href="s_acct_07.php">Ich habe ein anderes Problem mit meinem Account.</a>
</li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_02', 's_acct_10', 'Ich habe meinen Account-Namen vergessen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_02', 's_acct_11', 'Ich kenne meinen Account-Namen, habe aber mein Passwort vergessen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_02', 's_acct_06', 'Jemand benutzt meinen Account widerrechtlich.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_02', 's_acct_12', 'Ich habe alle Schritte ausgeführt, um meinen Account wieder freizuschalten, kann mich aber immer noch nicht anmelden.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_02', 'Ich kann mich nicht bei meinem Account anmelden.', '<h1>Ich kann mich nicht bei meinem Account anmelden.</h1>
<hr/>
<p>Wenn Sie sich bei Ihrem Steam-Account anmelden möchten, müssen Sie Ihren Account-Namen und Ihr Passwort kennen. Wenn Sie eines von beiden vergessen haben, gibt es Möglichkeiten, Ihren Account wieder freizuschalten.</p>
<ul>
<li> <a href="s_acct_10.php">Ich habe meinen Account-Namen vergessen.</a>
<li> <a href="s_acct_11.php">Ich kenne meinen Account-Namen, habe aber mein Passwort vergessen.</a>
<li> <a href="s_acct_06.php">Jemand benutzt meinen Account widerrechtlich.</a>
<li> <a href="s_acct_12.php">Ich habe alle Schritte ausgeführt, um meinen Account wieder freizuschalten, kann mich aber immer noch nicht anmelden.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_03', 's_mail_01', 'Ich habe ein Problem beim Bestätigen meiner E-Mail-Adresse.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_03', 's_acct_08', 'Ich möchte meine E-Mail-Adresse ändern.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_03', 'Ich habe ein Problem mit der E-Mail-Adresse meines Accounts.', '<h1>Ich habe ein Problem mit der E-Mail-Adresse meines Accounts.</h1>
<hr/>
<p>Welche Art von Problem haben Sie?</p>
<ul>
<li> <a href="s_mail_01.php">Ich habe ein Problem beim Bestätigen meiner E-Mail-Adresse.</a>
<li> <a href="s_acct_08.php">Ich möchte meine E-Mail-Adresse ändern.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_04', 's_acct_09', 'Ich möchte meinen Account trotzdem löschen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_04', 's_acct_02', 'Ich benötigte Hilfe beim Anmelden bei meinem Account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_04', 's_cd_06', 'Ich kann nicht auf meinen Account zugreifen, aber mein CD-Code ist dort registriert. Was kann ich tun?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_04', 'Ich möchte meinen Steam-Account löschen.', '<h1>Ich möchte meinen Steam-Account löschen.</h1>
<hr/>
<p>Im Normalfall müssen Sie Ihren Steam-Account nicht löschen. Wenn Sie Steam nicht mehr verwenden möchten, deinstallieren Sie die Anwendung einfach.<br/><br/>Hinweis: Wenn Sie einen Account löschen, werden die dort registrierten CD-Codes nicht automatisch freigegeben.</p>
<ul>
<li> <a href="s_acct_09.php">Ich möchte meinen Account trotzdem löschen.</a>
<li> <a href="s_acct_02.php">Ich benötigte Hilfe beim Anmelden bei meinem Account.</a>
<li> <a href="s_cd_06.php">Ich kann nicht auf meinen Account zugreifen, aber mein CD-Code ist dort registriert. Was kann ich tun?</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_05', 's_acct_08', 'Ich möchte meine E-Mail-Adresse ändern.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_05', 's_acct_05_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_05', 'Ich möchte meinen Account-Namen ändern.', '<h1>Ich möchte meinen Account-Namen ändern.</h1>
<hr/>
<p>Es ist im Moment noch nicht möglich, Account-Namen zu ändern. Diese Funktion wird jedoch in Zukunft verfügbar sein. Sie können aber Ihre E-Mail-Adresse ändern.</p>
<ul>
<li> <a href="s_acct_08.php">Ich möchte meine E-Mail-Adresse ändern.</a>
<li> <a href="s_acct_05_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_05_f', 'Ich möchte meinen Account-Namen ändern.', '<h1>Ich möchte meinen Account-Namen ändern.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_05_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_06', 's_acct_11', 'Ich möchte mein Passwort zurücksetzen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_06', 's_cd_06', 'Ich möchte meinen CD-Code per E-Mail einsenden, um ihn zurücksetzen zu lassen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_06', 's_acct_06_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_06', 'Jemand benutzt meinen Steam-Account widerrechtlich.', '<h1>Jemand benutzt meinen Steam-Account widerrechtlich.</h1>
<hr/>
<p>Wenn jemand widerrechtlich Ihren Steam-Account benutzt, können Sie versuchen, Ihr Passwort zurückzusetzen. Wir können widerrechtlich verwendete Accounts leider nicht komplett zurücksetzen, da es uns nicht möglich ist, den wahren Eigentümer des Accounts zu bestimmen.<br/><br/>Wenn Ihr CD-Code auf dem widerrechtlich benutzten Account registriert ist, schicken Sie uns den Code einfach per E-Mail zu, damit wir ihn zurücksetzen können.</p>
<ul>
<li> <a href="s_acct_11.php">Ich möchte mein Passwort zurücksetzen.</a>
<li> <a href="s_cd_06.php">Ich möchte meinen CD-Code per E-Mail einsenden, um ihn zurücksetzen zu lassen.</a>
<li> <a href="s_acct_06_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_06_f', 'Jemand benutzt meinen Steam-Account widerrechtlich.', '<h1>Jemand benutzt meinen Steam-Account widerrechtlich.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_06_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_07', 'Ich habe ein Problem mit meinem Account, das auf der Problemlösungsseite nicht behandelt wird.', '<h1>Ich habe ein Problem mit meinem Account, das auf der Problemlösungsseite nicht behandelt wird.</h1>
<hr/>
<p>Bitte schildern Sie uns Ihr Problem.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_07"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_08', 's_acct_08_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_08', 'Ich möchte meine E-Mail-Adresse ändern.', '<h1>Ich möchte meine E-Mail-Adresse ändern.</h1>
<hr/>
<p>So ändern Sie in Steam Ihre E-Mail-Adresse:<br/><br/>1. Wechseln Sie zum Dialogfeld ''Einstellungen''. Dazu klicken Sie mit der rechten Maustaste auf das Steam-Symbol in Ihrer Taskleiste und wählen anschließend "Einstellungen". Alternativ können Sie auf der Startseite von Steam auf "Einstellungen" klicken.<br/>2. Klicken Sie auf die Schaltfläche "Kontakt-E-Mail-Adresse ändern ...".</p>
<ul>
<li> <a href="s_acct_08_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_08_f', 'Ich möchte meine E-Mail-Adresse ändern.', '<h1>Ich möchte meine E-Mail-Adresse ändern.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_08_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_09', 'Ich möchte meinen Account trotzdem löschen.', '<h1>Ich möchte meinen Account trotzdem löschen.</h1>
<hr/>
<p>Um diese Anfrage zu bearbeiten, benötigen wir einige Informationen von Ihnen.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_09"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Passwort:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_9" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Möchten Sie uns noch etwas mitteilen?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_10', 's_acct_10_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_10', 'Ich habe meinen Account-Namen vergessen.', '<h1>Ich habe meinen Account-Namen vergessen.</h1>
<hr/>
<p>Oft ist Ihr Steam-Account-Name identisch mit Ihrer E-Mail-Adresse. Versuchen Sie deshalb, sich mit alten E-Mail-Adressen anzumelden, die Sie möglicherweise benutzt haben, als Sie Ihren Account erstellt haben.<br/><br/>Wenn Sie Ihren Account-Name auch dadurch nicht herausfinden können, kann Steam ihn evtl. für Sie finden. Wenn Sie die E-Mail-Adresse kennen, die Sie beim Erstellen des Accounts benutzt haben oder einen CD-Code haben, der auf diesem Account registriert ist, kann Steam Ihnen Ihren Account-Namen zusenden:<br/><br/>1. Klicken Sie auf dem Login-Bildschirm auf "Alten Account abrufen ..."<br/><br/>2. Wählen Sie "Ich kenne meinen Account-Namen nicht" und klicken Sie auf "Weiter"<br/><br/>3. Wählen Sie auf dem folgenden Bildschirm die zutreffende Option aus und klicken Sie auf "Weiter"<br/><br/>4. Geben Sie die entsprechenden Informationen ein (entweder Ihre E-Mail-Adresse oder einen CD-Code) und klicken Sie auf "Weiter"<br/><br/>Steam schickt Ihnen dann Ihren Account-Namen per E-Mail zu. Es kann bis zu 20 Minuten dauern, bis Sie die Mail erhalten.<br/><br/>Wenn Sie weder die E-Mail-Adresse kennen, die Sie beim Anlegen des Accounts verwendet haben, noch einen CD-Code haben, der auf dem Account registriert ist, können wir Ihnen Ihren Account-Namen leider nicht zusenden.</p>
<ul>
<li> <a href="s_acct_10_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_10_f', 'Ich habe meinen Account-Namen vergessen.', '<h1>Ich habe meinen Account-Namen vergessen.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_10_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_11', 's_cd_06', 'Ich kann meinen Account nicht freischalten, aber mein CD-Code ist auf dem Account registriert. Kann ich den Code zurückerhalten?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_11', 's_acct_11_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_11', 'Ich kenne meinen Account-Namen, habe aber mein Passwort vergessen.', '<h1>Ich kenne meinen Account-Namen, habe aber mein Passwort vergessen.</h1>
<hr/>
<p>Wenn Sie Ihr Passwort vergessen haben, kann Steam es Ihnen zusenden.<br/><br/>1. Klicken Sie auf dem Login-Bildschirm auf "Alten Account abrufen"<br/><br/>2. Wählen Sie "Ich kenne meinen Account-Namen" und klicken Sie auf "Weiter"<br/><br/>3. Geben Sie Ihren Account-Namen ein und klicken Sie auf "Weiter"<br/><br/>4. Steam schickt Ihnen dann einen Bestätigungscode und die Geheimfrage zu, die Sie beim Anlegen des Accounts ausgewählt haben. Es kann bis zu 20 Minuten dauern, bis Sie die E-Mail erhalten.<br/><br/>5. Wenn Sie die E-Mail erhalten haben, geben Sie den Bestätigungscode und die ANTWORT auf die Geheimfrage ein.<br/><br/>Wenn Sie die Antwort auf die Geheimfrage nicht wissen oder Sie keinen Zugriff mehr auf die mit Ihrem Account verknüpften E-Mail-Adressen haben, können wir Ihren Account leider nicht freischalten.</p>
<ul>
<li> <a href="s_cd_06.php">Ich kann meinen Account nicht freischalten, aber mein CD-Code ist auf dem Account registriert. Kann ich den Code zurückerhalten?</a>
<li> <a href="s_acct_11_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_11_f', 'Ich kenne meinen Account-Namen, habe aber mein Passwort vergessen.', '<h1>Ich kenne meinen Account-Namen, habe aber mein Passwort vergessen.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_11_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_12', 's_acct_10', 'Ich möchte versuchen, meinen Account-Namen herauszufinden.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_12', 's_acct_11', 'Ich möchte versuchen, mein Passwort herauszufinden.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_12', 's_cd_06', 'Ich kann meinen Account nicht freischalten, aber mein CD-Code ist auf dem Account registriert. Kann ich den Code zurückerhalten?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_acct_12', 's_acct_12_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_12', 'Ich habe alles versucht, kann mich aber immer noch nicht bei meinem Account anmelden.', '<h1>Ich habe alles versucht, kann mich aber immer noch nicht bei meinem Account anmelden.</h1>
<hr/>
<p>Wenn Sie versucht haben, Ihren Account-Namen und Ihr Passwort anzufordern und sich trotzdem nicht bei Ihrem Account anmelden können, ist es uns nicht möglich, Ihren Account wiederherzustellen.</p>
<ul>
<li> <a href="s_acct_10.php">Ich möchte versuchen, meinen Account-Namen herauszufinden.</a>
<li> <a href="s_acct_11.php">Ich möchte versuchen, mein Passwort herauszufinden.</a>
<li> <a href="s_cd_06.php">Ich kann meinen Account nicht freischalten, aber mein CD-Code ist auf dem Account registriert. Kann ich den Code zurückerhalten?</a>
<li> <a href="s_acct_12_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_acct_12_f', 'Ich habe alles versucht, kann mich aber immer noch nicht bei meinem Account anmelden.', '<h1>Ich habe alles versucht, kann mich aber immer noch nicht bei meinem Account anmelden.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_12_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_bill_02', 'Ich habe eine allgemeine Frage zu Steam und Kreditkarten.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_bill_03', 'Kann ich mein Geld für ein Spiel zurückerhalten, das ich über Steam gekauft habe?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_bill_04', 'Beim Kauf ist ein Fehler aufgetreten, aber laut meiner Bank wurde meine Kreditkarte dennoch belastet.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_bill_05', 'In meinen Fakturierungsinformationen sind seltsame Zeichen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_bill_06', 'Ich habe ein Spiel gekauft und konnte es eine Weile spielen, aber jetzt erhalte ich trotzdem von Steam die Meldung, dass ich das Spiel kaufen muss.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_mail_01', 'Ich kann ein Spiel laut Steam nicht kaufen, da ich meine E-Mail-Adresse nicht bestätigt habe.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_01', 's_bill_07', 'Ich habe ein anderes Kreditkartenproblem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_01', 'Ich habe ein Problem beim Bezahlen mit Kreditkarte.', '<h1>Ich habe ein Problem beim Bezahlen mit Kreditkarte.</h1>
<hr/>
<p>Welche Art von Problem haben Sie?</p>
<ul>
<li> <a href="s_bill_02.php">Ich habe eine allgemeine Frage zu Steam und Kreditkarten.</a>
<li> <a href="s_bill_03.php">Kann ich mein Geld für ein Spiel zurückerhalten, das ich über Steam gekauft habe?</a>
<li> <a href="s_bill_04.php">Beim Kauf ist ein Fehler aufgetreten, aber laut meiner Bank wurde meine Kreditkarte dennoch belastet.</a>
<li> <a href="s_bill_05.php">In meinen Fakturierungsinformationen sind seltsame Zeichen.</a>
<li> <a href="s_bill_06.php">Ich habe ein Spiel gekauft und konnte es eine Weile spielen, aber jetzt erhalte ich trotzdem von Steam die Meldung, dass ich das Spiel kaufen muss.</a>
<li> <a href="s_mail_01.php">Ich kann ein Spiel laut Steam nicht kaufen, da ich meine E-Mail-Adresse nicht bestätigt habe.</a>
<li> <a href="s_bill_07.php">Ich habe ein anderes Kreditkartenproblem.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_02', 's_bill_02_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_02', 'Allgemeine Informationen über den Kauf mit Kreditkarte bei Steam', '<h1>Allgemeine Informationen über den Kauf mit Kreditkarte bei Steam</h1>
<hr/>
<p><b>Ist es sicher, meine Kreditkarteninformationen Steam mitzuteilen?</b> Ja, alle Fakturierungsinformationen werden sowohl beim Übermitteln als auch beim Speichern verschlüsselt. Ihr Sicherheitscode (CVV2) wird gespeichert, bis die Kreditkarte belastet wurde, und anschließend gelöscht.<br/><br/><b>Bekomme ich eine Hardcopy (CD oder DVD) eines Spiels, das ich über Steam bestellt habe?</b> Wenn Sie das Spiel über Steam kaufen, erhalten Sie keine CD und keinen CD-Code. Sie benötigen beides nicht, da ein über Steam gekauftes Spiel immer über Ihren Account verfügbar ist. Steam installiert das Spiel automatisch und aktualisiert es bei Bedarf auf jedem Computer, auf dem Sie Ihren Steam-Account verwenden. Beachten Sie, dass Sie sich nicht auf mehreren Computern gleichzeitig bei Ihrem Steam-Account anmelden können. <br/><br/><b>Kann ich mit meiner American Express-Kreditkarte oder einer anderen Karte Spiele über Steam kaufen??</b> Nein, Steam akzeptiert lediglich Visa und MasterCard.</p>
<ul>
<li> <a href="s_bill_02_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_02_f', 'Allgemeine Informationen über den Kauf mit Kreditkarte bei Steam', '<h1>Allgemeine Informationen über den Kauf mit Kreditkarte bei Steam</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_02_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_03', 's_bill_03_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_03', 'Kann ich mein Geld für ein Spiel zurückerhalten, das ich über Steam gekauft habe?', '<h1>Kann ich mein Geld für ein Spiel zurückerhalten, das ich über Steam gekauft habe?</h1>
<hr/>
<p>Wir bieten keine Geld-zurück-Garantie für Online-Käufe.</p>
<ul>
<li> <a href="s_bill_03_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_03_f', 'Kann ich mein Geld für ein Spiel zurückerhalten, das ich über Steam gekauft habe?', '<h1>Kann ich mein Geld für ein Spiel zurückerhalten, das ich über Steam gekauft habe?</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_03_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_04', 's_bill_04_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_04', 'Beim Kauf ist ein Fehler aufgetreten, aber laut meiner Bank wurde meine Kreditkarte trotzdem belastet.', '<h1>Beim Kauf ist ein Fehler aufgetreten, aber laut meiner Bank wurde meine Kreditkarte trotzdem belastet.</h1>
<hr/>
<p>Je nach den Geschäftsabläufen Ihrer Kreditkartengesellschaft ist es möglich, dass für Ihr Konto eine temporäre Transaktion angezeigt wird, obwohl der Kaufversuch fehlgeschlagen ist. Ihr Konto wird bei einer solchen temporären Transaktion jedoch NICHT belastet. Innerhalb weniger Tage wird die temporäre Transaktion von Ihrem Konto entfernt. Wir versichern Ihnen, dass Ihre Kreditkarte bei fehlgeschlagenen Käufen nicht belastet wird.</p>
<ul>
<li> <a href="s_bill_04_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_04_f', 'Beim Kauf ist ein Fehler aufgetreten, aber laut meiner Bank wurde meine Kreditkarte trotzdem belastet.', '<h1>Beim Kauf ist ein Fehler aufgetreten, aber laut meiner Bank wurde meine Kreditkarte trotzdem belastet.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_04_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_05', 's_bill_05_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_05', 'In meinen Fakturierungsinformationen sind seltsame Zeichen.', '<h1>In meinen Fakturierungsinformationen sind seltsame Zeichen.</h1>
<hr/>
<p>Setzen Sie den Buchstaben ein, der dem Zeichen am ehesten entspricht.</p>
<ul>
<li> <a href="s_bill_05_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_05_f', 'In meinen Fakturierungsinformationen sind seltsame Zeichen.', '<h1>In meinen Fakturierungsinformationen sind seltsame Zeichen.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_05_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_bill_06', 's_bill_06_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_06', 'Ich habe ein Spiel gekauft und konnte es eine Weile spielen, aber jetzt erhalte ich trotzdem von Steam die Meldung, dass ich das Spiel kaufen muss.', '<h1>Ich habe ein Spiel gekauft und konnte es eine Weile spielen, aber jetzt erhalte ich trotzdem von Steam die Meldung, dass ich das Spiel kaufen muss.</h1>
<hr/>
<p>Sie sind berechtigt, das Spiel zu spielen, während Steam Ihre Kreditkarte überprüft. Wenn der Kauf anschließend nicht zu Stande kommt, wird das Spiel aus der Liste "Meine Spiele" entfernt. Wenn Sie das nächste Mal versuchen, das Spiel zu spielen, werden Sie gefragt, ob sie es kaufen möchten.</p>
<ul>
<li> <a href="s_bill_06_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_06_f', 'Ich habe ein Spiel gekauft und konnte es eine Weile spielen, aber jetzt erhalte ich trotzdem von Steam die Meldung, dass ich das Spiel kaufen muss.', '<h1>Ich habe ein Spiel gekauft und konnte es eine Weile spielen, aber jetzt erhalte ich trotzdem von Steam die Meldung, dass ich das Spiel kaufen muss.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_06_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_bill_07', 'Ich habe ein Problem mit der Fakturierung, das auf der Problembehebungsseite nicht behandelt wird.', '<h1>Ich habe ein Problem mit der Fakturierung, das auf der Problembehebungsseite nicht behandelt wird.</h1>
<hr/>
<p>Bitte schildern Sie uns Ihr Problem:</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_07"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_01', 's_cd_02', 'Ich habe einen gültigen CD-Code, aber wenn ich versuche, ihn zu registrieren, meldet Steam, dass er bereits verwendet wird.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_01', 's_cd_03', 'Ich besitze eine Kopie des Spiels, kann aber meinen CD-Code nicht finden.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_01', 's_cd_04', 'Ich weiß nicht, was ein CD-Code ist, bzw. ich habe keinen.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_01', 'Ich habe ein Problem beim Registrieren eines CD-Codes.', '<h1>Ich habe ein Problem beim Registrieren eines CD-Codes.</h1>
<hr/>
<p>Welche Art von Problem haben Sie?</p>
<ul>
<li> <a href="s_cd_02.php">Ich habe einen gültigen CD-Code, aber wenn ich versuche, ihn zu registrieren, meldet Steam, dass er bereits verwendet wird.</a>
<li> <a href="s_cd_03.php">Ich besitze eine Kopie des Spiels, kann aber meinen CD-Code nicht finden.</a>
<li> <a href="s_cd_04.php">Ich weiß nicht, was ein CD-Code ist, bzw. ich habe keinen.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_02', 's_cd_05', 'Ich habe diesen CD-Code bereits für Steam verwendet.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_02', 's_cd_07', 'Ich besitze diesen CD-Code seit längeren, habe ihn aber noch nie für Steam benutzt.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_02', 's_cd_08', 'Ich habe diesen CD-Code mit einem gebraucht gekauften Spiel erhalten.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_02', 's_cd_09', 'Ich habe diesen CD-Code von einem Freund oder einer Website erhalten.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_02', 's_cd_10', 'Ich habe diesen CD-Code mit einem gerade neu gekauften Spiel erhalten.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_02', 'Wenn ich versuche, meinen CD-Code zu registrieren, meldet Steam, dass er bereits verwendet wird.', '<h1>Wenn ich versuche, meinen CD-Code zu registrieren, meldet Steam, dass er bereits verwendet wird.</h1>
<hr/>
<p>Diese Fehlermeldung bedeutet, dass Ihr CD-Code bereits über einen anderen Steam-Account registriert wurde.</p>
<ul>
<li> <a href="s_cd_05.php">Ich habe diesen CD-Code bereits für Steam verwendet.</a>
<li> <a href="s_cd_07.php">Ich besitze diesen CD-Code seit längeren, habe ihn aber noch nie für Steam benutzt.</a>
<li> <a href="s_cd_08.php">Ich habe diesen CD-Code mit einem gebraucht gekauften Spiel erhalten.</a>
<li> <a href="s_cd_09.php">Ich habe diesen CD-Code von einem Freund oder einer Website erhalten.</a>
<li> <a href="s_cd_10.php">Ich habe diesen CD-Code mit einem gerade neu gekauften Spiel erhalten.</a>
</li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_03', 's_cd_03_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_03', 'Ich besitze eine Kopie des Spiels, kann aber meinen CD-Code nicht finden.', '<h1>Ich besitze eine Kopie des Spiels, kann aber meinen CD-Code nicht finden.</h1>
<hr/>
<p>Der CD-Code ist eine Seriennummer, die Ihre Kopie des Spiels eindeutig identifiziert. Der Code ist normalerweise auf die CD-Hülle oder den Einband des Handbuchs aufgedruckt.<br/><br/>Wenn Sie Ihren CD-Code nicht mehr haben, können Sie das Spiel nur über Steam spielen, wenn Sie es erneut kaufen.</p>
<ul>
<li> <a href="s_cd_03_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_03_f', 'Ich besitze eine Kopie des Spiels, kann aber meinen CD-Code nicht finden.', '<h1>Ich besitze eine Kopie des Spiels, kann aber meinen CD-Code nicht finden.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_03_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_04', 's_cd_04_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_04', 'Ich habe keinen CD-Code bzw. ich weiß nicht, was ein CD-Code ist.', '<h1>Ich habe keinen CD-Code bzw. ich weiß nicht, was ein CD-Code ist.</h1>
<hr/>
<p>Steam selbst ist zwar kostenlos, aber die Spiele, die Sie über Steam spielen, müssen Sie z. B. in einem Computerspielgeschäft kaufen. Beim Kauf eines Spiels erhalten Sie einen CD-Code, den Sie benötigen, um das Spiel über Steam zu spielen. Der Code ist eine 13-, 20-, oder 25-stellige Seriennummer, die auf die CD-Hülle oder den Einband des Handbuchs aufgedruckt ist.</p>
<ul>
<li> <a href="s_cd_04_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_04_f', 'Ich habe keinen CD-Code bzw. ich weiß nicht, was ein CD-Code ist.', '<h1>Ich habe keinen CD-Code bzw. ich weiß nicht, was ein CD-Code ist.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_04_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_05', 's_acct_02', 'Ich brauche Hilfe beim Zugriff auf den Account, auf dem ich den CD-Code registriert habe.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_05', 's_cd_06', 'Ich habe versucht, auf meinen alten Account zuzugreifen, dies hat jedoch nicht funktioniert. Was kann ich tun?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_05', 'Ich habe diesen CD-Code bereits über einen anderen Steam-Account benutzt.', '<h1>Ich habe diesen CD-Code bereits über einen anderen Steam-Account benutzt.</h1>
<hr/>
<p>Ein CD-Code kann nur über einen einzigen Account benutzt werden. Wenn Sie einen CD-Code bereits für einen anderen Account verwenden, können Sie das Spiel nur über diesen spielen. Hinweis: Sie können Ihren Steam-Account auf mehreren Computern verwenden, sich aber nicht auf mehreren gleichzeitig anmelden.</p>
<ul>
<li> <a href="s_acct_02.php">Ich brauche Hilfe beim Zugriff auf den Account, auf dem ich den CD-Code registriert habe.</a>
<li> <a href="s_cd_06.php">Ich habe versucht, auf meinen alten Account zuzugreifen, dies hat jedoch nicht funktioniert. Was kann ich tun?</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_06', 's_cd_06_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_06', 'Ich habe alle Möglichkeiten ausprobiert, konnte meinen CD-Code jedoch nicht registrieren.', '<h1>Ich habe alle Möglichkeiten ausprobiert, konnte meinen CD-Code jedoch nicht registrieren.</h1>
<hr/>
<p>Wenn Ihr Problem nicht gelöst werden konnte, können Sie uns als letzte Möglichkeit den CD-Code schicken, damit wir ihn zurücksetzen. Dieser Vorgang kann langwierig und kostspielig sein, so dass Sie diese Möglichkeit erst als allerletzten Schritt in Erwägung ziehen sollten. <br/><br/>Beachten Sie: Wenn wir Ihren CD-Code zurücksetzen, wird er von dem Account entfernt, auf dem er registriert ist. CD-Codes, die vom VAC-System gesperrt wurden, können nicht zurückgesetzt werden.<br/><br/>Wenn wir Ihren CD-Code zurücksetzen sollen, schicken Sie uns per Post die folgenden Informationen zu:<br/>- Den Original-CD-Code (d. h. die CD-Hülle mit dem aufgedruckten CD-Code, nicht die ganze Schachtel oder die CD selbst) <br/>- Ihre E-Mail-Adresse<br/>- Den Namen des Steam-Accounts, dem der CD-Code zugewiesen werden soll<br/><br/>Senden Sie alles an:<br/>CD key reset<br/>Valve Software<br/>PO Box 1688<br/>Bellevue WA 98009<br/>USA<br/><br/>Wir können Ihnen leider nichts zurücksenden, was Sie uns per Post zuschicken.</p>
<ul>
<li> <a href="s_cd_06_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_06_f', 'Ich habe alle Möglichkeiten ausprobiert, konnte meinen CD-Code jedoch nicht registrieren.', '<h1>Ich habe alle Möglichkeiten ausprobiert, konnte meinen CD-Code jedoch nicht registrieren.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_06_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_07', 's_cd_06', 'Wohin kann ich meinen CD-Code zur Freischaltung schicken?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_07', 's_cd_07_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_07', 'Ich besitze diesen CD-Code seit längeren, habe ihn aber noch nie für Steam benutzt.', '<h1>Ich besitze diesen CD-Code seit längeren, habe ihn aber noch nie für Steam benutzt.</h1>
<hr/>
<p>Wenn Sie sich sicher sind, dass Sie diesen CD-Code noch nie für Steam verwendet haben, wird er offensichtlich von einem anderen Benutzer benutzt. Dieser Fall kann eintreten, wenn jemand Ihren Code unrechtmäßig kopiert hat oder ein Computervirus darauf Zugriff hatte.<br/><br/>In diesem Fall müssen Sie uns den CD-Code per Post zuschicken, damit wir ihn zurücksetzen.</p>
<ul>
<li> <a href="s_cd_06.php">Wohin kann ich meinen CD-Code zur Freischaltung schicken?</a>
<li> <a href="s_cd_07_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_07_f', 'Ich besitze diesen CD-Code seit längeren, habe ihn aber noch nie für Steam benutzt.', '<h1>Ich besitze diesen CD-Code seit längeren, habe ihn aber noch nie für Steam benutzt.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_07_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_08', 's_cd_06', 'Wohin kann ich meinen CD-Code zur Freischaltung schicken?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_08', 's_cd_08_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_08', 'Ich habe meinen CD-Code mit einem gebraucht gekauften Spiel erhalten.', '<h1>Ich habe meinen CD-Code mit einem gebraucht gekauften Spiel erhalten.</h1>
<hr/>
<p>Die Person, von der Sie das Spiel gekauft haben, hat den CD-Code wahrscheinlich bereits registriert.<br/><br/>In diesem Fall müssen Sie uns den CD-Code per Post zuschicken, damit wir ihn zurücksetzen.</p>
<ul>
<li> <a href="s_cd_06.php">Wohin kann ich meinen CD-Code zur Freischaltung schicken?</a>
<li> <a href="s_cd_08_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_08_f', 'Ich habe meinen CD-Code mit einem gebraucht gekauften Spiel erhalten.', '<h1>Ich habe meinen CD-Code mit einem gebraucht gekauften Spiel erhalten.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_08_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_09', 's_cd_09_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_09', 'Ich habe diesen CD-Code von einem Freund oder einer Website erhalten.', '<h1>Ich habe diesen CD-Code von einem Freund oder einer Website erhalten.</h1>
<hr/>
<p>Jeder CD-Code kann nur ein Mal verwendet werden. Sie müssen sich eine eigene Kopie des Spiels kaufen.</p>
<ul>
<li> <a href="s_cd_09_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_09_f', 'Ich habe diesen CD-Code von einem Freund oder einer Website erhalten.', '<h1>Ich habe diesen CD-Code von einem Freund oder einer Website erhalten.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_09_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_cd_10', 's_cd_10_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_10', 'Ich habe diesen CD-Code mit einem gerade neu gekauften Spiel erhalten und noch nie über Steam benutzt.', '<h1>Ich habe diesen CD-Code mit einem gerade neu gekauften Spiel erhalten und noch nie über Steam benutzt.</h1>
<hr/>
<p>Es ist möglich, dass der mitgelieferte CD-Code versehentlich zwei Mal vergeben wurde. Um diesen Fehler zu beheben, wenden Sie sich an Sierra.<br/><br/>Er benötigt JPG-Bilder der CD, des CD-Codes und des Kaufbelegs.<br/><br/>E-Mail-Adresse auf:<br/><a href="mailto:halflifekeys@vugames.com">halflifekeys@vugames.com</a></p>
<ul>
<li> <a href="s_cd_10_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_cd_10_f', 'Ich habe diesen CD-Code mit einem gerade neu gekauften Spiel erhalten und noch nie über Steam benutzt.', '<h1>Ich habe diesen CD-Code mit einem gerade neu gekauften Spiel erhalten und noch nie über Steam benutzt.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_10_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr CD-Code:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_form_01', 'Supportanfrage abschicken', '<h1>Supportanfrage abschicken</h1>
<hr/>
<p>Wenn Sie ein Problem haben, dass in den Problembehebungsvorschlägen nicht berücksichtigt wurde, können Sie auf dieser Seite eine Kundendienstanfrage an uns schicken.<br/><br/>Hinweis: Wenn Ihr Problem unter den Problemlösungen aufgeführt ist, erhalten Sie schnellere und genauere Hilfe.<br/><br/>Wir benötigen einige Informationen zur Bearbeitung Ihrer Anfrage. Geben Sie uns bitte möglichst genaue Informationen, einschließlich dem exakten Wortlaut von Fehlermeldungen.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_form_01"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_02', 'Ich erhalte die Fehlermeldung "bad auth server".');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_03', 'Mein Spiel läuft mit Verzögerungen (Ich habe einen hohen Ping).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_04', 'Wenn ich spiele, stürzt das Spiel ab oder es bleibt hängen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_05', 'Ich habe eine höhere Bildschirmauflösung eingestellt, als mein Monitor darstellen kann. Nun kann ich die Auflösung nicht wieder zurücksetzen.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_06', 'Die Ingame-Sprachausgabe funktioniert nicht richtig.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_07', 'Ich habe ein Problem mit meinem Mikrofon.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_08', 'Im Spiel fehlt eine .wad-Datei zum Laden einer Karte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_09', 'Ich kann den Rechtshänder-Ansichtsmodus nicht verwenden.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_10', 'Ich erhalte beim Einklinken auf einem Spieleserver die Fehlermeldung "client.dll mismatch".');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_11', 'Ich habe ein Problem mit der Grafikanzeige.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_01', 's_game_12', 'Ich habe ein anderes Problem mit dem Spiel.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_01', 'Ich habe ein Problem mit einem Spiel.', '<h1>Ich habe ein Problem mit einem Spiel.</h1>
<hr/>
<p>Welche Art von Problem haben Sie?</p>
<ul>
<li> <a href="s_game_02.php">Ich erhalte die Fehlermeldung "bad auth server".</a>
<li> <a href="s_game_03.php">Mein Spiel läuft mit Verzögerungen (Ich habe einen hohen Ping).</a>
<li> <a href="s_game_04.php">Wenn ich spiele, stürzt das Spiel ab oder es bleibt hängen.</a>
<li> <a href="s_game_05.php">Ich habe eine höhere Bildschirmauflösung eingestellt, als mein Monitor darstellen kann. Nun kann ich die Auflösung nicht wieder zurücksetzen.</a>
<li> <a href="s_game_06.php">Die Ingame-Sprachausgabe funktioniert nicht richtig.</a>
<li> <a href="s_game_07.php">Ich habe ein Problem mit meinem Mikrofon.</a>
<li> <a href="s_game_08.php">Im Spiel fehlt eine .wad-Datei zum Laden einer Karte.</a>
<li> <a href="s_game_09.php">Ich kann den Rechtshänder-Ansichtsmodus nicht verwenden.</a>
<li> <a href="s_game_10.php">Ich erhalte beim Einklinken auf einem Spieleserver die Fehlermeldung "client.dll mismatch".</a>
<li> <a href="s_game_11.php">Ich habe ein Problem mit der Grafikanzeige.</a>
<li> <a href="s_game_12.php">Ich habe ein anderes Problem mit dem Spiel.</a>
</li></li></li></li></li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_02', 's_game_02_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_02', 'Ich erhalte die Fehlermeldung "bad auth server".', '<h1>Ich erhalte die Fehlermeldung "bad auth server".</h1>
<hr/>
<p>Versuchen Sie, sich bei Steam auszuloggen und anschließend wieder einzuloggen. Klicken Sie dazu mit der rechten Maustaste auf das Steam-Symbol in der Taskleiste und klicken Sie auf "Beenden und Ausloggen".<br/><br/>Hinweis: Sie müssen Ihr Account-Passwort erneut eingeben, wenn Sie sich wieder anmelden.</p>
<ul>
<li> <a href="s_game_02_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_02_f', 'Ich erhalte die Fehlermeldung "bad auth server".', '<h1>Ich erhalte die Fehlermeldung "bad auth server".</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_02_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_03', 's_game_03_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_03', 'Mein Spiel läuft mit Verzögerungen (Ich habe einen hohen Ping).', '<h1>Mein Spiel läuft mit Verzögerungen (Ich habe einen hohen Ping).</h1>
<hr/>
<p>Überprüfen bzw. korrigieren Sie die Einstellungen unter "Geschwindigkeit der Internet-Verbindung". Klicken Sie dazu mit der rechten Maustaste auf das Steam-Symbol in der Taskleiste und wählen Sie "Einstellungen". Klicken Sie anschließend auf die Registerkarte "Internet".</p>
<ul>
<li> <a href="s_game_03_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_03_f', 'Mein Spiel läuft mit Verzögerungen (Ich habe einen hohen Ping).', '<h1>Mein Spiel läuft mit Verzögerungen (Ich habe einen hohen Ping).</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_03_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_04', 's_game_04_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_04', 'Wenn ich spiele, stürzt das Spiel ab oder es bleibt hängen.', '<h1>Wenn ich spiele, stürzt das Spiel ab oder es bleibt hängen.</h1>
<hr/>
<p>Senden Sie uns eine Liste Ihrer verwendeten Hardware, die Datei "steam.log" aus dem Ordner, in dem Sie Steam installiert haben, sowie alle Dateien im Ordner "errorlogs".<br/><br/>Senden Sie alles an bugreport@steampowered.com.</p>
<ul>
<li> <a href="s_game_04_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_04_f', 'Wenn ich spiele, stürzt das Spiel ab oder es bleibt hängen.', '<h1>Wenn ich spiele, stürzt das Spiel ab oder es bleibt hängen.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_04_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_05', 's_game_05_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_05', 'Ich habe eine höhere Bildschirmauflösung eingestellt, als mein Monitor darstellen kann. Nun kann ich die Auflösung nicht wieder zurücksetzen.', '<h1>Ich habe eine höhere Bildschirmauflösung eingestellt, als mein Monitor darstellen kann. Nun kann ich die Auflösung nicht wieder zurücksetzen.</h1>
<hr/>
<p>Sie können die Auflösung für jedes Spiel in der entsprechenden Kommandozeile über die Parameter "-w <breite> -h <höhe>" ändern. Klicken Sie mit der rechten Maustaste im Menü "Spiele" auf das gewünschte Spiel. Klicken Sie auf "Einstellungen" und anschließend auf "Start-Optionen", um die Parameter in die Kommandozeile einzugeben.<br/><br/>Beispiel: -w 1024 -h 768<br/><br/>Zum Starten des Spiels in einem anderen Anzeigemodus können Sie zusätzliche Kommandos eingeben, z. B. "-soft" für Software-Modus, "-gl" zum Starten im OpenGL-Modus oder "-d3d" zum Starten im Direct3D-Modus.<br/><br/>Wenn Ihr Spiel stabil läuft, können Sie diese Einstellungen entfernen.</höhe></breite></p>
<ul>
<li> <a href="s_game_05_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_05_f', 'Ich habe eine höhere Bildschirmauflösung eingestellt, als mein Monitor darstellen kann. Nun kann ich die Auflösung nicht wieder zurücksetzen.', '<h1>Ich habe eine höhere Bildschirmauflösung eingestellt, als mein Monitor darstellen kann. Nun kann ich die Auflösung nicht wieder zurücksetzen.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_05_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_06', 's_game_06_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_06', 'Die Ingame-Sprachausgabe funktioniert nicht richtig.', '<h1>Die Ingame-Sprachausgabe funktioniert nicht richtig.</h1>
<hr/>
<p>Geben Sie vor dem Starten des Spiels in die Kommandozeile "+voice_dsound 0" ein. Klicken Sie dazu mit der rechten Maustaste im Menü "Spiele" auf das gewünschte Spiel. Klicken Sie auf "Einstellungen" und anschließend auf "Start-Optionen", um die Parameter in die Kommandozeile einzugeben.</p>
<ul>
<li> <a href="s_game_06_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_06_f', 'Die Ingame-Sprachausgabe funktioniert nicht richtig.', '<h1>Die Ingame-Sprachausgabe funktioniert nicht richtig.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_06_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_07', 's_game_07_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_07', 'Ich habe ein Problem mit meinem Mikrofon.', '<h1>Ich habe ein Problem mit meinem Mikrofon.</h1>
<hr/>
<p>Während des Spiels können Sie Ihre Mikrofoneinstellungen über die Registerkarte "Sprache" im Menü "Optionen" ändern. Zum Testen, ob Ihr Mikrofon funktioniert, geben Sie in der Kommandozeile "voice_loopback 1" ein. Zum Aufrufen der Kommandozeile im Spiel drücken Sie die Taste "^". Wenn Sie voice_loopback auf 1 einstellen, sollten Sie Ihre eigene Stimme hören.<br/><br/>Sie können außerdem versuchen, das Spiel mit der Einstellung "+voice_dsound 0" über die Kommandozeile zu starten. Klicken Sie dazu mit der rechten Maustaste im Menü "Spiele" auf das entsprechende Spiel. Klicken Sie auf "Einstellungen" und anschließend auf "Start-Optionen", um die Parameter in die Kommandozeile einzugeben.</p>
<ul>
<li> <a href="s_game_07_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_07_f', 'Ich habe ein Problem mit meinem Mikrofon.', '<h1>Ich habe ein Problem mit meinem Mikrofon.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_07_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_08', 's_game_08_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_08', 'Im Spiel fehlt eine .wad-Datei zum Laden einer Karte.', '<h1>Im Spiel fehlt eine .wad-Datei zum Laden einer Karte.</h1>
<hr/>
<p>In .wad-Dateien sind Texturen für Karten gespeichert. Wenn die .wad-Datei für eine installierte selbst erstellte Karte fehlt, kann die Karte nicht geladen werden. Suchen Sie im Internet nach der Datei, um sie herunterzuladen. Wenn Sie die .wad-Datei haben, kopieren Sie sie in das Stammverzeichnis des Spiels (z. B. <steam-installationsordner>\SteamApps\<account-name>\counter-strike\cstrike).</account-name></steam-installationsordner></p>
<ul>
<li> <a href="s_game_08_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_08_f', 'Im Spiel fehlt eine .wad-Datei zum Laden einer Karte.', '<h1>Im Spiel fehlt eine .wad-Datei zum Laden einer Karte.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_08_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_09', 's_game_09_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_09', 'Ich kann den Rechtshänder-Ansichtsmodus nicht verwenden.', '<h1>Ich kann den Rechtshänder-Ansichtsmodus nicht verwenden.</h1>
<hr/>
<p>Überprüfen Sie, ob das Spiel im Anzeigemodus "Software" läuft. Der Rechtshänder-Anzeigemodus wird im Softwaremodus nicht unterstützt.</p>
<ul>
<li> <a href="s_game_09_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_09_f', 'Ich kann den Rechtshänder-Ansichtsmodus nicht verwenden.', '<h1>Ich kann den Rechtshänder-Ansichtsmodus nicht verwenden.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_09_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_10', 's_game_10_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_10', 'Ich erhalte beim Einklinken auf einem Spieleserver die Fehlermeldung "client.dll mismatch".', '<h1>Ich erhalte beim Einklinken auf einem Spieleserver die Fehlermeldung "client.dll mismatch".</h1>
<hr/>
<p>Diese Fehlermeldung wird angezeigt, wenn die Version der Datei "client.dll" des Clients nicht zu der Servers passt. Wenn Sie Spiele von Drittanbietern spielen (siehe Menü "Spiele" unter "Spiele von Drittanbietern"), sollten Sie sicherstellen, dass Sie immer die neueste Version des entsprechenden Spiels verwenden.</p>
<ul>
<li> <a href="s_game_10_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_10_f', 'Ich erhalte beim Einklinken auf einem Spieleserver die Fehlermeldung "client.dll mismatch".', '<h1>Ich erhalte beim Einklinken auf einem Spieleserver die Fehlermeldung "client.dll mismatch".</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_10_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_game_11', 's_game_11_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_11', 'Ich habe ein Problem mit der Grafikanzeige.', '<h1>Ich habe ein Problem mit der Grafikanzeige.</h1>
<hr/>
<p>Überprüfen Sie, ob Sie die neuesten Treiber für Ihre Grafikkarte haben.</p>
<ul>
<li> <a href="s_game_11_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_11_f', 'Ich habe ein Problem mit der Grafikanzeige.', '<h1>Ich habe ein Problem mit der Grafikanzeige.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_11_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_game_12', 'Ich habe ein anderes Problem mit dem Spiel.', '<h1>Ich habe ein anderes Problem mit dem Spiel.</h1>
<hr/>
<p>Bitte geben Sie uns weitere Informationen zu Ihrem Problem.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_12"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_mail_01', 's_mail_02', 'Ich habe die Bestätigungs-E-Mail nicht erhalten.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_mail_01', 's_mail_03', 'Ich habe die Bestätigungs-E-Mail erhalten, aber der Bestätigungscode funktioniert nicht.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_mail_01', 'Ich habe ein Problem beim Bestätigen meiner E-Mail-Adresse.', '<h1>Ich habe ein Problem beim Bestätigen meiner E-Mail-Adresse.</h1>
<hr/>
<p>Steam muss überprüfen, ob die E-Mail-Adresse Ihres Accounts tatsächlich zu Ihnen gehört. Wenn Sie einen Account anlegen oder Ihre E-Mail-Adresse ändern, schickt Ihnen Steam einen Bestätigungscode an Ihre E-Mail-Adresse. Diesen Code müssen Sie bei Steam eingeben, um die E-Mail-Adresse zu bestätigen.</p>
<ul>
<li> <a href="s_mail_02.php">Ich habe die Bestätigungs-E-Mail nicht erhalten.</a>
<li> <a href="s_mail_03.php">Ich habe die Bestätigungs-E-Mail erhalten, aber der Bestätigungscode funktioniert nicht.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_mail_02', 's_mail_04', 'Ich habe alle Möglichkeiten ausprobiert, aber immer noch keine Bestätigungs-E-Mail erhalten.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_mail_02', 'Ich habe die Bestätigungs-E-Mail nicht erhalten.', '<h1>Ich habe die Bestätigungs-E-Mail nicht erhalten.</h1>
<hr/>
<p>Die Bestätigungs-E-Mail müsste innerhalb von 20 Minuten bei Ihnen eintreffen. Wenn Sie sie noch nicht erhalten haben, können Sie die E-Mail erneut anfordern, indem Sie im Dialogfeld "Einstellungen" auf die Schaltfläche "Kontakt-E-Mail-Adresse überprüfen" klicken.<br/><br/>Wenn die Bestätigungs-E-Mail dann immer noch nicht bei Ihnen eintrifft, versuchen Sie Folgendes:<br/><br/>1. Überprüfen Sie, ob Sie die E-Mail-Adresse korrekt eingegeben haben.<br/><br/>2. Überprüfen Sie, ob die E-Mail durch einen installierten Spam-Filter blockiert wurde und durchsuchen Sie die E-Mails im Spam-Ordner.<br/><br/>3. Möglicherweise blockiert der Spam-Filter Ihres Internetproviders die Bestätigungs-E-Mail. Kontaktieren Sie in diesem Fall Ihren Internetprovider.</p>
<ul>
<li> <a href="s_mail_04.php">Ich habe alle Möglichkeiten ausprobiert, aber immer noch keine Bestätigungs-E-Mail erhalten.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_mail_03', 's_mail_03_f', 'Mein Problem wurde dadurch nicht gelöst.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_mail_03', 'Der Bestätigungscode in der E-Mail funktioniert nicht.', '<h1>Der Bestätigungscode in der E-Mail funktioniert nicht.</h1>
<hr/>
<p>Der Bestätigungscode in der E-Mail dient zur Überprüfung Ihrer E-Mail-Adresse. Er hat nichts mit Ihrem Steam-Passwort oder einem CD-Code zu tun. Überprüfen Sie, ob Sie den Bestätigungscode in das richtige Feld eingegeben haben. Sie finden das entsprechende Feld im Dialogfeld "Einstellungen", wenn Sie auf die Schaltfläche "Kontakt-E-Mail-Adresse überprüfen" klicken.<br/><br/>Überprüfen Sie außerdem, ob Sie den Bestätigungscode richtig eingegeben haben. Am einfachsten ist es, wenn Sie den Code direkt aus der E-Mail kopieren und in das entsprechende Feld einfügen. Achten Sie dabei darauf, dass Sie keine zusätzlichen Leerzeichen oder anderen Text mitkopiert haben.</p>
<ul>
<li> <a href="s_mail_03_f.php">Mein Problem wurde dadurch nicht gelöst.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_mail_03_f', 'Der Bestätigungscode in der E-Mail funktioniert nicht.', '<h1>Der Bestätigungscode in der E-Mail funktioniert nicht.</h1>
<hr/>
<p>Wenn Sie zu diesem Problem weitere Unterstützung benötigen, füllen Sie dieses Formular aus und senden Sie es an uns. Hinweis: Unsere Kundendienstmitarbeiter sind dazu da, Fragen zu beantworten und Probleme zu lösen. Sie sind nicht befugt, die Unternehmensrichtlinien zu ändern.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_03_f"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_mail_04', 'Ich habe die Bestätigungs-E-Mail immer noch nicht erhalten.', '<h1>Ich habe die Bestätigungs-E-Mail immer noch nicht erhalten.</h1>
<hr/>
<p>Geben Sie uns bitte weitere Informationen, damit wir uns um Ihr Problem kümmern können.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_04"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Möchten Sie uns noch etwas mitteilen?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_cd_01', 'Ich habe ein Problem beim Registrieren eines CD-Codes.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_acct_01', 'Ich habe ein Problem mit meinem Steam-Account.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_bill_01', 'Ich habe ein Problem beim Bezahlen mit Kreditkarte.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_vac_01', 'Ich habe ein Problem mit VAC (Valve Anti-Cheat-System) ("Sie wurden wegen früherer Cheat-Versuche ausgeschlossen.")');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_mail_01', 'Ich habe ein Problem beim Bestätigen meiner E-Mail-Adresse.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_game_01', 'Ich habe ein Problem mit einem Spiel.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_main', 's_form_01', 'Ich habe ein anderes Problem.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_main', 'Steam Problembehebung', '<h1>Steam Problembehebung</h1>
<hr/>
<p>Welche Art von Problem haben Sie?</p>
<ul>
<li> <a href="s_cd_01.php">Ich habe ein Problem beim Registrieren eines CD-Codes.</a>
<li> <a href="s_acct_01.php">Ich habe ein Problem mit meinem Steam-Account.</a>
<li> <a href="s_bill_01.php">Ich habe ein Problem beim Bezahlen mit Kreditkarte.</a>
<li> <a href="s_vac_01.php">Ich habe ein Problem mit VAC (Valve Anti-Cheat-System) ("Sie wurden wegen früherer Cheat-Versuche ausgeschlossen.")</a>
<li> <a href="s_mail_01.php">Ich habe ein Problem beim Bestätigen meiner E-Mail-Adresse.</a>
<li> <a href="s_game_01.php">Ich habe ein Problem mit einem Spiel.</a>
<li> <a href="s_form_01.php">Ich habe ein anderes Problem.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('de', 's_vac_01', 's_vac_02', 'Ich möchte ein mögliches Problem mit dem VAC-System melden.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_vac_01', 'Ich habe ein Problem mit dem VAC-System.', '<h1>Ich habe ein Problem mit dem VAC-System.</h1>
<hr/>
<p>Das Valve Anti-Cheat-System (VAC) erkennt automatisch Cheat-Versuche durch Programme oder andere Methoden in Spielen von Valve. Wenn Ihr Account wegen Cheat-Versuchen gesperrt wurde, hat VAC einen Betrugsversuch über Ihren Account während der Verbindung mit einem sicheren (VAC-unterstützten) Server festgestellt.<br/><br/>Wenn VAC feststellt, dass über Ihren Account ein Cheat-Versuch unternommen wurde, werden Sie für ein Jahr von Valve-Spielen über VAC-unterstützte Servern ausgeschlossen. Sie können jedoch weiterhin über nicht-VAC-unterstützte Server spielen.<br/><br/>Wir werden in keinem Fall einen Account freigeben, über den ein Cheat-Versuch unternommen wurde. Selbst wenn jemand anderes Ihren Account widerrechtlich für Cheat-Versuche verwendet hat, sind Sie dafür verantwortlich, dass sich der Benutzer Ihres Accounts an die Cheat-Schutz-Richtlinien von Valve hält.<br/><br/>Im unwahrscheinlichen Fall, dass VAC irrtümlich unschuldige Spieler gesperrt hat, geben wir die betroffenen Accounts automatisch wieder frei.</p>
<ul>
<li> <a href="s_vac_02.php">Ich möchte ein mögliches Problem mit dem VAC-System melden.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('de', 's_vac_02', 'Ich möchte einen möglichen Fehler im VAC-System melden.', '<h1>Ich möchte einen möglichen Fehler im VAC-System melden.</h1>
<hr/>
<p>Verwenden Sie dieses Formular, um mögliche VAC-Fehler zu melden. Wir werten alle Meldungen dieser Art aus, um mögliche Fehler im VAC-System zu erkennen. Hinweis: Im Normalfall beantworten wir die einzelnen Meldungen nicht.</p>
<p><strong><em><span class="maize">Steam kann nur in den folgenden Sprachen personalisierte Unterstützung anbieten: Englisch, Spanisch.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_vac_02"/>
<input name="f_language" type="hidden" value="German"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Ihre E-Mail-Adresse:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Steam-Account-Name:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Ihr Betriebssystem:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_10" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Bitte schildern Sie uns Ihr Problem:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_01', 's_acct_02', 'Non riesco ad accedere al mio profilo di Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_01', 's_acct_03', 'Ho problemi con l''indirizzo e-mail del mio profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_01', 's_acct_04', 'Desidero eliminare il mio profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_01', 's_acct_05', 'Desidero cambiare il nome del mio profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_01', 's_acct_06', 'Il mio profilo è stato rubato.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_01', 's_acct_07', 'Ho un problema diverso con il mio profilo.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_01', 'Ho problemi con il mio profilo di Steam.', '<h1>Ho problemi con il mio profilo di Steam.</h1>
<hr/>
<p>Quale tipo di problema hai?</p>
<ul>
<li> <a href="s_acct_02.php">Non riesco ad accedere al mio profilo di Steam.</a>
<li> <a href="s_acct_03.php">Ho problemi con l''indirizzo e-mail del mio profilo.</a>
<li> <a href="s_acct_04.php">Desidero eliminare il mio profilo.</a>
<li> <a href="s_acct_05.php">Desidero cambiare il nome del mio profilo.</a>
<li> <a href="s_acct_06.php">Il mio profilo è stato rubato.</a>
<li> <a href="s_acct_07.php">Ho un problema diverso con il mio profilo.</a>
</li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_02', 's_acct_10', 'Non ricordo il nome del mio profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_02', 's_acct_11', 'Ricordo il nome del mio profilo, ma ho dimenticato la password.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_02', 's_acct_06', 'Il mio profilo è stato rubato.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_02', 's_acct_12', 'Ho utilizzato gli strumenti per il recupero del profilo, ma non riesco comunque ad accedere.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_02', 'Non riesco ad accedere al mio profilo di Steam.', '<h1>Non riesco ad accedere al mio profilo di Steam.</h1>
<hr/>
<p>Per accedere al tuo profilo di Steam devi conoscere il nome e la password. Se non li ricordi, Steam può aiutarti a recuperare questi dati.</p>
<ul>
<li> <a href="s_acct_10.php">Non ricordo il nome del mio profilo.</a>
<li> <a href="s_acct_11.php">Ricordo il nome del mio profilo, ma ho dimenticato la password.</a>
<li> <a href="s_acct_06.php">Il mio profilo è stato rubato.</a>
<li> <a href="s_acct_12.php">Ho utilizzato gli strumenti per il recupero del profilo, ma non riesco comunque ad accedere.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_03', 's_mail_01', 'Ho problemi di verifica del mio indirizzo e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_03', 's_acct_08', 'Desidero modificare il mio indirizzo e-mail.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_03', 'Ho problemi con l''indirizzo e-mail del mio profilo.', '<h1>Ho problemi con l''indirizzo e-mail del mio profilo.</h1>
<hr/>
<p>Quale tipo di problema hai?</p>
<ul>
<li> <a href="s_mail_01.php">Ho problemi di verifica del mio indirizzo e-mail.</a>
<li> <a href="s_acct_08.php">Desidero modificare il mio indirizzo e-mail.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_04', 's_acct_09', 'Desidero comunque eliminare il mio profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_04', 's_acct_02', 'Necessito di assistenza per accedere al mio profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_04', 's_cd_06', 'Non riesco ad accedere a questo profilo, nonostante vi abbia registrato il mio codice CD. Cosa posso fare?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_04', 'Desidero eliminare il mio profilo di Steam.', '<h1>Desidero eliminare il mio profilo di Steam.</h1>
<hr/>
<p>In generale, non è necessario eliminare il profilo di Steam. Se non vuoi più utilizzare Steam, è sufficiente disinstallarlo dal computer.<br/><br/>Ricorda che eliminando il profilo non libererai i codici CD associati al profilo stesso.</p>
<ul>
<li> <a href="s_acct_09.php">Desidero comunque eliminare il mio profilo.</a>
<li> <a href="s_acct_02.php">Necessito di assistenza per accedere al mio profilo.</a>
<li> <a href="s_cd_06.php">Non riesco ad accedere a questo profilo, nonostante vi abbia registrato il mio codice CD. Cosa posso fare?</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_05', 's_acct_08', 'Desidero modificare il mio indirizzo e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_05', 's_acct_05_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_05', 'Desidero cambiare il nome del mio profilo.', '<h1>Desidero cambiare il nome del mio profilo.</h1>
<hr/>
<p>Al momento non è disponibile una procedura per modificare i nomi dei profili, ma questa funzionalità verrà presto implementata. Puoi comunque modificare il tuo indirizzo e-mail.</p>
<ul>
<li> <a href="s_acct_08.php">Desidero modificare il mio indirizzo e-mail.</a>
<li> <a href="s_acct_05_f.php">Il problema non è stato risolto.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_05_f', 'Desidero cambiare il nome del mio profilo.', '<h1>Desidero cambiare il nome del mio profilo.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_05_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_06', 's_acct_11', 'Come devo procedere per reimpostare la password?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_06', 's_cd_06', 'Desidero inviare tramite posta il mio codice CD per reimpostarlo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_06', 's_acct_06_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_06', 'Il mio profilo di Steam è stato rubato.', '<h1>Il mio profilo di Steam è stato rubato.</h1>
<hr/>
<p>Se ti è stato rubato il profilo di Steam, puoi provare a reimpostare la password del profilo. Sfortunatamente non è possibile recuperare i profili rubati, poiché non esistono metodi che consentono di stabilire chi è il legittimo proprietario del profilo.<br/><br/>Se il codice CD è registrato nel profilo rubato, puoi inviarcelo tramite posta e provvederemo a reimpostarlo.</p>
<ul>
<li> <a href="s_acct_11.php">Come devo procedere per reimpostare la password?</a>
<li> <a href="s_cd_06.php">Desidero inviare tramite posta il mio codice CD per reimpostarlo.</a>
<li> <a href="s_acct_06_f.php">Il problema non è stato risolto.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_06_f', 'Il mio profilo di Steam è stato rubato.', '<h1>Il mio profilo di Steam è stato rubato.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_06_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_07', 'Ho un problema con il profilo che non rientra in quelli elencati in Risoluzione dei problemi.', '<h1>Ho un problema con il profilo che non rientra in quelli elencati in Risoluzione dei problemi.</h1>
<hr/>
<p>Spiegaci il tuo problema.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_07"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_08', 's_acct_08_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_08', 'Desidero modificare il mio indirizzo e-mail.', '<h1>Desidero modificare il mio indirizzo e-mail.</h1>
<hr/>
<p>Per modificare l''indirizzo e-mail in Steam:<br/><br/>1. Apri la finestra di dialogo delle impostazioni, facendo clic con il pulsante destro del mouse sull''icona di Steam della barra delle applicazioni e scegliendo "Impostazioni" oppure premendo il pulsante "Impostazioni" nella pagina di avvio di Steam.<br/>2. Premi il pulsante "Modifica indirizzo e-mail di contatto...</p>
<ul>
<li> <a href="s_acct_08_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_08_f', 'Desidero modificare il mio indirizzo e-mail.', '<h1>Desidero modificare il mio indirizzo e-mail.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_08_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_09', 'Desidero comunque eliminare il mio profilo.', '<h1>Desidero comunque eliminare il mio profilo.</h1>
<hr/>
<p>Per rispondere alla tua richiesta devi fornirci alcune informazioni.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_09"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Password di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_9" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Altre informazioni da comunicare:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_10', 's_acct_10_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_10', 'Non ricordo il mio nome di profilo.', '<h1>Non ricordo il mio nome di profilo.</h1>
<hr/>
<p>In molti casi il nome del profilo di Steam è uguale all''indirizzo e-mail. Oltre a provare a utilizzare l''indirizzo e-mail corrente, prova eventuali indirizzi precedenti che potresti aver usato per la creazione del profilo.<br/><br/>Se non riesci a risalire al nome del profilo, Steam può aiutarti a recuperarlo. Se ricordi l''indirizzo e-mail che hai utilizzato per la creazione del profilo o un codice CD registrato al suo interno, Steam ti invierà tramite e-mail il nome del profilo:<br/><br/>1. Premi il pulsante "Recupera profilo perso..." della schermata di accesso<br/><br/>2. Scegli "Non conosco il mio nome di profilo" e premi "Avanti"<br/><br/>3. Seleziona l''opzione corretta dalla schermata successiva e premi "Avanti"<br/><br/>4. Immetti le informazioni richieste (l''indirizzo e-mail o il codice del CD), quindi premi "Avanti"<br/><br/>Steam ti invierà tramite e-mail il nome di profilo entro 20 minuti.<br/><br/>Se non ricordi l''indirizzo e-mail che hai utilizzato per creare il profilo né il codice CD registrato nel profilo, non possiamo aiutarti a recuperare il tuo profilo.</p>
<ul>
<li> <a href="s_acct_10_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_10_f', 'Non ricordo il mio nome di profilo.', '<h1>Non ricordo il mio nome di profilo.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_10_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_11', 's_cd_06', 'Non riesco a sbloccare il mio profilo, ma il codice CD è registrato nel profilo. Come posso recuperarlo?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_11', 's_acct_11_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_11', 'Ricordo il nome del mio profilo, ma ho dimenticato la password.', '<h1>Ricordo il nome del mio profilo, ma ho dimenticato la password.</h1>
<hr/>
<p>Se hai perso la password, Steam ti può aiutare a recuperarla.<br/><br/>1. Premi il pulsante "Recupera profilo perso..." della schermata di accesso<br/><br/>2. Scegli "Conosco il mio nome di profilo" e premi "Avanti"<br/><br/>3. Immetti il nome di profilo e premi "Avanti"<br/><br/>4. Steam ti invierà un codice di verifica e la domanda segreta che hai scelto durante la creazione del profilo. Riceverai questo messaggio entro 20 minuti.<br/><br/>5. Quando ricevi il messaggio, immetti il codice di verifica e RISPONDI alla domanda segreta.<br/><br/>Se non ricordi la risposta alla domanda segreta o se non hai più accesso all''indirizzo e-mail associato al tuo profilo, non sarà possibile sbloccarlo.</p>
<ul>
<li> <a href="s_cd_06.php">Non riesco a sbloccare il mio profilo, ma il codice CD è registrato nel profilo. Come posso recuperarlo?</a>
<li> <a href="s_acct_11_f.php">Il problema non è stato risolto.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_11_f', 'Ricordo il nome del mio profilo, ma ho dimenticato la password.', '<h1>Ricordo il nome del mio profilo, ma ho dimenticato la password.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_11_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_12', 's_acct_10', 'Desidero provare a recuperare il mio nome di profilo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_12', 's_acct_11', 'Desidero provare a recuperare la mia password.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_12', 's_cd_06', 'Non riesco a sbloccare il mio profilo, ma il codice CD è registrato nel profilo. Come posso recuperarlo?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_acct_12', 's_acct_12_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_12', 'Ho provato tutte le procedure, ma non riesco comunque ad accedere al mio profilo.', '<h1>Ho provato tutte le procedure, ma non riesco comunque ad accedere al mio profilo.</h1>
<hr/>
<p>Se non riesci ad accedere al tuo profilo nemmeno dopo aver provato a recuperare il nome e la password, non è possibile recuperare il tuo profilo.</p>
<ul>
<li> <a href="s_acct_10.php">Desidero provare a recuperare il mio nome di profilo.</a>
<li> <a href="s_acct_11.php">Desidero provare a recuperare la mia password.</a>
<li> <a href="s_cd_06.php">Non riesco a sbloccare il mio profilo, ma il codice CD è registrato nel profilo. Come posso recuperarlo?</a>
<li> <a href="s_acct_12_f.php">Il problema non è stato risolto.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_acct_12_f', 'Ho provato tutte le procedure, ma non riesco comunque ad accedere al mio profilo.', '<h1>Ho provato tutte le procedure, ma non riesco comunque ad accedere al mio profilo.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_12_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_bill_02', 'Ho una domanda generica in merito a Steam e alle carte di credito.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_bill_03', 'È possibile ottenere il rimborso di giochi acquistati tramite Steam?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_bill_04', 'L''acquisto è stato respinto, ma la mia banca mi ha informato che l''importo è stato addebitato sulla carta di credito.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_bill_05', 'I miei dati di fatturazione contengono caratteri non latini.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_bill_06', 'Ho acquistato un gioco che sono riuscito a utilizzare per un breve periodo, ma ora Steam mi richiede di acquistarlo nuovamente.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_mail_01', 'Steam non mi consente di acquistare un gioco perché non ho verificato l''indirizzo e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_01', 's_bill_07', 'Ho un altro tipo di problema relativo alla carta di credito.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_01', 'Ho problemi con l''acquisto tramite carta di credito.', '<h1>Ho problemi con l''acquisto tramite carta di credito.</h1>
<hr/>
<p>Quale tipo di problema hai?</p>
<ul>
<li> <a href="s_bill_02.php">Ho una domanda generica in merito a Steam e alle carte di credito.</a>
<li> <a href="s_bill_03.php">È possibile ottenere il rimborso di giochi acquistati tramite Steam?</a>
<li> <a href="s_bill_04.php">L''acquisto è stato respinto, ma la mia banca mi ha informato che l''importo è stato addebitato sulla carta di credito.</a>
<li> <a href="s_bill_05.php">I miei dati di fatturazione contengono caratteri non latini.</a>
<li> <a href="s_bill_06.php">Ho acquistato un gioco che sono riuscito a utilizzare per un breve periodo, ma ora Steam mi richiede di acquistarlo nuovamente.</a>
<li> <a href="s_mail_01.php">Steam non mi consente di acquistare un gioco perché non ho verificato l''indirizzo e-mail.</a>
<li> <a href="s_bill_07.php">Ho un altro tipo di problema relativo alla carta di credito.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_02', 's_bill_02_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_02', 'Informazioni generali sugli acquisti con carta di credito', '<h1>Informazioni generali sugli acquisti con carta di credito</h1>
<hr/>
<p><b>Steam garantisce la sicurezza dei dati delle carte di credito?</b> Sì, tutti i dati di fatturazione sono cifrati sia per la trasmissione che per la memorizzazione. Il codice di sicurezza (CVV2) viene memorizzato soltanto fino a quando l''importo non viene addebitato e viene quindi cancellato.<br/><br/><b>Riceverò una copia fisica del gioco che ho acquistato tramite Steam?</b> Se hai ordinato il gioco tramite Steam, non riceverai un CD né un codice CD. Non ne avrai bisogno! Dopo aver completato la procedura di acquisto tramite Steam, il gioco sarà sempre accessibile tramite il tuo profilo. Steam provvederà all''installazione e all''aggiornamento su qualsiasi computer tu utilizzi per accedere al tuo profilo. Ricorda che potrai accedere al tuo profilo di Steam e giocare soltanto da un computer alla volta.<br/><br/><b>Posso utilizzare una carta American Express (o di altro tipo) per acquistare un gioco tramite Steam?</b> No, Steam accetta soltanto Visa e MasterCard.</p>
<ul>
<li> <a href="s_bill_02_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_02_f', 'Informazioni generali sugli acquisti con carta di credito', '<h1>Informazioni generali sugli acquisti con carta di credito</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_02_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_03', 's_bill_03_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_03', 'È possibile ottenere il rimborso di giochi acquistati tramite Steam?', '<h1>È possibile ottenere il rimborso di giochi acquistati tramite Steam?</h1>
<hr/>
<p>Non è possibile rimborsare i giochi acquistati online.</p>
<ul>
<li> <a href="s_bill_03_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_03_f', 'È possibile ottenere il rimborso di giochi acquistati tramite Steam?', '<h1>È possibile ottenere il rimborso di giochi acquistati tramite Steam?</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_03_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_04', 's_bill_04_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_04', 'Steam ha respinto il mio acquisto tramite carta di credito, ma la mia banca mi ha informato che l''importo è stato comunque addebitato.', '<h1>Steam ha respinto il mio acquisto tramite carta di credito, ma la mia banca mi ha informato che l''importo è stato comunque addebitato.</h1>
<hr/>
<p>A seconda delle procedure adottate dalla società che ha erogato la carta di credito, anche se il tentativo di acquisto è stato respinto, sul conto potrebbe comunque comparire una transazione temporanea. Questa transazione NON comporta l''effettivo addebito della somma e la società che ha erogato la carta provvederà a cancellarla dal conto entro pochi giorni. Ti assicuriamo che la somma non verrà addebitata sulla tua carta di credito in caso di rifiuto dell''acquisto.</p>
<ul>
<li> <a href="s_bill_04_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_04_f', 'Steam ha respinto il mio acquisto tramite carta di credito, ma la mia banca mi ha informato che l''importo è stato comunque addebitato.', '<h1>Steam ha respinto il mio acquisto tramite carta di credito, ma la mia banca mi ha informato che l''importo è stato comunque addebitato.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_04_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_05', 's_bill_05_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_05', 'I miei dati di fatturazione contengono caratteri non latini.', '<h1>I miei dati di fatturazione contengono caratteri non latini.</h1>
<hr/>
<p>Utilizza il carattere latino più simile.</p>
<ul>
<li> <a href="s_bill_05_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_05_f', 'I miei dati di fatturazione contengono caratteri non latini.', '<h1>I miei dati di fatturazione contengono caratteri non latini.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_05_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_bill_06', 's_bill_06_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_06', 'Ho acquistato un gioco che sono riuscito a utilizzare per un breve periodo, ma ora Steam mi richiede di acquistarlo nuovamente.', '<h1>Ho acquistato un gioco che sono riuscito a utilizzare per un breve periodo, ma ora Steam mi richiede di acquistarlo nuovamente.</h1>
<hr/>
<p>Mentre Steam verifica l''autorizzazione al pagamento tramite carta di credito, hai la possibilità di utilizzare il gioco. Se l''autorizzazione viene respinta, Steam rimuove il gioco dall''elenco "I miei giochi". Al successivo tentativo di avviare il gioco, il sistema ti chiederà se desideri acquistarlo.</p>
<ul>
<li> <a href="s_bill_06_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_06_f', 'Ho acquistato un gioco che sono riuscito a utilizzare per un breve periodo, ma ora Steam mi richiede di acquistarlo nuovamente.', '<h1>Ho acquistato un gioco che sono riuscito a utilizzare per un breve periodo, ma ora Steam mi richiede di acquistarlo nuovamente.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_06_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_bill_07', 'Ho un problema di fatturazione che non rientra fra quelli di Risoluzione problemi.', '<h1>Ho un problema di fatturazione che non rientra fra quelli di Risoluzione problemi.</h1>
<hr/>
<p>Spiegaci il problema.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_07"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_01', 's_cd_02', 'Ho un codice CD valido ma quando provo a effettuarne la registrazione, Steam segnala che è già in uso.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_01', 's_cd_03', 'Ho una copia del gioco ma non riesco a trovare il codice CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_01', 's_cd_04', 'Non so cosa sia un codice CD o non ho il codice CD.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_01', 'Ho problemi a registrare il codice CD.', '<h1>Ho problemi a registrare il codice CD.</h1>
<hr/>
<p>Quale tipo di problema hai?</p>
<ul>
<li> <a href="s_cd_02.php">Ho un codice CD valido ma quando provo a effettuarne la registrazione, Steam segnala che è già in uso.</a>
<li> <a href="s_cd_03.php">Ho una copia del gioco ma non riesco a trovare il codice CD.</a>
<li> <a href="s_cd_04.php">Non so cosa sia un codice CD o non ho il codice CD.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_02', 's_cd_05', 'Ho già utilizzato questo codice CD su Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_02', 's_cd_07', 'Ho questo codice CD da un po'' di tempo, ma non l''ho mai utilizzato su Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_02', 's_cd_08', 'Ho ottenuto questo codice CD da un gioco che ho acquistato di seconda mano.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_02', 's_cd_09', 'Ho ottenuto questo codice CD da un amico o da un sito Web.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_02', 's_cd_10', 'Questo codice CD è stampato su un gioco che ho appena acquistato.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_02', 'Quando provo a registrare il codice CD, Steam segnala che è già in uso.', '<h1>Quando provo a registrare il codice CD, Steam segnala che è già in uso.</h1>
<hr/>
<p>Questo messaggio di errore indica che un altro utente ha registrato il tuo codice CD utilizzando un profilo di Steam diverso.</p>
<ul>
<li> <a href="s_cd_05.php">Ho già utilizzato questo codice CD su Steam.</a>
<li> <a href="s_cd_07.php">Ho questo codice CD da un po'' di tempo, ma non l''ho mai utilizzato su Steam.</a>
<li> <a href="s_cd_08.php">Ho ottenuto questo codice CD da un gioco che ho acquistato di seconda mano.</a>
<li> <a href="s_cd_09.php">Ho ottenuto questo codice CD da un amico o da un sito Web.</a>
<li> <a href="s_cd_10.php">Questo codice CD è stampato su un gioco che ho appena acquistato.</a>
</li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_03', 's_cd_03_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_03', 'Possiedo una copia del gioco ma non riesco a trovare il codice CD.', '<h1>Possiedo una copia del gioco ma non riesco a trovare il codice CD.</h1>
<hr/>
<p>Il codice CD è un numero di serie univoco che identifica la tua copia del gioco. Di solito è stampato sulla confezione del CD o sulla copertina del manuale del gioco.<br/><br/>Se non trovi più il tuo codice CD, non potrai giocare con Steam, a meno che tu non acquisti una nuova copia.</p>
<ul>
<li> <a href="s_cd_03_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_03_f', 'Possiedo una copia del gioco ma non riesco a trovare il codice CD.', '<h1>Possiedo una copia del gioco ma non riesco a trovare il codice CD.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_03_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_04', 's_cd_04_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_04', 'Non ho il codice CD o non so cosa sia un codice CD.', '<h1>Non ho il codice CD o non so cosa sia un codice CD.</h1>
<hr/>
<p>Steam è gratuito, ma per giocare è necessario acquistare i giochi. Puoi acquistarli giochi presso il tuo rivenditore di fiducia e riceverai anche il codice CD che devi utilizzare per giocare con Steam. Il codice CD è un numero di serie di 13, 20 o 25 cifre stampato sulla confezione del CD o nel manuale.</p>
<ul>
<li> <a href="s_cd_04_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_04_f', 'Non ho il codice CD o non so cosa sia un codice CD.', '<h1>Non ho il codice CD o non so cosa sia un codice CD.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_04_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="action" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_05', 's_acct_02', 'Necessito di assistenza per accedere al profilo in cui ho registrato il mio codice CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_05', 's_cd_06', 'Ho richiesto assistenza per accedere al mio vecchio profilo, ma l''accesso non è riuscito. Quali altre possibilità ci sono?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_05', 'Ho già utilizzato questo codice CD con un altro profilo di Steam.', '<h1>Ho già utilizzato questo codice CD con un altro profilo di Steam.</h1>
<hr/>
<p>È possibile utilizzare il codice CD con un solo profilo di Steam. Se hai già registrato questo codice CD in un altro profilo di Steam, per giocare dovrai utilizzare lo stesso profilo. Puoi utilizzare lo stesso profilo di Steam su vari computer (uno alla volta).</p>
<ul>
<li> <a href="s_acct_02.php">Necessito di assistenza per accedere al profilo in cui ho registrato il mio codice CD.</a>
<li> <a href="s_cd_06.php">Ho richiesto assistenza per accedere al mio vecchio profilo, ma l''accesso non è riuscito. Quali altre possibilità ci sono?</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_06', 's_cd_06_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_06', 'Ho tentato tutte le altre opzioni, ma non mi è stato possibile registrare il mio codice CD.', '<h1>Ho tentato tutte le altre opzioni, ma non mi è stato possibile registrare il mio codice CD.</h1>
<hr/>
<p>Se tutte le altre procedure non risolvono il problema, puoi inviare tramite posta il tuo codice CD e provvederemo a reimpostarlo. Si tratta di un processo lento e potenzialmente costoso e quindi ti consigliamo di procedere in questo modo solo se non ci sono altre possibilità.<br/><br/>Ricorda che quando reimpostiamo il tuo codice CD, lo eliminiamo dal profilo in cui lo hai registrato. Inoltre non è possibile reimpostare i codici CD che sono stati bloccati tramite il sistema VAC.<br/><br/>Per richiedere la reimpostazione del codice CD, inviaci tramite posta (non elettronica):<br/>- Il codice CD originale stampato (cioè la confezione del CD o la copertina di cartone su cui è stampato il codice e non l''intera confezione o il CD stesso)<br/>- Il tuo indirizzo e-mail<br/>- Il profilo di Steam in cui vuoi registrare il codice CD<br/><br/>Invia il pacco a:<br/>CD key reset<br/>Valve Software<br/>PO Box 1688<br/>Bellevue WA 98009<br/>USA<br/><br/>Non ci è possibile restituire il materiale inviato tramite posta.</p>
<ul>
<li> <a href="s_cd_06_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_06_f', 'Ho tentato tutte le altre opzioni, ma non mi è stato possibile registrare il mio codice CD.', '<h1>Ho tentato tutte le altre opzioni, ma non mi è stato possibile registrare il mio codice CD.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_06_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_07', 's_cd_06', 'Come devo procedere per inviare il codice CD tramite posta?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_07', 's_cd_07_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_07', 'Ho questo codice CD da un po'' di tempo, ma non l''ho mai utilizzato su Steam.', '<h1>Ho questo codice CD da un po'' di tempo, ma non l''ho mai utilizzato su Steam.</h1>
<hr/>
<p>Se hai la certezza di non aver mai utilizzato questo codice su Steam, probabilmente il codice è utilizzato da un''altra persona. Questa condizione si verifica se qualcuno ha copiato il tuo codice CD o se un virus lo ha sottratto dal tuo computer.<br/><br/>In questo caso puoi inviarci il tuo codice CD tramite posta e provvederemo a reimpostarlo.</p>
<ul>
<li> <a href="s_cd_06.php">Come devo procedere per inviare il codice CD tramite posta?</a>
<li> <a href="s_cd_07_f.php">Il problema non è stato risolto.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_07_f', 'Ho questo codice CD da un po'' di tempo, ma non l''ho mai utilizzato su Steam.', '<h1>Ho questo codice CD da un po'' di tempo, ma non l''ho mai utilizzato su Steam.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_07_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_08', 's_cd_06', 'Come devo procedere per inviare il codice CD tramite posta?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_08', 's_cd_08_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_08', 'Ho ottenuto il codice CD da un gioco che ho acquistato di seconda mano.', '<h1>Ho ottenuto il codice CD da un gioco che ho acquistato di seconda mano.</h1>
<hr/>
<p>Chi ti ha venduto il gioco ha probabilmente già registrato questo codice CD.<br/><br/>In questo caso puoi inviarci il tuo codice CD tramite posta e provvederemo a reimpostarlo.</p>
<ul>
<li> <a href="s_cd_06.php">Come devo procedere per inviare il codice CD tramite posta?</a>
<li> <a href="s_cd_08_f.php">Il problema non è stato risolto.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_08_f', 'Ho ottenuto il codice CD da un gioco che ho acquistato di seconda mano.', '<h1>Ho ottenuto il codice CD da un gioco che ho acquistato di seconda mano.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_08_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_09', 's_cd_09_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_09', 'Ho ottenuto questo codice CD da un amico o tramite Internet.', '<h1>Ho ottenuto questo codice CD da un amico o tramite Internet.</h1>
<hr/>
<p>Ciascun codice CD può essere utilizzato una sola volta. Devi acquistare una copia del gioco.</p>
<ul>
<li> <a href="s_cd_09_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_09_f', 'Ho ottenuto questo codice CD da un amico o tramite Internet.', '<h1>Ho ottenuto questo codice CD da un amico o tramite Internet.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_09_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_cd_10', 's_cd_10_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_10', 'Ho appena acquistato questo gioco e non ho mai utilizzato il codice CD su Steam.', '<h1>Ho appena acquistato questo gioco e non ho mai utilizzato il codice CD su Steam.</h1>
<hr/>
<p>Esiste la possibilità che il codice CD fornito con il gioco sia stato stampato due volte per errore. Per risolvere il problema, contatta Sierra.<br/><br/>Invia a Hien un''immagine in formato JPG del CD, il codice CD e la ricevuta di acquisto.<br/><br/>Contatta <a href="mailto:halflifekeys@vugames.com">halflifekeys@vugames.com</a></p>
<ul>
<li> <a href="s_cd_10_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_cd_10_f', 'Ho appena acquistato questo gioco e non ho mai utilizzato il codice CD su Steam.', '<h1>Ho appena acquistato questo gioco e non ho mai utilizzato il codice CD su Steam.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_10_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Codice CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_form_01', 'Invio di richieste di assistenza', '<h1>Invio di richieste di assistenza</h1>
<hr/>
<p>In caso di problemi non contemplati da questo sistema di risoluzione dei problemi, puoi utilizzare questa pagina per inviare una richiesta di assistenza.<br/><br/>Ricorda che se il problema rientra fra quelli presenti in Risoluzione dei problemi, utilizzando questo sistema riceverai una risposta più rapida e precisa.<br/><br/>Per poterti aiutare è necessario che tu ci fornisca alcune informazioni. Ti preghiamo di inviarci indicazioni specifiche e di includere il testo esatto dei messaggi di errore che vengono visualizzati.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_form_01"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_02', 'Viene visualizzato l''errore "bad auth server" (server di autenticazione errato).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_03', 'Il gioco è lento (il tempo di risposta è lento).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_04', 'Nel corso del gioco si verificano dei blocchi o delle interruzioni.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_05', 'Ho modificato la risoluzione scegliendo un''impostazione che il mio monitor non visualizza e non riesco a ripristinare quella precedente.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_06', 'Le funzionalità vocali del gioco non funzionano correttamente.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_07', 'Ho un problema con il microfono.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_08', 'Manca un file .wad del gioco quando carico una mappa.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_09', 'Non riesco a utilizzare i modelli con visualizzazione da destra.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_10', 'Appare l''errore "client.dll mismatch" (client.dll non corrispondente) quando mi connetto a un server di gioco.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_11', 'Ho problemi con il monitor.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_01', 's_game_12', 'Ho un problema diverso con il gioco.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_01', 'Ho problemi con un gioco.', '<h1>Ho problemi con un gioco.</h1>
<hr/>
<p>Quale tipo di problema hai?</p>
<ul>
<li> <a href="s_game_02.php">Viene visualizzato l''errore "bad auth server" (server di autenticazione errato).</a>
<li> <a href="s_game_03.php">Il gioco è lento (il tempo di risposta è lento).</a>
<li> <a href="s_game_04.php">Nel corso del gioco si verificano dei blocchi o delle interruzioni.</a>
<li> <a href="s_game_05.php">Ho modificato la risoluzione scegliendo un''impostazione che il mio monitor non visualizza e non riesco a ripristinare quella precedente.</a>
<li> <a href="s_game_06.php">Le funzionalità vocali del gioco non funzionano correttamente.</a>
<li> <a href="s_game_07.php">Ho un problema con il microfono.</a>
<li> <a href="s_game_08.php">Manca un file .wad del gioco quando carico una mappa.</a>
<li> <a href="s_game_09.php">Non riesco a utilizzare i modelli con visualizzazione da destra.</a>
<li> <a href="s_game_10.php">Appare l''errore "client.dll mismatch" (client.dll non corrispondente) quando mi connetto a un server di gioco.</a>
<li> <a href="s_game_11.php">Ho problemi con il monitor.</a>
<li> <a href="s_game_12.php">Ho un problema diverso con il gioco.</a>
</li></li></li></li></li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_02', 's_game_02_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_02', 'Viene visualizzato l''errore "bad auth server" (server di autenticazione errato).', '<h1>Viene visualizzato l''errore "bad auth server" (server di autenticazione errato).</h1>
<hr/>
<p>Prova a uscire da Steam e a riconnetterti. Fai clic con il pulsante destro del mouse sull''icona di Steam della barra delle applicazioni e scegli l''opzione "Esci e disconnettiti".<br/><br/>Nota: quando accederai di nuovo a Steam dovrai immettere la password del profilo.</p>
<ul>
<li> <a href="s_game_02_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_02_f', 'Viene visualizzato l''errore "bad auth server" (server di autenticazione errato).', '<h1>Viene visualizzato l''errore "bad auth server" (server di autenticazione errato).</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_02_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_03', 's_game_03_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_03', 'Il gioco è lento (il tempo di risposta è lento).', '<h1>Il gioco è lento (il tempo di risposta è lento).</h1>
<hr/>
<p>Verifica di aver selezionato il valore corretto in "Velocità connessione Internet". Fai clic con il pulsante destro del mouse sull''icona di Steam della barra delle applicazioni, scegli "Impostazioni", quindi fai clic sulla scheda "Internet".</p>
<ul>
<li> <a href="s_game_03_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_03_f', 'Il gioco è lento (il tempo di risposta è lento).', '<h1>Il gioco è lento (il tempo di risposta è lento).</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_03_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_04', 's_game_04_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_04', 'Nel corso del gioco si verificano dei blocchi o delle interruzioni.', '<h1>Nel corso del gioco si verificano dei blocchi o delle interruzioni.</h1>
<hr/>
<p>Inviaci un elenco dell''hardware del tuo sistema, il file "steam.log" presente nella directory in cui ha installato Steam e tutti gli eventuali file della directory "errorlogs".<br/><br/>Puoi inviare i file all''indirizzo e-mail bugreport@steampowered.com.</p>
<ul>
<li> <a href="s_game_04_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_04_f', 'Nel corso del gioco si verificano dei blocchi o delle interruzioni.', '<h1>Nel corso del gioco si verificano dei blocchi o delle interruzioni.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_04_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_05', 's_game_05_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_05', 'Ho modificato la risoluzione scegliendo un''impostazione che il mio monitor non visualizza e non riesco a ripristinare quella precedente.', '<h1>Ho modificato la risoluzione scegliendo un''impostazione che il mio monitor non visualizza e non riesco a ripristinare quella precedente.</h1>
<hr/>
<p>Per eseguire il gioco con una risoluzione diversa, puoi aggiungere "-w <larghezza> -h <altezza>" nella riga di comando utilizzata all''avvio del gioco. Fai clic con il pulsante destro del mouse sull''elenco "Giochi", scegli "Proprietà", quindi "Opzioni di avvio" per immettere i parametri della riga di comando.<br/><br/>Ad esempio: -w 1024 -h 768<br/><br/>Per eseguire il gioco con una diversa modalità di visualizzazione, puoi aggiungere "-soft" per l''avvio nella modalità Software, "-gl" per la modalità OpenGL o "-d3d" per la modalità Direct3D.<br/><br/>Una volta che il gioco funzioni correttamente, potrai eliminare queste impostazioni.</altezza></larghezza></p>
<ul>
<li> <a href="s_game_05_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_05_f', 'Ho modificato la risoluzione scegliendo un''impostazione che il mio monitor non visualizza e non riesco a ripristinare quella precedente.', '<h1>Ho modificato la risoluzione scegliendo un''impostazione che il mio monitor non visualizza e non riesco a ripristinare quella precedente.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_05_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_06', 's_game_06_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_06', 'Le funzionalità vocali del gioco non funzionano correttamente.', '<h1>Le funzionalità vocali del gioco non funzionano correttamente.</h1>
<hr/>
<p>Prova ad avviare il gioco scrivendo "+voice_dsound 0" nella riga di comando e verifica le eventuali differenze. Fai clic con il pulsante destro del mouse sull''elenco "Giochi", scegli "Proprietà", quindi "Opzioni di avvio" per immettere i parametri della riga di comando.</p>
<ul>
<li> <a href="s_game_06_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_06_f', 'Le funzionalità vocali del gioco non funzionano correttamente.', '<h1>Le funzionalità vocali del gioco non funzionano correttamente.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_06_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_07', 's_game_07_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_07', 'Ho un problema con il microfono.', '<h1>Ho un problema con il microfono.</h1>
<hr/>
<p>Puoi modificare le impostazioni del microfono utilizzando la scheda Voce di Opzioni del menu principale mentre stai giocando. Puoi inoltre provare se il microfono funziona durante il gioco digitando "voice_loopback 1" sulla console. Per accedere alla console durante il gioco, premi il tasto "~". Dovresti riuscire a sentire la tua voce impostando voice_loopback su 1.<br/><br/>Prova anche ad avviare il gioco digitando "+voice_dsound 0" nella riga di comando e verifica le eventuali differenze. Fai clic con il pulsante destro del mouse sull''elenco "Giochi", scegli "Proprietà", quindi "Opzioni di avvio" per immettere i parametri della riga di comando.</p>
<ul>
<li> <a href="s_game_07_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_07_f', 'Ho un problema con il microfono.', '<h1>Ho un problema con il microfono.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_07_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_08', 's_game_08_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_08', 'Manca un file .wad del gioco quando carico una mappa.', '<h1>Manca un file .wad del gioco quando carico una mappa.</h1>
<hr/>
<p>I file .wad vengono utilizzati per memorizzare le texture delle mappe. Se manca il file .wad di una mappa personalizzata che hai installato, la mappa non si carica. Dovresti riuscire a trovare il file della mappa da scaricare eseguendo una rapida ricerca su Internet. Una volta trovato il file .wad, salvalo nella cartella principale del gioco (ad es. <installazione steam="">\SteamApps\<nome di="" profilo="">\counter-strike\cstrike).</nome></installazione></p>
<ul>
<li> <a href="s_game_08_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_08_f', 'Manca un file .wad del gioco quando carico una mappa.', '<h1>Manca un file .wad del gioco quando carico una mappa.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_08_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_09', 's_game_09_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_09', 'Non riesco a utilizzare i modelli con visualizzazione da destra.', '<h1>Non riesco a utilizzare i modelli con visualizzazione da destra.</h1>
<hr/>
<p>Verifica che il gioco non sia in esecuzione nella modalità "Software" (modalità video). La modalità software non supporta i modelli con visualizzazione da destra.</p>
<ul>
<li> <a href="s_game_09_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_09_f', 'Non riesco a utilizzare i modelli con visualizzazione da destra.', '<h1>Non riesco a utilizzare i modelli con visualizzazione da destra.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_09_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_10', 's_game_10_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_10', 'Appare l''errore "client.dll mismatch" (client.dll non corrispondente) quando mi connetto a un server di gioco.', '<h1>Appare l''errore "client.dll mismatch" (client.dll non corrispondente) quando mi connetto a un server di gioco.</h1>
<hr/>
<p>Questo errore si verifica quando la versione client del file "client.dll" non corrisponde alla versione utilizzata dal server. Se si sta utilizzando un gioco di altre marche (elencato in "Giochi" sotto la voce "Altri giochi"), verificare di disporre dell''ultima versione.</p>
<ul>
<li> <a href="s_game_10_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_10_f', 'Appare l''errore "client.dll mismatch" (client.dll non corrispondente) quando mi connetto a un server di gioco.', '<h1>Appare l''errore "client.dll mismatch" (client.dll non corrispondente) quando mi connetto a un server di gioco.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_10_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_game_11', 's_game_11_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_11', 'Ho problemi con il monitor.', '<h1>Ho problemi con il monitor.</h1>
<hr/>
<p>Verifica attentamente di aver installato i driver video più recenti della tua scheda video.</p>
<ul>
<li> <a href="s_game_11_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_11_f', 'Ho problemi con il monitor.', '<h1>Ho problemi con il monitor.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_11_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_game_12', 'Ho un problema diverso con il gioco.', '<h1>Ho un problema diverso con il gioco.</h1>
<hr/>
<p>Inviaci informazioni specifiche sul problema.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_12"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_mail_01', 's_mail_02', 'Non ho ricevuto il messaggio e-mail di verifica.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_mail_01', 's_mail_03', 'Ho ricevuto il messaggio e-mail di verifica, ma il codice di verifica non funziona.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_mail_01', 'Ho problemi di verifica del mio indirizzo e-mail.', '<h1>Ho problemi di verifica del mio indirizzo e-mail.</h1>
<hr/>
<p>Steam richiede che tu verifichi di essere il legittimo proprietario dell''indirizzo e-mail utilizzato per il profilo. Quando crei il profilo o modifichi l''indirizzo e-mail, Steam ti invia tramite e-mail un codice di verifica. Per verificare l''indirizzo e-mail, devi immettere questo codice in Steam.</p>
<ul>
<li> <a href="s_mail_02.php">Non ho ricevuto il messaggio e-mail di verifica.</a>
<li> <a href="s_mail_03.php">Ho ricevuto il messaggio e-mail di verifica, ma il codice di verifica non funziona.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_mail_02', 's_mail_04', 'Ho seguito tutti i suggerimenti, ma non ho ancora ricevuto il messaggio e-mail di verifica.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_mail_02', 'Non ho ricevuto il messaggio e-mail di verifica.', '<h1>Non ho ricevuto il messaggio e-mail di verifica.</h1>
<hr/>
<p>Il messaggio e-mail di verifica dovrebbe essere recapitato entro 20 minuti. Se non lo hai ancora ricevuto, fai di nuovo clic sul pulsante "Verifica indirizzo e-mail..." della finestra di dialogo delle impostazioni.<br/><br/>Se anche in questo caso non ricevi il messaggio e-mail di verifica, adotta le seguenti procedure:<br/><br/>1. Controlla che il tuo indirizzo e-mail sia scritto correttamente.<br/><br/>2. È possibile che il tuo software che filtra i messaggi di posta indesiderata blocchi il messaggio e-mail. Prova a verificare nella cartella della posta indesiderata.<br/><br/>3. È possibile che il filtro della posta indesiderata del tuo provider di servizi Internet (ISP) blocchi il messaggio di verifica. Prova a contattare il tuo ISP.</p>
<ul>
<li> <a href="s_mail_04.php">Ho seguito tutti i suggerimenti, ma non ho ancora ricevuto il messaggio e-mail di verifica.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_mail_03', 's_mail_03_f', 'Il problema non è stato risolto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_mail_03', 'Il codice di verifica ricevuto nel messaggio e-mail non funziona.', '<h1>Il codice di verifica ricevuto nel messaggio e-mail non funziona.</h1>
<hr/>
<p>Il codice di verifica che ricevi nel messaggio e-mail serve a verificare che l''indirizzo e-mail sia corretto. Questo codice è diverso dalla password di Steam e dal codice CD. Accertati di immettere il codice di verifica nella posizione corretta, premendo il pulsante "Verifica indirizzo e-mail..." nella finestra di dialogo delle impostazioni.<br/><br/>Assicurati inoltre di aver digitato il codice in maniera corretta. Ti suggeriamo di copiare e incollare il codice direttamente dal messaggio e-mail nella finestra di dialogo di convalida, accertandoti di non includere spazi supplementari o altro testo all''inizio o alla fine del codice.</p>
<ul>
<li> <a href="s_mail_03_f.php">Il problema non è stato risolto.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_mail_03_f', 'Il codice di verifica ricevuto nel messaggio e-mail non funziona.', '<h1>Il codice di verifica ricevuto nel messaggio e-mail non funziona.</h1>
<hr/>
<p>Per richiedere ulteriore assistenza relativamente a questo problema, compila e invia questo modulo. Ricorda che il nostro personale di assistenza è a tua disposizione per rispondere alle domande e aiutarti in situazioni particolari, ma non è autorizzato a modificare le nostre procedure.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_03_f"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_mail_04', 'Non ho ancora ricevuto il messaggio e-mail di verifica.', '<h1>Non ho ancora ricevuto il messaggio e-mail di verifica.</h1>
<hr/>
<p>Ti chiediamo di fornirci alcune informazioni e analizzeremo il problema.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_04"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Altre informazioni da comunicare:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_cd_01', 'Ho problemi a registrare il codice CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_acct_01', 'Ho problemi con il mio profilo di Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_bill_01', 'Ho problemi con l''acquisto tramite carta di credito.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_vac_01', 'Ho problemi con il sistema VAC (Valve Anti-Cheat-System, sistema anti-trucchi di Valve) ("Ti è stato impedito l''accesso a causa di precedenti violazioni.")');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_mail_01', 'Ho problemi di verifica del mio indirizzo e-mail.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_game_01', 'Ho problemi con un gioco.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_main', 's_form_01', 'Ho un problema diverso.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_main', 'Risoluzione dei problemi di Steam', '<h1>Risoluzione dei problemi di Steam</h1>
<hr/>
<p>Quale tipo di problema hai?</p>
<ul>
<li> <a href="s_cd_01.php">Ho problemi a registrare il codice CD.</a>
<li> <a href="s_acct_01.php">Ho problemi con il mio profilo di Steam.</a>
<li> <a href="s_bill_01.php">Ho problemi con l''acquisto tramite carta di credito.</a>
<li> <a href="s_vac_01.php">Ho problemi con il sistema VAC (Valve Anti-Cheat-System, sistema anti-trucchi di Valve) ("Ti è stato impedito l''accesso a causa di precedenti violazioni.")</a>
<li> <a href="s_mail_01.php">Ho problemi di verifica del mio indirizzo e-mail.</a>
<li> <a href="s_game_01.php">Ho problemi con un gioco.</a>
<li> <a href="s_form_01.php">Ho un problema diverso.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('it', 's_vac_01', 's_vac_02', 'Desidero segnalare un possibile problema del sistema VAC.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_vac_01', 'Ho problemi con il sistema VAC.', '<h1>Ho problemi con il sistema VAC.</h1>
<hr/>
<p>Il sistema anti-trucchi di Valve (VAC) individua automaticamente i programmi e le procedure utilizzate per fare trucchi nei giochi Valve. Se il tuo profilo è stato bloccato a causa di trucchi che hai utilizzato in passato, significa che il sistema ha rilevato che qualcuno che utilizzava il tuo profilo ha utilizzato trucchi illegali mentre era connesso a un server protetto (abilitato VAC).<br/><br/>Se il sistema VAC ha rilevato che il tuo profilo è stato utilizzato per fare trucchi, per un anno non potrai più utilizzare i giochi di Valve su server di gioco abilitati VAC. Potrai comunque continuare a giocare con altri server non abilitati VAC.<br/><br/>In nessun caso sbloccheremo i profili su cui sono stati rilevati trucchi. Se il tuo profilo veniva utilizzato da altri quando sono stati rilevati i trucchi, sei comunque responsabile di assicurare che l''utilizzo del tuo profilo avvenga nel rispetto delle regole anti-trucchi di Valve.<br/><br/>Nel caso altamente improbabile di errore del sistema VAC, provvederemo automaticamente a sbloccare ogni profilo interessato dall''errore.</p>
<ul>
<li> <a href="s_vac_02.php">Desidero segnalare un possibile problema del sistema VAC.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('it', 's_vac_02', 'Desidero segnalare un possibile errore del sistema VAC.', '<h1>Desidero segnalare un possibile errore del sistema VAC.</h1>
<hr/>
<p>Utilizza questo modulo per segnalare possibili errori del sistema VAC. Queste segnalazioni ci consentono di tenere sotto controllo le situazioni che possono indicare errori del sistema VAC. Ricorda comunque che nella maggior parte dei casi non rispondiamo alle singole segnalazioni.</p>
<p><strong><em><span class="maize">Steam fornisce assistenza personalizzata esclusivamente in inglese e spagnolo.</span></em></strong></p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_vac_02"/>
<input name="f_language" type="hidden" value="Italian"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Indirizzo e-mail:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Nome di profilo di Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Sistema operativo:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_10" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Spiegazione del problema riscontrato:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_01', 's_acct_02', 'No puedo conectarme a mi cuenta de Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_01', 's_acct_03', 'Tengo problemas con la dirección de email de mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_01', 's_acct_04', 'Quiero borrar mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_01', 's_acct_05', 'Quiero cambiar el nombre de mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_01', 's_acct_06', 'Alguien ha robado mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_01', 's_acct_07', 'El problema que tengo con mi cuenta es distinto.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_01', 'Tengo problemas con mi cuenta de Steam.', '<h1>Tengo problemas con mi cuenta de Steam.</h1>
<hr/>
<p>¿Qué tipo de problema tienes?</p>
<ul>
<li> <a href="s_acct_02.php">No puedo conectarme a mi cuenta de Steam.</a>
<li> <a href="s_acct_03.php">Tengo problemas con la dirección de email de mi cuenta.</a>
<li> <a href="s_acct_04.php">Quiero borrar mi cuenta.</a>
<li> <a href="s_acct_05.php">Quiero cambiar el nombre de mi cuenta.</a>
<li> <a href="s_acct_06.php">Alguien ha robado mi cuenta.</a>
<li> <a href="s_acct_07.php">El problema que tengo con mi cuenta es distinto.</a>
</li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_02', 's_acct_10', 'No puedo recordar el nombre de la cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_02', 's_acct_11', 'Sé el nombre de la cuenta, pero no puedo recordar mi contraseña.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_02', 's_acct_06', 'Alguien ha robado mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_02', 's_acct_12', 'Sigo sin poder conectarme, incluso después de usar las herramientas de recuperación de la cuenta.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_02', 'No puedo conectarme a mi cuenta de Steam.', '<h1>No puedo conectarme a mi cuenta de Steam.</h1>
<hr/>
<p>Para conectarte a tu cuenta de Steam, debes disponer del nombre de la cuenta y de tu contraseña. Si no puedes recordarlos, Steam puede ayudarte a recuperar tu cuenta.</p>
<ul>
<li> <a href="s_acct_10.php">No puedo recordar el nombre de la cuenta.</a>
<li> <a href="s_acct_11.php">Sé el nombre de la cuenta, pero no puedo recordar mi contraseña.</a>
<li> <a href="s_acct_06.php">Alguien ha robado mi cuenta.</a>
<li> <a href="s_acct_12.php">Sigo sin poder conectarme, incluso después de usar las herramientas de recuperación de la cuenta.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_03', 's_mail_01', 'Tengo problemas para validar mi dirección de email.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_03', 's_acct_08', 'Tengo que cambiar mi dirección de email.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_03', 'Tengo problemas con la dirección de email de mi cuenta.', '<h1>Tengo problemas con la dirección de email de mi cuenta.</h1>
<hr/>
<p>¿Con qué estás teniendo problemas?</p>
<ul>
<li> <a href="s_mail_01.php">Tengo problemas para validar mi dirección de email.</a>
<li> <a href="s_acct_08.php">Tengo que cambiar mi dirección de email.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_04', 's_acct_09', 'Aún así, quiero borrar mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_04', 's_acct_02', 'Necesito ayuda para conectarme a mi cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_04', 's_cd_06', 'No puedo acceder a esta cuenta, pero la clave de mi CD está registrada en ella, ¿qué puedo hacer?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_04', 'Quiero borrar mi cuenta de Steam.', '<h1>Quiero borrar mi cuenta de Steam.</h1>
<hr/>
<p>En general, no necesitas borrar tu cuenta de Steam. Si no deseas seguir usando Steam, basta con que lo desinstales de tu ordenador.<br/><br/>Recuerda que al borrar una cuenta no se liberarán las claves de los CD asociados con esa cuenta.</p>
<ul>
<li> <a href="s_acct_09.php">Aún así, quiero borrar mi cuenta.</a>
<li> <a href="s_acct_02.php">Necesito ayuda para conectarme a mi cuenta.</a>
<li> <a href="s_cd_06.php">No puedo acceder a esta cuenta, pero la clave de mi CD está registrada en ella, ¿qué puedo hacer?</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_05', 's_acct_08', 'Quiero cambiar mi dirección de email.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_05', 's_acct_05_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_05', 'Quiero cambiar mi nombre de cuenta.', '<h1>Quiero cambiar mi nombre de cuenta.</h1>
<hr/>
<p>Por el momento, no es posible cambiar el nombre de cuenta, aunque esta posibilidad se añadirá en el futuro. Sin embargo, si lo deseas, puedes cambiar tu dirección de email.</p>
<ul>
<li> <a href="s_acct_08.php">Quiero cambiar mi dirección de email.</a>
<li> <a href="s_acct_05_f.php">Esto no ha resuelto mi problema.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_05_f', 'Quiero cambiar mi nombre de cuenta.', '<h1>Quiero cambiar mi nombre de cuenta.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_05_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_06', 's_acct_11', '¿Cómo puedo restablecer mi contraseña?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_06', 's_cd_06', 'Quiero enviar mi clave de CD para que la restablezcáis.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_06', 's_acct_06_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_06', 'Alguien ha robado mi cuenta de Steam.', '<h1>Alguien ha robado mi cuenta de Steam.</h1>
<hr/>
<p>Si alguien ha robado tu cuenta, prueba a restablecer tu contraseña. Por desgracia, no podemos reclamar las cuentas robadas, ya que no es posible determinar quién es el propietario verdadero.<br/><br/>Si la clave de tu CD está registrada en la cuenta robada, podrías enviárnosla para que la restablezcamos.</p>
<ul>
<li> <a href="s_acct_11.php">¿Cómo puedo restablecer mi contraseña?</a>
<li> <a href="s_cd_06.php">Quiero enviar mi clave de CD para que la restablezcáis.</a>
<li> <a href="s_acct_06_f.php">Esto no ha resuelto mi problema.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_06_f', 'Alguien ha robado mi cuenta de Steam.', '<h1>Alguien ha robado mi cuenta de Steam.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_06_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_07', 'La sección de resolución de problemas no trata sobre el problema que tengo con mi cuenta.', '<h1>La sección de resolución de problemas no trata sobre el problema que tengo con mi cuenta.</h1>
<hr/>
<p>Descríbenos tu problema.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_07"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_08', 's_acct_08_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_08', 'Quiero cambiar mi dirección de email.', '<h1>Quiero cambiar mi dirección de email.</h1>
<hr/>
<p>Para cambiar la dirección de email de tu cuenta de Steam:<br/><br/>1. Acude al cuadro de diálogo de parámetros. Para hacerlo, haz clic con el botón derecho del ratón en el icono de Steam en tu barra de tareas y elige "Parámetros", o pulsa el botón "Parámetros" en la página de inicio de Steam.<br/>2. Pulsa el botón "Cambiar dirección de email de contacto..."</p>
<ul>
<li> <a href="s_acct_08_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_08_f', 'Quiero cambiar mi dirección de email.', '<h1>Quiero cambiar mi dirección de email.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_08_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_09', 'Estoy seguro de que quiero borrar mi cuenta.', '<h1>Estoy seguro de que quiero borrar mi cuenta.</h1>
<hr/>
<p>Para poder dar curso a tu solicitud, necesitamos algunos datos adicionales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_09"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>¿Tu contraseña de Steam?:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_9" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>¿Hay algún dato adicional que debamos conocer?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_10', 's_acct_10_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_10', 'No sé el nombre de la cuenta.', '<h1>No sé el nombre de la cuenta.</h1>
<hr/>
<p>En muchos casos, el nombre de la cuenta de Steam es tu dirección de email. Prueba con tu dirección de email actual y con direcciones viejas que podrías haber usado al crear tu cuenta.<br/><br/>Si aún así sigues sin recordar tu nombre de cuenta, es posible que Steam pueda recuperarlo para ti. Si puedes recordar la dirección de email que usaste al registrar la cuenta o una clave de CD que hayas registrado en ella, Steam podrá enviarte tu nombre de cuenta:<br/><br/>1. En la pantalla de conexión, pulsa el botón "Recuperar cuenta perdida..."<br/><br/>2. Selecciona "No sé el nombre de la cuenta" y pulsa "Siguiente"<br/><br/>3. Selecciona la opción apropiada en la pantalla que aparecerá a continuación y pulsa "Siguiente"<br/><br/>4. Introduce la información apropiada (tu dirección de email o la clave del CD), y pulsa "Siguiente"<br/><br/>Steam te enviará por email el nombre de tu cuenta. Es posible que transcurran hasta veinte minutos antes de que recibas el mensaje.<br/><br/>Si no recuerdas ni la dirección de email que usaste para crear la cuenta ni la clave del CD que registraste en ella, no podremos recuperar tu cuenta.</p>
<ul>
<li> <a href="s_acct_10_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_10_f', 'No sé el nombre de la cuenta.', '<h1>No sé el nombre de la cuenta.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_10_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_11', 's_cd_06', 'No puedo desbloquear mi cuenta, pero la clave de mi CD está registrada en ella. ¿Hay alguna manera de recuperarla?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_11', 's_acct_11_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_11', 'Sé el nombre de la cuenta, pero no recuerdo mi contraseña.', '<h1>Sé el nombre de la cuenta, pero no recuerdo mi contraseña.</h1>
<hr/>
<p>Si has perdido tu contraseña, Steam puede ayudarte a recuperarla.<br/><br/>1. En la pantalla de conexión, pulsa el botón "Recuperar cuenta perdida..."<br/><br/>2. Selecciona"Sé el nombre de la cuenta" y pulsa "Siguiente"<br/><br/>3. Introduce el nombre de la cuenta y pulsa "Siguiente"<br/><br/>4. Steam te enviará por email un código de verificación y la pregunta secreta que elegiste cuando creaste la cuenta. Es posible que transcurran hasta veinte minutos antes de que recibas el mensaje.<br/><br/>5. Cuando lo recibas, introduce el código de verificación y la RESPUESTA a la pregunta secreta.<br/><br/>Si no puedes recordar la respuesta a la pregunta secreta, o si ya no tienes acceso a la dirección de email asociada con la cuenta, no podremos desbloquear la cuenta.</p>
<ul>
<li> <a href="s_cd_06.php">No puedo desbloquear mi cuenta, pero la clave de mi CD está registrada en ella. ¿Hay alguna manera de recuperarla?</a>
<li> <a href="s_acct_11_f.php">Esto no ha resuelto mi problema.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_11_f', 'Sé el nombre de la cuenta, pero no recuerdo mi contraseña.', '<h1>Sé el nombre de la cuenta, pero no recuerdo mi contraseña.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_11_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_12', 's_acct_10', 'Quiero probar a recuperar mi nombre de cuenta.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_12', 's_acct_11', 'Quiero probar a recuperar mi contraseña.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_12', 's_cd_06', 'No puedo desbloquear mi cuenta, pero la clave de mi CD está registrada en ella. ¿Hay alguna manera de recuperarla?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_acct_12', 's_acct_12_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_12', 'Lo he intentado todo, pero sigo sin poder conectarme a mi cuenta.', '<h1>Lo he intentado todo, pero sigo sin poder conectarme a mi cuenta.</h1>
<hr/>
<p>Si no puedes conectarte a tu cuenta incluso después de intentar recuperar el nombre y la contraseña de la cuenta, no podremos recuperar tu cuenta.</p>
<ul>
<li> <a href="s_acct_10.php">Quiero probar a recuperar mi nombre de cuenta.</a>
<li> <a href="s_acct_11.php">Quiero probar a recuperar mi contraseña.</a>
<li> <a href="s_cd_06.php">No puedo desbloquear mi cuenta, pero la clave de mi CD está registrada en ella. ¿Hay alguna manera de recuperarla?</a>
<li> <a href="s_acct_12_f.php">Esto no ha resuelto mi problema.</a>
</li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_acct_12_f', 'Lo he intentado todo, pero sigo sin poder conectarme a mi cuenta.', '<h1>Lo he intentado todo, pero sigo sin poder conectarme a mi cuenta.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_acct_12_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<script>
function CDKeyCheck()
{
cdkey = document.tsform.f_5.value;
if (cdkey == '''') 
{
document.tsform.f_5.style.backgroundColor = ''#800000'';
return false;
}
else
{
return true;
}
}

</script>
<p align="right"><input class="form_generic" onclick="if (CDKeyCheck()) return true; else return false;" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_bill_02', 'Deseo formular una pregunta general sobre Steam y las tarjetas de crédito.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_bill_03', '¿Podré obtener un reembolso de mi dinero si compro un juego en Steam?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_bill_04', 'Aunque mi compra fue denegada, mi banco dice que se hizo un cargo a la cuenta de mi tarjeta de crédito.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_bill_05', 'En la información sobre mi factura aparecen caracteres que no son españoles.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_bill_06', 'Compré un juego y pude jugar con él durante un cierto período de tiempo, pero ahora Steam me pide que vuelva a comprarlo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_mail_01', 'Steam no me deja comprar un juego porque no he validado mi dirección de email.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_01', 's_bill_07', 'Tengo problemas de otro tipo con mi tarjeta de crédito.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_01', 'Tengo problemas con una compra con tarjeta de crédito.', '<h1>Tengo problemas con una compra con tarjeta de crédito.</h1>
<hr/>
<p>¿Qué tipo de problema tienes?</p>
<ul>
<li> <a href="s_bill_02.php">Deseo formular una pregunta general sobre Steam y las tarjetas de crédito.</a>
<li> <a href="s_bill_03.php">¿Podré obtener un reembolso de mi dinero si compro un juego en Steam?</a>
<li> <a href="s_bill_04.php">Aunque mi compra fue denegada, mi banco dice que se hizo un cargo a la cuenta de mi tarjeta de crédito.</a>
<li> <a href="s_bill_05.php">En la información sobre mi factura aparecen caracteres que no son españoles.</a>
<li> <a href="s_bill_06.php">Compré un juego y pude jugar con él durante un cierto período de tiempo, pero ahora Steam me pide que vuelva a comprarlo.</a>
<li> <a href="s_mail_01.php">Steam no me deja comprar un juego porque no he validado mi dirección de email.</a>
<li> <a href="s_bill_07.php">Tengo problemas de otro tipo con mi tarjeta de crédito.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_02', 's_bill_02_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_02', 'Información general sobre las transacciones con tarjeta de crédito en Steam', '<h1>Información general sobre las transacciones con tarjeta de crédito en Steam</h1>
<hr/>
<p><b>¿Es seguro introducir los datos de mi tarjeta de crédito en Steam?</b> Sí, lo es. Los datos se cifran tanto para su transmisión como para su conservación. Tu código de seguridad (CVV2) se conserva únicamente hasta que se realiza el cargo a la tarjeta de crédito, y después se borra.<br/><br/><b>Si compro un juego en Steam, ¿recibiré una copia en un soporte físico?</b> Si compras el juego en Steam, no recibirás un CD ni una clave de CD, porque no te harán falta. Una vez que hayas comprado el juego en Steam, estará permanentemente a tu disposición en tu cuenta de Steam. Steam lo instalará y lo actualizará automáticamente en el ordenador que utilices para gestionar tu cuenta de Steam. Ten en cuenta que no podrás conectarte a tu cuenta de Steam y jugar con un juego en más de un ordenador simultáneamente.<br/><br/><b>¿Puedo usar una tarjeta American Express (u otro tipo de tarjeta de crédito) para comprar el juego en Steam?</b> No, Steam solo acepta Visa y MasterCard.</p>
<ul>
<li> <a href="s_bill_02_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_02_f', 'Información general sobre las transacciones con tarjeta de crédito en Steam', '<h1>Información general sobre las transacciones con tarjeta de crédito en Steam</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_02_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_03', 's_bill_03_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_03', '¿Podré obtener un reembolso de mi dinero si compro un juego en Steam?', '<h1>¿Podré obtener un reembolso de mi dinero si compro un juego en Steam?</h1>
<hr/>
<p>Las compras realizadas en línea no se reembolsan.</p>
<ul>
<li> <a href="s_bill_03_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_03_f', '¿Podré obtener un reembolso de mi dinero si compro un juego en Steam?', '<h1>¿Podré obtener un reembolso de mi dinero si compro un juego en Steam?</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_03_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_04', 's_bill_04_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_04', 'Aunque Steam denegó la compra que intenté hacer con mi tarjeta de crédito, mi banco dice que se hizo un cargo a la cuenta de mi tarjeta de crédito.', '<h1>Aunque Steam denegó la compra que intenté hacer con mi tarjeta de crédito, mi banco dice que se hizo un cargo a la cuenta de mi tarjeta de crédito.</h1>
<hr/>
<p>Dependiendo de la política que la compañía de tu tarjeta de crédito aplique a las transacciones, es posible que una transacción figure temporalmente en tu cuenta, incluso si la compra fue denegada. Esta transacción temporal, sin embargo, NO significa que se haya realizado un cargo a tu cuenta, y desaparecerá de ella a los pocos días. Puedes estar seguro de que si se deniega una compra, no se realizará cargo alguno a tu tarjeta de crédito.</p>
<ul>
<li> <a href="s_bill_04_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_04_f', 'Aunque Steam denegó la compra que intenté hacer con mi tarjeta de crédito, mi banco dice que se hizo un cargo a la cuenta de mi tarjeta de crédito.', '<h1>Aunque Steam denegó la compra que intenté hacer con mi tarjeta de crédito, mi banco dice que se hizo un cargo a la cuenta de mi tarjeta de crédito.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_04_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_05', 's_bill_05_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_05', 'En la información sobre mi factura aparecen caracteres que no son españoles.', '<h1>En la información sobre mi factura aparecen caracteres que no son españoles.</h1>
<hr/>
<p>Usa el tipo de letra estándar español que más se parezca.</p>
<ul>
<li> <a href="s_bill_05_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_05_f', 'En la información sobre mi factura aparecen caracteres que no son españoles.', '<h1>En la información sobre mi factura aparecen caracteres que no son españoles.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_05_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_bill_06', 's_bill_06_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_06', 'Compré un juego y pude jugar con él durante un cierto período de tiempo, pero ahora Steam me pide que vuelva a comprarlo.', '<h1>Compré un juego y pude jugar con él durante un cierto período de tiempo, pero ahora Steam me pide que vuelva a comprarlo.</h1>
<hr/>
<p>Steam te permite jugar mientras obtiene la autorización de la transacción con tu tarjeta de crédito. Si la transacción es rechazada, Steam retirará el juego de la lista de "Mis juegos". La próxima vez que intentes jugar al juego, se te preguntará de nuevo si deseas adquirirlo.</p>
<ul>
<li> <a href="s_bill_06_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_06_f', 'Compré un juego y pude jugar con él durante un cierto período de tiempo, pero ahora Steam me pide que vuelva a comprarlo.', '<h1>Compré un juego y pude jugar con él durante un cierto período de tiempo, pero ahora Steam me pide que vuelva a comprarlo.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_06_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_bill_07', 'Tengo un problema de facturación que no aparece en la sección de resolución de problemas.', '<h1>Tengo un problema de facturación que no aparece en la sección de resolución de problemas.</h1>
<hr/>
<p>Descríbenos tu problema.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_bill_07"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_01', 's_cd_02', 'Tengo una clave de CD válida, pero cuando intento registrarla, Steam me dice que ya está siendo utilizada.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_01', 's_cd_03', 'Tengo una copia del juego, pero no puedo encontrar la clave de mi CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_01', 's_cd_04', 'No sé qué es la clave del CD, o no dispongo de una clave del CD.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_01', 'Tengo problemas para registrar la clave del CD.', '<h1>Tengo problemas para registrar la clave del CD.</h1>
<hr/>
<p>¿Qué tipo de problema tienes?</p>
<ul>
<li> <a href="s_cd_02.php">Tengo una clave de CD válida, pero cuando intento registrarla, Steam me dice que ya está siendo utilizada.</a>
<li> <a href="s_cd_03.php">Tengo una copia del juego, pero no puedo encontrar la clave de mi CD.</a>
<li> <a href="s_cd_04.php">No sé qué es la clave del CD, o no dispongo de una clave del CD.</a>
</li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_02', 's_cd_05', 'He usado la clave del CD en Steam con anterioridad.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_02', 's_cd_07', 'Hace algún tiempo que tengo la clave del CD, pero nunca la he usado en Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_02', 's_cd_08', 'La clave del CD venía con un juego de segunda mano.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_02', 's_cd_09', 'La clave del CD me la proporcionó un amigo, o la obtuve en un sitio Web.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_02', 's_cd_10', 'La clave del CD venía con un juego que acabo de comprar nuevo.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_02', 'Cuando intento registrar la clave del CD, Steam dice que ya está siendo utilizada.', '<h1>Cuando intento registrar la clave del CD, Steam dice que ya está siendo utilizada.</h1>
<hr/>
<p>Este mensaje de error significa que alguien ya ha registrado la clave de tu CD usando otra cuenta de Steam.</p>
<ul>
<li> <a href="s_cd_05.php">He usado la clave del CD en Steam con anterioridad.</a>
<li> <a href="s_cd_07.php">Hace algún tiempo que tengo la clave del CD, pero nunca la he usado en Steam.</a>
<li> <a href="s_cd_08.php">La clave del CD venía con un juego de segunda mano.</a>
<li> <a href="s_cd_09.php">La clave del CD me la proporcionó un amigo, o la obtuve en un sitio Web.</a>
<li> <a href="s_cd_10.php">La clave del CD venía con un juego que acabo de comprar nuevo.</a>
</li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_03', 's_cd_03_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_03', 'He comprado el juego, pero no puedo encontrar la clave del CD.', '<h1>He comprado el juego, pero no puedo encontrar la clave del CD.</h1>
<hr/>
<p>La clave del CD es un número de serie que identifica de forma única tu ejemplar del juego. Por lo general, la clave del CD viene impresa en la caja del CD o en la cubierta del manual del juego.<br/><br/>Si no tienes la clave del CD, no podrás jugar con el juego en Steam, a menos que adquieras un nuevo ejemplar del juego.</p>
<ul>
<li> <a href="s_cd_03_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_03_f', 'He comprado el juego, pero no puedo encontrar la clave del CD.', '<h1>He comprado el juego, pero no puedo encontrar la clave del CD.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_03_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_04', 's_cd_04_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_04', 'No dispongo de una clave del CD, o no sé qué es una clave del CD.', '<h1>No dispongo de una clave del CD, o no sé qué es una clave del CD.</h1>
<hr/>
<p>Aunque usar Steam es gratuito, tienes que comprar los juegos con los que desees jugar. Los juegos pueden adquirirse en tiendas especializadas. Cuando compres un juego, obtendrás una clave del CD que podrás usar para jugar en Steam. La clave del CD es un número de serie de 13, 20 o 25 dígitos que figura impresa en la caja del CD o en el manual del juego.</p>
<ul>
<li> <a href="s_cd_04_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_04_f', 'No dispongo de una clave del CD, o no sé qué es una clave del CD.', '<h1>No dispongo de una clave del CD, o no sé qué es una clave del CD.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_04_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_05', 's_acct_02', 'Necesito ayuda para acceder a la cuenta en la que registré el CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_05', 's_cd_06', 'He intentado sin éxito obtener ayuda para acceder a mi cuenta anterior. ¿Qué otras opciones tengo?');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_05', 'Ya he usado esta clave del CD en otra cuenta de Steam.', '<h1>Ya he usado esta clave del CD en otra cuenta de Steam.</h1>
<hr/>
<p>La clave de un CD solo puede usarse en una cuenta de Steam. Si ya has registrado la clave del CD de un juego con otra cuenta de Steam, tendrás que usar esa cuenta para jugar con él. Recuerda que puedes usar tu cuenta de Steam en diversos ordenadores (pero no simultáneamente).</p>
<ul>
<li> <a href="s_acct_02.php">Necesito ayuda para acceder a la cuenta en la que registré el CD.</a>
<li> <a href="s_cd_06.php">He intentado sin éxito obtener ayuda para acceder a mi cuenta anterior. ¿Qué otras opciones tengo?</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_06', 's_cd_06_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_06', 'He probado todas las opciones a mi disposición, pero no he podido registrar la clave de mi CD.', '<h1>He probado todas las opciones a mi disposición, pero no he podido registrar la clave de mi CD.</h1>
<hr/>
<p>Si todo lo demás ha fallado, tu último recurso es enviarnos la clave de tu CD para que la restablezcamos. Sin embargo, esta opción es lenta y podría resultar costosa, por lo que no te la recomendamos más que como medida extrema.<br/><br/>Ten en cuenta que cuando restablecemos la clave de un CD, la retiramos de la cuenta en que se halle registrada. Recuerda además que no podremos restablecer las claves de los CD cuyo acceso haya sido bloqueado por VAC.<br/><br/>Si deseas que restablezcamos la clave de tu CD, envíanos los siguientes datos (por correo postal, no por email):<br/>- El original de la clave impresa del CD (es decir, la caja o el sobre del CD con la clave impresa; no nos envíes la caja del juego, ni el CD propiamente dicho).<br/>- Tu dirección de email.<br/>- La cuenta de Steam a la que desees que asignemos la clave del CD.<br/><br/>Envía estos datos a la dirección:<br/>CD key reset<br/>Valve Software<br/>PO Box 1688<br/>Bellevue WA 98009<br/>EE.UU.<br/><br/>No te podremos devolver nada que nos envíes por correo.</p>
<ul>
<li> <a href="s_cd_06_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_06_f', 'He probado todas las opciones a mi disposición, pero no he podido registrar la clave de mi CD.', '<h1>He probado todas las opciones a mi disposición, pero no he podido registrar la clave de mi CD.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_06_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_07', 's_cd_06', '¿Qué debo hacer para enviar la clave de mi CD?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_07', 's_cd_07_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_07', 'Hace algún tiempo que tengo esta clave del CD, pero nunca la he usado en Steam.', '<h1>Hace algún tiempo que tengo esta clave del CD, pero nunca la he usado en Steam.</h1>
<hr/>
<p>Si estás seguro de que nunca has usado esta clave en Steam, es que otra persona la está usando. Esto puede ocurrir si alguien ha copiado la clave de tu CD, o si un virus la ha sustraído de tu ordenador.<br/><br/>En ese caso, tu única opción es enviarnos la clave de tu CD para que la restablezcamos.</p>
<ul>
<li> <a href="s_cd_06.php">¿Qué debo hacer para enviar la clave de mi CD?</a>
<li> <a href="s_cd_07_f.php">Esto no ha resuelto mi problema.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_07_f', 'Hace algún tiempo que tengo esta clave del CD, pero nunca la he usado en Steam.', '<h1>Hace algún tiempo que tengo esta clave del CD, pero nunca la he usado en Steam.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_07_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_08', 's_cd_06', '¿Qué debo hacer para enviar la clave de mi CD?');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_08', 's_cd_08_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_08', 'La clave de mi CD venía con un juego de segunda mano.', '<h1>La clave de mi CD venía con un juego de segunda mano.</h1>
<hr/>
<p>Lo más probable es que la persona que te vendió el CD haya registrado ya esa clave.<br/><br/>En ese caso, tu única opción es enviarnos la clave de tu CD para que la restablezcamos.</p>
<ul>
<li> <a href="s_cd_06.php">¿Qué debo hacer para enviar la clave de mi CD?</a>
<li> <a href="s_cd_08_f.php">Esto no ha resuelto mi problema.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_08_f', 'La clave de mi CD venía con un juego de segunda mano.', '<h1>La clave de mi CD venía con un juego de segunda mano.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_08_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_09', 's_cd_09_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_09', 'La clave del CD me la proporcionó un amigo, o la obtuve en Internet.', '<h1>La clave del CD me la proporcionó un amigo, o la obtuve en Internet.</h1>
<hr/>
<p>Cada CD cuenta con su propia clave, que solo puede usarse en una ocasión. Tienes que comprar tu propio ejemplar del juego.</p>
<ul>
<li> <a href="s_cd_09_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_09_f', 'La clave del CD me la proporcionó un amigo, o la obtuve en Internet.', '<h1>La clave del CD me la proporcionó un amigo, o la obtuve en Internet.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_09_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_cd_10', 's_cd_10_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_10', 'La clave del CD venía con un juego que acabo de comprar nuevo, y nunca la he usado en Steam con anterioridad.', '<h1>La clave del CD venía con un juego que acabo de comprar nuevo, y nunca la he usado en Steam con anterioridad.</h1>
<hr/>
<p>Existe la posibilidad de que la clave del CD que recibiste con tu juego haya sido impresa por duplicado. Para resolver este problema, tendrás que ponerte en contacto con Sierra.<br/><br/>Sierra necesitará que le envíes una imagen en formato JPG del CD, la clave del CD, y tu recibo de compra.<br/><br/><a href="mailto:halflifekeys@vugames.com">halflifekeys@vugames.com</a></p>
<ul>
<li> <a href="s_cd_10_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_cd_10_f', 'La clave del CD venía con un juego que acabo de comprar nuevo, y nunca la he usado en Steam con anterioridad.', '<h1>La clave del CD venía con un juego que acabo de comprar nuevo, y nunca la he usado en Steam con anterioridad.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_cd_10_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>La clave de tu CD:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_5" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_form_01', 'Enviar solicitud de asistencia.', '<h1>Enviar solicitud de asistencia.</h1>
<hr/>
<p>Si tienes un problema que no se recoge en la sección de resolución de problemas, puedes usar esta página para enviarnos una solicitud de asistencia.<br/><br/>Ten en cuenta que si tu problema figura en la sección de resolución de problemas, es más rápido y más preciso consultar la sección.<br/><br/>Para poder ayudarte necesitaremos información. Proporciónanos todos los datos que puedas, incluyendo el texto exacto de los mensajes de error que recibas.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_form_01"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_02', 'Estoy recibiendo un error de "bad auth server" (mal servidor de autenticación).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_03', 'El juego sufre ralentizaciones (tengo un ping muy alto).');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_04', 'El juego se bloquea o falla en medio de la partida.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_05', 'He cambiado la resolución del juego a una resolución que no es compatible con mi pantalla, y no puedo volver a la resolución original.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_06', 'Las funciones de voz del juego no funcionan muy bien.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_07', 'Tengo problemas con el micrófono.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_08', 'El juego me dice que no puede localizar un archivo .wad al cargar un mapa.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_09', 'No puedo usar modelos de visualización para diestros.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_10', 'Obtengo un error "client.dll mismatch" (desigualdad dll cliente) al conectarme al servidor del juego.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_11', 'Tengo problemas de vídeo.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_01', 's_game_12', 'Mi problema con el juego es de otro tipo.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_01', 'Tengo problemas con un juego.', '<h1>Tengo problemas con un juego.</h1>
<hr/>
<p>¿Qué tipo de problema tienes?</p>
<ul>
<li> <a href="s_game_02.php">Estoy recibiendo un error de "bad auth server" (mal servidor de autenticación).</a>
<li> <a href="s_game_03.php">El juego sufre ralentizaciones (tengo un ping muy alto).</a>
<li> <a href="s_game_04.php">El juego se bloquea o falla en medio de la partida.</a>
<li> <a href="s_game_05.php">He cambiado la resolución del juego a una resolución que no es compatible con mi pantalla, y no puedo volver a la resolución original.</a>
<li> <a href="s_game_06.php">Las funciones de voz del juego no funcionan muy bien.</a>
<li> <a href="s_game_07.php">Tengo problemas con el micrófono.</a>
<li> <a href="s_game_08.php">El juego me dice que no puede localizar un archivo .wad al cargar un mapa.</a>
<li> <a href="s_game_09.php">No puedo usar modelos de visualización para diestros.</a>
<li> <a href="s_game_10.php">Obtengo un error "client.dll mismatch" (desigualdad dll cliente) al conectarme al servidor del juego.</a>
<li> <a href="s_game_11.php">Tengo problemas de vídeo.</a>
<li> <a href="s_game_12.php">Mi problema con el juego es de otro tipo.</a>
</li></li></li></li></li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_02', 's_game_02_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_02', 'Estoy recibiendo un error de "bad auth server" (mal servidor de autenticación).', '<h1>Estoy recibiendo un error de "bad auth server" (mal servidor de autenticación).</h1>
<hr/>
<p>Intenta desconectarte de Steam y volver a conectarte. Haz clic con el botón derecho del ratón en el icono de Steam en la bandeja de sistema y elige la opción "Salir y cerrar sesión".<br/><br/>Nota: Tendrás que volver a introducir tu contraseña cuando vuelvas a conectarte.</p>
<ul>
<li> <a href="s_game_02_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_02_f', 'Estoy recibiendo un error de "bad auth server" (mal servidor de autenticación).', '<h1>Estoy recibiendo un error de "bad auth server" (mal servidor de autenticación).</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_02_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="action" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_03', 's_game_03_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_03', 'El juego sufre ralentizaciones (tengo un ping muy alto).', '<h1>El juego sufre ralentizaciones (tengo un ping muy alto).</h1>
<hr/>
<p>Cerciórate de seleccionar el valor correcto para tu "Velocidad de conexión a Internet". Haz clic con el botón derecho del ratón en el icono de Steam en la bandeja de sistema, selecciona "Parámetros", y haz clic en la ficha "Internet".</p>
<ul>
<li> <a href="s_game_03_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_03_f', 'El juego sufre ralentizaciones (tengo un ping muy alto).', '<h1>El juego sufre ralentizaciones (tengo un ping muy alto).</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_03_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_04', 's_game_04_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_04', 'El juego se bloquea o falla en medio de la partida.', '<h1>El juego se bloquea o falla en medio de la partida.</h1>
<hr/>
<p>Envíanos una lista del hardware de tu equipo, el archivo "steam.log" que encontrarás en el directorio de instalación de Steam y cualquier otro archivo que encuentres en el directorio "errorlogs".<br/><br/>Envía los archivos a bugreport@steampowered.com.</p>
<ul>
<li> <a href="s_game_04_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_04_f', 'El juego se bloquea o falla en medio de la partida.', '<h1>El juego se bloquea o falla en medio de la partida.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_04_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_05', 's_game_05_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_05', 'He cambiado la resolución del juego a una resolución que no es compatible con mi pantalla, y no puedo volver a la resolución original.', '<h1>He cambiado la resolución del juego a una resolución que no es compatible con mi pantalla, y no puedo volver a la resolución original.</h1>
<hr/>
<p>Para ejecutar tu juego usando una resolución de pantalla diferente, puedes añadir "-w <anchura> -h <altura>" a la línea de comandos que se usa cuando se inicia el juego. Haz clic con el botón derecho del ratón en tu lista de "Juegos", selecciona "Propiedades", y elige "Opciones de lanzamiento" para introducir los parámetros para la línea de comandos.<br/><br/>Por ejemplo: -w 1024 -h 768<br/><br/>Para ejecutar el juego usando un modo de vídeo diferente, puedes añadir "-soft" para iniciarlo en modo software, "-gl" para iniciarlo en modo OpenGL, o "-d3d" para iniciarlo en modo Direct3D.<br/><br/>Cuando el juego funcione normalmente, podrás retirar estos parámetros.</altura></anchura></p>
<ul>
<li> <a href="s_game_05_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_05_f', 'He cambiado la resolución del juego a una resolución que no es compatible con mi pantalla, y no puedo volver a la resolución original.', '<h1>He cambiado la resolución del juego a una resolución que no es compatible con mi pantalla, y no puedo volver a la resolución original.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_05_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_06', 's_game_06_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_06', 'Las funciones de voz del juego no funcionan muy bien.', '<h1>Las funciones de voz del juego no funcionan muy bien.</h1>
<hr/>
<p>Prueba a iniciar el juego añadiendo la orden "+voice_dsound 0" a la línea de comandos, para ver si eso contribuye a solucionar el problema. Haz clic con el botón derecho del ratón en tu lista de "Juegos", selecciona "Propiedades", y elige "Opciones de lanzamiento" para introducir los parámetros para la línea de comandos.</p>
<ul>
<li> <a href="s_game_06_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_06_f', 'Las funciones de voz del juego no funcionan muy bien.', '<h1>Las funciones de voz del juego no funcionan muy bien.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_06_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_07', 's_game_07_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_07', 'Tengo problemas con el micrófono.', '<h1>Tengo problemas con el micrófono.</h1>
<hr/>
<p>Puedes modificar la configuración de tu micrófono usando la ficha Opciones-&gt;Voz del menú principal durante la partida. Puedes probar si tu micrófono funciona escribiendo "voice_loopback 1" en la consola. Para acceder a la consola durante la partida, pulsa la tecla "~". Con el parámetro "voice_loopback" ajustado al valor 1, deberías oír tu voz al hablar.<br/><br/>También puedes probar a iniciar el juego añadiendo la orden "+voice_dsound 0" a la línea de comandos, para ver si notas alguna diferencia. Haz clic con el botón derecho del ratón en tu lista de "Juegos", selecciona "Propiedades", y elige "Opciones de lanzamiento" para introducir los parámetros en la línea de comandos.</p>
<ul>
<li> <a href="s_game_07_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_07_f', 'Tengo problemas con el micrófono.', '<h1>Tengo problemas con el micrófono.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_07_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_08', 's_game_08_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_08', 'El juego me dice que no puede localizar un archivo .wad al cargar un mapa.', '<h1>El juego me dice que no puede localizar un archivo .wad al cargar un mapa.</h1>
<hr/>
<p>Los archivos .wad se usan para guardar las texturas de los mapas. Si alguno de los mapas personalizados que hayas instalado no cuenta con su archivo .wad, el mapa no podrá cargarse. Haz una búsqueda rápida en Internet y probablemente encontrarás alguna página que te permita descargar el archivo. Una vez descargado el archivo .wad, colócalo en la carpeta raíz del juego (p.ej., <instalación de="" steam="">\SteamApps\<nombre cuenta="" de="">\counter-strike\cstrike).</nombre></instalación></p>
<ul>
<li> <a href="s_game_08_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_08_f', 'El juego me dice que no puede localizar un archivo .wad al cargar un mapa.', '<h1>El juego me dice que no puede localizar un archivo .wad al cargar un mapa.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_08_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="action" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_09', 's_game_09_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_09', 'No puedo usar modelos de visualización para diestros.', '<h1>No puedo usar modelos de visualización para diestros.</h1>
<hr/>
<p>Cerciórate de que el juego no esté funcionando en modo "Software" (modo vídeo). El modo software no es compatible con los modelos de visualización para diestros.</p>
<ul>
<li> <a href="s_game_09_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_09_f', 'No puedo usar modelos de visualización para diestros.', '<h1>No puedo usar modelos de visualización para diestros.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_09_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="action" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_10', 's_game_10_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_10', 'Obtengo un error "client.dll mismatch" (desigualdad dll cliente) al conectarme al servidor del juego.', '<h1>Obtengo un error "client.dll mismatch" (desigualdad dll cliente) al conectarme al servidor del juego.</h1>
<hr/>
<p>Este error se produce cuando la versión del archivo "client.dll" del cliente no se corresponde con la versión que usa el servidor. Si estás jugando con un juego de una tercera parte (los juegos que figuran en tu lista "Juegos" bajo "Partidas de terceros"), cerciórate de que dispones de la versión más reciente del juego.</p>
<ul>
<li> <a href="s_game_10_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_10_f', 'Obtengo un error "client.dll mismatch" (desigualdad dll cliente) al conectarme al servidor del juego.', '<h1>Obtengo un error "client.dll mismatch" (desigualdad dll cliente) al conectarme al servidor del juego.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_10_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_game_11', 's_game_11_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_11', 'Tengo problemas de vídeo.', '<h1>Tengo problemas de vídeo.</h1>
<hr/>
<p>Comprueba que dispones de los controladores más recientes para tu tarjeta de vídeo.</p>
<ul>
<li> <a href="s_game_11_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_11_f', 'Tengo problemas de vídeo.', '<h1>Tengo problemas de vídeo.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_11_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_game_12', 'Mi problema con el juego es de otro tipo.', '<h1>Mi problema con el juego es de otro tipo.</h1>
<hr/>
<p>Proporciónanos más información sobre el problema.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_game_12"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_mail_01', 's_mail_02', 'No he recibido mi email de validación.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_mail_01', 's_mail_03', 'He recibido mi email de validación, pero el código de validación no funciona.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_mail_01', 'Tengo problemas para validar mi dirección de email.', '<h1>Tengo problemas para validar mi dirección de email.</h1>
<hr/>
<p>Steam necesita que ratifiques que tú eres el propietario de la dirección de email que figura en tu cuenta. Cuando crees tu cuenta o cambies tu dirección de email, Steam te enviará un código de validación. Tendrás que introducir ese código en Steam para validar tu dirección de email.</p>
<ul>
<li> <a href="s_mail_02.php">No he recibido mi email de validación.</a>
<li> <a href="s_mail_03.php">He recibido mi email de validación, pero el código de validación no funciona.</a>
</li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_mail_02', 's_mail_04', 'He probado todas vuestras sugerencias, pero aun así no he recibido mi mensaje de validación.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_mail_02', 'No he recibido mi email de validación.', '<h1>No he recibido mi email de validación.</h1>
<hr/>
<p>El email de validación debería llegar antes de transcurridos 20 minutos. Si no lo has recibido aún, puedes volver a solicitarlo usando el botón "Validar dirección de email..." del cuadro de diálogo de Parámetros.<br/><br/>Si aún así no recibes el email de validación, prueba lo siguiente:<br/><br/>1. Comprueba que tu email esté escrito correctamente.<br/><br/>2. Es posible que tu software de control de "spam" haya bloqueado el mensaje. Mira en tu buzón de mensajes rechazados para ver si lo encuentras.<br/><br/>3. Es posible que el filtro de mensajes de tu proveedor de servicio de Internet (ISP) haya bloqueado el mensaje de validación. Solicita ayuda a tu ISP.</p>
<ul>
<li> <a href="s_mail_04.php">He probado todas vuestras sugerencias, pero aun así no he recibido mi mensaje de validación.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_mail_03', 's_mail_03_f', 'Esto no ha resuelto mi problema.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_mail_03', 'El código de validación de mi dirección de email que he recibido no funciona.', '<h1>El código de validación de mi dirección de email que he recibido no funciona.</h1>
<hr/>
<p>El código de validación que te hemos enviado sirve para ratificar que tu dirección de email es la correcta. No es lo mismo que tu contraseña de Steam ni que la clave de tu CD. Cerciórate de que estás escribiendo el código de validación en el lugar apropiado (para acceder a él, pulsa el botón "Validar dirección de email..." en el cuadro de diálogo de parámetros.<br/><br/>Asegúrate también de que estás introduciendo exactamente el mismo código que te enviamos en el mensaje. Un buen método para hacerlo es copiar y pegar el código directamente desde el mensaje al cuadro de diálogo, cerciorándote de no incluir ningún espacio ni ningún texto extra al principio o al final del código.</p>
<ul>
<li> <a href="s_mail_03_f.php">Esto no ha resuelto mi problema.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_mail_03_f', 'El código de validación de mi dirección de email que he recibido no funciona.', '<h1>El código de validación de mi dirección de email que he recibido no funciona.</h1>
<hr/>
<p>Si necesitas más ayuda con este problema, rellena y envía este formulario. Ten en cuenta que, si bien nuestro personal puede responder a tus preguntas y ayudar en casos especiales, no pueden modificar nuestras políticas generales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_03_f"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_mail_04', 'Aún no he recibido mi email de validación.', '<h1>Aún no he recibido mi email de validación.</h1>
<hr/>
<p>Proporciónanos más información e investigaremos el problema.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_mail_04"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>¿Hay algún dato adicional que debamos conocer?</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_3" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_3",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_cd_01', 'Tengo problemas para registrar la clave del CD.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_acct_01', 'Tengo problemas con mi cuenta de Steam.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_bill_01', 'Tengo problemas con una compra con tarjeta de crédito.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_vac_01', 'Tengo problemas con el sistema VAC ("Tienes bloqueado el acceso por intentar hacer trampas en el pasado.")');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_mail_01', 'Tengo problemas para validar mi dirección de email.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_game_01', 'Tengo problemas con un juego.');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_main', 's_form_01', 'Tengo problemas de otro tipo.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_main', 'Resolución de problemas de Steam', '<h1>Resolución de problemas de Steam</h1>
<hr/>
<p>¿Con qué estás teniendo problemas?</p>
<ul>
<li> <a href="s_cd_01.php">Tengo problemas para registrar la clave del CD.</a>
<li> <a href="s_acct_01.php">Tengo problemas con mi cuenta de Steam.</a>
<li> <a href="s_bill_01.php">Tengo problemas con una compra con tarjeta de crédito.</a>
<li> <a href="s_vac_01.php">Tengo problemas con el sistema VAC ("Tienes bloqueado el acceso por intentar hacer trampas en el pasado.")</a>
<li> <a href="s_mail_01.php">Tengo problemas para validar mi dirección de email.</a>
<li> <a href="s_game_01.php">Tengo problemas con un juego.</a>
<li> <a href="s_form_01.php">Tengo problemas de otro tipo.</a>
</li></li></li></li></li></li></li></ul>');
INSERT IGNORE INTO troubleshooter_edges (lang, from_slug, to_slug, label) VALUES ('es', 's_vac_01', 's_vac_02', 'Quiero comunicar un posible problema con el sistema VAC.');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_vac_01', 'Tengo problemas con el sistema VAC.', '<h1>Tengo problemas con el sistema VAC.</h1>
<hr/>
<p>El sistema contra las trampas de Valve (VAC) detecta automáticamente programas y otros métodos empleados para hacer trampas en los juegos de Valve. Si tu cuenta ha sido bloqueada por haber intentado hacer trampas en el pasado, es porque el sistema VAC ha detectado que alguien conectado con tu cuenta a un servidor seguro (compatible con VAC) estaba empleando un sistema ilegal para hacer trampas.<br/><br/>Si VAC ha determinado que tu cuenta se ha empleado para hacer trampas, se te prohibirá jugar con juegos de Valve en servidores compatibles con VAC durante un año. Sin embargo, podrás jugar en servidores de juegos que no sean compatibles con VAC.<br/><br/>Bajo ninguna circunstancia se desbloqueará una cuenta que se haya utilizado para hacer trampas. Incluso si fue otra persona la que utilizó tu cuenta para hacer trampas, tú eres responsable de asegurarte de que tu cuenta se utilice siempre respetando las políticas de Valve contra las trampas.<br/><br/>En el caso extremadamente raro de que se bloqueen accidentalmente las cuentas de jugadores inocentes, desbloquearemos todas las cuentas afectadas automáticamente.</p>
<ul>
<li> <a href="s_vac_02.php">Quiero comunicar un posible problema con el sistema VAC.</a>
</li></ul>');
INSERT IGNORE INTO troubleshooter_pages (lang, slug, title, content) VALUES ('es', 's_vac_02', 'Quiero comunicar un posible error del sistema VAC.', '<h1>Quiero comunicar un posible error del sistema VAC.</h1>
<hr/>
<p>Si quieres comunicar un posible error en el sistema VAC, puedes usar este formulario. Nosotros empleamos estos formularios para detectar indicios de la existencia de errores en el sistema. Ten en cuenta, sin embargo, que en la mayoría de los casos no respondemos a los informes individuales.</p>
<form action="process_form.php" method="post" name="tsform">
<input name="f_page" type="hidden" value="s_vac_02"/>
<input name="f_language" type="hidden" value="Spanish"/>
<table align="center" cellpadding="0" cellspacing="2" width="90%">
<tr>
<td nowrap=""><p><strong>Tu dirección de email:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_2" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>Tu nombre de cuenta de Steam:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_1" type="text"/></td>
</tr>
<tr>
<td nowrap=""><p><strong>¿Tu sistema operativo?:</strong> </p></td>
<td width="100%"><input class="form_100p" name="f_10" type="text"/></td>
</tr>
<tr>
<td colspan="2" width="100%"><p><br/><strong>Descríbenos tu problema:</strong> </p></td>
</tr>
<tr>
<td colspan="2" width="100%">
<textarea class="form_100p" cols="10" name="f_4" rows="7"></textarea>
<script>
displaylimit("document.tsform.f_4",500)
</script>
</td>
</tr>
</table>
<p align="right"><input class="form_generic" name="" type="submit" value="submit"/></p>
</form>');
