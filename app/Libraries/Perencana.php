<?php
namespace App\Libraries;

/**
 * Menyusun itinerary lengkap: jadwal, tiket, makan, transportasi, penginapan, dan disesuaikan budget.
 * Semua ongkos transportasi dan durasi adalah PERKIRAAN; ubah konstanta di bawah bila tarif berubah.
 */
class Perencana
{
    public const BUS = 4000;            // Trans Semarang umum, tunai, per orang per naik
    public const OJOL_KM = 2500;        // ojek online per km (perkiraan)
    public const OJOL_MIN = 10000;
    public const MOBIL_KM = 5000;       // mobil online per km (asumsi), maks 4 orang
    public const MOBIL_MIN = 20000;
    public const SARAPAN = 15000;       // cadangan sarapan + minum per orang per hari
    public const WARUNG = 15000;        // sekali makan di warung sederhana
    public const TITIK = [
        'stasiun tawang' => ['nama' => 'Stasiun Tawang', 'lat' => -6.9644, 'lng' => 110.4277],
        'stasiun poncol' => ['nama' => 'Stasiun Poncol', 'lat' => -6.9728, 'lng' => 110.4150],
        'bandara' => ['nama' => 'Bandara Ahmad Yani', 'lat' => -6.9727, 'lng' => 110.3750],
    ];
    private const BUKAN_SORE = ['Semarang Zoo', 'Museum Ranggawarsita', 'Museum Kota Lama', 'Goa Kreo', 'Hutan Wisata Tinjomoyo', 'Puri Maerokoco'];
    private const SIANG_SAJA = ['Lunpia Gang Lombok', 'Asem-asem Koh Liem'];

    public function __construct(private array $items) {}

    /** Satu perjalanan antar dua titik. */
    public function kaki(array $a, array $b, string $moda, int $orang): array
    {
        $km = (jarak_km($a, $b) ?? 3) * 1.35; // jarak garis lurus -> perkiraan jarak jalan
        if ($km <= 1.2) return ['moda' => 'Jalan kaki', 'km' => $km, 'biaya' => 0, 'menit' => (int) ceil($km * 14), 'gmaps' => 'walking'];
        $bulat = fn ($n) => (int) (ceil($n / 1000) * 1000);
        [$nama, $biaya, $menit, $mode] = match ($moda) {
            'bus' => ['Trans Semarang', self::BUS * $orang, 15 + $km * 4, 'transit'],
            'mobil' => ['Mobil online', $bulat(max(self::MOBIL_MIN, $km * self::MOBIL_KM)) * (int) ceil($orang / 4), 7 + $km * 3, 'driving'],
            default => ['Ojek online', $bulat(max(self::OJOL_MIN, $km * self::OJOL_KM)) * $orang, 5 + $km * 2.5, 'driving'],
        };
        return ['moda' => $nama, 'km' => $km, 'biaya' => $biaya, 'menit' => (int) ceil($menit), 'gmaps' => $mode];
    }

    public static function ruteMaps(array $a, array $b, string $mode): string
    {
        $t = fn ($x) => rawurlencode($x['nama'] . ', Semarang');
        return 'https://www.google.com/maps/dir/?api=1&origin=' . $t($a) . '&destination=' . $t($b) . '&travelmode=' . $mode;
    }

    /**
     * @param array $p hari, orang, budget (total rombongan|null), moda (bus|ojol|mobil|null), minat, mulai, hotel (bool)
     * Mencoba dari paket paling lengkap ke paling hemat sampai muat di budget.
     */
    public function susun(array $p): array
    {
        $hemat = $p['budget'] && $p['budget'] / $p['orang'] / $p['hari'] < 200000;
        $moda = $p['moda'] ?? ($hemat ? 'bus' : 'ojol');
        // [harga tiket maksimal, jumlah destinasi per hari, jumlah makan di tempat kuliner, moda]
        $tingkat = [[null, 3, 2, $moda], [20000, 3, 2, $moda], [15000, 3, 1, $moda], [10000, 3, 0, $p['moda'] ?? 'bus'], [0, 3, 0, $p['moda'] ?? 'bus'], [0, 2, 0, $p['moda'] ?? 'bus']];
        $terbaik = null;
        foreach ($tingkat as [$maksTiket, $nDest, $nKuliner, $m]) {
            $r = $this->coba($p, $maksTiket, $nDest, $nKuliner, $m, $hemat);
            if (! $terbaik || $r['total'] < $terbaik['total']) $terbaik = $r;
            if (! $p['budget'] || $r['total'] <= $p['budget']) { $terbaik = $r; break; }
        }
        return $terbaik;
    }

