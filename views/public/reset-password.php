<?php
require_once __DIR__ . '/../../config/auth.php';
$pageTitle = 'Reset Password'; $currentPage = ''; $bodyClass = 'inner-page';
$token = (string)($_GET['token'] ?? '');
$valid = $token !== '' && parse_reset_token($token) !== null;
$extraScripts = [asset('js/auth.js')];
require_once FRONTEND_PATH . '/includes/public/header.php';
?>
<section class="auth-section"><div class="container"><div class="row justify-content-center"><div class="col-md-8 col-lg-5">
<?php if (!$valid): ?>
  <div class="form-card text-center"><i class="bi bi-x-circle text-danger fs-1"></i><h4 class="mt-2">Link invalid or expired</h4>
    <p class="text-muted">Reset links work once and expire after 1 hour.</p>
    <a href="<?= PUBLIC_URL ?>/forgot-password.php" class="btn btn-gold">Request a new link</a></div>
<?php else: ?>
  <form class="form-card js-auth-form" data-endpoint="<?= AUTH_URL ?>resetPassword" novalidate>
    <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="text-center mb-4"><i class="bi bi-shield-lock text-gold fs-1"></i><h3 class="mt-2 mb-1">Set a new password</h3></div>
    <div class="mb-3"><label class="form-label" for="regPassword">New password</label><input type="password" id="regPassword" placeholder="At least 8 characters" name="password" class="form-control" minlength="8" autocomplete="new-password" required><div class="invalid-feedback">At least 8 characters, letters and numbers.</div></div>
    <div class="mb-3"><label class="form-label" for="regConfirm">Confirm password</label><input type="password" id="regConfirm" placeholder="Repeat the new password" name="password_confirm" class="form-control" data-match="#regPassword" autocomplete="new-password" required><div class="invalid-feedback">Passwords must match.</div></div>
    <button type="submit" class="btn btn-gold w-100">Update password</button>
  </form>
<?php endif; ?>
</div></div></div></section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
