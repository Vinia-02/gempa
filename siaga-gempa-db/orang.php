<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Orang Hilang';
$activePage = 'orang';

$tab    = in_array(get('tab'), ['Orang Hilang','Korban','Pengungsi'], true) ? get('tab') : 'Orang Hilang';
$query  = trim((string)get('q'));
$gender = get('gender', 'Semua');
$status = get('status', 'Semua');

$where = []; $params = [];
$where[] = $tab === 'Korban' ? "o.status = 'Dikonfirmasi korban'" : "o.status <> 'Dikonfirmasi korban'";
if ($query !== '')       { $where[] = '(o.nama LIKE ? OR o.lokasi_terakhir LIKE ?)'; $params[] = "%$query%"; $params[] = "%$query%"; }
if ($gender !== 'Semua') { $where[] = 'o.gender = ?'; $params[] = $gender; }
if ($status !== 'Semua') { $where[] = 'o.status = ?'; $params[] = $status; }
$people  = $tab === 'Pengungsi' ? [] : db_all('SELECT o.* FROM orang o WHERE ' . implode(' AND ', $where) . ' ORDER BY o.id', $params);
$shelters = $tab === 'Pengungsi' ? db_all('SELECT * FROM posko ORDER BY id') : [];

$person = ctype_digit(get('detail')) ? db_row('SELECT * FROM orang WHERE id = ?', [(int)get('detail')]) : null;
$cls = fn(string $s) => $s === 'Dicari' ? 'danger' : ($s === 'Ditemukan' ? 'safe' : 'dark');
$usiaGender = fn(array $p) => ($p['usia'] !== null ? $p['usia'] . ' tahun · ' : '') . $p['gender'];

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main class="page">
  <?= page_hero('PENCARIAN & PENGUNGSI', 'Temukan kabar,<br><em>hubungkan kembali.</em>', 'Informasi terverifikasi untuk membantu keluarga menemukan orang terdekat dan lokasi pengungsian.') ?>
  <section class="section people-section">
    <div class="section-title-row">
      <div class="tabs large">
        <?php foreach (['Orang Hilang','Korban','Pengungsi'] as $t): ?>
          <a href="?tab=<?= urlencode($t) ?>" class="<?= $tab === $t ? 'active' : '' ?>"><?= e($t) ?></a>
        <?php endforeach; ?>
      </div>
      <a class="btn btn-primary" href="lapor.php"><?= icon('plus') ?> Laporkan orang hilang</a>
    </div>

    <?php if ($tab !== 'Pengungsi'): ?>
      <form class="filter-line" method="get">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <label class="search"><?= icon('search') ?><input name="q" value="<?= e($query) ?>" placeholder="Cari nama atau lokasi"></label>
        <select name="gender" onchange="this.form.submit()">
          <?php foreach (['Semua' => 'Semua gender', 'Perempuan' => 'Perempuan', 'Laki-laki' => 'Laki-laki'] as $v => $l): ?>
            <option value="<?= e($v) ?>" <?= $gender === $v ? 'selected' : '' ?>><?= e($l) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" onchange="this.form.submit()">
          <?php foreach (['Semua' => 'Semua status', 'Dicari' => 'Dicari', 'Ditemukan' => 'Ditemukan', 'Dikonfirmasi korban' => 'Dikonfirmasi korban'] as $v => $l): ?>
            <option value="<?= e($v) ?>" <?= $status === $v ? 'selected' : '' ?>><?= e($l) ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-primary">Cari</button></noscript>
      </form>
    <?php endif; ?>

    <?php if ($tab === 'Pengungsi'): ?>
      <div class="shelters"><div class="table-wrap">
        <table>
          <thead><tr><th>Nama posko</th><th>Lokasi</th><th>Pengungsi</th><th>Kebutuhan mendesak</th><th>Kapasitas</th></tr></thead>
          <tbody>
            <?php foreach ($shelters as $r): ?>
              <tr><td><b><?= e($r['nama']) ?></b></td><td><?= e($r['lokasi']) ?></td><td><?= num($r['jumlah_pengungsi']) ?> orang</td><td><span class="need"><?= e($r['kebutuhan_mendesak']) ?></span></td>
                <td><div class="capacity"><i><em style="width:<?= (int)$r['kapasitas_persen'] ?>%"></em></i><span><?= (int)$r['kapasitas_persen'] ?>%</span></div></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div></div>
    <?php elseif ($people): ?>
      <div class="people-grid">
        <?php foreach ($people as $p): ?>
          <article class="person-card">
            <div class="silhouette"><?= icon('user', 70) ?><span><?= e($p['kode']) ?></span></div>
            <div>
              <span class="status <?= $cls($p['status']) ?>"><?= e($p['status']) ?></span>
              <h3><?= e($p['nama']) ?></h3><p><?= e($usiaGender($p)) ?></p>
              <dl><div><dt>Terakhir terlihat</dt><dd><?= e($p['lokasi_terakhir']) ?></dd></div><div><dt>Tanggal</dt><dd><?= e(tgl_pendek($p['tanggal'])) ?></dd></div></dl>
              <a class="btn btn-outline" href="<?= e(qs(['detail' => $p['id']])) ?>">Lihat detail</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state"><?= icon('search', 34) ?><h3>Belum ada hasil yang cocok</h3><p>Coba ubah nama, lokasi, gender, atau status pencarian.</p></div>
    <?php endif; ?>
  </section>

  <?php if ($person): ?>
    <?= modal_open(qs(['detail' => null]), 'person-detail') ?>
      <span class="kicker">DATA TERINFORMASI</span>
      <div class="person-detail-head">
        <div class="silhouette"><?= icon('user', 65) ?></div>
        <div><span class="status <?= $cls($person['status']) ?>"><?= e($person['status']) ?></span><h2><?= e($person['nama']) ?></h2><p><?= e($usiaGender($person)) ?></p></div>
      </div>
      <dl class="report-facts">
        <div><dt>ID data</dt><dd><?= e($person['kode']) ?></dd></div>
        <div><dt>Lokasi terakhir</dt><dd><?= e($person['lokasi_terakhir']) ?></dd></div>
        <div><dt>Tanggal hilang</dt><dd><?= e(tgl_pendek($person['tanggal'])) ?></dd></div>
        <div><dt>Ciri fisik</dt><dd><?= e($person['ciri_fisik'] ?: 'Belum ada keterangan.') ?></dd></div>
        <div><dt>Kontak posko</dt><dd><?= e($person['kontak_posko'] ?: 'BNPB 117') ?></dd></div>
      </dl>
      <div class="notice"><?= icon('shield') ?><p>Jika memiliki informasi, jangan menghubungi keluarga secara langsung. Sampaikan melalui petugas atau buat laporan resmi.</p></div>
      <a class="btn btn-primary" href="lapor.php">Saya memiliki informasi</a>
    <?= modal_close() ?>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
