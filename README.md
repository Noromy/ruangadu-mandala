# RuangAdu Mandala

> *Ruang aman untuk bersuara.*

**RuangAdu Mandala** adalah sistem pengaduan mahasiswa berbasis web yang dibangun menggunakan **PHP Native dengan arsitektur MVC murni** dan database **PostgreSQL**. Setiap laporan mendapatkan nomor tiket otomatis dan dapat dipantau tahap penanganannya hingga selesai.

## Fitur Utama

- **Mahasiswa:** mengajukan pengaduan (dengan lampiran bukti opsional), mengaktifkan **Mode Rahasia** khusus kategori PPKPT, memantau status tiket, menjawab klarifikasi tambahan, mengonfirmasi tanggapan, memberi rating kepuasan (1-5), dan mengajukan banding.
- **Admin:** memverifikasi pengaduan masuk (terima, minta klarifikasi, atau tolak beserta alasan), meneruskan atau mengalihkan disposisi ke pihak terkait dengan prioritas dan instruksi, meninjau banding, menutup tiket, serta mengelola akun pengguna.
- **Pihak Terkait:** melihat daftar aduan yang didisposisikan, meminta klarifikasi tambahan, mengirim tanggapan beserta bukti, menandai *Selesai ditangani*, atau mengembalikan aduan ke Admin.
- **Banding Ulang:** mahasiswa dapat mengajukan banding kembali apabila banding sebelumnya **diterima** dan penanganan ulang sudah berstatus *Selesai ditangani*. Banding yang **ditolak** bersifat final.
- **Privasi PPKPT:** identitas pelapor pada aduan rahasia dikosongkan langsung di query SQL dan hanya dapat dibuka oleh anggota Satgas PPKPT yang sedang bertugas pada tiket tersebut.
- **Notifikasi & SLA:** notifikasi dalam aplikasi untuk setiap perubahan status, dengan target batas waktu verifikasi **3 hari kerja** dan tindak lanjut **7 hari kerja**.

## Teknologi

- **Backend:** PHP 8+ Native (MVC murni - `Controllers`, `Helpers`, dan `Views` bebas query SQL; seluruh akses database terpusat di `app/Models/`)
- **Database:** PostgreSQL (relasi *Shared Primary Key* supertype-subtype, `CHECK` constraints, fungsi SQL, dan 2 trigger otomatis)
- **Server:** Apache dengan `mod_rewrite` (XAMPP / Laragon)
- **Frontend:** HTML, CSS, JavaScript native

## Struktur Folder

```text
ruangadu-mandalafin/
├── app/
│   ├── Controllers/   # Pengendali alur request (6 file, 0 query SQL)
│   ├── Core/          # Pondasi MVC (Database Singleton, Controller, Auth, Transaksi)
│   ├── Helpers/       # Fungsi bantu murni: sesi, CSRF, format, unggah file
│   ├── Models/        # Seluruh query PostgreSQL (9 class Model)
│   └── Views/         # Tampilan HTML per peran & layout bersama
├── config/            # Pengaturan aplikasi (app.php) dan koneksi PDO (database.php)
├── database/          # Skema SQL, fungsi/trigger, migrasi, seeder, dan import CSV
├── docs/              # Panduan merek (brand-guidelines.md)
├── public/            # Front Controller (index.php), .htaccess, dan aset CSS/JS/gambar
└── storage/           # Lokasi penyimpanan bukti unggahan (dikunci .htaccess)
```

## Cara Instalasi Lokal

1. **Clone atau ekstrak proyek** ke dalam folder `htdocs` (XAMPP) atau `www` (Laragon), misalnya `ruangadu-mandalafin/`.
2. **Aktifkan ekstensi PHP** `pdo_pgsql` dan `pgsql` di `php.ini`, serta pastikan modul Apache `mod_rewrite` aktif.
3. **Siapkan file environment:**
   Salin `.env.example` menjadi `.env`, lalu sesuaikan kredensial PostgreSQL lokalmu:
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_NAME=nama_database_kamu
   DB_USER=postgres
   DB_PASS=password_database_kamu
   ```
4. **Buat database PostgreSQL** (misalnya lewat pgAdmin atau `psql`), lalu jalankan skema dan trigger secara berurutan:
   ```bash
   psql -U postgres -d nama_database_kamu -f database/schema.sql
   psql -U postgres -d nama_database_kamu -f database/function-trigger.sql
   ```
   *(Jika memperbarui database dari skema lama sebelum fitur banding ulang, jalankan juga `database/migrasi-banding-ulang.sql`.)*
5. **Isi data master & akun contoh:**
   ```bash
   php database/seed.php
   ```
6. **Buka di browser:**
   `http://localhost/ruangadu-mandalafin/`

## Akun Demo (Hasil `seed.php`)

| Peran | Username | Password |
|---|---|---|
| Mahasiswa | `mahasiswa1` | `password123` |
| Admin | `admin1` | `password123` |
| Pihak Terkait | `unit1` | `password123` |

## Keamanan & Catatan Repositori

- Folder `config/`, `database/`, dan `storage/` dikunci dengan `Require all denied` via `.htaccess`.
- File sensitif seperti `.env`, `database/hasil-import-*.csv`, log (`*.log`, `*.phplog`), dan file unggahan di `storage/bukti/*` diabaikan melalui `.gitignore`.
- `BASE_URL` dideteksi otomatis di `config/app.php` mengikuti nama folder proyek.

## Dokumentasi Tambahan

- `Alur.md` - ringkasan alur proses pengaduan
- `Dokumentasi.md` - catatan teknis proyek
- `docs/brand-guidelines.md` - panduan warna, tipografi, dan gaya visual
