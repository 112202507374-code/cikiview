<?php
/**
 * Pengambilan dan validasi input form ulasan (dipakai tambah.php dan edit.php).
 */
require_once __DIR__ . '/fungsi.php';

/** Ambil dan bersihkan semua input dari form. */
function ambil_input_review(array $p): array
{
    return [
        'nama_makanan' => bersih($p['nama_makanan'] ?? ''),
        'city_id'      => bersih($p['city_id'] ?? ''),
        'kota_baru'    => bersih($p['kota_baru'] ?? ''),
        'tempat'       => bersih($p['tempat'] ?? ''),
        'harga'        => bersih($p['harga'] ?? ''),
        'rating'       => str_replace(',', '.', bersih($p['rating'] ?? '')),
        'tipe'         => (string) ($p['tipe'] ?? ''),
        'rekomendasi'  => (string) ($p['rekomendasi'] ?? ''),
        'halal'        => (string) ($p['halal'] ?? ''),
        'ulasan'       => bersih_panjang($p['ulasan'] ?? ''),
        'tips'         => bersih($p['tips'] ?? ''),
        'tanggal'      => bersih($p['tanggal'] ?? ''),
    ];
}

/**
 * Validasi di sisi server.
 * @param array $d         hasil ambil_input_review()
 * @param array $id_kota   daftar id kota yang valid
 * @return array daftar pesan error per field
 */
function validasi_review(array $d, array $id_kota): array
{
    $err = [];

    if ($d['nama_makanan'] === '' || mb_strlen($d['nama_makanan']) > 100) {
        $err['nama_makanan'] = 'Nama makanan wajib diisi (maksimal 100 karakter).';
    }

    if ($d['city_id'] === '__baru') {
        if ($d['kota_baru'] === '' || mb_strlen($d['kota_baru']) > 60) {
            $err['city_id'] = 'Tulis nama kota baru (maksimal 60 karakter).';
        }
    } elseif (!ctype_digit($d['city_id']) || !in_array((int) $d['city_id'], $id_kota, true)) {
        $err['city_id'] = 'Pilih kota dari daftar.';
    }

    if ($d['tempat'] === '' || mb_strlen($d['tempat']) > 100) {
        $err['tempat'] = 'Nama tempat makan wajib diisi (maksimal 100 karakter).';
    }

    if (!ctype_digit($d['harga']) || (int) $d['harga'] > 100000) {
        $err['harga'] = 'Harga harus berupa angka bulat (yuan), 0 sampai 100000.';
    }

    // Rating 0.5 sampai 5, kelipatan 0.5
    if (!preg_match('/^[0-5](\.[05])?$/', $d['rating'])
        || (float) $d['rating'] < 0.5 || (float) $d['rating'] > 5) {
        $err['rating'] = 'Pilih rating 0,5 sampai 5 bintang.';
    }

    if (!array_key_exists($d['tipe'], OPSI_TIPE)) {
        $err['tipe'] = 'Pilih tipe makanan.';
    }
    if (!array_key_exists($d['rekomendasi'], OPSI_REKOMENDASI)) {
        $err['rekomendasi'] = 'Pilih salah satu rekomendasi.';
    }
    if (!array_key_exists($d['halal'], OPSI_HALAL)) {
        $err['halal'] = 'Pilih status halal.';
    }

    $panjang_ulasan = mb_strlen($d['ulasan']);
    if ($panjang_ulasan < 10 || $panjang_ulasan > 1000) {
        $err['ulasan'] = 'Ulasan 10 sampai 1000 karakter.';
    }

    if (mb_strlen($d['tips']) > 255) {
        $err['tips'] = 'Tips maksimal 255 karakter.';
    }

    $tgl = DateTime::createFromFormat('Y-m-d', $d['tanggal']);
    if (!$tgl || $tgl->format('Y-m-d') !== $d['tanggal']) {
        $err['tanggal'] = 'Tanggal tidak valid.';
    }

    return $err;
}

/**
 * Validasi foto.
 * @param array $berkas     daftar foto baru (hasil susun_file)
 * @param int   $sisa_lama  jumlah foto lama yang dipertahankan (0 saat tambah)
 */
function validasi_foto(array $berkas, int $sisa_lama = 0): array
{
    $total = $sisa_lama + count($berkas);
    if ($total < 1) {
        return ['foto' => 'Ulasan harus punya minimal 1 foto. Pilih foto pengganti dulu sebelum menghapus yang lama.'];
    }
    if ($total > MAKS_FOTO) {
        return ['foto' => 'Maksimal ' . MAKS_FOTO . ' foto per ulasan.'];
    }
    foreach ($berkas as $file) {
        $masalah = cek_foto($file);
        if ($masalah !== null) {
            return ['foto' => 'Foto "' . $file['name'] . '": ' . $masalah];
        }
    }
    return [];
}

/**
 * Ubah pilihan kota menjadi id kota. Jika kota baru, simpan dulu ke tabel cities.
 */
function tentukan_id_kota(PDO $pdo, array $d): int
{
    if ($d['city_id'] !== '__baru') {
        return (int) $d['city_id'];
    }
    $cari = $pdo->prepare('SELECT id FROM cities WHERE nama_kota = ?');
    $cari->execute([$d['kota_baru']]);
    $ada = $cari->fetchColumn();
    if ($ada) {
        return (int) $ada;
    }
    $tambah = $pdo->prepare('INSERT INTO cities (nama_kota) VALUES (?)');
    $tambah->execute([$d['kota_baru']]);
    return (int) $pdo->lastInsertId();
}
