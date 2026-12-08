<?php
require_once __DIR__ . '/../includes/config.php';

// Already signed in: straight to the dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../modules/dashboard");
    exit;
}
$page_title = "Sign in | " . brand('hotel_name');
$pal = brand_palette();
// Only allow same-site relative redirects after sign-in
$next = $_GET['next'] ?? '';
if (!preg_match('#^/[A-Za-z0-9_\-./?=&%]*$#', $next) || strpos($next, '//') !== false) $next = '';
$reason = $_GET['reason'] ?? '';
$show_demo = get_setting($pdo, 'show_demo_login', '1') === '1';
$allow_signup = get_setting($pdo, 'allow_public_signup', '0') === '1';

// One-click demo roles: only the shared demo.* accounts made by tools/demo-logins.php
$demo_accounts = [];
$demo_password = '';
if ($show_demo) {
    try {
        $demo_accounts = $pdo->query("SELECT u.username, COALESCE(r.name, u.role) AS role FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id
            WHERE u.username LIKE 'demo.%' AND u.is_active = 1 ORDER BY u.id")->fetchAll();
    } catch (Exception $e) { $demo_accounts = []; }
    $demo_password = get_setting($pdo, 'demo_login_password', '') ?: 'demo1234';
}
$demo_meta = [
    'Hotel Manager'           => ['manage_accounts', 'Everything, day to day'],
    'Receptionist'            => ['concierge', 'Bookings and check-in'],
    'Executive Chef'          => ['skillet', 'Kitchen and menu'],
    'Housekeeping Supervisor' => ['cleaning_services', 'Rooms and cleaning'],
    'Financial Controller'    => ['account_balance', 'Payments and reports'],
    'Chief Engineer'          => ['handyman', 'Maintenance jobs'],
    'HR Director'             => ['badge', 'Staff and payroll'],
    'Procurement Manager'     => ['inventory_2', 'Stock and suppliers'],
];
$short_role = ['Housekeeping Supervisor' => 'Housekeeping', 'Financial Controller' => 'Finance', 'Procurement Manager' => 'Procurement', 'Chief Engineer' => 'Maintenance', 'HR Director' => 'HR', 'Receptionist' => 'Front desk'];
$bg = get_setting($pdo, 'login_background', '');
$bg = $bg ? asset_url($bg) : 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=2070&auto=format&fit=crop';
$tagline = trim(get_setting($pdo, 'hotel_tagline', 'Where Pure Luxury Meets Intelligent Operations'));
$tw = preg_split('/\s+/', $tagline);
$split = max(1, (int)ceil(count($tw) / 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= e($page_title) ?></title>
    <meta name="robots" content="noindex, follow">
    <meta name="theme-color" content="<?= e($pal['primary']) ?>">
    <?= brand_favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Kaushan+Script&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        <?= brand_css_vars() ?>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body { font-family: 'Inter', system-ui, sans-serif; color: var(--theme-primary); background: #fff; -webkit-font-smoothing: antialiased; }
        a { color: inherit; }
        .material-symbols-outlined { font-variation-settings: 'wght' 400; line-height: 1; }

        .lg-wrap { display: grid; grid-template-columns: 1fr; min-height: 100vh; }
        @media (min-width: 1024px) { .lg-wrap { grid-template-columns: 1.15fr 1fr; height: 100vh; } }

        /* Left: photo panel */
        .lg-art { display: none; position: relative; overflow: hidden; color: #fff; padding: 44px 52px; flex-direction: column; justify-content: space-between; }
        @media (min-width: 1024px) { .lg-art { display: flex; } }
        .lg-art img.bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transform: scale(1.03); }
        .lg-art .shade { position: absolute; inset: 0; background: linear-gradient(90deg, rgba(var(--theme-primary-rgb), .94) 0%, rgba(var(--theme-primary-rgb), .7) 50%, rgba(var(--theme-primary-rgb), .3) 100%), linear-gradient(0deg, rgba(var(--theme-primary-rgb), .7), transparent 45%); }
        .lg-art > * { position: relative; }
        .lg-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .lg-brand .logo { width: 46px; height: 46px; border-radius: 14px; background: #fff; padding: 5px; display: flex; align-items: center; justify-content: center; }
        .lg-brand .logo img { width: 100%; height: 100%; object-fit: contain; }
        .lg-brand b { display: block; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.35rem; font-weight: 800; letter-spacing: -.02em; }
        .lg-brand small { display: block; font-size: .68rem; letter-spacing: .2em; text-transform: uppercase; opacity: .7; margin-top: 2px; }
        .lg-art .script { font-family: 'Kaushan Script', cursive; color: var(--theme-secondary); font-size: 1.7rem; margin: 0 0 10px; }
        .lg-art h2 { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: clamp(2.2rem, 3.4vw, 3.3rem); line-height: 1.08; letter-spacing: -.03em; margin: 0 0 16px; max-width: 34rem; }
        .lg-art h2 em { font-family: 'Kaushan Script', cursive; font-style: normal; font-weight: 400; color: var(--theme-secondary); letter-spacing: 0; }
        .lg-art p.lead { max-width: 30rem; color: rgba(255,255,255,.82); line-height: 1.6; margin: 0 0 30px; }
        .lg-points { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; max-width: 34rem; }
        .lg-points div { display: flex; gap: 10px; align-items: flex-start; }
        .lg-points .ic { width: 40px; height: 40px; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(255,255,255,.35); display: flex; align-items: center; justify-content: center; }
        .lg-points .ic span { font-size: 20px; }
        .lg-points b { display: block; font-size: .85rem; }
        .lg-points small { font-size: .74rem; color: rgba(255,255,255,.7); }
        .lg-art-foot { font-size: .75rem; color: rgba(255,255,255,.65); display: flex; align-items: center; gap: 6px; }

        /* Right: form */
        .lg-side { display: flex; flex-direction: column; padding: 22px 22px 18px; background: #fff; }
        @media (min-width: 640px) { .lg-side { padding: 28px 40px 20px; } }
        @media (min-width: 1024px) { .lg-side { overflow-y: auto; } }
        .lg-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .lg-back { display: inline-flex; align-items: center; gap: 8px; font-size: .82rem; font-weight: 600; color: #64748b; text-decoration: none; }
        .lg-back span.b { width: 34px; height: 34px; border-radius: 12px; border: 1px solid #e5e9f0; display: inline-flex; align-items: center; justify-content: center; transition: background .15s, color .15s; }
        .lg-back:hover span.b { background: var(--theme-primary); color: #fff; border-color: var(--theme-primary); }
        .lg-mobile-brand { display: flex; align-items: center; gap: 8px; text-decoration: none; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; }
        .lg-mobile-brand img { width: 30px; height: 30px; object-fit: contain; }
        @media (min-width: 1024px) { .lg-mobile-brand { display: none; } }

        .lg-main { width: 100%; max-width: 410px; margin: auto; padding: 26px 0 18px; }
        .lg-main h1 { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: 1.85rem; letter-spacing: -.02em; margin: 0; }
        .lg-main .sub { color: #64748b; font-size: .9rem; margin: 6px 0 22px; }
        .lg-alert { display: flex; gap: 8px; align-items: flex-start; padding: 11px 13px; border-radius: 14px; font-size: .82rem; font-weight: 500; margin-bottom: 16px; line-height: 1.45; }
        .lg-alert .material-symbols-outlined { font-size: 18px; }
        .lg-alert.warn { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .lg-alert.ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .lg-alert.bad { background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }

        .lg-label { display: flex; justify-content: space-between; align-items: baseline; font-size: .8rem; font-weight: 600; margin-bottom: 7px; }
        .lg-label a { font-weight: 500; color: var(--theme-primary); opacity: .75; text-decoration: none; }
        .lg-label a:hover { opacity: 1; text-decoration: underline; }
        .lg-field { position: relative; margin-bottom: 16px; }
        .lg-field > .material-symbols-outlined { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 20px; color: #94a3b8; pointer-events: none; }
        .lg-input { width: 100%; padding: 13px 14px 13px 44px; border: 1.5px solid #e5e9f0; border-radius: 14px; font: inherit; font-size: .92rem; color: var(--theme-primary); background: #fafbfd; transition: border-color .15s, background .15s, box-shadow .15s; }
        .lg-input:focus { outline: none; border-color: var(--theme-primary); background: #fff; box-shadow: 0 0 0 4px rgba(var(--theme-primary-rgb), .08); }
        .lg-eye { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 36px; height: 36px; border: 0; background: transparent; color: #94a3b8; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .lg-eye:hover { color: var(--theme-primary); background: #f1f5f9; }
        .lg-check { display: flex; align-items: center; gap: 8px; font-size: .85rem; color: #475569; margin: 2px 0 20px; cursor: pointer; width: fit-content; }
        .lg-check input { width: 17px; height: 17px; accent-color: var(--theme-primary); }
        .lg-btn { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 18px; border: 0; border-radius: 14px; cursor: pointer; font: inherit; font-weight: 700; font-size: .95rem;
                  background: var(--theme-primary); color: #fff; box-shadow: 0 14px 28px -14px rgba(var(--theme-primary-rgb), .8); transition: transform .15s, opacity .15s; }
        .lg-btn:hover { transform: translateY(-1px); }
        .lg-btn:disabled { opacity: .7; cursor: wait; transform: none; }
        .lg-btn .material-symbols-outlined { font-size: 20px; }
        .lg-msg { font-size: .84rem; color: #be123c; margin: -4px 0 14px; display: flex; gap: 6px; align-items: flex-start; }
        .lg-msg[hidden] { display: none; }
        .lg-signup { text-align: center; font-size: .85rem; color: #64748b; margin-top: 18px; }
        .lg-signup a { font-weight: 700; color: var(--theme-primary); }

        .lg-or { display: flex; align-items: center; gap: 12px; color: #94a3b8; font-size: .78rem; margin: 26px 0 14px; }
        .lg-or::before, .lg-or::after { content: ''; flex: 1; height: 1px; background: #eef1f5; }
        .lg-demo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .lg-demo { display: flex; align-items: center; gap: 10px; padding: 10px 11px; border: 1.5px solid #eef1f5; border-radius: 14px; background: #fff; cursor: pointer; text-align: left; font: inherit; color: inherit; transition: border-color .15s, box-shadow .15s, transform .15s; min-width: 0; }
        .lg-demo:hover { border-color: var(--theme-primary); box-shadow: 0 10px 22px -16px rgba(var(--theme-primary-rgb), .8); transform: translateY(-1px); }
        .lg-demo:disabled { opacity: .6; cursor: wait; }
        .lg-demo .ic { width: 36px; height: 36px; border-radius: 11px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: rgba(var(--theme-secondary-rgb), .16); color: var(--theme-primary); }
        .lg-demo .ic span { font-size: 19px; }
        .lg-demo b { display: block; font-size: .82rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lg-demo small { display: block; font-size: .7rem; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lg-demo.busy .ic span { animation: lgSpin 1s linear infinite; }
        @keyframes lgSpin { to { transform: rotate(360deg); } }
        .lg-demo-note { font-size: .74rem; color: #94a3b8; text-align: center; margin: 10px 0 0; }

        .lg-foot { text-align: center; font-size: .75rem; color: #94a3b8; }
        .lg-foot a { text-decoration: none; margin: 0 6px; }
        .lg-foot a:hover { color: var(--theme-primary); }
        :focus-visible { outline: 2px solid var(--theme-secondary); outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
    </style>
</head>
<body>
<div class="lg-wrap">

    <!-- Photo panel (desktop) -->
    <aside class="lg-art" aria-hidden="true">
        <img class="bg" src="<?= e($bg) ?>" alt="">
        <div class="shade"></div>
        <a href="../" class="lg-brand" tabindex="-1">
            <span class="logo"><img src="<?= e(brand_logo_url()) ?>" alt=""></span>
            <span><b><?= e(brand('brand_word_1')) ?><span style="color:var(--theme-secondary)"><?= e(brand('brand_word_2')) ?></span></b><small><?= e(brand('erp_subtitle')) ?></small></span>
        </a>
        <div>
            <p class="script">Welcome back</p>
            <h2><?= e(implode(' ', array_slice($tw, 0, $split))) ?><?php if (count($tw) > $split): ?> <em><?= e(implode(' ', array_slice($tw, $split))) ?></em><?php endif; ?></h2>
            <p class="lead">Bookings, front desk, restaurant, housekeeping, stock and accounts for <?= e(brand('hotel_name')) ?>, in one place.</p>
            <div class="lg-points">
                <div><span class="ic"><span class="material-symbols-outlined">event_available</span></span><span><b>Live bookings</b><small>Rooms, venues, dining</small></span></div>
                <div><span class="ic"><span class="material-symbols-outlined">point_of_sale</span></span><span><b>Restaurant POS</b><small>Orders to kitchen</small></span></div>
                <div><span class="ic"><span class="material-symbols-outlined">monitoring</span></span><span><b>Clear reports</b><small>Sales and stock</small></span></div>
            </div>
        </div>
        <div class="lg-art-foot"><span class="material-symbols-outlined" style="font-size:16px">lock</span> Encrypted connection · each role sees only what it needs</div>
    </aside>

    <!-- Sign-in -->
    <main class="lg-side">
        <div class="lg-top">
            <a href="../" class="lg-back"><span class="b"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span></span> Back to website</a>
            <a href="../" class="lg-mobile-brand"><img src="<?= e(brand_logo_url()) ?>" alt=""><span><?= e(brand_short_name()) ?></span></a>
        </div>

        <div class="lg-main">
            <h1>Sign in</h1>
            <p class="sub">Staff access to <?= e(brand('hotel_name')) ?>.</p>

            <?php if ($reason === 'timeout'): ?>
            <div class="lg-alert warn"><span class="material-symbols-outlined">schedule</span> You were signed out after a period of inactivity.</div>
            <?php elseif (isset($_GET['welcome'])): ?>
            <div class="lg-alert ok"><span class="material-symbols-outlined">celebration</span>
                <span>Your hotel is ready! Sign in with the username and password you just chose<?= function_exists('tenant') && tenant() && tenant()['state'] === 'trial' ? '. Your free trial runs for ' . (int)tenant()['days_left'] . ' days' : '' ?>. Bookmark this page: it is your staff sign-in.</span></div>
            <?php elseif ($reason === 'disabled'): ?>
            <div class="lg-alert bad"><span class="material-symbols-outlined">block</span> This account has been deactivated. Contact your administrator.</div>
            <?php endif; ?>

            <form id="loginForm" autocomplete="on" novalidate>
                <label class="lg-label" for="username"><span>Username or email</span></label>
                <div class="lg-field">
                    <span class="material-symbols-outlined">person</span>
                    <input class="lg-input" type="text" id="username" name="username" required autocomplete="username" placeholder="e.g. jane or jane@hotel.com"
                           value="<?= e(preg_replace('/[^a-z0-9._]/', '', strtolower((string)($_GET['u'] ?? '')))) ?>">
                </div>
                <label class="lg-label" for="password"><span>Password</span><a href="#" id="forgotPassBtn">Forgot password?</a></label>
                <div class="lg-field">
                    <span class="material-symbols-outlined">lock</span>
                    <input class="lg-input" type="password" id="password" name="password" required autocomplete="current-password" placeholder="Your password" style="padding-right:50px">
                    <button type="button" class="lg-eye" id="togglePassword" aria-label="Show password" aria-pressed="false"><span class="material-symbols-outlined" style="font-size:20px">visibility</span></button>
                </div>
                <p class="lg-msg" id="loginMsg" role="alert" hidden></p>
                <label class="lg-check"><input type="checkbox" id="remember" name="remember"> Keep me signed in</label>
                <button type="submit" class="lg-btn" id="submitBtn"><span>Sign in</span><span class="material-symbols-outlined">arrow_forward</span></button>
            </form>

            <p class="lg-msg" id="forgotInfo" hidden style="color:#475569;margin-top:14px">
                <span class="material-symbols-outlined" style="font-size:18px">info</span>
                <span>Passwords are reset by your hotel administrator.<?php $se = get_setting($pdo, 'support_email', ''); if ($se): ?> Or email <a href="mailto:<?= e($se) ?>"><?= e($se) ?></a>.<?php endif; ?></span>
            </p>

            <?php if ($demo_accounts): ?>
            <div class="lg-or">or explore the demo as</div>
            <div class="lg-demo-grid">
                <?php foreach ($demo_accounts as $d): [$ic, $what] = $demo_meta[$d['role']] ?? ['person', 'Staff access']; ?>
                <button type="button" class="lg-demo" data-demo-user="<?= e($d['username']) ?>">
                    <span class="ic"><span class="material-symbols-outlined"><?= $ic ?></span></span>
                    <span style="min-width:0"><b><?= e($short_role[$d['role']] ?? $d['role']) ?></b><small><?= e($what) ?></small></span>
                </button>
                <?php endforeach; ?>
            </div>
            <p class="lg-demo-note">One click signs you in. Demo accounts are shared, so settings and accounts are read-only.</p>
            <?php endif; ?>

            <?php if ($allow_signup): ?>
            <p class="lg-signup">New here? <a href="signup">Create an account</a></p>
            <?php endif; ?>
        </div>

        <div class="lg-foot">
            &copy; <?= date('Y') ?> <?= e(brand('hotel_name')) ?>
            <div style="margin-top:4px"><a href="../terms">Terms</a><a href="../privacy">Privacy</a><a href="../">Website</a></div>
        </div>
    </main>
</div>

<script>
(function () {
    const NEXT = <?= json_encode($next ?: '../modules/dashboard') ?>;
    const DEMO_PASS = <?= json_encode($demo_accounts ? $demo_password : '') ?>;
    const form = document.getElementById('loginForm'), btn = document.getElementById('submitBtn'), msg = document.getElementById('loginMsg');
    const pass = document.getElementById('password'), eye = document.getElementById('togglePassword');

    eye.addEventListener('click', () => {
        const show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        eye.setAttribute('aria-pressed', String(show));
        eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        eye.querySelector('span').textContent = show ? 'visibility_off' : 'visibility';
    });
    document.getElementById('forgotPassBtn').addEventListener('click', e => {
        e.preventDefault();
        const info = document.getElementById('forgotInfo'); info.hidden = !info.hidden;
    });

    function showError(text) {
        msg.innerHTML = '<span class="material-symbols-outlined" style="font-size:18px">error</span><span></span>';
        msg.lastChild.textContent = text; msg.hidden = false;
    }

    async function signIn(body) {
        const res = await fetch('../api/auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        return res.json();
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        msg.hidden = true;
        const data = Object.fromEntries(new FormData(form).entries());
        if (!data.username.trim() || !data.password) { showError('Enter your username and password.'); return; }
        const html = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined" style="animation:lgSpin 1s linear infinite">progress_activity</span><span>Signing in…</span>';
        try {
            const json = await signIn(data);
            if (json.success) { btn.innerHTML = '<span class="material-symbols-outlined">check_circle</span><span>Signed in</span>'; location.href = NEXT; return; }
            showError(json.message || 'Incorrect username or password.');
        } catch (err) {
            showError('We could not reach the server. Check your connection and try again.');
        }
        btn.disabled = false; btn.innerHTML = html;
    });

    document.querySelectorAll('[data-demo-user]').forEach(b => b.addEventListener('click', async () => {
        const all = document.querySelectorAll('[data-demo-user]'), icon = b.querySelector('.ic span'), was = icon.textContent;
        all.forEach(x => { x.disabled = true; });
        b.classList.add('busy'); icon.textContent = 'progress_activity';
        msg.hidden = true;
        try {
            const json = await signIn({ username: b.dataset.demoUser, password: DEMO_PASS });
            if (json.success) { location.href = NEXT; return; }
            showError(json.message || 'The demo sign-in did not work. Please try again.');
        } catch (err) {
            showError('We could not reach the server. Check your connection and try again.');
        }
        all.forEach(x => { x.disabled = false; });
        b.classList.remove('busy'); icon.textContent = was;
    }));
})();
</script>
</body>
</html>
