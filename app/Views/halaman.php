<?php $judul = ['tentang' => 'Tentang', 'privasi' => 'Kebijakan privasi', 'offline' => 'Sedang offline'][$hal]; ?>
<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok" style="max-width:780px"><h1><?= $judul ?></h1>
<?php if ($hal === 'tentang'): ?>
<p>Jelajah Semarang membantu wisatawan menemukan tempat wisata, kuliner, penginapan, dan event di Kota Semarang, lalu menyusunnya menjadi rencana perjalanan.</p>
<p>Data dikumpulkan dari sumber publik pada Desember 2026. Sumber tiap tempat ada di halaman detailnya. Harga, jam, dan jadwal bisa berubah. Jadwal event 2027 adalah perkiraan.</p>
<?php elseif ($hal === 'privasi'): ?>
<p>Berlaku sejak Januari 2027.</p>
<h3>Data yang disimpan</h3><p>Akun: nama, email, dan password (disimpan dalam bentuk hash). Aktivitas yang kamu buat sendiri: favorit, rencana, ulasan, dan pesan masukan.</p>
<h3>Obrolan Si Warak</h3><p>Beberapa pertanyaan terakhir disimpan sementara di sesi untuk memahami konteks.<?php if (env('warak.kunci')): ?> Pertanyaanmu juga dikirim ke penyedia AI (<?= env('warak.penyedia') === 'claude' ? 'Anthropic' : 'Google' ?>) untuk dijawab. Jangan menulis data pribadi di obrolan.<?php endif ?></p>
<h3>Lokasi dan cookie</h3><p>Lokasi hanya dipakai di perangkatmu saat menekan “Terdekat dariku” dan tidak dikirim ke server. Cookie dipakai untuk sesi masuk. Peta dimuat dari OpenStreetMap, yang menerima alamat IP seperti situs pada umumnya.</p>
<h3>Hakmu</h3><p>Untuk meminta penghapusan akun atau data, kirim pesan lewat <a href="<?= site_url('bantuan') ?>"><u>halaman kontak</u></a>.</p>
<?php else: ?><p>Kamu sedang tidak tersambung internet. Halaman yang pernah dibuka mungkin masih bisa diakses.</p><a class="btn" href="<?= site_url('/') ?>">Coba lagi</a><?php endif ?>
</main>
<?= $this->endSection() ?>
