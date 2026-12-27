<?php
/**
 * Mail to many people from the admin panel: the page of cafe_email.php and
 * bulk_email.php. The browser sends in small parts, so that a long list does not
 * end in a request that takes too long; every part goes on after the last address.
 */
require_once __DIR__ . '/admin_mail.php';
require_once __DIR__ . '/admin/admin_popup.php';

const CMS_BULK_MAIL_PART = 5;

/** Groups by key: label, and the query for the column "email". */
function cms_bulk_mail_cafe_groups(): array
{
    $accounts = fn(string $status): string => "SELECT email FROM cafe_accounts WHERE parent_id IS NULL AND status = '$status'";
    return [
        'cafes'   => ['All caf&eacute; signups and accounts', 'SELECT email FROM ccafe_registration UNION SELECT email FROM cafe_accounts WHERE parent_id IS NULL'],
        'pending' => ['Caf&eacute;s waiting for approval', $accounts('Pending')],
        'active'  => ['Approved caf&eacute;s', $accounts('Active')],
        'closed'  => ['Denied or closed caf&eacute;s', $accounts('Closed')],
    ];
}

/** The valid addresses of a group after $after, each once, in order. */
function cms_bulk_mail_recipients(PDO $db, string $query, string $after = '', int $limit = 0): array
{
    $stmt = $db->prepare("SELECT DISTINCT LOWER(TRIM(email)) AS address FROM ($query) AS people WHERE email LIKE '%_@_%' HAVING address > ? ORDER BY address");
    $stmt->execute([$after]);
    $valid = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $address) {
        if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
            $valid[] = $address;
            if ($limit && count($valid) === $limit) break;
        }
    }
    return $valid;
}

/** Answers the page's own requests. Call before admin_header.php, after cms_admin_guard(). */
function cms_bulk_mail_answer(PDO $db, array $groups): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    cms_admin_answer(function () use ($db, $groups): array {
        $group = $groups[is_string($_POST['group'] ?? null) ? $_POST['group'] : ''] ?? null;
        $text = fn(string $key): string => trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
        if (!$group) throw new DomainException('Please choose who gets the mail.');
        if ($text('subject') === '' || $text('message') === '') throw new DomainException('Please enter a subject and a message.');
        if (!cms_mail_ready()) throw new DomainException('No mail server is set. Please enter it in CMS Settings > Settings first.');
        $after = $text('after');
        $part = cms_bulk_mail_recipients($db, $group[1], $after, CMS_BULK_MAIL_PART);
        if ($after === '') {
            cms_admin_log('Mail to ' . html_entity_decode($group[0]) . ': ' . mb_substr($text('subject'), 0, 80));
        }
        $failed = [];
        foreach ($part as $address) {
            try {
                cms_send_mail($address, str_replace(["\r", "\n"], ' ', $text('subject')), $text('message'));
            } catch (RuntimeException $e) {
                $failed[] = $address . ': ' . $e->getMessage();
            }
        }
        return ['sent' => count($part) - count($failed), 'failed' => $failed, 'after' => end($part) ?: '', 'done' => count($part) < CMS_BULK_MAIL_PART];
    });
}

function cms_bulk_mail_page(PDO $db, array $groups, string $title, string $about): void
{
    $counts = array_map(fn(array $group): int => count(cms_bulk_mail_recipients($db, $group[1])), $groups);
    echo cms_admin_popup_assets();
    ?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<h2><?php echo $title; ?></h2>
<p class="page-description" style="color:#666;margin-bottom:15px;"><?php echo $about; ?></p>
<?php if (!cms_mail_ready()): ?><p style="padding:10px;border:1px solid #e0c060;background:#fff8e1;color:#222;">No mail server is set, so nothing can be sent yet. Enter it in <a href="settings.php">CMS Settings &gt; Settings</a>.</p><?php endif; ?>
<form id="mailForm">
<p><label><strong>To</strong><br><select name="group" style="padding:7px;min-width:320px;">
<?php foreach ($groups as $key => $group): ?><option value="<?php echo $key; ?>" data-count="<?php echo $counts[$key]; ?>"><?php echo $group[0] . ' (' . $counts[$key] . ')'; ?></option><?php endforeach; ?>
</select></label></p>
<p><label><strong>Subject</strong><br><input type="text" name="subject" maxlength="200" required style="width:100%;padding:7px;box-sizing:border-box;"></label></p>
<p><label><strong>Message</strong> (plain text)<br><textarea name="message" required style="width:100%;height:260px;padding:7px;box-sizing:border-box;"></textarea></label></p>
<p><button type="submit" class="btn btn-primary"<?php echo cms_mail_ready() ? '' : ' disabled'; ?>>Send</button> <button type="button" class="btn" id="mailStop" style="display:none">Stop</button></p>
</form>
<p id="mailMessage" role="status" style="font-weight:bold"></p>
<ul id="mailFailed" style="color:#a00000"></ul>
</div>
<script>
$(function () {
    var token = <?php echo json_encode(cms_get_csrf_token()); ?>, $form = $('#mailForm'), $said = $('#mailMessage'), stopped = false;
    $('#mailStop').on('click', function () { stopped = true; });
    $form.on('submit', function (e) {
        e.preventDefault();
        var $to = $form.find('[name=group] option:selected'), total = Number($to.data('count')), sent = 0, failed = 0, fields = $form.serialize();
        if (!total) { $said.text('Nobody in this group has a mail address.'); return; }
        if (!confirm('Send this mail to ' + total + ' ' + (total === 1 ? 'address' : 'addresses') + '?')) return;
        stopped = false;
        $('#mailFailed').empty();
        $form.find('[type=submit]').prop('disabled', true);
        $('#mailStop').show();
        function end(text) { $said.text(text); $form.find('[type=submit]').prop('disabled', false); $('#mailStop').hide(); }
        (function part(after) {
            adminPost(location.pathname.split('/').pop(), fields + '&after=' + encodeURIComponent(after), token, $said).done(function (answer) {
                sent += answer.sent;
                failed += answer.failed.length;
                answer.failed.forEach(function (line) { $('<li>').text(line).appendTo('#mailFailed'); });
                var text = 'Sent to ' + sent + ' of ' + total + (failed ? ', ' + failed + ' failed' : '') + '.';
                if (answer.done) end(text + ' Done.');
                else if (stopped) end(text + ' Stopped.');
                else { $said.text(text); part(answer.after); }
            }).fail(function () { end($said.text() + ' ' + sent + ' were sent before that.'); });
        }(''));
    });
});
</script>
    <?php
}
