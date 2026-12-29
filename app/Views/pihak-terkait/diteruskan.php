<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Pengaduan diteruskan</h1>
  <p>Aduan yang diteruskan Admin kepadamu, dari yang terbaru. Buka satu aduan untuk menindaklanjutinya.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('inbox', 28) ?></span>
    <p>Belum ada aduan yang diteruskan kepadamu.</p>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Prioritas</th><th scope="col">Status</th><th scope="col">Batas waktu</th><th scope="col">Diteruskan</th></tr></thead>
      <tbody>
        <?php foreach ($daftar as $d): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('pihak-terkait/tindak-lanjut.php?id=' . $d['id_pengaduan'])) ?>"><?= e($d['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($d['judul']) ?></td>
            <td data-label="Jenis"><?= e($d['jenis']) ?></td>
            <td data-label="Prioritas"><span class="lencana lencana--<?= e($d['prioritas']) ?>"><?= e(ucfirst($d['prioritas'])) ?></span></td>
            <td data-label="Status"><span class="status <?= e(kelas_status($d['status'])) ?>"><?= e($d['status']) ?></span><?php if (!$d['aktif']): ?> <span class="redam">(dialihkan)</span><?php endif; ?></td>
            <td data-label="Batas waktu"><?php if ($d['aktif'] && ($d['status'] === 'Diproses' || $d['status'] === 'Diproses ulang')): ?><?= sla_badge($d['sejak'], SLA_TINDAK_LANJUT_HARI) ?><?php else: ?><span class="redam">–</span><?php endif; ?></td>
            <td data-label="Diteruskan"><?= e(date('d/m/Y', strtotime($d['diteruskan_pada']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
