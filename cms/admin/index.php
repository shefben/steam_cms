<?php
require_once 'admin_header.php';
$db = cms_get_db();

require_once __DIR__ . '/../cache_manager.php';
$cache = cms_cache_manager();
$dashboard_data_json = $cache->get('dashboard_stats', 'admin', 3600); // 1 hour TTL
if ($dashboard_data_json) {
    $dashboard_data = json_decode($dashboard_data_json, true);
    $total = $dashboard_data['total'];
    $popular = $dashboard_data['popular'];
    $weekly = $dashboard_data['weekly'];
    $monthly = $dashboard_data['monthly'];
    $news_count = $dashboard_data['news_count'];
    $faq_count = $dashboard_data['faq_count'];
    $user_count = $dashboard_data['user_count'];
    $signup_count = $dashboard_data['signup_count'];
} else {
    // gather visit stats
    $total = (int)$db->query("SELECT SUM(views) FROM page_views")->fetchColumn();
    // top pages in last month
    $popular = $db->query("SELECT page, SUM(views) v FROM page_views WHERE date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) GROUP BY page ORDER BY v DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    // visits per week (last 12 weeks)
    $weekly = [];
    $start = new DateTime('monday this week');
    $start->modify('-11 week');
    for($i=0;$i<12;$i++){
        $weekly[$start->format('M j')] = 0;
        $start->modify('+1 week');
    }
    $rows = $db->query("SELECT YEARWEEK(date,3) wk, MIN(date) start_date, SUM(views) v FROM page_views WHERE date>=DATE_SUB(CURDATE(),INTERVAL 12 WEEK) GROUP BY wk ORDER BY wk")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $r){
        $label = date('M j', strtotime($r['start_date']));
        $weekly[$label] = (int)$r['v'];
    }
    // visits per month (last 12 months)
    $monthly = [];
    $start = new DateTime('first day of this month');
    $start->modify('-11 month');
    for($i=0;$i<12;$i++){
        $monthly[$start->format('M Y')] = 0;
        $start->modify('+1 month');
    }
    $rows = $db->query("SELECT DATE_FORMAT(date,'%Y-%m') ym, SUM(views) v FROM page_views WHERE date>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY ym ORDER BY ym")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $r){
        $label = date('M Y', strtotime($r['ym'].'-01'));
        $monthly[$label] = (int)$r['v'];
    }
    // other counts
    $news_count = (int)$db->query("SELECT COUNT(*) FROM news")->fetchColumn();
    $faq_count = (int)$db->query("SELECT COUNT(*) FROM faq_content")->fetchColumn();
    $user_count = (int)$db->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    $signup_count = (int)$db->query("SELECT COUNT(*) FROM ccafe_registration")->fetchColumn();

    $cache->set('dashboard_stats', json_encode([
        'total' => $total,
        'popular' => $popular,
        'weekly' => $weekly,
        'monthly' => $monthly,
        'news_count' => $news_count,
        'faq_count' => $faq_count,
        'user_count' => $user_count,
        'signup_count' => $signup_count
    ]), 'admin');
}

$popular_page = $popular ? $popular[0]['page'] : 'N/A';
// server info
$php_version = phpversion();
$mysql_version = $db->query("SELECT VERSION()")->fetchColumn();
?>
<div class="stat-header">
    <h2>Admin Dashboard</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Admin dashboard providing an overview and quick links to CMS management pages.</p>
    <div class="stats">
        <?php $active_theme = cms_get_setting('theme', '2004') ?: '2004'; ?>
        <table class="data-table">
            <tr><th colspan="2">Active Site Theme</th></tr>
            <tr><td>Era</td><td><strong><?php echo htmlspecialchars(cms_theme_era_label($active_theme)); ?></strong></td></tr>
            <tr><td>Template</td><td><?php echo htmlspecialchars($active_theme); ?></td></tr>
            <tr><td colspan="2"><a href="theme.php">Change theme</a></td></tr>
        </table>
        <table class="data-table">
            <tr><th colspan="2">Site Stats</th></tr>
            <tr><td>Total Visits</td><td><?php echo $total; ?></td></tr>
            <tr><td>News Articles</td><td><?php echo $news_count; ?></td></tr>
            <tr><td>FAQ Entries</td><td><?php echo $faq_count; ?></td></tr>
            <tr><td>Admin Users</td><td><?php echo $user_count; ?></td></tr>
            <tr><td>Café Signups</td><td><?php echo $signup_count; ?></td></tr>
        </table>
        <table class="data-table">
            <tr><th colspan="2">Server Info</th></tr>
            <tr><td>PHP Version</td><td><?php echo htmlspecialchars($php_version); ?></td></tr>
            <tr><td>MySQL Version</td><td><?php echo htmlspecialchars($mysql_version); ?></td></tr>
        </table>
        <table class="data-table">
            <tr><th colspan="2">Top Pages (30 days)</th></tr>
            <?php foreach($popular as $p): ?>
            <tr><td><?php echo htmlspecialchars($p['page']); ?></td><td><?php echo $p['v']; ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<div class="charts-section">
    <div class="chart-card">
        <div class="chart-header">
            <h3>Site Visits</h3>
            <div class="chart-controls" aria-label="View range controls">
                <button id="showWeekly" class="btn btn-small" aria-pressed="true">Weekly</button>
                <button id="showMonthly" class="btn btn-small" aria-pressed="false">Monthly</button>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="visitsChart" role="img" aria-label="Visits over time"></canvas>
        </div>
    </div>
    <div class="chart-card">
        <div class="chart-header">
            <h3>Top Pages</h3>
        </div>
        <div class="chart-container">
            <canvas id="pagesChart" role="img" aria-label="Top pages last month"></canvas>
        </div>
    </div>
