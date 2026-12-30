<?php
require_once __DIR__ . '/../../../models/crud.php';
require_once ROOT_PATH . '/config/auth.php';
require_login();
$manage = can('settings.manage');          // Hotel and Roles tabs are for managers of settings only
$pageTitle = 'Settings';
$pageSubtitle = $manage ? 'Your profile, hotel details and access' : 'Your photo, account and password';
$currentPage = 'settings';
require_once FRONTEND_PATH . '/includes/admin/header.php';

$modulesFor = array_fill_keys(ROLES, 0);
foreach ($menu as [$label, $icon, $file, $roles]) foreach ($roles as $r) $modulesFor[$r]++;
$totalModules = count($menu);
$account = ['Full name' => 'full_name', 'Username' => 'username', 'Email' => 'email', 'Phone' => 'phone', 'Sex' => 'sex', 'Status' => 'status'];
$info = [
  ['bi-building',        'Hotel name',       e(SITE_NAME)],
  ['bi-chat-quote',      'Tagline',          e(SITE_TAGLINE)],
  ['bi-currency-dollar', 'Currency',         e(CURRENCY)],
  ['bi-hourglass-split', 'Session timeout',  (SESSION_TIMEOUT / 60) . ' minutes of inactivity'],
  ['bi-bookmark-check',  'Remember me',      REMEMBER_DAYS . ' days'],
  ['bi-person-plus',     'New registration', 'Closed. The Admin adds staff accounts'],
];
$tabs = ['profile' => ['bi-person-circle', 'Profile']];
if ($manage) $tabs += ['hotel' => ['bi-building', 'Hotel'], 'roles' => ['bi-shield-lock', 'Roles &amp; access']];
?>
<section class="st-cover">
  <?= avatar_html($authUser['profile_picture'] ?? null, $initials, 'st-face') ?>
  <div class="st-who"><h2><?= e($authUser['full_name']) ?></h2><p>@<?= e($authUser['username']) ?></p></div>
  <span class="st-role"><i class="bi bi-shield-check"></i> <?= e($authUser['role']) ?></span>
</section>

<div class="st-tabs" role="tablist">
  <?php foreach ($tabs as $id => [$icon, $label]): ?>
    <button type="button" role="tab" data-tab="<?= $id ?>"><i class="bi <?= $icon ?>"></i> <?= $label ?></button>
  <?php endforeach; ?>
</div>

<div class="st-pane" data-pane="profile">
  <div class="row g-4">
    <div class="col-lg-5"><div class="panel h-100"><div class="panel-body text-center">
      <form id="photoForm">
        <label class="st-drop" for="photoInput">
          <?= avatar_html($authUser['profile_picture'] ?? null, $initials, 'st-preview') ?>
          <span class="st-camera"><i class="bi bi-camera-fill"></i></span>
        </label>
        <input type="file" id="photoInput" name="profile_picture" class="visually-hidden" accept="image/jpeg,image/png,image/webp">
        <h5 class="mt-3 mb-1">Profile photo</h5>
        <p class="text-muted small">Click the photo to choose a new one. JPG, PNG or WebP, up to 2 MB.</p>
        <button type="submit" class="btn btn-gold" id="photoSave" disabled>Save photo</button>
        <?php if (!empty($authUser['profile_picture'])): ?><button type="button" class="btn btn-outline-danger" id="photoRemove">Remove</button><?php endif; ?>
      </form>
    </div></div></div>
    <div class="col-lg-7"><div class="panel h-100">
      <div class="panel-head"><h5>Account details</h5></div>
      <div class="panel-body">
        <dl class="st-list">
          <?php foreach ($account as $label => $key): ?><div><dt><?= $label ?></dt><dd><?= e($authUser[$key] ?: 'Not set') ?></dd></div><?php endforeach; ?>
        </dl>
        <p class="text-muted small">You are signed out after <?= SESSION_TIMEOUT / 60 ?> minutes of inactivity.</p>
        <button type="button" class="btn btn-outline-gold" data-open-password><i class="bi bi-key me-1"></i>Change password</button>
      </div>
    </div></div>
  </div>
</div>

