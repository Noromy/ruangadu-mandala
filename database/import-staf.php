<?php
// Impor akun STAF (pihak terkait dan admin) dari CSV. Mahasiswa memakai import-mahasiswa.php.
//
//   php database/import-staf.php staf.csv [--kering] [--password=ISI]
//
// Kolom CSV (baris pertama = judul kolom; pemisah koma atau titik koma):
//   wajib   : username, nama, peran            (peran: pihak_terkait atau admin)
//   untuk pihak_terkait: unit (WAJIB, harus sama persis dengan nama di tabel unit), jabatan (opsional)
//   untuk admin        : jabatan, nip (opsional)
//
// Akun baru WAJIB mengganti password saat login pertama. Password awal ditulis ke
// database/hasil-import-staf-<waktu>.csv: bagikan dengan aman, lalu HAPUS file itu.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Hanya dari terminal.'); }
require __DIR__ . '/../config/database.php';

$berkas = $argv[1] ?? '';
$kering = in_array('--kering', $argv, true);
if ($berkas === '' || !is_readable($berkas)) { exit("Pemakaian: php database/import-staf.php berkas.csv [--kering] [--password=ISI]\n"); }

$tetap = null;
foreach ($argv as $a) { if (str_starts_with($a, '--password=')) { $tetap = substr($a, 11); } }
if ($tetap !== null && (strlen($tetap) < 8 || strlen($tetap) > 72)) { exit("--password harus 8 sampai 72 karakter.\n"); }
if ($tetap !== null) { echo "PERINGATAN: semua akun baru memakai password yang sama. Pakai hanya untuk uji coba.\n\n"; }

if (!$db->query("SELECT to_regclass('public.pihak_terkait')")->fetchColumn()) {
    exit("Tabel pihak_terkait belum ada. Jalankan dulu database/schema.sql.\n");
}

function password_awal(): string
{
    $kata = ['Melati', 'Kenanga', 'Cendana', 'Rajawali', 'Garuda', 'Rinjani', 'Semeru', 'Bromo', 'Arjuna', 'Mandala'];
    return $kata[random_int(0, count($kata) - 1)] . random_int(1000, 9999);
}

$fh = fopen($berkas, 'r');
$baris1 = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($fh));
rewind($fh);
$pisah  = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
$kepala = array_map(fn($k) => strtolower(trim($k)), str_getcsv($baris1, $pisah));
fgets($fh);
foreach (['username', 'nama', 'peran'] as $w) { if (!in_array($w, $kepala, true)) { exit("Kolom wajib tidak ada: $w\n"); } }

$unitAda = array_column($db->query('SELECT id_unit, nama FROM unit')->fetchAll(), 'id_unit', 'nama');
$cekAkun = $db->prepare('SELECT 1 FROM users WHERE username = :u');
$insUser = $db->prepare('INSERT INTO users (id_role, username, nama, password_hash, harus_ganti_password)
                         VALUES ((SELECT id_role FROM roles WHERE kode = :k), :u, :n, :p, TRUE) RETURNING id_users');
$insPT   = $db->prepare('INSERT INTO pihak_terkait (id_users, id_unit, jabatan) VALUES (:i, :un, :j)');
$insAdm  = $db->prepare('INSERT INTO admin (id_users, nip, jabatan) VALUES (:i, :nip, :j)');

$hasil = [['username', 'nama', 'peran', 'password_awal']];
$ok = $lewat = $gagal = 0;
$no = 1;
while (($f = fgetcsv($fh, 0, $pisah)) !== false) {
    $no++;
    if (count($f) === 1 && trim((string) $f[0]) === '') { continue; }
    $n = count($kepala);
    $r = array_combine($kepala, array_slice(array_pad(array_map('trim', $f), $n, ''), 0, $n));

    $username = $r['username']; $nama = $r['nama']; $peran = strtolower($r['peran']);
    $unit = $r['unit'] ?? ''; $jabatan = ($r['jabatan'] ?? '') !== '' ? $r['jabatan'] : null; $nip = ($r['nip'] ?? '') !== '' ? $r['nip'] : null;

    $salah = [];
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) { $salah[] = 'username 3–50 karakter (huruf, angka, titik, garis)'; }
    if ($nama === '' || mb_strlen($nama) > 100)             { $salah[] = 'nama kosong atau lebih dari 100 karakter'; }
    if (!in_array($peran, ['pihak_terkait', 'admin'], true)) { $salah[] = 'peran harus pihak_terkait atau admin'; }
    if ($peran === 'pihak_terkait' && !isset($unitAda[$unit])) { $salah[] = "unit '$unit' tidak ada. Pilihan: " . implode(', ', array_keys($unitAda)); }
    if ($salah) { echo "Baris $no dilewati ($username): " . implode('; ', $salah) . "\n"; $gagal++; continue; }

    $cekAkun->execute(['u' => $username]);
    if ($cekAkun->fetchColumn()) { echo "Baris $no dilewati ($username): sudah terdaftar\n"; $lewat++; continue; }

    $sandi = $tetap ?? password_awal();
    try {
        $db->beginTransaction();
        $insUser->execute(['k' => $peran, 'u' => $username, 'n' => $nama, 'p' => password_hash($sandi, PASSWORD_DEFAULT)]);
        $id = (int) $insUser->fetchColumn();
        if ($peran === 'pihak_terkait') { $insPT->execute(['i' => $id, 'un' => $unitAda[$unit], 'j' => $jabatan]); }
        else                            { $insAdm->execute(['i' => $id, 'nip' => $nip, 'j' => $jabatan]); }
        $kering ? $db->rollBack() : $db->commit();
        $hasil[] = [$username, $nama, $peran, $sandi];
        $ok++;
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        echo "Baris $no gagal ($username): " . $e->getMessage() . "\n";
        $gagal++;
    }
}
fclose($fh);

echo "\nSelesai" . ($kering ? ' (uji kering: tidak ada yang disimpan)' : '') . ": $ok berhasil, $lewat sudah ada, $gagal gagal.\n";
if ($ok > 0 && !$kering) {
    $keluar = __DIR__ . '/hasil-import-staf-' . date('Ymd-His') . '.csv';
    $out = fopen($keluar, 'w');
    foreach ($hasil as $h) { fputcsv($out, $h); }
    fclose($out);
    @chmod($keluar, 0600);
    echo "Password awal ada di: $keluar\nBagikan dengan aman, lalu hapus file itu.\n";
}
