<?php $bln = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; ?>
<?php foreach ($items as $i): $t = $i['tanggal_mulai'] ? strtotime($i['tanggal_mulai']) : null; ?>
<article class="event"><div class="tgl"><?= $t ? date('j', $t) . '<small>' . $bln[(int) date('n', $t)] . ' ' . date('Y', $t) . '</small>' : esc($bln[(int) $i['bulan']] ?? '?') . '<small>perkiraan</small>' ?></div>
<div><h3><?= esc($i['nama']) ?></h3><span class="redup kecil"><?= esc($i['kategori'] . ' · ' . ($i['alamat'] ?: 'Lokasi belum diumumkan')) ?></span></div>
<a class="btn alt sm" href="<?= site_url('detail/' . $i['id']) ?>">Detail</a></article>
<?php endforeach ?>
