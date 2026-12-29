<?php
require_once __DIR__ . '/../Core/Transaksi.php';
class UserModel
{
    use Transaksi;

    public function __construct(private PDO $db) {}

    public function cariUntukLogin(string $username): ?array
    {
        $st = $this->db->prepare('SELECT u.id_users, u.username, u.nama, u.password_hash, u.aktif, r.kode AS role
            FROM users u JOIN roles r ON r.id_role = u.id_role
            WHERE u.username = :u');
        $st->execute(['u' => $username]);
        return $st->fetch() ?: null;
    }

    public function perluGantiPassword(int $id): bool
    {
        try {
            $f = $this->db->prepare('SELECT harus_ganti_password FROM users WHERE id_users = :i');
            $f->execute(['i' => $id]);
            return (bool) $f->fetchColumn();
        } catch (Throwable $e) {
            return false; // kolom belum ada: lewati
        }
    }

    public function cariById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT username, password_hash FROM users WHERE id_users = :i AND aktif = TRUE');
        $st->execute(['i' => $id]);
        return $st->fetch() ?: null;
    }

    public function ubahPassword(int $id, string $passwordBaru): void
    {
        $this->db->prepare('UPDATE users SET password_hash = :h WHERE id_users = :i')
            ->execute(['h' => password_hash($passwordBaru, PASSWORD_DEFAULT), 'i' => $id]);
        try {
            $this->db->prepare('UPDATE users SET harus_ganti_password = FALSE WHERE id_users = :i')
                ->execute(['i' => $id]);
        } catch (Throwable $e) {
            // kolom belum ada: lewati
        }
    }

