<?php
/** Tampilan form masuk bersama (pengguna & admin). Variabel: $admin (bool), $loginError (string|null), $action */
?>
<main class="login-page <?= $admin ? 'admin-login' : '' ?>">
  <div class="login-art">
    <?= topo() ?>
    <a class="brand footer-brand" href="index.php"><?= brand_html() ?></a>
    <div>
      <span class="kicker light"><?= $admin ? 'PORTAL PENGELOLA' : 'RUANG PENGGUNA' ?></span>
      <h1><?= $admin ? 'Kelola informasi, jaga kepercayaan.' : 'Satu akun untuk<br><em>tetap siaga.</em>' ?></h1>
      <p><?= $admin ? 'Akses terbatas untuk petugas dan pengelola data terverifikasi.' : 'Pantau laporan, simpan checklist, dan lihat riwayat dukungan Anda.' ?></p>
    </div>
  </div>
  <form class="login-form" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <a class="login-back" href="index.php">← Kembali ke Beranda</a>
    <span class="kicker"><?= $admin ? 'MASUK ADMIN' : 'SELAMAT DATANG' ?></span>
    <h2>Masuk ke akun</h2>
    <p><?= $admin ? 'Gunakan kredensial petugas Anda.' : 'Gunakan akun yang sudah terdaftar.' ?></p>
    <?php if (!empty($loginError)): ?><div class="alert error"><?= icon('alert') ?><span><?= e($loginError) ?></span></div><?php endif; ?>
    <label>Email <?= $admin ? 'petugas' : 'atau nomor HP' ?><input name="email" value="<?= e(post('email')) ?>" placeholder="<?= $admin ? 'nama@instansi.go.id' : 'nama@email.com' ?>" required></label>
    <label>Kata sandi<input type="password" name="password" placeholder="••••••••" required></label>
    <?php if ($admin): ?><label>Kode verifikasi<input name="kode" placeholder="6 digit kode" required></label><?php endif; ?>
    <div class="form-between"><label><input type="checkbox" name="ingat"> Ingat saya</label><a href="#">Lupa kata sandi?</a></div>
    <button type="submit" class="btn btn-primary">Masuk <?= icon('arrow') ?></button>
    <div class="secure"><?= icon('shield') ?> Koneksi aman dan data Anda terlindungi.</div>
    <div class="login-hint">
      Akun demo (dari data awal database):<br>
      <?php if ($admin): ?>
        <b>andi.rahman@bnpb.go.id</b> · <b>admin123</b> · kode <b>123456</b>
      <?php else: ?>
        <b>dinda@email.com</b> · <b>siaga123</b>
      <?php endif; ?>
    </div>
  </form>
</main>
