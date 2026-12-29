-- Jalankan di pgAdmin (Query Tool) SETELAH schema.sql. Aman dijalankan ulang.
--
-- Isi berkas ini sengaja dibatasi pada fungsi dan trigger yang memuat logika sungguhan
-- (trigger, join dan agregasi, penyaringan, penghitungan). Query sederhana
-- (INSERT, UPDATE, SELECT satu tabel) ditulis langsung di PHP.

-- Pembersihan: database lama masih punya fungsi pembungkus yang kini sudah dipindah ke PHP.
-- Hanya fungsi bernama di bawah ini yang dihapus; yang lain tidak disentuh.
DO $$
DECLARE r record;
BEGIN
    FOR r IN SELECT p.oid::regprocedure AS f FROM pg_proc p
             WHERE p.pronamespace = current_schema()::regnamespace
               AND p.proname = ANY (ARRAY[
                 'fn_admin_aduan', 'fn_admin_aduan_2', 'fn_admin_banding', 'fn_admin_daftar_aduan',
                 'fn_admin_meneruskan', 'fn_admin_meneruskan_2', 'fn_admin_pengguna', 'fn_admin_pengguna_2',
                 'fn_admin_pengguna_3', 'fn_admin_pengguna_4', 'fn_admin_pengguna_form',
                 'fn_admin_pengguna_form_2', 'fn_admin_pengguna_form_3', 'fn_admin_pengguna_form_4',
                 'fn_admin_pengguna_form_5', 'fn_admin_pengguna_form_6', 'fn_admin_pengguna_form_7',
                 'fn_admin_pengguna_form_8', 'fn_admin_pengguna_form_9', 'fn_admin_penutupan',
                 'fn_admin_penutupan_2', 'fn_admin_penutupan_3', 'fn_admin_teruskan', 'fn_admin_teruskan_2',
                 'fn_admin_teruskan_3', 'fn_admin_tinjau_banding', 'fn_admin_tinjau_banding_2',
                 'fn_admin_tinjau_banding_3', 'fn_admin_verifikasi', 'fn_admin_verifikasi_2',
                 'fn_admin_verifikasi_aduan', 'fn_admin_verifikasi_aduan_2', 'fn_admin_verifikasi_aduan_3',
                 'fn_admin_verifikasi_aduan_4', 'fn_aduan', 'fn_aduan_10', 'fn_aduan_11', 'fn_aduan_12',
                 'fn_aduan_2', 'fn_aduan_3', 'fn_aduan_4', 'fn_aduan_5', 'fn_aduan_6', 'fn_aduan_7',
                 'fn_aduan_8', 'fn_aduan_9', 'fn_aduan_bukti_klarifikasi', 'fn_auth', 'fn_auth_2',
                 'fn_bukti', 'fn_bukti_2', 'fn_bukti_3', 'fn_bukti_klarifikasi', 'fn_cek_status',
                 'fn_cek_status_2', 'fn_ganti_password', 'fn_ganti_password_2', 'fn_ganti_password_3',
                 'fn_helpers', 'fn_helpers_2', 'fn_helpers_3', 'fn_mahas_ajukan', 'fn_mahas_ajukan_3',
                 'fn_mahas_ajukan_4', 'fn_mahas_klarifikasi', 'fn_mahas_klarifikasi_2',
                 'fn_mahas_klarifikasi_3', 'fn_mahas_klarifikasi_4', 'fn_mahas_klarifikasi_5',
                 'fn_mahas_klarifikasi_6', 'fn_mahas_klarifikasi_bukti', 'fn_mahas_klarifikasi_lampiran',
                 'fn_mahas_rating', 'fn_mahas_rating_2', 'fn_mahas_status', 'fn_mahas_tanggapan',
                 'fn_mahas_tiket', 'fn_mahas_tiket_2', 'fn_mahas_tiket_3', 'fn_mahas_tiket_4',
                 'fn_mahas_tiket_5', 'fn_mahas_tiket_6', 'fn_mahas_tiket_7', 'fn_notifikasi',
                 'fn_notifikasi_2', 'fn_notifikasi_3', 'fn_notifikasi_4', 'fn_notifikasi_5',
                 'fn_notifikasi_6', 'fn_notifikasi_7', 'fn_notifikasi_8', 'fn_notifikasi_9',
                 'fn_pihak_tindak_lanjut', 'fn_pihak_tindak_lanjut_10', 'fn_pihak_tindak_lanjut_2',
                 'fn_pihak_tindak_lanjut_3', 'fn_pihak_tindak_lanjut_4', 'fn_pihak_tindak_lanjut_5',
                 'fn_pihak_tindak_lanjut_6', 'fn_pihak_tindak_lanjut_7', 'fn_pihak_tindak_lanjut_8',
                 'fn_pihak_tindak_lanjut_9'
             ])
    LOOP
        EXECUTE 'DROP FUNCTION ' || r.f;
    END LOOP;
