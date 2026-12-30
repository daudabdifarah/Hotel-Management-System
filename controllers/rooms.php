<?php
// Rooms API (qaabka Chapter 7): action -> function -> JSON
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/rooms.php';
require_once __DIR__ . '/../models/crud.php';   // $conn, clean(), getRow()

function readAll($conn) {
    sync_room_statuses();          // cusboonaysii Booked / Available

    $q      = clean($conn, like_escape(trim($_GET['q'] ?? '')));
    $type   = clean($conn, trim($_GET['room_type'] ?? ''));
    $status = $_GET['status'] ?? '';

    $where = "WHERE 1";
    if ($q != '')    $where .= " AND (room_number LIKE '%$q%' OR room_type LIKE '%$q%')";
    if ($type != '') $where .= " AND room_type = '$type'";
    if (in_array($status, ROOM_STATUSES)) $where .= " AND status = '$status'";

    $response = readPage($conn, 'rooms', $where, 'room_number');
    $response['message'] = $response['total'] . ' rooms found';
    return $response;
}

// CREATE: hel xogta -> hubi -> kaydi
function createRoom($conn) {
    $data   = room_input();
    $errors = validate_room($conn, $data);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    $data['price'] = (float)$data['price'];
    insertRow($conn, 'rooms', $data);
    return ['status' => true, 'message' => 'Room added successfully.'];
}

// UPDATE
function updateRoom($conn) {
    $id   = (int)($_POST['id'] ?? 0);
    $room = getRow($conn, 'rooms', $id);
    if (!$room) return failure('Room not found.', 404);

    $data   = room_input();
    $errors = validate_room($conn, $data, $id, $room['status']);
    if ($errors) return failure('Please correct the highlighted fields.', 422, $errors);

    $data['price'] = (float)$data['price'];
    updateRow($conn, 'rooms', $id, $data);
    sync_room_statuses($id);
    return ['status' => true, 'message' => 'Room updated successfully.'];
}

function setRoomStatus($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'rooms', $id)) return failure('Room not found.', 404);

    $new = $_POST['status'] ?? '';
    if ($new != 'Available' && $new != 'Maintenance') return failure('Only Available or Maintenance can be set manually.');
    if ($new == 'Maintenance' && roomHasBookings($conn, $id, true)) return failure('This room has upcoming bookings. Cancel or move them first.');

    $conn->query("UPDATE rooms SET status = '$new' WHERE id = $id");
    sync_room_statuses($id);
    return ['status' => true, 'message' => $new == 'Maintenance' ? 'Room set to maintenance.' : 'Room is available again.'];
}

function deleteRoom($conn) {
    $id = (int)($_POST['id'] ?? 0);
    if (!getRow($conn, 'rooms', $id)) return failure('Room not found.', 404);
    if (roomHasBookings($conn, $id)) return failure('This room has bookings and cannot be deleted. Set it to Maintenance instead.');

    deleteRow($conn, 'rooms', $id);
    return ['status' => true, 'message' => 'Room deleted.'];
}

function readOne($conn) {
    $room = getRow($conn, 'rooms', $_GET['id'] ?? 0);
    if (!$room) return failure('Record not found.', 404);

    return ['status' => true, 'message' => 'Record found', 'data' => $room];
}

$action  = $_GET['action'] ?? '';
$allowed = ['readAll' => 'view', 'readOne' => 'view', 'createRoom' => 'create', 'updateRoom' => 'edit', 'setRoomStatus' => 'edit', 'deleteRoom' => 'delete'];
if (!isset($allowed[$action])) json_error('Invalid action', 404);
api_boot('rooms.' . $allowed[$action], !in_array($action, ['readAll', 'readOne']));

respond($action($conn));
