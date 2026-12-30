<?php
// readOne: hal safka (row) u akhri table-ka iyo id-ga ($table waa qoraal go'an, ma aha user input)
// clean() oo ay models-ka wadaagaan ($conn waxay ka timaadaa config/database.php)
require_once __DIR__ . '/../config/functions.php';   // DB_HOST iwm


function clean($conn, $value) {
    return $conn->real_escape_string($value);
}

// Qiimaha madhan -> NULL, haddii kale 'qiime' oo la nadiifiyay
function sqlValue($conn, $value) {
    return $value === '' || $value === null ? 'NULL' : "'" . $conn->real_escape_string($value) . "'";
}

const TABLE_COLUMNS = [
    'users' => 'id, full_name, username, password, sex, phone, email, profile_picture, role, status',
    'rooms' => 'id, room_number, room_type, price, status',
    'bookings' => 'id, customer_id, room_id, check_in, check_out, total_price, status',
    'customers' => 'id, full_name, sex, phone, email, address',
    'staff' => 'id, full_name, sex, phone, email, position, salary, hire_date',
    'payments' => 'id, booking_id, amount, payment_method, payment_date, status',
];

function getRow($conn, $table, $id) {
    $columns = TABLE_COLUMNS[$table];
    return $conn->query("SELECT $columns FROM $table WHERE id = " . (int)$id)->fetch_assoc();
}

function count_by_status(string $table, string $status): int     // $table iyo $status waa qoraal go'an
{
    global $conn;
    return (int)$conn->query("SELECT COUNT(*) FROM $table WHERE status = '$status'")->fetch_row()[0];
}

// ---------- CRUD fudud: table kasta wuu u shaqeeyaa ----------

// READ: liiska hal bog (page)
function readPage($conn, $table, $where, $order = 'id DESC') {
    [$page, $perPage, $offset] = paginate_params();
    $columns = TABLE_COLUMNS[$table];
    $total   = $conn->query("SELECT COUNT(*) FROM $table $where")->fetch_row()[0];
    $result  = $conn->query("SELECT $columns FROM $table $where ORDER BY $order LIMIT $perPage OFFSET $offset");

    return ['status'   => true,
            'message'  => $total . ' records found',
            'data'     => $result->fetch_all(MYSQLI_ASSOC),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => max(1, (int)ceil($total / $perPage))];
}

// CREATE: $data = ['column' => qiime]
function insertRow($conn, $table, $data) {
    $columns = [];
    $values  = [];
    foreach ($data as $column => $value) {
        $columns[] = $column;
        $values[]  = sqlValue($conn, $value);
    }
    $conn->query("INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ")");
}

// UPDATE
function updateRow($conn, $table, $id, $data) {
    $changes = [];
    foreach ($data as $column => $value) {
        $changes[] = "$column = " . sqlValue($conn, $value);
    }
    $conn->query("UPDATE $table SET " . implode(', ', $changes) . " WHERE id = " . (int)$id);
}

// DELETE
function deleteRow($conn, $table, $id) {
    $conn->query("DELETE FROM $table WHERE id = " . (int)$id);
}
