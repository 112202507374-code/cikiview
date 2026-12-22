<?php
/**
 * Halaman detail satu ulasan: slider foto, rating, harga (yuan dan rupiah),
 * ulasan lengkap, tips, serta tombol edit dan hapus.
 */
require_once __DIR__ . '/includes/koneksi.php';   // koneksi PDO ke MySQL ($pdo)
require_once __DIR__ . '/includes/fungsi.php';    // fungsi bantu tampilan dan keamanan

// Parameter id dari URL divalidasi sebagai bilangan bulat sebelum dipakai
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('Ulasan tidak ditemukan.');
}

// Prepared statement: nilai $id dikirim terpisah dari SQL sehingga aman dari SQL injection
$stmt = $pdo->prepare('SELECT r.*, c.nama_kota
                       FROM reviews r JOIN cities c ON c.id = r.city_id
                       WHERE r.id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) {
    http_response_code(404);
    exit('Ulasan tidak ditemukan.');
}

// Semua foto milik ulasan ini, sudah terurut; dipakai untuk slider
$foto_list = ambil_foto_review($pdo, (int) $r['id']);
$jumlah    = count($foto_list);

$judul_halaman = $r['nama_makanan'];
$menu_aktif    = '';
include __DIR__ . '/includes/header.php';
?>

<?php /* Jejak navigasi (breadcrumb) */ ?>
<nav class="remah" aria-label="Navigasi halaman">
  <a href="index.php">Beranda</a> <span aria-hidden="true">/</span> <span><?= e($r['nama_makanan']) ?></span>
</nav>

<?php /* Kolom kiri: foto. Kolom kanan: isi ulasan */ ?>
<article class="detail">
  <div class="detail-foto">
    <?php /* Slider hanya dibuat bila ada foto; tombol dan titik hanya bila foto lebih dari satu (mulaiSlider di script.js) */ ?>
    <?php if ($jumlah > 0): ?>
      <div class="slider" tabindex="0" role="region" aria-roledescription="carousel"
           aria-label="Foto <?= e($r['nama_makanan']) ?>">
        <div class="slider-track">
          <?php foreach ($foto_list as $i => $f): ?>
            <img class="slide" src="uploads/<?= e($f['file']) ?>"
                 alt="Foto <?= $i + 1 ?> dari <?= $jumlah ?>: <?= e($r['nama_makanan']) ?>"
                 <?= $i > 0 ? 'loading="lazy"' : '' ?>>
          <?php endforeach; ?>
        </div>
        <?php if ($jumlah > 1): ?>
          <button type="button" class="slider-btn slider-prev" aria-label="Foto sebelumnya">&#8249;</button>
          <button type="button" class="slider-btn slider-next" aria-label="Foto berikutnya">&#8250;</button>
          <span class="slider-hitung" aria-live="polite">1 / <?= $jumlah ?></span>
          <div class="slider-titik">
            <?php for ($i = 0; $i < $jumlah; $i++): ?>
              <button type="button" class="titik<?= $i === 0 ? ' aktif' : '' ?>" aria-label="Foto <?= $i + 1 ?>"></button>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <span class="foto-kosong">味</span>
    <?php endif; ?>
    <span class="badge badge-<?= e($r['rekomendasi']) ?>"><?= e(OPSI_REKOMENDASI[$r['rekomendasi']]) ?></span>
  </div>

  <div class="detail-isi">
    <h1><?= e($r['nama_makanan']) ?></h1>
    <p class="meta"><?= e($r['nama_kota']) ?> &middot; <?= e($r['tempat']) ?> &middot; <?= e(format_tanggal($r['tanggal'])) ?></p>

    <?php /* Harga asli dalam yuan, ditambah perkiraan rupiah memakai KURS_RUPIAH */ ?>
    <div class="baris besar">
      <?= bintang_html($r['rating']) ?>
      <span class="angka-rating"><?= e(format_rating($r['rating'])) ?>/5</span>
      <span class="harga"><?= format_yuan($r['harga']) ?></span>
      <span class="harga-rp">≈ <?= e(format_rupiah($r['harga'])) ?> <small>(kurs ¥1 = <?= e(format_rupiah(1)) ?>)</small></span>
    </div>

    <div class="chip-baris">
      <span class="chip chip-tipe"><?= e(OPSI_TIPE[$r['tipe']]) ?></span>
      <span class="chip chip-<?= e($r['halal']) ?>"><?= e(OPSI_HALAL[$r['halal']]) ?></span>
    </div>

    <?php /* nl2br menjaga baris baru; e() mencegah XSS dari teks yang diketik pengguna */ ?>
    <h2 class="sub">Ulasan</h2>
    <p class="ulasan"><?= nl2br(e($r['ulasan'])) ?></p>

    <?php if ($r['tips']): ?>
      <div class="tips"><strong>Tips:</strong> <?= e($r['tips']) ?></div>
    <?php endif; ?>

    <div class="form-aksi">
      <a class="tombol tombol-emas" href="edit.php?id=<?= (int) $r['id'] ?>">Edit</a>
      <?php /* Hapus memakai POST + token CSRF, dengan konfirmasi dari JavaScript (data-konfirmasi) */ ?>
      <form method="post" action="hapus.php" data-konfirmasi="Hapus ulasan &quot;<?= e($r['nama_makanan']) ?>&quot;? Tindakan ini tidak bisa dibatalkan.">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button type="submit" class="tombol tombol-bahaya">Hapus</button>
      </form>
      <a class="tombol tombol-garis" href="index.php">Kembali</a>
    </div>
  </div>
</article>

<?php include __DIR__ . '/includes/footer.php'; ?>
