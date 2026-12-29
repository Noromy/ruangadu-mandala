<?php $rute = function_exists('rute_sekarang') ? rute_sekarang() : ''; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? $app['nama']) ?></title>
<meta name="description" content="<?= e($app['deskripsi']) ?>">
<meta name="theme-color" content="#F7F5F0">
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
<link rel="icon" type="image/png" href="<?= e(url('assets/images/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= versi('assets/css/style.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="lewati" href="#konten">Lewati ke konten</a>
<header class="nav" data-nav>
  <div class="wrap nav__in">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($app['nama']) ?>, ke beranda">
      <?= logo_mark(44) ?>
      <?= brand_nama() ?>
    </a>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="menu-utama">
      <span class="sr">Menu</span>
      <span class="nav__ikon nav__ikon--buka"><?= ikon('menu', 24) ?></span>
      <span class="nav__ikon nav__ikon--tutup"><?= ikon('x', 24) ?></span>
    </button>
    <div class="nav__panel" id="menu-utama">
      <nav class="nav__links" aria-label="Navigasi utama">
        <a href="<?= e(url('index.php')) ?>"<?= $rute === '' ? ' aria-current="page"' : '' ?>>Beranda</a>
        <a href="<?= e(url('index.php#alur')) ?>">Cara lapor</a>
        <a href="<?= e(url('index.php#tentang')) ?>">Tentang</a>
        <a href="<?= e(url('index.php#faq')) ?>">Bantuan</a>
      </nav>
      <div class="nav__aksi">
        <a class="btn btn--line" href="<?= e(url('login.php')) ?>">Masuk</a>
        <a class="btn" href="<?= e(url('mahasiswa/ajukan.php')) ?>">Lapor sekarang</a>
      </div>
    </div>
  </div>
</header>
