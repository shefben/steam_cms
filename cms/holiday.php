<?php
/**
 * Holiday (snow) style.
 *
 * A theme supports it when it has themes/{theme}/holiday/holiday.css; today
 * that is 2007_v1, 2007_v2, 2008, 2009 and 2010, each recreating what the
 * period site wore in December (see the comment at the top of each file).
 * While the style is active every public page of such a theme gets that
 * stylesheet after its own, plus the falling-snow script
 * (themes/_shared/holiday/snowfall.js) unless snow is switched off.
 *
 * Settings (settings table, edited on Admin > Theme):
 *   holiday_mode         off | on | auto
 *   holiday_start        MM-DD, first day of the auto window   (12-15)
 *   holiday_end          MM-DD, last day of the auto window    (01-05)
 *   holiday_date_source  server | blob - in auto mode, test the server's
 *                        date or the STMServer blob date (CDRDATE)
 *   holiday_snow         1 | 0 - add the falling snow
 *
 * The markup is added by cms_finalize_public_html(), after the template
 * cache, so switching the style never needs a template rebuild; the
 * full-page cache is cleared when the settings change and its entries are
 * kept from outliving the next window boundary (FullPageCache::save()).
 *
 * ?holiday=1 / ?holiday=0 on any page previews the style on or off for
 * that request only.
 */

const CMS_HOLIDAY_DEFAULT_START = '12-15';
const CMS_HOLIDAY_DEFAULT_END   = '01-05';

/** Webroot of the CMS on disk. */
function cms_holiday_webroot(): string
{
    return dirname(__DIR__);
}

/** Whether $theme ships a holiday style. */
function cms_holiday_theme_supported(string $theme): bool
{
    return $theme !== '' && preg_match('/^[A-Za-z0-9_\-]+$/', $theme)
        && is_file(cms_holiday_webroot() . '/themes/' . $theme . '/holiday/holiday.css');
}

/** Public themes that ship a holiday style, sorted. */
function cms_holiday_supported_themes(): array
{
    $out = [];
    foreach (glob(cms_holiday_webroot() . '/themes/*/holiday/holiday.css') ?: [] as $css) {
        $name = basename(dirname($css, 2));
        if ($name !== '_shared') {
            $out[] = $name;
        }
    }
    sort($out);
    return $out;
}

/** Normalise a MM-DD string, or null when it is not a real calendar day. */
function cms_holiday_parse_md(string $md): ?string
{
    if (!preg_match('/^\s*(\d{1,2})\s*[-\/]\s*(\d{1,2})\s*$/', $md, $m)) {
        return null;
    }
    $mon = (int)$m[1];
    $day = (int)$m[2];
    // 2000 is a leap year, so 02-29 is accepted.
    if (!checkdate($mon, $day, 2000)) {
        return null;
    }
    return sprintf('%02d-%02d', $mon, $day);
}

/** The stored settings with defaults applied. */
function cms_holiday_settings(): array
{
    $mode = (string)cms_get_setting('holiday_mode', 'off');
    $src  = (string)cms_get_setting('holiday_date_source', 'server');
    return [
        'mode'        => in_array($mode, ['off', 'on', 'auto'], true) ? $mode : 'off',
        'start'       => cms_holiday_parse_md((string)cms_get_setting('holiday_start', '')) ?? CMS_HOLIDAY_DEFAULT_START,
        'end'         => cms_holiday_parse_md((string)cms_get_setting('holiday_end', '')) ?? CMS_HOLIDAY_DEFAULT_END,
        'date_source' => $src === 'blob' ? 'blob' : 'server',
        'snow'        => cms_get_setting('holiday_snow', '1') !== '0',
    ];
}

/** STMServer blob date (CDRDATE, m/d/Y) as a date, or null. */
function cms_holiday_blob_date(): ?DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat('!m/d/Y', trim((string)cms_get_setting('CDRDATE', '')));
    return $d ?: null;
}

/**
 * The date auto mode tests: the blob date when that source is chosen and
 * STMServer has written one, the server's date otherwise.
 */
