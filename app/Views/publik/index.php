<?php
require __DIR__ . '/../layouts/header.php';
$ikonPrivasi = ['eye-off', 'lock'];
?>
<main id="konten">

  <section class="hero on-dark">
    <div class="wrap hero__in">
      <div class="hero__teks">
        <p class="hero__jam"><?= ikon('clock', 18) ?> Layanan dibuka <?= e($app['jam']) ?></p>
        <h1>Sampaikan laporanmu ke kampus. <span class="sorot">Pantau sampai selesai.</span></h1>
        <p class="hero__lead">Laporkan masalah akademik, keuangan, kemahasiswaan, atau kekerasan di kampus. Setiap laporan mendapat nomor tiket, jadi kamu selalu tahu sudah sampai mana.</p>
        <p class="aksi">
          <a class="btn btn--terang btn--lg" href="<?= e(url('mahasiswa/ajukan.php')) ?>">Lapor sekarang <?= ikon('arrow-right', 18, 'ikon ikon--maju') ?></a>
          <a class="btn btn--ghost btn--lg" href="#alur">Lihat cara lapor</a>
        </p>
      </div>

      <div class="hero__visual">
        <aside class="tiket" aria-label="Contoh tampilan tiket">
          <div class="tiket__bag tiket__bag--atas">
            <div class="tiket__atas">
              <div>
                <p class="tiket__label">Contoh tiket</p>
                <p class="tiket__no"><?= e($contoh['no']) ?></p>
              </div>
              <span class="status <?= e(kelas_status($tahap[$now])) ?>"><?= e($tahap[$now]) ?></span>
            </div>
            <h2 class="tiket__judul"><?= e($contoh['judul']) ?></h2>
          </div>
          <div class="tiket__bag tiket__bag--bawah">
            <ol class="tahap">
              <?php foreach ($tahap as $i => $t): ?>
                <li class="<?= $i < $now ? 'done' : ($i === $now ? 'now' : '') ?>" style="--i:<?= (int)$i ?>"><?= e($t) ?></li>
              <?php endforeach; ?>
            </ol>
            <div class="bar" aria-hidden="true"><span style="width:<?= (float)$persen ?>%"></span></div>
            <p class="tiket__ket">Tahap <?= (int)($now + 1) ?> dari <?= (int)count($tahap) ?></p>
          </div>
        </aside>
        <p class="melayang melayang--a"><?= ikon('lock', 16) ?>Identitas bisa dirahasiakan</p>
        <p class="melayang melayang--b"><?= ikon('bell', 16) ?>Notifikasi di tiap tahap</p>
      </div>
    </div>
  </section>

  <section class="fakta-bagian" aria-label="Janji layanan">
    <div class="wrap">
      <ul class="fakta" style="list-style:none;padding:0">
        <li class="fakta__item"><span class="chip-ikon"><?= ikon('shield-check', 24) ?></span><span class="fakta__teks"><strong>Verifikasi</strong><span>Maksimal 3 hari kerja</span></span></li>
        <li class="fakta__item"><span class="chip-ikon"><?= ikon('refresh', 24) ?></span><span class="fakta__teks"><strong>Tindak lanjut</strong><span>Maksimal 7 hari kerja</span></span></li>
        <li class="fakta__item"><span class="chip-ikon"><?= ikon('lock', 24) ?></span><span class="fakta__teks"><strong>Kerahasiaan</strong><span>Identitas bisa dirahasiakan untuk kasus PPKPT</span></span></li>
      </ul>
    </div>
  </section>

  <section id="privasi">
    <div class="wrap privasi__in">
      <div class="kepala">
        <p class="eyebrow">Privasi</p>
        <h2>Privasi dan keamanan data</h2>
        <p>Identitas dan bukti laporanmu dikelola dengan akses terbatas. Hanya pihak yang berwenang yang dapat membukanya.</p>
      </div>
      <div class="poin-grid">
        <?php foreach ($privasi as $n => [$judulP, $isiP]): ?>
          <div class="poin">
            <span class="chip-ikon"><?= ikon($ikonPrivasi[$n] ?? 'lock', 24) ?></span>
            <h3><?= e($judulP) ?></h3>
            <p><?= e($isiP) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="kategori" class="alt">
    <div class="wrap">
      <div class="kepala">
        <p class="eyebrow">Kategori</p>
        <h2>Pilih topik masalah</h2>
        <p>Pilih kategori yang paling sesuai. Laporanmu langsung diteruskan ke unit yang menanganinya.</p>
      </div>
      <div class="bento">
        <?php foreach ($kategoriLanding as $k): ?>
          <a class="kartu<?= !empty($k['rahasia']) ? ' kartu--rahasia' : '' ?>" href="<?= e(url($k['tautan'])) ?>">
            <span class="kartu__atas">
              <span class="chip-ikon"><?= ikon($k['ikon'] ?? 'circle', 24) ?></span>
              <?= ikon('arrow-right', 20, 'ikon kartu__panah') ?>
            </span>
            <?php if (!empty($k['rahasia'])): ?><span class="lencana lencana--rahasia"><?= ikon('lock', 14) ?>Bisa dirahasiakan</span><?php endif; ?>
            <h3><?= e($k['nama']) ?></h3>
            <p><?= e($k['isi']) ?></p>
            <span class="unit">Ditangani oleh <?= e($k['unit']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="alur">
    <div class="wrap">
      <div class="kepala">
        <p class="eyebrow">Cara kerja</p>
        <h2>Alur penyelesaian</h2>
        <p>Setiap tahap terlihat dari awal sampai laporanmu selesai.</p>
      </div>
      <ol class="langkah" style="--n:<?= (int)count($alur) ?>">
        <?php foreach ($alur as [$judulA, $isiA, $batas]): ?>
          <li>
            <h3><?= e($judulA) ?></h3>
            <p><?= e($isiA) ?></p>
            <?php if ($batas !== ''): ?><span class="lencana lencana--waktu"><?= ikon('clock', 16) ?><?= e($batas) ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <section id="tentang" class="alt">
    <div class="wrap tentang__in">
      <figure class="foto-kampus on-dark">
        <img src="<?= e(url('assets/images/kampus-gerbang.jpg')) ?>" alt="Gerbang dan gedung Institut Teknologi dan Sains Mandala dengan tulisan ITSM" width="1024" height="653" loading="lazy">
        <figcaption><?= logo_kampus(42) ?><span><strong><?= e($app['kampus']) ?></strong><small>Jember, Jawa Timur</small></span></figcaption>
      </figure>
      <div>
        <p class="eyebrow">Tentang</p>
        <h2>Tentang <?= e($app['nama']) ?></h2>
        <p><?= e($tentang) ?></p>
        <ul class="centang">
          <?php foreach ($poinTentang as $p): ?><li><?= ikon('check', 18) ?><span><?= e($p) ?></span></li><?php endforeach; ?>
        </ul>
      </div>
    </div>
  </section>

  <section id="faq">
    <div class="wrap faq__in">
      <div class="kepala faq__kepala">
        <p class="eyebrow">Bantuan</p>
        <h2>Pertanyaan umum</h2>
        <p>Jawaban untuk hal yang sering ditanyakan. Belum ketemu? Tulis ke <a href="mailto:<?= e($app['email']) ?>"><?= e($app['email']) ?></a>.</p>
      </div>
      <div class="faq__daftar">
        <?php foreach ($faq as [$tanya, $jawab]): ?>
          <details>
            <summary><?= e($tanya) ?></summary>
            <p><?= e($jawab) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="ajakan">
    <div class="wrap">
      <div class="ajakan__in on-dark">
        <div>
          <h2>Ada masalah di kampus? Laporkan sekarang.</h2>
          <p>Setiap laporan mendapat nomor tiket, jadi kamu selalu tahu sudah sampai mana.</p>
        </div>
        <a class="btn btn--terang btn--lg" href="<?= e(url('mahasiswa/ajukan.php')) ?>">Lapor sekarang <?= ikon('arrow-right', 18, 'ikon ikon--maju') ?></a>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
