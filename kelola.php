<?php
// Kelola data: cari dan hapus respons. Memakai login yang sama dengan admin.php.
require __DIR__ . '/db.php';
mulai_sesi();
header('Cache-Control: no-store');
if (ADMIN_PASSWORD === 'GANTI_PASSWORD_INI' || ADMIN_PASSWORD === '' || empty($_SESSION['admin'])) {
    header('Location: admin.php');
    exit;
}

const PER_HALAMAN = 50;
const KOLOM_CARI = ['instansi', 'nama', 'jabatan', 'kontak', 'kegiatan', 'pelaksana'];

// ----- Pencarian -----
function masukan(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function tanggal(string $k): string { return preg_match('/^\d{4}-\d{2}-\d{2}$/', masukan($k)) ? masukan($k) : ''; }
$saring = ['cari' => masukan('cari'),
    'layanan' => in_array(masukan('layanan'), JENIS_LAYANAN, true) ? masukan('layanan') : '',
    'dari' => tanggal('dari'), 'sampai' => tanggal('sampai')];
$syarat = [];
$param = [];
if ($saring['cari'] !== '') {
    $syarat[] = '(' . implode(' OR ', array_map(fn($k) => "$k LIKE ? ESCAPE '!'", KOLOM_CARI)) . ')';
    $pola = '%' . strtr($saring['cari'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $param = array_fill(0, count(KOLOM_CARI), $pola);
}
if ($saring['layanan'] !== '') { $syarat[] = 'jenis_layanan = ?'; $param[] = $saring['layanan']; }
if ($saring['dari'] !== '') { $syarat[] = 'waktu >= ?'; $param[] = $saring['dari'] . ' 00:00:00'; }
if ($saring['sampai'] !== '') { $syarat[] = 'waktu <= ?'; $param[] = $saring['sampai'] . ' 23:59:59'; }
$where = $syarat ? ' WHERE ' . implode(' AND ', $syarat) : '';
$query = http_build_query(array_filter($saring, fn($v) => $v !== ''));
$alamat = 'kelola.php' . ($query ? "?$query" : '');

// ----- Penghapusan: pilih -> konfirmasi -> hapus -----
$konfirmasi = [];
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (!token_sah()) {
        $galat = 'Sesi sudah berakhir. Silakan ulangi.';
    } elseif ($aksi === 'semua' && $syarat) {
        $konfirmasi = array_column(ambil("SELECT id FROM respons$where ORDER BY id DESC", $param), 'id');
    } elseif ($aksi === 'terpilih') {
        $konfirmasi = is_array($_POST['id'] ?? null) ? $_POST['id'] : [];
    } elseif ($aksi === 'hapus') {
        $konfirmasi = is_string($_POST['daftar'] ?? null) ? explode(',', $_POST['daftar']) : [];
    }
    $konfirmasi = array_values(array_unique(array_filter(array_map(fn($v) => is_scalar($v) ? (int)$v : 0, $konfirmasi))));
    if (!$galat && !$konfirmasi) $galat = 'Belum ada data yang dipilih.';

    if ($konfirmasi && $aksi === 'hapus') {
        $ketik = is_string($_POST['ketik'] ?? null) ? strtoupper(trim($_POST['ketik'])) : '';
        if ($ketik !== 'HAPUS') {
            $galat = 'Ketik HAPUS untuk melanjutkan.';
        } else {
            $db = db();
            $db->beginTransaction();
            $n = 0;
            foreach (array_chunk($konfirmasi, 500) as $bagian) {
                $tanya = implode(',', array_fill(0, count($bagian), '?'));
                $db->prepare("DELETE FROM nilai WHERE respons_id IN ($tanya)")->execute($bagian);
                $db->prepare("DELETE FROM tanda_tangan WHERE respons_id IN ($tanya)")->execute($bagian);
                $st = $db->prepare("DELETE FROM respons WHERE id IN ($tanya)");
                $st->execute($bagian);
                $n += $st->rowCount();
            }
            $db->commit();
            $_SESSION['kabar'] = "$n data berhasil dihapus.";
            header("Location: $alamat");
            exit;
        }
    }
}

function tabel(array $baris, bool $pilih): void { ?>
<div class="gulir"><table><tr><?php if ($pilih): ?><th><input type="checkbox" id="semua" aria-label="Pilih semua di halaman ini"></th><?php endif ?>
<th>Waktu</th><th>Mitra</th><th>Pengisi</th><th>Layanan</th><th>Kegiatan</th></tr>
<?php foreach ($baris as $r): ?><tr><?php if ($pilih): ?><td><input type="checkbox" name="id[]" value="<?= (int)$r['id'] ?>" aria-label="Pilih <?= e($r['instansi']) ?>"></td><?php endif ?>
<td class="waktu"><?= e(substr($r['waktu'], 0, 16)) ?></td><td><a href="admin.php?id=<?= (int)$r['id'] ?>"><?= e($r['instansi']) ?></a></td><td><?= e($r['nama']) ?></td><td><?= e($r['jenis_layanan']) ?></td><td><?= e($r['kegiatan']) ?></td></tr>
<?php endforeach ?></table></div>
<?php }

kepala('Kelola Data'); ?>
<style>
.filter{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;align-items:end}
.filter .lebar{grid-column:1/-1}.filter label{font-weight:600}.filter input,.filter select{margin-top:4px;font-weight:400}
.aksi{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:18px}.aksi button{margin:0}
button.bahaya{background:#b3261e}button.tepi{background:#fff;color:#b3261e;border:1px solid #b3261e}
.waktu{white-space:nowrap}td input[type=checkbox],th input[type=checkbox]{width:20px;height:20px}
.berhasil{background:#e4f4ec;border:1px solid #9fcfb5;color:#14532d;border-radius:6px;padding:12px 16px}
</style>
<?php
// ----- Halaman konfirmasi -----
if ($konfirmasi) {
    $contoh = array_slice($konfirmasi, 0, 100);
    $data = ambil('SELECT * FROM respons WHERE id IN (' . implode(',', array_fill(0, count($contoh), '?')) . ') ORDER BY id DESC', $contoh); ?>
<h1>Hapus <?= count($konfirmasi) ?> data?</h1>
<p class="peringatan">Identitas, penilaian, dan tanda tangan pada data ini akan dihapus permanen dan tidak bisa dikembalikan.</p>
<?php if ($galat): ?><p class="salah" role="alert"><?= e($galat) ?></p><?php endif ?>
<section><?php tabel($data, false);
if (count($konfirmasi) > count($contoh)) echo '<p class="catatan">dan ' . (count($konfirmasi) - count($contoh)) . ' data lainnya.</p>'; ?>
<form method="post" action="<?= e($alamat) ?>" style="margin-top:20px"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<input type="hidden" name="daftar" value="<?= e(implode(',', $konfirmasi)) ?>">
<label class="baris"><span>Ketik HAPUS untuk melanjutkan</span><input type="text" name="ketik" autocomplete="off" required></label>
<div class="aksi"><button class="bahaya" name="aksi" value="hapus">Hapus permanen</button><a href="<?= e($alamat) ?>">Batal</a></div></form></section>
<?php kaki(); exit;
}

// ----- Daftar data -----
$jumlah = (int)ambil("SELECT COUNT(*) j FROM respons$where", $param)[0]['j'];
$akhir = max(1, (int)ceil($jumlah / PER_HALAMAN));
$hal = min($akhir, max(1, (int)masukan('hal')));
$data = ambil("SELECT * FROM respons$where ORDER BY id DESC LIMIT " . PER_HALAMAN . ' OFFSET ' . ($hal - 1) * PER_HALAMAN, $param);
$kabar = $_SESSION['kabar'] ?? '';
unset($_SESSION['kabar']); ?>
<div class="atas"><h1>Kelola Data</h1><a href="admin.php">&larr; Kembali ke rekap</a></div>
<?php if ($kabar): ?><p class="berhasil" role="status"><?= e($kabar) ?></p><?php endif ?>
<?php if ($galat): ?><p class="peringatan" role="alert"><?= e($galat) ?></p><?php endif ?>

<section><form method="get" class="filter">
<label class="lebar">Cari mitra, pengisi, kontak, kegiatan, atau pelaksana<input type="text" name="cari" value="<?= e($saring['cari']) ?>"></label>
<label>Jenis layanan<select name="layanan"><option value="">Semua layanan</option>
<?php foreach (JENIS_LAYANAN as $l): ?><option<?= $l === $saring['layanan'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></label>
<label>Dikirim dari<input type="date" name="dari" value="<?= e($saring['dari']) ?>"></label>
<label>Sampai<input type="date" name="sampai" value="<?= e($saring['sampai']) ?>"></label>
<div class="aksi lebar"><button class="kecil">Cari</button><?php if ($syarat): ?><a href="kelola.php">Hapus filter</a><?php endif ?></div></form></section>

<section><h2><?= $jumlah ?> data<?= $syarat ? ' ditemukan' : '' ?></h2>
<?php if (!$data): ?><p>Tidak ada data.</p><?php else: ?>
<form method="post" action="<?= e($alamat) ?>"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<?php tabel($data, true) ?>
<div class="aksi"><button class="bahaya" name="aksi" value="terpilih">Hapus yang dipilih</button>
<?php if ($syarat): ?><button class="tepi" name="aksi" value="semua">Hapus semua hasil pencarian (<?= $jumlah ?>)</button><?php endif ?></div></form>
<?php if ($akhir > 1): ?><p class="aksi"><?php if ($hal > 1): ?><a href="kelola.php?<?= e(http_build_query($saring + ['hal' => $hal - 1])) ?>">Sebelumnya</a><?php endif ?>
<span>Halaman <?= $hal ?> dari <?= $akhir ?></span><?php if ($hal < $akhir): ?><a href="kelola.php?<?= e(http_build_query($saring + ['hal' => $hal + 1])) ?>">Berikutnya</a><?php endif ?></p><?php endif ?>
<script>
document.getElementById('semua').addEventListener('change', function () {
  document.querySelectorAll('input[name="id[]"]').forEach(k => k.checked = this.checked);
});
</script>
<?php endif ?></section>
<?php kaki();
