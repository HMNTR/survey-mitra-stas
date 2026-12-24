<?php
require __DIR__ . '/db.php';
mulai_sesi();

$salah = [];
$isi = [];
$skor = [];
$ttd = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!token_sah()) $salah['umum'] = 'Sesi sudah berakhir. Silakan kirim ulang formulir.';

    foreach (KOLOM as $k => [$label, $wajib, $maks]) {
        $v = $_POST[$k] ?? '';
        $isi[$k] = $v = is_string($v) ? trim($v) : '';
        if ($wajib && $v === '') $salah[$k] = 'Wajib diisi.';
        elseif (preg_match_all('/./us', $v) > $maks) $salah[$k] = "Maksimal $maks karakter.";
        elseif (!preg_match('//u', $v)) $salah[$k] = 'Teks tidak valid.';
    }
    $daftar = ['jenis_mitra' => JENIS_MITRA, 'jenis_layanan' => JENIS_LAYANAN, 'cara' => CARA,
        'kerja_sama' => KESEDIAAN, 'rekomendasi' => KESEDIAAN];
    foreach ($daftar as $k => $opsi) {
        if ($isi[$k] !== '' && !in_array($isi[$k], $opsi, true)) $salah[$k] = 'Pilihan tidak valid.';
    }
    foreach (['tgl_mulai', 'tgl_selesai'] as $k) {
        $d = DateTime::createFromFormat('!Y-m-d', $isi[$k]);
        if ($isi[$k] !== '' && (!$d || $d->format('Y-m-d') !== $isi[$k])) $salah[$k] = 'Tanggal tidak valid.';
    }
    if (!isset($salah['tgl_mulai']) && !isset($salah['tgl_selesai'])
        && $isi['tgl_selesai'] !== '' && $isi['tgl_selesai'] < $isi['tgl_mulai']) {
        $salah['tgl_selesai'] = 'Tidak boleh sebelum tanggal mulai.';
    }
    foreach (BUTIR as $butir) foreach ($butir as $no => $_) {
        $v = $_POST['nilai'][$no] ?? '';
        if (is_string($v) && isset(SKALA[$v])) $skor[$no] = $v;
        else $salah["n$no"] = 'Pilih salah satu.';
    }
    if (($_POST['setuju'] ?? '') !== '1') $salah['setuju'] = 'Mohon centang pernyataan ini.';

    $ttd = is_string($_POST['ttd'] ?? null) ? $_POST['ttd'] : '';
    if ($ttd === '') {
        if (TTD_WAJIB) $salah['ttd'] = 'Mohon bubuhkan tanda tangan.';
    } elseif (!ttd_sah($ttd)) {
        $salah['ttd'] = 'Tanda tangan tidak terbaca. Silakan ulangi.';
        $ttd = '';
    }

    if (!$salah) {
        $db = db();
        $db->beginTransaction();
        $nama = array_keys(KOLOM);
        $db->prepare('INSERT INTO respons (waktu, ' . implode(', ', $nama) . ') VALUES (?' . str_repeat(', ?', count($nama)) . ')')
            ->execute([date('Y-m-d H:i:s'), ...array_values($isi)]);
        $id = $db->lastInsertId();
        $st = $db->prepare('INSERT INTO nilai (respons_id, butir, nilai) VALUES (?, ?, ?)');
        foreach ($skor as $no => $v) $st->execute([$id, $no, $v == 'TB' ? null : (int)$v]);
        if ($ttd !== '') $db->prepare('INSERT INTO tanda_tangan (respons_id, gambar) VALUES (?, ?)')->execute([$id, $ttd]);
        $db->commit();
        $_SESSION['token'] = bin2hex(random_bytes(32)); // mencegah kiriman ganda
        header('Location: index.php?terkirim=1');
        exit;
    }
}

function pesan(string $k): void {
    global $salah;
    if (isset($salah[$k])) echo '<span class="salah">' . e($salah[$k]) . '</span>';
}
function teks(string $k, string $tipe = 'text'): void {
    global $isi;
    [$label, $wajib, $maks] = KOLOM[$k];
    echo '<label class="baris"><span>' . e($label) . ($wajib ? ' <b>*</b>' : '') . '</span>';
    if ($maks > 250) echo "<textarea name=\"$k\" rows=\"3\" maxlength=\"$maks\">" . e($isi[$k] ?? '') . '</textarea>';
    else echo "<input type=\"$tipe\" name=\"$k\" maxlength=\"$maks\" value=\"" . e($isi[$k] ?? '') . '"' . ($wajib ? ' required' : '') . '>';
    pesan($k);
    echo '</label>';
}
function pilih(string $k, array $opsi): void {
    global $isi;
    echo '<fieldset class="baris"><legend>' . e(KOLOM[$k][0]) . ' <b>*</b></legend><div class="opsi">';
    foreach ($opsi as $o) echo "<label><input type=\"radio\" name=\"$k\" value=\"" . e($o) . '" required'
        . (($isi[$k] ?? '') === $o ? ' checked' : '') . '><span>' . e($o) . '</span></label>';
    echo '</div>';
    pesan($k);
    echo '</fieldset>';
}

