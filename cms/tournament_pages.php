<?php
/**
 * Limited Game Tournament License pages: index.php?area=tourney_limited,
 * tourney_calendar and tourney_limited_signup.
 *
 * The page text and form are custom pages (sql/legacy_pages_tourney.php, from
 * the 2006 site), so they can be edited in the admin like any other page. The
 * content is rendered as a Twig template with the live parts filled in:
 *   {{ calendar|raw }}      month calendars of approved, listed tournaments
 *   {{ events|raw }}        tournaments of the next five months (calendar page)
 *   {{ form_message|raw }}  signup result or errors, {% for y in years %}
 * Tournaments are submitted with the signup form and approved in
 * Admin > Tournaments (cms/admin/tournaments.php).
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/template_engine.php';
require_once __DIR__ . '/tournaments_service.php';

const CMS_TOURNEY_CAL_MONTHS = 4;   // calendars on tourney_limited
const CMS_TOURNEY_LIST_MONTHS = 5;  // months listed on tourney_calendar

function cms_tourney_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/**
 * Today on this computer's clock. PHP's own time zone (php.ini) may be another
 * one, which would move the calendars' "today" by a day in the evening.
 */
function cms_tourney_today(): DateTimeImmutable
{
    static $today = null;
    if ($today === null) {
        [$date, $left] = cms_get_db()->query('SELECT CURDATE(), 86400 - TIME_TO_SEC(CURTIME())')->fetch(PDO::FETCH_NUM);
        $today = new DateTimeImmutable($date);
        $GLOBALS['cms_cache_max_ttl'] = min($GLOBALS['cms_cache_max_ttl'] ?? 86400, max(1, (int)$left)); // the page is out of date at midnight
    }
    return $today;
}

/**
 * The month calendars: the current month and the following ones. Days before
 * today are plain, days with a tournament are yellow and link to the full
 * calendar, today has a red square. $vertical stacks the months (2004 side bar),
 * otherwise they are laid out $perRow to a row.
 */
function cms_tourney_calendar_html(TournamentsService $service, int $months, bool $vertical, int $perRow = 4): string
{
    $today = cms_tourney_today();
    $first = $today->modify('first day of this month');
    $last = $first->modify('+' . ($months - 1) . ' months')->modify('last day of this month');
    $byDay = $service->fetchCalendarEvents($first, $last)['eventsByDay'];

    $cell = 'display:inline-block; width:1.7em; text-align:center; line-height:16px; border:1px solid transparent;';
    $out = [];
    for ($i = 0; $i < $months; $i++) {
        $month = $first->modify("+$i months");
        $html = '<b style="font-size: 11px;">' . $month->format('F Y') . '</b><br><br><span style="font-family: courier new; font-size: 12px; white-space: nowrap;">';
        $html .= str_repeat('<span style="' . $cell . '">&nbsp;</span>', (int)$month->format('w')); // weeks start on Sunday
        for ($d = 1, $n = (int)$month->format('t'); $d <= $n; $d++) {
            $date = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), $d);
            $key = $date->format('Y-m-d');
            $count = count($byDay[$key] ?? []);
            $style = $cell;
            if ($key === $today->format('Y-m-d')) {
                $style .= ' border-color:red;';
            }
            $label = $d < 10 ? '&nbsp;' . $d : (string)$d;
            if ($count && $key >= $today->format('Y-m-d')) {
                $title = cms_tourney_day_title($byDay[$key]);
                $html .= '<a href="index.php?area=tourney_calendar#' . $date->format('Y-m') . '" style="text-decoration: none;">'
                    . '<span style="' . $style . ' background-color: #BFBA50; color: #282E22; font-weight: bold;" title="' . $title . '">' . $label . '</span></a>';
            } else {
                $html .= '<span style="' . $style . '">' . $label . '</span>';
            }
            if ($date->format('w') === '6' && $d < $n) {
                $html .= '<br>';
            }
        }
        $out[] = $html . '</span>';
    }
    if ($vertical) {
        return '<div style="padding: 4px 0 8px 0;">' . implode('<br><br>', $out) . '</div>';
    }
    $rows = array_map(static fn(array $row) => '<tr>' . implode('', array_map(static fn($m) => '<td valign="top">' . $m . '</td>', $row)) . '</tr>',
        array_chunk($out, max(1, $perRow)));
    return '<div align="center"><table align="center" bgcolor="#282E22" cellpadding="5" cellspacing="5">' . implode('', $rows) . '</table></div>';
}

