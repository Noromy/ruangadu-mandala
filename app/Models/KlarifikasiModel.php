<?php
class KlarifikasiModel
{
    public function __construct(private PDO $db) {}

    public function terbuka(int $idMahasiswa): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_klarifikasi_terbuka(:u)');
        $st->execute(['u' => $idMahasiswa]);
        return $st->fetchAll();
    }

    public function jumlahTerbuka(int $idMahasiswa): int
    {
        $st = $this->db->prepare('SELECT fn_klarifikasi_jumlah(:u)');
        $st->execute(['u' => $idMahasiswa]);
        return (int) $st->fetchColumn();
    }

    public function ambilByAduan(int $idPengaduan): array
    {
        $st = $this->db->prepare(
            'SELECT id_klarifikasi, tahap, pertanyaan, tenggat, jawaban, dijawab_pada, dibuat_pada
                FROM klarifikasi WHERE id_pengaduan = :id ORDER BY id_klarifikasi'
        );
        $st->execute(['id' => $idPengaduan]);
        $daftar = $st->fetchAll();

        $st = $this->db->prepare('SELECT bk.id_klarifikasi, bk.id_bukti_klarifikasi, bk.nama_asli, bk.tipe, bk.ukuran
            FROM bukti_klarifikasi bk JOIN klarifikasi k ON k.id_klarifikasi = bk.id_klarifikasi
            WHERE k.id_pengaduan = :id ORDER BY bk.id_bukti_klarifikasi');
        $st->execute(['id' => $idPengaduan]);
        $lampiran = [];
        foreach ($st->fetchAll() as $l) { $lampiran[(int) $l['id_klarifikasi']][] = $l; }

        foreach ($daftar as &$k) { $k['lampiran'] = $lampiran[(int) $k['id_klarifikasi']] ?? []; }
        unset($k);
        return $daftar;
    }

    public function adaLewatTenggat(int $id): bool
    {
        $cek = $this->db->prepare('SELECT EXISTS (SELECT 1 FROM klarifikasi WHERE id_pengaduan = :id AND jawaban IS NULL AND tenggat < CURRENT_DATE)');
        $cek->execute(['id' => $id]);
        return (bool) $cek->fetchColumn();
    }

    public function terjawab(int $uid): array
    {
        $st = $this->db->prepare(
            'SELECT k.id_klarifikasi, k.tahap, k.pertanyaan, k.jawaban, k.dijawab_pada, p.id_pengaduan, p.nomor_tiket, p.judul
                FROM klarifikasi k JOIN pengaduan p ON p.id_pengaduan = k.id_pengaduan
                WHERE p.id_mahasiswa = :u AND k.jawaban IS NOT NULL
                ORDER BY k.dijawab_pada DESC LIMIT 10'
        );
        $st->execute(['u' => $uid]);
        $terjawab = $st->fetchAll();

        // Pasangkan lampiran bukti ke tiap jawaban yang sudah terkirim
        $st = $this->db->prepare('SELECT bk.id_klarifikasi, bk.id_bukti_klarifikasi, bk.nama_asli, bk.tipe, bk.ukuran
            FROM bukti_klarifikasi bk
            JOIN klarifikasi k ON k.id_klarifikasi = bk.id_klarifikasi
            JOIN pengaduan p ON p.id_pengaduan = k.id_pengaduan
            WHERE p.id_mahasiswa = :u ORDER BY bk.id_bukti_klarifikasi');
        $st->execute(['u' => $uid]);
        $lampiran = [];
        foreach ($st->fetchAll() as $l) { $lampiran[(int) $l['id_klarifikasi']][] = $l; }
        foreach ($terjawab as &$t) { $t['lampiran'] = $lampiran[(int) $t['id_klarifikasi']] ?? []; }
        unset($t);
        return $terjawab;
    }
}
