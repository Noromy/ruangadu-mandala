<?php
require_once __DIR__ . '/../Helpers/aduan.php';

class StatistikModel
{
    public function __construct(private PDO $db) {}

    public function hitung(string $sql, array $p = []): int
    {
        try {
            $st = $this->db->prepare($sql);
            $st->execute($p);
            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    public function hitungTerlambat(string $sql, array $p, int $batas): int
    {
        try {
            $st = $this->db->prepare($sql);
            $st->execute($p);
            $n = 0;
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $tgl) {
                if ($tgl && hari_kerja($tgl) > $batas) { $n++; }
            }
            return $n;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    public function kartuStatistik(string $role, int $uid): array
    {
        switch ($role) {
            case 'mahasiswa':
                return [
                    ['Laporan saya', $this->hitung("SELECT fn_jumlah('mhs_total', :u)", ['u' => $uid])],
                    ['Sedang diproses', $this->hitung("SELECT fn_jumlah('mhs_proses', :u)", ['u' => $uid])],
                    ['Menunggu klarifikasi', $this->hitung("SELECT fn_jumlah('mhs_klarifikasi', :u)", ['u' => $uid])],
                    ['Perlu konfirmasi', $this->hitung("SELECT fn_jumlah('mhs_konfirmasi', :u)", ['u' => $uid])],
                    ['Siap dinilai', $this->hitung("SELECT fn_jumlah('mhs_nilai', :u)", ['u' => $uid])],
                    ['Selesai', $this->hitung("SELECT fn_jumlah('mhs_selesai', :u)", ['u' => $uid])],
                ];
            case 'admin':
                return [
                    ['Total laporan', $this->hitung("SELECT fn_jumlah('total', :u)", ['u' => $uid])],
                    ['Perlu diverifikasi', $this->hitung("SELECT fn_jumlah('baru', :u)", ['u' => $uid])],
                    ['Banding masuk', $this->hitung("SELECT fn_jumlah('banding', :u)", ['u' => $uid])],
                    ['Menunggu penutupan', $this->hitung("SELECT fn_jumlah('penutupan', :u)", ['u' => $uid])],
                    ['Melewati batas waktu',
                        $this->hitungTerlambat("SELECT * FROM fn_tanggal_baru()", [], SLA_VERIFIKASI_HARI)
                        + $this->hitungTerlambat("SELECT * FROM fn_tanggal_sla('admin', :u)", ['u' => $uid], SLA_TINDAK_LANJUT_HARI)],
                ];
            default:
                return [
                    ['Disposisi untuk saya', $this->hitung('SELECT fn_disposisi_saya(:u)', ['u' => $uid])],
                    ['Perlu ditindaklanjuti', $this->hitung("SELECT fn_jumlah('tugas', :u)", ['u' => $uid])],
                    ['Melewati batas waktu', $this->hitungTerlambat("SELECT * FROM fn_tanggal_sla('pihak', :u)", ['u' => $uid], SLA_TINDAK_LANJUT_HARI)],
                ];
        }
    }

    public function tiketTerbaru(string $role, int $uid): array
    {
        try {
            $st = $this->db->prepare('SELECT * FROM fn_tiket_terbaru(:r, :u)');
            $st->execute(['r' => $role, 'u' => $uid]);
            return $st->fetchAll();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // Angka "perlu tindakan" di samping menu: [halaman => jumlah]. Hanya yang > 0 yang ditampilkan.
    public function lencanaMenu(string $role, int $uid): array
    {
        $batas = defined('BATAS_RESPONS_HARI') ? BATAS_RESPONS_HARI : 14;
        switch ($role) {
            case 'mahasiswa':
                return [
                    'mahasiswa/klarifikasi.php' => $this->hitung('SELECT fn_klarifikasi_jumlah(:u)', ['u' => $uid]),
                    'mahasiswa/tanggapan.php'   => $this->hitung("SELECT fn_jumlah('mhs_konfirmasi', :u)", ['u' => $uid]),
                    'mahasiswa/rating.php'      => $this->hitung("SELECT fn_jumlah('mhs_nilai', :u)", ['u' => $uid]),
                ];
            case 'admin':
                return [
                    'admin/verifikasi.php'  => $this->hitung("SELECT fn_jumlah('baru', :u)", ['u' => $uid]),
                    'admin/meneruskan.php'  => $this->hitung("SELECT fn_jumlah('teruskan', :u)", ['u' => $uid]),
                    'admin/banding.php'     => $this->hitung("SELECT fn_jumlah('banding', :u)", ['u' => $uid]),
                    'admin/penutupan.php'   => $this->hitung("SELECT fn_jumlah('siap_tutup', :u, CAST(:h AS integer))", ['u' => $uid, 'h' => $batas]),
                ];
            default:
                return [
                    'pihak-terkait/tindak-lanjut.php' => $this->hitung("SELECT fn_jumlah('tugas', :u)", ['u' => $uid]),
                ];
        }
    }
}
