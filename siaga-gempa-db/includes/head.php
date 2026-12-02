<?php
/** Variabel yang dipakai: $pageTitle */
$pageTitle = $pageTitle ?? 'Siaga Gempa';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> — Siaga Gempa</title>
  <meta name="description" content="Portal informasi dan pelaporan gempa untuk Indonesia yang lebih siap dan saling menjaga.">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#content">Lewati ke konten</a>
