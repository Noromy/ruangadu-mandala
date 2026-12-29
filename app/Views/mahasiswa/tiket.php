<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Detail pengaduan</h1>
  <p>Pantau sampai mana laporanmu ditangani.</p>
</div>

<div class="tiket-saya">
  <?php if ($aduan['status'] === 'Ditolak'): ?>
    <div class="alert" role="status"><?= ikon('alert', 20) ?><div><p><strong>Laporanmu ditolak.</strong></p><?php if ($alasan): ?><p><?= e($alasan) ?></p><?php endif; ?><?php if ($bisaBanding): ?><p>Tidak setuju? <a href="<?= e(url('mahasiswa/tiket.php?id=' . $id . '&banding=1#banding')) ?>">Ajukan banding</a> dalam <?= (int) BATAS_RESPONS_HARI ?> hari sejak penolakan.</p><?php endif; ?></div></div>
  <?php elseif ($perluJawab && $aduan['status'] === 'Menunggu klarifikasi'): ?>
    <p class="pemberitahuan"><?= ikon('message', 20) ?><span>Admin butuh penjelasan tambahan dari kamu. <a href="<?= e(url('mahasiswa/klarifikasi.php')) ?>">Jawab sekarang</a>.</span></p>
  <?php elseif ($perluJawabPetugas && in_array($aduan['status'], SIAP_DITINDAKLANJUTI, true)): ?>
    <p class="pemberitahuan"><?= ikon('message', 20) ?><span>Petugas yang menangani laporanmu butuh penjelasan tambahan dari kamu. <a href="<?= e(url('mahasiswa/klarifikasi.php')) ?>">Jawab sekarang</a>.</span></p>
  <?php elseif ($perluKonfirmasi): ?>
    <p class="pemberitahuan"><?= ikon('message', 20) ?><span>Tanggapan sudah tersedia. Baca bagian <a href="#tanggapan">Tanggapan</a> di bawah, lalu konfirmasi apakah penanganannya sudah sesuai.</span></p>
  <?php elseif ($bisaNilai): ?>
    <p class="pemberitahuan"><?= ikon('check-circle', 20) ?><span>Penanganan selesai dikonfirmasi. Silakan <a href="#nilai">beri rating dan umpan balik</a> di bawah.</span></p>
  <?php endif; ?>

  <section class="panel" aria-labelledby="judul-aduan">
    <div class="panel__kepala">
      <div>
        <p class="tiket__label">Nomor tiket</p>
        <h2 class="no-tiket-besar" id="judul-aduan"><?= e($aduan['nomor_tiket']) ?></h2>
      </div>
      <span class="status <?= e(kelas_status($aduan['status'])) ?>"><?= e($aduan['status']) ?></span>
    </div>
    <p class="aduan-judul"><?= e($aduan['judul']) ?></p>
    <dl class="info">
      <dt>Jenis</dt><dd><?= e($aduan['jenis']) ?> <span class="redam">(<?= e($aduan['unit']) ?>)</span></dd>
      <dt>Tanggal kejadian</dt><dd><?= e(date('d/m/Y', strtotime($aduan['tanggal_kejadian']))) ?></dd>
      <dt>Diajukan</dt><dd><?= e(date('d/m/Y H:i', strtotime($aduan['dibuat_pada']))) ?></dd>
      <dt>Identitas</dt>
      <dd><?php if ($aduan['rahasia']): ?><span class="lencana lencana--rahasia"><?= ikon('lock', 14) ?>Dirahasiakan</span><?php else: ?>Tidak dirahasiakan<?php endif; ?></dd>
    </dl>
    <h3 class="sub-kecil">Kronologi</h3>
    <p class="kronologi"><?= e($aduan['deskripsi']) ?></p>
    <h3 class="sub-kecil">Bukti</h3>
    <?php if ($bukti): ?>
      <ul class="bukti-daftar">
        <?php foreach ($bukti as $b): ?>
          <li><a href="<?= e(url('bukti.php?id=' . $b['id_bukti'])) ?>" target="_blank" rel="noopener"><?= ikon('file-text', 18) ?><span class="berkas__nama"><?= e($b['nama_asli']) ?></span><small><?= e(ukuran_berkas((int) $b['ukuran'])) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="redam">Tidak ada bukti dilampirkan.</p>
    <?php endif; ?>
  </section>

  <?php if ($klarifikasi): ?>
    <section class="panel" aria-labelledby="judul-klarifikasi">
      <h2 class="sub-judul" id="judul-klarifikasi">Klarifikasi</h2>
      <?php require __DIR__ . '/../layouts/klarifikasi_riwayat.php'; ?>
    </section>
  <?php endif; ?>

  <section class="panel" id="tanggapan" aria-labelledby="judul-tanggapan">
    <h2 class="sub-judul" id="judul-tanggapan">Tanggapan</h2>
    <?php if ($tanggapan): ?>
      <?php require __DIR__ . '/../layouts/tanggapan_daftar.php'; ?>

      <?php if ($perluKonfirmasi): ?>
        <div class="konfirmasi-tanggapan">
          <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Apakah kamu sudah puas dengan tanggapan di atas? Konfirmasi puas untuk membuka form rating dan umpan balik.</span></p>
          <?php if ($sebab && $form === 'konfirmasi_puas'): ?>
            <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
          <?php endif; ?>
          <div class="aksi-ganda">
            <form method="post" action="<?= e(url('mahasiswa/tiket.php?id=' . $id)) ?>">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="konfirmasi_puas">
              <button class="btn" type="submit"><?= ikon('check-circle', 18) ?>Sudah puas, beri penilaian</button>
            </form>
            <?php if ($bisaBanding): ?>
              <a class="btn btn--line" href="<?= e(url('mahasiswa/tiket.php?id=' . $id . '&banding=1#banding')) ?>">Belum puas? Ajukan banding</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p class="redam">Belum ada tanggapan. Tanggapan muncul di sini setelah pihak terkait menanggapi laporanmu.</p>
    <?php endif; ?>
  </section>

  <?php foreach ($daftarBanding as $bd): ?>
    <section class="panel" aria-labelledby="judul-banding-<?= (int) $bd['urutan'] ?>">
      <h2 class="sub-judul" id="judul-banding-<?= (int) $bd['urutan'] ?>">Banding ke-<?= (int) $bd['urutan'] ?></h2>
      <div class="qa__tanya"><p><?= e($bd['alasan']) ?></p><small>Alasan bandingmu &middot; <?= e(date('d/m/Y H:i', strtotime($bd['dibuat_pada']))) ?></small></div>
      <?php if ($bd['keputusan']): ?>
        <div class="qa__jawab"><p><strong><?= $bd['keputusan'] === 'diterima' ? 'Banding diterima.' : 'Banding ditolak.' ?></strong> <?= e($bd['alasan_putusan']) ?></p><small>Keputusan Admin</small></div>
      <?php else: ?>
        <p class="redam qa__belum">Menunggu keputusan Admin.</p>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

  <?php if ($rating): ?>
    <section class="panel" aria-labelledby="judul-rating-ada">
      <h2 class="sub-judul" id="judul-rating-ada">Penilaianmu</h2>
      <p class="nilai-baris"><?= bintang((int) $rating['nilai']) ?> <strong><?= (int) $rating['nilai'] ?>/5</strong></p>
      <?php if ($rating['umpan_balik']): ?><p class="kronologi"><?= e($rating['umpan_balik']) ?></p><?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if ($bisaBanding && ($bukaBanding || $aduan['status'] === 'Ditolak')): ?>
    <section class="panel" id="banding" aria-labelledby="judul-banding">
      <h2 class="sub-judul" id="judul-banding"><?= $aduan['status'] === 'Ditolak' ? 'Tidak setuju? Ajukan banding' : 'Belum puas? Ajukan banding' ?></h2>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Admin akan meninjau alasan keberatanmu. Jika bandingmu <strong>diterima</strong> dan hasilnya masih belum memuaskan, kamu bisa banding lagi; banding yang <strong>ditolak</strong> bersifat final.</span></p>
      <?php if ($sebab && $form === 'banding'): ?>
        <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="post" action="<?= e(url('mahasiswa/tiket.php?id=' . $id)) ?>#banding" class="form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="banding">
        <div class="medan">
          <label for="alasan">Alasan banding</label>
          <textarea id="alasan" name="alasan" minlength="20" maxlength="1000" required><?= e($in['alasan']) ?></textarea>
          <p class="bantu"><span>Jelaskan bagian yang belum terjawab atau belum sesuai. 20 sampai 1000 karakter.</span> <span class="hitung" data-hitung="alasan" data-min="20" data-maks="1000" aria-live="off"></span></p>
        </div>
        <button class="btn btn--line" type="submit">Kirim banding</button>
      </form>
    </section>
  <?php endif; ?>

  <?php if ($bisaNilai): ?>
    <section class="panel" id="nilai" aria-labelledby="judul-nilai">
      <h2 class="sub-judul" id="judul-nilai">Beri penilaian</h2>
      <?php if ($sebab && $form === 'rating'): ?>
        <div class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><ul><?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="post" action="<?= e(url('mahasiswa/tiket.php?id=' . $id)) ?>#nilai" class="form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="rating">
        <fieldset class="medan medan--set">
          <legend>Seberapa puas kamu dengan penanganannya?</legend>
          <div class="pilihan pilihan--nilai">
            <?php foreach ([1, 2, 3, 4, 5] as $n): ?>
              <label class="pilih"><input type="radio" name="nilai" value="<?= $n ?>" <?= $in['nilai'] === $n ? 'checked' : '' ?> required><span><?= $n ?></span></label>
            <?php endforeach; ?>
          </div>
          <p class="bantu"><span>1 = sangat tidak puas, 5 = sangat puas.</span></p>
        </fieldset>
        <div class="medan">
          <label for="umpan_balik">Umpan balik <span class="opsional">(opsional)</span></label>
          <textarea id="umpan_balik" name="umpan_balik" maxlength="1000"><?= e($in['umpan_balik']) ?></textarea>
          <p class="bantu"><span>Apa yang sudah baik, apa yang perlu diperbaiki.</span> <span class="hitung" data-hitung="umpan_balik" data-min="0" data-maks="1000" aria-live="off"></span></p>
        </div>
        <button class="btn" type="submit">Kirim penilaian</button>
      </form>
    </section>
  <?php endif; ?>

  <section class="panel" aria-labelledby="judul-riwayat">
    <h2 class="sub-judul" id="judul-riwayat">Riwayat status</h2>
    <ol class="tahap">
      <?php foreach ($riwayat as $i => $r): ?>
        <li class="<?= ($i === count($riwayat) - 1 && $r['status'] !== 'Selesai') ? 'now' : 'done' ?>" style="--i:<?= (int) $i ?>">
          <?= e($r['status']) ?>
          <small><?= e(date('d/m/Y H:i', strtotime($r['dibuat_pada']))) ?><?php if ($r['status'] === 'Ditolak' && $r['catatan']): ?> &middot; <?= e($r['catatan']) ?><?php endif; ?></small>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
