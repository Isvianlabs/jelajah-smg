<?php
helper('url');
$uri = trim(uri_string(), '/');
$judul = isset($judul) ? "$judul · Jelajah Semarang" : 'Jelajah Semarang: wisata, kuliner, penginapan, dan event';
$deskripsi ??= 'Panduan Kota Semarang: tempat wisata, kuliner khas, penginapan, agenda event, peta, dan itinerary bersama Si Warak.';
$menu = ['' => 'Beranda', 'list/destinasi' => 'Destinasi', 'list/kuliner' => 'Kuliner', 'list/penginapan' => 'Penginapan', 'list/event' => 'Event', 'peta' => 'Peta'];
$ikon = fn ($n) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . [
    'rumah' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>', 'kompas' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
    'peta' => '<path d="M9 4L4 6v14l5-2 6 2 5-2V4l-5 2zM9 4v14M15 6v14"/>', 'cinta' => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
    'rute' => '<circle cx="6" cy="18" r="2"/><circle cx="18" cy="6" r="2"/><path d="M8 18h9a3 3 0 0 0 0-6H7a3 3 0 0 1 0-6h9"/>',
    'cari' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>', 'tema' => '<path d="M20 14A8 8 0 0 1 10 4a8 8 0 1 0 10 10z"/>', 'akun' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>',
][$n] . '</svg>';
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= esc($judul) ?></title>
<meta name="description" content="<?= esc($deskripsi, 'attr') ?>">
<meta property="og:title" content="<?= esc($judul, 'attr') ?>"><meta property="og:description" content="<?= esc($deskripsi, 'attr') ?>"><meta property="og:type" content="website"><meta property="og:image" content="<?= base_url('assets/icons/icon-512.png') ?>">
<meta name="theme-color" content="#0f4c4a">
<link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>"><link rel="icon" href="<?= base_url('assets/icons/icon-192.png') ?>"><link rel="apple-touch-icon" href="<?= base_url('assets/icons/icon-192.png') ?>">
<link rel="preload" href="<?= base_url('assets/fonts/jakarta.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= base_url('assets/app.css') ?>?v=6">
<?php if (! empty($pakaiPeta)): ?><link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>"><?php endif ?>
<script>try{if(localStorage.tema)document.documentElement.dataset.tema=localStorage.tema}catch(e){}</script>
</head>
<body data-base="<?= base_url() ?>" data-csrf="<?= csrf_token() ?>" data-token="<?= csrf_hash() ?>" data-masuk="<?= session('uid') ? 1 : 0 ?>">
<header class="top"><div class="wrap">
  <a class="logo" href="<?= site_url('/') ?>"><img src="<?= base_url('assets/icons/icon-192.png') ?>" alt="">Jelajah Semarang</a>
  <nav class="menu" aria-label="Utama"><?php foreach ($menu as $u => $t): ?><a class="<?= $uri === $u ? 'on' : '' ?>" href="<?= site_url($u) ?>"><?= $t ?></a><?php endforeach ?></nav>
  <a class="ikon" href="<?= site_url('cari') ?>" aria-label="Cari"><?= $ikon('cari') ?></a>
  <button class="ikon" id="tema" aria-label="Ganti tema terang atau gelap"><?= $ikon('tema') ?></button>
  <?php if (session('uid')): ?>
  <details class="akun" id="akun">
    <summary class="ikon" aria-label="Akun saya"><?= $ikon('akun') ?></summary>
    <div>
      <?php if (session('role') === 'admin'): ?><a href="<?= site_url('admin') ?>">Dasbor admin</a><?php endif ?>
      <a href="<?= site_url('favorit') ?>">Favorit saya</a>
      <a href="<?= site_url('rencana') ?>">Rencana saya</a>
      <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button>Keluar</button></form>
    </div>
  </details>
  <?php else: ?><a class="ikon" href="<?= site_url('login') ?>" aria-label="Masuk"><?= $ikon('akun') ?></a><?php endif ?>
</div></header>
<?php if (session('pesan')): ?><div class="toast <?= session('gagal') ? 'gagal' : '' ?>" role="alert"><?= esc(session('pesan')) ?></div><?php endif ?>
<?= $this->renderSection('isi') ?>
<footer><div class="wrap">
  <div><h3>Sampai ketemu di Semarang</h3><p>Panduan wisata, kuliner, penginapan, dan budaya Kota Semarang. Harga dan jadwal bisa berubah, cek ulang sebelum berangkat.</p><p class="kecil">© <?= date('Y') ?> Jelajah Semarang · Darurat: 112</p></div>
  <div><h3>Jelajahi</h3><a href="<?= site_url('list/destinasi') ?>">Destinasi</a><a href="<?= site_url('list/kuliner') ?>">Kuliner</a><a href="<?= site_url('list/penginapan') ?>">Penginapan</a><a href="<?= site_url('list/event') ?>">Event</a><a href="<?= site_url('favorit') ?>">Favorit saya</a><a href="<?= site_url('rencana') ?>">Rencana saya</a></div>
  <div><h3>Informasi</h3><a href="<?= site_url('tentang') ?>">Tentang</a><a href="<?= site_url('bantuan') ?>">Bantuan dan kontak</a><a href="<?= site_url('privasi') ?>">Kebijakan privasi</a><a href="<?= site_url('kredit') ?>">Kredit foto</a></div>
</div></footer>
<nav class="bawahnav" aria-label="Navigasi bawah">
<?php foreach ([['', 'Beranda', 'rumah'], ['list/destinasi', 'Jelajah', 'kompas'], ['peta', 'Peta', 'peta'], ['favorit', 'Favorit', 'cinta'], ['rencana', 'Rencana', 'rute']] as [$u, $t, $g]): ?><a class="<?= $uri === $u ? 'on' : '' ?>" href="<?= site_url($u) ?>"><?= $ikon($g) . $t ?></a><?php endforeach ?></nav>
<button class="fab" id="fab"><img src="<?= base_url('assets/icons/warak.svg') ?>" alt=""><span>Tanya Si Warak</span></button>
<section class="chat" id="chat" hidden aria-label="Obrolan Si Warak">
  <header><img src="<?= base_url('assets/icons/warak.svg') ?>" alt=""><div><b>Si Warak</b><small>Pemandu Semarang</small></div>
    <button class="ikon" id="ulang" title="Mulai obrolan baru" aria-label="Mulai obrolan baru">↺</button><button class="ikon" id="tutup" aria-label="Tutup">✕</button></header>
  <div id="log" aria-live="polite"></div><div id="saran"></div>
  <form id="fchat"><input name="pesan" aria-label="Pertanyaan" placeholder="Tanya apa saja soal Semarang" required maxlength="300" autocomplete="off"><button class="btn">Kirim</button></form>
</section>
<?php if (! empty($pakaiPeta)): ?><script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script><?php endif ?>
<script src="<?= base_url('assets/app.js') ?>?v=6" defer></script>
</body></html>
