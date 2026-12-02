<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Data Bencana';
$activePage = 'data';

/* ---------- Filter, urut, pencarian (dijalankan di SQL) ---------- */
$q        = trim((string)get('q'));
$urut     = in_array(get('urut'), ['tahun','m','jiwa'], true) ? get('urut') : 'tahun';
$tahun    = get('tahun', 'all');
$provinsi = get('provinsi', 'all');
$mag      = get('mag', 'all');
$hal      = max(1, (int)get('hal', 1));

$where = []; $params = [];
if ($q !== '')            { $where[] = 'lokasi LIKE ?'; $params[] = '%' . $q . '%'; }
if ($tahun === '2015')    { $where[] = 'tahun >= 2015'; }
if ($provinsi !== 'all')  { $where[] = 'provinsi = ?'; $params[] = $provinsi; }
if ($mag === '7')         { $where[] = 'magnitudo >= 7'; }
if ($mag === '5-6.9')     { $where[] = 'magnitudo >= 5 AND magnitudo < 7'; }
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$orderCol = ['tahun' => 'tanggal', 'm' => 'magnitudo', 'jiwa' => 'korban_jiwa'][$urut];
$ORDER = "ORDER BY $orderCol DESC, id DESC";

/* ---------- Ekspor CSV ---------- */
if (get('ekspor') === '1') {
  $out = [['Lokasi','Provinsi','Tahun','Tanggal','Magnitudo','Kedalaman km','Korban Jiwa','Luka','Hilang','Pengungsi','Kerugian','Sumber']];
  foreach (db_all("SELECT * FROM v_gempa $W $ORDER", $params) as $x)
    $out[] = [$x['lokasi'], $x['provinsi'], $x['tahun'], tgl_pendek($x['tanggal']), $x['magnitudo'], $x['kedalaman_km'], $x['korban_jiwa'], $x['luka'], $x['hilang'], $x['pengungsi'], $x['kerugian_label'], $x['sumber']];
  send_csv('arsip-gempa-indonesia.csv', $out);
}

$pageSize   = 6;
$totalRows  = (int)db_val("SELECT COUNT(*) FROM v_gempa $W", $params);
$totalPages = max(1, (int)ceil($totalRows / $pageSize));
$hal        = min($hal, $totalPages);
$offset     = ($hal - 1) * $pageSize;
$pageRows   = db_all("SELECT * FROM v_gempa $W $ORDER LIMIT $pageSize OFFSET $offset", $params);

/* Peta: 10 kejadian bertanda posisi; pilihan default = Palu & Donggala */
$markers  = db_all('SELECT id, lokasi, magnitudo, peta_x, peta_y FROM gempa WHERE peta_x IS NOT NULL ORDER BY id LIMIT 10');
$selected = ctype_digit(get('pilih')) ? db_row('SELECT * FROM v_gempa WHERE id = ?', [(int)get('pilih')]) : null;
$selected ??= db_row("SELECT * FROM v_gempa WHERE lokasi = 'Palu & Donggala'") ?? db_row('SELECT * FROM v_gempa ORDER BY id LIMIT 1');
$recordOpen = get('rekaman') === '1' && $selected;