END $$;

-- ============================================================================
-- TRANSAKSI PENGAJUAN ADUAN
-- ============================================================================

-- Menyimpan pengaduan baru dari mahasiswa (mahasiswa/ajukan.php).
-- Nomor tiket tidak dikirim dari PHP karena otomatis diisi oleh trigger trg_isi_nomor_tiket.
-- Mengembalikan id_pengaduan dan nomor_tiket yang baru terbentuk.
CREATE OR REPLACE FUNCTION fn_ajukan_aduan(p_m bigint, p_j integer, p_ju varchar, p_d text, p_tg date, p_r boolean)
RETURNS TABLE (id_pengaduan bigint, nomor_tiket varchar) LANGUAGE sql AS $$
    INSERT INTO pengaduan AS p (id_mahasiswa, id_jenis, judul, deskripsi, tanggal_kejadian, rahasia)
    VALUES (p_m, p_j, p_ju, p_d, p_tg, p_r) RETURNING p.id_pengaduan, p.nomor_tiket;
$$;

-- ============================================================================
-- TRIGGER OTOMATIS
-- ============================================================================

-- Fungsi trigger untuk membuat nomor tiket otomatis dengan format AD-TAHUN-NNNN
-- sebelum baris baru dimasukkan ke tabel pengaduan.
CREATE OR REPLACE FUNCTION fn_isi_nomor_tiket() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    NEW.nomor_tiket := 'AD-' || to_char(NEW.dibuat_pada, 'YYYY') || '-' ||
        lpad(NEW.id_pengaduan::text, greatest(4, length(NEW.id_pengaduan::text)), '0');
    RETURN NEW;
END $$;
DROP TRIGGER IF EXISTS trg_isi_nomor_tiket ON pengaduan;
CREATE TRIGGER trg_isi_nomor_tiket BEFORE INSERT ON pengaduan
    FOR EACH ROW EXECUTE FUNCTION fn_isi_nomor_tiket();

-- Fungsi trigger untuk memperbarui kolom diperbarui_pada secara otomatis ke waktu sekarang
-- setiap kali kolom status pada tabel pengaduan mengalami perubahan.
CREATE OR REPLACE FUNCTION fn_set_diperbarui() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    NEW.diperbarui_pada := NOW();
    RETURN NEW;
END $$;
DROP TRIGGER IF EXISTS trg_set_diperbarui ON pengaduan;
CREATE TRIGGER trg_set_diperbarui BEFORE UPDATE OF status ON pengaduan
    FOR EACH ROW EXECUTE FUNCTION fn_set_diperbarui();

-- ============================================================================
-- ATURAN AKSES & HELPER DOMAIN
-- ============================================================================

-- Memeriksa apakah akun pihak terkait (p_u) boleh mengakses jenis pengaduan tertentu (p_jenis).
-- Aduan berjenis 'PPKPT' hanya boleh diakses oleh anggota unit 'Satgas PPKPT'.
CREATE OR REPLACE FUNCTION fn_boleh_jenis(p_u bigint, p_jenis varchar) RETURNS boolean LANGUAGE sql AS $$
  SELECT p_jenis <> 'PPKPT' OR EXISTS (SELECT 1 FROM pihak_terkait pt JOIN unit n ON n.id_unit=pt.id_unit WHERE pt.id_users=p_u AND n.nama='Satgas PPKPT') $$;

-- Mengambil id_pihak_terkait dari disposisi terakhir (petugas yang sedang aktif menangani aduan p_id).
CREATE OR REPLACE FUNCTION fn_petugas_akhir(p_id bigint) RETURNS bigint LANGUAGE sql AS $$
  SELECT id_pihak_terkait FROM disposisi WHERE id_pengaduan=p_id ORDER BY id_disposisi DESC LIMIT 1 $$;

