<?php
// "Already have a hotel?" box: jump to that hotel's staff sign-in.
require_once __DIR__ . '/lib.php';
$slug = strtolower(trim((string)($_GET['hotel'] ?? '')));
$slug = preg_replace('#^.*?/h/#', '', $slug);
$slug = trim(preg_replace('/[^a-z0-9-]/', '', $slug), '-');
if ($slug !== '' && tenant_find($slug)) {
    header('Location: ' . pf_url('h/' . $slug . '/auth/login'), true, 303);
} else {
    $_SESSION['pf_signup_error'] = '';
    header('Location: ' . pf_url() . '?notfound=' . rawurlencode($slug) . '#signin', true, 303);
}