/**
 * The side bar calendar of the 2005 cyber cafe page as text: $months months, or
 * (null) this month and also the next one when the next 30 days run into it;
 * days with a tournament underlined and boxed, today in red (archived 2005/v2/cybercafes.html).
 */
function cms_tourney_side_calendar_html(TournamentsService $service, ?int $months = null): string
{
    $months ??= cms_tourney_today()->modify('+30 days')->format('Y-m') === cms_tourney_today()->format('Y-m') ? 1 : 2;
    $first = cms_tourney_today()->modify('first day of this month');
    $today = cms_tourney_today()->format('Y-m-d');
    $last = $first->modify('+' . ($months - 1) . ' months')->modify('last day of this month');
    $byDay = $service->fetchCalendarEvents($first, $last)['eventsByDay'];
    $html = '<table align="center" cellspacing="0" cellpadding="0"><tr><td>';
    for ($m = 0; $m < $months; $m++) {
        $month = $first->modify("+$m months");
        $offset = (int)$month->format('w'); // weeks start on Sunday
        $html .= '<b>' . $month->format('F Y') . '</b><br><span style="font-family: courier new;">'
            . str_repeat('<span style="border: 1px solid #282E22;">&nbsp;&nbsp;</span>&nbsp;', $offset);
        for ($d = 1, $n = (int)$month->format('t'); $d <= $n; $d++) {
            $key = $month->format('Y-m-') . sprintf('%02d', $d);
            $label = $d < 10 ? '&nbsp;' . $d : (string)$d;
            $events = $byDay[$key] ?? [];
            $border = $key === $today ? 'red' : ($events ? 'silver' : '#282E22');
            if ($events) {
                $html .= '<a href="index.php?area=tourney_calendar#' . $month->format('Y-m') . '"><span style="background-color: #4B5640; border: 1px solid ' . $border . ';" title="'
                    . cms_tourney_day_title($events) . '">' . $label . '</span></a>';
            } else {
                $html .= '<span style="border: 1px solid ' . $border . ';">' . $label . '</span>';
            }
            $html .= ($offset + $d) % 7 === 0 ? ' <br>' : ' ';
        }
        $html .= '</span><br><br>';
    }
    return $html . '</td></tr></table>';
}

/** Tool tip of a calendar day: the archived count line, then the tournaments' names. */
function cms_tourney_day_title(array $events): string
{
    $n = count($events);
    return ($n === 1 ? '1 event is running today' : $n . ' events are running today')
        . ': ' . cms_tourney_h(implode(', ', array_column($events, 'title')));
}

/** "10:00 AM", "10:00 AM to 6:00 PM PST", or '' when no time was set. */
function cms_tourney_time_label(array $e): string
{
    $times = array_filter([$e['start_time'], $e['end_time']]);
    if (!$times) {
        return '';
    }
    $label = implode(' to ', array_map(static fn($t) => $t->format('g:i A'), $times));
    if (!$e['start_time']) {
        $label = 'until ' . $label;
    }
    return trim($label . ' ' . $e['timezone']);
}

