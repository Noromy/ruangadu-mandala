<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Tanggapan</h1>
  <p>Aduanmu yang sudah ditanggapi pihak terkait. Klik verifikasi tanggapan untuk membaca jawaban dan mengonfirmasi hasilnya.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('message', 28) ?></span>
    <p>Belum ada tanggapan. Tanggapan muncul di sini setelah pihak terkait menanggapi laporanmu.</p>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead>
        <tr>
          <th scope="col">Nomor tiket</th>
          <th scope="col">Judul</th>
          <th scope="col">Status</th>
          <th scope="col">Keterangan</th>
          <th scope="col">Terakhir</th>
          <th scope="col"><span class="sr">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($daftar as $d): ?>
          <?php
            $perluKonfirmasi = $d['status'] === 'Selesai ditangani'
                && $d['puas_pada'] === null
                && !$d['sudah_nilai']
                && (!$d['sudah_banding'] || $d['banding_terakhir'] === 'diterima');
            $tautanTanggapan = url('mahasiswa/tiket.php?id=' . $d['id_pengaduan'] . '#tanggapan');
          ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e($tautanTanggapan) ?>"><?= e($d['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($d['judul']) ?></td>
            <td data-label="Status"><span class="status <?= e(kelas_status($d['status'])) ?>"><?= e($d['status']) ?></span></td>
            <td data-label="Keterangan">
              <?php if ($perluKonfirmasi): ?>
                <span class="lencana lencana--waktu">Perlu konfirmasi</span>
              <?php elseif ($d['sudah_nilai']): ?>
                <span class="redam">Sudah dinilai</span>
              <?php elseif ($d['puas_pada'] !== null): ?>
                <span class="redam">Siap dinilai</span>
              <?php elseif ($d['sudah_banding'] && $d['banding_terakhir'] !== 'diterima'): ?>
                <span class="redam">Diajukan banding</span>
              <?php else: ?>
                <span class="redam"><?= (int) $d['jumlah'] ?> tanggapan</span>
              <?php endif; ?>
            </td>
            <td data-label="Terakhir"><?= e(date('d/m/Y', strtotime($d['terakhir']))) ?></td>
            <td data-label="Aksi">
              <?php if ($perluKonfirmasi): ?>
                <a class="btn btn--line" href="<?= e($tautanTanggapan) ?>">Verifikasi tanggapan</a>
              <?php else: ?>
                <a class="btn btn--line" href="<?= e($tautanTanggapan) ?>">Lihat tanggapan</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
