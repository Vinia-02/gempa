<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Donasi';
$activePage = 'donasi';

$amounts = ['50000','100000','250000','500000'];

/* Data dari database */
$campaigns = db_all('SELECT * FROM v_kampanye WHERE aktif = 1 ORDER BY berjalan DESC, id');
$openCampaigns = array_values(array_filter($campaigns, fn($c) => (int)$c['berjalan'] === 1));
$preselect = null;
if (ctype_digit(get('kampanye'))) foreach ($openCampaigns as $c) if ((int)$c['id'] === (int)get('kampanye')) $preselect = $c;
$preselect ??= $openCampaigns[0] ?? null;
$fundRows  = db_all('SELECT * FROM penggunaan_dana WHERE periode = (SELECT MAX(periode) FROM penggunaan_dana) ORDER BY urut');
$fundTotal = array_sum(array_column($fundRows, 'jumlah_rp'));
$fundYear  = $fundRows[0]['periode'] ?? date('Y');

/* Unduh laporan penggunaan dana */
if (get('unduh') === 'laporan') {
  $csv = [['Kategori','Jumlah','Persentase']];
  foreach ($fundRows as $x) $csv[] = [$x['kategori'], $x['jumlah_rp'], $x['persen'] . '%'];
  send_csv('laporan-penggunaan-dana.csv', $csv);
}