<?php if ($manage): ?>
<div class="st-pane" data-pane="hotel">
  <div class="row g-3">
    <?php foreach ($info as [$icon, $label, $value]): ?>
      <div class="col-md-6 col-xl-4"><div class="st-tile"><span class="info-icon"><i class="bi <?= $icon ?>"></i></span><small><?= $label ?></small><strong><?= $value ?></strong></div></div>
    <?php endforeach; ?>
  </div>
  <p class="text-muted small mt-3"><i class="bi bi-info-circle me-1"></i>To change these, edit <code>config/config.php</code>.</p>
</div>

<div class="st-pane" data-pane="roles">
      <div class="row g-3 mb-3">
        <?php foreach (ROLES as $r): $pct = $totalModules ? round($modulesFor[$r] / $totalModules * 100) : 0; ?>
          <div class="col-sm-6 col-xl"><div class="role-card">
            <div class="d-flex justify-content-between align-items-center"><span class="role-name"><?= e($r) ?></span><strong><?= $modulesFor[$r] ?><span>/<?= $totalModules ?></span></strong></div>
            <div class="progress mt-2" style="height:5px"><div class="progress-bar bg-warning" style="width:<?= $pct ?>%"></div></div>
            <small>modules available</small>
          </div></div>
        <?php endforeach; ?>
      </div>
      <div class="panel"><div class="panel-head"><h5>Role access overview<span class="sub">Enforced by the server (<code>config/auth.php</code>). Create, edit and delete rights follow the same rules.</span></h5></div>
        <div class="table-responsive"><table class="table table-luxe access-table"><thead><tr><th>Module</th><?php foreach (ROLES as $r): ?><th class="text-center"><?= e($r) ?></th><?php endforeach; ?></tr></thead><tbody>
          <?php foreach ($menu as [$label, $icon, $file, $roles]): ?>
            <tr><td><span class="mod-cell"><i class="bi <?= $icon ?>"></i><?= e($label) ?></span></td>
              <?php foreach (ROLES as $r): ?><td class="text-center"><?= in_array($r, $roles) ? '<span class="access yes"><i class="bi bi-check-lg"></i></span>' : '<span class="access no"><i class="bi bi-dash-lg"></i></span>' ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?></tbody></table></div></div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var tabs = document.querySelectorAll('.st-tabs button');
  function show(id) {
    if (!document.querySelector('[data-pane="' + id + '"]')) id = '<?= $manage ? 'hotel' : 'profile' ?>';
    tabs.forEach(function (b) { var on = b.dataset.tab === id; b.classList.toggle('active', on); b.setAttribute('aria-selected', on); });
    document.querySelectorAll('.st-pane').forEach(function (p) { p.hidden = p.dataset.pane !== id; });
  }
  function fromHash() { show(location.hash.slice(1)); }
  tabs.forEach(function (b) { b.addEventListener('click', function () { history.replaceState(null, '', '#' + b.dataset.tab); fromHash(); }); });
  window.addEventListener('hashchange', fromHash);
  fromHash();

  var $input = $('#photoInput');
  $input.on('change', function () {
    var f = this.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { this.value = ''; $('#photoSave').prop('disabled', true); return HMS.error('The picture is too large (max 2 MB).'); }
    $('.st-preview img').remove();
    $('<img alt="">').attr('src', URL.createObjectURL(f)).appendTo('.st-preview');
    $('#photoSave').prop('disabled', false);
  });
  function send(data) {
    $.ajax({ url: '<?= API_URL ?>/users.php?action=profilePhoto', method: 'POST', data: data, processData: false, contentType: false, dataType: 'json' })
      .done(function () { location.hash = 'profile'; location.reload(); })
      .fail(function (x) { HMS.error((x.responseJSON || {}).message || 'Could not save the photo.'); });
  }
  $('#photoForm').on('submit', function (e) { e.preventDefault(); if ($input[0].files[0]) send(new FormData(this)); });
  $('#photoRemove').on('click', function () { var d = new FormData(); d.append('remove', '1'); send(d); });
});
</script>
<?php require_once FRONTEND_PATH . '/includes/admin/footer.php'; ?>
