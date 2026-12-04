<?php
require_once __DIR__ . '/../includes/functions.php';
$pdo = db();
$slug = get('slug');
$st = $pdo->prepare(PRODUCT_SELECT . ' WHERE p.slug = ?');
$st->execute([$slug]);
$p = $st->fetch();
if (!$p) { http_response_code(404); }
else {
    $st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY id');
    $st->execute([$p['id']]);
    $gallery = [product_image_url($p)];
    foreach ($st->fetchAll() as $g) {
        if (is_file(UPLOAD_DIR_PRODUCTS . $g['image_path'])) $gallery[] = url('uploads/products/' . rawurlencode($g['image_path']));
    }
    $st = $pdo->prepare(PRODUCT_SELECT . ' WHERE p.region_id = ? AND p.id <> ? ORDER BY RAND() LIMIT 3');
    $st->execute([$p['region_id'], $p['id']]);
    $related = $st->fetchAll();
    $order = contact_link($p['contact']);
}
$pageTitle = $p ? $p['product_name'] : 'Produk tidak ditemukan';
include __DIR__ . '/../includes/header.php';
?>
<?php if (!$p): ?>
<section class="section"><div class="container"><div class="empty"><h3>Produk tidak ditemukan</h3><p>Produk mungkin sudah dihapus atau tautannya salah.</p>
    <a class="btn btn-dark btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Kembali ke katalog</a></div></div></section>
<?php else: ?>
<section class="page-head"><div class="container">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / <a href="<?= e(url('pages/catalog.php')) ?>">Catalog</a> / <?= e($p['product_name']) ?></div>
    <h1><?= e($p['product_name']) ?></h1>
</div></section>
<section class="section"><div class="container detail">
    <div>
        <div class="gallery-main"><img id="gallery-main" src="<?= e($gallery[0]) ?>" alt="<?= e($p['product_name']) ?>" <?= img_fallback_attr() ?>></div>
        <?php if (count($gallery) > 1): ?>
        <div class="thumbs"><?php foreach ($gallery as $i => $g): ?>
            <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-src="<?= e($g) ?>" aria-label="Foto <?= $i + 1 ?>"><img src="<?= e($g) ?>" alt="" <?= img_fallback_attr() ?>></button>
        <?php endforeach; ?></div>
        <?php endif; ?>
    </div>
    <div>
        <div class="tags">
            <a class="tag" href="<?= e(url('pages/catalog.php?category=' . (int)$p['category_id'])) ?>"><?= e($p['category_name']) ?></a>
            <a class="tag" href="<?= e(url('pages/regions.php?id=' . (int)$p['region_id'])) ?>"><?= e($p['region_name']) ?></a>
        </div>
        <div class="detail-price"><?= e(rupiah($p['price'])) ?></div>
        <p><?= nl2br(e($p['description'])) ?></p>
        <p><?php if ((int)$p['stock'] > 0): ?><span class="badge">Stok tersedia: <?= (int)$p['stock'] ?></span><?php else: ?><span class="badge low">Stok habis</span><?php endif; ?></p>
        <div class="info-card">
            <h4>Informasi Produsen</h4>
            <p><strong><?= e($p['umkm_name']) ?></strong></p>
            <p>Asal: <?= e($p['region_name']) ?>, Jawa Tengah</p>
            <?php if ($p['contact']): ?><p>Kontak: <?= e($p['contact']) ?></p><?php endif; ?>
        </div>
        <?php if ($order): ?>
            <a class="btn btn-gold" href="<?= e($order) ?>" target="_blank" rel="noopener noreferrer">Hubungi Produsen</a>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?= e(url('pages/catalog.php')) ?>">Kembali ke katalog</a>
    </div>
</div></section>
<?php if ($related): ?>
<section class="section section-alt"><div class="container">
    <div class="section-head"><h2>Produk lain dari <?= e($p['region_name']) ?></h2></div>
    <div class="grid grid-3"><?php foreach ($related as $r) echo render_product_card($r); ?></div>
</div></section>
<?php endif; endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
