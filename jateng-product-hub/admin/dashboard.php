<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();
$stats = [
    'Total produk'   => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'Total kategori' => (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'Total daerah'   => (int)$pdo->query('SELECT COUNT(*) FROM regions')->fetchColumn(),
    'Total pengguna' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
];
$latest = $pdo->query(PRODUCT_SELECT . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 6')->fetchAll();
$byCat = $pdo->query('SELECT c.category_name, COUNT(p.id) total FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY total DESC')->fetchAll();
$max = max(1, ...array_map(fn($r) => (int)$r['total'], $byCat ?: [['total' => 1]]));
$lowStock = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 5')->fetchColumn();
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/admin_header.php';
?>
<div class="stat-grid">
    <?php foreach ($stats as $label => $n): ?><div class="stat"><strong><?= $n ?></strong><span><?= e($label) ?></span></div><?php endforeach; ?>
</div>
<div class="admin-cols">
    <div class="card">
        <h2>Produk terbaru</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Produk</th><th>Daerah</th><th>Harga</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($latest as $r): ?>
                <tr><td><strong><?= e($r['product_name']) ?></strong><br><small><?= e($r['category_name']) ?></small></td>
                    <td><?= e($r['region_name']) ?></td><td><?= e(rupiah($r['price'])) ?></td>
                    <td><a class="btn btn-sm btn-outline" href="<?= e(url('admin/edit-product.php?id=' . (int)$r['id'])) ?>">Ubah</a></td></tr>
            <?php endforeach; ?>
            <?php if (!$latest): ?><tr><td colspan="4">Belum ada produk.</td></tr><?php endif; ?>
            </tbody></table></div>
    </div>
    <div class="card">
        <h2>Produk per kategori</h2>
        <?php foreach ($byCat as $r): ?>
            <div class="bar-row"><div class="lbl"><span><?= e($r['category_name']) ?></span><strong><?= (int)$r['total'] ?></strong></div>
            <div class="bar"><i style="width:<?= round(((int)$r['total'] / $max) * 100) ?>%"></i></div></div>
        <?php endforeach; ?>
        <?php if ($lowStock): ?><p style="margin-top:1.2rem"><span class="badge low"><?= $lowStock ?> produk</span> memiliki stok 5 atau kurang.</p><?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