-- Mengambil waktu terakhir saat aduan (p_id) mulai masuk tahap penanganan ('Diproses' atau 'Diproses ulang')
-- dari tabel riwayat_status untuk kebutuhan perhitungan SLA.
CREATE OR REPLACE FUNCTION fn_sejak(p_id bigint) RETURNS timestamp LANGUAGE sql AS $$
  SELECT MAX(dibuat_pada) FROM riwayat_status WHERE id_pengaduan=p_id AND status IN ('Diproses','Diproses ulang') $$;

-- ============================================================================
-- STATISTIK, RINGKASAN DASHBOARD, & MENU
-- ============================================================================

-- Menghitung jumlah aduan berdasarkan kategori statistik (p_k) untuk dashboard atau badge menu.
-- Mendukung metrik Mahasiswa (mhs_*), Admin (total, baru, banding, penutupan, teruskan, siap_tutup),
-- dan Pihak Terkait (tugas). Parameter p_hari (default 14) menentukan batas hari kedaluwarsa penutupan.
CREATE OR REPLACE FUNCTION fn_jumlah(p_k text, p_u bigint, p_hari int DEFAULT 14) RETURNS bigint LANGUAGE sql AS $$
  SELECT COUNT(*) FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis=p.id_jenis
  LEFT JOIN rating r ON r.id_pengaduan=p.id_pengaduan
  WHERE CASE p_k
    WHEN 'mhs_total' THEN p.id_mahasiswa=p_u
    WHEN 'mhs_proses' THEN p.id_mahasiswa=p_u AND p.status IN ('Baru','Terverifikasi','Diproses','Diproses ulang','Banding')
    WHEN 'mhs_klarifikasi' THEN p.id_mahasiswa=p_u AND p.status='Menunggu klarifikasi'
    WHEN 'mhs_konfirmasi' THEN p.id_mahasiswa=p_u AND p.status='Selesai ditangani' AND p.puas_pada IS NULL
    WHEN 'mhs_nilai' THEN p.id_mahasiswa=p_u AND ((p.status='Selesai ditangani' AND p.puas_pada IS NOT NULL) OR p.status='Banding ditolak') AND r.id_pengaduan IS NULL
    WHEN 'mhs_selesai' THEN p.id_mahasiswa=p_u AND p.status='Selesai'
    WHEN 'total' THEN TRUE
    WHEN 'baru' THEN p.status='Baru'
    WHEN 'banding' THEN p.status='Banding'
    WHEN 'penutupan' THEN p.status='Menunggu penutupan'
    WHEN 'teruskan' THEN p.status IN ('Terverifikasi','Diproses ulang')
    WHEN 'siap_tutup' THEN p.status='Menunggu penutupan' OR (p.status IN ('Selesai ditangani','Banding ditolak') AND p.diperbarui_pada < NOW() - p_hari * INTERVAL '1 day')
    WHEN 'tugas' THEN p.status IN ('Diproses','Diproses ulang') AND fn_petugas_akhir(p.id_pengaduan)=p_u AND fn_boleh_jenis(p_u,j.nama)
  END $$;

-- Menghitung total riwayat disposisi yang pernah diteruskan ke pihak terkait (p_u),
-- dengan tetap menyaring hak akses PPKPT melalui fn_boleh_jenis().
CREATE OR REPLACE FUNCTION fn_disposisi_saya(p_u bigint) RETURNS bigint LANGUAGE sql AS $$
  SELECT COUNT(*) FROM disposisi d JOIN pengaduan p ON p.id_pengaduan=d.id_pengaduan JOIN jenis_pengaduan j ON j.id_jenis=p.id_jenis
  WHERE d.id_pihak_terkait=p_u AND fn_boleh_jenis(p_u,j.nama) $$;

-- Menghitung jumlah pertanyaan klarifikasi yang belum dijawab oleh mahasiswa (p_u),
-- baik pada tahap verifikasi maupun saat aduan sedang diproses pihak terkait.
CREATE OR REPLACE FUNCTION fn_klarifikasi_jumlah(p_u bigint) RETURNS bigint LANGUAGE sql AS $$
  SELECT COUNT(*) FROM klarifikasi k JOIN pengaduan p ON p.id_pengaduan=k.id_pengaduan
  WHERE p.id_mahasiswa=p_u AND k.jawaban IS NULL AND (k.tahap='verifikasi' OR p.status IN ('Diproses','Diproses ulang')) $$;

