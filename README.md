# CIKIVIEW - Di Cina Kita Review

Blog sederhana berisi **review dan rekomendasi makanan** yang dicoba selama perjalanan di China.
Proyek UAS: Pengembangan dan Presentasi Purwarupa Aplikasi Web Dinamis.

## Latar belakang
Calon pelancong dari Indonesia sering bingung memilih makanan di China: apakah enak, berapa harganya,
apakah halal, dan apakah layak dicoba. Blog ini mencatat pengalaman nyata lengkap dengan rating, rekomendasi,
dan tips, lalu bisa difilter sesuai kebutuhan.

## Fitur utama
- **Tambah, edit, hapus ulasan** (CRUD) lewat form HTML yang diproses PHP
- **Upload beberapa foto** per ulasan (maks. 8) dengan validasi tipe dan ukuran file, tampil sebagai **slider foto** di halaman detail
- **Konversi harga yuan ke rupiah** (kurs bisa diubah di `includes/fungsi.php`)
- **Tipe makanan** (main course, appetizer, camilan, dessert, minuman), dengan filter
- **Rating setengah bintang** (0,5 sampai 5), **rekomendasi** (Wajib coba / Boleh dicoba / Tidak disarankan), dan status halal
- **Filter tanpa reload** berdasarkan kota, tipe makanan, rekomendasi, dan halal
- **Pencarian langsung** dan **pengurutan** (terbaru, rating, harga)
- **Pratinjau foto** dan validasi form di sisi klien
- Halaman **detail** tiap ulasan
- Tampilan responsif bertema merah dan emas dengan hiasan motif Tionghoa (lampion, pola huiwen, kisi jendela) yang dibuat murni dengan CSS dan SVG

## Teknologi
| Bagian | Teknologi |
|---|---|
| Front-end | HTML5 semantik, CSS3 (grid, variabel CSS), JavaScript murni |
| Back-end | PHP 8 (PDO) |
| Database | MySQL / MariaDB (`cities`, `reviews`, `review_photos`) |
| Version control | Git dan GitHub |

## Keamanan dasar yang diterapkan
- Semua query memakai **prepared statement** (PDO), aman dari SQL injection
- Semua output dilewatkan **`htmlspecialchars`** (fungsi `e()`), aman dari XSS
- Input dibersihkan dan divalidasi di server (whitelist untuk pilihan, batas panjang, tipe angka)
- Form memakai **token CSRF**, dan penghapusan hanya lewat POST
- Upload foto dicek tipe aslinya (`finfo`), ukuran maksimal 2 MB, dan diberi nama acak

## Cara menjalankan (XAMPP)
1. Salin folder proyek ini ke `C:\xampp\htdocs\blog-review-makanan-china`
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel
3. Buka `http://localhost/phpmyadmin`, tab **Import**, pilih `database.sql`, lalu **Go**
4. (Opsional) Import `data_contoh.sql` untuk data contoh, hapus nanti setelah ulasan asli dimasukkan
5. Sesuaikan `includes/koneksi.php` bila user atau password MySQL Anda berbeda
6. Buka `http://localhost/blog-review-makanan-china/`

## Struktur folder
```
blog-review-makanan-china/
├── index.php          daftar ulasan + filter
├── detail.php         detail satu ulasan
├── tambah.php         form tambah
├── edit.php           form edit
├── hapus.php          proses hapus (POST)
├── includes/          koneksi, fungsi bantu, header, footer, form, validasi
├── css/style.css
├── js/script.js
├── uploads/           foto makanan
├── database.sql
└── data_contoh.sql
```

## Catatan
Foto di folder `uploads/` dibuat lewat aplikasi (form tambah ulasan). Jangan lupa menambahkan
foto asli sebelum demo.
