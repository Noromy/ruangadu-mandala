<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Daftar aduan</h1>
  <p>Semua laporan yang masuk, dari yang terbaru.</p>
</div>

<form class="filter" method="get" action="<?= e(url('admin/daftar-aduan.php')) ?>" role="search" aria-label="Cari dan saring aduan">
  <div class="medan filter__cari">
    <label for="q">Cari</label>
    <div class="cari">
      <?= ikon('search', 18) ?>
      <input id="q" name="q" type="search" value="<?= e($filter['q']) ?>" placeholder="Nomor tiket atau judul" maxlength="100">
    </div>
  </div>
  <div class="medan">
    <label for="status">Status</label>
    <select id="status" name="status">
      <option value="">Semua status</option>
      <?php foreach (STATUS_ADUAN as $s): ?>
        <option value="<?= e($s) ?>"<?= $s === $filter['status'] ? ' selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="medan">
    <label for="jenis">Jenis</label>
    <select id="jenis" name="jenis">
      <option value="">Semua jenis</option>
      <?php foreach ($daftarJenis as $j): ?>
        <option value="<?= (int) $j['id_jenis'] ?>"<?= (string) $j['id_jenis'] === $filter['jenis'] ? ' selected' : '' ?>><?= e($j['nama']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="medan">
    <label for="prioritas">Prioritas</label>
    <select id="prioritas" name="prioritas">
      <option value="">Semua prioritas</option>
      <?php foreach (PRIORITAS_ADUAN as $p): ?>
        <option value="<?= e($p) ?>"<?= $p === $filter['prioritas'] ? ' selected' : '' ?>><?= e(ucfirst($p)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter__aksi">
    <button class="btn" type="submit">Terapkan</button>
    <?php if ($adaFilter): ?><a class="btn btn--line" href="<?= e(url('admin/daftar-aduan.php')) ?>">Reset</a><?php endif; ?>
  </div>
</form>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('inbox', 28) ?></span>
    <p><?= $adaFilter ? 'Tidak ada aduan yang cocok dengan filter ini.' : 'Belum ada laporan masuk.' ?></p>
  </div>
<?php else: ?>
  <p class="ringkas" role="status">Menampilkan <?= $awal ?>–<?= $akhir ?> dari <?= $total ?> aduan.</p>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead>
        <tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Pelapor</th><th scope="col">Status</th><th scope="col">Prioritas</th><th scope="col">Diajukan</th></tr>
      </thead>
      <tbody>
        <?php foreach ($daftar as $d): ?>
          <tr>
            <td data-label="Nomor tiket"><a class="no-tiket" href="<?= e(url('admin/aduan.php?id=' . $d['id_pengaduan'])) ?>"><?= e($d['nomor_tiket']) ?></a></td>
            <td data-label="Judul"><?= e($d['judul']) ?></td>
            <td data-label="Jenis"><?= e($d['jenis']) ?></td>
            <td data-label="Pelapor">
              <?php if ($d['rahasia']): ?>
                <span class="lencana lencana--rahasia"><?= ikon('lock', 14) ?>Dirahasiakan</span>
              <?php else: ?>
                <?= e((string) $d['pelapor']) ?>
              <?php endif; ?>
            </td>
            <td data-label="Status"><span class="status <?= e(kelas_status($d['status'])) ?>"><?= e($d['status']) ?></span></td>
            <td data-label="Prioritas">
              <?php if ($d['prioritas']): ?>
                <span class="lencana lencana--<?= e($d['prioritas']) ?>"><?= e(ucfirst($d['prioritas'])) ?></span>
              <?php else: ?>
                <span class="belum" aria-label="Belum ditentukan">–</span>
              <?php endif; ?>
            </td>
            <td data-label="Diajukan"><?= e(date('d/m/Y', strtotime($d['dibuat_pada']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($halMaks > 1): ?>
    <nav class="paging" aria-label="Halaman daftar aduan">
      <?php if ($hal > 1): ?>
        <a href="<?= e(tautan_daftar($filter, $hal - 1)) ?>" rel="prev">Sebelumnya</a>
      <?php else: ?>
        <span class="off">Sebelumnya</span>
      <?php endif; ?>

      <?php for ($i = max(1, $hal - 2); $i <= min($halMaks, $hal + 2); $i++): ?>
        <?php if ($i === $hal): ?>
          <span class="is-aktif" aria-current="page"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= e(tautan_daftar($filter, $i)) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($hal < $halMaks): ?>
        <a href="<?= e(tautan_daftar($filter, $hal + 1)) ?>" rel="next">Berikutnya</a>
      <?php else: ?>
        <span class="off">Berikutnya</span>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
