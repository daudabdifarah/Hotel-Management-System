<?php
/**
 * LOGIN IYO SESSION (Chapter 8)
 *   1) Session   2) CSRF   3) Yaa soo galay?   4) Login / Logout
 *   5) Remember Me iyo Reset password          6) Xiritaanka login-ka
 */
require_once __DIR__ . '/functions.php';

/* ========== 1) SESSION ========== */

function start_secure_session() {
    if (session_status() === PHP_SESSION_ACTIVE) return;      // mar hore ayuu bilaabmay

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', max(1800, SESSION_TIMEOUT));
    session_name(SESSION_NAME);
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(),
                               'httponly' => true, 'samesite' => 'Lax']);
    session_start();

    if (!empty($_SESSION['user_id'])) check_session();
    if (empty($_SESSION['user_id']))  try_remember_login();
}

// Ma waqtigii baa dhammaaday, mise browser kale baa?
function check_session() {
    $idle        = time() - ($_SESSION['last_activity'] ?? 0);
    $sameBrowser = ($_SESSION['ua'] ?? '') === browser_code();

    if ($idle <= SESSION_TIMEOUT && $sameBrowser) {
        $_SESSION['last_activity'] = time();                   // weli wuu shaqeynayaa
        return;
    }
    destroy_session();
    session_start();
    session_regenerate_id(true);
    if ($idle > SESSION_TIMEOUT) $_SESSION['flash_expired'] = 1;
}

function browser_code() {
    return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
}

function destroy_session() {
    $_SESSION = [];
    if (session_status() !== PHP_SESSION_ACTIVE) return;
    setcookie(session_name(), '', cookie_options(time() - 42000));
    session_destroy();
}

