<?php
// Served as /sitemap.xml (see .htaccess): the public pages of the property website
require __DIR__ . '/includes/config.php';
header('Content-Type: application/xml; charset=utf-8');
$pages = [
    ['', '1.0', 'daily', 'index.php', 'home'],
    ['about', '0.7', 'monthly', 'about.php', 'about'],
    ['careers', '0.6', 'weekly', 'careers.php', 'careers'],
    ['apply', '0.4', 'monthly', 'apply.php', null],
    ['privacy', '0.2', 'yearly', 'privacy.php', null],
    ['terms', '0.2', 'yearly', 'terms.php', null],
];
$x = fn($v) => htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($pages as [$path, $prio, $freq, $file, $img]) {
    echo '  <url><loc>' . $x(seo_url($path)) . '</loc><lastmod>' . date('Y-m-d', filemtime(__DIR__ . '/' . $file)) . '</lastmod>'
        . '<changefreq>' . $freq . '</changefreq><priority>' . $prio . '</priority>';
    if ($img) echo '<image:image><image:loc>' . $x(seo_image($img)['url']) . '</image:loc><image:title>' . $x(brand('hotel_name')) . '</image:title></image:image>';
    echo "</url>\n";
}
echo "</urlset>\n";
