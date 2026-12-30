<?php
require_once __DIR__ . '/../../config/auth.php';
if (is_logged_in()) redirect(ADMIN_URL . '/index.php');
$layout = 'admin'; $pageTitle = 'Staff Login'; $bodyClass = '';
$expired = pull_flag('flash_expired') || isset($_GET['expired']);
$noUsers = !users_exist();
$extraScripts = [asset('js/auth.js')];
require_once FRONTEND_PATH . '/includes/shared/head.php';
?>
<div class="admin-login">
  <form class="card-login js-auth-form" data-endpoint="<?= BASE_URL ?>/controllers/auth.php?action=login" novalidate>
    <?= csrf_field() ?>
    <div class="login-brand text-center mb-4">
      <span class="login-logo"><i class="bi bi-gem"></i></span>
      <h3 class="mt-3 mb-1"><?= e(SITE_NAME) ?></h3>
      <p class="login-sub mb-0">Staff &amp; Admin Dashboard</p>
    </div>
    <?php if ($expired): ?><div class="alert alert-warning small py-2"><i class="bi bi-clock-history me-1"></i>Your session expired after 5 minutes of inactivity.</div><?php endif; ?>
    <?php if (isset($_GET['logged_out'])): ?><div class="alert alert-success small py-2"><i class="bi bi-check-circle me-1"></i>You have been logged out.</div><?php endif; ?>
    <?php if ($noUsers): ?><div class="alert alert-info small py-2">No accounts yet. <a href="<?= PUBLIC_URL ?>/register.php">Create the first (Admin) account</a>.</div><?php endif; ?>
    <div class="mb-3"><label class="form-label" for="aUser">Username or email</label>
      <div class="field"><i class="bi bi-person"></i><input id="aUser" name="username" class="form-control" placeholder="Enter your username or email" autocomplete="username"><div class="invalid-feedback"></div></div></div>
    <div class="mb-3"><label class="form-label" for="aPass">Password</label>
      <div class="field"><i class="bi bi-lock"></i><input type="password" id="aPass" name="password" class="form-control has-toggle" placeholder="Enter your password" autocomplete="current-password">
        <button type="button" class="pw-toggle" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button>
        <div class="invalid-feedback"></div></div></div>
    <div class="d-flex justify-content-between align-items-center mb-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="aRem" name="remember" value="1"><label class="form-check-label small" for="aRem">Remember me</label></div>
      <a href="<?= PUBLIC_URL ?>/forgot-password.php" class="small fw-semibold">Forgot password?</a></div>
    <button type="submit" class="btn btn-gold btn-lg w-100 login-submit"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</button>
    <a href="<?= PUBLIC_URL ?>/index.php" class="login-back"><i class="bi bi-arrow-left me-1"></i>Back to website</a>
  </form>
</div>
<?php require_once FRONTEND_PATH . '/includes/shared/scripts.php'; ?>
