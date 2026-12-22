<?php
/**
 * Header bersama. Variabel yang bisa diisi sebelum include:
 *   $judul_halaman : judul pada tab browser
 *   $menu_aktif    : 'beranda' | 'wajib' | 'tambah'
 */
require_once __DIR__ . '/fungsi.php';
$judul_halaman = $judul_halaman ?? 'CIKIVIEW - Di Cina Kita Review';
$menu_aktif    = $menu_aktif ?? '';
$flash         = ambil_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul_halaman) ?> | CIKIVIEW</title>
  <meta name="description" content="CIKIVIEW - Di Cina Kita Review. Blog review dan rekomendasi makanan yang dicoba selama di China.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&family=Noto+Serif+SC:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<header class="site-header">
  <div class="wrap bar">
    <a class="logo" href="index.php" aria-label="CIKIVIEW, ke beranda">
      <span class="logo-mark" aria-hidden="true">味</span>
      <span class="logo-teks">CIKIVIEW</span>
    </a>
    <nav class="menu" aria-label="Menu utama">
      <a href="index.php" class="<?= $menu_aktif === 'beranda' ? 'aktif' : '' ?>">Beranda</a>
      <a href="index.php?rek=wajib" class="<?= $menu_aktif === 'wajib' ? 'aktif' : '' ?>">Wajib Coba</a>
      <a href="tambah.php" class="tombol tombol-emas <?= $menu_aktif === 'tambah' ? 'aktif' : '' ?>">+ Tambah Ulasan</a>
    </nav>
  </div>
</header>

<main class="wrap">
<?php if ($flash): ?>
  <div class="flash flash-<?= e($flash['tipe']) ?>" role="status">
    <?= e($flash['pesan']) ?>
    <button type="button" class="flash-tutup" aria-label="Tutup pesan">&times;</button>
  </div>
<?php endif; ?>
