<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/crud.php';
$pageTitle = 'Admin';

/* ---------- Login admin ---------- */
if (!admin_logged()) {
  $loginError = null;
  if (is_post()) {
    if (login_blocked()) {
      $loginError = 'Terlalu banyak percobaan gagal. Coba lagi dalam beberapa menit.';
    } elseif ($a = attempt_login((string)post('email'), (string)post('password'), 'admin', (string)post('kode'))) {
      session_regenerate_id(true);
      $_SESSION['admin_id'] = (int)$a['id'];
      admin_log('login', null, null, 'Masuk ke panel admin');
      redirect('admin.php');
    } else {
      $loginError = 'Email, kata sandi, atau kode verifikasi salah.';
    }
  }
  $admin = true; $action = 'admin.php';
  include __DIR__ . '/includes/head.php';
  include __DIR__ . '/includes/login_view.php';
  include __DIR__ . '/includes/bare_end.php';
  exit;
}
$me = current_admin(); $meId = (int)$me['id'];

/* ---------- Menu ---------- */
$SECTIONS = crud_sections();
$menus = [
  'ringkasan'  => ['Ringkasan', 'home'],
  'verifikasi' => ['Verifikasi Laporan', 'report'],
  'donasi'     => ['Donasi Masuk', 'download'],
  'kampanye'   => [$SECTIONS['kampanye']['title'], 'heart'],
  'database'   => [$SECTIONS['database']['title'], 'wave'],
  'terkini'    => [$SECTIONS['terkini']['title'], 'alert'],
  'orang'      => [$SECTIONS['orang']['title'], 'people'],
  'pengungsi'  => [$SECTIONS['pengungsi']['title'], 'map'],
  'berita'     => [$SECTIONS['berita']['title'], 'news'],
  'kontak'     => [$SECTIONS['kontak']['title'], 'phone'],
  'checklist'  => [$SECTIONS['checklist']['title'], 'check'],
  'dana'       => [$SECTIONS['dana']['title'], 'report'],
  'pengguna'   => [$SECTIONS['pengguna']['title'], 'user'],
];
$menu = get('menu', 'ringkasan');
if ($menu !== 'profil' && !isset($menus[$menu])) $menu = 'ringkasan';
$section = $menu === 'profil' ? 'Profil Admin' : $menus[$menu][0];
$cfg = $SECTIONS[$menu] ?? null;
$provOpts = array_column(provinsi_list(), 'nama', 'id');
$self = 'admin.php?menu=' . urlencode($menu);

/* ---------- Unduhan GET: templat & ekspor CSV ---------- */
if ($cfg && !empty($cfg['import']) && get('templat') === '1') crud_csv_template($cfg, $menu);
if ($cfg && !empty($cfg['import']) && get('ekspor') === '1') crud_csv_export($cfg, $menu);
if ($menu === 'donasi' && get('ekspor') === '1') {
  $csv = [['Kode','Kampanye','Nama donatur','Anonim','Email','Nominal','Metode','Status','Akun tertaut','Tanggal']];
  foreach (db_all('SELECT d.*, k.judul, u.email AS akun FROM donasi d JOIN kampanye k ON k.id = d.kampanye_id LEFT JOIN pengguna u ON u.id = d.pengguna_id ORDER BY d.dibuat_pada DESC') as $x)
    $csv[] = [$x['kode'], $x['judul'], $x['nama_donatur'], $x['anonim'] ? 'Ya' : 'Tidak', $x['email'], $x['nominal'], $x['metode'], $x['status'], $x['akun'], $x['dibuat_pada']];
  admin_log('ekspor', 'donasi'); send_csv('donasi-' . date('Ymd') . '.csv', $csv);
}
if ($menu === 'verifikasi' && get('ekspor') === '1') {
  $csv = [['Nomor','Jenis','Status','Pelapor','Kontak','Provinsi','Kabupaten','Alamat','Tanggal kejadian','Dibuat']];
  foreach (db_all('SELECT l.*, p.nama AS prov FROM laporan l LEFT JOIN provinsi p ON p.id = l.provinsi_id WHERE l.draf = 0 ORDER BY l.dibuat_pada DESC') as $x)
    $csv[] = [$x['nomor'], $x['jenis'], $x['status'], $x['pelapor_nama'], $x['pelapor_kontak'], $x['prov'], $x['kabupaten'], $x['alamat'], $x['tanggal_kejadian'], $x['dibuat_pada']];
  admin_log('ekspor', 'laporan'); send_csv('laporan-' . date('Ymd') . '.csv', $csv);
}

/* ---------- Aksi POST ---------- */
$formErr = null; $formVals = [];
$ubahId = ctype_digit(get('ubah')) ? (int)get('ubah') : null;
$adding = get('tambah') === '1' || $ubahId !== null;

