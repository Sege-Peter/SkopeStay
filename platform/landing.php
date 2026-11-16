<?php
// SkopeStay product page + 7-day free-trial sign-up. Shown at the site root (see includes/config.php).
require_once __DIR__ . '/lib.php';
$err = $_SESSION['pf_signup_error'] ?? '';
$old = $_SESSION['pf_signup_old'] ?? [];
unset($_SESSION['pf_signup_error'], $_SESSION['pf_signup_old']);
$o = fn($k) => pf_e($old[$k] ?? '');
$origin = (defined('SITE_URL') && SITE_URL !== '' ? rtrim(SITE_URL, '/') : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . app_base_path()));
$canon = $origin . '/';
$ogImg = $origin . '/platform/assets/og-skopestay.jpg';
$days = (int)TRIAL_DAYS;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SkopeStay · Hotel management system for Kenyan hotels · <?= $days ?>-day free trial</title>
    <meta name="description" content="Stop losing bookings and cash to paper records. SkopeStay gives your hotel a booking website, front desk, restaurant POS, stock and accounts in one system. Free for <?= $days ?> days.">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="<?= pf_e($canon) ?>">
    <meta name="theme-color" content="#0f172a">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SkopeStay">
    <meta property="og:locale" content="en_KE">
    <meta property="og:url" content="<?= pf_e($canon) ?>">
    <meta property="og:title" content="SkopeStay · Hotel management software · <?= $days ?>-day free trial">
    <meta property="og:description" content="Your own booking website, front desk, restaurant POS, events, stock and accounts in one system. Start free for <?= $days ?> days.">
    <meta property="og:image" content="<?= pf_e($ogImg) ?>">
    <meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="SkopeStay hotel management software">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="SkopeStay · Hotel management software · <?= $days ?>-day free trial">
    <meta name="twitter:description" content="Your own booking website, front desk, restaurant POS, events, stock and accounts in one system.">
    <meta name="twitter:image" content="<?= pf_e($ogImg) ?>">
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'SkopeStay',
        'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web browser', 'url' => $canon,
        'description' => 'Hotel and resort management: booking website, front desk, restaurant POS, events, inventory and accounting.',
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'KES', 'description' => $days . '-day free trial'],
        'publisher' => ['@type' => 'Organization', 'name' => 'Skope Digital', 'url' => 'https://skopedigital.co.ke/'],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
    <link rel="icon" type="image/png" href="<?= pf_e(pf_url('assets/images/SkopeStay%20logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= pf_e(pf_url('platform/assets/platform.css')) ?>?v=<?= filemtime(__DIR__ . '/assets/platform.css') ?>">
</head>
<body>
<header class="nav" id="top">
    <div class="wrap nav-in">
        <a class="logo" href="<?= pf_e(pf_url()) ?>"><span class="logo-badge">S</span><span>Skope<b>Stay</b></span></a>
        <nav class="nav-links">
            <a href="#why">Why a system</a>
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <a href="#faq">FAQ</a>
            <a href="<?= pf_e(pf_url('h/' . DEMO_SLUG . '/')) ?>">Live demo</a>
            <a href="#signin" class="nav-signin">Sign in</a>
            <a class="btn btn-sm" href="#start">Create yours today</a>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <p class="eyebrow">Hotel management system · Made in Kenya</p>
            <h1>Stop running your hotel on paper. <span>Run it on SkopeStay.</span></h1>
            <p class="lead">Every booking, every shilling, every room and every plate in one place you can check from your phone. Your own booking website included. Set up in minutes, free for <?= $days ?> days.</p>
            <div class="cta-row">
                <a class="btn btn-lg" href="#start">Create your hotel system today</a>
                <a class="btn btn-lg btn-ghost" href="<?= pf_e(pf_url('h/' . DEMO_SLUG . '/')) ?>">See a live hotel →</a>
            </div>
            <ul class="ticks-inline">
                <li>No card needed</li><li>Ready in 2 minutes</li><li>M-Pesa friendly</li>
            </ul>
        </div>
        <div class="hero-card" aria-hidden="true">
            <div class="hc-top"><i></i><i></i><i></i><span>yourhotel · SkopeStay</span></div>
            <div class="hc-body">
                <div class="hc-kpis"><div><small>Occupancy</small><b>82%</b></div><div><small>Arrivals today</small><b>6</b></div><div><small>Restaurant</small><b>14 orders</b></div></div>
                <div class="hc-rooms">
                    <span class="ok">101</span><span class="ok">102</span><span class="busy">103</span><span class="clean">104</span>
                    <span class="ok">201</span><span class="busy">202</span><span class="ok">203</span><span class="busy">204</span>
                </div>
                <div class="hc-row"><span>New booking · Deluxe King · 2 nights</span><em>Pending</em></div>
                <div class="hc-row"><span>Table 4 · 3 items</span><em class="g">Paid</em></div>
            </div>
            <p class="hc-note">Sample screen</p>
        </div>
    </div>
