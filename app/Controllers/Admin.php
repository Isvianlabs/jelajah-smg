<?php
namespace App\Controllers;

class Admin extends BaseController
{
    public function _remap($method, ...$params)
    {
        if (session('role') !== 'admin') return redirect()->to('login')->with('pesan', 'Khusus admin.');
        if (! in_array($method, ['index', 'form', 'simpan', 'hapus', 'masukan', 'hapusfoto', 'hapusulasan'], true)) return redirect()->to('admin');
        return $this->$method(...$params);
    }

    private function index()
    {
        $db = db_connect();
        $jenis = (string) $this->request->getGet('jenis');
        $q = trim((string) $this->request->getGet('q'));
        $hitung = [];
        foreach (['destinasi', 'kuliner', 'penginapan', 'event'] as $j) $hitung[$j] = $db->table('items')->where('jenis', $j)->countAllResults();
        $hitung['member'] = $db->table('users')->where('role', 'member')->countAllResults();
        $t = $db->table('items')->orderBy('jenis')->orderBy('nama');
        if ($jenis !== '') $t->where('jenis', $jenis);
        if ($q !== '') $t->like('nama', $q);
        return view('admin', ['items' => $t->get()->getResultArray(), 'hitung' => $hitung, 'jenis' => $jenis, 'q' => $q]);
    }

    private function form($id = 0)
    {
        $db = db_connect();
        return view('form', ['i' => $db->table('items')->where('id', (int) $id)->get()->getRowArray() ?? [],
            'galeri' => $db->table('galeri')->where('item_id', (int) $id)->get()->getResultArray()]);
    }

    private function simpan()
    {
        $ok = $this->validate(['nama' => 'required|max_length[150]', 'jenis' => 'required|in_list[destinasi,kuliner,penginapan,event]',
            'lat' => 'permit_empty|decimal', 'lng' => 'permit_empty|decimal', 'harga_min' => 'permit_empty|is_natural',
            'website' => 'permit_empty|valid_url_strict', 'tanggal_mulai' => 'permit_empty|valid_date[Y-m-d]', 'bulan' => 'permit_empty|is_natural_no_zero|less_than[13]']);
        if (! $ok) return redirect()->back()->withInput()->with('pesan', 'Periksa isian: nama dan jenis wajib; angka, tanggal, dan tautan harus valid.');
        $data = [];
        foreach (['jenis', 'nama', 'kategori', 'deskripsi', 'alamat', 'waktu', 'harga', 'area', 'fakta', 'sejarah', 'tips', 'lat', 'lng', 'harga_min', 'telepon', 'website', 'fasilitas', 'alias', 'tanggal_mulai', 'bulan'] as $k) {
            $v = trim((string) $this->request->getPost($k));
            $data[$k] = $v === '' ? null : $v;
        }
        $foto = $this->request->getFile('foto');
        if ($foto && $foto->isValid()) {
            if (! $this->validate(['foto' => 'is_image[foto]|mime_in[foto,image/jpeg,image/png,image/webp]|max_size[foto,2048]'])) {
                return redirect()->back()->withInput()->with('pesan', 'Foto harus JPG, PNG, atau WEBP, maksimal 2 MB.');
            }
            $data['foto'] = $foto->getRandomName();
            $foto->move(FCPATH . 'uploads', $data['foto']);
            $baru = $data['foto'];
        }
        $t = db_connect()->table('items');
        $id = (int) $this->request->getPost('id');
        $id ? $t->update($data, ['id' => $id]) : $t->insert($data);
        $id = $id ?: db_connect()->insertID();
        $kredit = trim((string) $this->request->getPost('kredit')) ?: null;
        if (isset($baru)) db_connect()->table('galeri')->insert(['item_id' => $id, 'foto' => $baru, 'kredit' => $kredit]);
        foreach ($this->request->getFileMultiple('galeri') ?? [] as $g) {
            if (! $g->isValid() || $g->getSize() > 2097152 || ! in_array($g->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) continue;
            $nama = $g->getRandomName();
            $g->move(FCPATH . 'uploads', $nama);
            db_connect()->table('galeri')->insert(['item_id' => $id, 'foto' => $nama, 'kredit' => $kredit]);
        }
        return redirect()->to('admin')->with('pesan', 'Data disimpan.');
    }

    private function hapus()
    {
        db_connect()->table('items')->delete(['id' => (int) $this->request->getPost('id')]);
        return redirect()->to('admin')->with('pesan', 'Data dihapus.');
    }

    private function masukan()
    {
        return view('admin_masukan', ['pesan' => db_connect()->table('masukan')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray()]);
    }

    private function hapusfoto()
    {
        $db = db_connect();
        if ($f = $db->table('galeri')->where('id', (int) $this->request->getPost('foto_id'))->get()->getRowArray()) {
            $db->table('galeri')->delete(['id' => $f['id']]);
            $lain = $db->table('galeri')->where('item_id', $f['item_id'])->get()->getRowArray();
            $db->table('items')->where(['id' => $f['item_id'], 'foto' => $f['foto']])->update(['foto' => $lain['foto'] ?? null]);
            if (! $db->table('galeri')->where('foto', $f['foto'])->countAllResults()) {
                $p = FCPATH . 'uploads/' . basename($f['foto']);
                if (is_file($p)) unlink($p);
            }
            return redirect()->to('admin/form/' . $f['item_id'])->with('pesan', 'Foto dihapus.');
        }
        return redirect()->to('admin');
    }

    private function hapusulasan()
    {
        db_connect()->table('ulasan')->delete(['id' => (int) $this->request->getPost('id')]);
        return redirect()->back()->with('pesan', 'Ulasan dihapus.');
    }
}
