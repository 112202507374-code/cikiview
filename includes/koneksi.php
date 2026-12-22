<?php
/**
 * Koneksi database memakai PDO.
 * Sesuaikan nilai di bawah dengan pengaturan XAMPP Anda.
 */
$db_host = 'localhost';
$db_nama = 'blog_makanan_china';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_nama;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL menyala dan database.sql sudah diimpor.');
}
