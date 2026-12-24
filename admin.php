<?php
require __DIR__ . '/db.php';
mulai_sesi();
header('Cache-Control: no-store');

$terkunci = ADMIN_PASSWORD === 'GANTI_PASSWORD_INI' || ADMIN_PASSWORD === '';
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && token_sah()) {
    if (isset($_POST['keluar'])) {
        unset($_SESSION['admin']);
    } elseif (!$terkunci && is_string($_POST['password'] ?? null) && hash_equals(ADMIN_PASSWORD, $_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
    } else {
        sleep(1); // memperlambat percobaan tebak password
        $galat = 'Password salah.';
    }
    if (!$galat) { header('Location: admin.php'); exit; }
}

if ($terkunci || empty($_SESSION['admin'])) {
    kepala('Admin'); ?>
<section class="tengah"><h1>Admin Kepuasan Mitra</h1>
<?php if ($terkunci): ?><p class="peringatan">Halaman admin terkunci. Ganti <code>ADMIN_PASSWORD</code> di <code>config.php</code> terlebih dahulu.</p>
<?php else: ?><form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<label class="baris"><span>Password</span><input type="password" name="password" required autofocus>
<?php if ($galat): ?><span class="salah"><?= e($galat) ?></span><?php endif ?></label>
<button>Masuk</button></form><?php endif ?></section>
<?php kaki(); exit;
}

$db = db();
$layanan = in_array($_GET['layanan'] ?? '', JENIS_LAYANAN, true) ? $_GET['layanan'] : '';
$syarat = $layanan ? ' WHERE r.jenis_layanan = ?' : '';
$param = $layanan ? [$layanan] : [];

// ----- Unduh CSV (bisa dibuka di Excel) -----
if (isset($_GET['csv'])) {
    $skor = [];
    foreach (ambil("SELECT n.* FROM nilai n JOIN respons r ON r.id = n.respons_id$syarat", $param) as $n)
        $skor[$n['respons_id']][$n['butir']] = $n['nilai'] ?? 'TB';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kepuasan-mitra.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    $judul = ['ID', 'Waktu', ...array_column(KOLOM, 0)];
    foreach (BUTIR as $butir) foreach ($butir as $no => $t) $judul[] = "$no. $t";
    fputcsv($f, $judul, ';', '"', '');
    foreach (ambil("SELECT r.* FROM respons r$syarat ORDER BY r.id", $param) as $r) {
        // Tanda kutip di depan mencegah isian dibaca Excel sebagai rumus.
        $baris = array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v, array_values($r));
        foreach (BUTIR as $butir) foreach ($butir as $no => $_) $baris[] = $skor[$r['id']][$no] ?? '';
        fputcsv($f, $baris, ';', '"', '');
    }
    exit;
}

// ----- Detail satu respons -----
if (isset($_GET['id'])) {
    $r = ambil('SELECT * FROM respons WHERE id = ?', [(int)$_GET['id']])[0] ?? null;
    kepala('Detail respons');
    echo '<div class="atas layar"><a href="admin.php">&larr; Kembali ke rekap</a><button class="kecil" onclick="print()">Cetak / simpan PDF</button></div>';
    if (!$r) { echo '<p>Respons tidak ditemukan.</p>'; kaki(); exit; }
    $n = array_column(ambil('SELECT butir, nilai FROM nilai WHERE respons_id = ?', [$r['id']]), 'nilai', 'butir');
    $ttd = ambil('SELECT gambar FROM tanda_tangan WHERE respons_id = ?', [$r['id']])[0]['gambar'] ?? '';
    echo '<header class="cetak"><p class="unit">' . e(INSTITUSI) . '</p><strong>Formulir Kepuasan Mitra Industri dan Masyarakat</strong></header>';
    echo '<section><h1>' . e($r['instansi']) . '</h1><p>Dikirim ' . e($r['waktu']) . '</p><table>';
    foreach (KOLOM as $k => $v) echo '<tr><th>' . e($v[0]) . '</th><td>' . nl2br(e($r[$k] !== '' ? $r[$k] : '-')) . '</td></tr>';
    echo '</table></section><section><h2>Penilaian</h2><table>';
    foreach (BUTIR as $butir) foreach ($butir as $no => $t)
        echo '<tr><td>' . $no . '. ' . e($t) . '</td><td class="angka">' . (isset($n[$no]) ? $n[$no] . ' ' . SKALA[$n[$no]] : 'Tidak berlaku') . '</td></tr>';
    echo '</table></section><section class="utuh"><h2>Pernyataan dan Tanda Tangan</h2>
        <p>Penilaian ini saya isi berdasarkan pengalaman menerima layanan tersebut.</p>';
    echo $ttd !== '' ? '<img class="gambar-ttd" alt="Tanda tangan" src="' . e($ttd) . '">' : '<p>(Tidak ada tanda tangan)</p>';
    echo '<p><strong>' . e($r['nama']) . '</strong><br>' . e($r['jabatan']) . ', ' . e($r['instansi']) . '<br>' . e($r['waktu']) . '</p></section>';
    kaki(); exit;
}