-- Mengambil daftar timestamp mulai proses (fn_sejak) untuk seluruh aduan yang masih berjalan,
-- digunakan untuk menghitung indikator keterlambatan/SLA pada dashboard Admin atau Pihak Terkait.
CREATE OR REPLACE FUNCTION fn_tanggal_sla(p_k text, p_u bigint) RETURNS SETOF timestamp LANGUAGE sql AS $$
  SELECT fn_sejak(p.id_pengaduan) FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis=p.id_jenis
  WHERE p.status IN ('Diproses','Diproses ulang') AND (p_k='admin' OR (fn_petugas_akhir(p.id_pengaduan)=p_u AND fn_boleh_jenis(p_u,j.nama))) $$;

-- Mengambil 5 tiket pengaduan terbaru sesuai peran pengguna (admin, mahasiswa, atau pihak_terkait)
-- untuk ditampilkan pada widget ringkasan beranda dashboard.
CREATE OR REPLACE FUNCTION fn_tiket_terbaru(p_role text, p_u bigint)
RETURNS TABLE (id_pengaduan bigint, nomor_tiket varchar, judul varchar, status varchar, dibuat_pada timestamp) LANGUAGE sql AS $$
  SELECT * FROM (
    SELECT p.id_pengaduan,p.nomor_tiket,p.judul,p.status,d.dibuat_pada FROM disposisi d
      JOIN pengaduan p ON p.id_pengaduan=d.id_pengaduan JOIN jenis_pengaduan j ON j.id_jenis=p.id_jenis
      WHERE p_role='pihak_terkait' AND d.id_pihak_terkait=p_u AND fn_boleh_jenis(p_u,j.nama)
    UNION ALL
    SELECT p.id_pengaduan,p.nomor_tiket,p.judul,p.status,p.dibuat_pada FROM pengaduan p
      WHERE p_role='admin' OR (p_role='mahasiswa' AND p.id_mahasiswa=p_u)
  ) x ORDER BY x.dibuat_pada DESC LIMIT 5 $$;

-- Mengambil timestamp dibuat_pada untuk semua aduan berstatus 'Baru' (untuk indikator antrean verifikasi).
CREATE OR REPLACE FUNCTION fn_tanggal_baru() RETURNS SETOF timestamp LANGUAGE sql AS $$
  SELECT dibuat_pada FROM pengaduan WHERE status='Baru' $$;

-- ============================================================================
-- NOTIFIKASI (notifikasi.php)
-- ============================================================================

-- Mengambil daftar notifikasi milik pengguna (p_u) dengan dukungan filter belum dibaca (p_belum)
-- serta paginasi (LIMIT p_lim OFFSET p_off).
CREATE OR REPLACE FUNCTION fn_notif(p_u bigint, p_belum boolean, p_lim int, p_off int) RETURNS SETOF notifikasi LANGUAGE sql AS $$
  SELECT * FROM notifikasi WHERE id_users=p_u AND (NOT p_belum OR dibaca_pada IS NULL)
  ORDER BY dibuat_pada DESC, id_notifikasi DESC LIMIT p_lim OFFSET p_off $$;

-- Menghitung total notifikasi milik pengguna (p_u), seluruhnya atau yang belum dibaca saja (p_belum = TRUE).
CREATE OR REPLACE FUNCTION fn_notif_jumlah(p_u bigint, p_belum boolean) RETURNS bigint LANGUAGE sql AS $$
  SELECT COUNT(*) FROM notifikasi WHERE id_users=p_u AND (NOT p_belum OR dibaca_pada IS NULL) $$;

-- ============================================================================
-- PENCARIAN & DAFTAR OPERASIONAL (ADMIN, PIHAK TERKAIT, MAHASISWA)
-- ============================================================================

