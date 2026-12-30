<?php
/**
 * BOOKING RULES (shared by the admin API and the public booking form).
 *  - check-out must be after check-in (max 365 nights); new bookings cannot start in the past
 *  - a room under Maintenance cannot be booked
 *  - two CONFIRMED bookings of the same room can never overlap (the room row is locked inside a
 *    transaction, so two people booking at the same moment cannot both win)
 *  - total_price = room price x number of nights (always calculated on the server)
 *  - rooms.status is recalculated from the bookings (see sync_room_statuses in rooms.php)
 */
require_once __DIR__ . '/crud.php';   // $conn, getRow(), saveRow()
require_once __DIR__ . '/rooms.php';
require_once __DIR__ . '/staff.php';        // valid_date()

class BookingError extends RuntimeException
{
    public function __construct(string $message, public string $field = 'check_in') { parent::__construct($message); }
}

function booking_nights(string $in, string $out): int
{
    return (int)(new DateTime($in))->diff(new DateTime($out))->format('%r%a');
}

function booking_input(): array
{
    return ['customer_id' => (int)($_POST['customer_id'] ?? 0), 'room_id' => (int)($_POST['room_id'] ?? 0),
            'check_in' => post('check_in'), 'check_out' => post('check_out')];
}

/** Field-level validation that needs no database. */
function validate_booking_dates(string $in, string $out, bool $mustStartTodayOrLater): array
{
    $err = [];
    if (!valid_date($in))  $err['check_in']  = 'Enter a valid check-in date.';
    if (!valid_date($out)) $err['check_out'] = 'Enter a valid check-out date.';
    if (!$err) {
        $n = booking_nights($in, $out);
        if ($n < 1)   $err['check_out'] = 'Check-out must be later than check-in.';
        if ($n > 365) $err['check_out'] = 'The stay cannot be longer than 365 nights.';
        if ($mustStartTodayOrLater && $in < date('Y-m-d')) $err['check_in'] = 'Check-in cannot be in the past.';
    }
    return $err;
}

/** Qufulka qolka (FOR UPDATE) + hubinta taariikhaha. Ku jira transaction. */
function lock_and_check_room(mysqli $conn, int $roomId, string $in, string $out, int $ignoreId = 0): array
{
    $room = $conn->query("SELECT id, room_number, room_type, price, status FROM rooms WHERE id = $roomId FOR UPDATE")->fetch_assoc();
    if (!$room) throw new BookingError('Room not found.', 'room_id');
    if ($room['status'] === 'Maintenance') throw new BookingError('Room ' . $room['room_number'] . ' is under maintenance and cannot be booked.', 'room_id');

    $in = clean($conn, $in); $out = clean($conn, $out);
    $taken = $conn->query("SELECT id FROM bookings WHERE room_id = $roomId AND status = 'Confirmed'
                           AND check_in < '$out' AND check_out > '$in' AND id <> $ignoreId")->num_rows;
    if ($taken > 0) throw new BookingError('Room ' . $room['room_number'] . ' is already booked for these dates.', 'room_id');
    return $room;
}

function booking_total(array $room, string $in, string $out): string
{
    return number_format((float)$room['price'] * booking_nights($in, $out), 2, '.', '');
}

/** Creates a booking (status Pending by default). Returns [bookingId, total]. */
function create_booking(int $customerId, int $roomId, string $in, string $out, string $status = 'Pending'): array
{
    global $conn;
    $conn->begin_transaction();
    try {
        if (!getRow($conn, 'customers', $customerId)) throw new BookingError('Customer not found.', 'customer_id');
        $room  = lock_and_check_room($conn, $roomId, $in, $out);
        $total = booking_total($room, $in, $out);
        insertRow($conn, 'bookings', ['customer_id' => $customerId, 'room_id' => $roomId, 'check_in' => $in,
                                      'check_out' => $out, 'total_price' => $total, 'status' => $status]);
        $id = (int)$conn->insert_id;
        $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); throw $e; }
    sync_room_statuses($roomId);
    return [$id, $total];
}

