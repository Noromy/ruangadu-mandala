# Dokumentasi: RuangAdu Mandala

Aplikasi web pengaduan mahasiswa untuk Institut Teknologi dan Sains Mandala. Mahasiswa mengirim laporan, Admin memverifikasi dan meneruskannya ke unit yang berwenang (pihak terkait), lalu mahasiswa menilai hasilnya atau mengajukan banding. Setiap laporan punya nomor tiket yang bisa dicek publik.

Dokumen ini disusun dari kode sumber. Alur status, urutan proses, dan tabel notifikasi ada di **[Alur.md](Alur.md)**.

## Daftar isi

1. [Teknologi dan persyaratan](#1-teknologi-dan-persyaratan)
2. [Struktur folder](#2-struktur-folder)
3. [Instalasi](#3-instalasi)
4. [Konfigurasi](#4-konfigurasi)
5. [Peran dan hak akses](#5-peran-dan-hak-akses)
6. [Daftar halaman](#6-daftar-halaman)
7. [Basis data](#7-basis-data)
8. [Modul bersama (`includes/`)](#8-modul-bersama-includes)
9. [Keamanan](#9-keamanan)
10. [Skrip terminal](#10-skrip-terminal)
11. [Pemecahan masalah](#11-pemecahan-masalah)
12. [Catatan upgrade](#12-catatan-upgrade)

---

## 1. Teknologi dan persyaratan

| Komponen | Keterangan |
|---|---|
| Bahasa | PHP murni, tanpa framework dan tanpa Composer |
| Versi PHP | **8.1 atau lebih baru** (memakai tipe kembalian `never`, `match`, `str_contains`) |
| Ekstensi PHP | `pdo_pgsql`, `mbstring`, `fileinfo` (pembaca tipe berkas), `session` |
| Database | PostgreSQL. Dipakai `ON CONFLICT`, indeks parsial, `ADD COLUMN IF NOT EXISTS` (minimal 9.6, disarankan 12 atau lebih baru) |
| Front-end | HTML, CSS (`assets/css/style.css`), JavaScript tanpa pustaka (`assets/js/app.js`), font Plus Jakarta Sans dari Google Fonts |
| Web server | Apache 2.4 (folder sensitif dilindungi `.htaccess`) atau `php -S` untuk pengembangan |

Pengaturan `php.ini` yang perlu diperhatikan: `upload_max_filesize` minimal 5 MB dan `post_max_size` minimal 25 MB (sampai 5 berkas masing-masing 5 MB dalam satu kiriman).

## 2. Struktur folder

```
landing-pengaduan/
├── index.php                 Landing page publik
├── cek-status.php            Cek status tiket (publik, tanpa login)
├── login.php, logout.php     Masuk dan keluar
├── ganti-password.php        Ganti password (semua peran)
├── notifikasi.php            Daftar notifikasi (semua peran)
├── bukti.php                 Penyaji berkas bukti dengan pemeriksaan hak akses
├── config/
│   ├── app.php               BASE_URL, zona waktu, flag DEBUG
│   └── database.php          Membaca .env, membuat koneksi PDO ($db)
├── includes/                 Logika bersama dan kerangka tampilan (lihat bagian 8)
├── mahasiswa/                Halaman peran Mahasiswa
├── admin/                    Halaman peran Admin
├── pihak-terkait/            Halaman peran Pihak terkait
├── database/                 Skema, migrasi, seed, dan skrip impor
├── storage/bukti/            Berkas unggahan (nama acak, tidak bisa diakses langsung)
├── assets/                   CSS, JS, gambar
└── docs/                     Panduan tampilan: brand-guidelines.md
```

Setiap folder `config/`, `includes/`, `database/`, dan `storage/` berisi `.htaccess` berisi `Require all denied`.

## 3. Instalasi

### 3.1 Siapkan database

```bash
createdb -U postgres pengaduan_mahasiswa
psql -U postgres -d pengaduan_mahasiswa -f database/schema.sql
psql -U postgres -d pengaduan_mahasiswa -f database/function-trigger.sql
```

`schema.sql` sudah memuat seluruh tabel terbaru, termasuk notifikasi, lampiran tanggapan, klarifikasi dua tahap, kolom `puas_pada`, dan `harus_ganti_password`. Database lama cukup menjalankan ulang berkas yang sama.

`function-trigger.sql` hanya memuat fungsi dan trigger yang berisi logika (2 trigger beserta fungsinya, penyaringan, join dan agregasi, penghitungan jumlah). Query sederhana ditulis langsung di PHP. Di database lama, berkas ini juga menghapus fungsi pembungkus bernomor (`fn_aduan_3`, `fn_mahas_tiket_5`, dan sejenisnya) yang sudah tidak dipakai.

### 3.2 Buat berkas `.env` di akar proyek

```
DB_HOST=localhost
DB_PORT=5432
DB_NAME=pengaduan_mahasiswa
DB_USER=postgres
DB_PASS=isi_password_anda
```

### 3.3 Isi data awal

```bash
php database/seed.php
```

Skrip ini mengisi 2 fakultas dan 7 program studi, lalu membuat tiga akun contoh dengan password `password123`:

| Username | Peran |
|---|---|
| `mahasiswa1` | Mahasiswa |
| `admin1` | Admin |
| `unit1` | Pihak terkait (Bagian Akademik) |

Akun seed **tidak** dipaksa mengganti password. Hapus atau ganti password-nya sebelum aplikasi dipakai sungguhan.

Data unit kerja dan lima jenis pengaduan sudah dibuat oleh `schema.sql`:

| Jenis pengaduan | Unit penanganan | Boleh rahasia |
|---|---|---|
| Akademik | Bagian Akademik | Tidak |
| Keuangan | Bagian Keuangan | Tidak |
| Kemahasiswaan | Bagian Kemahasiswaan | Tidak |
| PPKPT | Satgas PPKPT | **Ya** |
| Sarana dan Prasarana | Bagian Sarana dan Prasarana | Tidak |

### 3.4 Jalankan

Pengembangan:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000`. Pada Apache/XAMPP, taruh folder di `htdocs`. `BASE_URL` dideteksi otomatis dari lokasi folder terhadap document root. Untuk memaksa nilai tertentu, set environment variable `BASE_URL`.

> **Peringatan:** `php -S` tidak membaca `.htaccess`, jadi folder sensitif dan `.env` bisa dibuka lewat URL. Pakai hanya untuk pengembangan lokal.

### 3.5 Menambah pengguna

- Lewat antarmuka: login sebagai Admin, menu **Kelola pengguna**.
- Massal: skrip impor CSV (bagian 10).

## 4. Konfigurasi

### 4.1 Konstanta yang bisa disesuaikan

| Konstanta | Nilai | Lokasi | Fungsi |
|---|---|---|---|
| `DEBUG` | `false` | `config/app.php` | `true` menampilkan pesan galat teknis di halaman. Wajib `false` saat dipakai sungguhan |
| `BASE_URL` | otomatis | `config/app.php` | Awalan URL proyek |
| `SLA_VERIFIKASI_HARI` | 3 | `includes/aduan.php` | Batas verifikasi (hari kerja) |
| `SLA_TINDAK_LANJUT_HARI` | 7 | `includes/aduan.php` | Batas tindak lanjut (hari kerja) |
| `BATAS_RESPONS_HARI` | 14 | `includes/aduan.php` | Waktu pelapor merespons setelah selesai atau ditolak sebelum tiket boleh ditutup Admin, dan batas banding atas aduan ditolak |
| `JENIS_PPKPT`, `UNIT_PPKPT` | `PPKPT`, `Satgas PPKPT` | `includes/aduan.php` | Nama jenis dan unit khusus. **Harus sama persis** dengan isi tabel |
| `MAKS_FILE`, `MAKS_UKURAN`, `TIPE_OK` | 5, 5 MB, JPG/PNG/PDF | `includes/unggah.php` | Aturan unggah bukti |
| `NOTIF_PER_HALAMAN`, `NOTIF_SIMPAN_HARI` | 20, 90 | `includes/notifikasi.php` | Paging dan masa simpan notifikasi yang sudah dibaca |
| `PER_HALAMAN` | 15 | `admin/daftar-aduan.php` | Baris per halaman daftar aduan |
| `USER_PER_HALAMAN` | 15 | `admin/pengguna.php` | Baris per halaman daftar pengguna |
| `MAKS_SEKALI` | 50 | `admin/penutupan.php` | Jumlah tiket maksimal sekali tutup |

Teks landing page (kategori, alur, FAQ) diedit di `includes/data.php`. Identitas aplikasi (nama, kontak, jam layanan) ada di `includes/helpers.php` pada variabel `$app`. Hari libur nasional belum diperhitungkan dalam hitungan hari kerja.

### 4.2 Batas isian

| Isian | Batas |
|---|---|
| Judul aduan | 10 sampai 100 karakter |
| Kronologi | minimal 30 karakter |
| Bukti aduan atau tanggapan | maksimal 5 berkas, 5 MB per berkas, JPG, PNG, PDF |
| Pertanyaan klarifikasi Admin | 10 sampai 1000 karakter, tenggat opsional (tidak boleh lampau) |
| Pertanyaan klarifikasi petugas | 10 sampai 1000 karakter |
| Jawaban klarifikasi | 10 sampai 2000 karakter |
| Bukti klarifikasi | Opsional, maksimal 5 file, 5 MB per file, JPG/PNG/PDF (aturan sama dengan bukti aduan) |
| Alasan penolakan, pengembalian, putusan banding | 10 sampai 500 karakter |
| Instruksi disposisi | maksimal 1000 karakter |
| Tanggapan pihak terkait | 20 sampai 2000 karakter |
| Alasan banding | 20 sampai 1000 karakter |
| Rating | 1 sampai 5, umpan balik maksimal 1000 karakter |
| Catatan penutupan | maksimal 300 karakter |
| Password | 8 sampai 72 karakter, mengandung huruf dan angka, tidak sama dengan username atau password lama |

## 5. Peran dan hak akses

Ada tiga peran (tabel `roles`): `mahasiswa`, `admin`, `pihak_terkait`. Satu akun memiliki satu peran. Akses halaman dijaga oleh `wajib_role()` di awal setiap file.

| Kemampuan | Mahasiswa | Admin | Pihak terkait | Publik |
|---|:-:|:-:|:-:|:-:|
| Cek status tiket (hanya status dan tahap) | ✓ | ✓ | ✓ | ✓ |
| Mengajukan aduan, menjawab klarifikasi, konfirmasi puas, rating, banding | ✓ | | | |
| Melihat semua aduan | hanya milik sendiri | ✓ | hanya yang ditugaskan | |
| Verifikasi, meneruskan, mengalihkan, memutus banding, menutup tiket | | ✓ | | |
| Kelola pengguna | | ✓ | | |
| Menanggapi, bertanya ke pelapor, menandai selesai, mengembalikan ke Admin | | | ✓ (yang ditugasi) | |
| Melihat identitas pelapor aduan rahasia | pemilik | tidak pernah | hanya anggota Satgas PPKPT yang sedang ditugasi | tidak |

Aduan jenis PPKPT hanya bisa dibuka oleh Admin dan anggota Satgas PPKPT. Pihak terkait unit lain mendapat 404.

## 6. Daftar halaman

### Publik dan bersama

| File | Fungsi |
|---|---|
| `index.php` | Landing page: kategori, alur, privasi, FAQ |
| `cek-status.php?tiket=` | Menampilkan status dan riwayat tahap satu tiket, tanpa judul dan identitas |
| `login.php` | Masuk dengan NIM atau username. Mendukung `?next=` ke halaman tujuan |
| `logout.php` | Keluar (hanya via POST dengan token CSRF) |
| `ganti-password.php` | Ganti password. Akun bertanda `harus_ganti_password` diarahkan ke sini dan tidak bisa membuka halaman lain |
| `notifikasi.php` | Daftar notifikasi, tandai dibaca, filter belum dibaca |
| `bukti.php?id=` atau `?t=1&id=` | Menyajikan berkas bukti aduan atau bukti tanggapan setelah cek hak akses |

### Mahasiswa (`mahasiswa/`)

| File | Fungsi |
|---|---|
| `dashboard.php` | Ringkasan angka dan laporan terbaru |
| `ajukan.php` | Form aduan: jenis, judul, tanggal kejadian, kronologi, bukti, opsi rahasia |
| `status.php` | Daftar semua aduan milik sendiri |
| `tiket.php?id=` | Detail satu aduan: klarifikasi, tanggapan, konfirmasi puas, rating, banding, riwayat |
| `klarifikasi.php` | Menjawab pertanyaan dari Admin atau petugas, dengan bukti lanjutan (opsional) |
| `tanggapan.php` | Daftar aduan yang sudah ditanggapi |
| `rating.php` | Aduan yang menunggu penilaian dan yang sudah dinilai |

### Admin (`admin/`)

| File | Fungsi |
|---|---|
| `dashboard.php` | Ringkasan angka |
| `daftar-aduan.php` | Semua aduan dengan pencarian, filter status, jenis, prioritas, dan paging |
| `aduan.php?id=` | Detail aduan (baca saja) dengan tombol ke tindakan yang sesuai status |
| `verifikasi.php` | Antrean aduan Baru dan daftar yang menunggu jawaban klarifikasi |
| `verifikasi-aduan.php?id=` | Keputusan: terima, tolak, atau minta klarifikasi |
| `meneruskan.php` | Antrean siap diteruskan, daftar yang bisa dialihkan, 10 disposisi terakhir |
| `teruskan.php?id=` | Membuat disposisi: pilih petugas, prioritas, instruksi |
| `banding.php` | Antrean banding yang menunggu putusan |
| `tinjau-banding.php?id=` | Memutus banding: terima atau tolak |
| `penutupan.php` | Menutup tiket (massal) menjadi arsip dengan status Selesai |
| `pengguna.php` | Daftar pengguna: cari, aktifkan atau nonaktifkan, reset password, hapus |
| `pengguna-form.php` | Tambah atau edit pengguna |

### Pihak terkait (`pihak-terkait/`)

| File | Fungsi |
|---|---|
| `dashboard.php` | Ringkasan angka |
| `diteruskan.php` | Semua aduan yang pernah ditugaskan (maks. 100 terakhir) |
| `tindak-lanjut.php` | Tanpa `?id=`: antrean kerja. Dengan `?id=`: halaman kerja satu aduan |

## 7. Basis data

Skema lengkap: `database/schema.sql`. Sebagian besar tabel memakai kunci primer `BIGSERIAL`.

### 7.1 Tabel

| Kelompok | Tabel | Isi |
|---|---|---|
| Akun | `roles` | 1 = mahasiswa, 2 = admin, 3 = pihak_terkait. **Jangan diubah**, karena `CHECK` pada subtipe merujuk angka ini |
| | `users` | Akun login: `username` (NIM untuk mahasiswa), `password_hash`, `aktif`, `harus_ganti_password` |
| | `mahasiswa`, `pihak_terkait`, `admin` | Profil per peran. PK sekaligus FK ke `users` (hubungan 1:1) |
| Akademik | `fakultas`, `prodi`, `unit` | Data master |
| Aduan | `jenis_pengaduan` | Jenis, unit penangan, dan `boleh_rahasia` |
| | `pengaduan` | Aduan: `nomor_tiket`, `status`, `prioritas`, `rahasia`, `puas_pada` |
| | `bukti` | Lampiran dari pelapor |
| | `riwayat_status` | Setiap perubahan status beserta catatan dan pelakunya |
| | `disposisi` | Penugasan Admin ke pihak terkait. **Baris terbaru = penugasan yang berlaku** |
| | `klarifikasi` | Tanya jawab. `tahap` = `verifikasi` (Admin) atau `penanganan` (petugas) |
| | `tanggapan`, `bukti_tanggapan` | Jawaban resmi pihak terkait dan lampirannya |
| | `bukti_klarifikasi` | Lampiran bukti lanjutan yang diunggah pelapor bersama jawaban klarifikasi |
| | `rating`, `banding` | Masing-masing paling banyak satu baris per aduan (`UNIQUE`) |
| Notifikasi | `notifikasi` | Satu baris per penerima |

### 7.2 Keputusan desain penting

- **Subtipe dengan FK komposit** `(id_users, id_role)`: database sendiri menolak profil mahasiswa untuk akun admin, dan sebaliknya.
- **Denormalisasi disengaja:** `pengaduan.status` dan `pengaduan.prioritas` adalah salinan nilai terakhir, supaya query cepat. Setiap perubahan status menulis `pengaduan` dan `riwayat_status` dalam satu transaksi.
- **Nomor tiket** berformat `AD-<tahun>-<id 4 digit>`. Saat insert dipakai nilai sementara `TMP-...`, lalu diganti setelah `id_pengaduan` diketahui, dalam transaksi yang sama.
- **Penghapusan:** akun yang sudah punya riwayat tidak bisa dihapus (ditolak oleh foreign key), gunakan nonaktifkan. Aduan yang dihapus menghapus lampiran, riwayat, disposisi, klarifikasi, tanggapan, rating, banding, dan notifikasinya (`ON DELETE CASCADE`).

## 8. Modul bersama (`includes/`)

| File | Isi utama |
|---|---|
| `auth.php` | Sesi aman, `login()`, `logout()`, CSRF (`csrf_token`, `csrf_valid`), `wajib_login()`, `wajib_role()`, `tujuan_aman()` (cegah open redirect), `flash_set/get`, `url()`, `redirect()`, peta `DASHBOARD` dan `NAMA_ROLE` |
| `aduan.php` | Konstanta status dan SLA, `ambil_aduan()` (menyaring identitas di SQL), `ambil_bukti/riwayat/tanggapan/klarifikasi/rating/banding`, `petugas_aktif()`, `boleh_lihat_identitas()`, `adalah_satgas_ppkpt()`, `sql_saring_ppkpt()`, `catat_riwayat()`, `hari_kerja()`, `sla_badge()`, `tanggapan_sejak_penugasan()` |
| `notifikasi.php` | `NOTIF_PERISTIWA` (daftar peristiwa), `notif_peristiwa()`, `notif_aman()` (SAVEPOINT), ringkasan SLA harian, pembaca dan penanda dibaca |
| `statistik.php` | Kartu angka dashboard per peran dan daftar tiket terbaru |
| `unggah.php` | `periksa_unggahan()` (tipe dibaca dari isi berkas), `simpan_unggahan()` (nama acak) |
| `menu.php` | Menu sidebar per peran dan lencana jumlah "perlu tindakan" |
| `helpers.php` | `e()` (escape HTML), kumpulan ikon SVG, `kelas_status()`, `logo_mark()`, `normalisasi_wa()`, `profil_ringkas()`, identitas `$app` |
| `data.php` | Isi teks landing page |
| `header.php`, `footer.php` | Kerangka halaman publik |
| `dash_header.php`, `dash_footer.php`, `dash_home.php` | Kerangka dashboard (sidebar, topbar, lonceng) dan isi beranda dashboard |
| `aduan_detail.php`, `klarifikasi_riwayat.php`, `tanggapan_daftar.php` | Potongan tampilan yang dipakai ulang |

Pola yang dipakai di seluruh halaman: cek peran, proses POST (validasi, transaksi, redirect), baca data, render. Pesan sukses disimpan sebagai *flash* di sesi lalu ditampilkan sekali setelah redirect.

## 9. Keamanan

| Aspek | Penerapan |
|---|---|
| Password | `password_hash` (bcrypt), panjang 8 sampai 72, wajib huruf dan angka. Password awal acak berformat kata + 4 angka, akun baru dan hasil reset wajib menggantinya saat login pertama |
| Sesi | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` otomatis di HTTPS, `use_strict_mode`, id sesi diganti setelah login dan setelah ganti password |
| CSRF | Token di setiap form POST, dibandingkan dengan `hash_equals`, token diperbarui saat login |
| SQL injection | Seluruh query memakai prepared statement asli (`ATTR_EMULATE_PREPARES = false`). Fragmen SQL yang digabung hanya berasal dari konstanta kode |
| XSS | Semua keluaran dibungkus `e()` |
| Open redirect | Parameter `next` dan tautan notifikasi harus lolos `tujuan_aman()` (hanya halaman `.php` di dalam aplikasi) |
| Unggahan | Tipe dibaca dari isi berkas (`finfo`), ukuran dan jumlah dibatasi, nama berkas acak, folder `storage/` ditutup dan hanya dibuka lewat `bukti.php` |
| Akses bukti | `bukti.php` mengembalikan 404 (bukan 403) bila tidak berhak. Boleh: Admin, pemilik aduan, pihak terkait yang pernah ditugasi pada aduan itu |
| Kerahasiaan pelapor | Nama dan data pelapor aduan rahasia dikosongkan di SQL (`CASE WHEN p.rahasia ...`), sehingga tidak pernah sampai ke PHP atau HTML bagi yang tidak berhak. Isi notifikasi tidak memuat nama pelapor |
| Konkurensi | Perubahan status memakai transaksi dan `SELECT ... FOR UPDATE` pada baris aduan, jadi dua orang tidak bisa memproses tiket yang sama bersamaan |
| Pesan login | Pesan gagal spesifik: "Username/NIM tidak ditemukan.", "Password salah.", atau akun nonaktif (hanya bila password benar). Konsekuensinya, orang luar bisa mengecek apakah suatu NIM terdaftar |

**Pembatasan percobaan login tidak ada.** Fitur pembatasan login (tabel `login_gagal`) sudah dihapus dari kode dan skema. Login tidak membatasi jumlah percobaan. Bila dibutuhkan, pasang pembatasan di level server (misalnya `fail2ban`, `mod_evasive`, atau aturan WAF/CDN) pada `login.php`.

### Melindungi `.env` saat deployment

`.env` di akar proyek **tidak** dilindungi `.htaccess` mana pun. Pilih salah satu:

1. Pindahkan `.env` ke luar document root dan ubah jalur di `config/database.php`, atau
2. Tambahkan `.htaccess` di akar proyek (Apache):

```apache
<FilesMatch "^\.(env|git)">
    Require all denied
</FilesMatch>
```

Pada Nginx, `.htaccess` tidak berlaku. Tolak akses ke `config/`, `includes/`, `database/`, `storage/`, dan berkas yang diawali titik lewat blok `location`.

## 10. Skrip terminal

Semua skrip hanya bisa dijalankan dari terminal (menolak akses web). Dijalankan dari akar proyek.

| Skrip | Pemakaian |
|---|---|
| `database/seed.php` | `php database/seed.php`. Mengisi master fakultas dan prodi serta tiga akun contoh |
| `database/import-mahasiswa.php` | `php database/import-mahasiswa.php data.csv [--kering] [--password=ISI]`. Opsi `--master` menampilkan daftar fakultas dan prodi resmi |
| `database/import-staf.php` | `php database/import-staf.php staf.csv [--kering] [--password=ISI]` |

Format CSV mahasiswa: kolom wajib `nim`, `nama`, `prodi`. Opsional `fakultas`, `jenjang`, `angkatan`, `semester`, `no_hp`, `email`. Bila `angkatan` kosong dan NIM 8 digit, angkatan diambil dari dua digit pertama NIM. Nama fakultas dan prodi dicocokkan dengan data master (tidak membuat master baru) dan skrip memberi saran bila ada salah ketik. Contoh: `database/contoh-mahasiswa.csv`.

Format CSV staf: kolom wajib `username`, `nama`, `peran` (`pihak_terkait` atau `admin`). Untuk `pihak_terkait` kolom `unit` wajib dan harus sama persis dengan nama di tabel `unit`. Contoh: `database/contoh-staf.csv`.

Kedua skrip impor:

- memakai pemisah koma atau titik koma (terdeteksi otomatis) dan membuang BOM dari Excel,
- mode `--kering` mencoba semuanya lalu membatalkan,
- melewati NIM atau username yang sudah ada,
- menuliskan password awal setiap akun baru ke `database/hasil-import-*.csv` (izin 0600). **Bagikan dengan aman lalu hapus berkas itu.**

`--password=ISI` membuat semua akun baru memakai password yang sama dan hanya untuk uji coba.

## 11. Pemecahan masalah

| Gejala | Penyebab dan penanganan |
|---|---|
| "Layanan sedang bermasalah." | Koneksi database gagal. Periksa `.env` dan layanan PostgreSQL, lalu lihat `error_log` PHP |
| Halaman putih atau CSS tidak termuat | `BASE_URL` salah. Set environment variable `BASE_URL` secara manual |
| Unggahan gagal dengan kode error 1 atau 2 | Berkas melebihi `upload_max_filesize` atau `post_max_size` di `php.ini` |
| Form ajukan gagal tanpa alasan terlihat | Set `DEBUG` ke `true` sementara di `config/app.php` untuk melihat alasannya, lalu kembalikan ke `false` |
| "Kolom users.harus_ganti_password belum ada" | Database lama. Jalankan ulang `database/schema.sql` |
| Notifikasi tidak muncul | Tabel `notifikasi` belum ada. Jalankan ulang `database/schema.sql`. Kegagalan notifikasi sengaja tidak menggagalkan aksi utama dan hanya dicatat di log |
| Pihak terkait tidak melihat aduan PPKPT | Disengaja. Hanya akun di unit bernama persis `Satgas PPKPT` yang boleh |
| Admin tidak menemukan petugas di dropdown teruskan | Belum ada akun pihak terkait aktif. Aduan PPKPT hanya menampilkan anggota Satgas PPKPT |
| Pengguna yang dinonaktifkan masih bisa memakai aplikasi | Sesi yang sudah berjalan tidak diperiksa ulang terhadap status akun. Berlaku sampai sesinya berakhir |

## 12. Catatan upgrade

### Menghapus fitur pembatasan login dari database lama

Kode tidak lagi memakai tabel `login_gagal`. Pada database yang sudah memilikinya, hapus dengan:

```sql
DROP TABLE IF EXISTS login_gagal;
```

Instalasi baru dari `schema.sql` sudah tidak membuat tabel ini.

