<?php
/**
 * Receives the Cyber Cafe Change Form (custom page cybercafe_changeform).
 * Stored in support_requests (page 'cybercafe_changeform': f1 cafe id,
 * f2 company, f3 billing contact, f4 technical contact, f5 seats,
 * f6 locations, f7/f8 the added cafes) for the admin Requests Viewer.
 */
require_once __DIR__ . '/cms/form_thanks.php';

$val = static fn(string $n): string => is_string($_POST[$n] ?? null) ? mb_substr(trim($_POST[$n]), 0, 200) : '';
$join = static function (array $names) use ($val): ?string {
    $out = [];
    foreach ($names as $label => $name) {
        if ($val($name) !== '') {
            $out[] = $label . ': ' . $val($name);
        }
    }
    return $out ? implode("\n", $out) : null;
};
$contact = static fn(string $p): array => ['First name' => $p . 'fname', 'Last name' => $p . 'lname',
    'Email' => $p . 'email', 'Phone' => $p . 'phone', 'Fax' => $p . 'fax'];
$cafe = static fn(string $p): array => ['Name' => $p . 'name', 'Street' => $p . 'street', 'City' => $p . 'city',
    'State' => $p . 'state', 'Country' => $p . 'country', 'Postal code' => $p . 'postcode', 'Stations' => $p . 'stations'];

$fields = [
    $val('form_cafe_id'),
    $join(['Company' => 'form_new_company_name', 'Street' => 'form_new_street_address', 'City' => 'form_new_city',
        'State' => 'form_new_province_state', 'Country' => 'form_new_country', 'Postal code' => 'form_new_postcode']),
    $join($contact('form_bill_')),
    $join($contact('form_tech_')),
    $join(['Current seats' => 'form_current_seats', 'New seats' => 'form_new_seats']),
    $join(['Current locations' => 'form_current_locations', 'New locations' => 'form_new_locations']),
    $join($cafe('cafe2_')),
    $join($cafe('cafe3_')),
];

if ($fields[0] === '' || !array_filter(array_slice($fields, 1))) {
    cms_render_template(cms_theme_layout('default.twig', cms_get_current_theme()), [
        'page_title' => 'Cyber Cafe Change Form',
        'content'    => '<h1>CYBER CAF&Eacute; CHANGE FORM</h1><div class="narrower"><p>Please enter your Cafe ID Number and at least one change.</p>'
            . '<p><a href="index.php?area=cybercafe_changeform" onclick="history.back();return false;">Return to the form</a></p></div>',
        'show_title' => false,
    ]);
    return;
}
cms_insert_support_request('cybercafe_changeform', $fields);
cms_form_thanks_page('Cyber Cafe Change Form', 'CYBER CAFE CHANGE FORM',
    '<p>Thank you, your request has been received.</p>'
    . '<p>We will review the changes for Cafe ID <b>' . htmlspecialchars($fields[0], ENT_QUOTES, 'UTF-8')
    . '</b> and contact you if we need any more information.</p>');
