<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Ganti password</h1>
  <p>Pakai password yang hanya kamu yang tahu. Jangan sama dengan password akun lain.</p>
</div>

<div class="form-grid">
  <div class="panel">
    <?php if ($wajib): ?>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Demi keamanan, ganti password awalmu dulu sebelum memakai fitur lain.</span></p>
    <?php endif; ?>
    <?php if ($sebab): ?>
      <div class="alert" role="alert" data-galat tabindex="-1">
        <?= ikon('alert', 20) ?>
        <ul>
          <?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('ganti-password.php')) ?>" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php foreach ([['lama', 'Password saat ini', 'current-password'], ['baru', 'Password baru', 'new-password'], ['ulang', 'Ulangi password baru', 'new-password']] as [$nama, $label, $auto]): ?>
        <div class="medan">
          <label for="<?= e($nama) ?>"><?= e($label) ?></label>
          <div class="sandi">
            <input id="<?= e($nama) ?>" name="<?= e($nama) ?>" type="password" autocomplete="<?= e($auto) ?>" required<?= $nama === 'baru' ? ' minlength="8" maxlength="72"' : '' ?>>
            <button class="sandi__tombol" type="button" data-toggle-sandi="<?= e($nama) ?>" aria-label="Tampilkan password" aria-pressed="false">
              <span class="sandi__buka"><?= ikon('eye', 20) ?></span>
              <span class="sandi__tutup"><?= ikon('eye-off', 20) ?></span>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
      <button class="btn btn--lg" type="submit">Simpan password baru</button>
    </form>
  </div>

  <aside class="panel panel--info" aria-label="Ketentuan password">
    <h2>Ketentuan</h2>
    <ul class="daftar-cek">
      <li><?= ikon('check', 18) ?><span>Minimal 8 karakter.</span></li>
      <li><?= ikon('check', 18) ?><span>Mengandung huruf dan angka.</span></li>
      <li><?= ikon('check', 18) ?><span>Tidak sama dengan NIM atau username.</span></li>
      <li><?= ikon('check', 18) ?><span>Berbeda dari password sebelumnya.</span></li>
    </ul>
  </aside>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
