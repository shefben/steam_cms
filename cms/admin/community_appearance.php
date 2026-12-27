<?php
/** How the community looks: its theme and date, settings of the themes, and the pictures of the game groups. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_appearance.php');
require_once __DIR__ . '/../community_view.php';
require_once __DIR__ . '/../admin_files.php';

$community = cms_community_db();
// These three are set together, in the pop-up of the theme.
$look = array_flip(['theme_follow_blob', 'active_theme', 'theme_manual_date']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_check_size();
    cms_community_answer(function () use ($community, $actor, $look): array {
        $kind = cms_community_post('kind');
        $id = cms_community_post_id('id');
        switch (cms_community_post('action')) {
            case 'setting':
                return cms_community_save_settings($actor, [cms_community_post('key') => cms_community_post('value')]);
            case 'look':
                return cms_community_save_settings($actor, array_intersect_key(is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [], $look));
            case 'register':
                ManageRegisterTheme($community, $actor, cms_community_post('name'), cms_community_post('directory'), cms_community_post('description'), cms_community_post('copy_of') === '' ? null : cms_community_post('copy_of'));
                return ['notice' => cms_community_text('Registered.')];
            case 'upload':
                cms_admin_picture_type($_FILES['picture'] ?? null);
                ManageAddGamePicture($community, $actor, $kind, $id, $_FILES['picture']['tmp_name']);
                return ['notice' => cms_community_text('Added.')];
            case 'order':
                ManageOrderGamePictures($community, $actor, $kind, $id, cms_community_post_ids());
                return [];
            case 'delete':
                ManageDeleteGamePicture($community, $actor, $kind, $id, cms_community_post('confirmed') === '1', cms_community_post('reason'));
                return ['notice' => cms_community_text('Deleted.')];
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

/** What decides the look now, in words. */
function community_look_text(array $state, array $names): string
{
    $shown = $state['Theme'] === null ? cms_community_text('Visitors see the theme that include/global.php of the community names.')
        : cms_community_text('Visitors see the theme %s as of %s.', $names[$state['Theme']] ?? $state['Theme'], $state['Date']);
    if ($state['Follows'] && $state['BlobDate'] !== null) {
        return cms_community_text('The site follows the emulator, whose blob is from %s.', $state['BlobDate']) . ' ' . $shown . ' ' . cms_community_text('Picking a theme or date by hand has no effect until this is changed.');
    }
    return cms_community_text($state['Follows'] ? 'The site should follow the emulator, but no blob was found. Until there is one, the theme picked by hand counts.' : 'Theme and date are picked by hand. The site does not follow the emulator.') . ' ' . $shown;
}

/** The themes with their pictures, and the state above them. */
function community_themes(array $state, array $themes): string
{
    $html = '<p id="lookState"><strong>' . htmlspecialchars(community_look_text($state, array_column($themes, 'Name', 'Directory'))) . '</strong></p><div class="cms-community-themes">';
    foreach ($themes as $theme) {
        $shown = $theme['Directory'] === $state['Theme'];
        $html .= '<div class="cms-community-theme' . ($shown ? ' cms-community-shown' : '') . '"><img alt="" loading="lazy" src="' . htmlspecialchars(cms_community_url($theme['Picture'])) . '"><strong>' . htmlspecialchars($theme['Name']) . '</strong>'
            . ($shown ? cms_community_badge(cms_community_text('In use'), 'green') : '') . ($theme['Directory'] === $state['Picked'] ? cms_community_badge(cms_community_text('Picked by hand'), $state['Follows'] ? 'grey' : 'green') : '')
            . ($theme['Usable'] ? '' : cms_community_badge(cms_community_text('Files are missing'), 'red'))
            . '<p>' . htmlspecialchars($theme['Directory']) . ', ' . cms_community_html('%s to %s', $theme['From'], $theme['To']) . '</p><p>' . htmlspecialchars($theme['Description']) . '</p>'
            . ($theme['Usable'] ? '<button type="button" class="lookBtn btn btn-small" data-theme="' . htmlspecialchars($theme['Directory']) . '">' . cms_community_html('Pick this theme') . '</button>' : '') . '</div>';
    }
    return $html . '</div>';
}

/** What a new theme can be made a copy of. */
function community_theme_copies(array $themes): string
{
    $html = '<option value="">' . cms_community_html('None: the folder is there already') . '</option>';
    foreach ($themes as $theme) {
        if ($theme['Usable']) $html .= '<option value="' . htmlspecialchars($theme['Directory']) . '">' . htmlspecialchars($theme['Name']) . '</option>';
    }
    return $html;
}

