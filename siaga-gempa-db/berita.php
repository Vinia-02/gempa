<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Berita';
$activePage = 'berita';
$q = trim((string)get('q'));
$src = get('sumber', 'Semua sumber');
$where = ['terbit = 1']; $params = [];
if ($q !== '') { $where[] = 'judul LIKE ?'; $params[] = "%$q%"; }
if ($src === 'BMKG' || $src === 'BNPB') { $where[] = 'sumber = ?'; $params[] = $src; }
elseif ($src === 'Media nasional') $where[] = "sumber NOT IN ('BMKG','BNPB')";
$list = db_all('SELECT * FROM berita WHERE ' . implode(' AND ', $where) . ' ORDER BY tanggal DESC, id DESC', $params);
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main class="page">
  <?= page_hero('BERITA BENCANA', 'Tetap terinformasi,<br><em>tanpa kepanikan.</em>', 'Kabar pilihan dari sumber resmi dan media tepercaya untuk membantu Anda memahami situasi.') ?>
  <section class="section all-news">
    <form class="filter-line" method="get">
      <label class="search"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Cari berita..."></label>
      <select name="sumber" onchange="this.form.submit()">
        <?php foreach (['Semua sumber','BMKG','BNPB','Media nasional'] as $o): ?><option <?= $src === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-primary">Cari</button></noscript>
    </form>
    <div class="news-list">
      <?php foreach ($list as $i => $n): ?>
        <a href="<?= e($n['url'] ?: 'https://www.bmkg.go.id') ?>" target="_blank" rel="noreferrer">
          <span class="news-index">0<?= $i + 1 ?></span>
          <div><span class="tag"><?= e($n['kategori']) ?></span><h3><?= e($n['judul']) ?></h3><p><?= e($n['sumber']) ?> · <?= e(tgl_panjang($n['tanggal'])) ?></p></div>
          <?= icon('arrow') ?>
        </a>
      <?php endforeach; ?>
      <?php if (!$list): ?><p>Tidak ada berita yang cocok.</p><?php endif; ?>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
