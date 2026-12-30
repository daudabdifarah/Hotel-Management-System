<?php
// Staff API (Chapter 7): action -> function -> JSON
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/staff.php';
require_once __DIR__ . '/../models/crud.php';   // $conn, clean(), getRow()

// READ: liiska (raadin iyo shaandheyn)
function readAll($conn) {
    $q   = clean($conn, like_escape(trim($_GET['q'] ?? '')));
    $sex = $_GET['sex'] ?? '';

    $where = "WHERE 1";
    if ($q != '') $where .= " AND (full_name LIKE '%$q%' OR phone LIKE '%$q%' OR email LIKE '%$q%' OR position LIKE '%$q%')";
    if ($sex == 'Male' || $sex == 'Female') $where .= " AND sex = '$sex'";

    $position = clean($conn, $_GET['position'] ?? '');
    if ($position != '') $where .= " AND position = '$position'";

    return readPage($conn, 'staff', $where);
}

// READ: hal qof
function readOne($conn) {
    $row = getRow($conn, 'staff', $_GET['id'] ?? 0);
    if (!$row) return failure('Record not found.', 404);

    return ['status' => true, 'message' => 'Record found', 'data' => $row];
}

// CREATE: hel xogta -> hubi -> kaydi
function createStaff($conn) {
    $data   = staff_input();
    $errors = validate_staff($data);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    insertRow($conn, 'staff', $data);
    return ['status' => true, 'message' => 'Staff member added successfully.'];
}

// UPDATE
function updateStaff($conn) {
    $id = (int)($_POST['id'] ?? 0);
    $old = getRow($conn, 'staff', $id);
    if (!$old) return failure('Staff member not found.', 404);

    $data   = staff_input();
    $errors = validate_staff($data, (string)$old['hire_date']);   // taariikhdii hore waa la hayn karaa
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    updateRow($conn, 'staff', $id, $data);
    return ['status' => true, 'message' => 'Staff member updated successfully.'];
}

// DELETE
function deleteStaff($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'staff', $id)) return failure('Staff member not found.', 404);

    deleteRow($conn, 'staff', $id);
    return ['status' => true, 'message' => 'Staff member deleted.'];
}

// Function => fasaxa loo baahan yahay
$allowed = ['readAll' => 'view', 'readOne' => 'view', 'createStaff' => 'create',
            'updateStaff' => 'edit', 'deleteStaff' => 'delete'];

$action = $_GET['action'] ?? '';
if (!isset($allowed[$action])) json_error('Invalid action', 404);

$isPost = $action != 'readAll' && $action != 'readOne';
api_boot('staff.' . $allowed[$action], $isPost);     // login + role + CSRF

respond($action($conn));
