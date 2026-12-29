<?php
require_once __DIR__ . '/../Helpers/notifikasi.php';
require_once __DIR__ . '/../Helpers/aduan.php';

class NotifikasiModel
{
    public function __construct(private PDO $db) {}

    public function aman(callable $fn): void
    {
        $dalamTx = $this->db->inTransaction();
        try {
            if ($dalamTx) { $this->db->exec('SAVEPOINT notif'); }
            $fn();
            if ($dalamTx) { $this->db->exec('RELEASE SAVEPOINT notif'); }
        } catch (Throwable $e) {
            error_log('Notifikasi gagal: ' . $e->getMessage());
            if ($dalamTx) {
                try { $this->db->exec('ROLLBACK TO SAVEPOINT notif'); } catch (Throwable $e2) { error_log($e2->getMessage()); }
            }
        }
    }

    public function simpan(int $idUser, ?int $idPengaduan, string $jenis, string $judul, string $pesan, ?string $tautan, ?string $kunci = null): void
    {
        $this->db->prepare(
            'INSERT INTO notifikasi (id_users, id_pengaduan, jenis, judul, pesan, tautan, kunci)
                VALUES (:u, :p, :j, :ju, :ps, :t, :k)
                ON CONFLICT DO NOTHING'
        )->execute(['u' => $idUser, 'p' => $idPengaduan, 'j' => $jenis, 'ju' => $judul, 'ps' => $pesan, 't' => $tautan, 'k' => $kunci]);
    }

    public function penerima(int $idPengaduan, string $untuk): array
    {
        if ($untuk === 'mahasiswa') {
            $st = $this->db->prepare('SELECT id_mahasiswa FROM pengaduan WHERE id_pengaduan = :id');
            $st->execute(['id' => $idPengaduan]);
            $v = $st->fetchColumn();
            return $v === false ? [] : [(int) $v];
        }
        if ($untuk === 'admin') {
            return array_map('intval', $this->db->query('SELECT u.id_users FROM users u JOIN admin a ON a.id_users = u.id_users WHERE u.aktif = TRUE')->fetchAll(PDO::FETCH_COLUMN));
        }
        $petugas = (new PengaduanModel($this->db))->petugasAktif($idPengaduan);
        return $petugas === null ? [] : [$petugas];
    }

    public function infoAduan(int $idPengaduan): ?array
    {
        $st = $this->db->prepare('SELECT nomor_tiket, judul FROM pengaduan WHERE id_pengaduan = :id');
        $st->execute(['id' => $idPengaduan]);
        return $st->fetch() ?: null;
    }

    public function peristiwa(int $idPengaduan, string $kode, int $oleh, ?array $penerima = null): void
    {
        $this->aman(function () use ($idPengaduan, $kode, $oleh, $penerima): void {
            $def = NOTIF_PERISTIWA[$kode] ?? null;
            if ($def === null) { throw new InvalidArgumentException('Peristiwa notifikasi tidak dikenal: ' . $kode); }
            [$untuk, $judul, $pesan, $tautan] = $def;

            $aduan = $this->infoAduan($idPengaduan);
            if (!$aduan) { return; }

            $ganti = ['{tiket}' => $aduan['nomor_tiket'], '{judul}' => $aduan['judul'], '{id}' => (string) $idPengaduan];
            $pesan  = strtr($pesan, $ganti);
            $tautan = strtr($tautan, $ganti);

            foreach (array_unique($penerima ?? $this->penerima($idPengaduan, $untuk)) as $idUser) {
                if ((int) $idUser === $oleh) { continue; }
                $this->simpan((int) $idUser, $idPengaduan, $kode, $judul, $pesan, $tautan);
            }
        });
    }

