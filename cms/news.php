<?php
require_once __DIR__.'/db.php';
require_once __DIR__.'/cache_manager.php';

/**
 * Cache for rendered news blocks keyed by parameters.
 * @var array<string, string>
 */
$cms_news_cache = [];

function cms_news_url($id, $archive = false){
    $id = (int)$id;
    return 'index.php?area=news' . ($archive ? '&archive=yes' : '') . '&id=' . $id;
}

function cms_get_news_settings()
{
    $def = [
        'articles_per_page' => 10,
        'partial_words'     => 120,
        'source'            => 'both',
        'date_format'       => 'long',
    ];

    return [
        'articles_per_page' => (int) cms_get_setting('news_articles_per_page', $def['articles_per_page']),
        'partial_words'     => (int) cms_get_setting('news_partial_words', $def['partial_words']),
        'source'            => cms_get_setting('news_source', $def['source']),
        'date_format'       => cms_get_setting('news_date_format', $def['date_format']),
    ];
}

function cms_save_news_settings($data){
    cms_set_setting('news_articles_per_page',$data['articles_per_page']);
    cms_set_setting('news_partial_words',$data['partial_words']);
    cms_set_setting('news_source',$data['source']);
    if(isset($data['date_format'])){
        cms_set_setting('news_date_format',$data['date_format']);
    }
}

/**
 * WHERE conditions for the news articles visible on $theme: published, not
 * newer than the theme's era (CDRDATE when news_cdr_date_limit is on, else
 * December 31st of the theme's year) and from the configured news source.
 * Used by the news pages.
 */
function cms_news_visible_where(string $theme, ?array $settings = null): array
{
    $settings ??= cms_get_news_settings();
    $publishCol = 'COALESCE(publish_at, publish_date)';
    $where = ["$publishCol<=UNIX_TIMESTAMP()", "(status IS NULL OR status='published' OR status='final')"];
    // By default, allow news from all years so newer themes without
    // corresponding yearly content still render articles.
    $year_only = cms_get_setting('news_year_only','0') === '1';
    if($year_only){
        // $theme already set above via cms_get_current_theme()
        if(preg_match('/^(\d{4})/', $theme, $m)){
            $where[] = 'YEAR(FROM_UNIXTIME(' . $publishCol . '))='.(int)$m[1];
        }
    }
    // Filter news by date based on CDR date limit setting
    $cdr_date_limit = cms_get_setting('news_cdr_date_limit','0') === '1';
    if($cdr_date_limit){
        // When enabled: show news up to and including CDRDATE
        $cdr_date = cms_get_setting('CDRDATE','');
        if($cdr_date !== ''){
            // CDRDATE is in m/d/Y format, convert to Unix timestamp for comparison
            $parsed_date = DateTime::createFromFormat('m/d/Y', $cdr_date);
            if($parsed_date){
                $parsed_date->setTime(23, 59, 59); // Set to end of day
                $unix_timestamp = $parsed_date->getTimestamp();
                $where[] = "$publishCol <= $unix_timestamp";
            }
        }
    } else {
        // When disabled: show news up to and including December 31st of theme's year
        // $theme already set above via cms_get_current_theme()
        if(preg_match('/^(\d{4})/', $theme, $m)){
            $theme_year = (int)$m[1];
            $end_of_year = mktime(23, 59, 59, 12, 31, $theme_year);
            $where[] = "$publishCol <= $end_of_year";
        }
    }
    if($settings['source']==='official'){
        $where[] = 'is_official=1';
    }elseif($settings['source']==='custom'){
        $where[] = 'is_official=0';
    }
    // The product list and the search field beside the 2007 news (cms_news_sidebar()).
    [$product, $term] = cms_news_filter();
    if ($product) {
        $where[] = "FIND_IN_SET($product, associated_appids)";
    }
    if ($term !== '') {
        $like = cms_get_db()->quote('%' . addcslashes($term, '%_\\') . '%');
        $where[] = "(title LIKE $like OR content LIKE $like)";
    }
    return $where;
}

/** What a visitor asked for with index.php?area=news&AppId=N or &term=...: [appid, word]. */
function cms_news_filter(): array
{
    if (($_GET['area'] ?? '') !== 'news') {
        return [0, ''];
    }
    $term = is_string($_GET['term'] ?? null) && mb_check_encoding($_GET['term'], 'UTF-8') ? trim($_GET['term']) : '';
    return [is_string($_GET['AppId'] ?? null) ? (int)$_GET['AppId'] : 0, mb_substr($term, 0, 64, 'UTF-8')];
}

