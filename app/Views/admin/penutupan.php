<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Menutup dan mengarsipkan tiket</h1>
  <p>Tiket yang sudah dinilai pelapor, atau tidak direspons lebih dari <?= (int) BATAS_RESPONS_HARI ?> hari setelah selesai ditangani. Tiket yang ditutup menjadi arsip: lihat di <a href="<?= e(url('admin/daftar-aduan.php?status=Selesai')) ?>">Daftar aduan (status Selesai)</a>.</p>
</div>

<?php if ($sebab): ?>
  <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('archive', 28) ?></span>
    <p>Tidak ada tiket yang siap ditutup.</p>
  </div>
<?php else: ?>
  <form method="post" action="<?= e(url('admin/penutupan.php')) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="tabel-wrap">
      <table class="tabel tabel--kartu">
        <thead>
          <tr>
            <th scope="col"><label class="pilih-semua"><input type="checkbox" data-pilih-semua><span class="sr">Pilih semua tiket</span></label></th>
            <th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Status</th><th scope="col">Penilaian</th><th scope="col">Sejak</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $d): ?>
            <tr>
              <td data-label="Pilih"><label class="pilih-baris"><input type="checkbox" name="ids[]" value="<?= (int) $d['id_pengaduan'] ?>"><span class="sr">Pilih <?= e($d['nomor_tiket']) ?></span></label></td>
              <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('admin/aduan.php?id=' . $d['id_pengaduan'])) ?>"><?= e($d['nomor_tiket']) ?></a></td>
              <td data-label="Judul"><?= e($d['judul']) ?></td>
              <td data-label="Status"><span class="status <?= e(kelas_status($d['status'])) ?>"><?= e($d['status']) ?></span></td>
              <td data-label="Penilaian">
                <?php if ($d['nilai']): ?>
                  <span class="nilai-baris"><?= bintang((int) $d['nilai']) ?> <?= (int) $d['nilai'] ?>/5</span>
                  <?php if ($d['umpan_balik']): ?><span class="umpan"><?= e($d['umpan_balik']) ?></span><?php endif; ?>
                <?php else: ?>
                  <span class="redam">Tanpa respons pelapor</span>
                <?php endif; ?>
              </td>
              <td data-label="Sejak" class="tak-patah"><?= (int) $d['hari'] ?> hari</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="aksi-massa">
      <div class="medan aksi-massa__catatan">
        <label for="catatan">Catatan penutupan <span class="opsional">(opsional, internal)</span></label>
        <input id="catatan" name="catatan" maxlength="300" autocomplete="off">
      </div>
      <button class="btn btn--lg" type="submit"><?= ikon('archive', 18) ?>Tutup tiket terpilih</button>
    </div>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
