<?php
namespace App\Controllers;

use App\Libraries\Katalog;
use CodeIgniter\Exceptions\PageNotFoundException;

class Home extends BaseController
{
    public function index()
    {
        $s = Katalog::semua();
        $pilih = fn (array $nama) => array_values(array_filter(array_map(fn ($n) => current(array_filter($s, fn ($i) => $i['nama'] === $n)), $nama)));
        return view('home', [
            'sorot' => $pilih(['Lawang Sewu', 'Kota Lama', 'Sam Poo Kong']),
            'destinasi' => $pilih(['Lawang Sewu', 'Kota Lama', 'Sam Poo Kong', 'Masjid Agung Jawa Tengah', 'Goa Kreo', 'Vihara Buddhagaya Watugong', 'Pasar Semawis', 'Gereja Blenduk']),
            'kuliner' => array_slice(Katalog::jenis('kuliner'), 0, 8),
            'event' => array_slice(Katalog::eventMendatang(), 0, 4),
            'total' => array_count_values(array_column($s, 'jenis')),
        ]);
    }

    public function daftar(string $jenis)
    {
        if (! isset(Katalog::JENIS[$jenis])) throw PageNotFoundException::forPageNotFound();
        $g = fn ($k) => trim((string) $this->request->getGet($k));
        [$q, $kat, $area, $urut] = [$g('q'), $g('kategori'), $g('area'), $g('urut')];
        $semua = $jenis === 'event' ? Katalog::eventMendatang() : Katalog::jenis($jenis);
        $items = array_values(array_filter($semua, fn ($i) => ($q === '' || mb_stripos($i['nama'] . ' ' . $i['alias'], $q) !== false)
            && ($kat === '' || $i['kategori'] === $kat) && ($area === '' || $i['area'] === $area)));
        $harga = fn ($i) => $i['harga_min'] === null ? PHP_INT_MAX : (int) $i['harga_min'];
        if ($urut === 'az') usort($items, fn ($a, $b) => strnatcasecmp($a['nama'], $b['nama']));
        if ($urut === 'murah') usort($items, fn ($a, $b) => $harga($a) <=> $harga($b));
        if ($urut === 'rating') usort($items, fn ($a, $b) => (float) $b['rating'] <=> (float) $a['rating']);
        $areas = array_unique(array_filter(array_column($semua, 'area')));
        sort($areas);
        return view('list', compact('jenis', 'q', 'kat', 'area', 'urut', 'items', 'areas')
            + ['kategori' => array_count_values(array_filter(array_column($semua, 'kategori'))), 'total' => count($semua)]);
    }

    public function cari()
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 60);
        return view('cari', ['q' => $q, 'items' => Katalog::cari($q)]);
    }

    public function detail(int $id)
    {
        $i = Katalog::semua()[$id] ?? throw PageNotFoundException::forPageNotFound();
        $db = db_connect();
        return view('detail', [
            'i' => $i,
            'judul' => $i['nama'],
            'deskripsi' => $i['deskripsi'] ?: null,
            'pakaiPeta' => (bool) $i['lat'],
            'dekat' => Katalog::dekat($i, 4),
            'galeri' => $db->table('galeri')->where('item_id', $id)->get()->getResultArray(),
            'ulasan' => $db->table('ulasan u')->select('u.*, us.nama')->join('users us', 'us.id = u.user_id')->where('item_id', $id)->orderBy('u.dibuat', 'DESC')->get()->getResultArray(),
            'rencana' => session('uid') ? $db->table('rencana')->where('user_id', session('uid'))->get()->getResultArray() : [],
        ]);
    }

    public function peta()
    {
        return view('peta', ['judul' => 'Peta wisata', 'pakaiPeta' => true, 'items' => array_values(array_filter(Katalog::semua(), fn ($i) => $i['lat'] && $i['jenis'] !== 'event'))]);
    }

    public function ics(int $id)
    {
        $i = Katalog::semua()[$id] ?? null;
        if (! $i || $i['jenis'] !== 'event' || ! $i['tanggal_mulai']) throw PageNotFoundException::forPageNotFound();
        $bersih = fn ($t) => str_replace([',', ';', "\r", "\n"], ['\,', '\;', '', ' '], (string) $t);
        $isi = implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Jelajah Semarang//ID', 'BEGIN:VEVENT', "UID:event-$id@jelajahsemarang",
            'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'DTSTART;VALUE=DATE:' . date('Ymd', strtotime($i['tanggal_mulai'])),
            'SUMMARY:' . $bersih($i['nama']), 'LOCATION:' . $bersih($i['alamat']), 'END:VEVENT', 'END:VCALENDAR']) . "\r\n";
        return $this->response->download("event-$id.ics", $isi);
    }

    public function bagikan(string $kode)
    {
        $db = db_connect();
        $r = $db->table('rencana')->where('bagikan', $kode)->get()->getRowArray();
        if (! $r) throw PageNotFoundException::forPageNotFound();
        $hari = [];
        foreach ($db->table('rencana_item')->where('rencana_id', $r['id'])->orderBy('hari')->orderBy('id')->get()->getResultArray() as $x) {
            if (isset(Katalog::semua()[$x['item_id']])) $hari[$x['hari']][] = Katalog::semua()[$x['item_id']];
        }
        return view('bagikan', ['r' => $r, 'hari' => $hari]);
    }

    public function tentang() { return view('halaman', ['hal' => 'tentang']); }
    public function privasi() { return view('halaman', ['hal' => 'privasi']); }
    public function offline() { return view('halaman', ['hal' => 'offline']); }
    public function bantuan() { return view('bantuan', ['faq' => db_connect()->table('faq')->get()->getResultArray()]); }

    public function masukan()
    {
        if (! service('throttler')->check(md5('masukan' . $this->request->getIPAddress()), 3, MINUTE)) {
            return redirect()->back()->withInput()->with('pesan', 'Terlalu cepat. Coba lagi sebentar.')->with('gagal', true);
        }
        if (! $this->validate(['nama' => 'required|max_length[100]', 'email' => 'permit_empty|valid_email|max_length[150]', 'isi' => 'required|min_length[5]|max_length[1000]'])) {
            return redirect()->back()->withInput()->with('pesan', 'Isi nama dan pesan (minimal 5 huruf) dengan benar.')->with('gagal', true);
        }
        db_connect()->table('masukan')->insert(['nama' => $this->request->getPost('nama'), 'email' => $this->request->getPost('email') ?: null, 'isi' => $this->request->getPost('isi')]);
        return redirect()->to('bantuan')->with('pesan', 'Terima kasih, pesanmu sudah diterima.');
    }

    public function kredit()
    {
        return view('kredit', ['foto' => db_connect()->table('galeri g')->select('g.*, i.nama')->join('items i', 'i.id = g.item_id')->orderBy('i.nama')->get()->getResultArray()]);
    }

    public function sitemap()
    {
        $url = ['/', 'list/destinasi', 'list/kuliner', 'list/penginapan', 'list/event', 'peta', 'tentang', 'bantuan', 'privasi'];
        foreach (array_keys(Katalog::semua()) as $id) $url[] = "detail/$id";
        $x = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($url as $u) $x .= '<url><loc>' . esc(site_url($u)) . '</loc></url>';
        return $this->response->setContentType('application/xml')->setBody($x . '</urlset>');
    }
}
