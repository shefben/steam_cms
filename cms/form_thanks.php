<?php
/**
 * Confirmation pages shown after a visitor sends one of the site's forms.
 * Same heading / rule / narrower column markup as the period pages; the
 * wording follows Valve's own ("Thank you for submitting your request.").
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/template_engine.php';

/** @param string $body trusted HTML (escape visitor input before passing it) */
function cms_form_thanks_html(string $heading, string $body, bool $home = true): string
{
    // 2006 and later layouts print the page title themselves.
    $head = (cms_theme_era_rank(cms_get_current_theme()) ?? 0) >= 20060 ? '' :
        '<h1>' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . "</h1>\n"
        . '<h2>THANK <em>YOU</em></h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br>' . "\n";
    return $head
        . '<br><div class="narrower">' . "\n" . $body
        . ($home ? '<p><a href="index.php">Return to the Steam home page</a></p>' : '')
        . "\n</div>\n";
}

function cms_form_thanks_page(string $pageTitle, string $heading, string $body, string $layout = 'default.twig'): void
{
    header('Cache-Control: no-store');
    cms_render_template(cms_theme_layout($layout, cms_get_current_theme()), [
        'page_title' => $pageTitle,
        'content'    => cms_form_thanks_html($heading, $body),
        'content_is_html' => true,  // has what the visitor typed in it
        'show_title' => false,
    ]);
}
