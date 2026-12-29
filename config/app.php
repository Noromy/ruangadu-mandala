<?php
// Awalan URL proyek, dideteksi otomatis dari lokasi folder terhadap document root.
(function () {
    $manual = getenv('BASE_URL');
    if ($manual !== false) {
        define('BASE_URL', rtrim($manual, '/'));
        return;
    }
    $akar = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $pub  = str_replace('\\', '/', (string) realpath(__DIR__ . '/../public'));
    $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($doc !== '' && stripos($pub, $doc) === 0 && strcasecmp($pub, $doc) === 0) {
        define('BASE_URL', '');
    } elseif ($doc !== '' && stripos($akar, $doc) === 0) {
        define('BASE_URL', rtrim(substr($akar, strlen($doc)), '/'));
    } else {
        define('BASE_URL', '');
    }
})();

date_default_timezone_set('Asia/Jakarta');

const DEBUG = false;
