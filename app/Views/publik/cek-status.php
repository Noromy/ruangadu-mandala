<?php
require __DIR__ . '/../layouts/header.php';
?>
<main id="konten" class="wrap cek-hal">
  <p class="eyebrow">Pantau laporan</p>
  <h1>Cek status tiket</h1>
  <p class="cek-hal__lead">Masukkan nomor tiket untuk melihat sampai mana laporanmu ditangani. Halaman ini hanya menampilkan status dan tahap, tanpa judul atau identitas pelapor.</p>
  <form class="cek" action="<?= e(url('cek-status.php')) ?>" method="get" role="search">
    <label class="sr" for="tiket">Nomor tiket</label>
    <input id="tiket" name="tiket" value="<?= e($no) ?>" placeholder="Nomor tiket, mis. AD-2026-0142" autocomplete="off" required>
    <button class="btn" type="submit"><?= ikon('search', 18) ?>Cek status</button>
  </form>

  <?php if ($no !== '' && !$tiket): ?>
    <p class="alert" role="alert"><?= ikon('alert', 20) ?><span>Tiket tidak ditemukan. Periksa kembali nomor tiketmu.</span></p>
  <?php elseif ($tiket): ?>
    <section class="tiket tiket--datar" aria-labelledby="hasil-judul">
      <div class="tiket__bag tiket__bag--atas">
        <div class="tiket__atas">
          <div>
            <p class="tiket__label">Nomor tiket</p>
            <h2 class="tiket__no" id="hasil-judul"><?= e($tiket['nomor_tiket']) ?></h2>
          </div>
          <span class="status <?= e(kelas_status($tiket['status'])) ?>"><?= e($tiket['status']) ?></span>
        </div>
      </div>
      <div class="tiket__bag tiket__bag--bawah">
        <ol class="tahap">
          <?php foreach ($riwayat as $i => $h): ?>
            <li class="<?= ($i === count($riwayat) - 1 && $h['status'] !== 'Selesai') ? 'now' : 'done' ?>" style="--i:<?= (int) $i ?>">
              <?= e($h['status']) ?>
              <small><?= e(date('d/m/Y H:i', strtotime($h['dibuat_pada']))) ?></small>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>
  <?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
