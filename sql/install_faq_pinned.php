<?php
/**
 * faq_content.pinned: the questions the archived FAQ pages listed first, with a
 * yellow square. Needs the FAQ rows of install_faq.sql and the settings table;
 * a second run changes nothing.
 */
require_once __DIR__ . '/../cms/faq_pages.php';
cms_faq_ensure_pinned_column($pdo);
cms_faq_seed_pinned($pdo);
