<?php
/**
 * index.php?area=tourney_limited_signup: Limited Game Tournament License signup
 * form. A valid submission is stored as a pending tournament for an admin to
 * approve (Admin > Tournaments); approved ones that asked to be listed appear
 * on the tournament calendars.
 */
require_once __DIR__ . '/cms/tournament_pages.php';
require_once __DIR__ . '/cms/form_thanks.php';

$service = cms_tournaments_service();
$message = '';
$fill = [];
$today = cms_tourney_today();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $result = $service->validateSubmission($_POST);
    if ($result['errors'] === []) {
        $created = $service->createSubmission($result['data']);
        cms_create_notification('Tournament Submission', 'New tournament submission: ' . $result['data']['title']);
        cms_form_thanks_page('Tournament Signup', 'LIMITED GAME TOURNAMENT LICENSE', '<p>Thank you, your tournament has been submitted.</p><p>'
            . 'Reference: ' . cms_tourney_h($created['submission_reference']) . '. We will review your information and send a '
            . 'confirmation email to ' . cms_tourney_h($result['data']['organizer_email']) . ' if your tournament is approved.</p>');
        return;
    } else {
        $message = '<p style="color: #ff6600;"><b>Please correct the following:</b></p><ul style="color: #ff6600;">'
            . implode('', array_map(static fn($e) => '<li>' . cms_tourney_h($e) . '</li>', $result['errors'])) . '</ul>';
        $fill = $_POST;
        $fill['tTourOnlineOnly'] = isset($_POST['tTourOnlineOnly']);
    }
}
if (!$fill) {
    // New form: dates default to today.
    $fill = [
        'tTourStartMonth' => $today->format('n'), 'tTourStartDay' => $today->format('j'), 'tTourStartYear' => $today->format('Y'),
        'tTourEndMonth' => $today->format('n'), 'tTourEndDay' => $today->format('j'), 'tTourEndYear' => $today->format('Y'),
    ];
}

$year = (int)$today->format('Y');
cms_tourney_render('tourney_limited_signup', [
    'form_message' => $message,
    'years' => [$year, $year + 1, $year + 2],
], $fill);
