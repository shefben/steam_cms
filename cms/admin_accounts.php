<?php
/**
 * Administrators and roles: the rules for changing them.
 *
 *  - Nobody can give a permission they do not have, directly or by a role, or
 *    change an account or role that has one. "all" may do everything.
 *  - At least one account with "all" and a password remains.
 *
 * Every change goes through cms_change_admins(). What is refused is a
 * DomainException with a message to show.
 */
require_once __DIR__ . '/db.php';

const CMS_ADMIN_LANGUAGES = ['en', 'es', 'fr', 'de'];

/** Whether somebody with the stored permissions $holder has all of $permissions. */
function cms_may_grant(string $holder, string $permissions): bool
{
    if ($holder === 'all' || $permissions === 'all') {
        return $holder === 'all';
    }
    foreach (array_filter(array_map('trim', explode(',', $permissions))) as $permission) {
        if (!cms_permissions_include($holder, $permission)) {
            return false;
        }
    }
    return true;
}

/**
 * Ticked permissions as they are stored. $before: what is stored now; it stays
 * word for word when nothing was ticked or unticked. "all", which includes future
 * permissions, is a choice of its own ($all): a complete list stays a list.
 */
function cms_clean_permissions(mixed $ticked, bool $all, string $before = ''): string
{
    if ($all) {
        return 'all';
    }
    $known = array_keys(cms_all_permissions());
    $list = array_values(array_intersect($known, array_filter(is_array($ticked) ? $ticked : [], 'is_string')));
    if ($before !== 'all' && $list === array_values(array_intersect($known, array_map('trim', explode(',', $before))))) {
        return $before;
    }
    return implode(',', $list);
}

/** Accounts by id: id, username, role_id, permissions (their own), can_login (has a password) and effective (permissions, those of the role first). */
function cms_read_admins(array $roles, string $lock = ''): array
{
    $admins = [];
    foreach (cms_get_db()->query("SELECT id, username, role_id, permissions, COALESCE(password, '') <> '' AS can_login FROM admin_users ORDER BY id $lock")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row['effective'] = (string)($row['role_id'] ? $roles[$row['role_id']]['permissions'] ?? '' : $row['permissions']);
        $admins[$row['id']] = $row;
    }
    return $admins;
}

/** Roles by id: id, name, permissions. */
function cms_read_roles(string $lock = ''): array
{
    $roles = [];
    foreach (cms_get_db()->query("SELECT id, name, permissions FROM admin_roles ORDER BY id $lock")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row['permissions'] = (string)$row['permissions'];
        $roles[$row['id']] = $row;
    }
    return $roles;
}

/**
 * Runs $change(PDO, accounts, roles, permissions of the one who does it) in a
 * transaction. The rows are locked, so two changes at once cannot get around a rule.
 */
