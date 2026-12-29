<?php
class BuktiModel
{
    public function __construct(private PDO $db) {}

    public function cari(int $id, bool $dariTanggapan, bool $dariKlarifikasi): array|false
    {
        if ($dariKlarifikasi) {
            $st = $this->db->prepare(
                'SELECT bk.nama_asli, bk.nama_file, bk.tipe, p.id_pengaduan, p.id_mahasiswa
                    FROM bukti_klarifikasi bk
                    JOIN klarifikasi k ON k.id_klarifikasi = bk.id_klarifikasi
                    JOIN pengaduan p ON p.id_pengaduan = k.id_pengaduan
                    WHERE bk.id_bukti_klarifikasi = :id'
            );
        } elseif ($dariTanggapan) {
            $st = $this->db->prepare(
                'SELECT bt.nama_asli, bt.nama_file, bt.tipe, p.id_pengaduan, p.id_mahasiswa
                    FROM bukti_tanggapan bt
                    JOIN tanggapan t ON t.id_tanggapan = bt.id_tanggapan
                    JOIN pengaduan p ON p.id_pengaduan = t.id_pengaduan
                    WHERE bt.id_bukti_tanggapan = :id'
            );
        } else {
            $st = $this->db->prepare(
                'SELECT b.nama_asli, b.nama_file, b.tipe, p.id_pengaduan, p.id_mahasiswa
                    FROM bukti b JOIN pengaduan p ON p.id_pengaduan = b.id_pengaduan WHERE b.id_bukti = :id'
            );
        }
        $st->execute(['id' => $id]);
        $b = $st->fetch();
        return $b;
    }

    public function bolehDiakses(array $b, int $uid, string $role): bool
    {
        // Aturan akses sama untuk ketiga jenis bukti: admin, pemilik aduan (pelapor), atau pihak terkait yang ditugasi.
        $boleh = false;
        if ($b) {
            if ($role === 'admin') {
                $boleh = true;
            } elseif ($role === 'mahasiswa') {
                $boleh = (int) $b['id_mahasiswa'] === $uid;                       // hanya pemilik aduan
            } elseif ($role === 'pihak_terkait') {
                $c = $this->db->prepare('SELECT 1 FROM disposisi WHERE id_pengaduan = :p AND id_pihak_terkait = :u LIMIT 1');
                $c->execute(['p' => $b['id_pengaduan'], 'u' => $uid]);
                $boleh = (bool) $c->fetchColumn();                                 // hanya yang ditugasi
            }
        }
        return $boleh;
    }
}
