<?php
require_once __DIR__ . '/../../Helpers/helpers.php';   // sengaja bukan data.php, agar variabel landing tidak menimpa variabel halaman
require_once __DIR__ . '/../../Helpers/menu.php';
// Data layout ($u, $menu, $profilKet, $lencana, $notifBelum) disiapkan Controller::view().
require_once __DIR__ . '/../../Helpers/notifikasi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> – <?= e($app['nama']) ?></title>
<meta name="theme-color" content="#F7F5F0">
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
<link rel="icon" type="image/png" href="<?= e(url('assets/images/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= versi('assets/css/style.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="dash-body">
<a class="lewati" href="#konten">Lewati ke konten</a>
<div class="app">
  <aside class="side on-dark" id="sidebar">
    <div class="side__kepala">
      <a class="brand brand--terang" href="<?= e(url(DASHBOARD[$u['role']])) ?>" aria-label="<?= e($app['nama']) ?>, ke dashboard">
        <?= logo_mark(42, url()) ?>
        <?= brand_nama() ?>
      </a>
      <button class="side__tutup" type="button" data-tutup-menu aria-label="Tutup menu"><?= ikon('x', 22) ?></button>
    </div>
    <p class="side__role">Masuk sebagai <strong><?= e(NAMA_ROLE[$u['role']]) ?></strong></p>
    <nav aria-label="Menu <?= e(NAMA_ROLE[$u['role']]) ?>">
      <?php foreach ($menu as [$label, $path]): ?>
        <?php if ($path === null): ?>
          <span class="side__item side__item--off" aria-disabled="true"><?= ikon_menu($label) ?><span class="side__label"><?= e($label) ?></span><small class="side__segera">Segera</small></span>
        <?php else: ?>
          <?php $aktif = rute_sekarang() . '.php' === $path || ($menuAktif ?? '') === $path; ?>
          <a class="side__item<?= $aktif ? ' is-aktif' : '' ?>" href="<?= e(url($path)) ?>"<?= $aktif ? ' aria-current="page"' : '' ?>><?= ikon_menu($label) ?><span class="side__label"><?= e($label) ?></span><?php if (!empty($lencana[$path])): ?><span class="side__badge"><?= (int) $lencana[$path] ?><span class="sr"> perlu tindakan</span></span><?php endif; ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="side__user">
      <div class="side__profil">
        <span class="avatar" aria-hidden="true"><?= e(inisial($u['nama'])) ?></span>
        <span class="side__nama"><strong><?= e($u['nama']) ?></strong><small><?= e(NAMA_ROLE[$u['role']]) ?></small><?php if ($profilKet !== ''): ?><small class="side__ket"><?= e($profilKet) ?></small><?php endif; ?></span>
      </div>
      <a class="side__item<?= rute_sekarang() === 'ganti-password' ? ' is-aktif' : '' ?>" href="<?= e(url('ganti-password.php')) ?>"><?= ikon('lock', 20) ?><span class="side__label">Ganti password</span></a>
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="btn btn--ghost btn--blok" type="submit"><?= ikon('log-out', 18) ?>Keluar</button>
      </form>
    </div>
  </aside>
  <div class="side__lapis" data-tutup-menu hidden></div>
  <div class="kolom">
    <header class="topbar">
      <button class="topbar__menu" type="button" data-buka-menu aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"><?= ikon('menu', 24) ?></button>
      <nav class="topbar__jejak" aria-label="Lokasi halaman">
        <span><?= e(NAMA_ROLE[$u['role']]) ?></span>
        <?= ikon('chevron-right', 16) ?>
        <strong aria-current="page"><?= e($judul) ?></strong>
      </nav>
      <?php $notifAktif = rute_sekarang() === 'notifikasi'; ?>
      <a class="topbar__notif<?= $notifAktif ? ' is-aktif' : '' ?>" href="<?= e(url('notifikasi.php')) ?>"<?= $notifAktif ? ' aria-current="page"' : '' ?> aria-label="Notifikasi<?= $notifBelum > 0 ? ', ' . $notifBelum . ' belum dibaca' : '' ?>">
        <?= ikon('bell', 22) ?>
        <?php if ($notifBelum > 0): ?><span class="topbar__notif-angka" aria-hidden="true"><?= $notifBelum > 99 ? '99+' : $notifBelum ?></span><?php endif; ?>
      </a>
      <span class="topbar__user"><span class="avatar avatar--kecil" aria-hidden="true"><?= e(inisial($u['nama'])) ?></span><span class="topbar__nama"><?= e($u['nama']) ?></span></span>
    </header>
  <main class="isi" id="konten">
<?php if ($pesanFlash = flash_get()): ?>
    <p class="ok" role="status"><?= ikon('check-circle', 20) ?><span><?= e($pesanFlash) ?></span></p>
<?php endif; ?>
