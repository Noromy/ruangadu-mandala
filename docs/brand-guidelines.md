# Panduan merek: RuangAdu Mandala

Sumber kebenaran visual untuk situs ini. Token ada di bagian `:root` pada `public/assets/css/style.css`.

## Quick Reference

| Elemen | Nilai |
|---|---|
| Nama sistem | **RuangAdu Mandala** (tulis "RuangAdu" tanpa spasi, huruf A kapital) |
| Tagline | Ruang aman untuk bersuara |
| Tema | Ruang yang tenang dan tepercaya |
| Warna utama | Teal Ruang `#0B7F7A` |
| Warna sorotan | Amber Sinyal `#F5A524` |
| Huruf | Plus Jakarta Sans (400 sampai 800) |
| Gaya | Accessible & Ethical + Soft UI Evolution |

## Brand Concept

**Ruang** (tempat yang aman) + **Adu** (mengadu, melapor) + **Mandala** (nama kampus dan motif cincin konsentris).
Mahasiswa sering ragu melapor karena takut tidak didengar. Merek ini menjawabnya dengan satu janji: ada ruang yang tenang untuk bersuara, dan setiap suara **terlacak** sampai selesai.

Motif utama adalah **tiket** (kartu bertakik dengan lini tahap penanganan). Motif ini muncul di hero, hasil cek status, dan lencana status. Elemen lain sengaja tenang: latar hangat, sudut membulat, bayangan lembut.

Mood: tenang, hangat, tepercaya, jelas. Hindari: ramai, mengancam, birokratis kaku.

## Color Palette

### Primary Colors
| Token | Hex | Pakai untuk |
|---|---|---|
| `--primer` | #0B7F7A | Tombol dan aksi utama (putih di atasnya 4,85:1) |
| `--primer-gelap` | #075F5B | Hover, tautan, teks di atas tint teal |
| `--primer-terang` | #35B8AE | Aksen di latar gelap (sub-merek, eyebrow) |
| `--primer-muda` | #DDF2EF | Latar ikon, penanda terpilih |
| `--primer-pucat` | #EEF8F6 | Latar lembut, hover baris |

### Secondary Colors
| Token | Hex | Pakai untuk |
|---|---|---|
| `--sinyal` | #F5A524 | Titik pusat logo, sorotan judul, tombol utama di latar gelap, mode rahasia (PPKPT) |
| `--sinyal-muda` | #FFF3DA | Latar kartu rahasia dan catatan admin |
| `--tinta` | #11273F | Teks utama, sidebar, blok gelap |
| `--tinta-3` | #0A1A2B | Footer |

### Neutral
| Token | Hex | Pakai untuk |
|---|---|---|
| `--kertas` | #F7F5F0 | Latar bagian selang-seling dan dashboard (hangat, bukan abu dingin) |
| `--putih` | #FFFFFF | Kartu dan panel |
| `--garis` | #E6E2D9 | Batas kartu dan tabel |
| `--garis-input` | #8A96A1 | Batas kolom isian (3:1 terhadap putih) |
| `--redam` | #54606C | Teks sekunder (6,4:1 di putih, 5,9:1 di kertas) |

### Semantic
| Token | Hex | Pakai untuk |
|---|---|---|
| `--hijau` | #187A57 | Tahap selesai, berhasil |
| `--merah` | #B3261E | Galat, status ditolak, tombol bahaya |
| Status lainnya | lihat `.s-*` di CSS | Baru (biru), Terverifikasi (teal), Diproses (amber), Klarifikasi (ungu), Banding (mawar), Tutup (abu-biru) |

Semua pasangan teks/latar memenuhi kontras 4,5:1 (batas isian 3:1). Warna status selalu disertai teks status.

## Typography

- Seluruh antarmuka: **Plus Jakarta Sans** (rancangan studio Indonesia, terbaca jelas di layar). Judul 700 sampai 800 dengan tracking rapat; isi 400 sampai 500.
- Ukuran isi 16 px, tinggi baris 1,65. Kolom isian 16 px agar tidak memicu zoom di iOS.
- Nomor tiket dan angka tabel memakai angka tabular (`font-variant-numeric: tabular-nums`).
- Label kecil (eyebrow, kepala tabel) huruf kapital dengan jarak huruf lebar.

## Shape & Motion

- Radius: 12 px (kontrol), 16 px (kartu kecil), 22 px (panel), 32 px (blok besar), 999 px (lencana).
- Bayangan lembut berlapis (`--bayang-1/2/3`); bayangan terkuat hanya untuk tiket hero.
- Gerak 160 sampai 240 ms dengan easing `--ease`; kartu naik 2 sampai 4 px saat hover. `prefers-reduced-motion` mematikan semua animasi.

## Logo

Gelembung percakapan putih di atas ubin teal, berisi cincin mandala (titik-titik dan satu garis) dengan titik sinyal amber di tengah: suara yang didengar.

- Berkas: `public/assets/images/logo-ruangadu.svg` (juga `favicon.svg` dan `favicon.png`).
- Komponen PHP: `logo_mark()` dan `brand_nama()` di `includes/helpers.php`. `logo_mark()` otomatis memakai `logo-ruangadu.(svg|png|webp|jpg)` bila ada; jika tidak, logo SVG bawaan.
- Kunci mereka: dua tingkat, **RuangAdu** (tebal) di atas **MANDALA** (kecil, huruf kapital, jarak lebar).
- Lambang kampus (`logo.png`) bukan logo sistem. Tampilkan sebagai penanda institusi lewat `logo_kampus()` (footer, bagian tentang), di atas ubin putih.
- Ruang bebas minimal sebesar tinggi titik sinyal di semua sisi; ukuran minimal 32 px.

## Voice

Sapaan "kamu", kalimat aktif, huruf kapital hanya di awal kalimat. Hangat tetapi lugas: tidak menggurui, tidak menjanjikan hasil. Tombol menyebut aksi yang terjadi ("Kirim pengaduan", bukan "Submit"). Galat menjelaskan apa yang salah dan cara memperbaikinya.

## Aksesibilitas

Target sentuh minimal 44 px, fokus keyboard selalu terlihat (cincin 3 px atau batas teal + halo), `prefers-reduced-motion` dihormati, mode kontras paksa didukung, galat form diumumkan lewat `role="alert"`, ikon dekoratif memakai `aria-hidden`.
