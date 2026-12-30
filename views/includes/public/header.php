<?php
require_once __DIR__ . '/../../../config/auth.php';
/**
 * Public header + navbar. Usage at the top of every public page:
 *   require_once __DIR__ . '/../../../config/config.php';
 *   $pageTitle = 'Home'; $currentPage = 'home';
 *   require_once FRONTEND_PATH . '/includes/public/header.php';
 */
$layout = 'public';
require_once ROOT_PATH . '/config/auth.php';   // starts the session
require_once FRONTEND_PATH . '/includes/shared/head.php';

$navItems = [
  'home'     => ['Home',     'index.php'],
  'rooms'    => ['Rooms',    'rooms.php'],
  'about'    => ['About',    'about.php'],
  'services' => ['Services', 'services.php'],
  'contact'  => ['Contact',  'contact.php'],
];
$currentPage = $currentPage ?? '';
?>
<nav id="mainNav" class="navbar navbar-expand-lg navbar-dark fixed-top site-navbar">
  <div class="container">
    <a class="navbar-brand" href="<?= PUBLIC_URL ?>/index.php">
      <i class="bi bi-gem text-gold me-2"></i><?= e(SITE_NAME) ?>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <?php foreach ($navItems as $key => [$label, $file]): ?>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === $key ? 'active' : '' ?>" href="<?= PUBLIC_URL . '/' . $file ?>"><?= $label ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center">
        <?php if (is_logged_in()): ?>
          <a href="<?= ADMIN_URL ?>/index.php" class="btn btn-sm btn-outline-light-gold"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
          <a href="<?= AUTH_URL ?>logout" class="btn btn-sm btn-outline-light-gold">Logout</a>
        <?php else: ?>
          <a href="<?= PUBLIC_URL ?>/login.php" class="btn btn-sm btn-outline-light-gold">Login</a>
          <?php if (!users_exist()): ?><a href="<?= PUBLIC_URL ?>/register.php" class="btn btn-sm btn-outline-light-gold">Register</a><?php endif; ?>
        <?php endif; ?>
        <a href="<?= PUBLIC_URL ?>/booking.php" class="btn btn-sm btn-gold">Book Now</a>
      </div>
    </div>
  </div>
</nav>
