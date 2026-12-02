<?php
/**
 * CRUD generik + impor/ekspor CSV untuk panel admin.
 * Satu definisi per bagian (tabel, kolom, validasi) dipakai untuk: form tambah/ubah,
 * ekspor CSV, template CSV, dan impor CSV dari perangkat.
 */

function crud_sections(): array {
  $F = fn(string $name, string $label, string $type = 'text', array $o = []) => array_merge(['name' => $name, 'label' => $label, 'type' => $type, 'req' => false], $o);
  $bool = ['opts' => ['1' => 'Ya', '0' => 'Tidak']];
  return [
    'database' => [
      'title' => 'Database Bencana', 'table' => 'gempa', 'code' => ['kode', 'KB-', 4], 'unique' => ['lokasi', 'tanggal'], 'import' => true,
      'after' => fn(array $r) => $r + ['kerugian_label' => !empty($r['kerugian_rp']) ? rp_singkat($r['kerugian_rp']) : null],
      'fields' => [
        $F('lokasi', 'Nama / lokasi', 'text', ['req' => true]),
        $F('provinsi_id', 'Provinsi', 'prov', ['req' => true]),
        $F('tanggal', 'Tanggal', 'date', ['req' => true]),
        $F('magnitudo', 'Magnitudo (0–9,9)', 'decimal', ['req' => true]),
        $F('kedalaman_km', 'Kedalaman (km)', 'int', ['default' => 10]),
        $F('korban_jiwa', 'Korban jiwa', 'int', ['default' => 0]),
        $F('luka', 'Luka-luka', 'int', ['default' => 0]),
        $F('hilang', 'Hilang', 'int', ['default' => 0]),
        $F('pengungsi', 'Pengungsi', 'int', ['default' => 0]),
        $F('kerugian_rp', 'Estimasi kerugian (Rp)', 'int'),
        $F('sumber', 'Sumber', 'select', ['req' => true, 'opts' => ['BMKG', 'BNPB', 'DIBI', 'SiTaBa', 'Admin'], 'default' => 'Admin']),
      ],
      'contoh' => ['Cianjur', 'Jawa Barat', '2022-11-21', '5.6', '10', '602', '7593', '5', '114683', '4000000000000', 'BNPB'],
    ],
    'terkini' => [
      'title' => 'Gempa Terkini', 'table' => 'gempa_terkini', 'import' => false,
      'fields' => [
        $F('magnitudo', 'Magnitudo (0–9,9)', 'decimal', ['req' => true]),
        $F('lokasi', 'Lokasi', 'text', ['req' => true, 'full' => true]),
        $F('kedalaman_km', 'Kedalaman (km)', 'int', ['req' => true]),
        $F('waktu', 'Waktu kejadian', 'datetime', ['req' => true]),
        $F('potensi_tsunami', 'Potensi tsunami', 'bool', $bool + ['default' => 0]),
        $F('sumber', 'Sumber', 'text', ['default' => 'BMKG']),
      ],
    ],
    'orang' => [
      'title' => 'Orang Hilang & Korban', 'table' => 'orang', 'code' => ['kode', 'SG-', 4], 'unique' => ['nama', 'tanggal', 'lokasi_terakhir'], 'import' => true,
      'fields' => [
        $F('nama', 'Nama lengkap', 'text', ['req' => true]),
        $F('usia', 'Usia', 'int', ['max' => 120]),
        $F('gender', 'Jenis kelamin', 'select', ['req' => true, 'opts' => ['Perempuan', 'Laki-laki']]),
        $F('lokasi_terakhir', 'Lokasi terakhir', 'text', ['req' => true]),
        $F('provinsi_id', 'Provinsi', 'prov'),
        $F('tanggal', 'Tanggal', 'date', ['req' => true]),
        $F('status', 'Status', 'select', ['req' => true, 'opts' => ['Dicari', 'Ditemukan', 'Dikonfirmasi korban'], 'default' => 'Dicari']),
        $F('ciri_fisik', 'Ciri fisik', 'textarea', ['full' => true]),
        $F('kontak_posko', 'Kontak posko', 'text'),
      ],
      'contoh' => ['Rahmawati', '34', 'Perempuan', 'Cugenang, Cianjur', 'Jawa Barat', '2022-11-21', 'Dicari', 'Tinggi sedang, rambut hitam', 'BNPB 117'],
    ],
    'pengungsi' => [
      'title' => 'Pengungsi & Posko', 'table' => 'posko', 'unique' => ['nama', 'lokasi'], 'import' => true,
      'fields' => [
        $F('nama', 'Nama posko', 'text', ['req' => true]),
        $F('lokasi', 'Lokasi', 'text', ['req' => true]),
        $F('provinsi_id', 'Provinsi', 'prov'),
        $F('jumlah_pengungsi', 'Jumlah pengungsi', 'int', ['default' => 0]),
        $F('kapasitas_persen', 'Kapasitas terisi (%)', 'int', ['default' => 0, 'max' => 100]),
        $F('kebutuhan_mendesak', 'Kebutuhan mendesak', 'text'),
      ],
      'contoh' => ['Posko Utama Cugenang', 'Cianjur, Jawa Barat', 'Jawa Barat', '842', '84', 'Obat & selimut'],
    ],
    'kampanye' => [
      'title' => 'Kampanye Donasi', 'table' => 'kampanye', 'unique' => ['judul'], 'import' => true,
      'fields' => [
        $F('judul', 'Judul kampanye', 'text', ['req' => true, 'full' => true]),
        $F('lokasi', 'Lokasi', 'text', ['req' => true]),
        $F('provinsi_id', 'Provinsi', 'prov'),
        $F('target_dana', 'Target dana (Rp)', 'int', ['req' => true]),
        $F('dana_awal', 'Dana awal / di luar sistem (Rp)', 'int', ['default' => 0]),
        $F('batas_akhir', 'Batas akhir', 'date', ['req' => true]),
        $F('terverifikasi', 'Terverifikasi', 'bool', $bool + ['default' => 1]),
        $F('aktif', 'Tampil di halaman donasi', 'bool', $bool + ['default' => 1]),
      ],
      'contoh' => ['Dapur Umum untuk Pengungsi', 'Cianjur, Jawa Barat', 'Jawa Barat', '500000000', '0', '2026-12-31', '1', '1'],
    ],
    'dana' => [
      'title' => 'Penggunaan Dana', 'table' => 'penggunaan_dana', 'unique' => ['periode', 'kategori'], 'import' => true,
      'fields' => [
        $F('periode', 'Periode (tahun)', 'int', ['req' => true]),
        $F('kategori', 'Kategori', 'text', ['req' => true]),
        $F('keterangan', 'Keterangan', 'text', ['full' => true]),
        $F('jumlah_rp', 'Jumlah (Rp)', 'int', ['req' => true]),
        $F('persen', 'Persentase (%)', 'int', ['req' => true, 'max' => 100]),
        $F('urut', 'Urutan tampil', 'int', ['default' => 0]),
      ],
      'contoh' => ['2026', 'Bantuan langsung', 'Hunian, pangan, air bersih, dan kebutuhan medis', '2071525000', '86', '0'],
    ],
    'berita' => [
      'title' => 'Berita', 'table' => 'berita', 'unique' => ['judul', 'tanggal'], 'import' => true,
      'fields' => [
        $F('judul', 'Judul', 'text', ['req' => true, 'full' => true]),
        $F('sumber', 'Sumber', 'text', ['req' => true]),
        $F('kategori', 'Kategori', 'text', ['req' => true]),
        $F('tanggal', 'Tanggal', 'date', ['req' => true]),
        $F('url', 'Tautan berita', 'text', ['full' => true]),
        $F('terbit', 'Diterbitkan', 'bool', $bool + ['default' => 1]),
      ],
      'contoh' => ['Contoh judul berita', 'BMKG', 'Edukasi', '2026-02-20', 'https://www.bmkg.go.id', '1'],
    ],
    'kontak' => [
      'title' => 'Kontak Darurat', 'table' => 'kontak_darurat', 'unique' => ['nama', 'nomor'], 'import' => true,
      'fields' => [
        $F('nama', 'Nama lembaga', 'text', ['req' => true, 'full' => true]),
        $F('wilayah', 'Wilayah', 'text', ['req' => true, 'default' => 'Nasional']),
        $F('nomor', 'Nomor telepon', 'text', ['req' => true]),
        $F('keterangan', 'Keterangan', 'text', ['full' => true]),
        $F('utama', 'Tampil di nomor penting', 'bool', $bool + ['default' => 0]),
        $F('urut', 'Urutan tampil', 'int', ['default' => 0]),
      ],
      'contoh' => ['BPBD Jawa Tengah', 'Jawa Tengah', '(024) 355-4900', 'Pusat krisis daerah', '0', '10'],
    ],
    'checklist' => [
      'title' => 'Checklist Tas Siaga', 'table' => 'checklist_item', 'unique' => ['nama'], 'import' => true,
      'fields' => [
        $F('grup', 'Kelompok', 'text', ['req' => true]),
        $F('nama', 'Nama barang', 'text', ['req' => true]),
        $F('urut', 'Urutan tampil', 'int', ['default' => 0]),
      ],
      'contoh' => ['Peralatan', 'Tali dan terpal', '99'],
    ],
    'pengguna' => [
      'title' => 'Pengguna', 'table' => 'pengguna', 'import' => false, 'insert_extra' => ['peran' => 'pengguna'],
      'fields' => [
        $F('nama', 'Nama lengkap', 'text', ['req' => true]),
        $F('email', 'Email', 'email', ['req' => true]),
        $F('password', 'Kata sandi (min. 8 karakter)', 'password', ['req' => true]),
        $F('hp', 'Nomor HP', 'text'),
        $F('aktif', 'Akun aktif', 'bool', $bool + ['default' => 1]),
      ],
    ],
  ];
}

