<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
$allowed_origins = ['https://arunikaspirit.com', 'https://temanusahadigital.com', 'http://localhost'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: https://arunikaspirit.com');
}

$endpoint = $_GET['endpoint'] ?? '';

switch ($endpoint) {
    case 'produk':
        $rows = $db->query("SELECT id, nama, deskripsi, harga, kategori, foto FROM produk WHERE aktif = 1 ORDER BY urutan ASC, id DESC")->fetchAll();
        foreach ($rows as &$r) {
            $r['foto_url'] = $r['foto'] ? 'admin/data/' . $r['foto'] : null;
            unset($r['foto']);
        }
        echo json_encode(['data' => $rows]);
        break;

    case 'testimoni':
        $rows = $db->query("SELECT id, nama, jabatan, teks, inisial, bintang FROM testimoni WHERE aktif = 1 ORDER BY id DESC")->fetchAll();
        echo json_encode(['data' => $rows]);
        break;

    case 'kontak':
        $keys = ['nama_usaha', 'whatsapp', 'email', 'alamat', 'jam_buka', 'instagram', 'facebook', 'tiktok', 'deskripsi'];
        $data = [];
        foreach ($keys as $k) {
            $data[$k] = get_pengaturan($db, $k);
        }
        echo json_encode(['data' => $data]);
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint tidak ditemukan.']);
}
