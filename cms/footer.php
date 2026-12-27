<?php
/**
 * Closing half of a hand-built PHP page (see cms/header.php): render the
 * captured body inside the active theme's default layout.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/template_engine.php';

$cmsPageBody = (string)ob_get_clean();
$cmsPageTheme = cms_get_current_theme();
cms_render_template(cms_theme_layout('default.twig', $cmsPageTheme), [
    'page_title' => $page_title ?? '',
    'content'    => $cmsPageBody,
    'content_is_html' => true,  // hand-written HTML is not a template
]);
