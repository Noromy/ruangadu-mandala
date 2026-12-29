<?php
// Dipakai semua halaman (landing maupun dashboard): fungsi e() dan identitas aplikasi.

// Waktu ubah berkas aset, dipakai sebagai ?v=... agar browser memuat ulang CSS/JS setelah berkas diganti.
function versi(string $path): int
{
    foreach ([__DIR__ . '/../../public/' . $path, __DIR__ . '/../../' . $path] as $berkas) {
        if (is_file($berkas)) { return (int) filemtime($berkas); }
    }
    return 0;
}

// Rapikan nomor WhatsApp ke format internasional tanpa tanda plus: "0812-3456-7890" -> "6281234567890".
// Mengembalikan '' bila nomornya tidak masuk akal (dipakai juga sebagai pemeriksa).
function normalisasi_wa(string $nomor): string
{
    $n = preg_replace('/[\s\-().]/', '', $nomor);   // buang spasi, strip, kurung, titik
    if ($n === null || $n === '') { return ''; }
    if (str_starts_with($n, '+'))      { $n = substr($n, 1); }
    elseif (str_starts_with($n, '0'))  { $n = '62' . substr($n, 1); }
    elseif (str_starts_with($n, '8'))  { $n = '62' . $n; }          // diketik tanpa 0, mis. 8123...
    return preg_match('/^62[0-9]{8,13}$/', $n) ? $n : '';
}

// Pengaman output: bungkus teks dengan e() sebelum dicetak ke HTML.
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$app = [
    'nama'    => 'RuangAdu Mandala',
    'tagline' => 'Ruang aman untuk bersuara',
    'deskripsi' => 'RuangAdu Mandala: sampaikan laporan ke kampus, lalu pantau penanganannya sampai selesai.',
    'kampus'  => 'Institut Teknologi dan Sains Mandala',
    'email'   => 'pengaduan@kampus.ac.id',
    'telepon' => '(0341) 000-000',
    'alamat'  => 'Jl. Sumatera No. 118–120, Sumbersari, Jember, Jawa Timur',
    'jam'     => 'Senin–Jumat, 08.00–16.00',
];
// ---------------------------------------------------------------------------
// Pembantu tampilan: ikon SVG inline, logo, kelas status, inisial.
// Semua ikon memakai gaya garis 24x24 (currentColor), jadi warnanya mengikuti teks.
// ---------------------------------------------------------------------------

function ikon(string $nama, int $ukuran = 20, string $kelas = 'ikon'): string
{
    static $path = [
        'shield-check'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'lock'           => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'graduation-cap' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
        'wallet'         => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'users'          => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'ellipsis'       => '<circle cx="12" cy="12" r="10"/><path d="M8 12h.01M12 12h.01M16 12h.01"/>',
        'file-plus'      => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M9 15h6"/><path d="M12 18v-6"/>',
        'file-text'      => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'clipboard'      => '<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4M12 16h4M8 11h.01M8 16h.01"/>',
        'message'        => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'star'           => '<path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/>',
        'dashboard'      => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'inbox'          => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'send'           => '<path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/>',
        'refresh'        => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
        'archive'        => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
        'scale'          => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
        'log-out'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'menu'           => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'x'              => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'chevron-right'  => '<path d="m9 18 6-6-6-6"/>',
        'arrow-right'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'check'          => '<path d="M20 6 9 17l-5-5"/>',
        'search'         => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'eye'            => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'        => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>',
        'upload'         => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
        'info'           => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'alert'          => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'check-circle'   => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'clock'          => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'ticket'         => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
        'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'           => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'map-pin'        => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'wrench'         => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'pencil'         => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
        'trash'          => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
        'plus'           => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'more'           => '<circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/>',
        'power'          => '<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>',
        'key'            => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
        'bell'           => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'circle'         => '<circle cx="12" cy="12" r="9"/>',
    ];
    $isi = $path[$nama] ?? $path['circle'];
    return '<svg class="' . e($kelas) . '" width="' . $ukuran . '" height="' . $ukuran
         . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $isi . '</svg>';
}

// Ikon menu sidebar menurut label (menu.php tidak perlu diubah).
function ikon_menu(string $label): string
{
    static $peta = [
        'Ajukan pengaduan'               => 'file-plus',
        'Status pengaduan'               => 'clipboard',
        'Klarifikasi tambahan'           => 'message',
        'Tanggapan'                      => 'message',
        'Rating dan umpan balik'         => 'star',
        'Dashboard'                      => 'dashboard',
        'Daftar aduan'                   => 'inbox',
        'Verifikasi pengaduan'           => 'shield-check',
        'Meneruskan pengaduan'           => 'send',
        'Meninjau banding'               => 'scale',
        'Menutup dan mengarsipkan tiket' => 'archive',
        'Kelola pengguna'                => 'users',
        'Pengaduan diteruskan'           => 'inbox',
        'Menindaklanjuti pengaduan'      => 'refresh',
        'Menyusun tanggapan'             => 'message',
        'Memperbarui status'             => 'refresh',
    ];
    return ikon($peta[$label] ?? 'circle', 20);
}

