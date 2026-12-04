(function () {
  'use strict';
  const PER_PAGE = 9;
  const $ = (s, c = document) => c.querySelector(s);

  window.addEventListener('load', () => { const l = $('#page-loader'); if (l) l.classList.add('done'); });
  setTimeout(() => { const l = $('#page-loader'); if (l) l.classList.add('done'); }, 2500);

  const navBtn = $('.nav-toggle'), nav = $('#site-nav');
  if (navBtn && nav) {
    navBtn.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      navBtn.setAttribute('aria-expanded', open);
    });
  }

  function esc(v) {
    return String(v ?? '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function rupiah(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  }
  function truncate(s, max = 90) {
    s = String(s ?? '');
    return s.length <= max ? s : s.slice(0, max - 1).trimEnd() + '…';
  }
  function contactLink(c) {
    c = String(c ?? '').trim();
    if (!c) return null;
    if (/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(c)) return 'mailto:' + c;
    let d = c.replace(/\D+/g, '');
    if (!d) return null;
    if (d.startsWith('0')) d = '62' + d.slice(1);
    return 'https://wa.me/' + d;
  }

  function renderCard(p) {
    const detail = 'product-detail.html?slug=' + encodeURIComponent(p.slug);
    return `
      <article class="product-card">
        <a class="pc-media" href="${esc(detail)}">
          <img src="${esc(p.image_url)}" alt="${esc(p.product_name)}" loading="lazy" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
          <span class="pc-cat">${esc(p.category_name)}</span>
        </a>
        <div class="pc-body">
          <p class="pc-region">${esc(p.region_name)}</p>
          <h3 class="pc-title"><a href="${esc(detail)}">${esc(p.product_name)}</a></h3>
          <p class="pc-umkm">${esc(p.umkm_name)}</p>
          <p class="pc-desc">${esc(truncate(p.description, 90))}</p>
          <div class="pc-foot">
            <strong class="pc-price">${esc(rupiah(p.price))}</strong>
            <a class="btn btn-sm btn-outline" href="${esc(detail)}">View Details</a>
          </div>
        </div>
      </article>`;
  }

  let cachePromise = null;
  function loadCatalogData() {
    if (!cachePromise) {
      cachePromise = fetch('data/catalog.json').then((r) => {
        if (!r.ok) throw new Error('Gagal memuat data katalog.');
        return r.json();
      });
    }
    return cachePromise;
  }

  function renderPagination(total, page, params) {
    const pages = Math.ceil(total / PER_PAGE);
    if (pages <= 1) return '';
    const link = (p, label, cls = '') => {
      const sp = new URLSearchParams(params);
      sp.set('page', String(p));
      return `<a class="page-link ${cls}" href="?${esc(sp.toString())}" data-page="${p}">${label}</a>`;
    };
    let h = '<nav class="pagination" aria-label="Halaman">';
    if (page > 1) h += link(page - 1, '&lsaquo; Sebelumnya');
    for (let i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - page) <= 1) h += link(i, String(i), i === page ? 'active' : '');
      else if (Math.abs(i - page) === 2) h += '<span class="page-gap">…</span>';
    }
    if (page < pages) h += link(page + 1, 'Berikutnya &rsaquo;');
    return h + '</nav>';
  }

  window.initCatalogPage = function () {
    const cf = $('#catalog-filter'), res = $('#catalog-results');
    if (!cf || !res) return;
    let timer;

    const readParams = () => {
      const sp = new URLSearchParams(location.search);
      return {
        q: (sp.get('q') || '').trim(),
        category: Number(sp.get('category') || 0),
        region: Number(sp.get('region') || 0),
        sort: sp.get('sort') || 'newest',
        page: Math.max(1, Number(sp.get('page') || 1)),
      };
    };

    const syncForm = (st) => {
      cf.elements.q.value = st.q;
      cf.elements.category.value = st.category ? String(st.category) : '';
      cf.elements.region.value = st.region ? String(st.region) : '';
      cf.elements.sort.value = ['newest', 'cheapest', 'expensive', 'name'].includes(st.sort) ? st.sort : 'newest';
    };

    const render = async (push) => {
      const st = readParams();
      syncForm(st);
      const data = await loadCatalogData();
      let list = data.products.filter((p) => {
        if (st.q && !p.product_name.toLowerCase().includes(st.q.toLowerCase())) return false;
        if (st.category > 0 && p.category_id !== st.category) return false;
        if (st.region > 0 && p.region_id !== st.region) return false;
        return true;
      });
      if (st.sort === 'cheapest') list.sort((a, b) => a.price - b.price || b.id - a.id);
      else if (st.sort === 'expensive') list.sort((a, b) => b.price - a.price || b.id - a.id);
      else if (st.sort === 'name') list.sort((a, b) => a.product_name.localeCompare(b.product_name));
      else list.sort((a, b) => b.id - a.id);

      const total = list.length;
      const pages = Math.max(1, Math.ceil(total / PER_PAGE));
      const page = Math.min(st.page, pages);
      const slice = list.slice((page - 1) * PER_PAGE, page * PER_PAGE);

      const cleanParams = {};
      if (st.q) cleanParams.q = st.q;
      if (st.category > 0) cleanParams.category = String(st.category);
      if (st.region > 0) cleanParams.region = String(st.region);
      if (st.sort !== 'newest') cleanParams.sort = st.sort;

      if (!slice.length) {
        res.innerHTML = `<p class="result-meta">0 produk ditemukan</p>
          <div class="empty"><h3>Produk tidak ditemukan</h3><p>Coba kata kunci lain atau hapus beberapa filter.</p>
          <a class="btn btn-outline btn-sm" href="catalog.html">Reset filter</a></div>`;
      } else {
        res.innerHTML = `<p class="result-meta">${total} produk ditemukan</p>
          <div class="grid grid-3">${slice.map(renderCard).join('')}</div>
          ${renderPagination(total, page, cleanParams)}`;
      }
      if (push) {
        const sp = new URLSearchParams(cleanParams);
        if (page > 1) sp.set('page', String(page));
        const qs = sp.toString();
        history.pushState({}, '', qs ? '?' + qs : location.pathname);
      }
    };

    const applyFromForm = (page = 1) => {
      const sp = new URLSearchParams();
      const q = cf.elements.q.value.trim();
      const c = cf.elements.category.value;
      const r = cf.elements.region.value;
      const s = cf.elements.sort.value;
      if (q) sp.set('q', q);
      if (c) sp.set('category', c);
      if (r) sp.set('region', r);
      if (s && s !== 'newest') sp.set('sort', s);
      if (page > 1) sp.set('page', String(page));
      const qs = sp.toString();
      history.pushState({}, '', qs ? '?' + qs : location.pathname);
      render(false);
    };

    cf.addEventListener('submit', (ev) => { ev.preventDefault(); applyFromForm(1); });
    cf.querySelectorAll('select').forEach((s) => s.addEventListener('change', () => applyFromForm(1)));
    cf.elements.q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => applyFromForm(1), 220); });
    res.addEventListener('click', (ev) => {
      const a = ev.target.closest('.page-link');
      if (!a) return;
      ev.preventDefault();
      applyFromForm(Number(a.dataset.page || 1));
      window.scrollTo({ top: cf.offsetTop - 90, behavior: 'smooth' });
    });
    window.addEventListener('popstate', () => render(false));
    render(false);
  };

  window.initRegionsPage = async function () {
    const id = Number(new URLSearchParams(location.search).get('id') || 0);
    const data = await loadCatalogData();
    const crumbs = $('#regions-crumbs'), title = $('#regions-title'), sub = $('#regions-subtitle'), box = $('#regions-content');
    if (id > 0) {
      const reg = data.regions.find((r) => r.id === id);
      if (!reg) {
        document.title = 'Daerah tidak ditemukan | Jateng Product Hub';
        box.innerHTML = '<div class="empty"><h3>Daerah tidak ditemukan</h3><a class="btn btn-outline btn-sm" href="regions.html">Lihat semua daerah</a></div>';
        return;
      }
      document.title = 'Produk ' + reg.region_name + ' | Jateng Product Hub';
      crumbs.innerHTML = `<a href="index.html">Home</a> / <a href="regions.html">Regions</a> / ${esc(reg.region_name)}`;
      title.textContent = reg.region_name;
      sub.textContent = reg.description;
      const items = data.products.filter((p) => p.region_id === id).sort((a, b) => a.product_name.localeCompare(b.product_name));
      box.innerHTML = (items.length
        ? `<p class="result-meta">${items.length} produk dari ${esc(reg.region_name)}</p><div class="grid grid-3">${items.map(renderCard).join('')}</div>`
        : '<div class="empty"><h3>Belum ada produk dari daerah ini</h3></div>')
        + '<p style="margin-top:2rem"><a class="link-more" href="regions.html">&larr; Semua daerah</a></p>';
    } else {
      const regs = [...data.regions].sort((a, b) => a.region_name.localeCompare(b.region_name));
      box.innerHTML = `<div class="region-grid">${regs.map((r) => `
        <a class="region-card" href="regions.html?id=${r.id}">
          <img src="${esc(r.image_url)}" alt="" loading="lazy" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
          <div><h3>${esc(r.region_name)}</h3><span>${r.total} produk</span></div>
        </a>`).join('')}</div>`;
    }
  };

  window.initProductDetailPage = async function () {
    const slug = (new URLSearchParams(location.search).get('slug') || '').trim();
    const root = $('#detail-root');
    const data = await loadCatalogData();
    const p = data.products.find((item) => item.slug === slug);
    if (!p) {
      document.title = 'Produk tidak ditemukan | Jateng Product Hub';
      root.innerHTML = `<section class="section"><div class="container"><div class="empty">
        <h3>Produk tidak ditemukan</h3><p>Produk mungkin sudah dihapus atau tautannya salah.</p>
        <a class="btn btn-dark btn-sm" href="catalog.html">Kembali ke katalog</a>
      </div></div></section>`;
      return;
    }
    document.title = p.product_name + ' | Jateng Product Hub';
    const order = contactLink(p.contact);
    const gallery = Array.isArray(p.gallery) && p.gallery.length ? p.gallery : [p.image_url];
    const related = data.products.filter((x) => x.region_id === p.region_id && x.id !== p.id).slice(0, 3);
    root.innerHTML = `
      <section class="page-head"><div class="container">
        <div class="crumbs"><a href="index.html">Home</a> / <a href="catalog.html">Catalog</a> / ${esc(p.product_name)}</div>
        <h1>${esc(p.product_name)}</h1>
      </div></section>
      <section class="section"><div class="container detail">
        <div>
          <div class="gallery-main"><img id="gallery-main" src="${esc(gallery[0])}" alt="${esc(p.product_name)}" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'"></div>
          ${gallery.length > 1 ? `<div class="thumbs">${gallery.map((g, i) => `<button type="button" class="${i === 0 ? 'active' : ''}" data-src="${esc(g)}" aria-label="Foto ${i + 1}"><img src="${esc(g)}" alt="" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'"></button>`).join('')}</div>` : ''}
        </div>
        <div>
          <div class="tags">
            <a class="tag" href="catalog.html?category=${p.category_id}">${esc(p.category_name)}</a>
            <a class="tag" href="regions.html?id=${p.region_id}">${esc(p.region_name)}</a>
          </div>
          <div class="detail-price">${esc(rupiah(p.price))}</div>
          <p>${esc(p.description).replace(/\n/g, '<br>')}</p>
          <p>${p.stock > 0 ? `<span class="badge">Stok tersedia: ${p.stock}</span>` : '<span class="badge low">Stok habis</span>'}</p>
          <div class="info-card">
            <h4>Informasi Produsen</h4>
            <p><strong>${esc(p.umkm_name)}</strong></p>
            <p>Asal: ${esc(p.region_name)}, Jawa Tengah</p>
            ${p.contact ? `<p>Kontak: ${esc(p.contact)}</p>` : ''}
          </div>
          ${order ? `<a class="btn btn-gold" href="${esc(order)}" target="_blank" rel="noopener noreferrer">Hubungi Produsen</a> ` : ''}
          <a class="btn btn-outline" href="catalog.html">Kembali ke katalog</a>
        </div>
      </div></section>
      ${related.length ? `<section class="section section-alt"><div class="container">
        <div class="section-head"><h2>Produk lain dari ${esc(p.region_name)}</h2></div>
        <div class="grid grid-3">${related.map(renderCard).join('')}</div>
      </div></section>` : ''}`;
    const mainImg = $('#gallery-main');
    const thumbBtns = root.querySelectorAll('.thumbs button');
    thumbBtns.forEach((btn) => btn.addEventListener('click', () => {
      if (mainImg) mainImg.src = btn.dataset.src;
      thumbBtns.forEach((x) => x.classList.remove('active'));
      btn.classList.add('active');
    }));
  };
})();
