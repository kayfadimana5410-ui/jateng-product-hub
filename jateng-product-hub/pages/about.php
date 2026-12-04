<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'About Us';
include __DIR__ . '/../includes/header.php';
?>
<section class="page-head"><div class="container">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / About Us</div>
    <h1>Tentang Jateng Product Hub</h1><p>Etalase digital untuk produk unggulan dan UMKM dari seluruh Jawa Tengah.</p>
</div></section>
<section class="section"><div class="container split">
    <div class="prose">
        <h2>Sekilas Jawa Tengah</h2>
        <p>Jawa Tengah berada di jantung Pulau Jawa dan menjadi rumah bagi kerajaan Mataram, Keraton Surakarta, serta candi-candi besar seperti Borobudur dan Prambanan di perbatasannya. Pesisir utara menjadi jalur dagang yang mempertemukan budaya Jawa, Tionghoa, Arab, dan Eropa.</p>
        <p>Dari pertemuan itu lahir kekayaan produk lokal: batik dengan karakter berbeda di tiap kota, ukiran jati Jepara, gerabah Bayat, hingga ratusan jajanan khas yang diwariskan antar generasi.</p>
        <h2>Mengapa platform ini dibuat</h2>
        <p>Banyak produk berkualitas dari desa dan kota kecil sulit ditemukan di luar daerahnya. Jateng Product Hub mengumpulkannya dalam satu katalog yang mudah dijelajah berdasarkan kategori dan asal daerah, lengkap dengan kontak produsen.</p>
    </div>
    <img src="<?= e(url('assets/images/hero-joglo.svg')) ?>" alt="Ilustrasi rumah Joglo" style="background:var(--teak);padding:1rem">
</div></section>
<section class="section section-alt"><div class="container cards-2">
    <div class="panel"><h3>Visi</h3><p>Menjadi pintu masuk utama untuk mengenal dan membeli produk unggulan Jawa Tengah, sehingga warisan budaya dan ekonomi lokal tumbuh bersama.</p></div>
    <div class="panel"><h3>Misi</h3><ul>
        <li>Mendokumentasikan produk khas dari kabupaten dan kota di Jawa Tengah.</li>
        <li>Memberi UMKM ruang promosi yang mudah dan gratis.</li>
        <li>Memberi pembeli informasi yang jelas tentang asal dan pembuat produk.</li>
        <li>Mengenalkan budaya Jawa Tengah kepada generasi muda.</li></ul></div>
</div></section>
<section class="section"><div class="container">
    <div class="section-head"><div><h2>Dukungan untuk UMKM lokal</h2><p>Pelaku UMKM dapat mendaftarkan produknya lewat admin platform. Setiap produk menampilkan nama usaha, daerah asal, dan kontak pemesanan.</p></div>
    <a class="btn btn-dark" href="<?= e(url('pages/catalog.php')) ?>">Lihat katalog</a></div>
</div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
