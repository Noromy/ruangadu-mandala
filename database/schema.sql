-- Skema lengkap (ERD 3NF) untuk DATABASE BARU.
-- Jalankan: psql -U postgres -d pengaduan -f database/schema.sql (aman dijalankan ulang pada database yang sudah memakai skema ini)
-- Database lama dengan kolom "role" teks pada users tidak didukung; buat database baru.
--
-- Ringkasan model:
--   roles --< users                       satu akun = satu peran; login memakai users.username
--   users 1--0..1 mahasiswa | pihak_terkait | admin   (subtipe; PK = FK ke users)
--   NIM mahasiswa = users.username (tidak disimpan ganda)
--   fakultas --< prodi --< mahasiswa;  unit --< pihak_terkait;  unit --< jenis_pengaduan
--   Subtipe memakai FK komposit (id_users, id_role) -> users, sehingga database sendiri menolak
--   profil mahasiswa untuk akun admin, dan seterusnya (id_role 1 = mahasiswa, 2 = admin, 3 = pihak_terkait).

-- ============================== Akun dan peran ==============================

CREATE TABLE IF NOT EXISTS roles (
    id_role SMALLINT    PRIMARY KEY,
    kode    VARCHAR(20) NOT NULL UNIQUE,
    nama    VARCHAR(50) NOT NULL
);

INSERT INTO roles (id_role, kode, nama) VALUES
    (1, 'mahasiswa',     'Mahasiswa'),
    (2, 'admin',         'Admin'),
    (3, 'pihak_terkait', 'Pihak terkait')
ON CONFLICT (id_role) DO NOTHING;

CREATE TABLE IF NOT EXISTS users (
    id_users             BIGSERIAL PRIMARY KEY,
    id_role              SMALLINT     NOT NULL REFERENCES roles(id_role),
    username             VARCHAR(50)  NOT NULL UNIQUE,      -- mahasiswa: NIM
    nama                 VARCHAR(100) NOT NULL,
    password_hash        VARCHAR(255) NOT NULL,
    aktif                BOOLEAN      NOT NULL DEFAULT TRUE,
    harus_ganti_password BOOLEAN      NOT NULL DEFAULT FALSE,
    dibuat_pada          TIMESTAMP    NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_users_id_role UNIQUE (id_users, id_role)  -- kunci bantu untuk FK komposit subtipe
);

-- Database lama: tambahkan kolom wajib ganti password bila belum ada
ALTER TABLE users ADD COLUMN IF NOT EXISTS harus_ganti_password BOOLEAN NOT NULL DEFAULT FALSE;

-- ============================== Data akademik ===============================

