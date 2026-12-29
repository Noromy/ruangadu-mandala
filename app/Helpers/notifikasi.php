<?php
// Konstanta dan fungsi format tampilan untuk notifikasi.
// Seluruh akses database berada di app/Models/NotifikasiModel.php.

const NOTIF_PER_HALAMAN = 20;
const NOTIF_SIMPAN_HARI = 90;

const NOTIF_PERISTIWA = [
    // ---- untuk Admin
    'aduan_baru'          => ['admin', 'Aduan baru masuk',
                              'Aduan {tiket} "{judul}" menunggu verifikasi.',
                              'admin/verifikasi-aduan.php?id={id}'],
    'klarifikasi_dijawab' => ['admin', 'Klarifikasi sudah dijawab',
                              'Pelapor menjawab klarifikasi untuk aduan {tiket}. Aduan kembali ke antrean verifikasi.',
                              'admin/verifikasi-aduan.php?id={id}'],
    'dikembalikan'        => ['admin', 'Aduan dikembalikan pihak terkait',
                              'Aduan {tiket} dikembalikan oleh pihak terkait dan siap diteruskan ulang.',
                              'admin/teruskan.php?id={id}'],
    'banding_diajukan'    => ['admin', 'Banding diajukan',
                              'Pelapor mengajukan banding untuk aduan {tiket}.',
                              'admin/tinjau-banding.php?id={id}'],
    'rating_masuk'        => ['admin', 'Penilaian masuk',
                              'Pelapor menilai penanganan aduan {tiket}. Tiket siap ditutup.',
                              'admin/penutupan.php'],

    // ---- untuk Pihak terkait
    'ditugasi'            => ['petugas', 'Aduan baru untukmu',
                              'Aduan {tiket} "{judul}" ditugaskan kepadamu. Segera tindak lanjuti.',
                              'pihak-terkait/tindak-lanjut.php?id={id}'],
    'dialihkan_dari'      => ['petugas', 'Aduan dialihkan',
                              'Aduan {tiket} dialihkan admin ke petugas lain. Kamu tidak perlu menindaklanjutinya lagi.',
                              'pihak-terkait/diteruskan.php'],
    'klarifikasi_dijawab_petugas' => ['petugas', 'Pelapor menjawab pertanyaanmu',
                              'Pelapor menjawab pertanyaan klarifikasi pada aduan {tiket}. Baca jawabannya lalu lanjutkan penanganan.',
                              'pihak-terkait/tindak-lanjut.php?id={id}'],
    'diproses_ulang'      => ['petugas', 'Aduan diproses ulang',
                              'Banding atas aduan {tiket} diterima. Tinjau kembali dan lanjutkan penanganannya.',
                              'pihak-terkait/tindak-lanjut.php?id={id}'],

    // ---- untuk Mahasiswa
    'klarifikasi_diminta' => ['mahasiswa', 'Admin meminta klarifikasi',
                              'Aduan {tiket} perlu penjelasan tambahan darimu. Jawab sebelum tenggat yang tertera.',
                              'mahasiswa/klarifikasi.php'],
    'klarifikasi_diminta_petugas' => ['mahasiswa', 'Petugas meminta klarifikasi',
                              'Petugas yang menangani aduan {tiket} butuh penjelasan tambahan darimu. Jawab agar penanganan bisa dilanjutkan.',
                              'mahasiswa/klarifikasi.php'],
    'ditolak'             => ['mahasiswa', 'Aduan ditolak',
                              'Aduan {tiket} ditolak. Buka tiket untuk membaca alasannya; kamu masih bisa mengajukan banding dalam batas waktu.',
                              'mahasiswa/tiket.php?id={id}'],
    'terverifikasi'       => ['mahasiswa', 'Aduan diterima admin',
                              'Aduan {tiket} lolos verifikasi dan segera diteruskan ke pihak terkait.',
                              'mahasiswa/tiket.php?id={id}'],
    'diproses'            => ['mahasiswa', 'Aduan sedang ditangani',
                              'Aduan {tiket} sudah diteruskan ke pihak terkait dan sedang diproses.',
                              'mahasiswa/tiket.php?id={id}'],
    'tanggapan_baru'      => ['mahasiswa', 'Ada tanggapan baru',
                              'Pihak terkait menanggapi aduan {tiket}. Buka tiket untuk membacanya.',
                              'mahasiswa/tiket.php?id={id}'],
    'selesai_ditangani'   => ['mahasiswa', 'Aduan selesai ditangani',
                              'Aduan {tiket} ditandai selesai ditangani. Konfirmasi tanggapannya, lalu beri penilaian atau ajukan banding.',
                              'mahasiswa/tiket.php?id={id}'],
    'banding_diterima'    => ['mahasiswa', 'Banding diterima',
                              'Bandingmu atas aduan {tiket} diterima. Aduan akan ditangani kembali, dan kamu bisa banding lagi bila hasilnya belum memuaskan.',
                              'mahasiswa/tiket.php?id={id}'],
    'banding_ditolak'     => ['mahasiswa', 'Banding ditolak',
                              'Bandingmu atas aduan {tiket} ditolak. Buka tiket untuk membaca alasannya; kamu masih bisa memberi penilaian.',
                              'mahasiswa/tiket.php?id={id}'],
    'ditutup'             => ['mahasiswa', 'Tiket ditutup',
                              'Tiket {tiket} sudah ditutup dan diarsipkan. Terima kasih telah melapor.',
                              'mahasiswa/tiket.php?id={id}'],
];

function notif_ikon(string $jenis): string
{
    static $peta = [
        'aduan_baru' => 'file-plus', 'klarifikasi_dijawab' => 'message', 'klarifikasi_diminta' => 'message',
        'tanggapan_baru' => 'message', 'dikembalikan' => 'refresh', 'dialihkan_dari' => 'refresh', 'diproses_ulang' => 'refresh',
        'banding_diajukan' => 'scale', 'banding_diterima' => 'scale', 'banding_ditolak' => 'scale',
        'rating_masuk' => 'star', 'ditugasi' => 'send', 'diproses' => 'send', 'ditolak' => 'alert',
        'terverifikasi' => 'shield-check', 'selesai_ditangani' => 'check-circle', 'ditutup' => 'archive',
        'sla_verifikasi' => 'clock', 'sla_tindak_lanjut' => 'clock',
    ];
    return $peta[$jenis] ?? 'bell';
}

function notif_waktu(string $stempel): string
{
    $t = strtotime($stempel);
    if ($t === false) { return ''; }
    $selisih = time() - $t;
    if ($selisih < 60)     { return 'Baru saja'; }
    if ($selisih < 3600)   { return (int) floor($selisih / 60) . ' menit lalu'; }
    if ($selisih < 86400)  { return (int) floor($selisih / 3600) . ' jam lalu'; }
    if ($selisih < 172800) { return 'Kemarin, ' . date('H:i', $t); }
    return date('d/m/Y H:i', $t);
}
