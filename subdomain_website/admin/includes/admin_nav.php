<?php
/**
 * Shared admin sidebar renderer.
 */

if (function_exists('enforceInstallerRemovalForAdmin')) {
    enforceInstallerRemovalForAdmin();
}

if (!function_exists('renderAdminSidebar')) {
    function renderAdminSidebar(string $activePage = ''): string
    {
        $navItems = [
            'dashboard' => [
                'label' => 'Dashboard',
                'icon' => 'fas fa-tachometer-alt',
                'href' => 'dashboard.php',
            ],
            'enhanced_dashboard' => [
                'label' => 'Enhanced Dashboard',
                'icon' => 'fas fa-chart-line',
                'href' => 'enhanced_dashboard.php',
            ],
            'users' => [
                'label' => 'Manage Users',
                'icon' => 'fas fa-users',
                'href' => 'users.php',
            ],
            'subdomains' => [
                'label' => 'Manage Subdomains',
                'icon' => 'fas fa-sitemap',
                'href' => 'subdomains.php',
            ],
            'domains' => [
                'label' => 'Manage Domains',
                'icon' => 'fas fa-globe',
                'href' => 'domains.php',
            ],
            'announcements' => [
                'label' => 'Announcements',
                'icon' => 'fas fa-bullhorn',
                'href' => 'announcements.php',
            ],
            'dns_records' => [
                'label' => 'DNS Records',
                'icon' => 'fas fa-database',
                'href' => 'dns_records.php',
            ],
            'support_tickets' => [
                'label' => 'Support Tickets',
                'icon' => 'fas fa-life-ring',
                'href' => 'support_tickets.php',
            ],
            'newsletters' => [
                'label' => 'Email Campaigns',
                'icon' => 'fas fa-envelope-open-text',
                'href' => 'newsletters.php',
            ],
            'audit_logs' => [
                'label' => 'Audit Logs',
                'icon' => 'fas fa-history',
                'href' => 'audit_logs.php',
            ],
            'system_health' => [
                'label' => 'System Health',
                'icon' => 'fas fa-heartbeat',
                'href' => 'system_health.php',
            ],
            'error_logs' => [
                'label' => 'Error Logs',
                'icon' => 'fas fa-bug',
                'href' => 'error_logs.php',
            ],
            'system_settings' => [
                'label' => 'System Settings',
                'icon' => 'fas fa-sliders-h',
                'href' => 'system_settings.php',
            ],
            'blocked_subdomains' => [
                'label' => 'Banned Subdomains',
                'icon' => 'fas fa-ban',
                'href' => 'blocked_subdomains.php',
            ],
            'groups' => [
                'label' => 'Access Groups',
                'icon' => 'fas fa-layer-group',
                'href' => 'groups.php',
            ],
        ];

        $secondaryItems = [
            [
                'label' => 'User Dashboard',
                'icon' => 'fas fa-user',
                'href' => '../dashboard.php',
            ],
            [
                'label' => 'Logout',
                'icon' => 'fas fa-sign-out-alt',
                'href' => '../logout.php',
            ],
        ];

        ob_start();
        ?>
        <div class="p-3">
            <h4 class="text-white mb-4">
                <i class="fas fa-shield-alt"></i> Admin Panel
            </h4>
            <nav class="nav flex-column">
                <?php foreach ($navItems as $key => $item): ?>
                    <?php
                    $isActive = $activePage === $key;
                    $href = htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8');
                    $icon = htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8');
                    $label = htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <a class="nav-link<?= $isActive ? ' active' : '' ?>" href="<?= $href ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                        <i class="<?= $icon ?>"></i> <?= $label ?>
                    </a>
                <?php endforeach; ?>
                <hr class="text-white-50">
                <?php foreach ($secondaryItems as $item): ?>
                    <?php
                    $href = htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8');
                    $icon = htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8');
                    $label = htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <a class="nav-link" href="<?= $href ?>">
                        <i class="<?= $icon ?>"></i> <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}
