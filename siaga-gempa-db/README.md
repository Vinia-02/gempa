# Siaga Gempa — PHP + MySQL

Portal informasi & pelaporan gempa. Satu halaman = satu file PHP, satu file CSS (`assets/css/style.css`),
semua data tersimpan di MySQL/MariaDB.

## Pasang (5 langkah)
1. **Syarat:** PHP 8.1+ (ekstensi `pdo_mysql`, `mbstring`, `fileinfo`) dan MySQL 8 / MariaDB 10.5+.
2. **Impor database:** `mysql -u root -p < database/siaga_gempa.sql` (atau lewat phpMyAdmin → Impor). Database `siaga_gempa` dibuat otomatis.
3. **Atur koneksi:** edit `includes/config.php` (host, nama database, user, password) — atau set env `DB_HOST DB_NAME DB_USER DB_PASS`.
4. **Izin tulis** untuk folder `uploads/laporan/` (lampiran foto/video laporan).
5. **Jalankan:** `php -S localhost:8000` lalu buka http://localhost:8000 — atau taruh folder di `htdocs`/`www`.

## Struktur
| Berkas | Fungsi |
|---|---|
| `database/siaga_gempa.sql` | **Satu file SQL**: 17 tabel + 3 view + data awal |
| `includes/config.php` | Pengaturan database |
| `includes/koneksi.php` | **File koneksi** PDO + helper query (`db_all`, `db_row`, `db_val`, `db_exec`) |
| `includes/functions.php` | Sesi, CSRF, login, format tanggal/rupiah, checklist |
| `includes/crud.php` | Definisi tabel admin + validasi + impor/ekspor CSV |
| `index.php` `edukasi.php` `data.php` `orang.php` `lapor.php` `kontak.php` `donasi.php` `berita.php` | Halaman publik |
| `pengguna.php` / `admin.php` | Login + dashboard pengguna / admin |
| `assets/css/style.css` | Satu-satunya CSS |

## Akun demo
- Pengguna: `dinda@email.com` / `siaga123`
- Admin: `andi.rahman@bnpb.go.id` / `admin123` / kode `123456`  → **ganti sebelum dipakai sungguhan**

## Alur & fitur interaktif
**Pengguna:** lapor 4 langkah (draf tersimpan di DB, lampiran diunggah) · hapus draf · pantau status & linimasa laporan · batalkan laporan yang masih menunggu · checklist tas siaga tersimpan di akun · profil & preferensi · riwayat donasi · kampanye aktif di dashboard.

**Admin:**
- **Verifikasi Laporan** — lihat detail lengkap + lampiran, beri catatan, Verifikasi / Tolak / Tutup / kembalikan ke antrean (tercatat di linimasa pelapor).
- **Donasi Masuk** — konfirmasi *Terbayar / Gagal / Menunggu*. Dana kampanye otomatis ikut berubah.
- **Kampanye Donasi** — tambah, ubah, sembunyikan, hapus; tampil di halaman Donasi, dashboard pengguna, dan Ringkasan admin.
- Database Bencana, Gempa Terkini, Orang Hilang & Korban, Posko, Berita, Kontak Darurat, Checklist, Penggunaan Dana, Pengguna: tambah / ubah / hapus.
- **Impor CSV dari perangkat** untuk: Database Bencana, Orang Hilang, Posko, Kampanye, Berita, Kontak, Checklist, Penggunaan Dana. Tombol *Unduh templat CSV* di dalam jendela impor; *Ekspor CSV* untuk membuat cadangan / mengedit di Excel lalu mengimpor lagi (duplikat dilewati).

Format CSV: baris pertama = judul kolom (sama dengan templat), pemisah `,` `;` atau tab, UTF-8. Tanggal `YYYY-MM-DD` (atau `DD/MM/YYYY`), provinsi ditulis namanya, Ya/Tidak atau 1/0.

## Aturan data (agar tampilan selalu konsisten)
- **Donasi tanpa login** diperbolehkan. Donasi hanya masuk ke riwayat sebuah akun bila donatur **sedang login dan email donasi sama dengan email akun**. Selain itu tersimpan atas nama/email yang diisi.
- **Dana kampanye tidak disimpan sebagai angka tetap**: `dana terkumpul = dana_awal + donasi berstatus Terbayar` (view `v_kampanye`). Donasi baru berstatus *Menunggu* sampai admin mengonfirmasi (belum ada payment gateway).
- Kampanye yang lewat `batas_akhir` tampil "Berakhir" dan tidak bisa menerima donasi.
- Statistik Beranda dan semua grafik di Data Bencana dihitung langsung dari tabel `gempa`/`orang` — tidak ada angka statis.
- Draf laporan tidak pernah muncul di antrean admin maupun riwayat pengguna.

## Keamanan
Prepared statement di semua query · token CSRF di semua form · kata sandi di-hash (bcrypt) · batas 5× percobaan login gagal per 5 menit · validasi jenis & isi berkas unggahan · folder `uploads/`, `includes/`, `database/` dikunci via `.htaccess` (Apache; di Nginx tambahkan aturan setara).

## Catatan
- Peta di halaman Data Bencana hanya menampilkan kejadian yang punya koordinat (`peta_x`, `peta_y`); kejadian baru tetap muncul di tabel.
- Akun admin dibuat langsung di database (tidak dari panel) karena butuh kode verifikasi.
