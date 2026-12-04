<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Jateng Product Hub';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Jateng Product Hub</title>
    <meta name="description" content="Discover the Heritage, Explore the Products of Central Java.">
    <link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>" data-base="<?= e(BASE_URL) ?>">
<div id="page-loader" aria-hidden="true"><span class="loader-mark"></span></div>
<?php include __DIR__ . '/navbar.php'; ?>
<main id="main">