function cms_change_admins(callable $change): mixed
{
    $db = cms_get_db();
    $me = (int)cms_current_admin();
    $hasAll = fn(array $admins): bool => (bool)array_filter($admins, fn(array $admin): bool => $admin['can_login'] && $admin['effective'] === 'all');
    $db->beginTransaction();
    try {
        $roles = cms_read_roles('FOR UPDATE');
        $admins = cms_read_admins($roles, 'FOR UPDATE');
        $holder = $admins[$me]['effective'] ?? '';
        if (!cms_permissions_include($holder, 'manage_admins')) {
            throw new DomainException('You are not allowed to manage administrators.');
        }
        $result = $change($db, $admins, $roles, $holder);
        if ($hasAll($admins) && !$hasAll(cms_read_admins(cms_read_roles()))) {
            throw new DomainException('At least one administrator with all permissions and a password must remain.');
        }
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/** The account, if somebody with the permissions $holder may change it. */
function cms_admin_to_change(array $admins, int $id, string $holder): array
{
    if (!isset($admins[$id])) {
        throw new DomainException('This administrator does not exist.');
    }
    if (!cms_may_grant($holder, $admins[$id]['effective'])) {
        throw new DomainException('This administrator has permissions that you do not have, so you cannot change the account.');
    }
    return $admins[$id];
}

/** The role, if somebody with the permissions $holder may change or assign it. */
function cms_role_to_use(array $roles, int $id, string $holder): array
{
    if (!isset($roles[$id])) {
        throw new DomainException('This role does not exist.');
    }
    if (!cms_may_grant($holder, $roles[$id]['permissions'])) {
        throw new DomainException('This role has permissions that you do not have, so you cannot change or assign it.');
    }
    return $roles[$id];
}

/** A text field of a form, without surrounding blanks. */
function cms_form_text(array $form, string $field, string $name, int $length): string
{
    $text = $form[$field] ?? '';
    if (!is_string($text) || !mb_check_encoding($text, 'UTF-8')) {
        throw new DomainException("$name is not valid.");
    }
    $text = trim($text);
    if (mb_strlen($text, 'UTF-8') > $length) {
        throw new DomainException("$name can be at most $length characters.");
    }
    return $text;
}

/** Adds (id 0) or changes an account from the fields of the form. Returns its id. */
function cms_save_admin(array $form): int
{
    $id = (int)($form['id'] ?? 0);
    $username = cms_form_text($form, 'username', 'The username', 100);
    $email = cms_form_text($form, 'email', 'The email address', 255);
    $first = cms_form_text($form, 'first_name', 'The first name', 255);
    $last = cms_form_text($form, 'last_name', 'The last name', 255);
    $language = $form['language'] ?? 'en';
    if (!in_array($language, CMS_ADMIN_LANGUAGES, true)) {
        throw new DomainException('This language does not exist.');
    }
    $roleId = $form['role_id'] ?? '';
    if ($roleId !== '' && (!is_string($roleId) || !ctype_digit($roleId))) {
        throw new DomainException('This role does not exist.');
    }
    $roleId = $roleId === '' ? null : (int)$roleId;

    $password = $form['password'] ?? '';
    $confirm = $form['confirm'] ?? '';
    if (!$id && $username === '') {
        throw new DomainException('Please enter a username.');
    }
    if ($password === '' && (!$id || $confirm !== '')) {
        throw new DomainException('Please enter a password.');
    }
    if ($password !== $confirm) {
        throw new DomainException('The two passwords are not the same.');
    }
    if (!is_string($password) || str_contains($password, "\0")) {
        throw new DomainException('This password is not valid.');
    }
    $hash = $password === '' ? null : password_hash($password, PASSWORD_DEFAULT);

    $id = cms_change_admins(function (PDO $db, array $admins, array $roles, string $holder) use ($form, $id, $username, $email, $first, $last, $language, $roleId, $hash): int {
        $admin = $id ? cms_admin_to_change($admins, $id, $holder) : null;
        if ($roleId !== null) {
            cms_role_to_use($roles, $roleId, $holder);
            $permissions = '';
        } else {
            $permissions = cms_clean_permissions($form['perm'] ?? [], !empty($form['all']), $admin && !$admin['role_id'] ? $admin['effective'] : '');
            if (!cms_may_grant($holder, $permissions)) {
                throw new DomainException('You can only give permissions that you have yourself.');
            }
        }
        if ($admin) {
            $db->prepare('UPDATE admin_users SET email=?,first_name=?,last_name=?,language=?,permissions=?,role_id=? WHERE id=?')
                ->execute([$email, $first, $last, $language, $permissions, $roleId, $id]);
            if ($hash !== null) {
                // Ends the logins by cookie; sessions end by their mark, see cms_current_admin().
                $db->prepare('UPDATE admin_users SET password=? WHERE id=?')->execute([$hash, $id]);
                $db->prepare('DELETE FROM admin_tokens WHERE user_id=?')->execute([$id]);
            }
            cms_admin_log('Updated admin user ' . $id . ($hash !== null ? ' and the password' : ''));
            return $id;
        }
        $taken = $db->prepare('SELECT 1 FROM admin_users WHERE username=?');
        $taken->execute([$username]);
        if ($taken->fetchColumn()) {
            throw new DomainException('There is already an administrator with this username.');
        }
        $db->prepare('INSERT INTO admin_users(username,email,first_name,last_name,language,permissions,role_id,created,password) VALUES(?,?,?,?,?,?,?,NOW(),?)')
            ->execute([$username, $email, $first, $last, $language, $permissions, $roleId, $hash]);
        $id = (int)$db->lastInsertId();
        cms_admin_log('Created admin user ' . $username);
        return $id;
    });
    if ($id === (int)cms_current_admin()) {
        $_SESSION['admin_lang'] = $language;
        if ($hash !== null) {
            $_SESSION['admin_login_mark'] = cms_admin_login_mark($hash);
        }
    }
    return $id;
}

function cms_delete_admin(int $id): void
{
    cms_change_admins(function (PDO $db, array $admins, array $roles, string $holder) use ($id): void {
        cms_admin_to_change($admins, $id, $holder);
        // Before the deletion: the entry of somebody who deletes the own account needs it.
        cms_admin_log('Deleted admin user ' . $id);
        $db->prepare('DELETE FROM admin_tokens WHERE user_id=?')->execute([$id]);
        $db->prepare('DELETE FROM admin_users WHERE id=?')->execute([$id]);
    });
}

/** Adds (id 0) or changes a role from the fields of the form. Returns its id. */
function cms_save_role(array $form): int
{
    $id = (int)($form['id'] ?? 0);
    $name = cms_form_text($form, 'name', 'The name', 100);
    if ($name === '') {
        throw new DomainException('Please enter a name.');
    }
    return cms_change_admins(function (PDO $db, array $admins, array $roles, string $holder) use ($form, $id, $name): int {
        $before = $id ? cms_role_to_use($roles, $id, $holder)['permissions'] : '';
        $permissions = cms_clean_permissions($form['perm'] ?? [], !empty($form['all']), $before);
        if (!cms_may_grant($holder, $permissions)) {
            throw new DomainException('You can only give permissions that you have yourself.');
        }
        try {
            if ($id) {
                $db->prepare('UPDATE admin_roles SET name=?, permissions=? WHERE id=?')->execute([$name, $permissions, $id]);
            } else {
                $db->prepare('INSERT INTO admin_roles(name,permissions) VALUES(?,?)')->execute([$name, $permissions]);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new DomainException('There is already a role with this name.');
            }
            throw $e;
        }
        $saved = $id ?: (int)$db->lastInsertId();
        cms_admin_log($id ? 'Updated role ' . $id : 'Created role ' . $name);
        return $saved;
    });
}

function cms_delete_role(int $id): void
{
    cms_change_admins(function (PDO $db, array $admins, array $roles, string $holder) use ($id): void {
        cms_role_to_use($roles, $id, $holder);
        $users = array_column(array_filter($admins, fn(array $admin): bool => (int)$admin['role_id'] === $id), 'username');
        if ($users) {
            throw new DomainException('This role is in use by: ' . implode(', ', $users) . '. Give them another role first.');
        }
        $db->prepare('DELETE FROM admin_roles WHERE id=?')->execute([$id]);
        cms_admin_log('Deleted role ' . $id);
    });
}
