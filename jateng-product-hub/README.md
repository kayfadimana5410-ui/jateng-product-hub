# Jateng Product Hub

*Discover the Heritage, Explore the Products of Central Java.*

Katalog produk unggulan dan UMKM Jawa Tengah. Stack: **PHP Native + PDO, MySQL, HTML5/CSS3/JavaScript**, untuk XAMPP.

## Instalasi (XAMPP)

1. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Salin folder `jateng-product-hub` ke `C:\xampp\htdocs\` (macOS/Linux: `/opt/lampp/htdocs/`).
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database.sql` → **Import**.
   File ini membuat database `jateng_product_hub`, semua tabel, 6 kategori, 16 daerah, 34 produk contoh, dan 1 akun admin.
4. Jika MySQL Anda memakai password, ubah `config/database.php`:
   ```php
   const DB_USER = 'root';
   const DB_PASS = '';
   ```
5. Buka `http://localhost/jateng-product-hub/`.

Folder `uploads/products/` dan `uploads/regions/` harus dapat ditulis oleh Apache (di XAMPP Windows sudah otomatis).
Ekstensi PHP yang dipakai: `pdo_mysql`, `fileinfo`, `mbstring` (aktif secara default di XAMPP).

## Akun admin awal

| Email | Password |
|---|---|
| `admin@jatengproducthub.test` | `password` |

**Segera ganti password** setelah login pertama: Dashboard → Pengguna → Reset (atau buat admin baru lalu hapus akun ini).
Pendaftaran publik (`auth/register.php`) hanya membuat akun dengan role `user`; role admin hanya bisa diberikan oleh admin lain.

## Fitur

- **Publik:** beranda, katalog (pencarian nama, filter kategori & daerah, urut harga, pagination, filter dinamis via AJAX), produk per daerah, detail produk dengan galeri dan tombol WhatsApp/email produsen, tentang kami.
- **Autentikasi:** register, login, logout, `password_hash()`/`password_verify()`, session regenerate, pembatasan percobaan login, role-based access.
- **Admin** (`/admin/`): ringkasan statistik, CRUD produk (foto utama + galeri, stok, harga), CRUD kategori, CRUD daerah (dengan foto), kelola pengguna (ubah role, reset password, hapus).
- **Upload gambar:** JPG/JPEG/PNG/WEBP, maks 5 MB, validasi MIME (`finfo`) + `getimagesize`, nama file acak, tersimpan di `uploads/products/`, folder upload diblok dari eksekusi PHP.
- **Keamanan:** PDO prepared statements, `htmlspecialchars` pada semua output, token CSRF pada semua form POST (termasuk logout & hapus), validasi server-side, cek role di setiap halaman admin.

## Gambar contoh

Data contoh sengaja **tidak memakai URL foto eksternal** agar tidak ada gambar yang rusak atau tidak sesuai produk.
Produk tanpa foto otomatis menampilkan ilustrasi kategori (`assets/images/cat-*.svg`), dan `placeholder.svg` dipakai bila file gagal dimuat.
Unggah foto asli lewat **Admin → Produk → Ubah**. Nomor kontak pada data contoh adalah nomor fiktif.

## Struktur folder

```
jateng-product-hub/
├── assets/{css,js,images}
├── config/database.php
├── includes/ (header, navbar, footer, functions, admin_header/footer, product_form)
├── uploads/{products,regions}
├── admin/ (dashboard, products, add-product, edit-product, categories, regions, users)
├── auth/ (login, register, logout)
├── pages/ (about, catalog, regions, product-detail)
├── index.php
├── database.sql
└── README.md
```

## Pemecahan masalah

- **"Koneksi database gagal"** → pastikan MySQL menyala, `database.sql` sudah di-import, dan kredensial di `config/database.php` benar.
- **Gambar upload tidak tampil** → cek izin tulis folder `uploads/`; pastikan `upload_max_filesize` di `php.ini` minimal 5M.
- **Folder proyek bukan di `htdocs` langsung** → `BASE_URL` dihitung otomatis dari `DOCUMENT_ROOT`, jadi sub-folder apa pun tetap bekerja.
- **Font** dimuat dari Google Fonts; tanpa internet, tampilan memakai font serif/sans bawaan sistem.