</div>
<script>
const weeklyLabels = <?php echo json_encode(array_keys($weekly)); ?>;
const weeklyData = <?php echo json_encode(array_values($weekly)); ?>;
const monthlyLabels = <?php echo json_encode(array_keys($monthly)); ?>;
const monthlyData = <?php echo json_encode(array_values($monthly)); ?>;
const pagesLabels = <?php echo json_encode(array_column($popular,'page')); ?>;
const pagesData = <?php echo json_encode(array_column($popular,'v')); ?>;
// Chart.js configuration for neon theme
Chart.defaults.color = '#e0e0e0';
Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.1)';
Chart.defaults.backgroundColor = 'rgba(255, 255, 255, 0.05)';

const visitsCtx = document.getElementById('visitsChart').getContext('2d');
let visitsChart = new Chart(visitsCtx, {
    type: 'line',
    data: { 
        labels: weeklyLabels, 
        datasets: [{ 
            label: 'Visits', 
            data: weeklyData, 
            borderColor: '#00ffff', 
            backgroundColor: 'rgba(0, 255, 255, 0.1)', 
            tension: 0.4, 
            pointRadius: 5,
            pointBackgroundColor: '#00ffff',
            pointBorderColor: '#ff00ff',
            pointBorderWidth: 2,
            pointHoverRadius: 8,
            pointHoverBackgroundColor: '#ff00ff',
            pointHoverBorderColor: '#00ffff',
            fill: true,
            shadowColor: 'rgba(0, 255, 255, 0.5)',
            shadowBlur: 10
        }] 
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false,
        plugins: { 
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(26, 26, 26, 0.9)',
                titleColor: '#00ffff',
                bodyColor: '#e0e0e0',
                borderColor: '#ff00ff',
                borderWidth: 2,
                cornerRadius: 8,
                displayColors: false
            }
        }, 
        scales: { 
            x: { 
                display: true,
                grid: {
                    color: 'rgba(255, 0, 255, 0.1)',
                    borderColor: 'rgba(255, 0, 255, 0.3)'
                },
                ticks: {
                    color: '#e0e0e0'
                }
            }, 
            y: { 
                beginAtZero: true, 
                suggestedMax: 1, 
                grid: {
                    color: 'rgba(0, 255, 255, 0.1)',
                    borderColor: 'rgba(0, 255, 255, 0.3)'
                },
                ticks: { 
                    precision: 0,
                    color: '#e0e0e0'
                }
            } 
        },
        elements: {
            point: {
                hoverBorderWidth: 3
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    }
});

document.getElementById('showWeekly').addEventListener('click', function(){
    this.setAttribute('aria-pressed','true');
    document.getElementById('showMonthly').setAttribute('aria-pressed','false');
    visitsChart.data.labels = weeklyLabels;
    visitsChart.data.datasets[0].data = weeklyData;
    visitsChart.update();
});

document.getElementById('showMonthly').addEventListener('click', function(){
    this.setAttribute('aria-pressed','true');
    document.getElementById('showWeekly').setAttribute('aria-pressed','false');
    visitsChart.data.labels = monthlyLabels;
    visitsChart.data.datasets[0].data = monthlyData;
    visitsChart.update();
});

new Chart(document.getElementById('pagesChart').getContext('2d'), {
    type: 'bar',
    data: { 
        labels: pagesLabels, 
        datasets: [{ 
            label: 'Views', 
            data: pagesData, 
            backgroundColor: ['#ff00ff', '#00ffff', '#ffff00', '#ff0080', '#8000ff'],
            borderColor: ['#ff00ff', '#00ffff', '#ffff00', '#ff0080', '#8000ff'],
            borderWidth: 2,
            hoverBackgroundColor: ['rgba(255, 0, 255, 0.8)', 'rgba(0, 255, 255, 0.8)', 'rgba(255, 255, 0, 0.8)', 'rgba(255, 0, 128, 0.8)', 'rgba(128, 0, 255, 0.8)'],
            hoverBorderColor: '#fff',
            hoverBorderWidth: 3
        }] 
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false,
        plugins: { 
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(26, 26, 26, 0.9)',
                titleColor: '#ff00ff',
                bodyColor: '#e0e0e0',
                borderColor: '#00ffff',
                borderWidth: 2,
                cornerRadius: 8,
                displayColors: false
            }
        }, 
        scales: { 
            x: {
                grid: {
                    color: 'rgba(255, 0, 255, 0.1)',
                    borderColor: 'rgba(255, 0, 255, 0.3)'
                },
                ticks: {
                    color: '#e0e0e0'
                }
            },
            y: { 
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 255, 255, 0.1)',
                    borderColor: 'rgba(0, 255, 255, 0.3)'
                },
                ticks: {
                    color: '#e0e0e0'
                }
            } 
        },
        elements: {
            bar: {
                borderRadius: 4
            }
        }
    }
});
</script>
<?php include 'admin_footer.php'; ?>
