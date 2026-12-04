<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();
$me = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action'); $id = (int)post('id');
    if ($id === $me) {
        flash('error', 'Anda tidak dapat mengubah atau menghapus akun Anda sendiri di sini.');
    } elseif ($action === 'role') {
        $role = post('role');
        if (!in_array($role, ['admin', 'user'], true)) flash('error', 'Role tidak valid.');
        else { $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]); flash('success', 'Role pengguna diperbarui.'); }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('success', 'Akun pengguna dihapus.');
    } elseif ($action === 'reset') {
        $new = post('new_password');
        if (strlen($new) < 8) flash('error', 'Password baru minimal 8 karakter.');
        else { $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $id]); flash('success', 'Password pengguna direset.'); }
    }
    redirect('admin/users.php');
}
$rows = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC, id DESC')->fetchAll();
$pageTitle = 'Kelola Pengguna';
include __DIR__ . '/../includes/admin_header.php';
?>
<div class="card table-wrap">
<table class="table"><thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $r): $self = (int)$r['id'] === $me; ?>
    <tr><td><strong><?= e($r['name']) ?></strong><?= $self ? ' <span class="badge">Anda</span>' : '' ?></td><td><?= e($r['email']) ?></td>
    <td><span class="badge <?= $r['role'] === 'admin' ? 'admin' : '' ?>"><?= e($r['role']) ?></span></td><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
    <td><?php if (!$self): ?><div class="actions">
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="role" value="<?= $r['role'] === 'admin' ? 'user' : 'admin' ?>">
            <button class="btn btn-sm btn-outline"><?= $r['role'] === 'admin' ? 'Jadikan user' : 'Jadikan admin' ?></button></form>
        <form method="post" class="inline-form" data-validate novalidate style="display:flex;gap:.3rem"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input type="password" name="new_password" placeholder="Password baru" required data-min="8" style="width:140px;padding:.4rem .6rem"><button class="btn btn-sm btn-ghost-dark">Reset</button></form>
        <form method="post" class="inline-form" data-confirm="Hapus akun <?= e($r['email']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger">Hapus</button></form>
    </div><?php else: ?><small>-</small><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table>
</div>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