/* Proses form donasi — boleh tanpa login */
$errors = [];
if (is_post()) {
  $nominal = (string)post('nominal', '100000');
  $nama    = trim(post('nama'));
  $email   = strtolower(trim(post('email')));
  $anon    = post('anon') ? 1 : 0;
  $metode  = in_array(post('metode'), ['QRIS','Transfer bank','E-wallet'], true) ? post('metode') : 'QRIS';
  $kid     = (int)post('kampanye_id');
  $camp    = db_row('SELECT id, judul FROM v_kampanye WHERE id = ? AND aktif = 1 AND berjalan = 1', [$kid]);
  if (!$camp) $errors[] = 'Kampanye tidak ditemukan atau sudah berakhir.';
  if (!in_array($nominal, $amounts, true)) $errors[] = 'Pilih nominal donasi.';
  if ($nama === '' && !$anon) $errors[] = 'Nama donatur wajib diisi (atau pilih anonim).';
  if (mb_strlen($nama) > 100) $errors[] = 'Nama terlalu panjang (maksimal 100 karakter).';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Masukkan email yang valid.';
  if ($errors) { flash('errors', $errors); redirect('donasi.php?buka=donasi' . ($kid ? '&kampanye=' . $kid : '')); }

  /* Tautkan ke akun HANYA bila donatur sedang login dan email donasi = email akunnya.
     Donasi dengan identitas lain tetap tersimpan atas nama/email yang diisi (tanpa akun). */
  $akun = current_user();
  $tertaut = $akun && $email === mb_strtolower($akun['email']);
  $kode = next_code('donasi', 'kode', 'SGD-', 6);
  db_exec('INSERT INTO donasi (kode, kampanye_id, pengguna_id, nama_donatur, email, anonim, nominal, metode, status) VALUES (?,?,?,?,?,?,?,?,?)',
    [$kode, $kid, $tertaut ? $akun['id'] : null, $nama !== '' ? $nama : null, $email, $anon, (int)$nominal, $metode, 'Menunggu']);
  flash('donasi_ok', ['nominal' => (int)$nominal, 'kode' => $kode, 'kampanye' => $camp['judul'], 'nama' => $anon ? 'Anonim' : $nama, 'email' => $email, 'tertaut' => $tertaut, 'login_beda' => $akun && !$tertaut]);
  redirect('donasi.php');
}
$errors = flash('errors') ?? [];
$done = flash('donasi_ok');

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main class="page">
  <?= page_hero('DONASI TERPERCAYA', 'Bantu pulih,<br><em>tumbuhkan harapan.</em>', 'Setiap dukungan disalurkan melalui kampanye terverifikasi dengan laporan penggunaan dana terbuka.') ?>
  <section class="section campaigns">
    <div class="block-head">
      <div><span class="kicker">KAMPANYE AKTIF</span><h2>Dukungan yang sedang dibutuhkan</h2></div>
      <span class="verified"><?= icon('shield') ?> Seluruh kampanye terverifikasi</span>
    </div>
    <?php if (!$campaigns): ?><p>Belum ada kampanye aktif saat ini.</p><?php endif; ?>
    <div class="campaign-grid">
      <?php foreach ($campaigns as $i => $c): ?>
        <article>
          <div class="campaign-art c-<?= $i % 3 ?>"><?= icon(['home','shield','heart'][$i % 3], 50) ?><span><?= e($c['lokasi']) ?></span></div>
          <div class="campaign-body">
            <h3><?= e($c['judul']) ?></h3>
            <div class="progress"><i style="width:<?= (int)$c['persen'] ?>%"></i></div>
            <div class="funds"><p><b><?= e(rp_singkat($c['dana_terkumpul'])) ?></b><span>terkumpul dari <?= e(rp_singkat($c['target_dana'])) ?></span></p><p><b><?= $c['berjalan'] ? (int)$c['sisa_hari'] . ' hari' : 'Berakhir' ?></b><span><?= $c['berjalan'] ? 'tersisa' : 'kampanye selesai' ?></span></p></div>
            <?php if ($c['berjalan']): ?>
              <button type="button" class="btn btn-primary" data-modal-open="modal-donasi" data-campaign="<?= e($c['judul']) ?>" data-campaign-id="<?= (int)$c['id'] ?>">Donasi sekarang <?= icon('arrow') ?></button>
            <?php else: ?>
              <button type="button" class="btn btn-outline" disabled>Kampanye berakhir</button>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="transparency">
      <div><span class="kicker light">TRANSPARANSI</span><h2>Kepercayaan dibangun<br>dengan keterbukaan.</h2></div>
      <div class="transparent-stats"><?php foreach ($fundRows as $x): ?><p><strong><?= (int)$x['persen'] ?>%</strong><span><?= e(mb_strtolower($x['kategori'])) ?></span></p><?php endforeach; ?></div>
      <button type="button" data-modal-open="modal-laporan">Lihat laporan penggunaan dana <?= icon('arrow') ?></button>
    </div>
  </section>

  <!-- Modal: form donasi -->
  <div class="modal-backdrop" id="modal-donasi" <?= (get('buka') === 'donasi' || get('kampanye') !== '') && $preselect ? '' : 'hidden' ?>>
    <form class="modal" method="post" action="donasi.php">
      <?= csrf_field() ?>
      <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= icon('close') ?></button>
      <span class="kicker">BUAT DONASI</span>
      <h2>Pilih dukungan Anda</h2>
      <p data-campaign-label><?= e($preselect['judul'] ?? '') ?></p>
      <input type="hidden" name="kampanye_id" value="<?= (int)($preselect['id'] ?? 0) ?>" data-campaign-input>
      <?php if ($errors): ?><div class="alert error"><?= icon('alert') ?><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <input type="hidden" name="nominal" value="100000" data-amount-input>
      <div class="amounts">
        <?php foreach ($amounts as $a): ?><button type="button" data-amount="<?= $a ?>" class="<?= $a === '100000' ? 'active' : '' ?>">Rp <?= num($a) ?></button><?php endforeach; ?>
      </div>
      <label>Nama donatur<input name="nama" placeholder="Nama lengkap" maxlength="100" value="<?= e(current_user()['nama'] ?? '') ?>"></label>
      <label>Email<input name="email" type="email" placeholder="nama@email.com" value="<?= e(current_user()['email'] ?? '') ?>" required></label>
      <label class="anon"><input type="checkbox" name="anon" value="1"> Tampilkan sebagai anonim</label>
      <small class="login-hint" style="display:block;margin:6px 0 0">Tidak perlu login untuk berdonasi. Donasi hanya tercatat di riwayat akun bila Anda login dan memakai email akun yang sama.</small>
      <h3>Metode pembayaran</h3>
      <input type="hidden" name="metode" value="QRIS" data-method-input>
      <div class="payment">
        <?php foreach (['QRIS','Transfer bank','E-wallet'] as $i => $m): ?><button type="button" data-method="<?= e($m) ?>" class="<?= $i === 0 ? 'active' : '' ?>"><?= e($m) ?></button><?php endforeach; ?>
      </div>
      <div class="total"><span>Total donasi</span><strong>Rp <span data-total>100.000</span></strong></div>
      <button type="submit" class="btn btn-primary">Lanjutkan pembayaran <?= icon('arrow') ?></button>
    </form>
  </div>

  <!-- Modal: laporan dana -->
  <div class="modal-backdrop" id="modal-laporan" hidden>
    <div class="modal fund-report">
      <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= icon('close') ?></button>
      <span class="kicker">LAPORAN TRANSPARANSI</span>
      <h2>Penggunaan dana <?= e($fundYear) ?></h2>
      <p>Ringkasan penyaluran seluruh kampanye terverifikasi.</p>
      <div class="fund-total"><span>Total dana tersalurkan</span><strong>Rp <?= num($fundTotal) ?></strong></div>
      <?php foreach ($fundRows as $x): ?>
        <div class="fund-row"><div><b><?= e($x['kategori']) ?></b><small><?= e($x['keterangan']) ?></small></div><strong>Rp <?= num($x['jumlah_rp']) ?></strong><span><?= (int)$x['persen'] ?>%</span></div>
      <?php endforeach; ?>
      <div class="notice"><?= icon('shield') ?><p>Laporan telah direviu internal dan disiapkan untuk audit independen.</p></div>
      <a class="btn btn-outline" href="donasi.php?unduh=laporan"><?= icon('download') ?> Unduh laporan CSV</a>
    </div>
  </div>

  <?php if ($done): ?>
    <?= modal_open('donasi.php') ?>
      <div class="donation-done">
        <div class="success-mark"><?= icon('check') ?></div>
        <h2>Terima kasih.</h2><p>Donasi untuk <b><?= e($done['kampanye']) ?></b> tercatat atas nama <b><?= e($done['nama']) ?></b> (<?= e($done['email']) ?>) dan menunggu konfirmasi pembayaran.</p>
        <strong>Rp <?= num($done['nominal']) ?></strong>
        <p>Kode donasi: <b><?= e($done['kode']) ?></b><?= $done['tertaut'] ? '<br>Tersimpan di riwayat akun Anda.' : ($done['login_beda'] ? '<br>Email berbeda dengan akun yang sedang login, jadi donasi ini tidak masuk ke riwayat akun tersebut.' : '') ?></p>
        <a class="btn btn-primary" href="donasi.php">Selesai</a>
      </div>
    <?= modal_close() ?>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
