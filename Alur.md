# Alur Sistem: RuangAdu Mandala

Dokumen ini menjelaskan bagaimana aduan bergerak dari dikirim sampai ditutup, apa yang bisa dilakukan tiap peran pada tiap tahap, dan apa yang tercatat atau dikirim sebagai notifikasi. Isinya disusun dari kode. Diagram memakai sintaks Mermaid (tampil otomatis di GitHub, VS Code dengan ekstensi Mermaid, dan mermaid.live).

Pelengkap: [Dokumentasi.md](Dokumentasi.md) (instalasi, struktur, keamanan).

## Daftar isi

1. [Gambaran besar](#1-gambaran-besar)
2. [Diagram status](#2-diagram-status)
3. [Tabel transisi status](#3-tabel-transisi-status)
4. [Alur per peran](#4-alur-per-peran)
5. [Klarifikasi: dua tahap](#5-klarifikasi-dua-tahap)
6. [Setelah selesai ditangani: puas, rating, banding](#6-setelah-selesai-ditangani-puas-rating-banding)
7. [Penutupan dan arsip](#7-penutupan-dan-arsip)
8. [Kerahasiaan aduan PPKPT](#8-kerahasiaan-aduan-ppkpt)
9. [Batas waktu layanan (SLA)](#9-batas-waktu-layanan-sla)
10. [Notifikasi](#10-notifikasi)
11. [Login, sesi, dan akses halaman](#11-login-sesi-dan-akses-halaman)
12. [Unggah dan akses bukti](#12-unggah-dan-akses-bukti)
13. [Aturan yang berlaku di semua alur](#13-aturan-yang-berlaku-di-semua-alur)
14. [Perilaku saat ini yang perlu diketahui](#14-perilaku-saat-ini-yang-perlu-diketahui)

---

## 1. Gambaran besar

Alur normal (jalur bahagia):

```mermaid
sequenceDiagram
    actor M as Mahasiswa
    actor A as Admin
    actor P as Pihak terkait

    M->>A: Ajukan aduan (status Baru, dapat nomor tiket)
    A->>A: Verifikasi, maksimal 3 hari kerja
    A->>P: Terima lalu teruskan (disposisi, prioritas, instruksi), status Diproses
    P->>M: Tanggapan, boleh dengan lampiran bukti
    P->>A: Tandai Selesai ditangani, maksimal 7 hari kerja
    M->>M: Konfirmasi puas, lalu beri rating (Menunggu penutupan)
    A->>A: Tutup dan arsipkan (status Selesai)
```

Jalur lain yang menyimpang dari alur normal: aduan ditolak, diminta klarifikasi, dikembalikan oleh pihak terkait, dialihkan ke petugas lain, atau dibanding. Semuanya ada di diagram status berikut.

## 2. Diagram status

Status mengikuti `CHECK` pada kolom `pengaduan.status`. Ada 11 status.

```mermaid
stateDiagram-v2
    direction LR

    state "Menunggu klarifikasi" as MK
    state "Selesai ditangani" as SD
    state "Diproses ulang" as DU
    state "Banding ditolak" as BT
    state "Menunggu penutupan" as MP

    [*] --> Baru: Mahasiswa mengajukan

    Baru --> Terverifikasi: Admin terima
    Baru --> Ditolak: Admin tolak dengan alasan
    Baru --> MK: Admin minta klarifikasi
    MK --> Baru: Pelapor menjawab semua pertanyaan
    MK --> Ditolak: Lewat tenggat dan tidak dijawab

    Terverifikasi --> Diproses: Admin teruskan

    Diproses --> Diproses: Admin alihkan ke petugas lain
    Diproses --> SD: Petugas tandai selesai
    Diproses --> Terverifikasi: Petugas kembalikan ke Admin

    DU --> Diproses: Admin teruskan lagi
    DU --> SD: Petugas tandai selesai
    DU --> Terverifikasi: Petugas kembalikan ke Admin

    SD --> MP: Pelapor beri rating setelah konfirmasi puas
    SD --> Banding: Pelapor belum puas
    SD --> Selesai: Admin tutup, lebih dari 14 hari tanpa respons

    Ditolak --> Banding: Pelapor banding dalam 14 hari

    Banding --> DU: Diterima, aduan pernah diteruskan
    Banding --> Terverifikasi: Diterima, aduan belum pernah diteruskan
    Banding --> BT: Ditolak

    BT --> MP: Pelapor beri rating
    BT --> Selesai: Admin tutup, lebih dari 14 hari tanpa respons

    MP --> Selesai: Admin tutup
    Selesai --> [*]
```

Catatan membaca diagram:

- **Konfirmasi puas** (`pengaduan.puas_pada` terisi) bukan perubahan status. Aduan tetap `Selesai ditangani`, tetapi form rating baru terbuka.
- **Ditolak** adalah status akhir bila pelapor tidak banding. Tidak ada transisi otomatis maupun manual dari Ditolak ke Selesai (lihat bagian 14).
- **Diproses ulang** hanya terjadi setelah banding diterima pada aduan yang sebelumnya sudah pernah ditangani petugas.

## 3. Tabel transisi status

Setiap perubahan status ditulis ke `riwayat_status` bersama catatannya, di dalam transaksi yang sama dengan perubahan `pengaduan.status`.

| # | Dari | Ke | Pelaku | Halaman | Syarat dan validasi | Catatan riwayat | Notifikasi (penerima) |
|---|---|---|---|---|---|---|---|
| 1 | (baru) | Baru | Mahasiswa | `mahasiswa/ajukan.php` | Judul 10 sampai 100, kronologi minimal 30, tanggal tidak di masa depan, mode rahasia hanya untuk jenis yang `boleh_rahasia` | (kosong) | `aduan_baru` (semua Admin aktif) |
| 2 | Baru | Terverifikasi | Admin | `admin/verifikasi-aduan.php` | Status masih Baru | (kosong) | `terverifikasi` (pelapor) |
| 3 | Baru | Ditolak | Admin | `admin/verifikasi-aduan.php` | Alasan 10 sampai 500 karakter, dibaca pelapor | isi alasan | `ditolak` (pelapor) |
| 4 | Baru | Menunggu klarifikasi | Admin | `admin/verifikasi-aduan.php` | Pertanyaan 10 sampai 1000, tenggat opsional | "Admin meminta klarifikasi tambahan." | `klarifikasi_diminta` (pelapor) |
| 5 | Menunggu klarifikasi | Baru | Mahasiswa | `mahasiswa/klarifikasi.php` | Semua pertanyaan tahap verifikasi sudah dijawab, jawaban 10 sampai 2000 | "Klarifikasi dijawab pelapor." | `klarifikasi_dijawab` (semua Admin) |
| 6 | Menunggu klarifikasi | Ditolak | Admin | `admin/verifikasi-aduan.php` | Hanya bila ada pertanyaan lewat tenggat dan belum dijawab. Satu-satunya pilihan yang tersedia | alasan (terisi awal: pelapor tidak menjawab sampai tenggat) | `ditolak` (pelapor) |
| 7 | Terverifikasi atau Diproses ulang | Diproses | Admin | `admin/teruskan.php` | Petugas aktif, valid, dan bila PPKPT harus anggota Satgas. Prioritas rendah, sedang, atau tinggi. Membuat baris `disposisi` | "Diteruskan ke `<nama>`" | `ditugasi` (petugas), `diproses` (pelapor) |
| 8 | Diproses | Diproses | Admin | `admin/teruskan.php` | Petugas baru harus berbeda dari petugas saat ini | "Dialihkan ke `<nama>`" | `ditugasi` (petugas baru), `dialihkan_dari` (petugas lama) |
| 9 | Diproses atau Diproses ulang | Selesai ditangani | Pihak terkait | `pihak-terkait/tindak-lanjut.php` | Pelaku adalah petugas aktif. Sudah ada minimal satu tanggapan **sejak penugasan terakhir** | "Tanggapan telah disampaikan." | `selesai_ditangani` (pelapor) |
| 10 | Diproses atau Diproses ulang | Terverifikasi | Pihak terkait | `pihak-terkait/tindak-lanjut.php` | Alasan 10 sampai 500 karakter | "Dikembalikan ke Admin oleh `<nama>`: `<alasan>`" | `dikembalikan` (semua Admin) |
| 11 | Selesai ditangani | Menunggu penutupan | Mahasiswa | `mahasiswa/tiket.php` | Sudah konfirmasi puas, belum pernah menilai, nilai 1 sampai 5 | "Pelapor memberi penilaian." | `rating_masuk` (semua Admin) |
| 12 | Selesai ditangani | Banding | Mahasiswa | `mahasiswa/tiket.php` | Belum konfirmasi puas, belum menilai, belum pernah banding, alasan 20 sampai 1000 | "Pelapor mengajukan banding." | `banding_diajukan` (semua Admin) |
| 13 | Ditolak | Banding | Mahasiswa | `mahasiswa/tiket.php` | Dalam 14 hari sejak status terakhir diperbarui, belum pernah banding | "Pelapor mengajukan banding." | `banding_diajukan` (semua Admin) |
| 14 | Banding | Diproses ulang | Admin | `admin/tinjau-banding.php` | Putusan terima, aduan sudah pernah diteruskan. Alasan putusan 10 sampai 500 | "Banding diterima." | `banding_diterima` (pelapor), `diproses_ulang` (petugas aktif) |
| 15 | Banding | Terverifikasi | Admin | `admin/tinjau-banding.php` | Putusan terima, aduan belum pernah diteruskan (ditolak saat verifikasi) | "Banding diterima." | `banding_diterima` (pelapor) |
| 16 | Banding | Banding ditolak | Admin | `admin/tinjau-banding.php` | Putusan tolak, alasan 10 sampai 500 | "Banding ditolak." | `banding_ditolak` (pelapor) |
| 17 | Banding ditolak | Menunggu penutupan | Mahasiswa | `mahasiswa/tiket.php` | Belum pernah menilai | "Pelapor memberi penilaian." | `rating_masuk` (semua Admin) |
| 18 | Menunggu penutupan | Selesai | Admin | `admin/penutupan.php` | Kapan saja | catatan penutupan, atau "Tiket ditutup dan diarsipkan." | `ditutup` (pelapor) |
| 19 | Selesai ditangani atau Banding ditolak | Selesai | Admin | `admin/penutupan.php` | Lebih dari 14 hari sejak pembaruan terakhir tanpa respons pelapor | sama seperti nomor 18 | `ditutup` (pelapor) |

Pelaku aksi tidak pernah diberi notifikasi atas aksinya sendiri.

## 4. Alur per peran

### 4.1 Mahasiswa

```mermaid
flowchart TD
    A["Login"] --> B["Ajukan pengaduan"]
    B --> C["Dapat nomor tiket AD-tahun-nomor"]
    C --> D["Pantau di Status pengaduan atau cek-status.php"]
    D --> E{"Ada pertanyaan klarifikasi?"}
    E -- Ya --> F["Jawab di Klarifikasi tambahan"]
    F --> D
    E -- Tidak --> G{"Status?"}
    G -- Ditolak --> H["Baca alasan, boleh banding dalam 14 hari"]
    G -- Selesai ditangani --> I["Baca tanggapan"]
    I --> J{"Puas?"}
    J -- Ya --> K["Konfirmasi puas lalu beri rating"]
    J -- Belum --> L["Ajukan banding, satu kali"]
    G -- Banding ditolak --> K
    K --> M["Menunggu penutupan oleh Admin"]
```

Menu: Ajukan pengaduan, Status pengaduan, Klarifikasi tambahan, Tanggapan, Rating dan umpan balik. Angka di samping menu menunjukkan jumlah yang perlu tindakan.

### 4.2 Admin

```mermaid
flowchart TD
    A["Verifikasi pengaduan: antrean status Baru"] --> B{"Keputusan"}
    B -- Terima --> C["Terverifikasi"]
    B -- Tolak --> D["Ditolak"]
    B -- Klarifikasi --> E["Menunggu klarifikasi"]
    E -- Pelapor menjawab --> A
    E -- Lewat tenggat --> D
    C --> F["Meneruskan pengaduan"]
    F --> G["Pilih petugas, prioritas, instruksi"]
    G --> H["Diproses"]
    H -- Perlu ganti petugas --> F
    H -- Dikembalikan petugas --> C
    H -- Ditandai selesai --> I["Selesai ditangani"]
    I -- Pelapor banding --> J["Meninjau banding"]
    J -- Terima --> F
    J -- Tolak --> K["Banding ditolak"]
    I -- Pelapor menilai --> L["Menunggu penutupan"]
    K -- Pelapor menilai --> L
    L --> M["Menutup dan mengarsipkan tiket"]
    I -- Lebih dari 14 hari --> M
    K -- Lebih dari 14 hari --> M
    M --> N["Selesai, dapat dilihat di Daftar aduan filter Selesai"]
```

Menu: Dashboard, Daftar aduan, Verifikasi pengaduan, Meneruskan pengaduan, Meninjau banding, Menutup dan mengarsipkan tiket, Kelola pengguna. Antrean diurutkan dari yang paling lama menunggu.

Tentang **meneruskan**:

- Pilihan petugas dikelompokkan: unit yang sesuai jenis aduan ditampilkan lebih dulu, lalu unit lain. Penugasan lintas unit diperbolehkan.
- Aduan PPKPT hanya bisa diteruskan ke anggota Satgas PPKPT. Ini divalidasi di server, bukan hanya disembunyikan dari dropdown.
- Prioritas yang dipilih disalin ke `pengaduan.prioritas`.

### 4.3 Pihak terkait

```mermaid
flowchart TD
    A["Menindaklanjuti pengaduan: antrean"] --> B["Buka satu aduan"]
    B --> C["Baca aduan dan instruksi Admin"]
    C --> D{"Perlu info tambahan?"}
    D -- Ya --> E["Kirim pertanyaan ke pelapor, status tidak berubah"]
    E --> F["Pelapor menjawab, petugas diberi notifikasi"]
    F --> G
    D -- Tidak --> G["Tulis tanggapan, lampiran opsional"]
    G --> H{"Wewenang unit ini?"}
    H -- Ya --> I["Tandai selesai ditangani"]
    H -- Tidak --> J["Kembalikan ke Admin dengan alasan"]
```

Aturan di halaman kerja:

- Antrean diurutkan: prioritas tinggi, sedang, rendah, lalu yang paling lama menunggu.
- Tindakan hanya bisa dilakukan bila status Diproses atau Diproses ulang **dan** penugasan terakhir ada di akun ini. Bila dialihkan, halaman menjadi baca saja.
- Tanggapan dan klarifikasi tidak mengubah status aduan, jadi hitungan SLA tetap berjalan.
- Hanya satu pertanyaan klarifikasi terbuka dalam satu waktu.
- "Tandai selesai ditangani" baru aktif setelah ada tanggapan sejak penugasan terakhir. Aduan yang baru dialihkan atau diproses ulang butuh tanggapan baru.
- Klarifikasi dari petugas tidak punya tenggat dan tidak menghalangi petugas menandai selesai.

## 5. Klarifikasi: dua tahap

Tabel `klarifikasi` melayani dua alur yang dibedakan kolom `tahap`.

| | Tahap `verifikasi` | Tahap `penanganan` |
|---|---|---|
| Penanya | Admin | Petugas pihak terkait yang ditugasi |
| Saat | Aduan berstatus Baru | Aduan berstatus Diproses atau Diproses ulang |
| Efek ke status | Baru menjadi **Menunggu klarifikasi**. Setelah semua pertanyaan tahap ini dijawab, kembali ke **Baru** | **Tidak berubah** |
| Tenggat | Opsional. Bila lewat dan belum dijawab, Admin hanya boleh menolak | Tidak ada |
| Pertanyaan terbuka sekaligus | Tidak dibatasi | Satu |
| Pelapor menjawab di | `mahasiswa/klarifikasi.php` | `mahasiswa/klarifikasi.php` |
| Notifikasi | `klarifikasi_diminta` ke pelapor, `klarifikasi_dijawab` ke semua Admin | `klarifikasi_diminta_petugas` ke pelapor, `klarifikasi_dijawab_petugas` ke petugas yang ditugasi |

Pertanyaan tahap penanganan hanya tampil bagi pelapor selama aduan masih Diproses atau Diproses ulang.

Jawaban di kedua tahap boleh disertai **bukti lanjutan** (opsional, maksimal 5 file, 5 MB per file, JPG/PNG/PDF) yang disimpan di tabel `bukti_klarifikasi`. Lampiran ikut tampil pada riwayat tanya-jawab yang dibaca Admin, petugas yang ditugasi, dan pelapor. Mengunggah bukti tidak mengubah status maupun alur di atas.

## 6. Setelah selesai ditangani: puas, rating, banding

Saat status **Selesai ditangani**, pelapor menghadapi satu pilihan:

```mermaid
flowchart TD
    A["Status: Selesai ditangani"] --> B{"Pelapor puas?"}
    B -- "Sudah puas" --> C["puas_pada terisi, form rating terbuka"]
    C --> D["Kirim rating 1 sampai 5"]
    D --> E["Status: Menunggu penutupan"]
    B -- "Belum puas" --> F["Form banding, alasan 20 sampai 1000 karakter"]
    F --> G["Status: Banding"]
    G --> H{"Putusan Admin"}
    H -- Terima --> I["Diproses ulang atau Terverifikasi"]
    H -- Tolak --> J["Banding ditolak, pelapor masih boleh rating"]
    J --> E
```

Aturan:

- **Banding hanya satu kali per aduan** (`banding.id_pengaduan` unik).
- Banding **tidak bisa** diajukan setelah menyatakan puas atau setelah memberi rating.
- Rating **tidak bisa** diberikan sebelum konfirmasi puas, kecuali status sudah **Banding ditolak**.
- Banding atas aduan **Ditolak** boleh diajukan dalam 14 hari (`BATAS_RESPONS_HARI`) sejak status terakhir diperbarui.
- Bila banding atas aduan yang ditolak saat verifikasi diterima, aduan kembali ke **Terverifikasi** (belum pernah punya petugas), bukan Diproses ulang.
- Bila banding diterima dan aduan Diproses ulang, petugas yang sama boleh langsung melanjutkan, atau Admin meneruskan lagi (ke petugas yang sama atau lain).

## 7. Penutupan dan arsip

`admin/penutupan.php` menampilkan tiket yang siap ditutup, dan Admin menutup beberapa sekaligus (maksimal 50).

Siap ditutup bila salah satu:

1. Status **Menunggu penutupan** (pelapor sudah menilai), kapan saja.
2. Status **Selesai ditangani** atau **Banding ditolak**, dan `diperbarui_pada` lebih dari 14 hari lalu (pelapor tidak merespons).

Setiap tiket dicek ulang di dalam transaksi (`FOR UPDATE`). Yang statusnya sudah berubah dilewati dan jumlahnya dilaporkan. Tiket berstatus **Selesai** menjadi arsip dan tetap bisa dilihat di Daftar aduan dengan filter status Selesai.

## 8. Kerahasiaan aduan PPKPT

Pelapor jenis PPKPT boleh mencentang "Rahasiakan identitasku". Jenis lain tidak bisa (divalidasi server).

```mermaid
flowchart TD
    A["Aduan rahasia dibuka"] --> B{"Peran?"}
    B -- Mahasiswa pemilik --> C["Melihat aduannya sendiri"]
    B -- Admin --> D["Isi aduan terlihat, identitas pelapor TIDAK pernah"]
    B -- "Pihak terkait non-Satgas" --> E["404, aduan PPKPT tidak bisa dibuka sama sekali"]
    B -- "Anggota Satgas PPKPT" --> F{"Sedang ditugasi pada aduan ini?"}
    F -- Ya --> G["Identitas lengkap terlihat"]
    F -- Tidak --> H["Identitas tersembunyi"]
```

- Penyaringan dilakukan di SQL (`ambil_aduan()`), jadi nama, NIM, no. HP, fakultas, prodi, dan angkatan tidak pernah sampai ke PHP atau HTML bagi yang tidak berhak.
- Hak melihat identitas mengikuti **disposisi terbaru**. Bila aduan dialihkan ke anggota Satgas lain, akses berpindah.
- Daftar aduan Admin menampilkan lencana "Dirahasiakan" sebagai ganti nama.
- Isi notifikasi tidak memuat nama pelapor.
- Batasan: perlindungan berlaku di lapisan aplikasi. Orang yang punya akses langsung ke database masih bisa membaca `pengaduan.id_mahasiswa`.

## 9. Batas waktu layanan (SLA)

| Tahap | Batas | Dihitung sejak | Ditampilkan di |
|---|---|---|---|
| Verifikasi | 3 hari kerja | `pengaduan.dibuat_pada` untuk aduan berstatus Baru | `admin/verifikasi.php` |
| Tindak lanjut | 7 hari kerja | Saat terakhir status menjadi Diproses atau Diproses ulang | `admin/meneruskan.php`, antrean pihak terkait |

- Hari kerja = Senin sampai Jumat. Hari libur nasional belum dihitung.
- Lencana menampilkan "N dari batas hari kerja", atau "Terlambat N hari kerja" bila lewat.
- Kartu "Melewati batas waktu" di dashboard Admin dan Pihak terkait menghitung aduan yang terlambat.
- Hitungan verifikasi memakai tanggal pembuatan aduan, sehingga tidak diulang dari nol setelah klarifikasi dijawab.

## 10. Notifikasi

Ikon lonceng di topbar menampilkan jumlah yang belum dibaca. Daftar lengkap di `notifikasi.php`.

Cara kerja:

- Pemanggilan `notif_peristiwa($db, $idPengaduan, $kode, $oleh)` dilakukan **di dalam transaksi yang sama** dengan aksi utama, tepat sebelum `commit()`. Bila transaksi batal, notifikasi ikut batal.
- Kegagalan notifikasi dibungkus `SAVEPOINT` sehingga tidak pernah menggagalkan aksi utama.
- Penerima: `mahasiswa` (pemilik aduan), `admin` (semua Admin aktif), atau `petugas` (pihak terkait pada disposisi terbaru).
- Notifikasi yang sudah dibaca dihapus otomatis setelah 90 hari.

| Kode | Pemicu | Penerima |
|---|---|---|
| `aduan_baru` | Mahasiswa mengajukan aduan | Semua Admin |
| `klarifikasi_dijawab` | Pelapor menjawab pertanyaan Admin | Semua Admin |
| `dikembalikan` | Petugas mengembalikan aduan | Semua Admin |
| `banding_diajukan` | Pelapor banding | Semua Admin |
| `rating_masuk` | Pelapor memberi rating | Semua Admin |
| `ditugasi` | Admin meneruskan atau mengalihkan | Petugas yang ditugasi |
| `dialihkan_dari` | Admin mengalihkan | Petugas sebelumnya |
| `klarifikasi_dijawab_petugas` | Pelapor menjawab pertanyaan petugas | Petugas yang ditugasi |
| `diproses_ulang` | Banding diterima pada aduan yang pernah diteruskan | Petugas yang berlaku |
| `klarifikasi_diminta` | Admin minta klarifikasi | Pelapor |
| `klarifikasi_diminta_petugas` | Petugas bertanya | Pelapor |
| `terverifikasi` | Admin menerima aduan | Pelapor |
| `ditolak` | Admin menolak aduan | Pelapor |
| `diproses` | Admin meneruskan (bukan mengalihkan) | Pelapor |
| `tanggapan_baru` | Petugas mengirim tanggapan | Pelapor |
| `selesai_ditangani` | Petugas menandai selesai | Pelapor |
| `banding_diterima`, `banding_ditolak` | Putusan banding | Pelapor |
| `ditutup` | Admin menutup tiket | Pelapor |
| `sla_verifikasi` | Ringkasan aduan Baru yang lewat 3 hari kerja | Admin |
| `sla_tindak_lanjut` | Ringkasan aduan yang lewat 7 hari kerja | Admin (semua aduan), pihak terkait (miliknya) |

Notifikasi SLA tidak dipicu aksi pengguna. Ia dibuat saat Admin atau pihak terkait membuka halaman mana pun, paling sering sekali per 15 menit per sesi. Satu notifikasi per jenis per hari (dijaga kolom `kunci` dan indeks unik parsial) berisi jumlah aduan yang terlambat.

Menambah peristiwa baru: tambahkan satu baris di `NOTIF_PERISTIWA` (`includes/notifikasi.php`), lalu panggil `notif_peristiwa()` di titik yang sesuai.

## 11. Login, sesi, dan akses halaman

```mermaid
flowchart TD
    A["Buka halaman terproteksi"] --> B{"Sudah login?"}
    B -- Tidak --> C["Redirect ke login.php?next=halaman"]
    C --> D["Isi username dan password"]
    D --> E{"Token CSRF sah dan password cocok, akun aktif?"}
    E -- Tidak --> F["Pesan sesuai penyebab: username tidak ditemukan, password salah, atau akun nonaktif"]
    F --> D
    E -- Ya --> G["Ganti id sesi, buat token CSRF baru"]
    G --> H{"harus_ganti_password?"}
    H -- Ya --> I["Dialihkan ke ganti-password.php, halaman lain diblokir"]
    I --> J["Password baru tersimpan, penanda dihapus"]
    J --> K
    H -- Tidak --> K{"Ada next yang aman?"}
    K -- Ya --> L["Ke halaman tujuan"]
    K -- Tidak --> M["Ke dashboard sesuai peran"]
    B -- Ya --> N{"Peran sesuai halaman?"}
    N -- Tidak --> O["403 Akses ditolak"]
    N -- Ya --> P["Halaman tampil"]
```

Ketentuan:

- Login memakai `users.username` (NIM untuk mahasiswa). Hanya akun `aktif` yang bisa masuk.
- **Tidak ada pembatasan jumlah percobaan login.**
- `next` hanya diterima bila berupa jalur `.php` di dalam aplikasi (`tujuan_aman()`), tanpa `..`, tidak diawali `/`, dan bukan `login.php` atau `logout.php`.
- Dashboard tujuan: `mahasiswa/dashboard.php`, `admin/dashboard.php`, `pihak-terkait/dashboard.php`.
- Keluar memakai POST dengan token CSRF, menghapus data sesi, cookie sesi, dan sesinya.
- Status `aktif` hanya diperiksa saat login. Akun yang dinonaktifkan saat sedang login tetap memegang sesi sampai sesinya berakhir.

Akun baru dan akun yang password-nya direset Admin mendapat password awal acak (kata + 4 angka) yang hanya ditampilkan sekali di pesan sukses.

## 12. Unggah dan akses bukti

```mermaid
flowchart LR
    A["Pilih berkas"] --> B["periksa_unggahan: baca tipe dari isi berkas, cek ukuran dan jumlah"]
    B -- Tidak valid --> X["Form ditolak"]
    B -- Valid --> C["Mulai transaksi, simpan data"]
    C --> D["simpan_unggahan: pindah ke storage/bukti dengan nama acak"]
    D --> E{"Transaksi berhasil?"}
    E -- Ya --> F["Commit"]
    E -- Tidak --> G["Rollback dan hapus berkas yang sudah dipindah"]
```

- Tiga jenis bukti: `bukti` (dari pelapor, saat mengajukan), `bukti_tanggapan` (dari petugas, saat menanggapi), dan `bukti_klarifikasi` (dari pelapor, saat menjawab klarifikasi tambahan).
- Berkas dibuka lewat `bukti.php?id=N` (bukti aduan), `bukti.php?t=1&id=N` (bukti tanggapan), atau `bukti.php?k=1&id=N` (bukti klarifikasi). Pengguna harus login.
- Yang boleh membuka: Admin, pemilik aduan, dan pihak terkait yang pernah menerima disposisi pada aduan itu.
- Yang tidak berhak mendapat 404.
- Disajikan dengan `Content-Type` dari daftar tipe yang diizinkan, `nosniff`, dan `Cache-Control: private, no-store`.

## 13. Aturan yang berlaku di semua alur

1. Setiap perubahan status: transaksi, `SELECT ... FOR UPDATE` pada baris aduan, validasi ulang status di dalam transaksi, `UPDATE pengaduan`, `catat_riwayat()`, `notif_peristiwa()`, lalu `commit()`.
2. Bila status sudah berubah oleh orang lain (misalnya dua Admin memproses tiket yang sama), aksi ditolak dengan pesan "Muat ulang halaman" dan tidak ada yang tertulis ganda.
3. Catatan riwayat bersifat internal. Pelapor hanya melihat catatan pada status **Ditolak**, selebihnya hanya nama status dan waktunya.
4. Halaman publik `cek-status.php` hanya menampilkan nomor tiket, status, dan riwayat tahap (tanpa catatan, judul, atau identitas).
5. Setiap form POST wajib membawa token CSRF yang sah.
6. Pesan galat teknis hanya tampil bila `DEBUG = true`.

## 14. Perilaku saat ini yang perlu diketahui

Bagian ini mencatat perilaku kode apa adanya. Bukan keputusan desain yang sudah dikonfirmasi.

1. **Pelapor tidak bisa menilai setelah banding diterima dan aduan selesai ditangani lagi.** Konfirmasi puas, rating, dan banding semuanya tertutup pada keadaan ini, karena konfirmasi mensyaratkan "belum pernah banding" dan rating mensyaratkan konfirmasi puas. Aduan baru bisa keluar dari keadaan ini lewat penutupan Admin setelah 14 hari (nomor 19 pada tabel transisi).
2. **Ditolak adalah status akhir tanpa penutupan.** `admin/penutupan.php` tidak mencakup status Ditolak, sehingga aduan yang ditolak dan tidak dibanding tetap berstatus Ditolak selamanya.
3. **Hak membuka bukti tidak mengikuti penugasan berlaku.** `bukti.php` mengizinkan pihak terkait yang pernah ditugasi, termasuk yang sudah digantikan. Sedangkan identitas pelapor aduan rahasia mengikuti disposisi terbaru.
4. **Sesi tidak diperiksa ulang terhadap status akun.** Menonaktifkan atau menghapus akun tidak memutus sesi yang sedang berjalan.
5. **Hari libur nasional tidak dihitung** dalam SLA.
