<?php
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($action === 'delete' && $id) {
        $stmt = $db->prepare("SELECT foto FROM produk WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['foto'] && file_exists(DATA_PATH . '/' . $row['foto'])) {
            unlink(DATA_PATH . '/' . $row['foto']);
        }
        $db->prepare("DELETE FROM produk WHERE id = ?")->execute([$id]);
        flash('success', 'Produk berhasil dihapus.');
        header('Location: index.php?page=produk');
        exit;
    }

    $nama = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = trim($_POST['harga'] ?? '');
    $kategori = trim($_POST['kategori'] ?? 'tshirt');
    $urutan = intval($_POST['urutan'] ?? 0);
    $aktif = isset($_POST['aktif']) ? 1 : 0;
    $foto_path = $_POST['foto_lama'] ?? '';

    if (!empty($_FILES['foto']['name'])) {
        $result = upload_foto($_FILES['foto']);
        if (isset($result['error'])) {
            flash('error', $result['error']);
        } else {
            if ($foto_path && file_exists(DATA_PATH . '/' . $foto_path)) {
                unlink(DATA_PATH . '/' . $foto_path);
            }
            $foto_path = $result['success'];
        }
    }

    if ($nama === '') {
        flash('error', 'Nama produk wajib diisi.');
    } else {
        if ($action === 'edit' && $id) {
            $stmt = $db->prepare("UPDATE produk SET nama=?, deskripsi=?, harga=?, kategori=?, foto=?, urutan=?, aktif=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
            $stmt->execute([$nama, $deskripsi, $harga, $kategori, $foto_path, $urutan, $aktif, $id]);
            flash('success', 'Produk berhasil diupdate.');
        } else {
            $stmt = $db->prepare("INSERT INTO produk (nama, deskripsi, harga, kategori, foto, urutan, aktif) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $deskripsi, $harga, $kategori, $foto_path, $urutan, $aktif]);
            flash('success', 'Produk berhasil ditambahkan.');
        }
        header('Location: index.php?page=produk');
        exit;
    }
}

$produk_edit = null;
if (($action === 'edit' || $action === 'tambah') && $id && $action === 'edit') {
    $stmt = $db->prepare("SELECT * FROM produk WHERE id = ?");
    $stmt->execute([$id]);
    $produk_edit = $stmt->fetch();
}

$nama_usaha = get_pengaturan($db, 'nama_usaha');
$produk_list = $db->query("SELECT * FROM produk ORDER BY urutan ASC, id DESC")->fetchAll();
$page_title = ($action === 'edit') ? 'Edit Produk' : (($action === 'tambah') ? 'Tambah Produk' : 'Produk');
$current_page = 'produk';
include __DIR__ . '/includes/header.php';
?>
            <div class="page-header">
                <h1><?php echo ($action === 'edit') ? 'Edit Produk' : (($action === 'tambah') ? 'Tambah Produk' : 'Kelola Produk'); ?></h1>
                <?php if ($action === 'list') : ?>
                    <a href="index.php?page=produk&action=tambah" class="btn btn-primary">+ Tambah Produk</a>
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
                <form method="POST" action="index.php?page=produk&action=<?php echo $action; ?><?php echo $id ? '&id='.$id : ''; ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="foto_lama" value="<?php echo h($produk_edit['foto'] ?? ''); ?>">
                    <div class="form-group">
                        <label for="nama">Nama Produk *</label>
                        <input type="text" id="nama" name="nama" required value="<?php echo h($produk_edit['nama'] ?? ''); ?>" placeholder="Contoh: Nasi Goreng Spesial">
                    </div>
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi singkat produk"><?php echo h($produk_edit['deskripsi'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="harga">Harga</label>
                            <input type="text" id="harga" name="harga" value="<?php echo h($produk_edit['harga'] ?? ''); ?>" placeholder="Contoh: Rp25.000">
                        </div>
                        <div class="form-group">
                            <label for="kategori">Kategori</label>
                            <select id="kategori" name="kategori">
                                <option value="tshirt" <?php echo ($produk_edit['kategori'] ?? 'tshirt') === 'tshirt' ? 'selected' : ''; ?>>T-Shirt</option>
                                <option value="longsleeve" <?php echo ($produk_edit['kategori'] ?? '') === 'longsleeve' ? 'selected' : ''; ?>>Long Sleeve</option>
                                <option value="accessories" <?php echo ($produk_edit['kategori'] ?? '') === 'accessories' ? 'selected' : ''; ?>>Accessories</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="urutan">Urutan</label>
                        <input type="number" id="urutan" name="urutan" value="<?php echo h($produk_edit['urutan'] ?? '0'); ?>" min="0">
                    </div>
                    <div class="form-group">
                        <label for="foto">Foto Produk (maks. 2MB)</label>
                        <?php if (!empty($produk_edit['foto'])) : ?>
                            <div class="current-foto">
                                <img src="data/<?php echo h($produk_edit['foto']); ?>" alt="Foto saat ini">
                            </div>
                        <?php endif; ?>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="aktif" <?php echo ($produk_edit === null || ($produk_edit['aktif'] ?? 1)) ? 'checked' : ''; ?>>
                            Tampilkan di website
                        </label>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="index.php?page=produk" class="btn btn-outline">Batal</a>
                    </div>
                </form>
            </div>
            <?php else : ?>
                <?php if (empty($produk_list)) : ?>
                    <div class="empty-state">
                        <p>Belum ada produk. Klik tombol "+ Tambah Produk" untuk mulai.</p>
                    </div>
                <?php else : ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Foto</th>
                                    <th>Nama</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produk_list as $p) : ?>
                                <tr>
                                    <td>
                                        <?php if ($p['foto']) : ?>
                                            <img src="data/<?php echo h($p['foto']); ?>" alt="" class="table-thumb">
                                        <?php else : ?>
                                            <div class="table-thumb-empty">-</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo h($p['nama']); ?></strong></td>
                                    <td><?php echo h(ucfirst($p['kategori'] ?? 'tshirt')); ?></td>
                                    <td><?php echo h($p['harga']); ?></td>
                                    <td><span class="badge <?php echo $p['aktif'] ? 'badge-green' : 'badge-gray'; ?>"><?php echo $p['aktif'] ? 'Aktif' : 'Nonaktif'; ?></span></td>
                                    <td class="actions">
                                        <a href="index.php?page=produk&action=edit&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" action="index.php?page=produk&action=delete&id=<?php echo $p['id']; ?>" style="display:inline" onsubmit="return confirm('Yakin hapus produk ini?')">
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