/** Qufulka booking-ka. */
function lock_booking(mysqli $conn, int $id): array
{
    $b = $conn->query("SELECT id, customer_id, room_id, check_in, check_out, total_price, status FROM bookings WHERE id = $id FOR UPDATE")->fetch_assoc();
    if (!$b) throw new BookingError('Booking not found.', 'id');
    return $b;
}

/** Edit a Pending/Confirmed booking. Total is recalculated. */
function update_booking(int $id, int $customerId, int $roomId, string $in, string $out): void
{
    global $conn;
    $conn->begin_transaction();
    try {
        $b = lock_booking($conn, $id);
        if (!in_array($b['status'], ['Pending', 'Confirmed'], true)) throw new BookingError('Only Pending or Confirmed bookings can be edited.', 'id');
        if (!getRow($conn, 'customers', $customerId)) throw new BookingError('Customer not found.', 'customer_id');
        $room  = lock_and_check_room($conn, $roomId, $in, $out, $id);
        $total = booking_total($room, $in, $out);
        updateRow($conn, 'bookings', $id, ['customer_id' => $customerId, 'room_id' => $roomId, 'check_in' => $in,
                                           'check_out' => $out, 'total_price' => $total]);
        $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); throw $e; }
    sync_room_statuses((int)$b['room_id']);
    sync_room_statuses($roomId);
}

/** Tallaabo kasta: xaaladda laga bilaabi karo, tan ay noqonayso iyo fariinta. */
const BOOKING_STEPS = [
    'confirm'  => ['from' => ['Pending'],              'to' => 'Confirmed',  'message' => 'Booking confirmed.'],
    'cancel'   => ['from' => ['Pending', 'Confirmed'], 'to' => 'Cancelled',  'message' => 'Booking cancelled.'],
    'checkin'  => ['from' => ['Confirmed'],            'to' => 'checked in', 'message' => 'Guest checked in. The room is now marked Booked.'],
    'complete' => ['from' => ['Confirmed'],            'to' => 'Completed',  'message' => 'Guest checked out. Booking completed.'],
];

function change_booking_status(int $id, string $action): string
{
    if (!isset(BOOKING_STEPS[$action])) throw new BookingError('Unknown action.', 'id');
    $step = BOOKING_STEPS[$action];
    $to   = $step['to'];

    global $conn;
    $conn->begin_transaction();
    try {
        $b = lock_booking($conn, $id);
        if (!in_array($b['status'], $step['from'], true)) {
            throw new BookingError("A {$b['status']} booking cannot be set to $to.", 'id');
        }

        $today = date('Y-m-d');
        if ($action === 'confirm') {
            if ($b['check_out'] <= $today) throw new BookingError('This booking has already ended and cannot be confirmed.', 'id');
            lock_and_check_room($conn, (int)$b['room_id'], $b['check_in'], $b['check_out'], $id);
        }

        if ($action === 'checkin') {
            // check-in status-ka ma beddelo, taariikhda uun buu hubiyaa
            if ($today < $b['check_in'] || $today >= $b['check_out']) {
                throw new BookingError('Check-in is only possible from ' . $b['check_in'] . ' until the check-out date.', 'id');
            }
        } else {
            updateRow($conn, 'bookings', $id, ['status' => $to]);
        }
        $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); throw $e; }

    sync_room_statuses((int)$b['room_id']);
    return $step['message'];
}

/* Liisaska form-ka booking-ka */
function customer_options(): array
{
    global $conn;
    return array_column($conn->query('SELECT id, full_name FROM customers ORDER BY full_name')->fetch_all(MYSQLI_ASSOC), 'full_name', 'id');
}

function room_options(): array
{
    global $conn;
    return $conn->query('SELECT id, room_number, room_type, price, status FROM rooms ORDER BY room_number')->fetch_all(MYSQLI_ASSOC);
}
