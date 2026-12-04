<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// ---------- Path & URL ----------
define('ROOT_PATH', dirname(__DIR__));
$__docroot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$__root    = str_replace('\\', '/', ROOT_PATH);
define('BASE_URL', rtrim(str_replace($__docroot, '', $__root), '/'));
const UPLOAD_DIR_PRODUCTS = ROOT_PATH . '/uploads/products/';
const UPLOAD_DIR_REGIONS  = ROOT_PATH . '/uploads/regions/';
const PER_PAGE = 9;

function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): void { header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path))); exit; }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'produk';
}

function unique_slug(string $name, ?int $ignoreId = null): string
{
    $base = slugify($name);
    $slug = $base;
    $i = 2;
    while (true) {
        $st = db()->prepare('SELECT id FROM products WHERE slug = ? AND id <> ?');
        $st->execute([$slug, $ignoreId ?? 0]);
        if (!$st->fetch()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

// ---------- Auth ----------
function is_logged_in(): bool { return !empty($_SESSION['user']); }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin'; }

function require_login(): void
{
    if (!is_logged_in()) { flash('error', 'Silakan masuk terlebih dahulu.'); redirect('auth/login.php'); }
}
function require_admin(): void
{
    if (!is_logged_in()) { flash('error', 'Silakan masuk terlebih dahulu.'); redirect('auth/login.php'); }
    if (!is_admin()) { http_response_code(403); exit('403 - Hanya admin yang dapat mengakses halaman ini.'); }
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Flash (toast) ----------
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function pull_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

// ---------- Input ----------
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// ---------- Upload ----------
/** Validasi & simpan gambar. Return nama file baru, '' bila tidak ada file, atau "ERR:pesan". */
function save_image(array $file, string $dir): string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) return 'ERR:Upload gagal (kode ' . $file['error'] . ').';
    if ($file['size'] > 5 * 1024 * 1024) return 'ERR:Ukuran file maksimal 5 MB.';
    $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($mimes[$mime])) return 'ERR:Format harus JPG, JPEG, PNG, atau WEBP.';
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) return 'ERR:Ekstensi file tidak diizinkan.';
    if (@getimagesize($file['tmp_name']) === false) return 'ERR:File bukan gambar yang valid.';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '_' . time() . '.' . $mimes[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) return 'ERR:Tidak dapat menyimpan file.';
    return $name;
}
function delete_image(?string $name, string $dir): void
{
    if ($name && !str_contains($name, '/') && !str_contains($name, '\\') && is_file($dir . $name)) @unlink($dir . $name);
}

/** Ubah $_FILES['x'] (multi-upload) menjadi daftar file tunggal. */
function normalize_files(string $key): array
{
    $out = [];
    if (empty($_FILES[$key]['name']) || !is_array($_FILES[$key]['name'])) return $out;
    foreach ($_FILES[$key]['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $_FILES[$key]['type'][$i], 'tmp_name' => $_FILES[$key]['tmp_name'][$i],
                  'error' => $_FILES[$key]['error'][$i], 'size' => $_FILES[$key]['size'][$i]];
    }
    return $out;
}

// ---------- Gambar ----------
function product_image_url(array $p): string
{
    $img = $p['image'] ?? '';
    if ($img && is_file(UPLOAD_DIR_PRODUCTS . $img)) return url('uploads/products/' . rawurlencode($img));
    if ($img && preg_match('#^https?://#i', $img)) return $img;
    $cid = (int)($p['category_id'] ?? 0);
    return url('assets/images/cat-' . ($cid >= 1 && $cid <= 6 ? $cid : 0) . '.svg');
}
function region_image_url(array $r): string
{
    $img = $r['image'] ?? '';
    if ($img && is_file(UPLOAD_DIR_REGIONS . $img)) return url('uploads/regions/' . rawurlencode($img));
    return url('assets/images/region.svg');
}
function img_fallback_attr(): string { return 'onerror="this.onerror=null;this.src=\'' . e(url('assets/images/placeholder.svg')) . '\'"'; }

// ---------- Kontak / pemesanan ----------
function contact_link(?string $c): ?string
{
    $c = trim((string)$c);
    if ($c === '') return null;
    if (filter_var($c, FILTER_VALIDATE_EMAIL)) return 'mailto:' . $c;
    $d = preg_replace('/\D+/', '', $c);
    if ($d === '') return null;
    if (str_starts_with($d, '0')) $d = '62' . substr($d, 1);
    return 'https://wa.me/' . $d;
}

// ---------- Pagination ----------
function render_pagination(int $total, int $page, int $perPage, array $params = []): string
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return '';
    unset($params['page'], $params['ajax']);
    $link = function (int $p, string $label, string $cls = '') use ($params) {
        $q = http_build_query($params + ['page' => $p]);
        return '<a class="page-link ' . $cls . '" href="?' . e($q) . '">' . $label . '</a>';
    };
    $h = '<nav class="pagination" aria-label="Halaman">';
    if ($page > 1) $h .= $link($page - 1, '&lsaquo; Sebelumnya');
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 1) $h .= $link($i, (string)$i, $i === $page ? 'active' : '');
        elseif (abs($i - $page) === 2) $h .= '<span class="page-gap">…</span>';
    }
    if ($page < $pages) $h .= $link($page + 1, 'Berikutnya &rsaquo;');
    return $h . '</nav>';
}

// ---------- Komponen kartu produk ----------
function render_product_card(array $p): string
{
    $detail = url('pages/product-detail.php?slug=' . rawurlencode($p['slug']));
    ob_start(); ?>
    <article class="product-card">
        <a class="pc-media" href="<?= e($detail) ?>">
            <img src="<?= e(product_image_url($p)) ?>" alt="<?= e($p['product_name']) ?>" loading="lazy" <?= img_fallback_attr() ?>>
            <span class="pc-cat"><?= e($p['category_name']) ?></span>
        </a>
        <div class="pc-body">
            <p class="pc-region"><?= e($p['region_name']) ?></p>
            <h3 class="pc-title"><a href="<?= e($detail) ?>"><?= e($p['product_name']) ?></a></h3>
            <p class="pc-umkm"><?= e($p['umkm_name']) ?></p>
            <p class="pc-desc"><?= e(mb_strimwidth($p['description'], 0, 90, '…')) ?></p>
            <div class="pc-foot">
                <strong class="pc-price"><?= e(rupiah($p['price'])) ?></strong>
                <a class="btn btn-sm btn-outline" href="<?= e($detail) ?>">View Details</a>
            </div>
        </div>
    </article>
    <?php return ob_get_clean();
}

const PRODUCT_SELECT = 'SELECT p.*, c.category_name, r.region_name
    FROM products p JOIN categories c ON c.id = p.category_id JOIN regions r ON r.id = p.region_id';