/** The pictures of one kind of a group, in their order. */
function community_group_pictures(string $kind, int $groupId, array $pictures): string
{
    $title = $kind === 'art' ? 'Game art' : 'Avatars';
    $html = '<h4>' . cms_community_html($title) . ' (' . count($pictures) . ')</h4><button type="button" class="uploadBtn" data-kind="' . $kind . '" data-group="' . $groupId . '">' . cms_community_html($kind === 'art' ? 'Upload game art' : 'Upload an avatar') . '</button>';
    if (!$pictures) {
        return $html . '<p>' . cms_community_html('None so far.') . '</p>';
    }
    $html .= '<ul class="cms-community-order' . ($kind === 'art' ? ' cms-community-art' : '') . '" data-kind="' . $kind . '" data-group="' . $groupId . '">';
    foreach ($pictures as $i => $picture) {
        $html .= '<li data-id="' . (int)$picture['ID'] . '"><img loading="lazy" alt="' . cms_community_html('Picture %s', $i + 1) . '" src="' . htmlspecialchars(cms_community_url($picture['Thumbnail'])) . '">'
            . cms_community_ask_button(cms_community_text('Delete'), ['action' => 'delete', 'kind' => $kind, 'id' => (int)$picture['ID']], ['title' => cms_community_text('Delete picture %s', $i + 1),
                'text' => cms_community_text($kind === 'art' ? 'The group no longer shows it. Its files are deleted too, unless another group shows the same picture.' : 'Members can no longer choose it. Who has it as their avatar keeps it.'),
                'warning' => cms_community_text('This is final.'), 'confirm' => cms_community_text('Yes, delete it for good'), 'button' => cms_community_text('Delete')]) . '</li>';
    }
    return $html . '</ul>';
}

