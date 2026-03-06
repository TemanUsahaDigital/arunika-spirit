<?php
$total_produk = $db->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$total_testimoni = $db->query("SELECT COUNT(*) FROM testimoni")->fetchColumn();
$nama_usaha = get_pengaturan($db, 'nama_usaha');
$page_title = 'Dashboard';
$current_page = 'dashboard';
include __DIR__ . '/includes/header.php';
?>
            <div class="page-header">
                <h1>Dashboard</h1>
                <p>Selamat datang di panel admin website kamu.</p>
            </div>
            <?php $msg = flash('success'); if ($msg) : ?>
                <div class="alert alert-success"><?php echo h($msg); ?></div>
            <?php endif; ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-number"><?php echo $total_produk; ?></div>
                    <div class="stat-card-label">Produk</div>
                    <a href="index.php?page=produk" class="stat-card-link">Kelola Produk</a>
                </div>
                <div class="stat-card">
                    <div class="stat-card-number"><?php echo $total_testimoni; ?></div>
                    <div class="stat-card-label">Testimoni</div>
                    <a href="index.php?page=testimoni" class="stat-card-link">Kelola Testimoni</a>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon">&#9881;</div>
                    <div class="stat-card-label">Info Kontak</div>
                    <a href="index.php?page=kontak" class="stat-card-link">Edit Kontak</a>
                </div>
            </div>
            <div class="quick-guide">
                <h2>Panduan Singkat</h2>
                <div class="guide-steps">
                    <div class="guide-step">
                        <div class="guide-step-num">1</div>
                        <div>
                            <strong>Isi Info Kontak</strong>
                            <p>Masukkan nomor WhatsApp, alamat, dan link sosial media kamu.</p>
                        </div>
                    </div>
                    <div class="guide-step">
                        <div class="guide-step-num">2</div>
                        <div>
                            <strong>Tambah Produk</strong>
                            <p>Tambahkan produk atau layanan yang kamu jual lengkap dengan foto.</p>
                        </div>
                    </div>
                    <div class="guide-step">
                        <div class="guide-step-num">3</div>
                        <div>
                            <strong>Tambah Testimoni</strong>
                            <p>Masukkan testimoni dari pelanggan kamu biar makin dipercaya.</p>
                        </div>
                    </div>
                </div>
            </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
