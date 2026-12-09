<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
  $content = file_get_contents($root . '/' . $path);
  if ($content === false) {
    throw new RuntimeException('Unable to read ' . $path);
  }
  return $content;
};

$storeLayout = $read('themes/2006_v2/layouts/default.twig');
foreach (['contentBG_3', 'headerBG_3', 'leftMenu_2', 'leftCol_3', 'header_710_hl03.jpg'] as $token) {
  if (!str_contains($storeLayout, $token)) {
    throw new RuntimeException('The 2006_v2 store-style shell is missing ' . $token);
  }
}

$downloadLayout = $read('themes/2006_v2/layouts/getsteamnow.twig');
foreach (['contentBG_2', 'headerBG_2', 'leftCol_6', 'rightCol_2_top_steam', 'download_links'] as $token) {
  if (!str_contains($downloadLayout, $token)) {
    throw new RuntimeException('The 2006_v2 Get Steam Now shell is missing ' . $token);
  }
}

$search = $read('themes/2006_v2/storefront/layout/search.twig');
foreach (['header_search.jpg', 'list_results_advanced', 'app.capsule_url', 'list_metascore', 'ico_type_mod.gif', 'has_search_request'] as $token) {
  if (!str_contains($search, $token)) {
    throw new RuntimeException('The archived 2006_v2 Search layout is missing ' . $token);
  }
}

$controller = $read('storefront/search.php');
if (!str_contains($controller, 'capsule_sm_120.jpg')
  || !str_contains($controller, "'theme_css_scope' => 'root'")
) {
  throw new RuntimeException('Search does not resolve archived capsules and cleaned theme CSS.');
}

$installer = $read('sql/install_download_pages.php');
foreach (['2006_v2_v1', 'Fast access to games:', 'Windows HLDS Update Tool', "['2006_v2', 1, \$requirements2006v2]"] as $token) {
  if (!str_contains($installer, $token)) {
    throw new RuntimeException('The fresh installer is missing 2006_v2 Get Steam data: ' . $token);
  }
}

foreach (['forums.html', 'tourney_calendar.html', 'tourney_limited.html', 'tourney_limited_signup.html'] as $archive) {
  $html = $read('archived_steampowered/2006/v2/' . $archive);
  if (!str_contains($html, 'contentBG_3') || !str_contains($html, 'leftCol_3')) {
    throw new RuntimeException($archive . ' is not an archived store-shell reference.');
  }
}

$tournamentService = $read('cms/tournaments_service.php');
foreach ([':range_start', ':range_end'] as $placeholder) {
  if (substr_count($tournamentService, $placeholder) !== 2) {
    throw new RuntimeException('Tournament date placeholder must be uniquely bound: ' . $placeholder);
  }
}

echo "2006_v2 archived content, store shells, Search capsules, and installer seed passed.\n";
