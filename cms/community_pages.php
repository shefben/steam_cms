<?php
/**
 * The admin pages of the community, in the order of the menu.
 *
 * The one list for the menu (sql/install_admin_nav_links.php and the filter in
 * admin_header.php) and for the pages' own check, cms_community_page() in
 * community_bridge.php. One of the permissions is enough for a page; what
 * somebody may do on it is checked by the community's shared functions.
 */

/** Menu entry that holds the pages. */
const CMS_COMMUNITY_MENU = 'community_management';

const CMS_COMMUNITY_PERMISSIONS = [
    'community_moderate'   => 'Community: Moderate Content and Members',
    'community_members'    => 'Community: Manage Members',
    'community_ban_steam'  => 'Community: Ban Steam Accounts',
    'community_groups'     => 'Community: Manage Groups',
    'community_appearance' => 'Community: Manage Themes, Game Art and Widgets',
    'community_settings'   => 'Community: Manage Settings and Maintenance',
    'community_moderators' => 'Community: Manage Moderators',
    'community_ip_log'     => 'Community: View IP Addresses',
];

const CMS_COMMUNITY_PAGES = [
    // file => [label, icon, permissions]
    'community_dashboard.php'  => ['Community Dashboard', '📊', ['community_moderate', 'community_members', 'community_ban_steam', 'community_groups',
        'community_appearance', 'community_settings', 'community_moderators', 'community_ip_log']],
    // Whoever manages members may also moderate, see ManageActor::cms().
    'community_members.php'    => ['Members', '👥', ['community_moderate', 'community_members', 'community_ban_steam']],
    'community_groups.php'     => ['Groups', '👪', ['community_groups', 'community_moderate', 'community_members']],
    'community_reports.php'    => ['Reports', '🚩', ['community_moderate', 'community_members']],
    'community_content.php'    => ['Content', '🖼️', ['community_moderate', 'community_members']],
    'community_moderators.php' => ['Moderators', '🛡️', ['community_moderators']],
    'community_appearance.php' => ['Themes & Game Art', '🎨', ['community_appearance']],
    'community_widgets.php'    => ['Widgets', '🧩', ['community_appearance']],
    // Also holds the list of IP addresses.
    'community_settings.php'   => ['Settings & Maintenance', '⚙️', ['community_settings', 'community_ip_log']],
    'community_log.php'        => ['Community Activity Log', '📜', ['community_members', 'community_moderators']],
];
