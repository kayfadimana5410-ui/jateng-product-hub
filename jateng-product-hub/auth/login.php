<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard.php' : 'index.php');

$errors = []; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = post('email');
    $pass  = $_POST['password'] ?? '';
    $_SESSION['login_fail'] = $_SESSION['login_fail'] ?? ['n' => 0, 't' => time()];
    if (time() - $_SESSION['login_fail']['t'] > 300) $_SESSION['login_fail'] = ['n' => 0, 't' => time()];

    if ($_SESSION['login_fail']['n'] >= 5) {
        $errors[] = 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($pass) || $pass === '') {
        $errors[] = 'Masukkan email dan password yang valid.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        $hash = $u['password'] ?? '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012346';
        if ($u && password_verify($pass, $hash)) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
            $_SESSION['login_fail'] = ['n' => 0, 't' => time()];
            flash('success', 'Selamat datang, ' . $u['name'] . '.');
            redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        }
        $_SESSION['login_fail']['n']++;
        $errors[] = 'Email atau password salah.';
    }
}
foreach ($errors as $m) flash('error', $m);
$pageTitle = 'Login'; $bodyClass = 'auth';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
    <h1>Masuk</h1><p class="sub">Masuk untuk mengelola produk atau akun Anda.</p>
    <form method="post" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></div>
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-dark btn-block" type="submit">Masuk</button>
    </form>
    <p class="auth-alt">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar</a></p>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
