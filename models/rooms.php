<?php
/** ROOMS: validation, status synchronisation and the public-site view of rooms. */
require_once __DIR__ . '/crud.php';

/* ---------------- status synchronisation ----------------
 * 'Booked' is system-controlled: a room is Booked while a CONFIRMED booking covers today
 * (check_in <= today < check_out). 'Maintenance' is set by staff and never overwritten.
 */
function sync_room_statuses(?int $roomId = null): void
{
    $sql = "UPDATE rooms r SET r.status = CASE WHEN EXISTS (
                SELECT 1 FROM bookings b WHERE b.room_id = r.id AND b.status = 'Confirmed'
                  AND b.check_in <= CURDATE() AND b.check_out > CURDATE()) THEN 'Booked' ELSE 'Available' END
            WHERE r.status <> 'Maintenance'" . ($roomId ? " AND r.id = $roomId" : '');
    global $conn;
    $conn->query($sql);
}

function room_types(): array
{
    global $conn;
    return array_column($conn->query('SELECT DISTINCT room_type FROM rooms ORDER BY room_type')->fetch_all(MYSQLI_ASSOC), 'room_type');
}

/* ---------------- hubinta qolka ---------------- */
function roomNumberTaken($conn, $number, $id) {
    $number = clean($conn, $number);
    return $conn->query("SELECT id FROM rooms WHERE room_number = '$number' AND id <> " . (int)$id)->num_rows > 0;
}

function roomHasBookings($conn, $id, $upcomingOnly = false) {
    $extra = $upcomingOnly ? "AND status IN ('Pending','Confirmed') AND check_out >= CURDATE()" : '';
    return $conn->query("SELECT id FROM bookings WHERE room_id = " . (int)$id . " $extra LIMIT 1")->num_rows > 0;
}

/* ---------------- xogta form-ka ---------------- */
function room_input() {
    return ['room_number' => post('room_number'), 'room_type' => post('room_type'),
            'price' => post('price'), 'status' => post('status') ?: 'Available'];
}

// Soo celisa qaladaadka. $id = 0 macnaheedu waa qol cusub
function validate_room($conn, $d, $id = 0, $oldStatus = '') {
    $errors = [];

    if (!preg_match('/^[A-Za-z0-9 _.\-]{1,20}$/', $d['room_number'])) {
        $errors['room_number'] = 'Room number: 1-20 letters, numbers, space, dot or dash.';
    } elseif (roomNumberTaken($conn, $d['room_number'], $id)) {
        $errors['room_number'] = 'That room number already exists.';
    }

    if (str_len($d['room_type']) < 2 || str_len($d['room_type']) > 50 || !preg_match('/\p{L}/u', $d['room_type'])) {
        $errors['room_type'] = 'Enter the room type (2-50 characters).';
    }

    if (!is_numeric($d['price']) || $d['price'] <= 0 || $d['price'] > 99999999.99) {
        $errors['price'] = 'Enter a price greater than 0.';
    }

    if (!in_array($d['status'], ROOM_STATUSES)) {
        $errors['status'] = 'Choose a status.';
    } elseif ($d['status'] == 'Booked' && $oldStatus != 'Booked') {
        $errors['status'] = 'Booked is set automatically when a booking is confirmed.';
    } elseif ($id && $d['status'] == 'Maintenance' && $oldStatus != 'Maintenance' && roomHasBookings($conn, $id, true)) {
        $errors['status'] = 'This room has upcoming bookings. Cancel or move them first.';
    }

    return $errors;
}

/* ---------------- public website ---------------- */
function room_catalog(string $type): array
{
    static $cat = null;
    $cat ??= sample('room_catalog');
    return $cat[strtolower(trim($type))] ?? $cat['default'];
}

/** Adds the display fields (name, image, capacity...) used by the public templates. */
function decorate_room(array $r): array
{
    $c = room_catalog($r['room_type']);
    return $r + [
        'name' => $c['title'] . ' ' . $r['room_number'], 'image' => $c['image'], 'description' => $c['description'],
        'capacity' => $c['capacity'], 'size' => $c['size'], 'bed' => $c['bed'], 'amenities' => $c['amenities'],
    ];
}

// Id-yada qolalka leh booking Confirmed ah oo aan weli dhammaan
function booked_room_ids() {
    global $conn;
    $result = $conn->query("SELECT DISTINCT room_id FROM bookings
                            WHERE status = 'Confirmed' AND check_out > CURDATE()");
    return array_column($result->fetch_all(MYSQLI_ASSOC), 'room_id');
}

/** Qolalka website-ka: qolka leh booking la xaqiijiyay wuxuu muujiyaa 'Booked'. */
function public_rooms(): array
{
    sync_room_statuses();
    global $conn;
    $rooms  = $conn->query('SELECT id, room_number, room_type, price, status FROM rooms ORDER BY price ASC, room_number ASC')->fetch_all(MYSQLI_ASSOC);
    $booked = booked_room_ids();

    $list = [];
    foreach ($rooms as $room) {
        if ($room['status'] !== 'Maintenance' && in_array($room['id'], $booked)) {
            $room['status'] = 'Booked';
        }
        $list[] = decorate_room($room);      // ku dar magaca, sawirka iwm
    }
    return $list;
}

/** Up to $n available rooms of different types (highest price first). */
function featured_rooms(int $n = 3): array
{
    $byType = [];
    foreach (array_reverse(public_rooms()) as $r) {
        if ($r['status'] === 'Available' && !isset($byType[$r['room_type']])) $byType[$r['room_type']] = $r;
    }
    return array_slice(array_values($byType), 0, $n);
}
