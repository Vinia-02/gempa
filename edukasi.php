<?php
// HALAMAN EDUKASI: judul halaman dan penanda menu Edukasi di navbar.
$pageTitle = 'Edukasi';
$activePage = 'edukasi';

// Memanggil header bersama (logo, navbar, dan pembuka <main>).
include 'includes/header.php';
?>

<!-- BAGIAN 1: JUDUL HALAMAN EDUKASI -->
<section class="education-hero seismic-bg">
  <div class="eyebrow light">
    <span></span> PUSAT EDUKASI
  </div>

  <h1>Paham risikonya,<br><em>siap tindakannya.</em></h1>
  <p>Panduan ringkas untuk memahami gempa dan melindungi diri serta orang terdekat.</p>
</section>

<!-- BAGIAN 2: PENGERTIAN GEMPA DAN FOTO ILUSTRASI -->
<section class="earthquake-explainer section-wrap">
  <!-- Kolom kiri: penjelasan dan istilah penting tentang gempa. -->
  <div class="explain-copy">
    <div class="eyebrow">01 · PENGERTIAN</div>
    <h2>Apa itu gempa bumi?</h2>

    <p>
      Gempa bumi adalah getaran pada permukaan bumi akibat pelepasan energi
      dari dalam secara tiba-tiba. Sebagian besar terjadi karena pergerakan
      lempeng tektonik, aktivitas vulkanik, atau runtuhan.
    </p>

    <!-- Empat kotak istilah dasar gempa bumi. -->
    <div class="term-grid">
      <div>
        <b>Magnitudo</b>
        <span>Ukuran energi yang dilepaskan</span>
      </div>
      <div>
        <b>Intensitas</b>
        <span>Dampak guncangan di lokasi</span>
      </div>
      <div>
        <b>Episentrum</b>
        <span>Titik di permukaan bumi</span>
      </div>
      <div>
        <b>Hiposentrum</b>
        <span>Sumber gempa di kedalaman</span>
      </div>
    </div>
  </div>

  <!-- Kolom kanan: foto gempa.
       Simpan foto di folder assets dengan nama gempa.jpeg. -->
  <div class="earthquake-image">
    <img src="assets/gempa.jpeg" alt="Retakan permukaan tanah akibat gempa bumi">
</section>

<!-- BAGIAN 3: MATERI MITIGASI SEBELUM, SAAT, DAN SESUDAH GEMPA.
     Tombol tab bekerja melalui JavaScript di assets/script.js. -->
<section class="mitigation-section section-wrap">
  <div class="mitigation-heading">
    <div>
      <div class="eyebrow">02 · MITIGASI</div>
      <h2>Tahu harus berbuat apa.</h2>
    </div>

    <!-- Tombol untuk mengganti materi mitigasi. -->
    <div class="tabs" role="tablist">
      <button class="tab active" data-phase="before" role="tab" aria-selected="true">
        Sebelum
      </button>
      <button class="tab" data-phase="during" role="tab" aria-selected="false">
        Saat
      </button>
      <button class="tab" data-phase="after" role="tab" aria-selected="false">
        Sesudah
      </button>
    </div>
  </div>

  <!-- Tempat kartu mitigasi ditampilkan dan diganti oleh JavaScript. -->
  <div class="mitigation-cards" id="mitigationCards" aria-live="polite">
    <article class="mitigation-card">
      <small>01</small>
      <span class="round-icon">◫</span>
      <h3>Kenali jalur evakuasi dan titik kumpul terdekat</h3>
      <p>Kenali jalur evakuasi dan titik kumpul terdekat.</p>
    </article>

    <article class="mitigation-card">
      <small>02</small>
      <span class="round-icon">♧</span>
      <h3>Amankan lemari dan perabot berat ke dinding</h3>
      <p>Amankan lemari dan perabot berat ke dinding.</p>
    </article>

    <article class="mitigation-card">
      <small>03</small>
      <span class="round-icon">♙</span>
      <h3>Ikuti simulasi bersama keluarga dan lingkungan</h3>
      <p>Ikuti simulasi bersama keluarga dan lingkungan.</p>
    </article>
  </div>
</section>

<!-- BAGIAN 4: TAS SIAGA DAN CHECKLIST PERLENGKAPAN DARURAT -->
<section class="go-bag-section">
  <div class="go-bag-inner">

    <!-- Judul dan penjelasan tas siaga. -->
    <div class="go-bag-title">
      <div class="eyebrow">03 · TAS SIAGA</div>
      <h2>Siapkan yang penting,<br>sebelum dibutuhkan.</h2>
      <p>
        Siapkan perlengkapan darurat yang mudah dibawa dan dapat dijangkau
        seluruh anggota keluarga.
      </p>
    </div>

    <!-- Angka progres dan tombol cetak checklist. -->
    <div class="checklist-panel">
      <div class="checklist-status">
        <div><strong id="checkCount">0</strong> dari 12 siap</div>
        <div class="progress-track">
          <span id="progressBar"></span>
        </div>
      </div>

      <!-- Tombol membuka jendela cetak; pilih Save as PDF di browser. -->
      <button class="btn btn-light download-checklist" id="printChecklist">
        ↓ &nbsp; Unduh checklist (PDF)
      </button>
    </div>

    <!-- Daftar barang yang bisa dicentang oleh pengunjung. -->
    <div class="checklist-grid">
      <div class="check-group">
        <h3>Dokumen</h3>
        <label><input type="checkbox"> KTP &amp; Kartu Keluarga</label>
        <label><input type="checkbox"> Salinan dokumen penting</label>
      </div>

      <div class="check-group">
        <h3>Makanan &amp; Minuman</h3>
        <label><input type="checkbox"> Air minum 3 liter/orang</label>
        <label><input type="checkbox"> Makanan tahan lama</label>
      </div>

      <div class="check-group">
        <h3>Kesehatan</h3>
        <label><input type="checkbox"> Kotak P3K</label>
        <label><input type="checkbox"> Obat pribadi &amp; masker</label>
      </div>

      <div class="check-group">
        <h3>Peralatan</h3>
        <label><input type="checkbox"> Senter &amp; baterai</label>
        <label><input type="checkbox"> Peluit dan pisau lipat</label>
      </div>

      <div class="check-group">
        <h3>Pakaian</h3>
        <label><input type="checkbox"> Pakaian ganti</label>
        <label><input type="checkbox"> Jas hujan &amp; selimut</label>
      </div>

      <div class="check-group">
        <h3>Komunikasi</h3>
        <label><input type="checkbox"> Radio portabel</label>
        <label><input type="checkbox"> Power bank &amp; kabel</label>
      </div>
    </div>
  </div>
</section>

<?php
// MEMANGGIL FOOTER: menampilkan bagian bawah website dan memuat JavaScript.
include 'includes/footer.php';
?>
