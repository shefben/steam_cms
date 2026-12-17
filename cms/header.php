<?php
/**
 * Opening half of a hand-built PHP page (cafe_representatives.php, error.php,
 * getHalf-Life2.php, ...): include this, print the page body, include
 * cms/footer.php.
 *
 * These pages used to print just the navigation bar here and the footer text
 * at the end - a fragment with no <!DOCTYPE>, <html>, <head> or theme
 * stylesheet, so every browser drew it unstyled in quirks mode. Now the body
 * is only captured here; footer.php renders it inside the active theme's
 * default layout, the same frame Twig pages get.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/template_engine.php';
ob_start();
