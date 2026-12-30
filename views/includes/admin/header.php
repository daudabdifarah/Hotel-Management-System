<?php
require_once __DIR__ . '/../../../models/crud.php';
/**
 * Admin header: <head>, sidebar, topbar, opens <main>.
 * Set before including: $pageTitle, $currentPage (menu key), optional $pageSubtitle.
 */
require_once ROOT_PATH . '/config/auth.php';
require_once ROOT_PATH . '/models/crud.php';
$layout      = 'admin';
// Menu-ga: key => [magac, icon, file, fasaxa loo baahan yahay]
$items = [
  'dashboard' => ['Dashboard',           'bi-speedometer2',   'index.php',             'dashboard.view'],
  'users'     => ['User Management',     'bi-person-gear',    'modules/users.php',     'users.view'],
  'rooms'     => ['Room Management',     'bi-door-open',      'modules/rooms.php',     'rooms.view'],
  'customers' => ['Customer Management', 'bi-people',         'modules/customers.php', 'customers.view'],
  'staff'     => ['Staff Management',    'bi-person-badge',   'modules/staff.php',     'staff.view'],
  'bookings'  => ['Booking Management',  'bi-calendar-check', 'modules/bookings.php',  'bookings.view'],
  'payments'  => ['Payment Management',  'bi-credit-card',    'modules/payments.php',  'payments.view'],
  'reports'   => ['Reports',             'bi-bar-chart-line', 'modules/reports.php',   'reports.view'],
  'settings'  => ['Settings',            'bi-gear',           'modules/settings.php',  'dashboard.view'],   // everyone: own profile; other tabs need settings.manage
];

$menu = [];
foreach ($items as $key => [$label, $icon, $file, $perm]) {
    $roles = array_values(array_filter(ROLES, fn($r) => role_can($r, $perm)));
    $menu[$key] = [$label, $icon, $file, $roles, $perm];
}
$currentPage = $currentPage ?? 'dashboard';

// ---- PROTECT THE PAGE (server side) ----
require_login();
require_permission($menu[$currentPage][4] ?? 'dashboard.view');
$authUser = current_user();
$nameParts = preg_split('/\s+/', trim($authUser['full_name']));
$initials  = strtoupper(str_sub($nameParts[0], 0, 1) . (count($nameParts) > 1 ? str_sub(end($nameParts), 0, 1) : ''));
header('Cache-Control: no-store, no-cache, must-revalidate');   // no cached private pages after logout
header('Pragma: no-cache');

// Real notifications: things that need attention (only those the user may act on).
$notifications = [];
if (can('bookings.view') && ($n = count_by_status('bookings', 'Pending')))
    $notifications[] = ['bi-calendar-plus text-success', $n . ' booking' . ($n > 1 ? 's' : '') . ' waiting for confirmation', ADMIN_URL . '/modules/bookings.php'];
if (can('payments.view') && ($n = count_by_status('payments', 'Pending')))
    $notifications[] = ['bi-credit-card text-info', $n . ' pending payment' . ($n > 1 ? 's' : ''), ADMIN_URL . '/modules/payments.php'];
if (can('rooms.view') && ($n = count_by_status('rooms', 'Maintenance')))
    $notifications[] = ['bi-tools text-warning', $n . ' room' . ($n > 1 ? 's' : '') . ' under maintenance', ADMIN_URL . '/modules/rooms.php'];
if (can('users.view') && ($n = count_by_status('users', 'Inactive')))
    $notifications[] = ['bi-person-exclamation text-danger', $n . ' inactive account' . ($n > 1 ? 's' : '') . ' (awaiting activation?)', ADMIN_URL . '/modules/users.php'];
