<?php $judul = $i['nama']; $deskripsi = $i['deskripsi']; $pakaiPeta = (bool) $i['lat']; $on = in_array((int) $i['id'], \App\Libraries\Katalog::favoritIds(), true); ?>
<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap" style="padding-top:20px">
<p class="kecil redup"><a href="<?= site_url('list/' . $i['jenis']) ?>">← <?= ucfirst($i['jenis']) ?></a></p>
<div class="sampul"><?= gambar($i) ?></div>
<?php if (count($galeri) > 1): ?><div class="galeri"><?php foreach ($galeri as $g): ?><a href="<?= base_url('uploads/' . $g['foto']) ?>"><img loading="lazy" alt="Foto <?= esc($i['nama'], 'attr') ?>" src="<?= base_url('uploads/' . $g['foto']) ?>"></a><?php endforeach ?></div><?php endif ?>
<?php if ($k = array_filter($galeri, fn ($g) => $g['foto'] === $i['foto'] && $g['kredit'])): $k = current($k); ?><p class="kecil redup">Foto: <?= esc($k['kredit']) ?> <?= esc($k['lisensi'] ? "({$k['lisensi']})" : '') ?></p><?php elseif (! $i['foto']): ?><p class="kecil redup">Ilustrasi, foto belum tersedia.</p><?php endif ?>
<div class="row" style="justify-content:space-between;margin-top:18px">
  <div><span class="tag"><?= esc($i['kategori']) ?></span><?php if ($i['rating']): ?> <span class="bintang">★ <?= number_format((float) $i['rating'], 1, ',', '.') ?></span> <span class="redup kecil">(<?= $i['jml_ulasan'] ?> ulasan)</span><?php endif ?><h1 style="margin:8px 0 0"><?= esc($i['nama']) ?></h1></div>
  <div class="row">
    <a class="btn" href="<?= esc(rute_url($i), 'attr') ?>" target="_blank" rel="noopener">Petunjuk arah</a>
    <form class="f-cinta" method="post" action="<?= site_url('favorit/' . $i['id']) ?>"><?= csrf_field() ?><button class="ikon cinta <?= $on ? 'on' : '' ?>" style="position:static;border:1px solid var(--garis)" aria-pressed="<?= $on ? 'true' : 'false' ?>" aria-label="Favorit"><svg class="i" viewBox="0 0 24 24"><path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/></svg></button></form>
    <button class="btn alt" data-tanya="<?= esc('Ceritakan tentang ' . $i['nama'], 'attr') ?>">Tanya Si Warak</button>
    <?php if ($i['jenis'] === 'event' && $i['tanggal_mulai']): ?><a class="btn alt" href="<?= site_url('event/' . $i['id'] . '/ics') ?>">Simpan ke kalender (perkiraan)</a><?php endif ?>
  </div></div>
<div class="dua"><div>
  <p style="font-size:1.08rem"><?= nl2br(esc($i['deskripsi'] ?: 'Deskripsi belum tersedia.')) ?></p>
  <?php foreach (['sejarah' => 'Sekilas sejarah', 'fakta' => 'Tahukah kamu?', 'tips' => 'Tips berkunjung'] as $k => $t): if ($i[$k]): ?><div class="panel"><h3><?= $t ?></h3><?= esc($i[$k]) ?></div><?php endif; endforeach ?>
  <?php if ($i['lat']): ?><h2>Lokasi</h2><div id="petaKecil" data-titik="<?= esc(json_encode([['id' => $i['id'], 'nama' => $i['nama'], 'jenis' => $i['jenis'], 'lat' => (float) $i['lat'], 'lng' => (float) $i['lng']]]), 'attr') ?>"></div><p class="kecil redup">Titik peta adalah perkiraan. Gunakan “Petunjuk arah” untuk navigasi.</p><?php endif ?>
  <section id="ulasan" class="blok"><h2>Ulasan pengunjung</h2>
    <?php if (session('uid')): ?><form method="post" action="<?= site_url('ulasan/' . $i['id']) ?>" class="panel"><?= csrf_field() ?>
      <label class="field">Nilaimu<select name="rating" required><option value="">Pilih bintang</option><?php for ($n = 5; $n > 0; $n--): ?><option value="<?= $n ?>"><?= str_repeat('★', $n) ?></option><?php endfor ?></select></label>
      <label class="field">Cerita singkat<textarea name="komentar" rows="3" maxlength="600"></textarea></label><button class="btn">Kirim ulasan</button></form>
    <?php else: ?><p><a class="btn alt" href="<?= site_url('login') ?>">Masuk untuk memberi ulasan</a></p><?php endif ?>
    <?php foreach ($ulasan as $u): ?><div class="ulas"><b><?= esc($u['nama']) ?></b> <span class="bintang"><?= str_repeat('★', (int) $u['rating']) ?></span><div><?= esc($u['komentar']) ?></div>
      <?php if (session('role') === 'admin'): ?><form method="post" action="<?= site_url('admin/hapusulasan') ?>" data-konfirmasi="Hapus ulasan ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn alt sm">Hapus</button></form><?php endif ?></div><?php endforeach ?>
    <?php if (! $ulasan): ?><p class="redup">Belum ada ulasan. Jadilah yang pertama.</p><?php endif ?></section>
</div>
<aside><div class="panel"><dl class="info">
  <?php foreach (['alamat' => 'Alamat', 'waktu' => $i['jenis'] === 'event' ? 'Perkiraan waktu' : 'Jam', 'harga' => 'Harga', 'telepon' => 'Telepon', 'fasilitas' => 'Fasilitas'] as $k => $t): if ($i[$k]): ?><dt><?= $t ?></dt><dd><?= $k === 'telepon' ? '<a href="tel:' . preg_replace('/[^+\d]/', '', $i[$k]) . '">' . esc($i[$k]) . '</a>' : esc($i[$k]) ?></dd><?php endif; endforeach ?>
  <?php if ($i['website'] && preg_match('#^https?://#', $i['website'])): ?><dt>Situs resmi</dt><dd><a href="<?= esc($i['website'], 'attr') ?>" target="_blank" rel="noopener">Buka situs ↗</a></dd><?php endif ?>
  </dl><p class="kecil redup">Informasi bisa berubah, cek ulang sebelum berangkat.<?php if ($i['sumber'] && preg_match('#^https?://#', $i['sumber'])): ?> <a href="<?= esc($i['sumber'], 'attr') ?>" target="_blank" rel="noopener"><u>Sumber data</u></a><?php endif ?></p></div>
  <div class="panel"><?php if ($rencana): ?><form method="post" action="<?= site_url('rencana/tambah') ?>"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= $i['id'] ?>">
    <label class="field">Rencana<select name="rencana_id"><?php foreach ($rencana as $r): ?><option value="<?= $r['id'] ?>"><?= esc($r['judul']) ?></option><?php endforeach ?></select></label>
    <label class="field">Hari ke<input type="number" name="hari" value="1" min="1" max="14"></label><button class="btn">Tambah ke rencana</button></form>
  <?php else: ?><a class="btn alt" href="<?= site_url('rencana') ?>">Buat rencana perjalanan</a><?php endif ?></div>
</aside></div>
<?php if ($dekat): ?><section class="blok"><div class="judul"><h2>Di sekitar sini</h2></div><?= view('cards', ['items' => $dekat]) ?><p class="kecil redup">Jarak garis lurus, perkiraan.</p></section><?php endif ?>
</main>
<?= $this->endSection() ?>
