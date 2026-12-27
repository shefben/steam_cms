<?php
/** Mail to any group of people the site knows. The cafés have a page of their own too: cafe_email.php. */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_settings']);
require_once __DIR__ . '/../bulk_mail.php';
require_once __DIR__ . '/../cafe_accounts.php';
$db = cms_get_db();
cafe_accounts_ensure_schema($db);
$groups = ['admins' => ['Administrators of this panel', 'SELECT email FROM admin_users']];
if (cms_community_available()) {
    $groups = ['steam' => ['Steam accounts', 'SELECT AccountEmailAddress AS email FROM `' . CMS_COMMUNITY_DATABASE . '`.userregistry']] + $groups;
}
$groups += ['cafes' => cms_bulk_mail_cafe_groups()['cafes']];
cms_bulk_mail_answer($db, $groups);
require_once __DIR__ . '/admin_header.php';
cms_bulk_mail_page($db, $groups, 'Bulk Email', 'Write to everybody in one group. Each address gets a mail of its own and sees no other address.');
include __DIR__ . '/admin_footer.php';
