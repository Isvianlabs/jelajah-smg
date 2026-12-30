<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<?php [$h, $sub] = ['destinasi' => ['Mau jalan ke mana?', 'Bangunan bersejarah, tempat ibadah, alam, dan ruang kota.'], 'kuliner' => ['Cicipi Semarang', 'Lunpia, tahu gimbal, bandeng, dan kedai legendaris. Tanyakan status halal langsung ke tempatnya.'],
    'penginapan' => ['Menginap di mana?', 'Tarif adalah perkiraan "mulai dari" dan berubah menurut tanggal.'], 'event' => ['Kalender event', 'Bulan di bawah adalah perkiraan sampai jadwal resmi diumumkan.']][$jenis]; ?>
<div class="kepala"><div class="wrap"><h1><?= $h ?></h1><p><?= esc($sub) ?></p></div></div>
<main class="wrap">
<form class="panel saring">
  <div class="row"><input name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama" aria-label="Cari nama" style="flex:1 1 220px">
    <?php if ($areas): ?><select name="area" aria-label="Area"><option value="">Semua area</option><?php foreach ($areas as $a): ?><option <?= $area === $a ? 'selected' : '' ?>><?= esc($a) ?></option><?php endforeach ?></select><?php endif ?>
    <?php if ($jenis !== 'event'): ?><select name="urut" aria-label="Urutkan"><option value="">Rekomendasi</option><?php foreach (['az' => 'A sampai Z', 'murah' => 'Termurah', 'rating' => 'Rating tertinggi'] as $k => $v): ?><option value="<?= $k ?>" <?= $urut === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select><?php endif ?>
    <button class="btn">Terapkan</button></div>
  <div class="chips"><button class="chip <?= $kat === '' ? 'on' : '' ?>" name="kategori" value="">Semua (<?= $total ?>)</button>
    <?php foreach ($kategori as $k => $n): ?><button class="chip <?= $kat === $k ? 'on' : '' ?>" name="kategori" value="<?= esc($k, 'attr') ?>"><?= esc($k) ?> (<?= $n ?>)</button><?php endforeach ?></div>
</form>
<?= $jenis === 'event' ? view('event_daftar', ['items' => $items]) : view('cards', ['items' => $items]) ?>
<?php if (! $items): ?><div class="panel">Belum ada yang cocok. Coba kata, area, atau kategori lain.</div><?php endif ?>
</main>
<?= $this->endSection() ?>
