<?php
// Authentication API: action -> function -> JSON
//   login, register, forgotPassword, resetPassword, logout, ping
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/users.php';

// Fariin qalad ah u dir browser-ka, kadibna jooji
function fail($message, $errors = [], $code = 422) {
    json_out(['status' => false, 'message' => $message, 'errors' => $errors], $code);
}

// LOGIN: 1) hubi form-ka  2) hubi xiritaanka  3) hubi password-ka  4) geli session
function login($conn) {
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');

    if ($username == '' || $password == '') fail('Please fill in all fields.');
    // isku dayo badan oo khaldan kadib, wax yar ayaa la sugaa
    if (login_locked_seconds() > 0) fail('Too many failed attempts. Try again later.', [], 429);


    // password_verify wuxuu password-ka barbar dhigaa hash-ka database-ka ku jira
    $user = findUser($conn, $username);
    if (!$user || !password_verify($password, $user['password'])) {
        login_register_failure();
        fail('Incorrect username or password.', [], 401);
    }
    if ($user['status'] != 'Active') fail('Your account is inactive. Please contact the administrator.', [], 403);


    // wax walba waa sax: user-ka geli session-ka
    login_user($user, !empty($_POST['remember']));
    json_out(['status' => true, 'message' => 'Welcome back, ' . $user['full_name'] . '!',
              'redirect' => ADMIN_URL . '/index.php']);
}

// Register wuxuu shaqeeyaa hal mar oo keliya: Admin-ka ugu horreeya
function register($conn) {
    if (users_exist()) fail('Registration is closed. Ask the administrator to create your account.', [], 403);

    $fullname = post('full_name');
    $username = post('username');
    $sex      = post('sex');
    $email    = post('email');
    $phone    = post('phone');
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');
    $file     = $_FILES['profile_picture'] ?? [];

    // 1) Hubi xogta
    $errors = [];
    if (!valid_name($fullname)) $errors['full_name'] = 'Enter a valid name (letters only, 2-100 characters).';
    if (!valid_username($username)) $errors['username'] = 'Username: 3-50 letters, numbers, dot, dash or underscore.';
    if ($sex != 'Male' && $sex != 'Female') $errors['sex'] = 'Choose Male or Female.';
    if (!valid_email($email) || strlen($email) > 100) $errors['email'] = 'Enter a valid email address.';
    if (!valid_phone($phone)) $errors['phone'] = 'Enter a valid phone number.';
    if (password_error($password)) $errors['password'] = password_error($password);
    if ($password !== $confirm) $errors['password_confirm'] = 'Passwords do not match.';
    if (profile_upload_error($file)) $errors['profile_picture'] = profile_upload_error($file);
    if ($errors) fail('Please correct the highlighted fields.', $errors);

    // 2) Sawirka, password-ka iyo INSERT
    $picture = null;
    try {
        $picture = store_profile_picture($file);

        $fullname = sqlValue($conn, $fullname);
        $username = sqlValue($conn, $username);
        $sex      = sqlValue($conn, $sex);
        $email    = sqlValue($conn, $email);
        $phone    = sqlValue($conn, $phone);
        $hash     = sqlValue($conn, password_hash($password, PASSWORD_DEFAULT));
        $photo    = sqlValue($conn, $picture);

        $conn->query("INSERT INTO users (full_name, username, sex, email, phone, password, profile_picture, role, status)
                      VALUES ($fullname, $username, $sex, $email, $phone, $hash, $photo, 'Admin', 'Active')");
    } catch (Throwable $ex) {
        delete_profile_picture($picture);
        error_log($ex->getMessage());
        fail('Could not create the account. Please try again.', [], 500);
    }

    json_out(['status' => true, 'message' => 'Administrator account created. You can log in now.',
              'redirect' => ADMIN_URL . '/login.php']);
}

// FORGOT PASSWORD: samee link leh token waqti kooban shaqeynaya
function forgotPassword($conn) {
    $input = post('identifier');
    if ($input == '') fail('Enter your email or username.', ['identifier' => 'Required.']);

    // Jawaab isku mid ah haddii account-ku jiro iyo haddii kale
    $response = ['status' => true, 'message' => 'If that account exists, a password reset link has been sent.'];

    $input = clean($conn, $input);
    $user  = $conn->query("SELECT * FROM users WHERE (username = '$input' OR email = '$input')
                           AND status = 'Active' LIMIT 1")->fetch_assoc();

    // link-ga kuma dhisno magaca browser-ku soo diray (HTTP_HOST), waa la been abuuri karaa.
    // Waxaa la isticmaalaa SITE_URL; haddii uu madhan yahay, localhost oo keliya ayaa loo oggol yahay.
    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $site    = SITE_URL;
    if ($site == '' && $isLocal) {
        $site = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    if ($site == '') error_log('[RESET] SITE_URL ku qor config/config.php si e-mail loo diro.');

    if ($user && !empty($user['email']) && $site != '') {
        $link = rtrim($site, '/') . PUBLIC_URL . '/reset-password.php?token=' . make_reset_token($user);
        $body = "Hello {$user['full_name']},\n\nUse this link to reset your password (valid for "
              . (RESET_TTL / 60) . " minutes):\n$link\n\nIf you did not ask for this, ignore this email.";
        @mail($user['email'], SITE_NAME . ' password reset', $body, 'From: no-reply@' . parse_url($site, PHP_URL_HOST));

        // link-ga shaashadda waxaa lagu tusaa oo keliya kombiyuutarka server-ka laftiisa (localhost)
        if (APP_DEBUG && $isLocal) {        // XAMPP mail server ma laha
            error_log('[RESET LINK] ' . $link);
            $response['dev_link'] = $link;
        }
    }
    json_out($response);
}

// RESET PASSWORD: hubi token-ka, kadibna kaydi password-ka cusub (hash)
function resetPassword($conn) {
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    $user = parse_reset_token(post('token'));
    if (!$user) fail('This reset link is invalid or has expired. Please request a new one.', [], 400);

    $errors = [];
    if (password_error($password)) $errors['password'] = password_error($password);
    if ($password !== $confirm)    $errors['password_confirm'] = 'Passwords do not match.';
    if ($errors) fail('Please correct the highlighted fields.', $errors);

    $hash = sqlValue($conn, password_hash($password, PASSWORD_DEFAULT));
    $conn->query("UPDATE users SET password = $hash WHERE id = " . (int)$user['id']);

    json_out(['status' => true, 'message' => 'Password updated. You can log in now.',
              'redirect' => ADMIN_URL . '/login.php']);
}

// LOGOUT: tirtir session-ka iyo cookie-ga Remember Me
function logout() {
    logout_user();
    redirect(ADMIN_URL . '/login.php?logged_out=1');
}

// Session-ka ha sii noolaado inta user-ku shaqeynayo
function ping() {
    require_login();
    json_out(['status' => true, 'timeout' => SESSION_TIMEOUT]);
}

// Halkan ayaa lagu doortaa function-ka la wacayo (?action=...)
$action = $_GET['action'] ?? '';

if ($action == 'logout') logout();
if ($action == 'ping')   ping();

if (in_array($action, ['login', 'register', 'forgotPassword', 'resetPassword'])) {
    require_post();                 // POST + CSRF
    $action($conn);
}
fail('Invalid action');
