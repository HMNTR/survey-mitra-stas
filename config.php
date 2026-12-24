<?php
// ====== PENGATURAN: dapat diubah melalui file .env (atau ubah nilai default di bawah) ======
$env = static function (string $key, string $default): string {
    $val = getenv($key);
    return ($val !== false && $val !== '') ? $val : $default;
};

define('INSTITUSI', $env('INSTITUSI', '[Nama perguruan tinggi / unit penyelenggara]'));

// Wajib diganti. Halaman admin terkunci selama masih memakai nilai bawaan ini.
define('ADMIN_PASSWORD', $env('ADMIN_PASSWORD', 'GANTI_PASSWORD_INI'));

// 'sqlite' = tanpa pengaturan apa pun. 'mysql' = isi data koneksi di bawah.
define('DB_JENIS', $env('DB_JENIS', 'sqlite'));
define('DB_HOST', $env('DB_HOST', 'localhost'));
define('DB_NAMA', $env('DB_NAMA', 'kepuasan_mitra'));
define('DB_USER', $env('DB_USER', 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

// Tanda tangan di layar: true = wajib, false = boleh dikosongkan.
$ttdWajibEnv = getenv('TTD_WAJIB');
define('TTD_WAJIB', $ttdWajibEnv === false || $ttdWajibEnv === ''
    ? true
    : filter_var($ttdWajibEnv, FILTER_VALIDATE_BOOLEAN));

// Rekap publik (rekap.php) menyembunyikan skor bila respons kurang dari jumlah ini,
// agar penilaian satu mitra tidak bisa ditebak.
$minResponsEnv = getenv('MIN_RESPONS_PUBLIK');
define('MIN_RESPONS_PUBLIK', ($minResponsEnv !== false && is_numeric($minResponsEnv))
    ? (int) $minResponsEnv
    : 3);

date_default_timezone_set($env('TZ', 'Asia/Jakarta'));

// ====== ISI FORMULIR ======
const JENIS_MITRA = ['Industri/dunia usaha', 'UMKM', 'Instansi pemerintah',
    'Sekolah/lembaga pendidikan', 'Komunitas/kelompok masyarakat', 'Lainnya'];
const JENIS_LAYANAN = ['Pengabdian kepada masyarakat', 'Penelitian/kerja sama riset',
    'Pendampingan ahli', 'Narasumber', 'Lainnya'];
const CARA = ['Luring', 'Daring', 'Gabungan'];
const KESEDIAAN = ['Ya', 'Mungkin', 'Tidak'];
const SKALA = ['4' => 'Sangat Baik', '3' => 'Baik', '2' => 'Cukup', '1' => 'Kurang', 'TB' => 'Tidak berlaku'];

// Nomor butir dipakai sebagai kunci di database. Jangan diubah setelah ada data masuk.
const BUTIR = [
    'Keandalan' => [
        1 => 'Kesesuaian kegiatan dengan kebutuhan mitra',
        2 => 'Kesesuaian pelaksanaan dengan rencana atau kesepakatan',
        3 => 'Ketepatan waktu pelaksanaan dan penyelesaian'],
    'Daya tanggap' => [
        4 => 'Kecepatan menanggapi pertanyaan atau permintaan mitra',
        5 => 'Kemudahan menghubungi dan berkoordinasi dengan tim'],
    'Kompetensi dan jaminan' => [
        6 => 'Penguasaan materi atau bidang keahlian',
        7 => 'Kejelasan penyampaian materi, hasil, atau rekomendasi',
        8 => 'Etika, profesionalisme, dan penjagaan kerahasiaan data mitra'],
    'Empati' => [
        9 => 'Kepedulian terhadap kondisi dan masalah mitra',
        10 => 'Pelibatan mitra dalam diskusi dan pengambilan keputusan'],
    'Sarana dan bukti fisik' => [
        11 => 'Kualitas materi, alat, atau fasilitas pendukung',
        12 => 'Kelengkapan dokumen, laporan, atau luaran kegiatan'],
    'Hasil dan manfaat' => [
        13 => 'Peningkatan pengetahuan atau keterampilan mitra',
        14 => 'Kemudahan menerapkan hasil atau solusi yang diberikan',
        15 => 'Manfaat nyata bagi usaha, instansi, atau masyarakat'],
    'Penilaian umum' => [
        16 => 'Kepuasan terhadap layanan secara keseluruhan'],
];
