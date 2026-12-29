<?php
require_once __DIR__ . '/../Helpers/admin.php';

class AdminController extends Controller
{
    public function dashboard(): void
    {
        $this->tampilDashboard('admin', 'admin/dashboard', 'Dashboard Admin');
    }
    public function verifikasi(): void
    {
        // Verifikasi pengaduan (admin): antrean aduan baru, dan daftar yang sedang menunggu jawaban klarifikasi.
        require_once __DIR__ . '/../Helpers/aduan.php';
        Auth::wajibRole('admin');

        $baru = $menunggu = [];
        $sebab = [];
        $galat = null;
        try {
            // "pernah_klarifikasi": aduan kembali ke antrean setelah pelapor menjawab klarifikasi
            $baru = (new PengaduanModel($this->db))->antreanBaru();

            $menunggu = (new PengaduanModel($this->db))->menungguKlarifikasi();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Verifikasi pengaduan';
        $this->view('admin/verifikasi', compact('baru', 'galat', 'judul', 'menunggu'));
    }
    public function verifikasiAduan(): void
    {
        // Verifikasi satu aduan baru. Tiga keputusan:
        //   terima      -> status Terverifikasi (lanjut ke "Meneruskan pengaduan")
        //   tolak       -> status Ditolak, alasan wajib dan terlihat oleh pelapor
        //   klarifikasi -> status Menunggu klarifikasi, pelapor diminta menjawab pertanyaan admin
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        Auth::wajibRole('admin');


        $id    = (int) ($_GET['id'] ?? 0);
        $aduan = $id > 0 ? (new PengaduanModel($this->db))->ambilDetail($id) : null;
        if (!$aduan) { http_response_code(404); exit('Aduan tidak ditemukan.'); }

        // Aduan Baru: tiga keputusan. Aduan "Menunggu klarifikasi" yang pertanyaannya sudah LEWAT TENGGAT dan belum dijawab:
        // hanya boleh ditolak (pelapor tidak menjawab), supaya tiket tidak menggantung selamanya.
        
        $lewatTenggat = $aduan['status'] === 'Menunggu klarifikasi' && (new KlarifikasiModel($this->db))->adaLewatTenggat($id);
        $bisa         = $aduan['status'] === 'Baru' || $lewatTenggat;
        $pilihanBoleh = $lewatTenggat ? ['tolak'] : KEPUTUSAN;
        $in    = ['keputusan' => '', 'alasan' => $lewatTenggat ? 'Pelapor tidak menjawab permintaan klarifikasi sampai batas tenggat.' : '', 'pertanyaan' => '', 'tenggat' => ''];
        $sebab = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $in = [
                'keputusan'  => (string) ($_POST['keputusan'] ?? ''),
                'alasan'     => trim((string) ($_POST['alasan'] ?? '')),
                'pertanyaan' => trim((string) ($_POST['pertanyaan'] ?? '')),
                'tenggat'    => (string) ($_POST['tenggat'] ?? ''),
            ];
            if (!Auth::csrfValid($_POST['csrf'] ?? null))          { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!$bisa)                                       { $sebab[] = 'Aduan ini tidak lagi bisa diverifikasi.'; }
            if (!in_array($in['keputusan'], $pilihanBoleh, true)) { $sebab[] = 'Pilih keputusan.'; }

            if ($in['keputusan'] === 'tolak' && (mb_strlen($in['alasan']) < 10 || mb_strlen($in['alasan']) > 500)) {
                $sebab[] = 'Alasan penolakan harus 10 sampai 500 karakter. Alasan ini akan dibaca pelapor.';
            }
            if ($in['keputusan'] === 'klarifikasi') {
                if (mb_strlen($in['pertanyaan']) < 10 || mb_strlen($in['pertanyaan']) > 1000) {
                    $sebab[] = 'Pertanyaan klarifikasi harus 10 sampai 1000 karakter.';
                }
                if ($in['tenggat'] !== '') {
                    $tgl = DateTime::createFromFormat('!Y-m-d', $in['tenggat']);
                    if (!$tgl || $tgl->format('Y-m-d') !== $in['tenggat'] || $tgl < new DateTime('today')) {
                        $sebab[] = 'Tenggat tidak valid atau sudah lewat.';
                    }
                }
            }

            if (!$sebab) {
                $oleh = Auth::id();
                try {
                    $pesan = (new AlurModel($this->db))->verifikasi($aduan, $in, $oleh);

                    flash_set($pesan);
                    redirect('admin/verifikasi.php');
                } catch (DomainException $e) {
                    $sebab[] = $e->getMessage();
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Keputusan gagal disimpan. Coba lagi beberapa saat.';
                }
            }
        }

        $bukti       = (new PengaduanModel($this->db))->ambilBukti($id);
        $klarifikasi = (new KlarifikasiModel($this->db))->ambilByAduan($id);
        $menuAktif   = 'admin/verifikasi.php';
        $judul       = 'Verifikasi aduan';
        $this->view('admin/verifikasi-aduan', compact('aduan', 'bisa', 'bukti', 'id', 'in', 'judul', 'klarifikasi', 'lewatTenggat', 'menuAktif', 'pilihanBoleh', 'sebab'));
    }
    public function meneruskan(): void
    {
        // Meneruskan pengaduan (admin):
        //   1) aduan yang siap diteruskan (Terverifikasi / Diproses ulang), termasuk yang DIKEMBALIKAN pihak terkait
        //   2) aduan yang sedang diproses, untuk dialihkan bila petugas/unitnya perlu diganti
        //   3) riwayat 10 disposisi terakhir
        require_once __DIR__ . '/../Helpers/aduan.php';
        Auth::wajibRole('admin');

        $siap = $berjalan = $terakhir = [];
        $sebab = [];
        $galat = null;
        try {
            $siap = (new PengaduanModel($this->db))->siapDiteruskan();

            $berjalan = (new PengaduanModel($this->db))->sedangDiproses();

            $terakhir = (new PengaduanModel($this->db))->disposisiTerakhir();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $menuAktif = 'admin/meneruskan.php';
        $judul = 'Meneruskan pengaduan';
        $this->view('admin/meneruskan', compact('berjalan', 'galat', 'judul', 'menuAktif', 'siap', 'terakhir'));
    }
    public function teruskan(): void
    {
        // Meneruskan satu aduan ke pihak terkait: membuat disposisi, menetapkan prioritas, dan mengubah status ke "Diproses".
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        Auth::wajibRole('admin');

        $id    = (int) ($_GET['id'] ?? 0);
        $aduan = $id > 0 ? (new PengaduanModel($this->db))->ambilDetail($id) : null;
        if (!$aduan) { http_response_code(404); exit('Aduan tidak ditemukan.'); }

        // Diteruskan: Terverifikasi / Diproses ulang. Dialihkan: sedang Diproses, tetapi petugas atau unitnya perlu diganti
        // (salah unit, petugas cuti, dan sebagainya), supaya tiket tidak macet.
        $bisa        = in_array($aduan['status'], array_merge(SIAP_DITERUSKAN, BISA_DIALIHKAN), true);
        $dialihkan   = in_array($aduan['status'], BISA_DIALIHKAN, true);
        $petugasKini = (new PengaduanModel($this->db))->petugasAktif($id);
        // Pihak terkait aktif beserta unitnya; yang unitnya sesuai jenis aduan ditampilkan lebih dulu
        // Aduan PPKPT hanya boleh diteruskan ke Satgas PPKPT. Daftar ini juga dipakai untuk memvalidasi POST,
        // jadi pihak lain ditolak di server, bukan hanya disembunyikan dari dropdown.
        $daftarPihak = (new PengaduanModel($this->db))->daftarPihak((int) $aduan['id_unit'], $aduan['ppkpt'] ? UNIT_PPKPT : null);
        $idPihak     = array_map('intval', array_column($daftarPihak, 'id_users'));
        $namaPihak   = array_column($daftarPihak, 'nama', 'id_users');
        $kelompokPihak = [
            ['Unit yang menangani jenis ini (' . $aduan['unit'] . ')', array_values(array_filter($daftarPihak, fn($p) => $p['sesuai']))],
            ['Unit lain',                                              array_values(array_filter($daftarPihak, fn($p) => !$p['sesuai']))],
        ];

        $in    = ['id_pihak' => 0, 'prioritas' => $aduan['prioritas'] ?: 'sedang', 'instruksi' => ''];
        $sebab = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $in = [
                'id_pihak'  => (int) ($_POST['id_pihak'] ?? 0),
                'prioritas' => (string) ($_POST['prioritas'] ?? ''),
                'instruksi' => trim((string) ($_POST['instruksi'] ?? '')),
            ];
            if (!Auth::csrfValid($_POST['csrf'] ?? null))                 { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!$bisa)                                              { $sebab[] = 'Aduan ini tidak lagi berstatus siap diteruskan.'; }
            if (!in_array($in['id_pihak'], $idPihak, true))          { $sebab[] = 'Pilih pihak terkait yang valid.'; }
            if ($dialihkan && $in['id_pihak'] === $petugasKini)      { $sebab[] = 'Pilih petugas yang berbeda dari petugas saat ini.'; }
            if (!in_array($in['prioritas'], DAFTAR_PRIORITAS, true)) { $sebab[] = 'Pilih prioritas.'; }
            if (mb_strlen($in['instruksi']) > 1000)                  { $sebab[] = 'Instruksi maksimal 1000 karakter.'; }

            if (!$sebab) {
                $oleh = Auth::id();
                try {
                    $kata = (new AlurModel($this->db))->teruskan($id, $in, $namaPihak, $oleh);

                    flash_set('Aduan ' . $aduan['nomor_tiket'] . ' ' . strtolower($kata) . ' ke ' . $namaPihak[$in['id_pihak']] . '.');
                    redirect('admin/meneruskan.php');
                } catch (DomainException $e) {
                    $sebab[] = $e->getMessage();
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Aduan gagal diteruskan. Coba lagi beberapa saat.';
                }
            }
        }

        $bukti           = (new PengaduanModel($this->db))->ambilBukti($id);
        $menuAktif = 'admin/meneruskan.php';
        $judul     = 'Teruskan aduan';
        $this->view('admin/teruskan', compact('aduan', 'bisa', 'bukti', 'daftarPihak', 'dialihkan', 'id', 'in', 'judul', 'kelompokPihak', 'menuAktif', 'petugasKini', 'sebab'));
    }
    public function daftarAduan(): void
    {
        // Daftar aduan (admin): semua tiket, dengan pencarian, filter, dan halaman.
        Auth::wajibRole('admin');

        // Harus sama dengan CHECK constraint pada pengaduan.status di database/schema.sql

        // Ambil parameter GET sebagai teks (abaikan bila berupa array, mis. ?q[]=x)

        // Tautan ke halaman ini dengan filter yang sedang aktif

        $daftarJenis = (new MasterModel($this->db))->jenis();
        $idJenis     = array_map('intval', array_column($daftarJenis, 'id_jenis'));

        // 1) Baca dan validasi filter (nilai di luar daftar dianggap kosong)
        $filter = [
            'q'         => get_teks('q'),
            'status'    => get_teks('status'),
            'jenis'     => get_teks('jenis'),
            'prioritas' => get_teks('prioritas'),
        ];
        if (!in_array($filter['status'], STATUS_ADUAN, true))       { $filter['status'] = ''; }
        if (!in_array((int) $filter['jenis'], $idJenis, true))      { $filter['jenis'] = ''; }
        if (!in_array($filter['prioritas'], PRIORITAS_ADUAN, true)) { $filter['prioritas'] = ''; }
        $adaFilter = implode('', $filter) !== '';

        // 2) Parameter pencarian (null = tidak disaring)
        $par = [
            'q' => $filter['q'] !== '' ? '%' . addcslashes($filter['q'], '%_\\') . '%' : null,
            's' => $filter['status'] ?: null,
            'j' => $filter['jenis'] !== '' ? (int) $filter['jenis'] : null,
            'p' => $filter['prioritas'] ?: null,
        ];

        // 3) Ambil data
        $daftar = [];
        $total  = 0;
        $galat  = null;
        $hal    = 1;
        $halMaks = 1;
        try {
            $total   = (new PengaduanModel($this->db))->jumlahCari($par);
            $halMaks = max(1, (int) ceil($total / PER_HALAMAN));
            $hal     = min(max(1, (int) ($_GET['hal'] ?? 1)), $halMaks);

            // Nama pelapor dikosongkan di SQL untuk aduan rahasia, jadi tidak pernah sampai ke PHP/HTML.
            $daftar = (new PengaduanModel($this->db))->cari($par, PER_HALAMAN, ($hal - 1) * PER_HALAMAN);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar aduan gagal dimuat. Coba lagi beberapa saat.';
        }

        $awal = $total ? ($hal - 1) * PER_HALAMAN + 1 : 0;
        $akhir = $awal ? $awal + count($daftar) - 1 : 0;

        $judul = 'Daftar aduan';
        $this->view('admin/daftar-aduan', compact('adaFilter', 'akhir', 'awal', 'daftar', 'daftarJenis', 'filter', 'galat', 'hal', 'halMaks', 'judul', 'total'));
    }
    public function aduan(): void
    {
        // Detail satu aduan untuk Admin (baca saja, semua status, termasuk Ditolak dan Selesai/arsip).
        // Tindakannya ada di halaman masing-masing; panel di kanan hanya menunjuk ke tindakan yang sesuai status.
        require_once __DIR__ . '/../Helpers/aduan.php';
        Auth::wajibRole('admin');

        $id    = (int) ($_GET['id'] ?? 0);
        $aduan = $id > 0 ? (new PengaduanModel($this->db))->ambilDetail($id) : null;
        if (!$aduan) { http_response_code(404); exit('Aduan tidak ditemukan.'); }

        $bukti       = (new PengaduanModel($this->db))->ambilBukti($id);
        $klarifikasi = (new KlarifikasiModel($this->db))->ambilByAduan($id);
        $tanggapan   = (new TanggapanModel($this->db))->ambilByAduan($id);
        $riwayat     = (new PengaduanModel($this->db))->ambilRiwayat($id);
        $daftarBanding = (new PengaduanModel($this->db))->daftarBanding($id);
        $rating      = (new PengaduanModel($this->db))->ambilRating($id);

        $disposisi   = (new PengaduanModel($this->db))->ambilDisposisi($id);

        // Tindakan yang tersedia menurut status
        
        $status         = $aduan['status'];
        $lewatTenggat   = $status === 'Menunggu klarifikasi' && (new KlarifikasiModel($this->db))->adaLewatTenggat($id);
        $umurHari       = (time() - strtotime($aduan['diperbarui_pada'])) / 86400;
        $bisaDitutup    = $status === 'Menunggu penutupan' || (in_array($status, SIAP_DINILAI, true) && $umurHari > BATAS_RESPONS_HARI);

        $menuAktif = 'admin/daftar-aduan.php';
        $judul     = 'Detail aduan';
        $this->view('admin/aduan', compact('aduan', 'daftarBanding', 'bisaDitutup', 'bukti', 'disposisi', 'id', 'judul', 'klarifikasi', 'lewatTenggat', 'menuAktif', 'rating', 'riwayat', 'status', 'tanggapan'));
    }
    public function banding(): void
    {
        // Meninjau banding (admin): daftar banding yang menunggu keputusan.
        require_once __DIR__ . '/../Helpers/aduan.php';
        Auth::wajibRole('admin');

        $daftar = [];
        $galat  = null;
        try {
            $daftar = (new PengaduanModel($this->db))->bandingMenunggu();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Meninjau banding';
        $this->view('admin/banding', compact('daftar', 'galat', 'judul'));
    }
    public function tinjauBanding(): void
    {
        // Memutuskan satu banding:
        //   terima -> status Diproses ulang (Admin meneruskan lagi, atau pihak terkait yang sama melanjutkan)
        //   tolak  -> status Banding ditolak (pelapor masih bisa menilai; lalu tiket ditutup)
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        Auth::wajibRole('admin');


        $id    = (int) ($_GET['id'] ?? 0);
        $aduan = $id > 0 ? (new PengaduanModel($this->db))->ambilDetail($id) : null;
        $banding = $aduan ? (new PengaduanModel($this->db))->ambilBanding($id) : null;
        if (!$aduan || !$banding) { http_response_code(404); exit('Banding tidak ditemukan.'); }

        $bisa  = $aduan['status'] === 'Banding' && $banding['keputusan'] === null;
        $in    = ['putusan' => '', 'alasan_putusan' => ''];
        $sebab = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $in = ['putusan' => (string) ($_POST['putusan'] ?? ''), 'alasan_putusan' => trim((string) ($_POST['alasan_putusan'] ?? ''))];
            if (!Auth::csrfValid($_POST['csrf'] ?? null))        { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!$bisa)                                     { $sebab[] = 'Banding ini sudah diputuskan.'; }
            if (!in_array($in['putusan'], PUTUSAN, true))   { $sebab[] = 'Pilih keputusan.'; }
            if (mb_strlen($in['alasan_putusan']) < 10 || mb_strlen($in['alasan_putusan']) > 500) {
                $sebab[] = 'Alasan keputusan harus 10 sampai 500 karakter. Alasan ini akan dibaca pelapor.';
            }

            if (!$sebab) {
                $oleh = Auth::id();
                $diterima = $in['putusan'] === 'terima';
                try {
                    $statusBaru = (new AlurModel($this->db))->putuskanBanding($id, $diterima, $in['alasan_putusan'], $oleh);

                    flash_set($diterima
                        ? 'Banding ' . $aduan['nomor_tiket'] . ' diterima. Aduan berstatus ' . $statusBaru . ': ' . ($statusBaru === 'Terverifikasi' ? 'teruskan ke pihak terkait di menu Meneruskan pengaduan.' : 'teruskan lagi, atau biarkan pihak terkait yang sama melanjutkan.')
                        : 'Banding ' . $aduan['nomor_tiket'] . ' ditolak.');
                    redirect('admin/banding.php');
                } catch (DomainException $e) {
                    $sebab[] = $e->getMessage();
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Keputusan gagal disimpan. Coba lagi beberapa saat.';
                }
            }
        }

        $bukti     = (new PengaduanModel($this->db))->ambilBukti($id);
        $tanggapan = (new TanggapanModel($this->db))->ambilByAduan($id);
        // Bila aduan ini dulu ditolak saat verifikasi, tampilkan alasan penolakannya
        $alasanDitolak = null;
        foreach ((new PengaduanModel($this->db))->ambilRiwayat($id) as $r) { if ($r['status'] === 'Ditolak') { $alasanDitolak = $r['catatan']; } }
        $menuAktif = 'admin/banding.php';
        $judul     = 'Tinjau banding';
        $this->view('admin/tinjau-banding', compact('aduan', 'alasanDitolak', 'banding', 'bisa', 'bukti', 'id', 'in', 'judul', 'menuAktif', 'sebab', 'tanggapan'));
    }
    public function penutupan(): void
    {
        $sebab = [];
        // Menutup dan mengarsipkan tiket (admin). Menutup = status "Selesai"; tiket yang sudah selesai menjadi arsip
        // dan dapat dilihat di Daftar aduan dengan filter status Selesai.
        //
        // Boleh ditutup:
        //   - "Menunggu penutupan" (pelapor sudah menilai), kapan saja
        //   - "Selesai ditangani" atau "Banding ditolak" yang tidak direspons pelapor lebih dari BATAS_RESPONS_HARI hari
        require_once __DIR__ . '/../Helpers/aduan.php';
        require_once __DIR__ . '/../Helpers/notifikasi.php';
        Auth::wajibRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ids     = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn($v) => $v > 0)));
            $catatan = trim((string) ($_POST['catatan'] ?? ''));
            if (!Auth::csrfValid($_POST['csrf'] ?? null)) { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!$ids)                               { $sebab[] = 'Pilih minimal satu tiket.'; }
            if (count($ids) > MAKS_SEKALI)           { $sebab[] = 'Maksimal ' . MAKS_SEKALI . ' tiket sekali tutup.'; }
            if (mb_strlen($catatan) > 300)           { $sebab[] = 'Catatan maksimal 300 karakter.'; }

            if (!$sebab) {
                $oleh = Auth::id();
                $ditutup = $dilewati = 0;
                foreach ($ids as $idP) {
                    try {
                        (new AlurModel($this->db))->tutup($idP, $catatan, $oleh) ? $ditutup++ : $dilewati++;
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                        $dilewati++;
                    }
                }
                flash_set($ditutup . ' tiket ditutup dan diarsipkan.' . ($dilewati ? " $dilewati dilewati karena statusnya sudah berubah." : ''));
                redirect('admin/penutupan.php');
            }
        }

        $daftar = [];
        $galat  = null;
        try {
            $daftar = (new PengaduanModel($this->db))->siapDitutup();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = DEBUG ? $e->getMessage() : 'Daftar gagal dimuat. Coba lagi beberapa saat.';
        }

        $judul = 'Menutup dan mengarsipkan tiket';
        $this->view('admin/penutupan', compact('daftar', 'galat', 'judul', 'sebab'));
    }
    public function pengguna(): void
    {
        // Kelola pengguna (admin): daftar, cari, aktifkan/nonaktifkan, reset password, dan hapus.
        // Tambah dan edit ada di pengguna-form.php.
        Auth::wajibRole('admin');


        $idSaya = Auth::id();

        // Ambil parameter GET sebagai teks (abaikan bila berupa array, mis. ?q[]=x)

        // Jalur halaman ini beserta filter yang sedang aktif (relatif, dipakai untuk url() dan redirect())

        // Password awal acak yang mudah diketik (sama dengan skrip import)

        // 1) Baca dan validasi filter (nilai di luar daftar dianggap kosong)
        $filter = [
            'q'      => get_teks('q'),
            'role'   => get_teks('role'),
            'status' => get_teks('status'),
        ];
        if (!array_key_exists($filter['role'], NAMA_ROLE))     { $filter['role'] = ''; }
        if (!array_key_exists($filter['status'], STATUS_AKUN)) { $filter['status'] = ''; }
        $adaFilter = implode('', $filter) !== '';
        $hal = max(1, (int) ($_GET['hal'] ?? 1));

        // 2) Aksi (POST): aktif/nonaktif, reset password, hapus. Berhasil -> pesan lalu redirect; gagal -> tampil di halaman.
        $sebab = [];
        $galat = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $aksi = (string) ($_POST['aksi'] ?? '');
            $id   = (int) ($_POST['id'] ?? 0);

            $target = (new UserModel($this->db))->ringkas($id);

            if (!Auth::csrfValid($_POST['csrf'] ?? null)) {
                $galat = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.';
            } elseif (!$target) {
                $galat = 'Pengguna tidak ditemukan.';
            } elseif ($id === $idSaya && in_array($aksi, ['toggle', 'hapus', 'reset'], true)) {
                // Mencegah admin mengunci atau menghapus dirinya sendiri (sekaligus menjamin selalu ada admin aktif)
                $galat = 'Aksi ini tidak bisa dilakukan pada akunmu sendiri. Untuk mengganti password, pakai menu Ganti password.';
            } else {
                try {
                    if ($aksi === 'toggle') {
                        (new UserModel($this->db))->balikAktif($id);
                        flash_set('Akun ' . $target['username'] . ($target['aktif'] ? ' dinonaktifkan.' : ' diaktifkan kembali.'));
                        redirect(jalur_pengguna($filter, $hal));
                    } elseif ($aksi === 'reset') {
                        $sandi = password_awal();
                        (new UserModel($this->db))->resetPassword($id, $sandi);
                        flash_set('Password ' . $target['username'] . ' direset. Password sementara: ' . $sandi
                                . ' (catat sekarang, tidak akan ditampilkan lagi). Pengguna wajib menggantinya saat login.');
                        redirect(jalur_pengguna($filter, $hal));
                    } elseif ($aksi === 'hapus') {
                        // Baris profil (mahasiswa/admin/pihak_terkait) ikut terhapus lewat ON DELETE CASCADE.
                        (new UserModel($this->db))->hapus($id);
                        flash_set('Akun ' . $target['username'] . ' dihapus.');
                        redirect(jalur_pengguna($filter, $hal));
                    } else {
                        $galat = 'Aksi tidak dikenal.';
                    }
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    if ($e->getCode() === '23503') {   // pelanggaran foreign key: akun masih dipakai tabel lain
                        $galat = 'Akun ini punya riwayat (aduan, tanggapan, dan sebagainya) sehingga tidak bisa dihapus. Gunakan Nonaktifkan.';
                    } else {
                        $galat = DEBUG ? $e->getMessage() : 'Aksi gagal diproses. Coba lagi beberapa saat.';
                    }
                }
            }
        }

        // 3) Parameter pencarian (null = tidak disaring)
        $par = [
            'q' => $filter['q'] !== '' ? '%' . addcslashes($filter['q'], '%_\\') . '%' : null,
            'r' => $filter['role'] ?: null,
            'a' => $filter['status'] === '' ? null : ($filter['status'] === 'aktif' ? 'true' : 'false'),
        ];

        // 4) Ambil data
        $daftar  = [];
        $total   = 0;
        $halMaks = 1;
        try {
            $total   = (new UserModel($this->db))->jumlahPengguna($par);
            $halMaks = max(1, (int) ceil($total / USER_PER_HALAMAN));
            $hal     = min($hal, $halMaks);

            $aktifBool = $filter['status'] === '' ? null : ($filter['status'] === 'aktif');
            $daftar = (new UserModel($this->db))->cariPengguna($par['q'], $par['r'], $aktifBool, USER_PER_HALAMAN, ($hal - 1) * USER_PER_HALAMAN);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $galat = $galat ?? (DEBUG ? $e->getMessage() : 'Daftar pengguna gagal dimuat. Coba lagi beberapa saat.');
        }

        $awal  = $total ? ($hal - 1) * USER_PER_HALAMAN + 1 : 0;
        $akhir = $awal ? $awal + count($daftar) - 1 : 0;

        $judul = 'Kelola pengguna';
        $this->view('admin/pengguna', compact('adaFilter', 'akhir', 'awal', 'daftar', 'filter', 'galat', 'hal', 'halMaks', 'idSaya', 'judul', 'total'));
    }
    public function penggunaForm(): void
    {
        // Tambah dan edit pengguna (admin). Tanpa ?id= berarti tambah; dengan ?id= berarti edit.
        // Aturan: username/NIM dan peran tidak bisa diubah setelah akun dibuat.
        Auth::wajibRole('admin');



        // Ambil isian POST sebagai teks rapi (abaikan bila berupa array)

        // Teks kosong dianggap tidak diisi (NULL di database)

        // Simpan profil sesuai peran. INSERT ... ON CONFLICT dipakai agar satu kode melayani tambah dan edit.

        $idSaya = Auth::id();
        $id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $edit   = $id > 0;

        // Data master untuk pilihan
        $daftarProdi = (new MasterModel($this->db))->prodi();
        $daftarUnit  = (new MasterModel($this->db))->unit();
        $idProdiAda  = array_map('intval', array_column($daftarProdi, 'id_prodi'));
        $idUnitAda   = array_map('intval', array_column($daftarUnit, 'id_unit'));

        // Isian awal formulir
        $v = [
            'role' => 'mahasiswa', 'username' => '', 'nama' => '', 'aktif' => true,
            'id_prodi' => '', 'angkatan' => (string) date('Y'), 'semester' => '', 'no_hp' => '', 'email' => '', 'status_mhs' => 'aktif',
            'id_unit' => '', 'jabatan' => '', 'nip' => '',
        ];

        if ($edit) {
            $akun = (new UserModel($this->db))->detail($id);
            if (!$akun) {
                http_response_code(404);
                exit('Pengguna tidak ditemukan.');
            }
            $v['role']     = $akun['role'];
            $v['username'] = $akun['username'];
            $v['nama']     = $akun['nama'];
            $v['aktif']    = (bool) $akun['aktif'];
            if ($akun['role'] === 'mahasiswa') {
                $v['id_prodi']   = (string) ($akun['id_prodi'] ?? '');
                $v['angkatan']   = (string) ($akun['angkatan'] ?? date('Y'));
                $v['semester']   = (string) ($akun['semester'] ?? '');
                $v['no_hp']      = (string) ($akun['hp_mhs'] ?? '');
                $v['email']      = (string) ($akun['email'] ?? '');
                $v['status_mhs'] = (string) ($akun['status_mhs'] ?? 'aktif');
            } elseif ($akun['role'] === 'pihak_terkait') {
                $v['id_unit'] = (string) ($akun['id_unit'] ?? '');
                $v['jabatan'] = (string) ($akun['jabatan_pt'] ?? '');
                $v['no_hp']   = (string) ($akun['hp_pt'] ?? '');
            } else {
                $v['nip']     = (string) ($akun['nip'] ?? '');
                $v['jabatan'] = (string) ($akun['jabatan_admin'] ?? '');
                $v['no_hp']   = (string) ($akun['hp_admin'] ?? '');
            }
        } elseif (isset($_GET['role']) && is_string($_GET['role']) && array_key_exists($_GET['role'], NAMA_ROLE)) {
            $v['role'] = $_GET['role'];
        }

        $sebab = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Peran dan username dikunci saat edit: nilainya diambil dari database, bukan dari formulir.
            if (!$edit) {
                $v['role']     = post_teks('role', 20);
                $v['username'] = post_teks('username', 50);
            }
            $v['nama']       = post_teks('nama', 100);
            $v['aktif']      = $edit ? isset($_POST['aktif']) : true;
            if ($edit && $id === $idSaya) { $v['aktif'] = true; }   // admin tidak boleh menonaktifkan dirinya sendiri

            $v['id_prodi']   = post_teks('id_prodi', 10);
            $v['angkatan']   = post_teks('angkatan', 4);
            $v['semester']   = post_teks('semester', 2);
            $v['no_hp']      = post_teks('no_hp', 20);
            $v['email']      = post_teks('email', 100);
            $v['status_mhs'] = post_teks('status_mhs', 10);
            $v['id_unit']    = post_teks('id_unit', 10);
            $v['jabatan']    = post_teks('jabatan', 80);
            $v['nip']        = post_teks('nip', 25);

            // Validasi
            if (!Auth::csrfValid($_POST['csrf'] ?? null)) { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!array_key_exists($v['role'], NAMA_ROLE)) { $sebab[] = 'Pilih peran pengguna.'; }
            if (!$edit) {
                if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $v['username'])) {
                    $sebab[] = 'Username/NIM harus 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.';
                } else {
                    if ((new UserModel($this->db))->usernameAda($v['username'])) { $sebab[] = 'Username/NIM sudah terdaftar.'; }
                }
            }
            if ($v['nama'] === '') { $sebab[] = 'Nama wajib diisi.'; }
            if ($v['no_hp'] !== '') {   // semua peran: nomor WhatsApp opsional, disimpan dalam format 62xxxxxxxxxx
                $wa = normalisasi_wa($v['no_hp']);
                if ($wa === '') { $sebab[] = 'Nomor WhatsApp tidak valid. Contoh: 081234567890.'; } else { $v['no_hp'] = $wa; }
            }

            if ($v['role'] === 'mahasiswa') {
                if (!in_array((int) $v['id_prodi'], $idProdiAda, true))                  { $sebab[] = 'Pilih program studi.'; }
                if (!ctype_digit($v['angkatan']) || (int) $v['angkatan'] < 2000 || (int) $v['angkatan'] > 2100) { $sebab[] = 'Angkatan harus berupa tahun 2000–2100.'; }
                if ($v['semester'] !== '' && (!ctype_digit($v['semester']) || (int) $v['semester'] < 1 || (int) $v['semester'] > 14)) { $sebab[] = 'Semester harus 1–14 (boleh dikosongkan).'; }
                if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $sebab[] = 'Format email tidak valid.'; }
                if (!array_key_exists($v['status_mhs'], STATUS_MHS))                       { $sebab[] = 'Pilih status mahasiswa.'; }
            } elseif ($v['role'] === 'pihak_terkait') {
                if (!in_array((int) $v['id_unit'], $idUnitAda, true)) { $sebab[] = 'Pilih unit kerja.'; }
            }

            if (!$sebab) {
                $sandi = null;
                $userModel = new UserModel($this->db);
                try {
                    if ($edit) {
                        $userModel->perbarui($id, $v);
                        $pesan = 'Data ' . $v['username'] . ' berhasil diperbarui.';
                    } else {
                        $sandi = password_awal();
                        $userModel->buat($v, $sandi);
                        $pesan = 'Akun ' . $v['username'] . ' dibuat. Password awal: ' . $sandi
                               . ' (catat sekarang, tidak akan ditampilkan lagi). Pengguna wajib menggantinya saat login pertama.';
                    }
                    flash_set($pesan);
                    redirect('admin/pengguna.php');
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    if ($e instanceof PDOException && $e->getCode() === '23505') {   // nilai unik sudah dipakai (username atau NIP)
                        $sebab[] = 'Username/NIM atau NIP tersebut sudah dipakai akun lain.';
                    } else {
                        $sebab[] = DEBUG ? $e->getMessage() : 'Data gagal disimpan. Coba lagi beberapa saat.';
                    }
                }
            }
        }

        $menuAktif = 'admin/pengguna.php';   // agar menu "Kelola pengguna" tetap tersorot di halaman ini
        $judul = $edit ? 'Edit pengguna' : 'Tambah pengguna';
        $this->view('admin/pengguna-form', compact('daftarProdi', 'daftarUnit', 'edit', 'id', 'idSaya', 'judul', 'menuAktif', 'sebab', 'v'));
    }
}
