<?php
class MahasiswaController extends Controller
{
    public function dashboard(): void
    {
        $this->tampilDashboard('mahasiswa', 'mahasiswa/dashboard', 'Dashboard Mahasiswa');
    }
    public function ajukan(): void
    {
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        require_once __DIR__ . '/../Helpers/unggah.php';   // aturan unggah bukti (MAKS_FILE, MAKS_UKURAN, TIPE_OK)
        Auth::wajibRole('mahasiswa');

        $daftarJenis = (new MasterModel($this->db))->jenisDenganUnit();
        $idJenis   = array_map('intval', array_column($daftarJenis, 'id_jenis'));
        $idRahasia = array_map('intval', array_column(array_filter($daftarJenis, fn($j) => $j['boleh_rahasia']), 'id_jenis'));

        $in    = ['id_jenis' => 0, 'judul' => '', 'deskripsi' => '', 'tanggal' => '', 'rahasia' => isset($_GET['rahasia'])];
        $gagal = false;
        $sebab = []; 

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $in = [
                'id_jenis'  => (int) ($_POST['id_jenis'] ?? 0),
                'judul'     => trim($_POST['judul'] ?? ''),
                'deskripsi' => trim($_POST['deskripsi'] ?? ''),
                'tanggal'   => $_POST['tanggal'] ?? '',
                'rahasia'   => !empty($_POST['rahasia']),
            ];

            // 1) Validasi data
          // semua alasan gagal dikumpulkan di sini

            // Jika total unggahan melebihi post_max_size, PHP membuang seluruh $_POST dan $_FILES
            if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                $sebab[] = 'Ukuran total unggahan melebihi post_max_size di php.ini.';
            }
            if (!Auth::csrfValid($_POST['csrf'] ?? null)) { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman form lalu kirim lagi.'; }
            if (!in_array($in['id_jenis'], $idJenis, true)) { $sebab[] = 'Jenis pengaduan belum dipilih atau tidak valid.'; }
            if (mb_strlen($in['judul']) < 10 || mb_strlen($in['judul']) > 100) { $sebab[] = 'Judul harus 10 sampai 100 karakter.'; }
            if (mb_strlen($in['deskripsi']) < 30) { $sebab[] = 'Kronologi minimal 30 karakter.'; }
            $tgl = DateTime::createFromFormat('!Y-m-d', $in['tanggal']);
            if (!$tgl || $tgl->format('Y-m-d') !== $in['tanggal'] || $tgl > new DateTime('today')) {
                $sebab[] = 'Tanggal kejadian tidak valid atau di masa depan.';
            }
            if ($in['rahasia'] && !in_array($in['id_jenis'], $idRahasia, true)) {
                $sebab[] = 'Mode rahasia hanya berlaku untuk jenis PPKPT.';
            }

            // 2) Validasi bukti (opsional): tipe asli file, ukuran, jumlah
            $bukti = [];
            if (!$sebab) { $bukti = periksa_unggahan('bukti', $sebab); }
            $valid = !$sebab;

            // 3) Simpan: tiket, riwayat status, dan file bukti dalam satu transaksi
            if ($valid) {
                try {
                    $nomor = (new AlurModel($this->db))->ajukan(Auth::id(), $in, $bukti);

                    flash_set("Pengaduan terkirim. Nomor tiketmu: $nomor");
                    redirect('mahasiswa/status.php');
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Pengaduan gagal dikirim. Coba lagi beberapa saat.';
                    $valid = false;
                }
            }
            $gagal = !$valid;   // satu notifikasi gagal saja, tanpa merinci penyebab
        }

