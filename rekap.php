<?php
// Rekap publik: hanya angka gabungan, tanpa identitas atau komentar mitra.
require __DIR__ . '/db.php';

$total = ambil('SELECT COUNT(DISTINCT r.id) j, AVG(n.nilai * 1.0) a FROM respons r JOIN nilai n ON n.respons_id = r.id', [])[0];
$layanan = array_column(ambil('SELECT r.jenis_layanan l, COUNT(DISTINCT r.id) j, AVG(n.nilai * 1.0) a FROM respons r
    JOIN nilai n ON n.respons_id = r.id GROUP BY r.jenis_layanan', []), null, 'l');
$butirData = array_column(ambil('SELECT butir, COUNT(nilai) j, AVG(nilai * 1.0) a FROM nilai GROUP BY butir', []), null, 'butir');
function skor_publik(?array $d) { return $d && $d['j'] >= MIN_RESPONS_PUBLIK ? $d['a'] : null; }

kepala('Rekap Kepuasan Mitra'); ?>
<header><p class="unit"><?= e(INSTITUSI) ?></p><h1>Rekap Kepuasan Mitra</h1></header>
<div class="kartu"><div><strong><?= $total['j'] ?></strong>respons</div>
<div><strong><?= angka(skor_publik($total)) ?></strong>rata-rata (skala 4)</div>
<div><strong><?= persen(skor_publik($total)) ?></strong>indeks kepuasan</div></div>
<p class="catatan">Indeks = rata-rata &divide; 4 &times; 100%. Jawaban "Tidak berlaku" tidak dihitung.
Tanda "-" berarti respons masih kurang dari <?= MIN_RESPONS_PUBLIK ?>.</p>

<section><h2>Per jenis layanan</h2><div class="gulir"><table><tr><th>Layanan</th><th class="angka">Respons</th><th class="angka">Rata-rata</th><th class="angka">Indeks</th></tr>
<?php foreach (JENIS_LAYANAN as $l): $d = $layanan[$l] ?? null; ?><tr><td><?= e($l) ?></td><td class="angka"><?= $d['j'] ?? 0 ?></td><td class="angka"><?= angka(skor_publik($d)) ?></td><td class="angka"><?= persen(skor_publik($d)) ?></td></tr>
<?php endforeach ?></table></div></section>

<section><h2>Per pernyataan</h2><div class="gulir"><table><tr><th>Pernyataan</th><th class="angka">Rata-rata</th><th class="angka">Indeks</th></tr>
<?php foreach (BUTIR as $aspek => $butir): ?><tr class="aspek"><td colspan="3"><?= e($aspek) ?></td></tr>
<?php foreach ($butir as $no => $t): $s = skor_publik($butirData[$no] ?? null); ?><tr><td><?= $no ?>. <?= e($t) ?></td><td class="angka"><?= angka($s) ?></td><td class="angka"><?= persen($s) ?></td></tr>
<?php endforeach; endforeach ?></table></div></section>
<?php kaki();
