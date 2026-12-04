<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$featured = $pdo->query(PRODUCT_SELECT . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 6')->fetchAll();
$cats = $pdo->query('SELECT c.*, COUNT(p.id) total FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.id')->fetchAll();
$regions = $pdo->query('SELECT r.*, COUNT(p.id) total FROM regions r LEFT JOIN products p ON p.region_id = r.id GROUP BY r.id ORDER BY total DESC, r.region_name LIMIT 8')->fetchAll();
$stats = [
    'Produk'   => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'Daerah'   => (int)$pdo->query('SELECT COUNT(*) FROM regions')->fetchColumn(),
    'Kategori' => (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
];
$pageTitle = 'Explore the Finest Products of Central Java';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <span class="hero-kicker">Discover the Heritage, Explore the Products of Central Java.</span>
        <h1>Explore the Finest Products of Central Java</h1>
        <p class="lead">Dari batik Lasem dan ukiran Jepara sampai jenang Kudus dan carica Dieng. Temukan produk pilihan para pelaku UMKM di seluruh Jawa Tengah.</p>
        <form class="search-bar" action="<?= e(url('pages/catalog.php')) ?>" method="get" role="search">
            <label class="sr-only" for="hero-q">Cari produk</label>
            <input id="hero-q" type="search" name="q" placeholder="Cari batik, lumpia, ukiran…">
            <button class="btn btn-gold" type="submit">Cari</button>
        </form>
        <div class="hero-actions">
            <a class="btn btn-gold" href="<?= e(url('pages/catalog.php')) ?>">Explore Products</a>
            <a class="btn btn-ghost" href="<?= e(url('pages/regions.php')) ?>">Jelajah per Daerah</a>
        </div>
        <div class="hero-stats">
            <?php foreach ($stats as $label => $n): ?>
                <div><strong><?= $n ?></strong><span><?= e($label) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<div class="batik-band"></div>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2>Produk Unggulan</h2><p>Produk terbaru yang baru bergabung di Jateng Product Hub.</p></div>
            <a class="link-more" href="<?= e(url('pages/catalog.php')) ?>">Lihat semua produk</a>
        </div>
        <?php if ($featured): ?>
            <div class="grid grid-3"><?php foreach ($featured as $p) echo render_product_card($p); ?></div>
        <?php else: ?>
            <div class="empty"><h3>Belum ada produk</h3><p>Tambahkan produk pertama melalui dashboard admin.</p></div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head"><div><h2>Kategori Produk</h2><p>Pilih kategori untuk langsung melihat produknya.</p></div></div>
        <div class="cat-grid">
            <?php foreach ($cats as $c): ?>
                <a class="cat-tile" href="<?= e(url('pages/catalog.php?category=' . (int)$c['id'])) ?>">
                    <img src="<?= e(url('assets/images/cat-' . (int)$c['id'] . '.svg')) ?>" alt="" <?= img_fallback_attr() ?>>
                    <div><strong><?= e($c['category_name']) ?></strong><span><?= (int)$c['total'] ?> produk</span></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2>Dari Kabupaten dan Kota</h2><p>Setiap daerah punya cerita dan produk andalannya sendiri.</p></div>
            <a class="link-more" href="<?= e(url('pages/regions.php')) ?>">Semua daerah</a>
        </div>
        <div class="region-grid">
            <?php foreach ($regions as $r): ?>
                <a class="region-card" href="<?= e(url('pages/regions.php?id=' . (int)$r['id'])) ?>">
                    <img src="<?= e(region_image_url($r)) ?>" alt="" loading="lazy" <?= img_fallback_attr() ?>>
                    <div><h3><?= e($r['region_name']) ?></h3><span><?= (int)$r['total'] ?> produk</span></div>
                </a>
            <?php endforeach; ?>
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
            <p style="margin-top:1.4rem"><a class="btn btn-dark" href="<?= e(url('pages/about.php')) ?>">Tentang Jateng Product Hub</a></p>
        </div>
        <img src="<?= e(url('assets/images/hero-joglo.svg')) ?>" alt="Ilustrasi rumah Joglo" style="background:var(--teak);padding:1rem">
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
