<?php
require_once __DIR__ . '/../../config/auth.php';
if (is_logged_in()) redirect(ADMIN_URL . '/index.php');
if (users_exist()) redirect(PUBLIC_URL . '/login.php');     // only for the very first (Admin) account
$pageTitle = 'Register'; $currentPage = ''; $bodyClass = 'inner-page auth-reg';
$noUsers = !users_exist();
$extraScripts = [asset('js/auth.js')];
require_once FRONTEND_PATH . '/includes/public/header.php';
?>
<section class="auth-section"><div class="container"><div class="row justify-content-center"><div class="col-xl-10">
  <div class="auth-card"><div class="row g-0">
    <div class="col-md-5 d-none d-md-block"><div class="auth-side auth-side-reg">
      <div class="auth-side-top"><span class="auth-logo"><i class="bi bi-stars"></i></span><span class="auth-brand"><?= e(SITE_NAME) ?></span></div>
      <div class="auth-side-body">
        <h2>Join <?= e(SITE_NAME) ?></h2>
        <p class="auth-lead">Create the administrator account. Staff accounts are added from the dashboard.</p>
        <ul class="auth-points">
          <li><i class="bi bi-calendar2-check"></i><span>Manage bookings and guests in one place</span></li>
          <li><i class="bi bi-door-open"></i><span>Track rooms and payments in real time</span></li>
          <li><i class="bi bi-shield-check"></i><span>Secure access, managed by the administrator</span></li>
        </ul>
      </div>
      <div class="auth-side-foot small">Already part of the team? <a href="<?= PUBLIC_URL ?>/login.php">Sign in</a></div>
    </div></div>
    <div class="col-md-7"><form class="auth-form js-auth-form" data-endpoint="<?= BASE_URL ?>/controllers/auth.php?action=register" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <div class="reg-head">
        <div class="reg-avatar">
          <label for="rPicture" class="reg-avatar-circle" title="Upload profile picture">
            <img id="rPicturePreview" class="d-none" alt="Profile picture preview">
            <i class="bi bi-person-fill reg-avatar-icon"></i>
            <span class="reg-avatar-badge"><i class="bi bi-camera-fill"></i></span>
          </label>
          <div class="reg-avatar-info">
            <label for="rPicture" class="reg-avatar-title">Profile picture <span>optional</span></label>
            <div class="small text-muted">JPG, PNG or WebP, max 2 MB.</div>
            <input type="file" id="rPicture" name="profile_picture" class="d-none" accept="image/jpeg,image/png,image/webp" data-preview="#rPicturePreview">
            <button type="button" class="btn btn-link btn-sm p-0 text-danger d-none" id="rPictureRemove">Remove</button>
            <div class="invalid-feedback"></div>
          </div>
        </div>
        <h3 class="mt-4 mb-1">Create Account</h3><p class="text-muted mb-0">It only takes a minute.</p>
      </div>
      <?php if ($noUsers): ?><div class="auth-notice"><i class="bi bi-info-circle-fill"></i><span>This is the first account, so it will be the <strong>Admin</strong>.</span></div><?php endif; ?>
      <div class="row g-3">
        <div class="col-md-8"><label class="form-label" for="rName">Full name</label><div class="field"><i class="bi bi-person"></i><input id="rName" name="full_name" class="form-control" maxlength="100" placeholder="e.g. Daud Abdi Farah" autocomplete="name"><div class="invalid-feedback"></div></div></div>
        <div class="col-md-4"><label class="form-label" for="rSex">Sex</label><div class="field"><i class="bi bi-gender-ambiguous"></i><select id="rSex" name="sex" class="form-select"><option>Male</option><option>Female</option></select><div class="invalid-feedback"></div></div></div>
        <div class="col-md-6"><label class="form-label" for="rUser">Username</label><div class="field"><i class="bi bi-at"></i><input id="rUser" name="username" class="form-control" placeholder="username" autocomplete="username"><div class="invalid-feedback"></div></div></div>
        <div class="col-md-6"><label class="form-label" for="rEmail">Email</label><div class="field"><i class="bi bi-envelope"></i><input type="email" id="rEmail" name="email" class="form-control" maxlength="100" placeholder="you@example.com" autocomplete="email"><div class="invalid-feedback"></div></div></div>
        <div class="col-12"><label class="form-label" for="rPhone">Phone</label><div class="field"><i class="bi bi-telephone"></i><input type="tel" id="rPhone" name="phone" class="form-control" placeholder="+252 6X XXX XXXX" autocomplete="tel"><div class="invalid-feedback"></div></div></div>
        <div class="col-md-6"><label class="form-label" for="regPassword">Password</label><div class="field"><i class="bi bi-lock"></i><input type="password" id="regPassword" name="password" class="form-control has-toggle" placeholder="At least 8 characters" autocomplete="new-password"><button type="button" class="pw-toggle" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button><div class="invalid-feedback"></div></div>
          <div class="pw-meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div><div class="pw-meter-label small text-muted"></div></div>
        <div class="col-md-6"><label class="form-label" for="regConfirm">Confirm password</label><div class="field"><i class="bi bi-lock-fill"></i><input type="password" id="regConfirm" name="password_confirm" class="form-control has-toggle" placeholder="Repeat password" autocomplete="new-password"><button type="button" class="pw-toggle" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button><div class="invalid-feedback"></div></div></div>
        <div class="col-12 mt-4"><button type="submit" class="btn btn-gold btn-lg w-100 auth-submit"><i class="bi bi-person-plus me-2"></i>Register</button></div>
        <div class="col-12 text-center small">Already registered? <a href="<?= PUBLIC_URL ?>/login.php" class="fw-semibold">Login</a></div>
      </div>
    </form></div>
  </div></div>
</div></div></div></section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
