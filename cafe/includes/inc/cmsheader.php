<?php
/**
 * Bridge from the standalone cafe app to the CMS theme header.
 *
 * Every cafe page used to carry its own copy of the 2006 global navigation
 * bar, hard-coded, with absolute links to the live steampowered.com. Those
 * links led off the emulator, and because the markup sat in the page there was
 * no way for it to follow the active theme -- switching the CMS to 2004 or to
 * 2008 left the cafe on the 2006 bar for ever.
 *
 * The CMS builds its header from the theme_headers table and exposes it to
 * templates as the Twig header() function, backed by cms_render_header() for
 * every theme (2008+ themes shape it with a layouts/partials/header.twig).
 * A cafe page therefore shows the same bar as the rest of the site and tracks
 * the theme setting with it.
 */

/**
 * Filesystem path of the CMS root (the folder holding cms/ and themes/).
 *
 * includes/inc/cmsheader.php -> includes/inc -> includes -> cafe -> CMS root
 */
function cafe_cms_root_dir()
{
	return dirname( dirname( dirname( dirname( __FILE__ ) ) ) );
}

/**
 * URL path of the CMS root, worked out without the CMS being loaded.
 *
 * Used by the fallback bar, which has to produce working links precisely when
 * the CMS could not be reached to ask it for cms_root_path(). Pages live both
 * in cafe/ and in cafe/secure/, so the cafe folder is cut off the script path
 * rather than a fixed number of levels.
 */
function cafe_site_root_url()
{
	$script = isset( $_SERVER[ 'SCRIPT_NAME' ] ) ? (string)$_SERVER[ 'SCRIPT_NAME' ] : "";
	$pos    = stripos( $script, '/cafe/' );
	if ( $pos !== false )
	{
		return substr( $script, 0, $pos );
	}
	$dir = rtrim( str_replace( '\\', '/', dirname( $script ) ), '/' );
	return $dir === '/' ? "" : $dir;
}

/**
 * Stylesheets a theme needs for its header markup to be styled at all.
 *
 * cms_render_header() links its own navbar.css for the classic bar, but the
 * 2008+ header partials return bare markup -- those layouts load header.css
 * themselves. A cafe page
 * loads only the cafe stylesheets, so the links have to come along with the
 * markup or the v4 bar arrives unstyled.
 */
function cafe_cms_theme_stylesheets( $theme )
{
	$out  = "";
	$root = cafe_cms_root_dir();
	$url  = function_exists( 'cms_root_path' ) ? cms_root_path() : cafe_site_root_url();
	foreach ( array( 'styles_global.css', 'header.css' ) as $css )
	{
		$rel = "themes/$theme/css/$css";
		if ( is_file( "$root/$rel" ) )
		{
			$out .= '<link rel="stylesheet" type="text/css" href="' . htmlspecialchars( "$url/$rel" ) . '">';
		}
	}
	if ( $out === "" )
	{
		$out = cafe_cms_v5_header_css( $theme, $root, $url );
	}
	return $out;
}

/**
 * Header rules of a v5 (2010+) theme, lifted out of its store stylesheet.
 *
 * Those themes keep the global header's styling inside styles_storev5.css
 * next to the rules for the whole store page -- body background, fonts, link
 * colours. Linking the file from a cafe page would restyle the cafe itself,
 * and linking nothing left the v5 bar unstyled. Only the rules whose every
 * selector targets the header are kept, with their url()s anchored at the
 * theme's css folder since the rules now live inline in the page.
 */
