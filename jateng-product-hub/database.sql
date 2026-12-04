-- ============================================================
--  JATENG PRODUCT HUB - database.sql
--  Import melalui phpMyAdmin (tab Import) atau CLI: mysql -u root < database.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS jateng_product_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jateng_product_hub;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS regions;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE regions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  region_name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL,
  image VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_name VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  category_id INT UNSIGNED NOT NULL,
  region_id INT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12,0) NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  umkm_name VARCHAR(150) NOT NULL,
  contact VARCHAR(100) NULL,
  stock INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_products_category (category_id),
  INDEX idx_products_region (region_id),
  INDEX idx_products_price (price),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_products_region FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  CONSTRAINT fk_pimg_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Akun admin awal: admin@jatengproducthub.test / password  (WAJIB diganti setelah login pertama)
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@jatengproducthub.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO categories (id, category_name, description) VALUES
(1, 'Traditional Food', 'Makanan dan jajanan khas Jawa Tengah, dari kudapan basah hingga oleh-oleh kering.'),
(2, 'Batik and Textile', 'Batik tulis, batik cap, dan tenun khas berbagai daerah di Jawa Tengah.'),
(3, 'Traditional Handicrafts', 'Kerajinan tangan tradisional dari kayu, tanah liat, dan bahan alam.'),
(4, 'Fashion and Accessories', 'Busana dan aksesori bernuansa tradisional yang tetap relevan untuk masa kini.'),
(5, 'Local Agricultural Products', 'Hasil bumi dan olahan pertanian dari dataran tinggi hingga pesisir.'),
(6, 'Traditional Souvenirs', 'Oleh-oleh dan cenderamata khas yang mudah dibawa pulang.');

INSERT INTO regions (id, region_name, description, image) VALUES
(1, 'Semarang', 'Ibu kota Jawa Tengah yang menggabungkan warisan Tionghoa, Jawa, dan kolonial dalam kuliner khas seperti lumpia dan bandeng presto.', 'semarang.jpg'),
(2, 'Surakarta (Solo)', 'Kota budaya dengan keraton, batik sogan, dan jajanan klasik seperti serabi dan intip.', 'surakarta-solo.jpg'),
(3, 'Boyolali', 'Sentra peternakan sapi perah di lereng Merapi-Merbabu, terkenal dengan susu segar dan olahan daging sapi.', 'boyolali.jpg'),
(4, 'Kudus', 'Kota Kretek dengan tradisi kuliner kuat: jenang dan soto Kudus.', 'kudus.jpg'),
(5, 'Jepara', 'Kota ukir yang mendunia, pusat kerajinan dan mebel kayu jati.', 'jepara.jpg'),
(6, 'Pekalongan', 'Kota Batik dengan motif pesisir yang berwarna cerah dan kaya pengaruh budaya.', 'pekalongan.jpg'),
(7, 'Tegal', 'Kota di pesisir utara yang dikenal dengan budaya minum teh poci dan kuliner tahu aci.', 'tegal.jpg'),
(8, 'Banyumas', 'Wilayah Banyumasan dengan kuliner khas Sokaraja dan batik bermotif khas.', 'banyumas.jpg'),
(9, 'Magelang', 'Kota di kaki Borobudur dengan kopi dataran tinggi dan cenderamata bertema candi.', 'magelang.jpg'),
(10, 'Klaten', 'Pusat kerajinan gerabah Bayat dan tenun lurik Pedan.', 'klaten.jpg'),
(11, 'Demak', 'Kota Wali di pesisir utara dengan olahan hasil sawah dan sungai.', 'demak.jpg'),
(12, 'Pati', 'Wilayah pesisir dengan sentra batik tulis Bakaran di Juwana.', 'pati.jpg'),
(13, 'Rembang', 'Rumah batik Lasem yang terkenal dengan warna merah ''getih pitik''.', 'rembang.jpg'),
(14, 'Wonogiri', 'Penghasil jambu mete dan olahan singkong seperti tiwul di wilayah selatan.', 'wonogiri.jpg'),
(15, 'Banjarnegara', 'Daerah pegunungan penghasil salak dan minuman dawet ayu yang segar.', 'banjarnegara.jpg'),
(16, 'Wonosobo', 'Dataran tinggi Dieng dengan carica, mie ongklok, dan hawa sejuk.', 'wonosobo.jpg');