$bodyClass = 'admin-body';
$themeable = true;
require_once FRONTEND_PATH . '/includes/shared/head.php';
?>
<script>window.HMS_SESSION = <?= json_encode(['userId' => (int)$authUser['id'], 'passwordUrl' => API_URL . '/users.php?action=changePassword', 'timeout' => SESSION_TIMEOUT, 'ping' => AUTH_URL . 'ping', 'login' => ADMIN_URL . '/login.php?expired=1']) ?>;</script>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="admin-sidebar" id="adminSidebar">
  <a class="sidebar-brand" href="<?= ADMIN_URL ?>/index.php"><i class="bi bi-gem"></i><span><?= e(SITE_NAME) ?></span></a>
  <nav class="sidebar-nav">
    <small class="nav-label">Main menu</small>
    <?php foreach ($menu as $key => [$label, $icon, $file, $roles, $perm]): if (!can($perm)) continue; ?>
      <a href="<?= ADMIN_URL . '/' . $file ?>" class="sidebar-link <?= $currentPage === $key ? 'active' : '' ?>">
        <i class="bi <?= $icon ?>"></i><span><?= $label ?></span>
      </a>
    <?php endforeach; ?>
    <small class="nav-label mt-3">Website</small>
    <a href="<?= PUBLIC_URL ?>/index.php" class="sidebar-link" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>View Website</span></a>
  </nav>
  <a href="<?= AUTH_URL ?>logout" class="sidebar-logout-btn"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
</aside>

<div class="admin-wrapper">
  <header class="admin-topbar">
    <button class="btn btn-light btn-icon" id="sidebarToggle" aria-label="Toggle sidebar"><i class="bi bi-list fs-5"></i></button>
    
    <div class="ms-auto d-flex align-items-center gap-2">
      <button type="button" class="btn btn-light btn-icon theme-toggle" id="themeToggle" aria-label="Toggle light/dark theme" title="Toggle light / dark theme">
        <i class="bi bi-moon-stars"></i><i class="bi bi-sun"></i></button>

      <div class="dropdown">
        <button class="btn btn-light btn-icon position-relative" data-bs-toggle="dropdown" aria-label="Notifications">
          <i class="bi bi-bell fs-5"></i><?php if ($notifications): ?><span class="notif-dot"><?= count($notifications) ?></span><?php endif; ?></button>
        <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
          <div class="p-3 border-bottom"><strong>Needs attention</strong></div>
          <?php foreach ($notifications as [$icon, $text, $href]): ?>
            <a class="notif-item text-decoration-none text-body" href="<?= e($href) ?>"><i class="bi <?= $icon ?>"></i><div class="small"><?= e($text) ?></div></a>
          <?php endforeach; if (!$notifications): ?><div class="p-3 small text-muted">You are all caught up.</div><?php endif; ?>
        </div>
      </div>

      <div class="dropdown">
        <button class="profile-btn" data-bs-toggle="dropdown" aria-label="Profile menu">
          <?= avatar_html($authUser['profile_picture'] ?? null, $initials) ?>
          <span class="d-none d-sm-block text-start lh-sm"><strong class="d-block small"><?= e($authUser['full_name']) ?></strong><small class="text-muted"><?= e($authUser['role']) ?></small></span>
          <i class="bi bi-chevron-down small"></i></button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="<?= ADMIN_URL ?>/modules/settings.php#profile"><i class="bi bi-person-circle me-2"></i>Profile</a></li>
          <li><a class="dropdown-item" href="<?= ADMIN_URL ?>/modules/settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= AUTH_URL ?>logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </header>

  <main class="admin-content">
    <div class="page-head">
      <div><h1><?= e($pageTitle ?? 'Dashboard') ?></h1><?php if (!empty($pageSubtitle)): ?><p class="text-muted mb-0"><?= e($pageSubtitle) ?></p><?php endif; ?></div>
      <nav aria-label="breadcrumb" class="d-none d-md-block"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= ADMIN_URL ?>/index.php">Admin</a></li>
        <li class="breadcrumb-item active"><?= e($pageTitle ?? 'Dashboard') ?></li></ol></nav>
    </div>
