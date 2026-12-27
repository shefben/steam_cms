<?php
session_start();
session_write_close(); // PERFORMANCE OPTIMIZATION: Release file lock
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/db.php';

$type  = $_GET['type'] ?? '';
$theme = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['theme'] ?? cms_get_setting('theme', '2004'));

if ($type === 'news') {
    cms_require_permission('news_edit');
    $id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $db  = cms_get_db();
    $stmt = $db->prepare('SELECT title,author,publish_date,content FROM news WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo 'Article not found.';
        exit;
    }
    $content = '<h2>' . htmlspecialchars($row['title']) . '</h2>' . $row['content'];
    $tpl = cms_theme_layout('default.twig', $theme);
    cms_render_template_theme($tpl, $theme, [
        'page_title' => $row['title'],
        'content'    => $content,
    ]);
    exit;
}

if ($type === 'page') {
    cms_require_permission('manage_pages');
    // The text in the editor's window, sent by custom_pages.php and not saved.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!cms_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
            http_response_code(403);
            exit('This page is out of date. Please reload the editor.');
        }
        $template = preg_match('/^[\w.-]+\.twig$/', (string)($_POST['template'] ?? '')) ? $_POST['template'] : 'default.twig';
        cms_render_template_theme(cms_theme_layout($template, $theme), $theme, ['page_title' => (string)($_POST['title'] ?? ''), 'content' => (string)($_POST['content'] ?? '')]);
        exit;
    }
    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['slug'] ?? '');
    if ($slug === '') {
        echo 'Page not specified.';
        exit;
    }
    $db   = cms_get_db();
    $stmt = $db->prepare('SELECT title,content,template,theme FROM custom_pages WHERE slug=?');
    $stmt->execute([$slug]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        echo 'Page not found.';
        exit;
    }
    $match = null;
    $fallback = null;
    foreach ($rows as $row) {
        if ($row['theme'] !== null && $row['theme'] !== '') {
            $themes = array_map('trim', explode(',', $row['theme']));
            if (in_array($theme, $themes, true)) {
                $match = $row;
                break;
            }
        } elseif ($fallback === null) {
            $fallback = $row;
        }
    }
    if ($match === null) {
        $match = $fallback;
    }
    $template = $match['template'] ?: 'default.twig';
    $tpl      = cms_theme_layout($template, $theme);
    cms_render_template_theme($tpl, $theme, [
        'page_title' => $match['title'],
        'content'    => $match['content'],
    ]);
    exit;
}

echo 'Invalid preview request.';
