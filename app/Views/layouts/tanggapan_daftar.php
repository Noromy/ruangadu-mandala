<?php // Daftar tanggapan pihak terkait beserta lampirannya. Butuh: $tanggapan (dari ambil_tanggapan) ?>
<?php foreach ($tanggapan as $t): ?>
  <div class="tanggapan-item">
    <p><?= e($t['isi']) ?></p>
    <?php if ($t['lampiran']): ?>
      <ul class="bukti-daftar tanggapan-lampiran" aria-label="Lampiran tanggapan">
        <?php foreach ($t['lampiran'] as $l): ?>
          <li><a href="<?= e(url('bukti.php?t=1&id=' . $l['id_bukti_tanggapan'])) ?>" target="_blank" rel="noopener"><?= ikon('file-text', 18) ?><span class="berkas__nama"><?= e($l['nama_asli']) ?></span><small><?= e(ukuran_berkas((int) $l['ukuran'])) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <small><?= e($t['nama']) ?> &middot; <?= e(date('d/m/Y H:i', strtotime($t['dibuat_pada']))) ?></small>
  </div>
<?php endforeach; ?>
