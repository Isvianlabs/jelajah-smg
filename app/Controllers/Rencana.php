<?php
namespace App\Controllers;

use App\Libraries\Katalog;

class Rencana extends BaseController
{
    public function _remap($method, ...$params)
    {
        if (! session('uid')) return redirect()->to('login')->with('pesan', 'Masuk dulu untuk menyimpan rencana.');
        if (! in_array($method, ['index', 'buat', 'simpanchat', 'tambah', 'hapus', 'hapusitem', 'bagi'], true)) return redirect()->to('rencana');
        return $this->$method(...$params);
    }

    private function milik($id): ?array
    {
        return db_connect()->table('rencana')->where(['id' => (int) $id, 'user_id' => session('uid')])->get()->getRowArray();
    }

    private function index()
    {
        $db = db_connect();
        $list = $db->table('rencana')->where('user_id', session('uid'))->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($list as &$r) {
            $r['hari'] = [];
            $r['biaya'] = 0;
            foreach ($db->table('rencana_item')->where('rencana_id', $r['id'])->orderBy('hari')->orderBy('id')->get()->getResultArray() as $x) {
                if (! $i = Katalog::semua()[$x['item_id']] ?? null) continue;
                $r['hari'][$x['hari']][] = $i + ['baris' => $x['id']];
                if ($i['jenis'] !== 'penginapan') $r['biaya'] += (int) $i['harga_min'] * $r['orang'];
            }
        }
        return view('rencana', ['list' => $list]);
    }

    private function buat()
    {
        $judul = mb_substr(trim((string) $this->request->getPost('judul')), 0, 150);
        $tgl = (string) $this->request->getPost('tanggal');
        if ($judul !== '') db_connect()->table('rencana')->insert(['user_id' => session('uid'), 'judul' => $judul,
            'tanggal' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) ? $tgl : null,
            'orang' => max(1, min(50, (int) $this->request->getPost('orang')))]);
        return redirect()->to('rencana');
    }

    private function simpanchat()
    {
        $draf = (session('warak_draf') ?? [])[(string) $this->request->getPost('kode')] ?? null;
        if (! $draf) return redirect()->to('rencana')->with('pesan', 'Itinerary itu sudah kedaluwarsa. Minta Si Warak susun ulang, lalu simpan.')->with('gagal', true);
        $db = db_connect();
        // Database lama belum punya kolom rincian: tambahkan otomatis.
        if (! $db->fieldExists('rincian', 'rencana')) {
            \Config\Database::forge()->addColumn('rencana', ['rincian' => ['type' => 'MEDIUMTEXT', 'null' => true]]);
            $db->resetDataCache();
        }
        $db->table('rencana')->insert(['user_id' => session('uid'), 'judul' => 'Itinerary ' . count($draf['blok']) . ' hari dari Si Warak',
            'orang' => $draf['orang'], 'rincian' => json_encode($draf, JSON_UNESCAPED_UNICODE)]);
        return redirect()->to('rencana')->with('pesan', 'Itinerary lengkap tersimpan.');
    }

    private function tambah()
    {
        $id = (int) $this->request->getPost('rencana_id');
        $item = (int) $this->request->getPost('item_id');
        if (! $this->milik($id) || ! isset(Katalog::semua()[$item])) return redirect()->to('rencana');
        db_connect()->table('rencana_item')->insert(['rencana_id' => $id, 'item_id' => $item, 'hari' => max(1, min(14, (int) $this->request->getPost('hari')))]);
        return redirect()->to('rencana')->with('pesan', 'Ditambahkan ke rencana.');
    }

    private function bagi()
    {
        $r = $this->milik($this->request->getPost('id'));
        if (! $r) return redirect()->to('rencana');
        $kode = $r['bagikan'] ? null : bin2hex(random_bytes(12));
        db_connect()->table('rencana')->update(['bagikan' => $kode], ['id' => $r['id']]);
        return redirect()->to('rencana')->with('pesan', $kode ? 'Tautan bagikan aktif.' : 'Tautan bagikan dimatikan.');
    }

    private function hapus()
    {
        if ($r = $this->milik($this->request->getPost('id'))) db_connect()->table('rencana')->delete(['id' => $r['id']]);
        return redirect()->to('rencana');
    }

    private function hapusitem()
    {
        $db = db_connect();
        $row = $db->table('rencana_item')->where('id', (int) $this->request->getPost('id'))->get()->getRowArray();
        if ($row && $this->milik($row['rencana_id'])) $db->table('rencana_item')->delete(['id' => $row['id']]);
        return redirect()->to('rencana');
    }
}
