<?php
require __DIR__ . '/includes/functions.php';
if (get('peran', 'pengguna') === 'admin') { unset($_SESSION['admin_id']); }
else { unset($_SESSION['user_id'], $_SESSION['draft'], $_SESSION['checklist']); }
session_regenerate_id(true);
redirect('index.php');
