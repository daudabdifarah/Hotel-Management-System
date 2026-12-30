/* =========================================================
   AUTH.JS - login, register, forgot/reset password (jQuery AJAX)
   Forms: <form class="js-auth-form" data-endpoint="..."> with .invalid-feedback after each field.
   ========================================================= */
(function ($) {
  'use strict';

  // Tirtir qaladaadkii hore ee form-ka
  function clearErrors($f) {
    $f.find('.is-invalid').removeClass('is-invalid');
    $f.find('.invalid-feedback').text('').hide();
  }
  $(document).on('input change', 'form.js-auth-form .is-invalid', function () {
    $(this).removeClass('is-invalid');
    $(this).closest('.reg-avatar-info, .col-12, .col-md-4, .col-md-6, .col-md-8, .mb-3').find('.invalid-feedback').first().text('').hide();
  });

  // Qalad kasta ku hoos qor field-kiisa
  function showErrors($f, errors) {
    $.each(errors || {}, function (name, msg) {
      const $i = $f.find('[name="' + name + '"]');
      $i.addClass('is-invalid');
      $i.closest('.reg-avatar-info, .col-12, .col-md-4, .col-md-6, .col-md-8, .mb-3').find('.invalid-feedback').first().text(msg).show();
    });
  }

  /* show / hide password */
  $(document).on('click', '.pw-toggle', function () {
    const $i = $(this).siblings('input'), show = $i.attr('type') === 'password';
    $i.attr('type', show ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye', !show).toggleClass('bi-eye-slash', show);
  });

  /* password strength meter */
  const LEVELS = ['', 'Weak', 'Fair', 'Good', 'Strong'];
  // Cabbir xoogga password-ka inta la qorayo
  $(document).on('input', '#regPassword', function () {
    const v = this.value; let n = 0;
    if (v.length >= 8) n++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++;
    if (/\d/.test(v)) n++;
    if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) n++;
    if (!v) n = 0;
    const $m = $(this).closest('.col-md-6');
    $m.find('.pw-meter').attr('data-level', n);
    $m.find('.pw-meter-label').text(n ? 'Strength: ' + LEVELS[n] : '');
  });

  /* profile picture: preview, size/type check, remove */
  function resetPicture($f) {
    $f.find('input[type=file]').val('');
    $f.find('.reg-avatar-circle img').addClass('d-none').removeAttr('src');
    $f.find('.reg-avatar-icon').removeClass('d-none');
    $f.find('#rPictureRemove').addClass('d-none');
  }
  // Sawirka hubi oo tus ka hor inta aan la dirin
  $(document).on('change', 'input[type=file][data-preview]', function () {
    const $f = $(this).closest('form'), file = this.files[0];
    $(this).removeClass('is-invalid').siblings('.invalid-feedback').text('').hide();
    if (!file) { resetPicture($f); return; }
    const reader = new FileReader();
    reader.onload = function (ev) {
      $($(this_input).data('preview')).attr('src', ev.target.result).removeClass('d-none');
      $f.find('.reg-avatar-icon').addClass('d-none');
      $f.find('#rPictureRemove').removeClass('d-none');
    };
    const this_input = this;
    reader.readAsDataURL(file);
  });
  $(document).on('click', '#rPictureRemove', function () { resetPicture($(this).closest('form')); });

  // Form-yada login, register iyo booking: AJAX ku dir
  $(document).on('submit', 'form.js-auth-form', function (e) {
    e.preventDefault();
    const $f = $(this);
    clearErrors($f);          // every validation message comes from the backend response

    const $btn = $f.find('button[type=submit]'), label = $btn.html();
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Please wait...');

    const hasFile = $f.find('input[type=file]').length > 0;
    const ajaxOpts = { url: $f.data('endpoint'), method: 'POST', dataType: 'json' };
    if (hasFile) { ajaxOpts.data = new FormData($f[0]); ajaxOpts.processData = false; ajaxOpts.contentType = false; }
    else ajaxOpts.data = $f.serialize();

    $.ajax(ajaxOpts)
      .done(function (res) {
        const opts = { icon: 'success', title: res.message, confirmButtonColor: '#c9a24d' };
        if (res.dev_link) {                                   // password reset in development mode
          opts.html = $('<div class="small">').append(
            $('<p>').text('Development mode (no mail server): use this link.'),
            $('<a>').attr('href', res.dev_link).text('Open the reset link'))[0];
          opts.title = 'Reset link created';
        }
        if (res.redirect) { opts.timer = 1600; opts.timerProgressBar = true; }
        Swal.fire(opts).then(function () { if (res.redirect) window.location.href = res.redirect; });
        if (!res.redirect) { $f[0].reset(); resetPicture($f); $f.find('.pw-meter').attr('data-level', 0).siblings('.pw-meter-label').text(''); }
      })
      .fail(function (xhr) {
        const r = xhr.responseJSON || {};
        if (r.errors) showErrors($f, r.errors);
        HMS.error(r.message || 'Something went wrong. Please try again.');
      })
      .always(function () { $btn.prop('disabled', false).html(label); });
  });
})(jQuery);
