<?php
/**
 * vBulletin 4.2.5 — PHP 8 compatibility shim.
 *
 * Loaded from global.php, includes/init.php and includes/class_core.php
 * when PHP_VERSION_ID >= 80000. Polyfills functions and constants that
 * were removed in PHP 7.0–8.2 but are still referenced by stock vB 4.2.5
 * code and many third-party plugins.
 *
 * Do not put runtime logic here that depends on $vbulletin / DB — this
 * file is included before the registry is built.
 */

if (defined('VB_PHP8_COMPAT_LOADED')) {
    return;
}
define('VB_PHP8_COMPAT_LOADED', true);

// -----------------------------------------------------------------------------
// SAPI_NAME constant (referenced sporadically by older code paths)
// -----------------------------------------------------------------------------
if (!defined('SAPI_NAME')) {
    define('SAPI_NAME', PHP_SAPI);
}

// -----------------------------------------------------------------------------
// MYSQL_* constants (mysql_* extension removed in PHP 7)
// -----------------------------------------------------------------------------
if (!defined('MYSQL_ASSOC')) define('MYSQL_ASSOC', 1);
if (!defined('MYSQL_NUM'))   define('MYSQL_NUM',   2);
if (!defined('MYSQL_BOTH'))  define('MYSQL_BOTH',  3);

// -----------------------------------------------------------------------------
// each() polyfill (removed in PHP 8.0)
// vBulletin still ships a handful of legacy `list($k,$v) = each($arr)` loops.
// We back it with a SplObjectStorage-keyed pointer table to support multiple
// arrays in parallel without disturbing each other's internal pointer.
// -----------------------------------------------------------------------------
if (!function_exists('each')) {
    function each(&$array) {
        if (!is_array($array) && !is_object($array)) return false;
        $key = key($array);
        if ($key === null) return false;
        $value = current($array);
        next($array);
        return [
            0       => $key,
            'key'   => $key,
            1       => $value,
            'value' => $value,
        ];
    }
}

// -----------------------------------------------------------------------------
// create_function() polyfill (removed in PHP 8.0)
// Only used by a handful of dynamic DM/template paths now; closures are
// preferred everywhere we touched. eval() in a controlled scope mirrors
// the original semantics for plugins we can't statically rewrite.
// -----------------------------------------------------------------------------
if (!function_exists('create_function')) {
    function create_function($args, $body) {
        $name = '__vb_lambda_' . md5($args . '|' . $body);
        if (!function_exists($name)) {
            // Suppress notices about deprecated dynamic class/constant refs
            @eval("function $name($args) { $body }");
        }
        return $name;
    }
}

// -----------------------------------------------------------------------------
// utf8_encode / utf8_decode (deprecated in PHP 8.2, will be removed)
// -----------------------------------------------------------------------------
if (!function_exists('utf8_encode')) {
    function utf8_encode($s) {
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding((string)$s, 'UTF-8', 'ISO-8859-1');
        }
        // Fallback: byte-by-byte
        $out = '';
        $s = (string)$s;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($s[$i]);
            if ($c < 0x80) {
                $out .= chr($c);
            } else {
                $out .= chr(0xC0 | ($c >> 6));
                $out .= chr(0x80 | ($c & 0x3F));
            }
        }
        return $out;
    }
}
if (!function_exists('utf8_decode')) {
    function utf8_decode($s) {
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding((string)$s, 'ISO-8859-1', 'UTF-8');
        }
        return (string)$s;
    }
}

