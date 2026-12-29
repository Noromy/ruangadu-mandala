<?php
// Konstanta dan fungsi format tampilan untuk halaman aduan (admin dan pihak terkait).
// Seluruh akses database berada di app/Models/ (PengaduanModel, TanggapanModel, KlarifikasiModel).

const SIAP_DITERUSKAN      = ['Terverifikasi', 'Diproses ulang'];
const BISA_DIALIHKAN       = ['Diproses'];
const SIAP_DITINDAKLANJUTI = ['Diproses', 'Diproses ulang'];
const DAFTAR_PRIORITAS     = ['rendah', 'sedang', 'tinggi'];

const JENIS_PPKPT = 'PPKPT';
const UNIT_PPKPT  = 'Satgas PPKPT';

const BATAS_RESPONS_HARI = 14;
const SIAP_DINILAI       = ['Selesai ditangani', 'Banding ditolak'];

const SLA_VERIFIKASI_HARI    = 3;
const SLA_TINDAK_LANJUT_HARI = 7;

function ukuran_berkas(int $byte): string
{
    return $byte >= 1048576
        ? number_format($byte / 1048576, 1, ',', '.') . ' MB'
        : max(1, (int) round($byte / 1024)) . ' KB';
}

function bintang(int $nilai): string
{
    $h = '<span class="bintang" role="img" aria-label="Nilai ' . $nilai . ' dari 5">';
    for ($i = 1; $i <= 5; $i++) {
        $h .= ikon('star', 18, $i <= $nilai ? 'ikon bintang__isi' : 'ikon bintang__kosong');
    }
    return $h . '</span>';
}

function hari_kerja(string $dari, ?string $sampai = null): int
{
    $a = (new DateTimeImmutable($dari))->setTime(0, 0);
    $b = (new DateTimeImmutable($sampai ?? 'now'))->setTime(0, 0);
    $n = 0;
    for ($d = $a->modify('+1 day'); $d <= $b && $n < 400; $d = $d->modify('+1 day')) {
        if ((int) $d->format('N') < 6) { $n++; }
    }
    return $n;
}

function sla_badge(?string $sejak, int $batas): string
{
    if (!$sejak) { return ''; }
    $hari = hari_kerja($sejak);
    if ($hari > $batas) {
        return '<span class="lencana lencana--tinggi">' . ikon('alert', 14) . 'Terlambat ' . ($hari - $batas) . ' hari kerja</span>';
    }
    return '<span class="lencana">' . $hari . ' dari ' . $batas . ' hari kerja</span>';
}
