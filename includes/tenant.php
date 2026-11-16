<?php
// Multi-hotel (SaaS) support. Every hotel has its own database; the platform database lists them.
//
//   https://home.skopedigital.co.ke/                 SkopeStay product page + free-trial sign-up (platform)
//   https://home.skopedigital.co.ke/h/<slug>/...      one hotel's website, staff portal and API
//
// .htaccess rewrites /h/<slug>/<path> to <path> and passes <slug> in the SS_TENANT variable.
// This file is loaded by config.php before the database connection opens.

defined('PLATFORM_DB') || define('PLATFORM_DB', 'skopestay_platform');
defined('TRIAL_DAYS') || define('TRIAL_DAYS', 7);
defined('DEMO_SLUG') || define('DEMO_SLUG', 'demo');
defined('PLATFORM_BILLING_EMAIL') || define('PLATFORM_BILLING_EMAIL', 'billing@skopedigital.co.ke');

/** Slugs that can never be a hotel address. */
const TENANT_RESERVED = ['h', 'www', 'api', 'admin', 'app', 'auth', 'assets', 'modules', 'includes', 'database', 'platform',
    'tools', 'login', 'signup', 'register', 'console', 'support', 'billing', 'help', 'mail', 'static', 'skopestay', 'skope', 'root', 'test'];

/** The /h/<slug> the request came in on (set by .htaccess), or '' for the platform pages. */
function tenant_requested_slug(): string
{
    foreach ($_SERVER as $k => $v) {
        if (preg_match('/^(REDIRECT_)*SS_TENANT$/', $k) && is_string($v) && preg_match('/^[a-z0-9][a-z0-9-]{1,38}[a-z0-9]$/', $v)) {
            return $v;
        }
    }
    return '';
}

/** Folder the app is installed in, as a URL path ('' on the server, '/SkopeStay' locally). */
function app_base_path(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/(modules|auth|api|platform)$#', '', rtrim($dir, '/'));
    return $base = ($dir === '/' ? '' : $dir);
}

function platform_pdo(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . PLATFORM_DB . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . PLATFORM_DB . '`');
    platform_schema($pdo);
    return $pdo;
}

