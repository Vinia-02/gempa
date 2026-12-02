<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'Lapor';
$activePage = 'lapor';

/* ---------- Wajib login ---------- */
if (!user_logged()) {
  include __DIR__ . '/includes/head.php';
  include __DIR__ . '/includes/header.php'; ?>
  <main class="login-required">
    <div class="required-icon"><?= icon('shield', 34) ?></div>
    <span class="kicker">AKSES TERBATAS</span>
    <h1>Masuk sebelum<br><em>membuat laporan.</em></h1>
    <p>Pelaporan memerlukan akun agar status verifikasi dapat dipantau, draf tersimpan, dan petugas dapat menghubungi Anda bila membutuhkan informasi tambahan.</p>
    <div class="button-row">
      <a class="btn btn-primary" href="pengguna.php">Masuk sebagai pengguna <?= icon('arrow') ?></a>
      <a class="btn btn-outline" href="index.php">Kembali ke Beranda</a>
    </div>
  </main>
  <?php include __DIR__ . '/includes/footer.php'; exit;
}

/* ---------- Pemetaan formulir <-> tabel `laporan` ---------- */
$types = ['Kejadian gempa','Orang hilang','Korban','Pengungsi','Kerusakan'];
$uid = user_id();

function nz($v): ?string { $v = trim((string)$v); return $v === '' ? null : $v; }

function laporan_params(array $draft): array {
  $d = $draft['data'];
  $date = fn($v) => ($v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : null;
  $enum = fn($v, $list) => in_array($v, $list, true) ? $v : null;
  $time = fn($v) => ($v && preg_match('/^\d{2}:\d{2}/', $v)) ? substr($v, 0, 5) . ':00' : null;
  $provId = !empty($d['provinsi']) ? (db_val('SELECT id FROM provinsi WHERE nama = ?', [$d['provinsi']]) ?: null) : null;
  $usia = (string)($d['usia'] ?? '');
  return [
    'jenis' => $draft['type'],
    'provinsi_id' => $provId,
    'kabupaten' => nz($d['kabupaten'] ?? ''),
    'alamat' => nz($d['alamat'] ?? ''),
    'tanggal_kejadian' => $date($d['tanggal'] ?? ''),
    'waktu_kejadian' => $time($d['waktu'] ?? ''),
    'perkiraan_kekuatan' => $enum($d['kekuatan'] ?? '', ['Tidak diketahui','Ringan','Sedang','Kuat']) ?? 'Tidak diketahui',
    'deskripsi' => nz($d['deskripsi'] ?? ''),
    'lampiran_path' => $draft['lampiran'] ?? null,
    'orang_nama' => nz($d['nama'] ?? ''),
    'orang_gender' => $enum($d['gender'] ?? '', ['Perempuan','Laki-laki']),
    'orang_usia' => ($usia !== '' && ctype_digit($usia) && (int)$usia <= 120) ? (int)$usia : null,
    'orang_tgl_lahir' => $date($d['lahir'] ?? ''),
    'orang_ciri' => nz($d['ciri'] ?? ''),
    'pelapor_nama' => nz($d['pelapor'] ?? ''),
    'pelapor_kontak' => nz($d['kontak'] ?? ''),
    'hubungan' => $enum($d['hubungan'] ?? '', ['Keluarga','Teman','Relawan','Lainnya']),
    'kondisi' => $enum($d['kondisi'] ?? '', ['Hilang','Luka','Mengungsi','Meninggal']),
  ];
}

/** Simpan sebagai draf (draf=1) atau kirim (draf=0, nomor resmi, riwayat awal). Mengembalikan id laporan. */
function laporan_simpan(array &$draft, int $uid, bool $kirim): int {
  $p = laporan_params($draft);
  $id = $draft['draft_id'] ?? null;
  if ($id && !db_val('SELECT id FROM laporan WHERE id = ? AND pengguna_id = ? AND draf = 1', [$id, $uid])) $id = null;
  if ($id) {
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($p)));
    $vals = array_values($p);
    if ($kirim) { $set .= ", nomor = ?, draf = 0, status = 'Menunggu verifikasi'"; $vals[] = next_code('laporan', 'nomor', 'LPR-' . date('Y') . '-', 5); }
    $vals[] = $id;
    db_exec("UPDATE laporan SET $set WHERE id = ?", $vals);
  } else {
    $cols = array_merge(['pengguna_id', 'nomor', 'draf'], array_keys($p));
    $nomor = $kirim ? next_code('laporan', 'nomor', 'LPR-' . date('Y') . '-', 5) : 'DRAF-' . strtoupper(bin2hex(random_bytes(5)));
    $vals = array_merge([$uid, $nomor, $kirim ? 0 : 1], array_values($p));
    db_exec('INSERT INTO laporan (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', $vals);
    $id = db_id();
  }
  $draft['draft_id'] = $id;
  if ($kirim) db_exec('INSERT INTO laporan_riwayat (laporan_id, status, catatan) VALUES (?, ?, NULL)', [$id, 'Laporan diterima']);
  return $id;
}

