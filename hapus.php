<?php
/**
 * Proses hapus ulasan. Hanya menerima POST yang membawa token CSRF.
 */
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(405);
    exit('Permintaan tidak valid.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'Ulasan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM reviews WHERE id = ?');
$stmt->execute([$id]);
$review = $stmt->fetch();

if ($review) {
    $daftar_foto = ambil_foto_review($pdo, $id);
    $pdo->prepare('DELETE FROM review_photos WHERE review_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
    foreach ($daftar_foto as $f) {
        hapus_foto($f['file']);
    }
    set_flash('sukses', 'Ulasan berhasil dihapus.');
} else {
    set_flash('error', 'Ulasan tidak ditemukan.');
}

header('Location: index.php');
exit;
