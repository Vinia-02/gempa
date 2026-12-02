<?php
/**
 * KONEKSI DATABASE — menghubungkan kode PHP dengan MySQL/MariaDB lewat PDO.
 * Pengaturan host/user/password ada di includes/config.php.
 * Semua query memakai prepared statement.
 */

function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $c = require __DIR__ . '/config.php';
  try {
    $pdo = new PDO(
      "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4",
      $c['db_user'], $c['db_pass'],
      [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]
    );
    $pdo->exec("SET time_zone = '+07:00'");
  } catch (PDOException $e) {
    http_response_code(500);
    error_log('Koneksi database gagal: ' . $e->getMessage());
    echo '<!doctype html><meta charset="utf-8"><title>Database belum siap</title>'
       . '<body style="font-family:sans-serif;max-width:640px;margin:60px auto;line-height:1.6">'
       . '<h1>Database belum siap</h1>'
       . '<p>Siaga Gempa tidak bisa terhubung ke MySQL. Pastikan:</p><ol>'
       . '<li>MySQL/MariaDB sudah berjalan.</li>'
       . '<li>File <code>database/siaga_gempa.sql</code> sudah diimpor.</li>'
       . '<li>Kredensial di <code>includes/config.php</code> sudah benar.</li></ol></body>';
    exit;
  }
  return $pdo;
}

function db_all(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function db_row(string $sql, array $p = []): ?array { $s = db()->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r === false ? null : $r; }
function db_val(string $sql, array $p = []) { $s = db()->prepare($sql); $s->execute($p); $r = $s->fetchColumn(); return $r === false ? null : $r; }
function db_col(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_COLUMN); }
function db_exec(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }
function db_id(): int { return (int)db()->lastInsertId(); }
