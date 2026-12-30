<?php
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/crud.php';   // $conn, clean(), getRow()
/** PAYMENTS: validation + balance rules. */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/staff.php';   // valid_date()

function payment_input(): array
{
    return ['booking_id' => (int)($_POST['booking_id'] ?? 0), 'amount' => post('amount'), 'payment_method' => post('payment_method'),
            'payment_date' => post('payment_date'), 'status' => post('status') !== '' ? post('status') : 'Pending'];
}

/** Money already committed to a booking (Paid + Pending). Refunded payments are not counted. */
function booking_committed(int $bookingId, int $ignorePaymentId = 0): float
{
    global $conn;
    $sql = "SELECT COALESCE(SUM(amount), 0) AS total FROM payments
            WHERE booking_id = $bookingId AND status IN ('Paid','Pending') AND id <> $ignorePaymentId";
    return (float)$conn->query($sql)->fetch_assoc()['total'];
}

// Xogta sidii database-ka loo gelin lahaa
function payment_row($data) {
    $data['amount'] = (float)$data['amount'];
    // payment_date: taariikhda la doortay + waqtiga hadda
    $data['payment_date'] = $data['payment_date'] . ' ' . date('H:i:s');
    return $data;
}

// Wadarta Paid, Pending iyo Refunded
function payment_totals($conn) {
    $totals = ['Paid' => 0, 'Refunded' => 0];
    $result = $conn->query('SELECT status, SUM(amount) AS total FROM payments GROUP BY status');
    foreach ($result as $row) {
        $totals[$row['status']] = (float)$row['total'];
    }

    // Pending = lacagta weli lagu leeyahay bookings-ka (total - Paid). Booking Cancelled ah lama tiriyo.
    // Refund-ku Pending ma noqdo, ilaa isla booking-ka lacag cusub laga bixiyo mooyee.
    $due = $conn->query("SELECT COALESCE(SUM(GREATEST(b.total_price - COALESCE(p.paid, 0), 0)), 0) AS due
        FROM bookings b
        LEFT JOIN (SELECT x.booking_id, SUM(x.amount) AS paid FROM payments x
                   WHERE x.status = 'Paid' OR (x.status = 'Refunded' AND NOT EXISTS
                         (SELECT 1 FROM payments n WHERE n.booking_id = x.booking_id AND n.status = 'Paid' AND n.id > x.id))
                   GROUP BY x.booking_id) p ON p.booking_id = b.id
        WHERE b.status <> 'Cancelled'")->fetch_assoc()['due'];

    return ['paid' => (float)$totals['Paid'], 'pending' => (float)$due, 'refunded' => (float)$totals['Refunded']];
}

function validate_payment(array $d, int $ignorePaymentId = 0): array
{
    $err = [];
    $booking = null;
    if ($d['booking_id'] < 1) {
        $err['booking_id'] = 'Choose a booking.';
    } else {
        global $conn;
        $booking = getRow($conn, 'bookings', $d['booking_id']);
        if (!$booking) $err['booking_id'] = 'Booking not found.';
    }
    if (!is_numeric($d['amount']) || (float)$d['amount'] <= 0 || (float)$d['amount'] > 99999999.99) $err['amount'] = 'Enter an amount greater than 0.';
    if (!in_array($d['payment_method'], PAYMENT_METHODS, true)) $err['payment_method'] = 'Choose a payment method.';
    if (!in_array($d['status'], PAYMENT_STATUSES, true))       $err['status'] = 'Choose a status.';
    // Taariikhda waa qasab, waana inay la mid tahay check-out-ka booking-ka
    if ($d['payment_date'] === '') $err['payment_date'] = 'Choose the payment date.';
    elseif (!valid_date($d['payment_date'])) $err['payment_date'] = 'Enter a valid date.';
    elseif ($booking && $d['payment_date'] !== $booking['check_out']) $err['payment_date'] = 'The payment date must be the check-out date (' . $booking['check_out'] . ').';

    if ($booking && !isset($err['amount']) && !isset($err['status'])) {
        if ($booking['status'] === 'Cancelled' && $d['status'] !== 'Refunded') {
            $err['booking_id'] = 'This booking is cancelled. A new payment cannot be added.';
        } elseif ($d['status'] !== 'Refunded') {
            $left = round((float)$booking['total_price'] - booking_committed((int)$booking['id'], $ignorePaymentId), 2);
            if ((float)$d['amount'] > $left + 0.001) $err['amount'] = 'The amount exceeds the balance due (' . money(max(0, $left)) . ').';
        }
    }
    return $err;
}

/** payment_date is a TIMESTAMP: a chosen day keeps the current time; empty = now. */
function payment_booking_options(): array
{
    global $conn;
    return $conn->query("SELECT b.id, c.full_name, r.room_number, b.total_price, b.status FROM bookings b
                      JOIN customers c ON c.id = b.customer_id JOIN rooms r ON r.id = b.room_id ORDER BY b.id DESC")->fetch_all(MYSQLI_ASSOC);
}
