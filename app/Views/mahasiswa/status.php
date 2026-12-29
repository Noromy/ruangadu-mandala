<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Status pengaduan</h1>
  <p>Semua laporan yang pernah kamu ajukan, dari yang terbaru.</p>
</div>
<?php if (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('inbox', 28) ?></span>
    <p>Belum ada pengaduan.</p>
    <a class="btn" href="<?= e(url('mahasiswa/ajukan.php')) ?>">Ajukan pengaduan</a>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Status</th><th scope="col">Diajukan</th></tr></thead>
      <tbody>
        <?php foreach ($daftar as $d): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('mahasiswa/tiket.php?id=' . $d['id_pengaduan'])) ?>"><?= e($d['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($d['judul']) ?></td>
            <td data-label="Jenis"><?= e($d['jenis']) ?></td>
            <td data-label="Status"><span class="status <?= e(kelas_status($d['status'])) ?>"><?= e($d['status']) ?></span></td>
            <td data-label="Diajukan"><?= e(date('d/m/Y', strtotime($d['dibuat_pada']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