-- Semua produk memiliki foto di uploads/products/. Unggah foto baru lewat Admin > Produk.
INSERT INTO products (product_name, slug, category_id, region_id, description, price, image, umkm_name, contact, stock) VALUES
('Lumpia Semarang', 'lumpia-semarang', 1, 1, 'Lumpia goreng berisi rebung, udang, dan ayam yang dibalut kulit tipis renyah. Disajikan dengan saus kental manis-gurih khas Semarang.', 15000, 'lumpia-semarang.jpg', 'Lumpia Mbak Lin', '0812-3456-0001', 120),
('Bandeng Presto', 'bandeng-presto', 1, 1, 'Ikan bandeng yang dimasak bertekanan sehingga durinya lunak dan bisa dimakan utuh. Bumbu bawang putih meresap sampai ke dalam daging.', 55000, 'bandeng-presto.jpg', 'Bandeng Juwana Elrina', '0812-3456-0002', 80),
('Wingko Babat', 'wingko-babat', 6, 1, 'Kue panggang dari kelapa parut dan tepung ketan dengan rasa manis legit. Oleh-oleh klasik Semarang dengan tekstur kenyal dan tepi kecokelatan.', 25000, 'wingko-babat.jpg', 'Wingko Babat Cap Kereta Api', '0812-3456-0003', 150),
('Serabi Solo', 'serabi-solo', 1, 2, 'Pancake tradisional dari tepung beras dan santan yang dimasak di atas tungku tanah liat. Disajikan dengan kuah santan manis atau taburan cokelat dan keju.', 12000, 'serabi-solo.jpg', 'Serabi Notosuman', '0812-3456-0004', 100),
('Batik Solo Sogan Tulis', 'batik-solo-sogan-tulis', 2, 2, 'Kain batik tulis klasik Solo dengan warna cokelat sogan dan motif parang atau sidomukti. Dikerjakan manual dalam waktu beberapa minggu.', 275000, 'batik-solo-sogan-tulis.jpg', 'Batik Kauman Sekar Jati', '0812-3456-0005', 25),
('Intip Solo', 'intip-solo', 1, 2, 'Kerak nasi yang dijemur lalu digoreng hingga renyah, ditaburi gula merah dan wijen. Camilan gurih-manis untuk teman minum teh.', 20000, 'intip-solo.jpg', 'Intip Bu Warni', '0812-3456-0006', 90),
('Susu Segar Boyolali', 'susu-segar-boyolali', 5, 3, 'Susu sapi segar dari peternak lereng Merapi dan Merbabu yang dipasteurisasi. Tersedia dalam botol 500 ml, rasa original dan cokelat.', 18000, 'susu-segar-boyolali.jpg', 'KUD Mojosongo', '0812-3456-0007', 200),
('Abon Sapi Boyolali', 'abon-sapi-boyolali', 1, 3, 'Abon dari daging sapi pilihan yang digoreng dengan bumbu rempah hingga berserat halus. Cocok untuk lauk nasi, bubur, atau isian roti.', 85000, 'abon-sapi-boyolali.jpg', 'Abon Sapi Sari Rasa', '0812-3456-0008', 60),
('Kerupuk Rambak Boyolali', 'kerupuk-rambak-boyolali', 1, 3, 'Kerupuk kulit sapi yang diolah dan digoreng hingga mengembang renyah. Lauk pendamping gudeg, soto, dan nasi liwet.', 22000, 'kerupuk-rambak-boyolali.jpg', 'Rambak Karya Mandiri', '0812-3456-0009', 110),
('Jenang Kudus', 'jenang-kudus', 1, 4, 'Dodol khas Kudus dari tepung ketan, gula, dan santan yang diaduk berjam-jam. Teksturnya lembut, kenyal, dan tahan lama.', 30000, 'jenang-kudus.jpg', 'Jenang Mubarok', '0812-3456-0010', 130),
('Bumbu Soto Kudus', 'bumbu-soto-kudus', 1, 4, 'Bumbu instan soto Kudus yang berkuah bening dengan aroma bawang putih dan serai. Menu klasik yang dulu memakai daging kerbau.', 28000, 'bumbu-soto-kudus.jpg', 'Dapur Menara Kudus', '0812-3456-0011', 95),
('Relief Ukir Kayu Jepara', 'relief-ukir-kayu-jepara', 3, 5, 'Panel relief dari kayu jati dengan motif flora yang diukir tangan oleh pengrajin Mulyoharjo. Cocok untuk hiasan dinding ruang tamu.', 750000, 'relief-ukir-kayu-jepara.jpg', 'Sanggar Ukir Mulyoharjo', '0812-3456-0012', 12),
('Kursi Jati Ukir Jepara', 'kursi-jati-ukir-jepara', 3, 5, 'Kursi kayu jati dengan sandaran berukir dan finishing natural. Konstruksi sambungan kokoh dan dirancang untuk puluhan tahun pemakaian.', 2500000, 'kursi-jati-ukir-jepara.jpg', 'UD Jati Mulia Jepara', '0812-3456-0013', 8),
('Batik Pekalongan Jlamprang', 'batik-pekalongan-jlamprang', 2, 6, 'Batik tulis dengan motif geometris jlamprang yang dipengaruhi budaya India dan Arab. Warnanya cerah khas pesisir.', 320000, 'batik-pekalongan-jlamprang.jpg', 'Batik Oey Soe Tjoen', '0812-3456-0014', 20),
('Syal Batik Pesisir Pekalongan', 'syal-batik-pesisir-pekalongan', 4, 6, 'Syal sutra berbatik cap dengan motif buketan yang lembut. Ringan dipakai sehari-hari maupun acara formal.', 145000, 'syal-batik-pesisir-pekalongan.jpg', 'Rumah Batik Kedungwuni', '0812-3456-0015', 45),
('Teh Poci Tegal', 'teh-poci-tegal', 5, 7, 'Teh melati tubruk khas Tegal yang diseduh dalam poci tanah liat dan diminum dengan gula batu. Aromanya wangi dan rasa sepatnya khas.', 35000, 'teh-poci-tegal.jpg', 'Teh Poci Slawi Jaya', '0812-3456-0016', 180),
('Tahu Aci Tegal', 'tahu-aci-tegal', 1, 7, 'Tahu isi aci (tepung kanji) yang digoreng garing lalu dimakan dengan cabai rawit. Dijual dalam kemasan beku siap goreng.', 25000, 'tahu-aci-tegal.jpg', 'Tahu Aci Bu Sari', '0812-3456-0017', 70),
('Getuk Goreng Sokaraja', 'getuk-goreng-sokaraja', 1, 8, 'Getuk singkong yang digoreng dengan gula kelapa sehingga manis dan legit. Oleh-oleh khas Sokaraja yang sudah ada sejak 1918.', 30000, 'getuk-goreng-sokaraja.jpg', 'Getuk Goreng Haji Tohirin', '0812-3456-0018', 85),
('Nopia Banyumas', 'nopia-banyumas', 6, 8, 'Kue berbentuk bulat pipih berisi gula merah dan bawang goreng, dipanggang di tungku tanah liat. Rasa manis-gurih khas Banyumas.', 20000, 'nopia-banyumas.jpg', 'Nopia Mino Rahayu', '0812-3456-0019', 140),
('Batik Banyumasan Tulis', 'batik-banyumasan-tulis', 2, 8, 'Batik tulis bermotif Jonasan dan Lumbon dengan warna cokelat tua khas Banyumas. Setiap lembar memiliki karakter motif yang unik.', 260000, 'batik-banyumasan-tulis.jpg', 'Batik Hadipriyanto', '0812-3456-0020', 18),
('Kopi Robusta Menoreh', 'kopi-robusta-menoreh', 5, 9, 'Biji kopi robusta dari perbukitan Menoreh yang disangrai medium. Karakternya pekat dengan sentuhan cokelat dan kacang.', 65000, 'kopi-robusta-menoreh.jpg', 'Kopi Menoreh Sejahtera', '0812-3456-0021', 75),
('Miniatur Candi Borobudur', 'miniatur-candi-borobudur', 6, 9, 'Miniatur Candi Borobudur dari batu andesit hasil olahan pengrajin Magelang. Cenderamata bernilai sejarah untuk pajangan meja.', 95000, 'miniatur-candi-borobudur.jpg', 'Kriya Mendut Magelang', '0812-3456-0022', 40),
('Gerabah Bayat Klaten', 'gerabah-bayat-klaten', 3, 10, 'Kendi dan pot gerabah tanah liat dari Bayat yang dibentuk dengan teknik putar tradisional. Dibakar dengan suhu tinggi sehingga awet.', 85000, 'gerabah-bayat-klaten.jpg', 'Sentra Gerabah Pagerjurang', '0812-3456-0023', 65),
('Lurik Klaten Pedan', 'lurik-klaten-pedan', 4, 10, 'Kain tenun bergaris khas Pedan yang dikerjakan dengan alat tenun bukan mesin (ATBM). Nyaman dipakai sebagai kemeja, rompi, atau taplak.', 180000, 'lurik-klaten-pedan.jpg', 'Tenun Lurik Pedan', '0812-3456-0024', 35),
('Belut Goreng Demak', 'belut-goreng-demak', 1, 11, 'Belut sawah yang diiris tipis dan digoreng garing dengan bumbu bawang dan ketumbar. Camilan gurih untuk teman nasi atau santai.', 45000, 'belut-goreng-demak.jpg', 'Belut Renyah Mranggen', '0812-3456-0025', 55),
('Batik Tulis Bakaran Pati', 'batik-tulis-bakaran-pati', 2, 12, 'Batik tulis Bakaran dengan latar hitam pekat dan motif burung serta bunga. Pewarnaan alami dari tanaman setempat.', 295000, 'batik-tulis-bakaran-pati.jpg', 'Batik Bakaran Juwana', '0812-3456-0026', 22),
('Batik Lasem Getih Pitik', 'batik-lasem-getih-pitik', 2, 13, 'Batik tulis Lasem dengan warna merah ''getih pitik'' dan unsur motif Tionghoa-Jawa. Salah satu batik pesisir paling dicari kolektor.', 350000, 'batik-lasem-getih-pitik.jpg', 'Batik Lasem Maranatha', '0812-3456-0027', 15),
('Tiwul Instan Wonogiri', 'tiwul-instan-wonogiri', 1, 14, 'Tiwul dari singkong olahan yang tinggal dikukus, dengan taburan kelapa parut dan gula merah. Makanan pokok masa lalu yang kembali digemari.', 18000, 'tiwul-instan-wonogiri.jpg', 'Tiwul Sari Gunung', '0812-3456-0028', 100),
('Jambu Mete Wonogiri', 'jambu-mete-wonogiri', 5, 14, 'Kacang mete sangrai dari kebun Wonogiri dengan rasa gurih dan renyah. Dikemas 250 gram tanpa bahan pengawet.', 75000, 'jambu-mete-wonogiri.jpg', 'Mete Sukses Giriwoyo', '0812-3456-0029', 95),
('Salak Banjarnegara', 'salak-banjarnegara', 5, 15, 'Salak pondoh dari lereng Pegunungan Dieng yang manis dan renyah tanpa rasa sepat. Dijual per kilogram.', 25000, 'salak-banjarnegara.jpg', 'Tani Salak Madukara', '0812-3456-0030', 160),
('Dawet Ayu Banjarnegara', 'dawet-ayu-banjarnegara', 1, 15, 'Paket siap seduh dawet ayu dengan cendol hijau, santan, dan gula jawa cair. Minuman segar khas Banjarnegara.', 22000, 'dawet-ayu-banjarnegara.jpg', 'Dawet Ayu Mbok Sri', '0812-3456-0031', 80),
('Carica Dieng', 'carica-dieng', 5, 16, 'Buah pepaya gunung yang diolah menjadi manisan dalam sirup. Hanya tumbuh di dataran tinggi Dieng dengan aroma yang segar.', 30000, 'carica-dieng.jpg', 'Carica Dieng Mandiri', '0812-3456-0032', 90),
('Mie Ongklok Instan', 'mie-ongklok-instan', 1, 16, 'Paket mie ongklok berkuah kental pati dengan bumbu kacang dan kol. Biasa disantap dengan sate sapi dan tempe kemul.', 24000, 'mie-ongklok-instan.jpg', 'Ongklok Pak Ali', '0812-3456-0033', 70),
('Blangkon Solo', 'blangkon-solo', 4, 2, 'Penutup kepala pria tradisional Jawa bergaya Solo dengan batik halus pada kain dasarnya. Dibuat dengan jahitan rapi dan nyaman dipakai.', 120000, 'blangkon-solo.jpg', 'Blangkon Pak Darto', '0812-3456-0034', 30);