</section>

<section class="section pain" id="why">
    <div class="wrap">
        <div class="head"><p class="eyebrow">The hidden cost of paper and spreadsheets</p><h2>Is your hotel losing money you never see?</h2>
            <p class="muted">Hotels without a system rarely lose money in one big mistake. They lose it a little every day, in places nobody is looking.</p></div>
        <div class="grid3">
            <div class="painc"><span class="pi">✕</span><h3>Double bookings &amp; lost reservations</h3><p>Two guests, one room, an angry review. Or a booking written on a slip of paper that never reached the front desk.</p></div>
            <div class="painc"><span class="pi">✕</span><h3>Cash that never reaches the till</h3><p>Rooms let "off the books", bar and restaurant sales not recorded, discounts nobody approved. Without records you cannot even tell.</p></div>
            <div class="painc"><span class="pi">✕</span><h3>Empty rooms while guests search online</h3><p>Travellers book where they can see rooms, prices and availability at midnight. If they cannot book you, they book someone else.</p></div>
            <div class="painc"><span class="pi">✕</span><h3>Stock that quietly disappears</h3><p>Food, drinks, linen and toiletries leave the store with no trail, and you only notice when the supplier bill arrives.</p></div>
            <div class="painc"><span class="pi">✕</span><h3>Days lost to month-end reports</h3><p>Adding up receipt books and exercise books to find out whether you made money last month, weeks too late to act.</p></div>
            <div class="painc"><span class="pi">✕</span><h3>No idea what happens when you are away</h3><p>Every evening ends with phone calls: how many rooms are taken, how much came in, who checked out without paying?</p></div>
        </div>
    </div>
</section>

<section class="section alt" id="benefits">
    <div class="wrap">
        <div class="head"><p class="eyebrow">Why every hotel needs a management system</p><h2>Control, visibility and more bookings.</h2>
            <p class="muted">A hotel management system is not about computers. It is about knowing exactly what is happening in your business, and growing it.</p></div>
        <div class="benefits">
            <div class="ben"><b>01</b><div><h3>Take more direct bookings</h3><p>Your own website shows real rooms, prices and availability 24/7. Guests book you directly, with no agent commission and no phone tag.</p></div></div>
            <div class="ben"><b>02</b><div><h3>Every shilling accounted for</h3><p>Rooms, restaurant, events and pool all post to one set of books. Every payment, refund and discount is recorded with who did it and when.</p></div></div>
            <div class="ben"><b>03</b><div><h3>A smoother stay for every guest</h3><p>Fast check-in, the right room ready on time, accurate bills and printed receipts. Happy guests come back and tell their friends.</p></div></div>
            <div class="ben"><b>04</b><div><h3>Decisions based on facts</h3><p>Occupancy, revenue, best-selling dishes and low stock on one live dashboard. See what works and fix what does not this week, not next quarter.</p></div></div>
            <div class="ben"><b>05</b><div><h3>Staff you can trust and track</h3><p>Each person has their own login and only the access their job needs. A full audit trail shows who changed what.</p></div></div>
            <div class="ben"><b>06</b><div><h3>Run it from anywhere</h3><p>Check today's arrivals, sales and occupancy from your phone, whether you are upstairs, in town or abroad.</p></div></div>
        </div>

        <div class="compare">
            <div class="cmp cmp-bad"><h3>Without a system</h3><ul>
                <li>Bookings in notebooks, WhatsApp and memory</li>
                <li>Room status shouted across the corridor</li>
                <li>Restaurant bills on paper, totals done by hand</li>
                <li>Stock counted only when something runs out</li>
                <li>Profit known weeks after the month ends</li>
                <li>Guests can only book by phone in office hours</li>
            </ul></div>
            <div class="cmp cmp-good"><h3>With SkopeStay</h3><ul>
                <li>Every booking in one calendar, no double bookings</li>
                <li>Live room board: available, occupied, cleaning</li>
                <li>POS orders sent to the kitchen, bills that add up</li>
                <li>Low-stock alerts and purchase orders on record</li>
                <li>Revenue and occupancy on a live dashboard</li>
                <li>Your own website taking bookings day and night</li>
            </ul></div>
        </div>
        <div class="cta-center"><a class="btn btn-lg" href="#start">Create yours today · free for <?= $days ?> days</a></div>
    </div>
</section>

