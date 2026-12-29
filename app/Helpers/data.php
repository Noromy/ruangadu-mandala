<?php
// Isi teks landing page. Edit di sini, bukan di index.php.
require_once __DIR__ . '/helpers.php';

function data_landing(): array
{
    $kategoriLanding = [
        ['huruf' => 'A', 'ikon' => 'graduation-cap', 'nama' => 'Akademik',      'unit' => 'Bagian Akademik',      'isi' => 'Nilai, jadwal kuliah, KRS, dan layanan perkuliahan.',                       'tautan' => 'mahasiswa/ajukan.php'],
        ['huruf' => 'K', 'ikon' => 'wallet', 'nama' => 'Keuangan',      'unit' => 'Bagian Keuangan',      'isi' => 'Tagihan UKT, pembayaran, dan keringanan biaya.',                            'tautan' => 'mahasiswa/ajukan.php'],
        ['huruf' => 'M', 'ikon' => 'users', 'nama' => 'Kemahasiswaan', 'unit' => 'Bagian Kemahasiswaan', 'isi' => 'Organisasi, beasiswa, dan kegiatan mahasiswa.',                             'tautan' => 'mahasiswa/ajukan.php'],
        ['huruf' => 'P', 'ikon' => 'shield-check', 'nama' => 'PPKPT',         'unit' => 'Satgas PPKPT',         'isi' => 'Kekerasan, perundungan, dan pelecehan di kampus. Identitasmu bisa dirahasiakan.', 'tautan' => 'mahasiswa/ajukan.php?rahasia=1', 'rahasia' => true],
        ['huruf' => 'S', 'ikon' => 'wrench', 'nama' => 'Sarana dan Prasarana', 'unit' => 'Bagian Sarana dan Prasarana', 'isi' => 'Fasilitas kampus: ruang kelas, laboratorium, jaringan, dan kebersihan.', 'tautan' => 'mahasiswa/ajukan.php'],
    ];

    $privasi = [
        ['Identitas pelapor terjaga', 'Untuk kasus PPKPT kamu bisa memakai mode rahasia, sehingga identitasmu tidak ditampilkan kepada pihak yang tidak berkepentingan.'],
        ['Data tersimpan aman',       'Laporan dan bukti disimpan di sistem internal kampus dan hanya bisa dibuka lewat akun yang berwenang.'],
    ];

    // Batas waktu hanya contoh. Sesuaikan dengan kebijakan kampus.
    $alur = [
        ['Tulis laporan',       'Ceritakan kronologi dan lampirkan bukti.',                         ''],
        ['Verifikasi',          'Admin memeriksa laporanmu.',                                       'Maksimal 3 hari kerja'],
        ['Disposisi',           'Laporan diteruskan ke unit yang berwenang.',                       ''],
        ['Tindak lanjut',       'Unit terkait menangani dan memberi tanggapan.',                    'Maksimal 7 hari kerja'],
        ['Selesai dan dinilai', 'Kamu menilai tanggapan. Bila belum puas, kamu bisa mengajukan banding.',''],
    ];

    $tentang = 'RuangAdu Mandala menghubungkan mahasiswa dengan unit-unit kampus. Kamu bisa melaporkan masalah akademik, keuangan, kegiatan kemahasiswaan, sampai kekerasan di kampus. Setiap laporan mendapat nomor tiket, diverifikasi Admin, lalu diteruskan ke unit yang berwenang. Semua tahapnya bisa kamu pantau.';
    $poinTentang = ['Identitas pelapor dijaga', 'Dipantau lewat nomor tiket'];

    // Contoh tiket di hero. $now = indeks tahap yang sedang berjalan.
    $tahap  = ['Baru', 'Terverifikasi', 'Diproses', 'Selesai'];
    $now    = 2;
    $persen = (int) round(($now + 1) / count($tahap) * 100);
    $contoh = ['no' => 'AD-2026-0142', 'judul' => 'Nilai mata kuliah belum keluar'];

    $faq = [
        ['Apakah identitas saya aman?',
         'Untuk kasus PPKPT kamu bisa memakai mode rahasia, sehingga identitasmu tidak ditampilkan kepada pihak yang tidak berkepentingan.'],
        ['Berapa lama laporan diproses?',
         'Verifikasi maksimal 3 hari kerja dan tindak lanjut maksimal 7 hari kerja. Statusnya bisa kamu cek kapan saja dengan nomor tiket.'],
        ['Laporan apa yang bisa ditolak?',
         'Laporan yang tidak jelas atau di luar kewenangan kampus dapat ditolak, dan kamu akan menerima alasannya.'],
        ['Bagaimana jika saya tidak puas dengan tanggapannya?',
         'Kamu bisa mengajukan banding dan Admin akan meninjau alasanmu. Jika bandingmu diterima, laporan ditangani ulang, dan kamu bisa banding lagi bila hasilnya masih belum memuaskan. Banding yang ditolak bersifat final.'],
    ];

    return compact('kategoriLanding', 'privasi', 'alur', 'tentang', 'poinTentang', 'tahap', 'now', 'persen', 'contoh', 'faq');
}
