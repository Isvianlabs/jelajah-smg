<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<section class="hero"><div class="wrap">
  <div>
    <span class="mata">Ibu kota Jawa Tengah, berdiri sejak 1547</span>
    <h1>Semarang itu banyak <em>pintunya.</em> Mulai dari mana?</h1>
    <p>Bangunan tua, lunpia hangat, kelenteng, pantai, sampai bukit. Cari tempatnya, susun rutenya, atau tanya Si Warak.</p>
    <form class="cari" action="<?= site_url('cari') ?>"><input name="q" aria-label="Cari tempat" placeholder="Cari lunpia, museum, hotel…" required><button class="btn">Cari</button></form>
    <div class="row"><button class="btn emas" data-tanya="Itinerary 2 hari">Susunkan itinerary 2 hari</button></div>
    <div class="angka"><div><b><?= $total['destinasi'] ?? 0 ?></b>destinasi</div><div><b><?= $total['kuliner'] ?? 0 ?></b>kuliner</div><div><b><?= $total['penginapan'] ?? 0 ?></b>penginapan</div><div><b><?= $total['event'] ?? 0 ?></b>event</div></div>
  </div>
  <div class="lengkung"><?php foreach ($sorot as $i): ?><a href="<?= site_url('detail/' . $i['id']) ?>"><?= gambar($i) ?><span><?= esc($i['nama']) ?></span></a><?php endforeach ?></div>
</div></section>
<div class="wrap">
  <div class="blok" style="padding-bottom:0"><div class="chips">
    <?php foreach (['Sejarah', 'Religi', 'Alam', 'Keluarga', 'Kota'] as $k): ?><a class="chip" href="<?= site_url('list/destinasi') . '?kategori=' . $k ?>">Wisata <?= strtolower($k) ?></a><?php endforeach ?>
    <a class="chip" href="<?= site_url('list/kuliner') . '?urut=murah' ?>">Makan hemat</a><a class="chip" href="<?= site_url('peta') ?>">Lihat peta</a></div></div>
  <section class="blok"><div class="judul"><h2>Wajib disinggahi</h2><a href="<?= site_url('list/destinasi') ?>">Semua destinasi</a></div><?= view('cards', ['items' => $destinasi]) ?></section>
  <section class="blok" style="padding-top:0"><div class="judul"><h2>Perut kosong?</h2><a href="<?= site_url('list/kuliner') ?>">Semua kuliner</a></div><?= view('cards', ['items' => $kuliner, 'kelas' => 'geser']) ?></section>
  <section class="blok" style="padding-top:0"><div class="judul"><h2>Agenda berikutnya</h2><a href="<?= site_url('list/event') ?>">Kalender event</a></div><?= view('event_daftar', ['items' => $event]) ?></section>
  <section class="panel"><h2>Sebelum jalan</h2><div class="form2">
    <div><h3>Datang</h3><p>Bandara Jenderal Ahmad Yani, Stasiun Tawang, atau Stasiun Poncol.</p></div>
    <div><h3>Keliling</h3><p>BRT Trans Semarang atau transportasi online. Kota Lama enak dijelajahi jalan kaki.</p></div>
    <div><h3>Cuaca</h3><p>Cenderung panas. Bawa topi dan air minum, plus payung saat musim hujan.</p></div></div></section>
</div>
<?= $this->endSection() ?>
