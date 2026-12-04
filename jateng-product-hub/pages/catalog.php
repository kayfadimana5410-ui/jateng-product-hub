<?php
require_once __DIR__ . '/../includes/functions.php';
$pdo = db();
$q      = get('q');
$catId  = (int)get('category');
$regId  = (int)get('region');
$sort   = get('sort', 'newest');
$page   = max(1, (int)get('page', '1'));
$orders = ['newest' => 'p.created_at DESC, p.id DESC', 'cheapest' => 'p.price ASC', 'expensive' => 'p.price DESC', 'name' => 'p.product_name ASC'];
if (!isset($orders[$sort])) $sort = 'newest';

$where = []; $args = [];
if ($q !== '')   { $where[] = 'p.product_name LIKE ?'; $args[] = '%' . addcslashes($q, '%_\\') . '%'; }
if ($catId > 0)  { $where[] = 'p.category_id = ?'; $args[] = $catId; }
if ($regId > 0)  { $where[] = 'p.region_id = ?'; $args[] = $regId; }
$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM products p' . $w);
$st->execute($args);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / PER_PAGE));
$page  = min($page, $pages);
$offset = ($page - 1) * PER_PAGE;

$st = $pdo->prepare(PRODUCT_SELECT . $w . ' ORDER BY ' . $orders[$sort] . ' LIMIT ' . PER_PAGE . ' OFFSET ' . $offset);
$st->execute($args);
$products = $st->fetchAll();
$params = array_filter(['q' => $q, 'category' => $catId ?: '', 'region' => $regId ?: '', 'sort' => $sort !== 'newest' ? $sort : ''], fn($v) => $v !== '');

function render_results(array $products, int $total, int $page, array $params): void { ?>
    <p class="result-meta"><?= $total ?> produk ditemukan</p>
    <?php if (!$products): ?>
        <div class="empty"><h3>Produk tidak ditemukan</h3><p>Coba kata kunci lain atau hapus beberapa filter.</p>
            <a class="btn btn-outline btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Reset filter</a></div>
    <?php else: ?>
        <div class="grid grid-3"><?php foreach ($products as $p) echo render_product_card($p); ?></div>
        <?= render_pagination($total, $page, PER_PAGE, $params) ?>
    <?php endif;
}

if (get('ajax') === '1') { render_results($products, $total, $page, $params); exit; }

$cats = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();
$regs = $pdo->query('SELECT id, region_name FROM regions ORDER BY region_name')->fetchAll();
$pageTitle = 'Katalog Produk';
include __DIR__ . '/../includes/header.php';
?>
<section class="page-head"><div class="container">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / Catalog</div>
    <h1>Katalog Produk</h1><p>Cari berdasarkan nama, kategori, atau daerah asal. Hasil diambil langsung dari database.</p>
</div></section>
<section class="section"><div class="container">
    <form id="catalog-filter" class="filters" method="get" action="">
        <div><label for="f-q">Cari produk</label><input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Contoh: batik"></div>
        <div><label for="f-c">Kategori</label><select id="f-c" name="category"><option value="">Semua kategori</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></div>
        <div><label for="f-r">Kabupaten/Kota</label><select id="f-r" name="region"><option value="">Semua daerah</option>
            <?php foreach ($regs as $r): ?><option value="<?= (int)$r['id'] ?>" <?= $regId === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['region_name']) ?></option><?php endforeach; ?></select></div>
        <div><label for="f-s">Urutkan</label><select id="f-s" name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
            <option value="cheapest" <?= $sort === 'cheapest' ? 'selected' : '' ?>>Harga termurah</option>
            <option value="expensive" <?= $sort === 'expensive' ? 'selected' : '' ?>>Harga termahal</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nama A-Z</option></select></div>
        <button class="btn btn-dark" type="submit">Terapkan</button>
    </form>
    <div id="catalog-results"><?php render_results($products, $total, $page, $params); ?></div>
</div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
