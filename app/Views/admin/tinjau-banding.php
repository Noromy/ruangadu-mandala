<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Tinjau banding</h1>
  <p>Bandingkan tanggapan pihak terkait dengan alasan pelapor, lalu putuskan.</p>
</div>

<div class="detail-grid">
  <div class="detail-grid__utama">
    <?php require __DIR__ . '/../layouts/aduan_detail.php'; ?>

    <?php if ($alasanDitolak): ?>
      <section class="panel" aria-labelledby="judul-ditolak">
        <h2 class="sub-judul" id="judul-ditolak">Alasan penolakan sebelumnya</h2>
        <p class="kronologi"><?= e($alasanDitolak) ?></p>
      </section>
    <?php endif; ?>

    <section class="panel" aria-labelledby="judul-tanggapan">
      <h2 class="sub-judul" id="judul-tanggapan">Tanggapan pihak terkait</h2>
      <?php if ($tanggapan): ?>
        <?php require __DIR__ . '/../layouts/tanggapan_daftar.php'; ?>
      <?php else: ?>
        <p class="redam">Tidak ada tanggapan tercatat.</p>
      <?php endif; ?>
    </section>
  </div>

  <aside class="panel panel--aksi" aria-labelledby="judul-aksi">
    <h2 id="judul-aksi">Banding ke-<?= (int) $banding['urutan'] ?></h2>
    <div class="qa__tanya"><p><?= e($banding['alasan']) ?></p><small>Alasan pelapor &middot; <?= e(date('d/m/Y H:i', strtotime($banding['dibuat_pada']))) ?></small></div>

    <?php if ($sebab): ?>
      <div class="alert alert--atas" role="alert" data-galat tabindex="-1">
        <?= ikon('alert', 20) ?>
        <ul>
          <?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!$bisa): ?>
      <p class="pemberitahuan pemberitahuan--atas"><?= ikon('info', 20) ?><span>Banding ini sudah diputuskan<?php if ($banding['keputusan']): ?> (<strong><?= e($banding['keputusan']) ?></strong>)<?php endif; ?>.</span></p>
      <a class="btn btn--line btn--blok" href="<?= e(url('admin/banding.php')) ?>">Kembali ke daftar</a>
    <?php else: ?>
      <form method="post" action="<?= e(url('admin/tinjau-banding.php?id=' . $id)) ?>" class="form form--atas">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <fieldset class="medan medan--set">
          <legend>Keputusan</legend>
          <div class="pilihan pilihan--tumpuk">
            <label class="pilih"><input type="radio" name="putusan" value="terima" <?= $in['putusan'] === 'terima' ? 'checked' : '' ?> required><span>Terima, diproses ulang</span></label>
            <label class="pilih"><input type="radio" name="putusan" value="tolak" <?= $in['putusan'] === 'tolak' ? 'checked' : '' ?> required><span>Tolak banding</span></label>
          </div>
        </fieldset>
        <div class="medan">
          <label for="alasan_putusan">Alasan keputusan</label>
          <textarea id="alasan_putusan" name="alasan_putusan" maxlength="500" required aria-describedby="putusan-bantu"><?= e($in['alasan_putusan']) ?></textarea>
          <p class="bantu" id="putusan-bantu"><span>Dibaca oleh pelapor. 10 sampai 500 karakter.</span> <span class="hitung" data-hitung="alasan_putusan" data-min="10" data-maks="500" aria-live="off"></span></p>
        </div>
        <button class="btn btn--lg btn--blok" type="submit">Simpan keputusan</button>
      </form>
    <?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