/** One tournament's details box on the calendar page (2006 layout). */
function cms_tourney_infobox(array $e): string
{
    $h = 'cms_tourney_h';
    $host = $e['organizer'] ?: 'the organizer';
    if ($e['is_online_only']) {
        $text = 'This tournament is being hosted by ' . $h($host) . ' and being held <span class="maize">online.</span><br>';
    } else {
        $v = $e['venue'];
        $lines = array_filter([
            $v['name'], $v['address1'], $v['address2'],
            implode(', ', array_filter([$v['city'], $v['state'], $v['country']])), $v['postal_code'],
        ], static fn($l) => trim((string)$l) !== '');
        $text = 'This tournament is being hosted by ' . $h($host) . ' and being held at the following location:<br>'
            . "<br>\n<span class=\"maize\">" . implode('', array_map(static fn($l) => '&nbsp;&nbsp;&nbsp;' . $h($l) . '<br>', $lines)) . '</span>';
    }
    $text .= "<br>\n";
    $time = cms_tourney_time_label($e);
    if ($time !== '') {
        $text .= 'Time: <span class="maize">' . $h($time) . "</span><br>\n<br>\n";
    }
    if ($e['description']) {
        $text .= nl2br($h($e['description'])) . "<br>\n<br>\n";
    }
    $games = array_column($e['games'], 'label');
    if (!$games && $e['game_list_summary']) {
        $games = [$e['game_list_summary']];
    }
    if ($games) {
        $text .= 'Valve games available at this event: <em>' . $h(implode(', ', $games)) . "</em><br>\n<br>\n";
    }
    $site = TournamentsService::webAddress($e['event_website']) !== '' ? '<a href="' . $h($e['event_website']) . '" target="_blank" rel="noopener">website</a>' : '';
    $mail = $e['event_email'] ?: $e['organizer_email'];
    $mailLink = $mail ? '<a href="mailto:' . $h($mail) . '">email</a>' : '';
    $reg = array_column($e['registration'], 'slug');
    $how = [];
    if (in_array('web', $reg, true) && $site) {
        $how[] = 'through the ' . $site;
    }
    if (in_array('email', $reg, true) && $mailLink) {
        $how[] = 'by ' . $mailLink;
    }
    if (in_array('walk-in', $reg, true)) {
        $how[] = 'walk-in at the event';
    }
    if ($how) {
        $text .= 'Registration is ' . implode(', or ', $how) . '.  ';
    }
    $contact = array_filter([$mailLink ? 'by ' . $mailLink : '', $site ? 'visit their ' . $site : '']);
    if ($contact) {
        $text .= 'For more information contact ' . $h($host) . ' ' . implode(', or ', $contact) . '.';
    }
    $corner = static fn($p, $extra = '') => '<td background="./images/calendar/' . $p . '.gif" ' . $extra . '></td>';
    return '<table id="table_' . $e['id'] . '" style="display: none;" width="100%" cellpadding="0" cellspacing="0">'
        . '<tr><td height="5" colspan="3"></td></tr><tr>'
        . $corner('upper_left', 'width="10" height="10" nowrap') . $corner('upper', 'width="100%" height="10"') . $corner('upper_right', 'width="10" height="10" nowrap')
        . '</tr><tr>' . $corner('side_left', 'width="10" nowrap')
        . '<td width="100%" bgcolor="#000000" class="infobox">' . $text . '</td>'
        . $corner('side_right', 'width="10" nowrap') . '</tr><tr>'
        . $corner('lower_left', 'width="10" height="10"') . $corner('lower', 'width="100%" height="10"') . $corner('lower_right', 'width="10" height="10"')
        . '</tr><tr><td height="5" colspan="3"></td></tr></table>';
}

/**
 * The calendar page list: tournaments running from today through the next
 * five months, under a heading per month (an event already running is listed
 * under the current month and highlighted). Each name opens its details.
 */
function cms_tourney_events_html(TournamentsService $service, int $months): string
{
    $today = cms_tourney_today();
    $end = $today->modify('first day of this month')->modify('+' . ($months - 1) . ' months')->modify('last day of this month');
    $events = $service->fetchCalendarEvents($today, $end)['allEvents'];
    if (!$events) {
        return '<p>There are no tournaments on the calendar for the next ' . $months . ' months.</p>';
    }
    $h = 'cms_tourney_h';
    $rows = '';
    $current = null;
    foreach ($events as $e) {
        $shown = $e['start_date'] < $today ? $today : $e['start_date'];
        $month = $shown->format('Y-m');
        if ($month !== $current) {
            $rows .= '<tr><td colspan="3"><a name="' . $month . '"></a><h2 style="margin-top: 0px;">' . ($current ? '<br>' : '')
                . $shown->format('F Y') . '</h2></td></tr>';
            $current = $month;
        }
        $running = $e['start_date'] <= $today;
        $hl = $running ? ' style="color: #ff6600; font-weight: bold;"' : '';
        $rows .= '<tr><td valign="top" nowrap><span class="date"><span' . $hl . '>' . $h($e['calendar_label']) . '&nbsp;&nbsp;&nbsp;</span></span></td>'
            . '<td valign="top" nowrap><a href="javascript:toggle(' . $e['id'] . ');"><span' . $hl . '>' . $h($e['title']) . '</span></a>&nbsp;&nbsp;&nbsp;</td>'
            . '<td valign="top" width="100%" nowrap><span class="place"><span' . $hl . '>' . $h($e['calendar_location']) . '</span></span></td></tr>'
            . '<tr><td></td><td valign="top" width="100%" colspan="2">' . cms_tourney_infobox($e) . '</td></tr>';
    }
    // The 2006 and 2007 style sheets only colour links inside paragraphs.
    $rank = cms_theme_era_rank(cms_get_current_theme()) ?? 0;
    $style = $rank >= 20061 && $rank <= 20072 ? '<style type="text/css">.tourney_events a { color: silver; }</style>' : '';
    return $style . '<table class="tourney_events" cellpadding="0" cellspacing="0">' . $rows . '</table>';
}

