<?php
/**
 * For admin pages with pop-ups: answers to their requests, paging, and their look.
 * The script is js/admin-popup.js.
 */

/**
 * Answers a request that changes something with JSON and ends it. $do returns what
 * to add to the answer; a DomainException is a refusal with a message to show.
 */
function cms_admin_answer(callable $do): never
{
    // A form sent without the script: drop the page that was begun.
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    try {
        if (!cms_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
            http_response_code(403);
            $answer = ['ok' => false, 'message' => cms_admin_translate('This page is out of date. Please reload it.')];
        } else {
            $answer = ['ok' => true] + ($do() ?? []);
        }
    } catch (DomainException $e) {
        http_response_code(400);
        $answer = ['ok' => false, 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        // Also database errors: nothing of them is shown.
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        http_response_code(500);
        $answer = ['ok' => false, 'message' => cms_admin_translate('This did not work. Please try again later.')];
    }
    echo json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * The page links of every admin table: Back, the first five pages, those around this one, the last five, Next, with
 * "..." where pages are left out. Back is not there on the first page, Next not on the last. They carry data-page, for
 * the script. Links with $query, or with $form buttons that post the form with this id: for a search that must not be
 * in an address. $name: the parameter for the page.
 */
function cms_admin_pagination(int $page, int $pages, array $query = [], string $form = '', string $name = 'page'): string
{
    if ($pages < 2) {
        return '<div class="pagination"></div>';
    }
    $link = fn(int $to, string $text): string => $form !== '' ? "<button type=\"submit\" form=\"$form\" name=\"$name\" value=\"$to\" data-page=\"$to\">$text</button> " :
        '<a href="?' . htmlspecialchars(http_build_query([$name => $to] + $query)) . '" data-page="' . $to . '">' . $text . '</a> ';
    $html = $page > 1 ? $link($page - 1, '&laquo; ' . htmlspecialchars(cms_admin_translate('Back'))) : '';
    $shown = array_unique(array_merge(range(1, min(5, $pages)), range(max(1, $page - 2), min($pages, $page + 2)), range(max(1, $pages - 4), $pages)));
    sort($shown);
    $last = 0;
    foreach ($shown as $number) {
        if ($number > $last + 1) {
            $html .= '<span class="ellipsis">...</span> ';
        }
        $html .= $number === $page ? '<strong class="current">' . $number . '</strong> ' : $link($number, (string)$number);
        $last = $number;
    }
    return '<div class="pagination">' . $html . ($page < $pages ? $link($page + 1, htmlspecialchars(cms_admin_translate('Next')) . ' &raquo;') : '') . '</div>';
}

/**
 * Stylesheets of a site theme for a preview in an admin page, as a <style> that reaches
 * only what is inside $scope: linked as they are they would restyle the whole panel.
 */
function cms_admin_theme_css(string $theme, array $files, string $scope): string
{
    $css = '';
    $base = rtrim(cms_base_url(), '/');
    foreach ($files as $file) {
        foreach (["css/$file", "storefront/css/$file"] as $path) {
            $full = CMS_ROOT . "/themes/$theme/$path";
            if (is_file($full)) {
                $css .= cms_rewrite_css_urls((string)file_get_contents($full), $theme, "$base/themes/$theme", dirname($path), $base . '/') . "\n";
                break;
            }
        }
    }
    // Both only allowed at the start of a stylesheet of its own.
    $css = preg_replace('/@(?:charset|import)[^;]*;/i', '', $css);
    return $css === '' ? '' : "<style>\n@scope ($scope) {\n" . str_ireplace('</style', '<\/style', $css) . "}\n</style>\n";
}

/** Tick boxes for the permissions that somebody with $holder can give. */
function cms_admin_permission_boxes(string $holder): string
{
    $html = '<fieldset class="cms-popup-list"><legend>Permissions</legend>'
        . '<div><button type="button" data-tick="1">Tick all</button> <button type="button" data-tick="0">Untick all</button></div>'
        . ($holder === 'all' ? '<label class="cms-popup-tick"><input type="checkbox" name="all" value="1"> <strong>All permissions, also future ones</strong></label>' : '');
    foreach (cms_all_permissions() as $name => $label) {
        if (cms_permissions_include($holder, $name)) {
            $html .= '<label class="cms-popup-tick"><input type="checkbox" name="perm[]" value="' . $name . '"> ' . htmlspecialchars($label) . '</label>';
        }
    }
    return $html . '</fieldset>';
}

/** Style and script of the pop-ups. Colours of their own: those of some admin themes cannot be read on white. */
function cms_admin_popup_assets(): string
{
    // With the time of the file: a kept older script would send forms that mean something else.
    $version = (int)filemtime(__DIR__ . '/js/admin-popup.js');
    return <<<'HTML'
<style>
.cms-popup{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.7);z-index:10000;justify-content:center;align-items:center}
.cms-popup .cms-popup-box{background:#fff;color:#222;border-radius:8px;width:90%;max-width:520px;max-height:90%;overflow:auto;padding:20px;box-sizing:border-box;box-shadow:0 4px 12px rgba(0,0,0,.3);text-align:left;font-size:13px}
.cms-popup .cms-popup-box :is(h3,p,label,legend,strong,li,ul){color:#222;text-shadow:none}
.cms-popup .cms-popup-box h3{margin:0 0 10px;padding:0;background:none;font-size:18px}
.cms-popup .cms-popup-box p{margin:8px 0;padding:0}
.cms-popup .cms-popup-box label{display:block;margin:0 0 8px;font-weight:normal}
.cms-popup .cms-popup-box :is(input[type=text],input[type=email],input[type=password],input[type=file],input[type=number],input[type=date],input[type=datetime-local],select,textarea){display:block;width:100%;height:auto;margin:2px 0 0;padding:7px;box-sizing:border-box;background:#fff;color:#222;border:1px solid #888;border-radius:3px}
.cms-popup .cms-popup-box select{color:#222 !important}
.cms-popup .cms-popup-box input[readonly]{background:#eee}
.cms-popup .cms-popup-box input[type=checkbox]{appearance:auto;display:inline-block;width:auto;height:auto;margin:0 6px 0 0;vertical-align:middle}
.cms-popup .cms-popup-box input[type=checkbox]::before{content:none}
.cms-popup .cms-popup-box .cms-popup-tick{margin:3px 0}
.cms-popup .cms-popup-box .cms-popup-list{max-height:200px;overflow:auto;margin:0 0 8px;padding:8px;border:1px solid #aaa;background:#fff}
.cms-popup .cms-popup-box button{display:inline-block;width:auto;height:auto;min-width:0;margin:2px;padding:6px 14px;background:#e4e4e4;color:#222;border:1px solid #888;border-radius:4px;box-shadow:none;text-shadow:none;font-size:13px;line-height:normal;cursor:pointer}
.cms-popup .cms-popup-box button::before{content:none}
.cms-popup .cms-popup-box .cms-popup-message{color:#a00000;font-weight:bold}
.cms-popup .cms-popup-box ul{list-style:none;margin:0;padding:0}
.cms-popup .cms-popup-box li{padding:4px 0;border-top:1px solid #ddd}
</style>
HTML . "\n<script>window.CMS_POPUP_FAILED = " . json_encode(cms_admin_translate('This did not work. Please reload the page and try again.'), JSON_HEX_TAG) . ";</script>\n<script src=\"js/admin-popup.js?v=$version\"></script>";
}
