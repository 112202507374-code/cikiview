<?php
/**
 * Fungsi bantu: sanitasi, CSRF, flash message, upload foto, dan label.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pilihan yang diizinkan (whitelist) beserta labelnya
const OPSI_TIPE = [
    'main'      => 'Main course',
    'appetizer' => 'Appetizer',
    'camilan'   => 'Camilan / street food',
    'dessert'   => 'Dessert',
    'minuman'   => 'Minuman',
];
const OPSI_REKOMENDASI = [
    'wajib' => 'Wajib coba',
    'boleh' => 'Boleh dicoba',
    'tidak' => 'Tidak disarankan',
];
const OPSI_HALAL = [
    'ya'         => 'Halal',
    'tidak'      => 'Non-halal',
    'tidak_tahu' => 'Belum tahu',
];

const UPLOAD_DIR  = __DIR__ . '/../uploads/';
const UPLOAD_MAKS = 8 * 1024 * 1024; // 8 MB per foto (rasio dan resolusi bebas)
const MAKS_FOTO   = 8;               // maksimal foto per ulasan

// Kurs: 1 yuan (CNY) = berapa rupiah. Ubah angka ini bila ingin kurs yang berbeda.
const KURS_RUPIAH = 2650;

/** Escape output agar aman dari XSS. */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/** Bersihkan input teks: buang spasi berlebih. */
function bersih($teks): string
{
    return trim(preg_replace('/\s+/', ' ', (string) $teks));
}

/** Bersihkan teks panjang tetapi pertahankan baris baru. */
function bersih_panjang($teks): string
{
    return trim(str_replace("\r", '', (string) $teks));
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------- Flash message ---------- */
function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Upload foto (banyak foto per ulasan) ---------- */

/** Susun $_FILES['foto'] (satu atau banyak) menjadi daftar file; file kosong diabaikan. */
function susun_file($f): array
{
    if (!is_array($f) || !isset($f['name'])) {
        return [];
    }
    $hasil = [];
    if (is_array($f['name'])) {
        foreach ($f['name'] as $i => $nama) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $hasil[] = [
                'name' => $nama, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
                'error' => $f['error'][$i], 'size' => $f['size'][$i],
            ];
        }
    } elseif ($f['error'] !== UPLOAD_ERR_NO_FILE) {
        $hasil[] = $f;
    }
    return $hasil;
}

/** Cek satu foto. Mengembalikan pesan error, atau null jika foto valid. */
function cek_foto(array $file): ?string
{
    // Ukuran melebihi batas php.ini (upload_max_filesize) juga dilaporkan sebagai error upload
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'ukuran melebihi batas server (' . ini_get('upload_max_filesize') . ').';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'gagal diunggah.';
    }
    if ($file['size'] > UPLOAD_MAKS) {
        return 'ukuran maksimal ' . (UPLOAD_MAKS / 1048576) . ' MB.';
    }
    // Cek tipe asli file, bukan hanya ekstensi
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
        || @getimagesize($file['tmp_name']) === false) {
        return 'format harus JPG, PNG, atau WEBP.';
    }
    return null;
}

/**
 * Simpan satu foto ke folder uploads.
 * @return array [bool sukses, string nama_file_atau_pesan_error]
 */
function simpan_foto(array $file): array
{
    $masalah = cek_foto($file);
    if ($masalah !== null) {
        return [false, 'Foto ' . $masalah];
    }
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

    // Nama acak agar tidak bentrok dan tidak bisa ditebak
    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $nama)) {
        return [false, 'Foto tidak dapat disimpan di server.'];
    }
    return [true, $nama];
}

function hapus_foto(?string $nama): void
{
    if ($nama && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $nama)) {
        $path = UPLOAD_DIR . $nama;
        if (is_file($path)) {
            unlink($path);
        }
    }
}

/** Ambil semua foto sebuah ulasan, berurutan. */
function ambil_foto_review(PDO $pdo, int $review_id): array
{
    $stmt = $pdo->prepare('SELECT id, file FROM review_photos WHERE review_id = ? ORDER BY urutan, id');
    $stmt->execute([$review_id]);
    return $stmt->fetchAll();
}

/**
 * Simpan beberapa foto baru dan catat di tabel review_photos.
 * Jika ada yang gagal, file yang sudah tersimpan dibersihkan lalu error dilempar.
 */
function simpan_foto_review(PDO $pdo, int $review_id, array $berkas): void
{
    $disimpan = [];
    try {
        $cek = $pdo->prepare('SELECT COALESCE(MAX(urutan), 0) FROM review_photos WHERE review_id = ?');
        $cek->execute([$review_id]);
        $urut = (int) $cek->fetchColumn();

        $tambah = $pdo->prepare('INSERT INTO review_photos (review_id, file, urutan) VALUES (?, ?, ?)');
        foreach ($berkas as $file) {
            [$ok, $hasil] = simpan_foto($file);
            if (!$ok) {
                throw new RuntimeException($hasil);
            }
            $disimpan[] = $hasil;
            $tambah->execute([$review_id, $hasil, ++$urut]);
        }
    } catch (Throwable $e) {
        foreach ($disimpan as $nama) {
            hapus_foto($nama);
        }
        throw $e;
    }
}

/* ---------- Tampilan ---------- */
/** Rating (kelipatan 0.5) sebagai teks, contoh 4,5 */
function format_rating($rating): string
{
    return rtrim(rtrim(number_format((float) $rating, 1, ',', ''), '0'), ',');
}

/** Bintang yang bisa terisi setengah. Pengisian diatur lewat variabel CSS --persen. */
function bintang_html($rating): string
{
    $r      = max(0, min(5, (float) $rating));
    $persen = round($r / 5 * 100);
    return '<span class="bintang" role="img" aria-label="Rating ' . e(format_rating($r))
         . ' dari 5" style="--persen: ' . $persen . '%">★★★★★</span>';
}

function format_yuan($angka): string
{
    return '¥' . number_format((int) $angka, 0, ',', '.');
}

/** Harga dalam yuan dikonversi ke rupiah memakai KURS_RUPIAH, contoh: Rp 53.000 */
function format_rupiah($yuan): string
{
    return 'Rp ' . number_format((int) round((float) $yuan * KURS_RUPIAH), 0, ',', '.');
}

/**
 * Pesan bila permintaan POST ditolak. Jika total unggahan melebihi post_max_size,
 * PHP mengosongkan $_POST sehingga token CSRF hilang; kasus ini dijelaskan ke pengguna.
 */
function pesan_kiriman_gagal(): string
{
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        return 'Total ukuran foto melebihi batas server (' . ini_get('post_max_size')
             . '). Kurangi jumlah atau ukuran foto, lalu coba lagi.';
    }
    return 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
}

function format_tanggal(string $tgl): string
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}
