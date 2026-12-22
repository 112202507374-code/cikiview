/**
 * CIKIVIEW - interaksi di sisi klien
 * 1. Filter, pencarian, dan pengurutan kartu (tanpa reload)
 * 2. Form: pratinjau foto, penghitung karakter, kota baru, validasi
 * 3. Konfirmasi hapus dan penutup pesan
 */
(function () {
  'use strict';

  /* ---------- Umum ---------- */
  document.querySelectorAll('.flash-tutup').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      tombol.parentElement.remove();
    });
  });

  document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.dataset.konfirmasi)) {
        ev.preventDefault();
      }
    });
  });

  var grid = document.getElementById('grid');
  if (grid) { mulaiFilter(grid); }

  var formUlasan = document.getElementById('form-ulasan');
  if (formUlasan) { mulaiForm(formUlasan); }

  document.querySelectorAll('.slider').forEach(mulaiSlider);

  /* ==========================================================
     Slider foto (halaman detail)
     Geser dengan jari atau scroll-snap, atau pakai tombol, titik, dan panah keyboard.
     ========================================================== */
  function mulaiSlider(slider) {
    var track  = slider.querySelector('.slider-track');
    var jumlah = track.children.length;
    if (jumlah < 2) { return; }

    var tombolKiri  = slider.querySelector('.slider-prev');
    var tombolKanan = slider.querySelector('.slider-next');
    var titik       = slider.querySelectorAll('.titik');
    var hitung      = slider.querySelector('.slider-hitung');

    function indeksSekarang() {
      return Math.round(track.scrollLeft / track.clientWidth);
    }

    function pergi(i) {
      // Loop: dari foto terakhir kembali ke pertama, dan sebaliknya
      i = (i + jumlah) % jumlah;
      track.scrollTo({ left: i * track.clientWidth, behavior: 'smooth' });
    }

    function perbarui() {
      var i = indeksSekarang();
      titik.forEach(function (t, n) { t.classList.toggle('aktif', n === i); });
      hitung.textContent = (i + 1) + ' / ' + jumlah;
    }

    track.addEventListener('scroll', perbarui, { passive: true });
    tombolKiri.addEventListener('click', function () { pergi(indeksSekarang() - 1); });
    tombolKanan.addEventListener('click', function () { pergi(indeksSekarang() + 1); });
    titik.forEach(function (t, n) { t.addEventListener('click', function () { pergi(n); }); });
    slider.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowLeft')  { ev.preventDefault(); pergi(indeksSekarang() - 1); }
      if (ev.key === 'ArrowRight') { ev.preventDefault(); pergi(indeksSekarang() + 1); }
    });
    window.addEventListener('resize', function () {
      track.scrollTo({ left: indeksSekarang() * track.clientWidth });
    });
  }

  /* ==========================================================
     1. Filter, cari, urutkan
     ========================================================== */
  function mulaiFilter(grid) {
    var kartu     = Array.prototype.slice.call(grid.querySelectorAll('.kartu'));
    var inCari    = document.getElementById('cari');
    var fKota     = document.getElementById('f-kota');
    var fTipe     = document.getElementById('f-tipe');
    var fRek      = document.getElementById('f-rek');
    var fHalal    = document.getElementById('f-halal');
    var urut      = document.getElementById('urut');
    var info      = document.getElementById('jumlah-hasil');
    var tombolReset = document.getElementById('reset');
    var kosong    = document.getElementById('kosong-filter');
    var timer     = null;

    // Simpan urutan asli dari server (terbaru lebih dulu)
    kartu.forEach(function (k, i) { k.dataset.asli = i; });

    function terapkan() {
      var kata  = inCari.value.trim().toLowerCase();
      var nilai = {
        kota: fKota.value, tipe: fTipe.value, rek: fRek.value, halal: fHalal.value
      };

      var tampil = 0;
      kartu.forEach(function (k) {
        var cocok =
          (kata === '' || k.dataset.teks.indexOf(kata) !== -1) &&
          (nilai.kota === '' || k.dataset.kota === nilai.kota) &&
          (nilai.tipe === '' || k.dataset.tipe === nilai.tipe) &&
          (nilai.rek === '' || k.dataset.rek === nilai.rek) &&
          (nilai.halal === '' || k.dataset.halal === nilai.halal);
        k.hidden = !cocok;
        if (cocok) { tampil++; }
      });

      urutkan();

      var total = kartu.length;
      info.textContent = tampil === total
        ? total + ' ulasan'
        : tampil + ' dari ' + total + ' ulasan';
      kosong.hidden = tampil !== 0;

      var aktif = kata !== '' || nilai.kota !== '' || nilai.tipe !== '' || nilai.rek !== '' ||
                  nilai.halal !== '' || urut.value !== 'terbaru';
      tombolReset.hidden = !aktif;
    }

    function urutkan() {
      var mode = urut.value;
      var angka = function (k, kunci) { return parseFloat(k.dataset[kunci]); };
      var pembanding = {
        terbaru: function (a, b) { return angka(a, 'asli') - angka(b, 'asli'); },
        rating:  function (a, b) { return angka(b, 'rating') - angka(a, 'rating') || angka(a, 'asli') - angka(b, 'asli'); },
        murah:   function (a, b) { return angka(a, 'harga') - angka(b, 'harga') || angka(a, 'asli') - angka(b, 'asli'); },
        mahal:   function (a, b) { return angka(b, 'harga') - angka(a, 'harga') || angka(a, 'asli') - angka(b, 'asli'); }
      }[mode];

      kartu.slice().sort(pembanding).forEach(function (k) { grid.appendChild(k); });
    }

    inCari.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(terapkan, 150); // tunda sebentar agar tidak berat saat mengetik
    });
    [fKota, fTipe, fRek, fHalal, urut].forEach(function (el) {
      el.addEventListener('change', terapkan);
    });
    tombolReset.addEventListener('click', function () {
      inCari.value = '';
      fKota.value = fTipe.value = fRek.value = fHalal.value = '';
      urut.value = 'terbaru';
      terapkan();
    });

    terapkan(); // jalankan sekali saat halaman dibuka (mis. dari menu "Wajib Coba")
  }

  /* ==========================================================
     2. Form tambah / edit
     ========================================================== */
  function mulaiForm(form) {
    var kota      = document.getElementById('city_id');
    var kotaBaru  = document.getElementById('kota_baru');
    var ulasan    = document.getElementById('ulasan');
    var hitung    = document.getElementById('hitung-ulasan');
    var foto      = document.getElementById('foto');
    var boxPrev   = document.getElementById('pratinjau');

    // Tampilkan kolom kota baru bila dipilih "+ Kota lain..."
    function aturKotaBaru() {
      var baru = kota.value === '__baru';
      kotaBaru.hidden = !baru;
      if (baru) { kotaBaru.focus(); }
    }
    kota.addEventListener('change', aturKotaBaru);

    // Konversi harga yuan ke rupiah secara langsung saat mengetik
    var inputHarga = document.getElementById('harga');
    var teksKonversi = document.getElementById('konversi');
    var kurs = parseFloat(form.dataset.kurs) || 0;
    function perbaruiKonversi() {
      var yuan = parseInt(inputHarga.value, 10);
      if (isNaN(yuan) || yuan < 0 || !kurs) { teksKonversi.textContent = ''; return; }
      teksKonversi.textContent = '≈ Rp ' + Math.round(yuan * kurs).toLocaleString('id-ID') +
        ' (kurs ¥1 = Rp ' + kurs.toLocaleString('id-ID') + ')';
    }
    inputHarga.addEventListener('input', perbaruiKonversi);
    perbaruiKonversi();

    // Tampilkan nilai rating yang dipilih, contoh "4,5 dari 5"
    var teksRating = document.getElementById('teks-rating');
    function perbaruiRating() {
      var dipilih = form.querySelector('input[name="rating"]:checked');
      teksRating.textContent = dipilih ? dipilih.value.replace('.', ',') + ' dari 5' : '';
    }
    form.querySelectorAll('input[name="rating"]').forEach(function (r) {
      r.addEventListener('change', perbaruiRating);
    });
    perbaruiRating();

    // Penghitung karakter ulasan
    function perbaruiHitung() {
      hitung.textContent = ulasan.value.length + '/1000';
    }
    ulasan.addEventListener('input', perbaruiHitung);
    perbaruiHitung();

    // Foto baru: pilihan menumpuk (memilih lagi = menambah) dan tiap foto bisa dibatalkan satu per satu.
    // Isi <input type="file"> tidak bisa diubah per berkas, jadi daftar dipegang di DataTransfer.
    var catatanPrev = document.getElementById('catatan-pratinjau');
    var terpilih = new DataTransfer();
    var urlPratinjau = [];

    function gambarPratinjau() {
      urlPratinjau.forEach(function (u) { URL.revokeObjectURL(u); });
      urlPratinjau = [];
      boxPrev.innerHTML = '';
      Array.prototype.forEach.call(terpilih.files, function (berkas, n) {
        if (berkas.type.indexOf('image/') !== 0) { return; }
        var url = URL.createObjectURL(berkas);
        urlPratinjau.push(url);

        var item = document.createElement('div');
        item.className = 'pratinjau-item';
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'Pratinjau ' + berkas.name;
        var batal = document.createElement('button');
        batal.type = 'button';
        batal.className = 'pratinjau-batal';
        batal.setAttribute('aria-label', 'Batalkan foto ' + berkas.name);
        batal.title = 'Batalkan foto ini';
        batal.textContent = '\u2715';
        batal.addEventListener('click', function () { buangFoto(n); });
        item.appendChild(img);
        item.appendChild(batal);
        boxPrev.appendChild(item);
      });
      boxPrev.hidden = boxPrev.children.length === 0;
      catatanPrev.hidden = boxPrev.hidden;
    }

    function buangFoto(indeks) {
      var baru = new DataTransfer();
      Array.prototype.forEach.call(terpilih.files, function (berkas, n) {
        if (n !== indeks) { baru.items.add(berkas); }
      });
      terpilih = baru;
      foto.files = terpilih.files;
      bersihkanError(foto);
      gambarPratinjau();
    }

    foto.addEventListener('change', function () {
      var sudah = Array.prototype.map.call(terpilih.files, function (b) {
        return b.name + '|' + b.size + '|' + b.lastModified;
      });
      Array.prototype.forEach.call(foto.files, function (berkas) {
        var kunci = berkas.name + '|' + berkas.size + '|' + berkas.lastModified;
        if (sudah.indexOf(kunci) === -1) { terpilih.items.add(berkas); sudah.push(kunci); }
      });
      foto.files = terpilih.files;
      gambarPratinjau();
    });

    /* ----- Validasi sebelum kirim ----- */
    function pasangError(elemen, pesan) {
      var field = elemen.closest('.field');
      var lama = field.querySelector('.pesan-error');
      if (lama) { lama.remove(); }
      field.classList.add('ada-error');
      var p = document.createElement('p');
      p.className = 'pesan-error';
      p.textContent = pesan;
      field.appendChild(p);
    }

    function bersihkanError(elemen) {
      var field = elemen.closest('.field');
      if (!field) { return; }
      field.classList.remove('ada-error');
      var lama = field.querySelector('.pesan-error');
      if (lama) { lama.remove(); }
    }

    form.addEventListener('input', function (ev) { bersihkanError(ev.target); });
    form.addEventListener('change', function (ev) { bersihkanError(ev.target); });

    form.addEventListener('submit', function (ev) {
      var salah = [];
      var cek = function (elemen, ok, pesan) {
        if (!ok) { salah.push(elemen); pasangError(elemen, pesan); }
      };
      var isi = function (id) { return document.getElementById(id).value.trim(); };

      cek(document.getElementById('nama_makanan'),
          isi('nama_makanan') !== '', 'Nama makanan wajib diisi.');
      cek(document.getElementById('tempat'),
          isi('tempat') !== '', 'Nama tempat makan wajib diisi.');

      if (kota.value === '') {
        cek(kota, false, 'Pilih kota dari daftar.');
      } else if (kota.value === '__baru') {
        cek(kotaBaru, kotaBaru.value.trim() !== '', 'Tulis nama kota baru.');
      }

      var harga = isi('harga');
      cek(document.getElementById('harga'),
          /^\d+$/.test(harga) && Number(harga) <= 100000,
          'Harga harus angka bulat (yuan), 0 sampai 100000.');

      cek(document.getElementById('tanggal'), isi('tanggal') !== '', 'Tanggal wajib diisi.');

      var ratingDipilih = form.querySelector('input[name="rating"]:checked');
      cek(form.querySelector('.rating-input'), !!ratingDipilih, 'Pilih rating 0,5 sampai 5 bintang.');

      var panjang = ulasan.value.trim().length;
      cek(ulasan, panjang >= 10 && panjang <= 1000, 'Ulasan 10 sampai 1000 karakter.');

      // Foto: minimal 1 (lama yang dipertahankan + baru), maksimal sesuai batas
      var maks  = parseInt(foto.dataset.maks, 10) || 8;
      var maksMb = parseInt(foto.dataset.maksMb, 10) || 8;
      var baru  = foto.files ? foto.files.length : 0;
      var lama  = form.querySelectorAll('input[name="hapus_foto[]"]:not(:checked)').length;
      var total = lama + baru;
      var masalahFoto = '';
      if (total < 1) {
        masalahFoto = 'Ulasan harus punya minimal 1 foto. Pilih foto pengganti dulu sebelum menghapus yang lama.';
      } else if (total > maks) {
        masalahFoto = 'Maksimal ' + maks + ' foto per ulasan.';
      } else {
        Array.prototype.some.call(foto.files, function (berkas) {
          if (['image/jpeg', 'image/png', 'image/webp'].indexOf(berkas.type) === -1) {
            masalahFoto = 'Foto "' + berkas.name + '": format harus JPG, PNG, atau WEBP.';
          } else if (berkas.size > maksMb * 1024 * 1024) {
            masalahFoto = 'Foto "' + berkas.name + '": ukuran maksimal ' + maksMb + ' MB.';
          }
          return masalahFoto !== '';
        });
      }
      cek(foto, masalahFoto === '', masalahFoto);

      if (salah.length) {
        ev.preventDefault();
        var pertama = salah[0];
        pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof pertama.focus === 'function') { pertama.focus({ preventScroll: true }); }
      }
    });
  }
})();
