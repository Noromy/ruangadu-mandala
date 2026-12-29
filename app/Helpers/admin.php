<?php
// Konstanta dan fungsi bantu halaman Admin (tanpa akses database).
const KEPUTUSAN = ['terima', 'tolak', 'klarifikasi'];
const PUTUSAN = ['terima', 'tolak'];
const PER_HALAMAN = 15;
const USER_PER_HALAMAN = 15;
const MAKS_SEKALI = 50;      // batas jumlah tiket per sekali tutup
const STATUS_ADUAN = [
    'Baru', 'Menunggu klarifikasi', 'Terverifikasi', 'Ditolak', 'Diproses',
    'Selesai ditangani', 'Banding', 'Diproses ulang', 'Banding ditolak',
    'Menunggu penutupan', 'Selesai',
];
const PRIORITAS_ADUAN = ['rendah', 'sedang', 'tinggi'];
const STATUS_AKUN = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'];
const STATUS_MHS = ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'lulus' => 'Lulus', 'keluar' => 'Keluar'];

function tautan_daftar(array $filter, int $hal): string
{
    $param = array_filter($filter + ['hal' => $hal > 1 ? $hal : ''], fn($v) => $v !== '' && $v !== null);
    return url('admin/daftar-aduan.php' . ($param ? '?' . http_build_query($param) : ''));
}
