<?php
require __DIR__ . '/../layouts/dash_header.php';
?>

<div class="judul-halaman">
  <h1>Ajukan pengaduan</h1>
  <p>Ceritakan masalahmu selengkap mungkin. Kamu akan mendapat nomor tiket setelah laporan terkirim.</p>
</div>

<div class="form-grid">
  <div class="panel">
    <?php if ($gagal): ?>
      <div class="alert" role="alert" data-galat tabindex="-1">
        <?= ikon('alert', 20) ?>
        <div>
          <p>Pengaduan gagal dikirim. Periksa kembali isian dan bukti, lalu coba lagi.</p>
          <?php if (DEBUG && $sebab): ?>
            <ul>
              <?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" action="ajukan.php" enctype="multipart/form-data" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="medan">
        <label for="id_jenis">Jenis pengaduan</label>
        <select id="id_jenis" name="id_jenis" required>
          <option value="">Pilih jenis pengaduan</option>
          <?php foreach ($daftarJenis as $j): ?>
            <option value="<?= (int) $j['id_jenis'] ?>" data-rahasia="<?= !empty($j['boleh_rahasia']) ? '1' : '0' ?>" <?= (int) $j['id_jenis'] === $in['id_jenis'] ? 'selected' : '' ?>>
              <?= e($j['nama']) ?> (<?= e($j['unit']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="medan">
        <label for="judul">Judul</label>
        <input id="judul" name="judul" value="<?= e($in['judul']) ?>" minlength="10" maxlength="100" required aria-describedby="judul-bantu">
        <p class="bantu" id="judul-bantu"><span>10 sampai 100 karakter.</span> <span class="hitung" data-hitung="judul" data-min="10" data-maks="100" aria-live="off"></span></p>
      </div>

      <div class="medan">
        <label for="tanggal">Tanggal kejadian</label>
        <input id="tanggal" name="tanggal" type="date" value="<?= e($in['tanggal']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
      </div>

      <div class="medan">
        <label for="deskripsi">Kronologi</label>
        <textarea id="deskripsi" name="deskripsi" minlength="30" required aria-describedby="deskripsi-bantu"><?= e($in['deskripsi']) ?></textarea>
        <p class="bantu" id="deskripsi-bantu"><span>Minimal 30 karakter. Ceritakan apa yang terjadi, kapan, dan di mana.</span> <span class="hitung" data-hitung="deskripsi" data-min="30" aria-live="off"></span></p>
      </div>

      <div class="medan">
        <label for="bukti">Bukti pendukung <span class="opsional">(opsional)</span></label>
        <div class="dropzone" data-dropzone>
          <input id="bukti" name="bukti[]" type="file" multiple accept=".jpg,.jpeg,.png,.pdf" aria-describedby="bukti-bantu">
          <span class="dropzone__ikon"><?= ikon('upload', 26) ?></span>
          <span class="dropzone__teks"><strong>Pilih file</strong> atau seret ke sini</span>
          <span class="dropzone__aturan" id="bukti-bantu">Maksimal 5 file, 5 MB per file. Format JPG, PNG, atau PDF.</span>
        </div>
        <ul class="berkas" data-daftar-berkas aria-live="polite"></ul>
      </div>

      <label class="opsi" for="rahasia" data-opsi-rahasia>
        <input id="rahasia" name="rahasia" type="checkbox" value="1" <?= $in['rahasia'] ? 'checked' : '' ?>>
        <span class="opsi__isi">
          <span class="opsi__judul"><?= ikon('lock', 18) ?>Rahasiakan identitasku</span>
          <span class="opsi__ket">Hanya berlaku untuk jenis PPKPT.</span>
        </span>
      </label>

      <button class="btn btn--lg" type="submit">Kirim pengaduan</button>
    </form>
  </div>

  <aside class="panel panel--info" aria-label="Panduan mengisi">
    <h2>Sebelum mengirim</h2>
    <ul class="daftar-cek">
      <li><?= ikon('check', 18) ?><span>Tulis judul yang singkat dan jelas, 10 sampai 100 karakter.</span></li>
      <li><?= ikon('check', 18) ?><span>Ceritakan kronologi: apa yang terjadi, kapan, dan di mana.</span></li>
      <li><?= ikon('check', 18) ?><span>Lampirkan bukti bila ada: foto atau PDF, maksimal 5 file.</span></li>
      <li><?= ikon('check', 18) ?><span>Untuk kasus PPKPT, kamu bisa merahasiakan identitas.</span></li>
    </ul>
    <p class="panel__catatan"><?= ikon('info', 18) ?><span>Setelah terkirim, pantau tahapnya di menu Status pengaduan.</span></p>
  </aside>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
