/* Siaga Gempa — interaksi kecil (menu, modal, checklist, donasi, salin nomor) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Pilih titik gempa tanpa menggeser halaman dari posisi peta.
     Posisi scroll disimpan sebelum halaman memuat data pilihan baru. */
  var mapScrollKey = 'siagaGempaMapScrollY';
  var savedMapScroll = null;
  try { savedMapScroll = sessionStorage.getItem(mapScrollKey); } catch (err) {}
  if (savedMapScroll !== null && $('.data-page .map-section')) {
    try { sessionStorage.removeItem(mapScrollKey); } catch (err) {}
    document.documentElement.classList.add('map-scroll-restore');
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    var restoreY = parseInt(savedMapScroll, 10);
    if (!isNaN(restoreY)) {
      window.requestAnimationFrame(function () {
        window.scrollTo(0, restoreY);
        window.requestAnimationFrame(function () {
          window.scrollTo(0, restoreY);
          document.documentElement.classList.remove('map-scroll-restore');
        });
      });
    } else {
      document.documentElement.classList.remove('map-scroll-restore');
    }
  }
  document.addEventListener('click', function (e) {
    var markerLink = e.target.closest && e.target.closest('.map-marker-link');
    if (!markerLink) return;
    try { sessionStorage.setItem(mapScrollKey, String(window.scrollY || window.pageYOffset || 0)); } catch (err) {}
  });

  /* Pertahankan posisi halaman saat filter/tab memuat ulang data.
     Berlaku untuk mitigasi, arsip gempa, orang hilang, kontak darurat, dan berita. */
  var keepScrollKey = 'siagaGempaKeepScroll';
  var keepScrollPages = /(?:edukasi|data|orang|kontak|berita)\.php$/;
  var currentPath = window.location.pathname;
  var pendingScroll = null;
  try { pendingScroll = sessionStorage.getItem(keepScrollKey); } catch (err) {}
  if (pendingScroll && keepScrollPages.test(currentPath)) {
    try { sessionStorage.removeItem(keepScrollKey); } catch (err) {}
    var saved = null;
    try { saved = JSON.parse(pendingScroll); } catch (err) {}
    if (saved && saved.path === currentPath && typeof saved.y === 'number') {
      document.documentElement.classList.add('keep-scroll-restore');
      if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
      var restorePageScroll = function () {
        var maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        window.scrollTo(0, Math.min(saved.y, maxY));
      };
      window.requestAnimationFrame(function () {
        restorePageScroll();
        window.requestAnimationFrame(function () {
          restorePageScroll();
          document.documentElement.classList.remove('keep-scroll-restore');
        });
      });
    }
  }
  function rememberPageScroll() {
    try { sessionStorage.setItem(keepScrollKey, JSON.stringify({ path: currentPath, y: window.scrollY || window.pageYOffset || 0 })); } catch (err) {}
  }
  /* Select gender/status pada Orang Hilang dan sumber pada Berita memakai
     onchange=form.submit(). Event submit biasa tidak terpanggil oleh submit()
     langsung, jadi simpan posisi scroll pada event change sebelum reload. */
  document.addEventListener('change', function (e) {
    var control = e.target;
    if (!control || !control.closest) return;
    var peopleForm = control.closest('.people-section form.filter-line');
    var newsForm = control.closest('.all-news form.filter-line');
    if ((peopleForm && (control.name === 'gender' || control.name === 'status')) ||
        (newsForm && control.name === 'sumber')) {
      rememberPageScroll();
    }
  }, true);
  $$('form').forEach(function (form) {
    if (keepScrollPages.test(currentPath) && (
      form.closest('.mitigation') || form.closest('.data-table-section') ||
      form.closest('.people-section') || form.closest('.directory') ||
      form.closest('.all-news')
    )) {
      form.addEventListener('submit', rememberPageScroll);
    }
  });
  document.addEventListener('click', function (e) {
    var link = e.target.closest && e.target.closest('a');
    if (!link || !keepScrollPages.test(currentPath)) return;
    if (link.closest('.mitigation .tabs') || link.closest('.data-table-section .table-foot') ||
        link.closest('.data-table-section thead')) rememberPageScroll();
  });

  /* Menu login (dropdown) */
  $$('[data-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var el = document.getElementById(btn.getAttribute('data-toggle'));
      if (!el) return;
      el.hidden = !el.hidden;
      btn.setAttribute('aria-expanded', String(!el.hidden));
      var arrow = btn.querySelector('.down'); if (arrow) arrow.classList.toggle('open', !el.hidden);
    });
  });
  document.addEventListener('click', function (e) {
    $$('.login-menu').forEach(function (m) {
      if (!m.hidden && !m.contains(e.target)) { m.hidden = true; var a = $('.login-wrap .down'); if (a) a.classList.remove('open'); }
    });
  });

  /* Hamburger navigasi mobile */
  var burger = $('[data-toggle-nav]');
  if (burger) burger.addEventListener('click', function () {
    var nav = $('#main-nav'); if (nav) nav.classList.toggle('nav-open');
  });

  /* Modal generik */
  function openModal(id) { var m = document.getElementById(id); if (m) { m.hidden = false; var f = m.querySelector('input:not([type=hidden]),button'); if (f) f.focus(); } }
  function closeModal(m) { if (m) m.hidden = true; }
  $$('[data-modal-open]').forEach(function (b) {
    b.addEventListener('click', function () {
      var camp = b.getAttribute('data-campaign'), cid = b.getAttribute('data-campaign-id');
      if (camp) {
        var l = $('[data-campaign-label]'), i = $('[data-campaign-input]');
        if (l) l.textContent = camp; if (i && cid) i.value = cid;
      }
      openModal(b.getAttribute('data-modal-open'));
    });
  });
  $$('[data-modal-close]').forEach(function (b) { b.addEventListener('click', function () { closeModal(b.closest('.modal-backdrop')); }); });
  $$('.modal-backdrop[id]').forEach(function (m) { m.addEventListener('click', function (e) { if (e.target === m) closeModal(m); }); });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    $$('.modal-backdrop[id]').forEach(closeModal);
    var x = $('.modal-backdrop .modal-close[href]'); if (x) window.location.href = x.getAttribute('href');
  });

  /* Salin nomor kontak */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var label = $('span', b), old = label.textContent;
      var done = function () { label.textContent = 'Tersalin'; setTimeout(function () { label.textContent = old; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(b.getAttribute('data-copy')).then(done, done); else done();
    });
  });

  /* Checklist tas siaga: simpan otomatis ke sesi lewat api-checklist.php */
  $$('[data-checklist]').forEach(function (wrap) {
    var total = parseInt(wrap.getAttribute('data-total'), 10) || 1;
    $$('.js-check', wrap).forEach(function (cb) {
      cb.addEventListener('change', function () {
        var label = cb.closest('label'); label.classList.toggle('done', cb.checked);
        var note = $('[data-check-note]', label); if (note) note.textContent = cb.checked ? 'Sudah disiapkan' : 'Belum disiapkan';
        var items = $$('.js-check:checked', wrap).map(function (c) { return c.value; });
        var n = items.length;
        $$('[data-check-count]').forEach(function (el) { el.textContent = n; });
        $$('[data-progress-bar]').forEach(function (el) { el.style.width = (n / total * 100) + '%'; });
        var body = new URLSearchParams(); items.forEach(function (v) { body.append('items[]', v); });
        var tk = $('meta[name=csrf-token]'); if (tk) body.append('_csrf', tk.content);
        fetch('api-checklist.php', { method: 'POST', body: body }).catch(function () {});
      });
    });
  });

  /* Form donasi: nominal, metode, total */
  var dm = $('#modal-donasi');
  if (dm) {
    var fmt = function (n) { return Number(n).toLocaleString('id-ID'); };
    var amt = $('[data-amount-input]', dm), tot = $('[data-total]', dm), met = $('[data-method-input]', dm);
    $$('[data-amount]', dm).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('[data-amount]', dm).forEach(function (x) { x.classList.remove('active'); }); b.classList.add('active');
        amt.value = b.getAttribute('data-amount'); tot.textContent = fmt(amt.value);
      });
    });
    $$('[data-method]', dm).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('[data-method]', dm).forEach(function (x) { x.classList.remove('active'); }); b.classList.add('active');
        met.value = b.getAttribute('data-method');
      });
    });
  }

  /* Filter tabel admin (di sisi klien) */
  $$('[data-table-filter]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase();
      $$('tr', $(inp.getAttribute('data-table-filter'))).forEach(function (tr) { tr.hidden = q && tr.textContent.toLowerCase().indexOf(q) === -1; });
    });
  });

  /* Notifikasi tersimpan hilang sendiri */
  $$('.saved-note').forEach(function (n) { setTimeout(function () { n.hidden = true; }, 3000); });
})();