function cookie_options($expires) {
    return ['expires' => $expires, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax'];
}

// Fariin hal mar la akhriyo (tusaale "session expired")
function pull_flag($key) {
    start_secure_session();
    $value = !empty($_SESSION[$key]);
    unset($_SESSION[$key]);
    return $value;
}

/* ========== 2) CSRF: hubi in form-ku ka yimid website-kaaga ========== */

function csrf_token() {
    start_secure_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid() {
    start_secure_session();
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

// POST kaliya + CSRF sax ah
function require_post() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_out(['status' => false, 'message' => 'Method not allowed.'], 405);
    }
    if (!csrf_valid()) {
        json_out(['status' => false, 'message' => 'Your security token expired. Please refresh the page and try again.'], 419);
    }
}

/* ========== 3) YAA SOO GALAY? ========== */

// Hal user oo ka yimid database-ka
function user_by_id($id) {
    global $conn;
    $id = (int)$id;
    return $conn->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();
}

function current_user() {
    static $saved = null;                              // hal mar ayaa database-ka la weydiinayaa
    start_secure_session();
    if (empty($_SESSION['user_id'])) return null;
    if ($saved) return $saved;

    $user = user_by_id($_SESSION['user_id']);
    if (!$user || $user['status'] !== 'Active') {      // la tirtiray ama la xiray
        destroy_session();
        return null;
    }
    unset($user['password']);
    return $saved = $user;
}

function is_logged_in() {
    return current_user() !== null;
}

// Bog ama API gaar ah: haddii aadan soo gelin, login u dir
function require_login() {
    if (is_logged_in()) return;

    start_secure_session();
    $expired = !empty($_SESSION['flash_expired']);
    $url     = ADMIN_URL . '/login.php' . ($expired ? '?expired=1' : '');

    if (is_ajax()) {
        $message = $expired ? 'Your session expired due to inactivity.' : 'Please log in.';
        json_out(['status' => false, 'expired' => true, 'redirect' => $url, 'message' => $message], 401);
    }
    redirect($url);
}

function users_exist() {
    global $conn;
    return $conn->query("SELECT id FROM users LIMIT 1")->num_rows > 0;
}

/* ========== 4) LOGIN / LOGOUT ========== */

function login_user($user, $remember = false) {
    start_secure_session();
    session_regenerate_id(true);                        // ID cusub (amni)
    $_SESSION['user_id']       = (int)$user['id'];
    $_SESSION['ua']            = browser_code();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf']          = bin2hex(random_bytes(32));
    unset($_SESSION['flash_expired']);
    login_clear_failures();
    if ($remember) set_remember_cookie($user);
}

function logout_user() {
    clear_remember_cookie();
    start_secure_session();
    destroy_session();
}

/* ========== 5) REMEMBER ME IYO RESET PASSWORD ==========
   Token = id | waqtiga uu dhacayo | saxiix.
   Saxiixa waxaa ku jira password hash-ka: password-ka haddii la beddelo, token-kii wuu dhintaa. */

// Furaha sirta ah: mar keliya ayaa la abuuraa (config/secret.php)
function app_secret() {
    if (!is_file(APP_SECRET_FILE)) {
        $code = "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n";
        if (@file_put_contents(APP_SECRET_FILE, $code, LOCK_EX) === false) {
            throw new RuntimeException('Cannot create config/secret.php. Make the config folder writable.');
        }
    }
    return include APP_SECRET_FILE;
}

function sign($type, $id, $expires, $passwordHash) {
    return hash_hmac('sha256', "$type|$id|$expires|$passwordHash", app_secret());
}

function make_token($type, $user, $seconds) {
    $expires = time() + $seconds;
    $sign    = sign($type, $user['id'], $expires, $user['password']);
    return base64url_encode($user['id'] . '|' . $expires . '|' . $sign);
}

// Wuxuu soo celiyaa user-ka haddii token-ku sax yahay, haddii kale null
function read_token($type, $token) {
    $parts = explode('|', (string)base64url_decode($token));
    if (count($parts) !== 3) return null;

    [$id, $expires, $sign] = $parts;
    if ((int)$expires < time()) return null;

    $user = user_by_id($id);
    if (!$user || $user['status'] !== 'Active') return null;
    if (!hash_equals(sign($type, $user['id'], (int)$expires, $user['password']), $sign)) return null;

    return $user;
}

function set_remember_cookie($user) {
    $seconds = REMEMBER_DAYS * 86400;
    setcookie(REMEMBER_COOKIE, make_token('remember', $user, $seconds), cookie_options(time() + $seconds));
}

function clear_remember_cookie() {
    setcookie(REMEMBER_COOKIE, '', cookie_options(time() - 42000));
    unset($_COOKIE[REMEMBER_COOKIE]);
}

function try_remember_login() {
    $token = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($token) || $token === '') return;

    $user = read_token('remember', $token);
    if ($user) login_user($user);
    else clear_remember_cookie();
}

function make_reset_token($user) {
    return make_token('reset', $user, RESET_TTL);
}

function parse_reset_token($token) {
    return read_token('reset', $token);
}

/* ========== 6) XIRITAANKA LOGIN-KA (isku dayo badan) ========== */

// Tirada khaldan waxaa lagu kaydiyaa session-ka (database table looma baahna).

// Immisa ilbiriqsi ayaa login-ku weli xiran yahay? 0 = ma xirna
function login_locked_seconds() {
    start_secure_session();
    return max(0, ($_SESSION['locked_until'] ?? 0) - time());
}

// Password khaldan: tiri, 5 jeer kadibna xir
function login_register_failure() {
    start_secure_session();
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;

    if ($_SESSION['tries'] >= MAX_LOGIN_ATTEMPTS) {
        $_SESSION['locked_until'] = time() + LOCKOUT_SECONDS;
        $_SESSION['tries'] = 0;
    }
}

// Login guulaystay: tirada dib u billow
function login_clear_failures() {
    unset($_SESSION['tries'], $_SESSION['locked_until']);
}

start_secure_session();


/**
 * ROLE-BASED ACCESS CONTROL (checked on the server, not only by hiding buttons).
 * Permission names are "module.action". "rooms.*" means every rooms action, "*" means everything.
 *
 * Actions used by the modules: view, create, edit, delete, plus extras (checkin, checkout, manage).
 */
