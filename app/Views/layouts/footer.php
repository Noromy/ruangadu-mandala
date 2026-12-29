</main>
<footer class="foot on-dark">
  <div class="wrap foot__in">
    <div class="foot__merek">
      <a class="brand brand--terang" href="<?= e(url('index.php')) ?>" aria-label="<?= e($app['nama']) ?>, ke beranda">
        <?= logo_mark(44) ?>
        <?= brand_nama() ?>
      </a>
      <p><?= e($app['tagline']) ?>. Sampaikan laporan, pantau penanganannya, dan nilai hasilnya.</p>
      <?php if ($lk = logo_kampus(40)): ?>
        <div class="foot__kampus"><?= $lk ?><span>Untuk mahasiswa<br><?= e($app['kampus']) ?></span></div>
      <?php endif; ?>
    </div>
    <div>
      <h3>Kontak</h3>
      <ul class="foot__daftar">
        <li><?= ikon('map-pin', 18) ?><span><?= e($app['alamat']) ?></span></li>
        <li><?= ikon('phone', 18) ?><span><?= e($app['telepon']) ?></span></li>
        <li><?= ikon('mail', 18) ?><a href="mailto:<?= e($app['email']) ?>"><?= e($app['email']) ?></a></li>
        <li><?= ikon('clock', 18) ?><span><?= e($app['jam']) ?></span></li>
      </ul>
    </div>
    <div>
      <h3>Tautan</h3>
      <ul class="foot__daftar foot__daftar--tautan">
        <li><a href="<?= e(url('index.php#alur')) ?>">Cara lapor</a></li>
        <li><a href="<?= e(url('index.php#faq')) ?>">Pertanyaan umum</a></li>
        <li><a href="<?= e(url('login.php')) ?>">Masuk</a></li>
      </ul>
    </div>
  </div>
  <div class="foot__hak"><div class="wrap"><p>&copy; <?= date('Y') ?> <?= e($app['nama']) ?> &middot; <?= e($app['kampus']) ?>. Dikembangkan oleh Jeswin.</p></div></div>
</footer>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= versi('assets/js/app.js') ?>" defer></script>
</body>
</html>
