<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action'); $id = (int)post('id');
    $name = post('region_name'); $desc = post('description');
    try {
        if ($action === 'delete') {
            $st = $pdo->prepare('SELECT image FROM regions WHERE id = ?'); $st->execute([$id]); $old = $st->fetchColumn();
            $pdo->prepare('DELETE FROM regions WHERE id = ?')->execute([$id]);
            delete_image($old ?: null, UPLOAD_DIR_REGIONS);
            flash('success', 'Daerah berhasil dihapus.');
        } elseif ($action === 'save') {
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) throw new InvalidArgumentException('Nama daerah harus 2-100 karakter.');
            $new = save_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], UPLOAD_DIR_REGIONS);
            if (str_starts_with($new, 'ERR:')) throw new InvalidArgumentException(substr($new, 4));
            if ($id > 0) {
                $st = $pdo->prepare('SELECT image FROM regions WHERE id = ?'); $st->execute([$id]); $old = $st->fetchColumn() ?: null;
                $img = $new !== '' ? $new : $old;
                if (isset($_POST['remove_image']) && $new === '') $img = null;
                $pdo->prepare('UPDATE regions SET region_name = ?, description = ?, image = ? WHERE id = ?')->execute([$name, $desc ?: null, $img, $id]);
                if ($old && $old !== $img) delete_image($old, UPLOAD_DIR_REGIONS);
                flash('success', 'Daerah berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO regions (region_name, description, image) VALUES (?, ?, ?)')->execute([$name, $desc ?: null, $new ?: null]);
                flash('success', 'Daerah berhasil ditambahkan.');
            }
        }
    } catch (InvalidArgumentException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        $code = $ex->errorInfo[1] ?? 0;
        flash('error', $code === 1451 ? 'Daerah tidak bisa dihapus karena masih memiliki produk.' : ($code === 1062 ? 'Nama daerah sudah ada.' : 'Operasi database gagal.'));
    }
    redirect('admin/regions.php');
}

$edit = null;
if (get('edit') !== '') { $st = $pdo->prepare('SELECT * FROM regions WHERE id = ?'); $st->execute([(int)get('edit')]); $edit = $st->fetch() ?: null; }
$rows = $pdo->query('SELECT r.*, COUNT(p.id) total FROM regions r LEFT JOIN products p ON p.region_id = r.id GROUP BY r.id ORDER BY r.region_name')->fetchAll();
$pageTitle = 'Kelola Daerah';
include __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-cols">
    <div class="card table-wrap">
        <table class="table"><thead><tr><th>Foto</th><th>Daerah</th><th>Produk</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><img class="thumb" src="<?= e(region_image_url($r)) ?>" alt="" <?= img_fallback_attr() ?>></td>
            <td><strong><?= e($r['region_name']) ?></strong></td><td><?= (int)$r['total'] ?></td>
            <td><div class="actions"><a class="btn btn-sm btn-outline" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
                <form method="post" class="inline-form" data-confirm="Hapus daerah &quot;<?= e($r['region_name']) ?>&quot;?"><?= csrf_field() ?>
                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger">Hapus</button></form></div></td></tr>
        <?php endforeach; ?></tbody></table>
    </div>
    <form method="post" enctype="multipart/form-data" class="card" data-validate novalidate>
        <h2><?= $edit ? 'Ubah daerah' : 'Tambah daerah' ?></h2>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field"><label for="rn">Nama daerah</label><input id="rn" type="text" name="region_name" value="<?= e($edit['region_name'] ?? '') ?>" required maxlength="100"></div>
        <div class="field"><label for="rd">Deskripsi</label><textarea id="rd" name="description"><?= e($edit['description'] ?? '') ?></textarea></div>
        <div class="field"><label for="ri">Foto daerah (opsional)</label><input id="ri" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview="#prev-r"><div class="hint">JPG/PNG/WEBP, maksimal 5 MB.</div>
            <div class="img-preview" id="prev-r"><?php if (!empty($edit['image'])): ?><figure><img src="<?= e(region_image_url($edit)) ?>" alt="" <?= img_fallback_attr() ?>><label><input type="checkbox" name="remove_image" value="1"> Hapus foto</label></figure><?php endif; ?></div></div>
        <div class="actions"><button class="btn btn-dark" type="submit">Simpan</button><?php if ($edit): ?><a class="btn btn-ghost-dark" href="regions.php">Batal</a><?php endif; ?></div>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