<section class="section" id="features">
    <div class="wrap">
        <div class="head"><p class="eyebrow">Everything in one system</p><h2>Built for how hotels really run.</h2></div>
        <div class="grid3">
            <div class="feat"><h3>Your own booking website</h3><p>A beautiful website with live room availability, online reservations, event halls, pool passes and your menu. Bookings arrive in your portal to confirm.</p></div>
            <div class="feat"><h3>Front desk &amp; rooms</h3><p>Reservations calendar, check-in and check-out, room status (available, occupied, cleaning), guest folios and printed receipts with VAT.</p></div>
            <div class="feat"><h3>Restaurant POS &amp; kitchen</h3><p>Take dine-in, takeaway and room-service orders, send them to the kitchen display and settle bills by cash, card or M-Pesa.</p></div>
            <div class="feat"><h3>Events &amp; leisure</h3><p>Book halls and gardens by the day, sell pool day passes and keep every booking on one calendar.</p></div>
            <div class="feat"><h3>Stock, buying &amp; staff</h3><p>Inventory with low-stock alerts, purchase orders and suppliers, staff records, shifts and leave, plus maintenance work orders.</p></div>
            <div class="feat"><h3>Accounts &amp; reports</h3><p>A general ledger and chart of accounts, cash-flow and folio reports, and a live dashboard of revenue and occupancy.</p></div>
        </div>
        <div class="brandband">
            <div><h3>Make it completely yours</h3><p>Upload your logo, pick your colours and fonts, write your own contacts, tax rate, currency, check-in times, receipt footer and social links. Add your own rooms, rates, photos, menu and venues. Give each staff member their own login with only the access they need.</p></div>
            <ul class="ticks"><li>Your name &amp; logo everywhere</li><li>8 colour themes or your own</li><li>Role-based staff access</li><li>Full audit trail</li></ul>
        </div>
    </div>
</section>

<section class="section who">
    <div class="wrap">
        <div class="head"><p class="eyebrow">Built for Kenyan hospitality</p><h2>Whatever you run, run it better.</h2></div>
        <div class="who-grid">
            <span>Hotels</span><span>Resorts</span><span>Safari lodges &amp; camps</span><span>Guest houses</span><span>Boutique stays</span><span>Conference centres</span><span>Beach cottages</span><span>Restaurants with rooms</span>
        </div>
        <p class="muted" style="text-align:center;margin-top:1.2rem">Small or large, use only the parts you need: switch the restaurant, events or pool off in Settings.</p>
    </div>
</section>

<section class="section alt" id="how">
    <div class="wrap">
        <div class="head"><p class="eyebrow">How the trial works</p><h2>Live today. Decide in <?= $days ?> days.</h2></div>
        <ol class="steps">
            <li><b>1</b><h3>Create your hotel</h3><p>Fill in the form below. Your website and staff portal are ready immediately at your own address.</p></li>
            <li><b>2</b><h3>Make it yours</h3><p>Add your logo, colours, rooms, rates and menu. We include sample rooms and dishes you can edit or delete.</p></li>
            <li><b>3</b><h3>Run it for a week</h3><p>Take bookings and orders for <?= $days ?> days, free. Then activate your plan and keep everything exactly as it is.</p></li>
        </ol>
    </div>
</section>