if (is_post()) {
  $aksi = (string)post('aksi');

  /* Profil admin */
  if ($aksi === 'profil' && $menu === 'profil') {
    $email = strtolower(trim(post('email')));
    if (trim(post('nama')) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('err', 'Nama dan email yang valid wajib diisi.');
    elseif (db_val('SELECT id FROM pengguna WHERE email = ? AND id <> ?', [$email, $meId])) flash('err', 'Email sudah dipakai akun lain.');
    else {
      $inst = in_array(post('instansi'), ['BNPB Pusat','BPBD Provinsi','BMKG'], true) ? post('instansi') : 'BNPB Pusat';
      $peran = in_array(post('peran_admin'), ['Super Admin','Verifikator','Editor Data'], true) ? post('peran_admin') : $me['peran_admin'];
      db_exec('UPDATE pengguna SET nama=?, email=?, hp=?, nip=?, instansi=?, peran_admin=? WHERE id=?', [trim(post('nama')), $email, trim(post('hp')) ?: null, trim(post('nip')) ?: null, $inst, $peran, $meId]);
      foreach (['laporan_prioritas_tinggi', 'hasil_sinkronisasi_data'] as $k)
        db_exec('INSERT INTO pengguna_preferensi (pengguna_id,kunci,aktif) VALUES (?,?,?) ON DUPLICATE KEY UPDATE aktif=VALUES(aktif)', [$meId, $k, isset($_POST['pref'][$k]) ? 1 : 0]);
      admin_log('ubah', 'pengguna', $meId, 'Memperbarui profil admin');
      flash('saved', 'Perubahan tersimpan');
    }
    redirect('admin.php?menu=profil');
  }

  /* Ganti kata sandi */
  if ($aksi === 'sandi' && $menu === 'profil') {
    if (!password_verify(post('lama'), $me['password_hash'])) flash('err', 'Kata sandi lama salah.');
    elseif (strlen(post('baru')) < 8) flash('err', 'Kata sandi baru minimal 8 karakter.');
    elseif (post('baru') !== post('ulang')) flash('err', 'Konfirmasi kata sandi tidak sama.');
    else {
      db_exec('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash(post('baru'), PASSWORD_DEFAULT), $meId]);
      admin_log('ubah', 'pengguna', $meId, 'Mengubah kata sandi');
      flash('saved', 'Kata sandi diperbarui');
    }
    redirect('admin.php?menu=profil');
  }

  /* Verifikasi laporan (dengan catatan untuk pelapor) */
  if ($aksi === 'status' && $menu === 'verifikasi') {
    $st = post('status'); $id = (int)post('id'); $catatan = trim(post('catatan'));
    $lap = db_row('SELECT id, nomor, status FROM laporan WHERE id = ? AND draf = 0', [$id]);
    if ($lap && in_array($st, ['Menunggu verifikasi','Terverifikasi','Ditolak','Ditutup'], true)) {
      if ($lap['status'] === $st && $catatan === '') flash('err', "Laporan {$lap['nomor']} sudah berstatus $st.");
      else {
        db_exec('UPDATE laporan SET status = ? WHERE id = ?', [$st, $id]);
        db_exec('INSERT INTO laporan_riwayat (laporan_id, status, catatan, admin_id) VALUES (?,?,?,?)', [$id, $st, $catatan !== '' ? mb_substr($catatan, 0, 255) : 'Diperiksa petugas verifikasi', $meId]);
        admin_log('verifikasi', 'laporan', $id, "{$lap['nomor']} → $st");
        flash('saved', "Status {$lap['nomor']} diubah menjadi $st.");
      }
    } else flash('err', 'Laporan tidak ditemukan.');
    redirect('admin.php?menu=verifikasi');
  }

  /* Konfirmasi donasi (dana terkumpul otomatis dihitung dari donasi Terbayar) */
  if ($aksi === 'status_donasi' && $menu === 'donasi') {
    $st = post('status'); $id = (int)post('id');
    $don = db_row('SELECT id, kode, status FROM donasi WHERE id = ?', [$id]);
    if ($don && in_array($st, ['Menunggu','Terbayar','Gagal'], true) && $don['status'] !== $st) {
      db_exec('UPDATE donasi SET status = ? WHERE id = ?', [$st, $id]);
      admin_log('konfirmasi', 'donasi', $id, "{$don['kode']} → $st");
      flash('saved', "Donasi {$don['kode']} ditandai $st.");
    }
    redirect('admin.php?menu=donasi' . (get('status') !== '' ? '&status=' . urlencode(get('status')) : ''));
  }

  /* Hapus data */
  if ($aksi === 'hapus' && $cfg) {
    $id = (int)post('id');
    $target = $menu === 'pengguna' ? db_row('SELECT id, peran FROM pengguna WHERE id = ?', [$id]) : null;
    if ($menu === 'pengguna' && ($id === $meId || ($target['peran'] ?? '') === 'admin')) flash('err', 'Akun admin tidak dapat dihapus dari panel ini.');
    else {
      try {
        if (db_exec("DELETE FROM {$cfg['table']} WHERE id = ?", [$id])) { admin_log('hapus', $cfg['table'], $id); flash('saved', 'Data dihapus.'); }
      } catch (PDOException $e) {
        flash('err', $menu === 'kampanye'
          ? 'Kampanye sudah punya donasi sehingga tidak bisa dihapus. Pilih Ubah, lalu set "Tampil di halaman donasi" = Tidak.'
          : 'Data tidak dapat dihapus karena masih dipakai data lain.');
      }
    }
    redirect($self);
  }

  /* Tambah / ubah data */
  if (in_array($aksi, ['tambah', 'ubah'], true) && $cfg) {
    $isNew = $aksi === 'tambah';
    $rawForm = array_map(fn($v) => is_string($v) ? $v : '', (array)($_POST['f'] ?? []));
    $res = crud_collect($cfg, $rawForm, $isNew, $provOpts);
    if (is_string($res)) { $formErr = $res; }
    elseif ($isNew && crud_duplicate($cfg, $res)) { $formErr = 'Data serupa sudah ada (' . implode(' + ', $cfg['unique']) . ' sama).'; }
    else {
      try {
        if ($isNew) { $newId = crud_insert($cfg, $res); admin_log('tambah', $cfg['table'], $newId); flash('saved', 'Data berhasil ditambahkan.'); }
        else {
          $id = (int)post('id');
          if ($menu === 'pengguna') {
            $tgt = db_row('SELECT peran FROM pengguna WHERE id = ?', [$id]);
            if ($id === $meId || ($tgt['peran'] ?? '') === 'admin') $res['aktif'] = 1;   // admin tidak boleh dinonaktifkan dari sini
          }
          crud_update($cfg, $id, $res); admin_log('ubah', $cfg['table'], $id); flash('saved', 'Perubahan disimpan.');
        }
        redirect($self);
      } catch (PDOException $e) {
        $formErr = ($e->errorInfo[1] ?? 0) == 1062 ? 'Data dengan nilai unik yang sama (mis. email) sudah ada.' : 'Data gagal disimpan. Periksa panjang dan format isian Anda.';
      }
    }
    $formVals = $rawForm; $adding = true;
  }

  /* Impor CSV dari perangkat */
  if ($aksi === 'impor' && $cfg && !empty($cfg['import'])) {
    $upErr = csv_upload_error($_FILES['berkas'] ?? null);
    if ($upErr) flash('err', $upErr);
    else {
      $r = crud_import($cfg, $_FILES['berkas']['tmp_name'], $provOpts);
      if ($r['fatal']) flash('err', $r['fatal']);
      else { flash('impor', $r); admin_log('impor', $cfg['table'], null, "{$r['ok']} baris masuk, {$r['dup']} duplikat, {$r['fail']} gagal"); }
    }
    redirect($self);
  }
}

$saved = flash('saved'); $err = flash('err'); $imporHasil = flash('impor');
$pendingLap = (int)db_val("SELECT COUNT(*) FROM laporan WHERE draf = 0 AND status = 'Menunggu verifikasi'");
$pendingDon = (int)db_val("SELECT COUNT(*) FROM donasi WHERE status = 'Menunggu'");

/* ---------- Nilai form tambah/ubah ---------- */
$editRow = null;
if ($cfg && $ubahId !== null && !$formVals) {
  $editRow = db_row("SELECT * FROM {$cfg['table']} WHERE id = ?", [$ubahId]);
  if (!$editRow) { $ubahId = null; $adding = get('tambah') === '1'; }
}
$val = function (array $f) use ($formVals, $editRow) {
  $n = $f['name'];
  if ($formVals) return $formVals[$n] ?? '';
  if ($editRow) { $v = $editRow[$n] ?? ''; return ($f['type'] === 'datetime' && $v) ? str_replace(' ', 'T', substr($v, 0, 16)) : $v; }
  return $f['default'] ?? '';
};

include __DIR__ . '/includes/head.php';
?>
<main class="admin-shell">
  <aside class="admin-side">
    <a class="brand" href="admin.php"><?= brand_html() ?></a>
    <span class="admin-label">PANEL ADMINISTRASI</span>
    <nav>
      <?php foreach ($menus as $slug => [$label, $ic]):
        $badge = $slug === 'verifikasi' ? $pendingLap : ($slug === 'donasi' ? $pendingDon : 0); ?>
        <a href="admin.php?menu=<?= $slug ?>" class="<?= $menu === $slug ? 'active' : '' ?>"><?= icon($ic) ?><?= e($label) ?><?= $badge ? '<i>' . $badge . '</i>' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-account-actions">
      <a href="admin.php?menu=profil" class="<?= $menu === 'profil' ? 'active' : '' ?>"><?= icon('user') ?><span>Profil Admin</span></a>
      <a href="logout.php?peran=admin"><?= icon('arrow') ?><span>Keluar</span></a>
    </div>
    <a class="admin-user" href="admin.php?menu=profil"><span><?= e(strtoupper(mb_substr($me['nama'], 0, 1) . (mb_substr(strrchr(' ' . $me['nama'], ' '), 1, 1) ?: ''))) ?></span><div><b><?= e($me['nama']) ?></b><small><?= e($me['peran_admin']) ?> · <?= e(str_replace(' Pusat', '', (string)$me['instansi'])) ?></small></div><?= icon('chevron', 15) ?></a>
  </aside>

  <section class="admin-main">
    <div class="admin-head">
      <div><span>ADMIN / <?= e(mb_strtoupper($section)) ?></span><h1><?= e($section) ?></h1></div>
      <div><a title="Antrean verifikasi" href="admin.php?menu=verifikasi"><?= icon('alert') ?></a><a class="avatar" href="admin.php?menu=profil" title="Buka profil"><?= e(strtoupper(mb_substr($me['nama'], 0, 1))) ?></a></div>
    </div>

    <?php if ($saved && $menu !== 'profil'): ?><div class="alert ok"><?= icon('check') ?><span><?= e($saved) ?></span></div><?php endif; ?>
    <?php if ($err): ?><div class="alert error"><?= icon('alert') ?><span><?= e($err) ?></span></div><?php endif; ?>
    <?php if ($imporHasil): ?>
      <div class="alert <?= $imporHasil['ok'] ? 'ok' : 'error' ?>"><?= icon($imporHasil['ok'] ? 'check' : 'alert') ?><div>
        <b>Impor selesai:</b> <?= (int)$imporHasil['ok'] ?> baris berhasil ditambahkan, <?= (int)$imporHasil['dup'] ?> duplikat dilewati, <?= (int)$imporHasil['fail'] ?> baris gagal.
        <?php if ($imporHasil['errors']): ?><ul><?php foreach ($imporHasil['errors'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
      </div></div>
    <?php endif; ?>

    <?php if ($menu === 'ringkasan'):
      $hariIni = (int)db_val('SELECT COUNT(*) FROM laporan WHERE draf = 0 AND DATE(dibuat_pada) = CURDATE()');
      $kampAktif = db_all('SELECT * FROM v_kampanye WHERE aktif = 1 AND berjalan = 1 ORDER BY id DESC');
      $totalTerkumpul = (float)db_val('SELECT COALESCE(SUM(dana_terkumpul), 0) FROM v_kampanye WHERE aktif = 1 AND berjalan = 1');
      $stats = [
        ['Laporan hari ini', num($hariIni), (int)db_val('SELECT COUNT(*) FROM laporan WHERE draf = 0') . ' laporan total', ''],
        ['Menunggu verifikasi', num($pendingLap), 'Perlu ditinjau', 'orange'],
        ['Kampanye aktif', num(count($kampAktif)), rp_singkat($totalTerkumpul) . ' terkumpul', ''],
        ['Donasi menunggu', num($pendingDon), 'Perlu dikonfirmasi', 'orange'],
      ];
      $days = []; for ($i = 6; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
      foreach (db_all('SELECT DATE(dibuat_pada) AS d, COUNT(*) AS n FROM laporan WHERE draf = 0 AND dibuat_pada >= ? GROUP BY DATE(dibuat_pada)', [date('Y-m-d', strtotime('-6 day'))]) as $r)
        if (isset($days[$r['d']])) $days[$r['d']] = (int)$r['n'];
      $vals = array_values($days); $max = max(1, ...$vals); $pts = [];
      foreach ($vals as $i => $v) $pts[] = round(30 + $i * (650 / 6), 1) . ' ' . round(190 - ($v / $max) * 140, 1);
      $line = 'M' . implode('L', $pts); $area = $line . 'V190H30Z';
      $queue = db_all('SELECT * FROM v_laporan_menunggu LIMIT 4');
      $donQueue = db_all("SELECT d.*, k.judul FROM donasi d JOIN kampanye k ON k.id = d.kampanye_id WHERE d.status = 'Menunggu' ORDER BY d.dibuat_pada DESC LIMIT 4");
    ?>
      <section class="admin-stats">
        <?php foreach ($stats as $x): ?>
          <article><span><?= e($x[0]) ?></span><strong><?= e($x[1]) ?></strong><small class="<?= $x[3] ?>"><?= e($x[2]) ?></small></article>
        <?php endforeach; ?>
      </section>
      <section class="admin-grid">
        <div class="dash-panel chart-admin">
          <div class="block-head"><h2>Laporan masuk (7 hari terakhir)</h2><span class="updated"><?= array_sum($vals) ?> laporan</span></div>
          <svg class="line-chart" viewBox="0 0 700 210">
            <g class="grid"><?php foreach ([40,80,120,160] as $y): ?><line x1="30" y1="<?= $y ?>" x2="680" y2="<?= $y ?>"/><?php endforeach; ?></g>
            <path class="chart-area" d="<?= $area ?>"/><path class="chart-line" d="<?= $line ?>"/>
            <g class="axis"><?php foreach (array_keys($days) as $i => $d): ?><text x="<?= round(30 + $i * (650 / 6), 1) ?>" y="206"><?= e(date('j/n', strtotime($d))) ?></text><?php endforeach; ?></g>
          </svg>
        </div>
        <div class="dash-panel queue">
          <div class="block-head"><h2>Perlu ditinjau</h2><a href="admin.php?menu=verifikasi">Semua</a></div>
          <?php foreach ($queue as $x): ?>
            <div><span><?= e($x['nomor']) ?></span><b><a href="admin.php?menu=verifikasi&lihat=<?= (int)$x['id'] ?>"><?= e($x['jenis']) ?> · <?= e($x['lokasi']) ?></a></b><small><?= e(waktu_lalu($x['dibuat_pada'])) ?></small></div>
          <?php endforeach; ?>
          <?php if (!$queue): ?><div><b>Tidak ada laporan yang menunggu.</b></div><?php endif; ?>
        </div>
      </section>
      <section class="admin-grid">
        <div class="dash-panel">
          <div class="block-head"><h2>Kampanye donasi aktif</h2><a class="btn btn-primary btn-sm" href="admin.php?menu=kampanye&tambah=1"><?= icon('plus', 14) ?> Tambah kampanye</a></div>
          <div class="camp-mini">
            <?php foreach ($kampAktif as $c): ?>
              <div>
                <b><?= e($c['judul']) ?></b><small><?= e($c['lokasi']) ?> · <?= (int)$c['sisa_hari'] ?> hari tersisa · <?= (int)$c['jumlah_donasi'] ?> donasi terbayar</small>
                <div class="progress"><i style="width:<?= (int)$c['persen'] ?>%"></i></div>
                <small><?= e(rp_singkat($c['dana_terkumpul'])) ?> dari <?= e(rp_singkat($c['target_dana'])) ?> · <?= (int)$c['persen'] ?>%</small>
              </div>
            <?php endforeach; ?>
            <?php if (!$kampAktif): ?><p>Belum ada kampanye aktif. Tambahkan kampanye pertama.</p><?php endif; ?>
          </div>
        </div>
        <div class="dash-panel queue">
          <div class="block-head"><h2>Donasi menunggu</h2><a href="admin.php?menu=donasi&status=Menunggu">Semua</a></div>
          <?php foreach ($donQueue as $d): ?>
            <div><span><?= e($d['kode']) ?> · <?= e(waktu_lalu($d['dibuat_pada'])) ?></span><b>Rp <?= num($d['nominal']) ?> · <?= e($d['anonim'] ? 'Anonim' : ($d['nama_donatur'] ?: $d['email'])) ?></b><small><?= e($d['judul']) ?></small></div>
          <?php endforeach; ?>
          <?php if (!$donQueue): ?><div><b>Tidak ada donasi yang menunggu.</b></div><?php endif; ?>
        </div>
      </section>

    <?php elseif ($menu === 'profil'):
      $ap = db_row('SELECT * FROM pengguna WHERE id = ?', [$meId]);
      $apPrefs = array_column(db_all('SELECT kunci, aktif FROM pengguna_preferensi WHERE pengguna_id = ?', [$meId]), 'aktif', 'kunci');
    ?>
      <section class="admin-profile dash-panel">
        <div class="content-head"><div><h2>Identitas dan keamanan akun</h2><p>Informasi ini digunakan pada log aktivitas dan proses verifikasi.</p></div><?php if ($saved): ?><span class="saved-note"><?= icon('check') ?> <?= e($saved) ?></span><?php endif; ?></div>
        <div class="admin-profile-grid">
          <aside>
            <div class="avatar large"><?= e(strtoupper(mb_substr($ap['nama'], 0, 1))) ?></div><h3><?= e($ap['nama']) ?></h3><p><?= e($ap['peran_admin']) ?></p><span class="source-pill"><?= e($ap['instansi']) ?></span>
            <dl><div><dt>Status</dt><dd><i></i> Aktif</dd></div><div><dt>Login terakhir</dt><dd><?= e(tgl_pendek($ap['login_terakhir'])) ?><?= $ap['login_terakhir'] ? ', ' . e(date('H:i', strtotime($ap['login_terakhir']))) : '' ?></dd></div><div><dt>Hak akses</dt><dd><?= $ap['peran_admin'] === 'Super Admin' ? 'Akses penuh' : e($ap['peran_admin']) ?></dd></div></dl>
          </aside>
          <form method="post" action="admin.php?menu=profil">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
            <span class="kicker">DATA PETUGAS</span>
            <div class="field-grid">
              <label>Nama lengkap<input name="nama" value="<?= e($ap['nama']) ?>" required></label>
              <label>NIP / ID Petugas<input name="nip" value="<?= e($ap['nip']) ?>"></label>
              <label>Email instansi<input type="email" name="email" value="<?= e($ap['email']) ?>" required></label>
              <label>Nomor HP<input name="hp" value="<?= e($ap['hp']) ?>"></label>
              <label>Instansi<select name="instansi"><?php foreach (['BNPB Pusat','BPBD Provinsi','BMKG'] as $o): ?><option <?= $ap['instansi'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
              <label>Peran<select name="peran_admin"><?php foreach (['Super Admin','Verifikator','Editor Data'] as $o): ?><option <?= $ap['peran_admin'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
            </div>
            <div class="security-box"><div><?= icon('shield') ?><span><b>Kata sandi dan verifikasi</b><small>Gunakan kata sandi yang kuat dan unik</small></span></div><a class="btn btn-outline" href="admin.php?menu=profil&sandi=1">Ubah kata sandi</a></div>
            <div class="preference"><h3>Notifikasi admin</h3>
              <label><span><b>Laporan prioritas tinggi</b><small>Kirim pemberitahuan untuk laporan darurat</small></span><input type="checkbox" name="pref[laporan_prioritas_tinggi]" value="1" <?= ($apPrefs['laporan_prioritas_tinggi'] ?? 1) ? 'checked' : '' ?>></label>
              <label><span><b>Hasil sinkronisasi data</b><small>Ringkasan sinkronisasi BMKG dan BNPB</small></span><input type="checkbox" name="pref[hasil_sinkronisasi_data]" value="1" <?= ($apPrefs['hasil_sinkronisasi_data'] ?? 1) ? 'checked' : '' ?>></label>
            </div>
            <div class="form-actions admin-profile-actions"><a class="btn btn-outline" href="logout.php?peran=admin">Keluar dari akun</a><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
          </form>
        </div>
      </section>
      <?php if (get('sandi') === '1'): ?>
        <?= modal_open('admin.php?menu=profil', 'admin-modal') ?>
          <form method="post" action="admin.php?menu=profil">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
            <span class="kicker">KEAMANAN</span><h2>Ubah kata sandi</h2>
            <?php if ($err): ?><div class="alert error"><?= icon('alert') ?><span><?= e($err) ?></span></div><?php endif; ?>
            <div class="field-grid">
              <label class="full">Kata sandi lama<input type="password" name="lama" required autocomplete="current-password"></label>
              <label>Kata sandi baru<input type="password" name="baru" minlength="8" required autocomplete="new-password"></label>
              <label>Ulangi kata sandi baru<input type="password" name="ulang" minlength="8" required autocomplete="new-password"></label>
            </div>
            <div class="form-actions"><a class="btn btn-ghost" href="admin.php?menu=profil">Batal</a><button type="submit" class="btn btn-primary">Simpan kata sandi</button></div>
          </form>
        <?= modal_close() ?>
      <?php endif; ?>

    <?php else:
      /* ================= Daftar data per bagian ================= */
      $aksiCell = function (int $id) use ($menu): string {
        return '<td><a class="icon-btn" title="Ubah" href="admin.php?menu=' . e($menu) . '&ubah=' . $id . '">' . icon('edit') . '</a>'
          . '<form method="post" class="inline" onsubmit="return confirm(\'Hapus data ini?\')">' . csrf_field() . '<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="' . $id . '">'
          . '<button type="submit" class="icon-btn danger-text" title="Hapus">' . icon('trash') . '</button></form></td>';
      };
      $rows = []; $summary = null; $tabs = null;
      switch ($menu) {
        case 'verifikasi':
          $heads = ['Nomor','Jenis','Pelapor','Lokasi','Tanggal','Status','Aksi'];
          foreach (db_all("SELECT l.id, l.nomor, l.jenis, l.status, l.dibuat_pada, u.nama AS pelapor, CONCAT_WS(', ', l.alamat, l.kabupaten, p.nama) AS lokasi
                           FROM laporan l JOIN pengguna u ON u.id = l.pengguna_id LEFT JOIN provinsi p ON p.id = l.provinsi_id WHERE l.draf = 0
                           ORDER BY FIELD(l.status,'Menunggu verifikasi','Terverifikasi','Ditolak','Ditutup'), l.dibuat_pada DESC") as $x) {
            $cls = $x['status'] === 'Terverifikasi' ? 'safe' : ($x['status'] === 'Menunggu verifikasi' ? 'warn' : 'dark');
            $btn = '<a class="btn btn-outline btn-sm" href="admin.php?menu=verifikasi&lihat=' . (int)$x['id'] . '">Detail</a>';
            if ($x['status'] === 'Menunggu verifikasi')
              foreach ([['Terverifikasi', 'Verifikasi'], ['Ditolak', 'Tolak']] as [$st, $lbl])
                $btn .= '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><input type="hidden" name="status" value="' . $st . '"><button type="submit" class="btn btn-primary btn-sm">' . $lbl . '</button></form>';
            $rows[] = '<td>' . e($x['nomor']) . '</td><td><b>' . e($x['jenis']) . '</b></td><td>' . e($x['pelapor']) . '</td><td>' . e($x['lokasi']) . '</td><td>' . e(tgl_pendek($x['dibuat_pada'])) . '</td><td><span class="status ' . $cls . '">' . e($x['status']) . '</span></td><td>' . $btn . '</td>';
          }
          break;

        case 'donasi':
          $heads = ['Kode','Donatur','Kampanye','Nominal','Metode','Status','Tanggal','Aksi'];
          $fs = in_array(get('status'), ['Menunggu','Terbayar','Gagal'], true) ? get('status') : '';
          $tot = db_row("SELECT COALESCE(SUM(CASE WHEN status='Terbayar' THEN nominal END),0) AS paid, SUM(status='Terbayar') AS n_paid, SUM(status='Menunggu') AS n_wait, SUM(status='Gagal') AS n_fail FROM donasi");
          $summary = [['Total terbayar', 'Rp ' . num($tot['paid']), 'Masuk ke dana kampanye', ''], ['Transaksi terbayar', num($tot['n_paid']), 'Sudah dikonfirmasi', ''], ['Menunggu konfirmasi', num($tot['n_wait']), 'Perlu ditinjau', 'orange'], ['Gagal', num($tot['n_fail']), 'Tidak dihitung', '']];
          $tabs = ['' => 'Semua', 'Menunggu' => 'Menunggu', 'Terbayar' => 'Terbayar', 'Gagal' => 'Gagal'];
          foreach (db_all('SELECT d.*, k.judul, u.nama AS akun FROM donasi d JOIN kampanye k ON k.id = d.kampanye_id LEFT JOIN pengguna u ON u.id = d.pengguna_id ' . ($fs ? 'WHERE d.status = ? ' : '') . 'ORDER BY d.dibuat_pada DESC, d.id DESC', $fs ? [$fs] : []) as $x) {
            $cls = $x['status'] === 'Terbayar' ? 'safe' : ($x['status'] === 'Gagal' ? 'dark' : 'warn');
            $nama = $x['anonim'] ? 'Anonim' : ($x['nama_donatur'] ?: '–');
            $btn = '';
            foreach ([['Terbayar', 'Terbayar', 'btn-primary'], ['Gagal', 'Gagal', 'btn-outline'], ['Menunggu', 'Menunggu', 'btn-outline']] as [$st, $lbl, $bc])
              if ($x['status'] !== $st) $btn .= '<form method="post" class="inline" action="admin.php?menu=donasi' . ($fs ? '&status=' . $fs : '') . '">' . csrf_field() . '<input type="hidden" name="aksi" value="status_donasi"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><input type="hidden" name="status" value="' . $st . '"><button type="submit" class="btn ' . $bc . ' btn-sm">' . ($st === 'Menunggu' ? 'Batalkan' : 'Tandai ' . $lbl) . '</button></form>';
            $rows[] = '<td>' . e($x['kode']) . '</td><td><b>' . e($nama) . '</b><br><small>' . e($x['email']) . ($x['akun'] ? ' · akun: ' . e($x['akun']) : ' · tanpa akun') . '</small></td><td>' . e($x['judul']) . '</td><td>Rp ' . num($x['nominal']) . '</td><td>' . e($x['metode']) . '</td><td><span class="status ' . $cls . '">' . e($x['status']) . '</span></td><td>' . e(tgl_pendek($x['dibuat_pada'])) . '</td><td>' . $btn . '</td>';
          }
          break;

        case 'kampanye':
          $heads = ['ID','Kampanye','Terkumpul','Donasi','Batas akhir','Status','Aksi'];
          foreach (db_all('SELECT * FROM v_kampanye ORDER BY id DESC') as $x) {
            [$lbl, $cls] = !$x['aktif'] ? ['Disembunyikan', 'dark'] : ($x['berjalan'] ? ['Berjalan', 'safe'] : ['Berakhir', 'warn']);
            $rows[] = '<td>KP-' . str_pad((string)$x['id'], 3, '0', STR_PAD_LEFT) . '</td><td><b>' . e($x['judul']) . '</b><br><small>' . e($x['lokasi']) . '</small></td><td>' . e(rp_singkat($x['dana_terkumpul'])) . ' / ' . e(rp_singkat($x['target_dana'])) . ' <small>(' . (int)$x['persen'] . '%)</small></td><td>' . (int)$x['jumlah_donasi'] . '</td><td>' . e(tgl_pendek($x['batas_akhir'])) . '</td><td><span class="status ' . $cls . '">' . $lbl . '</span></td>' . $aksiCell((int)$x['id']);
          }
          break;

        case 'database':
          $heads = ['ID','Lokasi','Provinsi','Tanggal','Magnitudo','Korban','Sumber','Diperbarui','Aksi'];
          foreach (db_all('SELECT * FROM v_gempa ORDER BY tanggal DESC, id DESC') as $x)
            $rows[] = '<td>' . e($x['kode']) . '</td><td><b>' . e($x['lokasi']) . '</b></td><td>' . e($x['provinsi']) . '</td><td>' . e(tgl_pendek($x['tanggal'])) . '</td><td><span class="mag-pill">' . e($x['magnitudo']) . '</span></td><td>' . num($x['korban_jiwa']) . '</td><td>' . e($x['sumber']) . '</td><td>' . e(tgl_pendek($x['diperbarui'])) . '</td>' . $aksiCell((int)$x['id']);
          break;

        case 'terkini':
          $heads = ['ID','Lokasi','Magnitudo','Waktu','Tsunami','Sumber','Aksi'];
          foreach (db_all('SELECT * FROM gempa_terkini ORDER BY waktu DESC') as $x)
            $rows[] = '<td>GT-' . (int)$x['id'] . '</td><td><b>' . e($x['lokasi']) . '</b></td><td><span class="mag-pill">' . e($x['magnitudo']) . '</span></td><td>' . e(tgl_pendek($x['waktu'])) . ' ' . e(date('H:i', strtotime($x['waktu']))) . '</td><td>' . ($x['potensi_tsunami'] ? '<span class="status danger">Berpotensi</span>' : 'Tidak') . '</td><td>' . e($x['sumber']) . '</td>' . $aksiCell((int)$x['id']);
          $note = 'Data terbaru (berdasarkan waktu kejadian) tampil di kartu "Gempa terkini" pada Beranda.';
          break;

        case 'orang':
          $heads = ['ID','Nama','Kategori','Status','Lokasi terakhir','Diperbarui','Aksi'];
          foreach (db_all('SELECT * FROM orang ORDER BY id DESC') as $x) {
            $cls = $x['status'] === 'Dicari' ? 'warn' : ($x['status'] === 'Ditemukan' ? 'safe' : 'dark');
            $rows[] = '<td>' . e($x['kode']) . '</td><td><b>' . e($x['nama']) . '</b></td><td>' . ($x['status'] === 'Dikonfirmasi korban' ? 'Korban' : 'Orang hilang') . '</td><td><span class="status ' . $cls . '">' . e($x['status']) . '</span></td><td>' . e($x['lokasi_terakhir']) . '</td><td>' . e(tgl_pendek($x['diperbarui'])) . '</td>' . $aksiCell((int)$x['id']);
          }
          break;

        case 'pengungsi':
          $heads = ['ID','Nama posko','Lokasi','Pengungsi','Kapasitas','Diperbarui','Aksi'];
          foreach (db_all('SELECT * FROM posko ORDER BY id') as $x)
            $rows[] = '<td>PK-' . str_pad((string)$x['id'], 3, '0', STR_PAD_LEFT) . '</td><td><b>' . e($x['nama']) . '</b></td><td>' . e($x['lokasi']) . '</td><td>' . num($x['jumlah_pengungsi']) . ' orang</td><td>' . (int)$x['kapasitas_persen'] . '%</td><td>' . e(tgl_pendek($x['diperbarui'])) . '</td>' . $aksiCell((int)$x['id']);
          break;

        case 'berita':
          $heads = ['ID','Judul','Kategori','Status','Tanggal','Aksi'];
          foreach (db_all('SELECT * FROM berita ORDER BY tanggal DESC, id DESC') as $x)
            $rows[] = '<td>BR-' . str_pad((string)$x['id'], 3, '0', STR_PAD_LEFT) . '</td><td><b>' . e($x['judul']) . '</b></td><td>' . e($x['kategori']) . ' · ' . e($x['sumber']) . '</td><td><span class="status ' . ($x['terbit'] ? 'safe' : 'warn') . '">' . ($x['terbit'] ? 'Terbit' : 'Draf') . '</span></td><td>' . e(tgl_pendek($x['tanggal'])) . '</td>' . $aksiCell((int)$x['id']);
          break;

        case 'kontak':
          $heads = ['ID','Lembaga','Wilayah','Nomor','Nomor penting','Aksi'];
          foreach (db_all('SELECT * FROM kontak_darurat ORDER BY urut, id') as $x)
            $rows[] = '<td>KD-' . str_pad((string)$x['id'], 3, '0', STR_PAD_LEFT) . '</td><td><b>' . e($x['nama']) . '</b><br><small>' . e($x['keterangan']) . '</small></td><td>' . e($x['wilayah']) . '</td><td>' . e($x['nomor']) . '</td><td>' . ($x['utama'] ? '<span class="status safe">Ya</span>' : '–') . '</td>' . $aksiCell((int)$x['id']);
          break;

        case 'checklist':
          $heads = ['ID','Barang','Kelompok','Urutan','Aksi'];
          foreach (db_all('SELECT * FROM checklist_item ORDER BY urut, id') as $x)
            $rows[] = '<td>CK-' . str_pad((string)$x['id'], 3, '0', STR_PAD_LEFT) . '</td><td><b>' . e($x['nama']) . '</b></td><td>' . e($x['grup']) . '</td><td>' . (int)$x['urut'] . '</td>' . $aksiCell((int)$x['id']);
          break;

        case 'dana':
          $heads = ['ID','Kategori','Periode','Jumlah','Persen','Aksi'];
          foreach (db_all('SELECT * FROM penggunaan_dana ORDER BY periode DESC, urut') as $x)
            $rows[] = '<td>PD-' . (int)$x['id'] . '</td><td><b>' . e($x['kategori']) . '</b><br><small>' . e($x['keterangan']) . '</small></td><td>' . (int)$x['periode'] . '</td><td>Rp ' . num($x['jumlah_rp']) . '</td><td>' . (int)$x['persen'] . '%</td>' . $aksiCell((int)$x['id']);
          break;

        default: // pengguna
          $heads = ['ID','Nama','Peran','Status','Terdaftar','Aksi'];
          foreach (db_all('SELECT * FROM pengguna ORDER BY id') as $x)
            $rows[] = '<td>US-' . str_pad((string)$x['id'], 3, '0', STR_PAD_LEFT) . '</td><td><b>' . e($x['nama']) . '</b><br><small>' . e($x['email']) . '</small></td><td>' . ($x['peran'] === 'admin' ? e($x['peran_admin'] ?: 'Admin') : 'Pengguna') . '</td><td><span class="status ' . ($x['aktif'] ? 'safe' : 'dark') . '">' . ($x['aktif'] ? 'Aktif' : 'Nonaktif') . '</span></td><td>' . e(tgl_pendek($x['dibuat_pada'])) . '</td>' . $aksiCell((int)$x['id']);
      }
      $canImport = $cfg && !empty($cfg['import']);
    ?>
      <?php if ($summary): ?>
        <section class="admin-stats" style="margin-bottom:15px">
          <?php foreach ($summary as $x): ?><article><span><?= e($x[0]) ?></span><strong><?= e($x[1]) ?></strong><small class="<?= $x[3] ?>"><?= e($x[2]) ?></small></article><?php endforeach; ?>
        </section>
      <?php endif; ?>
      <?php if (!empty($note)): ?><p style="margin:0 0 12px;color:#68716c;font-size:13px"><?= e($note) ?></p><?php endif; ?>

      <div class="admin-toolbar">
        <label class="search"><?= icon('search') ?><input placeholder="Cari di tabel ini..." data-table-filter="#admin-rows"></label>
        <div>
          <?php if ($tabs): ?><div class="tabs"><?php foreach ($tabs as $v => $l): ?><a href="admin.php?menu=donasi<?= $v ? '&status=' . $v : '' ?>" class="<?= ($fs ?? '') === $v ? 'active' : '' ?>"><?= e($l) ?></a><?php endforeach; ?></div><?php endif; ?>
          <?php if ($canImport): ?>
            <a class="btn btn-outline" href="<?= e($self) ?>&impor=1"><?= icon('plus') ?> Impor CSV</a>
            <a class="btn btn-outline" href="<?= e($self) ?>&ekspor=1"><?= icon('download') ?> Ekspor CSV</a>
          <?php elseif (in_array($menu, ['donasi', 'verifikasi'], true)): ?>
            <a class="btn btn-outline" href="<?= e($self) ?>&ekspor=1"><?= icon('download') ?> Ekspor CSV</a>
          <?php endif; ?>
          <?php if ($cfg): ?><a class="btn btn-primary" href="<?= e($self) ?>&tambah=1"><?= icon('plus') ?> <?= $menu === 'kampanye' ? 'Tambah kampanye' : 'Tambah data' ?></a><?php endif; ?>
        </div>
      </div>
      <div class="admin-table dash-panel"><div class="table-wrap">
        <table>
          <thead><tr><?php foreach ($heads as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
          <tbody id="admin-rows">
            <?php foreach ($rows as $r): ?><tr><?= $r ?></tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="<?= count($heads) ?>" class="empty-cell">Belum ada data.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div></div>

      <?php /* ---------- Modal: tambah / ubah ---------- */ if ($cfg && $adding): $isEdit = $ubahId !== null; ?>
        <?= modal_open($self, 'admin-modal') ?>
          <form method="post" action="<?= e($self) . ($isEdit ? '&ubah=' . $ubahId : '&tambah=1') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="<?= $isEdit ? 'ubah' : 'tambah' ?>">
            <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $ubahId ?>"><?php endif; ?>
            <span class="kicker"><?= $isEdit ? 'UBAH DATA' : 'DATA BARU' ?></span><h2><?= $isEdit ? 'Ubah' : 'Tambah' ?> <?= e($section) ?></h2>
            <?php if ($formErr): ?><div class="alert error"><?= icon('alert') ?><span><?= e($formErr) ?></span></div><?php endif; ?>
            <div class="field-grid">
              <?php foreach ($cfg['fields'] as $f):
                $name = $f['name']; $type = $f['type']; $v = $type === 'password' ? '' : $val($f);
                $label = $f['label'] . ($f['req'] && $type !== 'password' ? ' *' : '');
                if ($type === 'password') $label = $isEdit ? 'Kata sandi baru (kosongkan bila tidak diubah)' : $f['label'] . ' *';
                $full = !empty($f['full']) || $type === 'textarea';
                $nm = 'f[' . e($name) . ']';
              ?>
                <label class="<?= $full ? 'full' : '' ?>"><?= e($label) ?>
                  <?php if ($type === 'select'): ?>
                    <select name="<?= $nm ?>"><?php foreach ($f['opts'] as $o): ?><option <?= (string)$v === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
                  <?php elseif ($type === 'bool'): ?>
                    <select name="<?= $nm ?>"><?php foreach ($f['opts'] as $k => $o): ?><option value="<?= e($k) ?>" <?= (string)$v === (string)$k ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
                  <?php elseif ($type === 'prov'): ?>
                    <select name="<?= $nm ?>"><option value="">Pilih provinsi</option><?php foreach ($provOpts as $pid => $pn): ?><option value="<?= $pid ?>" <?= (string)$v === (string)$pid ? 'selected' : '' ?>><?= e($pn) ?></option><?php endforeach; ?></select>
                  <?php elseif ($type === 'textarea'): ?>
                    <textarea name="<?= $nm ?>" rows="3"><?= e($v) ?></textarea>
                  <?php else:
                    $attr = ['date' => 'type="date"', 'datetime' => 'type="datetime-local"', 'int' => 'type="number" min="0"' . (isset($f['max']) ? ' max="' . (int)$f['max'] . '"' : ''), 'decimal' => 'type="number" step="0.1" min="0" max="9.9"', 'password' => 'type="password" autocomplete="new-password"', 'email' => 'type="email"'][$type] ?? 'type="text"'; ?>
                    <input name="<?= $nm ?>" value="<?= e($v) ?>" <?= $attr ?>>
                  <?php endif; ?>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="form-actions"><a class="btn btn-ghost" href="<?= e($self) ?>">Batal</a><button type="submit" class="btn btn-primary">Simpan data</button></div>
          </form>
        <?= modal_close() ?>
      <?php endif; ?>

      <?php /* ---------- Modal: impor CSV ---------- */ if ($canImport && get('impor') === '1'): ?>
        <?= modal_open($self, 'admin-modal') ?>
          <form method="post" action="<?= e($self) ?>" enctype="multipart/form-data" class="import-box">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="impor">
            <div><span class="kicker">IMPOR DATA</span><h2>Impor CSV — <?= e($section) ?></h2></div>
            <p>Pilih berkas <code>.csv</code> dari perangkat Anda (maks. 5 MB, 5.000 baris). Dari Excel/Sheets pilih <i>Simpan sebagai CSV UTF-8</i>. Baris duplikat otomatis dilewati dan baris bermasalah dilaporkan beserta nomornya.</p>
            <label class="file-pick"><b>Berkas CSV</b><input type="file" name="berkas" accept=".csv,text/csv,text/plain" required></label>
            <div>
              <b>Kolom yang dibaca</b> (baris pertama = judul kolom):
              <ul>
                <?php foreach ($cfg['fields'] as $f):
                  if ($f['type'] === 'password') continue;
                  $h = $f['type'] === 'prov' ? preg_replace('/_id$/', '', $f['name']) : $f['name'];
                  $hint = match ($f['type']) {
                    'date' => 'tanggal YYYY-MM-DD', 'int' => 'angka bulat', 'decimal' => 'angka, mis. 7.4', 'prov' => 'nama provinsi, mis. Jawa Barat',
                    'bool' => 'Ya/Tidak atau 1/0', 'select' => implode(' / ', $f['opts']), default => 'teks',
                  }; ?>
                  <li><code><?= e($h) ?></code> <?= ($f['req'] && ($f['default'] ?? null) === null) ? '<b>(wajib)</b>' : '(opsional)' ?> — <?= e($hint) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <div class="form-actions"><a class="btn btn-outline" href="<?= e($self) ?>&templat=1"><?= icon('download') ?> Unduh templat CSV</a><div><a class="btn btn-ghost" href="<?= e($self) ?>">Batal</a><button type="submit" class="btn btn-primary">Impor sekarang</button></div></div>
          </form>
        <?= modal_close() ?>
      <?php endif; ?>

      <?php /* ---------- Modal: detail & verifikasi laporan ---------- */
      if ($menu === 'verifikasi' && ctype_digit(get('lihat'))):
        $lap = db_row('SELECT l.*, u.nama AS akun_nama, u.email AS akun_email, p.nama AS prov FROM laporan l JOIN pengguna u ON u.id = l.pengguna_id LEFT JOIN provinsi p ON p.id = l.provinsi_id WHERE l.id = ? AND l.draf = 0', [(int)get('lihat')]);
        if ($lap):
          $riw = db_all('SELECT r.*, a.nama AS admin FROM laporan_riwayat r LEFT JOIN pengguna a ON a.id = r.admin_id WHERE r.laporan_id = ? ORDER BY r.dibuat_pada, r.id', [$lap['id']]);
          $cls = $lap['status'] === 'Terverifikasi' ? 'safe' : ($lap['status'] === 'Menunggu verifikasi' ? 'warn' : 'dark');
          $ext = strtolower(pathinfo((string)$lap['lampiran_path'], PATHINFO_EXTENSION));
      ?>
        <?= modal_open($self, 'report-detail admin-modal') ?>
          <span class="kicker">DETAIL LAPORAN</span>
          <h2><?= e($lap['nomor']) ?></h2>
          <span class="status <?= $cls ?>"><?= e($lap['status']) ?></span>
          <dl class="report-facts">
            <div><dt>Jenis</dt><dd><?= e($lap['jenis']) ?></dd></div>
            <div><dt>Pelapor</dt><dd><?= e($lap['pelapor_nama'] ?: $lap['akun_nama']) ?> · <?= e($lap['pelapor_kontak'] ?: '–') ?> <small>(akun: <?= e($lap['akun_email']) ?>)</small></dd></div>
            <div><dt>Lokasi</dt><dd><?= e(implode(', ', array_filter([$lap['alamat'], $lap['kabupaten'], $lap['prov']])) ?: '–') ?></dd></div>
            <div><dt>Waktu kejadian</dt><dd><?= e(tgl_panjang($lap['tanggal_kejadian'])) ?><?= $lap['waktu_kejadian'] ? ' · ' . e(substr($lap['waktu_kejadian'], 0, 5)) . ' WIB' : '' ?> · kekuatan: <?= e($lap['perkiraan_kekuatan']) ?></dd></div>
            <div><dt>Deskripsi</dt><dd><?= nl2br(e($lap['deskripsi'] ?: '–')) ?></dd></div>
            <?php if ($lap['orang_nama']): ?>
              <div><dt>Orang terkait</dt><dd><?= e($lap['orang_nama']) ?><?= $lap['orang_usia'] !== null ? ', ' . (int)$lap['orang_usia'] . ' tahun' : '' ?><?= $lap['orang_gender'] ? ', ' . e($lap['orang_gender']) : '' ?> · <?= e($lap['hubungan'] ?: '–') ?> · kondisi: <?= e($lap['kondisi'] ?: '–') ?><?= $lap['orang_ciri'] ? '<br><small>' . e($lap['orang_ciri']) . '</small>' : '' ?></dd></div>
            <?php endif; ?>
            <?php if ($lap['lampiran_path']): ?>
              <div><dt>Lampiran</dt><dd><?php if (in_array($ext, ['jpg', 'jpeg', 'png'], true)): ?><a href="<?= e($lap['lampiran_path']) ?>" target="_blank" rel="noopener"><img class="attach-preview" src="<?= e($lap['lampiran_path']) ?>" alt="Lampiran laporan"></a><?php else: ?><a href="<?= e($lap['lampiran_path']) ?>" target="_blank" rel="noopener">Buka berkas <?= e(strtoupper($ext)) ?></a><?php endif; ?></dd></div>
            <?php endif; ?>
          </dl>
          <div class="timeline">
            <?php foreach ($riw as $rw): ?>
              <div class="done"><i><?= icon('check', 14) ?></i><span><b><?= e($rw['status']) ?></b><small><?= e(tgl_pendek($rw['dibuat_pada'])) ?><?= $rw['admin'] ? ' · ' . e($rw['admin']) : '' ?><?= $rw['catatan'] ? ' · ' . e($rw['catatan']) : '' ?></small></span></div>
            <?php endforeach; ?>
          </div>
          <form method="post" action="admin.php?menu=verifikasi">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= (int)$lap['id'] ?>">
            <label>Catatan untuk pelapor (opsional)<textarea name="catatan" rows="2" maxlength="255" placeholder="Mis. data sudah dicocokkan dengan BPBD setempat"></textarea></label>
            <div class="form-actions">
              <a class="btn btn-ghost" href="<?= e($self) ?>">Tutup</a>
              <div>
                <?php foreach ([['Terverifikasi', 'Verifikasi', 'btn-primary'], ['Ditolak', 'Tolak', 'btn-outline'], ['Ditutup', 'Tutup laporan', 'btn-outline'], ['Menunggu verifikasi', 'Kembalikan ke antrean', 'btn-ghost']] as [$st, $lbl, $bc]):
                  if ($lap['status'] !== $st): ?>
                  <button type="submit" name="status" value="<?= $st ?>" class="btn <?= $bc ?>"><?= $lbl ?></button>
                <?php endif; endforeach; ?>
              </div>
            </div>
          </form>
        <?= modal_close() ?>
      <?php endif; endif; ?>
    <?php endif; ?>
  </section>
</main>
<?php include __DIR__ . '/includes/bare_end.php'; ?>
