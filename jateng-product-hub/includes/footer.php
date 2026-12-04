</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="footer-brand">Jateng Product Hub</p>
            <p class="footer-tag">Discover the Heritage, Explore the Products of Central Java.</p>
            <p class="footer-small">Platform katalog produk unggulan dan UMKM dari 35 kabupaten/kota di Jawa Tengah.</p>
        </div>
        <div>
            <p class="footer-h">Jelajah</p>
            <a href="<?= e(url('pages/catalog.php')) ?>">Katalog Produk</a>
            <a href="<?= e(url('pages/regions.php')) ?>">Produk per Daerah</a>
            <a href="<?= e(url('pages/about.php')) ?>">Tentang Kami</a>
        </div>
        <div>
            <p class="footer-h">Kontak</p>
            <p>Jl. Pemuda No. 1, Semarang, Jawa Tengah</p>
            <p>halo@jatengproducthub.test</p>
            <p>+62 24 0000 0000</p>
        </div>
    </div>
    <div class="container footer-bottom">&copy; <?= date('Y') ?> Jateng Product Hub. Dibuat untuk mendukung UMKM lokal.</div>
</footer>

<div id="toast-root" aria-live="polite"></div>
<dialog id="confirm-dialog" class="dialog">
    <form method="dialog">
        <h3>Konfirmasi</h3>
        <p id="confirm-text">Yakin?</p>
        <div class="dialog-actions">
            <button value="cancel" class="btn btn-ghost-dark">Batal</button>
            <button value="ok" class="btn btn-danger" id="confirm-ok">Ya, hapus</button>
        </div>
    </form>
</dialog>
<script id="flash-data" type="application/json"><?= json_encode(pull_flash(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
