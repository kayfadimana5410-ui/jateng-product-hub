<?php
ob_start(); // memungkinkan redirect setelah form diproses
$pageTitle = 'Tambah Produk';
include __DIR__ . '/../includes/admin_header.php';
$product = null;
include __DIR__ . '/../includes/product_form.php';
include __DIR__ . '/../includes/admin_footer.php';
ob_end_flush();
