<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Pengguna';

/* ---------- Login ---------- */
if (!user_logged()) {
  $loginError = null;
  if (is_post()) {
    if (login_blocked()) {
      $loginError = 'Terlalu banyak percobaan gagal. Coba lagi dalam beberapa menit.';
    } elseif ($u = attempt_login((string)post('email'), (string)post('password'), 'pengguna')) {
      session_regenerate_id(true);
      $_SESSION['user_id'] = (int)$u['id'];
      unset($_SESSION['checklist'], $_SESSION['draft']);
      redirect('pengguna.php');
    } else {
      $loginError = 'Email atau kata sandi salah.';
    }
  }
  $admin = false; $action = 'pengguna.php';
  include __DIR__ . '/includes/head.php';
  include __DIR__ . '/includes/login_view.php';
  include __DIR__ . '/includes/bare_end.php';
  exit;
}

$user = current_user(); $uid = (int)$user['id'];
$prefLabels = [
  'pembaruan_laporan'  => ['Pembaruan laporan', 'Status verifikasi dan catatan petugas'],
  'info_gempa_wilayah' => ['Informasi gempa wilayah', 'Pemberitahuan gempa signifikan di provinsi Anda'],
  'kabar_kampanye'     => ['Kabar kampanye', 'Pembaruan dampak dari kampanye yang didukung'],
];

/* ---------- Batalkan laporan yang masih menunggu verifikasi ---------- */
if (is_post() && post('aksi') === 'batal_laporan') {
  $lap = db_row("SELECT id, nomor FROM laporan WHERE nomor = ? AND pengguna_id = ? AND draf = 0 AND status = 'Menunggu verifikasi'", [post('nomor'), $uid]);
  if ($lap) {
    db_exec("UPDATE laporan SET status = 'Ditutup' WHERE id = ?", [$lap['id']]);
    db_exec('INSERT INTO laporan_riwayat (laporan_id, status, catatan) VALUES (?,?,?)', [$lap['id'], 'Ditutup', 'Dibatalkan oleh pelapor']);
    flash('saved_msg', 'Laporan ' . $lap['nomor'] . ' dibatalkan.');
  } else flash('err', 'Laporan tidak dapat dibatalkan (sudah diproses petugas).');
  redirect('pengguna.php?menu=laporan');
}

/* ---------- Simpan profil ---------- */
if (is_post() && post('aksi') === 'profil') {
  $nama = trim(post('nama')); $email = strtolower(trim(post('email')));
  $provId = ctype_digit(post('provinsi_id')) ? (int)post('provinsi_id') : null;
  if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('err', 'Nama dan email yang valid wajib diisi.');
  } elseif (db_val('SELECT id FROM pengguna WHERE email = ? AND id <> ?', [$email, $uid])) {
    flash('err', 'Email tersebut sudah dipakai akun lain.');
  } else {
    db_exec('UPDATE pengguna SET nama = ?, email = ?, hp = ?, provinsi_id = ?, alamat = ? WHERE id = ?',
      [$nama, $email, trim(post('hp')) ?: null, $provId, trim(post('alamat')) ?: null, $uid]);
    foreach (array_keys($prefLabels) as $k)
      db_exec('INSERT INTO pengguna_preferensi (pengguna_id, kunci, aktif) VALUES (?,?,?) ON DUPLICATE KEY UPDATE aktif = VALUES(aktif)', [$uid, $k, isset($_POST['pref'][$k]) ? 1 : 0]);
    flash('saved', 1);
  }
  redirect('pengguna.php?menu=profil');
}
$saved = flash('saved'); $err = flash('err'); $savedMsg = flash('saved_msg');

/* ---------- Data dashboard ---------- */
$profile = db_row('SELECT u.*, p.nama AS provinsi FROM pengguna u LEFT JOIN provinsi p ON p.id = u.provinsi_id WHERE u.id = ?', [$uid]);
$prefs = array_fill_keys(array_keys($prefLabels), 0);
foreach (db_all('SELECT kunci, aktif FROM pengguna_preferensi WHERE pengguna_id = ?', [$uid]) as $r) $prefs[$r['kunci']] = (int)$r['aktif'];

