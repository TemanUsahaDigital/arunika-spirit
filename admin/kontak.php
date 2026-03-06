<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fields = ['nama_usaha', 'whatsapp', 'email', 'alamat', 'jam_buka', 'instagram', 'facebook', 'tiktok', 'deskripsi'];
    foreach ($fields as $f) {
        set_pengaturan($db, $f, trim($_POST[$f] ?? ''));
    }
    flash('success', 'Pengaturan berhasil disimpan.');
    header('Location: index.php?page=kontak');
    exit;
}

$nama_usaha = get_pengaturan($db, 'nama_usaha');
$page_title = 'Kontak & Sosmed';
$current_page = 'kontak';
include __DIR__ . '/includes/header.php';
?>
            <div class="page-header">
                <h1>Kontak & Sosial Media</h1>
            </div>

            <?php $msg = flash('success'); if ($msg) : ?>
                <div class="alert alert-success"><?php echo h($msg); ?></div>
            <?php endif; ?>

            <div class="card">
                <form method="POST" action="index.php?page=kontak">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

                    <h3 class="form-section-title">Informasi Usaha</h3>
                    <div class="form-group">
                        <label for="nama_usaha">Nama Usaha</label>
                        <input type="text" id="nama_usaha" name="nama_usaha" value="<?php echo h(get_pengaturan($db, 'nama_usaha')); ?>" placeholder="Contoh: Warung Sate Pak Budi">
                    </div>
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi Singkat</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi singkat usaha kamu"><?php echo h(get_pengaturan($db, 'deskripsi')); ?></textarea>
                    </div>

                    <h3 class="form-section-title">Kontak</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="whatsapp">Nomor WhatsApp</label>
                            <input type="text" id="whatsapp" name="whatsapp" value="<?php echo h(get_pengaturan($db, 'whatsapp')); ?>" placeholder="6281318438237">
                            <small class="form-hint">Pakai kode negara tanpa + (contoh: 6281318438237)</small>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo h(get_pengaturan($db, 'email')); ?>" placeholder="contoh@email.com">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <input type="text" id="alamat" name="alamat" value="<?php echo h(get_pengaturan($db, 'alamat')); ?>" placeholder="Jl. Contoh No. 123, Bandung">
                        </div>
                        <div class="form-group">
                            <label for="jam_buka">Jam Buka</label>
                            <input type="text" id="jam_buka" name="jam_buka" value="<?php echo h(get_pengaturan($db, 'jam_buka')); ?>" placeholder="Senin - Sabtu, 08:00 - 17:00">
                        </div>
                    </div>

                    <h3 class="form-section-title">Sosial Media</h3>
                    <div class="form-group">
                        <label for="instagram">Instagram</label>
                        <input type="url" id="instagram" name="instagram" value="<?php echo h(get_pengaturan($db, 'instagram')); ?>" placeholder="https://instagram.com/usahakamu">
                    </div>
                    <div class="form-group">
                        <label for="facebook">Facebook</label>
                        <input type="url" id="facebook" name="facebook" value="<?php echo h(get_pengaturan($db, 'facebook')); ?>" placeholder="https://facebook.com/usahakamu">
                    </div>
                    <div class="form-group">
                        <label for="tiktok">TikTok</label>
                        <input type="url" id="tiktok" name="tiktok" value="<?php echo h(get_pengaturan($db, 'tiktok')); ?>" placeholder="https://tiktok.com/@usahakamu">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
