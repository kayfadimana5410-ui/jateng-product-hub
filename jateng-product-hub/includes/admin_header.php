<?php
require_once __DIR__ . '/functions.php';
require_admin();
$pageTitle = $pageTitle ?? 'Admin';
$cur = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    'dashboard.php'  => 'Dashboard',
    'products.php'   => 'Produk',
    'categories.php' => 'Kategori',
    'regions.php'    => 'Daerah',
    'users.php'      => 'Pengguna',
];
if (in_array($cur, ['add-product.php', 'edit-product.php'], true)) $cur = 'products.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Admin Jateng Product Hub</title>
    <link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="admin-body" data-base="<?= e(BASE_URL) ?>">
<div id="page-loader" aria-hidden="true"><span class="loader-mark"></span></div>
<div class="admin-shell">
    <aside class="admin-side" id="admin-side">
        <a class="brand brand-light" href="<?= e(url('admin/dashboard.php')) ?>">
            <img src="<?= e(url('assets/images/favicon.svg')) ?>" alt="" width="34" height="34">
            <span class="brand-text">Jateng <b>Admin</b></span>
        </a>
        <nav>
            <?php foreach ($nav as $file => $label): ?>
                <a href="<?= e(url('admin/' . $file)) ?>" class="<?= $cur === $file ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="side-bottom">
            <a href="<?= e(url('index.php')) ?>">Lihat website</a>
            <form method="post" action="<?= e(url('auth/logout.php')) ?>"><?= csrf_field() ?><button type="submit">Logout</button></form>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-top">
            <button class="side-toggle" aria-label="Menu" id="side-toggle"><span></span><span></span><span></span></button>
            <h1><?= e($pageTitle) ?></h1>
            <span class="admin-who"><?= e(current_user()['name']) ?></span>
        </header>
        <div class="admin-content">
