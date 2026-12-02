<?php
/** Menyimpan centang checklist tas siaga: ke database (pengguna login) atau sesi (tamu). */
require __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
if (!is_post()) { http_response_code(405); echo '{"ok":false}'; exit; }
$items = $_POST['items'] ?? [];
$n = checklist_save(is_array($items) ? $items : []);
echo json_encode(['ok' => true, 'count' => $n, 'total' => count(checklist_all())]);