<section class="section" id="start">
    <div class="wrap start-grid">
        <div>
            <p class="eyebrow">Free for <?= $days ?> days</p>
            <h2>Create your hotel system today</h2>
            <p class="muted">No card, no commitment. After the trial your data is kept safe; activate a plan whenever you are ready.</p>
            <ul class="ticks">
                <li>Website at <code><?= pf_e(preg_replace('#^https?://#', '', $origin)) ?>/h/<em>your-hotel</em></code></li>
                <li>Staff portal with you as the owner (Super Admin)</li>
                <li>Sample rooms, venues and menu to start from</li>
                <li>Help by email: <a href="mailto:support@skopedigital.co.ke">support@skopedigital.co.ke</a></li>
            </ul>
        </div>
        <form class="card form" method="post" action="<?= pf_e(pf_url('platform/signup.php')) ?>" autocomplete="on">
            <input type="hidden" name="csrf" value="<?= pf_e(pf_csrf()) ?>">
            <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <?php if ($err): ?><div class="alert" role="alert"><?= pf_e($err) ?></div><?php endif; ?>
            <label>Hotel name<input name="hotel_name" required maxlength="100" value="<?= $o('hotel_name') ?>" placeholder="e.g. Lake View Hotel" data-slug-source></label>
            <label>Web address
                <span class="slug-field"><span>/h/</span><input name="slug" required pattern="[a-z0-9][a-z0-9-]{1,38}[a-z0-9]" maxlength="40" value="<?= $o('slug') ?>" placeholder="lake-view-hotel" data-slug></span>
                <small class="muted" style="font-weight:500">Your website: <b data-slug-preview data-base="<?= pf_e(preg_replace('#^https?://#', '', $origin)) ?>/h/"><?= pf_e(preg_replace('#^https?://#', '', $origin)) ?>/h/<?= $o('slug') ?: 'your-hotel' ?></b></small>
            </label>
            <div class="two">
                <label>Town / city<input name="city" maxlength="100" value="<?= $o('city') ?>" placeholder="Kisumu"></label>
                <label>Phone<input name="phone" required inputmode="tel" maxlength="20" value="<?= $o('phone') ?>" placeholder="07XX XXX XXX"></label>
            </div>
            <label>Your name<input name="owner_name" required maxlength="150" autocomplete="name" value="<?= $o('owner_name') ?>"></label>
            <label>Email<input name="email" type="email" required maxlength="150" autocomplete="email" value="<?= $o('email') ?>"></label>
            <div class="two">
                <label>Username<input name="username" required pattern="[a-z0-9._]{3,30}" maxlength="30" autocomplete="username" value="<?= $o('username') ?>" placeholder="owner"></label>
                <label>Password<input name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="8+ letters &amp; numbers"></label>
            </div>
            <label class="check"><input type="checkbox" name="agree" value="1" required> I run or work for this hotel, and Skope Digital may contact me about my trial.</label>
            <button class="btn btn-lg btn-block" type="submit">Create my hotel · free for <?= $days ?> days</button>
        </form>
    </div>
</section>

<section class="section alt" id="signin">
    <div class="wrap signin">
        <div><h2>Already have a hotel on SkopeStay?</h2><p class="muted">Enter your hotel's web address to go to your staff sign-in.</p>
            <?php if (isset($_GET['notfound'])): ?><p class="alert" style="margin-top:.8rem">We could not find a hotel at /h/<?= pf_e($_GET['notfound']) ?>. Check the address you signed up with.</p><?php endif; ?></div>
        <form class="signin-form" method="get" action="<?= pf_e(pf_url('platform/go.php')) ?>">
            <span class="slug-field"><span>/h/</span><input name="hotel" required pattern="[a-z0-9][a-z0-9-]{1,38}[a-z0-9]" placeholder="your-hotel" aria-label="Your hotel address"></span>
            <button class="btn" type="submit">Go to sign-in</button>
        </form>
    </div>
</section>

<section class="section" id="faq">
    <div class="wrap faq-wrap">
        <div class="head left"><p class="eyebrow">Questions</p><h2>Good to know.</h2></div>
        <div class="faq">
            <details open><summary>What happens when the <?= $days ?> days end?</summary><p>Your website and staff portal pause, and nothing is deleted. Email <a href="mailto:<?= pf_e(PLATFORM_BILLING_EMAIL) ?>"><?= pf_e(PLATFORM_BILLING_EMAIL) ?></a> to activate your plan and everything comes back exactly as you left it.</p></details>
            <details><summary>Is my hotel's data separate from other hotels?</summary><p>Yes. Every hotel gets its own database, its own staff accounts and its own uploads. No other hotel can see your guests, bookings or accounts.</p></details>
            <details><summary>Can I use my own domain name?</summary><p>Your hotel starts at its own SkopeStay address. Talk to us if you would like it on your own domain, such as www.yourhotel.co.ke.</p></details>
            <details><summary>Do I need to install anything?</summary><p>No. SkopeStay runs in the browser on computers, tablets and phones.</p></details>
            <details><summary>Can my staff have their own logins?</summary><p>Yes. Add receptionists, waiters, chefs, accountants and managers, each with access to only the parts they need.</p></details>
        </div>
    </div>
</section>

<section class="final-cta">
    <div class="wrap final-in">
        <div><h2>Every day on paper costs you bookings and money.</h2><p>Set up your hotel on SkopeStay in a few minutes and see the difference this week.</p></div>
        <a class="btn btn-lg" href="#start">Create yours today, free</a>
    </div>
</section>

<footer class="foot">
    <div class="wrap foot-in">
        <span>© <?= date('Y') ?> SkopeStay by <a href="https://skopedigital.co.ke/">Skope Digital</a></span>
        <span><a href="mailto:support@skopedigital.co.ke">support@skopedigital.co.ke</a> · <a href="https://skopedigital.co.ke/">More from Skope Digital</a></span>
    </div>
</footer>
<script src="<?= pf_e(pf_url('platform/assets/platform.js')) ?>?v=<?= filemtime(__DIR__ . '/assets/platform.js') ?>" defer></script>
</body>
</html>
