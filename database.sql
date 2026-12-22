-- Database: Blog Review dan Rekomendasi Makanan di China
-- Cara pakai: buka phpMyAdmin (XAMPP) -> tab Import -> pilih file ini.

CREATE DATABASE IF NOT EXISTS blog_makanan_china
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE blog_makanan_china;

-- Tabel kota
CREATE TABLE IF NOT EXISTS cities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kota VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Tabel ulasan makanan
CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_makanan VARCHAR(100) NOT NULL,
  city_id INT NOT NULL,
  tempat VARCHAR(100) NOT NULL,
  harga INT NOT NULL DEFAULT 0,               -- dalam yuan (CNY)
  rating DECIMAL(2,1) NOT NULL,               -- 0.5 sampai 5 (kelipatan 0.5)
  tipe ENUM('main','appetizer','camilan','dessert','minuman') NOT NULL DEFAULT 'main',
  rekomendasi ENUM('wajib','boleh','tidak') NOT NULL DEFAULT 'boleh',
  halal ENUM('ya','tidak','tidak_tahu') NOT NULL DEFAULT 'tidak_tahu',
  ulasan TEXT NOT NULL,
  tips VARCHAR(255) DEFAULT NULL,
  tanggal DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_city FOREIGN KEY (city_id) REFERENCES cities(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Tabel foto ulasan (satu ulasan bisa punya beberapa foto)
CREATE TABLE IF NOT EXISTS review_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  review_id INT NOT NULL,
  file VARCHAR(255) NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_photos_review FOREIGN KEY (review_id) REFERENCES reviews(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Data awal kota (tambah kota lain lewat form tambah ulasan)
INSERT IGNORE INTO cities (nama_kota) VALUES
  ('Beijing'), ('Shanghai'), ('Guangzhou'), ('Shenzhen'),
  ('Chengdu'), ('Xi''an'), ('Hangzhou'), ('Chongqing');
