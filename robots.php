<?php
// Served as /robots.txt (see .htaccess)
require __DIR__ . '/includes/config.php';
header('Content-Type: text/plain; charset=utf-8');
$base = rtrim(parse_url(seo_url(), PHP_URL_PATH) ?: '/', '/') . '/';
echo "User-agent: *\n";
foreach (['modules/', 'api/', 'auth/', 'includes/', 'database/', 'apply_success'] as $p) echo 'Disallow: ' . $base . $p . "\n";
echo "Allow: {$base}assets/\n\nSitemap: " . seo_url('sitemap.xml') . "\n";
