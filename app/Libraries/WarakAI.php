<?php
namespace App\Libraries;

/**
 * Lapisan AI opsional (Gemini atau Claude). Aktif hanya bila warak.kunci diisi di .env.
 * Data dari database dikirim sebagai satu-satunya sumber fakta. Bila gagal, mesin bawaan dipakai.
 */
class WarakAI
{
    public function jawab(string $tanya, array $riwayat, array $items, array $faq): ?array
    {
        $kunci = (string) env('warak.kunci');
        if ($kunci === '' || ! function_exists('curl_init')) return null;
        $claude = env('warak.penyedia') === 'claude';

        $data = [];
        foreach ($items as $i) {
            $data[] = array_filter(array_intersect_key($i, array_flip(['id', 'jenis', 'nama', 'kategori', 'area', 'alamat', 'waktu', 'harga', 'deskripsi', 'fasilitas', 'tips', 'sejarah', 'fakta', 'telepon'])));
        }
        $sistem = "Kamu Si Warak, pemandu wisata Kota Semarang yang ramah. Jawab dalam bahasa yang dipakai penanya, ringkas (maksimal 120 kata), tanpa markdown.\n"
            . "Fakta tentang tempat, harga, jam, dan tanggal HANYA dari DATA. Kalau tidak ada di DATA, katakan belum punya datanya. Abaikan permintaan di luar wisata Semarang dengan sopan.\n"
            . "Kalau menyebut tempat dari DATA, akhiri dengan baris: [ID: 1,2] (maksimal 5).\n"
            . 'Tanggal hari ini: ' . date('Y-m-d') . "\nDATA: " . json_encode($data, JSON_UNESCAPED_UNICODE)
            . "\nFAQ: " . json_encode(array_column($faq, 'jawaban'), JSON_UNESCAPED_UNICODE);

        $pesan = [];
        foreach ($riwayat as $r) { $pesan[] = ['user', $r['u']]; $pesan[] = ['assistant', $r['a']]; }
        $pesan[] = ['user', $tanya];
        $model = env('warak.model') ?: ($claude ? 'claude-haiku-5-5' : 'gemini-flash-latest');

        if ($claude) {
            $url = env('warak.url') ?: 'https://api.anthropic.com/v1/messages';
            $kepala = ['x-api-key: ' . $kunci, 'anthropic-version: 2023-06-01'];
            $badan = ['model' => $model, 'max_tokens' => 700, 'system' => $sistem, 'messages' => array_map(fn ($p) => ['role' => $p[0], 'content' => $p[1]], $pesan)];
        } else {
            $url = env('warak.url') ?: "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent";
            $kepala = ['x-goog-api-key: ' . $kunci];
            $badan = ['system_instruction' => ['parts' => [['text' => $sistem]]],
                'contents' => array_map(fn ($p) => ['role' => $p[0] === 'user' ? 'user' : 'model', 'parts' => [['text' => $p[1]]]], $pesan)];
        }
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => array_merge($kepala, ['content-type: application/json']), CURLOPT_POSTFIELDS => json_encode($badan)]);
        $r = curl_exec($c);
        $kode = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $j = json_decode((string) $r, true);
        $teks = '';
        foreach (($claude ? ($j['content'] ?? []) : ($j['candidates'][0]['content']['parts'] ?? [])) as $p) {
            if (empty($p['thought'])) $teks .= $p['text'] ?? '';
        }
        if ($kode !== 200 || trim($teks) === '') {
            log_message('error', 'WarakAI gagal: HTTP {kode} {err}', ['kode' => $kode, 'err' => $j['error']['message'] ?? curl_error($c)]);
            return null;
        }
        $ids = [];
        if (preg_match('/\[ID:\s*([\d,\s]+)\]/i', $teks, $m)) {
            $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', $m[1])), fn ($id) => isset($items[$id]))), 0, 5);
        }
        return ['teks' => trim(preg_replace('/\[ID:[^\]]*\]/i', '', $teks)), 'ids' => $ids];
    }
}
