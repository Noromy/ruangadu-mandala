<?php
require __DIR__ . '/../layouts/dash_header.php';
?>
<div class="judul-halaman judul-halaman--aksi">
  <div>
    <h1>Kelola pengguna</h1>
    <p>Tambah, ubah, nonaktifkan, atau hapus akun mahasiswa, pihak terkait, dan admin.</p>
  </div>
  <a class="btn" href="<?= e(url('admin/pengguna-form.php')) ?>"><?= ikon('plus', 18) ?>Tambah pengguna</a>
</div>

<form class="filter filter--pengguna" method="get" action="<?= e(url('admin/pengguna.php')) ?>" role="search" aria-label="Cari dan saring pengguna">
  <div class="medan">
    <label for="q">Cari</label>
    <div class="cari">
      <?= ikon('search', 18) ?>
      <input id="q" name="q" type="search" value="<?= e($filter['q']) ?>" placeholder="NIM/username atau nama" maxlength="100">
    </div>
  </div>
  <div class="medan">
    <label for="role-filter">Peran</label>
    <select id="role-filter" name="role">
      <option value="">Semua peran</option>
      <?php foreach (NAMA_ROLE as $kode => $nama): ?>
        <option value="<?= e($kode) ?>"<?= $kode === $filter['role'] ? ' selected' : '' ?>><?= e($nama) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="medan">
    <label for="status">Status akun</label>
    <select id="status" name="status">
      <option value="">Semua status</option>
      <?php foreach (STATUS_AKUN as $kode => $nama): ?>
        <option value="<?= e($kode) ?>"<?= $kode === $filter['status'] ? ' selected' : '' ?>><?= e($nama) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter__aksi">
    <button class="btn" type="submit">Terapkan</button>
    <?php if ($adaFilter): ?><a class="btn btn--line" href="<?= e(url('admin/pengguna.php')) ?>">Reset</a><?php endif; ?>
  </div>
</form>

<?php if ($galat !== null): ?>
  <p class="alert" role="alert" data-galat tabindex="-1"><?= ikon('alert', 20) ?><span><?= e($galat) ?></span></p>
<?php endif; ?>

<?php if (!$daftar): ?>
  <div class="kosong">
    <span class="kosong__ikon"><?= ikon('users', 28) ?></span>
    <p><?= $adaFilter ? 'Tidak ada pengguna yang cocok dengan filter ini.' : 'Belum ada pengguna.' ?></p>
  </div>
<?php else: ?>
  <p class="ringkas" role="status">Menampilkan <?= $awal ?>–<?= $akhir ?> dari <?= $total ?> pengguna.</p>
  <div class="tabel-wrap">
    <table class="tabel tabel--kartu">
      <thead>
        <tr><th scope="col">NIM / Username</th><th scope="col">Nama</th><th scope="col">Peran</th><th scope="col">Keterangan</th><th scope="col">Status</th><th scope="col"><span class="sr">Aksi</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($daftar as $d): ?>
          <?php $saya = (int) $d['id_users'] === $idSaya; ?>
          <tr>
            <td data-label="NIM / Username" class="tak-patah"><span class="no-tiket"><?= e($d['username']) ?></span></td>
            <td data-label="Nama"><?= e($d['nama']) ?><?php if ($saya): ?><span class="lencana lencana--saya">Kamu</span><?php endif; ?></td>
            <td data-label="Peran" class="tak-patah"><?= e(NAMA_ROLE[$d['role']] ?? $d['role']) ?></td>
            <td data-label="Keterangan">
              <?= $d['ket'] ? e($d['ket']) : '<span class="belum" aria-label="Belum diisi">–</span>' ?>
              <?php $wa = normalisasi_wa((string) $d['no_hp']); ?>
              <?php if ($wa !== ''): ?><br><a class="kontak-wa" href="<?= e('https://wa.me/' . $wa) ?>" target="_blank" rel="noopener"><?= ikon('phone', 14) ?>WA +<?= e($wa) ?></a><?php endif; ?>
            </td>
            <td data-label="Status" class="tak-patah"><span class="lencana <?= $d['aktif'] ? 'lencana--aktif' : 'lencana--nonaktif' ?>"><?= $d['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td data-label="Aksi" class="sel-aksi">
              <div class="aksi-baris">
                <a class="btn btn--line btn--kecil" href="<?= e(url('admin/pengguna-form.php?id=' . (int) $d['id_users'])) ?>"><?= ikon('pencil', 16) ?>Edit</a>
                <?php if (!$saya): ?>
                  <?php $aksiForm = url(jalur_pengguna($filter, $hal)); ?>
                  <details class="menu-aksi" data-menu-aksi>
                    <summary class="btn btn--line btn--kecil" aria-label="Aksi lainnya untuk <?= e($d['username']) ?>" title="Aksi lainnya"><?= ikon('more', 18) ?></summary>
                    <div class="menu-aksi__daftar">
                      <form method="post" action="<?= e($aksiForm) ?>"<?= $d['aktif'] ? ' data-konfirmasi="' . e('Nonaktifkan akun ' . $d['username'] . '? Pengguna tidak akan bisa masuk.') . '"' : '' ?>>
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aksi" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $d['id_users'] ?>">
                        <button class="menu-aksi__item" type="submit"><?= ikon('power', 18) ?><?= $d['aktif'] ? 'Nonaktifkan akun' : 'Aktifkan akun' ?></button>
                      </form>
                      <form method="post" action="<?= e($aksiForm) ?>" data-konfirmasi="<?= e('Reset password ' . $d['username'] . '? Password lama langsung tidak berlaku.') ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aksi" value="reset">
                        <input type="hidden" name="id" value="<?= (int) $d['id_users'] ?>">
                        <button class="menu-aksi__item" type="submit"><?= ikon('key', 18) ?>Reset password</button>
                      </form>
                      <div class="menu-aksi__pemisah" role="separator"></div>
                      <form method="post" action="<?= e($aksiForm) ?>" data-konfirmasi="<?= e('Hapus akun ' . $d['username'] . ' (' . $d['nama'] . ')? Tindakan ini tidak bisa dibatalkan.') ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $d['id_users'] ?>">
                        <button class="menu-aksi__item menu-aksi__item--bahaya" type="submit"><?= ikon('trash', 18) ?>Hapus akun</button>
                      </form>
                    </div>
                  </details>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($halMaks > 1): ?>
    <nav class="paging" aria-label="Halaman daftar pengguna">
      <?php if ($hal > 1): ?>
        <a href="<?= e(url(jalur_pengguna($filter, $hal - 1))) ?>" rel="prev">Sebelumnya</a>
      <?php else: ?>
        <span class="off">Sebelumnya</span>
      <?php endif; ?>

      <?php for ($i = max(1, $hal - 2); $i <= min($halMaks, $hal + 2); $i++): ?>
        <?php if ($i === $hal): ?>
          <span class="is-aktif" aria-current="page"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= e(url(jalur_pengguna($filter, $i))) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($hal < $halMaks): ?>
        <a href="<?= e(url(jalur_pengguna($filter, $hal + 1))) ?>" rel="next">Berikutnya</a>
      <?php else: ?>
        <span class="off">Berikutnya</span>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
