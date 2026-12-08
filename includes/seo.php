<?php
// SEO and link previews for the public website.
// A page sets $seo before including public_head.php:
//   $seo = ['title' => ..., 'description' => ..., 'path' => 'about', 'image' => 'about',
//           'noindex' => false, 'type' => 'website', 'jsonld' => [ ...schema.org objects ]];
// Every key is optional. Link-preview images live in assets/img/og/ (tools/og-images.js).

/** Public origin, e.g. https://home.skopedigital.co.ke. SITE_URL (includes/config.local.php) on a server. */
function seo_origin(): string
{
    if (defined('SITE_URL') && SITE_URL !== '') return rtrim(SITE_URL, '/') . (function_exists('tenant_base') ? tenant_base() : '');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    $host = preg_replace('/[^a-z0-9.:\-\[\]]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https://' : 'http://') . $host . (function_exists('tenant_base') ? tenant_base() : '');
}

/** Absolute URL for a site path such as 'about' or '' (home). */
function seo_url(string $path = ''): string
{
    return seo_origin() . '/' . ltrim($path, '/');
}

/** Absolute URL of a link-preview image (falls back to the home card, then the logo). */
function seo_image(string $name = 'home'): array
{
    // Branded cards per hotel live in assets/img/og/<slug>/ (tools/og-images.js)
    $slug = function_exists('tenant') && tenant() ? tenant()['slug'] : 'demo';
    foreach ([$name, 'home'] as $n) {
        $rel = 'assets/img/og/' . $slug . '/' . preg_replace('/[^a-z0-9-]/', '', $n) . '.jpg';
        $file = __DIR__ . '/../' . $rel;
        if (is_file($file)) {
            return ['url' => seo_url($rel) . '?v=' . filemtime($file), 'width' => 1200, 'height' => 630];
        }
    }
    // No card yet: the hotel's own logo if uploaded, otherwise the resort photo used on the website
    $logo = brand('logo_url');
    if ($logo !== '' && strpos($logo, 'assets/uploads/') === 0) {
        return ['url' => seo_url($logo), 'width' => null, 'height' => null];
    }
    return ['url' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=1200&h=630&auto=format&fit=crop', 'width' => 1200, 'height' => 630];
}

/** Absolute URL of the property's logo (for structured data). */
function seo_logo(): string
{
    $logo = brand('logo_url');
    return preg_match('#^https?://#', $logo) ? $logo : seo_url(str_replace(' ', '%20', ltrim($logo, '/')));
}

/** The <head> tags: description, robots, canonical, Open Graph, Twitter card and JSON-LD. */
function seo_tags(array $o): string
{
    global $pdo;
    $name = brand('hotel_name');
    $title = $o['title'] ?? $name;
    $desc = $o['description'] ?? get_setting($pdo, 'meta_description', '');
    if ($desc === '') $desc = $name . ' – ' . brand('hotel_tagline');
    $desc = mb_strimwidth(trim(preg_replace('/\s+/', ' ', $desc)), 0, 165, '…');
    $url = seo_url($o['path'] ?? '');
    $img = seo_image($o['image'] ?? 'home');
    $alt = $o['image_alt'] ?? $title;
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

    $t = [];
    $t[] = '<meta name="description" content="' . $h($desc) . '">';
    if (!empty($o['noindex'])) {
        $t[] = '<meta name="robots" content="noindex, follow">';
    } else {
        $t[] = '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">';
        $t[] = '<link rel="canonical" href="' . $h($url) . '">';
    }
    $t[] = '<meta property="og:site_name" content="' . $h($name) . '">';
    $t[] = '<meta property="og:locale" content="en_KE">';
    $t[] = '<meta property="og:type" content="' . $h($o['type'] ?? 'website') . '">';
    $t[] = '<meta property="og:url" content="' . $h($url) . '">';
    $t[] = '<meta property="og:title" content="' . $h($title) . '">';
    $t[] = '<meta property="og:description" content="' . $h($desc) . '">';
    $t[] = '<meta property="og:image" content="' . $h($img['url']) . '">';
    $t[] = '<meta property="og:image:secure_url" content="' . $h($img['url']) . '">';
    if ($img['width']) {
        $t[] = '<meta property="og:image:type" content="image/jpeg">';
        $t[] = '<meta property="og:image:width" content="' . (int)$img['width'] . '">';
        $t[] = '<meta property="og:image:height" content="' . (int)$img['height'] . '">';
    }
    $t[] = '<meta property="og:image:alt" content="' . $h($alt) . '">';
    $t[] = '<meta name="twitter:card" content="summary_large_image">';
    $t[] = '<meta name="twitter:title" content="' . $h($title) . '">';
    $t[] = '<meta name="twitter:description" content="' . $h($desc) . '">';
    $t[] = '<meta name="twitter:image" content="' . $h($img['url']) . '">';
    $t[] = '<meta name="twitter:image:alt" content="' . $h($alt) . '">';
    $x = trim((string)get_setting($pdo, 'social_x', ''));
    if (preg_match('#(?:x|twitter)\.com/@?([A-Za-z0-9_]{1,15})#', $x, $m) || preg_match('/^@?([A-Za-z0-9_]{1,15})$/', $x, $m)) {
        $t[] = '<meta name="twitter:site" content="@' . $h($m[1]) . '">';
    }
    foreach ($o['jsonld'] ?? [] as $ld) {
        $t[] = '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }
    return "    " . implode("\n    ", $t) . "\n";
}

/** schema.org BreadcrumbList: [['Home', ''], ['About', 'about']] */
function seo_breadcrumbs(array $items): array
{
    $list = [];
    foreach (array_values($items) as $i => [$label, $path]) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => seo_url($path)];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

/** Social profile links from Settings → Website & Social, for schema.org sameAs. */
function seo_same_as(): array
{
    global $pdo;
    $out = [];
    foreach (['social_facebook', 'social_instagram', 'social_x', 'social_linkedin', 'social_tiktok', 'social_youtube'] as $k) {
        $v = trim((string)get_setting($pdo, $k, ''));
        if (preg_match('#^https?://#', $v)) $out[] = $v;
    }
    return $out;
}

/** schema.org Hotel for the home page, built from Settings and the live room list. */
function seo_hotel_jsonld(): array
{
    global $pdo;
    $s = fn($k, $d = '') => trim((string)get_setting($pdo, $k, $d));
    $currency = $s('currency_code', 'KES') ?: 'KES';
    $rooms = [];
    try {
        $rooms = $pdo->query("SELECT COALESCE(NULLIF(room_name, ''), type) AS name, type, price, description, features
                              FROM rooms WHERE display_on_website = 1 ORDER BY price DESC")->fetchAll();
    } catch (Throwable $e) {
        error_log('[seo] rooms: ' . $e->getMessage());
    }
    $prices = array_map(fn($r) => (float)$r['price'], $rooms);

    // One entry per room type, with its lowest nightly rate
    $types = [];
    foreach ($rooms as $r) {
        $key = $r['name'];
        if (!isset($types[$key]) || (float)$r['price'] < $types[$key]['price']) {
            $types[$key] = ['price' => (float)$r['price'], 'description' => $r['description'], 'features' => $r['features']];
        }
    }
    $offers = [];
    foreach ($types as $typeName => $t) {
        $offers[] = [
            '@type' => 'Offer',
            'name' => $typeName,
            'url' => seo_url('#rooms'),
            'priceCurrency' => $currency,
            'price' => number_format($t['price'], 2, '.', ''),
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format($t['price'], 2, '.', ''), 'priceCurrency' => $currency, 'unitText' => 'night'],
            'itemOffered' => array_filter([
                '@type' => 'HotelRoom',
                'name' => $typeName,
                'description' => $t['description'] ? mb_strimwidth(strip_tags($t['description']), 0, 300, '…') : null,
                'amenityFeature' => array_values(array_map(fn($f) => ['@type' => 'LocationFeatureSpecification', 'name' => trim($f), 'value' => true],
                    array_filter(array_slice(explode(',', (string)$t['features']), 0, 6), fn($f) => trim($f) !== ''))),
            ]),
        ];
    }

    $amenities = ['Swimming pool', 'Restaurant', 'Wi-Fi', 'Spa', 'Event halls', 'Airport transfer', '24-hour front desk'];
    $hotel = [
        '@context' => 'https://schema.org',
        '@type' => 'Hotel',
        '@id' => seo_url('#hotel'),
        'name' => brand('hotel_name'),
        'description' => $s('meta_description') ?: brand('hotel_tagline'),
        'slogan' => brand('hotel_tagline'),
        'url' => seo_url(),
        'logo' => seo_logo(),
        'image' => [seo_image('home')['url']],
        'telephone' => $s('contact_phone') ?: null,
        'email' => $s('contact_email') ?: null,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $s('contact_address') ?: null,
            'addressLocality' => $s('contact_city') ?: null,
            'addressCountry' => $s('contact_country') === 'Kenya' ? 'KE' : ($s('contact_country') ?: null),
        ]),
        'checkinTime' => $s('checkin_time') ?: null,
        'checkoutTime' => $s('checkout_time') ?: null,
        'currenciesAccepted' => $currency,
        'paymentAccepted' => 'M-Pesa, Credit Card, Cash',
        'priceRange' => $prices ? $s('currency_symbol', 'KSh') . ' ' . number_format(min($prices)) . ' – ' . number_format(max($prices)) . ' per night' : null,
        'starRating' => (int)$s('hotel_star_rating') > 0 ? ['@type' => 'Rating', 'ratingValue' => (int)$s('hotel_star_rating')] : null,
        'amenityFeature' => array_map(fn($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a, 'value' => true], $amenities),
        'makesOffer' => $offers ?: null,
        'sameAs' => seo_same_as() ?: null,
        // Lets search engines show a "Book" action that opens the booking sheet
        'potentialAction' => [
            '@type' => 'ReserveAction',
            'target' => ['@type' => 'EntryPoint', 'urlTemplate' => seo_url('?book=true'), 'actionPlatform' => ['http://schema.org/DesktopWebPlatform', 'http://schema.org/MobileWebPlatform']],
            'result' => ['@type' => 'LodgingReservation', 'name' => 'Room booking'],
        ],
    ];
    return array_filter($hotel, fn($v) => $v !== null && $v !== []);
}
