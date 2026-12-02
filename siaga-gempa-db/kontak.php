<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Kontak Darurat';
$activePage = 'kontak';
$q = trim((string)get('q'));
$utama = db_all('SELECT nomor, nama FROM kontak_darurat WHERE utama = 1 ORDER BY urut');
$list = $q === ''
  ? db_all('SELECT * FROM kontak_darurat ORDER BY urut')
  : db_all('SELECT * FROM kontak_darurat WHERE nama LIKE ? OR wilayah LIKE ? ORDER BY urut', ["%$q%", "%$q%"]);
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main class="page">
  <?= page_hero('KONTAK DARURAT', 'Bantuan yang tepat,<br><em>saat dibutuhkan.</em>', 'Simpan nomor penting ini. Untuk kondisi mengancam jiwa, hubungi layanan darurat sesegera mungkin.') ?>
  <section class="section important-numbers">
    <?php foreach ($utama as $x): ?>
      <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $x['nomor'])) ?>"><?= icon('phone') ?><strong><?= e($x['nomor']) ?></strong><span><?= e(explode(' ', explode(' — ', $x['nama'])[0])[0]) ?></span></a>
    <?php endforeach; ?>
  </section>
  <section class="section directory">
    <form method="get" class="block-head">
      <div><span class="kicker">DIREKTORI LAYANAN</span><h2>Temukan bantuan di wilayah Anda</h2></div>
      <label class="search"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Cari lembaga atau wilayah"></label>
    </form>
    <div class="contact-grid">
      <?php foreach ($list as $c): ?>
        <article>
          <div class="contact-icon"><?= icon('phone') ?></div>
          <span class="source-pill"><?= e($c['wilayah']) ?></span>
          <h3><?= e($c['nama']) ?></h3><p><?= e($c['keterangan']) ?></p><strong><?= e($c['nomor']) ?></strong>
          <div>
            <a class="btn btn-primary" href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['nomor'])) ?>"><?= icon('phone') ?> Telepon</a>
            <button type="button" class="btn btn-outline" data-copy="<?= e($c['nomor']) ?>"><?= icon('copy') ?> <span>Salin</span></button>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$list): ?><p>Tidak ada kontak yang cocok dengan pencarian Anda.</p><?php endif; ?>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
