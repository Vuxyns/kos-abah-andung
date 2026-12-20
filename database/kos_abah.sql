-- Kos Abah Andung: skema + data dummy. Import lewat phpMyAdmin (kos_abah dibuat otomatis).
CREATE DATABASE IF NOT EXISTS kos_abah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kos_abah;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS keluhan, pembayaran, tagihan_item, tagihan, penghuni, kamar, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','penghuni') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kamar (
  id_kamar INT AUTO_INCREMENT PRIMARY KEY,
  nomor_kamar VARCHAR(10) NOT NULL UNIQUE,
  tipe VARCHAR(30) NOT NULL,
  harga_sewa DECIMAL(12,2) NOT NULL,
  kapasitas INT NOT NULL DEFAULT 1,
  fasilitas TEXT,
  foto VARCHAR(255) NULL,
  status ENUM('kosong','terisi') NOT NULL DEFAULT 'kosong'
) ENGINE=InnoDB;

CREATE TABLE penghuni (
  id_penghuni INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL UNIQUE,
  id_kamar INT NOT NULL,
  nik VARCHAR(20) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  tgl_masuk DATE NOT NULL,
  tgl_keluar DATE NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_user) REFERENCES users(id_user),
  FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar)
) ENGINE=InnoDB;

CREATE TABLE tagihan (
  id_tagihan INT AUTO_INCREMENT PRIMARY KEY,
  id_penghuni INT NOT NULL,
  periode CHAR(7) NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  jatuh_tempo DATE NOT NULL,
  status ENUM('belum_bayar','menunggu_verifikasi','lunas','terlambat') NOT NULL DEFAULT 'belum_bayar',
  UNIQUE KEY uq_penghuni_periode (id_penghuni, periode),
  FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_penghuni)
) ENGINE=InnoDB;

CREATE TABLE tagihan_item (
  id_item INT AUTO_INCREMENT PRIMARY KEY,
  id_tagihan INT NOT NULL,
  keterangan VARCHAR(100) NOT NULL,
  nominal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  id_tagihan INT NOT NULL,
  id_verifikator INT NULL,
  tgl_bayar DATE NOT NULL,
  nominal DECIMAL(12,2) NOT NULL,
  metode ENUM('tunai','transfer') NOT NULL,
  bukti_bayar VARCHAR(255) NULL,
  status_verifikasi ENUM('menunggu','valid','ditolak') NOT NULL DEFAULT 'menunggu',
  FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan),
  FOREIGN KEY (id_verifikator) REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE keluhan (
  id_keluhan INT AUTO_INCREMENT PRIMARY KEY,
  id_penghuni INT NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  deskripsi TEXT NOT NULL,
  foto VARCHAR(255) NULL,
  status ENUM('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
  tanggapan TEXT NULL,
  tgl_lapor DATETIME NOT NULL,
  tgl_selesai DATETIME NULL,
  FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_penghuni)
) ENGINE=InnoDB;

