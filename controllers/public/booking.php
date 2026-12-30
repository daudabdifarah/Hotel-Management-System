<?php
/** Booking request from the public website: creates/reuses the customer and a PENDING booking. */
require_once __DIR__ . '/../../config/auth.php';          // auth + json_error()
require_once __DIR__ . '/../../models/bookings.php';
require_once __DIR__ . '/../../models/customers.php';
require_post();

// Basic abuse protection: 5 requests per 10 minutes per browser session.
$now = time();
$_SESSION['pub_booking'] = array_values(array_filter($_SESSION['pub_booking'] ?? [], fn($t) => $t > $now - 600));
if (count($_SESSION['pub_booking']) >= 5) json_error('Too many booking requests. Please wait a few minutes.', 429);

$d = ['full_name' => post('full_name'), 'sex' => post('sex'), 'phone' => post('phone'), 'email' => post('email'), 'address' => post('address')];
$roomId = (int)($_POST['room_id'] ?? 0);
$guests = (int)($_POST['guests'] ?? 1);
$in = post('check_in'); $out = post('check_out');

$errors = [];
if (!valid_name($d['full_name'])) $errors['full_name'] = 'Enter a valid name (letters only, 2-100 characters).';
if (!in_array($d['sex'], ['Male', 'Female'], true)) $errors['sex'] = 'Choose Male or Female.';
if ($d['phone'] === '' || !valid_phone($d['phone'])) $errors['phone'] = 'Enter a valid phone number.';
if (!valid_email($d['email']) || strlen($d['email']) > 100) $errors['email'] = 'Enter a valid email address.';
if (str_len($d['address']) > 255) $errors['address'] = 'Address is too long.';
if ($roomId < 1) $errors['room_id'] = 'Please choose a room.';
if ($guests < 1) $errors['guests'] = 'Enter at least 1 guest.';
if (empty($_POST['terms'])) $errors['terms'] = 'You must accept the terms.';
$errors += validate_booking_dates($in, $out, true);

$room = $roomId > 0 ? getRow($conn, 'rooms', $roomId) : null;
if ($roomId > 0 && !$room) $errors['room_id'] = 'Room not found.';
if ($room && ($cap = room_catalog($room['room_type'])['capacity']) && $guests > $cap) $errors['guests'] = "This room fits up to $cap guests.";
if ($room && in_array($roomId, booked_room_ids())) $errors['room_id'] = 'This room is already booked.';
if ($errors) json_error('Please correct the highlighted fields.', 422, $errors);

try {
    // reuse the customer with the same email, otherwise create one
    $email = clean($conn, $d['email']);
    $row = $conn->query("SELECT id FROM customers WHERE email = '$email' LIMIT 1")->fetch_assoc();
    $customerId = (int)($row['id'] ?? 0);
    if (!$customerId) {
        $sql = "INSERT INTO customers (full_name, sex, phone, email, address) VALUES ("
             . sqlValue($conn, $d['full_name']) . ", " . sqlValue($conn, $d['sex']) . ", " . sqlValue($conn, $d['phone']) . ", "
             . sqlValue($conn, $d['email']) . ", " . sqlValue($conn, $d['address']) . ")";
        $conn->query($sql);
        $customerId = (int)$conn->insert_id;
    }
    [$bookingId, $total] = create_booking($customerId, $roomId, $in, $out);
} catch (BookingError $e) {
    json_error($e->getMessage(), 422, [$e->field => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[PUBLIC BOOKING] ' . $e->getMessage());
    json_error('We could not save your booking. Please try again.', 500);
}
$_SESSION['pub_booking'][] = $now;
json_out(['status' => true, 'message' => 'Thank you! Booking request #' . $bookingId . ' received. Total: ' . money($total) . '. We will confirm it shortly.']);
