<?php
// These pages were written against PHP 4/5. E_DEPRECATED is masked along with
// the notices and warnings because PHP 8 raises it for things that were simply
// how the language worked then -- passing an unset variable where a string is
// expected, most of all -- and an uncaught one prints above the <!DOCTYPE>,
// which puts the browser into quirks mode and breaks the layout.
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
extract($_REQUEST);

// The templates carry %global_header% where each page's own copy of the
// 2006 navigation bar used to be; cafe_cms_header_html() renders the active
// theme's bar in its place further down.
require_once __DIR__ . '/includes/inc/cmsheader.php';

$DISPLAY = array();
$area = isset($_REQUEST['area']) ? $_REQUEST['area'] : "cafehome";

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

if (!empty($area) && file_exists($file)) {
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
    echo $DISPLAY['content'];
}
?>
