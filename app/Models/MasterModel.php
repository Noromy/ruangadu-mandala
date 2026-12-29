<?php
class MasterModel
{
    public function __construct(private PDO $db) {}

    public function jenis(): array
    {
        $daftarJenis = $this->db->query('SELECT id_jenis, nama FROM jenis_pengaduan ORDER BY id_jenis')->fetchAll();
        return $daftarJenis;
    }

    public function prodi(): array
    {
        $daftarProdi = $this->db->query('SELECT p.id_prodi, p.nama, p.jenjang, f.nama AS fakultas
            FROM prodi p JOIN fakultas f ON f.id_fakultas = p.id_fakultas
            ORDER BY f.nama, p.nama')->fetchAll();
        return $daftarProdi;
    }

    public function unit(): array
    {
        $daftarUnit  = $this->db->query('SELECT id_unit, nama FROM unit ORDER BY nama')->fetchAll();
        return $daftarUnit;
    }

    public function jenisDenganUnit(): array
    {
        $daftarJenis     = $this->db->query('SELECT j.id_jenis, j.nama, un.nama AS unit, j.boleh_rahasia FROM jenis_pengaduan j JOIN unit un ON un.id_unit = j.id_unit ORDER BY j.id_jenis')->fetchAll();
        return $daftarJenis;
    }
}
