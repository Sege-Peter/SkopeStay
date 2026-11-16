<?php
// Owner console for the platform: every hotel, its trial or plan, and the actions to manage it.
// Sign-in uses PLATFORM_ADMIN_HASH (password_hash of the console password) from includes/config.local.php.
require_once __DIR__ . '/lib.php';
header('X-Robots-Tag: noindex, nofollow');
$p = platform_pdo();
$self = pf_url('platform/console.php');

if (!defined('PLATFORM_ADMIN_HASH') || PLATFORM_ADMIN_HASH === '') {
    http_response_code(403);
    exit('The owner console is not set up. Add PLATFORM_ADMIN_HASH to includes/config.local.php.');
}
if (isset($_POST['logout'])) {
    pf_check_csrf();
    unset($_SESSION['pf_admin']);
    header("Location: $self", true, 303);
    exit;
}
$error = '';
if (empty($_SESSION['pf_admin'])) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password'])) {
        pf_check_csrf();
        $_SESSION['pf_fails'] = (int)($_SESSION['pf_fails'] ?? 0);
        if ($_SESSION['pf_fails'] >= 5 && time() - (int)($_SESSION['pf_fail_at'] ?? 0) < 900) {
            $error = 'Too many attempts. Wait 15 minutes.';
        } elseif (password_verify((string)$_POST['password'], PLATFORM_ADMIN_HASH)) {
            session_regenerate_id(true);
            $_SESSION['pf_admin'] = time();
            $_SESSION['pf_fails'] = 0;
            header("Location: $self", true, 303);
            exit;
        } else {
            $_SESSION['pf_fails']++;
            $_SESSION['pf_fail_at'] = time();
            usleep(600000);
            $error = 'Wrong password.';
        }
    }
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
    <title>SkopeStay owner console</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= pf_e(pf_url('platform/assets/platform.css')) ?>"></head>
    <body style="background:var(--alt)"><div class="wrap" style="max-width:420px;padding:80px 0">
    <form class="card form" method="post"><h1 style="font-size:1.4rem">SkopeStay owner console</h1>
    <?php if ($error): ?><div class="alert"><?= pf_e($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= pf_e(pf_csrf()) ?>">
    <label>Password<input type="password" name="password" required autofocus autocomplete="current-password"></label>
    <button class="btn btn-block">Sign in</button></form></div></body></html><?php
    exit;
}

// Actions
$flash = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'], $_POST['id'])) {
    pf_check_csrf();
    $id = (int)$_POST['id'];
    $sql = match ($_POST['action']) {
        'extend' => "UPDATE hotels SET status = 'trial', trial_ends_at = GREATEST(COALESCE(trial_ends_at, NOW()), NOW()) + INTERVAL 7 DAY WHERE id = ?",
        'month' => "UPDATE hotels SET status = 'active', paid_until = GREATEST(COALESCE(paid_until, NOW()), NOW()) + INTERVAL 1 MONTH WHERE id = ?",
        'year' => "UPDATE hotels SET status = 'active', paid_until = GREATEST(COALESCE(paid_until, NOW()), NOW()) + INTERVAL 1 YEAR WHERE id = ?",
        'suspend' => "UPDATE hotels SET status = 'suspended' WHERE id = ? AND slug <> '" . DEMO_SLUG . "'",
        'resume' => "UPDATE hotels SET status = IF(paid_until IS NOT NULL AND paid_until > NOW(), 'active', 'trial'),
                     trial_ends_at = IF(paid_until IS NOT NULL AND paid_until > NOW(), trial_ends_at, GREATEST(COALESCE(trial_ends_at, NOW()), NOW() + INTERVAL 1 DAY)) WHERE id = ?",
        default => null,
    };
    if ($sql) {
        $p->prepare($sql)->execute([$id]);
        $flash = 'Saved.';
    }
    if ($_POST['action'] === 'notes') {
        $p->prepare('UPDATE hotels SET notes = ? WHERE id = ?')->execute([mb_substr((string)($_POST['notes'] ?? ''), 0, 2000), $id]);
        $flash = 'Notes saved.';
    }
}

