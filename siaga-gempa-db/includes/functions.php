<?php
date_default_timezone_set('Asia/Jakarta');
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/modal_helpers.php';

/* ---------- Helper umum ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function num($n): string { return number_format((float)$n, 0, ',', '.'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? $v : $d; }
function get(string $k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? $v : $d; }

/** Bangun query-string dari $_GET saat ini + perubahan. Nilai null = hapus. */
function qs(array $change = []): string {
  $q = array_merge($_GET, $change);
  foreach ($q as $k => $v) if ($v === null || $v === '') unset($q[$k]);
  return $q ? '?' . http_build_query($q) : '?';
}

function flash(string $key, $val = null) {
  if ($val !== null) { $_SESSION['_flash'][$key] = $val; return null; }
  $v = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $v;
}

/* ---------- CSRF: semua POST wajib membawa token ---------- */
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
if (is_post() && !hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
  http_response_code(419);
  exit('Sesi formulir kedaluwarsa atau file terlalu besar. Muat ulang halaman lalu coba lagi.');
}

/* ---------- Tanggal, waktu, uang ---------- */
const BLN_PENDEK = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const BLN_PANJANG = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

function tgl_pendek(?string $d): string {
  if (!$d) return '–'; $t = strtotime($d); return date('j', $t) . ' ' . BLN_PENDEK[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}
function tgl_panjang(?string $d): string {
  if (!$d) return '–'; $t = strtotime($d); return date('j', $t) . ' ' . BLN_PANJANG[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}
function tanggal_id(?int $ts = null): string {
  $ts ??= time();
  $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  return $hari[(int)date('w', $ts)] . ', ' . tgl_panjang(date('Y-m-d', $ts));
}
function waktu_lalu(?string $dt): string {
  if (!$dt) return '–';
  $s = time() - strtotime($dt);
  if ($s < 60) return 'baru saja';
  if ($s < 3600) return floor($s / 60) . ' menit lalu';
  if ($s < 86400) return floor($s / 3600) . ' jam lalu';
  if ($s < 86400 * 30) return floor($s / 86400) . ' hari lalu';
  return tgl_pendek($dt);
}
/** 1.280.000.000 -> "Rp 1,28 M" ; 742.000.000 -> "Rp 742 jt" */
function rp_singkat($n): string {
  $n = (float)$n;
  if ($n >= 1e12) { $v = $n / 1e12; $u = 'T'; }
  elseif ($n >= 1e9) { $v = $n / 1e9; $u = 'M'; }
  elseif ($n >= 1e6) { $v = $n / 1e6; $u = 'jt'; }
  else return 'Rp ' . num($n);
  return 'Rp ' . rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . ' ' . $u;
}

/** 1480000 -> "1,48 jt" ; 201800 -> "201,8 rb" */
function angka_singkat($n): string {
  $n = (float)$n;
  if ($n >= 1e6) return rtrim(rtrim(number_format($n / 1e6, 2, ',', '.'), '0'), ',') . ' jt';
  if ($n >= 1e3) return rtrim(rtrim(number_format($n / 1e3, 1, ',', '.'), '0'), ',') . ' rb';
  return num($n);
}

/** Kode berurutan: next_code('laporan','nomor','LPR-2026-',5) -> LPR-2026-00124 (hanya dipanggil dengan nama tabel/kolom internal) */
function next_code(string $table, string $col, string $prefix, int $pad): string {
  $len = strlen($prefix) + 1;
  $max = (int)db_val("SELECT COALESCE(MAX(CAST(SUBSTRING($col, $len) AS UNSIGNED)), 0) FROM $table WHERE $col LIKE ?", [$prefix . '%']);
  return $prefix . str_pad((string)($max + 1), $pad, '0', STR_PAD_LEFT);
}

/* ---------- Provinsi ---------- */
function provinsi_list(): array { static $c = null; return $c ??= db_all('SELECT id, nama FROM provinsi ORDER BY id'); }
function provinsi_names(): array { return array_column(provinsi_list(), 'nama'); }

/* ---------- Auth ---------- */
function user_logged(): bool { return current_user() !== null; }
function admin_logged(): bool { return current_admin() !== null; }
function user_id(): ?int { return current_user()['id'] ?? null; }

function current_user(): ?array {
  static $u = false;
  if ($u === false) {
    $u = isset($_SESSION['user_id']) ? db_row("SELECT * FROM pengguna WHERE id = ? AND peran = 'pengguna' AND aktif = 1", [$_SESSION['user_id']]) : null;
    if (!$u) unset($_SESSION['user_id']);
  }
  return $u;
}
function current_admin(): ?array {
  static $a = false;
  if ($a === false) {
    $a = isset($_SESSION['admin_id']) ? db_row("SELECT * FROM pengguna WHERE id = ? AND peran = 'admin' AND aktif = 1", [$_SESSION['admin_id']]) : null;
    if (!$a) unset($_SESSION['admin_id']);
  }
  return $a;
}

/** Percobaan login: maksimal 5 kali gagal per 5 menit per sesi. */
function login_blocked(): bool {
  $f = $_SESSION['login_fail'] ?? ['n' => 0, 't' => 0];
  if (time() - $f['t'] > 300) { $_SESSION['login_fail'] = ['n' => 0, 't' => time()]; return false; }
  return $f['n'] >= 5;
}
/** Kembalikan baris pengguna bila kredensial benar, selain itu null. */
function attempt_login(string $email, string $password, string $role, ?string $kode = null): ?array {
  if (login_blocked()) return null;
  $u = db_row('SELECT * FROM pengguna WHERE email = ? AND peran = ? AND aktif = 1', [strtolower(trim($email)), $role]);
  $ok = $u && password_verify($password, $u['password_hash']);
  if ($ok && $role === 'admin') $ok = $u['kode_verifikasi_hash'] && password_verify((string)$kode, $u['kode_verifikasi_hash']);
  if (!$ok) {
    $f = $_SESSION['login_fail'] ?? ['n' => 0, 't' => time()];
    $_SESSION['login_fail'] = ['n' => $f['n'] + 1, 't' => $f['t'] ?: time()];
    return null;
  }
  unset($_SESSION['login_fail']);
  db_exec('UPDATE pengguna SET login_terakhir = NOW() WHERE id = ?', [$u['id']]);
  return $u;
}
function admin_log(string $aksi, ?string $objek = null, ?int $objekId = null, ?string $catatan = null): void {
  $a = current_admin(); if (!$a) return;
  db_exec('INSERT INTO admin_log (admin_id, aksi, objek, objek_id, catatan) VALUES (?,?,?,?,?)', [$a['id'], $aksi, $objek, $objekId, $catatan]);
}

/* ---------- Checklist tas siaga ---------- */
function checklist_groups(): array {
  static $c = null;
  if ($c === null) { $c = []; foreach (db_all('SELECT grup, nama FROM checklist_item ORDER BY urut') as $r) $c[$r['grup']][] = $r['nama']; }
  return $c;
}
function checklist_all(): array { return array_merge([], ...array_values(checklist_groups())); }
/** Pengguna login: dari database. Tamu: dari sesi. */
function checklist_checked(): array {
  if ($uid = user_id()) return db_col('SELECT i.nama FROM pengguna_checklist c JOIN checklist_item i ON i.id = c.item_id WHERE c.pengguna_id = ?', [$uid]);
  return array_values(array_intersect(checklist_all(), $_SESSION['checklist'] ?? []));
}
function checklist_save(array $names): int {
  $names = array_values(array_intersect(checklist_all(), array_map('strval', $names)));
  $uid = user_id();
  if (!$uid) { $_SESSION['checklist'] = $names; return count($names); }
  $pdo = db(); $pdo->beginTransaction();
  try {
    db_exec('DELETE FROM pengguna_checklist WHERE pengguna_id = ?', [$uid]);
    foreach ($names as $n) db_exec('INSERT INTO pengguna_checklist (pengguna_id, item_id) SELECT ?, id FROM checklist_item WHERE nama = ?', [$uid, $n]);
    $pdo->commit();
  } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
  return count($names);
}

/* ---------- Ikon SVG ---------- */
function icon(string $name, int $size = 20): string {
  static $paths = [
    'wave'=>'<path d="M2 12h4l2-7 4 14 3-10 2 3h5" />',
    'arrow'=>'<path d="M5 12h14M13 6l6 6-6 6" />',
    'shield'=>'<path d="M12 3l8 4v5c0 5-3.4 8-8 9-4.6-1-8-4-8-9V7l8-4z" /><path d="M9 12l2 2 4-4" />',
    'map'=>'<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6zM9 3v15M15 6v15" />',
    'report'=>'<path d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h4" />',
    'phone'=>'<path d="M7 3l3 5-2 2c1.4 3 3 4.6 6 6l2-2 5 3-1 4c-9 1-17-7-17-16l4-2z" />',
    'heart'=>'<path d="M20 5c-2-2-5-2-8 1-3-3-6-3-8-1-3 3-1 8 8 15 9-7 11-12 8-15z" />',
    'news'=>'<path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5" />',
    'user'=>'<circle cx="12" cy="8" r="4" /><path d="M4 21c0-5 3-8 8-8s8 3 8 8" />',
    'menu'=>'<path d="M4 7h16M4 12h16M4 17h16" />',
    'close'=>'<path d="M5 5l14 14M19 5L5 19" />',
    'search'=>'<circle cx="11" cy="11" r="7" /><path d="M16 16l5 5" />',
    'download'=>'<path d="M12 3v12M7 10l5 5 5-5M4 21h16" />',
    'check'=>'<path d="M5 12l4 4L19 6" />',
    'chevron'=>'<path d="M9 6l6 6-6 6" />',
    'plus'=>'<path d="M12 5v14M5 12h14" />',
    'copy'=>'<rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3" />',
    'alert'=>'<path d="M12 3L2 21h20L12 3zM12 9v5M12 18v.01" />',
    'home'=>'<path d="M3 11l9-8 9 8v10H3zM9 21v-7h6v7" />',
    'people'=>'<circle cx="9" cy="8" r="3" /><circle cx="17" cy="9" r="2" /><path d="M3 20c0-5 2-8 6-8s6 3 6 8M15 13c4 0 6 2 6 6" />',
    'edit'=>'<path d="M4 20l4-1 11-11-3-3L5 16l-1 4zM14 7l3 3" />',
    'trash'=>'<path d="M4 7h16M9 7V4h6v3M7 7l1 14h8l1-14" />',
  ];
  $p = $paths[$name] ?? $paths['wave'];
  return '<svg class="icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
}

function topo(): string {
  $o = '<svg class="topo" viewBox="0 0 900 420" preserveAspectRatio="none" aria-hidden="true">';
  for ($i = 0; $i < 6; $i++) {
    $o .= '<path d="M'.(-80+$i*16).' '.(70+$i*45).' C120 '.(-10+$i*70).', 220 '.(160+$i*15).', 390 '.(90+$i*34).' S670 '.(10+$i*58).', 980 '.(110+$i*33).'" />';
  }
  return $o . '<path class="seismic" d="M0 285h180l18-20 15 42 22-80 22 110 18-62 15 10h610" /></svg>';
}

/** Hero halaman dalam */
function page_hero(string $eyebrow, string $titleHtml, string $text): string {
  return '<section class="page-hero">'.topo().'<div><span class="kicker light">'.e($eyebrow).'</span><h1>'.$titleHtml.'</h1><p>'.e($text).'</p></div></section>';
}

function brand_html(string $extraClass = ''): string {
  return '<span class="brand-mark">'.icon('wave').'</span><span>Siaga <i>Gempa</i></span>';
}

/* ---------- PDF checklist (tanpa library) ---------- */
function checklist_pdf(array $checked): string {
  $lines = ['CHECKLIST TAS SIAGA - SIAGA GEMPA', 'Dibuat: ' . tanggal_id(), ''];
  foreach (checklist_groups() as $group => $items) {
    $lines[] = strtoupper($group);
    foreach ($items as $it) $lines[] = (in_array($it, $checked, true) ? '[SIAP]' : '[    ]') . ' ' . $it;
    $lines[] = '';
  }
  $esc = fn($s) => str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], iconv('UTF-8','windows-1252//TRANSLIT//IGNORE',$s));
  $stream = 'BT /F1 12 Tf 50 790 Td 16 TL ';
  foreach ($lines as $i => $l) $stream .= ($i ? 'T* ' : '') . '(' . $esc($l) . ') Tj ';
  $stream .= 'ET';
  $objs = [
    "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
    "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
    "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >> endobj\n",
    "4 0 obj << /Length " . strlen($stream) . " >> stream\n$stream\nendstream endobj\n",
    "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >> endobj\n",
  ];
  $pdf = "%PDF-1.4\n"; $off = [];
  foreach ($objs as $o) { $off[] = strlen($pdf); $pdf .= $o; }
  $xref = strlen($pdf);
  $pdf .= "xref\n0 6\n0000000000 65535 f \n";
  foreach ($off as $o) $pdf .= str_pad((string)$o, 10, '0', STR_PAD_LEFT) . " 00000 n \n";
  return $pdf . "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
}

/** Awali sel yang berawalan =, @, + atau - dengan tanda kutip tunggal agar tidak dieksekusi Excel (nomor telepon tetap utuh). */
function csv_safe($v) {
  if (!is_string($v) || $v === '') return $v;
  if ($v[0] === '=' || $v[0] === '@') return "'" . $v;
  if (($v[0] === '+' || $v[0] === '-') && !preg_match('/^[+\-]?[\d\s()\-]+$/', $v)) return "'" . $v;
  return $v;
}

/** Kirim file unduhan (CSV dengan BOM agar terbuka rapi di Excel) */
function send_csv(string $filename, array $rows): never {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="' . $filename . '"');
  echo "\xEF\xBB\xBF";
  $out = fopen('php://output', 'w');
  foreach ($rows as $r) fputcsv($out, array_map('csv_safe', $r), ',', '"', '\\');
  fclose($out); exit;
}
