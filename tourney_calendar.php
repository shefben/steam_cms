<?php
/** index.php?area=tourney_calendar: approved tournaments of the next five months. */
require_once __DIR__ . '/cms/tournament_pages.php';

cms_tourney_render('tourney_calendar', [
    'events' => cms_tourney_events_html(cms_tournaments_service(), CMS_TOURNEY_LIST_MONTHS),
]);
