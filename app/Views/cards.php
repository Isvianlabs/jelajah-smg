<?php $fav ??= \App\Libraries\Katalog::favoritIds(); ?>
<div class="<?= $kelas ?? 'grid' ?>"><?php foreach ($items as $i): $on = in_array((int) $i['id'], $fav, true); ?>
<article class="kartu">
  <div class="pic"><?= gambar($i) ?></div>
  <form class="f-cinta" method="post" action="<?= site_url('favorit/' . $i['id']) ?>"><?= csrf_field() ?><button class="ikon cinta <?= $on ? 'on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" aria-label="Favoritkan <?= esc($i['nama'], 'attr') ?>"><svg class="i" viewBox="0 0 24 24"><path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/></svg></button></form>
  <div class="isi"><div><span class="tag"><?= esc($i['kategori']) ?></span></div>
    <h3><a href="<?= site_url('detail/' . $i['id']) ?>"><?= esc($i['nama']) ?></a></h3>
    <span class="redup kecil"><?= esc($i['jenis'] === 'event' ? $i['waktu'] : $i['area']) ?></span>
    <div class="bawah"><span><?= esc(harga_ringkas($i)) ?></span><?php if (isset($i['km'])): ?><span><?= number_format($i['km'], 1, ',', '.') ?> km</span><?php elseif ($i['rating']): ?><span class="bintang">★ <?= number_format((float) $i['rating'], 1, ',', '.') ?></span><?php endif ?></div>
  </div>
</article><?php endforeach ?></div>
