<?php
class Database
{
    private static ?PDO $koneksi = null;

    public static function connect(): PDO
    {
        if (self::$koneksi === null) {
            require __DIR__ . '/../../config/database.php';
            self::$koneksi = $db;
        }
        return self::$koneksi;
    }
}
