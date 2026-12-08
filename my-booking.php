<?php
require_once 'includes/config.php';
$cancel_hours = (int)get_setting($pdo, 'guest_cancel_hours', '24');
$reception = get_setting($pdo, 'contact_phone', '');
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth overflow-x-hidden w-full">
<head>
    <title>My booking | <?= e(brand('hotel_name')) ?></title>
<?php
$seo = ['title' => 'My booking | ' . brand('hotel_name'), 'description' => 'View your booking ticket or cancel a booking at ' . brand('hotel_name') . '.', 'path' => 'my-booking', 'image' => 'my-booking', 'noindex' => true];
include 'includes/public_head.php'; ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/booking.css') ?>?v=1">
</head>
<body class="bg-[#F8FAFC] text-navy relative overflow-x-hidden flex flex-col min-h-screen">
<?php include 'includes/public_header.php'; ?>

<main class="flex-1 w-full max-w-2xl mx-auto px-4 sm:px-6 pt-28 lg:pt-36 pb-28 font-ui">
    <div class="flex items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-navy">My booking</h1>
            <p class="text-sm text-gray-500 mt-1">Your tickets, upcoming stays and cancellations.</p>
        </div>
        <button type="button" onclick="openBookingWizard()" class="bk-btn accent shrink-0 !py-3 !px-4"><span class="material-symbols-outlined">add</span><span class="hidden sm:inline">New booking</span></button>
    </div>

    <div class="mb-tabs" role="tablist" aria-label="Bookings">
        <button type="button" role="tab" aria-selected="true" data-tab="upcoming">Upcoming<span class="n" data-count="upcoming"></span></button>
        <button type="button" role="tab" aria-selected="false" data-tab="completed">Completed<span class="n" data-count="completed"></span></button>
        <button type="button" role="tab" aria-selected="false" data-tab="cancelled">Cancelled<span class="n" data-count="cancelled"></span></button>
    </div>

    <div id="mb-list" class="space-y-4 mt-5" aria-live="polite"></div>

    <section class="mt-8 bg-white border border-gray-100 rounded-3xl p-5 sm:p-6 shadow-luxury">
        <h2 class="font-bold text-lg text-navy flex items-center gap-2"><span class="material-symbols-outlined text-gold">search</span> Find a booking</h2>
        <p class="text-xs text-gray-400 mt-1 mb-4">Booked on another device? Enter the reference from your ticket and the email you booked with.</p>
        <form id="mb-find" class="grid grid-cols-1 sm:grid-cols-[1fr_1.4fr_auto] gap-3" novalidate>
            <div class="bk-field !mb-0"><span class="material-symbols-outlined">confirmation_number</span>
                <input class="bk-input" name="ref" required maxlength="20" placeholder="BK-00012" aria-label="Booking reference" autocapitalize="characters"></div>
            <div class="bk-field !mb-0"><span class="material-symbols-outlined">mail</span>
                <input class="bk-input" name="email" type="email" required maxlength="100" placeholder="Email used to book" aria-label="Email address" autocomplete="email"></div>
            <button class="bk-btn" type="submit">Find</button>
        </form>
        <p id="mb-find-msg" class="bk-error !mt-3 !mb-0" role="alert" hidden></p>
    </section>

    <?php if ($reception): ?>
    <p class="text-center text-xs text-gray-400 mt-6">Need to change dates or a confirmed booking? Call reception on <a class="text-navy font-semibold" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $reception)) ?>"><?= e($reception) ?></a>.</p>
    <?php endif; ?>
</main>

<!-- Ticket sheet -->
<div id="mb-ticket-sheet" class="bk-sheet-wrap" hidden>
    <div class="bk-backdrop" data-close></div>
    <div class="bk-sheet" role="dialog" aria-modal="true" aria-labelledby="mb-ticket-title">
        <div class="bk-handle" aria-hidden="true"></div>
        <div class="bk-head">
            <span></span>
            <div><h3 id="mb-ticket-title" tabindex="-1">Booking ticket</h3><p>Show this at reception</p></div>
            <button type="button" class="bk-icon-btn" data-close aria-label="Close"><span class="material-symbols-outlined">close</span></button>
        </div>
        <div class="bk-body" style="background:#f4f6fa"><div id="mb-ticket"></div><p class="bk-muted text-center mt-3" id="mb-ticket-note"></p></div>
        <div class="bk-foot"><button type="button" class="bk-btn ghost wide" onclick="window.print()"><span class="material-symbols-outlined">print</span> Save or print</button></div>
    </div>
</div>

<!-- Cancel sheet -->
<div id="mb-cancel-sheet" class="bk-sheet-wrap" hidden>
    <div class="bk-backdrop" data-close></div>
    <div class="bk-sheet" role="dialog" aria-modal="true" aria-labelledby="mb-cancel-title">
        <div class="bk-handle" aria-hidden="true"></div>
        <div class="bk-head">
            <span></span>
            <div><h3 id="mb-cancel-title" tabindex="-1">Cancel booking</h3><p id="mb-cancel-sub"></p></div>
            <button type="button" class="bk-icon-btn" data-close aria-label="Close"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form id="mb-cancel-form" class="bk-body">
            <p class="text-sm text-gray-500 mb-3">Please tell us why you are cancelling.</p>
            <div class="mb-reasons">
                <?php foreach (['My plans changed', 'I found another place to stay', 'I booked the wrong dates', 'The price is too high'] as $i => $r): ?>
                <label><input type="radio" name="reason" value="<?= e($r) ?>" <?= $i === 0 ? 'checked' : '' ?>> <?= e($r) ?></label>
                <?php endforeach; ?>
                <label><input type="radio" name="reason" value="other"> Another reason</label>
            </div>
            <textarea class="bk-input no-ic" name="other" maxlength="200" placeholder="Tell us more (optional)" aria-label="Other reason"></textarea>
            <div class="bk-note"><span class="material-symbols-outlined">info</span><span>No payment was taken for this booking, so there is nothing to refund. Cancelling can't be undone.</span></div>
            <p id="mb-cancel-msg" class="bk-error !mt-3" role="alert" hidden></p>
        </form>
        <div class="bk-foot">
            <button type="button" class="bk-btn ghost" data-close>Keep booking</button>
            <button type="submit" form="mb-cancel-form" class="bk-btn danger" style="flex:1" id="mb-cancel-go">Yes, cancel</button>
        </div>
    </div>
</div>

<!-- Cancelled confirmation -->
<div id="mb-done-sheet" class="bk-sheet-wrap" hidden>
    <div class="bk-backdrop" data-close></div>
    <div class="bk-sheet" role="dialog" aria-modal="true" aria-labelledby="mb-done-title">
        <div class="bk-handle" aria-hidden="true"></div>
        <div class="bk-body bk-success" style="padding-top:28px">
            <div class="bk-success-ic"><span class="material-symbols-outlined">check</span></div>
            <h4 id="mb-done-title" tabindex="-1">Booking cancelled</h4>
            <p class="bk-muted" id="mb-done-text"></p>
        </div>
        <div class="bk-foot"><button type="button" class="bk-btn wide" data-close>Done</button></div>
    </div>
</div>

<script>function openBookingWizard() { window.location.href = './?book=true'; }</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
<script src="<?= asset_url('assets/js/booking-common.js') ?>?v=1" defer></script>
<script src="<?= asset_url('assets/js/my-booking.js') ?>?v=1" defer></script>
<?php include 'includes/public_footer.php'; ?>
</html>
