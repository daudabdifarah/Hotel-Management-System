<?php
require_once __DIR__ . '/../../config/auth.php';
$pageTitle = 'Forgot Password'; $currentPage = ''; $bodyClass = 'inner-page';
$extraScripts = [asset('js/auth.js')];
require_once FRONTEND_PATH . '/includes/public/header.php';
?>
<section class="auth-section"><div class="container"><div class="row justify-content-center"><div class="col-md-8 col-lg-5">
  <form class="form-card js-auth-form" data-endpoint="<?= AUTH_URL ?>forgotPassword" novalidate>
    <?= csrf_field() ?>
    <div class="text-center mb-4"><i class="bi bi-key text-gold fs-1"></i><h3 class="mt-2 mb-1">Forgot password?</h3>
      <p class="text-muted small mb-0">Enter your email or username and we will send you a reset link.</p></div>
    <div class="mb-3"><label class="form-label" for="fId">Email or username</label><input id="fId" placeholder="Enter your email or username" name="identifier" class="form-control" required><div class="invalid-feedback">Required.</div></div>
    <button type="submit" class="btn btn-gold w-100 mb-3">Send reset link</button>
    <p class="text-center small mb-0"><a href="<?= PUBLIC_URL ?>/login.php"><i class="bi bi-arrow-left"></i> Back to login</a></p>
  </form>
</div></div></div></section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
