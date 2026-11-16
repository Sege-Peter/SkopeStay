<?php
// Platform helpers: free-trial sign-up (creates a hotel and its database) and the owner console.
require_once __DIR__ . '/../includes/config.php'; // platform mode: $pdo is the platform database

function pf_e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function pf_csrf(): string
{
    return $_SESSION['pf_csrf'] ??= bin2hex(random_bytes(32));
}

function pf_check_csrf(): void
{
    if (!hash_equals(pf_csrf(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function pf_url(string $path = ''): string
{
    return app_base_path() . '/' . ltrim($path, '/');
}

function pf_ip(): string
{
    return substr((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** URL-safe hotel address from a name: "Serena Beach Hotel" -> "serena-beach-hotel". */
function pf_slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s), '-'));
    return substr(preg_replace('/-+/', '-', $s), 0, 40);
}

function pf_slug_available(string $slug): bool
{
    if (!preg_match('/^[a-z0-9][a-z0-9-]{1,38}[a-z0-9]$/', $slug) || in_array($slug, TENANT_RESERVED, true)) return false;
    return tenant_find($slug) === null;
}

/**
 * Creates a hotel on a 7-day trial: its database from database/tenant_template.sql, its branding and
 * contacts, and the owner's Super Admin account. Returns the hotel row. Throws RuntimeException with a
 * message that is safe to show the visitor.
 */
function pf_create_hotel(array $in): array
{
    $p = platform_pdo();
    $name = trim(preg_replace('/\s+/', ' ', (string)($in['hotel_name'] ?? '')));
    $slug = pf_slugify((string)($in['slug'] ?? '') ?: $name);
    $owner = trim((string)($in['owner_name'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $phone = trim((string)($in['phone'] ?? ''));
    $city = trim((string)($in['city'] ?? ''));
    $user = strtolower(trim((string)($in['username'] ?? '')));
    $pass = (string)($in['password'] ?? '');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) throw new RuntimeException('Enter your hotel name (3 to 100 characters).');
    if (strlen($slug) < 3) throw new RuntimeException('Choose a web address of at least 3 letters or numbers.');
    if (!pf_slug_available($slug)) throw new RuntimeException("The address \"$slug\" is taken. Try another one.");
    if (mb_strlen($owner) < 2) throw new RuntimeException('Enter your name.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 9 || strlen($digits) > 15) throw new RuntimeException('Enter a valid phone number.');
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $user)) throw new RuntimeException('Username: 3 to 30 letters, numbers, dots or underscores.');
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) throw new RuntimeException('Password: at least 8 characters with letters and numbers.');

    // Abuse limits: per IP and per day
    $ip = pf_ip();
    $p->prepare('DELETE FROM signup_attempts WHERE created_at < NOW() - INTERVAL 2 DAY')->execute();
    $st = $p->prepare('SELECT COUNT(*) FROM signup_attempts WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 5) throw new RuntimeException('Too many sign-ups from your network. Please try again in an hour.');
    if ((int)$p->query('SELECT COUNT(*) FROM hotels WHERE created_at > NOW() - INTERVAL 1 DAY')->fetchColumn() >= 50) {
        throw new RuntimeException('Sign-ups are busy right now. Please try again later or email ' . PLATFORM_BILLING_EMAIL . '.');
    }
    $p->prepare('INSERT INTO signup_attempts (ip) VALUES (?)')->execute([$ip]);

    $db = 'ss_' . str_replace('-', '_', $slug);
    $template = __DIR__ . '/../database/tenant_template.sql';
    if (!is_file($template)) throw new RuntimeException('Sign-up is not available right now.');

    $created = false;
    try {
        $p->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $created = true;
        $h = new PDO('mysql:host=' . DB_HOST . ";dbname=$db;charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        foreach (preg_split('/;\s*\n/', file_get_contents($template)) as $sql) {
            $sql = trim(preg_replace('/^--.*$/m', '', $sql));
            if ($sql !== '') $h->exec($sql);
        }

        $words = preg_split('/\s+/', $name, 2);
        $digitsIntl = str_starts_with($digits, '0') ? '254' . substr($digits, 1) : $digits;
        $settings = [
            'hotel_name' => $name,
            'brand_word_1' => $words[0],
            'brand_word_2' => isset($words[1]) ? ' ' . $words[1] : ' ',
            'brand_subtitle' => $city !== '' ? $city : 'Hotel & Suites',
            'hotel_tagline' => 'Welcome to ' . $name,
            'meta_description' => $name . ($city !== '' ? ' in ' . $city : '') . ': comfortable rooms, dining and events, with instant online booking.',
            'footer_about' => $name . ' welcomes you to comfortable rooms, great food and warm service. Book directly with us for the best rates.',
            'contact_email' => $email, 'support_email' => $email, 'notify_email_recipient' => $email,
            'contact_phone' => $phone, 'contact_phone_alt' => '', 'whatsapp_number' => $digitsIntl,
            'contact_address' => $city !== '' ? $city . ', Kenya' : 'Kenya', 'contact_city' => $city, 'contact_country' => 'Kenya',
            'logo_url' => '', 'logo_display' => 'icon', 'favicon_url' => '', 'login_background' => '',
            'hotel_star_rating' => '', 'tax_pin' => '', 'google_maps_embed' => '',
            'show_demo_login' => '0', 'allow_public_signup' => '0', 'maintenance_mode' => '0',
            'maintenance_bypass_key' => bin2hex(random_bytes(12)),
        ];
        $up = $h->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($settings as $k => $v) $up->execute([$k, $v]);
        $h->exec("UPDATE rooms SET status = 'Available'");
        foreach (['social_facebook', 'social_instagram', 'social_x', 'social_linkedin', 'social_tiktok', 'social_youtube'] as $k) $up->execute([$k, '']);

        $h->prepare("INSERT INTO users (username, full_name, email, phone, password, role, is_active) VALUES (?, ?, ?, ?, ?, 'Manager', 1)")
            ->execute([$user, $owner, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
        $uid = (int)$h->lastInsertId();
        $h->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, 1)')->execute([$uid]); // 1 = Super Admin
        $h->prepare("INSERT INTO audit_logs (user_id, action, module, details, ip_address) VALUES (?, 'signup', 'Platform', ?, ?)")
            ->execute([$uid, 'Hotel created on a ' . TRIAL_DAYS . '-day free trial', $ip]);

        $p->prepare('INSERT INTO hotels (slug, name, db_name, owner_name, owner_email, owner_phone, city, status, trial_ends_at, created_ip)
                     VALUES (?, ?, ?, ?, ?, ?, ?, \'trial\', NOW() + INTERVAL ' . (int)TRIAL_DAYS . ' DAY, ?)')
            ->execute([$slug, $name, $db, $owner, $email, $phone, $city, $ip]);
    } catch (Throwable $e) {
        error_log('[SkopeStay signup] ' . $slug . ': ' . $e->getMessage());
        if ($created) {
            try { $p->exec("DROP DATABASE IF EXISTS `$db`"); } catch (Throwable $e2) { error_log('[SkopeStay signup] cleanup: ' . $e2->getMessage()); }
        }
        throw new RuntimeException('We could not create your hotel just now. Please try again in a minute.');
    }
    return tenant_find($slug);
}
