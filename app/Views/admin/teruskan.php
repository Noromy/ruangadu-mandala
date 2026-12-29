<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1><?= $dialihkan ? 'Alihkan aduan' : 'Teruskan aduan' ?></h1>
  <p><?= $dialihkan ? 'Aduan ini sedang ditangani. Pilih petugas atau unit pengganti, lalu jelaskan alasannya di instruksi.' : 'Pilih pihak terkait yang akan menangani, tentukan prioritas, lalu tulis instruksi bila perlu.' ?></p>
</div>

<div class="detail-grid">
  <div class="detail-grid__utama">
    <?php require __DIR__ . '/../layouts/aduan_detail.php'; ?>
  </div>

  <aside class="panel panel--aksi" aria-labelledby="judul-aksi">
    <h2 id="judul-aksi"><?= $dialihkan ? 'Pengalihan' : 'Disposisi' ?></h2>
    <?php if ($sebab): ?>
      <div class="alert" role="alert" data-galat tabindex="-1">
        <?= ikon('alert', 20) ?>
        <ul>
          <?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!$bisa): ?>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Aduan berstatus <strong><?= e($aduan['status']) ?></strong>, jadi tidak bisa diteruskan atau dialihkan.</span></p>
      <a class="btn btn--line btn--blok" href="<?= e(url('admin/meneruskan.php')) ?>">Kembali ke daftar</a>
    <?php elseif (!$daftarPihak): ?>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Belum ada akun pihak terkait yang aktif. Tambahkan lewat <code>database/import-staf.php</code> atau <code>database/seed.php</code>.</span></p>
    <?php else: ?>
      <form method="post" action="<?= e(url('admin/teruskan.php?id=' . $id)) ?>" class="form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="medan">
          <label for="id_pihak">Diteruskan ke</label>
          <select id="id_pihak" name="id_pihak" required>
            <option value="">Pilih pihak terkait</option>
            <?php foreach ($kelompokPihak as [$labelKelompok, $anggota]): ?>
              <?php if ($anggota): ?>
                <optgroup label="<?= e($labelKelompok) ?>">
                  <?php foreach ($anggota as $p): ?>
                    <option value="<?= (int) $p['id_users'] ?>" <?= (int) $p['id_users'] === $in['id_pihak'] ? 'selected' : '' ?><?= ($dialihkan && (int) $p['id_users'] === $petugasKini) ? ' disabled' : '' ?>><?= e($p['nama']) ?> (<?= e($p['unit']) ?>)<?= ($dialihkan && (int) $p['id_users'] === $petugasKini) ? ' - petugas saat ini' : '' ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
        </div>

        <fieldset class="medan medan--set">
          <legend>Prioritas</legend>
          <div class="pilihan">
            <?php foreach (DAFTAR_PRIORITAS as $pr): ?>
              <label class="pilih"><input type="radio" name="prioritas" value="<?= e($pr) ?>" <?= $in['prioritas'] === $pr ? 'checked' : '' ?> required><span><?= e(ucfirst($pr)) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="medan">
          <label for="instruksi">Instruksi <span class="opsional">(opsional)</span></label>
          <textarea id="instruksi" name="instruksi" maxlength="1000" aria-describedby="instruksi-bantu"><?= e($in['instruksi']) ?></textarea>
          <p class="bantu" id="instruksi-bantu"><span>Apa yang perlu ditangani atau dijawab.</span> <span class="hitung" data-hitung="instruksi" data-min="0" data-maks="1000" aria-live="off"></span></p>
        </div>

        <button class="btn btn--lg btn--blok" type="submit"><?= $dialihkan ? 'Alihkan aduan' : 'Teruskan aduan' ?></button>
      </form>
    <?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
