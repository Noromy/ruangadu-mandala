<?php
require_once __DIR__ . '/../Helpers/helpers.php';
require_once __DIR__ . '/../Helpers/menu.php';

abstract class Controller
{
    protected array $app;

    public function __construct(protected PDO $db)
    {
        $this->app = $GLOBALS['app'] ?? [];
    }

    // Menampilkan View. View hanya menerima data yang disiapkan Controller (tanpa akses database).
    protected function view(string $template, array $data = []): void
    {
        $data += ['app' => $this->app];
        if ($this->pakaiLayoutDash($template)) {
            $data += $this->dataLayoutDash();
        }
        $path = __DIR__ . '/../Views/' . ltrim($template, '/') . '.php';
        if (!is_file($path)) {
            http_response_code(500);
            exit('View tidak ditemukan: ' . htmlspecialchars($template));
        }
        (static function (string $__path, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__path;
        })($path, $data);
    }

    // Halaman setelah login memakai layout dashboard (sidebar, topbar, notifikasi).
    private function pakaiLayoutDash(string $template): bool
    {
        foreach (['admin/', 'mahasiswa/', 'pihak-terkait/', 'notifikasi/'] as $awal) {
            if (str_starts_with($template, $awal)) { return true; }
        }
        return $template === 'auth/ganti-password';
    }

    private function dataLayoutDash(): array
    {
        $u = Auth::user();
        if ($u === null) { return []; }
        $notif = new NotifikasiModel($this->db);
        // Ringkasan batas waktu (admin dan pihak terkait), dibatasi sekali per 15 menit
        if (in_array($u['role'], ['admin', 'pihak_terkait'], true) && ($_SESSION['notif_sla_cek'] ?? 0) <= time() - 900) {
            $_SESSION['notif_sla_cek'] = time();
            $notif->ringkasanSla($u);
        }
        return [
            'u'          => $u,
            'menu'       => menu_role($u['role']),
            'profilKet'  => (new UserModel($this->db))->profilRingkas($u),
            'lencana'    => (new StatistikModel($this->db))->lencanaMenu($u['role'], (int) $u['id']),
            'notifBelum' => $notif->belumDibaca((int) $u['id']),
        ];
    }

    // Dashboard bersama ketiga peran: angka ringkasan, laporan terbaru, dan pintasan menu.
    protected function tampilDashboard(string $role, string $view, string $judul): void
    {
        Auth::wajibRole($role);
        $stat = new StatistikModel($this->db);
        $uid  = Auth::id();
        $this->view($view, [
            'judul'    => $judul,
            'kartu'    => $stat->kartuStatistik($role, $uid),
            'terbaru'  => $stat->tiketTerbaru($role, $uid),
            'pintasan' => array_filter(menu_role($role), fn($m) => $m[1] !== null && !str_ends_with($m[1], 'dashboard.php')),
        ]);
    }

    protected function redirect(string $path): never
    {
        redirect($path);
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
}
