
<?php
// HALAMAN BERANDA: menentukan judul tab browser dan menu yang sedang aktif.
$pageTitle = 'Beranda';
$activePage = 'beranda';
include 'includes/header.php'; // Memanggil navbar dan bagian awal HTML.
?>

<!-- BAGIAN 1: HERO BERANDA - judul utama dan tombol menuju halaman lain. -->
<section class="home-hero seismic-bg">
  <div class="hero-copy">
    <div class="eyebrow light"><span></span> PORTAL KESIAPSIAGAAN INDONESIA</div>
    <h1>Siap sebelum<br>bumi <em>bergetar.</em></h1>
    <p>Pengetahuan yang tepat membantu kita tetap tenang, bertindak cepat, dan saling menjaga saat gempa terjadi.</p>
    <div class="hero-buttons">
      <a class="btn btn-orange" href="edukasi.php">Pelajari mitigasi <span>→</span></a>
      <a class="btn btn-outline" href="lapor.php">Lapor kejadian</a>
    </div>
  </div>

  <!-- KARTU GEMPA TERKINI - data contoh yang saat ini masih ditulis manual. -->
  <div class="quake-card">
    <div class="quake-top">
      <span><i></i> Gempa terkini</span>
      <small>Diperbarui 2 menit lalu</small>
    </div>
    <div class="quake-magnitude">
      5.2
      <small>MAGNITUDO<br><b>Tidak berpotensi tsunami</b></small>
    </div>
    <h3>142 km Barat Daya<br>Bengkulu Selatan</h3>
    <div class="quake-meta">
      <div><small>Kedalaman</small><b>18 km</b></div>
      <div><small>Waktu</small><b>10:42 WIB</b></div>
    </div>
    <div class="quake-bottom">
      <small>Sumber: BMKG</small>
      <a href="data-bencana.php">
        Lihat detail →
      </a>
    </div>
  </div>
</section>

<!-- BAGIAN 2: STATISTIK BENCANA - ringkasan angka pada halaman Beranda. -->
<section class="stats-row">
  <div><small>01</small><strong>3.842</strong><span>kejadian tercatat</span></div>
  <div><small>02</small><strong>184.216</strong><span>korban jiwa</span></div>
  <div><small>03</small><strong>642.890</strong><span>rumah terdampak</span></div>
  <div><small>04</small><strong>742</strong><span>orang masih hilang</span></div>
</section>

<!-- BAGIAN 3: MENU LAYANAN - tautan ke Edukasi, Data, Lapor, dan Donasi. -->
<section class="home-services section-wrap">
  <div class="section-intro">
    <div>
      <div class="eyebrow">SIAP, TANGGAP, PULIH</div>
      <h2>Satu tempat untuk<br><em>lebih siap.</em></h2>
    </div>
    <p>Mulai dari pengetahuan dasar hingga dukungan setelah bencana, temukan informasi yang Anda butuhkan.</p>
  </div>

  <div class="service-grid">
    <a class="service-large" href="edukasi.php">
      <span class="round-icon">♧</span>
      <div class="service-text">
        <small>01 · EDUKASI</small>
        <h3>Kenali risiko.<br>Latih respons.</h3>
        <p>Panduan praktis sebelum, saat, dan setelah gempa untuk seluruh anggota keluarga.</p>
        <b>Mulai belajar →</b>
      </div>
      <div class="rings"></div>
    </a>

    <a class="service-data" href="data-bencana.php">
      <small>02 · DATA BENCANA</small>
      <h3>Lihat pola,<br>pahami dampak.</h3>
      <svg viewBox="0 0 320 90" role="img" aria-label="Grafik tren gempa">
        <path d="M0 72 C35 70 36 28 68 45 S111 73 142 34 S180 66 207 39 S258 49 320 5" fill="none" stroke="#f0a928" stroke-width="2"/>
        <path d="M0 72 C35 70 36 28 68 45 S111 73 142 34 S180 66 207 39 S258 49 320 5 V90 H0Z" fill="#d6a02d" opacity=".12"/>
      </svg>
      <b>Jelajahi dashboard →</b>
    </a>

    <a class="service-report" href="lapor.php">
      <span>▤</span>
      <div>
        <small>03 · LAPORKAN</small>
        <h3>Informasi Anda berarti.</h3>
        <p>Bantu petugas mendapat gambaran lapangan yang lebih utuh.</p>
      </div>
    </a>

    <a class="service-donate" href="donasi.php">
      <span>♡</span>
      <div>
        <small>04 · DONASI</small>
        <h3>Pulih bersama.</h3>
        <p>Salurkan bantuan ke kampanye terverifikasi dan pantau penggunaannya.</p>
      </div>
      <b>→</b>
    </a>
  </div>
</section>

<!-- BAGIAN 4: BERITA TERBARU - kartu berita dan tautan sumber informasi. -->
<section class="news-section section-wrap">
  <div class="news-heading">
    <div>
      <div class="eyebrow">KABAR TERBARU</div>
      <h2>Informasi yang<br><em>perlu diketahui.</em></h2>
    </div>
    <a class="btn btn-light" href="https://www.bmkg.go.id/gempabumi/gempabumi-realtime" target="_blank" rel="noopener noreferrer">Semua berita →</a>
  </div>

  <div class="news-grid">
    <a class="news-card"
       href="https://manado.tribunnews.com/sulawesi-utara/1902699/gempa-bumi-guncang-sulawesi-utata-senin-30-november-2026-gempanya-terjadi-pagi-ini-di-talaud"
       target="_blank"
       rel="noopener noreferrer">
      <div class="news-art art-teal">
        <span>∿</span>
        <b>01</b>
      </div>
      <div class="news-body">
        <small>BERITA GEMPA</small>
        <h3>Gempa Bumi Guncang Sulawesi Utara, Senin 30 November 2026</h3>
        <p>Tribun Manado · 30 November 2026</p>
        <b>Baca berita →</b>
      </div>
    </a>
    <a class="news-card"
       href="https://www.bmkg.go.id/gempabumi/gempabumi-realtime"
       target="_blank"
       rel="noopener noreferrer">
      <div class="news-art art-yellow">
        <span>⌂</span>
        <b>02</b>
      </div>
      <div class="news-body">
        <small>DATA RESMI BMKG</small>
        <h3>Informasi Gempa Bumi Terkini dan Real-Time Indonesia</h3>
        <p>BMKG · Data gempa terkini</p>
        <b>Lihat informasi →</b>
      </div>
    </a>

    <a class="news-card"
       href="https://mediaindonesia.com/jabar/berita/943093/bmkg-ingatkan-waspada-gempa-susulan-di-sukabumi-setelah-gempa-m57-pada-minggu-siang"
       target="_blank"
       rel="noopener noreferrer">
      <div class="news-art art-sage">
        <span>◫</span>
        <b>03</b>
      </div>
      <div class="news-body">
        <small>IMBAUAN BMKG</small>
        <h3>BMKG Ingatkan Waspada Gempa Susulan di Sukabumi</h3>
        <p>Media Indonesia</p>
        <b>Baca berita →</b>
      </div>
    </a>
  </div>
</section>
<?php
// MEMANGGIL FOOTER: menampilkan informasi bagian bawah dan menutup HTML.
include 'includes/footer.php';
?>
