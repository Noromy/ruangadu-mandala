<?php
// Menjalankan beberapa perintah dalam satu transaksi; dibatalkan bila ada yang gagal.
trait Transaksi
{
    protected function transaksi(callable $kerja): mixed
    {
        $this->db->beginTransaction();
        try {
            $hasil = $kerja();
            $this->db->commit();
            return $hasil;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }
}
