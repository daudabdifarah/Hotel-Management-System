<?php
/** DASHBOARD + REPORT NUMBERS (real data). Each section is only returned if the user may see it. */
require_once __DIR__ . '/rooms.php';

function scalar(string $sql): float
{
    global $conn;
    return (float)$conn->query($sql)->fetch_row()[0];
}

// Natiijada query oo array ah
function rows(string $sql): array
{
    global $conn;
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// [key => value] laga sameeyo laba column
function pairs(string $sql): array
{
    global $conn;
    return array_column($conn->query($sql)->fetch_all(MYSQLI_NUM), 1, 0);
}

/** Years that have payments or bookings, plus the current year (newest first). */
function report_years(): array
{
    $ys = array_column(rows("SELECT YEAR(payment_date) y FROM payments UNION SELECT YEAR(check_in) FROM bookings"), 'y');
    $ys[] = (int)date('Y');
    $ys = array_values(array_unique(array_map('intval', array_filter($ys))));
    rsort($ys);
    return $ys;
}

function clamp_year(?int $y): int
{
    return $y && in_array($y, report_years(), true) ? $y : (int)date('Y');
}

// ---------- Qaybaha warbixinta: function kasta hal shay ayuu xisaabiyaa ----------

// Lacagta la bixiyey bil kasta (12 lambar: Jan ilaa Dec)
function monthly_revenue($year) {
    $revenue = array_fill(0, 12, 0.0);
    $result  = rows("SELECT MONTH(payment_date) m, SUM(amount) t FROM payments
                     WHERE status = 'Paid' AND YEAR(payment_date) = $year GROUP BY m");
    foreach ($result as $row) {
        $revenue[$row['m'] - 1] = (float)$row['t'];     // bisha 1 = index 0
    }
    return $revenue;
}

// Tirada bookings-ka bil kasta
function monthly_bookings($year) {
    $bookings = array_fill(0, 12, 0);
    $result   = rows("SELECT MONTH(check_in) m, COUNT(*) c FROM bookings
                      WHERE status <> 'Cancelled' AND YEAR(check_in) = $year GROUP BY m");
    foreach ($result as $row) {
        $bookings[$row['m'] - 1] = (int)$row['c'];
    }
    return $bookings;
}

// Occupancy % = habeennada la qabsaday / (tirada qolalka x maalmaha bisha)
function monthly_occupancy($year) {
    $roomCount = max(1, (int)scalar('SELECT COUNT(*) FROM rooms'));
    $occupancy = [];

    for ($month = 1; $month <= 12; $month++) {
        $start = sprintf('%d-%02d-01', $year, $month);
        $end   = date('Y-m-d', strtotime("$start +1 month"));
        $days  = (int)date('t', strtotime($start));

        $nights = scalar("SELECT COALESCE(SUM(GREATEST(0, DATEDIFF(LEAST(check_out, '$end'), GREATEST(check_in, '$start')))), 0)
                          FROM bookings WHERE status IN ('Confirmed','Completed') AND check_in < '$end' AND check_out > '$start'");

        $percent = (int)round($nights / ($roomCount * $days) * 100);
        $occupancy[] = min(100, $percent);
    }
    return $occupancy;
}

// Boqolkiiba inta lagu bixiyey Cash, Card iyo Mobile Money
function payment_method_percents($year) {
    $totals = pairs("SELECT payment_method m, SUM(amount) t FROM payments
                     WHERE status = 'Paid' AND YEAR(payment_date) = $year GROUP BY payment_method");
    $sum = array_sum($totals);

    $percents = [];
    foreach (PAYMENT_METHODS as $method) {
        $percents[$method] = $sum > 0 ? round(($totals[$method] ?? 0) / $sum * 100) : 0;
    }
    return $percents;
}

/** Everything for one calendar year (used by Reports, the CSV export and the dashboard charts). */
function report_data(int $year): array
{
    $months    = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    $revenue   = monthly_revenue($year);
    $bookings  = monthly_bookings($year);
    $occupancy = monthly_occupancy($year);

    $byType = pairs("SELECT r.room_type t, COUNT(*) c FROM bookings b JOIN rooms r ON r.id = b.room_id
                     WHERE b.status <> 'Cancelled' AND YEAR(b.check_in) = $year GROUP BY r.room_type ORDER BY c DESC");

    // bisha ugu lacagta badan
    $best      = max($revenue);
    $bestMonth = $best > 0 ? $months[array_search($best, $revenue)] : '-';

    return [
        'year' => $year, 'months' => $months, 'revenue' => $revenue, 'bookings' => $bookings, 'occupancy' => $occupancy,
        'by_type' => $byType, 'methods' => payment_method_percents($year),
        'kpi' => ['revenue' => array_sum($revenue), 'bookings' => array_sum($bookings),
                  'occupancy' => (int)round(array_sum($occupancy) / 12), 'best_month' => $bestMonth],
    ];
}

/** Dashboard payload, limited to what $role may see. */
function dashboard_data(int $year): array
{
    $out = [];
    if (can('payments.view') || can('reports.view')) {
        $r = report_data($year);
        $out['revenue'] = ['total' => scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'Paid'"),
            'month' => scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'Paid' AND YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())"),
            'pending' => scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'Pending'")];
        $out['months'] = $r['months']; $out['revenue_series'] = $r['revenue'];
    }
    if (can('bookings.view')) {
        $rows = pairs('SELECT status, COUNT(*) FROM bookings GROUP BY status');
        $status = []; foreach (BOOKING_STATUSES as $s) $status[$s] = (int)($rows[$s] ?? 0);
        $out['bookings'] = ['total' => array_sum($status), 'status' => $status];
        $out['recent'] = rows("SELECT b.id, c.full_name customer_name, r.room_number, b.check_in, b.check_out, b.total_price, b.status
            FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN rooms r ON r.id = b.room_id ORDER BY b.id DESC LIMIT 6");
    }
    if (can('rooms.view')) {
        sync_room_statuses();
        $rows = pairs('SELECT status, COUNT(*) FROM rooms GROUP BY status');
        $rooms = []; foreach (ROOM_STATUSES as $s) $rooms[$s] = (int)($rows[$s] ?? 0);
        $out['rooms'] = ['total' => array_sum($rooms), 'status' => $rooms];
    }
    if (can('customers.view')) $out['customers'] = (int)scalar('SELECT COUNT(*) FROM customers');
    return $out;
}
