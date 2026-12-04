<?php
ob_start(); // memungkinkan redirect setelah form diproses
$pageTitle = 'Ubah Produk';
include __DIR__ . '/../includes/admin_header.php';
$st = db()->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([(int)get('id')]);
$product = $st->fetch();
if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('admin/products.php'); }
include __DIR__ . '/../includes/product_form.php';
include __DIR__ . '/../includes/admin_footer.php';
ob_end_flush();
