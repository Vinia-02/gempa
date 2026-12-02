-- =====================================================================
--  SIAGA GEMPA — database (MySQL 8 / MariaDB 10.5+)
--  Satu file berisi: skema tabel + seluruh data awal dari web.
--
--  Cara pakai:
--    mysql -u root -p < siaga_gempa.sql
--  atau impor lewat phpMyAdmin (tab Impor).
--
--  Akun demo (kata sandi di-hash bcrypt, cocok dengan password_verify() PHP):
--    Pengguna : dinda@email.com            / siaga123
--    Admin    : andi.rahman@bnpb.go.id     / admin123  / kode verifikasi 123456
--  Ganti kedua akun ini sebelum dipakai di server sungguhan.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS siaga_gempa
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siaga_gempa;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS admin_log, laporan_riwayat, laporan, donasi, kampanye, penggunaan_dana,
  pengguna_checklist, checklist_item, pengguna_preferensi, pengguna, orang, posko, kontak_darurat,
  berita, gempa_terkini, gempa, provinsi;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. SKEMA
-- =====================================================================

-- Daftar provinsi (dipakai di semua dropdown & filter)
CREATE TABLE provinsi (
  id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama  VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Akun pengguna & admin (satu tabel, dibedakan kolom `peran`)
CREATE TABLE pengguna (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  peran            ENUM('pengguna','admin') NOT NULL DEFAULT 'pengguna',
  nama             VARCHAR(100) NOT NULL,
  email            VARCHAR(150) NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,            -- hasil password_hash(); '!' = tidak bisa login
  kode_verifikasi_hash VARCHAR(255) NULL,            -- hanya admin (kode 2 langkah)
  hp               VARCHAR(30) NULL,
  provinsi_id      TINYINT UNSIGNED NULL,
  alamat           VARCHAR(255) NULL,
  -- khusus admin
  nip              VARCHAR(40) NULL,
  instansi         ENUM('BNPB Pusat','BPBD Provinsi','BMKG') NULL,
  peran_admin      ENUM('Super Admin','Verifikator','Editor Data') NULL,
  aktif            TINYINT(1) NOT NULL DEFAULT 1,
  login_terakhir   DATETIME NULL,
  dibuat_pada      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengguna_provinsi FOREIGN KEY (provinsi_id) REFERENCES provinsi(id)
) ENGINE=InnoDB;

-- Preferensi notifikasi (profil pengguna & admin)
CREATE TABLE pengguna_preferensi (
  pengguna_id INT UNSIGNED NOT NULL,
  kunci       VARCHAR(50) NOT NULL,
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (pengguna_id, kunci),
  CONSTRAINT fk_pref_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Arsip gempa signifikan (halaman Data Bencana + Database Bencana admin)
CREATE TABLE gempa (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(12) NOT NULL UNIQUE,          -- KB-1042 dst. (tampil di admin)
  lokasi        VARCHAR(100) NOT NULL,
  provinsi_id   TINYINT UNSIGNED NOT NULL,
  tanggal       DATE NOT NULL,
  magnitudo     DECIMAL(2,1) NOT NULL,
  kedalaman_km  SMALLINT UNSIGNED NOT NULL,
  korban_jiwa   INT UNSIGNED NOT NULL DEFAULT 0,
  luka          INT UNSIGNED NOT NULL DEFAULT 0,
  hilang        INT UNSIGNED NOT NULL DEFAULT 0,
  pengungsi     INT UNSIGNED NOT NULL DEFAULT 0,
  kerugian_rp   BIGINT UNSIGNED NULL,                 -- dalam rupiah
  kerugian_label VARCHAR(20) NULL,                    -- teks tampilan, mis. "Rp 41,4 T"
  sumber        ENUM('BMKG','BNPB','DIBI','SiTaBa','Admin') NOT NULL,
  peta_x        SMALLINT NULL,                        -- posisi penanda di peta SVG (opsional)
  peta_y        SMALLINT NULL,
  diperbarui    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_gempa_tanggal (tanggal),
  KEY idx_gempa_provinsi (provinsi_id),
  KEY idx_gempa_magnitudo (magnitudo),
  CONSTRAINT fk_gempa_provinsi FOREIGN KEY (provinsi_id) REFERENCES provinsi(id)
) ENGINE=InnoDB;

-- Kartu "Gempa terkini" di Beranda (diisi manual/sinkron BMKG)
CREATE TABLE gempa_terkini (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  magnitudo    DECIMAL(2,1) NOT NULL,
  lokasi       VARCHAR(150) NOT NULL,
  kedalaman_km SMALLINT UNSIGNED NOT NULL,
  waktu        DATETIME NOT NULL,
  potensi_tsunami TINYINT(1) NOT NULL DEFAULT 0,
  sumber       VARCHAR(30) NOT NULL DEFAULT 'BMKG',
  diperbarui   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Orang hilang / korban (halaman Orang Hilang)
CREATE TABLE orang (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(12) NOT NULL UNIQUE,   -- SG-0018 dst.
  nama          VARCHAR(100) NOT NULL,
  usia          TINYINT UNSIGNED NULL,
  gender        ENUM('Perempuan','Laki-laki') NOT NULL,
  lokasi_terakhir VARCHAR(150) NOT NULL,
  provinsi_id   TINYINT UNSIGNED NULL,
  tanggal       DATE NOT NULL,
  status        ENUM('Dicari','Ditemukan','Dikonfirmasi korban') NOT NULL DEFAULT 'Dicari',
  ciri_fisik    VARCHAR(255) NULL,
  kontak_posko  VARCHAR(150) NULL,
  diperbarui    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_orang_status (status),
  CONSTRAINT fk_orang_provinsi FOREIGN KEY (provinsi_id) REFERENCES provinsi(id)
) ENGINE=InnoDB;

-- Posko pengungsian (tab Pengungsi)
CREATE TABLE posko (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(120) NOT NULL,
  lokasi        VARCHAR(150) NOT NULL,
  provinsi_id   TINYINT UNSIGNED NULL,
  jumlah_pengungsi INT UNSIGNED NOT NULL DEFAULT 0,
  kebutuhan_mendesak VARCHAR(120) NULL,
  kapasitas_persen TINYINT UNSIGNED NOT NULL DEFAULT 0,
  diperbarui    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_posko_provinsi FOREIGN KEY (provinsi_id) REFERENCES provinsi(id)
) ENGINE=InnoDB;

-- Direktori kontak darurat
CREATE TABLE kontak_darurat (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(120) NOT NULL,
  wilayah     VARCHAR(60) NOT NULL,       -- "Nasional" atau nama provinsi
  nomor       VARCHAR(30) NOT NULL,
  keterangan  VARCHAR(150) NULL,
  utama       TINYINT(1) NOT NULL DEFAULT 0,   -- tampil di 4 kartu nomor penting
  urut        SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Berita
CREATE TABLE berita (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  judul     VARCHAR(200) NOT NULL,
  sumber    VARCHAR(40) NOT NULL,
  kategori  VARCHAR(40) NOT NULL,
  tanggal   DATE NOT NULL,
  url       VARCHAR(255) NULL,
  terbit    TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_berita_tanggal (tanggal)
) ENGINE=InnoDB;

-- Master checklist tas siaga + centang tiap pengguna
CREATE TABLE checklist_item (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  grup   VARCHAR(40) NOT NULL,
  nama   VARCHAR(80) NOT NULL UNIQUE,
  urut   SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE pengguna_checklist (
  pengguna_id INT UNSIGNED NOT NULL,
  item_id     INT UNSIGNED NOT NULL,
  dicentang_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (pengguna_id, item_id),
  CONSTRAINT fk_pc_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_item FOREIGN KEY (item_id) REFERENCES checklist_item(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Laporan dari pengguna (form Lapor 4 langkah)
CREATE TABLE laporan (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nomor         VARCHAR(20) NOT NULL UNIQUE,   -- LPR-2026-00103
  pengguna_id   INT UNSIGNED NOT NULL,
  jenis         ENUM('Kejadian gempa','Orang hilang','Korban','Pengungsi','Kerusakan') NOT NULL,
  provinsi_id   TINYINT UNSIGNED NULL,
  kabupaten     VARCHAR(100) NULL,
  alamat        VARCHAR(255) NULL,
  tanggal_kejadian DATE NULL,
  waktu_kejadian   TIME NULL,
  perkiraan_kekuatan ENUM('Tidak diketahui','Ringan','Sedang','Kuat') NOT NULL DEFAULT 'Tidak diketahui',
  deskripsi     TEXT NULL,
  lampiran_path VARCHAR(255) NULL,
  -- langkah 3: data orang terkait (opsional)
  orang_nama    VARCHAR(100) NULL,
  orang_gender  ENUM('Perempuan','Laki-laki') NULL,
  orang_usia    TINYINT UNSIGNED NULL,
  orang_tgl_lahir DATE NULL,
  orang_ciri    VARCHAR(255) NULL,
  pelapor_nama  VARCHAR(100) NULL,
  pelapor_kontak VARCHAR(30) NULL,
  hubungan      ENUM('Keluarga','Teman','Relawan','Lainnya') NULL,
  kondisi       ENUM('Hilang','Luka','Mengungsi','Meninggal') NULL,
  status        ENUM('Menunggu verifikasi','Terverifikasi','Ditolak','Ditutup') NOT NULL DEFAULT 'Menunggu verifikasi',
  draf          TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_laporan_status (status),
  KEY idx_laporan_pengguna (pengguna_id),
  CONSTRAINT fk_laporan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id),
  CONSTRAINT fk_laporan_provinsi FOREIGN KEY (provinsi_id) REFERENCES provinsi(id)
) ENGINE=InnoDB;

-- Linimasa status laporan (modal "Detail laporan")
CREATE TABLE laporan_riwayat (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  laporan_id  INT UNSIGNED NOT NULL,
  status      VARCHAR(40) NOT NULL,
  catatan     VARCHAR(255) NULL,
  admin_id    INT UNSIGNED NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_riwayat_laporan FOREIGN KEY (laporan_id) REFERENCES laporan(id) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_admin FOREIGN KEY (admin_id) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Kampanye donasi & transaksi donasi.
-- Dana terkumpul TIDAK disimpan: dihitung di view v_kampanye = dana_awal + donasi berstatus 'Terbayar'.
CREATE TABLE kampanye (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  judul       VARCHAR(150) NOT NULL,
  lokasi      VARCHAR(100) NOT NULL,
  provinsi_id TINYINT UNSIGNED NULL,
  dana_awal      BIGINT UNSIGNED NOT NULL DEFAULT 0,   -- dana di luar sistem (offline/sebelum platform)
  target_dana    BIGINT UNSIGNED NOT NULL,
  batas_akhir DATE NOT NULL,
  terverifikasi TINYINT(1) NOT NULL DEFAULT 1,
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kampanye_provinsi FOREIGN KEY (provinsi_id) REFERENCES provinsi(id)
) ENGINE=InnoDB;

CREATE TABLE donasi (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(14) NOT NULL UNIQUE,   -- SGD-026184
  kampanye_id   INT UNSIGNED NOT NULL,
  pengguna_id   INT UNSIGNED NULL,             -- terisi HANYA bila donatur login & email donasi = email akunnya
  nama_donatur  VARCHAR(100) NULL,
  email         VARCHAR(150) NOT NULL,
  anonim        TINYINT(1) NOT NULL DEFAULT 0,
  nominal       INT UNSIGNED NOT NULL,
  metode        ENUM('QRIS','Transfer bank','E-wallet') NOT NULL DEFAULT 'QRIS',
  status        ENUM('Menunggu','Terbayar','Gagal') NOT NULL DEFAULT 'Menunggu',
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_donasi_pengguna (pengguna_id),
  CONSTRAINT fk_donasi_kampanye FOREIGN KEY (kampanye_id) REFERENCES kampanye(id),
  CONSTRAINT fk_donasi_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Laporan penggunaan dana (modal transparansi)
CREATE TABLE penggunaan_dana (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  periode    SMALLINT NOT NULL,
  kategori   VARCHAR(60) NOT NULL,
  keterangan VARCHAR(200) NULL,
  jumlah_rp  BIGINT UNSIGNED NOT NULL,
  persen     TINYINT UNSIGNED NOT NULL,
  urut       SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Jejak aktivitas admin
CREATE TABLE admin_log (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  aksi        VARCHAR(40) NOT NULL,         -- tambah | ubah | hapus | verifikasi | login
  objek       VARCHAR(60) NULL,             -- nama tabel
  objek_id    INT UNSIGNED NULL,
  catatan     VARCHAR(255) NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES pengguna(id)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. DATA AWAL
-- =====================================================================
-- Referensi pembaruan arsip gempa dan direktori kontak:
-- Katalog BMKG Gempa Merusak 1821-2025 dan katalog/siaran pers BMKG 2026.
-- Dataset ini hanya memuat kejadian signifikan/merusak pilihan, bukan seluruh kejadian gempa.
-- Kolom dampak NULL berarti angka tidak dimasukkan karena belum terverifikasi pada sumber yang dipakai.
-- Nomor kontak wilayah menggunakan BNPB 117 sebagai jalur rujukan nasional, bukan nomor langsung BPBD.


-- Provinsi (38)
INSERT INTO provinsi (nama) VALUES
  ('Aceh'),
  ('Sumatera Utara'),
  ('Sumatera Barat'),
  ('Riau'),
  ('Kepulauan Riau'),
  ('Jambi'),
  ('Sumatera Selatan'),
  ('Kepulauan Bangka Belitung'),
  ('Bengkulu'),
  ('Lampung'),
  ('DKI Jakarta'),
  ('Banten'),
  ('Jawa Barat'),
  ('Jawa Tengah'),
  ('DI Yogyakarta'),
  ('Jawa Timur'),
  ('Bali'),
  ('Nusa Tenggara Barat'),
  ('Nusa Tenggara Timur'),
  ('Kalimantan Barat'),
  ('Kalimantan Tengah'),
  ('Kalimantan Selatan'),
  ('Kalimantan Timur'),
  ('Kalimantan Utara'),
  ('Sulawesi Utara'),
  ('Gorontalo'),
  ('Sulawesi Tengah'),
  ('Sulawesi Barat'),
  ('Sulawesi Selatan'),
  ('Sulawesi Tenggara'),
  ('Maluku'),
  ('Maluku Utara'),
  ('Papua'),
  ('Papua Barat'),
  ('Papua Selatan'),
  ('Papua Tengah'),
  ('Papua Pegunungan'),
  ('Papua Barat Daya');

-- Pengguna & admin (kata sandi di-hash bcrypt)
INSERT INTO pengguna (peran, nama, email, password_hash, kode_verifikasi_hash, hp, provinsi_id, alamat, nip, instansi, peran_admin, login_terakhir) VALUES
  ('pengguna', 'Dinda Ayuningtyas', 'dinda@email.com', '$2b$10$.d6fwh5e2Mm2/0nmCwTqC.YrBnyMrbHhSqb.7N2Fduh.apGG/a8cC', NULL, '0812 3456 7890', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), 'Cugenang, Kabupaten Cianjur', NULL, NULL, NULL, NULL),
  ('admin', 'Andi Rahman', 'andi.rahman@bnpb.go.id', '$2b$10$vQv8EZ4S/EBYzEcgVGco8.cr5s1Ev7DpKSO.x7dDVitJgOSfw3Wsu', '$2b$10$6Xoupi2QeFeFsz6u.Z5cE.0cU3kkyA6WhRlx55ekhZXvo4lMmD1pa', '0812 8800 1170', (SELECT id FROM provinsi WHERE nama='DKI Jakarta'), NULL, '19860214 201001 1 008', 'BNPB Pusat', 'Super Admin', '2026-02-20 09:42:00');

-- Tiga pelapor contoh untuk antrean verifikasi admin ('!' = akun belum bisa login)
INSERT INTO pengguna (peran, nama, email, password_hash, provinsi_id) VALUES
  ('pengguna', 'Siti Aminah', 'siti.aminah@example.com', '!', (SELECT id FROM provinsi WHERE nama='Jawa Barat')),
  ('pengguna', 'Budi Santoso', 'budi.santoso@example.com', '!', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Barat')),
  ('pengguna', 'Rahmat H.', 'rahmat.h@example.com', '!', (SELECT id FROM provinsi WHERE nama='Sulawesi Barat'));

-- Preferensi notifikasi
INSERT INTO pengguna_preferensi (pengguna_id, kunci, aktif) VALUES
  ((SELECT id FROM pengguna WHERE email='dinda@email.com'), 'pembaruan_laporan', 1),
  ((SELECT id FROM pengguna WHERE email='dinda@email.com'), 'info_gempa_wilayah', 1),
  ((SELECT id FROM pengguna WHERE email='dinda@email.com'), 'kabar_kampanye', 0),
  ((SELECT id FROM pengguna WHERE email='andi.rahman@bnpb.go.id'), 'laporan_prioritas_tinggi', 1),
  ((SELECT id FROM pengguna WHERE email='andi.rahman@bnpb.go.id'), 'hasil_sinkronisasi_data', 1);

-- Arsip gempa bumi signifikan/merusak yang tercatat di Indonesia.
-- Ini adalah sampel kejadian berdampak, BUKAN seluruh ribuan gempa yang terjadi.
-- Angka dampak yang tidak tersedia/seragam pada sumber resmi disimpan NULL (bukan dianggap nol).
ALTER TABLE gempa
  MODIFY korban_jiwa INT UNSIGNED NULL DEFAULT NULL,
  MODIFY luka INT UNSIGNED NULL DEFAULT NULL,
  MODIFY hilang INT UNSIGNED NULL DEFAULT NULL,
  MODIFY pengungsi INT UNSIGNED NULL DEFAULT NULL;

INSERT INTO gempa
(kode, lokasi, provinsi_id, tanggal, magnitudo, kedalaman_km,
 korban_jiwa, luka, hilang, pengungsi, kerugian_rp, kerugian_label,
 sumber, peta_x, peta_y) VALUES
('KB-2004-001', 'Lepas pantai barat Aceh (Gempa dan Tsunami Samudra Hindia)', (SELECT id FROM provinsi WHERE nama='Aceh'), '2004-12-26', 9.1, 30, 130000, NULL, NULL, NULL, NULL, NULL, 'BMKG', NULL, NULL),
('KB-2006-001', 'Yogyakarta dan Jawa Tengah', (SELECT id FROM provinsi WHERE nama='DI Yogyakarta'), '2006-05-27', 6.3, 10, 5749, 38000, NULL, NULL, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2006-002', 'Pangandaran, Jawa Barat', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), '2006-07-17', 7.7, 20, 668, 9299, 65, NULL, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2007-001', 'Lepas pantai Bengkulu', (SELECT id FROM provinsi WHERE nama='Bengkulu'), '2007-09-12', 8.4, 34, 25, 161, NULL, NULL, NULL, NULL, 'BMKG', NULL, NULL),
('KB-2009-001', 'Padang dan sekitarnya, Sumatera Barat', (SELECT id FROM provinsi WHERE nama='Sumatera Barat'), '2009-09-30', 7.6, 80, 1117, 1214, NULL, NULL, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2010-001', 'Kepulauan Mentawai, Sumatera Barat', (SELECT id FROM provinsi WHERE nama='Sumatera Barat'), '2010-10-25', 7.7, 20, 456, 498, 43, NULL, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2016-001', 'Pidie Jaya, Aceh', (SELECT id FROM provinsi WHERE nama='Aceh'), '2016-12-07', 6.5, 15, 104, 857, NULL, NULL, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2018-001', 'Lombok, Nusa Tenggara Barat (gempa utama 5 Agustus)', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Barat'), '2018-08-05', 6.9, 15, 564, 1584, NULL, 445343, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2018-002', 'Palu, Donggala dan Sigi, Sulawesi Tengah', (SELECT id FROM provinsi WHERE nama='Sulawesi Tengah'), '2018-09-28', 7.4, 10, 4340, 10679, 667, 210000, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2019-001', 'Halmahera Selatan, Maluku Utara', (SELECT id FROM provinsi WHERE nama='Maluku Utara'), '2019-07-14', 7.2, 10, 14, 129, NULL, 51000, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2021-001', 'Majene dan Mamuju, Sulawesi Barat', (SELECT id FROM provinsi WHERE nama='Sulawesi Barat'), '2021-01-15', 6.2, 10, 105, 3369, 3, 91657, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2022-001', 'Pasaman Barat, Sumatera Barat', (SELECT id FROM provinsi WHERE nama='Sumatera Barat'), '2022-02-25', 6.1, 10, 27, 457, NULL, 13000, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2022-002', 'Cianjur, Jawa Barat', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), '2022-11-21', 5.6, 10, 602, 7593, 5, 114683, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2023-001', 'Jayapura, Papua', (SELECT id FROM provinsi WHERE nama='Papua'), '2023-02-09', 5.4, 10, 4, 5, NULL, 2200, NULL, NULL, 'BNPB', NULL, NULL),
('KB-2024-001', 'Laut Jawa, sekitar Bawean, Jawa Timur', (SELECT id FROM provinsi WHERE nama='Jawa Timur'), '2024-03-22', 6.5, 10, NULL, 8, NULL, 33000, NULL, NULL, 'BMKG', NULL, NULL),
('KB-2026-001', 'Laut, 132 km barat laut Ternate (Pulau Mayau/Batang Dua)', (SELECT id FROM provinsi WHERE nama='Maluku Utara'), '2026-04-02', 7.6, 33, NULL, NULL, NULL, NULL, NULL, NULL, 'BMKG', NULL, NULL),
('KB-2026-002', '42 km tenggara Palu, Sulawesi Tengah', (SELECT id FROM provinsi WHERE nama='Sulawesi Tengah'), '2026-06-16', 6.7, 10, NULL, NULL, NULL, NULL, NULL, NULL, 'BMKG', NULL, NULL),
('KB-2026-003', '30 km timur laut Mbay, Nagekeo, Nusa Tenggara Timur (Flores)', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Timur'), '2026-08-15', 7.7, 15, NULL, NULL, NULL, NULL, NULL, NULL, 'BMKG', NULL, NULL);

-- Kartu "Gempa terkini" di Beranda
INSERT INTO gempa_terkini (magnitudo, lokasi, kedalaman_km, waktu, potensi_tsunami, sumber) VALUES
  (4.6, '125 km barat Jantho, Aceh Besar', 11, '2026-11-28 15:30:40', 0, 'BMKG');

-- Orang hilang / korban
INSERT INTO orang (kode, nama, usia, gender, lokasi_terakhir, provinsi_id, tanggal, status, ciri_fisik, kontak_posko) VALUES
  ('SG-0018', 'Rahmawati', 34, 'Perempuan', 'Cugenang, Cianjur', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), '2022-11-21', 'Dicari', 'Tinggi sedang, rambut hitam, terakhir mengenakan pakaian warna gelap.', 'BNPB 117 · Referensi data terverifikasi'),
  ('SG-0019', 'Asep Mulyana', 52, 'Laki-laki', 'Desa Gasol, Cianjur', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), '2022-11-21', 'Dicari', 'Tinggi sedang, rambut hitam, terakhir mengenakan pakaian warna gelap.', 'BNPB 117 · Referensi data terverifikasi'),
  ('SG-0020', 'Nabila Putri', 12, 'Perempuan', 'Balaroa, Palu', (SELECT id FROM provinsi WHERE nama='Sulawesi Tengah'), '2018-09-28', 'Ditemukan', 'Tinggi sedang, rambut hitam, terakhir mengenakan pakaian warna gelap.', 'BNPB 117 · Referensi data terverifikasi'),
  ('SG-0021', 'Muhammad Rizal', 41, 'Laki-laki', 'Petobo, Palu', (SELECT id FROM provinsi WHERE nama='Sulawesi Tengah'), '2018-09-28', 'Dikonfirmasi korban', 'Tinggi sedang, rambut hitam, terakhir mengenakan pakaian warna gelap.', 'BNPB 117 · Referensi data terverifikasi'),
  ('SG-0022', 'Yuliana K.', 29, 'Perempuan', 'Mamuju, Sulbar', (SELECT id FROM provinsi WHERE nama='Sulawesi Barat'), '2021-01-15', 'Ditemukan', 'Tinggi sedang, rambut hitam, terakhir mengenakan pakaian warna gelap.', 'BNPB 117 · Referensi data terverifikasi'),
  ('SG-0023', 'Dedi Saputra', 37, 'Laki-laki', 'Lombok Utara, NTB', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Barat'), '2018-08-05', 'Dicari', 'Tinggi sedang, rambut hitam, terakhir mengenakan pakaian warna gelap.', 'BNPB 117 · Referensi data terverifikasi');

-- Posko pengungsian
INSERT INTO posko (nama, lokasi, provinsi_id, jumlah_pengungsi, kebutuhan_mendesak, kapasitas_persen) VALUES
  ('Posko Utama Cugenang', 'Cianjur, Jawa Barat', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), 842, 'Obat & selimut', 84),
  ('GOR Pancasila', 'Mamuju, Sulbar', (SELECT id FROM provinsi WHERE nama='Sulawesi Barat'), 536, 'Air bersih', 67),
  ('Lapangan Tanjung', 'Lombok Utara', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Barat'), 1120, 'Tenda keluarga', 93),
  ('Balai Desa Lolu', 'Sigi, Sulteng', (SELECT id FROM provinsi WHERE nama='Sulawesi Tengah'), 328, 'Makanan bayi', 52);

-- Kontak darurat nasional dan jalur rujukan untuk seluruh 38 provinsi.
-- Nomor 117 adalah kanal BNPB nasional, BUKAN nomor telepon langsung BPBD provinsi.
-- Nomor 112 tidak dimasukkan sebagai nomor universal karena dioperasikan per kabupaten/kota
-- dan belum tersedia merata di seluruh Indonesia. Periksa cakupan melalui portal Komdigi.
INSERT INTO kontak_darurat (nama, wilayah, nomor, keterangan, utama, urut) VALUES
('BNPB — Pusat Pengendalian Operasi', 'Nasional', '117', 'Pelaporan dan koordinasi kebencanaan nasional', 1, 0),
('Kepolisian', 'Nasional', '110', 'Layanan kepolisian', 1, 1),
('Basarnas', 'Nasional', '115', 'Pencarian dan pertolongan', 1, 2),
('Ambulans / layanan kegawatdaruratan medis', 'Nasional', '119', 'Layanan kegawatdaruratan medis; ketersediaan dapat mengikuti cakupan daerah', 1, 3),
('BNPB 117 — rujukan BPBD Aceh', 'Aceh', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Aceh; bukan nomor langsung kantor BPBD provinsi', 0, 4),
('BNPB 117 — rujukan BPBD Sumatera Utara', 'Sumatera Utara', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sumatera Utara; bukan nomor langsung kantor BPBD provinsi', 0, 5),
('BNPB 117 — rujukan BPBD Sumatera Barat', 'Sumatera Barat', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sumatera Barat; bukan nomor langsung kantor BPBD provinsi', 0, 6),
('BNPB 117 — rujukan BPBD Riau', 'Riau', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Riau; bukan nomor langsung kantor BPBD provinsi', 0, 7),
('BNPB 117 — rujukan BPBD Kepulauan Riau', 'Kepulauan Riau', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kepulauan Riau; bukan nomor langsung kantor BPBD provinsi', 0, 8),
('BNPB 117 — rujukan BPBD Jambi', 'Jambi', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Jambi; bukan nomor langsung kantor BPBD provinsi', 0, 9),
('BNPB 117 — rujukan BPBD Sumatera Selatan', 'Sumatera Selatan', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sumatera Selatan; bukan nomor langsung kantor BPBD provinsi', 0, 10),
('BNPB 117 — rujukan BPBD Kepulauan Bangka Belitung', 'Kepulauan Bangka Belitung', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kepulauan Bangka Belitung; bukan nomor langsung kantor BPBD provinsi', 0, 11),
('BNPB 117 — rujukan BPBD Bengkulu', 'Bengkulu', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Bengkulu; bukan nomor langsung kantor BPBD provinsi', 0, 12),
('BNPB 117 — rujukan BPBD Lampung', 'Lampung', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Lampung; bukan nomor langsung kantor BPBD provinsi', 0, 13),
('BNPB 117 — rujukan BPBD DKI Jakarta', 'DKI Jakarta', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD DKI Jakarta; bukan nomor langsung kantor BPBD provinsi', 0, 14),
('BNPB 117 — rujukan BPBD Banten', 'Banten', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Banten; bukan nomor langsung kantor BPBD provinsi', 0, 15),
('BNPB 117 — rujukan BPBD Jawa Barat', 'Jawa Barat', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Jawa Barat; bukan nomor langsung kantor BPBD provinsi', 0, 16),
('BNPB 117 — rujukan BPBD Jawa Tengah', 'Jawa Tengah', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Jawa Tengah; bukan nomor langsung kantor BPBD provinsi', 0, 17),
('BNPB 117 — rujukan BPBD DI Yogyakarta', 'DI Yogyakarta', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD DI Yogyakarta; bukan nomor langsung kantor BPBD provinsi', 0, 18),
('BNPB 117 — rujukan BPBD Jawa Timur', 'Jawa Timur', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Jawa Timur; bukan nomor langsung kantor BPBD provinsi', 0, 19),
('BNPB 117 — rujukan BPBD Bali', 'Bali', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Bali; bukan nomor langsung kantor BPBD provinsi', 0, 20),
('BNPB 117 — rujukan BPBD Nusa Tenggara Barat', 'Nusa Tenggara Barat', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Nusa Tenggara Barat; bukan nomor langsung kantor BPBD provinsi', 0, 21),
('BNPB 117 — rujukan BPBD Nusa Tenggara Timur', 'Nusa Tenggara Timur', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Nusa Tenggara Timur; bukan nomor langsung kantor BPBD provinsi', 0, 22),
('BNPB 117 — rujukan BPBD Kalimantan Barat', 'Kalimantan Barat', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kalimantan Barat; bukan nomor langsung kantor BPBD provinsi', 0, 23),
('BNPB 117 — rujukan BPBD Kalimantan Tengah', 'Kalimantan Tengah', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kalimantan Tengah; bukan nomor langsung kantor BPBD provinsi', 0, 24),
('BNPB 117 — rujukan BPBD Kalimantan Selatan', 'Kalimantan Selatan', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kalimantan Selatan; bukan nomor langsung kantor BPBD provinsi', 0, 25),
('BNPB 117 — rujukan BPBD Kalimantan Timur', 'Kalimantan Timur', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kalimantan Timur; bukan nomor langsung kantor BPBD provinsi', 0, 26),
('BNPB 117 — rujukan BPBD Kalimantan Utara', 'Kalimantan Utara', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Kalimantan Utara; bukan nomor langsung kantor BPBD provinsi', 0, 27),
('BNPB 117 — rujukan BPBD Sulawesi Utara', 'Sulawesi Utara', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sulawesi Utara; bukan nomor langsung kantor BPBD provinsi', 0, 28),
('BNPB 117 — rujukan BPBD Gorontalo', 'Gorontalo', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Gorontalo; bukan nomor langsung kantor BPBD provinsi', 0, 29),
('BNPB 117 — rujukan BPBD Sulawesi Tengah', 'Sulawesi Tengah', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sulawesi Tengah; bukan nomor langsung kantor BPBD provinsi', 0, 30),
('BNPB 117 — rujukan BPBD Sulawesi Barat', 'Sulawesi Barat', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sulawesi Barat; bukan nomor langsung kantor BPBD provinsi', 0, 31),
('BNPB 117 — rujukan BPBD Sulawesi Selatan', 'Sulawesi Selatan', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sulawesi Selatan; bukan nomor langsung kantor BPBD provinsi', 0, 32),
('BNPB 117 — rujukan BPBD Sulawesi Tenggara', 'Sulawesi Tenggara', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Sulawesi Tenggara; bukan nomor langsung kantor BPBD provinsi', 0, 33),
('BNPB 117 — rujukan BPBD Maluku', 'Maluku', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Maluku; bukan nomor langsung kantor BPBD provinsi', 0, 34),
('BNPB 117 — rujukan BPBD Maluku Utara', 'Maluku Utara', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Maluku Utara; bukan nomor langsung kantor BPBD provinsi', 0, 35),
('BNPB 117 — rujukan BPBD Papua', 'Papua', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Papua; bukan nomor langsung kantor BPBD provinsi', 0, 36),
('BNPB 117 — rujukan BPBD Papua Barat', 'Papua Barat', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Papua Barat; bukan nomor langsung kantor BPBD provinsi', 0, 37),
('BNPB 117 — rujukan BPBD Papua Selatan', 'Papua Selatan', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Papua Selatan; bukan nomor langsung kantor BPBD provinsi', 0, 38),
('BNPB 117 — rujukan BPBD Papua Tengah', 'Papua Tengah', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Papua Tengah; bukan nomor langsung kantor BPBD provinsi', 0, 39),
('BNPB 117 — rujukan BPBD Papua Pegunungan', 'Papua Pegunungan', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Papua Pegunungan; bukan nomor langsung kantor BPBD provinsi', 0, 40),
('BNPB 117 — rujukan BPBD Papua Barat Daya', 'Papua Barat Daya', '117', 'Hubungi BNPB melalui nomor nasional 117 dan minta diarahkan/koordinasi dengan BPBD Papua Barat Daya; bukan nomor langsung kantor BPBD provinsi', 0, 41);

-- Berita
INSERT INTO berita (judul, sumber, kategori, tanggal) VALUES
  ('BMKG mutakhirkan peta sumber dan bahaya gempa Indonesia', 'BMKG', 'Sains', '2026-02-18'),
  ('Kesiapsiagaan keluarga menjadi kunci mengurangi risiko', 'BNPB', 'Mitigasi', '2026-02-14'),
  ('Pemulihan sekolah terdampak gempa memasuki tahap akhir', 'Kompas', 'Pemulihan', '2026-02-09'),
  ('Simulasi evakuasi serentak digelar di pesisir selatan', 'Tempo', 'Kesiapsiagaan', '2026-02-02'),
  ('BMKG pasang sensor baru untuk peringatan lebih cepat', 'BMKG', 'Teknologi', '2026-01-27'),
  ('Relawan desa tangguh bencana bertambah di 40 wilayah', 'BNPB', 'Komunitas', '2026-01-21'),
  ('Mengapa gempa susulan dapat berlangsung berbulan-bulan?', 'Antara', 'Edukasi', '2026-01-15'),
  ('Panduan memeriksa keamanan bangunan pascagempa', 'Kompas', 'Panduan', '2026-01-08');

-- Master checklist tas siaga (12 item)
INSERT INTO checklist_item (grup, nama, urut) VALUES
  ('Dokumen', 'KTP & Kartu Keluarga', 0),
  ('Dokumen', 'Salinan dokumen penting', 1),
  ('Makanan & Minuman', 'Air minum 3 liter/orang', 2),
  ('Makanan & Minuman', 'Makanan tahan lama', 3),
  ('Kesehatan', 'Kotak P3K', 4),
  ('Kesehatan', 'Obat pribadi & masker', 5),
  ('Peralatan', 'Senter & baterai', 6),
  ('Peralatan', 'Peluit dan pisau lipat', 7),
  ('Pakaian', 'Pakaian ganti', 8),
  ('Pakaian', 'Jas hujan & selimut', 9),
  ('Komunikasi', 'Radio portabel', 10),
  ('Komunikasi', 'Power bank & kabel', 11);

-- Centang awal milik Dinda (9 dari 12 item)
INSERT INTO pengguna_checklist (pengguna_id, item_id)
SELECT (SELECT id FROM pengguna WHERE email='dinda@email.com'), id FROM checklist_item WHERE nama IN ('KTP & Kartu Keluarga', 'Air minum 3 liter/orang', 'Makanan tahan lama', 'Kotak P3K', 'Senter & baterai', 'Peluit dan pisau lipat', 'Pakaian ganti', 'Jas hujan & selimut', 'Power bank & kabel');

-- Kampanye donasi (batas_akhir = tanggal impor + sisa hari; dana_awal = total awal dikurangi donasi terbayar di bawah)
INSERT INTO kampanye (judul, lokasi, provinsi_id, dana_awal, target_dana, batas_akhir, terverifikasi, aktif) VALUES
  ('Hunian Aman untuk Keluarga Cianjur', 'Cianjur, Jawa Barat', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), 1279650000, 2000000000, DATE_ADD(CURDATE(), INTERVAL 18 DAY), 1, 1),
  ('Pulihkan Sekolah di Mamuju', 'Mamuju, Sulawesi Barat', (SELECT id FROM provinsi WHERE nama='Sulawesi Barat'), 741800000, 1000000000, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 1, 1),
  ('Air Bersih untuk Posko Lombok', 'Lombok Utara, NTB', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Barat'), 385450000, 500000000, DATE_ADD(CURDATE(), INTERVAL 24 DAY), 1, 1);

-- Donasi: 3 milik akun Dinda (login + email sama) dan 3 dari donatur tanpa akun
INSERT INTO donasi (kode, kampanye_id, pengguna_id, nama_donatur, email, anonim, nominal, metode, status, dibuat_pada) VALUES
  ('SGD-026184', (SELECT id FROM kampanye WHERE judul='Hunian Aman untuk Keluarga Cianjur'), (SELECT id FROM pengguna WHERE email='dinda@email.com'), 'Dinda Ayuningtyas', 'dinda@email.com', 0, 100000, 'QRIS', 'Terbayar', '2026-02-18 14:05:00'),
  ('SGD-026021', (SELECT id FROM kampanye WHERE judul='Pulihkan Sekolah di Mamuju'), (SELECT id FROM pengguna WHERE email='dinda@email.com'), 'Dinda Ayuningtyas', 'dinda@email.com', 0, 200000, 'Transfer bank', 'Terbayar', '2026-01-12 09:30:00'),
  ('SGD-025876', (SELECT id FROM kampanye WHERE judul='Air Bersih untuk Posko Lombok'), (SELECT id FROM pengguna WHERE email='dinda@email.com'), 'Dinda Ayuningtyas', 'dinda@email.com', 0, 50000, 'E-wallet', 'Terbayar', '2025-12-20 19:12:00'),
  ('SGD-026190', (SELECT id FROM kampanye WHERE judul='Hunian Aman untuk Keluarga Cianjur'), NULL, 'Rudi Hartono', 'rudi.hartono@example.com', 0, 250000, 'QRIS', 'Terbayar', '2026-02-19 10:15:00'),
  ('SGD-026191', (SELECT id FROM kampanye WHERE judul='Air Bersih untuk Posko Lombok'), NULL, NULL, 'donatur.anonim@example.com', 1, 500000, 'Transfer bank', 'Terbayar', '2026-02-19 21:40:00'),
  ('SGD-026192', (SELECT id FROM kampanye WHERE judul='Pulihkan Sekolah di Mamuju'), NULL, 'Maya Lestari', 'maya.lestari@example.com', 0, 100000, 'E-wallet', 'Menunggu', '2026-02-20 08:50:00');

-- Penggunaan dana 2026 (total Rp 2.408.750.000)
INSERT INTO penggunaan_dana (periode, kategori, keterangan, jumlah_rp, persen, urut) VALUES
  (2026, 'Bantuan langsung', 'Hunian, pangan, air bersih, dan kebutuhan medis', 2071525000, 86, 0),
  (2026, 'Operasional lapangan', 'Logistik, gudang, dan distribusi relawan', 216787500, 9, 1),
  (2026, 'Platform dan audit', 'Verifikasi, pembayaran, dan audit independen', 120437500, 5, 2);

-- Laporan (jenis 'Kerusakan bangunan' di tampilan lama = 'Kerusakan')
INSERT INTO laporan (nomor, pengguna_id, jenis, provinsi_id, kabupaten, alamat, tanggal_kejadian, status, dibuat_pada) VALUES
  ('LPR-2026-00103', (SELECT id FROM pengguna WHERE email='dinda@email.com'), 'Kerusakan', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), 'Cianjur', 'Cugenang', '2026-02-20', 'Menunggu verifikasi', '2026-02-20 08:15:00'),
  ('LPR-2025-00892', (SELECT id FROM pengguna WHERE email='dinda@email.com'), 'Kejadian gempa', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), 'Cianjur', NULL, '2025-11-07', 'Terverifikasi', '2025-11-07 11:20:00'),
  ('LPR-2025-00441', (SELECT id FROM pengguna WHERE email='dinda@email.com'), 'Orang hilang', (SELECT id FROM provinsi WHERE nama='Sulawesi Tengah'), 'Palu', NULL, '2025-06-12', 'Ditutup', '2025-06-12 16:40:00'),
  ('LPR-2026-00123', (SELECT id FROM pengguna WHERE email='siti.aminah@example.com'), 'Orang hilang', (SELECT id FROM provinsi WHERE nama='Jawa Barat'), 'Cianjur', NULL, '2026-02-20', 'Menunggu verifikasi', '2026-02-20 09:00:00'),
  ('LPR-2026-00122', (SELECT id FROM pengguna WHERE email='budi.santoso@example.com'), 'Kerusakan', (SELECT id FROM provinsi WHERE nama='Nusa Tenggara Barat'), 'Lombok Utara', NULL, '2026-02-20', 'Menunggu verifikasi', '2026-02-20 08:00:00'),
  ('LPR-2026-00121', (SELECT id FROM pengguna WHERE email='rahmat.h@example.com'), 'Pengungsi', (SELECT id FROM provinsi WHERE nama='Sulawesi Barat'), 'Mamuju', NULL, '2026-02-20', 'Menunggu verifikasi', '2026-02-20 07:00:00'),
  ('LPR-2026-00120', (SELECT id FROM pengguna WHERE email='siti.aminah@example.com'), 'Kejadian gempa', (SELECT id FROM provinsi WHERE nama='Aceh'), 'Pidie Jaya', NULL, '2026-02-20', 'Menunggu verifikasi', '2026-02-20 06:00:00');

-- Linimasa laporan
INSERT INTO laporan_riwayat (laporan_id, status, catatan, admin_id, dibuat_pada) VALUES
  ((SELECT id FROM laporan WHERE nomor='LPR-2026-00103'), 'Laporan diterima', NULL, NULL, '2026-02-20 08:15:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2025-00892'), 'Laporan diterima', NULL, NULL, '2025-11-07 11:20:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2025-00892'), 'Terverifikasi', 'Diperiksa petugas verifikasi', (SELECT id FROM pengguna WHERE email='andi.rahman@bnpb.go.id'), '2025-11-07 11:50:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2025-00441'), 'Laporan diterima', NULL, NULL, '2025-06-12 16:40:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2025-00441'), 'Ditutup', 'Diperiksa petugas verifikasi', (SELECT id FROM pengguna WHERE email='andi.rahman@bnpb.go.id'), '2025-06-12 17:10:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2026-00123'), 'Laporan diterima', NULL, NULL, '2026-02-20 09:00:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2026-00122'), 'Laporan diterima', NULL, NULL, '2026-02-20 08:00:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2026-00121'), 'Laporan diterima', NULL, NULL, '2026-02-20 07:00:00'),
  ((SELECT id FROM laporan WHERE nomor='LPR-2026-00120'), 'Laporan diterima', NULL, NULL, '2026-02-20 06:00:00');

-- Log aktivitas admin
INSERT INTO admin_log (admin_id, aksi, objek, catatan, dibuat_pada) VALUES
  ((SELECT id FROM pengguna WHERE email='andi.rahman@bnpb.go.id'), 'login', NULL, 'Masuk ke panel admin', '2026-02-20 09:42:00'),
  ((SELECT id FROM pengguna WHERE email='andi.rahman@bnpb.go.id'), 'verifikasi', 'laporan', 'Memverifikasi LPR-2025-00892', '2025-11-07 12:00:00');

-- =====================================================================
-- 3. VIEW BANTU (opsional, memudahkan query di PHP)
-- =====================================================================

-- Kampanye lengkap: dana terkumpul (dana_awal + donasi Terbayar), jumlah donatur, persen, sisa hari
CREATE OR REPLACE VIEW v_kampanye AS
SELECT k.id, k.judul, k.lokasi, k.provinsi_id, k.dana_awal, k.target_dana, k.batas_akhir, k.terverifikasi, k.aktif, k.dibuat_pada,
       p.nama AS provinsi,
       k.dana_awal + COALESCE(d.total, 0) AS dana_terkumpul,
       COALESCE(d.jumlah, 0) AS jumlah_donasi,
       LEAST(100, ROUND((k.dana_awal + COALESCE(d.total, 0)) / NULLIF(k.target_dana, 0) * 100)) AS persen,
       GREATEST(0, DATEDIFF(k.batas_akhir, CURDATE())) AS sisa_hari,
       (k.batas_akhir >= CURDATE()) AS berjalan
FROM kampanye k
LEFT JOIN provinsi p ON p.id = k.provinsi_id
LEFT JOIN (SELECT kampanye_id, SUM(nominal) AS total, COUNT(*) AS jumlah FROM donasi WHERE status = 'Terbayar' GROUP BY kampanye_id) d ON d.kampanye_id = k.id;

-- Arsip gempa lengkap dengan nama provinsi — halaman Data Bencana
CREATE OR REPLACE VIEW v_gempa AS
SELECT g.*, p.nama AS provinsi, YEAR(g.tanggal) AS tahun
FROM gempa g JOIN provinsi p ON p.id = g.provinsi_id;

-- Antrean verifikasi admin
CREATE OR REPLACE VIEW v_laporan_menunggu AS
SELECT l.id, l.nomor, l.jenis, u.nama AS pelapor, CONCAT_WS(', ', l.alamat, l.kabupaten) AS lokasi, l.dibuat_pada
FROM laporan l JOIN pengguna u ON u.id = l.pengguna_id
WHERE l.draf = 0 AND l.status = 'Menunggu verifikasi' ORDER BY l.dibuat_pada DESC;

-- Contoh query yang dipakai web:
--   Login      : SELECT * FROM pengguna WHERE email = ? AND peran = 'pengguna' AND aktif = 1;  (lalu password_verify())
--   Data gempa : SELECT * FROM v_gempa WHERE tahun >= 2015 AND magnitudo >= 7 ORDER BY tanggal DESC LIMIT 6 OFFSET 0;
--   Checklist  : SELECT i.*, (c.pengguna_id IS NOT NULL) AS siap FROM checklist_item i
--                LEFT JOIN pengguna_checklist c ON c.item_id = i.id AND c.pengguna_id = ? ORDER BY i.urut;
