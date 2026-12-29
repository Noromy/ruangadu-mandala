<?php
class NotifikasiController extends Controller
{
    public function index(): void
    {
        // Notifikasi: untuk semua peran. Daftar pemberitahuan milik pengguna yang sedang login,
        // dengan filter "belum dibaca", tombol tandai dibaca, dan tandai semua dibaca.
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        Auth::wajibLogin();

        $uid = Auth::id();
        $notifModel = new NotifikasiModel($this->db);

        // Jalur halaman ini beserta filter dan halaman yang sedang aktif (dipakai untuk tautan dan redirect)

        $filter = ($_GET['tampil'] ?? '') === 'belum' ? 'belum' : 'semua';
        $hal    = max(1, (int) ($_GET['hal'] ?? 1));
        $galat  = null;

        // 1) Buka satu notifikasi: tandai dibaca, lalu menuju halaman yang dimaksud.
        //    Hanya notifikasi milik sendiri, dan tautannya harus lolos Auth::tujuanAman().
        if (isset($_GET['buka'])) {
            try {
                $n = (new NotifikasiModel($this->db))->ambil($uid, (int) $_GET['buka']);
                if ($n) {
                    $notifModel->tandaiDibaca($uid, (int) $n['id_notifikasi']);
                    redirect(Auth::tujuanAman($n['tautan']) ?? 'notifikasi.php');
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
            }
            redirect('notifikasi.php');
        }

        // 2) Aksi (POST): tandai satu atau semua dibaca. Berhasil -> redirect ke halaman yang sama.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $aksi = (string) ($_POST['aksi'] ?? '');
            if (!Auth::csrfValid($_POST['csrf'] ?? null)) {
                $galat = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.';
            } else {
                try {
                    if ($aksi === 'baca') {
                        $notifModel->tandaiDibaca($uid, (int) ($_POST['id'] ?? 0));
                        redirect(jalur_notif($filter, $hal));
                    } elseif ($aksi === 'semua') {
                        $notifModel->tandaiDibaca($uid);
                        flash_set('Semua notifikasi ditandai sudah dibaca.');
                        redirect('notifikasi.php');
                    } else {
                        $galat = 'Aksi tidak dikenal.';
                    }
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $galat = DEBUG ? $e->getMessage() : 'Gagal menyimpan. Coba lagi beberapa saat.';
                }
            }
        }

        // 3) Data halaman
        $daftar  = [];
        $total   = 0;
        $belum   = 0;
        $halMaks = 1;
        try {
            (new NotifikasiModel($this->db))->bersihkan($uid);
            $belum = $notifModel->belumDibaca($uid);
            [$daftar, $total] = $notifModel->daftar($uid, $filter, $hal);
            $halMaks = max(1, (int) ceil($total / NOTIF_PER_HALAMAN));
            if ($hal > $halMaks) {   // mis. setelah menandai dibaca di filter "belum dibaca" pada halaman terakhir
                $hal = $halMaks;
                [$daftar, $total] = $notifModel->daftar($uid, $filter, $hal);
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat ??= DEBUG ? $e->getMessage() : 'Notifikasi gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Notifikasi';
        $this->view('notifikasi/index', compact('belum', 'daftar', 'filter', 'galat', 'hal', 'halMaks', 'judul'));
    }
}
