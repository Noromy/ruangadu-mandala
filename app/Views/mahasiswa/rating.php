<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Rating dan umpan balik</h1>
  <p>Nilai penanganan laporanmu supaya layanan kampus makin baik.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php else: ?>
  <h2 class="sub sub--awal">Menunggu penilaianmu</h2>
  <?php if (!$menunggu): ?>
    <div class="kosong">
      <span class="kosong__ikon"><?= ikon('star', 28) ?></span>
      <p>Tidak ada aduan yang menunggu penilaian.</p>
    </div>
  <?php else: ?>
    <div class="tabel-wrap">
      <table class="tabel tabel--kartu">
        <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Status</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
        <tbody>
          <?php foreach ($menunggu as $m): ?>
            <tr>
              <td data-label="Nomor tiket"><span class="no-tiket"><?= e($m['nomor_tiket']) ?></span></td>
              <td data-label="Judul"><?= e($m['judul']) ?></td>
              <td data-label="Status"><span class="status <?= e(kelas_status($m['status'])) ?>"><?= e($m['status']) ?></span></td>
              <td data-label="Aksi"><a class="btn btn--line" href="<?= e(url('mahasiswa/tiket.php?id=' . $m['id_pengaduan'] . '#nilai')) ?>">Beri penilaian</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($sudah): ?>
    <h2 class="sub">Sudah kamu nilai</h2>
    <div class="tabel-wrap">
      <table class="tabel tabel--kartu">
        <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Nilai</th><th scope="col">Umpan balik</th></tr></thead>
        <tbody>
          <?php foreach ($sudah as $s): ?>
            <tr>
              <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('mahasiswa/tiket.php?id=' . $s['id_pengaduan'])) ?>"><?= e($s['nomor_tiket']) ?></a></td>
              <td data-label="Judul"><?= e($s['judul']) ?></td>
              <td data-label="Nilai"><span class="nilai-baris"><?= bintang((int) $s['nilai']) ?> <?= (int) $s['nilai'] ?>/5</span></td>
              <td data-label="Umpan balik"><?php if ($s['umpan_balik']): ?><?= e($s['umpan_balik']) ?><?php else: ?><span class="redam">Tanpa umpan balik</span><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
