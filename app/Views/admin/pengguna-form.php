<?php
require __DIR__ . '/../layouts/dash_header.php';

// Pembantu kecil untuk atribut selected
$pilih = fn(string $a, string $b): string => $a === $b ? ' selected' : '';
?>
<div class="judul-halaman">
  <h1><?= e($judul) ?></h1>
  <p><?= $edit ? 'Ubah data akun ' . e($v['username']) . '.' : 'Buat akun baru. Password awal dibuat otomatis dan ditampilkan sekali setelah disimpan.' ?></p>
</div>

<div class="form-grid">
  <div class="panel">
    <?php if ($sebab): ?>
      <div class="alert" role="alert" data-galat tabindex="-1">
        <?= ikon('alert', 20) ?>
        <ul>
          <?php foreach ($sebab as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin/pengguna-form.php' . ($edit ? '?id=' . $id : ''))) ?>" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

      <div class="baris-2">
        <div class="medan">
          <?php if ($edit): ?>
            <label for="role-tampil">Peran</label>
            <input id="role-tampil" value="<?= e(NAMA_ROLE[$v['role']]) ?>" disabled>
          <?php else: ?>
            <label for="role">Peran</label>
            <select id="role" name="role" required>
              <?php foreach (NAMA_ROLE as $kode => $nama): ?>
                <option value="<?= e($kode) ?>"<?= $pilih($kode, $v['role']) ?>><?= e($nama) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>
        <div class="medan">
          <label for="username">NIM / Username</label>
          <input id="username" name="username" value="<?= e($v['username']) ?>" maxlength="50" autocomplete="off"<?= $edit ? ' disabled' : ' required' ?>>
          <?php if ($edit): ?><p class="petunjuk">Tidak bisa diubah.</p><?php endif; ?>
        </div>
      </div>

      <div class="medan">
        <label for="nama">Nama lengkap</label>
        <input id="nama" name="nama" value="<?= e($v['nama']) ?>" maxlength="100" required>
      </div>

      <?php /* Isian per peran. Saat tambah, ketiganya dirender dan JS menampilkan yang cocok; saat edit hanya yang cocok. */ ?>

      <?php if (!$edit || $v['role'] === 'mahasiswa'): ?>
      <fieldset class="bagian" data-peran="mahasiswa"<?= $v['role'] === 'mahasiswa' ? '' : ' hidden disabled' ?>>
        <legend>Data mahasiswa</legend>
        <div class="medan">
          <label for="id_prodi">Program studi</label>
          <select id="id_prodi" name="id_prodi" required>
            <option value="">Pilih program studi</option>
            <?php $fakNow = null; foreach ($daftarProdi as $p): ?>
              <?php if ($p['fakultas'] !== $fakNow): ?>
                <?= $fakNow !== null ? '</optgroup>' : '' ?><optgroup label="<?= e($p['fakultas']) ?>">
                <?php $fakNow = $p['fakultas']; ?>
              <?php endif; ?>
              <option value="<?= (int) $p['id_prodi'] ?>"<?= $pilih((string) $p['id_prodi'], $v['id_prodi']) ?>><?= e($p['nama'] . ' (' . $p['jenjang'] . ')') ?></option>
            <?php endforeach; ?>
            <?= $fakNow !== null ? '</optgroup>' : '' ?>
          </select>
        </div>
        <div class="baris-2">
          <div class="medan">
            <label for="angkatan">Angkatan</label>
            <input id="angkatan" name="angkatan" type="number" min="2000" max="2100" value="<?= e($v['angkatan']) ?>" required>
          </div>
          <div class="medan">
            <label for="semester">Semester <span class="opsional">(opsional)</span></label>
            <input id="semester" name="semester" type="number" min="1" max="14" value="<?= e($v['semester']) ?>">
          </div>
        </div>
        <div class="baris-2">
          <div class="medan">
            <label for="no_hp">No. WhatsApp <span class="opsional">(opsional)</span></label>
            <input id="no_hp" name="no_hp" type="tel" maxlength="20" placeholder="081234567890" value="<?= e($v['no_hp']) ?>">
          </div>
          <div class="medan">
            <label for="email">Email <span class="opsional">(opsional)</span></label>
            <input id="email" name="email" type="email" maxlength="100" value="<?= e($v['email']) ?>">
          </div>
        </div>
        <div class="medan">
          <label for="status_mhs">Status mahasiswa</label>
          <select id="status_mhs" name="status_mhs">
            <?php foreach (STATUS_MHS as $kode => $nama): ?>
              <option value="<?= e($kode) ?>"<?= $pilih($kode, $v['status_mhs']) ?>><?= e($nama) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </fieldset>
      <?php endif; ?>

      <?php if (!$edit || $v['role'] === 'pihak_terkait'): ?>
      <fieldset class="bagian" data-peran="pihak_terkait"<?= $v['role'] === 'pihak_terkait' ? '' : ' hidden disabled' ?>>
        <legend>Data pihak terkait</legend>
        <div class="medan">
          <label for="id_unit">Unit kerja</label>
          <select id="id_unit" name="id_unit" required>
            <option value="">Pilih unit</option>
            <?php foreach ($daftarUnit as $un): ?>
              <option value="<?= (int) $un['id_unit'] ?>"<?= $pilih((string) $un['id_unit'], $v['id_unit']) ?>><?= e($un['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="medan">
          <label for="jabatan_pt">Jabatan <span class="opsional">(opsional)</span></label>
          <input id="jabatan_pt" name="jabatan" maxlength="80" value="<?= e($v['jabatan']) ?>">
        </div>
        <div class="medan">
          <label for="no_hp_pt">No. WhatsApp <span class="opsional">(opsional)</span></label>
          <input id="no_hp_pt" name="no_hp" type="tel" maxlength="20" placeholder="081234567890" value="<?= e($v['no_hp']) ?>">
          <p class="petunjuk">Disimpan dalam format 62xxxxxxxxxx.</p>
        </div>
      </fieldset>
      <?php endif; ?>

      <?php if (!$edit || $v['role'] === 'admin'): ?>
      <fieldset class="bagian" data-peran="admin"<?= $v['role'] === 'admin' ? '' : ' hidden disabled' ?>>
        <legend>Data admin</legend>
        <div class="baris-2">
          <div class="medan">
            <label for="nip">NIP <span class="opsional">(opsional)</span></label>
            <input id="nip" name="nip" maxlength="25" value="<?= e($v['nip']) ?>">
          </div>
          <div class="medan">
            <label for="jabatan_admin">Jabatan <span class="opsional">(opsional)</span></label>
            <input id="jabatan_admin" name="jabatan" maxlength="80" value="<?= e($v['jabatan']) ?>">
          </div>
        </div>
        <div class="medan">
          <label for="no_hp_admin">No. WhatsApp <span class="opsional">(opsional)</span></label>
          <input id="no_hp_admin" name="no_hp" type="tel" maxlength="20" placeholder="081234567890" value="<?= e($v['no_hp']) ?>">
          <p class="petunjuk">Disimpan dalam format 62xxxxxxxxxx.</p>
        </div>
      </fieldset>
      <?php endif; ?>

      <?php if ($edit): ?>
        <label class="opsi" for="aktif">
          <input id="aktif" name="aktif" type="checkbox" value="1"<?= $v['aktif'] ? ' checked' : '' ?><?= $id === $idSaya ? ' disabled' : '' ?>>
          <span class="opsi__isi">
            <span class="opsi__judul">Akun aktif</span>
            <span class="opsi__ket"><?= $id === $idSaya ? 'Akunmu sendiri selalu aktif.' : 'Akun nonaktif tidak bisa masuk, tetapi riwayatnya tetap tersimpan.' ?></span>
          </span>
        </label>
      <?php endif; ?>

      <div class="aksi-baris aksi-baris--kiri">
        <button class="btn btn--lg" type="submit"><?= $edit ? 'Simpan perubahan' : 'Buat akun' ?></button>
        <a class="btn btn--line btn--lg" href="<?= e(url('admin/pengguna.php')) ?>">Batal</a>
      </div>
    </form>
  </div>

  <aside class="panel panel--info" aria-label="Catatan">
    <h2>Catatan</h2>
    <ul class="daftar-cek">
      <?php if ($edit): ?>
        <li><?= ikon('check', 18) ?><span>NIM/username dan peran tidak bisa diubah. Buat akun baru bila perlu.</span></li>
        <li><?= ikon('check', 18) ?><span>Untuk mengganti password, pakai tombol Reset di daftar pengguna.</span></li>
        <li><?= ikon('check', 18) ?><span>Menonaktifkan lebih aman daripada menghapus, karena riwayat aduan tetap utuh.</span></li>
      <?php else: ?>
        <li><?= ikon('check', 18) ?><span>Password awal dibuat otomatis dan hanya tampil sekali setelah akun dibuat.</span></li>
        <li><?= ikon('check', 18) ?><span>Pengguna wajib mengganti password saat login pertama.</span></li>
        <li><?= ikon('check', 18) ?><span>Untuk mahasiswa, NIM dipakai sebagai username.</span></li>
      <?php endif; ?>
    </ul>
  </aside>
</div>
<script>
// Tampilkan kolom sesuai peran yang dipilih. Kolom peran lain disembunyikan dan dinonaktifkan (tidak ikut terkirim).
(function () {
  var pilih = document.getElementById('role');
  if (!pilih) { return; }
  var bagian = document.querySelectorAll('[data-peran]');
  function atur() {
    bagian.forEach(function (b) {
      var cocok = b.getAttribute('data-peran') === pilih.value;
      b.hidden = !cocok;
      b.disabled = !cocok;
    });
  }
  pilih.addEventListener('change', atur);
  atur();
})();
</script>
<?php require __DIR__ . '/../layouts/dash_footer.php'; ?>
