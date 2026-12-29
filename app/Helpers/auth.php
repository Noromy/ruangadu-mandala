<?php
require_once __DIR__ . '/../../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    // Cookie sesi hanya dikirim lewat HTTPS bila situs diakses dengan HTTPS (di lokal http tetap jalan).
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => $isHttps,
        'use_strict_mode' => true,   // tolak id sesi buatan penyerang yang belum pernah dikeluarkan server
    ]);
}

// Tujuan setelah login, per peran. Kunci harus sama dengan kolom users.role.
const DASHBOARD = [
    'mahasiswa'     => 'mahasiswa/dashboard.php',
    'admin'         => 'admin/dashboard.php',
    'pihak_terkait' => 'pihak-terkait/dashboard.php',
];
const NAMA_ROLE = ['mahasiswa' => 'Mahasiswa', 'admin' => 'Admin', 'pihak_terkait' => 'Pihak terkait'];

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

// Hasil: null bila berhasil, atau pesan galat untuk ditampilkan di halaman login.
function login(PDO $db, string $username, string $password): ?string
{
    if (!class_exists('UserModel')) {
        require_once __DIR__ . '/../Models/UserModel.php';
    }
    $userModel = new UserModel($db);
    $user = $userModel->cariUntukLogin($username);

    if (!$user) {
        return 'Username/NIM tidak ditemukan.';
    }
    if (!password_verify($password, $user['password_hash'])) {
        return 'Password salah.';
    }
    if (!$user['aktif']) {
        return 'Akun ini sudah dinonaktifkan. Hubungi Admin.';
    }
    session_regenerate_id(true);          // cegah pembajakan sesi
    $_SESSION['csrf'] = bin2hex(random_bytes(32));   // token CSRF baru setelah login
    $_SESSION['user'] = ['id' => $user['id_users'], 'username' => $user['username'], 'nama' => $user['nama'], 'role' => $user['role']];

    // Akun dengan password awal wajib menggantinya. Dicek terpisah dan aman bila kolomnya belum ada
    // (jalankan ulang database/schema.sql untuk menambahkan kolomnya).
    $_SESSION['harus_ganti'] = $userModel->perluGantiPassword((int) $user['id_users']);
    return null;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Tujuan setelah login hanya boleh halaman .php di dalam aplikasi ini (cegah open redirect).
// Mengembalikan jalur relatif (mis. "mahasiswa/ajukan.php?rahasia=1") atau null bila tidak aman.
function tujuan_aman(?string $next): ?string
{
    if ($next === null || $next === '') { return null; }
    if (!preg_match('~^[A-Za-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$~', $next)) { return null; }
    if (str_contains($next, '..') || str_starts_with($next, '/')) { return null; }
    if (preg_match('~^(login|logout)\.php~', $next)) { return null; }
    return $next;
}

// Rute halaman yang sedang dibuka, tanpa awalan folder proyek dan tanpa ".php": "ganti-password", "admin/dashboard".
// Dipakai sebagai ganti $_SERVER['SCRIPT_NAME']: di struktur MVC semua permintaan lewat index.php,
// jadi SCRIPT_NAME selalu "index.php" dan tidak bisa membedakan halaman.
function rute_sekarang(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (BASE_URL !== '' && stripos($uri, BASE_URL) === 0) { $uri = substr($uri, strlen(BASE_URL)); }
    $rute = trim($uri, '/');
    return str_ends_with($rute, '.php') ? substr($rute, 0, -4) : $rute;
}

function wajib_login(): void
{
    if (empty($_SESSION['user'])) {
        // Ingat halaman yang dituju supaya setelah login pengguna langsung ke sana
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $rel = (BASE_URL !== '' && str_starts_with($uri, BASE_URL . '/')) ? substr($uri, strlen(BASE_URL) + 1) : ltrim($uri, '/');
        $tujuan = tujuan_aman($rel);
        redirect($tujuan ? 'login.php?next=' . rawurlencode($tujuan) : 'login.php');
    }
    // Selama masih memakai password awal, semua halaman diarahkan ke halaman ganti password.
    if (!empty($_SESSION['harus_ganti']) && !in_array(rute_sekarang(), ['ganti-password', 'logout'], true)) {
        redirect('ganti-password.php');
    }
}

function wajib_role(string ...$role): void
{
    wajib_login();
    if (!in_array($_SESSION['user']['role'], $role, true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function ke_dashboard(): never
{
    redirect(DASHBOARD[$_SESSION['user']['role']] ?? 'login.php');
}

// Pesan sekali tampil (setelah redirect)
function flash_set(string $pesan): void
{
    $_SESSION['flash'] = $pesan;
}

function flash_get(): ?string
{
    $pesan = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $pesan;
}