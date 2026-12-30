<?php
namespace App\Libraries;

/**
 * Otak bawaan Si Warak: memahami bahasa sehari-hari (termasuk salah ketik),
 * mengenali nama tempat, area, anggaran, jumlah hari, dan mengingat konteks.
 * Tidak butuh layanan luar.
 */
class Warak
{
    private const GANTI = [
        'brp' => 'berapa', 'brapa' => 'berapa', 'dmn' => 'dimana', 'dimn' => 'dimana', 'gmn' => 'bagaimana', 'gimana' => 'bagaimana', 'yg' => 'yang',
        'deket' => 'dekat', 'deketnya' => 'dekat', 'mkn' => 'makan', 'maem' => 'makan', 'kulineran' => 'kuliner', 'nginep' => 'menginap', 'penginepan' => 'penginapan',
        'htm' => 'tiket', 'rekomen' => 'rekomendasi', 'reko' => 'rekomendasi', 'rekom' => 'rekomendasi', 'smg' => 'semarang', 'sehari' => '1 hari', 'seharian' => '1 hari',
        'satu' => '1', 'dua' => '2', 'tiga' => '3', 'empat' => '4', 'lima' => '5', 'gk' => 'tidak', 'ga' => 'tidak', 'gak' => 'tidak', 'nggak' => 'tidak', 'enggak' => 'tidak',
        'hr' => 'hari', 'bgt' => 'banget', 'trs' => 'terus', 'sm' => 'sama', 'utk' => 'untuk', 'tmpt' => 'tempat', 'tempet' => 'tempat',
    ];
    private const KOSAKATA = ['wisata', 'destinasi', 'kuliner', 'makan', 'hotel', 'penginapan', 'menginap', 'event', 'festival', 'acara', 'itinerary', 'rencana',
        'sejarah', 'religi', 'alam', 'keluarga', 'murah', 'gratis', 'tiket', 'harga', 'alamat', 'lokasi', 'telepon', 'fasilitas', 'rekomendasi', 'dekat', 'oleh', 'museum'];
    private const BULAN = ['januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12];
    private const AREA = ['kota lama', 'pecinan', 'simpang lima', 'tugu muda', 'gunungpati', 'pandanaran', 'gajahmada', 'pemuda', 'candi', 'kauman', 'semarang barat'];

    private array $items;

    public function __construct(array $items, private array $faq = [], private array $k = [])
    {
        $this->items = array_column($items, null, 'id');
    }

    public function normal(string $t): string
    {
        $t = mb_strtolower($t);
        $t = str_replace(['’', "'", 'kotalama', 'simpanglima'], ['', '', 'kota lama', 'simpang lima'], $t);
        $t = preg_replace('/(?<=\d)[.,](?=\d{3}\b)/', '', $t);
        $t = preg_replace('/(?<=\d)\s*(rb|ribu|k)\b/u', '000', $t);
        $t = preg_replace_callback('/(\d+(?:[.,]\d+)?)\s*(juta|jt)\b/u', fn ($m) => (string) (int) ((float) str_replace(',', '.', $m[1]) * 1000000), $t);
        $t = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t));
        $kata = [];
        foreach (explode(' ', $t) as $w) {
            if (! ($w === 'lima' && end($kata) === 'simpang')) $w = self::GANTI[$w] ?? $w;
            if (strlen($w) >= 5 && ! in_array($w, self::KOSAKATA, true)) {
                foreach (self::KOSAKATA as $v) {
                    if (strlen($v) >= 5 && (levenshtein($w, $v) === 1 || $this->tertukar($w, $v))) { $w = $v; break; }
                }
            }
            $kata[] = $w;
        }
        return implode(' ', $kata);
    }

    /** Dua huruf bersebelahan tertukar (mis. "hotle"). */
    private function tertukar(string $a, string $b): bool
    {
        if (strlen($a) !== strlen($b)) return false;
        for ($x = 0; $x < strlen($a) - 1; $x++) {
            if (substr_replace($a, $a[$x + 1] . $a[$x], $x, 2) === $b) return true;
        }
        return false;
    }

    /** Cari nama tempat di dalam kalimat (toleran salah ketik). Urut sesuai kemunculan. */
    public function kenali(string $t): array
    {
        $kata = explode(' ', $t);
        $temu = [];
        foreach ($this->items as $id => $i) {
            $nama = array_merge([$i['nama']], array_filter(explode(',', (string) $i['alias'])));
            foreach ($nama as $n) {
                $n = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($n)));
                if ($n === '' || in_array($n, ['kota lama', 'simpang lima'], true) && preg_match('/((dekat|sekitar|daerah|area|kawasan) |\b(tempat|hotel|penginapan|kuliner|makan|makanan|wisata|apa|aja|saja|yang|murah|gratis) (di )?)' . $n . '/', $t)) continue;
                $skor = 0;
                if (preg_match('/\b' . preg_quote($n, '/') . '(nya)?\b/u', $t, $m, PREG_OFFSET_CAPTURE)) {
                    $skor = 100 + strlen($n);
                    $pos = $m[0][1];
                } elseif (strlen($n) >= 6) {
                    $lebar = count(explode(' ', $n));
                    for ($a = 0; $a + $lebar <= count($kata); $a++) {
                        $pot = implode(' ', array_slice($kata, $a, $lebar));
                        if (abs(strlen($pot) - strlen($n)) <= 2 && levenshtein($pot, $n) <= (strlen($n) >= 10 ? 2 : 1)) {
                            $skor = 50 + strlen($n);
                            $pos = strpos($t, $pot);
                        }
                    }
                }
                if ($skor && $skor > ($temu[$id][0] ?? 0)) $temu[$id] = [$skor, $pos, strlen($n)];
            }
        }
        // Buang nama yang tertutup nama lain yang lebih panjang (mis. "Kota Lama" di dalam "Museum Kota Lama").
        foreach ($temu as $a => [$sa, $pa, $la]) {
            foreach ($temu as $b => [$sb, $pb, $lb]) {
                if ($a !== $b && $pa >= $pb && $pa + $la <= $pb + $lb && $la < $lb) unset($temu[$a]);
            }
        }
        uasort($temu, fn ($x, $y) => $x[1] <=> $y[1]);
        return array_keys($temu);
    }

    private function hasil(string $teks, array $daftar = [], array $saran = [], int $hari = 0): array
    {
        $ids = $daftar[0]['ids'] ?? [];
        if ($ids) {
            $this->k['tampil'] = array_values(array_slice($ids, 0, 10));
            if (count($ids) === 1) $this->k['terakhir'] = $ids[0];
        }
        return ['teks' => $teks, 'daftar' => $daftar, 'hari' => $hari, 'saran' => $saran ?: ['Itinerary 2 hari', 'Kuliner khas', 'Event terdekat'], 'konteks' => $this->k];
    }

    private function kartu(array $ids, string $judul = ''): array { return [['judul' => $judul, 'ids' => array_values($ids)]]; }

    private function ada(string $pola, string $t): bool { return (bool) preg_match('/\b(' . $pola . ')/u', $t); }

    public function jawab(string $asli): array
    {
        $t = $this->normal($asli);
        $sebut = $this->kenali($t);
        $ingat = $this->k['terakhir'] ?? null;
        if ($ingat && ! isset($this->items[$ingat])) $ingat = null;

        if ($this->ada('darurat|ambulan|kecelakaan|kebakaran', $t)) return $this->hasil('Kalau ini keadaan darurat, segera hubungi 112 (gratis) untuk polisi, ambulans, atau pemadam.');
        if (preg_match('/^(halo|hai|hi|hey|pagi|siang|sore|malam|assalam|selamat|sugeng|permisi)\b/', $t) && str_word_count($t) <= 4) {
            return $this->hasil('Sugeng rawuh! Aku Si Warak. Tanya saja, misalnya "hotel di bawah 700 ribu dekat Simpang Lima" atau "itinerary 2 hari budget 500 ribu".');
        }
        if ($this->ada('makasih|terima kasih|thanks|suwun|matur', $t)) return $this->hasil('Sama-sama! Selamat jalan-jalan di Semarang.');
        if ($this->ada('siapa kamu|kamu siapa|bisa apa|bantuan|help', $t)) {
            return $this->hasil("Aku Si Warak, pemandu di Jelajah Semarang. Aku bisa:\n• menyusun itinerary 1–5 hari (bisa pakai budget)\n• menjawab jam buka, tiket, alamat, telepon, tips, sejarah\n• mencari tempat terdekat\n• menyaring kuliner/hotel menurut harga dan area\n• membandingkan dua tempat\n• memberi agenda event");
        }

        if ($p = $this->minta($t, $sebut)) return $this->itinerary($p);
        if ($h = $this->transport($t, $sebut)) return $h;

        if (count($sebut) >= 2) {
            if ($this->ada('jarak|berapa jauh|dari', $t) && ($km = jarak_km($this->items[$sebut[0]], $this->items[$sebut[1]])) !== null) {
                [$a, $b] = [$this->items[$sebut[0]], $this->items[$sebut[1]]];
                return $this->hasil(sprintf('Jarak garis lurus %s ke %s sekitar %s km (perkiraan; lewat jalan biasanya lebih jauh).', $a['nama'], $b['nama'], number_format($km, 1, ',', '.')), $this->kartu([$b['id']]));
            }
            return $this->banding(array_slice($sebut, 0, 3));
        }
        $fokus = $sebut[0] ?? null;

        // Tempat terdekat
        if ($this->ada('dekat|sekitar|sekitaran|terdekat|jalan kaki dari', $t) && ! $this->ada('event terdekat|acara terdekat', $t)) {
            $pusat = $fokus ?? ($this->areaDalam($t) ? null : $ingat);
            if ($pusat) return $this->dekat($pusat, $this->jenisDalam($t));
        }

        // Pertanyaan rinci tentang satu tempat (atau lanjutan "harganya berapa?")
        $aspek = $this->aspek($t);
        $umum = $this->jenisDalam($t) || $this->areaDalam($t) || $this->ada('tempat|yang', $t) && $this->ada('gratis|murah|mahal', $t);
        if ($fokus) return $this->rinci($fokus, $aspek);
        // "sejarahnya", "harganya": jelas menunjuk tempat yang baru dibahas.
        $lanjut = (bool) preg_match('/(tiket|harga|tarif|jam|buka|alamat|lokasi|telepon|sejarah|tips|fasilitas|halal)nya\b/', $t);
        if ($aspek && $ingat && ($lanjut || (! $umum && ! str_starts_with($t, 'ada ')))) return $this->rinci($ingat, $aspek);
        if ($fas = $this->fasilitas($t)) return $fas;

        foreach ($this->faq as $f) {
            foreach (explode(',', $f['kata_kunci']) as $kk) {
                if ($kk !== '' && $this->ada(preg_quote(trim($this->normal($kk)), '/') . '\b', $t)) return $this->hasil($f['jawaban']);
            }
        }
        return $this->saring($t);
    }

    private function aspek(string $t): ?string
    {
        foreach (['harga' => 'tiket|harga|biaya|tarif|bayar|berapa', 'jam' => 'jam|buka|tutup|kapan|operasional|check in', 'alamat' => 'alamat|dimana|di mana|lokasi|rute|cara ke',
            'telepon' => 'telepon|telpon|nomor|kontak|wa\b|website', 'sejarah' => 'sejarah|asal usul|cerita|riwayat|dibangun', 'tips' => 'tips|saran|hati hati',
            'fasilitas' => 'fasilitas|kolam|parkir|wifi', 'halal' => 'halal'] as $a => $pola) {
            if ($this->ada($pola, $t)) return $a;
        }
        return null;
    }

    private function rinci(int $id, ?string $aspek): array
    {
        $i = $this->items[$id];
        $this->k['terakhir'] = $id;
        $n = $i['nama'];
        $kosong = fn ($x) => "Aku belum punya data $x untuk $n. Lebih aman cek langsung ke pengelolanya.";
        $teks = match ($aspek) {
            'harga' => $i['harga'] ? "Harga $n: {$i['harga']}. Bisa berubah, cek ulang sebelum datang." : $kosong('harga'),
            'jam' => $i['waktu'] ? ($i['jenis'] === 'event' ? "$n diperkirakan {$i['waktu']}. Tanggal resmi belum diumumkan." : "Jam $n: {$i['waktu']}.") : $kosong('jam buka'),
            'alamat' => $i['alamat'] ? "$n ada di {$i['alamat']}. Buka kartunya untuk rute." : $kosong('alamat'),
            'telepon' => $i['telepon'] || $i['website'] ? "Kontak $n: " . implode(' · ', array_filter([$i['telepon'], $i['website']])) : $kosong('kontak'),
            'sejarah' => trim($i['sejarah'] . ' ' . $i['fakta']) ?: $kosong('sejarah'),
            'tips' => $i['tips'] ? "Tips untuk $n: {$i['tips']}" : $kosong('tips'),
            'fasilitas' => $i['fasilitas'] ? "Fasilitas $n: {$i['fasilitas']}." : $kosong('fasilitas'),
            'halal' => "Aku tidak punya data sertifikasi halal $n. Tanyakan langsung ke tempatnya ya.",
            default => trim($i['deskripsi'] . ($i['harga'] ? "\nHarga: {$i['harga']}" : '') . ($i['waktu'] ? "\nWaktu: {$i['waktu']}" : '')),
        };
        return $this->hasil($teks, $this->kartu([$id]), ["Dekat $n", $aspek === 'harga' ? 'Jam bukanya?' : 'Berapa harganya?', 'Sejarahnya?']);
    }

    private function banding(array $ids): array
    {
        $baris = array_map(function ($id) {
            $i = $this->items[$id];
            return "• {$i['nama']}: " . implode('; ', array_filter([$i['kategori'], $i['harga'] ?: 'harga belum ada data', $i['waktu'], $i['area'],
                $i['rating'] ? 'rating ' . number_format((float) $i['rating'], 1, ',', '.') : null]));
        }, $ids);
        return $this->hasil("Perbandingannya:\n" . implode("\n", $baris), $this->kartu($ids));
    }

    private function dekat(int $pusat, ?string $jenis): array
    {
        $a = $this->items[$pusat];
        $this->k['terakhir'] = $pusat;
        $rows = [];
        foreach ($this->items as $id => $i) {
            if ($id === $pusat || $i['jenis'] === 'event' || ($jenis && $i['jenis'] !== $jenis) || ($km = jarak_km($a, $i)) === null) continue;
            $rows[$id] = $km;
        }
        asort($rows);
        $rows = array_slice($rows, 0, 5, true);
        if (! $rows) return $this->hasil("Aku belum punya data lokasi di sekitar {$a['nama']}.");
        $teks = "Paling dekat dari {$a['nama']}" . ($jenis ? " ($jenis)" : '') . ' (jarak garis lurus, perkiraan):';
        $ket = [];
        foreach ($rows as $id => $km) $ket[] = $km < 1 ? round($km * 10) * 100 . ' m' : number_format($km, 1, ',', '.') . ' km';
        $hasil = $this->hasil($teks, [['judul' => '', 'ids' => array_keys($rows), 'jam' => $ket]], ["Kuliner dekat {$a['nama']}", "Hotel dekat {$a['nama']}"]);
        $hasil['konteks']['terakhir'] = $pusat;
        return $hasil;
    }

    private function jenisDalam(string $t): ?string
    {
        return match (true) {
            $this->ada('hotel|inap|penginapan|menginap|tidur|staycation', $t) => 'penginapan',
            $this->ada('event|acara|festival|agenda|karnaval', $t) => 'event',
            $this->ada('makan|kuliner|lapar|oleh|jajan|sarapan|camilan|restoran|warung|kenyang|minum|es\b', $t) => 'kuliner',
            $this->ada('wisata|destinasi|jalan jalan|liburan|sejarah|religi|alam|museum|masjid|gereja|klenteng|vihara|foto', $t) => 'destinasi',
            default => null,
        };
    }

    private function areaDalam(string $t): ?string
    {
        foreach (self::AREA as $a) if (str_contains(" $t ", " $a ")) return $a;
        return null;
    }

    private function saring(string $t): array
    {
        $lagi = $this->ada('lain|lagi|selain itu|yang lainnya', $t);
        $lebihMurah = $this->ada('lebih murah|termurah|paling murah', $t);
        $f = $this->k['saring'] ?? [];
        $jenis = $this->jenisDalam($t);
        $area = $this->areaDalam($t);
        $maks = preg_match('/\b(di bawah|dibawah|maksimal|max|budget|bujet|kurang dari|under)\b.*?(\d{4,})/', $t, $m) ? (int) $m[2] : (preg_match('/\b(\d{4,})\b/', $t, $m) && $m[1] > 3000 ? (int) $m[1] : null);
        $lanjutan = ($lagi || $lebihMurah || $maks || $area) && ! $jenis && $f && ! $this->ada('tempat', $t);
        if (! $lanjutan) $f = [];
        $jenis ??= $f['jenis'] ?? null;
        $area ??= $f['area'] ?? null;
        $maks ??= $f['maks'] ?? null;
        $kat = $f['kat'] ?? null;
        foreach (['sejarah' => 'Sejarah', 'religi' => 'Religi', 'alam' => 'Alam', 'oleh' => 'Oleh-oleh', 'camilan' => 'Camilan'] as $k => $v) if ($this->ada($k, $t)) $kat = $v;
        if ($this->ada('keluarga|anak|kids', $t)) $kat = 'Keluarga';
        $gratis = $this->ada('gratis|free', $t) || ($f['gratis'] ?? false);
        $murah = $this->ada('murah|hemat|terjangkau|irit', $t) || ($f['murah'] ?? false);
        $malam = $this->ada('malam', $t);
        if ($gratis && ! $jenis) $jenis = 'destinasi';
        if ($kat && ! $jenis) $jenis = in_array($kat, ['Oleh-oleh', 'Camilan'], true) ? 'kuliner' : 'destinasi';
        $bulan = null;
        foreach (self::BULAN as $nama => $no) if ($this->ada($nama . '\b', $t)) { $bulan = $no; $jenis = 'event'; }
        if ($this->ada('bulan ini', $t)) { $bulan = (int) date('n'); $jenis = 'event'; }
        if ($this->ada('bulan depan', $t)) { $bulan = (int) date('n') % 12 + 1; $jenis = 'event'; }

        if (! $jenis && ! $area && ! $maks && ! $this->ada('rekomendasi|bagus|populer|favorit', $t)) return $this->bebas($t);

        $rows = array_filter($this->items, function ($i) use ($jenis, $area, $maks, $kat, $gratis, $bulan) {
            if ($jenis ? $i['jenis'] !== $jenis : ($i['jenis'] === 'event')) return false;
            if ($area && ! str_contains(mb_strtolower($i['area'] . ' ' . $i['alamat']), $area)) return false;
            if ($maks && ($i['harga_min'] === null || $i['harga_min'] > $maks)) return false;
            if ($gratis && ($i['harga_min'] === null || $i['harga_min'] > 0)) return false;
            if ($kat && $i['kategori'] !== $kat) return false;
            return ! $bulan || (int) $i['bulan'] === $bulan;
        });
        if ($jenis === 'event') {
            uasort($rows, fn ($a, $b) => urutan_event($a) <=> urutan_event($b));
        } elseif ($murah || $lebihMurah || $maks) {
            uasort($rows, fn ($a, $b) => ($a['harga_min'] ?? PHP_INT_MAX) <=> ($b['harga_min'] ?? PHP_INT_MAX));
        } else {
            uasort($rows, fn ($a, $b) => (float) ($b['rating'] ?? 0) <=> (float) ($a['rating'] ?? 0) ?: $a['id'] <=> $b['id']);
        }
        if ($malam && $jenis !== 'penginapan') {
            $m = array_filter($rows, fn ($i) => in_array($i['nama'], ['Simpang Lima', 'Pasar Semawis', 'Es Puter Cong Lik', 'Nasi Goreng Babat Pak Karmin', 'Tugu Muda', 'Lawang Sewu', 'Kota Lama', 'Semarang Night Carnival'], true));
            if ($m) $rows = $m;
        }
        $ids = array_keys($rows);
        if ($lagi) {
            $sisa = array_values(array_diff($ids, $this->k['sudah'] ?? []));
            if (! $sisa) return $this->hasil('Sudah semua yang cocok aku tampilkan. Coba ubah area atau budget ya.');
            $ids = $sisa;
        }
        if (! $ids) {
            return $this->hasil('Belum ada yang cocok' . ($area ? " di area " . ucwords($area) : '') . ($maks ? ' dengan batas ' . rupiah($maks) : '') . '. Coba longgarkan salah satu syaratnya.');
        }
        $ids = array_slice($ids, 0, 5);
        $this->k['saring'] = compact('jenis', 'area', 'maks', 'kat', 'gratis', 'murah');
        $this->k['sudah'] = $lagi ? array_merge($this->k['sudah'] ?? [], $ids) : $ids;
        $sebutan = ['kuliner' => 'kuliner', 'penginapan' => 'penginapan', 'event' => 'event', 'destinasi' => 'tempat wisata'][$jenis] ?? 'tempat';
        $teks = 'Ini ' . $sebutan . ($kat ? ' ' . mb_strtolower($kat) : '') . ($gratis ? ' gratis' : '') . ($area ? ' di area ' . ucwords($area) : '')
            . ($maks ? ' mulai di bawah ' . rupiah($maks) : '') . ($murah || $lebihMurah ? ', diurutkan dari yang termurah' : '') . ':';
        if ($jenis === 'penginapan') $teks .= "\nTarif kamar berubah menurut tanggal, cek ulang ke hotelnya.";
        if ($jenis === 'event') $teks .= "\nIni perkiraan bulan; tanggal resmi belum diumumkan.";
        return $this->hasil($teks, $this->kartu($ids), ['Yang lain', 'Yang lebih murah', 'Itinerary 2 hari']);
    }

    private function fasilitas(string $t): ?array
    {
        if (! preg_match('/\b(kolam renang|waterpark|spa|gym|sauna|kids club|tenis)\b/', $t, $m)) return null;
        $rows = array_filter($this->items, fn ($i) => str_contains(mb_strtolower((string) $i['fasilitas']), $m[1]));
        if (! $rows) return null;
        uasort($rows, fn ($a, $b) => ($a['harga_min'] ?? PHP_INT_MAX) <=> ($b['harga_min'] ?? PHP_INT_MAX));
        return $this->hasil("Menurut catatanku, yang punya {$m[1]} antara lain (dari yang termurah). Pastikan lagi ke pengelolanya:", $this->kartu(array_slice(array_keys($rows), 0, 5)));
    }

    private function bebas(string $t): array
    {
        $buang = ['yang', 'dan', 'atau', 'ada', 'apa', 'aja', 'saja', 'mau', 'ingin', 'cari', 'tolong', 'dong', 'ya', 'di', 'ke', 'semarang', 'tempat', 'dengan', 'untuk', 'saya', 'aku', 'itu', 'ini'];
        $kata = array_diff(array_filter(explode(' ', $t), fn ($w) => strlen($w) > 2), $buang);
        $skor = [];
        foreach ($this->items as $id => $i) {
            $h = mb_strtolower($i['nama'] . ' ' . $i['alias'] . ' ' . $i['deskripsi'] . ' ' . $i['fakta'] . ' ' . $i['sejarah'] . ' ' . $i['fasilitas']);
            $n = 0;
            foreach ($kata as $w) $n += preg_match('/\b' . preg_quote($w, '/') . '/u', $h);
            if ($n && $n >= count($kata) / 2) $skor[$id] = $n;
        }
        arsort($skor);
        if ($skor) return $this->hasil('Ini yang paling nyambung dengan pertanyaanmu:', $this->kartu(array_slice(array_keys($skor), 0, 4)));
        return $this->hasil('Hmm, itu belum ada di catatanku. Aku paham soal wisata, kuliner, hotel, event, dan rencana perjalanan di Semarang.', [], ['Wisata sejarah', 'Hotel murah', 'Kamu bisa apa?']);
    }

    private function moda(string $t): ?string
    {
        if ($this->ada('mobil|grabcar|gocar|taksi|taxi', $t)) return 'mobil';
        if ($this->ada('ojol|ojek|gojek|goride|grab', $t)) return 'ojol';
        if ($this->ada('bus|bis|brt|trans semarang|angkutan umum|transportasi umum', $t)) return 'bus';
        return null;
    }

    private function titik(string $t, array $sebut): ?array
    {
        foreach (Perencana::TITIK as $k => $v) if (str_contains($t, $k)) return $v;
        if ($this->ada('stasiun', $t)) return Perencana::TITIK['stasiun tawang'];
        foreach ($sebut as $id) if ($this->items[$id]['jenis'] === 'penginapan') return $this->items[$id];
        return null;
    }

    /** "dari X ke Y naik apa / ongkosnya berapa" */
    private function transport(string $t, array $sebut): ?array
    {
        if (! $this->ada('naik apa|transport|ongkos|ojol|ojek|bus|bis|brt|grab|gojek|cara ke|menuju|dari', $t)) return null;
        $titik = [];
        foreach (Perencana::TITIK as $k => $v) if (($p = strpos($t, $k)) !== false) $titik[$p] = $v;
        foreach ($sebut as $id) {
            if (! $this->items[$id]['lat']) continue;
            $n = $this->items[$id];
            $posisi = strpos($t, mb_strtolower($n['nama']));
            foreach (array_filter(explode(',', (string) $n['alias'])) as $al) if ($posisi === false) $posisi = strpos($t, trim($al));
            $titik[$posisi === false ? 500 + count($titik) : $posisi] = $n;
        }
        if (count($titik) < 2) return null;
        ksort($titik);
        [$a, $b] = array_values($titik);
        $orang = max(1, min(50, $this->bacaOrang($t) ?? 1));
        $r = new Perencana($this->items);
        $baris = [];
        $km = 0;
        foreach (['bus', 'ojol', 'mobil'] as $moda) {
            $k = $r->kaki($a, $b, $moda, $orang);
            $km = $k['km'];
            $baris[] = "• {$k['moda']}: " . ($k['biaya'] ? 'sekitar ' . rupiah($k['biaya']) : 'gratis') . ", ±{$k['menit']} menit";
            if ($k['moda'] === 'Jalan kaki') break;
        }
        $teks = "{$a['nama']} → {$b['nama']}, sekitar " . number_format($km, 1, ',', '.') . ' km' . ($orang > 1 ? " ($orang orang)" : '') . ":\n" . implode("\n", $baris)
            . "\nIni perkiraan. Koridor bus dan tarif aplikasi cek lewat tautan rute.";
        $h = $this->hasil($teks, isset($b['id']) ? $this->kartu([$b['id']]) : []);
        $h['tautan'] = ['Lihat rute di Google Maps' => Perencana::ruteMaps($a, $b, 'transit')];
        return $h;
    }

    private function itinerary(array $p): array
    {
        $r = (new Perencana($this->items))->susun($p);
        $this->k['rencana'] = $p;
        $blok = [];
        foreach ($r['blok'] as $b) {
            $ids = []; $jam = []; $baris = [];
            foreach ($b['baris'] as $x) { if ($x['id']) { $ids[] = $x['id']; } $baris[] = $x; }
            $blok[] = ['judul' => "Hari {$b['hari']} · " . rupiah($b['biaya']), 'ids' => $ids, 'baris' => $baris];
        }
        $n = $p['orang'];
        $teks = 'Siap! Rencana ' . count($blok) . " hari untuk $n orang" . ($p['minat'] ? ', tema ' . mb_strtolower($p['minat']) : '')
            . ($p['mulai'] ? ", berangkat dari {$p['mulai']['nama']}" : '') . ".\n\nPerkiraan biaya:\n"
            . '• Tiket masuk: ' . rupiah($r['rinci']['tiket']) . "\n"
            . '• Makan (termasuk sarapan ' . rupiah(Perencana::SARAPAN) . '/orang/hari): ' . rupiah($r['rinci']['makan']) . "\n"
            . '• Transportasi (' . ['bus' => 'Trans Semarang + jalan kaki', 'ojol' => 'ojek online', 'mobil' => 'mobil online'][$r['moda']] . '): ' . rupiah($r['rinci']['transport']) . "\n"
            . ($r['hotel'] ? "• {$r['hotel']['nama']}, {$r['malam']} malam × {$r['kamar']} kamar: " . rupiah($r['rinci']['hotel']) . "\n" : '')
            . 'TOTAL: ' . rupiah($r['total']);
        if ($p['budget']) {
            $teks .= $r['total'] <= $p['budget'] ? "\n✅ Masuk budget " . rupiah($p['budget']) . ', sisa ' . rupiah($p['budget'] - $r['total']) . '.'
                : "\n⚠️ Budget " . rupiah($p['budget']) . ' kurang sekitar ' . rupiah($r['total'] - $p['budget']) . '. Ini sudah versi paling hemat yang bisa kususun; kurangi hari atau orang.';
        }
        if ($r['malam'] > 0 && ! $r['hotel'] && $r['hotelTermurah']) {
            $teks .= "\n\nBelum termasuk penginapan. Yang termurah di catatanku {$r['hotelTermurah']['nama']}, mulai " . rupiah($r['hotelTermurah']['harga_min']) . '/malam.';
        }
        if (! $p['mulai'] && ! $r['hotel']) $teks .= "\nOngkos dari/ke tempat menginapmu belum dihitung. Sebutkan titik awalnya (mis. Stasiun Tawang) biar ikut dihitung.";
        $teks .= "\nOngkos, harga, dan jam adalah perkiraan; cek lagi sebelum berangkat.";
        $this->k['terakhir'] = $blok[0]['ids'][0] ?? null;
        $saran = [$r['moda'] === 'bus' ? 'Kalau naik ojol?' : 'Kalau naik bus?', 'Mulai dari Stasiun Tawang', ($p['hari'] < 5 ? 'Jadi ' . ($p['hari'] + 1) . ' hari' : 'Jadi 2 hari'), 'Budget 500rb'];
        return ['teks' => $teks, 'daftar' => $blok, 'hari' => count($blok), 'saran' => $saran, 'konteks' => $this->k];
    }

    /** Jumlah orang: "4 orang", "4 org", "ber 4", "ber4", "berempat", "kami berlima", "sama 3 teman". */
    private function bacaOrang(string $t): ?int
    {
        if (preg_match('/\b(\d{1,2}) ?(?:orang|org|pax|dewasa)\b/', $t, $m) || preg_match('/\bber ?(\d{1,2})\b/', $t, $m)) return (int) $m[1];
        foreach (['berdua' => 2, 'bertiga' => 3, 'berempat' => 4, 'berlima' => 5, 'berenam' => 6, 'bertujuh' => 7, 'berdelapan' => 8, 'bersembilan' => 9, 'bersepuluh' => 10] as $k => $n) {
            if ($this->ada($k . '\b', $t)) return $n;
        }
        // "sama 3 teman" = 3 teman ditambah penanya.
        if (preg_match('/\b(?:sama|bareng|bersama|dengan) (\d{1,2}) (?:teman|temen|kawan)/', $t, $m)) return (int) $m[1] + 1;
        return $this->ada('sendiri|sendirian|solo', $t) ? 1 : null;
    }

    /** Jumlah hari: "3 hari", "hari jadi 3", "harinya 3", "tambah 1 hari". */
    private function bacaHari(string $t, ?array $lama): ?int
    {
        if ($lama && preg_match('/\b(tambah|nambah|plus|kurang|kurangi)\w* (\d{1,2} )?hari/', $t, $m)) {
            $n = (int) trim($m[2] ?? '') ?: 1;
            return max(1, $lama['hari'] + (str_starts_with($m[1], 'kurang') ? -$n : $n));
        }
        // Bentuk "hari jadi 3" didahulukan, supaya "budget jadi 400 hari jadi 3" tidak membaca "400 hari".
        if (preg_match('/\bhari(?:nya)? (?:(?:jadi|di|ganti|ubah|ke|cuma) )*(\d{1,2})\b(?! ?(?:orang|org|pax|dewasa))/', $t, $m)) return max(1, (int) $m[1]);
        return preg_match('/\b(\d{1,2}) ?hari\b/', $t, $m) ? max(1, (int) $m[1]) : null;
    }

    /** Budget: "200rb", "budget jadi 400" (dianggap ribu), "tambah budget 100". */
    private function bacaBudget(string $t, ?array $lama): ?int
    {
        $n = null;
        if (preg_match('/\b(?:budget|bujet|biaya|dana|uang|duit)(?:nya|ku)?(?: (?:jadi|di|ke|naik|naikin|naikkan|turun|turunin|turunkan|ganti|ubah|cuma|sekitar|sebesar|tambah))* (\d+)\b(?! ?(?:orang|malam))/', $t, $m) && ! ($m[1] <= 31 && preg_match('/\b' . $m[1] . ' ?hari\b/', $t))) {
            $n = (int) $m[1];
            if ($n < 10000) $n *= 1000;
        } elseif (preg_match('/\b(\d{5,9})\b/', $t, $m)) {
            $n = (int) $m[1];
        }
        if ($n && $lama && $lama['budget'] && preg_match('/\b(tambah|nambah)\b.*\b(budget|bujet|dana|uang|duit)|\b(budget|bujet|dana|uang|duit)(nya)? (di)?tambah\b/', $t)) $n += $lama['budget'];
        return $n ?: null;
    }

    /** Rakit permintaan itinerary; kalimat lanjutan ("budget jadi 400", "kalau naik ojol?") mengubah rencana terakhir. */
    private function minta(string $t, array $sebut): ?array
    {
        $lama = $this->k['rencana'] ?? null;
        $hari = $this->bacaHari($t, $lama);
        $budget = $this->bacaBudget($t, $lama);
        $orang = $this->bacaOrang($t);
        $moda = $this->moda($t);
        $mulai = $this->titik($t, $sebut);
        $kataRencana = $this->ada('itinera|itinerari|rencana|susun|jadwal jalan|paket|trip|liburan|wisata|jalan jalan|keliling|main', $t);
        $cariLain = $this->ada('hotel|penginapan|event|festival', $t) && ! $kataRencana && ! ($hari && ($budget || $this->ada('pakai|termasuk|sama', $t)));
        $baru = ! $cariLain && ($this->ada('itinera|itinerari|susun|paket', $t) || $hari || ($budget && $kataRencana));
        $ubah = $lama && ! $cariLain && ($hari || $budget || $orang || $moda || str_contains($t, 'mulai') || $this->ada('lebih hemat|lebih murah|pakai hotel|sama hotel', $t));
        if (! $baru && ! $ubah) return null;
        // Permintaan baru = menyebut wisata/itinerary lagi beserta jumlah harinya. Selain itu, ubah rencana terakhir.
        $segar = $kataRencana && $hari && ! $this->ada('jadi|kalau|klo|kalo|ganti|ubah|tambah', $t);
        $dasar = ($lama && ! $segar) ? $lama : ['hari' => 1, 'orang' => 1, 'budget' => null, 'moda' => null, 'minat' => null, 'mulai' => null, 'hotel' => false];
        if ($hari) $dasar['hari'] = min(5, $hari);
        if ($orang) $dasar['orang'] = max(1, min(20, $orang));
        if ($budget) $dasar['budget'] = $this->ada('per orang|perorang|seorang', $t) ? $budget * $dasar['orang'] : $budget;
        if ($moda) $dasar['moda'] = $moda;
        if ($mulai) $dasar['mulai'] = $mulai;
        if ($this->ada('tanpa hotel|tidak usah hotel|tidak pakai hotel', $t)) $dasar['hotel'] = false;
        elseif ($this->ada('hotel|menginap|penginapan', $t)) $dasar['hotel'] = true;
        foreach (['sejarah' => 'Sejarah', 'religi' => 'Religi', 'alam' => 'Alam', 'keluarga|anak' => 'Keluarga'] as $pola => $v) if ($this->ada($pola, $t)) $dasar['minat'] = $v;
        return $dasar;
    }

}
