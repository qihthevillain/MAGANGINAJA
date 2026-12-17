// Interaksi ringan: menu mobile, dropdown, dialog konfirmasi, tampil/sembunyi password, alert. Tanpa library.
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Menu publik (mobile)
  var hdr = $('.site-header');
  var mb = $('.menu-btn');
  if (hdr && mb) mb.addEventListener('click', function () {
    var open = hdr.classList.toggle('is-open');
    mb.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Sidebar (mobile)
  $$('[data-side-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.toggle('side-open'); });
  });
  var scrim = $('.scrim');
  if (scrim) scrim.addEventListener('click', function () { document.body.classList.remove('side-open'); });

  // Dropdown
  $$('.dropdown').forEach(function (dd) {
    var btn = $('[data-dropdown]', dd);
    if (!btn) return;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = dd.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  document.addEventListener('click', function (e) {
    $$('.dropdown.is-open').forEach(function (d) { if (!d.contains(e.target)) d.classList.remove('is-open'); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      $$('.dropdown.is-open').forEach(function (d) { d.classList.remove('is-open'); });
      document.body.classList.remove('side-open');
    }
  });

  // Tampil/sembunyi password
  $$('[data-toggle-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = document.getElementById(b.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      b.classList.toggle('is-on', show);
    });
  });

  // Dialog konfirmasi untuk tombol/form berbahaya: <form data-confirm="Pertanyaan?" data-confirm-ok="Hapus">
  var dlg = $('#confirm-dialog');
  $$('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1' || !dlg || typeof dlg.showModal !== 'function') {
        if (!dlg || typeof dlg.showModal !== 'function') { if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault(); }
        return;
      }
      e.preventDefault();
      $('#confirm-text', dlg).textContent = form.getAttribute('data-confirm');
      $('#confirm-ok', dlg).textContent = form.getAttribute('data-confirm-ok') || 'Ya, lanjutkan';
      $('#confirm-ok', dlg).className = form.hasAttribute('data-confirm-primary') ? 'btn' : 'btn btn-danger';
      dlg.returnValue = '';
      dlg.showModal();
      dlg.addEventListener('close', function once() {
        dlg.removeEventListener('close', once);
        if (dlg.returnValue === 'ok') { form.dataset.confirmed = '1'; form.submit(); }
      });
    });
  });

  // Cegah klik ganda saat mengirim formulir
  $$('form[data-once]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var b = $('button[type=submit]', f);
      if (b) { setTimeout(function () { b.disabled = true; b.dataset.label = b.textContent; b.textContent = 'Memproses…'; }, 0); }
    });
  });

  // Auto-submit filter
  $$('select[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  // Nama file terpilih + validasi ukuran sisi klien (server tetap memvalidasi)
  $$('input[type=file][data-max]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      var msg = inp.parentNode.querySelector('.client-error');
      if (msg) msg.remove();
      if (f && f.size > parseInt(inp.getAttribute('data-max'), 10)) {
        var p = document.createElement('p');
        p.className = 'field-error client-error';
        p.textContent = 'Ukuran file terlalu besar.';
        inp.parentNode.appendChild(p);
        inp.value = '';
      }
    });
  });

  // Hitung karakter textarea
  $$('textarea[data-count]').forEach(function (t) {
    var out = document.getElementById(t.getAttribute('data-count'));
    var upd = function () { if (out) out.textContent = t.value.length + '/' + t.getAttribute('maxlength'); };
    t.addEventListener('input', upd); upd();
  });

  // Indikator kekuatan password + daftar syarat
  $$('[data-meter]').forEach(function (m) {
    var input = document.getElementById(m.getAttribute('data-meter'));
    var bar = $('i', m), txt = $('.meter-text', m);
    var reqs = $('[data-reqs="' + m.getAttribute('data-meter') + '"]');
    if (!input) return;
    var upd = function () {
      var v = input.value, score = 0;
      var ok = { len: v.length >= 8, alpha: /[A-Za-z]/.test(v), num: /\d/.test(v) };
      if (v.length >= 8) score++; if (v.length >= 12) score++;
      if (ok.alpha && ok.num) score++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++; if (/[^A-Za-z0-9]/.test(v)) score++;
      var level = !v ? 0 : score <= 2 ? 1 : score <= 3 ? 2 : 3;
      m.setAttribute('data-level', level);
      bar.style.width = (level * 33.4) + '%';
      txt.textContent = ['Kekuatan password', 'Lemah', 'Cukup', 'Kuat'][level];
      if (reqs) Object.keys(ok).forEach(function (k) { var li = $('[data-req="' + k + '"]', reqs); if (li) li.classList.toggle('is-ok', ok[k]); });
    };
    input.addEventListener('input', upd); upd();
  });
})();
