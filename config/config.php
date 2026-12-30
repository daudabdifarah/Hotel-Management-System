<?php
/**
 * Global configuration (paths, URLs, roles, status lists, helpers). No database connection here.
 * Included at the top of every page: require_once __DIR__ . '/config.php';
 */

// --- Site ---------------------------------------------------------------
define('SITE_NAME',    'Som Hotel');
define('SITE_TAGLINE', 'Where luxury meets comfort');
define('CURRENCY',     '$');
// Cinwaanka rasmiga ah ee website-ka (link-yada e-mail-ka), tusaale: 'https://somhotel.com'
// Ha madhnaado inta aad localhost ku shaqeyneyso. Internet-ka markaad geliso waa qasab.
define('SITE_URL',     '');

// --- Paths --------------------------------------------------------------
// Project layout:   <project>/config, models, controllers, views, scripts, database
// BASE_URL is auto-detected from the web server's document root, so it works wherever the folder lives
// (XAMPP htdocs, Laragon www, or `php -S`). To force a value, replace the next lines with e.g. '/hotel'.
$__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$__root    = realpath(dirname(__DIR__));          // project root (parent of config/)
$__base    = ($__docRoot && $__root && strpos($__root, $__docRoot) === 0)
    ? str_replace('\\', '/', substr($__root, strlen($__docRoot))) : '/Hotel-Management-System';

// File-system paths
define('ROOT_PATH',     dirname(__DIR__));        // .../Hotel-Management-System
define('FRONTEND_PATH', ROOT_PATH . '/views');

// URLs
define('BASE_URL',     rtrim($__base, '/'));
define('FRONTEND_URL', BASE_URL . '/views');
define('ASSETS_URL',   FRONTEND_URL . '/assets');
define('PUBLIC_URL',   FRONTEND_URL . '/public');
define('ADMIN_URL',    FRONTEND_URL . '/admin');
// API_URL and AUTH_URL (backend endpoints) are in SECURITY SETTINGS below

// --- Roles (matches users.role ENUM in the database) ---------------------
const ROLES = ['Admin', 'Manager', 'Receptionist', 'Accountant'];

// --- Status lists (match the ENUMs in the database) ----------------------
const ROOM_STATUSES    = ['Available', 'Booked', 'Maintenance'];
const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];
const PAYMENT_STATUSES = ['Paid', 'Pending', 'Refunded'];
const PAYMENT_METHODS  = ['Cash', 'Card', 'Mobile Money'];
const USER_STATUSES    = ['Active', 'Inactive'];

// --- Helpers ------------------------------------------------------------
/** Escape output safely. */
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Build an asset URL: asset('css/global.css') */
function asset(string $path): string {
    $path = ltrim($path, '/');
    if (strpos($path, 'js/') === 0) return BASE_URL . '/scripts/' . substr($path, 3);
    return ASSETS_URL . '/' . $path;
}

/** Format money: money(120) => $120.00 */
function money($amount): string {
    return CURRENCY . number_format((float)$amount, 2);
}

/** Map any status text to a CSS badge class (see global.css). */
function status_class(string $status): string {
    return 'status-' . strtolower(str_replace(' ', '-', $status));
}

/** Load a sample-data file: sample('rooms') returns the array. */
function sample(string $name): array {
    static $data = null;
    $data ??= require ROOT_PATH . '/config/sample_data.php';
    return $data[$name] ?? [];
}

// --- SECURITY SETTINGS (one place) --------------------------------------
define('APP_DEBUG', true);            // true = show the password-reset link on screen (no mail server needed). Set FALSE in production.

define('SESSION_NAME',      'HMSSESSID');
define('SESSION_TIMEOUT',   300);     // 5 minutes of inactivity
define('REMEMBER_COOKIE',   'hms_remember');
define('REMEMBER_DAYS',     30);
define('RESET_TTL',         3600);    // password-reset link valid for 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);      // failed logins before a temporary lock
define('LOCKOUT_SECONDS',   300);
define('PASSWORD_MIN_LENGTH', 8);

// Public self-registration: new accounts get this role and must be activated by an Admin.
// (The very FIRST account on an empty system becomes an active Admin.)
define('REGISTER_DEFAULT_ROLE',   'Receptionist');
define('REGISTER_DEFAULT_STATUS', 'Inactive');

define('AUTH_URL',        BASE_URL . '/controllers/auth.php?action=');
define('APP_SECRET_FILE', __DIR__ . '/secret.php');   // auto-created on first run

define('API_URL', BASE_URL . '/controllers');
