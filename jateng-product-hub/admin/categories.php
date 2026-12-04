<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action'); $id = (int)post('id');
    $name = post('category_name'); $desc = post('description');
    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            flash('success', 'Kategori berhasil dihapus.');
        } elseif ($action === 'save') {
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) throw new InvalidArgumentException('Nama kategori harus 2-100 karakter.');
            if ($id > 0) {
                $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE id = ?')->execute([$name, $desc ?: null, $id]);
                flash('success', 'Kategori berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)')->execute([$name, $desc ?: null]);
                flash('success', 'Kategori berhasil ditambahkan.');
            }
        }
    } catch (InvalidArgumentException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        $code = $ex->errorInfo[1] ?? 0;
        flash('error', $code === 1451 ? 'Kategori tidak bisa dihapus karena masih dipakai produk.' : ($code === 1062 ? 'Nama kategori sudah ada.' : 'Operasi database gagal.'));
    }
    redirect('admin/categories.php');
}

$edit = null;
if (get('edit') !== '') { $st = $pdo->prepare('SELECT * FROM categories WHERE id = ?'); $st->execute([(int)get('edit')]); $edit = $st->fetch() ?: null; }
$rows = $pdo->query('SELECT c.*, COUNT(p.id) total FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.id')->fetchAll();
$pageTitle = 'Kelola Kategori';
include __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-cols">
    <div class="card table-wrap">
        <table class="table"><thead><tr><th>Kategori</th><th>Produk</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><strong><?= e($r['category_name']) ?></strong><br><small><?= e($r['description']) ?></small></td><td><?= (int)$r['total'] ?></td>
            <td><div class="actions"><a class="btn btn-sm btn-outline" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
                <form method="post" class="inline-form" data-confirm="Hapus kategori &quot;<?= e($r['category_name']) ?>&quot;?"><?= csrf_field() ?>
                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger">Hapus</button></form></div></td></tr>
        <?php endforeach; ?></tbody></table>
    </div>
    <form method="post" class="card" data-validate novalidate>
        <h2><?= $edit ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field"><label for="cn">Nama kategori</label><input id="cn" type="text" name="category_name" value="<?= e($edit['category_name'] ?? '') ?>" required maxlength="100"></div>
        <div class="field"><label for="cd">Deskripsi</label><textarea id="cd" name="description"><?= e($edit['description'] ?? '') ?></textarea></div>
        <div class="actions"><button class="btn btn-dark" type="submit">Simpan</button><?php if ($edit): ?><a class="btn btn-ghost-dark" href="categories.php">Batal</a><?php endif; ?></div>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