function cms_render_news($type,$count=null){
    global $cms_news_cache;
    $settings = cms_get_news_settings();
    if($count===null) $count = $settings['articles_per_page'];

    $theme = cms_get_current_theme();
    $cdr_date_enabled = cms_get_setting('news_cdr_date_limit','0');
    $cdr_date_val = $cdr_date_enabled === '1' ? cms_get_setting('CDRDATE','') : '';
    $cache_key = $type.'|'.$count.'|'.$settings['source'].'|'.$theme.'|'.$cdr_date_enabled.'|'.$cdr_date_val;
    $filter = cms_news_filter();
    if ($filter[0] || $filter[1] !== '') $cache_key .= '|' . md5(json_encode($filter));
    
    // Check memory cache first (fastest - no I/O)
    if (isset($cms_news_cache[$cache_key])) {
        return $cms_news_cache[$cache_key];
    }

    // PERFORMANCE OPTIMIZATION: Skip file watching overhead
    // Previously checked modification times of news.php and db.php on every request
    // which added 20-50ms I/O overhead. News content changes are rare; use TTL only.
    $cache_manager = cms_cache_manager();

    // Try to get from cache (TTL-based only, no file watching)
    $cache_ttl = (int)cms_get_setting('news_cache_ttl', '1800');
    $html = $cache_manager->get($cache_key, 'news', $cache_ttl);
    if ($html !== null) {
        $cms_news_cache[$cache_key] = $html;
        return $html;
    }

    $db = cms_get_db();
    // MySQL/MariaDB does not allow binding parameters for the LIMIT clause in
    // some versions. Cast $count to an integer and inject it directly to avoid
    // syntax errors when executing the query.
    $limit = (int)$count;
    $publishCol = 'COALESCE(publish_at, publish_date)';
    $where = cms_news_visible_where($theme, $settings);
    $sql = "SELECT id,title,author,publish_date,content FROM news WHERE ".implode(' AND ',$where)." ORDER BY $publishCol DESC LIMIT $limit";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out = '';
    foreach ($rows as $row) {
        $title  = htmlspecialchars((string)$row['title']);
        $author = htmlspecialchars((string)$row['author']);
        $format = cms_get_setting('news_date_format', 'long');
        // publish_date is now a Unix timestamp, use it directly
        $timestamp = is_numeric($row['publish_date']) ? (int)$row['publish_date'] : strtotime($row['publish_date']);
        if ($format === 'iso') {
            $date = date('Y-m-d H:i:s', $timestamp);
        } else {
            $date = date('F j, Y, g:i a', $timestamp);
        }
        $date  = htmlspecialchars($date);
        $link   = cms_news_url($row['id']);
        $content = str_replace('\\n', '', $row['content']);
        // Replace {{ BASE }} placeholders with CMS base URL for proper linking
        $content = cms_replace_base_urls($content);
        switch($type){
            case 'full_article':
                $out .= "<p><h3><a href='$link' style='text-decoration: none; color: #BFBA50;'>$title</a></h3>";
                $out .= "<span style='font-size: 9px;'>$date &middot; $author<table width='100%' cellpadding='0' cellspacing='0'><tr><td height='1' width='100%' bgcolor='#808080'></td></tr><tr><td height='10' width='100%'></td></tr></table></span>";
                // News content is stored as trusted HTML, so output it directly
                // to allow markup like links and formatting to render correctly.
                $out .= $content;
                $out .= "<div><br>&nbsp;</div><br></p>";
                break;
            case 'news_page_2006':
                // The news column of the 2006/2007 themes, as the archived
                // index.php?area=news served it: the title is an <h1> wrapped
                // in the link (not the other way round), the byline is
                // "<date> - <author>" in an <h2>, then a rule and the article
                // body exactly as stored.
                $out .= "<a href='$link' style='text-decoration: none;'><h1 style='line-height: 15px;'>$title</h1></a>";
                $out .= "<h2>$date - $author</h2>";
                $out .= "<hr />";
                // The body belongs in a <p>: .leftCol_news p is where the theme
                // puts the article typography (Verdana 1.1em/1.4em, #C5CAB6 and
                // the 10px/20px/15px margins), so an unwrapped body inherits
                // the column default instead. The archived page wrapped it the
                // same way, block tags in the article and all.
                $out .= "<p>" . $content . "</p>";
                break;
            case 'partial_article':
                $limit = $settings['partial_words'];
                $words = preg_split('/\s+/', strip_tags($content));
                if(count($words) > $limit){
                    $excerpt = implode(' ', array_slice($words,0,$limit)).'...';
                }else{
                    $excerpt = implode(' ', $words);
                }
                $out .= "<div class='news-partial'>";
                $out .= "<h3><a href='$link'>$title</a></h3>";
                $out .= "<span class='meta'>$date &middot; $author</span>";
                $out .= "<p>$excerpt<br><a href='$link'>Continue Reading Article</a></p>";
                $out .= "</div>";
                break;
            case 'small_abstract':
                $excerpt = strip_tags($content);
                $excerpt = implode(' ', array_slice(preg_split('/\s+/', $excerpt),0,30));
                $out .= "<div class='news-small'>";
                $out .= "<h4><a href='$link'>$title</a></h4>";
                $out .= "<p>$excerpt</p>";
                $out .= "</div>";
                break;
            case 'link_only':
                $out .= "<a href='$link'>$title</a><br>";
                break;
            case 'index_summary':
                $text = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
                if(preg_match('/^(.+?[.!?])\s/', $text, $m)){
                    $summary = $m[1];
                }else{
                    $words = preg_split('/\s+/', $text);
                    $summary = implode(' ', array_slice($words, 0, 30));
                }
                $out .= "<strong><a href='$link' style='text-decoration: none;'>$title</a></strong><br>$summary<br><br>";
                break;
            case 'index_summary_date':
                $text = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
                if(preg_match('/^(.+?[.!?])\s/', $text, $m)){
                    $summary = $m[1];
                }else{
                    $words = preg_split('/\s+/', $text);
                    $summary = implode(' ', array_slice($words, 0, 30));
                }
                $date_fmt = date('m/d/y', $timestamp);
                $out .= "<strong><a href='$link' style='text-decoration: none;'>$title</a></strong><br>($date_fmt)<br>$summary<br><br>";
                break;
            case 'index_bodygreen':
                $text = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
                if(preg_match('/^(.+?[.!?])\s/', $text, $m)){
                    $summary = $m[1];
                }else{
                    $words = preg_split('/\s+/', $text);
                    $summary = implode(' ', array_slice($words, 0, 30));
                }
                $date_fmt = date('m/d/y', $timestamp);
                $out .= "<a class=\"BodyGreen\" href='$link' style='color: Black; font-weight: bold;'>$title</a><br>";
                $out .= "<sup class=\"BODYGreen\"><i>($date_fmt)</i></sup><br>";
                $out .= "<span class=\"BODYGreen\">$summary<br></span><br>";
                break;
            case 'index_2006':
                $text = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
                if(preg_match('/^(.+?[.!?])\s/', $text, $m)){
                    $summary = $m[1];
                }else{
                    $words = preg_split('/\s+/', $text);
                    $summary = implode(' ', array_slice($words, 0, 30));
                }
                $out .= "<a class='rightLink_news' href='$link'><img border='0' height='7' src='ico_arrow_yellow.gif' width='7'>$title<p>$summary</p></a>";
                break;
            case 'index_brief':
                $text = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
                $words = preg_split('/\s+/', $text);
                $words = array_slice($words, 0, 16);
                if(count($words) > 8){
                    array_splice($words, 8, 0, '<br>');
                }
                $summary = implode(' ', $words);
                $summary = str_replace(' <br>', '<br>', $summary);
                $out .= "<strong><a href='$link' style='text-decoration: none;'>$title</a></strong><br>$summary<br><br>";
                break;
        }
    }
    if($type==='index_brief'){
        $out .= "<p align=\"right\"><sub><a href=\"index.php?area=news\" style=\"text-decoration: none;\">read more &gt;</a></sub></p>";
    }
    if($type==='index_summary_date'){
        $out .= "<p align=\"righ\t\"><sub><a class=\"BodyGreen\" href=\"index.php?area=news\" style=\"color: Black; font-weight: bold;\">read more &gt;</a>&nbsp;</sub></p>";
    }
    // Store in new cache system
    $cache_manager->set($cache_key, $out, 'news');
    
    // Also store in memory cache
    $cms_news_cache[$cache_key] = $out;
    return $out;
}
?>
