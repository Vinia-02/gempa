<?php
// HALAMAN DETAIL BERITA: mengambil nomor berita dari alamat URL (?id=1, 2, atau 3).
$pageTitle = 'Detail Berita';
$activePage = 'berita'; $id=(int)($_GET['id']??1); $items=[1=>['BMKG mutakhirkan peta sumber dan bahaya gempa Indonesia','Informasi peta bahaya gempa membantu masyarakat mengenali potensi risiko di wilayahnya.'],2=>['Kesiapsiagaan keluarga menjadi kunci mengurangi risiko','Keluarga dapat memulai kesiapsiagaan dengan mengenali jalur evakuasi, menyiapkan tas siaga, dan berlatih secara berkala.'],3=>['Pemulihan sekolah terdampak gempa memasuki tahap akhir','Pemulihan fasilitas pendidikan merupakan bagian penting dari upaya membangun kembali kehidupan masyarakat.']]; $item=$items[$id]??$items[1]; require __DIR__.'/includes/header.php';
?>
<!-- ISI DETAIL BERITA: judul dan ringkasan dipilih berdasarkan nomor berita. -->
<section class="content-page simple-page"><div class="eyebrow orange-text">KABAR TERBARU · SIAGA GEMPA</div><h1><?= htmlspecialchars($item[0]) ?></h1><p class="lead"><?= htmlspecialchars($item[1]) ?></p><a class="btn btn-light" href="berita.php">← Kembali ke berita</a></section>
<?php
// Memanggil footer bersama untuk menutup halaman.
require __DIR__.'/includes/footer.php';
?>
