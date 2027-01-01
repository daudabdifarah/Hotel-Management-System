<?php
// Payments API (qaabka Chapter 7): action -> function -> JSON
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/payments.php';
require_once __DIR__ . '/../models/crud.php';

// READ: dhammaan lacagaha (raadin, shaandheyn, bogag)
function readAll($conn) {
    $q      = clean($conn, like_escape(trim($_GET['q'] ?? '')));
    $method = $_GET['payment_method'] ?? '';
    $status = $_GET['status'] ?? '';

    $from  = "payments p JOIN bookings b ON b.id = p.booking_id JOIN customers c ON c.id = b.customer_id JOIN rooms r ON r.id = b.room_id";
    $where = "WHERE 1";
    if ($q != '') $where .= " AND (c.full_name LIKE '%$q%' OR CAST(p.booking_id AS CHAR) LIKE '%$q%' OR r.room_number LIKE '%$q%')";
    if (in_array($method, PAYMENT_METHODS)) $where .= " AND p.payment_method = '$method'";
    if (in_array($status, PAYMENT_STATUSES)) $where .= " AND p.status = '$status'";

    [$page, $perPage, $offset] = paginate_params();
    $total  = $conn->query("SELECT COUNT(*) FROM $from $where")->fetch_row()[0];
    $result = $conn->query("SELECT p.id, p.booking_id, c.full_name AS customer_name, r.room_number, b.total_price,
                                   b.check_in, b.check_out, p.amount, p.payment_method, p.payment_date, p.status
                            FROM $from $where ORDER BY p.id DESC LIMIT $perPage OFFSET $offset");

    return ['status'   => true,
            'message'  => $total . ' records found',
            'data'     => $result->fetch_all(MYSQLI_ASSOC),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => max(1, (int)ceil($total / $perPage))];
}

// Totals-ka kaararka ka sarreeya jadwalka payments
function summary($conn) {
    return ['status' => true] + payment_totals($conn);
}

// CREATE: hel xogta -> hubi -> kaydi
function createPayment($conn) {
    $data   = payment_input();
    $errors = validate_payment($data);
    if ($data['status'] !== 'Paid') $errors['status'] = 'A new payment must be Paid.';
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    insertRow($conn, 'payments', payment_row($data));
    return ['status' => true, 'message' => 'Payment recorded.'];
}

// UPDATE
function updatePayment($conn) {
    $id = (int)($_POST['id'] ?? 0);
    $old = getRow($conn, 'payments', $id);
    if (!$old) return failure('Payment not found.', 404);
    if ($old['status'] === 'Refunded') return failure('A refunded payment cannot be edited.');

    $data   = payment_input();
    $errors = validate_payment($data, $id);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    updateRow($conn, 'payments', $id, payment_row($data));
    return ['status' => true, 'message' => 'Payment updated.'];
}

function setPaymentStatus($conn) {
    $id = (int)($_POST['id'] ?? 0);
    $payment = getRow($conn, 'payments', $id);
    if (!$payment) return failure('Payment not found.', 404);

    $new = $_POST['status'] ?? '';
    if (!in_array($new, PAYMENT_STATUSES)) return failure('Invalid status.');
    if ($payment['status'] == 'Refunded' && $new != 'Refunded') return failure('A refunded payment cannot be reopened. Record a new payment instead.');

    $conn->query("UPDATE payments SET status = '$new' WHERE id = $id");
    return ['status' => true, 'message' => 'Payment marked as ' . $new . '.'];
}

function deletePayment($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'payments', $id)) return failure('Payment not found.', 404);

    deleteRow($conn, 'payments', $id);
    return ['status' => true, 'message' => 'Payment deleted.'];
}

// Haraaga booking-ka: total - (Paid + Pending). Booking Cancelled ah waa 0.
function balance($conn) {
    $booking = getRow($conn, 'bookings', (int)($_GET['booking_id'] ?? 0));
    if (!$booking) return failure('Booking not found.', 404);

    $left = $booking['status'] == 'Cancelled' ? 0 : (float)$booking['total_price'] - booking_committed((int)$booking['id']);
    return ['status' => true, 'message' => 'Balance found', 'check_out' => $booking['check_out'], 'balance' => number_format(max(0, $left), 2, '.', '')];
}

// READ: hal lacag
function readOne($conn) {
    $payment = getRow($conn, 'payments', $_GET['id'] ?? 0);
    if (!$payment) return failure('Record not found.', 404);

    return ['status' => true, 'message' => 'Record found', 'data' => $payment];
}

$action  = $_GET['action'] ?? '';
$allowed = ['readAll' => 'view', 'readOne' => 'view', 'balance' => 'view', 'summary' => 'view', 'createPayment' => 'create', 'updatePayment' => 'edit', 'setPaymentStatus' => 'edit', 'deletePayment' => 'delete'];
if (!isset($allowed[$action])) json_error('Invalid action', 404);
api_boot('payments.' . $allowed[$action], !in_array($action, ['readAll', 'readOne', 'balance', 'summary']));

respond($action($conn));
