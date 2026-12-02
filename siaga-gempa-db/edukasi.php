<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Edukasi';
$activePage = 'edukasi';

$steps = [
  'Sebelum' => ['Kenali jalur evakuasi dan titik kumpul terdekat.','Amankan lemari dan perabot berat ke dinding.','Ikuti simulasi bersama keluarga dan lingkungan.'],
  'Saat'    => ['Lakukan Drop, Cover, Hold On hingga guncangan reda.','Jauhi kaca, lemari tinggi, dan benda gantung.','Jika di luar, bergerak ke area terbuka.'],
  'Sesudah' => ['Periksa cedera dan bantu orang di sekitar.','Waspadai gempa susulan dan bangunan rapuh.','Jangan gunakan lift; dengarkan informasi resmi.'],
];
$mit = get('mitigasi', 'Sebelum');
if (!isset($steps[$mit])) $mit = 'Sebelum';

$checked = checklist_checked();
$total = count(checklist_all());

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main class="page">
  <?= page_hero('PUSAT EDUKASI', 'Paham risikonya,<br><em>siap tindakannya.</em>', 'Panduan ringkas untuk memahami gempa dan melindungi diri serta orang terdekat.') ?>

  <section class="section edu-definition">
    <div>
      <span class="kicker">01 · PENGERTIAN</span>
      <h2>Apa itu gempa bumi?</h2>
      <p>Gempa bumi adalah getaran pada permukaan bumi akibat pelepasan energi dari dalam secara tiba-tiba. Sebagian besar terjadi karena pergerakan lempeng tektonik, aktivitas vulkanik, atau runtuhan.</p>
      <div class="term-grid">
        <?php foreach ([['Magnitudo','Ukuran energi yang dilepaskan'],['Intensitas','Dampak guncangan di lokasi'],['Episentrum','Titik di permukaan bumi'],['Hiposentrum','Sumber gempa di kedalaman']] as $x): ?>
          <div><b><?= e($x[0]) ?></b><span><?= e($x[1]) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="earth-diagram">
      <span class="epi">Episentrum</span>
      <div class="plate p1">Lempeng A</div><div class="plate p2">Lempeng B</div>
      <div class="focus"><i></i><span>Hiposentrum</span></div>
      <div class="scale"><b>Skala magnitudo</b><span>2–3 Umumnya tak terasa</span><span>4–5 Guncangan ringan–sedang</span><span>6–7 Dapat merusak</span><span>8+ Kerusakan luas</span></div>
    </div>
  </section>

  <section class="section mitigation" id="mitigasi">
    <span class="kicker">02 · MITIGASI</span>
    <div class="section-title-row">
      <h2>Tahu harus berbuat apa.</h2>
      <div class="tabs">
        <?php foreach (array_keys($steps) as $t): ?>
          <a href="?mitigasi=<?= urlencode($t) ?>" class="<?= $mit === $t ? 'active' : '' ?>"><?= e($t) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="steps">
      <?php foreach ($steps[$mit] as $i => $s): ?>
        <article>
          <strong>0<?= $i + 1 ?></strong>
          <div class="step-icon"><?= icon($i === 0 ? 'map' : ($i === 1 ? 'shield' : 'people')) ?></div>
          <h3><?= e(explode('.', $s)[0]) ?></h3>
          <p><?= e($s) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="section checklist" data-checklist data-total="<?= $total ?>">
    <div class="check-head">
      <div><span class="kicker">03 · TAS SIAGA</span><h2>Siapkan yang penting,<br>sebelum dibutuhkan.</h2></div>
      <div class="progress-card">
        <div><strong data-check-count><?= count($checked) ?></strong><span>dari <?= $total ?> siap</span></div>
        <div class="progress"><i data-progress-bar style="width:<?= $total ? count($checked) / $total * 100 : 0 ?>%"></i></div>
        <a class="btn btn-outline" href="unduh-checklist.php"><?= icon('download') ?> Unduh checklist (PDF)</a>
      </div>
    </div>
    <div class="check-grid">
      <?php foreach (checklist_groups() as $group => $items): ?>
        <div>
          <h3><?= e($group) ?></h3>
          <?php foreach ($items as $item): $on = in_array($item, $checked, true); ?>
            <label class="<?= $on ? 'done' : '' ?>">
              <input type="checkbox" class="js-check" value="<?= e($item) ?>" <?= $on ? 'checked' : '' ?>>
              <span><?= icon('check', 15) ?></span><?= e($item) ?>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
