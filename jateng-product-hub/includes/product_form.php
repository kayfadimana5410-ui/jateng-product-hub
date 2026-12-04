<?php
/** Form tambah/ubah produk. Variabel: $product (array|null). Dipanggil dari admin/add-product.php & edit-product.php */
$pdo = db();
$isEdit = $product !== null;
$cats = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();
$regs = $pdo->query('SELECT id, region_name FROM regions ORDER BY region_name')->fetchAll();
$gallery = [];
if ($isEdit) {
    $st = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY id');
    $st->execute([$product['id']]);
    $gallery = $st->fetchAll();
}
$data = $product ?? ['product_name' => '', 'category_id' => '', 'region_id' => '', 'price' => '', 'stock' => 0, 'umkm_name' => '', 'contact' => '', 'description' => '', 'image' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['product_name'] = post('product_name');
    $data['category_id']  = (int)post('category_id');
    $data['region_id']    = (int)post('region_id');
    $data['price']        = post('price');
    $data['stock']        = post('stock', '0');
    $data['umkm_name']    = post('umkm_name');
    $data['contact']      = post('contact');
    $data['description']  = post('description');

    if (mb_strlen($data['product_name']) < 3 || mb_strlen($data['product_name']) > 150) $errors[] = 'Nama produk harus 3-150 karakter.';
    $okCat = $okReg = false;
    foreach ($cats as $c) if ((int)$c['id'] === $data['category_id']) $okCat = true;
    foreach ($regs as $r) if ((int)$r['id'] === $data['region_id']) $okReg = true;
    if (!$okCat) $errors[] = 'Pilih kategori yang valid.';
    if (!$okReg) $errors[] = 'Pilih daerah yang valid.';
    if (!ctype_digit((string)$data['price'])) $errors[] = 'Harga harus berupa angka bulat (Rupiah) tanpa titik.';
    if (!ctype_digit((string)$data['stock'])) $errors[] = 'Stok harus berupa angka bulat 0 atau lebih.';
    if (mb_strlen($data['umkm_name']) < 2 || mb_strlen($data['umkm_name']) > 150) $errors[] = 'Nama UMKM harus 2-150 karakter.';
    if (mb_strlen($data['contact']) > 100) $errors[] = 'Kontak maksimal 100 karakter.';
    if (mb_strlen($data['description']) < 10) $errors[] = 'Deskripsi minimal 10 karakter.';

    // Validasi semua upload dulu sebelum menyimpan apa pun
    $newMain = '';
    $newGallery = [];
    if (!$errors) {
        $main = save_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], UPLOAD_DIR_PRODUCTS);
        if (str_starts_with($main, 'ERR:')) $errors[] = 'Foto utama: ' . substr($main, 4);
        else $newMain = $main;
        foreach (normalize_files('gallery') as $f) {
            $g = save_image($f, UPLOAD_DIR_PRODUCTS);
            if ($g === '') continue;
            if (str_starts_with($g, 'ERR:')) { $errors[] = 'Galeri (' . $f['name'] . '): ' . substr($g, 4); continue; }
            $newGallery[] = $g;
        }
        if ($errors) { // batalkan file yang sudah terlanjur tersimpan
            delete_image($newMain, UPLOAD_DIR_PRODUCTS);
            foreach ($newGallery as $g) delete_image($g, UPLOAD_DIR_PRODUCTS);
            $newMain = ''; $newGallery = [];
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $oldMain = $product['image'] ?? '';
            $image = $oldMain;
            if ($newMain !== '') $image = $newMain;
            elseif ($isEdit && isset($_POST['remove_image'])) $image = '';

            if ($isEdit) {
                $slug = ($data['product_name'] === $product['product_name']) ? $product['slug'] : unique_slug($data['product_name'], (int)$product['id']);
                $pdo->prepare('UPDATE products SET product_name=?, slug=?, category_id=?, region_id=?, description=?, price=?, image=?, umkm_name=?, contact=?, stock=? WHERE id=?')
                    ->execute([$data['product_name'], $slug, $data['category_id'], $data['region_id'], $data['description'], $data['price'], $image ?: null, $data['umkm_name'], $data['contact'] ?: null, $data['stock'], $product['id']]);
                $pid = (int)$product['id'];
                // Hapus foto galeri yang dicentang
                $del = array_map('intval', (array)($_POST['delete_gallery'] ?? []));
                $filesToDelete = [];
                foreach ($gallery as $g) {
                    if (in_array((int)$g['id'], $del, true)) {
                        $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$g['id'], $pid]);
                        $filesToDelete[] = $g['image_path'];
                    }
                }
            } else {
                $slug = unique_slug($data['product_name']);
                $pdo->prepare('INSERT INTO products (product_name, slug, category_id, region_id, description, price, image, umkm_name, contact, stock) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$data['product_name'], $slug, $data['category_id'], $data['region_id'], $data['description'], $data['price'], $image ?: null, $data['umkm_name'], $data['contact'] ?: null, $data['stock']]);
                $pid = (int)$pdo->lastInsertId();
                $filesToDelete = [];
            }
            foreach ($newGallery as $g) $pdo->prepare('INSERT INTO product_images (product_id, image_path) VALUES (?, ?)')->execute([$pid, $g]);
            $pdo->commit();

            // Hapus file lama setelah database berhasil
            if ($oldMain && $oldMain !== $image) delete_image($oldMain, UPLOAD_DIR_PRODUCTS);
            foreach ($filesToDelete as $f) delete_image($f, UPLOAD_DIR_PRODUCTS);
            flash('success', $isEdit ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.');
            redirect('admin/products.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            delete_image($newMain, UPLOAD_DIR_PRODUCTS);
            foreach ($newGallery as $g) delete_image($g, UPLOAD_DIR_PRODUCTS);
            $errors[] = 'Gagal menyimpan produk ke database.';
        }
    }
    foreach ($errors as $m) flash('error', $m);
}
?>
<form method="post" enctype="multipart/form-data" class="card" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="form-row">
        <div class="field"><label for="product_name">Nama produk</label><input id="product_name" type="text" name="product_name" value="<?= e($data['product_name']) ?>" required maxlength="150"></div>
        <div class="field"><label for="umkm_name">Nama UMKM / produsen</label><input id="umkm_name" type="text" name="umkm_name" value="<?= e($data['umkm_name']) ?>" required maxlength="150"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="category_id">Kategori</label><select id="category_id" name="category_id" required><option value="">Pilih kategori</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$data['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="region_id">Asal kabupaten/kota</label><select id="region_id" name="region_id" required><option value="">Pilih daerah</option>
            <?php foreach ($regs as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (int)$data['region_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['region_name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="price">Harga (Rp)</label><input id="price" type="number" name="price" value="<?= e($data['price']) ?>" min="0" step="1" required></div>
        <div class="field"><label for="stock">Stok</label><input id="stock" type="number" name="stock" value="<?= e($data['stock']) ?>" min="0" step="1" required></div>
    </div>
    <div class="field"><label for="contact">Kontak pemesanan</label><input id="contact" type="text" name="contact" value="<?= e($data['contact']) ?>" maxlength="100" placeholder="Nomor WhatsApp (08xx...) atau email"><div class="hint">Nomor WhatsApp akan otomatis menjadi tombol "Hubungi Produsen".</div></div>
    <div class="field"><label for="description">Deskripsi</label><textarea id="description" name="description" required><?= e($data['description']) ?></textarea></div>

    <div class="field"><label for="image">Foto utama</label>
        <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-preview="#prev-main">
        <div class="hint">JPG, JPEG, PNG, atau WEBP. Maksimal 5 MB.</div>
        <div class="img-preview" id="prev-main">
            <?php if ($isEdit && !empty($product['image'])): ?>
                <figure><img src="<?= e(product_image_url($product)) ?>" alt="Foto utama saat ini" <?= img_fallback_attr() ?>>
                <label><input type="checkbox" name="remove_image" value="1"> Hapus foto</label></figure>
            <?php endif; ?>
        </div>
    </div>
    <div class="field"><label for="gallery">Galeri foto tambahan</label>
        <input id="gallery" type="file" name="gallery[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-preview="#prev-gal">
        <div class="img-preview" id="prev-gal"></div>
        <?php if ($gallery): ?><div class="img-preview">
            <?php foreach ($gallery as $g): ?>
                <figure><img src="<?= e(url('uploads/products/' . rawurlencode($g['image_path']))) ?>" alt="" <?= img_fallback_attr() ?>>
                <label><input type="checkbox" name="delete_gallery[]" value="<?= (int)$g['id'] ?>"> Hapus</label></figure>
            <?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="actions">
        <button class="btn btn-dark" type="submit"><?= $isEdit ? 'Simpan perubahan' : 'Tambah produk' ?></button>
        <a class="btn btn-ghost-dark" href="<?= e(url('admin/products.php')) ?>">Batal</a>
    </div>
</form>
