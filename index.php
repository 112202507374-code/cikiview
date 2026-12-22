<?php
/**
 * Beranda: menampilkan semua ulasan makanan dalam bentuk kartu.
 * Data diambil dari database oleh PHP, sedangkan pencarian, filter, dan pengurutan
 * dijalankan di browser oleh js/script.js (tanpa memuat ulang halaman).
 */
require_once __DIR__ . '/includes/koneksi.php';   // koneksi PDO ke MySQL ($pdo)
require_once __DIR__ . '/includes/fungsi.php';    // fungsi bantu: e(), format_rupiah(), dll.

// Ambil semua ulasan beserta nama kotanya (filter dan urut dilakukan di JS)
$sql = 'SELECT r.*, c.nama_kota,
        (SELECT p.file FROM review_photos p WHERE p.review_id = r.id ORDER BY p.urutan, p.id LIMIT 1) AS foto_sampul,
        (SELECT COUNT(*) FROM review_photos p WHERE p.review_id = r.id) AS jumlah_foto
        FROM reviews r
        JOIN cities c ON c.id = r.city_id
        ORDER BY r.tanggal DESC, r.id DESC';
$reviews   = $pdo->query($sql)->fetchAll();
// Daftar kota yang sudah punya ulasan, dipakai sebagai pilihan pada filter kota
$kota_list = $pdo->query('SELECT DISTINCT c.nama_kota FROM cities c
                          JOIN reviews r ON r.city_id = c.id
                          ORDER BY c.nama_kota')->fetchAll(PDO::FETCH_COLUMN);

// Statistik ringkas
// Jumlah ulasan, jumlah kota, dan rata-rata rating untuk banner di bagian atas
$total  = count($reviews);
$rata   = $total ? array_sum(array_column($reviews, 'rating')) / $total : 0;
$jumlah_kota = count($kota_list);

// Filter awal dari URL (misalnya menu "Wajib Coba")
// Nilai dibatasi pada pilihan yang valid (whitelist) agar input dari URL aman
$rek_awal = $_GET['rek'] ?? '';
if (!array_key_exists($rek_awal, OPSI_REKOMENDASI)) {
    $rek_awal = '';
}

$judul_halaman = 'Beranda';
$menu_aktif    = $rek_awal === 'wajib' ? 'wajib' : 'beranda';
include __DIR__ . '/includes/header.php';
?>

<?php /* Banner pembuka: judul, lampion hiasan, dan ringkasan statistik */ ?>
<section class="hero">
  <div>
    <span class="alis" lang="zh">美食日记</span>
    <h1>Di Cina Kita Review</h1>
    <p>Review &amp; rekomendasi makanan yang saya coba selama di China: rasa, harga, dan apakah layak dicoba.</p>
  </div>
  <div class="lentera-pasang" aria-hidden="true">
    <svg class="lentera lentera-a" width="44" height="78" viewBox="0 0 44 78" aria-hidden="true">
      <line x1="22" y1="0" x2="22" y2="9" stroke="#d4af37" stroke-width="1.5"/>
      <rect x="14" y="8" width="16" height="5" rx="1" fill="#d4af37"/>
      <ellipse cx="22" cy="33" rx="19" ry="20" fill="#c0282b" stroke="#d4af37" stroke-width="1.2"/>
      <path d="M22 13 C 9 23, 9 43, 22 53 M22 13 C 35 23, 35 43, 22 53" fill="none" stroke="#e8c85a" stroke-opacity=".55"/>
      <rect x="14" y="53" width="16" height="5" rx="1" fill="#d4af37"/>
      <path d="M17 58 V67 M22 58 V73 M27 58 V67" stroke="#d4af37" stroke-width="1.4"/>
    </svg>
    <svg class="lentera lentera-b" width="44" height="70" viewBox="0 0 44 70" aria-hidden="true">
      <line x1="22" y1="0" x2="22" y2="9" stroke="#d4af37" stroke-width="1.5"/>
      <rect x="14" y="8" width="16" height="5" rx="1" fill="#d4af37"/>
      <ellipse cx="22" cy="29" rx="19" ry="16" fill="#c0282b" stroke="#d4af37" stroke-width="1.2"/>
      <path d="M22 13 C 9 21, 9 37, 22 45 M22 13 C 35 21, 35 37, 22 45" fill="none" stroke="#e8c85a" stroke-opacity=".55"/>
      <rect x="14" y="45" width="16" height="5" rx="1" fill="#d4af37"/>
      <path d="M17 50 V59 M22 50 V65 M27 50 V59" stroke="#d4af37" stroke-width="1.4"/>
    </svg>
  </div>
  <ul class="statistik" aria-label="Ringkasan">
    <li><strong><?= $total ?></strong><span>Ulasan</span></li>
    <li><strong><?= $jumlah_kota ?></strong><span>Kota</span></li>
    <li><strong><?= number_format($rata, 1, ',', '.') ?></strong><span>Rata-rata ★</span></li>
  </ul>
</section>

<?php /* Kolom pencarian dan filter; ditangani oleh mulaiFilter() di js/script.js */ ?>
<section class="filter" aria-label="Filter dan pencarian">
  <input type="search" id="cari" placeholder="Cari makanan, tempat, atau kata di ulasan..." aria-label="Cari ulasan">

  <select id="f-kota" aria-label="Filter kota">
    <option value="">Semua kota</option>
    <?php foreach ($kota_list as $k): ?>
      <option value="<?= e($k) ?>"><?= e($k) ?></option>
    <?php endforeach; ?>
  </select>

  <select id="f-tipe" aria-label="Filter tipe makanan">
    <option value="">Tipe makanan</option>
    <?php foreach (OPSI_TIPE as $nilai => $label): ?>
      <option value="<?= e($nilai) ?>"><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>

  <select id="f-rek" aria-label="Filter rekomendasi">
    <option value="">Rekomendasi</option>
    <?php foreach (OPSI_REKOMENDASI as $nilai => $label): ?>
      <option value="<?= e($nilai) ?>" <?= $rek_awal === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>

  <select id="f-halal" aria-label="Filter halal">
    <option value="">Status halal</option>
    <?php foreach (OPSI_HALAL as $nilai => $label): ?>
      <option value="<?= e($nilai) ?>"><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>

  <select id="urut" aria-label="Urutkan">
    <option value="terbaru">Terbaru</option>
    <option value="rating">Rating tertinggi</option>
    <option value="murah">Harga termurah</option>
    <option value="mahal">Harga termahal</option>
  </select>
</section>

<?php /* Jumlah hasil dan informasi kurs yuan ke rupiah */ ?>
<div class="info-hasil">
  <div class="info-kiri">
    <span id="jumlah-hasil" aria-live="polite"><?= $total ?> ulasan</span>
    <button type="button" id="reset" class="tombol-teks" hidden>Reset filter</button>
  </div>
  <span class="kurs-info">Kurs: ¥1 ≈ <?= e(format_rupiah(1)) ?></span>
</div>

<?php if ($total === 0): ?>
  <div class="kosong">
    <p>Belum ada ulasan.</p>
    <a href="tambah.php" class="tombol tombol-merah">Tambah ulasan pertama</a>
  </div>
<?php else: ?>
  <?php /* Setiap kartu menyimpan data-* agar JavaScript bisa memfilter dan mengurutkan tanpa query ulang */ ?>
  <div class="grid" id="grid">
    <?php foreach ($reviews as $r): ?>
      <article class="kartu"
               data-teks="<?= e(mb_strtolower($r['nama_makanan'] . ' ' . $r['tempat'] . ' ' . $r['ulasan'] . ' ' . $r['nama_kota'], 'UTF-8')) ?>"
               data-kota="<?= e($r['nama_kota']) ?>"
               data-tipe="<?= e($r['tipe']) ?>"
               data-rek="<?= e($r['rekomendasi']) ?>"
               data-halal="<?= e($r['halal']) ?>"
               data-harga="<?= (int) $r['harga'] ?>"
               data-rating="<?= (float) $r['rating'] ?>"
               data-urutan="<?= (int) $r['id'] ?>">
        <?php /* Foto sampul = foto pertama; bila belum ada foto, tampil huruf 味 sebagai pengganti */ ?>
        <a class="kartu-foto" href="detail.php?id=<?= (int) $r['id'] ?>" tabindex="-1" aria-hidden="true">
          <?php if ($r['foto_sampul']): ?>
            <img src="uploads/<?= e($r['foto_sampul']) ?>" alt="" loading="lazy">
          <?php else: ?>
            <span class="foto-kosong">味</span>
          <?php endif; ?>
          <?php if ((int) $r['jumlah_foto'] > 1): ?>
            <span class="badge-foto"><?= (int) $r['jumlah_foto'] ?> foto</span>
          <?php endif; ?>
          <span class="badge badge-<?= e($r['rekomendasi']) ?>"><?= e(OPSI_REKOMENDASI[$r['rekomendasi']]) ?></span>
        </a>
        <div class="kartu-isi">
          <h2><a href="detail.php?id=<?= (int) $r['id'] ?>"><?= e($r['nama_makanan']) ?></a></h2>
          <p class="meta"><?= e($r['nama_kota']) ?> &middot; <?= e($r['tempat']) ?></p>
          <div class="baris">
            <?= bintang_html($r['rating']) ?>
            <span class="harga"><?= format_yuan($r['harga']) ?><small>≈ <?= e(format_rupiah($r['harga'])) ?></small></span>
          </div>
          <div class="chip-baris">
            <span class="chip chip-tipe"><?= e(OPSI_TIPE[$r['tipe']]) ?></span>
            <span class="chip chip-<?= e($r['halal']) ?>"><?= e(OPSI_HALAL[$r['halal']]) ?></span>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php /* Pesan saat filter tidak menemukan hasil; ditampilkan oleh JavaScript */ ?>
  <div class="kosong" id="kosong-filter" hidden>
    <p>Tidak ada ulasan yang cocok dengan filter.</p>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
