<?php
require_once __DIR__ . '/../Helpers/data.php';

class PublikController extends Controller
{
    public function beranda(): void
    {
        $judul = $this->app['nama'] . ' – ' . $this->app['tagline'];
        $this->view('publik/index', data_landing() + ['judul' => $judul]);
    }
    public function cekStatus(): void
    {
        // Halaman publik: hanya menampilkan status dan riwayat tahap, tanpa judul atau identitas pelapor.

        $no      = strtoupper(trim($_GET['tiket'] ?? ''));
        $tiket   = null;
        $riwayat = [];

        if ($no !== '') {
            $model = new PengaduanModel($this->db);
            $tiket = $model->cariTiket($no);
            if ($tiket) {
                $riwayat = $model->riwayatPublik($tiket['id_pengaduan']);
            }
        }

        $judul = 'Cek status tiket – ' . $this->app['nama'];
        $this->view('publik/cek-status', compact('judul', 'no', 'riwayat', 'tiket'));
    }
    public function bukti(): void
    {
        // Unduh/lihat satu berkas bukti. File disimpan di storage/bukti dan TIDAK bisa dibuka langsung lewat URL;
        // semua akses lewat sini agar hak aksesnya diperiksa dulu.
        //   bukti.php?id=N         bukti yang dilampirkan pelapor pada aduan
        //   bukti.php?t=1&id=N     bukti yang dilampirkan pihak terkait pada tanggapannya
        //   bukti.php?k=1&id=N     bukti yang dilampirkan pelapor pada jawaban klarifikasi tambahan
        Auth::wajibLogin();

        $id            = (int) ($_GET['id'] ?? 0);
        $dariTanggapan = ($_GET['t'] ?? '') === '1';
        $dariKlarifikasi = ($_GET['k'] ?? '') === '1';

        $model = new BuktiModel($this->db);
        $b = $model->cari($id, $dariTanggapan, $dariKlarifikasi);

        $boleh = $b && $model->bolehDiakses($b, Auth::id(), Auth::role());
        if (!$boleh) { http_response_code(404); exit('Berkas tidak ditemukan.'); }  // 404 agar keberadaan berkas tidak bocor

        $dir  = realpath(__DIR__ . '/../../storage/bukti');
        $path = $dir ? realpath($dir . '/' . basename($b['nama_file'])) : false;
        if (!$path || strpos($path, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
            http_response_code(404);
            exit('Berkas tidak ditemukan.');
        }

        // Hanya tipe yang memang boleh diunggah (lihat app/Helpers/unggah.php)
        $tipeOk = ['image/jpeg', 'image/png', 'application/pdf'];
        $tipe   = in_array($b['tipe'], $tipeOk, true) ? $b['tipe'] : 'application/octet-stream';

        header('Content-Type: ' . $tipe);
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($b['nama_asli']));
        readfile($path);

    }
}
