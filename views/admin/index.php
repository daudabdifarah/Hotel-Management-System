<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'Dashboard Overview'; $pageSubtitle = 'Live figures from the hotel database'; $currentPage = 'dashboard';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once ROOT_PATH . '/models/stats.php';

$D = dashboard_data((int)date('Y'));
$cards = [];
if (isset($D['revenue']))   $cards[] = ['bi-cash-coin','gold','Total Revenue (paid)', money($D['revenue']['total']), 'This month: ' . money($D['revenue']['month'])];
if (isset($D['bookings']))  $cards[] = ['bi-calendar-check','navy','Total Bookings', $D['bookings']['total'], 'Pending: ' . $D['bookings']['status']['Pending']];
if (isset($D['rooms']))     $cards[] = ['bi-door-open','green','Available Rooms', $D['rooms']['status']['Available'] . ' / ' . $D['rooms']['total'], 'Booked: ' . $D['rooms']['status']['Booked'] . ' &middot; Maintenance: ' . $D['rooms']['status']['Maintenance']];
if (isset($D['customers'])) $cards[] = ['bi-people','blue','Customers', $D['customers'], 'Registered guests'];
$showCharts = isset($D['revenue']) || isset($D['bookings']);
$extraScripts = $showCharts ? ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js', asset('js/admin-charts.js')] : [];
?>
<?php
$h = (int)date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
$occ = (isset($D['rooms']) && $D['rooms']['total']) ? round($D['rooms']['status']['Booked'] / $D['rooms']['total'] * 100) : 0;
?>
<div class="dash-head">
  <div>
    <h2><?= $greet ?>, <?= e(explode(' ', trim($authUser['full_name']))[0]) ?> <span class="role-chip"><?= e($authUser['role']) ?></span></h2>
    <p><?= date('l, F j, Y') ?> &middot; Here is how <?= e(SITE_NAME) ?> is doing today.</p>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($cards as [$icon, $color, $label, $value, $sub]): ?>
    <div class="col-sm-6 col-xl-3"><div class="kpi">
      <div class="kpi-top"><span class="kpi-label"><?= $label ?></span><span class="kpi-icon <?= $color ?>"><i class="bi <?= $icon ?>"></i></span></div>
      <div class="kpi-value"><?= $value ?></div>
      <div class="kpi-sub"><?= $sub ?></div>
    </div></div>
  <?php endforeach; ?>
</div>

<?php if ($showCharts): ?>
<div class="row g-3 mb-4">
  <?php if (isset($D['revenue'])): ?>
  <div class="<?= isset($D['bookings']) ? 'col-lg-8' : 'col-12' ?>"><div class="panel h-100"><div class="panel-head"><h5>Revenue overview<span class="sub">Paid revenue per month, <?= date('Y') ?></span></h5></div><div class="panel-body"><div class="chart-box"><canvas id="revenueChart"></canvas></div></div></div></div>
  <?php endif; ?>
  <?php if (isset($D['bookings'])): ?>
  <div class="<?= isset($D['revenue']) ? 'col-lg-4' : 'col-12' ?>"><div class="panel h-100"><div class="panel-head"><h5>Bookings by status<span class="sub">All time</span></h5></div><div class="panel-body"><div class="chart-box"><canvas id="statusChart"></canvas></div></div></div></div>
  <?php endif; ?>
</div>
<script>window.HMS_DATA_URL = <?= json_encode(API_URL . '/reports.php?action=dashboard') ?>;</script>
<?php endif; ?>

<div class="row g-3">
  <?php if (isset($D['recent'])): ?>
  <div class="col-xl-8"><div class="panel h-100">
    <div class="panel-head"><h5>Recent bookings<span class="sub">Latest reservations</span></h5><a href="<?= ADMIN_URL ?>/modules/bookings.php" class="btn btn-sm btn-outline-gold">View all</a></div>
    <div class="table-responsive"><table class="table table-luxe">
      <thead><tr><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($D['recent'] as $b): $gp = preg_split('/\s+/', trim($b['customer_name'])); $gi = strtoupper(str_sub($gp[0], 0, 1) . (count($gp) > 1 ? str_sub(end($gp), 0, 1) : '')); ?>
        <tr>
          <td><div class="guest-cell"><span class="avatar"><?= e($gi) ?></span><strong><?= e($b['customer_name']) ?></strong></div></td>
          <td><?= e($b['room_number']) ?></td>
          <td><?= date('M d, Y', strtotime($b['check_in'])) ?></td>
          <td><?= date('M d, Y', strtotime($b['check_out'])) ?></td>
          <td class="fw-semibold"><?= money($b['total_price']) ?></td>
          <td><span class="status-badge <?= status_class($b['status']) ?>"><?= e($b['status']) ?></span></td>
        </tr>
      <?php endforeach; if (!$D['recent']): ?><tr><td colspan="6" class="text-center text-muted py-5">No bookings yet.</td></tr><?php endif; ?>
      </tbody></table></div>
  </div></div>
  <?php endif; ?>
  <div class="col-xl-4"><div class="panel h-100">
    <div class="panel-head"><h5><?= isset($D['rooms']) ? 'Room occupancy' : 'Quick links' ?><?php if (isset($D['rooms'])): ?><span class="sub">Current room status</span><?php endif; ?></h5></div>
    <div class="panel-body">
      <?php if (isset($D['rooms'])): ?>
        <div class="occ-figure"><strong><?= $occ ?>%</strong><span>of <?= (int)$D['rooms']['total'] ?> rooms are booked</span></div>
        <?php foreach (ROOM_STATUSES as $s): $n = $D['rooms']['status'][$s]; $pct = $D['rooms']['total'] ? round($n / $D['rooms']['total'] * 100) : 0;
          $bar = ['Available'=>'bg-success','Booked'=>'bg-primary','Maintenance'=>'bg-danger'][$s]; ?>
          <div class="room-row"><div class="d-flex justify-content-between small mb-1"><span><i class="dot <?= $bar ?>"></i><?= $s ?></span><strong><?= $n ?></strong></div>
            <div class="progress" style="height:6px"><div class="progress-bar <?= $bar ?>" style="width:<?= $pct ?>%"></div></div></div>
        <?php endforeach; ?>
        <hr class="my-4">
      <?php endif; ?>
      <div class="tile-grid">
        <?php if (can('bookings.create')): ?><a class="tile" href="<?= ADMIN_URL ?>/modules/bookings.php"><i class="bi bi-calendar-plus"></i>New booking</a><?php endif; ?>
        <?php if (can('customers.create')): ?><a class="tile" href="<?= ADMIN_URL ?>/modules/customers.php"><i class="bi bi-person-plus"></i>Add customer</a><?php endif; ?>
        <?php if (can('payments.create')): ?><a class="tile" href="<?= ADMIN_URL ?>/modules/payments.php"><i class="bi bi-credit-card"></i>Record payment</a><?php endif; ?>
        <?php if (can('rooms.view')): ?><a class="tile" href="<?= ADMIN_URL ?>/modules/rooms.php"><i class="bi bi-door-open"></i>Manage rooms</a><?php endif; ?>
      </div>
    </div>
  </div></div>
</div>
<?php require_once FRONTEND_PATH . '/includes/admin/footer.php'; ?>
