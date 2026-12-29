<?php
require __DIR__ . '/../layouts/header.php';
?>
<main id="konten" class="auth">
  <section class="auth__panel on-dark" aria-labelledby="auth-judul-panel">
    <div class="auth__panel-isi">
      <p class="eyebrow">Selamat datang di <?= e($app['nama']) ?></p>
      <h2 id="auth-judul-panel">Pantau laporanmu dari awal sampai selesai.</h2>
      <ul class="auth__poin">
        <li><?= ikon('ticket', 22) ?><span>Setiap laporan mendapat nomor tiket.</span></li>
        <li><?= ikon('refresh', 22) ?><span>Status diperbarui di setiap tahap penanganan.</span></li>
        <li><?= ikon('lock', 22) ?><span>Identitas bisa dirahasiakan untuk kasus PPKPT.</span></li>
      </ul>
    </div>
  </section>

  <section class="auth__form">
    <div class="auth__kartu">
      <div class="auth__logo"><?= logo_mark(48) ?><?= brand_nama() ?></div>
      <h1>Masuk</h1>
      <p class="auth__lead">Gunakan akun kampusmu untuk mengajukan atau memantau pengaduan.</p>
      <?php if ($galat !== null): ?>
        <p class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
      <?php endif; ?>
      <form method="post" action="<?= e(url('login.php')) ?>" class="form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
        <div class="medan">
          <label for="username">NIM atau username</label>
          <input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="medan">
          <label for="password">Password</label>
          <div class="sandi">
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="sandi__tombol" type="button" data-toggle-sandi="password" aria-label="Tampilkan password" aria-pressed="false">
              <span class="sandi__buka"><?= ikon('eye', 20) ?></span>
              <span class="sandi__tutup"><?= ikon('eye-off', 20) ?></span>
            </button>
          </div>
        </div>
        <button class="btn btn--lg btn--blok" type="submit">Masuk</button>
      </form>
      <div class="auth__tautan">
        <p><a href="<?= e(url('index.php')) ?>">Kembali ke beranda</a></p>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