function cms_holiday_reference_date(?array $settings = null): DateTimeImmutable
{
    $settings = $settings ?? cms_holiday_settings();
    if ($settings['date_source'] === 'blob') {
        $blob = cms_holiday_blob_date();
        if ($blob !== null) {
            return $blob;
        }
    }
    return new DateTimeImmutable('today');
}

/** Whether $date falls in the MM-DD window (inclusive, may wrap the new year). */
function cms_holiday_in_window(DateTimeInterface $date, string $start, string $end): bool
{
    $md = $date->format('m-d');
    return $start <= $end
        ? ($md >= $start && $md <= $end)
        : ($md >= $start || $md <= $end);
}

/** Whether the holiday style is switched on, ignoring the per-request preview. */
function cms_holiday_enabled(?array $settings = null): bool
{
    $settings = $settings ?? cms_holiday_settings();
    if ($settings['mode'] === 'on') {
        return true;
    }
    if ($settings['mode'] === 'auto') {
        return cms_holiday_in_window(cms_holiday_reference_date($settings), $settings['start'], $settings['end']);
    }
    return false;
}

/** ?holiday=1|0 preview for this request, or null. */
function cms_holiday_preview(): ?bool
{
    if (!isset($_GET['holiday']) || !is_string($_GET['holiday'])) {
        return null;
    }
    if ($_GET['holiday'] === '1') {
        return true;
    }
    return $_GET['holiday'] === '0' ? false : null;
}

/** Whether pages of $theme get the holiday style on this request. */
function cms_holiday_active(string $theme): bool
{
    if (!cms_holiday_theme_supported($theme)) {
        return false;
    }
    return cms_holiday_preview() ?? cms_holiday_enabled();
}

/**
 * Seconds until auto mode (server date) next switches the style on or off,
 * or null when nothing changes by itself: off, on, or following the blob
 * date (which only moves when STMServer restarts).
 */
function cms_holiday_seconds_until_change(?array $settings = null): ?int
{
    $settings = $settings ?? cms_holiday_settings();
    if ($settings['mode'] !== 'auto') {
        return null;
    }
    if ($settings['date_source'] === 'blob' && cms_holiday_blob_date() !== null) {
        return null;
    }
    $now   = new DateTimeImmutable('now');
    $today = new DateTimeImmutable('today');
    $active = cms_holiday_in_window($today, $settings['start'], $settings['end']);
    // Walk forward to the first day whose state differs (at most a year).
    for ($i = 1; $i <= 366; $i++) {
        $day = $today->modify("+$i day");
        if (cms_holiday_in_window($day, $settings['start'], $settings['end']) !== $active) {
            return max(60, $day->getTimestamp() - $now->getTimestamp());
        }
    }
    return null;
}

/** Root-relative URL of a webroot file with a cache-busting version. */
function cms_holiday_asset_url(string $relative): string
{
    $file = cms_holiday_webroot() . '/' . $relative;
    $ver  = is_file($file) ? (string)filemtime($file) : '0';
    return rtrim(cms_root_path(), '/') . '/' . $relative . '?v=' . $ver;
}

/**
 * Add the holiday stylesheet (end of <head>) and the snow script (end of
 * <body>) to a public page of $theme when the style is active.
 */
function cms_holiday_inject(string $html, string $theme): string
{
    if (!cms_holiday_active($theme) || stripos($html, 'id="cms-holiday-css"') !== false) {
        return $html;
    }

    $css = '<link id="cms-holiday-css" href="'
         . htmlspecialchars(cms_holiday_asset_url('themes/' . $theme . '/holiday/holiday.css'))
         . '" rel="stylesheet" type="text/css">';
    $pos = stripos($html, '</head>');
    if ($pos !== false) {
        $html = substr_replace($html, $css, $pos, 0);
    } else {
        // Head-less fragments: the link still applies from the body.
        $html = $css . $html;
    }

    if (cms_holiday_settings()['snow']) {
        $js = '<script type="text/javascript" src="'
            . htmlspecialchars(cms_holiday_asset_url('themes/_shared/holiday/snowfall.js'))
            . '"></script>';
        $pos = strripos($html, '</body>');
        $html = $pos === false ? $html . $js : substr_replace($html, $js, $pos, 0);
    }
    return $html;
}
