<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    verify_csrf();
    $id = (int)post('id');
    $st = $pdo->prepare('SELECT image FROM products WHERE id = ?'); $st->execute([$id]);
    $p = $st->fetch();
    if ($p) {
        $st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ?'); $st->execute([$id]);
        $imgs = array_column($st->fetchAll(), 'image_path');
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]); // product_images ikut terhapus (CASCADE)
        delete_image($p['image'], UPLOAD_DIR_PRODUCTS);
        foreach ($imgs as $f) delete_image($f, UPLOAD_DIR_PRODUCTS);
        flash('success', 'Produk berhasil dihapus.');
    } else flash('error', 'Produk tidak ditemukan.');
    redirect('admin/products.php');
}

$q = get('q'); $page = max(1, (int)get('page', '1'));
$where = ''; $args = [];
if ($q !== '') { $where = ' WHERE p.product_name LIKE ? OR p.umkm_name LIKE ?'; $like = '%' . addcslashes($q, '%_\\') . '%'; $args = [$like, $like]; }
$st = $pdo->prepare('SELECT COUNT(*) FROM products p' . $where); $st->execute($args);
$total = (int)$st->fetchColumn();
$per = 10; $page = min($page, max(1, (int)ceil($total / $per)));
$st = $pdo->prepare(PRODUCT_SELECT . $where . ' ORDER BY p.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'Kelola Produk';
include __DIR__ . '/../includes/admin_header.php';
?>
<div class="toolbar">
    <form method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk atau UMKM"><button class="btn btn-dark btn-sm">Cari</button></form>
    <a class="btn btn-gold" href="<?= e(url('admin/add-product.php')) ?>">Tambah produk</a>
</div>
<div class="card table-wrap">
<table class="table">
    <thead><tr><th>Foto</th><th>Produk</th><th>Kategori</th><th>Daerah</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><img class="thumb" src="<?= e(product_image_url($r)) ?>" alt="" <?= img_fallback_attr() ?>></td>
            <td><strong><?= e($r['product_name']) ?></strong><br><small><?= e($r['umkm_name']) ?></small></td>
            <td><?= e($r['category_name']) ?></td>
            <td><?= e($r['region_name']) ?></td>
            <td><?= e(rupiah($r['price'])) ?></td>
            <td><span class="badge <?= (int)$r['stock'] <= 5 ? 'low' : '' ?>"><?= (int)$r['stock'] ?></span></td>
            <td><div class="actions">
                <a class="btn btn-sm btn-ghost-dark" href="<?= e(url('pages/product-detail.php?slug=' . rawurlencode($r['slug']))) ?>" target="_blank" rel="noopener">Lihat</a>
                <a class="btn btn-sm btn-outline" href="<?= e(url('admin/edit-product.php?id=' . (int)$r['id'])) ?>">Ubah</a>
                <form method="post" class="inline-form" data-confirm="Hapus produk &quot;<?= e($r['product_name']) ?>&quot;? Foto produk juga akan dihapus.">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-sm btn-danger">Hapus</button></form>
            </div></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">Belum ada produk<?= $q !== '' ? ' untuk pencarian ini' : '' ?>. <a href="<?= e(url('admin/add-product.php')) ?>">Tambah produk</a></td></tr><?php endif; ?>
    </tbody>
</table>
<?= render_pagination($total, $page, $per, $q !== '' ? ['q' => $q] : []) ?>
</div>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
