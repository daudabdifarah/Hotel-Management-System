<?php
// Bookings API (qaabka Chapter 7): action -> function -> JSON. Xeerarka (overlap, total) waa models/bookings.php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/bookings.php';

// READ: dhammaan bookings-ka (raadin, shaandheyn, bogag)
function readAll($conn) {
    sync_room_statuses();

    $q      = clean($conn, like_escape(trim($_GET['q'] ?? '')));
    $status = $_GET['status'] ?? '';
    $roomId = (int)($_GET['room_id'] ?? 0);

    $from  = "bookings b JOIN customers c ON c.id = b.customer_id JOIN rooms r ON r.id = b.room_id";
    $where = "WHERE 1";
    if ($q != '') $where .= " AND (c.full_name LIKE '%$q%' OR r.room_number LIKE '%$q%' OR CAST(b.id AS CHAR) LIKE '%$q%')";
    if (in_array($status, BOOKING_STATUSES)) $where .= " AND b.status = '$status'";
    if ($roomId > 0) $where .= " AND b.room_id = $roomId";

    [$page, $perPage, $offset] = paginate_params();
    $total  = $conn->query("SELECT COUNT(*) FROM $from $where")->fetch_row()[0];
    $result = $conn->query("SELECT b.id, b.customer_id, c.full_name AS customer_name, b.room_id, r.room_number, r.room_type,
                                   b.check_in, b.check_out, b.total_price, b.status,
                                   COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.id AND p.status = 'Paid'), 0) AS paid
                            FROM $from $where ORDER BY b.id DESC LIMIT $perPage OFFSET $offset");

    return ['status'   => true,
            'message'  => $total . ' records found',
            'data'     => $result->fetch_all(MYSQLI_ASSOC),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => max(1, (int)ceil($total / $perPage))];
}

// Hubinta form-ka (create iyo update)
function checkBooking($data, $oldCheckIn = '') {
    // booking bilowday wuu hayn karaa taariikhdiisii hore
    $isNewDate = $data['check_in'] != $oldCheckIn;

    $errors = validate_booking_dates($data['check_in'], $data['check_out'], $isNewDate);
    if ($data['customer_id'] < 1) $errors['customer_id'] = 'Choose a customer.';
    if ($data['room_id'] < 1)     $errors['room_id'] = 'Choose a room.';
    return $errors;
}

// CREATE: hel xogta -> hubi -> kaydi
function createBooking($conn) {
    $data   = booking_input();
    $errors = checkBooking($data);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    [$id, $total] = create_booking($data['customer_id'], $data['room_id'], $data['check_in'], $data['check_out']);
    return ['status' => true, 'message' => "Booking #$id created (Pending). Total: " . money($total) . '.'];
}

// UPDATE
function updateBooking($conn) {
    $booking = getRow($conn, 'bookings', $_POST['id'] ?? 0);
    if (!$booking) return failure('Booking not found.', 404);

    $data   = booking_input();
    $errors = checkBooking($data, $booking['check_in']);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    update_booking($booking['id'], $data['customer_id'], $data['room_id'], $data['check_in'], $data['check_out']);
    return ['status' => true, 'message' => 'Booking updated. The total price was recalculated.'];
}

function changeBookingStatus($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'bookings', $id)) return failure('Booking not found.', 404);
    return ['status' => true, 'message' => change_booking_status($id, $_POST['action'])];   // confirm | cancel | checkin | complete
}

function deleteBooking($conn) {
    $id = (int)($_POST['id'] ?? 0);
    $booking = getRow($conn, 'bookings', $id);
    if (!$booking) return failure('Booking not found.', 404);
    if (count_where('payments', 'booking_id', $id) > 0) return failure('This booking has payments and cannot be deleted. Cancel it instead.');

    deleteRow($conn, 'bookings', $id);
    sync_room_statuses((int)$booking['room_id']);
    return ['status' => true, 'message' => 'Booking deleted.'];
}

// READ: hal booking
function readOne($conn) {
    $booking = getRow($conn, 'bookings', $_GET['id'] ?? 0);
    if (!$booking) return failure('Record not found.', 404);

    return ['status' => true, 'message' => 'Record found', 'data' => $booking];
}

$action = $_GET['action'] ?? '';

// Function => fasaxa loo baahan yahay
$allowed = ['readAll' => 'view', 'readOne' => 'view', 'createBooking' => 'create',
            'updateBooking' => 'edit', 'deleteBooking' => 'delete'];

// changeBookingStatus: tallaabo kasta fasax gaar ah ayay leedahay
if ($action == 'changeBookingStatus') {
    $steps = ['confirm' => 'confirm', 'cancel' => 'cancel', 'checkin' => 'checkin', 'complete' => 'checkout'];
    $step  = $_POST['action'] ?? '';
    if (isset($steps[$step])) $allowed[$action] = $steps[$step];
}

if (!isset($allowed[$action])) json_error('Unknown action.', 422);
api_boot('bookings.' . $allowed[$action], $action != 'readAll' && $action != 'readOne');

try {
    respond($action($conn));
} catch (BookingError $e) {
    $errors = $action == 'changeBookingStatus' || $e->field == 'id' ? [] : [$e->field => $e->getMessage()];
    json_error($e->getMessage(), 422, $errors);
}
