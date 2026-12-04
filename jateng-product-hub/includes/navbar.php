<?php $cur = basename($_SERVER['SCRIPT_NAME']); $u = current_user(); ?>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="Jateng Product Hub">
            <img src="<?= e(url('assets/images/favicon.svg')) ?>" alt="" width="38" height="38">
            <span class="brand-text">Jateng <b>Product Hub</b></span>
        </a>
        <button class="nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="site-nav"><span></span><span></span><span></span></button>
        <nav id="site-nav" class="site-nav">
            <a href="<?= e(url('index.php')) ?>" class="<?= $cur === 'index.php' ? 'active' : '' ?>">Home</a>
            <a href="<?= e(url('pages/catalog.php')) ?>" class="<?= $cur === 'catalog.php' ? 'active' : '' ?>">Catalog</a>
            <a href="<?= e(url('pages/regions.php')) ?>" class="<?= $cur === 'regions.php' ? 'active' : '' ?>">Regions</a>
            <a href="<?= e(url('pages/about.php')) ?>" class="<?= $cur === 'about.php' ? 'active' : '' ?>">About Us</a>
            <span class="nav-sep"></span>
            <?php if ($u): ?>
                <?php if (is_admin()): ?><a href="<?= e(url('admin/dashboard.php')) ?>" class="nav-admin">Dashboard</a><?php endif; ?>
                <span class="nav-user">Halo, <?= e(explode(' ', $u['name'])[0]) ?></span>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit">Logout</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('auth/login.php')) ?>">Login</a>
                <a class="btn btn-sm btn-gold" href="<?= e(url('auth/register.php')) ?>">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
