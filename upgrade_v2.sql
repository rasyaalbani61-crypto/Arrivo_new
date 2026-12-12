-- Jalankan SEKALI setelah arrivo.sql (phpMyAdmin > database arrivo > Import)
USE arrivo;
ALTER TABLE users ADD peran ENUM('user','admin') NOT NULL DEFAULT 'user';

CREATE TABLE stasiun (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(50) NOT NULL UNIQUE, km INT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TABLE kelas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(20) NOT NULL UNIQUE, tarif_per_km INT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TABLE kereta (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nomor VARCHAR(10) NOT NULL UNIQUE, nama VARCHAR(60) NOT NULL) ENGINE=InnoDB;
CREATE TABLE gerbong (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kereta_id INT UNSIGNED NOT NULL, nomor TINYINT UNSIGNED NOT NULL,
  kelas_id INT UNSIGNED NOT NULL, jumlah_baris TINYINT UNSIGNED NOT NULL, UNIQUE (kereta_id, nomor),
  FOREIGN KEY (kereta_id) REFERENCES kereta(id), FOREIGN KEY (kelas_id) REFERENCES kelas(id)) ENGINE=InnoDB;
CREATE TABLE kursi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, gerbong_id INT UNSIGNED NOT NULL, kode VARCHAR(4) NOT NULL,
  UNIQUE (gerbong_id, kode), FOREIGN KEY (gerbong_id) REFERENCES gerbong(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE jadwal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kereta_id INT UNSIGNED NOT NULL, tanggal DATE NOT NULL,
  UNIQUE (kereta_id, tanggal), FOREIGN KEY (kereta_id) REFERENCES kereta(id)) ENGINE=InnoDB;
CREATE TABLE jadwal_pemberhentian (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, jadwal_id INT UNSIGNED NOT NULL, stasiun_id INT UNSIGNED NOT NULL,
  urutan TINYINT UNSIGNED NOT NULL, tiba DATETIME NULL, berangkat DATETIME NULL,
  UNIQUE (jadwal_id, urutan), UNIQUE (jadwal_id, stasiun_id),
  FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE, FOREIGN KEY (stasiun_id) REFERENCES stasiun(id)) ENGINE=InnoDB;

INSERT INTO stasiun (nama, km) VALUES ('Jakarta Gambir',0),('Bandung',150),('Cirebon',220),('Purwokerto',390),('Semarang Tawang',440),('Yogyakarta',510),('Solo Balapan',560),('Madiun',690),('Surabaya Gubeng',790),('Surabaya Pasar Turi',800),('Malang',880),('Banyuwangi Baru',1000);
INSERT INTO kelas (nama, tarif_per_km) VALUES ('Ekonomi',450),('Bisnis',650),('Eksekutif',900);
