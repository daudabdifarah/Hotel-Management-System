<?php
// Users API (qaabka Chapter 7): action -> function -> JSON
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/users.php';
require_once __DIR__ . '/../models/crud.php';

// Liiska users: raadin, shaandheyn, bogag
function readAll($conn) {
    $q      = trim((string)($_GET['q'] ?? ''));
    $role   = (string)($_GET['role'] ?? '');
    $status = (string)($_GET['status'] ?? '');
    [$page, $per, $offset] = paginate_params();

    $where = [];
    if ($q !== '') {
        $like = '%' . clean($conn, like_escape($q)) . '%';
        $where[] = "(full_name LIKE '$like' OR username LIKE '$like' OR email LIKE '$like' OR phone LIKE '$like')";
    }
    if (in_array($role, ROLES, true))           $where[] = "role = '$role'";       // liis go'an
    if (in_array($status, USER_STATUSES, true)) $where[] = "status = '$status'";
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $total = (int)$conn->query("SELECT COUNT(*) FROM users $sqlWhere")->fetch_row()[0];
    $rows  = $conn->query("SELECT id, full_name, username, sex, phone, email, profile_picture, role, status
                           FROM users $sqlWhere ORDER BY id DESC LIMIT " . (int)$per . " OFFSET " . (int)$offset)->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$r) $r['profile_picture'] = profile_picture_path($r['profile_picture']);
    unset($r);

    json_out(['status' => true, 'message' => $total . ' users found', 'data' => $rows, 'total' => $total, 'page' => $page,
              'per_page' => $per, 'pages' => max(1, (int)ceil($total / $per))]);
}

// Hubinta guud ee create iyo update. Soo celisa qaladaadka
function checkUser($conn, $data, $id = 0, $user = null) {
    global $me;
    $errors = validate_user($data, $id);

    // password-ka waxaa qasab ah oo keliya user cusub
    if (!$id) {
        $problem = password_error((string)($_POST['password'] ?? ''));
        if ($problem) $errors['password'] = $problem;
    }

    $roleProblem = role_error($conn, $data, $user, $me['id']);
    if ($roleProblem) $errors['role'] = $roleProblem;

    $pictureProblem = profile_upload_error($_FILES['profile_picture'] ?? []);
    if ($pictureProblem) $errors['profile_picture'] = $pictureProblem;

    return $errors;
}

// CREATE: hel xogta -> hubi -> kaydi
function createUser($conn) {
    $data   = user_input();
    $errors = checkUser($conn, $data);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    $picture = null;
    try {
        $picture = store_profile_picture($_FILES['profile_picture'] ?? []);
        $data['password']        = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
        $data['profile_picture'] = $picture;
        insertRow($conn, 'users', $data);
    } catch (Throwable $ex) {
        delete_profile_picture($picture);
        error_log($ex->getMessage());
        return failure('Could not save the user. Please try again.', 500);
    }
    return ['status' => true, 'message' => 'User added successfully.'];
}

// UPDATE (password-ka halkan laguma beddelo)
function updateUser($conn) {
    global $me;
    $id   = (int)($_POST['id'] ?? $me['id']);
    $user = getRow($conn, 'users', $id);
    if (!$user) return failure('User not found.', 404);

    $data   = user_input();
    $errors = checkUser($conn, $data, $id, $user);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    $picture = null;
    try {
        $picture = store_profile_picture($_FILES['profile_picture'] ?? []);

        // sawirka wuxuu is beddelaa oo keliya haddii mid cusub la doorto ama la saaro
        $changePicture = $picture || !empty($_POST['remove_profile_picture']);
        if ($changePicture) $data['profile_picture'] = $picture;

        updateRow($conn, 'users', $id, $data);
        if ($changePicture) delete_profile_picture($user['profile_picture']);
    } catch (Throwable $ex) {
        delete_profile_picture($picture);
        error_log($ex->getMessage());
        return failure('Could not save the user. Please try again.', 500);
    }
    return ['status' => true, 'message' => 'User updated successfully.'];
}

// Admin-ka ugu dambeeya iyo akoonkaaga lama tirtiri karo / lama damin karo
function protectUser($conn, $user, $verb) {
    global $me;
    if ($user['id'] == $me['id']) return "You cannot $verb your own account.";
    if ($user['role'] == 'Admin' && $user['status'] == 'Active' && active_admin_count() <= 1)
        return "This is the last active Admin and cannot be " . ($verb == 'delete' ? 'deleted' : 'deactivated') . '.';
    return '';
}

function deleteUser($conn) {
    global $me;
    $user = getRow($conn, 'users', (int)($_POST['id'] ?? $me['id']));
    if (!$user) return failure('User not found.', 404);
    if ($e = protectUser($conn, $user, 'delete')) return failure($e);

    deleteRow($conn, 'users', $user['id']);
    delete_profile_picture($user['profile_picture']);
    return ['status' => true, 'message' => 'User deleted.'];
}

function toggleUser($conn) {
    global $me;
    $user = getRow($conn, 'users', (int)($_POST['id'] ?? $me['id']));
    if (!$user) return failure('User not found.', 404);
    if ($e = protectUser($conn, $user, 'deactivate')) return failure($e);

    $new = $user['status'] == 'Active' ? 'Inactive' : 'Active';
    $conn->query("UPDATE users SET status = '$new' WHERE id = " . (int)$user['id']);
    return ['status' => true, 'new_status' => $new, 'message' => $new == 'Active' ? 'User activated.' : 'User deactivated.'];
}

function changePassword($conn) {
    global $me;
    $id   = (int)($_POST['id'] ?? $me['id']);
    $user = getRow($conn, 'users', $id);
    if (!$user) return failure('User not found.', 404);
    $self = $id == $me['id'];
    if (!$self) require_permission('users.edit');

    $password = (string)($_POST['password'] ?? '');
    $errors = [];
    if ($self && !password_verify((string)($_POST['current_password'] ?? ''), $user['password'])) $errors['current_password'] = 'Your current password is incorrect.';
    if ($e = password_error($password)) $errors['password'] = $e;
    if ($password !== (string)($_POST['password_confirm'] ?? '')) $errors['password_confirm'] = 'Passwords do not match.';
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    $user['password'] = password_hash($password, PASSWORD_DEFAULT);
    $conn->query("UPDATE users SET password = '" . clean($conn, $user['password']) . "' WHERE id = $id");
    if ($self && !empty($_COOKIE[REMEMBER_COOKIE])) set_remember_cookie($user);
    return ['status' => true, 'message' => $self ? 'Your password was changed.' : 'Password reset for ' . $user['full_name'] . '.'];
}

// Sawirka profile-ka: qof kasta wuxuu beddeli karaa KIISA keliya
function profilePhoto($conn) {
    global $me;
    $file = $_FILES['profile_picture'] ?? [];
    $new  = null;
    try {
        if (empty($_POST['remove'])) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return failure('Choose a picture first.');
            if ($error = profile_upload_error($file)) return failure($error);
            $new = store_profile_picture($file);
        }
        $conn->query('UPDATE users SET profile_picture = ' . sqlValue($conn, $new) . ' WHERE id = ' . (int)$me['id']);
        delete_profile_picture($me['profile_picture']);
    } catch (Throwable $ex) {
        delete_profile_picture($new);
        error_log($ex->getMessage());
        return failure('Could not save the photo. Please try again.', 500);
    }
    return ['status' => true, 'message' => 'Photo saved.'];
}

// READ: hal user (password-ka lama diro)
function readOne($conn) {
    $user = getRow($conn, 'users', $_GET['id'] ?? 0);
    if (!$user) return failure('Record not found.', 404);
    unset($user['password']);

    return ['status' => true, 'message' => 'Record found', 'data' => $user];
}

$action  = $_GET['action'] ?? '';
$allowed = ['readAll' => 'users.view', 'readOne' => 'users.view', 'createUser' => 'users.create', 'updateUser' => 'users.edit', 'deleteUser' => 'users.delete',
            'toggleUser' => 'users.edit', 'changePassword' => null, 'profilePhoto' => null];     // null = kaliya login
if (!array_key_exists($action, $allowed)) json_error('Invalid action', 404);
$me = api_boot($allowed[$action], !in_array($action, ['readAll', 'readOne']));

respond($action($conn));