-- Mencari dan menyaring daftar pengaduan (admin/daftar-aduan.php) berdasarkan kata kunci tiket/judul (p_q),
-- status (p_status), jenis (p_jenis), dan prioritas (p_prio) dengan paginasi.
-- Identitas pelapor otomatis disamarkan (NULL) jika pengaduan bertanda rahasia = TRUE.
CREATE OR REPLACE FUNCTION fn_cari_aduan(p_q text, p_status text, p_jenis int, p_prio text, p_lim int DEFAULT NULL, p_off int DEFAULT 0)
RETURNS TABLE (id_pengaduan bigint, nomor_tiket varchar, judul varchar, status varchar, prioritas varchar, rahasia boolean, dibuat_pada timestamp, jenis varchar, pelapor varchar) LANGUAGE sql AS $$
  SELECT p.id_pengaduan,p.nomor_tiket,p.judul,p.status,p.prioritas,p.rahasia,p.dibuat_pada,j.nama,CASE WHEN p.rahasia THEN NULL ELSE u.nama END
  FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis=p.id_jenis JOIN users u ON u.id_users=p.id_mahasiswa
  WHERE (p_q IS NULL OR p.nomor_tiket ILIKE p_q OR p.judul ILIKE p_q) AND (p_status IS NULL OR p.status=p_status)
    AND (p_jenis IS NULL OR p.id_jenis=p_jenis) AND (p_prio IS NULL OR p.prioritas=p_prio)
  ORDER BY p.dibuat_pada DESC, p.id_pengaduan DESC LIMIT p_lim OFFSET p_off $$;

-- Mencari dan menyaring daftar pengguna (admin/pengguna.php) berdasarkan kata kunci username/nama (p_q),
-- peran (p_role), dan status aktif (p_aktif), sekaligus menggabungkan keterangan prodi/unit/jabatan.
CREATE OR REPLACE FUNCTION fn_cari_pengguna(p_q text, p_role text, p_aktif boolean, p_lim int DEFAULT NULL, p_off int DEFAULT 0)
RETURNS TABLE (id_users bigint, username varchar, nama varchar, aktif boolean, role varchar, ket text, no_hp varchar) LANGUAGE sql AS $$
  SELECT u.id_users,u.username,u.nama,u.aktif,r.kode,
    CASE r.kode WHEN 'mahasiswa' THEN pr.nama || ' ' || m.angkatan::text WHEN 'pihak_terkait' THEN un.nama::text ELSE a.jabatan::text END,
    COALESCE(m.no_hp,pt.no_hp,a.no_hp)
  FROM users u JOIN roles r ON r.id_role=u.id_role
  LEFT JOIN mahasiswa m ON m.id_users=u.id_users LEFT JOIN prodi pr ON pr.id_prodi=m.id_prodi
  LEFT JOIN pihak_terkait pt ON pt.id_users=u.id_users LEFT JOIN unit un ON un.id_unit=pt.id_unit
  LEFT JOIN admin a ON a.id_users=u.id_users
  WHERE (p_q IS NULL OR u.username ILIKE p_q OR u.nama ILIKE p_q) AND (p_role IS NULL OR r.kode=p_role) AND (p_aktif IS NULL OR u.aktif=p_aktif)
  ORDER BY u.dibuat_pada DESC, u.id_users DESC LIMIT p_lim OFFSET p_off $$;

-- Mengambil riwayat hingga 100 aduan yang pernah didisposisikan ke pihak terkait (p_u)
-- beserta penanda apakah disposisi tersebut masih aktif sebagai penugasan terakhir (pihak-terkait/diteruskan.php).
CREATE OR REPLACE FUNCTION fn_diteruskan(p_u bigint)
RETURNS TABLE (id_pengaduan bigint, nomor_tiket varchar, judul varchar, status varchar, jenis varchar, prioritas varchar, diteruskan_pada timestamp, sejak timestamp, aktif boolean) LANGUAGE sql AS $$
SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, j.nama AS jenis,
                d.prioritas, d.dibuat_pada AS diteruskan_pada,
                (SELECT MAX(r.dibuat_pada) FROM riwayat_status r
                  WHERE r.id_pengaduan = p.id_pengaduan AND r.status IN ('Diproses', 'Diproses ulang')) AS sejak,
                (d.id_disposisi = (SELECT MAX(d2.id_disposisi) FROM disposisi d2 WHERE d2.id_pengaduan = p.id_pengaduan)) AS aktif
         FROM disposisi d
         JOIN pengaduan p ON p.id_pengaduan = d.id_pengaduan
         JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
         WHERE d.id_pihak_terkait = p_u AND fn_boleh_jenis(p_u, j.nama)
         ORDER BY d.dibuat_pada DESC, d.id_disposisi DESC
         LIMIT 100;
$$;