function draft_kosong(int $uid): array { return ['uid' => $uid, 'step' => 1, 'type' => 'Kejadian gempa', 'data' => [], 'saved' => false, 'draft_id' => null, 'lampiran' => null]; }

function draft_dari_db(int $uid): array {
  $r = db_row('SELECT l.*, p.nama AS prov FROM laporan l LEFT JOIN provinsi p ON p.id = l.provinsi_id WHERE l.pengguna_id = ? AND l.draf = 1 ORDER BY l.id DESC LIMIT 1', [$uid]);
  if (!$r) return draft_kosong($uid);
  $d = [
    'provinsi' => $r['prov'], 'kabupaten' => $r['kabupaten'], 'alamat' => $r['alamat'], 'tanggal' => $r['tanggal_kejadian'],
    'waktu' => $r['waktu_kejadian'] ? substr($r['waktu_kejadian'], 0, 5) : '', 'kekuatan' => $r['perkiraan_kekuatan'], 'deskripsi' => $r['deskripsi'],
    'nama' => $r['orang_nama'], 'gender' => $r['orang_gender'], 'usia' => $r['orang_usia'], 'lahir' => $r['orang_tgl_lahir'], 'ciri' => $r['orang_ciri'],
    'pelapor' => $r['pelapor_nama'], 'kontak' => $r['pelapor_kontak'], 'hubungan' => $r['hubungan'], 'kondisi' => $r['kondisi'],
  ];
  return ['uid' => $uid, 'step' => 1, 'type' => $r['jenis'], 'data' => array_map(fn($v) => (string)($v ?? ''), $d), 'saved' => true, 'draft_id' => (int)$r['id'], 'lampiran' => $r['lampiran_path']];
}

/** Validasi & simpan berkas lampiran. Mengembalikan [path|null, pesanError|null]. */
function simpan_lampiran(array $f): array {
  if ($f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
  if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Lampiran gagal diunggah (kemungkinan terlalu besar).'];
  if ($f['size'] > 10 * 1024 * 1024) return [null, 'Lampiran melebihi 10 MB.'];
  $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ok = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'mp4' => 'video/mp4'];
  if (!isset($ok[$ext]) || $ok[$ext] !== $mime) return [null, 'Lampiran harus berupa JPG, PNG, atau MP4.'];
  $dir = __DIR__ . '/uploads/laporan';
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) return [null, 'Folder unggahan tidak dapat dibuat.'];
  $name = bin2hex(random_bytes(12)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) return [null, 'Lampiran gagal disimpan.'];
  return ['uploads/laporan/' . $name, null];
}

if (!isset($_SESSION['draft']) || ($_SESSION['draft']['uid'] ?? null) !== $uid) $_SESSION['draft'] = draft_dari_db($uid);
$draft = &$_SESSION['draft'];
$errors = [];