function platform_schema(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS hotels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(40) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        db_name VARCHAR(64) NOT NULL UNIQUE,
        owner_name VARCHAR(150) NOT NULL DEFAULT '',
        owner_email VARCHAR(150) NOT NULL DEFAULT '',
        owner_phone VARCHAR(40) NOT NULL DEFAULT '',
        city VARCHAR(100) NOT NULL DEFAULT '',
        status ENUM('trial','active','suspended') NOT NULL DEFAULT 'trial',
        trial_ends_at DATETIME NULL,
        paid_until DATETIME NULL,
        notes TEXT NULL,
        created_ip VARCHAR(45) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY (status), KEY (owner_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS signup_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY (ip, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // The original single-hotel database becomes the public demo
    $n = (int)$pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
    if ($n === 0 && defined('DB_NAME')) {
        $pdo->prepare("INSERT INTO hotels (slug, name, db_name, status, notes) VALUES (?, 'SkopeStay demo resort', ?, 'active', 'Public demo')")
            ->execute([DEMO_SLUG, DB_NAME]);
    }
}

function tenant_find(string $slug): ?array
{
    $st = platform_pdo()->prepare('SELECT *, UNIX_TIMESTAMP(trial_ends_at) AS trial_end_ts, UNIX_TIMESTAMP(paid_until) AS paid_until_ts FROM hotels WHERE slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

/** 'active', 'trial' (with days left) or 'expired' / 'suspended'. */
function tenant_state(array $h): array
{
    if ($h['status'] === 'suspended') return ['state' => 'suspended', 'days_left' => 0];
    if ($h['status'] === 'active') {
        if (!empty($h['paid_until_ts']) && (int)$h['paid_until_ts'] < time()) return ['state' => 'expired', 'days_left' => 0];
        return ['state' => 'active', 'days_left' => null];
    }
    $end = (int)($h['trial_end_ts'] ?? 0); // from MySQL, so no PHP/MySQL timezone mismatch
    if (!$end || $end < time()) return ['state' => 'expired', 'days_left' => 0];
    return ['state' => 'trial', 'days_left' => max(1, (int)ceil(($end - time()) / 86400)), 'ends' => $end];
}

/** Upload folder for the current hotel, relative to the app root, e.g. assets/uploads/h/serena/rooms/ (demo keeps the old folders). */
function tenant_upload_rel(string $kind): string
{
    $t = tenant();
    $kind = preg_replace('/[^a-z]/', '', $kind);
    return 'assets/uploads/' . ($t && $t['slug'] !== DEMO_SLUG ? 'h/' . $t['slug'] . '/' : '') . $kind . '/';
}

/** Current hotel (null on platform pages). */
function tenant(): ?array
{
    return $GLOBALS['__ss_tenant'] ?? null;
}

/** URL path of the current hotel, e.g. /h/serena (empty on platform pages). */
function tenant_base(): string
{
    $t = tenant();
    return $t ? app_base_path() . '/h/' . $t['slug'] : app_base_path();
}

function tenant_pause_page(array $h, string $state): void
{
    $isApi = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
    http_response_code(402);
    if ($isApi) {
        header('Content-Type: application/json');
        exit(json_encode(['success' => false, 'message' => 'This hotel account is paused. Please renew the subscription.']));
    }
    $name = htmlspecialchars($h['name'], ENT_QUOTES, 'UTF-8');
    $msg = $state === 'suspended'
        ? 'This hotel account is paused. Please contact Skope Digital.'
        : 'The free trial for this hotel has ended. Nothing has been deleted: as soon as the plan is activated, the website and staff portal come back exactly as they were.';
    $mail = PLATFORM_BILLING_EMAIL;
    exit('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . $name . ' · Paused</title></head><body style="margin:0;font-family:system-ui,Segoe UI,Roboto,sans-serif;background:#0f172a;color:#e2e8f0;display:grid;place-items:center;min-height:100vh;padding:24px">'
        . '<div style="max-width:520px;text-align:center"><div style="font-size:44px">⏸</div><h1 style="color:#fff;font-size:26px;margin:10px 0">' . $name . '</h1>'
        . '<p style="line-height:1.6;color:#cbd5e1">' . $msg . '</p>'
        . '<p style="margin-top:24px"><a href="mailto:' . $mail . '?subject=' . rawurlencode('Activate SkopeStay: ' . $h['name'] . ' (' . $h['slug'] . ')') . '" style="background:#38bdf8;color:#0f172a;padding:12px 22px;border-radius:10px;font-weight:700;text-decoration:none">Activate this hotel</a></p>'
        . '<p style="font-size:13px;color:#94a3b8;margin-top:18px">' . $mail . '</p></div></body></html>');
}

/**
 * Decide which hotel this request is for and return the database to use.
 * Platform pages (no /h/<slug>) get the platform database name and tenant() === null.
 */
function tenant_boot(): string
{
    $slug = tenant_requested_slug();
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $isPlatformScript = PHP_SAPI === 'cli' || preg_match('#/(platform/[a-z_-]+|robots|sitemap)\.php$#', $script);

    if ($slug === '') {
        if ($isPlatformScript) return '';
        // Old single-hotel addresses (/about, /modules/...) now belong to the demo hotel
        if (preg_match('#/index\.php$#', $script) && in_array(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), [app_base_path() . '/', app_base_path() . '/index.php', app_base_path()], true)) {
            return ''; // root: product landing page (index.php hands over to platform/landing.php)
        }
        $path = substr((string)($_SERVER['REQUEST_URI'] ?? '/'), strlen(app_base_path()));
        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            header('Location: ' . app_base_path() . '/h/' . DEMO_SLUG . preg_replace('#\.php(?=$|\?)#', '', $path), true, 301);
            exit;
        }
        http_response_code(404);
        exit('Not found');
    }

    $h = tenant_find($slug);
    if (!$h || !preg_match('/^[A-Za-z0-9_]+$/', $h['db_name'])) {
        http_response_code(404);
        exit('<!doctype html><meta charset="utf-8"><title>Hotel not found</title><body style="font-family:system-ui;padding:60px;text-align:center"><h1>Hotel not found</h1><p>There is no hotel at this address.</p><p><a href="' . app_base_path() . '/">SkopeStay</a></p>');
    }
    $GLOBALS['__ss_tenant'] = $h + tenant_state($h);
    if (in_array(tenant()['state'], ['expired', 'suspended'], true) && !$isPlatformScript) {
        tenant_pause_page($h, tenant()['state']);
    }

    // One session per hotel: separate cookie name and path, and never shared across hotels
    if (session_status() === PHP_SESSION_NONE) {
        session_name('SSH_' . substr(md5($slug), 0, 10));
        session_set_cookie_params(['path' => tenant_base() . '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
        session_start();
        if (($_SESSION['__tenant'] ?? $slug) !== $slug) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['__tenant'] = $slug;
    }
    return $h['db_name'];
}