function cafe_cms_v5_header_css( $theme, $root, $url )
{
	$rel  = "themes/$theme/css/styles_storev5.css";
	$file = "$root/$rel";
	if ( !is_file( $file ) )
	{
		return "";
	}
	$css = preg_replace( '~/\*.*?\*/~s', '', (string)file_get_contents( $file ) );
	$header_part = '~#global_header|\.header_installsteam|#global_action|\.global_action|#language_pulldown|#language_dropdown|#logo_holder~';
	$kept = "";
	if ( preg_match_all( '~([^{}@]+)\{([^{}]*)\}~', $css, $rules, PREG_SET_ORDER ) )
	{
		foreach ( $rules as $rule )
		{
			$selectors = array_filter( array_map( 'trim', explode( ',', $rule[1] ) ), 'strlen' );
			if ( !$selectors )
			{
				continue;
			}
			$all_header = true;
			foreach ( $selectors as $sel )
			{
				if ( !preg_match( $header_part, $sel ) )
				{
					$all_header = false;
					break;
				}
			}
			if ( $all_header )
			{
				$kept .= implode( ', ', $selectors ) . ' {' . $rule[2] . "}\n";
			}
		}
	}
	if ( $kept === "" )
	{
		return "";
	}
	$base = $url . '/' . dirname( $rel ) . '/';
	$kept = preg_replace_callback(
		'~url\(\s*([\'"]?)(?![a-z][a-z0-9+.-]*:|/)([^\'")]+?)\1\s*\)~i',
		function ( $m ) use ( $base ) {
			return "url('" . $base . trim( $m[2] ) . "')";
		},
		$kept
	);
	return "<style type=\"text/css\">\n" . $kept . "</style>\n";
}

/**
 * The period navigation bar, pointed at this install instead of the live site.
 *
 * Only reached when the CMS cannot be loaded (no cms/ folder, database down).
 * A cafe page without any navigation is a dead end, so the bar is kept rather
 * than returning nothing, with the links rewritten to local CMS routes.
 */
function cafe_fallback_header_html()
{
	$root = cafe_site_root_url();
	$cafe = $root . '/cafe/index.php?area=cafe/cafeHome';
	$items = array(
		'GAMES'         => $root . '/index.php?area=store',
		'NEWS'          => $root . '/index.php?area=news',
		'GET STEAM NOW' => $root . '/index.php?area=getsteamnow',
		'CYBER CAF&Eacute;S' => $cafe,
		'SUPPORT'       => $root . '/index.php?area=support',
		'FORUMS'        => $root . '/index.php?area=forums',
		'STATUS'        => $root . '/index.php?area=status',
	);
	$out = '<div class="header">' . "\n" . '<div class="globalHeadBar" align="center">' . "\n";
	foreach ( $items as $label => $href )
	{
		$out .= '<div class="globalNavItem"><a href="' . htmlspecialchars( $href ) . '">'
			. '<span class="globalNavLink">' . $label . '</span></a></div>' . "\n";
	}
	$out .= '</div>' . "\n" . '</div>' . "\n";
	return $out;
}

/**
 * Text of a visitor or a cafe for HTML, attributes and the pages' %placeholders%.
 *
 * All characters are written as numbers: the pages change the case of names, which
 * would spoil &quot;, and preg_replace() gives $ and \\ in a replacement a meaning.
 */
function cafe_html( $text )
{
	return is_scalar( $text ) ? strtr( (string)$text, array( '&' => '&#38;', '<' => '&#60;', '>' => '&#62;',
		'"' => '&#34;', "'" => '&#39;', '$' => '&#36;', '\\' => '&#92;', '%' => '&#37;' ) ) : '';
}

/** A cafe's own address for a link: web addresses only, no javascript: and the like. */
function cafe_link( $url )
{
	$url = is_string( $url ) ? trim( $url ) : '';
	if ( preg_match( '~^[a-z0-9-]+(?:\.[a-z0-9-]+)*:\d{1,5}(?:[/?#]|$)~i', $url ) )
	{
		return 'http://' . $url;	// example.com:8080 has no scheme but a port
	}
	return preg_match( '~^(?:https?://|[^:]*$)~i', $url ) ? $url : '';
}

/**
 * Header markup for the active theme. Computed once per request.
 */
