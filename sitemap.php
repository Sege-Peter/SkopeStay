<?php
// Served as /sitemap.xml (see .htaccess): the SkopeStay product page and the public pages of every
// hotel that is live (on trial or active). A hotel's own /h/<slug>/sitemap.xml lists just that hotel.
require __DIR__ . '/includes/config.php';
header('Content-Type: application/xml; charset=utf-8');
$origin = (defined('SITE_URL') && SITE_URL !== '') ? rtrim(SITE_URL, '/') : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . app_base_path());
$pages = [['', '1.0', 'daily'], ['about', '0.7', 'monthly'], ['careers', '0.5', 'weekly'], ['apply', '0.3', 'monthly'], ['privacy', '0.2', 'yearly'], ['terms', '0.2', 'yearly']];
$hotels = tenant() ? [tenant()] : array_filter(platform_pdo()->query('SELECT *, UNIX_TIMESTAMP(trial_ends_at) AS trial_end_ts, UNIX_TIMESTAMP(paid_until) AS paid_until_ts FROM hotels ORDER BY id')->fetchAll(), fn($h) => in_array(tenant_state($h)['state'], ['trial', 'active'], true));
$x = fn($v) => htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
// lastmod = when the page's own file last changed
$mod = fn($file) => is_file(__DIR__ . '/' . $file) ? '<lastmod>' . date('Y-m-d', filemtime(__DIR__ . '/' . $file)) . '</lastmod>' : '';
if (!tenant()) echo '  <url><loc>' . $x($origin . '/') . '</loc>' . $mod('platform/landing.php') . "<changefreq>weekly</changefreq><priority>1.0</priority></url>\n";
foreach ($hotels as $h) {
    foreach ($pages as [$path, $prio, $freq]) {
        echo '  <url><loc>' . $x($origin . '/h/' . $h['slug'] . '/' . $path) . '</loc>' . $mod(($path ?: 'index') . '.php') . '<changefreq>' . $freq . '</changefreq><priority>' . $prio . "</priority></url>\n";
    }
}
echo "</urlset>\n";