/* ---------- Normalisasi & validasi ---------- */

/** @return string|null|false  ISO date, null bila kosong, false bila tidak valid */
function crud_date(string $raw) {
  $raw = trim($raw); if ($raw === '') return null;
  if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$#', $raw, $m)) { $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3]; }
  elseif (preg_match('#^(\d{4})[/\-](\d{1,2})[/\-](\d{1,2})$#', $raw, $m)) { $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3]; }
  else return false;
  return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : false;
}

/** Validasi isian ($src: nama_kolom => teks mentah). Mengembalikan array nilai siap simpan, atau string pesan galat. */
function crud_collect(array $cfg, array $src, bool $isNew, array $provOpts) {
  $out = [];
  $provByName = array_flip(array_map('mb_strtolower', $provOpts));
  foreach ($cfg['fields'] as $f) {
    $name = $f['name']; $label = $f['label']; $type = $f['type']; $raw = trim((string)($src[$name] ?? ''));

    if ($type === 'password') {
      if ($raw === '') { if ($isNew) return "$label wajib diisi."; continue; }
      if (strlen($raw) < 8) return 'Kata sandi minimal 8 karakter.';
      $out['password_hash'] = password_hash($raw, PASSWORD_DEFAULT); continue;
    }
    if ($type === 'bool') {
      $l = mb_strtolower($raw);
      if ($l === '') { $out[$name] = (int)($f['default'] ?? 0); continue; }
      if (in_array($l, ['1', 'ya', 'y', 'yes', 'true', 'on', 'aktif', 'terbit', 'tampil'], true)) { $out[$name] = 1; continue; }
      if (in_array($l, ['0', 'tidak', 't', 'n', 'no', 'false', 'off', 'nonaktif', 'draf'], true)) { $out[$name] = 0; continue; }
      return "$label harus berisi Ya atau Tidak.";
    }
    if ($raw === '') {
      if (($f['default'] ?? null) !== null) { $out[$name] = $f['default']; continue; }
      if ($f['req']) return "$label wajib diisi.";
      $out[$name] = null; continue;
    }

    switch ($type) {
      case 'int':
        $c = str_replace(' ', '', $raw);
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $c)) $c = str_replace('.', '', $c);   // 167.000 -> 167000
        if (!ctype_digit($c) || strlen($c) > 15) return "$label harus berupa angka bulat.";
        if (isset($f['max']) && (int)$c > $f['max']) return "$label maksimal {$f['max']}.";
        $out[$name] = (int)$c; break;
      case 'decimal':
        $c = str_replace(',', '.', $raw);
        if (!is_numeric($c) || $c < 0 || $c > 9.9) return "$label harus berupa angka 0–9,9.";
        $out[$name] = round((float)$c, 1); break;
      case 'date':
        $d = crud_date($raw); if ($d === false) return "$label tidak valid (format YYYY-MM-DD).";
        $out[$name] = $d; break;
      case 'datetime':
        $t = str_replace('T', ' ', $raw);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})(:\d{2})?$/', $t, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || (int)$m[4] > 23 || (int)$m[5] > 59) return "$label tidak valid (format YYYY-MM-DD HH:MM).";
        $out[$name] = "$m[1]-$m[2]-$m[3] $m[4]:$m[5]:00"; break;
      case 'prov':
        if (ctype_digit($raw) && isset($provOpts[(int)$raw])) { $out[$name] = (int)$raw; break; }
        if (isset($provByName[mb_strtolower($raw)])) { $out[$name] = (int)$provByName[mb_strtolower($raw)]; break; }
        return "$label \"$raw\" tidak dikenali.";
      case 'select':
        $hit = null; foreach ($f['opts'] as $o) if (mb_strtolower($o) === mb_strtolower($raw)) $hit = $o;
        if ($hit === null) return "$label harus salah satu dari: " . implode(', ', $f['opts']) . '.';
        $out[$name] = $hit; break;
      case 'email':
        if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) return 'Email tidak valid.';
        $out[$name] = mb_strtolower($raw); break;
      default:
        $out[$name] = $raw;
    }
  }
  return $out;
}

