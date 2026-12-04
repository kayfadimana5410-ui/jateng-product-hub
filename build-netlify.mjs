import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const SRC_DIR = path.join(__dirname, 'jateng-product-hub');
const DIST_DIR = path.join(__dirname, 'dist');

function escapeHtml(val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function rupiah(n) {
  return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
}

function truncate(text, max = 90) {
  const s = String(text ?? '');
  if (s.length <= max) return s;
  return s.slice(0, max - 1).trimEnd() + '…';
}

function parseSqlTuples(valuesBlock) {
  const rows = [];
  let i = 0;
  const len = valuesBlock.length;

  while (i < len) {
    while (i < len && valuesBlock[i] !== '(') i++;
    if (i >= len) break;
    i++; // skip '('

    const row = [];
    while (i < len) {
      while (i < len && /\s/.test(valuesBlock[i])) i++;
      if (valuesBlock[i] === ')') {
        i++;
        break;
      }

      if (valuesBlock[i] === "'") {
        i++;
        let str = '';
        while (i < len) {
          if (valuesBlock[i] === "'") {
            if (valuesBlock[i + 1] === "'") {
              str += "'";
              i += 2;
            } else {
              i++;
              break;
            }
          } else {
            str += valuesBlock[i++];
          }
        }
        row.push(str);
      } else {
        let token = '';
        while (i < len && valuesBlock[i] !== ',' && valuesBlock[i] !== ')') {
          token += valuesBlock[i++];
        }
        token = token.trim();
        if (/^NULL$/i.test(token)) row.push(null);
        else if (/^-?\d+(\.\d+)?$/.test(token)) row.push(Number(token));
        else row.push(token);
      }

      while (i < len && /\s/.test(valuesBlock[i])) i++;
      if (valuesBlock[i] === ',') i++;
      else if (valuesBlock[i] === ')') {
        i++;
        break;
      }
    }
    rows.push(row);
  }
  return rows;
}

function extractInsert(sql, table) {
  const re = new RegExp(`INSERT\\s+INTO\\s+${table}\\s*\\(([^)]+)\\)\\s*VALUES\\s*([\\s\\S]*?);`, 'i');
  const m = sql.match(re);
  if (!m) return [];
  const cols = m[1].split(',').map((c) => c.trim());
  const tuples = parseSqlTuples(m[2]);
  return tuples.map((vals) => {
    const obj = {};
    cols.forEach((col, idx) => {
      obj[col] = vals[idx] ?? null;
    });
    return obj;
  });
}

function copyDir(src, dest, { ignore = [] } = {}) {
  if (!fs.existsSync(src)) return;
  fs.mkdirSync(dest, { recursive: true });
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    if (ignore.includes(entry.name)) continue;
    const s = path.join(src, entry.name);
    const d = path.join(dest, entry.name);
    if (entry.isDirectory()) copyDir(s, d, { ignore });
    else fs.copyFileSync(s, d);
  }
}

