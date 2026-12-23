<?php
/**
 * Valve's own contact addresses in the archived pages, and what this site
 * shows instead.
 *
 * The installer asks for one address per group and stores it as the setting
 * "contact_<group>". cms_contact_apply_database() then replaces the addresses
 * in everything the installer seeded (pages, FAQ, news, ...). Those written in
 * files (cafe site, two themes, a few scripts) are replaced on output through
 * cms_contact_replace(). A group left empty keeps the original address.
 */

/** group => [label, hint, addresses]; any other Valve address belongs to "other". */
function cms_contact_groups(): array
{
    return [
        'support'    => ['Support Email', 'Player support and technical help.', [
            'support@steampowered.com', 'steamsupport@steampowered.com', 'steamsupport@valvesoftware.com', 'tech@steampowered.com']],
        'cafe'       => ['Cyber Café Support Email', 'The café site, café signup and tournament pages.', [
            'cafe@valvesoftware.com', 'cafe@steampowered.com', 'cybercafes@valvesoftware.com', 'cafesupport@valvesoftware.com', 'casmaster@valvesoftware.com']],
        'business'   => ['Business Email', 'Business and Steamworks enquiries.', [
            'biz@steampowered.com', 'steamworks@valvesoftware.com']],
        'press'      => ['Press Email', 'Press contact.', ['press@steampowered.com']],
        'feedback'   => ['Ideas and Bug Reports Email', 'Suggestions and bug reports.', [
            'ideas@steampowered.com', 'bugreport@steampowered.com', 'sfmbugs@valvesoftware.com']],
        'privacy'    => ['Privacy Email', 'Named in the privacy policy.', ['privacy@valvesoftware.com']],
        'other'      => ['Any Other Valve Address', 'Personal and team addresses in old news and pages.', []],
    ];
}

/** Old address (lower case) => new one, for the groups that have been filled in. */
function cms_contact_map(array $values): array
{
    $map = [];
    foreach (cms_contact_groups() as $group => [, , $addresses]) {
        foreach ($addresses as $address) {
            $map[$address] = $values[$group] ?? '';
        }
    }
    return $map;
}

/** Replace Valve's addresses in a text. $values: group => address (default: the settings). */
function cms_contact_replace(string $text, ?array $values = null): string
{
    if (stripos($text, '@') === false
        || (stripos($text, 'valvesoftware.com') === false && stripos($text, 'steampowered.com') === false)) {
        return $text;
    }
    if ($values === null) {
        $values = [];
        foreach (cms_contact_groups() as $group => $unused) {
            $values[$group] = (string)cms_get_setting('contact_' . $group, '');
        }
    }
    if (!array_filter($values)) {
        return $text;
    }
    $map = cms_contact_map($values);
    // "%20jasonh@..." is a mailto link with a stray space in front
    return preg_replace_callback(
        '~(?<![A-Za-z0-9._%+-])((?:%20)?)([A-Za-z0-9._+-]+@(?:[A-Za-z0-9-]+\.)*(?:valvesoftware|steampowered)\.com)(?![A-Za-z0-9-])~i',
        static function (array $m) use ($map, $values): string {
            if (in_array(strtolower($m[2]), array_map('strtolower', $values), true)) {
                return $m[0];       // what the admin chose may itself be such an address
            }
            $new = $map[strtolower($m[2])] ?? ($values['other'] ?? '');
            return $new === '' ? $m[0] : $m[1] . $new;
        },
        $text
    ) ?? $text;
}

/** Replace the addresses in every text column of the CMS database. Returns the number of rows changed. */
function cms_contact_apply_database(PDO $pdo, array $values): int
{
    if (!array_filter($values)) {
        return 0;
    }
    $columns = $pdo->query("SELECT c.table_name, c.column_name FROM information_schema.columns c
        JOIN information_schema.tables t ON t.table_schema = c.table_schema AND t.table_name = c.table_name AND t.table_type = 'BASE TABLE'
        WHERE c.table_schema = DATABASE() AND c.data_type IN ('varchar', 'text', 'tinytext', 'mediumtext', 'longtext')
          AND c.table_name NOT IN ('admin_users', 'users', 'settings')")->fetchAll(PDO::FETCH_NUM);
    $changed = 0;
    foreach ($columns as [$table, $column]) {
        $rows = $pdo->query("SELECT DISTINCT `$column` FROM `$table`
            WHERE `$column` LIKE '%@%valvesoftware.com%' OR `$column` LIKE '%@%steampowered.com%'")->fetchAll(PDO::FETCH_COLUMN);
        $update = $rows ? $pdo->prepare("UPDATE `$table` SET `$column` = ? WHERE `$column` = ?") : null;
        foreach ($rows as $old) {
            $new = cms_contact_replace($old, $values);
            if ($new !== $old) {
                $update->execute([$new, $old]);
                $changed += $update->rowCount();
            }
        }
    }
    return $changed;
}