function crud_duplicate(array $cfg, array $res): bool {
  $u = $cfg['unique'] ?? []; if (!$u) return false;
  $w = []; $p = [];
  foreach ($u as $c) { if (($res[$c] ?? null) === null) $w[] = "$c IS NULL"; else { $w[] = "$c = ?"; $p[] = $res[$c]; } }
  return (bool)db_val("SELECT id FROM {$cfg['table']} WHERE " . implode(' AND ', $w) . ' LIMIT 1', $p);
}

function crud_insert(array $cfg, array $res): int {
  if (isset($cfg['code'])) $res[$cfg['code'][0]] = next_code($cfg['table'], $cfg['code'][0], $cfg['code'][1], $cfg['code'][2]);
  if (isset($cfg['after'])) $res = ($cfg['after'])($res);
  if (isset($cfg['insert_extra'])) $res = array_merge($res, $cfg['insert_extra']);
  $cols = array_keys($res);
  db_exec("INSERT INTO {$cfg['table']} (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', array_values($res));
  return db_id();
}

function crud_update(array $cfg, int $id, array $res): void {
  if (isset($cfg['after'])) $res = ($cfg['after'])($res);
  $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($res)));
  db_exec("UPDATE {$cfg['table']} SET $set WHERE id = ?", array_merge(array_values($res), [$id]));
}

