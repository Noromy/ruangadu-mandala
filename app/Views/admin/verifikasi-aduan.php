<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Verifikasi aduan</h1>
  <p>Baca aduan dengan teliti, lalu putuskan: diterima, ditolak, atau butuh klarifikasi.</p>
</div>

<div class="detail-grid">
  <div class="detail-grid__utama">
    <?php require __DIR__ . '/../layouts/aduan_detail.php'; ?>
    <?php if ($klarifikasi): ?>
      <section class="panel" aria-labelledby="judul-klarifikasi">
        <h2 class="sub-judul" id="judul-klarifikasi">Klarifikasi sebelumnya</h2>
        <?php require __DIR__ . '/../layouts/klarifikasi_riwayat.php'; ?>
      </section>
    <?php endif; ?>
  </div>

  <aside class="panel panel--aksi" aria-labelledby="judul-aksi">
    <h2 id="judul-aksi">Keputusan</h2>
    <?php if ($sebab): ?>
      <div class="alert" role="alert" data-galat tabindex="-1">
        <?= ikon('alert', 20) ?>
        <ul>
          <?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!$bisa): ?>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Aduan berstatus <strong><?= e($aduan['status']) ?></strong>, jadi tidak perlu diverifikasi lagi.</span></p>
      <a class="btn btn--line btn--blok" href="<?= e(url('admin/verifikasi.php')) ?>">Kembali ke daftar</a>
    <?php else: ?>
      <form method="post" action="<?= e(url('admin/verifikasi-aduan.php?id=' . $id)) ?>" class="form" data-keputusan>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <?php if ($lewatTenggat): ?>
          <p class="pemberitahuan"><?= ikon('clock', 20) ?><span>Pelapor belum menjawab klarifikasi sampai tenggat. Aduan ini hanya bisa ditolak.</span></p>
        <?php endif; ?>
        <fieldset class="medan medan--set">
          <legend>Keputusan</legend>
          <div class="pilihan pilihan--tumpuk">
            <?php foreach ([['terima', 'Terima, siap diteruskan'], ['tolak', 'Tolak, dengan alasan'], ['klarifikasi', 'Minta klarifikasi tambahan']] as [$nilai, $teks]): ?>
              <?php if (in_array($nilai, $pilihanBoleh, true)): ?>
                <label class="pilih"><input type="radio" name="keputusan" value="<?= e($nilai) ?>" <?= ($in['keputusan'] === $nilai || count($pilihanBoleh) === 1) ? 'checked' : '' ?> required><span><?= e($teks) ?></span></label>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="medan" data-untuk="tolak">
          <label for="alasan">Alasan penolakan</label>
          <textarea id="alasan" name="alasan" maxlength="500" aria-describedby="alasan-bantu"><?= e($in['alasan']) ?></textarea>
          <p class="bantu" id="alasan-bantu"><span>Dibaca oleh pelapor. 10 sampai 500 karakter.</span> <span class="hitung" data-hitung="alasan" data-min="10" data-maks="500" aria-live="off"></span></p>
        </div>

        <div class="medan" data-untuk="klarifikasi">
          <label for="pertanyaan">Pertanyaan untuk pelapor</label>
          <textarea id="pertanyaan" name="pertanyaan" maxlength="1000" aria-describedby="pertanyaan-bantu"><?= e($in['pertanyaan']) ?></textarea>
          <p class="bantu" id="pertanyaan-bantu"><span>Apa yang perlu dijelaskan atau dilengkapi. 10 sampai 1000 karakter.</span> <span class="hitung" data-hitung="pertanyaan" data-min="10" data-maks="1000" aria-live="off"></span></p>
        </div>

        <div class="medan" data-untuk="klarifikasi">
          <label for="tenggat">Tenggat jawaban <span class="opsional">(opsional)</span></label>
          <input id="tenggat" name="tenggat" type="date" value="<?= e($in['tenggat']) ?>" min="<?= e(date('Y-m-d')) ?>">
        </div>

        <button class="btn btn--lg btn--blok" type="submit">Simpan keputusan</button>
      </form>
    <?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
