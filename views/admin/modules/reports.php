<?php
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'Reports'; $pageSubtitle = 'Revenue, bookings and occupancy'; $currentPage = 'reports';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once ROOT_PATH . '/models/stats.php';

$years = report_years();
$year  = clamp_year(isset($_GET['year']) ? (int)$_GET['year'] : null);
$R     = report_data($year);
$k     = $R['kpi'];
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js', asset('js/admin-charts.js')];
?>
<div class="panel mb-4 no-print"><form class="panel-toolbar" method="get">
  <div><label class="form-label small mb-0" for="year">Year</label>
    <select id="year" name="year" class="form-select" onchange="this.form.submit()"><?php foreach ($years as $y): ?><option <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?></select></div>
  <div class="ms-auto d-flex gap-2 align-self-end">
    <button type="button" class="btn btn-navy" data-print><i class="bi bi-printer me-1"></i>Print</button>
    <a class="btn btn-outline-gold" href="<?= API_URL ?>/reports.php?action=export&year=<?= $year ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
  </div>
</form></div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-icon gold"><i class="bi bi-cash-stack"></i></span><div><span class="label">Revenue <?= $year ?> (paid)</span><h3><?= money($k['revenue']) ?></h3></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-icon navy"><i class="bi bi-calendar-check"></i></span><div><span class="label">Bookings (not cancelled)</span><h3><?= number_format($k['bookings']) ?></h3></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-icon green"><i class="bi bi-percent"></i></span><div><span class="label">Avg. occupancy</span><h3><?= $k['occupancy'] ?>%</h3></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-icon blue"><i class="bi bi-trophy"></i></span><div><span class="label">Best revenue month</span><h3><?= e($k['best_month']) ?></h3></div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="panel h-100"><div class="panel-head"><h5>Monthly Revenue</h5></div><div class="panel-body"><div class="chart-box"><canvas id="revenueChart"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="panel h-100"><div class="panel-head"><h5>Payment Methods (paid)</h5></div><div class="panel-body"><div class="chart-box"><canvas id="methodChart"></canvas></div></div></div></div>
  <div class="col-lg-6"><div class="panel h-100"><div class="panel-head"><h5>Bookings per Month</h5></div><div class="panel-body"><div class="chart-box sm"><canvas id="bookingsChart"></canvas></div></div></div></div>
  <div class="col-lg-6"><div class="panel h-100"><div class="panel-head"><h5>Occupancy Rate</h5></div><div class="panel-body"><div class="chart-box sm"><canvas id="occupancyChart"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="panel h-100"><div class="panel-head"><h5>Bookings by Room Type</h5></div><div class="panel-body"><div class="chart-box sm"><canvas id="roomTypeChart"></canvas></div></div></div></div>
  <div class="col-lg-8"><div class="panel h-100"><div class="panel-head"><h5>Monthly Summary</h5></div>
    <div class="table-responsive" style="max-height:320px"><table class="table table-luxe"><thead><tr><th>Month</th><th>Revenue</th><th>Bookings</th><th>Occupancy</th></tr></thead><tbody>
      <?php foreach ($R['months'] as $i => $m): ?><tr><td><?= $m ?></td><td><?= money($R['revenue'][$i]) ?></td><td><?= $R['bookings'][$i] ?></td><td><?= $R['occupancy'][$i] ?>%</td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</div>
<script>window.HMS_DATA = <?= json_encode($R) ?>;</script>
<?php require_once FRONTEND_PATH . '/includes/admin/footer.php'; ?>
