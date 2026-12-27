<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../template_engine.php';
require_once __DIR__ . '/../plugin_api.php'; // load plugin system
require_once __DIR__ . '/../cache_manager.php'; // load cache system
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/breadcrumbs.php';
require_once __DIR__ . '/admin_popup.php';
require_once __DIR__ . '/../community_bridge.php';

$admin_theme = cms_get_setting('admin_theme', 'v2');
$theme_dir   = dirname(__DIR__, 2) . "/themes/{$admin_theme}_admin";
$base_url    = cms_base_url();
$theme_url   = ($base_url ? $base_url : '') . "/themes/{$admin_theme}_admin";
if (!is_dir($theme_dir)) {
    $theme_dir = dirname(__DIR__, 2) . "/themes/default_admin";
    $theme_url = ($base_url ? $base_url : '') . "/themes/default_admin";
}

$page_id     = basename($_SERVER['SCRIPT_NAME'], '.php');
$page_title  = ucwords(str_replace('_', ' ', $page_id));
$admin_layout = cms_admin_layout($page_id . '.twig', $admin_theme);

// AJAX requests (jQuery sends X-Requested-With automatically) must never have
// the full HTML document buffered/emitted around them. Pages that echo JSON
// or plain text and exit() rely on nothing else having written to the output
// buffer first, otherwise the buffered HTML preamble gets flushed alongside
// their response and corrupts it (breaks dataType:'json' parsing silently).
$is_xhr = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$admin_header_buffering = ($admin_layout && !$is_xhr);
if ($admin_header_buffering) {
    ob_start();
}

$admin_id = cms_current_admin();
$db = cms_get_db();
$stmt = $db->prepare('SELECT username FROM admin_users WHERE id=?');
$stmt->execute([$admin_id]);
$admin_name = $stmt->fetchColumn() ?: 'admin';

// Auto-clear cache on any POST request (saves/updates)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
    // Check if this is a form submission that modifies data
    $save_indicators = ['save', 'submit', 'update', 'create', 'delete', 'import', 'upload'];
    $is_save_operation = false;
    
    foreach ($save_indicators as $indicator) {
        if (isset($_POST[$indicator]) || 
            array_key_exists($indicator, $_POST) || 
            strpos(strtolower(implode('', array_keys($_POST))), $indicator) !== false) {
            $is_save_operation = true;
            break;
        }
    }
    
    // Also check for common button names and form actions
    foreach ($_POST as $key => $value) {
        if (is_string($key) && (
            stripos($key, 'save') !== false ||
            stripos($key, 'submit') !== false ||
            stripos($key, 'update') !== false ||
            stripos($key, 'create') !== false ||
            stripos($key, 'delete') !== false ||
            stripos($key, 'import') !== false ||
            stripos($key, 'upload') !== false
        )) {
            $is_save_operation = true;
            break;
        }
    }
    
    if ($is_save_operation) {
        // PERFORMANCE: Selective cache invalidation based on the page being saved
        $page = basename($_SERVER['PHP_SELF'], '.php');
        $context = 'templates'; // Default

        // Map admin pages to cache contexts
        $contextMap = [
            'news' => 'news',
            'news_edit' => 'news',
            'sidebar_sections' => 'sidebar',
            'sidebar_edit' => 'sidebar',
            'theme_settings' => 'theme',
            'settings' => 'settings',
            'download_files' => 'download',
            'support_pages' => 'support',
            'storefront_games' => 'storefront',
            'storefront_packages' => 'storefront',
        ];

        $context = $contextMap[$page] ?? 'templates';

        // Use selective cache clearing instead of clearing everything
        require_once __DIR__ . '/../cache_manager.php';
        // Not for somebody whom the page refuses: with the token of the panel now,
        // else once the page's permission check has passed.
        $clear_cache = function () use ($context): void {
            // Store cache clear notification for display
            $_SESSION['cache_cleared'] = cms_clear_selective_cache($context);
            $_SESSION['cache_context'] = $context;
        };
        if (is_string($_POST['csrf_token'] ?? null) && cms_verify_csrf($_POST['csrf_token'])) {
            $clear_cache();
        } else {
            cms_after_permission($clear_cache);
        }
    }
}

$notes = cms_get_unread_notifications($admin_id);
$notifications_html = '';

// Add cache clear notification if available
if (isset($_SESSION['cache_cleared'])) {
    $cleared = (int)$_SESSION['cache_cleared'];
    if ($cleared > 0) {
        $notifications_html .= '<div class="cache-notification" style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 8px; margin: 4px 0; border-radius: 4px;">';
        $notifications_html .= "✓ Cache cleared automatically ({$cleared} files removed)";
        $notifications_html .= '</div>';
    }
    unset($_SESSION['cache_cleared']);
}

if ($notes) {
    $notifications_html = '<div class="notifications"><ul>';
    foreach ($notes as $n) {
        $id   = (int)$n['id'];
        $type = htmlspecialchars($n['type']);
        $msg  = htmlspecialchars($n['message']);
        $notifications_html .= "<li><strong>{$type}</strong>: {$msg} <button class=\"notify-dismiss\" data-id=\"{$id}\" aria-label=\"Dismiss\">&times;</button></li>";
    }
    $notifications_html .= '</ul></div>';
}

// Load navigation items from database
$nav_items = json_decode(cms_get_setting('nav_items', '[]'), true) ?: [];

