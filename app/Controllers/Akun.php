<?php
namespace App\Controllers;

use App\Libraries\Katalog;

class Akun extends BaseController
{
    private function wajibMasuk() { return redirect()->to('login')->with('pesan', 'Masuk dulu ya.'); }

    public function favorit()
    {
        if (! session('uid')) return $this->wajibMasuk();
        return view('favorit', ['items' => array_values(array_intersect_key(Katalog::semua(), array_flip(Katalog::favoritIds())))]);
    }

    public function ubahFavorit(int $id)
    {
        if (! session('uid')) return $this->wajibMasuk();
        if (! isset(Katalog::semua()[$id])) return redirect()->to('/');
        $t = db_connect()->table('favorit');
        $kunci = ['user_id' => session('uid'), 'item_id' => $id];
        $ada = in_array($id, Katalog::favoritIds(), true);
        $ada ? $t->delete($kunci) : $t->insert($kunci);
        if ($this->request->isAJAX()) return $this->response->setJSON(['favorit' => ! $ada]);
        return redirect()->to("detail/$id");
    }

    public function ulas(int $id)
    {
        if (! session('uid')) return $this->wajibMasuk();
        if (! isset(Katalog::semua()[$id])) return redirect()->to('/');
        if (! $this->validate(['rating' => 'required|in_list[1,2,3,4,5]', 'komentar' => 'permit_empty|max_length[600]'])) {
            return redirect()->to("detail/$id")->with('pesan', 'Pilih bintang 1 sampai 5.')->with('gagal', true);
        }
        $t = db_connect()->table('ulasan');
        $kunci = ['user_id' => session('uid'), 'item_id' => $id];
        $data = ['rating' => (int) $this->request->getPost('rating'), 'komentar' => trim((string) $this->request->getPost('komentar')) ?: null];
        (clone $t)->where($kunci)->countAllResults() ? $t->update($data, $kunci) : $t->insert($kunci + $data);
        return redirect()->to("detail/$id")->with('pesan', 'Ulasanmu tersimpan.');
    }
}
