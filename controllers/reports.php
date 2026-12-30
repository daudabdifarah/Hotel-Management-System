<?php
// Dashboard stats, report data and CSV export. ?action=dashboard | data | export
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/stats.php';

$action = $_GET['action'] ?? '';
if (!in_array($action, ['dashboard', 'data', 'export'], true)) { api_boot('reports.view'); json_out(['status' => false, 'message' => 'Invalid action'], 404); }

api_boot($action === 'dashboard' ? 'dashboard.view' : 'reports.view');
$year = clamp_year(isset($_GET['year']) ? (int)$_GET['year'] : null);

if ($action === 'dashboard') json_out(['status' => true] + dashboard_data($year));
if ($action === 'data')      json_out(['status' => true] + report_data($year));

// CSV download of the yearly report (opens in Excel)
$d = report_data($year);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="report-' . $year . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");                                   // UTF-8 BOM so Excel reads it correctly
fputcsv($out, [SITE_NAME . ' - report ' . $year]);
fputcsv($out, ['Month', 'Revenue (paid)', 'Bookings', 'Occupancy %']);
foreach ($d['months'] as $i => $m) fputcsv($out, [$m, number_format($d['revenue'][$i], 2, '.', ''), $d['bookings'][$i], $d['occupancy'][$i]]);
fputcsv($out, ['Total', number_format($d['kpi']['revenue'], 2, '.', ''), $d['kpi']['bookings'], $d['kpi']['occupancy'] . ' (avg)']);
fclose($out);
close_db();
