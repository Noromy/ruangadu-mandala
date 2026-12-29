<?php
// Impor akun + profil mahasiswa dari CSV (mode lookup-only ke data master fakultas & prodi).
//
// Jalankan dari terminal:   php database/import-mahasiswa.php data.csv
// Uji tanpa menyimpan:      php database/import-mahasiswa.php data.csv --kering
// Lihat daftar master:      php database/import-mahasiswa.php --master
//
// Kolom CSV (baris pertama = judul kolom, pemisah koma atau titik koma):
//   wajib   : nim, nama, prodi
//   opsional: fakultas, jenjang, angkatan (otomatis dari 2 digit awal NIM jika 8 digit), semester, no_hp, email
//
// Opsi:
//   --kering            uji saja, tidak menyimpan
//   --password=ISI      satu password awal yang SAMA untuk semua (hanya untuk uji coba)

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Hanya dari terminal.'); }
require __DIR__ . '/../config/database.php';

function normalisasi_teks(string $teks): string
{
    return mb_strtolower((string) preg_replace('/\s+/', ' ', trim($teks)));
}

function cari_saran_terdekat(string $input, array $kandidatList): ?string
{
    $inputNorm = normalisasi_teks($input);
    if ($inputNorm === '') { return null; }

    $terdekat = null;
    $jarakMin = PHP_INT_MAX;
    foreach ($kandidatList as $kandidat) {
        $jarak = levenshtein($inputNorm, normalisasi_teks($kandidat));
        if ($jarak < $jarakMin) {
            $jarakMin = $jarak;
            $terdekat = $kandidat;
        }
    }
    return ($terdekat !== null && $jarakMin <= 5) ? $terdekat : null;
}

function password_awal(): string
{
    $kata = ['Melati', 'Kenanga', 'Cendana', 'Rajawali', 'Garuda', 'Rinjani', 'Semeru', 'Bromo', 'Arjuna', 'Mandala'];
    return $kata[random_int(0, count($kata) - 1)] . random_int(1000, 9999);
}

// Skema baru harus sudah terpasang
if (!$db->query("SELECT to_regclass('public.roles')")->fetchColumn()) {
    exit("Tabel roles belum ada. Jalankan dulu database/schema.sql.\n");
}

// Muat seluruh master fakultas & prodi sekali di awal (lookup-only, tidak pernah INSERT master)
$rowsFak = $db->query('SELECT id_fakultas, nama FROM fakultas ORDER BY nama')->fetchAll();
$mapFak = [];
$daftarNamaFak = [];
foreach ($rowsFak as $rf) {
    $mapFak[normalisasi_teks($rf['nama'])] = (int) $rf['id_fakultas'];
    $daftarNamaFak[] = $rf['nama'];
}

$rowsPro = $db->query('
    SELECT p.id_prodi, p.id_fakultas, p.nama AS nama_prodi, p.jenjang, f.nama AS nama_fakultas
    FROM prodi p
    JOIN fakultas f ON f.id_fakultas = p.id_fakultas
    ORDER BY f.nama, p.nama, p.jenjang
')->fetchAll();

$mapPro = [];
$daftarNamaPro = [];
foreach ($rowsPro as $rp) {
    $proNorm = normalisasi_teks($rp['nama_prodi']);
    $mapPro[$proNorm][] = $rp;
    $daftarNamaPro[] = $rp['nama_prodi'];
}
$daftarNamaPro = array_values(array_unique($daftarNamaPro));

// Opsi bantuan untuk melihat daftar resmi Fakultas & Prodi
if (in_array('--master', $argv, true)) {
    if (!$rowsPro) {
        exit("Data master fakultas/prodi masih kosong. Jalankan php database/seed.php lebih dulu.\n");
    }
    echo "Daftar Fakultas & Program Studi yang terdaftar di database:\n";
    foreach ($rowsPro as $rp) {
        echo " - {$rp['nama_prodi']} ({$rp['jenjang']}) | Fakultas: {$rp['nama_fakultas']}\n";
    }
    exit(0);
}

$berkas = $argv[1] ?? '';
$kering = in_array('--kering', $argv, true);
if ($berkas === '' || !is_readable($berkas)) {
    exit("Pemakaian: php database/import-mahasiswa.php berkas.csv [--kering] [--password=ISI]\n"
       . "           php database/import-mahasiswa.php --master\n");
}

$tetap = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--password=')) { $tetap = substr($a, 11); }
}
if ($tetap !== null && (strlen($tetap) < 8 || strlen($tetap) > 72)) { exit("--password harus 8 sampai 72 karakter.\n"); }
if ($tetap !== null) {
    echo "PERINGATAN: semua akun baru memakai password yang sama. Siapa pun yang tahu bisa masuk ke akun yang belum menggantinya.\n"
       . "Pakai hanya untuk uji coba.\n\n";
}

