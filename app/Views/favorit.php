<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><h1>Favorit saya</h1><?= view('cards', ['items' => $items]) ?>
<?php if (! $items): ?><div class="panel">Belum ada favorit. Ketuk ikon hati pada tempat yang kamu suka. <a class="btn sm" href="<?= site_url('list/destinasi') ?>">Mulai jelajah</a></div><?php endif ?></main>
<?= $this->endSection() ?>