    private function coba(array $p, ?int $maksTiket, int $nDest, int $nKuliner, string $moda, bool $hemat): array
    {
        $orang = $p['orang'];
        $dest = array_filter($this->items, fn ($i) => $i['jenis'] === 'destinasi' && $i['lat'] && $i['harga_min'] !== null && $i['nama'] !== 'Pasar Semawis'
            && ($maksTiket === null || $i['harga_min'] <= $maksTiket)
            // hemat/bus: hindari yang jauh dari pusat kota, kecuali memang mencari wisata alam
            && (! ($hemat || $moda === 'bus') || $p['minat'] === 'Alam' || jarak_km($i, ['lat' => -6.983, 'lng' => 110.415]) <= 7));
        $makan = array_filter($this->items, fn ($i) => $i['jenis'] === 'kuliner' && $i['lat'] && $i['harga_min'] !== null
            && ! in_array($i['kategori'], ['Camilan', 'Oleh-oleh'], true) && (! $hemat || $i['harga_min'] <= 25000));
        $makan += array_filter($this->items, fn ($i) => $i['nama'] === 'Lunpia Gang Lombok');

        // Penginapan: hanya bila diminta, atau budget jelas cukup.
        $malam = $p['hari'] - 1;
        $hotel = null;
        $biayaHotel = 0;
        $murah = array_filter($this->items, fn ($i) => $i['jenis'] === 'penginapan' && $i['harga_min']);
        usort($murah, fn ($a, $b) => $a['harga_min'] <=> $b['harga_min']);
        $kamar = (int) ceil($orang / 2);
        if ($malam > 0 && $murah && ($p['hotel'] || ($p['budget'] && $p['budget'] >= $murah[0]['harga_min'] * $malam * $kamar + 120000 * $orang * $p['hari']))) {
            $hotel = $murah[0];
            $biayaHotel = $hotel['harga_min'] * $malam * $kamar;
        }

        // Cadangan bila pilihan hemat habis di hari-hari akhir (termurah dulu), supaya tidak ada hari kosong.
        $cadangan = array_filter($this->items, fn ($i) => $i['jenis'] === 'destinasi' && $i['lat'] && $i['harga_min'] !== null && $i['nama'] !== 'Pasar Semawis' && ! isset($dest[$i['id']]));
        uasort($cadangan, fn ($a, $b) => $a['harga_min'] <=> $b['harga_min']);

        $asal = $p['mulai'] ?? $hotel;
        $rinci = ['tiket' => 0, 'makan' => 0, 'transport' => 0, 'hotel' => $biayaHotel];
        $blok = [];
        $utama = ['Lawang Sewu', 'Kota Lama', 'Sam Poo Kong', 'Masjid Agung Jawa Tengah', 'Goa Kreo', 'Vihara Buddhagaya Watugong'];
        for ($h = 1; $h <= $p['hari']; $h++) {
            $rinci['makan'] += self::SARAPAN * $orang;
            $pola = $nDest === 3 ? ['d', 'm', 'd', 'd', 'm'] : ['d', 'm', 'd', 'm'];
            // Hari pertama mulai dari titik datang, malam tidur di hotel, hari terakhir check-out lalu pulang.
            $awal = $h === 1 ? ($p['mulai'] ?? $hotel) : ($hotel ?? $p['mulai']);
            $tujuan = $h < $p['hari'] ? ($hotel ?? $p['mulai']) : $p['mulai'];
            $pos = $awal;
            $jam = 8 * 60 + 30;
            $baris = [];
            $dipakaiKuliner = 0;
            $biayaHari = self::SARAPAN * $orang;
            $catat = function (string $nama, int $menit, ?array $kaki, ?array $dari = null, ?array $ke = null) use (&$baris) {
                $baris[] = ['id' => null, 'nama' => $nama, 'jam' => sprintf('%02d.%02d', intdiv($menit, 60), $menit % 60), 'biaya' => 0, 'jenis' => 'info',
                    'kaki' => $kaki ? $kaki + ['rute' => self::ruteMaps($dari, $ke, $kaki['gmaps'])] : null];
            };
            if ($hotel && $h === 1) {
                $k = $p['mulai'] ? $this->kaki($p['mulai'], $hotel, $moda, $orang) : null;
                $catat(($k ? 'Titip barang di ' : 'Titip barang / check-in di ') . $hotel['nama'], 8 * 60 + ($k['menit'] ?? 0), $k, $p['mulai'], $hotel);
                $rinci['transport'] += $k['biaya'] ?? 0;
                $biayaHari += $k['biaya'] ?? 0;
                $jam = max($jam, 8 * 60 + ($k['menit'] ?? 0) + 15);
                $pos = $hotel;
            } elseif ($hotel && $h === $p['hari']) {
                $catat('Check-out dari ' . $hotel['nama'] . ' (bawa barang)', 8 * 60, null);
            }
            foreach ($pola as $urut => $jenis) {
                $akhir = $urut === count($pola) - 1;
                if ($jenis === 'd') {
                    $pilih = $dest;
                    if ($jam >= 13 * 60 + 30) $pilih = array_filter($pilih, fn ($i) => ! in_array($i['nama'], self::BUKAN_SORE, true));
                    if ($p['minat'] && ($m = array_filter($pilih, fn ($i) => $i['kategori'] === $p['minat']))) $pilih = $m;
                    elseif ($urut === 0 && ($m = array_filter($pilih, fn ($i) => in_array($i['nama'], $utama, true)))) $pilih = $m;
                    if (! $pilih) {
                        // Sore hari, tempat yang tutup cepat tidak boleh dipakai.
                        $sisa = $jam >= 13 * 60 + 30 ? array_filter($cadangan, fn ($i) => ! in_array($i['nama'], self::BUKAN_SORE, true)) : $cadangan;
                        if (! $sisa) continue;
                        $x = reset($sisa);
                    } else {
                        $x = $this->terdekat($pilih, $pos, $urut === 0 && ! $asal ? $utama : []);
                    }
                    unset($dest[$x['id']], $cadangan[$x['id']]);
                    $biaya = (int) $x['harga_min'] * $orang;
                    $kunci = 'tiket';
                    $lama = 90;
                } else {
                    $jam = max($jam, $akhir ? 17 * 60 + 30 : 11 * 60 + 30);
                    $pilih = $akhir ? array_filter($makan, fn ($i) => ! in_array($i['nama'], self::SIANG_SAJA, true)) : $makan;
                    $kunci = 'makan';
                    $lama = 60;
                    if ($dipakaiKuliner < $nKuliner && $pilih) {
                        $x = $this->terdekat($pilih, $pos);
                        unset($makan[$x['id']]);
                        $dipakaiKuliner++;
                        $biaya = (int) $x['harga_min'] * $orang;
                    } else {
                        $x = ['id' => null, 'nama' => ($akhir ? 'Makan malam' : 'Makan siang') . ' di warung sekitar', 'lat' => $pos['lat'] ?? null, 'lng' => $pos['lng'] ?? null];
                        $biaya = self::WARUNG * $orang;
                    }
                }
                $kaki = ($pos && $x['id']) ? $this->kaki($pos, $x, $moda, $orang) : null;
                if ($kaki) {
                    $jam += $kaki['menit'];
                    $rinci['transport'] += $kaki['biaya'];
                    $biayaHari += $kaki['biaya'];
                }
                $baris[] = ['id' => $x['id'], 'nama' => $x['nama'], 'jam' => sprintf('%02d.%02d', intdiv($jam, 60), $jam % 60), 'biaya' => $biaya,
                    'jenis' => $kunci, 'kaki' => $kaki ? $kaki + ['rute' => self::ruteMaps($pos, $x, $kaki['gmaps'])] : null];
                $rinci[$kunci] += $biaya;
                $biayaHari += $biaya;
                $jam += $lama;
                if ($x['id']) $pos = $x;
            }
            if ($tujuan && $pos) {
                $pulang = $this->kaki($pos, $tujuan, $moda, $orang);
                $rinci['transport'] += $pulang['biaya'];
                $biayaHari += $pulang['biaya'];
                $nama = $hotel && $tujuan === $hotel ? ($h === 1 ? 'Check-in / istirahat di ' : 'Istirahat di ') . $hotel['nama']
                    : ($h === $p['hari'] ? 'Pulang lewat ' : 'Kembali ke ') . $tujuan['nama'];
                $catat($nama, $jam + $pulang['menit'], $pulang, $pos, $tujuan);
            } elseif ($h === $p['hari']) {
                $catat('Selesai, sampai jumpa lagi!', $jam, null);
            }
            $blok[] = ['hari' => $h, 'biaya' => $biayaHari, 'baris' => $baris];
        }
        return ['blok' => $blok, 'rinci' => $rinci, 'total' => array_sum($rinci), 'moda' => $moda, 'hotel' => $hotel, 'malam' => $malam,
            'kamar' => $kamar, 'hotelTermurah' => $murah[0] ?? null];
    }

    private function terdekat(array $pilih, ?array $dari, array $utama = []): array
    {
        if (! $dari) {
            foreach ($utama as $n) foreach ($pilih as $i) if ($i['nama'] === $n) return $i;
            return reset($pilih);
        }
        uasort($pilih, fn ($a, $b) => (jarak_km($dari, $a) ?? 99) <=> (jarak_km($dari, $b) ?? 99));
        return reset($pilih);
    }
}
