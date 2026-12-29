<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<?php if ($id <= 0): ?>

<div class="judul-halaman">
  <h1>Menindaklanjuti pengaduan</h1>
  <p>Aduan yang ditugaskan kepadamu dan perlu dikerjakan. Prioritas tinggi di atas, lalu yang paling lama menunggu. Batas tindak lanjut <?= (int) SLA_TINDAK_LANJUT_HARI ?> hari kerja.</p>
</div>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php elseif (!$antrean): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('check-circle', 28) ?></span>
    <p>Tidak ada aduan yang perlu ditindaklanjuti. Semua riwayat ada di <a href="<?= e(url('pihak-terkait/diteruskan.php')) ?>">Pengaduan diteruskan</a>.</p>
  </div>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead><tr><th scope="col">Nomor tiket</th><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Prioritas</th><th scope="col">Status</th><th scope="col">Batas waktu</th><th scope="col"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        <?php foreach ($antrean as $a): ?>
          <tr>
            <td data-label="Nomor tiket"><span class="no-tiket"><?= e($a['nomor_tiket']) ?></span></td>
            <td data-label="Judul"><?= e($a['judul']) ?></td>
            <td data-label="Jenis"><?= e($a['jenis']) ?></td>
            <td data-label="Prioritas"><span class="lencana lencana--<?= e($a['prioritas']) ?>"><?= e(ucfirst($a['prioritas'])) ?></span></td>
            <td data-label="Status"><span class="status <?= e(kelas_status($a['status'])) ?>"><?= e($a['status']) ?></span><?php if ($a['menunggu_jawaban']): ?> <span class="lencana lencana--waktu"><?= ikon('clock', 16) ?>Menunggu jawaban pelapor</span><?php endif; ?></td>
            <td data-label="Batas waktu"><?= sla_badge($a['sejak'], SLA_TINDAK_LANJUT_HARI) ?></td>
            <td data-label="Aksi"><a class="btn btn--line" href="<?= e(url('pihak-terkait/tindak-lanjut.php?id=' . $a['id_pengaduan'])) ?>">Tindaklanjuti</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php else: ?>

<div class="judul-halaman">
  <h1>Tindak lanjut aduan</h1>
  <p>Baca aduan dan instruksi Admin, beri tahu pelapor, lalu ubah status bila sudah tuntas.</p>
</div>