        $judul = 'Ajukan pengaduan';
        $this->view('mahasiswa/ajukan', compact('daftarJenis', 'gagal', 'in', 'judul', 'sebab'));
    }
    public function status(): void
    {
        Auth::wajibRole('mahasiswa');

        $daftar = (new PengaduanModel($this->db))->milikMahasiswa(Auth::id());

        $judul = 'Status pengaduan';
        $this->view('mahasiswa/status', compact('daftar', 'judul'));
    }
    public function tiket(): void
    {
        // Detail satu aduan milik mahasiswa: status, klarifikasi, tanggapan, riwayat, serta penilaian dan banding.
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        Auth::wajibRole('mahasiswa');

        $uid = Auth::id();
        $id  = (int) ($_GET['id'] ?? 0);

        // Hanya aduan milik sendiri; selain itu "tidak ditemukan" agar keberadaan tiket orang lain tidak bocor
        $aduan = (new PengaduanModel($this->db))->detailMilik($id, $uid);
        if (!$aduan) { http_response_code(404); exit('Aduan tidak ditemukan.'); }

        $bukti       = (new PengaduanModel($this->db))->ambilBukti($id);
        $klarifikasi = (new KlarifikasiModel($this->db))->ambilByAduan($id);
        $tanggapan   = (new TanggapanModel($this->db))->ambilByAduan($id);
        $riwayat     = (new PengaduanModel($this->db))->ambilRiwayat($id);
        $rating      = (new PengaduanModel($this->db))->ambilRating($id);
        $banding     = (new PengaduanModel($this->db))->ambilBanding($id);

        $perluJawab = $perluJawabPetugas = false;
        foreach ($klarifikasi as $k) {
            if ($k['jawaban'] === null) { $perluJawab = true; if ($k['tahap'] === 'penanganan') { $perluJawabPetugas = true; } }
        }

        // Alasan penolakan = catatan pada riwayat "Ditolak" terakhir
        $alasan = null;
        foreach ($riwayat as $r) { if ($r['status'] === 'Ditolak') { $alasan = $r['catatan']; } }

        // Tahapan setelah Selesai ditangani:
        // 1. Konfirmasi tanggapan dulu (puas_pada masih NULL dan belum rating; berlaku juga setelah banding diterima)
        // 2. Jika klik "Sudah puas", puas_pada terisi -> form Rating terbuka
        // 3. Jika klik "Belum puas", form Banding terbuka
        $sudahPuas       = $aduan['puas_pada'] !== null;
        $perluKonfirmasi = $aduan['status'] === 'Selesai ditangani' && !$sudahPuas && !$rating;
        $bisaNilai       = (($aduan['status'] === 'Selesai ditangani' && $sudahPuas) || $aduan['status'] === 'Banding ditolak') && !$rating;
        $dalamBatas      = (time() - strtotime($aduan['diperbarui_pada'])) <= BATAS_RESPONS_HARI * 86400;
        $bisaBanding     = PengaduanModel::bandingBoleh($aduan['status'], $sudahPuas, (bool) $rating, $banding, $dalamBatas);
        $daftarBanding   = (new PengaduanModel($this->db))->daftarBanding($id);

        $in    = ['nilai' => 0, 'umpan_balik' => '', 'alasan' => ''];
        $sebab = [];
        $form  = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $form = (string) ($_POST['aksi'] ?? '');
            $in   = [
                'nilai'       => (int) ($_POST['nilai'] ?? 0),
                'umpan_balik' => trim((string) ($_POST['umpan_balik'] ?? '')),
                'alasan'      => trim((string) ($_POST['alasan'] ?? '')),
            ];
            if (!Auth::csrfValid($_POST['csrf'] ?? null)) { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }

            if ($form === 'konfirmasi_puas') {
                if (!$perluKonfirmasi) { $sebab[] = 'Tanggapan ini tidak perlu dikonfirmasi lagi.'; }
            } elseif ($form === 'rating') {
                if (!$bisaNilai)                                   { $sebab[] = 'Konfirmasi puas atas tanggapan terlebih dahulu sebelum memberi penilaian.'; }
                if ($in['nilai'] < 1 || $in['nilai'] > 5)          { $sebab[] = 'Pilih nilai 1 sampai 5.'; }
                if (mb_strlen($in['umpan_balik']) > 1000)          { $sebab[] = 'Umpan balik maksimal 1000 karakter.'; }
            } elseif ($form === 'banding') {
                if (!$bisaBanding)                                 { $sebab[] = 'Banding tidak bisa diajukan untuk aduan ini.'; }
                if (mb_strlen($in['alasan']) < 20 || mb_strlen($in['alasan']) > 1000) { $sebab[] = 'Alasan banding harus 20 sampai 1000 karakter.'; }
            } else {
                $sebab[] = 'Tindakan tidak dikenal.';
            }

            if (!$sebab) {
                try {
                    $alur = new AlurModel($this->db);
                    if ($form === 'konfirmasi_puas') {
                        $alur->konfirmasiPuas($id, $uid);
                        flash_set('Terima kasih telah mengonfirmasi tanggapan. Silakan beri rating dan umpan balik.');
                        redirect('mahasiswa/tiket.php?id=' . $id . '#nilai');
                    }
                    if ($form === 'rating') {
                        $alur->nilai($id, $uid, $in['nilai'], $in['umpan_balik']);
                        $pesan = 'Terima kasih, penilaianmu tersimpan.';
                    } else {
                        $alur->banding($id, $uid, $in['alasan']);
                        $pesan = 'Bandingmu terkirim. Admin akan meninjaunya.';
                    }
                    flash_set($pesan);
                    redirect('mahasiswa/tiket.php?id=' . $id);
                } catch (DomainException $e) {
                    $sebab[] = $e->getMessage();
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $sebab[] = $e->getCode() === '23505' ? 'Penilaian atau banding untuk aduan ini sudah tersimpan.' : (DEBUG ? $e->getMessage() : 'Gagal menyimpan. Coba lagi beberapa saat.');
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Gagal menyimpan. Coba lagi beberapa saat.';
                }
            }
        }

        $bukaBanding = ($form === 'banding' && !empty($sebab)) || isset($_GET['banding']);
        $menuAktif   = 'mahasiswa/status.php';
        $judul       = 'Detail pengaduan';
        $this->view('mahasiswa/tiket', compact('aduan', 'alasan', 'banding', 'daftarBanding', 'bisaBanding', 'bisaNilai', 'bukaBanding', 'bukti', 'form', 'id', 'in', 'judul', 'klarifikasi', 'menuAktif', 'perluJawab', 'perluJawabPetugas', 'perluKonfirmasi', 'rating', 'riwayat', 'sebab', 'tanggapan'));
    }
    public function klarifikasi(): void
    {
        // Klarifikasi tambahan (mahasiswa): menjawab pertanyaan dari
        //   - Admin (tahap verifikasi): aduan berstatus "Menunggu klarifikasi". Setelah semua pertanyaan terjawab, aduan kembali ke
        //     antrean verifikasi (status Baru).
        //   - Petugas pihak terkait (tahap penanganan): aduan berstatus Diproses/Diproses ulang. Status tidak berubah; petugas diberi notifikasi.
        // Jawaban boleh disertai bukti lanjutan (opsional, JPG/PNG/PDF), disimpan di bukti_klarifikasi.
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        require_once __DIR__ . '/../Helpers/unggah.php';   // aturan unggah bukti (MAKS_FILE, MAKS_UKURAN, TIPE_OK)
        Auth::wajibRole('mahasiswa');

        $uid      = Auth::id();
        $sebab    = [];
        $galatId  = 0;          // pertanyaan yang jawabannya gagal, agar isian tidak hilang
        $isianMap = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Bila total unggahan melebihi post_max_size, PHP membuang seluruh $_POST dan $_FILES
            $kebesaran = empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
            $idK     = (int) ($_POST['id_klarifikasi'] ?? 0);
            $jawaban = trim((string) ($_POST['jawaban'] ?? ''));
            $galatId = $idK;
            $isianMap[$idK] = $jawaban;

            if ($kebesaran)                                           { $sebab[] = 'Ukuran total unggahan melebihi post_max_size di php.ini. Kecilkan atau kurangi berkas.'; }
            elseif (!Auth::csrfValid($_POST['csrf'] ?? null))              { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!$kebesaran && (mb_strlen($jawaban) < 10 || mb_strlen($jawaban) > 2000)) { $sebab[] = 'Jawaban harus 10 sampai 2000 karakter.'; }

            // Bukti lanjutan (opsional): tipe asli file, ukuran, jumlah
            $lampiran = [];
            if (!$sebab) { $lampiran = periksa_unggahan('bukti_klarifikasi', $sebab); }

            if (!$sebab) {
                try {
                    $semuaTerjawab = (new AlurModel($this->db))->jawabKlarifikasi($uid, $idK, $jawaban, $lampiran, $dariPetugas);

                    $ket = $lampiran ? ' beserta ' . count($lampiran) . ' bukti lanjutan' : '';
                    flash_set($dariPetugas ? 'Jawabanmu' . $ket . ' terkirim ke petugas yang menangani.'
                        : ($semuaTerjawab ? 'Jawabanmu' . $ket . ' terkirim. Aduan kembali ke antrean verifikasi Admin.' : 'Jawabanmu' . $ket . ' tersimpan.'));
                    redirect('mahasiswa/klarifikasi.php');
                } catch (DomainException $e) {
                    $sebab[] = $e->getMessage();
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Jawaban gagal disimpan. Coba lagi beberapa saat.';
                }
            }
        }

        $buka = $terjawab = [];
        $galat = null;
        try {
            // Pertanyaan Admin tampil selama belum dijawab; pertanyaan petugas hanya selama aduan masih dalam penanganan
            $buka = (new KlarifikasiModel($this->db))->terbuka($uid);

            $terjawab = (new KlarifikasiModel($this->db))->terjawab($uid);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        // Siapkan isian dan penanda galat per pertanyaan untuk tampilan
        $hariIni = date('Y-m-d');
        foreach ($buka as &$b) {
            $b['isian'] = $isianMap[(int) $b['id_klarifikasi']] ?? '';
            $b['galat'] = $galatId === (int) $b['id_klarifikasi'];
            $b['lewat'] = $b['tenggat'] !== null && $b['tenggat'] < $hariIni;
        }
        unset($b);
        // Galat pada pertanyaan yang sudah tidak ada di daftar (mis. aduan sudah selesai, tab lama) tetap harus terlihat
        $galatTampil = in_array(true, array_column($buka, 'galat'), true);

        $judul = 'Klarifikasi tambahan';
        $this->view('mahasiswa/klarifikasi', compact('buka', 'galat', 'galatTampil', 'judul', 'sebab', 'terjawab'));
    }
    public function tanggapan(): void
    {
        // Tanggapan (mahasiswa): aduan milikku yang sudah ditanggapi pihak terkait, yang terbaru dulu.
        Auth::wajibRole('mahasiswa');

        $daftar = [];
        $galat  = null;
        try {
            $daftar = (new PengaduanModel($this->db))->ditanggapi(Auth::id());
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Tanggapan';
        $this->view('mahasiswa/tanggapan', compact('daftar', 'galat', 'judul'));
    }
    public function rating(): void
    {
        // Rating dan umpan balik (mahasiswa): aduan yang menunggu penilaianmu, dan penilaian yang sudah diberikan.
        require_once __DIR__ . '/../Helpers/aduan.php';
        Auth::wajibRole('mahasiswa');

        $uid = Auth::id();
        $menunggu = $sudah = [];
        $galat = null;
        try {
            $menunggu = (new PengaduanModel($this->db))->menungguNilai($uid);

            $sudah = (new PengaduanModel($this->db))->sudahDinilai($uid);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Rating dan umpan balik';
        $this->view('mahasiswa/rating', compact('galat', 'judul', 'menunggu', 'sudah'));
    }
}
