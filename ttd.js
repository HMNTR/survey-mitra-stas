// Kolom tanda tangan: bisa digores dengan jari, stylus, atau mouse.
(function () {
  const kanvas = document.getElementById('kanvas-ttd');
  const simpan = document.getElementById('ttd');
  const galat = document.getElementById('galat-ttd');
  const c = kanvas.getContext('2d');
  let aktif = false, panjang = 0, akhir = null;

  function bersihkan() {
    c.fillStyle = '#fff';
    c.fillRect(0, 0, kanvas.width, kanvas.height);
    panjang = 0;
    simpan.value = '';
  }
  function titik(ev) {
    const k = kanvas.getBoundingClientRect();
    return [(ev.clientX - k.left) * kanvas.width / k.width, (ev.clientY - k.top) * kanvas.height / k.height];
  }
  const lama = simpan.value;
  bersihkan();
  if (lama) { // tampilkan lagi bila formulir dikembalikan karena ada isian yang salah
    const g = new Image();
    g.onload = () => { c.drawImage(g, 0, 0); simpan.value = lama; };
    g.src = lama;
  }
  c.lineCap = c.lineJoin = 'round';
  c.lineWidth = 3.5;
  c.strokeStyle = '#10243f';

  kanvas.addEventListener('pointerdown', ev => {
    if (aktif || ev.button) return;
    ev.preventDefault();
    aktif = true;
    kanvas.setPointerCapture(ev.pointerId);
    akhir = titik(ev);
  });
  kanvas.addEventListener('pointermove', ev => {
    if (!aktif) return;
    const t = titik(ev);
    c.beginPath(); c.moveTo(...akhir); c.lineTo(...t); c.stroke();
    panjang += Math.hypot(t[0] - akhir[0], t[1] - akhir[1]);
    akhir = t;
  });
  function selesai() {
    if (!aktif) return;
    aktif = false;
    if (panjang > 40) { // titik yang tidak sengaja tersentuh tidak dianggap tanda tangan
      simpan.value = kanvas.toDataURL('image/png');
      galat.textContent = '';
    }
  }
  kanvas.addEventListener('pointerup', selesai);
  kanvas.addEventListener('pointercancel', selesai);
  document.getElementById('hapus-ttd').addEventListener('click', bersihkan);
  simpan.form.addEventListener('submit', ev => {
    if (kanvas.dataset.wajib === '1' && !simpan.value) {
      ev.preventDefault();
      galat.textContent = 'Mohon bubuhkan tanda tangan.';
      kanvas.scrollIntoView({block: 'center'});
    }
  });
})();
