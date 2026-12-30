<?php
require_once __DIR__ . '/../../config/auth.php';
if (is_logged_in()) redirect(ADMIN_URL . '/index.php');
$pageTitle = 'Login'; $currentPage = ''; $bodyClass = 'inner-page';
$expired = pull_flag('flash_expired') || isset($_GET['expired']);
$noUsers = !users_exist();
$extraScripts = [asset('js/auth.js')];
require_once FRONTEND_PATH . '/includes/public/header.php';
?>
<section class="auth-section"><div class="container"><div class="row justify-content-center"><div class="col-xl-10">
  <div class="auth-card"><div class="row g-0">
    <div class="col-md-5 d-none d-md-block"><div class="auth-side">
      <i class="bi bi-gem text-gold fs-1"></i><h2 class="mt-3">Welcome back</h2>
      <p style="color:rgba(255,255,255,.8)">Sign in to manage bookings and hotel operations.</p></div></div>
    <div class="col-md-7"><form class="auth-form js-auth-form" data-endpoint="<?= BASE_URL ?>/controllers/auth.php?action=login" novalidate>
      <?= csrf_field() ?>
      <h3 class="mb-1">Sign In</h3><p class="text-muted mb-4">Enter your account details.</p>
      <?php if ($expired): ?><div class="alert alert-warning small py-2">Your session expired after 5 minutes of inactivity. Please sign in again.</div><?php endif; ?>
      <?php if (isset($_GET['logged_out'])): ?><div class="alert alert-success small py-2">You have been logged out.</div><?php endif; ?>
      <?php if ($noUsers): ?><div class="alert alert-info small py-2">No accounts exist yet. <a href="<?= PUBLIC_URL ?>/register.php">Register</a>: the first account becomes the Admin.</div><?php endif; ?>
      <div class="mb-3"><label class="form-label" for="lUser">Username or email</label><input id="lUser" placeholder="Enter your username or email" name="username" class="form-control" autocomplete="username" required><div class="invalid-feedback">Required.</div></div>
      <div class="mb-3"><label class="form-label" for="lPass">Password</label>
        <div class="input-group"><input type="password" id="lPass" placeholder="Enter your password" name="password" class="form-control" autocomplete="current-password" required>
          <button type="button" class="btn btn-outline-secondary" data-toggle-password="#lPass" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
        <div class="invalid-feedback">Required.</div></div>
      <div class="d-flex justify-content-between mb-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="lRem" name="remember" value="1"><label class="form-check-label small" for="lRem">Remember me</label></div>
        <a href="<?= PUBLIC_URL ?>/forgot-password.php" class="small">Forgot password?</a></div>
      <button type="submit" class="btn btn-gold w-100 mb-3">Login</button>
      <p class="text-center small mb-0"><?php if ($noUsers): ?>No account? <a href="<?= PUBLIC_URL ?>/register.php">Register</a><?php else: ?>No account? Ask the administrator to create one.<?php endif; ?></p>
    </form></div>
  </div></div>
</div></div></div></section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
