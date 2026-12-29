<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../app/Helpers/helpers.php';
require_once __DIR__ . '/../app/Helpers/auth.php';
require_once __DIR__ . '/../app/Helpers/request.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Controller.php';

spl_autoload_register(function (string $class): void {
    foreach (['Models', 'Controllers'] as $folder) {
        $file = __DIR__ . '/../app/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = BASE_URL;
if ($base !== '' && stripos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
}
$route = trim($uri, '/');
// Normalisasi: dukung URL bersih (/login) maupun URL lama (/login.php)
if (str_ends_with($route, '.php')) {
    $route = substr($route, 0, -4);
}
if ($route === 'index') {
    $route = '';
}

$routes = [
    ''                             => [PublikController::class, 'beranda'],
    'cek-status'                   => [PublikController::class, 'cekStatus'],
    'bukti'                        => [PublikController::class, 'bukti'],
    'login'                        => [AuthController::class, 'login'],
    'logout'                       => [AuthController::class, 'logout'],
    'ganti-password'               => [AuthController::class, 'gantiPassword'],
    'notifikasi'                   => [NotifikasiController::class, 'index'],

    'mahasiswa/dashboard'          => [MahasiswaController::class, 'dashboard'],
    'mahasiswa/ajukan'             => [MahasiswaController::class, 'ajukan'],
    'mahasiswa/status'             => [MahasiswaController::class, 'status'],
    'mahasiswa/tiket'              => [MahasiswaController::class, 'tiket'],
    'mahasiswa/klarifikasi'        => [MahasiswaController::class, 'klarifikasi'],
    'mahasiswa/tanggapan'          => [MahasiswaController::class, 'tanggapan'],
    'mahasiswa/rating'             => [MahasiswaController::class, 'rating'],

    'admin/dashboard'              => [AdminController::class, 'dashboard'],
    'admin/verifikasi'             => [AdminController::class, 'verifikasi'],
    'admin/verifikasi-aduan'       => [AdminController::class, 'verifikasiAduan'],
    'admin/meneruskan'             => [AdminController::class, 'meneruskan'],
    'admin/teruskan'               => [AdminController::class, 'teruskan'],
    'admin/daftar-aduan'           => [AdminController::class, 'daftarAduan'],
    'admin/aduan'                  => [AdminController::class, 'aduan'],
    'admin/banding'                => [AdminController::class, 'banding'],
    'admin/tinjau-banding'         => [AdminController::class, 'tinjauBanding'],
    'admin/penutupan'              => [AdminController::class, 'penutupan'],
    'admin/pengguna'               => [AdminController::class, 'pengguna'],
    'admin/pengguna-form'          => [AdminController::class, 'penggunaForm'],

    'pihak-terkait/dashboard'      => [PihakTerkaitController::class, 'dashboard'],
    'pihak-terkait/diteruskan'     => [PihakTerkaitController::class, 'diteruskan'],
    'pihak-terkait/tindak-lanjut'  => [PihakTerkaitController::class, 'tindakLanjut'],
];

if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

[$ctrlClass, $method] = $routes[$route];
$db = Database::connect();
(new $ctrlClass($db))->$method();
