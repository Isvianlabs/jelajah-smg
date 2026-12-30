<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<?php $err = session('errors') ?? [];
$isian = $daftar ? ['nama' => ['Nama lengkap', 'text', 'name'], 'email' => ['Email', 'email', 'email'], 'password' => ['Password (minimal 8 karakter)', 'password', 'new-password'], 'ulang' => ['Ulangi password', 'password', 'new-password']]
    : ['email' => ['Email', 'email', 'email'], 'password' => ['Password', 'password', 'current-password']]; ?>
<main class="wrap"><div class="auth">
<div class="side"><h1><?= $daftar ? 'Gabung dan susun perjalananmu' : 'Selamat datang kembali' ?></h1><p>Dengan akun, itinerary dari Si Warak dan rencana perjalananmu tersimpan.</p></div>
<div><nav class="tabs"><a class="<?= $daftar ? '' : 'on' ?>" href="<?= site_url('login') ?>">Masuk</a><a class="<?= $daftar ? 'on' : '' ?>" href="<?= site_url('daftar') ?>">Daftar akun baru</a></nav>
<form method="post" onsubmit="const b=this.querySelector('.btn');b.disabled=true;b.textContent='Memproses...'"><?= csrf_field() ?>
<?php foreach ($isian as $n => [$label, $tipe, $auto]): ?><label class="field"><?= $label ?><input name="<?= $n ?>" type="<?= $tipe ?>" autocomplete="<?= $auto ?>" value="<?= $tipe === 'password' ? '' : esc(old($n, '', false), 'attr') ?>" required><?php if (isset($err[$n])): ?><span class="err"><?= esc($err[$n]) ?></span><?php endif ?></label><?php endforeach ?>
<p><label><input type="checkbox" style="min-height:0" onchange="this.form.querySelectorAll('[autocomplete*=password]').forEach(i=>i.type=this.checked?'text':'password')"> Tampilkan password</label></p>
<button class="btn" style="width:100%"><?= $daftar ? 'Buat akun' : 'Masuk' ?></button></form></div>
</div></main>
<?= $this->endSection() ?>