CREATE TABLE IF NOT EXISTS fakultas (
    id_fakultas SMALLSERIAL PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS prodi (
    id_prodi    SMALLSERIAL PRIMARY KEY,
    id_fakultas SMALLINT     NOT NULL REFERENCES fakultas(id_fakultas),
    nama        VARCHAR(100) NOT NULL,
    jenjang     VARCHAR(5)   NOT NULL DEFAULT 'S1' CHECK (jenjang IN ('D3', 'D4', 'S1', 'S2', 'S3')),
    UNIQUE (id_fakultas, nama, jenjang)
);

-- ============================== Unit kerja ==================================

CREATE TABLE IF NOT EXISTS unit (
    id_unit SERIAL PRIMARY KEY,
    nama    VARCHAR(80) NOT NULL UNIQUE
);

-- ============================== Subtipe aktor ===============================

CREATE TABLE IF NOT EXISTS mahasiswa (
    id_users    BIGINT PRIMARY KEY,
    id_role     SMALLINT    NOT NULL DEFAULT 1 CHECK (id_role = 1),
    id_prodi    SMALLINT    NOT NULL REFERENCES prodi(id_prodi),
    angkatan    SMALLINT    NOT NULL CHECK (angkatan BETWEEN 2000 AND 2100),
    semester    SMALLINT    CHECK (semester BETWEEN 1 AND 14),
    no_hp       VARCHAR(20),
    email       VARCHAR(100),
    status      VARCHAR(10) NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'cuti', 'lulus', 'keluar')),
    dibuat_pada TIMESTAMP   NOT NULL DEFAULT NOW(),
    FOREIGN KEY (id_users, id_role) REFERENCES users (id_users, id_role) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS pihak_terkait (
    id_users    BIGINT PRIMARY KEY,
    id_role     SMALLINT    NOT NULL DEFAULT 3 CHECK (id_role = 3),
    id_unit     INT         NOT NULL REFERENCES unit(id_unit),
    jabatan     VARCHAR(80),
    no_hp       VARCHAR(20),                      -- nomor WhatsApp, format 62xxxxxxxxxx
    dibuat_pada TIMESTAMP   NOT NULL DEFAULT NOW(),
    FOREIGN KEY (id_users, id_role) REFERENCES users (id_users, id_role) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS admin (
    id_users    BIGINT PRIMARY KEY,
    id_role     SMALLINT    NOT NULL DEFAULT 2 CHECK (id_role = 2),
    nip         VARCHAR(25) UNIQUE,
    jabatan     VARCHAR(80),
    no_hp       VARCHAR(20),                      -- nomor WhatsApp, format 62xxxxxxxxxx
    dibuat_pada TIMESTAMP   NOT NULL DEFAULT NOW(),
    FOREIGN KEY (id_users, id_role) REFERENCES users (id_users, id_role) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_prodi_fakultas   ON prodi(id_fakultas);
CREATE INDEX IF NOT EXISTS idx_mahasiswa_prodi  ON mahasiswa(id_prodi);
CREATE INDEX IF NOT EXISTS idx_pihak_terkait_unit ON pihak_terkait(id_unit);

-- ============================== Pengaduan ===================================

CREATE TABLE IF NOT EXISTS jenis_pengaduan (
    id_jenis        SERIAL PRIMARY KEY,
    nama            VARCHAR(50) NOT NULL UNIQUE,
    id_unit         INT         NOT NULL REFERENCES unit(id_unit),
    boleh_rahasia   BOOLEAN     NOT NULL DEFAULT FALSE
);

CREATE TABLE IF NOT EXISTS pengaduan (
    id_pengaduan     BIGSERIAL PRIMARY KEY,
    nomor_tiket      VARCHAR(30)  NOT NULL UNIQUE,
    id_mahasiswa     BIGINT       NOT NULL REFERENCES mahasiswa(id_users),
    id_jenis         INT          NOT NULL REFERENCES jenis_pengaduan(id_jenis),
    judul            VARCHAR(100) NOT NULL,
    deskripsi        TEXT         NOT NULL,
    tanggal_kejadian DATE         NOT NULL,
    rahasia          BOOLEAN      NOT NULL DEFAULT FALSE,
    prioritas        VARCHAR(10)  CHECK (prioritas IN ('rendah', 'sedang', 'tinggi')),   -- salinan disposisi terakhir (denormalisasi disengaja)
    status           VARCHAR(30)  NOT NULL DEFAULT 'Baru' CHECK (status IN (              -- salinan status terakhir di riwayat_status
        'Baru', 'Menunggu klarifikasi', 'Terverifikasi', 'Ditolak', 'Diproses',
        'Selesai ditangani', 'Banding', 'Diproses ulang', 'Banding ditolak',
        'Menunggu penutupan', 'Selesai')),
    puas_pada        TIMESTAMP,                                                           -- pelapor mengonfirmasi puas atas tanggapan (membuka form rating)
    dibuat_pada      TIMESTAMP    NOT NULL DEFAULT NOW(),
    diperbarui_pada  TIMESTAMP    NOT NULL DEFAULT NOW()
);

-- Database yang dibuat sebelum kolom ini ada tidak ikut berubah oleh CREATE TABLE IF NOT EXISTS di atas
ALTER TABLE pengaduan ADD COLUMN IF NOT EXISTS puas_pada TIMESTAMP;

CREATE TABLE IF NOT EXISTS bukti (
    id_bukti     BIGSERIAL PRIMARY KEY,
    id_pengaduan BIGINT       NOT NULL REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    nama_asli    VARCHAR(255) NOT NULL,
    nama_file    VARCHAR(100) NOT NULL,
    tipe         VARCHAR(50)  NOT NULL,
    ukuran       INT          NOT NULL,
    dibuat_pada  TIMESTAMP    NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS riwayat_status (
    id_riwayat_status BIGSERIAL PRIMARY KEY,
    id_pengaduan      BIGINT      NOT NULL REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    status            VARCHAR(30) NOT NULL,
    catatan           TEXT,
    oleh              BIGINT REFERENCES users(id_users),          -- pelakunya bisa peran apa saja
    dibuat_pada       TIMESTAMP   NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS disposisi (
    id_disposisi     BIGSERIAL PRIMARY KEY,
    id_pengaduan     BIGINT      NOT NULL REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    id_pihak_terkait BIGINT      NOT NULL REFERENCES pihak_terkait(id_users),
    dibuat_oleh      BIGINT      NOT NULL REFERENCES admin(id_users),
    prioritas        VARCHAR(10) NOT NULL CHECK (prioritas IN ('rendah', 'sedang', 'tinggi')),
    instruksi        TEXT,
    dibuat_pada      TIMESTAMP   NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS klarifikasi (
    id_klarifikasi BIGSERIAL PRIMARY KEY,
    id_pengaduan   BIGINT    NOT NULL REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    id_peminta     BIGINT    NOT NULL REFERENCES users(id_users),      -- Admin (tahap verifikasi) atau pihak terkait (tahap penanganan)
    pertanyaan     TEXT      NOT NULL,
    tenggat        DATE,
    jawaban        TEXT,
    dijawab_pada   TIMESTAMP,
    dibuat_pada    TIMESTAMP NOT NULL DEFAULT NOW(),
    tahap          VARCHAR(12) NOT NULL DEFAULT 'verifikasi' CHECK (tahap IN ('verifikasi', 'penanganan'))
);

-- Database lama (dibuat sebelum pihak terkait boleh bertanya) tidak berubah oleh CREATE TABLE IF NOT EXISTS di atas
ALTER TABLE klarifikasi DROP CONSTRAINT IF EXISTS klarifikasi_id_peminta_fkey;
ALTER TABLE klarifikasi ADD CONSTRAINT klarifikasi_id_peminta_fkey FOREIGN KEY (id_peminta) REFERENCES users(id_users);
ALTER TABLE klarifikasi ADD COLUMN IF NOT EXISTS tahap VARCHAR(12) NOT NULL DEFAULT 'verifikasi' CHECK (tahap IN ('verifikasi', 'penanganan'));

CREATE TABLE IF NOT EXISTS tanggapan (
    id_tanggapan     BIGSERIAL PRIMARY KEY,
    id_pengaduan     BIGINT    NOT NULL REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    id_pihak_terkait BIGINT    NOT NULL REFERENCES pihak_terkait(id_users),
    isi              TEXT      NOT NULL,
    dibuat_pada      TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Lampiran bukti yang diunggah pihak terkait bersama tanggapannya (dibaca pelapor, admin, dan petugas yang ditugasi)
CREATE TABLE IF NOT EXISTS bukti_tanggapan (
    id_bukti_tanggapan BIGSERIAL PRIMARY KEY,
    id_tanggapan       BIGINT       NOT NULL REFERENCES tanggapan(id_tanggapan) ON DELETE CASCADE,
    nama_asli          VARCHAR(255) NOT NULL,
    nama_file          VARCHAR(100) NOT NULL,
    tipe               VARCHAR(50)  NOT NULL,
    ukuran             INT          NOT NULL,
    dibuat_pada        TIMESTAMP    NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_bukti_tanggapan_tanggapan ON bukti_tanggapan (id_tanggapan);

-- Lampiran bukti yang diunggah pelapor bersama jawaban klarifikasi tambahan (dibaca admin, petugas yang ditugasi, dan pelapor)
CREATE TABLE IF NOT EXISTS bukti_klarifikasi (
    id_bukti_klarifikasi BIGSERIAL PRIMARY KEY,
    id_klarifikasi       BIGINT       NOT NULL REFERENCES klarifikasi(id_klarifikasi) ON DELETE CASCADE,
    nama_asli            VARCHAR(255) NOT NULL,
    nama_file            VARCHAR(100) NOT NULL,
    tipe                 VARCHAR(50)  NOT NULL,
    ukuran               INT          NOT NULL,
    dibuat_pada          TIMESTAMP    NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_bukti_klarifikasi_klarifikasi ON bukti_klarifikasi (id_klarifikasi);

CREATE TABLE IF NOT EXISTS rating (
    id_rating    BIGSERIAL PRIMARY KEY,
    id_pengaduan BIGINT   NOT NULL UNIQUE REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    nilai        SMALLINT NOT NULL CHECK (nilai BETWEEN 1 AND 5),
    umpan_balik  TEXT,
    dibuat_pada  TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Satu tiket boleh dibanding lagi hanya bila banding sebelumnya DITERIMA (aturan di AlurModel).
-- Banding yang ditolak bersifat final. `urutan` = banding ke-1, ke-2, dst.
CREATE TABLE IF NOT EXISTS banding (
    id_banding      BIGSERIAL PRIMARY KEY,
    id_pengaduan    BIGINT      NOT NULL REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
    urutan          SMALLINT    NOT NULL DEFAULT 1,
    alasan          TEXT        NOT NULL,
    keputusan       VARCHAR(10) CHECK (keputusan IN ('diterima', 'ditolak')),
    alasan_putusan  TEXT,
    diputuskan_oleh BIGINT REFERENCES admin(id_users),
    dibuat_pada     TIMESTAMP   NOT NULL DEFAULT NOW(),
    UNIQUE (id_pengaduan, urutan)
);

-- ============================== Notifikasi ==================================

CREATE TABLE IF NOT EXISTS notifikasi (
    id_notifikasi BIGSERIAL PRIMARY KEY,
    id_users      BIGINT       NOT NULL REFERENCES users(id_users) ON DELETE CASCADE,   -- penerima
    id_pengaduan  BIGINT       REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,    -- NULL untuk notifikasi ringkasan
    jenis         VARCHAR(30)  NOT NULL,                                                -- kode peristiwa, mis. 'aduan_baru'
    judul         VARCHAR(150) NOT NULL,
    pesan         TEXT         NOT NULL,
    tautan        VARCHAR(255),                                                         -- jalur relatif di dalam aplikasi
    kunci         VARCHAR(80),                                                          -- mencegah notifikasi ringkasan ganda
    dibaca_pada   TIMESTAMP,
    dibuat_pada   TIMESTAMP    NOT NULL DEFAULT NOW()
);

-- Daftar milik satu pengguna, terbaru dulu
CREATE INDEX IF NOT EXISTS idx_notifikasi_pengguna ON notifikasi (id_users, dibuat_pada DESC);
-- Hitungan lonceng (hanya yang belum dibaca) dibuat cepat lewat indeks parsial
CREATE INDEX IF NOT EXISTS idx_notifikasi_belum    ON notifikasi (id_users) WHERE dibaca_pada IS NULL;
-- Satu kunci hanya sekali per penerima
CREATE UNIQUE INDEX IF NOT EXISTS uq_notifikasi_kunci ON notifikasi (id_users, kunci) WHERE kunci IS NOT NULL;

-- ============================== Data awal ===================================

INSERT INTO unit (nama) VALUES
    ('Bagian Akademik'), ('Bagian Keuangan'), ('Bagian Kemahasiswaan'), ('Satgas PPKPT'), ('Bagian Sarana dan Prasarana')
ON CONFLICT (nama) DO NOTHING;

INSERT INTO jenis_pengaduan (nama, id_unit, boleh_rahasia)
SELECT v.nama, u.id_unit, v.boleh_rahasia
FROM (VALUES
    ('Akademik',             'Bagian Akademik',            FALSE),
    ('Keuangan',             'Bagian Keuangan',            FALSE),
    ('Kemahasiswaan',        'Bagian Kemahasiswaan',       FALSE),
    ('PPKPT',                'Satgas PPKPT',               TRUE),
    ('Sarana dan Prasarana', 'Bagian Sarana dan Prasarana', FALSE)
) AS v(nama, nama_unit, boleh_rahasia)
JOIN unit u ON u.nama = v.nama_unit
ON CONFLICT (nama) DO NOTHING;
