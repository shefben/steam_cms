<?php
/** Mail to the cafés that signed up. Everybody else: bulk_email.php. */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_signups']);
require_once __DIR__ . '/../bulk_mail.php';
require_once __DIR__ . '/../cafe_accounts.php';
$db = cms_get_db();
cafe_accounts_ensure_schema($db);
$groups = cms_bulk_mail_cafe_groups();
cms_bulk_mail_answer($db, $groups);
require_once __DIR__ . '/admin_header.php';
cms_bulk_mail_page($db, $groups, 'Email Cafe Signups', 'Write to the caf&eacute;s that signed up, for example to those that still wait for approval.');
include __DIR__ . '/admin_footer.php';
