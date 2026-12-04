<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('index.php');

$errors = []; $name = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name  = post('name');
    $email = post('email');
    $pass  = $_POST['password'] ?? '';
    $conf  = $_POST['password_confirm'] ?? '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Nama harus 2-100 karakter.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Format email tidak valid.';
    if (!is_string($pass) || strlen($pass) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($pass !== $conf) $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'Email sudah terdaftar.';
    }
    if (!$errors) {
        // Role selalu "user"; admin hanya dibuat lewat database / admin lain.
        $st = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "user")');
        $st->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('success', 'Registrasi berhasil. Silakan masuk.');
        redirect('auth/login.php');
    }
}
foreach ($errors as $m) flash('error', $m);
$pageTitle = 'Register'; $bodyClass = 'auth';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
    <h1>Buat akun</h1><p class="sub">Gabung dengan komunitas Jateng Product Hub.</p>
    <form method="post" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="name">Nama lengkap</label><input id="name" type="text" name="name" value="<?= e($name) ?>" required maxlength="100" autocomplete="name"></div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></div>
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required data-min="8" autocomplete="new-password"><div class="hint">Minimal 8 karakter.</div></div>
        <div class="field"><label for="pc">Ulangi password</label><input id="pc" type="password" name="password_confirm" required autocomplete="new-password"></div>
        <button class="btn btn-dark btn-block" type="submit">Daftar</button>
    </form>
    <p class="auth-alt">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