$reports = db_all("SELECT l.id, l.nomor, l.jenis, l.status, l.dibuat_pada, CONCAT_WS(', ', l.alamat, l.kabupaten, p.nama) AS lokasi
  FROM laporan l LEFT JOIN provinsi p ON p.id = l.provinsi_id WHERE l.pengguna_id = ? AND l.draf = 0 ORDER BY l.dibuat_pada DESC, l.id DESC", [$uid]);
$draftCount = (int)db_val('SELECT COUNT(*) FROM laporan WHERE pengguna_id = ? AND draf = 1', [$uid]);
$donations = db_all('SELECT d.kode, d.nominal, d.status, d.dibuat_pada, d.kampanye_id, k.judul FROM donasi d JOIN kampanye k ON k.id = d.kampanye_id WHERE d.pengguna_id = ? ORDER BY d.dibuat_pada DESC, d.id DESC', [$uid]);
$paid = array_filter($donations, fn($d) => $d['status'] === 'Terbayar');
$totalDonasi = array_sum(array_column($paid, 'nominal'));
$campaignsSupported = count(array_unique(array_column($paid, 'kampanye_id')));
$regionsSupported = (int)db_val("SELECT COUNT(DISTINCT k.provinsi_id) FROM donasi d JOIN kampanye k ON k.id = d.kampanye_id WHERE d.pengguna_id = ? AND d.status = 'Terbayar' AND k.provinsi_id IS NOT NULL", [$uid]);
$pendingDonations = count(array_filter($donations, fn($d) => $d['status'] === 'Menunggu'));
$activeCampaigns = db_all('SELECT * FROM v_kampanye WHERE aktif = 1 AND berjalan = 1 ORDER BY id DESC LIMIT 3');

$checked = checklist_checked(); $total = count(checklist_all());
$pct = $total ? count($checked) / $total * 100 : 0;

$menus = ['ringkasan'=>['Ringkasan','home'],'laporan'=>['Laporan Saya','report'],'tas'=>['Tas Siaga','shield'],'donasi'=>['Riwayat Donasi','heart'],'profil'=>['Profil','user']];
$menu = array_key_exists(get('menu'), $menus) ? get('menu') : 'ringkasan';
$viewTitle = $menus[$menu][0];

$detail = null; $riwayat = [];
if (get('laporan') !== '') {
  foreach ($reports as $r) if ($r['nomor'] === get('laporan')) $detail = $r;
  if ($detail) $riwayat = db_all('SELECT * FROM laporan_riwayat WHERE laporan_id = ? ORDER BY dibuat_pada, id', [$detail['id']]);
}
$initials = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($profile['nama'])), 0, 2))));
$statusCls = fn($s) => $s === 'Terverifikasi' ? 'safe' : (in_array($s, ['Ditutup', 'Ditolak'], true) ? 'dark' : 'warn');
$payCls = fn($s) => $s === 'Terbayar' ? 'safe' : ($s === 'Gagal' ? 'dark' : 'warn');
$menungguCount = count(array_filter($reports, fn($r) => $r['status'] === 'Menunggu verifikasi'));

