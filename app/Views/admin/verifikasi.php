<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Verifikasi pengaduan</h1>
  <p>Periksa aduan baru: terima, tolak dengan alasan, atau minta klarifikasi tambahan. Batas verifikasi <?= (int) SLA_VERIFIKASI_HARI ?> hari kerja; yang paling lama menunggu ada di atas.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$baru): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('check-circle', 28) ?></span>
    <p>Tidak ada aduan baru yang perlu diverifikasi.</p>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Diajukan</th><th scope="col">Batas waktu</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($baru as $a): ?>
          <tr>
            <td data-label="Nomor tiket"><span class="no-tiket"><?= e($a['nomor_tiket']) ?></span><?php if ($a['pernah_klarifikasi']): ?> <span class="lencana lencana--waktu">Sudah diklarifikasi</span><?php endif; ?></td>
            <td data-label="Judul"><?= e($a['judul']) ?></td>
            <td data-label="Jenis"><?= e($a['jenis']) ?></td>
            <td data-label="Diajukan"><?= e(date('d/m/Y', strtotime($a['dibuat_pada']))) ?></td>
            <td data-label="Batas waktu"><?= sla_badge($a['dibuat_pada'], SLA_VERIFIKASI_HARI) ?></td>
            <td data-label="Aksi"><a class="btn btn--line" href="<?= e(url('admin/verifikasi-aduan.php?id=' . $a['id_pengaduan'])) ?>">Verifikasi</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($menunggu): ?>
  <h2 class="sub">Menunggu jawaban klarifikasi</h2>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Pertanyaan</th><th scope="col">Tenggat</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($menunggu as $m): ?>
          <tr>
            <td data-label="Nomor tiket"><span class="no-tiket"><?= e($m['nomor_tiket']) ?></span></td>
            <td data-label="Judul"><?= e($m['judul']) ?></td>
            <td data-label="Pertanyaan"><?= e($m['pertanyaan']) ?></td>
            <td data-label="Tenggat">
              <?php if ($m['tenggat']): ?><?= e(date('d/m/Y', strtotime($m['tenggat']))) ?><?php if ($m['lewat']): ?> <span class="lencana lencana--tinggi">Lewat tenggat</span><?php endif; ?><?php else: ?><span class="redam">Tanpa tenggat</span><?php endif; ?>
            </td>
            <td data-label="Aksi"><?php if ($m['lewat']): ?><a class="btn btn--line" href="<?= e(url('admin/verifikasi-aduan.php?id=' . $m['id_pengaduan'])) ?>">Tolak, tidak dijawab</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
