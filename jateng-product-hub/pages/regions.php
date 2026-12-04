<?php
require_once __DIR__ . '/../includes/functions.php';
$pdo = db();
$id = (int)get('id');
$region = null;
if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM regions WHERE id = ?');
    $st->execute([$id]);
    $region = $st->fetch() ?: null;
    if (!$region) { http_response_code(404); }
}
if ($region) {
    $st = $pdo->prepare(PRODUCT_SELECT . ' WHERE p.region_id = ? ORDER BY p.product_name');
    $st->execute([$id]);
    $products = $st->fetchAll();
} else {
    $regions = $pdo->query('SELECT r.*, COUNT(p.id) total FROM regions r LEFT JOIN products p ON p.region_id = r.id GROUP BY r.id ORDER BY r.region_name')->fetchAll();
}
$pageTitle = $region ? 'Produk ' . $region['region_name'] : 'Produk per Daerah';
include __DIR__ . '/../includes/header.php';
?>
<section class="page-head"><div class="container">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / <?= $region ? '<a href="' . e(url('pages/regions.php')) . '">Regions</a> / ' . e($region['region_name']) : 'Regions' ?></div>
    <h1><?= $region ? e($region['region_name']) : 'Produk per Daerah' ?></h1>
    <p><?= $region ? e($region['description']) : 'Pilih kabupaten atau kota untuk melihat produk unggulannya.' ?></p>
</div></section>
<section class="section"><div class="container">
<?php if ($id > 0 && !$region): ?>
    <div class="empty"><h3>Daerah tidak ditemukan</h3><a class="btn btn-outline btn-sm" href="<?= e(url('pages/regions.php')) ?>">Lihat semua daerah</a></div>
<?php elseif ($region): ?>
    <?php if ($products): ?>
        <p class="result-meta"><?= count($products) ?> produk dari <?= e($region['region_name']) ?></p>
        <div class="grid grid-3"><?php foreach ($products as $p) echo render_product_card($p); ?></div>
    <?php else: ?>
        <div class="empty"><h3>Belum ada produk dari daerah ini</h3><p>Produk akan tampil di sini setelah ditambahkan oleh admin.</p></div>
    <?php endif; ?>
    <p style="margin-top:2rem"><a class="link-more" href="<?= e(url('pages/regions.php')) ?>">&larr; Semua daerah</a></p>
<?php else: ?>
    <div class="region-grid">
        <?php foreach ($regions as $r): ?>
            <a class="region-card" href="<?= e(url('pages/regions.php?id=' . (int)$r['id'])) ?>">
                <img src="<?= e(region_image_url($r)) ?>" alt="" loading="lazy" <?= img_fallback_attr() ?>>
                <div><h3><?= e($r['region_name']) ?></h3><span><?= (int)$r['total'] ?> produk</span></div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
