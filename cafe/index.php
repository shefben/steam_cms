<?php
// These pages were written against PHP 4/5. E_DEPRECATED is masked along with
// the notices and warnings because PHP 8 raises it for things that were simply
// how the language worked then -- passing an unset variable where a string is
// expected, most of all -- and an uncaught one prints above the <!DOCTYPE>,
// which puts the browser into quirks mode and breaks the layout.
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);

// The names that the forms, links and scripts of these pages send. Only these become
// variables: any other name would let an address fill the variables the pages put
// their HTML together in. A new form field that is read as a variable belongs here.
$cafe_codes = array('goto', 'loc', 'n', 'page', 'primary', 'country', 'err', 'edit', 'multiple',
    'sortby', 'sort_dir', 'ipaddress', 'macaddress', 'add_ip_address', 'add_mac_address', 'add_loc', 'VTTPCID',
    'nLocationID', 'nVTTID', 'sIPAddress', 'sMACAddress', 'nid', 'if_page', '_event');
$cafe_texts = array('result', 'adderror', 'name', 'add_name', 'deviceName', 'computerSelected', 'state', 'bDirectory',
    'sAccountIdIn', 'sPasswordIn', 'sCurrentPasswordIn', 'sEmailIn', 'sNewPasswordIn', 'sConfirmNewPasswordIn',
    'sCafeName', 'sCafeOwner', 'sAddress1', 'sAddress2', 'sCity', 'sState', 'sCountry', 'sPostalCode', 'sPhone', 'sURL', 'sEmail',
    'sContactEmail', 'sContactPhone', 'sContactAltPhone', 'sContactFax',
    'sTechContactName', 'sTechContactEmail', 'sTechContactPhone', 'sTechContactAltPhone', 'sTechContactFax');
// Numbers, codes and page names never hold these characters; they are printed into links and fields.
foreach ($cafe_codes as $cafe_name) {
    foreach (array('_GET', '_POST', '_REQUEST') as $cafe_from) {
        if (isset($GLOBALS[$cafe_from][$cafe_name])) {
            $cafe_value = $GLOBALS[$cafe_from][$cafe_name];
            $GLOBALS[$cafe_from][$cafe_name] = is_string($cafe_value) ? preg_replace('/["\'<>\\\\\x00-\x1f]/', '', $cafe_value) : '';
        }
    }
}
// An action counts only in a sent form; a link may log out and nothing else.
$cafe_event = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_event']) ? $_POST['_event']
    : (isset($_GET['_event']) && $_GET['_event'] === 'logout' ? 'logout' : null);
unset($_GET['_event'], $_POST['_event'], $_REQUEST['_event']);
if ($cafe_event !== null) {
    $_REQUEST['_event'] = $cafe_event;
}
extract(array_intersect_key($_REQUEST, array_flip(array_merge($cafe_codes, $cafe_texts))));

// The templates carry %global_header% where each page's own copy of the
// 2006 navigation bar used to be; cafe_cms_header_html() renders the active
// theme's bar in its place further down.
require_once __DIR__ . '/includes/inc/cmsheader.php';

$DISPLAY = array();
$area = isset($_REQUEST['area']) && is_string($_REQUEST['area']) ? $_REQUEST['area'] : "cafehome";

if (strpos(strtolower($area), "cafe/") === 0) {
    $area = substr($area, 5);
}

// Prevent directory traversal
$area = str_replace(array('..', '\\', '/'), array('', '', ''), $area);

// Make it lowercase to match files
$area = strtolower($area);

// A handful of the area names the pages link to never matched their script's
// filename. Without these the link silently fell through to the home page,
// which is what happened to the login form and the "manage computers" link.
$aliases = array(
    'cafelogin'       => 'login',
    'managepcs'       => 'manage',
    'changepassword'  => 'passwordchange',
    // Linked from the pages but never recovered; each goes to the surviving
    // page that covers the same ground instead of dropping to the home page.
    'locationedit'    => 'addressedit',   // "edit" beside a location's contacts
    'passwordreset'   => 'logininfo',     // after a password reset request
    'aboutupdate'     => 'cafeabout',
    'faq'             => 'tips',
    'migrate'         => 'setup',
);
if (isset($aliases[$area])) {
    $area = $aliases[$area];
}

$file = $area . ".php";

// The pages there are; a new script belongs here. index.php itself is not one.
$cafe_areas = array(
    'aboutcertificates', 'addip', 'addpc', 'addressedit', 'addressfind', 'cafeabout', 'cafefeatures',
    'cafehome', 'cafemanual', 'cafepricing', 'certed', 'directory', 'discount', 'existingpc', 'genrequest',
    'ierequired', 'locationdetails', 'locationnew', 'locationpcs', 'locations', 'loggedout', 'login',
    'loginfailure', 'logininfo', 'manage', 'missingcert', 'mycafe', 'passwordchange', 'pcsmissingcerts',
    'program', 'setup', 'signup', 'tips', 'tournamentlimited', 'usage', 'viewpcs'
);
if (in_array($area, $cafe_areas, true)) {
    include($file);
} elseif (in_array(strtolower($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''), array('iframe', 'frame'), true)) {
    // An unknown area requested by a frame must not get the home page: that
    // is how a whole second copy of the site ended up inside a page.
    echo '<html><body style="margin:0;background:#282b1d"></body></html>';
    exit;
} else {
    include("cafehome.php");
}

if (isset($DISPLAY['reload'])) {
    header("Location: " . $DISPLAY['reload']);
    exit;
}

if (isset($DISPLAY['content'])) {
    if (isset($DISPLAY['title'])) {
        $DISPLAY['content'] = preg_replace('/<title>.*?<\/title>/is', '<title>' . $DISPLAY['title'] . '</title>', $DISPLAY['content']);
    }
    // Substituted here rather than in each area script: every template
    // needs it, and several of the scripts never touch their markup.
    $DISPLAY['content'] = str_replace(
        '%global_header%',
        cafe_cms_header_html(),
        $DISPLAY['content']
    );
    // The add-location and edit-address forms carry the list page in a hidden
    // field that neither script fills in.
    $DISPLAY['content'] = str_replace(
        '%page%',
        htmlspecialchars(isset($_REQUEST['page']) ? (string)$_REQUEST['page'] : ''),
        $DISPLAY['content']
    );
    // Every form that a logged-in cafe can send carries its token (see cafeuser.php).
    if (isset($user) && $user->bAuthenticated) {
        $DISPLAY['content'] = preg_replace('~<form\b[^>]*\bmethod\s*=\s*["\']?post\b[^>]*>~i',
            '$0<input type="hidden" name="cafe_token" value="' . cafe_form_token() . '">', $DISPLAY['content']);
    }
    echo $DISPLAY['content'];
}
?>