/* ---------- CSV: kolom, template, ekspor, impor ---------- */

/** Nama kolom CSV: sama dengan nama field, kecuali provinsi_id -> provinsi (nama provinsi). */
function crud_headers(array $cfg): array {
  $h = [];
  foreach ($cfg['fields'] as $f) { if ($f['type'] === 'password') continue; $h[] = $f['type'] === 'prov' ? preg_replace('/_id$/', '', $f['name']) : $f['name']; }
  return $h;
}

function crud_csv_template(array $cfg, string $slug): never {
  send_csv("templat-$slug.csv", [crud_headers($cfg), $cfg['contoh'] ?? []]);
}

function crud_csv_export(array $cfg, string $slug): never {
  $hasProv = in_array('provinsi_id', array_column($cfg['fields'], 'name'), true);
  $sql = $hasProv
    ? "SELECT t.*, p.nama AS provinsi FROM {$cfg['table']} t LEFT JOIN provinsi p ON p.id = t.provinsi_id ORDER BY t.id"
    : "SELECT * FROM {$cfg['table']} ORDER BY id";
  $out = [crud_headers($cfg)];
  foreach (db_all($sql) as $r) {
    $line = [];
    foreach ($cfg['fields'] as $f) {
      if ($f['type'] === 'password') continue;
      $line[] = $f['type'] === 'prov' ? ($r['provinsi'] ?? '') : ($r[$f['name']] ?? '');
    }
    $out[] = $line;
  }
  admin_log('ekspor', $cfg['table']);
  send_csv("$slug-" . date('Ymd') . '.csv', $out);
}

