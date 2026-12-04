(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  // Loader
  window.addEventListener('load', () => { const l = $('#page-loader'); if (l) l.classList.add('done'); });
  setTimeout(() => { const l = $('#page-loader'); if (l) l.classList.add('done'); }, 2500);

  // Toast
  function toast(msg, type) {
    const root = $('#toast-root'); if (!root) return;
    const t = document.createElement('div');
    t.className = 'toast ' + (type || '');
    t.setAttribute('role', 'status');
    t.textContent = msg;
    root.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 320); }, 4200);
  }
  window.showToast = toast;
  try {
    JSON.parse($('#flash-data').textContent || '[]').forEach(f => toast(f.msg, f.type));
  } catch (e) {}

  // Mobile nav
  const navBtn = $('.nav-toggle'), nav = $('#site-nav');
  if (navBtn && nav) {
    navBtn.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      navBtn.setAttribute('aria-expanded', open);
    });
  }
  const sideBtn = $('#side-toggle'), side = $('#admin-side');
  if (sideBtn && side) sideBtn.addEventListener('click', () => side.classList.toggle('open'));

  // Confirm dialog untuk aksi hapus
  const dlg = $('#confirm-dialog');
  $$('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', ev => {
      if (form.dataset.confirmed === '1') return;
      ev.preventDefault();
      if (!dlg || !dlg.showModal) { if (confirm(form.dataset.confirm)) form.submit(); return; }
      $('#confirm-text').textContent = form.dataset.confirm;
      dlg.returnValue = '';
      dlg.showModal();
      dlg.addEventListener('close', function once() {
        dlg.removeEventListener('close', once);
        if (dlg.returnValue === 'ok') { form.dataset.confirmed = '1'; form.submit(); }
      });
    });
  });

  // Validasi form sisi klien
  $$('form[data-validate]').forEach(form => {
    form.addEventListener('submit', ev => {
      let ok = true;
      $$('.field', form).forEach(f => { f.classList.remove('invalid'); const o = $('.err', f); if (o) o.remove(); });
      $$('[required]', form).forEach(inp => {
        let msg = '';
        if (!inp.value.trim()) msg = 'Kolom ini wajib diisi.';
        else if (inp.type === 'email' && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(inp.value)) msg = 'Format email tidak valid.';
        else if (inp.type === 'password' && inp.dataset.min && inp.value.length < +inp.dataset.min) msg = 'Minimal ' + inp.dataset.min + ' karakter.';
        else if (inp.type === 'number' && inp.min !== '' && +inp.value < +inp.min) msg = 'Nilai minimal ' + inp.min + '.';
        if (msg) {
          ok = false;
          const f = inp.closest('.field');
          if (f) { f.classList.add('invalid'); const d = document.createElement('div'); d.className = 'err'; d.textContent = msg; f.appendChild(d); }
        }
      });
      const pw = $('input[name=password]', form), pc = $('input[name=password_confirm]', form);
      if (pw && pc && pw.value !== pc.value) {
        ok = false; const f = pc.closest('.field'); f.classList.add('invalid');
        const d = document.createElement('div'); d.className = 'err'; d.textContent = 'Konfirmasi password tidak sama.'; f.appendChild(d);
      }
      $$('input[type=file]', form).forEach(inp => {
        Array.from(inp.files || []).forEach(file => {
          if (file.size > 5 * 1024 * 1024 || !/^image\/(jpeg|png|webp)$/.test(file.type)) {
            ok = false; toast('Gambar harus JPG/PNG/WEBP dan maksimal 5 MB: ' + file.name, 'error');
          }
        });
      });
      if (!ok) { ev.preventDefault(); const first = $('.invalid', form); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    });
  });

  // Katalog dinamis (AJAX)
  const cf = $('#catalog-filter'), res = $('#catalog-results');
  if (cf && res) {
    let timer;
    const load = (u, push) => {
      res.classList.add('loading');
      fetch(u + (u.includes('?') ? '&' : '?') + 'ajax=1', { headers: { 'X-Requested-With': 'fetch' } })
        .then(r => { if (!r.ok) throw new Error(); return r.text(); })
        .then(html => { res.innerHTML = html; res.classList.remove('loading'); if (push) history.pushState({}, '', u); })
        .catch(() => { res.classList.remove('loading'); toast('Gagal memuat produk. Coba lagi.', 'error'); });
    };
    const submit = () => load('?' + new URLSearchParams(new FormData(cf)).toString(), true);
    cf.addEventListener('submit', ev => { ev.preventDefault(); submit(); });
    $$('select', cf).forEach(s => s.addEventListener('change', submit));
    $('input[name=q]', cf).addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(submit, 350); });
    res.addEventListener('click', ev => {
      const a = ev.target.closest('.page-link'); if (!a) return;
      ev.preventDefault(); load(a.getAttribute('href'), true);
      window.scrollTo({ top: cf.offsetTop - 90, behavior: 'smooth' });
    });
    window.addEventListener('popstate', () => load(location.search, false));
  }

  // Galeri produk
  const main = $('#gallery-main');
  $$('.thumbs button').forEach(b => b.addEventListener('click', () => {
    main.src = b.dataset.src;
    $$('.thumbs button').forEach(x => x.classList.remove('active')); b.classList.add('active');
  }));

  // Preview upload
  $$('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const box = $(inp.dataset.preview); if (!box) return; box.innerHTML = '';
    Array.from(inp.files).forEach(f => {
      if (!f.type.startsWith('image/')) return;
      const fig = document.createElement('figure'); const im = document.createElement('img');
      im.src = URL.createObjectURL(f); fig.appendChild(im); box.appendChild(fig);
    });
  }));
})();