    public function daftar(int $uid, string $filter, int $hal): array
    {
        $belum = $filter === 'belum' ? 'true' : 'false';
        $c = $this->db->prepare('SELECT fn_notif_jumlah(:u, :b)');
        $c->execute(['u' => $uid, 'b' => $belum]);
        $total = (int) $c->fetchColumn();

        $st = $this->db->prepare('SELECT * FROM fn_notif(:u, :b, :l, :o)');
        $st->execute(['u' => $uid, 'b' => $belum, 'l' => NOTIF_PER_HALAMAN, 'o' => (max(1, $hal) - 1) * NOTIF_PER_HALAMAN]);
        return [$st->fetchAll(), $total];
    }

    public function belumDibaca(int $uid): int
    {
        try {
            $st = $this->db->prepare('SELECT COUNT(*) FROM notifikasi WHERE id_users = :u AND dibaca_pada IS NULL');
            $st->execute(['u' => $uid]);
            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    public function ambil(int $uid, int $id): ?array
    {
        $st = $this->db->prepare('SELECT id_notifikasi, tautan FROM notifikasi WHERE id_notifikasi = :i AND id_users = :u');
        $st->execute(['i' => $id, 'u' => $uid]);
        return $st->fetch() ?: null;
    }

    public function tandaiDibaca(int $uid, ?int $idNotif = null): void
    {
        if ($idNotif === null) {
            $this->db->prepare('UPDATE notifikasi SET dibaca_pada = NOW() WHERE id_users = :u AND dibaca_pada IS NULL')->execute(['u' => $uid]);
            return;
        }
        $this->db->prepare('UPDATE notifikasi SET dibaca_pada = NOW() WHERE id_notifikasi = :i AND id_users = :u AND dibaca_pada IS NULL')
            ->execute(['i' => $idNotif, 'u' => $uid]);
    }

    public function bersihkan(int $uid): void
    {
        $this->db->prepare("DELETE FROM notifikasi WHERE id_users = :u AND dibaca_pada IS NOT NULL AND dibaca_pada < NOW() - CAST(:h AS INTEGER) * INTERVAL '1 day'")
            ->execute(['u' => $uid, 'h' => NOTIF_SIMPAN_HARI]);
    }

    public function ringkasanSla(array $u): void
    {
        $uid = (int) $u['id'];
        if (!in_array($u['role'], ['admin', 'pihak_terkait'], true)) { return; }

        $this->aman(function () use ($u, $uid): void {
            $hari = date('Ymd');
            $stat = new StatistikModel($this->db);
            if ($u['role'] === 'admin') {
                $verifikasi = $stat->hitungTerlambat('SELECT * FROM fn_tanggal_baru()', [], SLA_VERIFIKASI_HARI);
                if ($verifikasi > 0) {
                    $this->simpan($uid, null, 'sla_verifikasi', 'Verifikasi melewati batas waktu',
                        $verifikasi . ' aduan menunggu verifikasi lebih dari ' . SLA_VERIFIKASI_HARI . ' hari kerja.',
                        'admin/verifikasi.php', 'sla-verifikasi-' . $hari);
                }
                $tindak = $stat->hitungTerlambat("SELECT * FROM fn_tanggal_sla('admin', 0)", [], SLA_TINDAK_LANJUT_HARI);
                if ($tindak > 0) {
                    $this->simpan($uid, null, 'sla_tindak_lanjut', 'Tindak lanjut melewati batas waktu',
                        $tindak . ' aduan belum selesai ditindaklanjuti lebih dari ' . SLA_TINDAK_LANJUT_HARI . ' hari kerja.',
                        'admin/meneruskan.php', 'sla-tindak-' . $hari);
                }
                return;
            }
            $terlambat = $stat->hitungTerlambat(
                "SELECT * FROM fn_tanggal_sla('pihak', :u)", ['u' => $uid], SLA_TINDAK_LANJUT_HARI);
            if ($terlambat > 0) {
                $this->simpan($uid, null, 'sla_tindak_lanjut', 'Tindak lanjut melewati batas waktu',
                    $terlambat . ' aduan yang ditugaskan kepadamu melewati batas ' . SLA_TINDAK_LANJUT_HARI . ' hari kerja. Segera tindak lanjuti.',
                    'pihak-terkait/tindak-lanjut.php', 'sla-tindak-' . $hari);
            }
        });
    }
}
