<?php
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/crud.php';   // $conn, clean(), getRow()
/** USERS MODULE: shared input reading + validation (controllers/users.php iyo controllers/auth.php). */

function user_input(): array
{
    return [
        'full_name' => post('full_name'), 'username' => post('username'), 'sex' => post('sex'),
        'phone' => post('phone'), 'email' => post('email'), 'role' => post('role'),
        'status' => post('status') !== '' ? post('status') : 'Active',
    ];
}

/** Returns [field => message]. $ignoreId = the user being edited (so they don't clash with themselves). */
function validate_user(array $d, ?int $ignoreId = null): array
{
    $err = [];
    if (!valid_name($d['full_name']))                        $err['full_name'] = 'Enter a valid name (letters only, 2-100 characters).';
    if (!valid_username($d['username']))                     $err['username']  = 'Username: 3-50 letters, numbers, dot, dash or underscore.';
    if (!in_array($d['sex'], ['Male', 'Female'], true))      $err['sex']       = 'Choose Male or Female.';
    if (!valid_phone($d['phone']))                           $err['phone']     = 'Enter a valid phone number.';
    if ($d['email'] !== '' && (!valid_email($d['email']) || strlen($d['email']) > 100)) $err['email'] = 'Enter a valid email address.';
    if (!in_array($d['role'], ROLES, true))                  $err['role']      = 'Choose a role.';
    if (!in_array($d['status'], USER_STATUSES, true))        $err['status']    = 'Choose a status.';

    global $conn;
    $id = (int)$ignoreId;
    foreach (['username' => 'That username is already taken.', 'email' => 'That email is already used by another user.'] as $column => $message) {
        if (isset($err[$column]) || $d[$column] === '') continue;
        $value = clean($conn, $d[$column]);
        if ($conn->query("SELECT id FROM users WHERE $column = '$value' AND id <> $id")->num_rows > 0) $err[$column] = $message;
    }
    return $err;
}

function active_admin_count(): int
{
    global $conn;
    return (int)$conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'Admin' AND status = 'Active'")->fetch_assoc()['total'];
}

/** Xeerarka role-ka. Soo celisa fariinta qaladka, ama '' haddii wax walba saxan yihiin. */
function role_error($conn, $data, $user, $myId) {
    $isAdmin = $user && $user['role'] == 'Admin';

    // 1. Qofna ma beddeli karo role-kiisa ama status-kiisa
    if ($user && $user['id'] == $myId && ($data['role'] != $user['role'] || $data['status'] != $user['status'])) {
        return 'You cannot change your own role or status.';
    }

    // 2. Admin-ka ugu dambeeya waa inuu ahaadaa Admin oo Active
    $isLastAdmin = $isAdmin && $user['status'] == 'Active' && active_admin_count() <= 1;
    if ($isLastAdmin && ($data['role'] != 'Admin' || $data['status'] != 'Active')) {
        return 'This is the only active Admin, so it must stay Admin and Active.';
    }

    // 3. Hal Admin oo keliya
    if ($data['role'] == 'Admin' && !$isAdmin) {
        $admins = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'Admin'")->fetch_row()[0];
        if ($admins > 0) return 'There is already an Admin. Choose Manager, Receptionist or Accountant.';
    }

    return '';
}

/* ---------------- login iyo register ---------------- */
// Username ama email (email waa inuu hal qof oo keliya leeyahay)
function findUser($conn, $login) {
    $login = clean($conn, $login);
    $user = $conn->query("SELECT id, full_name, username, password, sex, phone, email, profile_picture, role, status FROM users WHERE username = '$login' LIMIT 1")->fetch_assoc();
    if ($user) return $user;
    $result = $conn->query("SELECT id, full_name, username, password, sex, phone, email, profile_picture, role, status FROM users WHERE email = '$login'");
    return $result->num_rows == 1 ? $result->fetch_assoc() : null;
}
