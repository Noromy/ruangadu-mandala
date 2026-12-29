<?php
// Isi awal dashboard (dipakai ketiga peran): ringkasan angka, laporan terbaru, dan pintasan menu.
// $kartu, $terbaru, $pintasan disiapkan Controller::dashboard().
$role = $u['role'];

$kosong = [
    'mahasiswa'     => 'Belum ada laporan. Mulai dari menu Ajukan pengaduan.',
    'admin'         => 'Belum ada laporan masuk.',
    'pihak_terkait' => 'Belum ada aduan yang diteruskan. Daftarnya muncul di sini setelah Admin meneruskan aduan.',
];
?>
<?php
$ikonStat = [
    'Laporan saya' => 'ticket', 'Sedang diproses' => 'refresh', 'Menunggu klarifikasi' => 'message', 'Perlu konfirmasi' => 'message', 'Selesai' => 'check-circle',
    'Total laporan' => 'inbox', 'Perlu diverifikasi' => 'shield-check', 'Banding masuk' => 'scale', 'Menunggu penutupan' => 'archive',
    'Disposisi untuk saya' => 'send', 'Perlu ditindaklanjuti' => 'refresh', 'Siap dinilai' => 'star', 'Melewati batas waktu' => 'clock',
];
?>
<?php
$aksiUtama = [
    'mahasiswa'     => ['Ajukan pengaduan', 'mahasiswa/ajukan.php', 'file-plus'],
    'admin'         => ['Verifikasi pengaduan', 'admin/verifikasi.php', 'shield-check'],
    'pihak_terkait' => ['Lihat aduan diteruskan', 'pihak-terkait/diteruskan.php', 'inbox'],
][$role] ?? null;
?>
<div class="sambut on-dark">
  <div>
    <h1>Halo, <?= e($u['nama']) ?></h1>
    <p>Ringkasan aktivitas terbaru di akunmu.</p>
  </div>
  <?php if ($aksiUtama): ?>
    <a class="btn btn--terang sambut__aksi" href="<?= e(url($aksiUtama[1])) ?>"><?= ikon($aksiUtama[2], 18) ?><?= e($aksiUtama[0]) ?></a>
  <?php endif; ?>
</div>

<div class="stat-grid">
  <?php foreach ($kartu as [$label, $angka]): ?>
    <div class="stat">
      <span class="stat__ikon"><?= ikon($ikonStat[$label] ?? 'ticket', 22) ?></span>
      <span class="stat__angka"><?= (int) $angka ?></span>
      <span class="stat__label"><?= e($label) ?></span>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($role !== 'pihak_terkait' || $terbaru): ?>
<h2 class="sub">Laporan terbaru</h2>
<?php endif; ?>
<?php if ($terbaru): ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Status</th><th scope="col">Diajukan</th></tr></thead>
      <tbody>
        <?php foreach ($terbaru as $t): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e($role === 'pihak_terkait' ? url('pihak-terkait/tindak-lanjut.php?id=' . $t['id_pengaduan']) : ($role === 'mahasiswa' ? url('mahasiswa/tiket.php?id=' . $t['id_pengaduan']) : url('admin/aduan.php?id=' . $t['id_pengaduan']))) ?>"><?= e($t['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($t['judul']) ?></td>
            <td data-label="Status"><span class="status <?= e(kelas_status($t['status'])) ?>"><?= e($t['status']) ?></span></td>
            <td data-label="Diajukan"><?= e(date('d/m/Y', strtotime($t['dibuat_pada']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('inbox', 28) ?></span>
    <p><?= e($kosong[$role] ?? '') ?></p>
    <?php if ($role === 'mahasiswa'): ?>
      <a class="btn" href="<?= e(url('mahasiswa/ajukan.php')) ?>">Ajukan pengaduan</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($pintasan): ?>
  <h2 class="sub">Pintasan</h2>
  <div class="pintasan">
    <?php foreach ($pintasan as [$label, $path]): ?>
      <a class="pintas" href="<?= e(url($path)) ?>">
        <span class="chip-ikon"><?= ikon_menu($label) ?></span>
        <span class="pintas__label"><?= e($label) ?></span>
        <?= ikon('arrow-right', 18, 'ikon pintas__panah') ?>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
