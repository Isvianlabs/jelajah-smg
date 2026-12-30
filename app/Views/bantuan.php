<?php $judul = 'Bantuan dan kontak'; ?>
<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><h1>Bantuan dan kontak</h1>
<div class="panel"><?php foreach ($faq as $f): ?><details class="faq"><summary><?= esc($f['pertanyaan']) ?></summary><p><?= esc($f['jawaban']) ?></p></details><?php endforeach ?></div>
<form method="post" class="panel" action="<?= site_url('bantuan') ?>"><?= csrf_field() ?><h2>Kirim masukan atau koreksi data</h2>
<label class="field">Nama<input name="nama" required maxlength="100" value="<?= esc(old('nama', '', false), 'attr') ?>"></label>
<label class="field">Email (opsional)<input type="email" name="email" maxlength="150" value="<?= esc(old('email', '', false), 'attr') ?>"></label>
<label class="field">Pesan<textarea name="isi" rows="4" required minlength="5" maxlength="1000"><?= esc(old('isi', '', false)) ?></textarea></label><button class="btn">Kirim</button></form></main>
<?= $this->endSection() ?>