// Allow plugins to provide additional sidebar links grouped under a Plugins parent
// PERFORMANCE: Only load admin-type plugins (not template plugins)
cms_load_plugins(CMS_PLUGIN_TYPE_ADMIN);
$plugin_links = cms_plugin_sidebar_links();
if (!empty($plugin_links)) {
    foreach ($plugin_links as &$pl) {
        if (empty($pl['parent'])) {
            $pl['parent'] = 'plugins.php';
        }
    }
    unset($pl);
    $nav_items[] = ['file' => 'plugins.php', 'label' => 'Plugins', 'visible' => 1, 'icon' => '🔌'];
    $nav_items = array_merge($nav_items, $plugin_links);
}

$nav_items = cms_community_filter_menu($nav_items);

// Organize items by parent
$items_by_parent = [];
foreach ($nav_items as $item) {
    if (!($item['visible'] ?? 1)) {
        continue;
    }
    $parent = $item['parent'] ?? '';
    $items_by_parent[$parent][] = $item;
}

$use_spans = ($admin_theme === 'neon');

// Whether a menu entry is the page being shown: the same file, with the entry's own parameters
$is_current = function (string $url) use ($page_id): bool {
    [$file, $query] = explode('?', $url, 2) + [1 => ''];
    if (preg_replace('#^.*/cms/admin/#', '', $file) !== $page_id . '.php') return false;
    parse_str($query, $params);
    foreach ($params as $name => $value) {
        if (($_GET[$name] ?? null) !== $value) return false;
    }
    return true;
};

// Determine if a menu branch contains the active page
$has_active = function (string $file) use (&$has_active, $items_by_parent, $is_current): bool {
    static $cache = [];
    if (isset($cache[$file])) return $cache[$file];
    
    foreach ($items_by_parent[$file] ?? [] as $child) {
        $chk = $child['url'] ?? $child['file'];
        if ($is_current($chk) || $has_active($child['file'])) {
            return $cache[$file] = true;
        }
    }
    return $cache[$file] = false;
};

// Render menu items recursively
$render_items = function (string $parent, int $depth = 0) use (&$render_items, $items_by_parent, $use_spans, $has_active, $is_current): string {
    if ($depth > 10) return ''; // Prevent infinite recursion
    $html = '';
    foreach ($items_by_parent[$parent] ?? [] as $item) {
        $file = $item['file'];
        $label = cms_admin_translate($item['label']);
        $url = $item['url'] ?? $file;
        $icon = $item['icon'] ?? '';
        // Prevent item from being its own parent
        $children = ($file !== $parent) ? ($items_by_parent[$file] ?? []) : [];
        $link = $children ? '#' : $url;
        $active = $is_current($url) ? ' class="active"' : '';
        $open = $children && ($active || $has_active($file));
        if ($open && !$active) {
            $active = ' class="active"';
        }
        if ($use_spans) {
            $icon_html = $icon !== '' ? '<span class="nav-icon">' . htmlspecialchars($icon) . '</span>' : '';
            $label_html = '<span class="nav-label">' . htmlspecialchars($label) . '</span>';
            $text = $icon_html . $label_html;
        } else {
            $text = htmlspecialchars(trim(($icon ? $icon . ' ' : '') . $label));
        }
        if ($children) {
            $parent_id = preg_replace('/\.php$/', '', $file) . '-parent';
            $sub_id = preg_replace('/\.php$/', '', $file) . '-sub';
            $html .= '<li id="' . $parent_id . '"><a href="' . $link . '"' . $active . '>' . $text . '</a>';
            $html .= '<button class="submenu-toggle" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="' . $sub_id . '"></button>';
            $style = $open ? 'display:block' : 'display:none';
            $html .= '<ul class="sub-menu" id="' . $sub_id . '" style="' . $style . '">' . $render_items($file, $depth + 1) . '</ul></li>';
        } else {
            $html .= '<li><a href="' . $link . '"' . $active . '>' . $text . '</a></li>';
        }
    }
    return $html;
};

$nav_html = '<ul class="nav-menu">' . $render_items('') . '</ul>';

// Load universal admin CSS and JavaScript resources
if ($admin_header_buffering) {
    // Add standard HTML document elements
    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="en">' . "\n";
    echo '<head>' . "\n";
    echo '    <meta charset="utf-8">' . "\n";
    echo '    <meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
    echo '    <title>' . ($page_title ?? 'CMS Admin') . '</title>' . "\n";
    
    // Add universal CSS resources
    echo '    <!-- Universal Admin CSS Resources -->' . "\n";
    echo '    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">' . "\n";
    echo '    <link rel="stylesheet" href="' . $base_url . '/cms/admin/css/filepond.min.css">' . "\n";
    echo '    <link rel="stylesheet" href="' . $base_url . '/cms/admin/css/reliable-file-picker.css">' . "\n";
    
    // Add JavaScript resources
    echo '    <!-- Universal Admin JavaScript Resources -->' . "\n";
    echo '    <script>window.CMS_BASE_URL = ' . json_encode($base_url) . ';</script>' . "\n";
    echo '    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>' . "\n";
    echo '    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>' . "\n";
    echo '    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>' . "\n";
    echo '    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>' . "\n";
    echo '    <script src="' . $base_url . '/cms/admin/js/filepond.min.js"></script>' . "\n";
    echo '    <script src="' . $base_url . '/cms/admin/js/reliable-file-picker.js?v=' . (int)filemtime(__DIR__ . '/js/reliable-file-picker.js') . '"></script>' . "\n";
}

if (!$admin_layout && !$is_xhr) {
    include "$theme_dir/header.php";
}
?>