<div class="detail-grid">
  <div class="detail-grid__utama">
    <?php require __DIR__ . '/../layouts/aduan_detail.php'; ?>

    <section class="panel" aria-labelledby="judul-instruksi">
      <h2 class="sub-judul" id="judul-instruksi">Instruksi Admin</h2>
      <div class="catatan-admin">
        <?php if ($disposisi['instruksi']): ?><p><?= e($disposisi['instruksi']) ?></p><?php else: ?><p class="redam">Tidak ada instruksi khusus.</p><?php endif; ?>
        <small>Prioritas <?= e($disposisi['prioritas']) ?> &middot; diteruskan oleh <?= e($disposisi['oleh']) ?> pada <?= e(date('d/m/Y H:i', strtotime($disposisi['dibuat_pada']))) ?></small>
      </div>
    </section>

    <?php if ($banding && $banding['keputusan'] === 'diterima'): ?>
      <section class="panel" aria-labelledby="judul-banding">
        <h2 class="sub-judul" id="judul-banding">Banding diterima</h2>
        <p class="redam">Pelapor belum puas dengan penanganan sebelumnya. Perhatikan alasannya saat menindaklanjuti ulang.</p>
        <div class="qa__tanya"><p><?= e($banding['alasan']) ?></p><small>Alasan banding pelapor</small></div>
        <div class="qa__jawab"><p><?= e($banding['alasan_putusan']) ?></p><small>Keputusan Admin</small></div>
      </section>
    <?php endif; ?>

    <section class="panel" aria-labelledby="judul-tanggapan">
      <h2 class="sub-judul" id="judul-tanggapan">Tanggapan untuk pelapor</h2>
      <?php if ($tanggapan): ?>
        <?php require __DIR__ . '/../layouts/tanggapan_daftar.php'; ?>
      <?php else: ?>
        <p class="redam">Belum ada tanggapan.</p>
      <?php endif; ?>
    </section>

    <?php if ($klarifikasi): ?>
      <section class="panel" aria-labelledby="judul-klarifikasi">
        <h2 class="sub-judul" id="judul-klarifikasi">Klarifikasi dengan pelapor</h2>
        <?php require __DIR__ . '/../layouts/klarifikasi_riwayat.php'; ?>
      </section>
    <?php endif; ?>

    <section class="panel" aria-labelledby="judul-riwayat">
      <h2 class="sub-judul" id="judul-riwayat">Riwayat status</h2>
      <ol class="tahap">
        <?php foreach ($riwayat as $i => $r): ?>
          <li class="<?= ($i === count($riwayat) - 1 && $r['status'] !== 'Selesai') ? 'now' : 'done' ?>" style="--i:<?= (int) $i ?>">
            <?= e($r['status']) ?>
            <small><?= e(date('d/m/Y H:i', strtotime($r['dibuat_pada']))) ?><?php if ($r['catatan']): ?> &middot; <?= e($r['catatan']) ?><?php endif; ?></small>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <aside class="panel panel--aksi" aria-labelledby="judul-aksi">
    <h2 id="judul-aksi">Tindakan</h2>
    <?php if ($sebab && !in_array($form, ['tanggapan', 'klarifikasi', 'selesai', 'kembalikan'], true)): ?>
      <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?php if (!$bisa): ?>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Aduan berstatus <strong><?= e($aduan['status']) ?></strong>, jadi tidak ada yang perlu kamu kerjakan sekarang.</span></p>
      <a class="btn btn--line btn--blok" href="<?= e(url('pihak-terkait/tindak-lanjut.php')) ?>">Kembali ke antrean</a>
    <?php else: ?>

      <section class="bagian-aksi" aria-labelledby="h-tanggapan">
        <h3 id="h-tanggapan">Tanggapan untuk pelapor</h3>
        <p class="redam">Dibaca langsung oleh pelapor. Tidak mengubah status aduan.</p>
        <?php if ($sebab && $form === 'tanggapan'): ?>
          <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('pihak-terkait/tindak-lanjut.php?id=' . $id)) ?>" class="form" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="tanggapan">
          <div class="medan">
            <label for="isi">Tanggapan</label>
            <textarea id="isi" name="isi" minlength="20" maxlength="2000" required><?= e($in['isi']) ?></textarea>
            <p class="bantu"><span>Jelaskan apa yang sudah dan akan dilakukan. 20 sampai 2000 karakter.</span> <span class="hitung" data-hitung="isi" data-min="20" data-maks="2000" aria-live="off"></span></p>
          </div>
          <div class="medan">
            <label for="bukti-tanggapan">Bukti tanggapan <span class="opsional">(opsional)</span></label>
            <div class="dropzone" data-dropzone>
              <input id="bukti-tanggapan" name="bukti_tanggapan[]" type="file" multiple accept=".jpg,.jpeg,.png,.pdf" aria-describedby="bukti-tanggapan-bantu">
              <span class="dropzone__ikon"><?= ikon('upload', 26) ?></span>
              <span class="dropzone__teks"><strong>Pilih file</strong> atau seret ke sini</span>
              <span class="dropzone__aturan" id="bukti-tanggapan-bantu">Foto atau dokumen yang menguatkan tanggapan, dibaca pelapor. Maksimal 5 file, 5 MB per file. JPG, PNG, atau PDF.</span>
            </div>
            <ul class="berkas" data-daftar-berkas aria-live="polite"></ul>
          </div>
          <button class="btn" type="submit">Kirim tanggapan</button>
        </form>
      </section>

      <section class="bagian-aksi" aria-labelledby="h-klarifikasi">
        <h3 id="h-klarifikasi">Minta klarifikasi tambahan</h3>
        <?php if ($menungguJawaban): ?>
          <p class="pemberitahuan"><?= ikon('clock', 20) ?><span>Pertanyaanmu belum dijawab pelapor. Kamu bisa bertanya lagi setelah dijawab.</span></p>
        <?php else: ?>
          <p class="redam">Tanyakan hal yang belum jelas kepada pelapor. Pelapor diberi tahu dan menjawab di halaman Klarifikasi tambahan. Tidak mengubah status aduan.</p>
          <?php if ($sebab && $form === 'klarifikasi'): ?>
            <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
          <?php endif; ?>
          <form method="post" action="<?= e(url('pihak-terkait/tindak-lanjut.php?id=' . $id)) ?>" class="form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="klarifikasi">
            <div class="medan">
              <label for="pertanyaan">Pertanyaan untuk pelapor</label>
              <textarea id="pertanyaan" name="pertanyaan" minlength="10" maxlength="1000" required><?= e($in['pertanyaan']) ?></textarea>
              <p class="bantu"><span>Tulis spesifik agar mudah dijawab. 10 sampai 1000 karakter.</span> <span class="hitung" data-hitung="pertanyaan" data-min="10" data-maks="1000" aria-live="off"></span></p>
            </div>
            <button class="btn btn--line" type="submit"><?= ikon('message', 18) ?>Kirim pertanyaan</button>
          </form>
        <?php endif; ?>
      </section>

      <section class="bagian-aksi" aria-labelledby="h-status">
        <h3 id="h-status">Ubah status</h3>
        <?php if ($sebab && ($form === 'selesai' || $form === 'kembalikan')): ?>
          <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php if ($jumlahTanggapan > 0): ?>
          <form method="post" action="<?= e(url('pihak-terkait/tindak-lanjut.php?id=' . $id)) ?>" class="form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="selesai">
            <button class="btn" type="submit"><?= ikon('check-circle', 18) ?>Tandai selesai ditangani</button>
          </form>
        <?php else: ?>
          <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Kirim tanggapan untuk pelapor dulu, baru aduan bisa ditandai selesai ditangani.</span></p>
          <button class="btn" type="button" disabled><?= ikon('check-circle', 18) ?>Tandai selesai ditangani</button>
        <?php endif; ?>

        <details class="lipat">
          <summary>Bukan wewenang unit saya? Kembalikan ke Admin</summary>
          <form method="post" action="<?= e(url('pihak-terkait/tindak-lanjut.php?id=' . $id)) ?>" class="form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="kembalikan">
            <div class="medan">
              <label for="alasan">Alasan pengembalian</label>
              <textarea id="alasan" name="alasan" maxlength="500" required><?= e($in['alasan']) ?></textarea>
              <p class="bantu"><span>Dibaca Admin untuk meneruskan ke unit yang tepat. 10 sampai 500 karakter.</span> <span class="hitung" data-hitung="alasan" data-min="10" data-maks="500" aria-live="off"></span></p>
            </div>
            <button class="btn btn--line" type="submit">Kembalikan ke Admin</button>
          </form>
        </details>
      </section>
    <?php endif; ?>
  </aside>
</div>

<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