if (isset($_GET['ajax']) && isset($_GET['group'])) {
    header('Content-Type: application/json');
    $id = is_string($_GET['group']) ? (int)$_GET['group'] : 0;
    try {
        $group = ManageGetPictureGroup($community, $actor, $id);
        $details = '<p>' . cms_community_html('Drag the pictures into the order in which the group shows them.') . '</p>';
        foreach (['avatar', 'art'] as $kind) {
            $details .= community_group_pictures($kind, $id, ManageListGamePictures($community, $actor, $kind, $id));
        }
        $answer = ['ok' => true, 'name' => cms_community_text('Pictures of %s', $group['Name']), 'details' => $details];
    } catch (ManageError $e) {
        http_response_code(400);
        $answer = ['ok' => false, 'message' => cms_community_text($e->getMessage())];
    }
    echo json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$settings = array_filter(ManageGetSettings($community, $actor), fn(array $setting): bool => $setting['permission'] === 'community_appearance');
$others = array_diff_key($settings, $look);
cms_community_setting_request($others);

if (isset($_GET['ajax']) && isset($_GET['themes'])) {
    $themes = ManageListThemes($community, $actor);
    $usable = array_column(array_filter($themes, fn(array $theme): bool => $theme['Usable']), null, 'Directory');
    header('Content-Type: application/json');
    echo json_encode(['themes' => community_themes(ManageThemeState($community, $actor), $themes), 'settings' => cms_community_setting_rows($others), 'copies' => community_theme_copies($themes),
        'fields' => cms_community_select('theme_follow_blob', cms_community_html('What decides theme and date'), (string)$settings['theme_follow_blob']['value'], ['1' => cms_community_text('The blob that the emulator serves'), '0' => cms_community_text('Theme and date picked here')])
            . cms_community_select('active_theme', cms_community_html('Theme'), (string)$settings['active_theme']['value'], array_column($usable, 'Name', 'Directory'))
            . '<label>' . cms_community_html('Date that is shown (empty: the last day of the theme)') . ' <input type="date" name="theme_manual_date" value="' . htmlspecialchars((string)$settings['theme_manual_date']['value']) . '"></label>',
        'usable' => array_map(fn(array $theme): array => ['name' => $theme['Name'], 'from' => $theme['From'], 'to' => $theme['To'], 'picture' => cms_community_url($theme['Picture'])], $usable)], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ------------------------------------------------------------------- the game groups
$search = is_string($_GET['q'] ?? null) ? trim(mb_scrub($_GET['q'], 'UTF-8')) : '';
try {
    $found = ManageFindPictureGroups($community, $actor, $search, (int)($_GET['page'] ?? 1));
    $empty = cms_community_html('No group found.');
} catch (ManageError $e) {
    $found = ['groups' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $empty = cms_community_html($e->getMessage());
}
$tbodyHtml = $found['groups'] ? '' : "<tr><td colspan=\"5\">$empty</td></tr>";
foreach ($found['groups'] as $group) {
    $id = (int)$group['GroupID'];
    $tbodyHtml .= '<tr><td><a href="?group=' . $id . '" class="openBtn" data-id="' . $id . '">' . htmlspecialchars((string)$group['Name']) . '</a></td><td class="actions"><button type="button" class="openBtn btn btn-small" data-id="' . $id . '">' . cms_community_html('Open') . '</button></td><td>'
        . ((int)$group['GameAppID'] ? htmlspecialchars(($group['GameName'] ?? cms_community_text('Unknown game')) . ' (' . (int)$group['GameAppID'] . ')') : cms_community_html('None')) . '</td><td>' . (int)$group['Avatars'] . '</td><td>' . (int)$group['Art'] . '</td></tr>';
}
$paginationHtml = cms_admin_pagination($found['page'], $found['pages'], $search !== '' ? ['q' => $search] : []);
$totalText = cms_community_text('Groups: %s', $found['total']);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$themes = ManageListThemes($community, $actor);
require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Themes & Game Art'); ?></h2>
<p id="pageMessage" role="alert"></p>
<h3><?php echo cms_community_html('Theme'); ?></h3>
<div id="themes"><?php echo community_themes(ManageThemeState($community, $actor), $themes); ?></div>
<p class="cms-community-about"><?php echo cms_community_html('The date also decides which parts of the site there are, and the picture on its front page: it is always the one that Steam showed on that day.'), ' ', cms_community_html('The pictures above stand for the period of a theme (its last day), not for its style: two themes of one period look alike here.'); ?></p>
<p><button type="button" class="lookBtn btn btn-primary"><?php echo cms_community_html('Change theme and date'); ?></button> <button type="button" id="registerBtn" class="btn"><?php echo cms_community_html('Register a theme'); ?></button></p>
<h3><?php echo cms_community_html('Settings of the themes'); ?></h3>
<?php echo cms_community_settings($others); ?>
<h3><?php echo cms_community_html('Pictures of the game groups'); ?></h3>
<p class="cms-community-about"><?php echo cms_community_html('Avatars that members can choose, and game art, for each official group.'); ?></p>
<form method="get" id="search-form" class="cms-community-filter">
    <label><?php echo cms_community_html('Group, game or number'); ?> <input type="text" name="q" id="search-box" maxlength="255" value="<?php echo htmlspecialchars($search); ?>"></label>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Search'); ?></button>
</form>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['Group', 'Actions', 'Game', 'Avatars', 'Game art'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="groups-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml; ?>
</div>
<?php
echo cms_community_details_popup('picturesPopup');
echo cms_community_form_popup('lookPopup', 'Theme and date', '<div id="lookPicture"></div><div id="lookFields"></div><p id="lookNote" class="cms-community-careful">' . cms_community_html('While the site follows the emulator, the theme and the date picked here have no effect.') . '</p><p id="lookRange"></p>', 'Save');
echo cms_community_form_popup('registerPopup', 'Register a theme', '<input type="hidden" name="action" value="register"><label>' . cms_community_html('Name') . ' <input type="text" name="name" maxlength="100" required></label><label>'
    . cms_community_html('Folder below assets/community/public/css') . ' <input type="text" name="directory" maxlength="100" pattern="[A-Za-z0-9_\-]+" required></label>' . cms_community_textarea('description', cms_community_html('Description'), '')
    . '<label>' . cms_community_html('Make the folder as a copy of') . " <select name=\"copy_of\" id=\"registerCopies\">" . community_theme_copies($themes) . '</select></label><p>'
    . cms_community_html('Only the styles are copied. Pictures of the theme have to be put into assets/community/public/images, in a folder of the same name. A theme with 2007 or 2011 in the name of its folder belongs to that time, all others to 2008 to 2010.') . '</p>', 'Register', false);
echo cms_community_form_popup('uploadPopup', 'Upload a picture', '<input type="hidden" name="action" value="upload"><input type="hidden" name="kind"><input type="hidden" name="id">' . cms_community_file_input('Picture (JPEG, PNG, GIF or WebP, at most 10 MB)', true)
    . '<div id="uploadPreview"></div><p id="uploadNote"></p>', 'Upload', false);
?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_appearance.php', $body=$('#groups-body'), $message=$('#pageMessage');
    var text=<?php echo json_encode(['range' => cms_community_text('%1 covers %2 to %3.'), 'art' => cms_community_text('Upload game art'), 'avatar' => cms_community_text('Upload an avatar'),
        'artNote' => cms_community_text('It keeps its size; a small one is made for the overview.'), 'avatarNote' => cms_community_text('It is made square, 184 pixels wide. A square picture keeps its shape.')], JSON_HEX_TAG); ?>;

    // ---- theme, date and the other settings
    function themes(done){
        $.get(url,{ajax:1,themes:1},null,'json').done(function(res){ $('#themes').html(res.themes); $('#settings-body').html(res.settings); $(register.form.copy_of).html(res.copies); if(done) done(res); }).fail(function(){ location.reload(); });
    }
    function saved(res){ themes(); $message.text(res.notice||''); }
    communitySettings(url,csrf,saved);
    var usable={}, look=communityForm('lookPopup',url,csrf,saved,function(form){ return $.extend({action:'look',reason:form.reason.value},communityChanged($('#lookFields'))); });
    var $fields=look.$.find('#lookFields'), field=function(name){ return $fields.find('[name='+name+']'); };
    function show(){
        var theme=usable[field('active_theme').val()], $date=field('theme_manual_date');
        look.$.find('#lookNote').toggle(field('theme_follow_blob').val()==='1');
        look.$.find('#lookPicture').empty();
        look.$.find('#lookRange').text('');
        if(!theme) return;
        look.$.find('#lookPicture').append($('<img alt="">').attr('src',theme.picture));
        look.$.find('#lookRange').text(text.range.replace('%1',function(){ return theme.name; }).replace('%2',theme.from).replace('%3',theme.to));
        $date.attr({min:theme.from,max:theme.to});
        if($date.val()&&($date.val()<theme.from||$date.val()>theme.to)) $date.val('');
    }
    $fields.on('change','select',show);
    $(document).on('click','.lookBtn',function(){
        var theme=$(this).data('theme');
        $message.text('');
        themes(function(res){
            usable=res.usable;
            $fields.html(res.fields);
            if(theme) field('active_theme').val(theme);
            look.form.reason.value='';
            show();
            look.open();
        });
    });
    var register=communityForm('registerPopup',url,csrf,saved);
    $('#registerBtn').on('click',function(){ register.form.reset(); register.open(); });

    // ---- pictures of the game groups
    var table=adminTable(url,$body,function(){ return {q:$('#search-box').val()}; });
    table.page=<?php echo (int)$found['page']; ?>;
    table.loaded=function(res){ $('#total').text(res.total); };
    $('#search-box').on('input',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });

    var details=communityDetails('picturesPopup',url), $list=details.popup.$.find('.cms-community-details');
    $body.on('click','.openBtn',function(e){ e.preventDefault(); details.open({group:$(this).data('id')}); });
<?php if (is_string($_GET['group'] ?? null) && ctype_digit($_GET['group'])) : ?>
    details.open({group:<?php echo (int)$_GET['group']; ?>});
<?php endif; ?>
    // Each time the pop-up is filled anew.
    new MutationObserver(function(){
        $list.find('.cms-community-order').each(function(){
            if($(this).data('sorted')) return;
            $(this).data('sorted',true);
            communityOrder(this,null,url,csrf,{action:'order',kind:$(this).data('kind'),id:$(this).data('group')},details.$said,details.reload);
        });
    }).observe($list[0],{childList:true});
    function changed(res){ details.reload(); table.load(table.page); communitySay((res&&res.notice)||''); }
    communityAsk(url,csrf,changed);

    var upload=communityForm('uploadPopup',url,csrf,changed,function(form){ return new FormData(form); }), preview=null, $preview=upload.$.find('#uploadPreview');
    function clear(){ if(preview) URL.revokeObjectURL(preview); preview=null; $preview.empty(); }
    $list.on('click','.uploadBtn',function(){
        var kind=$(this).data('kind');
        upload.form.reset();
        clear();
        upload.form.kind.value=kind;
        upload.form.id.value=$(this).data('group');
        upload.$.find('h3').text(text[kind]);
        upload.$.find('#uploadNote').text(text[kind+'Note']);
        upload.open();
    });
    $(upload.form.picture).on('change',function(){
        clear();
        if(!this.files.length) return;
        preview=URL.createObjectURL(this.files[0]);
        $('<img alt="">').attr('src',preview).appendTo($preview);
    });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
