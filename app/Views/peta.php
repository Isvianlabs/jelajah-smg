<?php $judul = 'Peta wisata'; $pakaiPeta = true; ?>
<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok" style="padding-top:28px"><h1>Peta Semarang</h1><p class="redup">Ketuk titik untuk membuka tempatnya. Posisi titik adalah perkiraan.</p>
<div class="chips" style="margin-bottom:12px"><?php foreach (['' => 'Semua', 'destinasi' => 'Destinasi', 'kuliner' => 'Kuliner', 'penginapan' => 'Penginapan'] as $k => $t): ?><button class="chip <?= $k === '' ? 'on' : '' ?>" data-lapis="<?= $k ?>"><?= $t ?></button><?php endforeach ?><button class="chip" id="posisiku">📍 Terdekat dariku</button></div>
<div id="terdekat" class="chips" style="margin-bottom:10px"></div>
<div id="petaBesar" data-titik="<?= esc(json_encode(array_map(fn ($i) => ['id' => $i['id'], 'nama' => $i['nama'], 'jenis' => $i['jenis'], 'lat' => (float) $i['lat'], 'lng' => (float) $i['lng']], $items)), 'attr') ?>"></div>
</main>
<?= $this->endSection() ?>
