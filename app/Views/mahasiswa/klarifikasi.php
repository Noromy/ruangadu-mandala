<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Klarifikasi tambahan</h1>
  <p>Admin atau petugas yang menangani laporanmu butuh penjelasan tambahan. Jawab sejelas mungkin dan lampirkan bukti lanjutan bila diminta, supaya tidak perlu ditanya lagi.</p>
</div>

<?php if ($sebab && !$galatTampil): ?>
  <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$buka): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('check-circle', 28) ?></span>
    <p>Tidak ada pertanyaan yang perlu kamu jawab.</p>
  </div>
<?php else: ?>
  <div class="tumpukan">
    <?php foreach ($buka as $b): ?>
      <section class="panel" aria-labelledby="tanya-<?= (int) $b['id_klarifikasi'] ?>">
        <div class="panel__kepala">
          <div>
            <p class="tiket__label"><?= e($b['nomor_tiket']) ?></p>
            <h2 class="sub-judul" id="tanya-<?= (int) $b['id_klarifikasi'] ?>"><a href="<?= e(url('mahasiswa/tiket.php?id=' . $b['id_pengaduan'])) ?>"><?= e($b['judul']) ?></a></h2>
          </div>
          <?php if ($b['tenggat']): ?>
            <span class="lencana <?= $b['lewat'] ? 'lencana--tinggi' : 'lencana--waktu' ?>"><?= ikon('clock', 16) ?><?= $b['lewat'] ? 'Lewat tenggat ' : 'Tenggat ' ?><?= e(date('d/m/Y', strtotime($b['tenggat']))) ?></span>
          <?php endif; ?>
        </div>
        <div class="qa__tanya"><p><?= e($b['pertanyaan']) ?></p><small><?= $b['tahap'] === 'penanganan' ? 'Pertanyaan petugas' : 'Pertanyaan Admin' ?> &middot; <?= e(date('d/m/Y H:i', strtotime($b['dibuat_pada']))) ?></small></div>

        <?php if ($b['galat'] && $sebab): ?>
          <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('mahasiswa/klarifikasi.php')) ?>" class="form" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id_klarifikasi" value="<?= (int) $b['id_klarifikasi'] ?>">
          <div class="medan">
            <label for="jawaban-<?= (int) $b['id_klarifikasi'] ?>">Jawabanmu</label>
            <textarea id="jawaban-<?= (int) $b['id_klarifikasi'] ?>" name="jawaban" minlength="10" maxlength="2000" required><?= e($b['isian']) ?></textarea>
            <p class="bantu"><span>10 sampai 2000 karakter.</span> <span class="hitung" data-hitung="jawaban-<?= (int) $b['id_klarifikasi'] ?>" data-min="10" data-maks="2000" aria-live="off"></span></p>
          </div>
          <div class="medan">
            <label for="bukti-klarifikasi-<?= (int) $b['id_klarifikasi'] ?>">Bukti lanjutan <span class="opsional">(opsional)</span></label>
            <div class="dropzone" data-dropzone>
              <input id="bukti-klarifikasi-<?= (int) $b['id_klarifikasi'] ?>" name="bukti_klarifikasi[]" type="file" multiple accept=".jpg,.jpeg,.png,.pdf" aria-describedby="bukti-klarifikasi-bantu-<?= (int) $b['id_klarifikasi'] ?>">
              <span class="dropzone__ikon"><?= ikon('upload', 26) ?></span>
              <span class="dropzone__teks"><strong>Pilih file</strong> atau seret ke sini</span>
              <span class="dropzone__aturan" id="bukti-klarifikasi-bantu-<?= (int) $b['id_klarifikasi'] ?>">Foto atau dokumen yang menguatkan jawabanmu. Maksimal 5 file, 5 MB per file. JPG, PNG, atau PDF.</span>
            </div>
            <ul class="berkas" data-daftar-berkas aria-live="polite"></ul>
          </div>
          <button class="btn" type="submit">Kirim jawaban</button>
        </form>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($terjawab): ?>
  <h2 class="sub">Sudah dijawab</h2>
  <div class="tumpukan">
    <?php foreach ($terjawab as $t): ?>
      <section class="panel">
        <p class="tiket__label"><?= e($t['nomor_tiket']) ?> &middot; <a href="<?= e(url('mahasiswa/tiket.php?id=' . $t['id_pengaduan'])) ?>"><?= e($t['judul']) ?></a></p>
        <div class="qa">
          <div class="qa__tanya"><p><?= e($t['pertanyaan']) ?></p></div>
          <div class="qa__jawab"><p><?= e($t['jawaban']) ?></p>
            <?php if (!empty($t['lampiran'])): ?>
              <ul class="bukti-daftar tanggapan-lampiran" aria-label="Bukti klarifikasi">
                <?php foreach ($t['lampiran'] as $l): ?>
                  <li><a href="<?= e(url('bukti.php?k=1&id=' . $l['id_bukti_klarifikasi'])) ?>" target="_blank" rel="noopener"><?= ikon('file-text', 18) ?><span class="berkas__nama"><?= e($l['nama_asli']) ?></span><small><?= e(ukuran_berkas((int) $l['ukuran'])) ?></small></a></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <small>Dijawab <?= e(date('d/m/Y H:i', strtotime($t['dijawab_pada']))) ?></small></div>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