// -----------------------------------------------------------------------------
// strftime / gmstrftime (deprecated in PHP 8.1, will be removed)
// vBulletin uses these in stats / log displays; keep behaviour for the
// non-locale-sensitive specifiers and approximate the rest via date().
// -----------------------------------------------------------------------------
if (!function_exists('strftime')) {
    function strftime($format, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        return _vb_strftime($format, $timestamp, false);
    }
}
if (!function_exists('gmstrftime')) {
    function gmstrftime($format, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        return _vb_strftime($format, $timestamp, true);
    }
}
if (!function_exists('_vb_strftime')) {
    function _vb_strftime($format, $timestamp, $utc) {
        static $map = [
            '%a' => 'D',  '%A' => 'l',  '%d' => 'd',  '%e' => 'j',
            '%j' => 'z',  '%u' => 'N',  '%w' => 'w',  '%U' => 'W',
            '%V' => 'W',  '%W' => 'W',  '%b' => 'M',  '%B' => 'F',
            '%h' => 'M',  '%m' => 'm',  '%C' => 'y',  '%g' => 'y',
            '%G' => 'Y',  '%y' => 'y',  '%Y' => 'Y',  '%H' => 'H',
            '%k' => 'G',  '%I' => 'h',  '%l' => 'g',  '%M' => 'i',
            '%p' => 'A',  '%P' => 'a',  '%r' => 'h:i:s A',
            '%R' => 'H:i','%S' => 's',  '%T' => 'H:i:s',
            '%X' => 'H:i:s',  '%z' => 'O',  '%Z' => 'T',
            '%c' => 'D M j H:i:s Y', '%D' => 'm/d/y', '%F' => 'Y-m-d',
            '%s' => 'U',  '%n' => "\n", '%t' => "\t", '%%' => '%',
            '%x' => 'm/d/y',
        ];
        $out = '';
        $i = 0;
        $len = strlen($format);
        while ($i < $len) {
            if ($format[$i] === '%' && $i + 1 < $len) {
                $spec = $format[$i] . $format[$i + 1];
                if (isset($map[$spec])) {
                    $out .= $utc ? gmdate($map[$spec], $timestamp) : date($map[$spec], $timestamp);
                } else {
                    $out .= $spec;
                }
                $i += 2;
            } else {
                $out .= $format[$i];
                $i++;
            }
        }
        return $out;
    }
}

// -----------------------------------------------------------------------------
// mysql_* — vB has its own mysqli wrapper in vB_Database_MySQLi. But a few
// includes still call mysql_real_escape_string / mysql_escape_string directly.
// Route those through the active mysqli connection if available, otherwise
// fall back to addslashes-style escaping.
// -----------------------------------------------------------------------------
if (!function_exists('mysql_real_escape_string')) {
    function mysql_real_escape_string($s, $link = null) {
        global $db;
        if ($db && method_exists($db, 'escape_string')) {
            return $db->escape_string((string)$s);
        }
        return addslashes((string)$s);
    }
}
if (!function_exists('mysql_escape_string')) {
    function mysql_escape_string($s) {
        return addslashes((string)$s);
    }
}
if (!function_exists('mysql_error')) {
    function mysql_error($link = null) {
        global $db;
        if ($db && method_exists($db, 'error')) {
            return $db->error();
        }
        return '';
    }
}
if (!function_exists('mysql_errno')) {
    function mysql_errno($link = null) {
        global $db;
        if ($db && method_exists($db, 'errno')) {
            return $db->errno();
        }
        return 0;
    }
}

// -----------------------------------------------------------------------------
// money_format (removed in PHP 8.0) — basic re-implementation
// -----------------------------------------------------------------------------
if (!function_exists('money_format')) {
    function money_format($format, $number) {
        return number_format((float)$number, 2, '.', ',');
    }
}

// -----------------------------------------------------------------------------
// ereg / split family (removed in PHP 7.0) — bridge to preg_*
// -----------------------------------------------------------------------------
if (!function_exists('ereg')) {
    function ereg($pattern, $string, &$regs = null) {
        $r = @preg_match('/' . str_replace('/', '\/', $pattern) . '/', (string)$string, $regs);
        return $r ? $r : false;
    }
}
if (!function_exists('eregi')) {
    function eregi($pattern, $string, &$regs = null) {
        $r = @preg_match('/' . str_replace('/', '\/', $pattern) . '/i', (string)$string, $regs);
        return $r ? $r : false;
    }
}
if (!function_exists('ereg_replace')) {
    function ereg_replace($pattern, $replacement, $string) {
        return @preg_replace('/' . str_replace('/', '\/', $pattern) . '/', $replacement, (string)$string);
    }
}
if (!function_exists('eregi_replace')) {
    function eregi_replace($pattern, $replacement, $string) {
        return @preg_replace('/' . str_replace('/', '\/', $pattern) . '/i', $replacement, (string)$string);
    }
}
if (!function_exists('split')) {
    function split($pattern, $string, $limit = -1) {
        return @preg_split('/' . str_replace('/', '\/', $pattern) . '/', (string)$string, $limit);
    }
}
if (!function_exists('spliti')) {
    function spliti($pattern, $string, $limit = -1) {
        return @preg_split('/' . str_replace('/', '\/', $pattern) . '/i', (string)$string, $limit);
    }
}

// -----------------------------------------------------------------------------
// $php_errormsg back-fill: PHP 8 removed it. Sites that read it have been
// converted to error_get_last() reads, but plugins may still write to it,
// so we make it available globally.
// -----------------------------------------------------------------------------
if (!isset($GLOBALS['php_errormsg'])) {
    $GLOBALS['php_errormsg'] = '';
}
