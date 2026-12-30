<?php
/** Fungsi bantu tampilan Jelajah Semarang. */
if (! function_exists('rupiah')) {
    function rupiah($n): string { return 'Rp' . number_format((int) $n, 0, ',', '.'); }
}
if (! function_exists('harga_ringkas')) {
    function harga_ringkas(array $i): string
    {
        if ($i['harga_min'] === null || $i['harga_min'] === '') return '';
        $n = (int) $i['harga_min'];
        if ($n === 0) return 'Gratis';
        return 'mulai ' . ($n >= 1000000 ? 'Rp' . rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',') . ' jt' : 'Rp' . round($n / 1000) . ' rb');
    }
}
if (! function_exists('jarak_km')) {
    function jarak_km(array $a, array $b): ?float
    {
        if (empty($a['lat']) || empty($b['lat'])) return null;
        $r = M_PI / 180;
        $x = sin(($b['lat'] - $a['lat']) * $r / 2) ** 2 + cos($a['lat'] * $r) * cos($b['lat'] * $r) * sin(($b['lng'] - $a['lng']) * $r / 2) ** 2;
        return 12742 * asin(sqrt($x));
    }
}
if (! function_exists('rute_url')) {
    function rute_url(array $i): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($i['nama'] . ', ' . ($i['alamat'] ?: 'Semarang') . ', Semarang');
    }
}
if (! function_exists('urutan_event')) {
    /** Kunci urut: tahun dan bulan event; yang sudah lewat ditaruh paling belakang. */
    function urutan_event(array $e): int
    {
        $tahun = preg_match('/20\d\d/', (string) $e['waktu'], $m) ? (int) $m[0] : (int) date('Y');
        $n = $tahun * 12 + (int) $e['bulan'];
        return $n < (int) date('Y') * 12 + (int) date('n') ? $n + 100000 : $n;
    }
}
if (! function_exists('seni')) {
    /** Ilustrasi pengganti bila belum ada foto: lengkung Lawang Sewu + ikon jenis. */
    function seni(array $i): string
    {
        $warna = [['#0f4c4a', '#1f7a6d', '#f2c14e'], ['#8f3b28', '#c4603f', '#ffe0a3'], ['#1d3557', '#3a6ea5', '#f2c14e'], ['#5a3d6b', '#8d6a9f', '#ffd6a5'], ['#3d5a2a', '#6a8f3f', '#ffe8a3']];
        [$a, $b, $c] = $warna[(int) ($i['id'] ?? 0) % 5];
        $ikon = [
            'destinasi' => '<path d="M176 170v-46a24 24 0 0 1 48 0v46M164 170h72M200 100v-18l16 6-16 6"/>',
            'kuliner' => '<path d="M160 128h80a40 40 0 0 1-80 0zM152 172h96M184 112c-8-10 8-14 0-26M214 112c-8-10 8-14 0-26"/>',
            'penginapan' => '<path d="M158 172v-70M158 150h86v22M158 132h62a24 24 0 0 1 24 18"/><circle cx="178" cy="120" r="10"/>',
            'event' => '<path d="M200 82l12 28 30 3-23 20 7 30-26-16-26 16 7-30-23-20 30-3z"/>',
        ][$i['jenis']] ?? '';
        $arch = '';
        for ($x = -10; $x < 400; $x += 70) $arch .= "M$x 250v-60a28 28 0 0 1 56 0v60";
        return '<svg class="seni" viewBox="0 0 400 250" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Ilustrasi ' . esc($i['nama'], 'attr') . '">'
            . "<rect width='400' height='250' fill='$a'/><circle cx='320' cy='40' r='90' fill='$b' opacity='.55'/><path d='$arch' fill='$b' opacity='.45'/>"
            . "<g fill='none' stroke='$c' stroke-width='5' stroke-linecap='round' stroke-linejoin='round'>$ikon</g></svg>";
    }
}
if (! function_exists('gambar')) {
    function gambar(array $i): string
    {
        return ! empty($i['foto'])
            ? '<img src="' . base_url('uploads/' . rawurlencode($i['foto'])) . '" alt="' . esc($i['nama'], 'attr') . '" loading="lazy">'
            : seni($i);
    }
}
