<?php
/**
 * Halaman edit ulasan. Mirip tambah.php, tetapi form diisi dulu dengan data lama dari database.
 * Foto lama bisa dicentang untuk dihapus dan foto baru bisa ditambahkan (minimal 1 foto tersisa).
 */
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/includes/review_proses.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('Ulasan tidak ditemukan.');
}

// Ambil ulasan yang akan diedit (prepared statement)
$stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ?');
$stmt->execute([$id]);
$review = $stmt->fetch();
if (!$review) {
    http_response_code(404);
    exit('Ulasan tidak ditemukan.');
}

$kota_list      = $pdo->query('SELECT id, nama_kota FROM cities ORDER BY nama_kota')->fetchAll();
$id_kota        = array_map('intval', array_column($kota_list, 'id'));
$foto_lama_list = ambil_foto_review($pdo, $id);
$id_foto_lama   = array_map('intval', array_column($foto_lama_list, 'id'));
$hapus_dipilih  = [];

// Nilai awal form diambil dari database
$data = [
    'nama_makanan' => $review['nama_makanan'], 'city_id' => (string) $review['city_id'],
    'kota_baru' => '', 'tempat' => $review['tempat'], 'harga' => (string) $review['harga'],
    'rating' => (string) $review['rating'], 'tipe' => $review['tipe'], 'rekomendasi' => $review['rekomendasi'],
    'halal' => $review['halal'],
    'ulasan' => $review['ulasan'], 'tips' => (string) $review['tips'],
    'tanggal' => $review['tanggal'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $data   = ambil_input_review($_POST);
    $berkas = susun_file($_FILES['foto'] ?? null);

    // Foto lama yang dicentang untuk dihapus (hanya milik ulasan ini)
    $hapus_dipilih = array_values(array_intersect(
        array_map('intval', (array) ($_POST['hapus_foto'] ?? [])),
        $id_foto_lama
    ));
    $sisa_lama = count($id_foto_lama) - count($hapus_dipilih);

    $errors = validasi_review($data, $id_kota) + validasi_foto($berkas, $sisa_lama);

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $city_id = tentukan_id_kota($pdo, $data);
            $sql = 'UPDATE reviews SET nama_makanan = ?, city_id = ?, tempat = ?, harga = ?,
                    rating = ?, tipe = ?, rekomendasi = ?, halal = ?, ulasan = ?,
                    tips = ?, tanggal = ? WHERE id = ?';
            $pdo->prepare($sql)->execute([
                $data['nama_makanan'], $city_id, $data['tempat'], (int) $data['harga'],
                (float) $data['rating'], $data['tipe'], $data['rekomendasi'],
                $data['halal'], $data['ulasan'], $data['tips'] !== '' ? $data['tips'] : null,
                $data['tanggal'], $id,
            ]);

            simpan_foto_review($pdo, $id, $berkas);

            // Hapus foto lama yang dicentang
            $file_dihapus = [];
            foreach ($foto_lama_list as $f) {
                if (in_array((int) $f['id'], $hapus_dipilih, true)) {
                    $pdo->prepare('DELETE FROM review_photos WHERE id = ?')->execute([$f['id']]);
                    $file_dihapus[] = $f['file'];
                }
            }
            $pdo->commit();

            // File dihapus dari disk hanya setelah database berhasil diubah
            foreach ($file_dihapus as $nama) {
                hapus_foto($nama);
            }
            set_flash('sukses', 'Ulasan berhasil diperbarui.');
            header('Location: detail.php?id=' . $id);
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['umum'] = $ex instanceof RuntimeException
                ? $ex->getMessage()
                : 'Perubahan gagal disimpan. Coba lagi.';
        }
    }
}

$judul_halaman = 'Edit Ulasan';
$menu_aktif    = '';
$mode          = 'edit';
include __DIR__ . '/includes/header.php';
?>
<section class="halaman-form">
  <h1 class="judul-halaman">Edit Ulasan</h1>
  <?php if (isset($errors['umum'])): ?>
    <div class="flash flash-error"><?= e($errors['umum']) ?></div>
  <?php endif; ?>
  <?php include __DIR__ . '/includes/form_review.php'; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
