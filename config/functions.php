<?php
/**
 * GENERAL HELPERS (no session logic here, see auth.php).
 * e(), asset(), money() already live in config/config.php.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/** True for jQuery AJAX calls (jQuery sends X-Requested-With). */
function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

/** Send a JSON response and stop. */
function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    close_db();                       // Chapter 7, tallaabada 6-aad
    exit;
}

function close_db(): void
{
    global $conn;
    if ($conn instanceof mysqli) { $conn->close(); $conn = null; }
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Trimmed string from $_POST. */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function valid_email(string $v): bool    { return filter_var($v, FILTER_VALIDATE_EMAIL) !== false; }
// Magaca: xarfo, boos, dhibic, ' iyo - oo keliya (2-100)
function valid_name(string $v): bool     { return str_len($v) >= 2 && str_len($v) <= 100 && preg_match("/^\p{L}[\p{L}\p{M} .'’-]*$/u", $v) === 1; }
// Telefoon: madhan waa la oggol yahay, haddii kale ugu yaraan 6 lambar
function valid_phone(string $v): bool    { return $v === '' || (preg_match('/^\+?[0-9\-\s()]{6,20}$/', $v) === 1 && preg_match_all('/\d/', $v) >= 6); }
function valid_username(string $v): bool { return (bool)preg_match('/^[A-Za-z0-9._-]{3,50}$/', $v); }

/** Returns an error message, or null when the password is acceptable. */
function password_error(string $p): ?string
{
    if (strlen($p) < PASSWORD_MIN_LENGTH) return 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Password must contain letters and numbers.';
    if (strlen($p) > 72) return 'Password is too long (max 72 characters).';
    return null;
}

function base64url_encode(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function base64url_decode(string $s): string|false { return base64_decode(strtr($s, '-_', '+/'), true); }

/** Length / substring that work with or without the mbstring extension. */
function str_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }
function str_sub(string $s, int $start, ?int $len = null): string
{
    return function_exists('mb_substr') ? mb_substr($s, $start, $len) : substr($s, $start, $len);
}


/**
 * Normalises whatever is stored in users.profile_picture to a path relative to /frontend
 * (or a full URL). Accepts: "assets/uploads/profiles/x.jpg", "x.jpg" (bare file name),
 * "/uploads/x.jpg", "frontend/assets/...", or "https://...". Returns null when empty.
 */
function profile_picture_path(?string $value): ?string
{
    $v = trim((string)$value);
    if ($v === '') return null;
    if (preg_match('#^(https?:)?//#i', $v)) return $v;
    $v = ltrim(str_replace('\\', '/', $v), '/');
    $v = preg_replace('#^(?:.*/)?frontend/#', '', $v);
    $v = strpos($v, '/') === false ? 'assets/uploads/profiles/' . $v : $v;
    return $v;
}

/** Full browser URL for a stored profile picture, or null. */
function profile_picture_url(?string $value): ?string
{
    $p = profile_picture_path($value);
    if ($p === null) return null;
    return preg_match('#^(https?:)?//#i', $p) ? $p : FRONTEND_URL . '/' . $p;
}

/**
 * Clean avatar markup: initials are always rendered underneath, the picture sits on top.
 * If the picture is missing or fails to load, the <img> removes itself and the initials show.
 */
function avatar_html(?string $picture, string $initials, string $extraClass = ''): string
{
    $url = profile_picture_url($picture);
    $img = $url ? '<img src="' . e($url) . '" alt="" loading="lazy" onerror="this.remove()">' : '';
    return '<span class="avatar ' . e($extraClass) . '">' . e($initials) . $img . '</span>';
}


/**
 * PROFILE PICTURE UPLOADS
 * Checks: upload error, size limit, real MIME type (not the file name), valid image data,
 * sane dimensions. Saved with a random unique name; the extension comes from the detected type.
 */
const PROFILE_DIR        = FRONTEND_PATH . '/assets/uploads/profiles';
const PROFILE_PATH       = 'assets/uploads/profiles';          // value stored in users.profile_picture
const PROFILE_MAX_BYTES  = 2 * 1024 * 1024;                    // 2 MB
const PROFILE_TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** Returns an error message, or null when the file is acceptable. A missing file is acceptable. */
function profile_upload_error(array $file): ?string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) return null;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return 'The picture is too large (max 2 MB).';
    if ($err !== UPLOAD_ERR_OK) return 'The picture could not be uploaded. Please try again.';
    if (($file['size'] ?? 0) > PROFILE_MAX_BYTES) return 'The picture is too large (max 2 MB).';
    if (!is_uploaded_file($file['tmp_name'])) return 'Invalid upload.';

    $info = @getimagesize($file['tmp_name']);                  // fails for anything that is not a real image
    $mime = $info['mime'] ?? '';
    if (function_exists('finfo_open')) {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        $detected = finfo_file($f, $file['tmp_name']);
        finfo_close($f);
        if ($detected !== $mime) return 'The file is not a valid image.';
    }
    if (!isset(PROFILE_TYPES[$mime])) return 'Only JPG, PNG or WebP pictures are allowed.';
    if ($info[0] > 6000 || $info[1] > 6000) return 'The picture dimensions are too large (max 6000 px).';
    return null;
}

/** Saves an already-validated upload. Returns the path to store in the database, or null if no file was sent. */
function store_profile_picture(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $info = getimagesize($file['tmp_name']);
    $name = bin2hex(random_bytes(16)) . '.' . PROFILE_TYPES[$info['mime']];
    if (!is_dir(PROFILE_DIR) && !mkdir(PROFILE_DIR, 0755, true)) throw new RuntimeException('Cannot create the uploads folder.');
    if (!move_uploaded_file($file['tmp_name'], PROFILE_DIR . '/' . $name)) throw new RuntimeException('Cannot save the uploaded picture.');
    @chmod(PROFILE_DIR . '/' . $name, 0644);
    return PROFILE_PATH . '/' . $name;
}

/** Deletes a stored picture. Only touches files that match our own naming pattern inside the profiles folder. */
function delete_profile_picture(?string $path): void
{
    if (!$path) return;
    $name = basename($path);
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) return;
    $full = PROFILE_DIR . '/' . $name;
    if (is_file($full)) @unlink($full);
}

/** One-time clean-up: save the pictures of the old profile_photos table as files, then drop the table. */
function move_photos_out_of_database(): void
{
    global $conn;
    static $done = false;
    if ($done || !$conn) return;
    $done = true;
    try {
        if ($conn->query("SHOW TABLES LIKE 'profile_photos'")->num_rows == 0) return;
        if (!is_dir(PROFILE_DIR)) @mkdir(PROFILE_DIR, 0755, true);
        foreach ($conn->query('SELECT name, data FROM profile_photos') as $row) {
            $name = basename($row['name']);
            if (@file_put_contents(PROFILE_DIR . '/' . $name, $row['data']) === false) return;   // keep the table
        }
        $conn->query('DROP TABLE profile_photos');
    } catch (Throwable $ex) { error_log($ex->getMessage()); }
}

move_photos_out_of_database();