    public function cariPengguna(?string $q, ?string $role, ?bool $aktif, int $limit, int $offset): array
    {
        $st = $this->db->prepare('SELECT * FROM fn_cari_pengguna(:q, :r, :a, :lim, :off)');
        $st->bindValue(':q', $q);
        $st->bindValue(':r', $role);
        $st->bindValue(':a', $aktif, $aktif === null ? PDO::PARAM_NULL : PDO::PARAM_BOOL);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public function profilRingkas(array $u): string
    {
        try {
            if ($u['role'] === 'mahasiswa') {
                $q = $this->db->prepare('SELECT p.nama AS prodi, m.angkatan FROM mahasiswa m JOIN prodi p ON p.id_prodi = m.id_prodi WHERE m.id_users = :i');
                $q->execute(['i' => $u['id']]);
                $r = $q->fetch();
                return 'NIM ' . ($u['username'] ?? '') . ($r ? ' · ' . $r['prodi'] . ' ' . $r['angkatan'] : '');
            }
            if ($u['role'] === 'pihak_terkait') {
                $q = $this->db->prepare('SELECT un.nama AS unit, pt.jabatan FROM pihak_terkait pt JOIN unit un ON un.id_unit = pt.id_unit WHERE pt.id_users = :i');
                $q->execute(['i' => $u['id']]);
                $r = $q->fetch();
                return $r ? $r['unit'] . ($r['jabatan'] ? ' · ' . $r['jabatan'] : '') : '';
            }
            $q = $this->db->prepare('SELECT jabatan, nip FROM admin WHERE id_users = :i');
            $q->execute(['i' => $u['id']]);
            $r = $q->fetch();
            return $r ? trim(($r['jabatan'] ?? '') . ($r['nip'] ? ' · NIP ' . $r['nip'] : ''), ' ·') : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function ringkas(int $id): array|false
    {
        $st = $this->db->prepare('SELECT username, nama, aktif FROM users WHERE id_users = :i');
        $st->execute(['i' => $id]);
        $target = $st->fetch();
        return $target;
    }

    public function balikAktif(int $id): void
    {
        $this->db->prepare('UPDATE users SET aktif = NOT aktif WHERE id_users = :i')->execute(['i' => $id]);
    }

    public function resetPassword(int $id, string $sandi): void
    {
        $this->db->prepare('UPDATE users SET password_hash = :h, harus_ganti_password = TRUE WHERE id_users = :i')
           ->execute(['h' => password_hash($sandi, PASSWORD_DEFAULT), 'i' => $id]);
    }

    public function hapus(int $id): void
    {
        $this->db->prepare('DELETE FROM users WHERE id_users = :i')->execute(['i' => $id]);
    }

    public function jumlahPengguna(array $par): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM fn_cari_pengguna(:q, :r, :a)');
        $st->execute($par);
        return (int) $st->fetchColumn();
    }

    public function detail(int $id): array|false
    {
        $st = $this->db->prepare(
            'SELECT u.username, u.nama, u.aktif, r.kode AS role,
                       m.id_prodi, m.angkatan, m.semester, m.no_hp AS hp_mhs, m.email, m.status AS status_mhs,
                       pt.id_unit, pt.jabatan AS jabatan_pt, pt.no_hp AS hp_pt,
                       a.nip, a.jabatan AS jabatan_admin, a.no_hp AS hp_admin
                FROM users u
                JOIN roles r ON r.id_role = u.id_role
                LEFT JOIN mahasiswa m ON m.id_users = u.id_users
                LEFT JOIN pihak_terkait pt ON pt.id_users = u.id_users
                LEFT JOIN admin a ON a.id_users = u.id_users
                WHERE u.id_users = :i'
        );
        $st->execute(['i' => $id]);
        $akun = $st->fetch();
        return $akun;
    }

    public function usernameAda(string $username): bool
    {
        $cek = $this->db->prepare('SELECT 1 FROM users WHERE username = :u');
        $cek->execute(['u' => $username]);
        return (bool) $cek->fetchColumn();
    }

    public function perbarui(int $id, array $v): void
    {
        $this->transaksi(function () use ($id, $v): void {
            // Boolean dikirim sebagai teks 'true'/'false': PHP false bila di-string-kan menjadi '' dan ditolak PostgreSQL.
            $this->db->prepare('UPDATE users SET nama = :n, aktif = :a WHERE id_users = :i')
                ->execute(['n' => $v['nama'], 'a' => $v['aktif'] ? 'true' : 'false', 'i' => $id]);
            $this->simpanProfil($id, $v['role'], $v);
        });
    }

    public function buat(array $v, string $sandi): void
    {
        $this->transaksi(function () use ($v, $sandi): void {
            $q = $this->db->prepare('INSERT INTO users (id_role, username, nama, password_hash, aktif, harus_ganti_password)
                VALUES ((SELECT id_role FROM roles WHERE kode = :k), :u, :n, :p, TRUE, TRUE)
                RETURNING id_users');
            $q->execute(['k' => $v['role'], 'u' => $v['username'], 'n' => $v['nama'], 'p' => password_hash($sandi, PASSWORD_DEFAULT)]);
            $this->simpanProfil((int) $q->fetchColumn(), $v['role'], $v);
        });
    }

    private function atauNull(string $s): ?string
    {
        return $s === '' ? null : $s;
    }

    private function simpanProfil(int $id, string $role, array $v): void
    {
        if ($role === 'mahasiswa') {
            $this->db->prepare(
                'INSERT INTO mahasiswa (id_users, id_prodi, angkatan, semester, no_hp, email, status)
                    VALUES (:i, :pr, :ang, :sem, :hp, :em, :st)
                    ON CONFLICT (id_users) DO UPDATE SET id_prodi = EXCLUDED.id_prodi, angkatan = EXCLUDED.angkatan,
                        semester = EXCLUDED.semester, no_hp = EXCLUDED.no_hp, email = EXCLUDED.email, status = EXCLUDED.status'
            )->execute([
                'i' => $id, 'pr' => $v['id_prodi'], 'ang' => $v['angkatan'], 'sem' => $this->atauNull($v['semester']),
                'hp' => $this->atauNull($v['no_hp']), 'em' => $this->atauNull($v['email']), 'st' => $v['status_mhs'],
            ]);
        } elseif ($role === 'pihak_terkait') {
            $this->db->prepare(
                'INSERT INTO pihak_terkait (id_users, id_unit, jabatan, no_hp) VALUES (:i, :un, :j, :hp)
                    ON CONFLICT (id_users) DO UPDATE SET id_unit = EXCLUDED.id_unit, jabatan = EXCLUDED.jabatan, no_hp = EXCLUDED.no_hp'
            )->execute(['i' => $id, 'un' => $v['id_unit'], 'j' => $this->atauNull($v['jabatan']), 'hp' => $this->atauNull($v['no_hp'])]);
        } else {
            $this->db->prepare(
                'INSERT INTO admin (id_users, nip, jabatan, no_hp) VALUES (:i, :nip, :j, :hp)
                    ON CONFLICT (id_users) DO UPDATE SET nip = EXCLUDED.nip, jabatan = EXCLUDED.jabatan, no_hp = EXCLUDED.no_hp'
            )->execute(['i' => $id, 'nip' => $this->atauNull($v['nip']), 'j' => $this->atauNull($v['jabatan']), 'hp' => $this->atauNull($v['no_hp'])]);
        }
    }
}
