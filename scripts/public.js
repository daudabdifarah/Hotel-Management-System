/* =========================================================
   PUBLIC.JS - public website only. Requires jQuery + global.js
   ========================================================= */
(function ($) {
  'use strict';

  /* Navbar turns solid after scrolling (pages with .navbar-solid stay solid) */
  // Navbar-ka midabkiisa beddel marka bogga hoos loo dhaafo
  function handleNavbar() {
    $('#mainNav').toggleClass('scrolled', $(window).scrollTop() > 60);
  }
  $(window).on('scroll', handleNavbar);

  $(function () {
    handleNavbar();

    /* Booking search: today is the minimum check-in; check-out must be after check-in */
    const $in = $('#checkIn'), $out = $('#checkOut');
    if ($in.length && $out.length) {
      const iso = (d) => [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
      const today = new Date();
      const tomorrow = new Date(today.getTime() + 86400000);
      $in.attr('min', iso(today)).val(iso(today));
      $out.attr('min', iso(tomorrow)).val(iso(tomorrow));
      $in.on('change', function () {
        const next = new Date(this.value + 'T00:00:00'); next.setDate(next.getDate() + 1);
        $out.attr('min', iso(next));
        if (!$out.val() || new Date($out.val()) <= new Date(this.value)) $out.val(iso(next));
      });
    }

    /* Gallery lightbox */
    // Sawirka weyneey marka la riixo
    $('.gallery-item').on('click', function () {
      $('#lightboxImg').attr({ src: $(this).data('full'), alt: $(this).data('alt') });
      new bootstrap.Modal('#lightboxModal').show();
    });

    /* Image fallback: if a remote photo fails, show a navy/gold placeholder */
    $('img').on('error', function () {
      if (this.dataset.failed) return;
      this.dataset.failed = '1';
      this.src = 'data:image/svg+xml;utf8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="675"><rect width="100%" height="100%" fill="#16294f"/>' +
        '<text x="50%" y="50%" fill="#c9a24d" font-family="Georgia" font-size="32" text-anchor="middle">Image unavailable</text></svg>');
    });

    /* Count-up numbers: <strong data-count="1200">0</strong> */
    const counters = document.querySelectorAll('[data-count]');
    if (counters.length && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
          if (!en.isIntersecting) return;
          const el = en.target, end = Number(el.dataset.count), suffix = el.dataset.suffix || '';
          const start = performance.now(), dur = 1400;
          (function step(now) {
            const p = Math.min((now - start) / dur, 1);
            el.textContent = Math.floor(end * p).toLocaleString() + suffix;
            if (p < 1) requestAnimationFrame(step);
          })(start);
          io.unobserve(el);
        });
      }, { threshold: .5 });
      counters.forEach((c) => io.observe(c));
    }
  });
})(jQuery);

/* =========================================================
   INNER PAGES (appended): rooms filter, room gallery, booking summary, register
   ========================================================= */
(function ($) {
  'use strict';
  $(function () {

    /* ---- Rooms page: live filter + sort ---- */
    const $grid = $('#roomsGrid');
    if ($grid.length) {
      const $items = $grid.children('.room-item');
      const $price = $('#fPrice');
      // Shaandhee qolalka
      function filterRooms() {
        const q = ($('#fSearch').val() || '').toLowerCase().trim();
        const type = $('#fType').val(), guests = Number($('#fGuests').val() || 1);
        const max = Number($price.val()), onlyAvail = $('#fAvailable').is(':checked');
        $('#fPriceLabel').text(HMS.formatMoney(max).replace('.00', ''));
        let shown = 0;
        $items.each(function () {
          const d = $(this).data();
          const ok = (!q || String(d.name).toLowerCase().includes(q))
            && (!type || d.type === type) && d.capacity >= guests && d.price <= max
            && (!onlyAvail || d.status === 'Available');
          $(this).toggle(ok); if (ok) shown++;
        });
        $('#roomCount').text(shown);
        $('#noRooms').toggleClass('d-none', shown > 0);
      }
      // Kala horreysii qolalka qiimaha
      function sortRooms() {
        const dir = $('#fSort').val();
        if (!dir) return;
        $items.sort((a, b) => dir === 'low' ? $(a).data('price') - $(b).data('price') : $(b).data('price') - $(a).data('price')).appendTo($grid);
      }
      $('#fSearch, #fType, #fGuests, #fPrice, #fAvailable').on('input change', filterRooms);
      $('#fSort').on('change', sortRooms);
      $('#fReset').on('click', () => setTimeout(filterRooms, 0));
      filterRooms();
    }

    /* ---- Room details: thumbnail gallery ---- */
    $('.room-thumbs img').on('click', function () {
      $('#roomMainImg').attr('src', $(this).data('full'));
      $(this).addClass('active').siblings().removeClass('active');
    });

    /* ---- Booking: live price summary + date validation ---- */
    const $form = $('#bookingForm');
    if ($form.length) {
      // Tirada habeennada
      function nights() {
        const a = new Date($('#bkIn').val()), b = new Date($('#bkOut').val());
        const n = Math.round((b - a) / 86400000);
        return isFinite(n) && n > 0 ? n : 0;
      }
      // Muuji wadarta qiimaha booking-ka
      function summary() {
        const opt = $('#bkRoom option:selected'), price = Number(opt.data('price') || 0), n = nights();
        $('#sumRoom').text(opt.val() ? opt.data('name') : '-');
        $('#sumNights').text(n || '-');
        $('#sumPrice').text(price ? HMS.formatMoney(price) : '-');
        $('#sumTotal').text(HMS.formatMoney(price * n));
        $('#bkOut')[0].setCustomValidity(n > 0 || !$('#bkOut').val() ? '' : 'Check-out must be after check-in');
      }
      const iso = (d) => [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
      const today = iso(new Date());
      $('#bkIn').attr('min', today);
      $('#bkIn, #bkOut, #bkRoom').on('input change', function () {
        if (this.id === 'bkIn') $('#bkOut').attr('min', this.value || today);
        summary();
      });
      summary();
    }

    /* ---- Register: confirm password must match ---- */
    $('#regConfirm, #regPassword').on('input', function () {
      const el = $('#regConfirm')[0];
      if (el) el.setCustomValidity($('#regConfirm').val() === $('#regPassword').val() ? '' : 'Passwords do not match');
    });
  });
})(jQuery);
