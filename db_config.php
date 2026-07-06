<?php
/**
 * db_config.php
 * Konfigurasi Database MySQL untuk XAMPP (Default)
 * 
 * File ini digunakan untuk melakukan koneksi ke database MySQL menggunakan PDO.
 * Jika koneksi gagal, sistem akan mendeteksi penyebabnya secara spesifik 
 * (server mati atau database belum dibuat) agar dapat memberikan instruksi 
 * yang mudah dipahami oleh pengguna pemula.
 */

$host = 'localhost';
$port = '3306'; // Port default MySQL di XAMPP (bisa diubah ke 3307 jika ada konflik port)
$db   = 'db_pmb';
$user = 'root';
$pass = ''; // Default password XAMPP adalah kosong
$charset = 'utf8mb4';

$db_conn = null;
$db_error = null;
$error_type = null; // 'server_off' atau 'db_missing' atau 'credentials_wrong'

try {
    // 1. Coba koneksi ke server MySQL tanpa memilih database terlebih dahulu
    // Ini berguna untuk mendeteksi apakah server MySQL aktif
    $dsn_server = "mysql:host=$host;port=$port;charset=$charset";
    $pdo_server = new PDO($dsn_server, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // 2. Jika server aktif, coba hubungkan ke database db_pmb
    try {
        $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
        $db_conn = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e_db) {
        // Error kode 1049 adalah "Unknown database"
        if ($e_db->getCode() == 1049 || strpos($e_db->getMessage(), 'Unknown database') !== false) {
            $db_error = "Database 'db_pmb' tidak ditemukan di MySQL.";
            $error_type = 'db_missing';
        } else {
            $db_error = $e_db->getMessage();
            $error_type = 'other';
        }
    }

} catch (PDOException $e_server) {
    // Error koneksi server (biasanya port tidak aktif)
    if ($e_server->getCode() == 2002 || strpos($e_server->getMessage(), 'Connection refused') !== false || strpos($e_server->getMessage(), 'Access denied') !== false) {
        if (strpos($e_server->getMessage(), 'Access denied') !== false) {
            $db_error = "Username atau password MySQL salah.";
            $error_type = 'credentials_wrong';
        } else {
            $db_error = "Tidak dapat terhubung ke MySQL Server (localhost:$port).";
            $error_type = 'server_off';
        }
    } else {
        $db_error = $e_server->getMessage();
        $error_type = 'other';
    }
}
