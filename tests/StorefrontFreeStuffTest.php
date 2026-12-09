<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$archiveRows = [];

foreach (['demos' => 'demo', 'videos' => 'video', 'mods' => 'mod'] as $plural => $type) {
    $document = new DOMDocument();
    $html = file_get_contents(
        $root . '/archived_steampowered/2006/store/freestuff_' . $plural . '.html'
    );
    if ($html === false) {
        throw new RuntimeException('Unable to read the archived ' . $plural . ' page.');
    }

    @$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    $xpath = new DOMXPath($document);
    foreach ($xpath->query('//tr[starts-with(@id, "row_")]') as $row) {
        $appid = (int) substr($row->getAttribute('id'), 4);
        $nameNode = $xpath->query(
            './/span[contains(concat(" ", normalize-space(@class), " "), " list_gameTitle ")]',
            $row
        )->item(0);
        $developerNode = $xpath->query(
            './/span[contains(concat(" ", normalize-space(@class), " "), " list_devTitle ")]',
            $row
        )->item(0);
        $imageNode = $xpath->query('./td[1]//img', $row)->item(0);
        $typeNode = $xpath->query('./td[last()]//img', $row)->item(0);
        $image = $imageNode
            ? rawurldecode(basename((string) parse_url(
                html_entity_decode($imageNode->getAttribute('src')),
                PHP_URL_PATH
            )))
            : '';
        $engine = null;
        if ($type === 'mod' && $typeNode !== null) {
            $engine = str_contains($typeNode->getAttribute('src'), 'hl2') ? 'hl2' : 'hl1';
        }

        $archiveRows[$type . ':' . $appid] = [
            trim($nameNode?->textContent ?? ''),
            trim($developerNode?->textContent ?? ''),
            $image,
            $engine,
        ];
    }
}

$installer = file_get_contents($root . '/install.php');
if ($installer === false) {
    throw new RuntimeException('Unable to read install.php.');
}

preg_match_all(
    "/\\('(demo|video|mod)',(\\d+),'((?:''|[^'])*)','((?:''|[^'])*)','((?:''|[^'])*)',(NULL|'hl1'|'hl2'),\\d+,1\\)/u",
    $installer,
    $matches,
    PREG_SET_ORDER
);

$seedRows = [];
foreach ($matches as $match) {
    $seedRows[$match[1] . ':' . $match[2]] = [
        str_replace("''", "'", $match[3]),
        str_replace("''", "'", $match[4]),
        str_replace("''", "'", $match[5]),
        $match[6] === 'NULL' ? null : trim($match[6], "'"),
    ];
}

if (count($archiveRows) !== 96 || $seedRows !== $archiveRows) {
    throw new RuntimeException('The Free Stuff fresh-install seed does not match all 96 archived rows.');
}

$frontController = file_get_contents($root . '/storefront/index.php');
if ($frontController === false || !str_contains($frontController, "'free'")) {
    throw new RuntimeException('The storefront front controller does not route the Free Stuff page.');
}

$template = file_get_contents($root . '/themes/2006_v2/storefront/layout/free.twig');
if ($template === false
    || !str_contains($template, "{{ header(true) }}")
    || !str_contains($template, "{{ footer() }}")
    || !str_contains($template, 'ico_mod_')
    || !str_contains($template, "item.mod_engine == 'hl2'")
) {
    throw new RuntimeException('The Free Stuff template is missing required shared or mod-type elements.');
}

require_once $root . '/includes/twig.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(
    $root . '/themes/2006_v2/storefront/layout'
));
foreach (['header', 'footer', 'store_sidebar'] as $functionName) {
    $twig->addFunction(new Twig\TwigFunction($functionName, static fn (): string => ''));
}
$twig->load('free.twig');

echo "Storefront Free Stuff archive, installer seed, route, and template checks passed.\n";
