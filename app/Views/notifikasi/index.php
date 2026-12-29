<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman judul-halaman--aksi">
  <div>
    <h1>Notifikasi</h1>
    <p>Pemberitahuan tentang aduan yang berkaitan denganmu.<?= $belum > 0 ? ' Ada <strong>' . $belum . '</strong> yang belum dibaca.' : ' Semua sudah dibaca.' ?></p>
  </div>
  <?php if ($belum > 0): ?>
    <form method="post" action="<?= e(url('notifikasi.php')) ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="semua">
      <button class="btn btn--line" type="submit"><?= ikon('check', 18) ?>Tandai semua dibaca</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php endif; ?>

<nav class="notif-tab" aria-label="Filter notifikasi">
  <a href="<?= e(url(jalur_notif('semua'))) ?>"<?= $filter === 'semua' ? ' class="is-aktif" aria-current="page"' : '' ?>>Semua</a>
  <a href="<?= e(url(jalur_notif('belum'))) ?>"<?= $filter === 'belum' ? ' class="is-aktif" aria-current="page"' : '' ?>>Belum dibaca<?= $belum > 0 ? ' (' . $belum . ')' : '' ?></a>
</nav>

<?php if (!$daftar && $galat === null): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('bell', 28) ?></span>
    <p><?= $filter === 'belum' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi. Pemberitahuan akan muncul di sini saat ada perkembangan aduan.' ?></p>
  </div>
<?php elseif ($daftar): ?>
  <ul class="notif-daftar">
    <?php foreach ($daftar as $n): ?>
      <?php $baru = $n['dibaca_pada'] === null; $tujuan = tujuan_aman($n['tautan']); ?>
      <li class="notif<?= $baru ? ' notif--baru' : '' ?>">
        <span class="notif__ikon" aria-hidden="true"><?= ikon(notif_ikon($n['jenis']), 20) ?></span>
        <div class="notif__isi">
          <p class="notif__judul"><?= e($n['judul']) ?><?php if ($baru): ?> <span class="lencana lencana--waktu">Baru</span><?php endif; ?></p>
          <p class="notif__pesan"><?= e($n['pesan']) ?></p>
          <p class="notif__waktu"><time datetime="<?= e(date('c', strtotime($n['dibuat_pada']))) ?>"><?= e(notif_waktu($n['dibuat_pada'])) ?></time></p>
        </div>
        <div class="notif__aksi">
          <?php if ($tujuan !== null): ?>
            <a class="btn btn--line btn--kecil" href="<?= e(url('notifikasi.php?buka=' . (int) $n['id_notifikasi'])) ?>">Buka</a>
          <?php endif; ?>
          <?php if ($baru): ?>
            <form method="post" action="<?= e(url(jalur_notif($filter, $hal))) ?>">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="baca">
              <input type="hidden" name="id" value="<?= (int) $n['id_notifikasi'] ?>">
              <button class="btn btn--line btn--kecil" type="submit">Tandai dibaca</button>
            </form>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($halMaks > 1): ?>
    <nav class="paging" aria-label="Halaman notifikasi">
      <?php if ($hal > 1): ?>
        <a href="<?= e(url(jalur_notif($filter, $hal - 1))) ?>" rel="prev">Sebelumnya</a>
      <?php else: ?>
        <span class="off">Sebelumnya</span>
      <?php endif; ?>

      <?php for ($i = max(1, $hal - 2); $i <= min($halMaks, $hal + 2); $i++): ?>
        <?php if ($i === $hal): ?>
          <span class="is-aktif" aria-current="page"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= e(url(jalur_notif($filter, $i))) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($hal < $halMaks): ?>
        <a href="<?= e(url(jalur_notif($filter, $hal + 1))) ?>" rel="next">Berikutnya</a>
      <?php else: ?>
        <span class="off">Berikutnya</span>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
