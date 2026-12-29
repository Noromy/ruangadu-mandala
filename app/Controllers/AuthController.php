<?php
class AuthController extends Controller
{
    public function login(): void
    {

        $next = Auth::tujuanAman($_GET['next'] ?? $_POST['next'] ?? null);   // halaman yang dituju sebelum diminta login

        if (!empty($_SESSION['user'])) {
            $next ? redirect($next) : Auth::keDashboard();                   // sudah login
        }

        $galat = null;
        $username = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            if (!Auth::csrfValid($_POST['csrf'] ?? null)) {
                $galat = 'Sesi formulir kedaluwarsa. Coba masuk sekali lagi.';
            } else {
                $galat = Auth::login($this->db, $username, $_POST['password'] ?? '');
                if ($galat === null) {
                    $next ? redirect($next) : Auth::keDashboard();
                }
            }
        }

        $judul = 'Masuk – ' . $this->app['nama'];
        $this->view('auth/login', compact('galat', 'judul', 'next', 'username'));
    }
    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::csrfValid($_POST['csrf'] ?? null)) {
            Auth::logout();
        }
        redirect('login.php');

    }
    public function gantiPassword(): void
    {
        // Ganti password: untuk semua peran. Akun dengan password awal diarahkan ke sini sebelum bisa memakai fitur lain.
        Auth::wajibLogin();

        $wajib = !empty($_SESSION['harus_ganti']);
        $sebab = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $lama  = (string) ($_POST['lama'] ?? '');
            $baru  = (string) ($_POST['baru'] ?? '');
            $ulang = (string) ($_POST['ulang'] ?? '');

            $userModel = new UserModel($this->db);
            $akun = $userModel->cariById(Auth::id());

            if (!Auth::csrfValid($_POST['csrf'] ?? null))                          { $sebab[] = 'Token CSRF tidak cocok. Muat ulang halaman lalu coba lagi.'; }
            if (!$akun || !password_verify($lama, $akun['password_hash']))    { $sebab[] = 'Password saat ini salah.'; }
            if (strlen($baru) < 8)                                            { $sebab[] = 'Password baru minimal 8 karakter.'; }
            if (strlen($baru) > 72)                                           { $sebab[] = 'Password baru maksimal 72 karakter.'; }   // batas bcrypt
            if (!preg_match('/[A-Za-z]/', $baru) || !preg_match('/\d/', $baru)) { $sebab[] = 'Password baru harus mengandung huruf dan angka.'; }
            if ($baru !== $ulang)                                             { $sebab[] = 'Konfirmasi password baru tidak sama.'; }
            if ($baru === $lama)                                              { $sebab[] = 'Password baru tidak boleh sama dengan yang lama.'; }
            if ($akun && strcasecmp($baru, $akun['username']) === 0)          { $sebab[] = 'Password tidak boleh sama dengan username atau NIM.'; }

            if (!$sebab) {
                try {
                    $userModel->ubahPassword(Auth::id(), $baru);
                    session_regenerate_id(true);
                    $_SESSION['harus_ganti'] = false;
                    flash_set('Password berhasil diubah.');
                    Auth::keDashboard();
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $sebab[] = DEBUG ? $e->getMessage() : 'Password gagal diubah. Coba lagi beberapa saat.';
                }
            }
        }

        $judul = 'Ganti password';
        $this->view('auth/ganti-password', compact('judul', 'sebab', 'wajib'));
    }
}
