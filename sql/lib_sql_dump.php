<?php
/**
 * Shared by install.php and the standalone sql/ seeders (sql/install_store_cms.php).
 */

if (!function_exists("install_run_sql_dump")) {
/**
 * Load a large generated SQL dump statement by statement, streaming it.
 *
 * For the store archive dumps under tools/storefront_grabber/parsed_store_pages
 * (60+ MB, ~280k statements). run_sql_file() is unsuitable for them: it
 * rewrites any quoted value that looks like a date (normalizeSqlDates) and its
 * splitter counts BEGIN/END words, which appear in game descriptions. Here a
 * statement ends at a ';' that closes a line outside a quoted string; quotes
 * and backslash escapes are tracked across lines, "--" comment lines outside a
 * string are skipped, and statements are committed in batches.
 *
 * @return int number of statements executed
 */
function install_run_sql_dump(PDO $pdo, string $file): int
{
    $fh = fopen($file, 'rb');
    if ($fh === false) {
        throw new RuntimeException("Cannot open $file");
    }
    $buffer = '';
    $inString = false;
    $quote = '';
    $count = 0;
    $pdo->beginTransaction();
    try {
        while (($line = fgets($fh)) !== false) {
            if (!$inString && $buffer === '') {
                $t = ltrim($line);
                if ($t === '' || str_starts_with($t, '--')) {
                    continue;
                }
            }
            // Walk only the quote and backslash characters of the line.
            $len = strlen($line);
            $i = 0;
            while (($i += strcspn($line, $inString ? $quote . '\\' : "'\"", $i)) < $len) {
                $ch = $line[$i];
                if ($ch === '\\') {
                    $i += 2;            // skip the escaped character
                    continue;
                }
                if ($inString) {
                    $inString = false;  // '' inside a string re-opens on the next char
                } else {
                    $inString = true;
                    $quote = $ch;
                }
                $i++;
            }
            $buffer .= $line;
            if (!$inString && str_ends_with(rtrim($line), ';')) {
                $stmt = trim($buffer);
                $buffer = '';
                $pdo->exec(substr($stmt, 0, -1));
                if (++$count % 2000 === 0 && $pdo->inTransaction()) {
                    $pdo->commit();
                    $pdo->beginTransaction();
                }
                // DDL commits implicitly; reopen so later batches stay grouped.
                if (!$pdo->inTransaction()) {
                    $pdo->beginTransaction();
                }
            }
        }
        if (trim($buffer) !== '') {
            $pdo->exec(rtrim(trim($buffer), ';'));
            $count++;
        }
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fclose($fh);
        // PDOException so the installer's catch (PDOException) reports it.
        throw new PDOException(basename($file) . " (statement " . ($count + 1) . "): " . $e->getMessage(), 0, $e);
    }
    fclose($fh);
    return $count;
}
}
