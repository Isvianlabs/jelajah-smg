<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Mengunduh foto berlisensi bebas dari Wikimedia Commons beserta kreditnya.
 * Pertama mencoba judul di database/foto.json, lalu pencarian nama tempat.
 */
class FotoAmbil extends BaseCommand
{
    protected $group = 'Jelajah';
    protected $name = 'foto:ambil';
    protected $description = 'Unduh foto tempat dari Wikimedia Commons (butuh internet).';
    protected $usage = 'foto:ambil [--maks 3]';
    private const UA = 'JelajahSemarang/1.0 (aplikasi panduan wisata; tugas)';

    public function run(array $params)
    {
        if (! function_exists('curl_init')) return CLI::error('Ekstensi PHP curl belum aktif.');
        $api = env('foto.api') ?: 'https://commons.wikimedia.org/w/api.php';
        $maks = max(1, min(5, (int) (CLI::getOption('maks') ?: 3)));
        $daftar = json_decode(file_get_contents(ROOTPATH . 'database/foto.json'), true) ?: [];
        $db = db_connect();
        $total = 0;
        $kosong = [];
        foreach ($db->table('items')->orderBy('id')->get()->getResultArray() as $i) {
            if ($i['foto']) continue;
            $hasil = [];
            if (! empty($daftar[$i['nama']])) {
                $hasil = $this->info($api, ['titles' => implode('|', array_slice($daftar[$i['nama']], 0, $maks))]);
            }
            // Pencarian otomatis hanya untuk tempat wisata; judul file harus memuat seluruh kata nama.
            if (! $hasil && $i['jenis'] !== 'event') {
                $cari = $this->info($api, ['generator' => 'search', 'gsrsearch' => $i['nama'] . ' Semarang filetype:bitmap', 'gsrnamespace' => 6, 'gsrlimit' => 10]);
                $kata = array_filter(preg_split('/\W+/', mb_strtolower($i['nama'])), fn ($k) => strlen($k) > 2 && ! in_array($k, ['semarang', 'hotel'], true));
                $hasil = array_filter($cari, function ($f) use ($kata) {
                    foreach ($kata as $k) if (! str_contains(mb_strtolower($f['judul']), $k)) return false;
                    return (bool) $kata;
                });
            }
            $n = 0;
            foreach ($hasil as $f) {
                if ($n >= $maks) break;
                $isi = $this->ambil($f['url']);
                $info = $isi ? @getimagesizefromstring($isi) : false;
                $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
                if (! $ext) continue;
                $nama = 'wm-' . $i['id'] . '-' . substr(md5($f['judul']), 0, 8) . '.' . $ext;
                file_put_contents(FCPATH . 'uploads/' . $nama, $isi);
                $db->table('galeri')->insert(['item_id' => $i['id'], 'foto' => $nama, 'kredit' => $f['kredit'], 'lisensi' => $f['lisensi'], 'sumber' => $f['halaman']]);
                if ($n++ === 0) $db->table('items')->update(['foto' => $nama], ['id' => $i['id']]);
                $total++;
                sleep(1);
            }
            CLI::write(($n ? "[$n foto] " : '[kosong] ') . $i['nama'], $n ? 'green' : 'yellow');
            if (! $n) $kosong[] = $i['nama'];
        }
        CLI::write("\nSelesai: $total foto diunduh. Periksa hasilnya lewat Admin, hapus yang kurang tepat.", 'green');
        if ($kosong) CLI::write(count($kosong) . ' tempat belum punya foto (tampil dengan ilustrasi). Unggah lewat Admin Panel.');
    }

    private function info(string $api, array $q): array
    {
        $url = $api . '?' . http_build_query($q + ['action' => 'query', 'format' => 'json', 'prop' => 'imageinfo',
            'iiprop' => 'url|extmetadata|mime', 'iiurlwidth' => 1280]);
        $data = json_decode((string) $this->ambil($url), true);
        $out = [];
        foreach ($data['query']['pages'] ?? [] as $p) {
            $ii = $p['imageinfo'][0] ?? null;
            if (! $ii) continue;
            $m = $ii['extmetadata'] ?? [];
            $lisensi = $m['LicenseShortName']['value'] ?? '';
            if (! preg_match('/^(CC|Public domain|No restrictions)/i', $lisensi)) continue;
            $out[] = ['judul' => $p['title'], 'url' => $ii['thumburl'] ?? $ii['url'], 'halaman' => $ii['descriptionurl'] ?? '',
                'lisensi' => mb_substr($lisensi, 0, 80), 'kredit' => mb_substr(trim(html_entity_decode(strip_tags($m['Artist']['value'] ?? 'Wikimedia Commons'))), 0, 255)];
        }
        return $out;
    }

    private function ambil(string $url): ?string
    {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => self::UA]);
        $r = curl_exec($c);
        $kode = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        if ($r === false) CLI::write('  gagal mengambil: ' . curl_error($c), 'red');
        return $r !== false && $kode === 200 ? $r : null;
    }
}
