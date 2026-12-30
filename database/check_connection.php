<?php
declare(strict_types=1);
/**
 * DATABASE TEST PAGE - open in the browser, then DELETE this file when it shows all green.
 * http://localhost/Hotel-Management-System/database/check_connection.php
 */
define('DB_CHECK_PAGE', true);   // si bogga u muujiyo error-ka
require_once __DIR__ . '/../config/database.php';

$expected = [
    'users'     => ['id','full_name','username','password','sex','phone','email','profile_picture','role','status'],
    'rooms'     => ['id','room_number','room_type','price','status'],
    'customers' => ['id','full_name','sex','phone','email','address'],
    'staff'     => ['id','full_name','sex','phone','email','position','salary','hire_date'],
    'bookings'  => ['id','customer_id','room_id','check_in','check_out','total_price','status'],
    'payments'  => ['id','booking_id','amount','payment_method','payment_date','status'],
];

$rows = []; $connected = false; $error = '';
try {
    if (!empty($db_error)) throw new Exception($db_error);
    $connected = true;
    $version = $conn->query('SELECT VERSION()')->fetch_row()[0];
    $charset = $conn->query('SELECT @@character_set_connection')->fetch_row()[0];
    foreach ($expected as $table => $cols) {
        $found = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = '$table'");
        $have = array_column($found->fetch_all(MYSQLI_NUM), 0);
        if (!$have) { $rows[] = [$table, false, 'Table not found. Import database/hotel_management_system.sql', 0]; continue; }
        $missing = array_diff($cols, $have);
        $count = (int)$conn->query("SELECT COUNT(*) FROM `$table`")->fetch_row()[0];
        $rows[] = [$table, !$missing, $missing ? 'Missing columns: ' . implode(', ', $missing) : 'Columns OK', $count];
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Database check</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-5" style="max-width:760px">
<h3 class="mb-4">Database connection check</h3>
<?php if (!$connected): ?>
  <div class="alert alert-danger"><strong>Connection failed.</strong><br><?= htmlspecialchars($error) ?></div>
  <p>Check: MySQL is running, the user <code><?= htmlspecialchars(DB_USER) ?></code> exists and has rights on the database, the database is imported, and DB_HOST / DB_PASS / DB_PORT in <code>config/database.php</code>.</p>
<?php else: ?>
  <div class="alert alert-success"><strong>Connected</strong> to <code><?= DB_NAME ?></code> &middot; MySQL <?= htmlspecialchars((string)$version) ?> &middot; charset <?= htmlspecialchars((string)$charset) ?></div>
  <table class="table table-bordered bg-white"><thead><tr><th>Table</th><th>Status</th><th>Details</th><th>Rows</th></tr></thead><tbody>
  <?php foreach ($rows as [$t, $ok, $msg, $n]): ?>
    <tr><td><code><?= $t ?></code></td><td><?= $ok ? '<span class="text-success">OK</span>' : '<span class="text-danger">PROBLEM</span>' ?></td><td><?= htmlspecialchars($msg) ?></td><td><?= $n ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <p class="text-muted small">All OK? Delete <code>database/check_connection.php</code>.</p>
<?php endif; ?>
</div></body></html>