function permission_matrix(): array
{
    return [
        'Admin'        => ['*'],
        'Manager'      => ['dashboard.view', 'rooms.*', 'bookings.*', 'customers.view', 'staff.*', 'payments.view', 'reports.view'],
        'Receptionist' => ['dashboard.view', 'customers.*', 'bookings.*', 'rooms.view'],
        'Accountant'   => ['dashboard.view', 'payments.*', 'bookings.view', 'reports.view'],
    ];
}

function permission_matches(string $grant, string $perm): bool
{
    if ($grant === '*' || $grant === $perm) return true;
    if (str_ends_with($grant, '.*')) {
        $prefix = substr($grant, 0, -1);               // "rooms."
        return strncmp($perm, $prefix, strlen($prefix)) === 0;
    }
    return false;
}

function role_can(string $role, string $perm): bool
{
    foreach (permission_matrix()[$role] ?? [] as $grant) {
        if (permission_matches($grant, $perm)) return true;
    }
    return false;
}

/** Can the logged-in user do this? */
function can(string $perm): bool
{
    $u = current_user();
    return $u !== null && role_can($u['role'], $perm);
}

/** Stop the request with 403 unless the user has the permission. Call at the top of every private page/API. */
function require_permission(string $perm): void
{
    if (!can($perm)) deny_access();
}

function deny_access(string $message = 'You do not have permission to do this.'): void
{
    if (is_ajax()) json_out(['status' => false, 'message' => $message], 403);
    http_response_code(403);
    ?>
    <!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Access denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <body style="background:#faf6ec" class="d-flex align-items-center justify-content-center vh-100 text-center">
    <div><h1 style="color:#c9a24d;font-size:5rem">403</h1><h4 style="color:#0f1f3d">Access denied</h4>
    <p class="text-muted"><?= e($message) ?></p>
    <a class="btn btn-dark" href="<?= e(ADMIN_URL) ?>/index.php">Back to dashboard</a></div></body></html>
    <?php
    exit;
}


/**
 * SHARED HELPERS FOR api/* ENDPOINTS (reused by every module).
 *
 *   $me = api_boot('users.view');          // GET endpoint:  login + permission
 *   $me = api_boot('users.create', true);  // POST endpoint: login + permission + CSRF
 */

function api_boot(?string $permission = null, bool $post = false): array
{
    require_login();                                  // 401 JSON when not logged in / session expired
    if ($permission !== null) require_permission($permission);   // 403 JSON
    if ($post) require_post();                        // 405 / 419 JSON
    return current_user();
}

/** [page, per_page, offset] from ?page= & ?per_page= */
function paginate_params(int $default = 10, int $max = 50): array
{
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per  = min($max, max(1, (int)($_GET['per_page'] ?? $default)));
    return [$page, $per, ($page - 1) * $per];
}

/** Escape % and _ so user text is matched literally inside LIKE. */
function like_escape(string $s): string { return addcslashes($s, '%_\\'); }

function json_error(string $message, int $status = 400, array $errors = []): void
{
    $out = ['status' => false, 'message' => $message];
    if ($errors) $out['errors'] = $errors;
    json_out($out, $status);
}

/** Does this row count > 0?  count_where('bookings', 'customer_id', 5) */
function count_where(string $table, string $column, int $value): int
{
    global $conn;
    return (int)$conn->query("SELECT COUNT(*) FROM $table WHERE $column = $value")->fetch_row()[0];
}

/** Jawaab fashil ah (qaabka Chapter 7): function-ku wuxuu soo celiyaa array, respond() ayaa u diraa JSON. */
function failure(string $message, int $code = 422, array $errors = []): array
{
    return ['status' => false, 'message' => $message, 'errors' => $errors, 'code' => $code];
}

function respond(array $response): void
{
    $code = $response['code'] ?? 200;
    unset($response['code']);
    if (isset($response['errors']) && !$response['errors']) unset($response['errors']);
    json_out($response, $code);
}
