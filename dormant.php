<?php
/**
 * "We haven't seen you lately" page for unused Steam accounts (2004).
 *
 *   index.php?area=dormant                     no account: the plain notice
 *   index.php?area=dormant&accountID=<id>      poll for that emulator account
 *
 * accountID is the account's UniqueID in stmserver.userregistry; its
 * UniqueUserName is shown on the page. The archived link form
 * (&account=<name>) is still accepted. Answers are stored in
 * support_requests (page 'dormant': f1 account name, f2 account id,
 * f3 reason, f4 comments) and listed in the admin Requests Viewer.
 * Markup from archived_steampowered/2004/dormant.html.
 */
require_once __DIR__ . '/cms/db.php';
require_once __DIR__ . '/cms/template_engine.php';

const DORMANT_REASONS = [
    "I actually have been using Steam, I've just been logging in with a different account." => 'I <i>have</i> been using Steam, I just haven\'t been using the account <b>%s</b>.',
    'I have a technical problem with Steam.' => null,
    'My CD-Key no longer works.' => null,
    'I generally have not enjoyed the experience of using Steam.' => null,
    'I went back to playing Counter-Strike 1.5 via WON.' => null,
    'Cheating in multiplayer games has forced me to quit.' => null,
    "I'm on my summer break from college and don't have high-speed internet access." => null,
    "I'm waiting for Half-Life 2 to be available." => null,
    "I've moved on to playing other games." => null,
    "I'm taking a break from Steam games, but I plan on coming back." => null,
    "My problem isn't listed here." => null,
];

/** [UniqueID, UniqueUserName] of the emulator account, or null. */
function dormant_find_account(): ?array
{
    $id = $_POST['accountID'] ?? $_GET['accountID'] ?? $_GET['accountid'] ?? null;
    $name = $_POST['account'] ?? $_GET['account'] ?? null;
    try {
        $db = cms_get_db();
        if ($id !== null && ctype_digit((string)$id)) {
            $st = $db->prepare('SELECT UniqueID, UniqueUserName FROM stmserver.userregistry WHERE UniqueID = ?');
            $st->execute([(int)$id]);
        } elseif (is_string($name) && $name !== '') {
            $st = $db->prepare('SELECT UniqueID, UniqueUserName FROM stmserver.userregistry WHERE UniqueUserName = ?');
            $st->execute([$name]);
        } else {
            return null;
        }
        $row = $st->fetch(PDO::FETCH_NUM);
        return $row ? [(int)$row[0], (string)$row[1]] : null;
    } catch (Throwable $e) {
        return null; // emulator database not available
    }
}

function dormant_heading(string $title, bool $upper = false): string
{
    return '<div class="content" id="container">' . "\n"
        . '<h1' . ($upper ? ' style="text-transform:uppercase;"' : '') . '>' . $title . "</h1>\n"
        . '<h2>WE <em>HAVEN\'T SEEN YOU LATELY...</em></h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br>' . "\n"
        . "<br>\n<div class=\"narrower\">\n";
}

function dormant_poll(int $id, string $user): string
{
    $u = htmlspecialchars($user, ENT_QUOTES);
    $rows = '';
    $n = 0;
    foreach (DORMANT_REASONS as $value => $label) {
        $n++;
        $text = $label === null ? htmlspecialchars($value) : sprintf($label, $u);
        $rows .= "<!-- option $n -->\n\n"
            . "<tr onMouseOver=\"this.bgColor='#3E4637';\" onMouseOut=\"this.bgColor='#4C5844';\" style=\"cursor: pointer;\">\n"
            . "\t<td valign=\"top\" nowrap><input type=\"radio\" id=\"rb$n\" name=\"reason\" value=\"" . htmlspecialchars($value, ENT_QUOTES) . "\" onClick=\"areason=1;\">&nbsp;&nbsp;</td>\n"
            . "\t<td valign=\"top\" width=\"100%\"><label for=\"rb$n\"><p style=\"width: 100%;\">$text</p></label></td>\n"
            . "</tr>\n<tr>\n\t<td colspan=\"2\" height=\"5\"><spacer></td>\n</tr>\n\n";
    }

    return dormant_heading($u, true) . <<<HTML
<p>
Thanks for taking the time to visit this page and give us a bit of information about your use of Steam.<br>
<br>
We've noticed that your Steam account, <b>$u</b>, hasn't been used to log into Steam in the last 30 days.<br>
<br>
<div style="background: #4C5844; border: solid; border-color: black; border-width: 6px; padding:24px 0px 24px 24px;">
<p>What is the main reason that you haven't used Steam lately?</p>

<script language="JavaScript">
<!-- Begin
areason = 0;  // 0 means 'no', 1 means 'yes'
//  End -->
</script>

<form action="index.php?area=dormant" method="post">
<input type="hidden" name="area" value="dormant">
<input type="hidden" name="accountID" value="$id">
<table width="100%" cellspacing="0" cellpadding="0">

$rows<!-- feedback text entry -->

<tr>
	<td colspan="2" valign="top" nowrap><br>
	Comments (optional):<br>
	<textarea maxlength="300" cols="10" rows="7" name="feedback"
	style="font-family: Verdana;
	    font-color: Black;
	    width: 80%;
	    background-color: #495141;
	    border-style:solid;
	    border-width:1px;
	    border-top-color:#1C261E;
	    border-right-color:#818D7C;
	    border-bottom-color:#818D7C;
	    border-left-color:#1C261E;
	    color:#BFBA50;
	    scrollbar-base-color: #4C5844;"
	></textarea><br><br>
	</td>
</tr>
<tr>
	<td colspan="2" height="5"><spacer></td>
</tr>

</table>
<br>
<p><input type="submit" name="perform" value="submit" onClick="if (areason == 1) return true; else { alert('Please select a reason before submitting this form.'); return false; }"></p>

</form>
</div> <!-- end of black-border box -->

</div>
</div>
HTML;
}

header('Cache-Control: no-store, private');     // about one account: not for any cache
$account = dormant_find_account();

if ($account === null) {
    $content = dormant_heading('UNUSED STEAM ACCOUNT')
        . '<p><em>No account name was specified. If you recently received an email from Gabe Newell, '
        . "please click on the link in that message. Thanks for your participation.</em></p>\n\n</div>\n</div>";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && array_key_exists((string)($_POST['reason'] ?? ''), DORMANT_REASONS)) {
    [$id, $user] = $account;
    $feedback = mb_substr(trim((string)($_POST['feedback'] ?? '')), 0, 300);
    cms_insert_support_request('dormant', [$user, (string)$id, (string)$_POST['reason'], $feedback]);
    $content = dormant_heading(htmlspecialchars($user, ENT_QUOTES), true)
        . "<p>Thanks for taking the time to tell us why you haven't been using Steam lately. "
        . "Your feedback has been recorded.</p>\n\n</div>\n</div>";
} else {
    $content = dormant_poll(...$account);
}

cms_render_template(cms_theme_layout('default.twig', cms_get_current_theme()), [
    'page_title' => 'Dormant User',
    'content'    => $content,
    'content_is_html' => true,  // has the account's name in it
    'show_title' => false,
]);
