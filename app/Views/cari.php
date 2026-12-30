<?= $this->extend('layout') ?><?= $this->section('isi') ?>
<main class="wrap blok"><h1>Cari</h1>
<form class="row" style="margin-bottom:24px"><input name="q" value="<?= esc($q, 'attr') ?>" placeholder="Nama, area, atau kata kunci" aria-label="Kata kunci" style="flex:1 1 260px" autofocus><button class="btn">Cari</button></form>
<?php if ($q !== ''): ?><p class="redup"><?= count($items) ?> hasil untuk “<?= esc($q) ?>”</p><?= view('cards', ['items' => $items]) ?>
<?php if (! $items): ?><div class="panel">Tidak ketemu. <button class="btn sm" data-tanya="<?= esc($q, 'attr') ?>">Tanyakan ke Si Warak</button></div><?php endif; endif ?>
</main>
<?= $this->endSection() ?>
