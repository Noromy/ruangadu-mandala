<?php
// Unggah berkas bukti. Dipakai bersama oleh mahasiswa/ajukan.php (bukti aduan)
// dan pihak-terkait/tindak-lanjut.php (bukti tanggapan), jadi aturannya selalu sama.
// File disimpan di storage/bukti dengan nama acak dan hanya bisa dibuka lewat bukti.php.

const MAKS_FILE   = 5;
const MAKS_UKURAN = 5 * 1024 * 1024;   // 5 MB per file
const TIPE_OK     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

// Periksa berkas yang dikirim lewat <input type="file" name="$field[]" multiple>.
// Tipe dibaca dari ISI file (finfo), bukan dari ekstensi atau header kiriman browser.
// Alasan gagal ditambahkan ke $sebab. Hasil: daftar berkas valid (belum dipindahkan).
function periksa_unggahan(string $field, array &$sebab): array
{
    $hasil = [];
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) { return $hasil; }

    $fi = new finfo(FILEINFO_MIME_TYPE);
    foreach ($_FILES[$field]['name'] as $i => $nama) {
        $err = $_FILES[$field]['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) { continue; }
        if ($err !== UPLOAD_ERR_OK) {
            $sebab[] = "File \"$nama\" gagal diunggah (kode error $err; 1 atau 2 berarti melebihi batas ukuran di php.ini).";
            break;
        }
        $tmp  = $_FILES[$field]['tmp_name'][$i];
        $tipe = (string) $fi->file($tmp);
        if (!isset(TIPE_OK[$tipe])) { $sebab[] = "File \"$nama\" bertipe $tipe. Hanya JPG, PNG, dan PDF yang diizinkan."; break; }
        if ($_FILES[$field]['size'][$i] > MAKS_UKURAN) { $sebab[] = "File \"$nama\" melebihi 5 MB."; break; }
        $hasil[] = [
            'nama'   => mb_substr(basename($nama), 0, 255),   // kolom nama_asli maksimal 255 karakter
            'tmp'    => $tmp,
            'tipe'   => $tipe,
            'ukuran' => (int) $_FILES[$field]['size'][$i],
        ];
    }
    if (count($hasil) > MAKS_FILE) { $sebab[] = 'Maksimal ' . MAKS_FILE . ' file bukti.'; }
    return $hasil;
}

// Pindahkan satu berkas valid ke $dir dengan nama acak. Hasil: nama file yang disimpan.
function simpan_unggahan(array $berkas, string $dir): string
{
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) { throw new RuntimeException('Folder penyimpanan tidak bisa dibuat'); }
    $nama = bin2hex(random_bytes(16)) . '.' . TIPE_OK[$berkas['tipe']];
    if (!move_uploaded_file($berkas['tmp'], "$dir/$nama")) { throw new RuntimeException('Gagal menyimpan file'); }
    return $nama;
}
