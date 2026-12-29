<?php
// Aturan alur aduan: setiap aksi mengubah beberapa tabel dalam satu transaksi.
// Pelanggaran aturan dilempar sebagai DomainException; Controller yang menampilkannya.
require_once __DIR__ . '/../Core/Transaksi.php';
require_once __DIR__ . '/../Helpers/aduan.php';
require_once __DIR__ . '/../Helpers/notifikasi.php';

class AlurModel
{
    use Transaksi;

    private PengaduanModel $aduan;
    private NotifikasiModel $notif;

    public function __construct(private PDO $db)
    {
        $this->aduan = new PengaduanModel($db);
        $this->notif = new NotifikasiModel($db);
    }

    private function jalankan(string $sql, array $p): PDOStatement
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st;
    }

    private function ubahStatus(int $id, string $status): void
    {
        $this->jalankan('UPDATE pengaduan SET status = :s, diperbarui_pada = NOW() WHERE id_pengaduan = :id', ['s' => $status, 'id' => $id]);
    }

    private function sentuh(int $id): void
    {
        $this->jalankan('UPDATE pengaduan SET diperbarui_pada = NOW() WHERE id_pengaduan = :id', ['id' => $id]);
    }

    // Kunci baris aduan supaya dua pengguna tidak mengubahnya bersamaan.
    private function kunciStatus(int $id): string|false
    {
        return $this->jalankan('SELECT status FROM pengaduan WHERE id_pengaduan = :id FOR UPDATE', ['id' => $id])->fetchColumn();
    }

    // Berkas yang sudah dipindahkan dihapus lagi bila transaksi gagal.
    private function transaksiBerkas(callable $kerja): mixed
    {
        $tersimpan = [];
        try {
            return $this->transaksi(function () use ($kerja, &$tersimpan) {
                return $kerja(function (array $berkas) use (&$tersimpan): string {
                    $dir = __DIR__ . '/../../storage/bukti';
                    $nf = simpan_unggahan($berkas, $dir);
                    $tersimpan[] = "$dir/$nf";
                    return $nf;
                });
            });
        } catch (Throwable $e) {
            foreach ($tersimpan as $f) { @unlink($f); }
            throw $e;
        }
    }

    public function ajukan(int $uid, array $in, array $bukti): string
    {
        return $this->transaksiBerkas(function (callable $simpan) use ($uid, $in, $bukti): string {
            $baru = $this->aduan->ajukan($uid, $in['id_jenis'], $in['judul'], $in['deskripsi'], $in['tanggal'], $in['rahasia']);
            $id = (int) $baru['id_pengaduan'];
            $this->jalankan("INSERT INTO riwayat_status (id_pengaduan, status, oleh) VALUES (:p, 'Baru', :o)", ['p' => $id, 'o' => $uid]);
            $this->notif->peristiwa($id, 'aduan_baru', $uid);
            foreach ($bukti as $b) {
                $this->jalankan('INSERT INTO bukti (id_pengaduan, nama_asli, nama_file, tipe, ukuran) VALUES (:p, :a, :f, :t, :u)',
                    ['p' => $id, 'a' => $b['nama'], 'f' => $simpan($b), 't' => $b['tipe'], 'u' => $b['ukuran']]);
            }
            return $baru['nomor_tiket'];   // diisi trigger
        });
    }

    public function verifikasi(array $aduan, array $in, int $oleh): string
    {
        return $this->transaksi(function () use ($aduan, $in, $oleh): string {
            $id = (int) $aduan['id_pengaduan'];
            $baris = $this->jalankan(
                'SELECT status, EXISTS (SELECT 1 FROM klarifikasi WHERE id_pengaduan = :id2 AND jawaban IS NULL AND tenggat < CURRENT_DATE) AS lewat
                    FROM pengaduan WHERE id_pengaduan = :id FOR UPDATE', ['id' => $id, 'id2' => $id])->fetch();
            $boleh = $baris && ($baris['status'] === 'Baru'
                || ($baris['status'] === 'Menunggu klarifikasi' && $baris['lewat'] && $in['keputusan'] === 'tolak'));
            if (!$boleh) {
                throw new DomainException('Status aduan baru saja berubah (mungkin sudah diverifikasi admin lain). Muat ulang halaman.');
            }

            $catatan = null;
            if ($in['keputusan'] === 'terima') {
                $status = 'Terverifikasi';
                $pesan  = 'Aduan ' . $aduan['nomor_tiket'] . ' diterima. Sekarang siap diteruskan.';
            } elseif ($in['keputusan'] === 'tolak') {
                $status  = 'Ditolak';
                $catatan = $in['alasan'];
                $pesan   = 'Aduan ' . $aduan['nomor_tiket'] . ' ditolak.';
            } else {
                $this->jalankan('INSERT INTO klarifikasi (id_pengaduan, id_peminta, pertanyaan, tenggat) VALUES (:p, :o, :q, :t)',
                    ['p' => $id, 'o' => $oleh, 'q' => $in['pertanyaan'], 't' => $in['tenggat'] !== '' ? $in['tenggat'] : null]);
                $status  = 'Menunggu klarifikasi';
                $catatan = 'Admin meminta klarifikasi tambahan.';
                $pesan   = 'Permintaan klarifikasi untuk ' . $aduan['nomor_tiket'] . ' terkirim ke pelapor.';
            }

            $this->ubahStatus($id, $status);
            $this->aduan->catatRiwayat($id, $status, $catatan, $oleh);
            $this->notif->peristiwa($id, ['terima' => 'terverifikasi', 'tolak' => 'ditolak'][$in['keputusan']] ?? 'klarifikasi_diminta', $oleh);
            return $pesan;
        });
    }

    public function teruskan(int $id, array $in, array $namaPihak, int $oleh): string
    {
        return $this->transaksi(function () use ($id, $in, $namaPihak, $oleh): string {
            $statusKini = $this->kunciStatus($id);
            if (!in_array($statusKini, array_merge(SIAP_DITERUSKAN, BISA_DIALIHKAN), true)) {
                throw new DomainException('Status aduan baru saja berubah (mungkin sudah diteruskan admin lain). Muat ulang halaman.');
            }
            $petugasLama = $this->aduan->petugasAktif($id);   // sebelum disposisi baru
            $this->jalankan('INSERT INTO disposisi (id_pengaduan, id_pihak_terkait, dibuat_oleh, prioritas, instruksi) VALUES (:p, :t, :o, :pr, :i)',
                ['p' => $id, 't' => $in['id_pihak'], 'o' => $oleh, 'pr' => $in['prioritas'], 'i' => $in['instruksi'] !== '' ? $in['instruksi'] : null]);
            $this->jalankan("UPDATE pengaduan SET prioritas = :pr, status = 'Diproses', diperbarui_pada = NOW() WHERE id_pengaduan = :id",
                ['pr' => $in['prioritas'], 'id' => $id]);
            $kata = in_array($statusKini, BISA_DIALIHKAN, true) ? 'Dialihkan' : 'Diteruskan';
            $this->aduan->catatRiwayat($id, 'Diproses', $kata . ' ke ' . $namaPihak[$in['id_pihak']], $oleh);
            $this->notif->peristiwa($id, 'ditugasi', $oleh, [$in['id_pihak']]);
            if ($kata !== 'Dialihkan') {
                $this->notif->peristiwa($id, 'diproses', $oleh);
            } elseif ($petugasLama !== null && $petugasLama !== $in['id_pihak']) {
                $this->notif->peristiwa($id, 'dialihkan_dari', $oleh, [$petugasLama]);
            }
            return $kata;
        });
    }

    public function putuskanBanding(int $id, bool $diterima, string $alasan, int $oleh): string
    {
        return $this->transaksi(function () use ($id, $diterima, $alasan, $oleh): string {
            if ($this->kunciStatus($id) !== 'Banding') { throw new DomainException('Status aduan baru saja berubah. Muat ulang halaman.'); }
            $u = $this->jalankan('UPDATE banding SET keputusan = :k, alasan_putusan = :a, diputuskan_oleh = :o WHERE id_pengaduan = :id AND keputusan IS NULL RETURNING urutan',
                ['k' => $diterima ? 'diterima' : 'ditolak', 'a' => $alasan, 'o' => $oleh, 'id' => $id]);
            $urutan = $u->fetchColumn();
            if ($urutan === false) { throw new DomainException('Banding ini sudah diputuskan admin lain.'); }

            // Aduan yang belum pernah punya petugas kembali ke antrean "Meneruskan"; selain itu "Diproses ulang".
            $status = $diterima ? ($this->aduan->petugasAktif($id) === null ? 'Terverifikasi' : 'Diproses ulang') : 'Banding ditolak';
            $this->ubahStatus($id, $status);
            $this->aduan->catatRiwayat($id, $status, 'Banding ke-' . $urutan . ($diterima ? ' diterima.' : ' ditolak.'), $oleh);
            $this->notif->peristiwa($id, $diterima ? 'banding_diterima' : 'banding_ditolak', $oleh);
            if ($status === 'Diproses ulang') { $this->notif->peristiwa($id, 'diproses_ulang', $oleh); }
            return $status;
        });
    }

    // false = dilewati karena statusnya sudah berubah
    public function tutup(int $id, string $catatan, int $oleh): bool
    {
        return $this->transaksi(function () use ($id, $catatan, $oleh): bool {
            $r = $this->jalankan(
                "SELECT status, (diperbarui_pada < NOW() - CAST(:h AS INTEGER) * INTERVAL '1 day') AS lewat
                    FROM pengaduan WHERE id_pengaduan = :id FOR UPDATE", ['h' => BATAS_RESPONS_HARI, 'id' => $id])->fetch();
            if (!$r || !($r['status'] === 'Menunggu penutupan' || (in_array($r['status'], SIAP_DINILAI, true) && $r['lewat']))) {
                return false;
            }
            $this->ubahStatus($id, 'Selesai');
            $this->aduan->catatRiwayat($id, 'Selesai', $catatan !== '' ? $catatan : 'Tiket ditutup dan diarsipkan.', $oleh);
            $this->notif->peristiwa($id, 'ditutup', $oleh);
            return true;
        });
    }

    private function kunciMilik(int $id, int $uid): array
    {
        $b = $this->jalankan(
            "SELECT status, puas_pada, (diperbarui_pada >= NOW() - CAST(:h AS INTEGER) * INTERVAL '1 day') AS dalam
                FROM pengaduan WHERE id_pengaduan = :id AND id_mahasiswa = :u FOR UPDATE",
            ['h' => BATAS_RESPONS_HARI, 'id' => $id, 'u' => $uid])->fetch();
        return $b ?: ['status' => false, 'puas_pada' => null, 'dalam' => false];
    }

    public function konfirmasiPuas(int $id, int $uid): void
    {
        $this->transaksi(function () use ($id, $uid): void {
            $b = $this->kunciMilik($id, $uid);
            if ($b['status'] !== 'Selesai ditangani' || $b['puas_pada'] !== null) {
                throw new DomainException('Status aduan berubah. Muat ulang halaman.');
            }
            $this->jalankan('UPDATE pengaduan SET puas_pada = NOW() WHERE id_pengaduan = :id', ['id' => $id]);
        });
    }

    public function nilai(int $id, int $uid, int $nilai, string $umpanBalik): void
    {
        $this->transaksi(function () use ($id, $uid, $nilai, $umpanBalik): void {
            $b = $this->kunciMilik($id, $uid);
            if (!(($b['status'] === 'Selesai ditangani' && $b['puas_pada'] !== null) || $b['status'] === 'Banding ditolak')) {
                throw new DomainException('Status aduan berubah. Muat ulang halaman.');
            }
            $this->jalankan('INSERT INTO rating (id_pengaduan, nilai, umpan_balik) VALUES (:p, :n, :u)',
                ['p' => $id, 'n' => $nilai, 'u' => $umpanBalik !== '' ? $umpanBalik : null]);
            $this->ubahStatus($id, 'Menunggu penutupan');
            $this->aduan->catatRiwayat($id, 'Menunggu penutupan', 'Pelapor memberi penilaian.', $uid);
            $this->notif->peristiwa($id, 'rating_masuk', $uid);
        });
    }

    public function banding(int $id, int $uid, string $alasan): void
    {
        $this->transaksi(function () use ($id, $uid, $alasan): void {
            $b = $this->kunciMilik($id, $uid);
            $sudahNilai = (bool) $this->jalankan('SELECT EXISTS (SELECT 1 FROM rating WHERE id_pengaduan = :id)', ['id' => $id])->fetchColumn();
            $terakhir = $this->aduan->ambilBanding($id);
            if (!PengaduanModel::bandingBoleh((string) $b['status'], $b['puas_pada'] !== null, $sudahNilai, $terakhir, (bool) $b['dalam'])) {
                throw new DomainException(match (true) {
                    $sudahNilai                                            => 'Banding tidak bisa diajukan setelah memberi penilaian.',
                    $terakhir !== null && $terakhir['keputusan'] !== 'diterima' => 'Banding yang ditolak bersifat final dan tidak bisa diajukan lagi.',
                    default                                                => 'Banding tidak bisa diajukan lagi (status berubah atau batas waktu terlewati). Muat ulang halaman.',
                });
            }
            $urutan = ($terakhir['urutan'] ?? 0) + 1;
            $this->jalankan('INSERT INTO banding (id_pengaduan, urutan, alasan) VALUES (:p, :n, :a)', ['p' => $id, 'n' => $urutan, 'a' => $alasan]);
            $this->ubahStatus($id, 'Banding');
            $this->aduan->catatRiwayat($id, 'Banding', 'Pelapor mengajukan banding ke-' . $urutan . '.', $uid);
            $this->notif->peristiwa($id, 'banding_diajukan', $uid);
        });
    }

    // $dariPetugas diisi untuk Controller; hasil: apakah semua pertanyaan verifikasi sudah terjawab.
    public function jawabKlarifikasi(int $uid, int $idK, string $jawaban, array $lampiran, ?bool &$dariPetugas): bool
    {
        return $this->transaksiBerkas(function (callable $simpan) use ($uid, $idK, $jawaban, $lampiran, &$dariPetugas): bool {
            // Hanya pertanyaan milik aduan sendiri yang belum dijawab
            $baris = $this->jalankan(
                'SELECT k.id_pengaduan, k.tahap FROM klarifikasi k JOIN pengaduan p ON p.id_pengaduan = k.id_pengaduan
                    WHERE k.id_klarifikasi = :k AND p.id_mahasiswa = :u AND k.jawaban IS NULL FOR UPDATE OF k',
                ['k' => $idK, 'u' => $uid])->fetch();
            if ($baris === false) { throw new DomainException('Pertanyaan tidak ditemukan atau sudah dijawab.'); }
            $idP = (int) $baris['id_pengaduan'];
            $dariPetugas = $baris['tahap'] === 'penanganan';

            $status = $this->kunciStatus($idP);
            if ($dariPetugas) {
                if (!in_array($status, SIAP_DITINDAKLANJUTI, true)) { throw new DomainException('Aduan ini sudah tidak dalam penanganan petugas.'); }
            } elseif ($status !== 'Menunggu klarifikasi') {
                throw new DomainException('Aduan ini sudah tidak menunggu klarifikasi.');
            }

            $this->jalankan('UPDATE klarifikasi SET jawaban = :j, dijawab_pada = NOW() WHERE id_klarifikasi = :k', ['j' => $jawaban, 'k' => $idK]);
            foreach ($lampiran as $b) {
                $this->jalankan('INSERT INTO bukti_klarifikasi (id_klarifikasi, nama_asli, nama_file, tipe, ukuran) VALUES (:k, :a, :f, :t, :u)',
                    ['k' => $idK, 'a' => $b['nama'], 'f' => $simpan($b), 't' => $b['tipe'], 'u' => $b['ukuran']]);
            }

            if ($dariPetugas) {
                $this->notif->peristiwa($idP, 'klarifikasi_dijawab_petugas', $uid);   // status aduan tidak berubah
                return false;
            }
            $sisa = $this->jalankan("SELECT COUNT(*) FROM klarifikasi WHERE id_pengaduan = :p AND jawaban IS NULL AND tahap = 'verifikasi'", ['p' => $idP]);
            if ((int) $sisa->fetchColumn() > 0) { return false; }
            $this->ubahStatus($idP, 'Baru');
            $this->aduan->catatRiwayat($idP, 'Baru', 'Klarifikasi dijawab pelapor.', $uid);
            $this->notif->peristiwa($idP, 'klarifikasi_dijawab', $uid);
            return true;
        });
    }

    public function tindakLanjut(int $id, int $uid, string $aksi, array $in, array $lampiran, string $nama): string
    {
        return $this->transaksiBerkas(function (callable $simpan) use ($id, $uid, $aksi, $in, $lampiran, $nama): string {
            if (!in_array($this->kunciStatus($id), SIAP_DITINDAKLANJUTI, true) || $this->aduan->petugasAktif($id) !== $uid) {
                throw new DomainException('Aduan ini baru saja berubah. Muat ulang halaman.');
            }

            if ($aksi === 'tanggapan') {
                $idT = (int) $this->jalankan('INSERT INTO tanggapan (id_pengaduan, id_pihak_terkait, isi) VALUES (:p, :u, :i) RETURNING id_tanggapan',
                    ['p' => $id, 'u' => $uid, 'i' => $in['isi']])->fetchColumn();
                foreach ($lampiran as $b) {
                    $this->jalankan('INSERT INTO bukti_tanggapan (id_tanggapan, nama_asli, nama_file, tipe, ukuran) VALUES (:t, :a, :f, :tp, :u)',
                        ['t' => $idT, 'a' => $b['nama'], 'f' => $simpan($b), 'tp' => $b['tipe'], 'u' => $b['ukuran']]);
                }
                $this->sentuh($id);
                $this->notif->peristiwa($id, 'tanggapan_baru', $uid);
                return 'Tanggapan terkirim ke pelapor' . ($lampiran ? ' beserta ' . count($lampiran) . ' lampiran bukti.' : '.');
            }
            if ($aksi === 'klarifikasi') {
                // Satu pertanyaan terbuka dalam satu waktu; status aduan tidak berubah (SLA tetap berjalan)
                $terbuka = $this->jalankan("SELECT COUNT(*) FROM klarifikasi WHERE id_pengaduan = :id AND tahap = 'penanganan' AND jawaban IS NULL", ['id' => $id]);
                if ((int) $terbuka->fetchColumn() > 0) { throw new DomainException('Pertanyaan sebelumnya belum dijawab pelapor.'); }
                $this->jalankan("INSERT INTO klarifikasi (id_pengaduan, id_peminta, pertanyaan, tahap) VALUES (:p, :u, :q, 'penanganan')",
                    ['p' => $id, 'u' => $uid, 'q' => $in['pertanyaan']]);
                $this->sentuh($id);
                $this->notif->peristiwa($id, 'klarifikasi_diminta_petugas', $uid);
                return 'Pertanyaan terkirim ke pelapor.';
            }
            if ($aksi === 'selesai') {
                if ((new TanggapanModel($this->db))->jumlahSejakPenugasan($id) < 1) {
                    throw new DomainException('Kirim tanggapan untuk pelapor dulu sebelum menandai selesai ditangani.');
                }
                $this->ubahStatus($id, 'Selesai ditangani');
                $this->aduan->catatRiwayat($id, 'Selesai ditangani', 'Tanggapan telah disampaikan.', $uid);
                $this->notif->peristiwa($id, 'selesai_ditangani', $uid);
                return 'Aduan ditandai selesai ditangani.';
            }
            // kembalikan ke Admin: status Terverifikasi supaya muncul lagi di "Meneruskan pengaduan"
            $this->ubahStatus($id, 'Terverifikasi');
            $this->aduan->catatRiwayat($id, 'Terverifikasi', 'Dikembalikan ke Admin oleh ' . $nama . ': ' . $in['alasan'], $uid);
            $this->notif->peristiwa($id, 'dikembalikan', $uid);
            return 'Aduan dikembalikan ke Admin untuk diteruskan ulang.';
        });
    }
}
