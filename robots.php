<?php
// Served as /robots.txt (see .htaccess)
require __DIR__ . '/includes/config.php';
header('Content-Type: text/plain; charset=utf-8');
$b = app_base_path() . '/';
echo "User-agent: *\n";
foreach (['platform/', 'modules/', 'api/', 'auth/', 'includes/', 'database/', 'h/*/modules/', 'h/*/api/', 'h/*/auth/', 'h/*/apply_success'] as $p) {
    echo 'Disallow: ' . $b . $p . "\n";
}
$origin = (defined('SITE_URL') && SITE_URL !== '') ? rtrim(SITE_URL, '/') : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . app_base_path());
echo "\nSitemap: $origin/sitemap.xml\n";