function slugify(text) {
  return String(text ?? '')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

const IMAGE_EXT_RE = /\.(jpe?g|png|webp)$/i;

function listImageFiles(dir) {
  if (!fs.existsSync(dir)) return [];
  return fs
    .readdirSync(dir, { withFileTypes: true })
    .filter((entry) => entry.isFile() && IMAGE_EXT_RE.test(entry.name))
    .map((entry) => entry.name)
    .sort((a, b) => a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' }));
}

function findAutoImage(files, baseSlug) {
  const target = baseSlug.toLowerCase();
  const match = files.find((name) => slugify(name.replace(IMAGE_EXT_RE, '')) === target);
  return match || null;
}

function productGallery(p, productFiles) {
  const gallery = [];
  if (p.image) {
    if (/^https?:\/\//i.test(p.image)) gallery.push(p.image);
    else if (fs.existsSync(path.join(SRC_DIR, 'uploads', 'products', p.image))) {
      gallery.push('uploads/products/' + encodeURIComponent(p.image));
    }
  }
  const slug = String(p.slug || '').toLowerCase();
  if (gallery.length === 0 && slug) {
    const mainMatch = findAutoImage(productFiles, slug);
    if (mainMatch) gallery.push('uploads/products/' + encodeURIComponent(mainMatch));
  }
  if (slug) {
    const extraRe = new RegExp(`^${slug.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}-\\d+$`, 'i');
    for (const file of productFiles) {
      const baseSlug = slugify(file.replace(IMAGE_EXT_RE, ''));
      if (extraRe.test(baseSlug)) {
        const url = 'uploads/products/' + encodeURIComponent(file);
        if (!gallery.includes(url)) gallery.push(url);
      }
    }
  }
  if (gallery.length === 0) {
    const cid = Number(p.category_id);
    const idx = cid >= 1 && cid <= 6 ? cid : 0;
    gallery.push(`assets/images/cat-${idx}.svg`);
  }
  return gallery;
}

function regionImageUrl(r, regionFiles) {
  if (r.image) {
    if (/^https?:\/\//i.test(r.image)) return r.image;
    const localUpload = path.join(SRC_DIR, 'uploads', 'regions', r.image);
    if (fs.existsSync(localUpload)) return 'uploads/regions/' + encodeURIComponent(r.image);
  }
  const autoMatch =
    findAutoImage(regionFiles, slugify(r.region_name)) || findAutoImage(regionFiles, String(r.id));
  if (autoMatch) return 'uploads/regions/' + encodeURIComponent(autoMatch);
  return 'assets/images/region.svg';
}

function renderProductCard(p) {
  const detail = `product-detail.html?slug=${encodeURIComponent(p.slug)}`;
  return `
    <article class="product-card">
      <a class="pc-media" href="${escapeHtml(detail)}">
        <img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.product_name)}" loading="lazy" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
        <span class="pc-cat">${escapeHtml(p.category_name)}</span>
      </a>
      <div class="pc-body">
        <p class="pc-region">${escapeHtml(p.region_name)}</p>
        <h3 class="pc-title"><a href="${escapeHtml(detail)}">${escapeHtml(p.product_name)}</a></h3>
        <p class="pc-umkm">${escapeHtml(p.umkm_name)}</p>
        <p class="pc-desc">${escapeHtml(truncate(p.description, 90))}</p>
        <div class="pc-foot">
          <strong class="pc-price">${escapeHtml(rupiah(p.price))}</strong>
          <a class="btn btn-sm btn-outline" href="${escapeHtml(detail)}">View Details</a>
        </div>
      </div>
    </article>`;
}

function layout({ title, activeNav = '', body, pageScript = '' }) {
  const navItems = [
    ['index.html', 'Home', 'home'],
    ['catalog.html', 'Catalog', 'catalog'],
    ['regions.html', 'Regions', 'regions'],
    ['about.html', 'About Us', 'about'],
  ];
  const navHtml = navItems
    .map(([href, label, key]) => `<a href="${href}" class="${activeNav === key ? 'active' : ''}">${label}</a>`)
    .join('\n        ');

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>${escapeHtml(title)} | Jateng Product Hub</title>
  <meta name="description" content="Discover the Heritage, Explore the Products of Central Java.">
  <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div id="page-loader" aria-hidden="true"><span class="loader-mark"></span></div>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="index.html" aria-label="Jateng Product Hub">
      <img src="assets/images/favicon.svg" alt="" width="38" height="38">
      <span class="brand-text">Jateng <b>Product Hub</b></span>
    </a>
    <button class="nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="site-nav"><span></span><span></span><span></span></button>
    <nav id="site-nav" class="site-nav">
      ${navHtml}
      <span class="nav-sep"></span>
      <a class="btn btn-sm btn-gold" href="catalog.html">Explore Products</a>
    </nav>
  </div>
</header>
<main id="main">
${body}
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <p class="footer-brand">Jateng Product Hub</p>
      <p class="footer-tag">Discover the Heritage, Explore the Products of Central Java.</p>
      <p class="footer-small">Platform katalog produk unggulan dan UMKM dari 35 kabupaten/kota di Jawa Tengah.</p>
    </div>
    <div>
      <p class="footer-h">Jelajah</p>
      <a href="catalog.html">Katalog Produk</a>
      <a href="regions.html">Produk per Daerah</a>
      <a href="about.html">Tentang Kami</a>
    </div>
    <div>
      <p class="footer-h">Kontak</p>
      <p>Jl. Pemuda No. 1, Semarang, Jawa Tengah</p>
      <p>halo@jatengproducthub.test</p>
      <p>+62 24 0000 0000</p>
    </div>
  </div>
  <div class="container footer-bottom">&copy; ${new Date().getFullYear()} Jateng Product Hub. Dibuat untuk mendukung UMKM lokal.</div>
</footer>
<div id="toast-root" aria-live="polite"></div>
<script src="assets/js/static-app.js"></script>
${pageScript ? `<script>${pageScript}</script>` : ''}
</body>
</html>
`;
}

function main() {
  const sqlPath = path.join(SRC_DIR, 'database.sql');
  const sql = fs.readFileSync(sqlPath, 'utf8');

  const rawCategories = extractInsert(sql, 'categories');
  const rawRegions = extractInsert(sql, 'regions');
  const rawProducts = extractInsert(sql, 'products');

  const catMap = new Map(rawCategories.map((c) => [Number(c.id), c]));
  const regMap = new Map(rawRegions.map((r) => [Number(r.id), r]));

  const productFiles = listImageFiles(path.join(SRC_DIR, 'uploads', 'products'));
  const regionFiles = listImageFiles(path.join(SRC_DIR, 'uploads', 'regions'));

  const products = rawProducts.map((p, idx) => {
    const id = idx + 1;
    const cid = Number(p.category_id);
    const rid = Number(p.region_id);
    const gallery = productGallery(p, productFiles);
    return {
      id,
      product_name: p.product_name,
      slug: p.slug,
      category_id: cid,
      category_name: catMap.get(cid)?.category_name || '',
      region_id: rid,
      region_name: regMap.get(rid)?.region_name || '',
      description: p.description,
      price: Number(p.price),
      image: p.image || null,
      image_url: gallery[0],
      gallery,
      umkm_name: p.umkm_name,
      contact: p.contact || '',
      stock: Number(p.stock || 0),
    };
  });

  const categories = rawCategories.map((c) => {
    const id = Number(c.id);
    return {
      id,
      category_name: c.category_name,
      description: c.description || '',
      total: products.filter((p) => p.category_id === id).length,
    };
  });

  const regions = rawRegions.map((r) => {
    const id = Number(r.id);
    return {
      id,
      region_name: r.region_name,
      description: r.description || '',
      image: r.image || null,
      image_url: regionImageUrl(r, regionFiles),
      total: products.filter((p) => p.region_id === id).length,
    };
  });

  // Clean & rebuild dist/
  fs.rmSync(DIST_DIR, { recursive: true, force: true });
  fs.mkdirSync(path.join(DIST_DIR, 'data'), { recursive: true });
  fs.mkdirSync(path.join(DIST_DIR, 'assets', 'js'), { recursive: true });

  copyDir(path.join(SRC_DIR, 'assets', 'css'), path.join(DIST_DIR, 'assets', 'css'));
  copyDir(path.join(SRC_DIR, 'assets', 'images'), path.join(DIST_DIR, 'assets', 'images'));
  copyDir(path.join(SRC_DIR, 'uploads'), path.join(DIST_DIR, 'uploads'), { ignore: ['.gitkeep', '.htaccess'] });

  fs.writeFileSync(
    path.join(DIST_DIR, 'data', 'catalog.json'),
    JSON.stringify({ categories, regions, products }, null, 2),
    'utf8'
  );

  // Build index.html
  const featured = [...products].sort((a, b) => b.id - a.id).slice(0, 6);
  const topRegions = [...regions]
    .sort((a, b) => b.total - a.total || a.region_name.localeCompare(b.region_name))
    .slice(0, 8);

  const indexBody = `
<section class="hero">
  <div class="container hero-inner">
    <span class="hero-kicker">Discover the Heritage, Explore the Products of Central Java.</span>
    <h1>Explore the Finest Products of Central Java</h1>
    <p class="lead">Dari batik Lasem dan ukiran Jepara sampai jenang Kudus dan carica Dieng. Temukan produk pilihan para pelaku UMKM di seluruh Jawa Tengah.</p>
    <form class="search-bar" action="catalog.html" method="get" role="search">
      <label class="sr-only" for="hero-q">Cari produk</label>
      <input id="hero-q" type="search" name="q" placeholder="Cari batik, lumpia, ukiran…">
      <button class="btn btn-gold" type="submit">Cari</button>
    </form>
    <div class="hero-actions">
      <a class="btn btn-gold" href="catalog.html">Explore Products</a>
      <a class="btn btn-ghost" href="regions.html">Jelajah per Daerah</a>
    </div>
    <div class="hero-stats">
      <div><strong>${products.length}</strong><span>Produk</span></div>
      <div><strong>${regions.length}</strong><span>Daerah</span></div>
      <div><strong>${categories.length}</strong><span>Kategori</span></div>
    </div>
  </div>
</section>
<div class="batik-band"></div>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Produk Unggulan</h2><p>Produk terbaru yang baru bergabung di Jateng Product Hub.</p></div>
      <a class="link-more" href="catalog.html">Lihat semua produk</a>
    </div>
    <div class="grid grid-3">${featured.map(renderProductCard).join('')}</div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head"><div><h2>Kategori Produk</h2><p>Pilih kategori untuk langsung melihat produknya.</p></div></div>
    <div class="cat-grid">
      ${categories
        .map(
          (c) => `
      <a class="cat-tile" href="catalog.html?category=${c.id}">
        <img src="assets/images/cat-${c.id}.svg" alt="" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
        <div><strong>${escapeHtml(c.category_name)}</strong><span>${c.total} produk</span></div>
      </a>`
        )
        .join('')}
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Dari Kabupaten dan Kota</h2><p>Setiap daerah punya cerita dan produk andalannya sendiri.</p></div>
      <a class="link-more" href="regions.html">Semua daerah</a>
    </div>
    <div class="region-grid">
      ${topRegions
        .map(
          (r) => `
      <a class="region-card" href="regions.html?id=${r.id}">
        <img src="${escapeHtml(r.image_url)}" alt="" loading="lazy" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
        <div><h3>${escapeHtml(r.region_name)}</h3><span>${r.total} produk</span></div>
      </a>`
        )
        .join('')}
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container split">
    <div>
      <h2>Kekayaan Budaya dan UMKM Jawa Tengah</h2>
      <p>Jawa Tengah menyimpan tradisi yang hidup di tangan pengrajin, petani, dan pelaku usaha kecil. Setiap batik, ukiran, dan jajanan membawa cerita dari tempat asalnya.</p>
      <ul class="checklist">
        <li>Produk dikurasi per kabupaten dan kota</li>
        <li>Informasi UMKM dan kontak pemesanan tersedia di tiap produk</li>
        <li>Mendukung perajin lokal agar lebih mudah ditemukan</li>
      </ul>
      <p style="margin-top:1.4rem"><a class="btn btn-dark" href="about.html">Tentang Jateng Product Hub</a></p>
    </div>
    <img src="assets/images/hero-joglo.svg" alt="Ilustrasi rumah Joglo" style="background:var(--teak);padding:1rem">
  </div>
</section>`;

  fs.writeFileSync(
    path.join(DIST_DIR, 'index.html'),
    layout({ title: 'Explore the Finest Products of Central Java', activeNav: 'home', body: indexBody }),
    'utf8'
  );

  // Build catalog.html
  const catOptions = [...categories]
    .sort((a, b) => a.category_name.localeCompare(b.category_name))
    .map((c) => `<option value="${c.id}">${escapeHtml(c.category_name)}</option>`)
    .join('');
  const regOptions = [...regions]
    .sort((a, b) => a.region_name.localeCompare(b.region_name))
    .map((r) => `<option value="${r.id}">${escapeHtml(r.region_name)}</option>`)
    .join('');

  const catalogBody = `
<section class="page-head"><div class="container">
  <div class="crumbs"><a href="index.html">Home</a> / Catalog</div>
  <h1>Katalog Produk</h1><p>Cari berdasarkan nama, kategori, atau daerah asal.</p>
</div></section>
<section class="section"><div class="container">
  <form id="catalog-filter" class="filters" method="get" action="catalog.html">
    <div><label for="f-q">Cari produk</label><input id="f-q" type="search" name="q" placeholder="Contoh: batik"></div>
    <div><label for="f-c">Kategori</label><select id="f-c" name="category"><option value="">Semua kategori</option>${catOptions}</select></div>
    <div><label for="f-r">Kabupaten/Kota</label><select id="f-r" name="region"><option value="">Semua daerah</option>${regOptions}</select></div>
    <div><label for="f-s">Urutkan</label><select id="f-s" name="sort">
      <option value="newest">Terbaru</option>
      <option value="cheapest">Harga termurah</option>
      <option value="expensive">Harga termahal</option>
      <option value="name">Nama A-Z</option>
    </select></div>
    <button class="btn btn-dark" type="submit">Terapkan</button>
  </form>
  <div id="catalog-results"><p class="result-meta">Memuat produk…</p></div>
</div></section>`;

  fs.writeFileSync(
    path.join(DIST_DIR, 'catalog.html'),
    layout({ title: 'Katalog Produk', activeNav: 'catalog', body: catalogBody, pageScript: 'window.initCatalogPage();' }),
    'utf8'
  );

  // Build regions.html
  const regionsBody = `
<section class="page-head"><div class="container">
  <div class="crumbs" id="regions-crumbs"><a href="index.html">Home</a> / Regions</div>
  <h1 id="regions-title">Produk per Daerah</h1>
  <p id="regions-subtitle">Pilih kabupaten atau kota untuk melihat produk unggulannya.</p>
</div></section>
<section class="section"><div class="container" id="regions-content">
  <p class="result-meta">Memuat daftar daerah…</p>
</div></section>`;

  fs.writeFileSync(
    path.join(DIST_DIR, 'regions.html'),
    layout({ title: 'Produk per Daerah', activeNav: 'regions', body: regionsBody, pageScript: 'window.initRegionsPage();' }),
    'utf8'
  );

  // Build product-detail.html
  const detailBody = `<div id="detail-root"><section class="section"><div class="container"><p class="result-meta">Memuat detail produk…</p></div></section></div>`;
  fs.writeFileSync(
    path.join(DIST_DIR, 'product-detail.html'),
    layout({ title: 'Detail Produk', activeNav: 'catalog', body: detailBody, pageScript: 'window.initProductDetailPage();' }),
    'utf8'
  );

  // Build about.html
  const aboutBody = `
<section class="page-head"><div class="container">
  <div class="crumbs"><a href="index.html">Home</a> / About Us</div>
  <h1>Tentang Jateng Product Hub</h1><p>Etalase digital untuk produk unggulan dan UMKM dari seluruh Jawa Tengah.</p>
</div></section>
<section class="section"><div class="container split">
  <div class="prose">
    <h2>Sekilas Jawa Tengah</h2>
    <p>Jawa Tengah berada di jantung Pulau Jawa dan menjadi rumah bagi kerajaan Mataram, Keraton Surakarta, serta candi-candi besar seperti Borobudur dan Prambanan di perbatasannya. Pesisir utara menjadi jalur dagang yang mempertemukan budaya Jawa, Tionghoa, Arab, dan Eropa.</p>
    <p>Dari pertemuan itu lahir kekayaan produk lokal: batik dengan karakter berbeda di tiap kota, ukiran jati Jepara, gerabah Bayat, hingga ratusan jajanan khas yang diwariskan antar generasi.</p>
    <h2>Mengapa platform ini dibuat</h2>
    <p>Banyak produk berkualitas dari desa dan kota kecil sulit ditemukan di luar daerahnya. Jateng Product Hub mengumpulkannya dalam satu katalog yang mudah dijelajah berdasarkan kategori dan asal daerah, lengkap dengan kontak produsen.</p>
  </div>
  <img src="assets/images/hero-joglo.svg" alt="Ilustrasi rumah Joglo" style="background:var(--teak);padding:1rem">
</div></section>
<section class="section section-alt"><div class="container cards-2">
  <div class="panel"><h3>Visi</h3><p>Menjadi pintu masuk utama untuk mengenal dan membeli produk unggulan Jawa Tengah, sehingga warisan budaya dan ekonomi lokal tumbuh bersama.</p></div>
  <div class="panel"><h3>Misi</h3><ul>
    <li>Mendokumentasikan produk khas dari kabupaten dan kota di Jawa Tengah.</li>
    <li>Memberi UMKM ruang promosi yang mudah dan gratis.</li>
    <li>Memberi pembeli informasi yang jelas tentang asal dan pembuat produk.</li>
    <li>Mengenalkan budaya Jawa Tengah kepada generasi muda.</li></ul></div>
</div></section>
<section class="section"><div class="container">
  <div class="section-head"><div><h2>Dukungan untuk UMKM lokal</h2><p>Setiap produk menampilkan nama usaha, daerah asal, dan kontak pemesanan langsung ke produsen.</p></div>
  <a class="btn btn-dark" href="catalog.html">Lihat katalog</a></div>
</div></section>`;

  fs.writeFileSync(
    path.join(DIST_DIR, 'about.html'),
    layout({ title: 'About Us', activeNav: 'about', body: aboutBody }),
    'utf8'
  );

  // Build 404.html
  const notFoundBody = `
<section class="section"><div class="container">
  <div class="empty">
    <h3>Halaman tidak ditemukan (404)</h3>
    <p>Tautan yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
    <a class="btn btn-dark btn-sm" href="index.html">Kembali ke Beranda</a>
    <a class="btn btn-outline btn-sm" href="catalog.html">Lihat Katalog</a>
  </div>
</div></section>`;
  fs.writeFileSync(
    path.join(DIST_DIR, '404.html'),
    layout({ title: 'Halaman Tidak Ditemukan', body: notFoundBody }),
    'utf8'
  );

  // Build _redirects for Netlify Drop compatibility
  fs.writeFileSync(
    path.join(DIST_DIR, '_redirects'),
    `/index.php /index.html 301
/pages/catalog.php /catalog.html 301
/pages/regions.php /regions.html 301
/pages/product-detail.php /product-detail.html 301
/pages/about.php /about.html 301
`,
    'utf8'
  );

  // Build static-app.js
  const clientJs = `(function () {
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
    if (/^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$/.test(c)) return 'mailto:' + c;
    let d = c.replace(/\\D+/g, '');
    if (!d) return null;
    if (d.startsWith('0')) d = '62' + d.slice(1);
    return 'https://wa.me/' + d;
  }

  function renderCard(p) {
    const detail = 'product-detail.html?slug=' + encodeURIComponent(p.slug);
    return \`
      <article class="product-card">
        <a class="pc-media" href="\${esc(detail)}">
          <img src="\${esc(p.image_url)}" alt="\${esc(p.product_name)}" loading="lazy" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
          <span class="pc-cat">\${esc(p.category_name)}</span>
        </a>
        <div class="pc-body">
          <p class="pc-region">\${esc(p.region_name)}</p>
          <h3 class="pc-title"><a href="\${esc(detail)}">\${esc(p.product_name)}</a></h3>
          <p class="pc-umkm">\${esc(p.umkm_name)}</p>
          <p class="pc-desc">\${esc(truncate(p.description, 90))}</p>
          <div class="pc-foot">
            <strong class="pc-price">\${esc(rupiah(p.price))}</strong>
            <a class="btn btn-sm btn-outline" href="\${esc(detail)}">View Details</a>
          </div>
        </div>
      </article>\`;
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
      return \`<a class="page-link \${cls}" href="?\${esc(sp.toString())}" data-page="\${p}">\${label}</a>\`;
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
        res.innerHTML = \`<p class="result-meta">0 produk ditemukan</p>
          <div class="empty"><h3>Produk tidak ditemukan</h3><p>Coba kata kunci lain atau hapus beberapa filter.</p>
          <a class="btn btn-outline btn-sm" href="catalog.html">Reset filter</a></div>\`;
      } else {
        res.innerHTML = \`<p class="result-meta">\${total} produk ditemukan</p>
          <div class="grid grid-3">\${slice.map(renderCard).join('')}</div>
          \${renderPagination(total, page, cleanParams)}\`;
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
      crumbs.innerHTML = \`<a href="index.html">Home</a> / <a href="regions.html">Regions</a> / \${esc(reg.region_name)}\`;
      title.textContent = reg.region_name;
      sub.textContent = reg.description;
      const items = data.products.filter((p) => p.region_id === id).sort((a, b) => a.product_name.localeCompare(b.product_name));
      box.innerHTML = (items.length
        ? \`<p class="result-meta">\${items.length} produk dari \${esc(reg.region_name)}</p><div class="grid grid-3">\${items.map(renderCard).join('')}</div>\`
        : '<div class="empty"><h3>Belum ada produk dari daerah ini</h3></div>')
        + '<p style="margin-top:2rem"><a class="link-more" href="regions.html">&larr; Semua daerah</a></p>';
    } else {
      const regs = [...data.regions].sort((a, b) => a.region_name.localeCompare(b.region_name));
      box.innerHTML = \`<div class="region-grid">\${regs.map((r) => \`
        <a class="region-card" href="regions.html?id=\${r.id}">
          <img src="\${esc(r.image_url)}" alt="" loading="lazy" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'">
          <div><h3>\${esc(r.region_name)}</h3><span>\${r.total} produk</span></div>
        </a>\`).join('')}</div>\`;
    }
  };

  window.initProductDetailPage = async function () {
    const slug = (new URLSearchParams(location.search).get('slug') || '').trim();
    const root = $('#detail-root');
    const data = await loadCatalogData();
    const p = data.products.find((item) => item.slug === slug);
    if (!p) {
      document.title = 'Produk tidak ditemukan | Jateng Product Hub';
      root.innerHTML = \`<section class="section"><div class="container"><div class="empty">
        <h3>Produk tidak ditemukan</h3><p>Produk mungkin sudah dihapus atau tautannya salah.</p>
        <a class="btn btn-dark btn-sm" href="catalog.html">Kembali ke katalog</a>
      </div></div></section>\`;
      return;
    }
    document.title = p.product_name + ' | Jateng Product Hub';
    const order = contactLink(p.contact);
    const gallery = Array.isArray(p.gallery) && p.gallery.length ? p.gallery : [p.image_url];
    const related = data.products.filter((x) => x.region_id === p.region_id && x.id !== p.id).slice(0, 3);
    root.innerHTML = \`
      <section class="page-head"><div class="container">
        <div class="crumbs"><a href="index.html">Home</a> / <a href="catalog.html">Catalog</a> / \${esc(p.product_name)}</div>
        <h1>\${esc(p.product_name)}</h1>
      </div></section>
      <section class="section"><div class="container detail">
        <div>
          <div class="gallery-main"><img id="gallery-main" src="\${esc(gallery[0])}" alt="\${esc(p.product_name)}" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'"></div>
          \${gallery.length > 1 ? \`<div class="thumbs">\${gallery.map((g, i) => \`<button type="button" class="\${i === 0 ? 'active' : ''}" data-src="\${esc(g)}" aria-label="Foto \${i + 1}"><img src="\${esc(g)}" alt="" onerror="this.onerror=null;this.src='assets/images/placeholder.svg'"></button>\`).join('')}</div>\` : ''}
        </div>
        <div>
          <div class="tags">
            <a class="tag" href="catalog.html?category=\${p.category_id}">\${esc(p.category_name)}</a>
            <a class="tag" href="regions.html?id=\${p.region_id}">\${esc(p.region_name)}</a>
          </div>
          <div class="detail-price">\${esc(rupiah(p.price))}</div>
          <p>\${esc(p.description).replace(/\\n/g, '<br>')}</p>
          <p>\${p.stock > 0 ? \`<span class="badge">Stok tersedia: \${p.stock}</span>\` : '<span class="badge low">Stok habis</span>'}</p>
          <div class="info-card">
            <h4>Informasi Produsen</h4>
            <p><strong>\${esc(p.umkm_name)}</strong></p>
            <p>Asal: \${esc(p.region_name)}, Jawa Tengah</p>
            \${p.contact ? \`<p>Kontak: \${esc(p.contact)}</p>\` : ''}
          </div>
          \${order ? \`<a class="btn btn-gold" href="\${esc(order)}" target="_blank" rel="noopener noreferrer">Hubungi Produsen</a> \` : ''}
          <a class="btn btn-outline" href="catalog.html">Kembali ke katalog</a>
        </div>
      </div></section>
      \${related.length ? \`<section class="section section-alt"><div class="container">
        <div class="section-head"><h2>Produk lain dari \${esc(p.region_name)}</h2></div>
        <div class="grid grid-3">\${related.map(renderCard).join('')}</div>
      </div></section>\` : ''}\`;
    const mainImg = $('#gallery-main');
    const thumbBtns = root.querySelectorAll('.thumbs button');
    thumbBtns.forEach((btn) => btn.addEventListener('click', () => {
      if (mainImg) mainImg.src = btn.dataset.src;
      thumbBtns.forEach((x) => x.classList.remove('active'));
      btn.classList.add('active');
    }));
  };
})();
`;

  fs.writeFileSync(path.join(DIST_DIR, 'assets', 'js', 'static-app.js'), clientJs, 'utf8');
  console.log(`Built dist/ successfully: ${products.length} products, ${categories.length} categories, ${regions.length} regions.`);
}

main();
