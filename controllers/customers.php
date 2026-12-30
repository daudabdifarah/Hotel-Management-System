<?php
// Customers API (Chapter 7): action -> function -> JSON
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/customers.php';

// READ: liiska (raadin iyo shaandheyn)
function readAll($conn) {
    $q   = clean($conn, like_escape(trim($_GET['q'] ?? '')));
    $sex = $_GET['sex'] ?? '';

    $where = "WHERE 1";
    if ($q != '') $where .= " AND (full_name LIKE '%$q%' OR phone LIKE '%$q%' OR email LIKE '%$q%' OR address LIKE '%$q%')";
    if ($sex == 'Male' || $sex == 'Female') $where .= " AND sex = '$sex'";

    return readPage($conn, 'customers', $where);
}

// READ: hal qof
function readOne($conn) {
    $row = getRow($conn, 'customers', $_GET['id'] ?? 0);
    if (!$row) return failure('Record not found.', 404);

    return ['status' => true, 'message' => 'Record found', 'data' => $row];
}

// CREATE: hel xogta -> hubi -> kaydi
function createCustomer($conn) {
    $data   = customer_input();
    $errors = validate_customer($data);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    insertRow($conn, 'customers', $data);
    return ['status' => true, 'message' => 'Customer added successfully.'];
}

// UPDATE
function updateCustomer($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'customers', $id)) return failure('Customer not found.', 404);

    $data   = customer_input();
    $errors = validate_customer($data, $id);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    updateRow($conn, 'customers', $id, $data);
    return ['status' => true, 'message' => 'Customer updated successfully.'];
}

// DELETE
function deleteCustomer($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'customers', $id)) return failure('Customer not found.', 404);
    if (count_where('bookings', 'customer_id', $id) > 0) return failure('This customer has bookings and cannot be deleted.');


    deleteRow($conn, 'customers', $id);
    return ['status' => true, 'message' => 'Customer deleted.'];
}

// Function => fasaxa loo baahan yahay
$allowed = ['readAll' => 'view', 'readOne' => 'view', 'createCustomer' => 'create',
            'updateCustomer' => 'edit', 'deleteCustomer' => 'delete'];

$action = $_GET['action'] ?? '';
if (!isset($allowed[$action])) json_error('Invalid action', 404);

$isPost = $action != 'readAll' && $action != 'readOne';
api_boot('customers.' . $allowed[$action], $isPost);     // login + role + CSRF

respond($action($conn));