// Kolom penanda wajib-ganti-password harus sudah ada
$ada = $db->query("SELECT 1 FROM information_schema.columns WHERE table_name = 'users' AND column_name = 'harus_ganti_password'")->fetchColumn();
if (!$ada) { exit("Kolom users.harus_ganti_password belum ada. Jalankan dulu: psql -U postgres -d pengaduan -f database/schema.sql\n"); }

$fh = fopen($berkas, 'r');
$baris1 = fgets($fh);
rewind($fh);
$baris1 = preg_replace('/^\xEF\xBB\xBF/', '', (string) $baris1);          // buang BOM dari Excel
$pisah  = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
$kepala = array_map(fn($k) => strtolower(trim($k)), str_getcsv($baris1, $pisah));
fgets($fh);                                                                // lewati baris judul

foreach (['nim', 'nama', 'prodi'] as $wajib) {
    if (!in_array($wajib, $kepala, true)) { exit("Kolom wajib tidak ada: $wajib\n"); }
}

$cekAkun = $db->prepare('SELECT 1 FROM users WHERE username = :u');
$insUser = $db->prepare("INSERT INTO users (id_role, username, nama, password_hash, harus_ganti_password)
                         VALUES ((SELECT id_role FROM roles WHERE kode = 'mahasiswa'), :u, :n, :p, TRUE) RETURNING id_users");
$insMhs  = $db->prepare('INSERT INTO mahasiswa (id_users, id_prodi, angkatan, semester, no_hp, email)
                         VALUES (:id, :pr, :ang, :sem, :hp, :em)');

$hasil = [['nim', 'nama', 'prodi', 'angkatan', 'password_awal']];
$ok = $lewat = $gagal = 0;
$no = 1;

while (($f = fgetcsv($fh, 0, $pisah)) !== false) {
    $no++;
    if (count($f) === 1 && trim((string) $f[0]) === '') { continue; }       // baris kosong
    $n = count($kepala);
    $r = array_combine($kepala, array_slice(array_pad(array_map('trim', $f), $n, ''), 0, $n));

    $nim    = $r['nim'];
    $nama   = $r['nama'];
    $fak    = $r['fakultas'] ?? '';
    $pro    = $r['prodi'];
    $jen    = strtoupper($r['jenjang'] ?? '');
    $angRaw = $r['angkatan'] ?? '';
    $sem    = ($r['semester'] ?? '') !== '' ? (int) $r['semester'] : null;
    $hp     = ($r['no_hp'] ?? '') !== '' ? $r['no_hp'] : null;
    $em     = ($r['email'] ?? '') !== '' ? $r['email'] : null;

    $salah = [];
    if (!preg_match('/^[0-9A-Za-z]{5,20}$/', $nim)) { $salah[] = 'NIM harus 5–20 huruf/angka'; }
    if ($nama === '' || mb_strlen($nama) > 100)     { $salah[] = 'nama kosong atau lebih dari 100 karakter'; }
    if ($jen !== '' && !in_array($jen, ['D3', 'D4', 'S1', 'S2', 'S3'], true)) { $salah[] = 'jenjang tidak dikenal'; }
    if ($sem !== null && ($sem < 1 || $sem > 14))   { $salah[] = 'semester tidak valid'; }

    // Angkatan: pakai kolom CSV jika diisi; jika kosong dan NIM 8 digit angka, ambil 2 digit pertama
    $ang = null;
    if ($angRaw !== '') {
        $ang = (int) $angRaw;
    } elseif (preg_match('/^(\d{2})\d{6}$/', $nim, $m)) {
        $ang = 2000 + (int) $m[1];
    }
    if ($ang === null || $ang < 2000 || $ang > 2100) {
        $salah[] = 'angkatan kosong atau tidak valid';
    }

    // Validasi Fakultas jika kolom fakultas diisi di CSV
    $idFak = null;
    $fakNorm = normalisasi_teks($fak);
    if ($fakNorm !== '') {
        if (!isset($mapFak[$fakNorm])) {
            $saranFak = cari_saran_terdekat($fak, $daftarNamaFak);
            $salah[] = "fakultas '$fak' tidak terdaftar" . ($saranFak ? " (maksud Anda '$saranFak'?)" : '');
        } else {
            $idFak = $mapFak[$fakNorm];
        }
    }

    // Validasi Prodi (lookup-only ke master data)
    $prodiTerpilih = null;
    $proNorm = normalisasi_teks($pro);
    if ($proNorm === '') {
        $salah[] = 'prodi kosong';
    } elseif (!isset($mapPro[$proNorm])) {
        $saranPro = cari_saran_terdekat($pro, $daftarNamaPro);
        $salah[] = "prodi '$pro' tidak terdaftar" . ($saranPro ? " (maksud Anda '$saranPro'?)" : '');
    } else {
        $kandidat = $mapPro[$proNorm];
        if ($idFak !== null) {
            $kandidat = array_values(array_filter($kandidat, fn($item) => (int) $item['id_fakultas'] === $idFak));
        }
        if ($jen !== '') {
            $kandidat = array_values(array_filter($kandidat, fn($item) => strtoupper($item['jenjang']) === $jen));
        }

        if (count($kandidat) === 1) {
            $prodiTerpilih = $kandidat[0];
        } elseif (count($kandidat) === 0) {
            $salah[] = "prodi '$pro' tidak cocok dengan fakultas/jenjang yang ditulis di CSV";
        } else {
            $salah[] = "prodi '$pro' ditemukan lebih dari satu; lengkapi kolom jenjang atau fakultas";
        }
    }

    if ($salah) {
        echo "Baris $no dilewati ($nim): " . implode('; ', $salah) . "\n";
        $gagal++;
        continue;
    }

    $cekAkun->execute(['u' => $nim]);
    if ($cekAkun->fetchColumn()) { echo "Baris $no dilewati ($nim): sudah terdaftar\n"; $lewat++; continue; }

    $sandi = $tetap ?? password_awal();
    try {
        $db->beginTransaction();
        $insUser->execute(['u' => $nim, 'n' => $nama, 'p' => password_hash($sandi, PASSWORD_DEFAULT)]);
        $idUser = (int) $insUser->fetchColumn();
        $insMhs->execute([
            'id'  => $idUser,
            'pr'  => (int) $prodiTerpilih['id_prodi'],
            'ang' => $ang,
            'sem' => $sem,
            'hp'  => $hp,
            'em'  => $em,
        ]);
        $kering ? $db->rollBack() : $db->commit();
        $hasil[] = [$nim, $nama, $prodiTerpilih['nama_prodi'], $ang, $sandi];
        $ok++;
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        echo "Baris $no gagal ($nim): " . $e->getMessage() . "\n";
        $gagal++;
    }
}
fclose($fh);

echo "\nSelesai" . ($kering ? ' (uji kering: tidak ada yang disimpan)' : '') . ": $ok berhasil, $lewat sudah ada, $gagal gagal.\n";
if ($ok > 0 && !$kering) {
    $keluar = __DIR__ . '/hasil-import-' . date('Ymd-His') . '.csv';
    $out = fopen($keluar, 'w');
    foreach ($hasil as $h) { fputcsv($out, $h); }
    fclose($out);
    @chmod($keluar, 0600);
    echo "Password awal ada di: $keluar\nBagikan dengan aman, lalu hapus file itu.\n";
}