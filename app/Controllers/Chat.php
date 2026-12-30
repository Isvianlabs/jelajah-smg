<?php
namespace App\Controllers;

use App\Libraries\Katalog;
use App\Libraries\Warak;
use App\Libraries\WarakAI;

class Chat extends BaseController
{
    public function kirim()
    {
        $teks = trim(mb_substr((string) $this->request->getPost('pesan'), 0, 300));
        if ($teks === '') return $this->response->setStatusCode(422)->setJSON(['teks' => 'Tulis dulu pertanyaannya ya.']);
        if (! service('throttler')->check(md5('chat' . $this->request->getIPAddress()), 20, MINUTE)) {
            return $this->response->setStatusCode(429)->setJSON(['teks' => 'Pelan-pelan ya, coba lagi sebentar.']);
        }
        $s = session();
        $konteks = $s->get('warak') ?? [];
        $riwayat = $s->get('warak_riwayat') ?? [];
        $faq = db_connect()->table('faq')->get()->getResultArray();

        $mesin = new Warak(array_values(Katalog::semua()), $faq, $konteks);
        $jawab = $mesin->jawab($teks);
        $sumber = 'bawaan';
        // Itinerary tetap dari mesin bawaan (rute terurut); sisanya boleh dijawab AI bila kunci dipasang.
        if (! $jawab['hari'] && empty($jawab['tautan']) && ($ai = (new WarakAI())->jawab($teks, $riwayat, Katalog::semua(), $faq))) {
            $jawab['teks'] = $ai['teks'];
            $jawab['daftar'] = [['judul' => '', 'ids' => $ai['ids']]];
            if ($ai['ids']) { $jawab['konteks']['terakhir'] = $ai['ids'][0]; $jawab['konteks']['tampil'] = $ai['ids']; }
            $sumber = 'ai';
        }
        $riwayat[] = ['u' => $teks, 'a' => $jawab['teks']];
        $s->set(['warak' => $jawab['konteks'], 'warak_riwayat' => array_slice($riwayat, -5)]);

        $blok = $this->blok($jawab['daftar']);
        // Itinerary utuh disimpan di sesi server, supaya tombol "Simpan" menyimpan persis yang tampil.
        $kode = null;
        if ($jawab['hari']) {
            $kode = bin2hex(random_bytes(8));
            $draf = $s->get('warak_draf') ?? [];
            $draf[$kode] = ['ringkasan' => $jawab['teks'], 'blok' => $blok, 'orang' => $jawab['konteks']['rencana']['orang'] ?? 1];
            $s->set('warak_draf', array_slice($draf, -8, null, true));
        }

        return $this->response->setJSON([
            'simpan' => $kode, 'teks' => $jawab['teks'], 'blok' => $blok, 'hari' => $jawab['hari'],
            'saran' => $jawab['saran'], 'sumber' => $sumber, 'tautan' => $jawab['tautan'] ?? [],
        ]);
    }

    public function reset()
    {
        session()->remove(['warak', 'warak_riwayat']);
        return $this->response->setJSON(['ok' => true]);
    }

    /** Satu baris itinerary: ongkos menuju tempat itu + biaya di tempat. */
    private function langkah(array $x): array
    {
        $i = $x['id'] ? Katalog::semua()[$x['id']] : null;
        $k = $x['kaki'];
        $info = $x['jenis'] === 'info' ? '' : ($x['biaya'] ? ($x['jenis'] === 'tiket' ? 'Tiket ' : 'Makan ') . rupiah($x['biaya']) : 'Gratis');
        return ['id' => $x['id'], 'nama' => $x['nama'], 'jam' => $x['jam'], 'info' => $info,
            'foto' => $i && $i['foto'] ? base_url('uploads/' . rawurlencode($i['foto'])) : null, 'url' => $i ? site_url('detail/' . $x['id']) : null,
            'kaki' => $k ? ['teks' => $k['moda'] . ' · ' . number_format($k['km'], 1, ',', '.') . ' km · ±' . $k['menit'] . ' mnt · ' . ($k['biaya'] ? rupiah($k['biaya']) : 'gratis'), 'rute' => $k['rute']] : null];
    }

    private function blok(array $daftar): array
    {
        $s = Katalog::semua();
        $out = [];
        foreach ($daftar as $b) {
            if (isset($b['baris'])) { $out[] = ['judul' => $b['judul'], 'daftar' => array_map(fn ($x) => $this->langkah($x), $b['baris'])]; continue; }
            $isi = [];
            foreach ($b['ids'] as $n => $id) {
                if (! $i = $s[$id] ?? null) continue;
                $isi[] = ['id' => (int) $id, 'nama' => $i['nama'], 'jam' => $b['jam'][$n] ?? '',
                    'info' => implode(' · ', array_filter([$i['kategori'], $i['area'], $i['jenis'] === 'event' ? $i['waktu'] : harga_ringkas($i)])),
                    'foto' => $i['foto'] ? base_url('uploads/' . rawurlencode($i['foto'])) : null, 'url' => site_url("detail/$id")];
            }
            if ($isi) $out[] = ['judul' => $b['judul'], 'daftar' => $isi];
        }
        return $out;
    }
}
