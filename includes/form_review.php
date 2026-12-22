<?php
/**
 * Form ulasan (dipakai tambah.php dan edit.php).
 * Variabel yang dibutuhkan:
 *   $data       : nilai field saat ini
 *   $errors     : pesan error per field
 *   $kota_list  : daftar kota dari database
 *   $mode       : 'tambah' atau 'edit'
 *   $foto_lama_list : foto yang sudah ada (mode edit)
 *   $hapus_dipilih  : id foto lama yang dicentang untuk dihapus
 */
$foto_lama_list = $foto_lama_list ?? [];
$hapus_dipilih  = $hapus_dipilih ?? [];
$err = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? '<p class="pesan-error">' . e($errors[$f]) . '</p>' : '';
};
$kelas_err = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? ' ada-error' : '';
};
?>
<form method="post" enctype="multipart/form-data" class="form" id="form-ulasan" data-kurs="<?= KURS_RUPIAH ?>" novalidate>
  <?= csrf_field() ?>

  <div class="form-grid">
    <div class="field<?= $kelas_err('nama_makanan') ?>">
      <label for="nama_makanan">Nama makanan</label>
      <input type="text" id="nama_makanan" name="nama_makanan" maxlength="100" required
             placeholder="Contoh: Hot Pot Sichuan" value="<?= e($data['nama_makanan']) ?>">
      <?= $err('nama_makanan') ?>
    </div>

    <div class="field<?= $kelas_err('tempat') ?>">
      <label for="tempat">Tempat makan</label>
      <input type="text" id="tempat" name="tempat" maxlength="100" required
             placeholder="Contoh: Dekat stasiun Chunxi Road" value="<?= e($data['tempat']) ?>">
      <?= $err('tempat') ?>
    </div>

    <div class="field<?= $kelas_err('city_id') ?>">
      <label for="city_id">Kota</label>
      <select id="city_id" name="city_id" required>
        <option value="">Pilih kota</option>
        <?php foreach ($kota_list as $k): ?>
          <option value="<?= (int) $k['id'] ?>" <?= (string) $data['city_id'] === (string) $k['id'] ? 'selected' : '' ?>>
            <?= e($k['nama_kota']) ?>
          </option>
        <?php endforeach; ?>
        <option value="__baru" <?= $data['city_id'] === '__baru' ? 'selected' : '' ?>>+ Kota lain...</option>
      </select>
      <input type="text" id="kota_baru" name="kota_baru" maxlength="60" placeholder="Tulis nama kota"
             value="<?= e($data['kota_baru']) ?>" <?= $data['city_id'] === '__baru' ? '' : 'hidden' ?>>
      <?= $err('city_id') ?>
    </div>

    <div class="field<?= $kelas_err('tipe') ?>">
      <label for="tipe">Tipe makanan</label>
      <select id="tipe" name="tipe" required>
        <?php foreach (OPSI_TIPE as $nilai => $label): ?>
          <option value="<?= e($nilai) ?>" <?= $data['tipe'] === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('tipe') ?>
    </div>

    <div class="field<?= $kelas_err('harga') ?>">
      <label for="harga">Harga (yuan)</label>
      <input type="number" id="harga" name="harga" min="0" max="100000" step="1" required
             placeholder="Contoh: 45" value="<?= e($data['harga']) ?>">
      <small class="catatan-rating" id="konversi"></small>
      <?= $err('harga') ?>
    </div>

    <div class="field<?= $kelas_err('tanggal') ?>">
      <label for="tanggal">Tanggal makan</label>
      <input type="date" id="tanggal" name="tanggal" required value="<?= e($data['tanggal']) ?>">
      <?= $err('tanggal') ?>
    </div>

    <div class="field<?= $kelas_err('rating') ?>">
      <span class="label-teks" id="lbl-rating">Rating</span>
      <?php
        // 10 pilihan (0,5 sampai 5). Urutan dibalik di HTML, ditampilkan berurutan lewat CSS.
        $rating_sekarang = $data['rating'] === '' ? null : (float) str_replace(',', '.', $data['rating']);
      ?>
      <div class="rating-input" role="radiogroup" aria-labelledby="lbl-rating">
        <?php for ($n = 10; $n >= 1; $n--):
            $nilai = $n / 2;                         // 5, 4.5, 4, ... 0.5
            $setengah = ($n % 2 === 1);              // true untuk 4.5, 3.5, ...
            $id = 'rating' . str_replace('.', '_', (string) $nilai);
        ?>
          <input type="radio" id="<?= $id ?>" name="rating" value="<?= $nilai ?>"
                 <?= $rating_sekarang !== null && abs($rating_sekarang - $nilai) < 0.01 ? 'checked' : '' ?>>
          <label for="<?= $id ?>" class="<?= $setengah ? 'sisi-kiri' : 'sisi-kanan' ?>"
                 title="<?= e(format_rating($nilai)) ?> bintang"><span class="sr-only"><?= e(format_rating($nilai)) ?> bintang</span></label>
        <?php endfor; ?>
      </div>
      <small class="catatan-rating" id="teks-rating"></small>
      <?= $err('rating') ?>
    </div>

    <div class="field<?= $kelas_err('rekomendasi') ?>">
      <label for="rekomendasi">Rekomendasi</label>
      <select id="rekomendasi" name="rekomendasi" required>
        <?php foreach (OPSI_REKOMENDASI as $nilai => $label): ?>
          <option value="<?= e($nilai) ?>" <?= $data['rekomendasi'] === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('rekomendasi') ?>
    </div>

    <div class="field<?= $kelas_err('halal') ?>">
      <label for="halal">Status halal</label>
      <select id="halal" name="halal" required>
        <?php foreach (OPSI_HALAL as $nilai => $label): ?>
          <option value="<?= e($nilai) ?>" <?= $data['halal'] === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('halal') ?>
    </div>
  </div>

  <div class="field<?= $kelas_err('ulasan') ?>">
    <label for="ulasan">Ulasan singkat <small class="hitung" id="hitung-ulasan">0/1000</small></label>
    <textarea id="ulasan" name="ulasan" rows="4" maxlength="1000" required
              placeholder="Rasanya bagaimana, cocok untuk siapa, kenapa direkomendasikan?"><?= e($data['ulasan']) ?></textarea>
    <?= $err('ulasan') ?>
  </div>

  <div class="field<?= $kelas_err('tips') ?>">
    <label for="tips">Tips <small>(opsional)</small></label>
    <input type="text" id="tips" name="tips" maxlength="255"
           placeholder="Contoh: Pesan kuah setengah pedas" value="<?= e($data['tips']) ?>">
    <?= $err('tips') ?>
  </div>

  <div class="field<?= $kelas_err('foto') ?>">
    <?php if ($mode === 'edit' && $foto_lama_list): ?>
      <span class="label-teks">Foto saat ini <small>(klik tombol "Hapus" pada foto yang salah)</small></span>
      <div class="foto-lama" id="foto-lama">
        <?php foreach ($foto_lama_list as $f): ?>
          <div class="foto-lama-item">
            <img src="uploads/<?= e($f['file']) ?>" alt="Foto ulasan" loading="lazy">
            <label class="tombol-hapus-foto">
              <input type="checkbox" name="hapus_foto[]" value="<?= (int) $f['id'] ?>" class="sr-only"
                     <?= in_array((int) $f['id'], $hapus_dipilih, true) ? 'checked' : '' ?>>
              <span class="t-hapus">&#10005; Hapus</span>
              <span class="t-batal">&#8634; Batal</span>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
      <small class="catatan-rating">Foto yang ditandai baru terhapus setelah Anda menekan "Simpan Perubahan". Ulasan harus punya minimal 1 foto, jadi tambahkan foto pengganti dulu bila ingin menghapus semuanya.</small>
    <?php endif; ?>

    <label for="foto"><?= $mode === 'edit' ? 'Tambah foto baru' : 'Foto makanan' ?>
      <small>(bisa pilih beberapa; JPG/PNG/WEBP, ukuran dan rasio bebas, maks. <?= UPLOAD_MAKS / 1048576 ?> MB per foto, total maks. <?= MAKS_FOTO ?> foto)</small></label>
    <input type="file" id="foto" name="foto[]" multiple accept="image/jpeg,image/png,image/webp"
           data-maks="<?= MAKS_FOTO ?>" data-maks-mb="<?= UPLOAD_MAKS / 1048576 ?>" data-ada="<?= count($foto_lama_list) ?>"
           <?= $mode === 'tambah' ? 'required' : '' ?>>
    <?= $err('foto') ?>
    <div class="pratinjau-grid" id="pratinjau" hidden></div>
    <small class="catatan-rating" id="catatan-pratinjau" hidden>Salah pilih? Klik tanda &#10005; di pojok foto untuk membatalkannya. Memilih foto lagi akan menambah, bukan mengganti.</small>
  </div>

  <div class="form-aksi">
    <button type="submit" class="tombol tombol-merah"><?= $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Ulasan' ?></button>
    <a class="tombol tombol-garis" href="index.php">Batal</a>
  </div>
</form>