if (is_post()) {
  foreach ((array)($_POST['d'] ?? []) as $k => $v) if (is_string($v)) $draft['data'][$k] = trim($v);
  $aksi = (string)post('aksi');

  [$path, $upErr] = simpan_lampiran($_FILES['lampiran'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
  if ($path) $draft['lampiran'] = $path;
  if ($upErr) flash('errors', [$upErr]);

  if ($aksi === 'lanjut')                   $draft['step'] = min(4, $draft['step'] + 1);
  elseif ($aksi === 'kembali')              $draft['step'] = max(1, $draft['step'] - 1);
  elseif (str_starts_with($aksi, 'ke:'))    $draft['step'] = max(1, min(4, (int)substr($aksi, 3)));
  elseif (str_starts_with($aksi, 'jenis:')) { $t = substr($aksi, 6); if (in_array($t, $types, true)) $draft['type'] = $t; }
  elseif ($aksi === 'hapus_draf')           {
    if (!empty($draft['draft_id'])) db_exec('DELETE FROM laporan WHERE id = ? AND pengguna_id = ? AND draf = 1', [$draft['draft_id'], $uid]);
    unset($_SESSION['draft']); flash('draf_dihapus', 1); redirect('lapor.php');
  }
  elseif ($aksi === 'draf')                 { laporan_simpan($draft, $uid, false); $draft['saved'] = true; flash('draf', 1); }
  elseif ($aksi === 'kirim') {
    $d = $draft['data'];
    foreach (['provinsi'=>'Provinsi','kabupaten'=>'Kabupaten / Kota','alamat'=>'Alamat / patokan lokasi','tanggal'=>'Tanggal kejadian','deskripsi'=>'Deskripsi','pelapor'=>'Nama pelapor','kontak'=>'Nomor kontak'] as $k => $label)
      if (($d[$k] ?? '') === '') $errors[] = $label . ' wajib diisi.';
    if ($errors) {
      flash('errors', array_merge($errors, flash('errors') ?? []));
      $draft['step'] = 3;
      foreach (['provinsi','kabupaten','alamat','tanggal','deskripsi'] as $k) if (($d[$k] ?? '') === '') { $draft['step'] = 2; break; }
    } else {
      $pdo = db(); $pdo->beginTransaction();
      try {
        $id = laporan_simpan($draft, $uid, true);
        $_SESSION['last_report'] = db_val('SELECT nomor FROM laporan WHERE id = ?', [$id]);
        $pdo->commit();
      } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
      unset($_SESSION['draft']);
      redirect('lapor.php?sukses=1');
    }
  }
  redirect('lapor.php');
}

$errors = flash('errors') ?? [];
$draftNote = flash('draf');
$draftGone = flash('draf_dihapus');

/* ---------- Halaman sukses ---------- */
if (get('sukses') && isset($_SESSION['last_report'])) {
  include __DIR__ . '/includes/head.php';
  include __DIR__ . '/includes/header.php'; ?>
  <main class="page success-page">
    <div class="success-mark"><?= icon('check', 42) ?></div>
    <span class="kicker">LAPORAN DITERIMA</span>
    <h1>Terima kasih telah<br><em>ikut menjaga.</em></h1>
    <p>Laporan Anda telah tersimpan dan akan diperiksa oleh tim verifikasi.</p>
    <div class="report-number"><span>Nomor laporan</span><strong><?= e($_SESSION['last_report']) ?></strong><span class="status warn">Menunggu verifikasi</span></div>
    <a class="btn btn-primary" href="lapor.php">Buat laporan lain</a>
  </main>
  <?php include __DIR__ . '/includes/footer.php'; exit;
}

$step = $draft['step']; $type = $draft['type']; $d = $draft['data'];
$v = fn(string $k, string $def = '') => e($d[$k] ?? $def);
$titles = ['Apa yang ingin dilaporkan?','Detail kejadian','Data orang terkait','Periksa kembali laporan'];
$subs = ['Pilih jenis laporan agar kami dapat menyesuaikan pertanyaan.','Berikan waktu, lokasi, dan gambaran kejadian.','Isi bila laporan berkaitan dengan korban atau orang hilang.','Pastikan informasi sudah benar sebelum dikirim.'];
$opt = fn(array $list, string $key, string $def = '') => implode('', array_map(fn($o) => '<option' . (($d[$key] ?? $def) === $o ? ' selected' : '') . '>' . e($o) . '</option>', $list));

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main class="page report-page">
  <?= page_hero('LAPORAN BENCANA', 'Kabar dari Anda,<br><em>bantuan bagi sesama.</em>', 'Isi informasi sejelas mungkin. Anda dapat menyimpan draf dan melanjutkannya nanti.') ?>
  <section class="form-shell">
    <div class="stepper">
      <?php foreach (['Jenis laporan','Detail kejadian','Data terkait','Tinjau & kirim'] as $i => $s): ?>
        <div class="<?= $step >= $i + 1 ? 'active' : '' ?>"><i><?= $step > $i + 1 ? icon('check', 15) : $i + 1 ?></i><span><?= e($s) ?></span></div>
      <?php endforeach; ?>
    </div>

    <form class="form-panel" method="post" action="lapor.php" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-title">
        <span>LANGKAH <?= $step ?> DARI 4</span>
        <h2><?= e($titles[$step - 1]) ?></h2>
        <p><?= e($subs[$step - 1]) ?></p>
        <?php if ($draftNote || !empty($draft['saved'])): ?><small class="draft-note"><?= icon('check', 14) ?> Draf tersimpan di sesi ini</small><?php endif; ?>
      </div>

      <?php if ($draftGone): ?><div class="alert ok"><?= icon('check') ?><span>Draf laporan dihapus.</span></div><?php endif; ?>
      <?php if ($errors): ?><div class="alert error"><?= icon('alert') ?><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

      <?php if ($step === 1): ?>
        <div class="type-grid">
          <?php foreach ($types as $i => $t): ?>
            <button type="submit" name="aksi" value="jenis:<?= e($t) ?>" class="<?= $type === $t ? 'active' : '' ?>">
              <span><?= icon(['wave','search','heart','people','home'][$i]) ?></span><b><?= e($t) ?></b><i><?= $type === $t ? icon('check', 14) : '' ?></i>
            </button>
          <?php endforeach; ?>
        </div>

      <?php elseif ($step === 2): ?>
        <div class="field-grid">
          <label>Provinsi *<select name="d[provinsi]"><option value="" disabled <?= empty($d['provinsi']) ? 'selected' : '' ?>>Pilih provinsi</option><?= $opt(provinsi_names(), 'provinsi') ?></select></label>
          <label>Kabupaten / Kota *<input name="d[kabupaten]" value="<?= $v('kabupaten') ?>" placeholder="Contoh: Cianjur"></label>
          <label class="full">Alamat / patokan lokasi *<input name="d[alamat]" value="<?= $v('alamat') ?>" placeholder="Nama jalan, desa, atau bangunan terdekat"></label>
          <label>Tanggal kejadian *<input name="d[tanggal]" value="<?= $v('tanggal') ?>" type="date"></label>
          <label>Waktu kejadian<input name="d[waktu]" value="<?= $v('waktu') ?>" type="time"></label>
          <label>Perkiraan kekuatan<select name="d[kekuatan]"><?= $opt(['Tidak diketahui','Ringan','Sedang','Kuat'], 'kekuatan', 'Tidak diketahui') ?></select></label>
          <label class="full">Deskripsi *<textarea name="d[deskripsi]" rows="4" placeholder="Ceritakan apa yang Anda lihat dan rasakan..."><?= $v('deskripsi') ?></textarea></label>
          <label class="upload full"><input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.mp4"><?= icon('plus') ?><b>Unggah foto atau video</b><span><?= !empty($draft['lampiran']) ? 'Terlampir: ' . e(basename($draft['lampiran'])) . ' (pilih berkas baru untuk mengganti)' : 'JPG, PNG, MP4 · maksimal 10 MB' ?></span></label>
        </div>

      <?php elseif ($step === 3): ?>
        <div class="field-grid">
          <label>Nama lengkap<input name="d[nama]" value="<?= $v('nama') ?>" placeholder="Nama orang terkait"></label>
          <label>Jenis kelamin<select name="d[gender]"><option value="">Pilih</option><?= $opt(['Perempuan','Laki-laki'], 'gender') ?></select></label>
          <label>Usia<input name="d[usia]" value="<?= $v('usia') ?>" type="number" min="0" max="120" placeholder="Tahun"></label>
          <label>Tanggal lahir<input name="d[lahir]" value="<?= $v('lahir') ?>" type="date"></label>
          <label class="full">Ciri fisik / pakaian terakhir<textarea name="d[ciri]" rows="3" placeholder="Tinggi, warna pakaian, tanda khusus..."><?= $v('ciri') ?></textarea></label>
          <label>Nama pelapor *<input name="d[pelapor]" value="<?= $v('pelapor') ?>" placeholder="Nama Anda"></label>
          <label>Nomor kontak *<input name="d[kontak]" value="<?= $v('kontak') ?>" placeholder="08xx xxxx xxxx"></label>
          <label>Hubungan<select name="d[hubungan]"><?= $opt(['Keluarga','Teman','Relawan','Lainnya'], 'hubungan', 'Keluarga') ?></select></label>
          <label>Kondisi<select name="d[kondisi]"><?= $opt(['Hilang','Luka','Mengungsi','Meninggal'], 'kondisi', 'Hilang') ?></select></label>
        </div>

      <?php else: ?>
        <div class="review">
          <div><span>Jenis laporan</span><b><?= e($type) ?></b><button type="submit" name="aksi" value="ke:1">Ubah</button></div>
          <div><span>Lokasi kejadian</span><b><?= e(implode(', ', array_filter([$d['alamat'] ?? '', $d['kabupaten'] ?? '', $d['provinsi'] ?? ''])) ?: 'Belum dilengkapi') ?></b><button type="submit" name="aksi" value="ke:2">Ubah</button></div>
          <div><span>Waktu</span><b><?= e(($d['tanggal'] ?? '') ?: 'Tanggal belum diisi') ?><?= !empty($d['waktu']) ? ' · ' . e($d['waktu']) . ' WIB' : '' ?></b></div>
          <?php if ($type === 'Orang hilang'): ?>
            <div><span>Orang yang dicari</span><b><?= e(($d['nama'] ?? '') ?: 'Belum dilengkapi') ?> · <?= !empty($d['usia']) ? e($d['usia']) . ' tahun' : 'Usia belum diisi' ?></b><button type="submit" name="aksi" value="ke:3">Ubah</button></div>
          <?php endif; ?>
          <div class="notice"><?= icon('shield') ?><p>Dengan mengirim laporan, Anda menyatakan informasi ini benar sejauh pengetahuan Anda. Data pribadi dilindungi dan hanya digunakan untuk penanganan bencana.</p></div>
        </div>
      <?php endif; ?>

      <div class="form-actions">
        <div>
          <?php if ($step > 1): ?><button type="submit" name="aksi" value="kembali" class="btn btn-ghost">← Kembali</button><?php endif; ?>
          <button type="submit" name="aksi" value="draf" class="btn btn-ghost">Simpan draf</button>
          <?php if (!empty($draft['draft_id'])): ?><button type="submit" name="aksi" value="hapus_draf" class="btn btn-ghost" onclick="return confirm('Hapus draf ini?')">Hapus draf</button><?php endif; ?>
        </div>
        <button type="submit" name="aksi" value="<?= $step === 4 ? 'kirim' : 'lanjut' ?>" class="btn btn-primary"><?= $step === 4 ? 'Kirim laporan' : 'Lanjutkan' ?> <?= icon('arrow') ?></button>
      </div>
    </form>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
