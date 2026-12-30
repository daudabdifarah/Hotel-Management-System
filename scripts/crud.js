/* =========================================================
   CRUD.JS - generic AJAX table + modals for every admin module.
   Reads its configuration from <script id="crudConfig"> written by includes/admin/crud.php.
   Fires $(document).trigger('crud:action', [key, row, instance]) for extra actions marked event:true.
   ========================================================= */
(function ($) {
  'use strict';

  // Caawiyayaal: esc() wuxuu qoraalka ka dhigaa mid ammaan ah (XSS)
  const esc = (v) => $('<i>').text(v == null ? '' : v).html();
  const cls = (s) => 'status-' + String(s).toLowerCase().replace(/\s+/g, '-');
  const initials = (n) => String(n || '').trim().split(/\s+/).slice(0, 2).map((w) => w[0] || '').join('').toUpperCase();
  const fmtDate = (v) => {
    if (!v) return '';
    const d = new Date(String(v).slice(0, 10) + 'T00:00:00');
    return isNaN(d) ? esc(v) : d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  };

  function picUrl(base, img) { return /^(https?:)?\/\//i.test(img) ? img : base + '/' + img; }
  function avatar(col, row, base, small) {
    const img = col.image && row[col.image], cls = 'avatar ' + (small ? 'avatar-sm' : '');
    return `<span class="${cls}">${esc(initials(row[col.key]))}` +
      (img ? `<img src="${esc(picUrl(base, img))}" alt="" loading="lazy" onerror="this.remove()">` : '') + '</span>';
  }

  // cell(): sida hal sanduuq oo jadwalka ah loo muujiyo (status, lacag, taariikh...)
  function cell(col, row, base) {
    const v = row[col.key];
    switch (col.type) {
      case 'status': return `<span class="status-badge ${cls(v)}">${esc(v)}</span>`;
      case 'money':  return `<strong>${esc(HMS.formatMoney(v))}</strong>`;
      case 'date':   return fmtDate(v);
      case 'pill':   return `<span class="role-pill">${esc(v)}</span>`;
      case 'avatar': {
        const sub = col.sub ? `<small class="text-muted d-block">${esc(row[col.sub])}</small>` : '';
        return `<div class="d-flex align-items-center gap-2">${avatar(col, row, base, true)}<div class="lh-sm"><strong>${esc(v)}</strong>${sub}</div></div>`;
      }
      default: return esc(v);
    }
  }

  class Crud {
    // Marka bogga la furo: keydi dejinta, xir events-ka, soo qaad xogta
    constructor(cfg) {
      this.cfg = cfg;
      this.state = { page: 1, q: '', filters: {} };
      this.reqId = 0;
      this.$body = $('#crudBody');
      this.$form = $('#crudForm');
      this.bind();
      this.load();
    }

    /* ---------- loading ---------- */
    // load(): AJAX GET -> server-ka ka keen liiska -> jadwalka ku muuji
    load(page) {
      if (page) this.state.page = page;
      const id = ++this.reqId, s = this.state;
      const params = $.extend({ page: s.page, q: s.q }, s.filters);
      $.getJSON(this.cfg.api.list, params).done((res) => {
        if (id !== this.reqId) return;                       // a newer request replaced this one
        if (res.page > res.pages) return this.load(res.pages);
        this.render(res.data); this.pager(res);
      }).fail((xhr) => {
        if (id !== this.reqId) return;
        const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not load the data.';
        this.$body.html(`<tr><td colspan="${this.cfg.columns.length + 2}" class="text-center text-danger py-5">${esc(msg)}</td></tr>`);
      });
    }

    // actions(): badamada saf kasta (View, Edit, Delete...)
    actions(row) {
      const c = this.cfg, self = c.selfId != null && Number(row.id) === Number(c.selfId);
      const hide = (key) => self && c.noSelf.includes(key);
      let h = '<button class="btn btn-sm btn-soft-info btn-view" title="View"><i class="bi bi-eye"></i></button> ';
      c.extra.forEach((x) => {
        if (x.when && !x.when.in.includes(row[x.when.field])) return;
        if (hide(x.key)) return;
        h += `<button class="btn btn-sm ${esc(x.class || 'btn-soft-info')} btn-extra" data-key="${esc(x.key)}" title="${esc(x.title)}"><i class="bi ${esc(x.icon)}"></i></button> `;
      });
      if (c.perms.edit) h += '<button class="btn btn-sm btn-soft-warning btn-edit" title="Edit"><i class="bi bi-pencil"></i></button> ';
      if (c.perms.delete && !hide('delete')) h += '<button class="btn btn-sm btn-soft-danger btn-del" title="Delete"><i class="bi bi-trash"></i></button>';
      return h;
    }

    // render(): saf <tr> u samee diiwaan kasta
    render(rows) {
      const c = this.cfg;
      if (!rows.length) {
        this.$body.html(`<tr><td colspan="${c.columns.length + 2}" class="text-center text-muted py-5"><i class="bi bi-inbox fs-1 d-block"></i>No records found</td></tr>`);
        return;
      }
      this.$body.empty();
      rows.forEach((row) => {
        const tds = c.columns.map((col) => `<td>${cell(col, row, c.base)}</td>`).join('');
        $('<tr>').html(`<td class="text-muted">${esc(row.id)}</td>${tds}<td class="text-end text-nowrap">${this.actions(row)}</td>`)
          .data('row', row).appendTo(this.$body);
      });
    }

    // pager(): lambarrada bogagga hoose
    pager(res) {
      const from = res.total ? (res.page - 1) * res.per_page + 1 : 0, to = Math.min(res.page * res.per_page, res.total);
      $('#crudInfo').text(res.total ? `Showing ${from}-${to} of ${res.total}` : '0 records');
      const $p = $('#crudPager').empty();
      if (res.pages <= 1) return;
      const add = (label, page, active, disabled) =>
        $(`<li class="page-item ${active ? 'active' : ''} ${disabled ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${page}">${label}</a></li>`).appendTo($p);
      add('&laquo;', res.page - 1, false, res.page === 1);
      const start = Math.max(1, Math.min(res.page - 2, res.pages - 4)), end = Math.min(res.pages, start + 4);
      for (let i = start; i <= end; i++) add(i, i, i === res.page, false);
      add('&raquo;', res.page + 1, false, res.page === res.pages);
    }

    /* ---------- events ---------- */
    // bind(): waxa dhacaya marka user-ku wax qoro ama riixo
    bind() {
      const me = this, c = this.cfg;
      let timer;
      $('#crudSearch').on('input', function () {
        clearTimeout(timer); const v = this.value.trim();
        timer = setTimeout(() => { me.state.q = v; me.load(1); }, 300);
      });
      $('.crud-filter').on('change', function () { me.state.filters[$(this).data('key')] = this.value; me.load(1); });
      $('#crudPager').on('click', 'a[data-page]', function (e) { e.preventDefault(); if (!$(this).parent().hasClass('disabled')) me.load(Number($(this).data('page'))); });

      this.$body.on('click', '.btn-view', function () { me.openView($(this).closest('tr').data('row')); });
      this.$body.on('click', '.btn-edit', function () { me.openForm($(this).closest('tr').data('row')); });
      this.$body.on('click', '.btn-del', function () { me.remove($(this).closest('tr').data('row')); });
      this.$body.on('click', '.btn-extra', function () {
        const x = c.extra.find((e) => e.key === $(this).data('key')), row = $(this).closest('tr').data('row');
        me.extra(x, row);
      });
      $('#btnAdd').on('click', () => this.openForm(null));
      this.$form.on('submit', (e) => { e.preventDefault(); this.submit(); });
      this.$form.on('input change', '.is-invalid', function () { $(this).removeClass('is-invalid'); });
      this.$form.on('change', 'input[type=file][data-preview]', function () {
        const f = this.files[0], $img = $($(this).data('preview'));
        if (f) $img.attr('src', URL.createObjectURL(f)).removeClass('d-none'); else $img.addClass('d-none');
      });
    }

    /* ---------- modals ---------- */
    // openView(): daaqadda faahfaahinta
    openView(row) {
      const c = this.cfg, first = c.view.find((x) => x.type === 'avatar');
      $('#viewAvatar').toggleClass('d-none', !first).html(first ? avatar(first, row, c.base, false).replace('avatar', 'avatar avatar-lg') : '');
      $('#viewBody').html(c.view.map((col) => {
        const val = col.type === 'avatar' ? esc(row[col.key]) : cell(col, row, c.base);
        return `<div><dt>${esc(col.label)}</dt><dd>${val === '' ? '<span class="text-muted">-</span>' : val}</dd></div>`;
      }).join(''));
      new bootstrap.Modal('#viewModal').show();
    }

    // openForm(): row = null waa Add, haddii kale waa Edit
    openForm(row) {
      const $f = this.$form, c = this.cfg;
      $f[0].reset(); $f.find('.is-invalid').removeClass('is-invalid'); $f.removeClass('was-validated');
      $f.find('.file-preview').addClass('d-none').attr('src', ''); $f.find('.remove-wrap').addClass('d-none');
      $f.find('[name=id]').val(row ? row.id : '');
      $f.find('option[data-temp]').remove();                 // options added by an earlier Edit
      if (!row) $f.find('select[name=status] option[value="Paid"]').parent().val('Paid');   // new payment
      $f.find('[data-add-only]').prop('required', !row);
      if (row) {
        $f.find('[name]').not('[type=file],[type=checkbox],[name=id]').each(function () {
          let v = row[this.name]; v = v == null ? '' : v;
          if (this.type === 'date') v = String(v).slice(0, 10);
          if (this.tagName === 'SELECT' && !$(this).find('option').filter((i, o) => o.value == v).length && v !== '') {
            $(this).append($('<option data-temp>').val(v).text(v));   // value not in the list (e.g. system-set status)
          }
          $(this).val(v);
        });
        $f.find('input[type=file]').each(function () {
          const n = this.name;
          if (row[n]) { $($(this).data('preview')).attr('src', picUrl(c.base, row[n])).removeClass('d-none'); $f.find('.remove-wrap').removeClass('d-none'); }
        });
      }
      $('#formModalTitle').text((row ? 'Edit ' : 'Add ') + c.title);
      bootstrap.Modal.getOrCreateInstance('#formModal').show();
    }

    /* ---------- save / delete / extra ---------- */
    // submit(): AJAX POST -> create ama update
    submit() {
      const $f = this.$form, form = $f[0], c = this.cfg;
      if (!form.checkValidity()) {
        // muuji sababta saxda ah, ma aha "required" oo keliya
        $f.find(':invalid').each(function () { $(this).closest('[class*=col-]').find('.invalid-feedback').text(this.validationMessage); });
        $f.addClass('was-validated'); return;
      }
      const isEdit = !!$f.find('[name=id]').val();
      const $btn = $f.find('button[type=submit]'), label = $btn.html();
      $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
      $.ajax({ url: isEdit ? c.api.update : c.api.create, method: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json' })
        .done((res) => { bootstrap.Modal.getInstance('#formModal').hide(); HMS.toast('success', res.message); this.load(); })
        .fail((xhr) => this.fail(xhr, $f))
        .always(() => $btn.prop('disabled', false).html(label));
    }

    // fail(): qaladaadka server-ka ku hoos qor field kasta
    fail(xhr, $f) {
      const r = xhr.responseJSON || {};
      if ($f && r.errors) {
        $.each(r.errors, (name, msg) => {
          const $i = $f.find('[name="' + name + '"]').addClass('is-invalid');
          $i.closest('[class*=col-]').find('.invalid-feedback').first().text(msg).css('display', 'block');
        });
      }
      HMS.error(r.message || 'Something went wrong. Please try again.');
    }

    // remove(): marka hore weydii, kadibna tirtir
    remove(row) {
      const c = this.cfg;
      HMS.confirmDelete(c.title.toLowerCase() + ' "' + (row[c.labelKey] || '#' + row.id) + '"').then((ok) => {
        if (!ok) return;
        $.post(c.api.delete, { id: row.id }, null, 'json')
          .done((res) => { HMS.toast('success', res.message); this.load(); })
          .fail((xhr) => this.fail(xhr));
      });
    }

    // extra(): badamada gaarka ah (Confirm, Refund...)
    extra(x, row) {
      if (x.event) { $(document).trigger('crud:action', [x.key, row, this]); return; }
      const run = () => $.post(x.endpoint, $.extend({ id: row.id }, x.params || {}), null, 'json')
        .done((res) => { HMS.toast('success', res.message); this.load(); })
        .fail((xhr) => this.fail(xhr));
      if (!x.confirm) return run();
      Swal.fire({ title: x.title + '?', text: x.confirm.replace('{name}', row[this.cfg.labelKey] || '#' + row.id), icon: 'question',
        showCancelButton: true, confirmButtonColor: '#c9a24d', cancelButtonColor: '#0f1f3d', confirmButtonText: 'Yes, ' + x.title.toLowerCase() })
        .then((r) => { if (r.isConfirmed) run(); });
    }
  }

  $(function () {
    const $c = $('#crudConfig');
    if ($c.length) window.crud = new Crud(JSON.parse($c.text()));
  });
})(jQuery);

/* USERS module: the only behaviour the generic CRUD engine does not provide. */
(function ($) {
  'use strict';
  $(document).on('crud:action', function (e, key, row) {
    if (key === 'password') HMS.openPassword({ id: row.id, name: row.full_name, self: Number(row.id) === Number(window.HMS_SESSION.userId) });
  });
})(jQuery);

/* PAYMENTS: keeps the three summary cards in sync with the table. */
(function ($) {
  'use strict';
  if (!$('#paySummary').length) return;                       // payments page only
  function refresh() {
    $.getJSON($('#paySummary').data('url') + 'summary').done(function (r) {
      ['paid', 'pending', 'refunded'].forEach((k) => $('#sum_' + k).text(HMS.formatMoney(r[k])));
    });
  }
  $(refresh);

  // Add Payment: marka booking la doorto, Amount-ka waxaa lagu qoraa haraaga (waa la beddeli karaa)
  let latest = 0;
  $(document).on('change', '#f_booking_id', function () {
    const $form = $('#crudForm'), $amount = $('#f_amount'), id = this.value, request = ++latest;
    const isEdit = !!$form.find('[name=id]').val();               // Edit: lacagta hore ha la hayo
    if (!isEdit) $amount.val('');
    $('#f_payment_date').val('');
    if (!id) return;
    const url = $('#paySummary').data('url') + 'balance';
    $.getJSON(url, { booking_id: id }).done(function (r) {
      if (request !== latest || $('#f_booking_id').val() !== id) return;
      $('#f_payment_date').val(r.check_out).removeClass('is-invalid');
      if (!isEdit && Number(r.balance) > 0) $amount.val(r.balance).removeClass('is-invalid');
    });
  });
  $(document).ajaxSuccess(function (e, xhr, opts) {              // after any create / update / delete / status change
    if (opts.type === 'POST' && /\/controllers\/payments\.php/.test(opts.url)) refresh();
  });
})(jQuery);
