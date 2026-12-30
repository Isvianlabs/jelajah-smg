<p class="ringkas"><?= esc($d['ringkasan']) ?></p>
<?php foreach ($d['blok'] as $b): ?><div class="hari"><h3><?= esc($b['judul']) ?></h3>
<?php $titik = []; foreach ($b['daftar'] as $x): ?>
<?php if (! empty($x['kaki'])): ?><a class="ruas" href="<?= esc($x['kaki']['rute'], 'attr') ?>" target="_blank" rel="noopener">↓ <?= esc($x['kaki']['teks']) ?></a><?php endif ?>
<?php if ($x['id']) $titik[] = $x['nama'] . ' Semarang'; ?>
<div class="langkah"><b class="jam"><?= esc($x['jam']) ?></b><div><?php if ($x['url']): ?><a href="<?= esc($x['url'], 'attr') ?>"><b><?= esc($x['nama']) ?></b></a><?php else: ?><b><?= esc($x['nama']) ?></b><?php endif ?>
<div class="kecil redup"><?= esc($x['info']) ?></div></div></div>
<?php endforeach ?>
<?php if (count($titik) > 1): ?><p><a class="btn alt sm" target="_blank" rel="noopener" href="<?= esc('https://www.google.com/maps/dir/' . implode('/', array_map('rawurlencode', array_slice($titik, 0, 9))), 'attr') ?>">Buka rute hari ini di Maps</a></p><?php endif ?>
</div><?php endforeach ?>
