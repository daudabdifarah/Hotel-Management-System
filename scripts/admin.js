/* =========================================================
   ADMIN.JS - dashboard only. Requires jQuery, Bootstrap, SweetAlert2, global.js
   ========================================================= */
(function ($) {
  'use strict';

  /* ---------- Sidebar ---------- */
  // Fur ama xir menu-ga dhinaca
  $('#sidebarToggle').on('click', function () {
    const $b = $('body');
    if (window.innerWidth < 992) $b.toggleClass('sidebar-open'); else $b.toggleClass('sidebar-collapsed');
  });
  $('#sidebarBackdrop').on('click', () => $('body').removeClass('sidebar-open'));

  /* ---------- Theme (light / dark) ---------- */
  // Beddel light / dark
  $(document).on('click', '#themeToggle', function () {
    const root = document.documentElement, next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next); root.setAttribute('data-bs-theme', next);
    try { localStorage.setItem('hms-theme', next); } catch (e) {}
    $(document).trigger('hms:theme', [next]);
  });

  /* ---------- Reports: print ---------- */
  $(document).on('click', '[data-print]', function () { window.print(); });

  /* ---------- Change / reset password modal ---------- */
  // Fur daaqadda password-ka
  HMS.openPassword = function (o) {
    const $f = $('#pwForm');
    $f[0].reset(); $f.removeClass('was-validated').find('.is-invalid').removeClass('is-invalid');
    $f.find('[name=id]').val(o.id);
    $('#pwCurrentWrap').toggle(!!o.self); $('#pwCurrent').prop('required', !!o.self);
    $('#pwTitle').text(o.self ? 'Change your password' : 'Reset password: ' + (o.name || ''));
    new bootstrap.Modal('#pwModal').show();
  };
  $(document).on('click', '[data-open-password]', function (e) {
    e.preventDefault(); HMS.openPassword({ id: window.HMS_SESSION.userId, self: true });
  });
  $('#pwConfirm, #pwNew').on('input', function () {
    $('#pwConfirm')[0].setCustomValidity($('#pwConfirm').val() === $('#pwNew').val() ? '' : 'Passwords do not match');
  });
  // Password-ka cusub u dir server-ka
  $('#pwForm').on('submit', function (e) {
    e.preventDefault();
    if (!this.checkValidity()) { $(this).addClass('was-validated'); return; }
    const $f = $(this);
    $.ajax({ url: window.HMS_SESSION.passwordUrl, method: 'POST', data: $f.serialize(), dataType: 'json' })
      .done((res) => { bootstrap.Modal.getInstance('#pwModal').hide(); HMS.toast('success', res.message); })
      .fail((xhr) => {
        const r = xhr.responseJSON || {};
        $.each(r.errors || {}, (n, m) => $f.find('[name="' + n + '"]').addClass('is-invalid').siblings('.invalid-feedback').text(m).css('display', 'block'));
        HMS.error(r.message || 'Could not change the password.');
      });
  });

  /* ---------- Session timeout (mirrors the server's 5-minute inactivity rule) ---------- */
  // Uga digi user-ka ka hor inta session-ku dhicin
  (function () {
    const S = window.HMS_SESSION; if (!S) return;
    let lastActive = Date.now(), lastPing = Date.now(), warned = false;
    const bump = () => { lastActive = Date.now(); };
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((ev) => document.addEventListener(ev, bump, { passive: true }));
    function ping() { lastPing = Date.now(); return $.getJSON(S.ping); }
    setInterval(function () {
      const idle = (Date.now() - lastActive) / 1000;
      if (idle >= S.timeout) { window.location.href = S.login; return; }
      if (idle < 60 && Date.now() - lastPing > 60000) ping();          // user is active: keep the server session alive
      if (idle >= S.timeout - 30 && !warned) {
        warned = true;
        Swal.fire({ icon: 'warning', title: 'Still there?', text: 'You will be signed out soon because of inactivity.',
          confirmButtonText: 'Stay signed in', confirmButtonColor: '#c9a24d', timer: 30000, timerProgressBar: true })
          .then((r) => { if (r.isConfirmed) { bump(); ping(); } warned = false; });
      }
    }, 1000);
  })();
})(jQuery);
