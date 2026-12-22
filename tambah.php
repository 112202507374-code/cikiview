<?php
/**
 * Halaman tambah ulasan.
 * Alur: tampilkan form (GET) -> kirim form (POST) -> cek CSRF -> bersihkan input
 *       -> validasi -> simpan ke database dan upload foto -> arahkan ke halaman detail.
 */
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/includes/review_proses.php';

// Daftar kota untuk pilihan pada form; $id_kota dipakai untuk memvalidasi pilihan yang dikirim
$kota_list = $pdo->query('SELECT id, nama_kota FROM cities ORDER BY nama_kota')->fetchAll();
$id_kota   = array_map('intval', array_column($kota_list, 'id'));

// Nilai awal form
$data = [
    'nama_makanan' => '', 'city_id' => '', 'kota_baru' => '', 'tempat' => '',
    'harga' => '', 'rating' => '', 'tipe' => 'main', 'rekomendasi' => 'boleh',
    'halal' => 'tidak_tahu', 'ulasan' => '', 'tips' => '', 'tanggal' => date('Y-m-d'),
];
$errors = [];

// Form dikirim: proses data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Tolak permintaan tanpa token CSRF yang benar
    if (!csrf_valid()) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    // Ambil dan bersihkan input, lalu validasi data teks dan foto di sisi server
    $data   = ambil_input_review($_POST);
    $berkas = susun_file($_FILES['foto'] ?? null);
    $errors = validasi_review($data, $id_kota) + validasi_foto($berkas, 0);

    // Bila valid, simpan ulasan dan foto dalam satu transaksi: jika ada yang gagal, semuanya dibatalkan
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $city_id = tentukan_id_kota($pdo, $data);
            $sql = 'INSERT INTO reviews
                    (nama_makanan, city_id, tempat, harga, rating, tipe, rekomendasi,
                     halal, ulasan, tips, tanggal)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $pdo->prepare($sql)->execute([
                $data['nama_makanan'], $city_id, $data['tempat'], (int) $data['harga'],
                (float) $data['rating'], $data['tipe'], $data['rekomendasi'],
                $data['halal'], $data['ulasan'], $data['tips'] !== '' ? $data['tips'] : null,
                $data['tanggal'],
            ]);
            $review_id = (int) $pdo->lastInsertId();
            simpan_foto_review($pdo, $review_id, $berkas);
            $pdo->commit();

            // Pesan sukses disimpan sementara (flash) lalu ditampilkan di halaman berikutnya
            set_flash('sukses', 'Ulasan berhasil ditambahkan.');
            header('Location: detail.php?id=' . $review_id);
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['umum'] = $ex instanceof RuntimeException
                ? $ex->getMessage()
                : 'Data gagal disimpan. Coba lagi.';
        }
    }
}

// Pengaturan untuk header dan form bersama (dipakai juga oleh edit.php)
$judul_halaman = 'Tambah Ulasan';
$menu_aktif    = 'tambah';
$mode          = 'tambah';
$foto_lama_list = [];
$hapus_dipilih  = [];
include __DIR__ . '/includes/header.php';
?>
<section class="halaman-form">
  <h1 class="judul-halaman">Tambah Ulasan Makanan</h1>
  <?php if (isset($errors['umum'])): ?>
    <div class="flash flash-error"><?= e($errors['umum']) ?></div>
  <?php endif; ?>
  <?php include __DIR__ . '/includes/form_review.php'; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
