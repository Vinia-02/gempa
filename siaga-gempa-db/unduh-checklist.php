<?php
require __DIR__ . '/includes/functions.php';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="checklist-tas-siaga.pdf"');
echo checklist_pdf(checklist_checked());
