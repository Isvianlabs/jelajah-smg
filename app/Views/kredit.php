<?php $judul = 'Kredit foto'; ?>
<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><h1>Kredit foto</h1><p>Peta © kontributor OpenStreetMap. Ilustrasi pengganti dan maskot dibuat untuk aplikasi ini.</p>
<div class="panel scroll"><table><tr><th>Tempat</th><th>Pembuat</th><th>Lisensi</th><th>Sumber</th></tr>
<?php foreach ($foto as $f): ?><tr><td><?= esc($f['nama']) ?></td><td><?= esc($f['kredit'] ?: '-') ?></td><td><?= esc($f['lisensi'] ?: '-') ?></td><td><?php if (preg_match('#^https://#', (string) $f['sumber'])): ?><a href="<?= esc($f['sumber'], 'attr') ?>" target="_blank" rel="noopener">Lihat ↗</a><?php endif ?></td></tr><?php endforeach ?></table>
<?php if (! $foto): ?><p>Belum ada foto yang dipasang.</p><?php endif ?></div></main>
<?= $this->endSection() ?>
