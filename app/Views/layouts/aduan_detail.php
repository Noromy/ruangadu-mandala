<?php // Ringkasan satu aduan untuk admin dan pihak terkait. Butuh: $aduan, $bukti
// Identitas pelapor tampil bila aduan tidak rahasia, atau bila ambil_aduan() dipanggil dengan izin identitas (Satgas yang ditugasi)
$tampilIdentitas = !$aduan['rahasia'] || !empty($aduan['identitas_terbuka']);
$waPelapor  = $tampilIdentitas && !empty($aduan['no_hp']) ? normalisasi_wa((string) $aduan['no_hp']) : '';
$surelPelapor = $tampilIdentitas && !empty($aduan['email']) && filter_var($aduan['email'], FILTER_VALIDATE_EMAIL) ? (string) $aduan['email'] : '';
$prodiTeks  = $tampilIdentitas && !empty($aduan['prodi']) ? $aduan['prodi'] . (!empty($aduan['jenjang']) ? ' (' . $aduan['jenjang'] . ')' : '') : '';
?>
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
    <dt>Prioritas</dt>
    <dd><?php if ($aduan['prioritas']): ?><span class="lencana lencana--<?= e($aduan['prioritas']) ?>"><?= e(ucfirst($aduan['prioritas'])) ?></span><?php else: ?><span class="redam">Belum ditentukan</span><?php endif; ?></dd>
  </dl>

  <h3 class="sub-kecil" id="judul-pelapor">Pelapor</h3>
  <div class="pelapor" aria-labelledby="judul-pelapor">
    <?php if ($tampilIdentitas): ?>
      <div class="pelapor__kepala">
        <span class="avatar avatar--besar" aria-hidden="true"><?= e(inisial((string) $aduan['pelapor'])) ?></span>
        <div class="pelapor__id">
          <p class="pelapor__nama">
            <strong><?= e((string) $aduan['pelapor']) ?></strong>
            <span class="chip-nim">NIM <?= e((string) $aduan['nim']) ?></span>
            <?php if ($aduan['rahasia']): ?><span class="lencana lencana--rahasia"><?= ikon('lock', 14) ?>Dirahasiakan</span><?php endif; ?>
          </p>
          <p class="pelapor__prodi">
            <?= $prodiTeks !== '' ? e($prodiTeks) : '<span>Program studi belum diisi</span>' ?>
            <?php if (!empty($aduan['fakultas'])): ?> &middot; <?= e((string) $aduan['fakultas']) ?><?php endif; ?>
          </p>
        </div>
      </div>
      <dl class="info info--pelapor">
        <dt>Angkatan</dt><dd><?= $aduan['angkatan'] ? e((string) $aduan['angkatan']) : '<span class="redam">-</span>' ?></dd>
        <dt>Semester</dt><dd><?= !empty($aduan['semester']) ? e((string) $aduan['semester']) : '<span class="redam">-</span>' ?></dd>
        <dt>Status</dt><dd><?= !empty($aduan['status_mhs']) ? e(ucfirst((string) $aduan['status_mhs'])) : '<span class="redam">-</span>' ?></dd>
        <dt>Kontak</dt>
        <dd>
          <?php if ($waPelapor !== '' || $surelPelapor !== ''): ?>
            <span class="kontak">
              <?php if ($waPelapor !== ''): ?>
                <a class="kontak__tombol" href="https://wa.me/<?= e($waPelapor) ?>" target="_blank" rel="noopener">
                  <?= ikon('phone', 20) ?><span><strong><?= e((string) $aduan['no_hp']) ?></strong><small>Chat WhatsApp</small></span>
                </a>
              <?php endif; ?>
              <?php if ($surelPelapor !== ''): ?>
                <a class="kontak__tombol" href="mailto:<?= e($surelPelapor) ?>">
                  <?= ikon('mail', 20) ?><span><strong><?= e($surelPelapor) ?></strong><small>Kirim email</small></span>
                </a>
              <?php endif; ?>
            </span>
          <?php else: ?>
            <span class="redam">Belum diisi</span>
          <?php endif; ?>
        </dd>
      </dl>
      <?php if ($aduan['rahasia']): ?>
        <p class="redam pelapor__catatan">Identitas ini dirahasiakan dari Admin dan pihak lain. Jangan disebarkan.</p>
      <?php endif; ?>
    <?php else: ?>
      <p class="pelapor__rahasia"><span class="lencana lencana--rahasia"><?= ikon('lock', 14) ?>Dirahasiakan</span> <span class="redam">Identitas pelapor tidak ditampilkan.</span></p>
    <?php endif; ?>
  </div>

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
