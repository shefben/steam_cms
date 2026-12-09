<?php
/** index.php?area=tourney_limited: Limited Game Tournament Licenses, with the next four months' calendars. */
require_once __DIR__ . '/cms/tournament_pages.php';

$theme = cms_get_current_theme();
cms_tourney_render('tourney_limited', [
    // 2004 stacks the months in its side box; the narrow 2002-2005 content
    // column takes two months a row; the 2006+ themes all four across the top.
    'calendar' => cms_tourney_calendar_html(cms_tournaments_service(), CMS_TOURNEY_CAL_MONTHS, $theme === '2004',
        preg_match('/^200[235]/', $theme) ? 2 : 4),
]);
