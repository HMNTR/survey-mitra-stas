<?php
require_once __DIR__ . '/config.php';

// Kolom tabel respons selain id dan waktu: nama => [label, wajib, panjang maksimal]
const KOLOM = [
    'instansi'        => ['Nama instansi/kelompok mitra', true, 200],
    'jenis_mitra'     => ['Jenis mitra', true, 100],
    'nama'            => ['Nama pengisi', true, 150],
    'jabatan'         => ['Jabatan/peran', true, 150],
    'kontak'          => ['No. telepon/email', false, 150],
    'jenis_layanan'   => ['Jenis layanan', true, 100],
    'kegiatan'        => ['Judul/nama kegiatan', true, 250],
    'pelaksana'       => ['Nama ketua tim/ahli/narasumber', true, 200],
    'tgl_mulai'       => ['Tanggal mulai kegiatan', true, 10],
    'tgl_selesai'     => ['Tanggal selesai kegiatan', false, 10],
    'cara'            => ['Cara pelaksanaan', true, 20],
    'tempat'          => ['Tempat pelaksanaan', false, 200],
    'manfaat'         => ['Manfaat utama yang dirasakan', false, 2000],
    'perbaikan'       => ['Hal yang perlu diperbaiki', false, 2000],
    'kebutuhan'       => ['Kebutuhan atau topik untuk kegiatan berikutnya', false, 2000],
    'kerja_sama'      => ['Bersedia bekerja sama kembali?', true, 10],
    'rekomendasi'     => ['Bersedia merekomendasikan layanan ini?', true, 10],
    'alasan'          => ['Alasan jika menjawab "Tidak"', false, 2000],
];

function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $opsi = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if (DB_JENIS === 'mysql') {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAMA . ';charset=utf8mb4', DB_USER, DB_PASS, $opsi);
        $id = 'INT AUTO_INCREMENT PRIMARY KEY';
    } else {
        $pdo = new PDO('sqlite:' . __DIR__ . '/data/kepuasan.sqlite', null, null, $opsi);
        $id = 'INTEGER PRIMARY KEY AUTOINCREMENT';
    }
    // Tabel dibuat otomatis saat pertama kali dijalankan.
    $kolom = '';
    foreach (KOLOM as $k => $v) {
        $kolom .= ", $k " . ($v[2] > 250 ? 'TEXT' : "VARCHAR($v[2])");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS respons (id $id, waktu DATETIME NOT NULL $kolom)");
    // nilai: 1-4, atau NULL bila mitra memilih "Tidak berlaku"
    $pdo->exec('CREATE TABLE IF NOT EXISTS nilai (respons_id INT NOT NULL, butir INT NOT NULL, nilai INT NULL,
        PRIMARY KEY (respons_id, butir))');
    // gambar: tanda tangan PNG dalam bentuk data URL
    $pdo->exec('CREATE TABLE IF NOT EXISTS tanda_tangan (respons_id INT NOT NULL PRIMARY KEY, gambar MEDIUMTEXT NOT NULL)');
    return $pdo;
}

function ttd_sah(string $v): bool {
    $awal = 'data:image/png;base64,';
    if (strlen($v) > 400000 || strncmp($v, $awal, strlen($awal)) !== 0) return false;
    $biner = base64_decode(substr($v, strlen($awal)), true);
    $info = $biner === false ? false : @getimagesizefromstring($biner);
    return $info && $info[2] === IMAGETYPE_PNG && $info[0] === 600 && $info[1] === 260;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function ambil(string $sql, array $p): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function angka($v, int $d = 2): string { return $v === null ? '-' : number_format((float)$v, $d, ',', '.'); }
function persen($v): string { return $v === null ? '-' : angka($v / 4 * 100, 1) . '%'; }

function mulai_sesi(): void {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true,
        'cookie_secure' => $isHttps]);
    $_SESSION['token'] ??= bin2hex(random_bytes(32));
}

function token_sah(): bool {
    return is_string($_POST['token'] ?? null) && hash_equals($_SESSION['token'], $_POST['token']);
}

function kepala(string $judul): void { ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?></title><link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"></head><body><main>
<?php }

function kaki(): void { echo '</main></body></html>'; }