// Kelas warna untuk lencana status. Teks status selalu ikut ditampilkan, warna hanya penguat.
function kelas_status(string $status): string
{
    return match ($status) {
        'Menunggu klarifikasi'              => 's-klarifikasi',
        'Terverifikasi', 'Diverifikasi'     => 's-verif',
        'Diproses', 'Diproses ulang'        => 's-proses',
        'Selesai ditangani', 'Menunggu penutupan' => 's-tutup',
        'Banding'                           => 's-banding',
        'Ditolak', 'Banding ditolak'        => 's-tolak',
        'Selesai'                           => 's-selesai',
        default                             => 's-baru',
    };
}

// Huruf awal nama untuk avatar (maksimal dua huruf).
function inisial(string $nama): string
{
    $kata = preg_split('/\s+/u', trim($nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    }
    return $hasil !== '' ? $hasil : '?';
}

// Logo sistem RuangAdu Mandala. Bila ada berkas assets/images/logo-ruangadu.svg|png|webp|jpg, itulah yang dipakai di
// header, footer, dan sidebar (satu berkas, tampil di semua tempat). Jika tidak ada, dipakai logo bawaan (SVG sebaris).
// Folder gambar dicari di public/assets/images (struktur MVC), lalu assets/images di akar (struktur lama).
// URL selalu absolut (lewat url()), jadi tetap benar di halaman bersarang seperti /mahasiswa/ajukan.
// $basis dipertahankan hanya agar pemanggilan lama tetap jalan; tidak lagi dipakai.
function berkas_gambar(array $nama): ?array
{
    $folder = [__DIR__ . '/../../public/assets/images/', __DIR__ . '/../../assets/images/'];
    foreach ($nama as $n) {
        foreach ($folder as $dir) {
            if (is_file($dir . $n)) { return [$n, $dir . $n]; }
        }
    }
    return null;
}

function logo_mark(int $ukuran = 40, string $basis = ''): string
{
    if ($b = berkas_gambar(['logo-ruangadu.svg', 'logo-ruangadu.png', 'logo-ruangadu.webp', 'logo-ruangadu.jpg'])) {
        $alamat = 'assets/images/' . $b[0] . '?v=' . filemtime($b[1]);   // ?v=waktu-ubah: browser memuat ulang saat logo diganti
        $alamat = function_exists('url') ? url($alamat) : $basis . $alamat;
        return '<img class="logo logo--gambar" src="' . e($alamat) . '" width="' . $ukuran . '" height="' . $ukuran . '" alt="">';
    }
    return '<svg class="logo" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
         . '<rect class="logo__bg" width="48" height="48" rx="14"/>'
         . '<path fill="#fff" d="M24 9.5c-8.3 0-15 5.9-15 13.2 0 4.1 2.1 7.7 5.4 10.2-.2 2-.9 3.8-2.1 5.1a.6.6 0 0 0 .5 1c3.3-.2 6-1.4 7.9-2.8.9.2 2.2.3 3.3.3 8.3 0 15-5.9 15-13.2S32.3 9.5 24 9.5Z"/>'
         . '<circle class="logo__cincin" cx="24" cy="22.7" r="10.4" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-dasharray="0.1 3.3392" opacity=".55"/>'
         . '<circle class="logo__cincin" cx="24" cy="22.7" r="6.6" fill="none" stroke-width="1.8"/>'
         . '<circle cx="24" cy="22.7" r="2.7" fill="#F5A524"/></svg>';
}

// Lambang kampus (assets/images/logo.*), ditampilkan sebagai penanda institusi di footer, login, dan bagian tentang.
// Mengembalikan '' bila berkasnya tidak ada.
function logo_kampus(int $ukuran = 44): string
{
    $b = berkas_gambar(['logo.svg', 'logo.png', 'logo.webp', 'logo.jpg']);
    if (!$b) { return ''; }
    $alamat = 'assets/images/' . $b[0] . '?v=' . filemtime($b[1]);
    $alamat = function_exists('url') ? url($alamat) : $alamat;
    return '<img class="logo-kampus" src="' . e($alamat) . '" width="' . $ukuran . '" height="' . $ukuran . '" alt="" loading="lazy">';
}

// Nama merek dua tingkat untuk header/footer/sidebar: "RuangAdu" tebal, "Mandala" kecil di bawahnya.
// Nama lengkap tetap dibaca utuh oleh pembaca layar lewat aria-label pada tautan merek.
function brand_nama(): string
{
    global $app;
    $nama  = (string) ($app['nama'] ?? 'RuangAdu Mandala');
    $bagian = explode(' ', $nama, 2);
    return '<span class="brand__nama"><span class="brand__utama">' . e($bagian[0]) . '</span>'
         . (isset($bagian[1]) ? '<span class="brand__sub">' . e($bagian[1]) . '</span>' : '') . '</span>';
}

