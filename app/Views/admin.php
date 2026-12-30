<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><div class="row" style="justify-content:space-between"><h1>Admin Panel</h1><div class="row"><a class="btn alt" href="<?= site_url('admin/masukan') ?>">Masukan</a><a class="btn" href="<?= site_url('admin/form') ?>">Tambah data</a></div></div>
<div class="stats"><?php foreach ($hitung as $nama => $n): ?><div class="panel"><?= ucfirst($nama) ?><b><?= $n ?></b></div><?php endforeach ?></div>
<nav class="tabs"><?php foreach (['' => 'Semua', 'destinasi' => 'Destinasi', 'kuliner' => 'Kuliner', 'penginapan' => 'Penginapan', 'event' => 'Event'] as $k => $t): ?><a class="<?= $jenis === $k ? 'on' : '' ?>" href="<?= site_url('admin') . ($k ? "?jenis=$k" : '') ?>"><?= $t ?></a><?php endforeach ?></nav>
<div class="panel"><form class="row"><input type="hidden" name="jenis" value="<?= esc($jenis, 'attr') ?>"><input name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama" aria-label="Cari nama"><button class="btn alt">Cari</button></form>
<div class="scroll"><table><tr><th>Nama</th><th>Jenis</th><th>Kelengkapan</th><th>Aksi</th></tr>
<?php foreach ($items as $i): $kurang = array_keys(array_filter(['foto' => ! $i['foto'], 'deskripsi' => ! $i['deskripsi'], 'harga' => ! $i['harga']])); ?>
<tr><td><a href="<?= site_url('detail/' . $i['id']) ?>"><?= esc($i['nama']) ?></a></td><td><?= esc($i['jenis']) ?></td><td><?= $kurang ? 'Belum ada ' . implode(', ', $kurang) : 'Lengkap' ?></td>
<td style="white-space:nowrap"><a class="btn alt sm" href="<?= site_url('admin/form/' . $i['id']) ?>">Ubah</a>
<form method="post" action="<?= site_url('admin/hapus') ?>" data-konfirmasi="Hapus data ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="btn sm">Hapus</button></form></td></tr><?php endforeach ?></table></div>
<?php if (! $items): ?><p>Tidak ada data yang cocok.</p><?php endif ?></div></main>
<?= $this->endSection() ?>