/* Grafik dihitung langsung dari arsip gempa, bukan angka tetap */
$agg = db_row('SELECT COUNT(*) AS n, COALESCE(SUM(pengungsi),0) AS peng, COALESCE(SUM(luka),0) AS luka, COALESCE(SUM(korban_jiwa),0) AS mati, COALESCE(SUM(hilang),0) AS hilang,
                      MIN(YEAR(tanggal)) AS y1, MAX(YEAR(tanggal)) AS y2, MAX(diperbarui) AS upd,
                      COALESCE(SUM(magnitudo < 5),0) AS m1, COALESCE(SUM(magnitudo >= 5 AND magnitudo < 6),0) AS m2,
                      COALESCE(SUM(magnitudo >= 6 AND magnitudo < 7),0) AS m3, COALESCE(SUM(magnitudo >= 7),0) AS m4 FROM gempa');
$korban = [['Mengungsi', (int)$agg['peng']], ['Luka-luka', (int)$agg['luka']], ['Meninggal', (int)$agg['mati']], ['Hilang', (int)$agg['hilang']]];
$korbanMax = max(1, ...array_column($korban, 1));
$magBuckets = [['< 5,0', (int)$agg['m1']], ['5,0 – 5,9', (int)$agg['m2']], ['6,0 – 6,9', (int)$agg['m3']], ['≥ 7,0', (int)$agg['m4']]];
$magMax = max(1, ...array_column($magBuckets, 1));

$y2 = (int)($agg['y2'] ?: date('Y')); $years = range($y2 - 7, $y2); $perYear = array_fill_keys($years, 0);
foreach (db_all('SELECT YEAR(tanggal) AS y, COUNT(*) AS n FROM gempa WHERE YEAR(tanggal) BETWEEN ? AND ? GROUP BY YEAR(tanggal)', [$y2 - 7, $y2]) as $r) $perYear[(int)$r['y']] = (int)$r['n'];
$trendMax = max(1, ...array_values($perYear)); $trendPts = [];
foreach (array_values($perYear) as $i => $n) $trendPts[] = [round(40 + $i * 91.4, 1), round(200 - ($n / $trendMax) * 160, 1)];
$trendLine = 'M' . implode('L', array_map(fn($p) => $p[0] . ' ' . $p[1], $trendPts));
$provNames = provinsi_names();

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';

?>
<main class="page data-page">
  <?= page_hero('DATA BENCANA', 'Jejak gempa,<br><em>dibaca bersama.</em>', 'Jelajahi data historis gempa Indonesia untuk memahami pola dan dampaknya.') ?>

  <section class="section map-section" id="peta">
    <div class="block-head">
      <div><span class="kicker">PETA SEBARAN NASIONAL</span><h2>Gempa signifikan di Indonesia</h2></div>
      <span class="updated">Cakupan 6° LU–11° LS · 95°–141° BT · Diperbarui <?= e(tgl_pendek($agg['upd'])) ?></span>
    </div>
    <div class="map-layout">
      <div class="indo-map" aria-label="Peta Indonesia dari Aceh hingga Papua dengan penanda gempa">
        <div class="map-scope">WILAYAH REPUBLIK INDONESIA</div>
        <svg viewBox="0 0 900 330" role="img" aria-labelledby="map-title map-description">
          <title id="map-title">Peta sebaran gempa Indonesia</title>
          <desc id="map-description">Peta hanya menampilkan wilayah kepulauan Indonesia dari Sumatra, Jawa, Kalimantan, Sulawesi, Maluku, Nusa Tenggara, hingga Papua.</desc>
          <g class="map-grid"><path d="M30 65H870M30 130H870M30 195H870M30 260H870M130 35V295M290 35V295M450 35V295M610 35V295M770 35V295"/></g>
          <g class="islands">
            <path class="island" d="M65 70l23-9 18 7 13 21 20 14 19 24 23 20 17 29 25 23-11 20-22-9-17-23-23-13-17-29-22-21-17-27-24-18z"/>
            <path class="island" d="M210 220l49 5 53 8 55 3 38 10-11 13-62-5-54-7-48-4-25-10z"/>
            <path class="island" d="M302 77l43-24 57 8 34 28-4 53-29 38-48 11-44-25-16-43z"/>
            <path class="island" d="M476 92l22-18 19 10 3 28 18 13 23-25 14 7-13 35-24 14 25 26-15 24-23-32-19-9-9 37-19 3 2-53-20-25z"/>
            <path class="island" d="M676 103l45-20 65 9 66 30-12 47-55 29-51-8-34-29-42-19z"/>
            <path class="island small-island" d="M403 250l18-3 12 7-13 8-18-4zM439 254l18-5 13 8-13 8-17-3zM474 259l18-4 12 9-14 8-17-5zM510 263l17-3 12 8-13 9-16-4zM547 265l16-2 11 8-12 8-15-5z"/>
            <path class="island small-island" d="M598 129l11-8 9 10-7 13-12-4zM626 157l13-8 10 13-11 12-12-5zM602 190l9-10 11 8-6 14z"/>
          </g>
          <g class="island-labels"><text x="115" y="126">SUMATRA</text><text x="290" y="274">JAWA</text><text x="346" y="126">KALIMANTAN</text><text x="488" y="135">SULAWESI</text><text x="608" y="214">MALUKU</text><text x="738" y="139">PAPUA</text><text x="445" y="294">BALI &amp; NUSA TENGGARA</text></g>
          <?php foreach ($markers as $x): ?>
            <a class="map-marker-link" href="<?= e(qs(['pilih' => $x['id'], 'rekaman' => null])) ?>" aria-label="Pilih gempa <?= e($x['lokasi']) ?>">
              <g class="marker" transform="translate(<?= (int)$x['peta_x'] ?>,<?= (int)$x['peta_y'] ?>)">
                <circle r="<?= (float)$x['magnitudo'] * 2.1 ?>"/><circle r="3"/><title><?= e($x['lokasi']) ?>, M <?= e($x['magnitudo']) ?></title>
              </g>
            </a>
          <?php endforeach; ?>
          <g class="north"><path d="M848 58v32M840 70l8-12 8 12"/><text x="848" y="48">U</text></g>
        </svg>
        <div class="map-scale"><i></i><i></i><span>0</span><span>1.000 km</span></div>
        <div class="legend"><span><i class="low"></i>Dampak rendah</span><span><i class="mid"></i>Sedang</span><span><i class="high"></i>Tinggi</span></div>
      </div>
      <aside class="map-detail">
        <?php if ($selected): ?>
        <span class="tag"><?= e($selected['sumber']) ?></span>
        <h3><?= e($selected['lokasi']) ?></h3>
        <p><?= e(tgl_pendek($selected['tanggal'])) ?></p>
        <div class="big-mag"><?= e($selected['magnitudo']) ?><span>Magnitudo</span></div>
        <dl>
          <div><dt>Kedalaman</dt><dd><?= (int)$selected['kedalaman_km'] ?> km</dd></div>
          <div><dt>Korban jiwa</dt><dd><?= num($selected['korban_jiwa']) ?></dd></div>
          <div><dt>Pengungsi</dt><dd><?= num($selected['pengungsi']) ?></dd></div>
        </dl>
        <a class="btn btn-outline" href="<?= e(qs(['pilih' => $selected['id'], 'rekaman' => 1])) ?>">Lihat rekaman lengkap</a>
        <?php else: ?><p>Belum ada data gempa.</p><?php endif; ?>
      </aside>
    </div>
  </section>

  <section class="section charts">
    <div class="chart-card wide">
      <div class="block-head"><div><span class="kicker">TREN TAHUNAN</span><h3>Total kejadian per tahun</h3></div><span class="updated">Puncak: <?= $trendMax ?> kejadian/tahun · dari arsip database</span></div>
      <svg class="line-chart" viewBox="0 0 700 230">
        <g class="grid"><?php foreach ([40,80,120,160,200] as $y): ?><line x1="40" y1="<?= $y ?>" x2="680" y2="<?= $y ?>"/><?php endforeach; ?></g>
        <path class="chart-area" d="<?= $trendLine ?>V210H40Z"/>
        <path class="chart-line" d="<?= $trendLine ?>"/>
        <?php foreach ($trendPts as $i => $pt): ?><circle cx="<?= $pt[0] ?>" cy="<?= $pt[1] ?>" r="4"><title><?= array_keys($perYear)[$i] ?>: <?= array_values($perYear)[$i] ?> kejadian</title></circle><?php endforeach; ?>
        <g class="axis"><?php foreach ($years as $i => $yr): ?><text x="<?= 40 + $i * 91.4 ?>" y="226"><?= $yr ?></text><?php endforeach; ?></g>
      </svg>
    </div>
    <div class="chart-card">
      <div class="block-head"><div><span class="kicker">KORBAN</span><h3>Menurut kondisi</h3></div></div>
      <div class="bar-list">
        <?php $colors = ['#0F4C5C','#E2A93B','#D4501E','#B3261E'];
        foreach ($korban as $i => $x): ?>
          <div><span><?= e($x[0]) ?> <b><?= e(angka_singkat($x[1])) ?></b></span><i><em style="width:<?= round($x[1] / $korbanMax * 100) ?>%;background:<?= $colors[$i % 4] ?>"></em></i></div>
        <?php endforeach; ?>
      </div>
      <small>Total arsip <?= (int)$agg['y1'] ?>–<?= (int)$agg['y2'] ?> · <?= num($agg['n']) ?> kejadian</small>
    </div>
    <div class="chart-card">
      <div class="block-head"><div><span class="kicker">SEBARAN</span><h3>Kejadian menurut magnitudo</h3></div></div>
      <div class="bar-list">
        <?php foreach ($magBuckets as $i => $x): ?>
          <div><span><?= e($x[0]) ?> <b><?= $x[1] ?> kejadian</b></span><i><em style="width:<?= round($x[1] / $magMax * 100) ?>%;background:<?= $colors[$i % 4] ?>"></em></i></div>
        <?php endforeach; ?>
      </div>
      <small>Dihitung dari seluruh arsip gempa</small>
    </div>
  </section>

  <section class="section data-table-section" id="arsip">
    <form method="get" action="data.php">
      <input type="hidden" name="urut" value="<?= e($urut) ?>">
      <div class="block-head">
        <div><span class="kicker">ARSIP KEJADIAN</span><h2>Data gempa signifikan</h2></div>
        <div class="table-actions">
          <label class="search"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Cari lokasi..."></label>
          <a class="btn btn-outline" href="<?= e(qs(['ekspor' => 1])) ?>"><?= icon('download') ?> Ekspor CSV</a>
        </div>
      </div>
      <div class="filterbar archive-filter">
        <label>Rentang tahun
          <select name="tahun"><option value="all">2004 — 2026</option><option value="2015" <?= $tahun === '2015' ? 'selected' : '' ?>>2015 — 2026</option></select>
        </label>
        <label>Provinsi
          <select name="provinsi">
            <option value="all">Semua provinsi</option>
            <?php foreach ($provNames as $p): ?><option <?= $provinsi === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Magnitudo
          <select name="mag">
            <option value="all">Semua magnitudo</option>
            <option value="7" <?= $mag === '7' ? 'selected' : '' ?>>≥ 7.0</option>
            <option value="5-6.9" <?= $mag === '5-6.9' ? 'selected' : '' ?>>5.0 — 6.9</option>
          </select>
        </label>
        <button type="submit" class="btn btn-primary">Terapkan filter</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Lokasi</th>
          <th><a href="<?= e(qs(['urut' => 'tahun', 'hal' => null])) ?>">Tahun ↕</a></th>
          <th>Tanggal</th>
          <th><a href="<?= e(qs(['urut' => 'm', 'hal' => null])) ?>">M ↕</a></th>
          <th>Kedalaman</th>
          <th><a href="<?= e(qs(['urut' => 'jiwa', 'hal' => null])) ?>">Korban ↕</a></th>
          <th>Luka</th><th>Hilang</th><th>Pengungsi</th><th>Kerugian</th><th>Sumber</th>
        </tr></thead>
        <tbody>
          <?php foreach ($pageRows as $x): ?>
            <tr>
              <td><b><?= e($x['lokasi']) ?></b></td><td><?= (int)$x['tahun'] ?></td><td><?= e(tgl_pendek($x['tanggal'])) ?></td>
              <td><span class="mag-pill"><?= e($x['magnitudo']) ?></span></td><td><?= (int)$x['kedalaman_km'] ?> km</td>
              <td><?= num($x['korban_jiwa']) ?></td><td><?= num($x['luka']) ?></td><td><?= num($x['hilang']) ?></td>
              <td><?= num($x['pengungsi']) ?></td><td><?= e($x['kerugian_label']) ?></td><td><span class="source-pill"><?= e($x['sumber']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$pageRows): ?><tr><td colspan="11" class="empty-cell">Tidak ada data yang cocok. Coba ubah filter Anda.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-foot">
      <span>Menampilkan <?= count($pageRows) ?> dari <?= $totalRows ?> hasil · Halaman <?= $hal ?> dari <?= $totalPages ?></span>
      <div>
        <?php if ($hal > 1): ?><a href="<?= e(qs(['hal' => $hal - 1])) ?>">←</a><?php else: ?><button disabled>←</button><?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?><a class="<?= $hal === $i ? 'active' : '' ?>" href="<?= e(qs(['hal' => $i])) ?>"><?= $i ?></a><?php endfor; ?>
        <?php if ($hal < $totalPages): ?><a href="<?= e(qs(['hal' => $hal + 1])) ?>">→</a><?php else: ?><button disabled>→</button><?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($recordOpen): ?>
    <?= modal_open(qs(['rekaman' => null]) . '#peta', 'quake-record') ?>
      <span class="kicker">REKAMAN KEJADIAN</span>
      <div class="record-title">
        <div><h2><?= e($selected['lokasi']) ?></h2><p><?= e($selected['provinsi']) ?> · <?= e(tgl_pendek($selected['tanggal'])) ?></p></div>
        <div class="record-mag"><strong><?= e($selected['magnitudo']) ?></strong><span>Magnitudo</span></div>
      </div>
      <dl class="record-grid">
        <div><dt>Kedalaman</dt><dd><?= (int)$selected['kedalaman_km'] ?> km</dd></div>
        <div><dt>Korban meninggal</dt><dd><?= num($selected['korban_jiwa']) ?> orang</dd></div>
        <div><dt>Luka-luka</dt><dd><?= num($selected['luka']) ?> orang</dd></div>
        <div><dt>Hilang</dt><dd><?= num($selected['hilang']) ?> orang</dd></div>
        <div><dt>Pengungsi</dt><dd><?= num($selected['pengungsi']) ?> orang</dd></div>
        <div><dt>Estimasi kerugian</dt><dd><?= e($selected['kerugian_label'] ?: '–') ?></dd></div>
      </dl>
      <div class="record-source"><?= icon('shield') ?><div><b>Sumber data: <?= e($selected['sumber']) ?></b><span>Rekaman dihimpun dari BMKG, DIBI BNPB, dan SiTaBa. Pembaruan terakhir <?= e(tgl_panjang($selected['diperbarui'])) ?>.</span></div></div>
      <a class="btn btn-outline" href="<?= e(qs(['rekaman' => null]) . '#peta') ?>">Tutup rekaman</a>
    <?= modal_close() ?>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