-- Mengambil antrean kerja aktif untuk pihak terkait (p_u) pada halaman tindak lanjut,
-- diurutkan berdasarkan prioritas tertinggi (tinggi -> sedang -> rendah) lalu waktu paling lama menunggu.
CREATE OR REPLACE FUNCTION fn_antrean_kerja(p_u bigint)
RETURNS TABLE (id_pengaduan bigint, nomor_tiket varchar, judul varchar, status varchar, jenis varchar, prioritas varchar, menunggu_jawaban boolean, sejak timestamp) LANGUAGE sql AS $$
SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, j.nama AS jenis, d.prioritas,
                    EXISTS (SELECT 1 FROM klarifikasi k WHERE k.id_pengaduan = p.id_pengaduan AND k.tahap = 'penanganan' AND k.jawaban IS NULL) AS menunggu_jawaban,
                    (SELECT MAX(r.dibuat_pada) FROM riwayat_status r
                      WHERE r.id_pengaduan = p.id_pengaduan AND r.status IN ('Diproses', 'Diproses ulang')) AS sejak
             FROM pengaduan p
             JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
             JOIN disposisi d ON d.id_disposisi = (SELECT MAX(d2.id_disposisi) FROM disposisi d2 WHERE d2.id_pengaduan = p.id_pengaduan)
             WHERE p.status IN ('Diproses','Diproses ulang') AND d.id_pihak_terkait = p_u AND fn_boleh_jenis(p_u, j.nama)
             ORDER BY CASE d.prioritas WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END, sejak, p.id_pengaduan;
$$;

-- Mengambil daftar aduan yang siap diteruskan oleh Admin ('Terverifikasi' atau 'Diproses ulang'),
-- lengkap dengan penanda apakah aduan tersebut dikembalikan oleh pihak terkait (admin/meneruskan.php).
CREATE OR REPLACE FUNCTION fn_siap_diteruskan()
RETURNS TABLE (id_pengaduan bigint, nomor_tiket varchar, judul varchar, status varchar, dibuat_pada timestamp, jenis varchar, dikembalikan boolean) LANGUAGE sql AS $$
SELECT p.id_pengaduan, p.nomor_tiket, p.judul, p.status, p.dibuat_pada, j.nama AS jenis,
                COALESCE((SELECT r.catatan FROM riwayat_status r WHERE r.id_pengaduan = p.id_pengaduan
                          ORDER BY r.id_riwayat_status DESC LIMIT 1) LIKE 'Dikembalikan ke Admin%', FALSE) AS dikembalikan
         FROM pengaduan p JOIN jenis_pengaduan j ON j.id_jenis = p.id_jenis
         WHERE p.status IN ('Terverifikasi','Diproses ulang')
         ORDER BY p.dibuat_pada, p.id_pengaduan;
$$;

-- Mengambil daftar permintaan klarifikasi yang masih terbuka (belum dijawab) untuk mahasiswa (p_u)
-- pada halaman mahasiswa/klarifikasi.php.
CREATE OR REPLACE FUNCTION fn_klarifikasi_terbuka(p_u bigint)
RETURNS TABLE (id_klarifikasi bigint, tahap varchar, pertanyaan text, tenggat date, dibuat_pada timestamp, id_pengaduan bigint, nomor_tiket varchar, judul varchar) LANGUAGE sql AS $$
SELECT k.id_klarifikasi, k.tahap, k.pertanyaan, k.tenggat, k.dibuat_pada, p.id_pengaduan, p.nomor_tiket, p.judul
         FROM klarifikasi k JOIN pengaduan p ON p.id_pengaduan = k.id_pengaduan
         WHERE p.id_mahasiswa = p_u AND k.jawaban IS NULL AND (k.tahap = 'verifikasi' OR p.status IN ('Diproses','Diproses ulang'))
         ORDER BY k.dibuat_pada;
$$;

-- Mengambil daftar pihak terkait aktif untuk dropdown form disposisi (admin/teruskan.php).
-- Pihak dari unit yang sesuai jenis aduan (p_unit) diurutkan paling atas; khusus kasus PPKPT disaring ke p_satgas.
CREATE OR REPLACE FUNCTION fn_daftar_pihak(p_unit int, p_satgas varchar)
RETURNS TABLE (id_users bigint, nama varchar, unit varchar, sesuai boolean) LANGUAGE sql AS $$
  SELECT pt.id_users,u.nama,un.nama,(pt.id_unit=p_unit) AS sesuai FROM pihak_terkait pt
  JOIN users u ON u.id_users=pt.id_users JOIN unit un ON un.id_unit=pt.id_unit
  WHERE u.aktif AND (p_satgas IS NULL OR un.nama=p_satgas) ORDER BY 4 DESC, un.nama, u.nama $$;