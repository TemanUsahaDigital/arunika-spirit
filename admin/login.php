<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
    if (!isset($_SESSION['login_lockout'])) $_SESSION['login_lockout'] = 0;

    if ($_SESSION['login_lockout'] > time()) {
        $wait = ceil(($_SESSION['login_lockout'] - time()) / 60);
        $error = 'Terlalu banyak percobaan login. Coba lagi dalam ' . $wait . ' menit.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_lockout'] = 0;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_nama'] = $user['nama'];
            if (!empty($user['must_change_password'])) {
                $_SESSION['must_change_password'] = true;
                header('Location: index.php?page=change-password');
                exit;
            }
            header('Location: index.php?page=dashboard');
            exit;
        }

        $_SESSION['login_attempts']++;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_lockout'] = time() + (15 * 60);
            $_SESSION['login_attempts'] = 0;
            $error = 'Terlalu banyak percobaan login. Coba lagi dalam 15 menit.';
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Admin Panel</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h1>Admin Panel</h1>
            <p>Masuk untuk mengelola website kamu</p>
        </div>
        <?php if (!empty($error)) : ?>
            <div class="alert alert-error"><?php echo h($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="index.php?page=login">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus placeholder="Masukkan username">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>
        <p class="login-footer">Lupa password? Hubungi developer.</p>
    </div>
</body>
</html>
