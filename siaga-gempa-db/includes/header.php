<?php
/** Variabel yang dipakai: $activePage (id halaman aktif) */
$activePage = $activePage ?? '';
$nav = [
  'beranda' => ['index.php', 'Beranda'],
  'edukasi' => ['edukasi.php', 'Edukasi'],
  'data'    => ['data.php', 'Data Bencana'],
  'orang'   => ['orang.php', 'Orang Hilang'],
  'lapor'   => ['lapor.php', 'Lapor'],
  'kontak'  => ['kontak.php', 'Kontak Darurat'],
  'donasi'  => ['donasi.php', 'Donasi'],
  'berita'  => ['berita.php', 'Berita'],
];
$logged = user_logged();
?>
<header class="site-header">
  <div class="nav-wrap">
    <a class="brand" href="index.php"><?= brand_html() ?></a>
    <nav id="main-nav" aria-label="Navigasi utama">
      <?php foreach ($nav as $id => [$href, $label]): ?>
        <a href="<?= $href ?>" class="<?= $activePage === $id ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-actions">
      <div class="login-wrap">
        <button type="button" class="btn btn-ghost" data-toggle="login-menu" aria-expanded="false">
          <?= $logged ? 'Akun Saya' : 'Masuk' ?> <span class="down"><?= icon('chevron', 15) ?></span>
        </button>
        <div class="login-menu" id="login-menu" hidden>
          <a href="pengguna.php"><?= icon('user') ?> <?= $logged ? 'Dashboard Pengguna' : 'Masuk sebagai Pengguna' ?></a>
          <a href="admin.php"><?= icon('shield') ?> Masuk sebagai Admin</a>
          <?php if ($logged): ?><a href="logout.php?peran=pengguna"><?= icon('arrow') ?> Keluar dari akun</a><?php endif; ?>
        </div>
      </div>
      <a class="btn btn-primary" href="lapor.php"><?= icon('report') ?> Lapor Sekarang</a>
    </div>
    <button type="button" class="hamburger" data-toggle-nav aria-label="Buka menu"><?= icon('menu', 24) ?></button>
  </div>
</header>
<div id="content">
