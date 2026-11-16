<?php
// Branded error page for every status Apache hands over (ErrorDocument in the server's site config).
// Deliberately standalone: no database, no sessions, so it still works when something else is broken.
$code = (int)($_GET['code'] ?? ($_SERVER['REDIRECT_STATUS'] ?? 404));
$pages = [
    400 => ['That request did not work', 'Something in the link or form was not quite right. Go back and try again.'],
    401 => ['Please sign in', 'You need to be signed in to see this page.'],
    403 => ['This page is private', 'You do not have access to this page. If you work at the hotel, sign in to the staff portal with your own account.'],
    404 => ['We could not find that page', 'The link may be wrong, or the page may have moved. Check the address, or start again from the home page.'],
    405 => ['That action is not allowed here', 'This page cannot be used that way. Go back and use the buttons on the page.'],
    408 => ['That took too long', 'The connection timed out. Check your internet and try again.'],
    413 => ['That file is too big', 'The upload is larger than we accept. Try a smaller image.'],
    429 => ['Too many tries', 'For your security we have paused this for a few minutes. Wait a little, then try again.'],
    500 => ['Something went wrong on our side', 'It is not your fault. Please try again in a moment. If you were booking, check your email or call the hotel before booking again.'],
    502 => ['Something went wrong on our side', 'Please try again in a moment.'],
    503 => ['We will be right back', 'The system is being updated or is very busy. Please try again in a few minutes. Bookings already made are safe.'],
    504 => ['That took too long', 'The server took too long to answer. Please try again in a moment.'],
];
if (!isset($pages[$code])) $code = $code >= 500 ? 500 : 404;
http_response_code($code);
[$title, $body] = $pages[$code];

// Which hotel was the visitor on? (/h/<slug>/...) Offer a way back to that hotel's website.
$from = (string)($_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/');
$base = rtrim(preg_replace('#/platform(/error(\.php)?)?$#', '', str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/platform/error.php'))), '/');
$hotel = preg_match('#/h/([a-z0-9][a-z0-9-]{1,38}[a-z0-9])(/|$)#', $from, $m) ? $m[1] : '';
$home = $hotel !== '' ? "$base/h/$hotel/" : "$base/";
$staff = $hotel !== '' ? "$base/h/$hotel/auth/login" : '';
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
header('Cache-Control: no-store');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= $h($title) ?> · <?= $code ?></title>
<style>
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font:16px/1.6 'Segoe UI',system-ui,-apple-system,Roboto,sans-serif;color:#0f172a;
        background:radial-gradient(900px 500px at 90% 0%,rgba(56,189,248,.28),transparent 60%),#0f172a}
    .box{position:relative;max-width:540px;width:100%;background:#fff;border-radius:24px;padding:44px 32px 32px;text-align:center;box-shadow:0 40px 90px -30px rgba(0,0,0,.6);overflow:hidden}
    .box::before{content:'';position:absolute;inset:0 0 auto;height:6px;background:linear-gradient(90deg,#38bdf8,#0284c7)}
    .code{font:800 84px/1 Georgia,'Times New Roman',serif;letter-spacing:-.04em;color:#e0f2fe;margin-bottom:-18px;user-select:none}
    .badge{display:inline-grid;place-items:center;width:58px;height:58px;border-radius:18px;background:#0f172a;color:#38bdf8;font-size:26px;position:relative}
    h1{margin:16px 0 8px;font:700 26px/1.2 Georgia,'Times New Roman',serif}
    p{margin:0 auto 26px;color:#475569;max-width:420px}
    .actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
    a{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 20px;border-radius:12px;font-weight:600;text-decoration:none}
    .primary{background:#38bdf8;color:#0f172a}.primary:hover{background:#7dd3fc}
    .ghost{border:1.5px solid #e2e8f0;color:#0f172a}.ghost:hover{border-color:#94a3b8}
    small{display:block;margin-top:22px;color:#94a3b8;font-size:12px}
    @media (max-width:480px){.actions a{flex:1 1 100%}}
</style>
</head>
<body>
<main class="box">
    <div class="code" aria-hidden="true"><?= $code ?></div>
    <span class="badge" aria-hidden="true"><?= $code >= 500 ? '⚠' : ($code === 403 || $code === 401 ? '🔒' : '🧭') ?></span>
    <h1><?= $h($title) ?></h1>
    <p><?= $h($body) ?></p>
    <div class="actions">
        <a class="primary" href="<?= $h($home) ?>"><?= $hotel !== '' ? 'Back to the hotel website' : 'Go to the home page' ?></a>
        <?php if ($staff !== '' && in_array($code, [401, 403], true)): ?><a class="ghost" href="<?= $h($staff) ?>">Staff sign-in</a><?php endif; ?>
        <a class="ghost" href="javascript:history.back()">Go back</a>
    </div>
    <small>Error <?= $code ?> · SkopeStay by Skope Digital</small>
</main>
</body>
</html>
