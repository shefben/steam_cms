<?php
/**
 * Store Front Home (2008+): layout and products of the 2008 - 2012 store
 * front home pages.
 *
 * Layout: the sections of each area (above the columns / main column / side
 * column) of a theme's home page - add, remove, reorder (drag between areas),
 * switch off, retitle, change what fills them, and edit the tabs of the
 * tabbed sections (cms/storefront_home_layout.php, tables
 * storefront_home_sections / storefront_home_tabs). Until the first change a
 * theme shows its archived page's sections; opening the editor copies them in.
 *
 * Items: the products a section or tab shows (storefront_home_items rows of
 * its slot). Without rows the section shows its automatic source, dated to
 * the theme's era; "Customize" copies those picks into rows to edit.
 *
 * Modal add/edit, AJAX save/delete, drag-and-drop ordering (ord columns),
 * image picker with upload and thumbnails, Prev/Next table pagination.
 */
require_once 'admin_header.php';
cms_require_permission('manage_store');
require_once __DIR__ . '/../storefront_home.php';

$db = cms_get_db();
$csrfToken = cms_get_csrf_token();

/** 2008+ public themes with store front home partials. */
function sh_admin_themes(): array
{
    $out = [];
    foreach (glob(CMS_ROOT . '/themes/*/layouts/partials/store', GLOB_ONLYDIR) ?: [] as $d) {
        $t = basename(dirname($d, 3));
        if ((cms_theme_era_rank($t) ?? 0) >= 20080 && cms_sh_theme_types($t)) {
            $out[] = $t;
        }
    }
    sort($out);
    return $out;
}

/** Root-relative image path from a picker value ("/2004_cms/images/x.jpg", "images/x.jpg", "../../images/x.jpg"). */
function sh_admin_clean_path(string $p): string
{
    $p = trim(str_replace('\\', '/', $p));
    if ($p === '' || preg_match('~^(?:[a-z]+:)?//~i', $p)) {
        return $p;
    }
    $root = trim(cms_root_path(), '/');
    $p = preg_replace('~^(\.\./)+~', '', $p);
    $p = ltrim($p, '/');
    if ($root !== '' && str_starts_with($p, $root . '/')) {
        $p = substr($p, strlen($root) + 1);
    }
    return $p;
}

/**
 * Every slot of a theme's layout: slot => [type, row (section or tab merged
 * with its section's limit), name shown in the admin, max items].
 */
function sh_admin_slots(string $theme): array
{
    $out = [];
    foreach (cms_sh_layout($theme) as $s) {
        $def = CMS_SH_TYPES[$s['type']] ?? null;
        if (!$def) {
            continue;
        }
        $name = $s['title'] !== '' ? $s['title'] : $def['label'];
        if (!empty($def['items'])) {
            $slot = cms_sh_slot_of($s, 's');
            $out[$slot] = [$s['type'], $s, $name, max(1, (int)$s['item_limit'] ?: (int)$def['limit'])];
        }
        if (!empty($def['tabs'])) {
            foreach ($s['tabs'] as $t) {
                $slot = cms_sh_slot_of($t, 't');
                $limit = max(1, (int)$t['item_limit'] ?: ((int)$s['item_limit'] ?: (int)$def['limit']));
                $out[$slot] = [$s['type'], array_merge($t, ['item_limit' => $limit]), $name . ' - ' . ($t['label'] !== '' ? $t['label'] : 'capsules'), $limit];
            }
        }
    }
    return $out;
}

