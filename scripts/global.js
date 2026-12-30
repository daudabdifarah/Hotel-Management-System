/* =========================================================
   GLOBAL.JS  -  shared by the public site AND admin dashboard
   Requires: jQuery, Bootstrap 5 bundle, SweetAlert2 (loaded before this file)
   Exposes a single namespace:  window.HMS
   ========================================================= */
(function ($, window, document) {
  'use strict';

  const HMS = {};

  /* ---------- Money / date formatting ---------- */
  HMS.currency = '$';
  // Lacagta u qor qaabka $120.00
  HMS.formatMoney = (n) =>
    HMS.currency + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  /* ---------- SweetAlert2 helpers ---------- */
  const swalBase = {
    confirmButtonColor: '#c9a24d',
    cancelButtonColor: '#0f1f3d',
  };

  // Fariin yar oo dhinaca ka soo baxda
  HMS.toast = function (icon, title) {
    Swal.fire({
      toast: true, position: 'top-end', icon, title,
      showConfirmButton: false, timer: 2800, timerProgressBar: true,
    });
  };

  HMS.success = (title, text = '') => Swal.fire({ ...swalBase, icon: 'success', title, text });
  HMS.error   = (title, text = '') => Swal.fire({ ...swalBase, icon: 'error', title, text });

  /** Confirm a destructive action. Returns a Promise<boolean>. */
  // Weydii "ma hubtaa?" ka hor tirtirid
  HMS.confirmDelete = function (itemName = 'this record') {
    return Swal.fire({
      ...swalBase,
      title: 'Are you sure?',
      text: `You are about to delete ${itemName}.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#c0392b',
      confirmButtonText: 'Yes, delete',
    }).then((r) => r.isConfirmed);
  };

  /**
   * Any element with data-confirm-delete="Item name" asks for confirmation.
   * Frontend demo only: it shows a message and fades the row out.
   * The backend step later replaces this with a real request.
   */
  $(document).on('click', '[data-confirm-delete]', function (e) {
    e.preventDefault();
    const $btn = $(this);
    HMS.confirmDelete($btn.data('confirm-delete')).then((ok) => {
      if (!ok) return;
      $btn.closest('tr, .card-item').fadeOut(300);
      HMS.toast('success', 'Deleted (demo only)');
    });
  });

  /* ---------- Live table search + select filter (sample data, client side) ---------- */
  /**
   * Markup:
   *   <input  data-table-search="#myTable">
   *   <select data-table-filter="#myTable" data-column="3"> ... </select>
   */
  // Raadin iyo shaandheyn jadwalka (browser-ka dhexdiisa)
  function applyTableFilters(tableSel) {
    const $rows = $(tableSel).find('tbody tr');
    const term = ($(`[data-table-search="${tableSel}"]`).val() || '').toLowerCase().trim();
    const filters = [];
    $(`[data-table-filter="${tableSel}"]`).each(function () {
      const v = $(this).val();
      if (v) filters.push({ col: Number($(this).data('column')), val: v.toLowerCase() });
    });

    let visible = 0;
    $rows.each(function () {
      const $r = $(this);
      let show = !term || $r.text().toLowerCase().includes(term);
      filters.forEach((f) => {
        if (show && $r.children().eq(f.col).text().trim().toLowerCase() !== f.val) show = false;
      });
      $r.toggle(show);
      if (show) visible++;
    });
    $(`[data-table-empty="${tableSel}"]`).toggle(visible === 0);
  }

  $(document).on('input', '[data-table-search]', function () { applyTableFilters($(this).data('table-search')); });
  $(document).on('change', '[data-table-filter]', function () { applyTableFilters($(this).data('table-filter')); });

  /* ---------- Bootstrap form validation (client side only) ---------- */
  $(document).on('submit', 'form.needs-validation', function (e) {
    if (!this.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
    this.classList.add('was-validated');
  });

  /**
   * Demo forms: add data-demo-message="Booking received!" to a form.
   * Validates, then shows a SweetAlert (no data is sent anywhere).
   */
  $(document).on('submit', 'form[data-demo-message]', function (e) {
    e.preventDefault();
    if (!this.checkValidity()) { this.classList.add('was-validated'); return; }
    HMS.success('Success', $(this).data('demo-message') + ' (demo only, no data was saved)');
    this.reset();
    this.classList.remove('was-validated');
  });

  /* ---------- Password show/hide: <button data-toggle-password="#pwd"> ---------- */
  // Muuji ama qari password-ka
  $(document).on('click', '[data-toggle-password]', function () {
    const $input = $($(this).data('toggle-password'));
    const show = $input.attr('type') === 'password';
    $input.attr('type', show ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye', !show).toggleClass('bi-eye-slash', show);
  });

  /* ---------- Back to top button ---------- */
  // Badanka kor ugu laabashada bogga
  function initBackToTop() {
    const $btn = $('#backToTop');
    if (!$btn.length) return;
    $(window).on('scroll', () => $btn.toggleClass('show', $(window).scrollTop() > 400));
    $btn.on('click', () => $('html, body').animate({ scrollTop: 0 }, 500));
  }

  /* ---------- Scroll reveal ---------- */
  function initReveal() {
    const els = document.querySelectorAll('.reveal');
    if (!els.length || !('IntersectionObserver' in window)) { els.forEach((el) => el.classList.add('visible')); return; }
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('visible'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    els.forEach((el) => io.observe(el));
  }

  /* ---------- Bootstrap tooltips / popovers ---------- */
  function initBootstrapBits() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach((el) => new bootstrap.Popover(el));
  }

  /* ---------- Init ---------- */
  $(function () {
    initBackToTop();
    initReveal();
    initBootstrapBits();
  });

  window.HMS = HMS;
})(jQuery, window, document);

/* ---------- AJAX defaults (appended in backend Phase 2) ---------- */
(function ($) {
  'use strict';
  $(function () {
    const token = $('meta[name="csrf-token"]').attr('content');
    if (token) $.ajaxSetup({ headers: { 'X-CSRF-Token': token } });
  });
  // If the server says the session expired, go to the login page.
  // Haddii session-ku dhaco, login-ka u gudbi
  $(document).ajaxError(function (e, xhr) {
    const r = xhr.responseJSON;
    if (xhr.status === 401 && r && r.expired && r.redirect) window.location.href = r.redirect;
  });
})(jQuery);
