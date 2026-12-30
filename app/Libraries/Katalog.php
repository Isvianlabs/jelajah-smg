<?php
namespace App\Libraries;

/** Akses data tempat beserta rating. */
class Katalog
{
    public const JENIS = ['destinasi' => 'Destinasi', 'kuliner' => 'Kuliner', 'penginapan' => 'Penginapan', 'event' => 'Event'];
    private static ?array $cache = null;

    /** Semua item, berindeks id, lengkap dengan rating. */
    public static function semua(): array
    {
        if (self::$cache !== null) return self::$cache;
        $db = db_connect();
        $rows = $db->table('items i')->select('i.*, AVG(u.rating) AS rating, COUNT(u.id) AS jml_ulasan')
            ->join('ulasan u', 'u.item_id = i.id', 'left')->groupBy('i.id')->orderBy('i.id')->get()->getResultArray();
        return self::$cache = array_column($rows, null, 'id');
    }

    public static function jenis(string $j): array { return array_values(array_filter(self::semua(), fn ($i) => $i['jenis'] === $j)); }

    public static function cari(string $q): array
    {
        $kata = array_filter(explode(' ', mb_strtolower(trim($q))));
        if (! $kata) return [];
        return array_values(array_filter(self::semua(), function ($i) use ($kata) {
            $h = mb_strtolower(implode(' ', [$i['nama'], $i['alias'], $i['jenis'], $i['kategori'], $i['area'], $i['alamat'], $i['deskripsi']]));
            foreach ($kata as $k) if (! str_contains($h, $k)) return false;
            return true;
        }));
    }

    /** Terdekat dari satu item (km disertakan). */
    public static function dekat(array $asal, int $n = 4, ?string $jenis = null): array
    {
        $out = [];
        foreach (self::semua() as $i) {
            if ($i['id'] == $asal['id'] || $i['jenis'] === 'event' || ($jenis && $i['jenis'] !== $jenis)) continue;
            if (($km = jarak_km($asal, $i)) !== null) $out[] = $i + ['km' => $km];
        }
        usort($out, fn ($a, $b) => $a['km'] <=> $b['km']);
        return array_slice($out, 0, $n);
    }

    /** Event diurutkan dari bulan terdekat. */
    public static function eventMendatang(): array
    {
        $e = self::jenis('event');
        usort($e, fn ($a, $b) => urutan_event($a) <=> urutan_event($b));
        return $e;
    }

    public static function favoritIds(): array
    {
        if (! session('uid')) return [];
        return array_map('intval', array_column(db_connect()->table('favorit')->where('user_id', session('uid'))->get()->getResultArray(), 'item_id'));
    }
}
