<?php
class PihakTerkaitController extends Controller
{
    public function dashboard(): void
    {
        $this->tampilDashboard('pihak_terkait', 'pihak-terkait/dashboard', 'Dashboard Pihak Terkait');
    }
    public function diteruskan(): void
    {
        // Pengaduan diteruskan (pihak terkait): semua aduan yang pernah ditugaskan ke akun ini.
        require_once __DIR__ . '/../Helpers/aduan.php';
        Auth::wajibRole('pihak_terkait');

        $uid    = Auth::id();
        $daftar = [];
        $galat  = null;
        try {
            // "aktif" = penugasan terakhir aduan itu masih ke akun ini (bila diteruskan ulang ke orang lain, tidak aktif lagi)
            $daftar = (new PengaduanModel($this->db))->diteruskanUntuk($uid);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Pengaduan diteruskan';
        $this->view('pihak-terkait/diteruskan', compact('daftar', 'galat', 'judul'));
    }
    public function tindakLanjut(): void
    {
        // Menindaklanjuti pengaduan (pihak terkait).
        //   tanpa ?id= : antrean aduan yang perlu dikerjakan (prioritas tinggi dulu, lalu yang paling lama)
        //   dengan ?id=: halaman kerja satu aduan, dengan dua bagian:
        //       Tanggapan untuk pelapor -> jawaban resmi yang dibaca mahasiswa, boleh dengan lampiran bukti (tidak mengubah status)
        //       Klarifikasi tambahan    -> pertanyaan petugas kepada pelapor; dijawab di mahasiswa/klarifikasi.php (tidak mengubah status)
        //       Ubah status             -> tandai selesai ditangani, atau kembalikan ke Admin
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        require_once __DIR__ . '/../Helpers/unggah.php';
        Auth::wajibRole('pihak_terkait');

        $uid = Auth::id();
        $id  = (int) ($_GET['id'] ?? 0);

        $antrean = [];
        $galat   = null;
        $sebab   = [];
        $form    = '';
        $in      = ['isi' => '', 'alasan' => '', 'pertanyaan' => ''];
        $lampiran = [];

        if ($id <= 0) {
            // ---------- Antrean ----------
            try {
                $antrean = (new PengaduanModel($this->db))->antreanKerja($uid);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $galat = DEBUG ? $e->getMessage() : 'Antrean gagal dimuat. Coba lagi beberapa saat.';
            }
            $aduan = $disposisi = null;
            $bisa = false;
            $bukti = $tanggapan = $riwayat = $klarifikasi = [];
            $menungguJawaban = false;
            $banding = null;
            $jumlahTanggapan = 0;
        } else {
            // ---------- Halaman kerja satu aduan ----------
            $aduan = (new PengaduanModel($this->db))->ambilDetail($id);
            $disposisi = (new PengaduanModel($this->db))->penugasan($id, $uid);
            if (!$aduan || !$disposisi) { http_response_code(404); exit('Aduan tidak ditemukan.'); }
            // Kasus PPKPT hanya boleh dibuka Satgas PPKPT (404 agar keberadaannya tidak bocor)
            if ($aduan['ppkpt'] && !(new PengaduanModel($this->db))->adalahSatgasPpkpt($uid)) { http_response_code(404); exit('Aduan tidak ditemukan.'); }

            // Identitas pelapor pada aduan rahasia: hanya Satgas PPKPT yang sedang ditugasi pada aduan ini.
            if ($aduan['rahasia'] && (new PengaduanModel($this->db))->bolehLihatIdentitas($uid, $id)) {
                $aduan = (new PengaduanModel($this->db))->ambilDetail($id, true);
            }

            // Boleh bertindak hanya bila status masih berjalan DAN penugasan terakhir adalah akun ini
            $bisa = in_array($aduan['status'], SIAP_DITINDAKLANJUTI, true) && (new PengaduanModel($this->db))->petugasAktif($id) === $uid;

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                // Bila total unggahan melebihi post_max_size, PHP membuang seluruh $_POST dan $_FILES
                $kebesaran = empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
                $form = (string) ($_POST['aksi'] ?? '');
                $in = [
                    'isi'    => trim((string) ($_POST['isi'] ?? '')),
                    'alasan' => trim((string) ($_POST['alasan'] ?? '')),
                    'pertanyaan' => trim((string) ($_POST['pertanyaan'] ?? '')),
                ];
                if ($kebesaran) { $sebab[] = 'Ukuran total unggahan melebihi post_max_size di php.ini. Kecilkan atau kurangi berkas.'; }
                elseif (!Auth::csrfValid($_POST['csrf'] ?? null)) { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
                if (!$bisa) { $sebab[] = 'Aduan ini tidak bisa lagi kamu tindaklanjuti (status berubah atau dialihkan).'; }

                if ($form === 'tanggapan') {
                    if (mb_strlen($in['isi']) < 20 || mb_strlen($in['isi']) > 2000) { $sebab[] = 'Tanggapan harus 20 sampai 2000 karakter.'; }
                    if (!$sebab) { $lampiran = periksa_unggahan('bukti_tanggapan', $sebab); }   // opsional: tipe asli, ukuran, jumlah
                } elseif ($form === 'klarifikasi') {
                    if (mb_strlen($in['pertanyaan']) < 10 || mb_strlen($in['pertanyaan']) > 1000) { $sebab[] = 'Pertanyaan harus 10 sampai 1000 karakter.'; }
                } elseif ($form === 'kembalikan') {
                    if (mb_strlen($in['alasan']) < 10 || mb_strlen($in['alasan']) > 500) { $sebab[] = 'Alasan pengembalian harus 10 sampai 500 karakter.'; }
                } elseif ($form !== 'selesai' && !$kebesaran) {
                    $sebab[] = 'Tindakan tidak dikenal.';
                }

                if (!$sebab) {
                    try {
                        $pesan = (new AlurModel($this->db))->tindakLanjut($id, $uid, $form, $in, $lampiran, Auth::nama());

                        flash_set($pesan);
                        redirect($form === 'kembalikan' ? 'pihak-terkait/tindak-lanjut.php' : 'pihak-terkait/tindak-lanjut.php?id=' . $id);
                    } catch (DomainException $e) {
                        $sebab[] = $e->getMessage();
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                        $sebab[] = DEBUG ? $e->getMessage() : 'Gagal menyimpan. Coba lagi beberapa saat.';
                    }
                }
            }

            $bukti           = (new PengaduanModel($this->db))->ambilBukti($id);
            $klarifikasi     = (new KlarifikasiModel($this->db))->ambilByAduan($id);
            $menungguJawaban = false;   // ada pertanyaan petugas yang belum dijawab pelapor
            foreach ($klarifikasi as $kl) { if ($kl['tahap'] === 'penanganan' && $kl['jawaban'] === null) { $menungguJawaban = true; } }
            $tanggapan       = (new TanggapanModel($this->db))->ambilByAduan($id);
            $riwayat         = (new PengaduanModel($this->db))->ambilRiwayat($id);
            $banding         = (new PengaduanModel($this->db))->ambilBanding($id);
            $jumlahTanggapan = (new TanggapanModel($this->db))->jumlahSejakPenugasan($id);
        }

        $menuAktif = 'pihak-terkait/tindak-lanjut.php';
        $judul     = $id > 0 ? 'Tindak lanjut aduan' : 'Menindaklanjuti pengaduan';
        $this->view('pihak-terkait/tindak-lanjut', compact('aduan', 'antrean', 'banding', 'bisa', 'bukti', 'disposisi', 'form', 'galat', 'id', 'in', 'judul', 'jumlahTanggapan', 'klarifikasi', 'menuAktif', 'menungguJawaban', 'riwayat', 'sebab', 'tanggapan'));
    }
}
