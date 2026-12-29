<?php
require_once __DIR__ . '/../Helpers/auth.php';

class Auth
{
    public static function wajibLogin(): void
    {
        wajib_login();
    }

    public static function wajibRole(string ...$roles): void
    {
        wajib_role(...$roles);
    }

    public static function sudahLogin(): bool
    {
        return !empty($_SESSION['user']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    public static function nama(): string
    {
        return (string) ($_SESSION['user']['nama'] ?? '');
    }

    public static function role(): string
    {
        return (string) ($_SESSION['user']['role'] ?? '');
    }

    public static function login(PDO $db, string $username, string $password): ?string
    {
        return login($db, $username, $password);
    }

    public static function logout(): void
    {
        logout();
    }

    public static function keDashboard(): never
    {
        ke_dashboard();
    }

    public static function csrfValid(?string $token): bool
    {
        return csrf_valid($token);
    }

    public static function tujuanAman(?string $next): ?string
    {
        return tujuan_aman($next);
    }

    public static function flashSet(string $pesan): void
    {
        flash_set($pesan);
    }
}