-- Pengguna (admin: admin123, penghuni: kos12345)
INSERT INTO users (id_user,nama,email,password_hash,role) VALUES
(1,'Abah Andung','admin@kosabah.test','$2y$10$R.kHf/gN09LbUL33dlPPBeWAlB23Rh6gKGpS/tKxOokr223G6cTLm','admin'),
(2,'Akbar Wangsa Da Lama','akbar@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(3,'Rizky Pratama','rizky@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(4,'Salsa Nabila','salsa@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(5,'Fajar Nugroho','fajar@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(6,'Bima Saputra','bima@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(7,'Hendra Wijaya','hendra@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(8,'Yoga Prasetyo','yoga@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(9,'Ilham Ramadhan','ilham@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni'),
(10,'Satria Putra','satria@email.com','$2y$10$T340WBJtD4IeChcTo9KdU.nyFSxeV4wmYRVmotFJm5RYjyYRPCru2','penghuni');

-- Kamar
INSERT INTO kamar (id_kamar,nomor_kamar,tipe,harga_sewa,kapasitas,fasilitas,foto,status) VALUES
(1,'A-01','Reguler',750000,1,'WiFi, AC, TV, Kipas angin, Kasur, Meja belajar, Lemari, Kamar mandi luar','assets/img/kamar-reguler.jpeg','kosong'),
(2,'A-02','Reguler',750000,1,'WiFi, AC, TV, Kipas angin, Kasur, Meja belajar, Lemari, Kamar mandi luar','assets/img/kamar-reguler.jpeg','kosong'),
(3,'A-03','Deluxe',850000,1,'WiFi, AC, TV, Kamar mandi dalam, Kasur, Meja belajar, Lemari','assets/img/kamar-deluxe.jpeg','terisi'),
(4,'A-04','Reguler',750000,1,'WiFi, AC, TV, Kipas angin, Kasur, Meja belajar, Lemari, Kamar mandi luar','assets/img/kamar-reguler.jpeg','terisi'),
(5,'A-05','Premium',800000,1,'WiFi, AC, TV, Kasur, Meja belajar, Lemari, Kamar mandi dalam','assets/img/kamar-premium.jpeg','terisi'),
(6,'A-06','Deluxe',850000,1,'WiFi, AC, TV, Kamar mandi dalam, Kasur, Meja belajar, Lemari','assets/img/kamar-deluxe.jpeg','terisi'),
(7,'B-01','Premium',800000,1,'WiFi, AC, TV, Kasur, Meja belajar, Lemari, Kamar mandi dalam','assets/img/kamar-premium.jpeg','kosong'),
(8,'B-02','Reguler',750000,1,'WiFi, AC, TV, Kipas angin, Kasur, Meja belajar, Lemari, Kamar mandi luar','assets/img/kamar-reguler.jpeg','terisi'),
(9,'B-03','Premium',800000,1,'WiFi, AC, TV, Kasur, Meja belajar, Lemari, Kamar mandi dalam','assets/img/kamar-premium.jpeg','terisi'),
(10,'B-04','Deluxe',850000,1,'WiFi, AC, TV, Kamar mandi dalam, Kasur, Meja belajar, Lemari','assets/img/kamar-deluxe.jpeg','terisi'),
(11,'B-05','Reguler',750000,1,'WiFi, AC, TV, Kipas angin, Kasur, Meja belajar, Lemari, Kamar mandi luar','assets/img/kamar-reguler.jpeg','kosong'),
(12,'B-06','Premium',800000,1,'WiFi, AC, TV, Kasur, Meja belajar, Lemari, Kamar mandi dalam','assets/img/kamar-premium.jpeg','terisi');

-- Penghuni (9 baris: 8 aktif, 1 nonaktif sebagai riwayat)
INSERT INTO penghuni (id_penghuni,id_user,id_kamar,nik,no_hp,tgl_masuk,tgl_keluar,status) VALUES
(1,2,3,'3578010101030001','0812 3456 7890','2026-07-01',NULL,'aktif'),
(2,3,4,'3578010202020002','0813 2211 4455','2026-06-15',NULL,'aktif'),
(3,4,5,'3578015503030003','0857 1122 3344','2026-08-01',NULL,'aktif'),
(4,5,6,'3578010404020004','0821 9988 7766','2026-05-10',NULL,'aktif'),
(5,6,8,'3578010606030005','0812 7788 9900','2026-07-20',NULL,'aktif'),
(6,7,9,'3578010707010006','0852 3344 5566','2026-04-01',NULL,'aktif'),
(7,8,10,'3578010808020007','0878 5566 7788','2026-08-15',NULL,'aktif'),
(8,9,12,'3578010909030008','0813 6677 8899','2026-09-01',NULL,'aktif'),
(9,10,11,'3578011010010009','0896 1234 5678','2026-02-01','2026-10-31','nonaktif');

-- Tagihan (Sep-Des 2026, status campuran)
INSERT INTO tagihan (id_tagihan,id_penghuni,periode,total,jatuh_tempo,status) VALUES
(1,1,'2026-09',850000,'2026-09-25','lunas'),
(2,1,'2026-10',850000,'2026-10-25','lunas'),
(3,1,'2026-11',850000,'2026-11-25','lunas'),
(4,1,'2026-12',850000,'2026-12-25','belum_bayar'),
(5,2,'2026-09',750000,'2026-09-25','lunas'),
(6,2,'2026-10',750000,'2026-10-25','lunas'),
(7,2,'2026-11',750000,'2026-11-25','lunas'),
(8,2,'2026-12',750000,'2026-12-25','menunggu_verifikasi'),
(9,3,'2026-09',800000,'2026-09-25','lunas'),
(10,3,'2026-10',800000,'2026-10-25','lunas'),
(11,3,'2026-11',800000,'2026-11-25','lunas'),
(12,3,'2026-12',800000,'2026-12-25','lunas'),
(13,4,'2026-09',850000,'2026-09-25','lunas'),
(14,4,'2026-10',850000,'2026-10-25','lunas'),
(15,4,'2026-11',850000,'2026-11-25','lunas'),
(16,4,'2026-12',885000,'2026-12-25','lunas'),
(17,5,'2026-09',750000,'2026-09-25','lunas'),
(18,5,'2026-10',750000,'2026-10-25','lunas'),
(19,5,'2026-11',775000,'2026-11-25','lunas'),
(20,5,'2026-12',750000,'2026-12-25','belum_bayar'),
(21,6,'2026-09',800000,'2026-09-25','lunas'),
(22,6,'2026-10',800000,'2026-10-25','lunas'),
(23,6,'2026-11',800000,'2026-11-25','terlambat'),
(24,6,'2026-12',800000,'2026-12-25','belum_bayar'),
(25,7,'2026-09',850000,'2026-09-25','lunas'),
(26,7,'2026-10',850000,'2026-10-25','lunas'),
(27,7,'2026-11',850000,'2026-11-25','lunas'),
(28,7,'2026-12',850000,'2026-12-25','belum_bayar'),
(29,8,'2026-09',800000,'2026-09-25','lunas'),
(30,8,'2026-10',800000,'2026-10-25','lunas'),
(31,8,'2026-11',800000,'2026-11-25','lunas'),
(32,8,'2026-12',800000,'2026-12-25','belum_bayar'),
(33,9,'2026-09',750000,'2026-09-25','lunas'),
(34,9,'2026-10',750000,'2026-10-25','lunas');

INSERT INTO tagihan_item (id_tagihan,keterangan,nominal) VALUES
(1,'Sewa kamar September 2026',850000),
(2,'Sewa kamar Oktober 2026',850000),
(3,'Sewa kamar November 2026',850000),
(4,'Sewa kamar Desember 2026',850000),
(5,'Sewa kamar September 2026',750000),
(6,'Sewa kamar Oktober 2026',750000),
(7,'Sewa kamar November 2026',750000),
(8,'Sewa kamar Desember 2026',750000),
(9,'Sewa kamar September 2026',800000),
(10,'Sewa kamar Oktober 2026',800000),
(11,'Sewa kamar November 2026',800000),
(12,'Sewa kamar Desember 2026',800000),
(13,'Sewa kamar September 2026',850000),
(14,'Sewa kamar Oktober 2026',850000),
(15,'Sewa kamar November 2026',850000),
(16,'Sewa kamar Desember 2026',850000),
(16,'Listrik tambahan (AC)',35000),
(17,'Sewa kamar September 2026',750000),
(18,'Sewa kamar Oktober 2026',750000),
(19,'Sewa kamar November 2026',750000),
(19,'Denda keterlambatan',25000),
(20,'Sewa kamar Desember 2026',750000),
(21,'Sewa kamar September 2026',800000),
(22,'Sewa kamar Oktober 2026',800000),
(23,'Sewa kamar November 2026',800000),
(24,'Sewa kamar Desember 2026',800000),
(25,'Sewa kamar September 2026',850000),
(26,'Sewa kamar Oktober 2026',850000),
(27,'Sewa kamar November 2026',850000),
(28,'Sewa kamar Desember 2026',850000),
(29,'Sewa kamar September 2026',800000),
(30,'Sewa kamar Oktober 2026',800000),
(31,'Sewa kamar November 2026',800000),
(32,'Sewa kamar Desember 2026',800000),
(33,'Sewa kamar September 2026',750000),
(34,'Sewa kamar Oktober 2026',750000);

INSERT INTO pembayaran (id_pembayaran,id_tagihan,id_verifikator,tgl_bayar,nominal,metode,bukti_bayar,status_verifikasi) VALUES
(1,1,1,'2026-09-05',850000,'transfer',NULL,'valid'),
(2,2,1,'2026-10-01',850000,'transfer',NULL,'valid'),
(3,3,1,'2026-11-02',850000,'transfer',NULL,'valid'),
(4,5,1,'2026-09-06',750000,'transfer',NULL,'valid'),
(5,6,1,'2026-10-02',750000,'transfer',NULL,'valid'),
(6,7,1,'2026-11-03',750000,'transfer',NULL,'valid'),
(7,8,NULL,'2026-12-16',750000,'transfer',NULL,'menunggu'),
(8,9,1,'2026-09-07',800000,'transfer',NULL,'valid'),
(9,10,1,'2026-10-03',800000,'transfer',NULL,'valid'),
(10,11,1,'2026-11-04',800000,'transfer',NULL,'valid'),
(11,12,1,'2026-12-05',800000,'transfer',NULL,'valid'),
(12,13,1,'2026-09-08',850000,'tunai',NULL,'valid'),
(13,14,1,'2026-10-04',850000,'tunai',NULL,'valid'),
(14,15,1,'2026-11-05',850000,'tunai',NULL,'valid'),
(15,16,1,'2026-12-06',885000,'tunai',NULL,'valid'),
(16,17,1,'2026-09-09',750000,'transfer',NULL,'valid'),
(17,18,1,'2026-10-05',750000,'transfer',NULL,'valid'),
(18,19,1,'2026-11-06',775000,'transfer',NULL,'valid'),
(19,21,1,'2026-09-05',800000,'transfer',NULL,'valid'),
(20,22,1,'2026-10-01',800000,'transfer',NULL,'valid'),
(21,25,1,'2026-09-06',850000,'transfer',NULL,'valid'),
(22,26,1,'2026-10-02',850000,'transfer',NULL,'valid'),
(23,27,1,'2026-11-03',850000,'transfer',NULL,'valid'),
(24,29,1,'2026-09-07',800000,'tunai',NULL,'valid'),
(25,30,1,'2026-10-03',800000,'tunai',NULL,'valid'),
(26,31,1,'2026-11-04',800000,'tunai',NULL,'valid'),
(27,33,1,'2026-09-04',750000,'transfer',NULL,'valid'),
(28,34,1,'2026-10-04',750000,'transfer',NULL,'valid');

-- Keluhan
INSERT INTO keluhan (id_penghuni,kategori,deskripsi,foto,status,tanggapan,tgl_lapor,tgl_selesai) VALUES
(1,'Listrik','Lampu kamar mati sejak kemarin malam, sudah coba ganti bohlam tapi tetap tidak menyala.',NULL,'diproses','Teknisi akan datang besok pagi.','2026-12-14 19:20:00',NULL),
(1,'Air','Air keran kecil sekali terutama pagi hari.',NULL,'selesai','Pipa sudah dibersihkan. Mohon dicek kembali.','2026-12-05 08:10:00','2026-12-06 14:00:00'),
(3,'Fasilitas','AC kurang dingin dan mengeluarkan bunyi berisik.',NULL,'baru',NULL,'2026-12-17 21:05:00',NULL),
(5,'Kebersihan','Lorong lantai 2 belum disapu beberapa hari.',NULL,'selesai','Sudah dibersihkan petugas.','2026-11-28 10:00:00','2026-11-28 16:30:00');
