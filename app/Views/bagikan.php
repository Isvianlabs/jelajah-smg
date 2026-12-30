<?php $judul = $r['judul']; ?>
<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><h1><?= esc($r['judul']) ?></h1><p class="redup">Rencana perjalanan yang dibagikan.</p>
<?php if (! empty($r['rincian'])): ?><?= view('rincian', ['d' => json_decode($r['rincian'], true)]) ?><?php endif ?>
<?php foreach ($hari as $n => $daftar): ?><div class="hari"><h3>Hari <?= $n ?></h3><?php foreach ($daftar as $x): ?><div class="stop"><a href="<?= site_url('detail/' . $x['id']) ?>"><span class="mini"><?= gambar($x) ?></span><?= esc($x['nama']) ?></a></div><?php endforeach ?></div><?php endforeach ?></main>
<?= $this->endSection() ?>
