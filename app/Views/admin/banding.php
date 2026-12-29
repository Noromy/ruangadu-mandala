<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Meninjau banding</h1>
  <p>Pelapor yang belum puas dapat mengajukan banding. Banding yang diterima membuka satu kesempatan banding lagi; banding yang ditolak final. Yang paling lama menunggu ada di atas.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('check-circle', 28) ?></span>
    <p>Tidak ada banding yang menunggu keputusan.</p>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Banding ke-</th><th scope="col">Alasan banding</th><th scope="col">Diajukan</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($daftar as $d): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('admin/aduan.php?id=' . $d['id_pengaduan'])) ?>"><?= e($d['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($d['judul']) ?></td>
            <td data-label="Jenis"><?= e($d['jenis']) ?></td>
            <td data-label="Banding ke-"><?= (int) $d['urutan'] ?></td>
            <td data-label="Alasan banding" class="sel-ringkas"><?= e(mb_strimwidth($d['alasan'], 0, 110, '…')) ?></td>
            <td data-label="Diajukan"><?= e(date('d/m/Y', strtotime($d['dibuat_pada']))) ?></td>
            <td data-label="Aksi"><a class="btn btn--line" href="<?= e(url('admin/tinjau-banding.php?id=' . $d['id_pengaduan'])) ?>">Tinjau</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
