<?php
$session_path = __DIR__ . '/data/sessions';
if (!is_dir($session_path)) mkdir($session_path, 0700, true);
session_save_path($session_path);
session_start();

define('ADMIN_PATH', __DIR__);
define('DATA_PATH', ADMIN_PATH . '/data');

if (!is_dir(DATA_PATH)) {
    mkdir(DATA_PATH, 0755, true);
}

$db = new PDO('sqlite:' . DATA_PATH . '/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA journal_mode=WAL');
$db->exec('PRAGMA foreign_keys=ON');

$db->exec("CREATE TABLE IF NOT EXISTS admin_users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    nama TEXT NOT NULL,
    must_change_password INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$cols = $db->query("PRAGMA table_info(admin_users)")->fetchAll();
$has_mcp = false;
foreach ($cols as $c) { if ($c['name'] === 'must_change_password') $has_mcp = true; }
if (!$has_mcp) {
    $db->exec("ALTER TABLE admin_users ADD COLUMN must_change_password INTEGER DEFAULT 0");
    $db->exec("UPDATE admin_users SET must_change_password = 1 WHERE username = 'admin'");
}

$db->exec("CREATE TABLE IF NOT EXISTS produk (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    deskripsi TEXT,
    harga TEXT,
    kategori TEXT DEFAULT 'tshirt',
    foto TEXT,
    urutan INTEGER DEFAULT 0,
    aktif INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$cols_p = $db->query("PRAGMA table_info(produk)")->fetchAll();
$has_kategori = false;
foreach ($cols_p as $c) { if ($c['name'] === 'kategori') $has_kategori = true; }
if (!$has_kategori) {
    $db->exec("ALTER TABLE produk ADD COLUMN kategori TEXT DEFAULT 'tshirt'");
}

$db->exec("CREATE TABLE IF NOT EXISTS testimoni (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    jabatan TEXT,
    teks TEXT NOT NULL,
    inisial TEXT,
    bintang INTEGER DEFAULT 5,
    aktif INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$db->exec("CREATE TABLE IF NOT EXISTS pengaturan (
    kunci TEXT PRIMARY KEY,
    nilai TEXT
)");

$count = $db->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
if ($count == 0) {
    $db->prepare("INSERT INTO admin_users (username, password, nama, must_change_password) VALUES (?, ?, ?, 1)")
       ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator']);

    $defaults = [
        'nama_usaha'  => 'Arunika Spirit',
        'whatsapp'    => '6281313483919',
        'email'       => 'arunikaspirit@gmail.com',
        'alamat'      => 'Kota Bandung, Indonesia',
        'jam_buka'    => 'Senin - Sabtu, 09:00 - 18:00',
        'instagram'   => 'https://instagram.com/arunika.spirit',
        'facebook'    => '',
        'tiktok'      => 'https://tiktok.com/@arunika.spirit',
        'deskripsi'   => 'Koleksi fashion terinspirasi dari budaya Hindu',
    ];
    $stmt = $db->prepare("INSERT OR IGNORE INTO pengaturan (kunci, nilai) VALUES (?, ?)");
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    $produk_data = [
        ['AUM', 'T-shirt dengan desain AUM terinspirasi budaya Hindu', 'Rp 85.000', 'tshirt', 1],
        ['ARUNIKA', 'T-shirt signature Arunika Spirit', 'Rp 85.000', 'tshirt', 2],
        ['RATU BATARA', 'T-shirt premium dengan desain Ratu Batara', 'Rp 105.000', 'tshirt', 3],
        ['TAT TWAM ASI', 'T-shirt dengan filosofi Tat Twam Asi', 'Rp 85.000', 'tshirt', 4],
        ['AUM BLACK', 'T-shirt AUM edisi hitam', 'Rp 85.000', 'tshirt', 5],
        ['KARMA', 'Long sleeve dengan desain Karma', 'Rp 150.000', 'longsleeve', 6],
        ['DHARMA', 'Long sleeve dengan desain Dharma', 'Rp 150.000', 'longsleeve', 7],
        ['SPIRIT TOTE BAG', 'Tote bag eksklusif Arunika Spirit', 'Rp 75.000', 'accessories', 8],
        ['ARUNIKA CAP', 'Topi dengan bordir logo Arunika', 'Rp 65.000', 'accessories', 9],
    ];
    $stmt_p = $db->prepare("INSERT INTO produk (nama, deskripsi, harga, kategori, foto, urutan, aktif) VALUES (?, ?, ?, ?, '', ?, 1)");
    foreach ($produk_data as $p) {
        $stmt_p->execute([$p[0], $p[1], $p[2], $p[3], $p[4]]);
    }

    $testimoni_data = [
        ['Kadek Surya', 'Pelanggan Setia', 'Desainnya keren banget dan bahannya nyaman dipakai seharian. Pasti order lagi!', 'KS', 5],
        ['Putu Ayu', 'Fashion Enthusiast', 'Suka banget sama konsepnya, beda dari brand lain. Uniquely spiritual!', 'PA', 5],
        ['Made Ari', 'Content Creator', 'Kualitas premium dengan harga yang sangat terjangkau. Recommended!', 'MA', 5],
    ];
    $stmt_t = $db->prepare("INSERT INTO testimoni (nama, jabatan, teks, inisial, bintang, aktif) VALUES (?, ?, ?, ?, ?, 1)");
    foreach ($testimoni_data as $t) {
        $stmt_t->execute([$t[0], $t[1], $t[2], $t[3], $t[4]]);
    }
}

function is_logged_in() {
    return !empty($_SESSION['admin_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: index.php?page=login');
        exit;
    }
    $timeout = 30 * 60;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_destroy();
        session_start();
        flash('error', 'Sesi kamu sudah habis. Silakan login kembali.');
        header('Location: index.php?page=login');
        exit;
    }
    $_SESSION['last_activity'] = time();

    if (!empty($_SESSION['must_change_password'])) {
        $current_page = $_GET['page'] ?? '';
        if ($current_page !== 'change-password' && $current_page !== 'logout') {
            header('Location: index.php?page=change-password');
            exit;
        }
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf() {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Token tidak valid. Silakan coba lagi.');
    }
}

function flash($key, $value = null) {
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
    } else {
        $val = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $val;
    }
}

function get_pengaturan($db, $kunci) {
    $stmt = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = ?");
    $stmt->execute([$kunci]);
    $row = $stmt->fetch();
    return $row ? $row['nilai'] : '';
}

function set_pengaturan($db, $kunci, $nilai) {
    $stmt = $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON CONFLICT(kunci) DO UPDATE SET nilai = excluded.nilai");
    $stmt->execute([$kunci, $nilai]);
}

function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function upload_foto($file, $folder = 'uploads') {
    $upload_dir = DATA_PATH . '/' . $folder;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowed)) {
        return ['error' => 'Format file tidak didukung. Gunakan JPG, PNG, atau WebP.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['error' => 'Ukuran file maksimal 2MB.'];
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $upload_dir . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => $folder . '/' . $filename];
    }
    return ['error' => 'Gagal mengupload file.'];
}
