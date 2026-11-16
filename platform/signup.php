<?php
// Free-trial sign-up: creates the hotel, then sends the owner to their new staff sign-in.
require_once __DIR__ . '/lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . pf_url() . '#start', true, 303);
    exit;
}
pf_check_csrf();
$fields = ['hotel_name', 'slug', 'city', 'phone', 'owner_name', 'email', 'username'];
$old = array_intersect_key(array_map(fn($v) => is_string($v) ? mb_substr($v, 0, 150) : '', $_POST), array_flip($fields));
try {
    if (trim((string)($_POST['website'] ?? '')) !== '') throw new RuntimeException('Please try again.'); // honeypot
    if (empty($_POST['agree'])) throw new RuntimeException('Please tick the confirmation box.');
    $hotel = pf_create_hotel($_POST);
    $_SESSION['pf_created'] = $hotel['slug'];
    header('Location: ' . pf_url('h/' . $hotel['slug'] . '/auth/login?welcome=1&u=' . rawurlencode(strtolower(trim($_POST['username'])))), true, 303);
} catch (RuntimeException $e) {
    $_SESSION['pf_signup_error'] = $e->getMessage();
    $_SESSION['pf_signup_old'] = $old;
    header('Location: ' . pf_url() . '#start', true, 303);
}