$hotels = $p->query('SELECT *, UNIX_TIMESTAMP(trial_ends_at) AS trial_end_ts, UNIX_TIMESTAMP(paid_until) AS paid_until_ts FROM hotels ORDER BY created_at DESC')->fetchAll();
$count = ['trial' => 0, 'active' => 0, 'expired' => 0, 'suspended' => 0];
foreach ($hotels as &$h) {
    $h += tenant_state($h);
    $count[$h['state']]++;
}
unset($h);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Hotels · SkopeStay owner console</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= pf_e(pf_url('platform/assets/platform.css')) ?>?v=<?= filemtime(__DIR__ . '/assets/platform.css') ?>"></head>
<body style="background:var(--alt)">
<header class="nav"><div class="wrap nav-in"><a class="logo" href="<?= pf_e(pf_url()) ?>"><span class="logo-badge">S</span><span>Skope<b>Stay</b></span></a>
<form method="post"><input type="hidden" name="csrf" value="<?= pf_e(pf_csrf()) ?>"><button class="btn btn-sm" name="logout" value="1">Sign out</button></form></div></header>
<main class="wrap console">
    <h1>Hotels</h1>
    <?php if ($flash): ?><p class="ok-box" style="margin-bottom:1rem"><?= pf_e($flash) ?></p><?php endif; ?>
    <div class="stats">
        <div><b><?= count($hotels) ?></b><small>Hotels</small></div>
        <div><b><?= $count['trial'] ?></b><small>On free trial</small></div>
        <div><b><?= $count['active'] ?></b><small>Active (paid)</small></div>
        <div><b><?= $count['expired'] + $count['suspended'] ?></b><small>Paused</small></div>
    </div>
    <div class="tbl-wrap"><table>
        <thead><tr><th>Hotel</th><th>Owner</th><th>Status</th><th>Created</th><th>Actions</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach ($hotels as $h): ?>
            <tr>
                <td><b><?= pf_e($h['name']) ?></b><small><a href="<?= pf_e(pf_url('h/' . $h['slug'] . '/')) ?>" target="_blank">/h/<?= pf_e($h['slug']) ?></a> · <?= pf_e($h['city'] ?: '–') ?></small></td>
                <td><?= pf_e($h['owner_name'] ?: '–') ?><small><a href="mailto:<?= pf_e($h['owner_email']) ?>"><?= pf_e($h['owner_email']) ?></a></small><small><?= pf_e($h['owner_phone']) ?></small></td>
                <td><span class="pill <?= pf_e($h['state']) ?>"><?= pf_e($h['state']) ?></span>
                    <small><?php if ($h['state'] === 'trial'): ?><?= (int)$h['days_left'] ?> day(s) left · ends <?= pf_e(date('j M', strtotime($h['trial_ends_at']))) ?>
                    <?php elseif ($h['state'] === 'active' && $h['paid_until']): ?>paid until <?= pf_e(date('j M Y', strtotime($h['paid_until']))) ?>
                    <?php elseif ($h['state'] === 'expired'): ?><?= $h['status'] === 'trial' ? 'trial ended' : 'plan ended' ?><?php endif; ?></small></td>
                <td><?= pf_e(date('j M Y', strtotime($h['created_at']))) ?></td>
                <td><form method="post" class="actions"><input type="hidden" name="csrf" value="<?= pf_e(pf_csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                    <button name="action" value="extend">+7 days trial</button>
                    <button name="action" value="month">Activate 1 month</button>
                    <button name="action" value="year">Activate 1 year</button>
                    <?php if ($h['status'] === 'suspended'): ?><button name="action" value="resume">Resume</button>
                    <?php elseif ($h['slug'] !== DEMO_SLUG): ?><button name="action" value="suspend" class="danger">Suspend</button><?php endif; ?>
                </form></td>
                <td><form method="post" class="actions"><input type="hidden" name="csrf" value="<?= pf_e(pf_csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                    <textarea name="notes" rows="2" style="width:180px;font:inherit;font-size:.82rem;border:1px solid var(--line);border-radius:8px;padding:.3rem"><?= pf_e($h['notes']) ?></textarea>
                    <button name="action" value="notes">Save</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</main>
</body></html>
