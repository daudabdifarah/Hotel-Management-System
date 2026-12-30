  </main>
  <footer class="admin-footer">&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> &middot; Admin Dashboard</footer>
</div>
<!-- Change / reset password (used by the profile menu and the Users page) -->
<div class="modal fade" id="pwModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form id="pwForm" novalidate>
    <input type="hidden" name="id" value="">
    <div class="modal-header"><h5 class="modal-title" id="pwTitle">Change password</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <div class="mb-3" id="pwCurrentWrap"><label class="form-label" for="pwCurrent">Current password</label>
        <input type="password" class="form-control" id="pwCurrent" name="current_password" placeholder="Enter your current password" autocomplete="current-password"><div class="invalid-feedback"></div></div>
      <div class="mb-3"><label class="form-label" for="pwNew">New password</label>
        <input type="password" class="form-control" id="pwNew" name="password" placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required><div class="invalid-feedback">At least 8 characters, letters and numbers.</div></div>
      <div class="mb-0"><label class="form-label" for="pwConfirm">Confirm new password</label>
        <input type="password" class="form-control" id="pwConfirm" name="password_confirm" placeholder="Repeat the new password" autocomplete="new-password" required><div class="invalid-feedback">Passwords must match.</div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gold">Update password</button></div>
  </form>
</div></div></div>
<?php require_once FRONTEND_PATH . '/includes/shared/scripts.php'; ?>
