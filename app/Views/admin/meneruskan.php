<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Meneruskan pengaduan</h1>
  <p>Aduan yang sudah terverifikasi menunggu diteruskan ke pihak terkait. Yang paling lama menunggu ada di atas.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$siap): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('check-circle', 28) ?></span>
    <p>Tidak ada aduan yang menunggu diteruskan.</p>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Status</th><th scope="col">Diajukan</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($siap as $a): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('admin/aduan.php?id=' . $a['id_pengaduan'])) ?>"><?= e($a['nomor_tiket']) ?></a><?php if ($a['dikembalikan']): ?> <span class="lencana lencana--sedang">Dikembalikan pihak terkait</span><?php endif; ?></td>
            <td data-label="Judul"><?= e($a['judul']) ?></td>
            <td data-label="Jenis"><?= e($a['jenis']) ?></td>
            <td data-label="Status"><span class="status <?= e(kelas_status($a['status'])) ?>"><?= e($a['status']) ?></span></td>
            <td data-label="Diajukan"><?= e(date('d/m/Y', strtotime($a['dibuat_pada']))) ?></td>
            <td data-label="Aksi"><a class="btn btn--line" href="<?= e(url('admin/teruskan.php?id=' . $a['id_pengaduan'])) ?>">Teruskan</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($berjalan): ?>
  <h2 class="sub">Sedang diproses (bisa dialihkan)</h2>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Petugas saat ini</th><th scope="col">Batas waktu</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($berjalan as $b): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('admin/aduan.php?id=' . $b['id_pengaduan'])) ?>"><?= e($b['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($b['judul']) ?></td>
            <td data-label="Petugas saat ini"><?= e($b['petugas']) ?> <span class="redam">(<?= e($b['unit']) ?>)</span></td>
            <td data-label="Batas waktu"><?= sla_badge($b['sejak'], SLA_TINDAK_LANJUT_HARI) ?></td>
            <td data-label="Aksi"><a class="btn btn--line" href="<?= e(url('admin/teruskan.php?id=' . $b['id_pengaduan'])) ?>">Alihkan</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($terakhir): ?>
  <h2 class="sub">Terakhir diteruskan</h2>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Diteruskan ke</th><th scope="col">Prioritas</th><th scope="col">Tanggal</th></tr></thead>
      <tbody>
        <?php foreach ($terakhir as $a): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('admin/aduan.php?id=' . $a['id_pengaduan'])) ?>"><?= e($a['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($a['judul']) ?></td>
            <td data-label="Diteruskan ke"><?= e($a['pihak']) ?></td>
            <td data-label="Prioritas"><span class="lencana lencana--<?= e($a['prioritas']) ?>"><?= e(ucfirst($a['prioritas'])) ?></span></td>
            <td data-label="Tanggal"><?= e(date('d/m/Y', strtotime($a['dibuat_pada']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