/**
 * Put submitted values back into the signup form after a failed submit
 * (text inputs, checkboxes, single and multiple selects).
 */
function cms_tourney_fill_form(string $html, array $values): string
{
    if (!$values || stripos($html, 'name="signup"') === false) {
        return $html;
    }
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="cms-tourney-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    foreach ($xp->query('//form[@name="signup"]//input | //form[@name="signup"]//select') as $el) {
        $name = $el->getAttribute('name');
        $key = rtrim($name, '[]');
        if (!array_key_exists($key, $values)) {
            continue;
        }
        $val = $values[$key];
        if ($el->nodeName === 'select') {
            $wanted = array_map('strval', (array)$val);
            foreach ($el->getElementsByTagName('option') as $opt) {
                // The form's dates are zero-padded ("01"); compare as numbers where both are numeric.
                $ov = $opt->getAttribute('value');
                $hit = in_array($ov, $wanted, true) || (ctype_digit($ov) && in_array((string)(int)$ov, array_map(static fn($w) => ctype_digit($w) ? (string)(int)$w : $w, $wanted), true));
                $hit ? $opt->setAttribute('selected', 'selected') : $opt->removeAttribute('selected');
            }
        } elseif ($el->getAttribute('type') === 'checkbox') {
            $val ? $el->setAttribute('checked', 'checked') : $el->removeAttribute('checked');
        } elseif ($el->getAttribute('type') === 'text') {
            $el->setAttribute('value', is_array($val) ? '' : (string)$val);
        }
    }
    $root = $doc->getElementById('cms-tourney-root');
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    // DOM output is raw UTF-8 (&nbsp; becomes U+00A0); the older themes are not
    // served as UTF-8, so keep non-ASCII characters as entities.
    return mb_encode_numericentity($out, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
}

/**
 * Render one of the tournament custom pages in the active theme with $vars
 * (calendar, events, form state) and exit.
 */
function cms_tourney_render(string $slug, array $vars, array $fill = []): void
{
    cms_tourney_today();
    $theme = cms_get_current_theme();
    $page = cms_get_custom_page($slug, $theme);
    if (!$page) {
        http_response_code(404);
        include dirname(__DIR__) . '/error.php';
        exit;
    }
    $content = cms_render_string($page['content'], $vars, dirname(__DIR__) . '/themes/_shared/layouts');
    $content = cms_tourney_fill_form($content, $fill);
    $rank = cms_theme_era_rank($theme) ?? 0;
    if ($rank >= 20032 && $rank <= 20052) {
        // These layouts already supply the .content box; a second one indents the page twice.
        $content = str_replace('<div class="content tourney" id="container">', '<div class="tourney">', $content);
    }
    $tpl = cms_theme_layout($page['template'] ?: 'default.twig', $theme);
    // The page has been run as a template above; now it holds what visitors typed.
    $layoutVars = ['page_title' => $page['title'], 'content' => $content, 'content_is_html' => true, 'show_title' => false,
        // the signup page carries its own banner; the 2006/2007 frames then leave theirs out
        'own_banner' => strpos($page['content'], 'header_710_hl03.jpg') !== false];
    // Same asset scope rule as index.php for 2007_v1/2007_v2 layouts.
    if (strpos(str_replace('\\', '/', $tpl), '/themes/' . $theme . '/') !== false
        && !is_file(dirname(__DIR__) . "/themes/$theme/css/styles_content.css")
        && is_file(dirname(__DIR__) . "/themes/$theme/storefront/css/styles_content.css")) {
        $layoutVars['theme_subdir'] = 'storefront';
    }
    cms_render_template($tpl, $layoutVars);
    exit;
}

/** Drop the pages with a tournament calendar from the full-page cache (a tournament was approved or changed). */
function cms_tourney_clear_page_cache(): void
{
    if (!function_exists('cms_clear_fullpage_cache')) {
        require_once __DIR__ . '/full_page_cache.php';
    }
    cms_clear_fullpage_cache('~tourney_|cybercafes~i');
}
