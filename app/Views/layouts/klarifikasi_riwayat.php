<?php // Daftar tanya-jawab klarifikasi satu aduan. Butuh: $klarifikasi (dari ambil_klarifikasi) ?>
<?php foreach ($klarifikasi as $k): ?>
  <div class="qa">
    <div class="qa__tanya">
      <p><?= e($k['pertanyaan']) ?></p>
      <small><?= $k['tahap'] === 'penanganan' ? 'Pertanyaan petugas' : 'Pertanyaan Admin' ?> &middot; <?= e(date('d/m/Y H:i', strtotime($k['dibuat_pada']))) ?><?php if ($k['tenggat']): ?> &middot; tenggat <?= e(date('d/m/Y', strtotime($k['tenggat']))) ?><?php endif; ?></small>
    </div>
    <?php if ($k['jawaban']): ?>
      <div class="qa__jawab">
        <p><?= e($k['jawaban']) ?></p>
        <?php if (!empty($k['lampiran'])): ?>
          <ul class="bukti-daftar tanggapan-lampiran" aria-label="Bukti klarifikasi">
            <?php foreach ($k['lampiran'] as $l): ?>
              <li><a href="<?= e(url('bukti.php?k=1&id=' . $l['id_bukti_klarifikasi'])) ?>" target="_blank" rel="noopener"><?= ikon('file-text', 18) ?><span class="berkas__nama"><?= e($l['nama_asli']) ?></span><small><?= e(ukuran_berkas((int) $l['ukuran'])) ?></small></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <small>Jawaban pelapor &middot; <?= e(date('d/m/Y H:i', strtotime($k['dijawab_pada']))) ?></small>
      </div>
    <?php else: ?>
      <p class="redam qa__belum">Belum dijawab.</p>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