kepala('Formulir Kepuasan Mitra');
if (isset($_GET['terkirim'])) { ?>
<section class="tengah"><h1>Penilaian terkirim</h1>
<p>Terima kasih atas penilaian dan kerja sama Bapak/Ibu.</p>
<p><a href="index.php">Isi formulir untuk kegiatan lain</a></p></section>
<?php kaki(); exit; } ?>

<div class="logo">
<?php foreach (['logo-stasrg.png' => 'STAS-RG', 'logo-telkom-university.png' => 'Telkom University'] as $berkas => $nama):
    if (is_file(__DIR__ . '/' . $berkas)): ?><img src="<?= $berkas ?>?v=<?= filemtime(__DIR__ . '/' . $berkas) ?>" alt="<?= $nama ?>">
<?php endif; endforeach ?></div>
<header><p class="unit"><?= e(INSTITUSI) ?></p>
<h1>Formulir Kepuasan Mitra Industri dan Masyarakat</h1>
<p>Bapak/Ibu mitra yang terhormat, mohon kesediaannya menilai layanan yang telah kami berikan. Jawaban digunakan
untuk evaluasi dan peningkatan mutu layanan. Pengisian memerlukan waktu sekitar 5 menit.</p>
<p>Isi satu formulir untuk satu kegiatan. Tanda <b>*</b> wajib diisi.</p></header>

<?php if ($salah): ?><p class="peringatan" role="alert"><?= e($salah['umum'] ?? 'Formulir belum terkirim. Periksa isian yang ditandai merah.') ?></p><?php endif ?>

<form method="post" action="index.php">
<input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">

<section><h2>A. Identitas Mitra</h2>
<?php teks('instansi'); pilih('jenis_mitra', JENIS_MITRA); teks('nama'); teks('jabatan'); teks('kontak'); ?>
</section>

<section><h2>B. Layanan yang Diterima</h2>
<?php pilih('jenis_layanan', JENIS_LAYANAN); teks('kegiatan'); teks('pelaksana');
teks('tgl_mulai', 'date'); teks('tgl_selesai', 'date'); pilih('cara', CARA); teks('tempat'); ?>
</section>

<section><h2>C. Penilaian Kepuasan</h2>
<p>Pilih "Tidak berlaku" jika pernyataan tidak sesuai dengan layanan yang diterima.</p>
<?php foreach (BUTIR as $aspek => $butir): ?><h3><?= e($aspek) ?></h3>
<?php foreach ($butir as $no => $t): ?>
<fieldset class="baris"><legend><?= $no ?>. <?= e($t) ?> <b>*</b></legend><div class="opsi skala">
<?php foreach (SKALA as $v => $l): ?><label><input type="radio" name="nilai[<?= $no ?>]" value="<?= $v ?>" required<?= (string)($skor[$no] ?? '') === (string)$v ? ' checked' : '' ?>><span><?= e($l) ?></span></label>
<?php endforeach ?></div><?php pesan("n$no") ?></fieldset>
<?php endforeach; endforeach ?>
</section>

<section><h2>D. Umpan Balik dan Tindak Lanjut</h2>
<?php teks('manfaat'); teks('perbaikan'); teks('kebutuhan');
pilih('kerja_sama', KESEDIAAN); pilih('rekomendasi', KESEDIAAN); teks('alasan'); ?>
</section>

<section><h2>E. Pernyataan dan Tanda Tangan</h2>
<label class="centang"><input type="checkbox" name="setuju" value="1" required<?= isset($_POST['setuju']) ? ' checked' : '' ?>>
<span>Penilaian ini saya isi berdasarkan pengalaman menerima layanan tersebut.</span></label>
<?php pesan('setuju') ?>
<div class="ttd"><div class="atas"><strong id="label-ttd">Tanda tangan<?= TTD_WAJIB ? ' <b>*</b>' : '' ?></strong>
<button type="button" id="hapus-ttd" class="polos">Hapus dan ulangi</button></div>
<canvas id="kanvas-ttd" width="600" height="260" role="img" aria-labelledby="label-ttd" data-wajib="<?= TTD_WAJIB ? 1 : 0 ?>"></canvas>
<p class="catatan">Goreskan dengan jari atau mouse di dalam kotak.</p>
<input type="hidden" name="ttd" id="ttd" value="<?= e($ttd) ?>">
<span class="salah" id="galat-ttd" role="alert"><?= e($salah['ttd'] ?? '') ?></span>
<noscript><span class="salah">Aktifkan JavaScript di browser untuk menandatangani.</span></noscript></div>
<button>Kirim penilaian</button></section>
</form>
<script src="ttd.js"></script>
<?php kaki();
