<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><p><a href="<?= site_url('admin') ?>">← Admin</a></p><h1>Masukan pengunjung</h1>
<?php foreach ($pesan as $p): ?><div class="panel"><b><?= esc($p['nama']) ?></b> <span class="redup kecil"><?= esc($p['email']) ?> · <?= esc($p['dibuat']) ?></span><p><?= nl2br(esc($p['isi'])) ?></p></div><?php endforeach ?>
<?php if (! $pesan): ?><div class="panel">Belum ada masukan.</div><?php endif ?></main>
<?= $this->endSection() ?>
