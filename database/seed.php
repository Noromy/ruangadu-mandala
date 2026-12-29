<?php
// Mengisi data master Fakultas & Program Studi resmi + akun contoh pengembangan.
// Jalankan dari terminal (setelah schema.sql): php database/seed.php
// Aman dijalankan ulang; data yang sudah ada tidak akan diduplikasi.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Hanya dari terminal.'); }
require __DIR__ . '/../config/database.php';

if (!$db->query("SELECT to_regclass('public.roles')")->fetchColumn()) {
    exit("Tabel roles belum ada. Jalankan dulu database/schema.sql.\n");
}

$masterKampus = [
    'Fakultas Ekonomi dan Bisnis' => [
        ['nama' => 'Magister Manajemen',     'jenjang' => 'S2'],
        ['nama' => 'Akuntansi',              'jenjang' => 'S1'],
        ['nama' => 'Ekonomi Pembangunan',    'jenjang' => 'S1'],
        ['nama' => 'Manajemen',              'jenjang' => 'S1'],
        ['nama' => 'Keuangan dan Perbankan', 'jenjang' => 'D3'],
    ],
    'Fakultas Sains Teknologi dan Industri' => [
        ['nama' => 'Sistem dan Teknologi Informasi', 'jenjang' => 'S1'],
        ['nama' => 'Rekayasa Perangkat Lunak',       'jenjang' => 'S1'],
    ],
];

$insFak = $db->prepare(
    'INSERT INTO fakultas (nama) VALUES (:n)
     ON CONFLICT (nama) DO UPDATE SET nama = EXCLUDED.nama RETURNING id_fakultas'
);
$insPro = $db->prepare(
    'INSERT INTO prodi (id_fakultas, nama, jenjang) VALUES (:f, :n, :j)
     ON CONFLICT (id_fakultas, nama, jenjang) DO UPDATE SET nama = EXCLUDED.nama RETURNING id_prodi'
);

$db->beginTransaction();
try {
    $idProdiDefault = null;
    foreach ($masterKampus as $namaFak => $daftarProdi) {
        $insFak->execute(['n' => $namaFak]);
        $idFak = (int) $insFak->fetchColumn();

        foreach ($daftarProdi as $p) {
            $insPro->execute([
                'f' => $idFak,
                'n' => $p['nama'],
                'j' => $p['jenjang'],
            ]);
            $idPro = (int) $insPro->fetchColumn();
            if ($p['nama'] === 'Sistem dan Teknologi Informasi') {
                $idProdiDefault = $idPro;
            }
        }
    }
    echo "Data master 2 Fakultas dan 7 Program Studi berhasil diproses.\n";

    // Akun contoh pengembangan
    $u = $db->query("SELECT id_unit FROM unit WHERE nama = 'Bagian Akademik'")->fetchColumn();
    if (!$u) {
        throw new RuntimeException("Unit 'Bagian Akademik' belum ada. Jalankan database/schema.sql dulu.");
    }
    $idUnit = (int) $u;

    $hash = password_hash('password123', PASSWORD_DEFAULT);
    $buatAkun = $db->prepare(
        'INSERT INTO users (id_role, username, nama, password_hash)
         VALUES ((SELECT id_role FROM roles WHERE kode = :k), :u, :n, :p)
         ON CONFLICT (username) DO NOTHING'
    );
    $idAkun = $db->prepare('SELECT id_users FROM users WHERE username = :u');

    $akun = [
        ['mahasiswa1', 'Mahasiswa Contoh',     'mahasiswa'],
        ['admin1',     'Admin Contoh',         'admin'],
        ['unit1',      'Pihak Terkait Contoh', 'pihak_terkait'],
    ];

    foreach ($akun as [$username, $nama, $peran]) {
        $buatAkun->execute(['k' => $peran, 'u' => $username, 'n' => $nama, 'p' => $hash]);
        $idAkun->execute(['u' => $username]);
        $id = (int) $idAkun->fetchColumn();

        if ($peran === 'mahasiswa') {
            $db->prepare('INSERT INTO mahasiswa (id_users, id_prodi, angkatan, semester) VALUES (:i, :p, 2025, 3) ON CONFLICT (id_users) DO NOTHING')
               ->execute(['i' => $id, 'p' => $idProdiDefault]);
        } elseif ($peran === 'pihak_terkait') {
            $db->prepare("INSERT INTO pihak_terkait (id_users, id_unit, jabatan) VALUES (:i, :u, 'Staf') ON CONFLICT (id_users) DO NOTHING")
               ->execute(['i' => $id, 'u' => $idUnit]);
        } else {
            $db->prepare("INSERT INTO admin (id_users, jabatan) VALUES (:i, 'Administrator') ON CONFLICT (id_users) DO NOTHING")
               ->execute(['i' => $id]);
        }
        echo "Akun $username ($peran) diproses (password: password123)\n";
    }

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) { $db->rollBack(); }
    exit('Gagal: ' . $e->getMessage() . "\n");
}