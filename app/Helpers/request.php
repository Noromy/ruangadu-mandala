<?php
// Membaca input permintaan, menyusun jalur halaman, dan membuat password awal.
function get_teks(string $kunci, int $maks = 100): string
{
    $v = $_GET[$kunci] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $maks) : '';
}

function post_teks(string $kunci, int $maks = 255): string
{
    $v = $_POST[$kunci] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $maks) : '';
}

function jalur_pengguna(array $filter, int $hal = 1): string
{
    $param = array_filter($filter + ['hal' => $hal > 1 ? $hal : ''], fn($v) => $v !== '' && $v !== null);
    return 'admin/pengguna.php' . ($param ? '?' . http_build_query($param) : '');
}

function jalur_notif(string $filter, int $hal = 1): string
{
    $param = array_filter(['tampil' => $filter === 'belum' ? 'belum' : '', 'hal' => $hal > 1 ? $hal : ''], fn($v) => $v !== '' && $v !== null);
    return 'notifikasi.php' . ($param ? '?' . http_build_query($param) : '');
}

// Password awal acak yang mudah diketik (sama dengan skrip import)
function password_awal(): string
{
    $kata = ['Melati', 'Kenanga', 'Cendana', 'Rajawali', 'Garuda', 'Rinjani', 'Semeru', 'Bromo', 'Arjuna', 'Mandala'];
    return $kata[random_int(0, count($kata) - 1)] . random_int(1000, 9999);
}