/**
 * Impor CSV. Baris valid disimpan, baris duplikat dilewati, baris bermasalah dilaporkan dengan nomor barisnya.
 * @return array{ok:int,dup:int,fail:int,errors:string[],fatal:?string}
 */
function crud_import(array $cfg, string $path, array $provOpts): array {
  $res = ['ok' => 0, 'dup' => 0, 'fail' => 0, 'errors' => [], 'fatal' => null];
  $raw = @file_get_contents($path);
  if ($raw === false || trim($raw) === '') { $res['fatal'] = 'File kosong atau tidak bisa dibaca.'; return $res; }
  $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
  if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');

  $first = strtok($raw, "\n") ?: '';
  $c = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
  arsort($c); $delim = array_key_first($c);

  $fh = fopen('php://temp', 'r+'); fwrite($fh, $raw); rewind($fh);
  $header = fgetcsv($fh, 0, $delim, '"', '\\');
  if (!$header) { $res['fatal'] = 'Baris judul kolom tidak ditemukan.'; return $res; }

  // peta: indeks kolom CSV -> nama field
  $alias = []; foreach ($cfg['fields'] as $f) {
    if ($f['type'] === 'password') continue;
    $alias[$f['name']] = $f['name'];
    if ($f['type'] === 'prov') $alias[preg_replace('/_id$/', '', $f['name'])] = $f['name'];
  }
  $map = []; foreach ($header as $i => $h) {
    $k = str_replace([' ', '-'], '_', mb_strtolower(trim((string)$h)));
    if (isset($alias[$k])) $map[$i] = $alias[$k];
  }
  $missing = [];
  foreach ($cfg['fields'] as $f)
    if ($f['req'] && ($f['default'] ?? null) === null && $f['type'] !== 'password' && !in_array($f['name'], $map, true))
      $missing[] = $f['type'] === 'prov' ? preg_replace('/_id$/', '', $f['name']) : $f['name'];
  if ($missing) { $res['fatal'] = 'Kolom wajib tidak ada di file: ' . implode(', ', $missing) . '. Unduh templat untuk melihat format yang benar.'; return $res; }

  $pdo = db(); $pdo->beginTransaction(); $line = 1; $n = 0;
  try {
    while (($row = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
      $line++;
      if ($row === [null] || trim(implode('', $row)) === '') continue;
      if (++$n > 5000) { $res['errors'][] = 'Impor dibatasi 5.000 baris; sisanya diabaikan.'; break; }
      $src = []; foreach ($map as $i => $field) $src[$field] = $row[$i] ?? '';
      $v = crud_collect($cfg, $src, true, $provOpts);
      if (is_string($v)) { $res['fail']++; if (count($res['errors']) < 20) $res['errors'][] = "Baris $line: $v"; continue; }
      if (crud_duplicate($cfg, $v)) { $res['dup']++; continue; }
      try { crud_insert($cfg, $v); $res['ok']++; }
      catch (PDOException $e) { $res['fail']++; if (count($res['errors']) < 20) $res['errors'][] = "Baris $line: data gagal disimpan (nilai terlalu panjang atau tidak valid)."; }
    }
    $pdo->commit();
  } catch (Throwable $e) { $pdo->rollBack(); $res['fatal'] = 'Impor dibatalkan karena terjadi kesalahan: ' . $e->getMessage(); $res['ok'] = 0; }
  fclose($fh);
  return $res;
}

/** Validasi berkas unggahan CSV dari perangkat. Mengembalikan pesan galat atau null bila aman. */
function csv_upload_error(?array $f): ?string {
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Pilih berkas CSV terlebih dahulu.';
  if ($f['error'] !== UPLOAD_ERR_OK) return 'Berkas gagal diunggah (kemungkinan lebih besar dari batas server).';
  if ($f['size'] > 5 * 1024 * 1024) return 'Ukuran berkas melebihi 5 MB.';
  if (!in_array(strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true)) return 'Berkas harus berekstensi .csv.';
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if (!in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel', 'inode/x-empty'], true)) return 'Isi berkas bukan teks CSV.';
  return null;
}
