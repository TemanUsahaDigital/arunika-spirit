<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($page_title ?? 'Admin Panel'); ?> - Admin Panel</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="admin-layout">
        <nav class="sidebar">
            <div class="sidebar-brand"><?php echo h($nama_usaha); ?></div>
            <ul class="sidebar-nav">
                <li><a href="index.php?page=dashboard" <?php echo ($current_page ?? '') === 'dashboard' ? 'class="active"' : ''; ?>>Dashboard</a></li>
                <li><a href="index.php?page=produk" <?php echo ($current_page ?? '') === 'produk' ? 'class="active"' : ''; ?>>Produk</a></li>
                <li><a href="index.php?page=testimoni" <?php echo ($current_page ?? '') === 'testimoni' ? 'class="active"' : ''; ?>>Testimoni</a></li>
                <li><a href="index.php?page=kontak" <?php echo ($current_page ?? '') === 'kontak' ? 'class="active"' : ''; ?>>Kontak & Sosmed</a></li>
            </ul>
            <div class="sidebar-footer">
                <span>Halo, <?php echo h($_SESSION['admin_nama']); ?></span>
                <a href="index.php?page=logout" class="btn btn-sm btn-outline">Keluar</a>
            </div>
        </nav>
        <main class="main-content">