// ----- Rekap -----
$jumlah = ambil("SELECT COUNT(*) j FROM respons r$syarat", $param)[0]['j'];
$rata = ambil("SELECT AVG(n.nilai * 1.0) a FROM nilai n JOIN respons r ON r.id = n.respons_id$syarat", $param)[0]['a'];
$perButir = array_column(ambil("SELECT n.butir, AVG(n.nilai * 1.0) a, COUNT(n.nilai) j FROM nilai n
    JOIN respons r ON r.id = n.respons_id$syarat GROUP BY n.butir", $param), null, 'butir');
$perLayanan = ambil('SELECT r.jenis_layanan l, COUNT(DISTINCT r.id) j, AVG(n.nilai * 1.0) a FROM respons r
    JOIN nilai n ON n.respons_id = r.id GROUP BY r.jenis_layanan ORDER BY r.jenis_layanan', []);
$respons = ambil("SELECT r.id, r.waktu, r.instansi, r.jenis_layanan, r.kegiatan,
    (SELECT AVG(n.nilai * 1.0) FROM nilai n WHERE n.respons_id = r.id) a FROM respons r$syarat ORDER BY r.id DESC", $param);

kepala('Rekap Kepuasan Mitra'); ?>
<div class="atas"><h1>Rekap Kepuasan Mitra</h1>
<form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><button name="keluar" value="1" class="kecil">Keluar</button></form></div>
<form class="saring"><label>Jenis layanan
<select name="layanan" onchange="this.form.submit()"><option value="">Semua layanan</option>
<?php foreach (JENIS_LAYANAN as $l): ?><option<?= $l === $layanan ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></label>
<noscript><button class="kecil">Tampilkan</button></noscript>
<a href="kelola.php">Kelola data</a>
<a href="rekap.php">Rekap publik</a>
<a href="?<?= e(http_build_query(['csv' => 1, 'layanan' => $layanan])) ?>">Unduh CSV</a></form>

<div class="kartu"><div><strong><?= $jumlah ?></strong>respons</div>
<div><strong><?= angka($rata) ?></strong>rata-rata (skala 4)</div>
<div><strong><?= persen($rata) ?></strong>indeks kepuasan</div></div>
<p class="catatan">Indeks = rata-rata &divide; 4 &times; 100%. Jawaban "Tidak berlaku" tidak dihitung.</p>

<section><h2>Per jenis layanan</h2><div class="gulir"><table><tr><th>Layanan</th><th class="angka">Respons</th><th class="angka">Rata-rata</th><th class="angka">Indeks</th></tr>
<?php foreach ($perLayanan as $p): ?><tr><td><?= e($p['l']) ?></td><td class="angka"><?= $p['j'] ?></td><td class="angka"><?= angka($p['a']) ?></td><td class="angka"><?= persen($p['a']) ?></td></tr><?php endforeach ?>
</table></div></section>

<section><h2>Per pernyataan<?= $layanan ? ': ' . e($layanan) : '' ?></h2><div class="gulir"><table><tr><th>Pernyataan</th><th class="angka">Dinilai</th><th class="angka">Rata-rata</th><th class="angka">Indeks</th></tr>
<?php foreach (BUTIR as $aspek => $butir): ?><tr class="aspek"><td colspan="4"><?= e($aspek) ?></td></tr>
<?php foreach ($butir as $no => $t): $p = $perButir[$no] ?? ['a' => null, 'j' => 0]; ?><tr><td><?= $no ?>. <?= e($t) ?></td><td class="angka"><?= $p['j'] ?></td><td class="angka"><?= angka($p['a']) ?></td><td class="angka"><?= persen($p['a']) ?></td></tr>
<?php endforeach; endforeach ?></table></div></section>

<section><h2>Daftar respons</h2><div class="gulir"><table><tr><th>Waktu</th><th>Mitra</th><th>Layanan</th><th>Kegiatan</th><th class="angka">Rata-rata</th></tr>
<?php foreach ($respons as $r): ?><tr><td><?= e(substr($r['waktu'], 0, 10)) ?></td><td><a href="?id=<?= $r['id'] ?>"><?= e($r['instansi']) ?></a></td><td><?= e($r['jenis_layanan']) ?></td><td><?= e($r['kegiatan']) ?></td><td class="angka"><?= angka($r['a']) ?></td></tr><?php endforeach ?>
<?php if (!$respons): ?><tr><td colspan="5">Belum ada respons.</td></tr><?php endif ?></table></div></section>
<?php kaki();
