<?php
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $teks = trim($_POST['teks'] ?? '');
    $inisial = strtoupper(trim($_POST['inisial'] ?? ''));
    $bintang = intval($_POST['bintang'] ?? 5);
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    if ($nama === '' || $teks === '') {
        flash('error', 'Nama dan isi testimoni wajib diisi.');
    } else {
        if (!$inisial && $nama) {
            $parts = explode(' ', $nama);
            $inisial = strtoupper(substr($parts[0], 0, 1));
            if (isset($parts[1])) $inisial .= strtoupper(substr($parts[1], 0, 1));
        }

        if ($action === 'edit' && $id) {
            $stmt = $db->prepare("UPDATE testimoni SET nama=?, jabatan=?, teks=?, inisial=?, bintang=?, aktif=? WHERE id=?");
            $stmt->execute([$nama, $jabatan, $teks, $inisial, $bintang, $aktif, $id]);
            flash('success', 'Testimoni berhasil diupdate.');
        } else {
            $stmt = $db->prepare("INSERT INTO testimoni (nama, jabatan, teks, inisial, bintang, aktif) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $jabatan, $teks, $inisial, $bintang, $aktif]);
            flash('success', 'Testimoni berhasil ditambahkan.');
        }
        header('Location: index.php?page=testimoni');
        exit;
    }
}

if ($action === 'delete' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $db->prepare("DELETE FROM testimoni WHERE id = ?")->execute([$id]);
    flash('success', 'Testimoni berhasil dihapus.');
    header('Location: index.php?page=testimoni');
    exit;
}

$testimoni_edit = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM testimoni WHERE id = ?");
    $stmt->execute([$id]);
    $testimoni_edit = $stmt->fetch();
}

$nama_usaha = get_pengaturan($db, 'nama_usaha');
$testimoni_list = $db->query("SELECT * FROM testimoni ORDER BY id DESC")->fetchAll();
$page_title = ($action === 'edit') ? 'Edit Testimoni' : (($action === 'tambah') ? 'Tambah Testimoni' : 'Testimoni');
$current_page = 'testimoni';
include __DIR__ . '/includes/header.php';
?>
            <div class="page-header">
                <h1><?php echo ($action === 'edit') ? 'Edit Testimoni' : (($action === 'tambah') ? 'Tambah Testimoni' : 'Kelola Testimoni'); ?></h1>
                <?php if ($action === 'list') : ?>
                    <a href="index.php?page=testimoni&action=tambah" class="btn btn-primary">+ Tambah Testimoni</a>
                <?php endif; ?>
            </div>

            <?php $msg = flash('success'); if ($msg) : ?>
                <div class="alert alert-success"><?php echo h($msg); ?></div>
            <?php endif; ?>
            <?php $err = flash('error'); if ($err) : ?>
                <div class="alert alert-error"><?php echo h($err); ?></div>
            <?php endif; ?>

            <?php if ($action === 'tambah' || $action === 'edit') : ?>
            <div class="card">
                <form method="POST" action="index.php?page=testimoni&action=<?php echo $action; ?><?php echo $id ? '&id='.$id : ''; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    <div class="form-group">
                        <label for="nama">Nama Pelanggan *</label>
                        <input type="text" id="nama" name="nama" required value="<?php echo h($testimoni_edit['nama'] ?? ''); ?>" placeholder="Contoh: Budi Santoso">
                    </div>
                    <div class="form-group">
                        <label for="jabatan">Jabatan / Keterangan</label>
                        <input type="text" id="jabatan" name="jabatan" value="<?php echo h($testimoni_edit['jabatan'] ?? ''); ?>" placeholder="Contoh: Pelanggan Setia">
                    </div>
                    <div class="form-group">
                        <label for="teks">Isi Testimoni *</label>
                        <textarea id="teks" name="teks" rows="4" required placeholder="Tulis testimoni dari pelanggan..."><?php echo h($testimoni_edit['teks'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="inisial">Inisial (kosongkan = otomatis)</label>
                            <input type="text" id="inisial" name="inisial" value="<?php echo h($testimoni_edit['inisial'] ?? ''); ?>" maxlength="3" placeholder="BS">
                        </div>
                        <div class="form-group">
                            <label for="bintang">Rating</label>
                            <select id="bintang" name="bintang">
                                <?php for ($i = 5; $i >= 1; $i--) : ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($testimoni_edit['bintang'] ?? 5) == $i ? 'selected' : ''; ?>><?php echo str_repeat('&#9733;', $i); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="aktif" <?php echo ($testimoni_edit === null || ($testimoni_edit['aktif'] ?? 1)) ? 'checked' : ''; ?>>
                            Tampilkan di website
                        </label>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="index.php?page=testimoni" class="btn btn-outline">Batal</a>
                    </div>
                </form>
            </div>
            <?php else : ?>
                <?php if (empty($testimoni_list)) : ?>
                    <div class="empty-state">
                        <p>Belum ada testimoni. Klik tombol "+ Tambah Testimoni" untuk mulai.</p>
                    </div>
                <?php else : ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Testimoni</th>
                                    <th>Rating</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($testimoni_list as $t) : ?>
                                <tr>
                                    <td>
                                        <strong><?php echo h($t['nama']); ?></strong>
                                        <?php if ($t['jabatan']) : ?><br><small><?php echo h($t['jabatan']); ?></small><?php endif; ?>
                                    </td>
                                    <td class="td-text"><?php echo h(mb_strimwidth($t['teks'], 0, 80, '...')); ?></td>
                                    <td><?php echo str_repeat('&#9733;', $t['bintang']); ?></td>
                                    <td><span class="badge <?php echo $t['aktif'] ? 'badge-green' : 'badge-gray'; ?>"><?php echo $t['aktif'] ? 'Aktif' : 'Nonaktif'; ?></span></td>
                                    <td class="actions">
                                        <a href="index.php?page=testimoni&action=edit&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" action="index.php?page=testimoni&action=delete&id=<?php echo $t['id']; ?>" style="display:inline" onsubmit="return confirm('Yakin hapus testimoni ini?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
