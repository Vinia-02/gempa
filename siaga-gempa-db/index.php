<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Beranda';
$activePage = 'beranda';

$terkini = db_row('SELECT * FROM gempa_terkini ORDER BY waktu DESC LIMIT 1');
$agg = db_row("SELECT COUNT(*) AS n, COALESCE(SUM(korban_jiwa),0) AS mati, COALESCE(SUM(pengungsi),0) AS peng FROM gempa");
$dicari = (int)db_val("SELECT COUNT(*) FROM orang WHERE status = 'Dicari'");
$stats = [
  ['kejadian tercatat', num($agg['n'])],
  ['korban jiwa', num($agg['mati'])],
  ['pengungsi tercatat', num($agg['peng'])],
  ['orang masih dicari', num($dicari)],
];
$berita  = db_all('SELECT * FROM berita WHERE terbit = 1 ORDER BY tanggal DESC, id DESC LIMIT 3');
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main>
  <section class="hero">
    <?= topo() ?>
    <div class="hero-copy">
      <div class="eyebrow"><span></span> Portal kesiapsiagaan Indonesia</div>
      <h1>Siap sebelum<br>bumi <em>bergetar.</em></h1>
      <p>Pengetahuan yang tepat membantu kita tetap tenang, bertindak cepat, dan saling menjaga saat gempa terjadi.</p>
      <div class="button-row">
        <a class="btn btn-primary" href="edukasi.php">Pelajari mitigasi <?= icon('arrow') ?></a>
        <a class="btn btn-outline" href="lapor.php">Lapor kejadian</a>
      </div>
    </div>
    <aside class="latest-card">
      <?php if ($terkini): ?>
        <div class="card-head"><span class="live-dot"></span><b>Gempa terkini</b><small>Diperbarui <?= e(waktu_lalu($terkini['diperbarui'])) ?></small></div>
        <div class="magnitude"><strong><?= e($terkini['magnitudo']) ?></strong><span>MAGNITUDO<br><b><?= $terkini['potensi_tsunami'] ? 'Berpotensi tsunami' : 'Tidak berpotensi tsunami' ?></b></span></div>
        <h3><?= e($terkini['lokasi']) ?></h3>
        <div class="quake-meta"><span>Kedalaman<b><?= (int)$terkini['kedalaman_km'] ?> km</b></span><span>Waktu<b><?= e(date('H:i', strtotime($terkini['waktu']))) ?> WIB</b></span></div>
        <div class="source-row"><span>Sumber: <?= e($terkini['sumber']) ?></span><a href="data.php">Lihat detail <?= icon('arrow', 16) ?></a></div>
      <?php else: ?>
        <div class="card-head"><b>Gempa terkini</b></div><h3>Belum ada data gempa terkini.</h3>
      <?php endif; ?>
    </aside>
  </section>

  <section class="stats" aria-label="Ringkasan statistik">
    <?php foreach ($stats as $i => $st): ?>
      <div><span>0<?= $i + 1 ?></span><strong><?= e($st[1]) ?></strong><p><?= e($st[0]) ?></p></div>
    <?php endforeach; ?>
  </section>

  <section class="section features">
    <div class="section-intro">
      <div><span class="kicker">SIAP, TANGGAP, PULIH</span><h2>Satu tempat untuk<br><em>lebih siap.</em></h2></div>
      <p>Mulai dari pengetahuan dasar hingga dukungan setelah bencana, temukan informasi yang Anda butuhkan.</p>
    </div>
    <div class="feature-grid">
      <a class="feature-main" href="edukasi.php">
        <div class="feature-icon"><?= icon('shield', 30) ?></div><span>01 · EDUKASI</span>
        <h3>Kenali risiko.<br>Latih respons.</h3>
        <p>Panduan praktis sebelum, saat, dan setelah gempa untuk seluruh anggota keluarga.</p>
        <button type="button" tabindex="-1">Mulai belajar <?= icon('arrow') ?></button><div class="rings"></div>
      </a>
      <a class="feature-data" href="data.php">
        <span>02 · DATA BENCANA</span><h3>Lihat pola,<br>pahami dampak.</h3>
        <div class="mini-chart"><svg viewBox="0 0 420 120"><path d="M0 100 C40 92 50 45 90 72 S150 90 185 48 S245 105 280 50 S355 65 420 14"/><path class="area" d="M0 100 C40 92 50 45 90 72 S150 90 185 48 S245 105 280 50 S355 65 420 14V120H0Z"/></svg></div>
        <button type="button" tabindex="-1">Jelajahi dashboard <?= icon('arrow') ?></button>
      </a>
      <a class="feature-small terracotta" href="lapor.php">
        <?= icon('report', 30) ?><div><span>03 · LAPORKAN</span><h3>Informasi Anda berarti.</h3><p>Bantu petugas mendapat gambaran lapangan yang lebih utuh.</p></div><?= icon('arrow') ?>
      </a>
      <a class="feature-small" href="donasi.php">
        <?= icon('heart', 30) ?><div><span>04 · DONASI</span><h3>Pulih bersama.</h3><p>Salurkan bantuan ke kampanye terverifikasi dan pantau penggunaannya.</p></div><?= icon('arrow') ?>
      </a>
    </div>
  </section>

  <section class="section news-section">
    <div class="section-title-row">
      <div><span class="kicker">KABAR TERBARU</span><h2>Informasi yang<br><em>perlu diketahui.</em></h2></div>
      <a class="btn btn-outline" href="berita.php">Semua berita <?= icon('arrow') ?></a>
    </div>
    <div class="news-grid">
      <?php foreach ($berita as $i => $n): ?>
        <article class="news-card">
          <div class="news-art art-<?= $i ?>"><?= icon($i === 0 ? 'wave' : ($i === 1 ? 'home' : 'map'), 44) ?><span>0<?= $i + 1 ?></span></div>
          <div>
            <span class="tag"><?= e($n['kategori']) ?></span>
            <h3><?= e($n['judul']) ?></h3>
            <p><?= e($n['sumber']) ?> · <?= e(tgl_panjang($n['tanggal'])) ?></p>
            <a href="<?= e($n['url'] ?: 'berita.php') ?>">Baca berita <?= icon('arrow', 16) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
