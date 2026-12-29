<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman">
  <h1>Detail aduan</h1>
  <p>Seluruh riwayat satu aduan. Halaman ini hanya untuk dibaca; tindakan ada di panel kanan.</p>
</div>

<div class="detail-grid">
  <div class="detail-grid__utama">
    <?php require __DIR__ . '/../layouts/aduan_detail.php'; ?>

    <?php if ($klarifikasi): ?>
      <section class="panel" aria-labelledby="judul-klarifikasi">
        <h2 class="sub-judul" id="judul-klarifikasi">Klarifikasi</h2>
        <?php require __DIR__ . '/../layouts/klarifikasi_riwayat.php'; ?>
      </section>
    <?php endif; ?>

    <section class="panel" aria-labelledby="judul-disposisi">
      <h2 class="sub-judul" id="judul-disposisi">Penugasan (disposisi)</h2>
      <?php if ($disposisi): ?>
        <?php foreach ($disposisi as $d): ?>
          <div class="catatan-admin">
            <p><strong><?= e($d['pihak']) ?></strong> <span class="redam">(<?= e($d['unit']) ?>)</span> &middot; prioritas <?= e($d['prioritas']) ?></p>
            <?php if ($d['instruksi']): ?><p><?= e($d['instruksi']) ?></p><?php endif; ?>
            <small>Oleh <?= e($d['oleh']) ?> &middot; <?= e(date('d/m/Y H:i', strtotime($d['dibuat_pada']))) ?></small>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="redam">Belum pernah diteruskan.</p>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-tanggapan">
      <h2 class="sub-judul" id="judul-tanggapan">Tanggapan untuk pelapor</h2>
      <?php if ($tanggapan): ?>
        <?php require __DIR__ . '/../layouts/tanggapan_daftar.php'; ?>
      <?php else: ?>
        <p class="redam">Belum ada tanggapan.</p>
      <?php endif; ?>
    </section>

    <?php foreach ($daftarBanding as $bd): ?>
      <section class="panel" aria-labelledby="judul-banding-<?= (int) $bd['urutan'] ?>">
        <h2 class="sub-judul" id="judul-banding-<?= (int) $bd['urutan'] ?>">Banding ke-<?= (int) $bd['urutan'] ?></h2>
        <div class="qa__tanya"><p><?= e($bd['alasan']) ?></p><small>Alasan pelapor &middot; <?= e(date('d/m/Y H:i', strtotime($bd['dibuat_pada']))) ?></small></div>
        <?php if ($bd['keputusan']): ?>
          <div class="qa__jawab"><p><strong><?= $bd['keputusan'] === 'diterima' ? 'Diterima.' : 'Ditolak.' ?></strong> <?= e($bd['alasan_putusan']) ?></p><small>Keputusan Admin</small></div>
        <?php else: ?>
          <p class="redam qa__belum">Menunggu keputusan.</p>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>

    <?php if ($rating): ?>
      <section class="panel" aria-labelledby="judul-rating">
        <h2 class="sub-judul" id="judul-rating">Penilaian pelapor</h2>
        <p class="nilai-baris"><?= bintang((int) $rating['nilai']) ?> <strong><?= (int) $rating['nilai'] ?>/5</strong></p>
        <?php if ($rating['umpan_balik']): ?><p class="kronologi"><?= e($rating['umpan_balik']) ?></p><?php endif; ?>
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
    <?php if ($status === 'Baru'): ?>
      <p class="redam">Aduan baru menunggu verifikasi.</p>
      <a class="btn btn--blok" href="<?= e(url('admin/verifikasi-aduan.php?id=' . $id)) ?>">Verifikasi aduan</a>
    <?php elseif ($lewatTenggat): ?>
      <p class="pemberitahuan"><?= ikon('clock', 20) ?><span>Pelapor belum menjawab klarifikasi sampai tenggat.</span></p>
      <a class="btn btn--blok" href="<?= e(url('admin/verifikasi-aduan.php?id=' . $id)) ?>">Tolak, tidak dijawab</a>
    <?php elseif ($status === 'Terverifikasi' || $status === 'Diproses ulang'): ?>
      <p class="redam">Siap diteruskan ke pihak terkait.</p>
      <a class="btn btn--blok" href="<?= e(url('admin/teruskan.php?id=' . $id)) ?>">Teruskan aduan</a>
    <?php elseif ($status === 'Diproses'): ?>
      <p class="redam">Sedang ditangani. Alihkan bila petugas atau unitnya perlu diganti.</p>
      <a class="btn btn--line btn--blok" href="<?= e(url('admin/teruskan.php?id=' . $id)) ?>">Alihkan aduan</a>
    <?php elseif ($status === 'Banding'): ?>
      <p class="redam">Pelapor mengajukan banding.</p>
      <a class="btn btn--blok" href="<?= e(url('admin/tinjau-banding.php?id=' . $id)) ?>">Tinjau banding</a>
    <?php elseif ($bisaDitutup): ?>
      <p class="redam">Siap ditutup dan diarsipkan.</p>
      <a class="btn btn--blok" href="<?= e(url('admin/penutupan.php')) ?>">Ke Menutup tiket</a>
    <?php else: ?>
      <p class="pemberitahuan"><?= ikon('info', 20) ?><span>Tidak ada tindakan untuk status <strong><?= e($status) ?></strong>.</span></p>
    <?php endif; ?>
    <a class="btn btn--line btn--blok aksi-kembali" href="<?= e(url('admin/daftar-aduan.php')) ?>">Kembali ke Daftar aduan</a>
  </aside>
</div>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
