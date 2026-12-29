<?php
// Menu sidebar per peran: [label, halaman]. Isi null bila halamannya belum dibuat
// (tampil abu-abu). Saat halaman sudah jadi, ganti null dengan jalurnya.
function menu_role(string $role): array
{
    $menu = [
        'mahasiswa' => [
            ['Ajukan pengaduan',         'mahasiswa/ajukan.php'],
            ['Status pengaduan',         'mahasiswa/status.php'],
            ['Klarifikasi tambahan',     'mahasiswa/klarifikasi.php'],
            ['Tanggapan',                'mahasiswa/tanggapan.php'],
            ['Rating dan umpan balik',   'mahasiswa/rating.php'],
        ],
        'admin' => [
            ['Dashboard',                       'admin/dashboard.php'],
            ['Daftar aduan',                    'admin/daftar-aduan.php'],
            ['Verifikasi pengaduan',            'admin/verifikasi.php'],
            ['Meneruskan pengaduan',            'admin/meneruskan.php'],
            ['Meninjau banding',                'admin/banding.php'],
            ['Menutup dan mengarsipkan tiket',  'admin/penutupan.php'],
            ['Kelola pengguna',                 'admin/pengguna.php'],
        ],
        'pihak_terkait' => [
            ['Dashboard',                'pihak-terkait/dashboard.php'],
            ['Pengaduan diteruskan',     'pihak-terkait/diteruskan.php'],
            ['Menindaklanjuti pengaduan', 'pihak-terkait/tindak-lanjut.php'],
        ],
    ];
    return $menu[$role] ?? [];
}
