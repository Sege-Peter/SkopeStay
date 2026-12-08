<?php
/**
 * Creates (or refreshes) one shared demo account per staff role, for the demo hotel's
 * sign-in page buttons. Super Admin is never given a demo account.
 *
 *   php tools/demo-logins.php            create/refresh accounts in the demo hotel DB
 *   php tools/demo-logins.php --remove   delete them again
 *
 * Accounts are named demo.<role>; they all share the password in the demo_login_password
 * setting (default "demo1234"). Demo sessions cannot change accounts, settings, backups or
 * their own password (includes/auth_guard.php, api/auth.php).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['SS_TENANT'] = 'demo'; // always the demo hotel's database
require_once __DIR__ . '/../includes/config.php';

if (function_exists('tenant') && tenant() && tenant()['slug'] !== DEMO_SLUG) {
    fwrite(STDERR, "Refusing: demo accounts belong to the demo hotel only.\n");
    exit(1);
}

const DEMO_ROLES = [
    'Hotel Manager'           => ['manager',      'Hotel Manager (demo)'],
    'Receptionist'            => ['reception',    'Front Desk (demo)'],
    'Executive Chef'          => ['chef',         'Executive Chef (demo)'],
    'Housekeeping Supervisor' => ['housekeeping', 'Housekeeping (demo)'],
    'Financial Controller'    => ['finance',      'Finance (demo)'],
    'Chief Engineer'          => ['engineer',     'Maintenance (demo)'],
    'HR Director'             => ['hr',           'HR (demo)'],
    'Procurement Manager'     => ['procurement',  'Procurement (demo)'],
];

$remove = in_array('--remove', $argv, true);
$password = get_setting($pdo, 'demo_login_password', '') ?: 'demo1234';
$pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_group, description) VALUES ('demo_login_password', ?, 'security', 'Shared password for the demo.* role accounts')")
    ->execute([$password]);

$roleId = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
$find = $pdo->prepare("SELECT id FROM users WHERE username = ?");

foreach (DEMO_ROLES as $role => [$slug, $name]) {
    $username = "demo.$slug";
    $find->execute([$username]);
    $id = $find->fetchColumn();

    if ($remove) {
        if ($id) {
            $pdo->prepare("DELETE FROM user_roles WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            echo "removed  $username\n";
        }
        continue;
    }

    $roleId->execute([$role]);
    $rid = $roleId->fetchColumn();
    if (!$rid) { echo "skipped  $username (role '$role' not found)\n"; continue; }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($id) {
        $pdo->prepare("UPDATE users SET full_name = ?, password = ?, is_active = 1, role = ? WHERE id = ?")->execute([$name, $hash, $role, $id]);
    } else {
        $pdo->prepare("INSERT INTO users (username, full_name, email, password, role, is_active) VALUES (?, ?, ?, ?, ?, 1)")
            ->execute([$username, $name, "$username@demo.invalid", $hash, $role]);
        $id = (int)$pdo->lastInsertId();
    }
    $pdo->prepare("DELETE FROM user_roles WHERE user_id = ?")->execute([$id]);
    $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)")->execute([$id, $rid]);
    echo "ready    $username  ($role)\n";
}

if (!$remove) {
    $pdo->prepare("UPDATE system_settings SET setting_value = '1' WHERE setting_key = 'show_demo_login'")->execute();
    echo "show_demo_login = 1. Shared password: $password\n";
}
