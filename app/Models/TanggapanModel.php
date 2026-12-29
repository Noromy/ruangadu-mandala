<?php
class TanggapanModel
{
    public function __construct(private PDO $db) {}

    public function ambilByAduan(int $idPengaduan): array
    {
        $st = $this->db->prepare(
            'SELECT t.id_tanggapan, t.isi, t.dibuat_pada, u.nama
                FROM tanggapan t JOIN users u ON u.id_users = t.id_pihak_terkait
                WHERE t.id_pengaduan = :id ORDER BY t.dibuat_pada, t.id_tanggapan'
        );
        $st->execute(['id' => $idPengaduan]);
        $daftar = $st->fetchAll();

        $st = $this->db->prepare(
            'SELECT bt.id_tanggapan, bt.id_bukti_tanggapan, bt.nama_asli, bt.tipe, bt.ukuran
                FROM bukti_tanggapan bt JOIN tanggapan t ON t.id_tanggapan = bt.id_tanggapan
                WHERE t.id_pengaduan = :id ORDER BY bt.id_bukti_tanggapan'
        );
        $st->execute(['id' => $idPengaduan]);
        $lampiran = [];
        foreach ($st->fetchAll() as $l) { $lampiran[(int) $l['id_tanggapan']][] = $l; }

        foreach ($daftar as &$t) { $t['lampiran'] = $lampiran[(int) $t['id_tanggapan']] ?? []; }
        unset($t);
        return $daftar;
    }

    public function jumlahSejakPenugasan(int $idPengaduan): int
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM tanggapan t
                WHERE t.id_pengaduan = :id
                  AND t.dibuat_pada > COALESCE((SELECT MAX(r.dibuat_pada) FROM riwayat_status r
                                                WHERE r.id_pengaduan = :id2 AND r.status IN ('Diproses', 'Diproses ulang')), 'epoch')"
        );
        $st->execute(['id' => $idPengaduan, 'id2' => $idPengaduan]);
        return (int) $st->fetchColumn();
    }
}