function cafe_cms_header_html()
{
	static $html = null;
	if ( $html !== null )
	{
		return $html;
	}

	if ( !function_exists( 'cms_get_setting' ) || !function_exists( 'cms_render_header' ) )
	{
		return $html = cafe_fallback_header_html();
	}

	try
	{
		// Read the setting rather than calling cms_get_current_theme(), which
		// prefers $GLOBALS['cms_current_theme']. cafe/index.php runs
		// extract($_REQUEST) at global scope to emulate register_globals, so
		// that global is writable from the query string; the theme name reaches
		// is_file() and an href, so it is taken from the database and checked
		// against a real theme folder before use.
		$theme = (string)cms_get_setting( 'theme', '2004' );
		if ( !preg_match( '/^[A-Za-z0-9_]+$/', $theme )
			|| !is_dir( cafe_cms_root_dir() . "/themes/$theme" ) )
		{
			$theme = '2004';
		}

		// 2008+ themes render their archived header from a theme partial and
		// leave the stylesheet to the page, so bring it along.
		cms_require_template_engine();
		$html = cms_render_header( $theme, true );
		// The header is written for pages in the site root: the classic bar
		// links its stylesheet as "./includes/css/navbar.css" and some theme
		// buttons are relative ("support/supportindex.html" in 2003_v1). Cafe
		// pages are not run through the CMS template engine and sit one folder
		// down, so those resolved under cafe/ -- the bar lost its style and the
		// links 404ed. Anchor every root-relative URL at the CMS root; query-only
		// ("?l=german"), fragment, absolute and scheme URLs are left alone.
		$root_url = function_exists( 'cms_root_path' ) ? cms_root_path() : cafe_site_root_url();
		$html = preg_replace_callback(
			'~\b(href|src)=(["\'])(?![a-z][a-z0-9+.-]*:|/|\?|#)(?:\./)?([^"\']*)\2~i',
			function ( $m ) use ( $root_url ) {
				return $m[1] . '=' . $m[2] . $root_url . '/' . $m[3] . $m[2];
			},
			$html
		);
		if ( (int)substr( $theme, 0, 4 ) >= 2008 )
		{
			$html = cafe_cms_theme_stylesheets( $theme ) . $html;
		}
	}
	catch ( Throwable $e )
	{
		// Logged rather than swallowed: the fallback bar looks close enough to
		// the real one that a broken CMS connection would otherwise go unnoticed.
		error_log( 'cafe theme header unavailable: ' . $e->getMessage()
			. ' in ' . $e->getFile() . ':' . $e->getLine() );
		$html = cafe_fallback_header_html();
	}

	if ( trim( (string)$html ) === "" )
	{
		$html = cafe_fallback_header_html();
	}
	return $html;
}

// The CMS is loaded here, at file scope, and deliberately not from inside
// cafe_cms_header_html(): cms/db.php creates globals such as
// $cms_settings_cache at its own top level, and a require from inside a
// function makes those function-local, which left cms_get_setting() reading a
// null settings cache and every cafe page falling back to the static bar.
$cafe_cms_bootstrap = cafe_cms_root_dir() . '/cms/bootstrap.php';
if ( is_file( $cafe_cms_bootstrap ) )
{
	try
	{
		require_once $cafe_cms_bootstrap;
	}
	catch ( Throwable $cafe_cms_error )
	{
		error_log( 'cafe could not load the CMS: ' . $cafe_cms_error->getMessage() );
		unset( $cafe_cms_error );
	}
}
unset( $cafe_cms_bootstrap );

// Valve's contact addresses in the cafe pages -> the ones entered at installation.
if ( function_exists( 'cms_get_setting' ) && is_file( cafe_cms_root_dir() . '/cms/contact_emails.php' ) )
{
	require_once cafe_cms_root_dir() . '/cms/contact_emails.php';
	ob_start( function( $html ) { return cms_contact_replace( $html ); } );
}

// cms/db.php ends with error_reporting(E_ALL) for the CMS's own code. The cafe
// pages were written against PHP 4 and rely on the mask cafe/index.php sets --
// without this, loading the CMS put 29 "Undefined variable" warnings per
// request back into the Apache log.
error_reporting( E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED );
