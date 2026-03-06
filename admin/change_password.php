<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($new_password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif ($new_password === 'admin123') {
        $error = 'Tidak boleh menggunakan password default.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE admin_users SET password = ?, must_change_password = 0 WHERE id = ?");
        $stmt->execute([$hashed, $_SESSION['admin_id']]);
        unset($_SESSION['must_change_password']);
        flash('success', 'Password berhasil diubah.');
        header('Location: index.php?page=dashboard');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - Admin Panel</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h1>Ganti Password</h1>
            <p>Demi keamanan, silakan ganti password default Anda.</p>
        </div>
        <?php if (!empty($error)) : ?>
            <div class="alert alert-error"><?php echo h($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="index.php?page=change-password">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <div class="form-group">
                <label for="new_password">Password Baru (min. 8 karakter)</label>
                <input type="password" id="new_password" name="new_password" required minlength="8" placeholder="Masukkan password baru">
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8" placeholder="Ulangi password baru">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Simpan Password</button>
        </form>
    </div>
</body>
</html>