/** Slot rows of a theme with the product data the page shows (name, art, price). */
function sh_admin_rows(string $theme, string $slot): array
{
    $stmt = cms_get_db()->prepare('SELECT * FROM storefront_home_items WHERE theme = ? AND section = ? ORDER BY ord, id');
    $stmt->execute([$theme, $slot]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $info = cms_sh_products(array_map(static fn($r) => [
        'section' => $slot, 'appid' => $r['appid'], 'subid' => $r['subid'], 'image_path' => $r['image_path'],
        'title' => $r['title'], 'content' => $r['content'], 'url' => $r['url'],
        'slot_price' => $r['price'], 'slot_original_price' => $r['original_price'],
    ], $rows));
    foreach ($rows as $i => &$r) {
        $p = $info[$i] ?? [];
        $r['product_name'] = $p['name'] ?? '';
        $r['thumb'] = $p['image'] ?? '' ?: ($p['img_small'] ?? '' ?: ($p['img_tiny'] ?? '' ?: ($p['img_header'] ?? '')));
        $r['shown_price'] = $p['final_price'] ?? '';
        $r['shown_original'] = $p['original_price'] ?? '';
    }
    unset($r);
    return $rows;
}

/** Automatic picks the page shows for a slot without rows (what "Customize" copies). */
function sh_admin_auto(string $theme, array $info): array
{
    [$type, $row] = $info;
    $prev = $GLOBALS['cms_current_theme'] ?? null;
    $GLOBALS['cms_current_theme'] = $theme;
    try {
        if ($type === 'dailydeal' && ($row['auto_source'] ?? '') === '') {
            return cms_sh_section('special', 1, 'header');
        }
        $source = ($row['auto_source'] ?? '') !== '' ? $row['auto_source']
            : (CMS_SH_SLOT_SOURCES[$row['slot'] ?? ''] ?? (CMS_SH_TYPES[$type]['source'] ?? 'none'));
        $limit = max(1, (int)$row['item_limit'] ?: (int)(CMS_SH_TYPES[$type]['limit'] ?? 10));
        $items = cms_sh_products(array_map(static fn($r) => $r + ['section' => '_auto'],
            cms_sh_auto('_auto', $limit, $source, (string)($row['auto_param'] ?? ''))));
        $need = cms_sh_type_art($type, $theme);
        if ($need !== null) {
            $items = array_values(array_filter($items, static fn($i) => $i['image'] !== '' || $i['img_' . $need] !== ''));
        }
        return array_slice($items, 0, $limit);
    } finally {
        $GLOBALS['cms_current_theme'] = $prev;
    }
}

/** A theme's sections as the editor shows them. */
function sh_admin_layout(string $theme): array
{
    $slots = sh_admin_slots($theme);
    $counts = [];
    $st = cms_get_db()->prepare('SELECT section, COUNT(*) FROM storefront_home_items WHERE theme = ? GROUP BY section');
    $st->execute([$theme]);
    foreach ($st->fetchAll(PDO::FETCH_NUM) as [$s, $n]) {
        $counts[$s] = (int)$n;
    }
    $out = [];
    foreach (cms_sh_layout($theme) as $s) {
        $s['slot'] = !empty(CMS_SH_TYPES[$s['type']]['items']) ? cms_sh_slot_of($s, 's') : '';
        $s['item_count'] = $counts[$s['slot']] ?? 0;
        $s['max'] = $slots[$s['slot']][3] ?? 0;
        foreach ($s['tabs'] as &$t) {
            $t['slot'] = cms_sh_slot_of($t, 't');
            $t['item_count'] = $counts[$t['slot']] ?? 0;
            $t['max'] = $slots[$t['slot']][3] ?? 0;
        }
        unset($t);
        $out[] = $s;
    }
    return $out;
}

/** Slot a new section of a type takes: the built-in one when no section of the theme uses it (its archived items come back). */
function sh_admin_new_slot(string $theme, string $type): string
{
    $builtin = ['promo' => 'promo', 'large' => 'large', 'spotlight' => 'spotlight', 'dailydeal' => 'dailydeal',
        'specials' => 'special', 'videos' => 'video', 'demos' => 'demo'][$type] ?? '';
    if ($builtin === '') {
        return '';
    }
    foreach (cms_sh_layout($theme, true) as $s) {
        if ($s['slot'] === $builtin) {
            return '';
        }
    }
    return $builtin;
}

function sh_admin_changed(string $what): void
{
    if (function_exists('cms_clear_selective_cache')) {
        cms_clear_selective_cache('storefront');
    } elseif (function_exists('cms_clear_fullpage_cache')) {
        cms_clear_fullpage_cache();
    }
    cms_admin_log('Store front home: ' . $what);
}

function sh_admin_json(array $data): void
{
    echo json_encode($data);
    exit;
}

$themes = sh_admin_themes();
$current = cms_get_current_theme();
$theme = (string)($_GET['theme'] ?? $_POST['theme'] ?? (in_array($current, $themes, true) ? $current : ($themes[0] ?? '')));
if (!in_array($theme, $themes, true)) {
    $theme = $themes[0] ?? '';
}
$types = $theme !== '' ? cms_sh_theme_types($theme) : [];
$seedRows = is_file(CMS_ROOT . '/sql/storefront_home_items.php') ? (require CMS_ROOT . '/sql/storefront_home_items.php') : [];
$seededThemes = array_values(array_unique(array_column($seedRows, 0)));

// ------------------------------------------------------------------ AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        sh_admin_json(['status' => 'error', 'message' => 'Session expired - reload the page.']);
    }
    if ($theme === '') {
        sh_admin_json(['status' => 'error', 'message' => 'No theme.']);
    }
    if (!cms_sh_layout_tables()) {
        sh_admin_json(['status' => 'error', 'message' => 'Layout tables missing - run php sql/install_storefront_home.php.']);
    }
    $action = (string)($_POST['action'] ?? '');
    $slot = (string)($_POST['slot'] ?? '');
    try {
        // Editing starts from the theme's archived layout.
        cms_sh_layout_materialize($theme);
        $slots = sh_admin_slots($theme);
        if (in_array($action, ['list', 'save', 'reorder', 'customize', 'clear'], true) && !isset($slots[$slot])) {
            sh_admin_json(['status' => 'error', 'message' => 'Unknown section for this theme.']);
        }
        switch ($action) {
            // ---------------------------------------------------------- layout
            case 'layout':
                sh_admin_json(['status' => 'ok', 'sections' => sh_admin_layout($theme)]);

            case 'save_section':
                $id = (int)($_POST['id'] ?? 0);
                $type = (string)($_POST['type'] ?? '');
                $area = (string)($_POST['area'] ?? '');
                if ($id) {
                    $st = $db->prepare('SELECT * FROM storefront_home_sections WHERE id = ? AND theme = ?');
                    $st->execute([$id, $theme]);
                    $old = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$old) {
                        sh_admin_json(['status' => 'error', 'message' => 'Section not found.']);
                    }
                    $type = $old['type'];
                }
                $def = $types[$type] ?? null;
                if (!$def) {
                    sh_admin_json(['status' => 'error', 'message' => 'This theme has no markup for that section type.']);
                }
                if (!in_array($area, $def['areas'], true)) {
                    sh_admin_json(['status' => 'error', 'message' => $def['label'] . ' fits only: ' . implode(', ', array_map(static fn($a) => CMS_SH_AREAS[$a], $def['areas'])) . '.']);
                }
                if (!$id && !empty($def['single'])) {
                    $n = $db->prepare('SELECT COUNT(*) FROM storefront_home_sections WHERE theme = ? AND type = ?');
                    $n->execute([$theme, $type]);
                    if ((int)$n->fetchColumn() > 0) {
                        sh_admin_json(['status' => 'error', 'message' => 'The page can show only one ' . $def['label'] . ' section.']);
                    }
                }
                $source = (string)($_POST['auto_source'] ?? '');
                if ($source !== '' && !isset(CMS_SH_SOURCES[$source])) {
                    $source = '';
                }
                $vals = [
                    'area' => $area,
                    'title' => mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255),
                    'item_limit' => max(0, min(200, (int)($_POST['item_limit'] ?? 0))),
                    'per_page' => max(0, min(50, (int)($_POST['per_page'] ?? 0))),
                    'auto_source' => $source,
                    'auto_param' => mb_substr(trim((string)($_POST['auto_param'] ?? '')), 0, 255),
                    'content' => (string)($_POST['content'] ?? ''),
                    'enabled' => !empty($_POST['enabled']) ? 1 : 0,
                ];
                $db->beginTransaction();
                if ($id) {
                    if ($old['area'] !== $area) {
                        $m = $db->prepare('SELECT COALESCE(MAX(ord), 0) + 1 FROM storefront_home_sections WHERE theme = ? AND area = ?');
                        $m->execute([$theme, $area]);
                        $vals['ord'] = (int)$m->fetchColumn();
                    }
                    $set = implode(', ', array_map(static fn($k) => "$k = ?", array_keys($vals)));
                    $db->prepare("UPDATE storefront_home_sections SET $set WHERE id = ? AND theme = ?")
                        ->execute(array_merge(array_values($vals), [$id, $theme]));
                } else {
                    $m = $db->prepare('SELECT COALESCE(MAX(ord), 0) + 1 FROM storefront_home_sections WHERE theme = ? AND area = ?');
                    $m->execute([$theme, $area]);
                    $vals['ord'] = (int)$m->fetchColumn();
                    $newSlot = !empty($def['items']) ? sh_admin_new_slot($theme, $type) : '';
                    $db->prepare('INSERT INTO storefront_home_sections (theme, type, slot, area, title, item_limit, per_page, auto_source, auto_param, content, enabled, ord)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                        ->execute(array_merge([$theme, $type, $newSlot], array_values($vals)));
                    $id = (int)$db->lastInsertId();
                    if (!empty($def['items']) && $newSlot === '') {
                        $db->prepare('UPDATE storefront_home_sections SET slot = ? WHERE id = ?')->execute(['s' . $id, $id]);
                    }
                }
                if (!empty($def['tabs'])) {
                    // Tabs as the modal lists them: existing ids updated, new inserted, missing deleted with their items.
                    $tabs = json_decode((string)($_POST['tabs'] ?? '[]'), true);
                    if (!is_array($tabs) || !$tabs) {
                        $db->rollBack();
                        sh_admin_json(['status' => 'error', 'message' => 'A tabbed section needs at least one tab.']);
                    }
                    $st = $db->prepare('SELECT id, slot FROM storefront_home_tabs WHERE section_id = ?');
                    $st->execute([$id]);
                    $existing = $st->fetchAll(PDO::FETCH_KEY_PAIR);
                    $keep = [];
                    $upd = $db->prepare('UPDATE storefront_home_tabs SET ord = ?, label = ?, icon = ?, auto_source = ?, auto_param = ?, item_limit = ? WHERE id = ? AND section_id = ?');
                    $ins = $db->prepare('INSERT INTO storefront_home_tabs (section_id, ord, label, icon, slot, auto_source, auto_param, item_limit) VALUES (?, ?, ?, ?, \'\', ?, ?, ?)');
                    foreach (array_values($tabs) as $i => $t) {
                        $src = (string)($t['auto_source'] ?? '');
                        $tv = [$i + 1, mb_substr(trim((string)($t['label'] ?? '')), 0, 100),
                            array_key_exists((string)($t['icon'] ?? ''), CMS_SH_TAB_ICONS) ? (string)($t['icon'] ?? '') : '',
                            isset(CMS_SH_SOURCES[$src]) ? $src : '', mb_substr(trim((string)($t['auto_param'] ?? '')), 0, 255),
                            max(0, min(200, (int)($t['item_limit'] ?? 0)))];
                        $tid = (int)($t['id'] ?? 0);
                        if ($tid && isset($existing[$tid])) {
                            $upd->execute(array_merge($tv, [$tid, $id]));
                            $keep[$tid] = true;
                        } else {
                            $ins->execute(array_merge([$id], $tv));
                            $nid = (int)$db->lastInsertId();
                            $db->prepare('UPDATE storefront_home_tabs SET slot = ? WHERE id = ?')->execute(['t' . $nid, $nid]);
                        }
                    }
                    foreach ($existing as $tid => $tslot) {
                        if (!isset($keep[$tid])) {
                            $db->prepare('DELETE FROM storefront_home_tabs WHERE id = ?')->execute([$tid]);
                            if (preg_match('/^t\d+$/', (string)$tslot)) {
                                $db->prepare('DELETE FROM storefront_home_items WHERE theme = ? AND section = ?')->execute([$theme, $tslot]);
                            }
                        }
                    }
                }
                $db->commit();
                sh_admin_changed("saved $theme section $id ($type)");
                sh_admin_json(['status' => 'ok', 'id' => $id]);

            case 'delete_section':
                $id = (int)($_POST['id'] ?? 0);
                $st = $db->prepare('SELECT slot FROM storefront_home_sections WHERE id = ? AND theme = ?');
                $st->execute([$id, $theme]);
                $secSlot = $st->fetchColumn();
                if ($secSlot === false) {
                    sh_admin_json(['status' => 'error', 'message' => 'Section not found.']);
                }
                $st = $db->prepare('SELECT slot FROM storefront_home_tabs WHERE section_id = ?');
                $st->execute([$id]);
                $custom = array_filter(array_merge([(string)$secSlot], $st->fetchAll(PDO::FETCH_COLUMN)),
                    static fn($s) => preg_match('/^[st]\d+$/', (string)$s));
                $db->beginTransaction();
                $db->prepare('DELETE FROM storefront_home_tabs WHERE section_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM storefront_home_sections WHERE id = ? AND theme = ?')->execute([$id, $theme]);
                // Items of added sections go with them; the built-in slots keep the archived selection.
                foreach ($custom as $s) {
                    $db->prepare('DELETE FROM storefront_home_items WHERE theme = ? AND section = ?')->execute([$theme, $s]);
                }
                $db->commit();
                sh_admin_changed("deleted $theme section $id");
                sh_admin_json(['status' => 'ok']);

            case 'reorder_sections':
                $areas = json_decode((string)($_POST['areas'] ?? '{}'), true);
                $st = $db->prepare('SELECT id, type FROM storefront_home_sections WHERE theme = ?');
                $st->execute([$theme]);
                $known = $st->fetchAll(PDO::FETCH_KEY_PAIR);
                $up = $db->prepare('UPDATE storefront_home_sections SET area = ?, ord = ? WHERE id = ? AND theme = ?');
                $db->beginTransaction();
                foreach (CMS_SH_AREAS as $area => $_) {
                    foreach (array_values((array)($areas[$area] ?? [])) as $i => $sid) {
                        $sid = (int)$sid;
                        if (!isset($known[$sid])) {
                            continue;
                        }
                        if (!in_array($area, CMS_SH_TYPES[$known[$sid]]['areas'] ?? [], true)) {
                            $db->rollBack();
                            sh_admin_json(['status' => 'error', 'message' => (CMS_SH_TYPES[$known[$sid]]['label'] ?? $known[$sid]) . ' cannot go in the ' . strtolower(CMS_SH_AREAS[$area]) . '.']);
                        }
                        $up->execute([$area, $i + 1, $sid, $theme]);
                    }
                }
                $db->commit();
                sh_admin_changed("reordered $theme sections");
                sh_admin_json(['status' => 'ok']);

            case 'toggle_section':
                $db->prepare('UPDATE storefront_home_sections SET enabled = ? WHERE id = ? AND theme = ?')
                    ->execute([!empty($_POST['enabled']) ? 1 : 0, (int)($_POST['id'] ?? 0), $theme]);
                sh_admin_changed("toggled $theme section");
                sh_admin_json(['status' => 'ok']);

            case 'reset_layout':
                $db->beginTransaction();
                $db->prepare("DELETE FROM storefront_home_items WHERE theme = ? AND section REGEXP '^[st][0-9]+$'")->execute([$theme]);
                cms_sh_layout_reset($theme);
                cms_sh_layout_insert($theme, cms_sh_default_layout($theme));
                $db->commit();
                sh_admin_changed("reset layout of $theme");
                sh_admin_json(['status' => 'ok']);

            // ---------------------------------------------------------- items
            case 'list':
                $rows = sh_admin_rows($theme, $slot);
                sh_admin_json(['status' => 'ok', 'rows' => $rows, 'max' => $slots[$slot][3], 'name' => $slots[$slot][2],
                    'auto' => array_map(static fn($i) => ['name' => $i['name'], 'thumb' => $i['image'] ?: ($i['img_small'] ?: $i['img_tiny'])],
                        $rows ? [] : sh_admin_auto($theme, $slots[$slot]))]);

            case 'save':
                $id = (int)($_POST['id'] ?? 0);
                $kind = (string)($_POST['kind'] ?? 'app');
                $appid = $kind === 'app' && ($_POST['appid'] ?? '') !== '' ? (int)$_POST['appid'] : null;
                $subid = $kind === 'sub' && ($_POST['subid'] ?? '') !== '' ? (int)$_POST['subid'] : null;
                $url = trim((string)($_POST['url'] ?? ''));
                if (!$appid && !$subid && $url === '') {
                    sh_admin_json(['status' => 'error', 'message' => 'Pick a game or package, or give a link.']);
                }
                $vals = [$appid, $subid, sh_admin_clean_path((string)($_POST['image_path'] ?? '')),
                    trim((string)($_POST['title'] ?? '')), trim((string)($_POST['content'] ?? '')), $url,
                    trim((string)($_POST['price'] ?? '')), trim((string)($_POST['original_price'] ?? ''))];
                if ($id) {
                    $db->prepare('UPDATE storefront_home_items SET appid=?, subid=?, image_path=?, title=?, content=?, url=?, price=?, original_price=?
                                  WHERE id=? AND theme=? AND section=?')->execute(array_merge($vals, [$id, $theme, $slot]));
                } else {
                    $limit = $slots[$slot][3];
                    $n = $db->prepare('SELECT COUNT(*), COALESCE(MAX(ord), 0) FROM storefront_home_items WHERE theme=? AND section=?');
                    $n->execute([$theme, $slot]);
                    [$count, $max] = $n->fetch(PDO::FETCH_NUM);
                    if ((int)$count >= $limit) {
                        sh_admin_json(['status' => 'error', 'message' => "This section shows at most $limit items (raise its limit in the section settings)."]);
                    }
                    $db->prepare('INSERT INTO storefront_home_items (theme, section, ord, appid, subid, image_path, title, content, url, price, original_price)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute(array_merge([$theme, $slot, (int)$max + 1], $vals));
                }
                sh_admin_changed("saved $theme/$slot item");
                sh_admin_json(['status' => 'ok']);

            case 'delete':
                $db->prepare('DELETE FROM storefront_home_items WHERE id=? AND theme=?')->execute([(int)($_POST['id'] ?? 0), $theme]);
                sh_admin_changed("deleted $theme item");
                sh_admin_json(['status' => 'ok']);

            case 'reorder':
                $ids = array_map('intval', (array)($_POST['order'] ?? []));
                $up = $db->prepare('UPDATE storefront_home_items SET ord=? WHERE id=? AND theme=? AND section=?');
                $db->beginTransaction();
                foreach ($ids as $i => $rid) {
                    $up->execute([$i + 1, $rid, $theme, $slot]);
                }
                $db->commit();
                sh_admin_changed("reordered $theme/$slot");
                sh_admin_json(['status' => 'ok']);

            case 'customize':
                // Copy the automatic picks into rows so they can be edited.
                $ins = $db->prepare('INSERT INTO storefront_home_items (theme, section, ord, appid, subid, image_path, title, content, url, price, original_price)
                                     VALUES (?, ?, ?, ?, ?, \'\', \'\', \'\', \'\', \'\', \'\')');
                foreach (sh_admin_auto($theme, $slots[$slot]) as $i => $it) {
                    $ins->execute([$theme, $slot, $i + 1, $it['appid'], $it['subid']]);
                }
                sh_admin_changed("customized $theme/$slot");
                sh_admin_json(['status' => 'ok']);

            case 'clear':
                $db->prepare('DELETE FROM storefront_home_items WHERE theme=? AND section=?')->execute([$theme, $slot]);
                sh_admin_changed("automatic picks for $theme/$slot");
                sh_admin_json(['status' => 'ok']);

            case 'restore':
                if (!in_array($theme, $seededThemes, true)) {
                    sh_admin_json(['status' => 'error', 'message' => 'No archived selection for this theme.']);
                }
                $db->beginTransaction();
                $db->prepare("DELETE FROM storefront_home_items WHERE theme=? AND section NOT REGEXP '^[st][0-9]+$'")->execute([$theme]);
                $ins = $db->prepare('INSERT INTO storefront_home_items (theme, section, ord, appid, subid, image_path, title, content, url, price, original_price)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($seedRows as $r) {
                    if ($r[0] === $theme) {
                        $ins->execute($r);
                    }
                }
                $db->commit();
                sh_admin_changed("restored archived selection for $theme");
                sh_admin_json(['status' => 'ok']);

            case 'search':
                $q = trim((string)($_POST['q'] ?? ''));
                $kind = (string)($_POST['kind'] ?? 'app');
                $out = [];
                if (mb_strlen($q) >= 2 || ctype_digit($q)) {
                    if ($kind === 'sub') {
                        $st = $db->prepare('SELECT sub_id AS id, title AS name FROM subs WHERE title LIKE ? OR sub_id = ? ORDER BY title LIMIT 20');
                    } else {
                        $st = $db->prepare('SELECT appid AS id, name FROM store_apps WHERE name LIKE ? OR appid = ? ORDER BY name LIMIT 20');
                    }
                    $st->execute(['%' . $q . '%', ctype_digit($q) ? (int)$q : -1]);
                    $out = $st->fetchAll(PDO::FETCH_ASSOC);
                }
                sh_admin_json(['status' => 'ok', 'results' => $out]);

            case 'art':
                // Art the archive keeps for a product (preview grid in the modal).
                $id = (int)($_POST['id'] ?? 0);
                $dir = ($_POST['kind'] ?? 'app') === 'sub' ? 'subs' : 'apps';
                $files = [];
                foreach (glob(CMS_ROOT . "/images/gfx/$dir/$id/*.{jpg,jpeg,png,gif}", GLOB_BRACE) ?: [] as $f) {
                    $files[] = "images/gfx/$dir/$id/" . basename($f);
                }
                sh_admin_json(['status' => 'ok', 'files' => $files]);
        }
        sh_admin_json(['status' => 'error', 'message' => 'Unknown action']);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        sh_admin_json(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

$rootUrl = rtrim(cms_root_path(), '/');
$genres = [];
try {
    $genres = $db->query('SELECT name FROM genres ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
}
$typeMeta = [];
foreach ($types as $k => $t) {
    $typeMeta[$k] = ['label' => $t['label'], 'desc' => $t['desc'], 'areas' => $t['areas'], 'items' => !empty($t['items']),
        'tabs' => !empty($t['tabs']), 'html' => !empty($t['html']), 'single' => !empty($t['single']),
        'limit' => $t['limit'] ?? 0, 'per_page' => $t['per_page'] ?? 0, 'source' => $t['source'] ?? '',
        'counted' => in_array($k, ['news'], true)];
}
?>
<h2>Store Front Home (2008+)</h2>
<p class="sh-intro">
    The sections of the 2008 - 2012 store front home pages: drag them to reorder or move them between columns, add new
    ones (tabbed product lists, capsule tabs, spotlight, custom HTML blocks ...), switch them off or delete them. Each section
    or tab shows the items picked for it, or - without items - its automatic source dated to the theme's era.
    A theme starts with its archived page's sections. The 2006/2007 home pages are edited in
    <a href="capsule_management_2006.php">Index Capsule Management</a> and <a href="index_sidebar_management.php">Index Sidebar Management</a>.
</p>
<?php if (!$themes): ?>
    <p>No 2008+ theme has store front home sections.</p>
<?php else: ?>
<div class="sh-toolbar">
    <label for="sh-theme">Theme</label>
    <select id="sh-theme" onchange="location.href='storefront_home.php?theme='+encodeURIComponent(this.value)">
        <?php foreach ($themes as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>"<?= $t === $theme ? ' selected' : '' ?>><?= htmlspecialchars(cms_theme_era_label($t)) ?><?= $t === $current ? ' (active)' : '' ?></option>
        <?php endforeach; ?>
    </select>
    <button type="button" class="btn btn-primary" id="sh-add-section">Add section</button>
    <button type="button" class="btn btn-secondary" id="sh-reset">Reset layout to archived page</button>
    <?php if (in_array($theme, $seededThemes, true)): ?>
        <button type="button" class="btn btn-secondary" id="sh-restore">Restore archived products</button>
    <?php endif; ?>
    <a class="btn" href="<?= htmlspecialchars($rootUrl) ?>/index.php?nocache=1" target="_blank">View home page</a>
</div>

<div class="sh-areas">
    <?php foreach (CMS_SH_AREAS as $area => $label): ?>
    <div class="sh-area sh-area-<?= $area ?>">
        <h3><?= htmlspecialchars($label) ?></h3>
        <div class="sh-list" data-area="<?= $area ?>"></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Section modal -->
<div id="sh-sec-modal" class="sh-overlay" style="display:none;">
    <div class="sh-dialog sh-wide">
        <div class="sh-dialog-head"><h3 id="sh-sec-title">Section</h3><button type="button" class="sh-close">&times;</button></div>
        <form id="sh-sec-form">
            <input type="hidden" name="id" id="sh-sec-id">
            <div class="sh-row sh-two">
                <div><label for="sh-sec-type">Type</label><select name="type" id="sh-sec-type"></select></div>
                <div><label for="sh-sec-area">Column</label><select name="area" id="sh-sec-area"></select></div>
            </div>
            <p class="sh-desc" id="sh-sec-desc"></p>
            <div class="sh-row"><label for="sh-sec-titlein">Title <small>(empty: the archived heading)</small></label><input type="text" name="title" id="sh-sec-titlein"></div>
            <div class="sh-row sh-two sh-f-limit">
                <div><label for="sh-sec-limit"><span class="sh-limit-label">Items shown</span> <small>(0: default)</small></label><input type="number" min="0" max="200" name="item_limit" id="sh-sec-limit"></div>
                <div class="sh-f-perpage"><label for="sh-sec-per">Rows per page</label><input type="number" min="0" max="50" name="per_page" id="sh-sec-per"></div>
            </div>
            <div class="sh-row sh-two sh-f-source">
                <div><label for="sh-sec-source">Without picked items show</label><select name="auto_source" id="sh-sec-source"></select></div>
                <div class="sh-f-param"><label for="sh-sec-param">Name</label><input type="text" name="auto_param" id="sh-sec-param" list="sh-genres"></div>
            </div>
            <div class="sh-row sh-f-content"><label for="sh-sec-content">HTML</label><textarea name="content" id="sh-sec-content" rows="8" class="sh-code"></textarea>
                <small>Image paths like <code>./images/...</code> load from the site's images folder; plain file names from the theme.</small></div>
            <div class="sh-row sh-f-tabs">
                <label>Tabs <small>(drag to reorder; a tab's products are picked with its Items button after saving)</small></label>
                <table class="sh-table sh-tabs-table">
                    <thead><tr><th class="sh-h"></th><th>Label</th><th class="sh-f-icon">Icon</th><th>Without picked items show</th><th>Name</th><th>Items shown</th><th></th></tr></thead>
                    <tbody></tbody>
                </table>
                <button type="button" class="btn btn-small" id="sh-tab-add">Add tab</button>
            </div>
            <div class="sh-row"><label class="sh-inline"><input type="checkbox" name="enabled" value="1" id="sh-sec-enabled" checked> Shown on the page</label></div>
            <div class="sh-foot"><button type="submit" class="btn btn-primary">Save</button> <button type="button" class="btn sh-close">Cancel</button></div>
        </form>
    </div>
</div>

<!-- Items modal -->
<div id="sh-items-modal" class="sh-overlay" style="display:none;">
    <div class="sh-dialog sh-wide">
        <div class="sh-dialog-head"><h3><span id="sh-items-name">Items</span> <span class="sh-count"></span></h3><button type="button" class="sh-close">&times;</button></div>
        <div class="sh-items-body">
            <div class="sh-actions">
                <button type="button" class="btn btn-small sh-add">Add item</button>
                <button type="button" class="btn btn-small sh-customize" style="display:none">Customize the automatic picks</button>
                <button type="button" class="btn btn-small sh-clear" style="display:none">Use automatic picks</button>
            </div>
            <table class="sh-table sh-items-table">
                <thead><tr><th class="sh-h"></th><th>Image</th><th>Product</th><th>Headline / blurb</th><th>Price</th><th></th></tr></thead>
                <tbody></tbody>
            </table>
            <div class="sh-auto" style="display:none"></div>
            <div class="sh-pager"></div>
        </div>
    </div>
</div>

<!-- Item modal -->
<div id="sh-modal" class="sh-overlay sh-top" style="display:none;">
    <div class="sh-dialog">
        <div class="sh-dialog-head"><h3 id="sh-modal-title">Item</h3><button type="button" class="sh-close">&times;</button></div>
        <form id="sh-form">
            <input type="hidden" name="id" id="sh-id">
            <div class="sh-row">
                <label>Links to</label>
                <label class="sh-inline"><input type="radio" name="kind" value="app" checked> Game</label>
                <label class="sh-inline"><input type="radio" name="kind" value="sub"> Package</label>
                <label class="sh-inline"><input type="radio" name="kind" value="link"> Other link</label>
            </div>
            <div class="sh-row sh-product">
                <label for="sh-search">Product</label>
                <input type="text" id="sh-search" autocomplete="off" placeholder="Search by name or id...">
                <div id="sh-results" class="sh-results" style="display:none"></div>
                <input type="hidden" name="appid" id="sh-appid">
                <input type="hidden" name="subid" id="sh-subid">
                <div id="sh-picked" class="sh-picked" style="display:none"></div>
            </div>
            <div class="sh-row">
                <label>Image <small>(empty: the product's own capsule art)</small></label>
                <button type="button" class="btn btn-small" data-reliable-file-picker data-upload-path="images/gfx/home"
                        data-target="#sh-image" data-preview="#sh-preview" data-allowed-types="png,jpg,jpeg,gif">Choose or upload</button>
                <button type="button" class="btn btn-small" id="sh-noimage">Use product art</button>
                <input type="hidden" name="image_path" id="sh-image">
                <div id="sh-art" class="sh-art"></div>
                <img id="sh-preview" class="sh-preview" alt="" style="display:none">
            </div>
            <div class="sh-row"><label for="sh-title">Headline / name</label><input type="text" name="title" id="sh-title"></div>
            <div class="sh-row"><label for="sh-content">Blurb (HTML)</label><textarea name="content" id="sh-content" rows="3"></textarea></div>
            <div class="sh-row"><label for="sh-url">Link <small>(empty: the product page)</small></label><input type="text" name="url" id="sh-url" placeholder="index.php?area=..."></div>
            <div class="sh-row sh-two">
                <div><label for="sh-price">Price shown <small>(empty: catalogue price)</small></label><input type="text" name="price" id="sh-price" placeholder="$19.99"></div>
                <div><label for="sh-orig">Price before sale</label><input type="text" name="original_price" id="sh-orig" placeholder="$29.99"></div>
            </div>
            <div class="sh-foot"><button type="submit" class="btn btn-primary">Save</button> <button type="button" class="btn sh-close">Cancel</button></div>
        </form>
    </div>
</div>

<datalist id="sh-genres"><?php foreach ($genres as $g): ?><option value="<?= htmlspecialchars($g) ?>"><?php endforeach; ?></datalist>

<style>
.sh-intro { max-width: 980px; }
.sh-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 10px 0 20px; }
.sh-areas { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
.sh-area-top { grid-column: 1 / span 2; }
.sh-area h3 { margin: 0 0 6px; }
.sh-list { min-height: 46px; border: 1px dashed rgba(128,128,128,.45); border-radius: 4px; padding: 6px; }
.sh-card { border: 1px solid rgba(128,128,128,.4); border-radius: 4px; padding: 7px 9px; margin-bottom: 6px; background: rgba(128,128,128,.08); }
.sh-card.sh-off { opacity: .5; }
.sh-card-head { display: flex; align-items: center; gap: 8px; }
.sh-card-head .sh-h { cursor: move; opacity: .6; }
.sh-card-head .sh-name { flex: 1; font-weight: bold; }
.sh-card-head .sh-type { font-weight: normal; font-size: 11px; opacity: .7; margin-left: 4px; }
.sh-card-meta { font-size: 11px; opacity: .8; margin: 3px 0 0 22px; }
.sh-card-tabs { margin: 4px 0 0 22px; display: flex; flex-wrap: wrap; gap: 5px; }
.sh-chip { font-size: 11px; border: 1px solid rgba(128,128,128,.5); border-radius: 10px; padding: 1px 8px; cursor: pointer; }
.sh-chip:hover { background: rgba(58,123,213,.2); }
.sh-ghost { opacity: .4; }
.sh-desc { margin: 4px 0 10px; font-size: 12px; opacity: .8; }
.sh-count { font-weight: normal; font-size: 12px; opacity: .7; }
.sh-table { width: 100%; border-collapse: collapse; }
.sh-table th, .sh-table td { padding: 5px 6px; border-bottom: 1px solid rgba(128,128,128,.25); text-align: left; vertical-align: middle; }
.sh-table td.sh-h { cursor: move; width: 18px; opacity: .6; }
.sh-table img { max-width: 120px; max-height: 50px; display: block; }
.sh-table .sh-blurb { font-size: 11px; opacity: .75; max-width: 360px; }
.sh-table .sh-strike { text-decoration: line-through; opacity: .6; margin-right: 4px; }
.sh-tabs-table input, .sh-tabs-table select { width: 100%; box-sizing: border-box; padding: 4px; }
.sh-tabs-table input[type=number] { width: 70px; }
.sh-auto { font-size: 12px; opacity: .85; display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
.sh-auto span { display: inline-flex; flex-direction: column; width: 124px; }
.sh-auto img { width: 120px; height: 45px; object-fit: cover; }
.sh-actions { margin-bottom: 8px; }
.sh-pager { margin-top: 6px; }
.sh-pager a, .sh-pager span { margin-right: 6px; }
.sh-pager .sh-cur { font-weight: bold; }
.sh-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.65); z-index: 1000; display: flex; align-items: center; justify-content: center; }
.sh-overlay.sh-top { z-index: 1010; }
.sh-dialog { background: #fff; color: #222; border-radius: 6px; width: 560px; max-width: 94%; max-height: 92vh; overflow-y: auto; }
.sh-dialog.sh-wide { width: 900px; }
.sh-dialog-head { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-bottom: 1px solid #ddd; }
.sh-dialog-head h3 { margin: 0; }
.sh-close { background: none; border: 0; font-size: 22px; cursor: pointer; }
#sh-form, #sh-sec-form, .sh-items-body { padding: 14px 16px; }
.sh-row { margin-bottom: 12px; position: relative; }
.sh-row > label, .sh-two label { display: block; font-weight: bold; margin-bottom: 4px; }
.sh-row label.sh-inline { display: inline-block; font-weight: normal; margin-right: 12px; }
.sh-row input[type=text], .sh-row input[type=number], .sh-row textarea, .sh-row select { width: 100%; box-sizing: border-box; padding: 6px; border: 1px solid #ccc; border-radius: 3px; }
.sh-code { font-family: Consolas, monospace; font-size: 12px; }
.sh-two { display: flex; gap: 10px; } .sh-two > div { flex: 1; }
.sh-results { position: absolute; left: 0; right: 0; background: #fff; border: 1px solid #ccc; max-height: 220px; overflow-y: auto; z-index: 5; }
.sh-results div { padding: 6px 8px; cursor: pointer; border-bottom: 1px solid #eee; }
.sh-results div:hover { background: #eef4ff; }
.sh-picked { margin-top: 5px; padding: 4px 8px; background: #e8f1fb; border-radius: 3px; }
.sh-art { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
.sh-art img { height: 45px; border: 2px solid transparent; cursor: pointer; }
.sh-art img.sel { border-color: #3a7bd5; }
.sh-preview { max-width: 240px; margin-top: 6px; border: 1px solid #ccc; }
.sh-foot { text-align: right; margin-top: 14px; }
</style>
<script>
$(function () {
    var theme = <?= json_encode($theme) ?>;
    var csrf = <?= json_encode($csrfToken) ?>;
    var root = <?= json_encode($rootUrl) ?>;
    var TYPES = <?= json_encode($typeMeta) ?>;
    var AREAS = <?= json_encode(CMS_SH_AREAS) ?>;
    var SOURCES = <?= json_encode(CMS_SH_SOURCES) ?>;
    var ICONS = <?= json_encode(CMS_SH_TAB_ICONS) ?>;
    var PARAM_SOURCES = {genre: 1, publisher: 1, developer: 1};
    var PER_PAGE = 15;
    var sections = [];

    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function img(p) { return !p ? '' : (/^(https?:)?\/\//.test(p) || p.charAt(0) === '/' ? p : root + '/' + p); }
    function post(params, done) {
        params.csrf_token = csrf; params.theme = theme;
        $.post('storefront_home.php', params, function (r) {
            if (r && r.status === 'ok') { done && done(r); } else { alert((r && r.message) || 'Request failed'); }
        }, 'json').fail(function (x) { alert((x.responseJSON && x.responseJSON.message) || 'Request failed'); });
    }
    function sourceOptions(sel, withDefault) {
        var h = withDefault ? '<option value="">Default for this section</option>' : '';
        $.each(SOURCES, function (k, v) { h += '<option value="' + k + '"' + (k === sel ? ' selected' : '') + '>' + esc(v) + '</option>'; });
        return h;
    }

    // ================================================================ layout
    function secName(s) { return s.title || (TYPES[s.type] ? TYPES[s.type].label : s.type); }
    function card(s) {
        var t = TYPES[s.type] || {label: s.type + ' (no markup in this theme)', areas: []};
        var meta = [];
        if (t.items || t.tabs) {
            if (t.items) { meta.push(s.item_count ? s.item_count + ' picked item' + (s.item_count > 1 ? 's' : '') : 'automatic: ' + (SOURCES[s.auto_source || t.source] || 'default')); }
            if (+s.item_limit) { meta.push('shows ' + s.item_limit); }
            if (+s.per_page) { meta.push(s.per_page + ' a page'); }
            if (s.auto_param) { meta.push(esc(s.auto_param)); }
        } else if (t.counted && +s.item_limit) {
            meta.push('shows ' + s.item_limit);
        }
        var h = '<div class="sh-card' + (+s.enabled ? '' : ' sh-off') + '" data-id="' + s.id + '" data-type="' + esc(s.type) + '">'
            + '<div class="sh-card-head"><span class="sh-h">&#9776;</span>'
            + '<span class="sh-name">' + esc(secName(s)) + (s.title ? '<span class="sh-type">' + esc(t.label) + '</span>' : '') + '</span>'
            + '<label title="Shown on the page"><input type="checkbox" class="sh-toggle"' + (+s.enabled ? ' checked' : '') + '> shown</label>'
            + (t.items ? ' <button type="button" class="btn btn-small sh-items" data-slot="' + esc(s.slot) + '">Items</button>' : '')
            + ' <button type="button" class="btn btn-small sh-sec-edit">Edit</button>'
            + ' <button type="button" class="btn btn-small sh-sec-del">Delete</button></div>';
        if (meta.length) { h += '<div class="sh-card-meta">' + meta.join(' &middot; ') + '</div>'; }
        if (t.tabs && s.tabs.length) {
            h += '<div class="sh-card-tabs">' + s.tabs.map(function (tb) {
                return '<span class="sh-chip sh-items" data-slot="' + esc(tb.slot) + '" title="Pick the items of this tab">'
                    + esc(tb.label || 'capsules') + ' (' + (tb.item_count ? tb.item_count : 'auto: ' + esc(SOURCES[tb.auto_source] || 'default')) + ')</span>';
            }).join('') + '</div>';
        }
        return h + '</div>';
    }
    function renderLayout() {
        $('.sh-list').empty();
        sections.forEach(function (s) { $('.sh-list[data-area="' + s.area + '"]').append(card(s)); });
        $('.sh-list').each(function () { if (!$(this).children().length) { $(this).append('<em class="sh-empty">Drop sections here</em>'); } });
    }
    function loadLayout() { post({action: 'layout'}, function (r) { sections = r.sections; renderLayout(); }); }
    function sectionById(id) { return sections.filter(function (s) { return s.id == id; })[0]; }

    $('.sh-list').each(function () {
        var area = $(this).data('area');
        Sortable.create(this, {
            group: {name: 'sections', put: function (to, from, el) { var t = TYPES[$(el).data('type')]; return !!t && t.areas.indexOf(area) >= 0; }},
            handle: '.sh-h', draggable: '.sh-card', animation: 150, ghostClass: 'sh-ghost',
            onEnd: function () {
                var areas = {};
                $('.sh-list').each(function () {
                    areas[$(this).data('area')] = $(this).children('.sh-card').map(function () { return $(this).data('id'); }).get();
                });
                post({action: 'reorder_sections', areas: JSON.stringify(areas)}, loadLayout);
            }
        });
    });
    $(document).on('change', '.sh-toggle', function () {
        post({action: 'toggle_section', id: $(this).closest('.sh-card').data('id'), enabled: this.checked ? 1 : 0}, loadLayout);
    });
    $(document).on('click', '.sh-sec-del', function () {
        var s = sectionById($(this).closest('.sh-card').data('id'));
        if (confirm('Delete the section "' + secName(s) + '"?' + (/^s\d+$/.test(s.slot) || s.tabs.length ? ' Items picked only for it are deleted too.' : ''))) {
            post({action: 'delete_section', id: s.id}, loadLayout);
        }
    });
    $('#sh-reset').on('click', function () {
        if (confirm('Replace the sections of this theme with the archived page\'s? Added sections and their items are deleted.')) {
            post({action: 'reset_layout'}, loadLayout);
        }
    });
    $('#sh-restore').on('click', function () {
        if (confirm('Put back the products of the archived page in its sections? Items picked in the built-in sections are replaced.')) {
            post({action: 'restore'}, loadLayout);
        }
    });

    // ---------------------------------------------------------- section modal
    function tabRow(tb) {
        tb = tb || {};
        var icons = '';
        $.each(ICONS, function (k, v) { icons += '<option value="' + k + '"' + (k === (tb.icon || '') ? ' selected' : '') + '>' + esc(v) + '</option>'; });
        return '<tr data-id="' + (tb.id || '') + '"><td class="sh-h">&#9776;</td>'
            + '<td><input type="text" class="tb-label" value="' + esc(tb.label || '') + '"></td>'
            + '<td class="sh-f-icon"><select class="tb-icon">' + icons + '</select></td>'
            + '<td><select class="tb-source">' + sourceOptions(tb.auto_source || '', true) + '</select></td>'
            + '<td><input type="text" class="tb-param" list="sh-genres" value="' + esc(tb.auto_param || '') + '"></td>'
            + '<td><input type="number" min="0" max="200" class="tb-limit" value="' + (+tb.item_limit || 0) + '"></td>'
            + '<td><button type="button" class="btn btn-small tb-del">Remove</button></td></tr>';
    }
    function showTypeFields() {
        var type = $('#sh-sec-type').val(), t = TYPES[type] || {};
        var area = $('#sh-sec-area').val();
        $('#sh-sec-area').html(t.areas.map(function (a) { return '<option value="' + a + '">' + esc(AREAS[a]) + '</option>'; }).join(''));
        if (t.areas.indexOf(area) >= 0) { $('#sh-sec-area').val(area); }
        $('#sh-sec-desc').text(t.desc + (t.single ? ' One per page.' : ''));
        $('.sh-f-limit').toggle(!!(t.items || t.tabs || t.counted));
        $('.sh-limit-label').text(t.tabs ? 'Items per tab' : (t.counted ? 'Posts shown' : 'Items shown'));
        $('.sh-f-perpage').toggle(type === 'product_tabs');
        $('.sh-f-source').toggle(!!t.items);
        $('.sh-f-param').toggle(!!PARAM_SOURCES[$('#sh-sec-source').val()]);
        $('.sh-f-content').toggle(!!t.html);
        $('.sh-f-tabs').toggle(!!t.tabs);
        $('.sh-f-icon').toggle(type === 'capsule_tabs');
    }
    function openSection(s) {
        var isNew = !s;
        s = s || {id: '', type: Object.keys(TYPES)[0], area: 'main', title: '', item_limit: 0, per_page: 0, auto_source: '', auto_param: '', content: '', enabled: 1, tabs: []};
        $('#sh-sec-title').text(isNew ? 'Add section' : 'Edit section - ' + secName(s));
        $('#sh-sec-id').val(s.id);
        $('#sh-sec-type').html($.map(TYPES, function (t, k) { return '<option value="' + k + '">' + esc(t.label) + '</option>'; }).join(''))
            .val(s.type).prop('disabled', !isNew);
        $('#sh-sec-area').html('<option value="' + s.area + '"></option>').val(s.area);
        $('#sh-sec-titlein').val(s.title);
        $('#sh-sec-limit').val(+s.item_limit || 0);
        $('#sh-sec-per').val(+s.per_page || 0);
        $('#sh-sec-source').html(sourceOptions(s.auto_source, true));
        $('#sh-sec-param').val(s.auto_param);
        $('#sh-sec-content').val(s.content || '');
        $('#sh-sec-enabled').prop('checked', !!+s.enabled);
        var tabs = s.tabs.length ? s.tabs : (isNew ? [{label: 'New tab'}] : []);
        $('.sh-tabs-table tbody').html(tabs.map(tabRow).join(''));
        showTypeFields();
        $('#sh-sec-modal').css('display', 'flex');
    }
    $('#sh-sec-type').on('change', function () {
        var t = TYPES[this.value];
        $('#sh-sec-limit').val(0); $('#sh-sec-per').val(0);
        if (t.tabs && !$('.sh-tabs-table tbody tr').length) { $('.sh-tabs-table tbody').html(tabRow({label: 'New tab'})); }
        showTypeFields();
    });
    $('#sh-sec-source').on('change', showTypeFields);
    $('#sh-tab-add').on('click', function () { $('.sh-tabs-table tbody').append(tabRow({label: 'New tab'})); showTypeFields(); });
    $(document).on('click', '.tb-del', function () {
        if ($('.sh-tabs-table tbody tr').length < 2) { alert('A tabbed section needs at least one tab.'); return; }
        $(this).closest('tr').remove();
    });
    Sortable.create($('.sh-tabs-table tbody')[0], {handle: '.sh-h', animation: 150});
    $('#sh-add-section').on('click', function () { openSection(null); });
    $(document).on('click', '.sh-sec-edit', function () { openSection(sectionById($(this).closest('.sh-card').data('id'))); });
    $('#sh-sec-form').on('submit', function (e) {
        e.preventDefault();
        var p = {action: 'save_section', id: $('#sh-sec-id').val(), type: $('#sh-sec-type').val(), area: $('#sh-sec-area').val(),
            title: $('#sh-sec-titlein').val(), item_limit: $('#sh-sec-limit').val(), per_page: $('#sh-sec-per').val(),
            auto_source: $('#sh-sec-source').val(), auto_param: $('#sh-sec-param').val(), content: $('#sh-sec-content').val(),
            enabled: $('#sh-sec-enabled').is(':checked') ? 1 : 0};
        if (TYPES[p.type].tabs) {
            p.tabs = JSON.stringify($('.sh-tabs-table tbody tr').map(function () {
                var $r = $(this);
                return {id: $r.data('id') || 0, label: $r.find('.tb-label').val(), icon: $r.find('.tb-icon').val(),
                    auto_source: $r.find('.tb-source').val(), auto_param: $r.find('.tb-param').val(), item_limit: $r.find('.tb-limit').val()};
            }).get());
        }
        post(p, function () { $('#sh-sec-modal').hide(); loadLayout(); });
    });

    // ================================================================ items
    var slot = null, data = null, page = 1;

    // Pagination: previous 5, "...", last 5 (admin table contract).
    function pagerHtml(cur, pages) {
        if (pages < 2) { return ''; }
        var h = cur > 1 ? '<a href="#" data-p="' + (cur - 1) + '">Prev</a>' : '<span>Prev</span>';
        var show = {}, i;
        for (i = Math.max(1, cur - 5); i <= cur; i++) { show[i] = 1; }
        for (i = Math.max(1, pages - 4); i <= pages; i++) { show[i] = 1; }
        var last = 0;
        for (i = 1; i <= pages; i++) {
            if (!show[i]) { continue; }
            if (last && i - last > 1) { h += '<span>...</span>'; }
            h += i === cur ? '<span class="sh-cur">' + i + '</span>' : '<a href="#" data-p="' + i + '">' + i + '</a>';
            last = i;
        }
        h += cur < pages ? '<a href="#" data-p="' + (cur + 1) + '">Next</a>' : '<span>Next</span>';
        return h;
    }
    function renderItems() {
        var $m = $('#sh-items-modal'), rows = data.rows, auto = data.auto;
        var pages = Math.max(1, Math.ceil(rows.length / PER_PAGE));
        page = Math.min(page, pages);
        var html = '';
        rows.slice((page - 1) * PER_PAGE, page * PER_PAGE).forEach(function (r) {
            var price = r.shown_original ? '<span class="sh-strike">' + esc(r.shown_original) + '</span>' : '';
            var name = r.product_name || r.title || r.url;
            var ref = r.appid ? 'app ' + r.appid : (r.subid ? 'package ' + r.subid : 'link');
            html += '<tr data-id="' + r.id + '"><td class="sh-h">&#9776;</td>'
                + '<td>' + (r.thumb ? '<img src="' + esc(img(r.thumb)) + '" alt="">' : '') + '</td>'
                + '<td>' + esc(name) + '<br><small>' + esc(ref) + '</small></td>'
                + '<td>' + (r.title && r.title !== name ? esc(r.title) : '') + '<div class="sh-blurb">' + esc((r.content || '').replace(/<[^>]+>/g, ' ').slice(0, 140)) + '</div></td>'
                + '<td>' + price + esc(r.shown_price) + '</td>'
                + '<td><button type="button" class="btn btn-small sh-edit">Edit</button> <button type="button" class="btn btn-small sh-del">Delete</button></td></tr>';
        });
        $('#sh-items-name').text(data.name);
        $m.find('tbody').html(html);
        $m.find('.sh-items-table').toggle(rows.length > 0);
        $m.find('.sh-count').text(rows.length ? '(' + rows.length + ' / ' + data.max + ')' : '(automatic picks)');
        $m.find('.sh-customize').toggle(!rows.length && auto.length > 0);
        $m.find('.sh-clear').toggle(rows.length > 0);
        $m.find('.sh-add').prop('disabled', rows.length >= data.max);
        var a = '';
        if (!rows.length) {
            a = auto.length ? auto.map(function (x) { return '<span>' + (x.thumb ? '<img src="' + esc(img(x.thumb)) + '" alt="">' : '') + esc(x.name) + '</span>'; }).join('')
                            : '<em>Nothing from this era to show - pick items, or change the section\'s automatic source.</em>';
        }
        $m.find('.sh-auto').html(a).toggle(!rows.length);
        $m.find('.sh-pager').html(pagerHtml(page, pages));
    }
    function loadItems() { post({action: 'list', slot: slot}, function (r) { data = r; renderItems(); }); }
    var itemsChanged = false;
    function changed() { itemsChanged = true; loadItems(); }

    $(document).on('click', '.sh-items', function () {
        slot = $(this).data('slot'); page = 1; itemsChanged = false;
        $('#sh-items-modal tbody').empty();
        $('#sh-items-modal').css('display', 'flex');
        loadItems();
    });
    Sortable.create($('#sh-items-modal .sh-items-table tbody')[0], {
        handle: '.sh-h', animation: 150,
        onEnd: function (ev) {
            var rows = data.rows, start = (page - 1) * PER_PAGE;
            var moved = rows.splice(start + ev.oldIndex, 1)[0];
            rows.splice(start + ev.newIndex, 0, moved);
            post({action: 'reorder', slot: slot, order: rows.map(function (r) { return r.id; })}, changed);
        }
    });
    $('#sh-items-modal').on('click', '.sh-pager a', function (e) { e.preventDefault(); page = +$(this).data('p'); renderItems(); });
    $('#sh-items-modal .sh-customize').on('click', function () { post({action: 'customize', slot: slot}, changed); });
    $('#sh-items-modal .sh-clear').on('click', function () {
        if (confirm('Remove the picked items? The section then shows its automatic picks for the era.')) {
            post({action: 'clear', slot: slot}, changed);
        }
    });
    $('#sh-items-modal').on('click', '.sh-del', function () {
        if (confirm('Delete this item?')) { post({action: 'delete', id: $(this).closest('tr').data('id')}, changed); }
    });

    // ---------------------------------------------------------- item modal
    function kind() { return $('#sh-form input[name=kind]:checked').val(); }
    function showKind() { $('.sh-product').toggle(kind() !== 'link'); }
    function pick(id, name) {
        $('#sh-appid').val(kind() === 'app' ? id : '');
        $('#sh-subid').val(kind() === 'sub' ? id : '');
        $('#sh-picked').html(esc(name) + ' <small>(' + kind() + ' ' + id + ')</small>').show();
        $('#sh-results').hide();
        $('#sh-search').val('');
        loadArt(id);
    }
    function loadArt(id) {
        $('#sh-art').empty();
        if (!id) { return; }
        post({action: 'art', kind: kind(), id: id}, function (r) {
            r.files.forEach(function (f) {
                $('<img>').attr({src: img(f), title: f.split('/').pop(), 'data-path': f})
                    .toggleClass('sel', f === $('#sh-image').val()).appendTo('#sh-art');
            });
        });
    }
    function setImage(p) {
        $('#sh-image').val(p);
        $('#sh-preview').attr('src', img(p)).toggle(!!p);
        $('#sh-art img').each(function () { $(this).toggleClass('sel', $(this).data('path') === p); });
    }
    function openItem(row) {
        row = row || {};
        $('#sh-form')[0].reset();
        $('#sh-id').val(row.id || '');
        $('#sh-modal-title').text((row.id ? 'Edit item - ' : 'Add item - ') + data.name);
        var k = row.appid ? 'app' : (row.subid ? 'sub' : (row.id ? 'link' : 'app'));
        $('#sh-form input[name=kind][value=' + k + ']').prop('checked', true);
        $('#sh-appid').val(row.appid || ''); $('#sh-subid').val(row.subid || '');
        var pid = row.appid || row.subid;
        $('#sh-picked').html(pid ? esc(row.product_name) + ' <small>(' + k + ' ' + pid + ')</small>' : '').toggle(!!pid);
        $('#sh-title').val(row.title || ''); $('#sh-content').val(row.content || ''); $('#sh-url').val(row.url || '');
        $('#sh-price').val(row.price || ''); $('#sh-orig').val(row.original_price || '');
        setImage(row.image_path || '');
        showKind();
        loadArt(pid);
        $('#sh-modal').css('display', 'flex');
        setTimeout(function () { $('#sh-search').focus(); }, 50);
    }
    $('#sh-items-modal .sh-add').on('click', function () { openItem(null); });
    $('#sh-items-modal').on('click', '.sh-edit', function () {
        var id = $(this).closest('tr').data('id');
        openItem(data.rows.filter(function (r) { return r.id == id; })[0]);
    });
    $('#sh-form input[name=kind]').on('change', function () {
        $('#sh-appid,#sh-subid').val(''); $('#sh-picked').hide(); $('#sh-art').empty(); showKind();
    });
    $('#sh-image').on('change', function () { setImage(this.value); });
    $('#sh-noimage').on('click', function () { setImage(''); });
    $(document).on('click', '#sh-art img', function () { setImage($(this).data('path')); });

    var searchTimer;
    $('#sh-search').on('input', function () {
        var q = $.trim(this.value);
        clearTimeout(searchTimer);
        if (q.length < 2 && !/^\d+$/.test(q)) { $('#sh-results').hide(); return; }
        searchTimer = setTimeout(function () {
            post({action: 'search', kind: kind(), q: q}, function (r) {
                $('#sh-results').html(r.results.length ? r.results.map(function (x) {
                    return '<div data-id="' + x.id + '" data-name="' + esc(x.name) + '">' + esc(x.name) + ' <small>(' + x.id + ')</small></div>';
                }).join('') : '<div>No match</div>').show();
            });
        }, 250);
    });
    $('#sh-results').on('click', 'div[data-id]', function () { pick($(this).data('id'), $(this).data('name')); });
    $('#sh-form').on('submit', function (e) {
        e.preventDefault();
        var params = {action: 'save', slot: slot};
        $(this).serializeArray().forEach(function (f) { params[f.name] = f.value; });
        post(params, function () { $('#sh-modal').hide(); changed(); });
    });

    // ---------------------------------------------------------- closing
    function closeOverlay($o) {
        $o.hide();
        if ($o.is('#sh-items-modal') && itemsChanged) { loadLayout(); }
    }
    $('.sh-overlay').on('click', function (e) { if (e.target === this) { closeOverlay($(this)); } });   // outside click
    $('.sh-overlay .sh-close').on('click', function () { closeOverlay($(this).closest('.sh-overlay')); });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') { var $o = $('.sh-overlay:visible').last(); if ($o.length) { closeOverlay($o); } }
    });

    loadLayout();
});
</script>
<?php endif; ?>
<?php include 'admin_footer.php'; ?>
