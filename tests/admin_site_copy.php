<?php
/**
 * A copy of what the admin panel needs, for tests that send requests to its pages.
 * Pages also find folders by their own place (__DIR__), so running them where they
 * are could write into the live site. Removed at the end of the test.
 *
 * To run a test against older files, name a folder with them (cms/admin/...) in the
 * environment variable CMS_TEST_OVERLAY; they are laid over the copy.
 */
function admin_site_copy(string $web): string
{
    $site = str_replace('\\', '/', sys_get_temp_dir()) . '/admin_site_copy_' . getmypid();
    register_shutdown_function(fn() => admin_site_remove($site));
    foreach (['cms', 'includes', 'plugins', 'themes/v2_admin'] as $part) {
        admin_site_copy_folder("$web/$part", "$site/$part");
    }
    mkdir("$site/themes/2002_forum/templates", 0777, true);   // includes/twig.php wants it
    mkdir("$site/tests");
    mkdir("$site/sql");
    copy("$web/tests/AdminPagesTest.php", "$site/tests/AdminPagesTest.php");
    copy("$web/sql/install_admin_steam_account.php", "$site/sql/install_admin_steam_account.php");
    // The login data stays where it is.
    file_put_contents("$site/cms/config.php", '<?php return include ' . var_export("$web/cms/config.php", true) . ';');
    if ($overlay = getenv('CMS_TEST_OVERLAY')) {
        admin_site_copy_folder(str_replace('\\', '/', $overlay), $site);
    }
    return $site;
}

/** A port of 127.0.0.1 that nobody uses, so that two tests can run at once. */
function admin_test_port(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    return $port;
}

/** Makes the scratch database with empty copies of the tables and their foreign keys, which LIKE leaves out. Returns the names of the tables. */
function admin_test_tables(PDO $db, string $live, string $scratch): array
{
    $db->exec("DROP DATABASE IF EXISTS $scratch");
    $db->exec("CREATE DATABASE $scratch CHARACTER SET utf8mb4");
    $tables = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = " . $db->quote($live) . " AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME NOT LIKE 'phpbb%'")->fetchAll(PDO::FETCH_COLUMN);
    $db->exec("USE $scratch");
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $table) {
        $db->exec(preg_replace('/ AUTO_INCREMENT=\d+/', '', $db->query("SHOW CREATE TABLE `$live`.`$table`")->fetch(PDO::FETCH_NUM)[1]));
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
    return $tables;
}

function admin_site_copy_folder(string $from, string $to): void
{
    if (!is_dir($to)) {
        mkdir($to, 0777, true);
    }
    foreach (array_diff(scandir($from), ['.', '..']) as $name) {
        if (is_dir("$from/$name")) {
            // Neither caches nor private data.
            if (!str_ends_with("$from/$name", '/cms/cache') && !str_ends_with("$from/$name", '/cms/private')) {
                admin_site_copy_folder("$from/$name", "$to/$name");
            }
        } elseif ($name !== 'config.php') {
            copy("$from/$name", "$to/$name");
            touch("$to/$name", filemtime("$from/$name"));
        }
    }
}

function admin_site_remove(string $folder): void
{
    if (!is_dir($folder) || !str_contains($folder, '/admin_site_copy_')) {
        return;
    }
    foreach (array_diff(scandir($folder), ['.', '..']) as $name) {
        is_dir("$folder/$name") && !is_link("$folder/$name") ? admin_site_remove("$folder/$name") : @unlink("$folder/$name");
    }
    @rmdir($folder);
}
