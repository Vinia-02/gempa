<?php
/**
 * Konfigurasi database. Ubah nilai di bawah, atau set variabel environment
 * DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS di server.
 */
return [
  'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
  'db_port' => getenv('DB_PORT') ?: '3306',
  'db_name' => getenv('DB_NAME') ?: 'siaga_gempa',
  'db_user' => getenv('DB_USER') ?: 'root',
  'db_pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
];