include __DIR__ . '/includes/head.php';
?>
<main class="account-shell">
  <aside class="account-side">
    <a class="brand account-brand" href="pengguna.php"><?= brand_html() ?></a>
    <span class="account-label">AKUN PENGGUNA</span>
    <nav>
      <?php foreach ($menus as $slug => [$label, $ic]): ?>
        <a href="pengguna.php?menu=<?= $slug ?>" class="<?= $menu === $slug ? 'active' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <a class="logout-btn" href="logout.php?peran=pengguna"><?= icon('arrow') ?><span>Keluar dari akun</span></a>
  </aside>

  <section class="account-main">
    <header class="account-top">
      <div><span class="kicker">RUANG PENGGUNA</span><h1><?= e($viewTitle) ?></h1></div>
      <a class="profile-chip" href="pengguna.php?menu=profil"><span class="avatar"><?= e($initials) ?></span><span><b><?= e($profile['nama']) ?></b><small><?= e($profile['email']) ?></small></span><?= icon('chevron', 16) ?></a>
    </header>
    <?php if ($err): ?><div class="alert error"><?= icon('alert') ?><span><?= e($err) ?></span></div><?php endif; ?>
    <?php if ($savedMsg): ?><div class="alert ok"><?= icon('check') ?><span><?= e($savedMsg) ?></span></div><?php endif; ?>

    <?php if ($menu === 'ringkasan'): ?>
      <div class="welcome-line">
        <div><h2>Selamat datang kembali, <em><?= e(explode(' ', trim($profile['nama']))[0]) ?>.</em></h2><p>Berikut ringkasan aktivitas dan kesiapsiagaan Anda.</p></div>
        <span><?= e(tanggal_id()) ?></span>
      </div>
      <section class="dash-cards">
        <a href="pengguna.php?menu=laporan"><?= icon('report') ?><span>Laporan aktif</span><strong><?= count(array_filter($reports, fn($r) => in_array($r['status'], ['Menunggu verifikasi', 'Terverifikasi'], true))) ?></strong><small><?= $menungguCount ?> menunggu verifikasi</small><?= icon('arrow') ?></a>
        <a href="pengguna.php?menu=tas"><?= icon('shield') ?><span>Tas siaga</span><strong><?= count($checked) ?>/<?= $total ?></strong><small><?= round($pct) ?>% telah disiapkan</small><?= icon('arrow') ?></a>
        <a href="pengguna.php?menu=donasi"><?= icon('heart') ?><span>Total donasi</span><strong><?= e(rp_singkat($totalDonasi)) ?></strong><small><?= $campaignsSupported ?> kampanye didukung<?= $pendingDonations ? ' · ' . $pendingDonations . ' menunggu' : '' ?></small><?= icon('arrow') ?></a>
      </section>
      <section class="dash-columns">
        <div class="dash-panel">
          <div class="block-head"><h2>Riwayat laporan</h2><a href="pengguna.php?menu=laporan">Lihat semua</a></div>
          <?php foreach (array_slice($reports, 0, 2) as $x): ?>
            <a class="activity" href="pengguna.php?menu=ringkasan&laporan=<?= urlencode($x['nomor']) ?>"><span><?= icon('report') ?></span><div><b><?= e($x['jenis']) ?></b><small><?= e($x['nomor']) ?> · <?= e($x['lokasi']) ?></small></div><i class="<?= $x['status'] === 'Terverifikasi' ? 'safe' : 'warn' ?>"><?= e($x['status']) ?></i><?= icon('chevron', 16) ?></a>
          <?php endforeach; ?>
          <?php if (!$reports): ?><p>Belum ada laporan. <a href="lapor.php">Buat laporan pertama Anda.</a></p><?php endif; ?>
        </div>
        <div class="dash-panel preparedness">
          <span class="kicker">KESIAPSIAGAAN</span>
          <h2><?= count($checked) === $total ? 'Tas siaga Anda sudah lengkap.' : 'Sedikit lagi tas siaga Anda lengkap.' ?></h2>
          <div class="progress"><i style="width:<?= $pct ?>%"></i></div>
          <p><?= $total - count($checked) ?> barang masih perlu disiapkan untuk melengkapi tas keluarga.</p>
          <a class="btn btn-outline" href="pengguna.php?menu=tas">Lanjutkan checklist</a>
        </div>
      </section>
      <section class="dash-columns">
        <div class="dash-panel">
          <div class="block-head"><h2>Kampanye yang bisa Anda dukung</h2><a href="donasi.php">Lihat semua</a></div>
          <div class="camp-mini">
            <?php foreach ($activeCampaigns as $c): ?>
              <div>
                <b><?= e($c['judul']) ?></b><small><?= e($c['lokasi']) ?> · <?= (int)$c['sisa_hari'] ?> hari tersisa</small>
                <div class="progress"><i style="width:<?= (int)$c['persen'] ?>%"></i></div>
                <small><?= e(rp_singkat($c['dana_terkumpul'])) ?> dari <?= e(rp_singkat($c['target_dana'])) ?> · <?= (int)$c['persen'] ?>%</small>
                <a class="btn btn-outline btn-sm" href="donasi.php?kampanye=<?= (int)$c['id'] ?>">Donasi</a>
              </div>
            <?php endforeach; ?>
            <?php if (!$activeCampaigns): ?><p>Belum ada kampanye aktif.</p><?php endif; ?>
          </div>
        </div>
        <div class="dash-panel">
          <div class="block-head"><h2>Donasi terakhir saya</h2><a href="pengguna.php?menu=donasi">Lihat semua</a></div>
          <div class="camp-mini">
            <?php foreach (array_slice($donations, 0, 3) as $d): ?>
              <div><b><?= e($d['judul']) ?></b><small><?= e(tgl_pendek($d['dibuat_pada'])) ?> · <?= e($d['kode']) ?> · <?= e($d['status']) ?></small><strong>Rp <?= num($d['nominal']) ?></strong></div>
            <?php endforeach; ?>
            <?php if (!$donations): ?><p>Belum ada donasi atas akun ini.</p><?php endif; ?>
          </div>
        </div>
      </section>

    <?php elseif ($menu === 'laporan'): ?>
      <section class="account-content">
        <div class="content-head"><div><h2>Riwayat laporan</h2><p>Pantau proses verifikasi dan pembaruan dari petugas.<?= $draftCount ? ' Anda punya ' . $draftCount . ' draf yang belum dikirim.' : '' ?></p></div><a class="btn btn-primary" href="lapor.php"><?= icon('plus') ?> <?= $draftCount ? 'Lanjutkan draf' : 'Buat laporan baru' ?></a></div>
        <div class="report-list">
          <?php foreach ($reports as $x): ?>
            <a href="pengguna.php?menu=laporan&laporan=<?= urlencode($x['nomor']) ?>">
              <span class="report-icon"><?= icon('report') ?></span>
              <div><span><?= e($x['nomor']) ?> · <?= e(tgl_pendek($x['dibuat_pada'])) ?></span><h3><?= e($x['jenis']) ?></h3><p><?= e($x['lokasi']) ?></p></div>
              <i class="status <?= $statusCls($x['status']) ?>"><?= e($x['status']) ?></i><?= icon('chevron') ?>
            </a>
          <?php endforeach; ?>
          <?php if (!$reports): ?><p>Belum ada laporan terkirim.</p><?php endif; ?>
        </div>
      </section>

    <?php elseif ($menu === 'tas'): ?>
      <section class="account-content" data-checklist data-total="<?= $total ?>">
        <div class="content-head"><div><h2>Checklist tas siaga</h2><p>Periksa kembali isi tas setiap tiga bulan atau setelah digunakan.</p></div><div class="mini-progress"><strong><span data-check-count><?= count($checked) ?></span>/<?= $total ?></strong><span>barang siap</span></div></div>
        <div class="progress account-progress"><i data-progress-bar style="width:<?= $pct ?>%"></i></div>
        <div class="account-check-grid">
          <?php foreach (checklist_groups() as $group => $items): ?>
            <div><h3><?= e($group) ?></h3>
              <?php foreach ($items as $item): $on = in_array($item, $checked, true); ?>
                <label class="<?= $on ? 'done' : '' ?>"><input type="checkbox" class="js-check" value="<?= e($item) ?>" <?= $on ? 'checked' : '' ?>><span><?= icon('check', 14) ?></span><div><b><?= e($item) ?></b><small data-check-note><?= $on ? 'Sudah disiapkan' : 'Belum disiapkan' ?></small></div></label>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="check-actions"><span>Perubahan tersimpan otomatis di akun Anda.</span><a class="btn btn-outline" href="unduh-checklist.php"><?= icon('download') ?> Unduh checklist PDF</a></div>
      </section>

    <?php elseif ($menu === 'donasi'): ?>
      <section class="account-content">
        <div class="content-head"><div><h2>Riwayat donasi</h2><p>Hanya donasi yang Anda buat saat login dengan email akun ini yang tampil di sini.</p></div><a class="btn btn-outline" href="donasi.php"><?= icon('heart') ?> Donasi lagi</a></div>
        <div class="donation-summary">
          <div><span>Total dukungan (terbayar)</span><strong>Rp <?= num($totalDonasi) ?></strong></div>
          <div><span>Kampanye didukung</span><strong><?= $campaignsSupported ?></strong></div>
          <div><span>Wilayah terbantu</span><strong><?= $regionsSupported ?> provinsi</strong></div>
        </div>
        <div class="donation-history">
          <?php foreach ($donations as $x): ?>
            <article><span><?= icon('heart') ?></span><div><h3><?= e($x['judul']) ?></h3><p><?= e(tgl_pendek($x['dibuat_pada'])) ?> · <?= e($x['kode']) ?></p></div><strong>Rp <?= num($x['nominal']) ?></strong><span class="bukti"><?= icon('check', 16) ?> <?= e($x['status']) ?></span></article>
          <?php endforeach; ?>
          <?php if (!$donations): ?><p>Belum ada donasi.</p><?php endif; ?>
        </div>
      </section>

    <?php else: ?>
      <section class="account-content profile-content">
        <div class="content-head"><div><h2>Profil dan pengaturan</h2><p>Kelola informasi pribadi serta preferensi kontak Anda.</p></div><?php if ($saved): ?><span class="saved-note"><?= icon('check') ?> Perubahan tersimpan</span><?php endif; ?></div>
        <div class="profile-layout">
          <div class="profile-photo"><div class="avatar large"><?= e($initials) ?></div><small>Inisial dibuat otomatis dari nama</small></div>
          <form method="post" action="pengguna.php?menu=profil">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="profil">
            <div class="field-grid">
              <label>Nama lengkap<input name="nama" value="<?= e($profile['nama']) ?>" required></label>
              <label>Email<input type="email" name="email" value="<?= e($profile['email']) ?>" required></label>
              <label>Nomor HP<input name="hp" value="<?= e($profile['hp']) ?>"></label>
              <label>Provinsi<select name="provinsi_id"><option value="">Pilih provinsi</option><?php foreach (provinsi_list() as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$profile['provinsi_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option><?php endforeach; ?></select></label>
              <label class="full">Alamat<input name="alamat" value="<?= e($profile['alamat']) ?>"></label>
            </div>
            <div class="preference">
              <h3>Preferensi notifikasi</h3>
              <?php foreach ($prefLabels as $k => [$t, $sub]): ?>
                <label><span><b><?= e($t) ?></b><small><?= e($sub) ?></small></span><input type="checkbox" name="pref[<?= e($k) ?>]" value="1" <?= $prefs[$k] ? 'checked' : '' ?>></label>
              <?php endforeach; ?>
            </div>
            <div class="form-actions profile-actions"><a class="btn btn-outline" href="logout.php?peran=pengguna">Keluar dari akun</a><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
          </form>
        </div>
      </section>
    <?php endif; ?>
  </section>

  <?php if ($detail): $back = 'pengguna.php?menu=' . $menu; $menunggu = $detail['status'] === 'Menunggu verifikasi'; ?>
    <?= modal_open($back, 'report-detail') ?>
      <span class="kicker">DETAIL LAPORAN</span>
      <h2><?= e($detail['nomor']) ?></h2>
      <span class="status <?= $statusCls($detail['status']) ?>"><?= e($detail['status']) ?></span>
      <div class="timeline">
        <?php foreach ($riwayat as $rw): ?>
          <div class="done"><i><?= icon('check', 14) ?></i><span><b><?= e($rw['status']) ?></b><small><?= e(tgl_pendek($rw['dibuat_pada'])) ?><?= $rw['catatan'] ? ' · ' . e($rw['catatan']) : '' ?></small></span></div>
        <?php endforeach; ?>
        <?php if ($menunggu): ?>
          <div class="active"><i></i><span><b>Sedang diverifikasi</b><small>Tim memeriksa informasi dan bukti pendukung</small></span></div>
          <div><i></i><span><b>Keputusan petugas</b><small>Belum ada pembaruan</small></span></div>
        <?php endif; ?>
      </div>
      <dl class="report-facts"><div><dt>Jenis</dt><dd><?= e($detail['jenis']) ?></dd></div><div><dt>Lokasi</dt><dd><?= e($detail['lokasi']) ?></dd></div><div><dt>Pelapor</dt><dd><?= e($profile['nama']) ?></dd></div></dl>
      <div class="form-actions">
        <a class="btn btn-outline" href="<?= e($back) ?>">Tutup</a>
        <?php if ($menunggu): ?>
          <form method="post" action="pengguna.php" class="inline" onsubmit="return confirm('Batalkan laporan ini?')">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="batal_laporan"><input type="hidden" name="nomor" value="<?= e($detail['nomor']) ?>">
            <button type="submit" class="btn btn-ghost">Batalkan laporan</button>
          </form>
        <?php endif; ?>
      </div>
    <?= modal_close() ?>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/bare_end.php'; ?>
