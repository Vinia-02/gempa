SIAGA GEMPA - PANDUAN SINGKAT PROJECT PHP

==================================================
1. CARA MENJALANKAN WEBSITE
==================================================
1. Ekstrak folder siaga-gempa ke C:\xampp\htdocs\
2. Buka XAMPP, lalu jalankan Apache.
3. Buka browser dan ketik:
   http://localhost/siaga-gempa/
4. Halaman Edukasi:
   http://localhost/siaga-gempa/edukasi.php

==================================================
2. SUSUNAN FILE DAN KEGUNAANNYA
==================================================

FILE HALAMAN WEBSITE
- index.php
  Halaman BERANDA. Berisi judul utama, kartu gempa terkini,
  statistik, menu layanan, dan berita terbaru.

- edukasi.php
  Halaman EDUKASI. Berisi pengertian gempa, foto, istilah gempa,
  tab mitigasi sebelum/saat/sesudah, dan checklist tas siaga.

- data-bencana.php
  Tempat untuk membuat halaman DATA BENCANA. Saat ini masih kosong.

- orang-hilang.php
  Tempat untuk membuat halaman ORANG HILANG. Saat ini masih kosong.

- lapor.php
  Tempat untuk membuat halaman LAPOR KEJADIAN. Saat ini masih kosong.

- kontak-darurat.php
  Tempat untuk membuat halaman KONTAK DARURAT. Saat ini masih kosong.

- donasi.php
  Tempat untuk membuat halaman DONASI. Saat ini masih kosong.

- berita.php
  Tempat untuk membuat halaman daftar BERITA. Saat ini masih kosong.

- berita-detail.php
  Halaman untuk menampilkan isi/ringkasan berita berdasarkan nomor berita.

- dashboard_admin.php
  Tempat untuk membuat halaman DASHBOARD ADMIN. Saat ini masih kosong.

- dashboard_pengguna.php
  Tempat untuk membuat halaman DASHBOARD PENGGUNA. Saat ini masih kosong.


FOLDER includes (bagian yang dipakai bersama)
- includes/header.php
  Bagian ATAS website: pengaturan judul halaman, navbar, logo,
  menu Masuk, tombol Lapor, dan pembuka area konten.

- includes/footer.php
  Bagian BAWAH website: informasi footer dan pemanggilan JavaScript.
  File ini juga menutup area konten dan tag HTML.


FOLDER assets (file tampilan, gambar, dan interaksi)
- assets/style.css
  CSS UTAMA. Mengatur warna, ukuran tulisan, jarak, layout,
  navbar, foto, kartu, tampilan laptop, tampilan HP, dan tampilan cetak.

- assets/script.js
  JAVASCRIPT AKTIF. Mengatur menu HP, menu Masuk, tab mitigasi,
  hitungan checklist, dan tombol cetak checklist.

- assets/edukasi.js
  File JavaScript alternatif/lama yang disimpan sebagai referensi.
  Saat ini TIDAK dipanggil oleh halaman website. JavaScript aktif
  yang dipakai adalah assets/script.js.

- assets/gempa.jpeg
  Foto yang dipakai pada bagian pengertian gempa di halaman Edukasi.


==================================================
3. BAGIAN MANA YANG HARUS DIEDIT?
==================================================
Ingin mengganti tulisan di Beranda?
- Buka index.php.

Ingin mengganti tulisan atau foto di halaman Edukasi?
- Buka edukasi.php.
- Foto Edukasi saat ini dipanggil dari assets/gempa.jpeg.

Ingin mengganti warna, ukuran foto, posisi kolom, atau tampilan HP?
- Buka assets/style.css.
- Cari judul komentar seperti:
  "HALAMAN EDUKASI", "TAMPILAN HP", atau "HEADER / NAVBAR".

Ingin mengubah isi tab Sebelum, Saat, dan Sesudah?
- Buka assets/script.js.
- Cari bagian "MATERI MITIGASI GEMPA".

Ingin mengubah cara checklist menghitung progres?
- Buka assets/script.js.
- Cari bagian "CHECKLIST TAS SIAGA".

Ingin mengubah menu yang tampil di semua halaman?
- Buka includes/header.php.

Ingin mengubah informasi bagian bawah website?
- Buka includes/footer.php.


==================================================
4. CATATAN PENTING
==================================================
- Header dan footer dipakai bersama oleh halaman-halaman website.
- Jangan menghapus pemanggilan includes/header.php dan includes/footer.php
  dari halaman yang sudah menggunakannya.
- File assets/script.js dipanggil dari includes/footer.php.
- Kartu gempa di Beranda masih menggunakan angka contoh yang ditulis langsung
  di index.php, belum mengambil data otomatis dari BMKG.
- Halaman Data Bencana, Orang Hilang, Lapor, Kontak Darurat, Donasi,
  Berita, dan Dashboard masih berupa halaman persiapan/placeholder.
- Website belum memakai database atau sistem login sungguhan.
