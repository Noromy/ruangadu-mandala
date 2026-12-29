<?php
require_once __DIR__ . '/../Helpers/aduan.php';

class PengaduanModel
{
    public function __construct(private PDO $db) {}

    public function ajukan(int $idMahasiswa, int $idJenis, string $judul, string $deskripsi, string $tanggal, bool $rahasia): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_ajukan_aduan(:m, :j, :ju, :d, :tg, :r)');
        $st->bindValue(':m',  $idMahasiswa, PDO::PARAM_INT);
        $st->bindValue(':j',  $idJenis, PDO::PARAM_INT);
        $st->bindValue(':ju', $judul);
        $st->bindValue(':d',  $deskripsi);
        $st->bindValue(':tg', $tanggal);
        $st->bindValue(':r',  $rahasia, PDO::PARAM_BOOL);
        $st->execute();
        return $st->fetch();
    }

    public function bolehLihatIdentitas(int $idUser, int $idPengaduan): bool
    {
        return $this->adalahSatgasPpkpt($idUser) && $this->petugasAktif($idPengaduan) === $idUser;
    }

    public function adalahSatgasPpkpt(int $idUser): bool
    {
        $st = $this->db->prepare(
            'SELECT 1 FROM pihak_terkait pt JOIN unit un ON un.id_unit = pt.id_unit
                WHERE pt.id_users = :u AND un.nama = :n'
        );
        $st->execute(['u' => $idUser, 'n' => UNIT_PPKPT]);
        return (bool) $st->fetchColumn();
    }

    public function ambilDetail(int $id, bool $bolehIdentitas = false): ?array
    {
        $st = $this->db->prepare(
            'SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.deskripsi, p.tanggal_kejadian, p.rahasia, p.prioritas,
                       p.status, p.dibuat_pada, p.diperbarui_pada, j.nama AS jenis, j.id_unit, un.nama AS unit,
                       (j.nama = :ppkpt) AS ppkpt,
                       CASE WHEN p.rahasia AND NOT CAST(:b1 AS BOOLEAN) THEN NULL ELSE u.nama END AS pelapor,
                       CASE WHEN p.rahasia AND NOT CAST(:b2 AS BOOLEAN) THEN NULL ELSE u.username END AS nim,
                       CASE WHEN p.rahasia AND NOT CAST(:b3 AS BOOLEAN) THEN NULL ELSE m.no_hp END AS no_hp,
                       CASE WHEN p.rahasia AND NOT CAST(:b4 AS BOOLEAN) THEN NULL ELSE f.nama END AS fakultas,
                       CASE WHEN p.rahasia AND NOT CAST(:b5 AS BOOLEAN) THEN NULL ELSE pr.nama END AS prodi,
                       CASE WHEN p.rahasia AND NOT CAST(:b6 AS BOOLEAN) THEN NULL ELSE m.angkatan END AS angkatan,
                       CASE WHEN p.rahasia AND NOT CAST(:b7 AS BOOLEAN) THEN NULL ELSE m.semester END AS semester,
                       CASE WHEN p.rahasia AND NOT CAST(:b8 AS BOOLEAN) THEN NULL ELSE m.status END AS status_mhs,
                       CASE WHEN p.rahasia AND NOT CAST(:b9 AS BOOLEAN) THEN NULL ELSE m.email END AS email,
                       CASE WHEN p.rahasia AND NOT CAST(:b10 AS BOOLEAN) THEN NULL ELSE pr.jenjang END AS jenjang
                FROM pengaduan p
                JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
                JOIN unit un ON un.id_unit = j.id_unit
                JOIN users u ON u.id_users = p.id_mahasiswa
                LEFT JOIN mahasiswa m ON m.id_users = p.id_mahasiswa
                LEFT JOIN prodi pr ON pr.id_prodi = m.id_prodi
                LEFT JOIN fakultas f ON f.id_fakultas = pr.id_fakultas
                WHERE p.id_pengaduan = :id'
        );
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->bindValue(':ppkpt', JENIS_PPKPT);
        foreach (['b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7', 'b8', 'b9', 'b10'] as $k) {
            $st->bindValue(':' . $k, $bolehIdentitas, PDO::PARAM_BOOL);
        }
        $st->execute();
        $a = $st->fetch();
        if ($a) { $a['identitas_terbuka'] = !$a['rahasia'] || $bolehIdentitas; }
        return $a ?: null;
    }

    public function ambilBukti(int $id): array
    {
        $st = $this->db->prepare('SELECT id_bukti, nama_asli, tipe, ukuran FROM bukti WHERE id_pengaduan = :id ORDER BY id_bukti');
        $st->execute(['id' => $id]);
        return $st->fetchAll();
    }

    public function ambilRiwayat(int $id): array
    {
        $st = $this->db->prepare('SELECT status, catatan, dibuat_pada FROM riwayat_status WHERE id_pengaduan = :id ORDER BY dibuat_pada, id_riwayat_status');
        $st->execute(['id' => $id]);
        return $st->fetchAll();
    }

    public function petugasAktif(int $id): ?int
    {
        $st = $this->db->prepare('SELECT id_pihak_terkait FROM disposisi WHERE id_pengaduan = :id ORDER BY id_disposisi DESC LIMIT 1');
        $st->execute(['id' => $id]);
        $v = $st->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    public function catatRiwayat(int $id, string $status, ?string $catatan, int $oleh): void
    {
        $this->db->prepare('INSERT INTO riwayat_status (id_pengaduan, status, catatan, oleh) VALUES (:p, :s, :c, :o)')
            ->execute(['p' => $id, 's' => $status, 'c' => $catatan, 'o' => $oleh]);
    }

    public function ambilRating(int $id): ?array
    {
        $st = $this->db->prepare('SELECT nilai, umpan_balik, dibuat_pada FROM rating WHERE id_pengaduan = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    // Banding terbaru (yang sedang berlaku) untuk satu aduan.
    public function ambilBanding(int $id): ?array
    {
        $st = $this->db->prepare('SELECT urutan, alasan, keputusan, alasan_putusan, dibuat_pada FROM banding WHERE id_pengaduan = :id ORDER BY urutan DESC LIMIT 1');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    // Semua banding satu aduan, dari yang pertama.
    public function daftarBanding(int $id): array
    {
        $st = $this->db->prepare('SELECT urutan, alasan, keputusan, alasan_putusan, dibuat_pada FROM banding WHERE id_pengaduan = :id ORDER BY urutan');
        $st->execute(['id' => $id]);
        return $st->fetchAll();
    }

    // Aturan banding (satu-satunya tempat): boleh banding bila belum puas/menilai dan
    //  - belum pernah banding: aduan "Selesai ditangani", atau "Ditolak" selama masih dalam batas waktu; atau
    //  - banding terakhir DITERIMA dan aduan kembali "Selesai ditangani". Banding yang ditolak final.
    public static function bandingBoleh(string $status, bool $sudahPuas, bool $sudahNilai, ?array $bandingTerakhir, bool $dalamBatas): bool
    {
        if ($sudahPuas || $sudahNilai) { return false; }
        if ($bandingTerakhir === null) {
            return $status === 'Selesai ditangani' || ($status === 'Ditolak' && $dalamBatas);
        }
        return $bandingTerakhir['keputusan'] === 'diterima' && $status === 'Selesai ditangani';
    }

    public function siapDiteruskan(): array
    {
        return $this->db->query('SELECT * FROM fn_siap_diteruskan()')->fetchAll();
    }

    public function antreanKerja(int $idPihakTerkait): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_antrean_kerja(:u)');
        $st->execute(['u' => $idPihakTerkait]);
        return $st->fetchAll();
    }

    public function diteruskanUntuk(int $idPihakTerkait): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_diteruskan(:u)');
        $st->execute(['u' => $idPihakTerkait]);
        return $st->fetchAll();
    }

    public function daftarPihak(int $idUnit, ?string $satgas): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_daftar_pihak(:u, :s)');
        $st->bindValue(':u', $idUnit, PDO::PARAM_INT);
        $st->bindValue(':s', $satgas);
        $st->execute();
        return $st->fetchAll();
    }

    public function antreanBaru(): array
    {
        $baru = $this->db->query(
            "SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.dibuat_pada, j.nama AS jenis,
                       EXISTS (SELECT 1 FROM klarifikasi k WHERE k.id_pengaduan = p.id_pengaduan AND k.tahap = 'verifikasi') AS pernah_klarifikasi
                FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
                WHERE p.status = 'Baru'
                ORDER BY p.dibuat_pada, p.id_pengaduan"                      // yang paling lama menunggu di atas
        )->fetchAll();
        return $baru;
    }

    public function menungguKlarifikasi(): array
    {
        $menunggu = $this->db->query(
            "SELECT p.id_pengaduan, p.nomor_tiket, p.judul, k.pertanyaan, k.tenggat, (k.tenggat < CURRENT_DATE) AS lewat
                FROM klarifikasi k JOIN pengaduan p ON p.id_pengaduan = k.id_pengaduan
                WHERE p.status = 'Menunggu klarifikasi' AND k.jawaban IS NULL AND k.tahap = 'verifikasi'
                ORDER BY k.dibuat_pada"
        )->fetchAll();
        return $menunggu;
    }

    public function sedangDiproses(): array
    {
        $berjalan = $this->db->query(
            "SELECT p.id_pengaduan, p.nomor_tiket, p.judul, j.nama AS jenis, u.nama AS petugas, un.nama AS unit,
                       (SELECT MAX(r.dibuat_pada) FROM riwayat_status r
                         WHERE r.id_pengaduan = p.id_pengaduan AND r.status IN ('Diproses', 'Diproses ulang')) AS sejak
                FROM pengaduan p
                JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
                JOIN disposisi d ON d.id_disposisi = (SELECT MAX(d2.id_disposisi) FROM disposisi d2 WHERE d2.id_pengaduan = p.id_pengaduan)
                JOIN users u ON u.id_users = d.id_pihak_terkait
                JOIN pihak_terkait pt ON pt.id_users = d.id_pihak_terkait
                JOIN unit un ON un.id_unit = pt.id_unit
                WHERE p.status = 'Diproses'
                ORDER BY sejak, p.id_pengaduan"
        )->fetchAll();
        return $berjalan;
    }

    public function disposisiTerakhir(): array
    {
        $terakhir = $this->db->query(
            'SELECT p.id_pengaduan, p.nomor_tiket, p.judul, d.prioritas, d.dibuat_pada, u.nama AS pihak
                FROM disposisi d
                JOIN pengaduan p ON p.id_pengaduan = d.id_pengaduan
                JOIN users u ON u.id_users = d.id_pihak_terkait
                ORDER BY d.dibuat_pada DESC, d.id_disposisi DESC LIMIT 10'
        )->fetchAll();
        return $terakhir;
    }

    public function jumlahCari(array $par): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM fn_cari_aduan(:q, :s, :j, :p)');
        $st->execute($par);
        return (int) $st->fetchColumn();
    }

    public function cari(array $par, int $limit, int $offset): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_cari_aduan(:q, :s, :j, :p, :lim, :off)');
        $st->execute($par + ['lim' => $limit, 'off' => $offset]);
        $daftar = $st->fetchAll();
        return $daftar;
    }

    public function ambilDisposisi(int $id): array
    {
        $st = $this->db->prepare(
            'SELECT d.prioritas, d.instruksi, d.dibuat_pada, up.nama AS pihak, un.nama AS unit, ua.nama AS oleh
                FROM disposisi d
                JOIN users up ON up.id_users = d.id_pihak_terkait
                JOIN pihak_terkait pt ON pt.id_users = d.id_pihak_terkait
                JOIN unit un ON un.id_unit = pt.id_unit
                JOIN users ua ON ua.id_users = d.dibuat_oleh
                WHERE d.id_pengaduan = :id ORDER BY d.id_disposisi'
        );
        $st->execute(['id' => $id]);
        $disposisi = $st->fetchAll();
        return $disposisi;
    }

    public function bandingMenunggu(): array
    {
        $daftar = $this->db->query(
            "SELECT p.id_pengaduan, p.nomor_tiket, p.judul, j.nama AS jenis, b.alasan, b.urutan, b.dibuat_pada
                FROM banding b
                JOIN pengaduan p ON p.id_pengaduan = b.id_pengaduan
                JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
                WHERE p.status = 'Banding' AND b.keputusan IS NULL
                ORDER BY b.dibuat_pada, b.id_banding"                         // yang paling lama menunggu di atas
        )->fetchAll();
        return $daftar;
    }

    public function siapDitutup(): array
    {
        $st = $this->db->prepare(
            "SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, r.nilai, r.umpan_balik,
                       CAST(EXTRACT(DAY FROM NOW() - p.diperbarui_pada) AS INTEGER) AS hari
                FROM pengaduan p LEFT JOIN rating r ON r.id_pengaduan = p.id_pengaduan
                WHERE p.status = 'Menunggu penutupan'
                   OR (p.status IN ('Selesai ditangani', 'Banding ditolak')
                       AND p.diperbarui_pada < NOW() - CAST(:h AS INTEGER) * INTERVAL '1 day')
                ORDER BY p.diperbarui_pada, p.id_pengaduan"
        );
        $st->execute(['h' => BATAS_RESPONS_HARI]);
        $daftar = $st->fetchAll();
        return $daftar;
    }

    public function milikMahasiswa(int $uid): array
    {
        $st = $this->db->prepare(
            'SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, p.dibuat_pada, j.nama AS jenis
                FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
                WHERE p.id_mahasiswa = :m ORDER BY p.dibuat_pada DESC'
        );
        $st->execute(['m' => $uid]);
        $daftar = $st->fetchAll();
        return $daftar;
    }

    public function detailMilik(int $id, int $uid): array|false
    {
        $st = $this->db->prepare(
            'SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.deskripsi, p.tanggal_kejadian, p.rahasia, p.status, p.puas_pada, p.dibuat_pada, p.diperbarui_pada,
                       j.nama AS jenis, un.nama AS unit
                FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
                JOIN unit un ON un.id_unit = j.id_unit
                WHERE p.id_pengaduan = :id AND p.id_mahasiswa = :u'
        );
        $st->execute(['id' => $id, 'u' => $uid]);
        $aduan = $st->fetch();
        return $aduan;
    }

    public function ditanggapi(int $uid): array
    {
        $st = $this->db->prepare(
            'SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, p.puas_pada,
                       COUNT(t.id_tanggapan) AS jumlah, MAX(t.dibuat_pada) AS terakhir,
                       EXISTS (SELECT 1 FROM rating r WHERE r.id_pengaduan = p.id_pengaduan) AS sudah_nilai,
                       EXISTS (SELECT 1 FROM banding b WHERE b.id_pengaduan = p.id_pengaduan) AS sudah_banding,
                       (SELECT b.keputusan FROM banding b WHERE b.id_pengaduan = p.id_pengaduan ORDER BY b.urutan DESC LIMIT 1) AS banding_terakhir
                FROM pengaduan p JOIN tanggapan t ON t.id_pengaduan = p.id_pengaduan
                WHERE p.id_mahasiswa = :u
                GROUP BY p.id_pengaduan, p.nomor_tiket, p.judul, p.status, p.puas_pada
                ORDER BY terakhir DESC'
        );
        $st->execute(['u' => $uid]);
        $daftar = $st->fetchAll();
        return $daftar;
    }

    public function menungguNilai(int $uid): array
    {
        $st = $this->db->prepare(
            "SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, p.diperbarui_pada
                FROM pengaduan p LEFT JOIN rating r ON r.id_pengaduan = p.id_pengaduan
                WHERE p.id_mahasiswa = :u
                  AND ((p.status = 'Selesai ditangani' AND p.puas_pada IS NOT NULL) OR p.status = 'Banding ditolak')
                  AND r.id_pengaduan IS NULL
                ORDER BY p.diperbarui_pada"
        );
        $st->execute(['u' => $uid]);
        $menunggu = $st->fetchAll();
        return $menunggu;
    }

    public function sudahDinilai(int $uid): array
    {
        $st = $this->db->prepare(
            'SELECT p.id_pengaduan, p.nomor_tiket, p.judul, r.nilai, r.umpan_balik, r.dibuat_pada
                FROM rating r JOIN pengaduan p ON p.id_pengaduan = r.id_pengaduan
                WHERE p.id_mahasiswa = :u ORDER BY r.dibuat_pada DESC'
        );
        $st->execute(['u' => $uid]);
        $sudah = $st->fetchAll();
        return $sudah;
    }

    public function penugasan(int $id, int $uid): array|false
    {
        $st = $this->db->prepare(
            'SELECT d.prioritas, d.instruksi, d.dibuat_pada, u.nama AS oleh
                FROM disposisi d JOIN users u ON u.id_users = d.dibuat_oleh
                WHERE d.id_pengaduan = :p AND d.id_pihak_terkait = :u
                ORDER BY d.id_disposisi DESC LIMIT 1'
        );
        $st->execute(['p' => $id, 'u' => $uid]);
        $disposisi = $st->fetch();
        return $disposisi;
    }

    public function cariTiket(string $no): ?array
    {
        $st = $this->db->prepare('SELECT id_pengaduan, nomor_tiket, status FROM pengaduan WHERE nomor_tiket = :n');
        $st->execute(['n' => $no]);
        return $st->fetch() ?: null;
    }

    public function riwayatPublik(int $id): array
    {
        $r = $this->db->prepare('SELECT status, dibuat_pada FROM riwayat_status WHERE id_pengaduan = :id ORDER BY dibuat_pada ASC');
        $r->execute(['id' => $id]);
        return $r->fetchAll();
    }
}
