<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Kode produk lama dari data awal ("q1", "p15", "pg3", …) diganti kode yang bermakna, diturunkan dari SKU variannya
 * (mis. varian AT-PT-NEEM-100 dan AT-PT-NEEM-250R → produk AT-PT-NEEM). Tautan "produk terkait" di artikel ikut diperbarui.
 * Dipanggil migrasi dan seeder; aman dijalankan berulang.
 */
class KodeProduk
{
    public static function rapikan(): int
    {
        $dipakai = DB::table('products')->pluck('code')->map(fn ($c) => strtoupper((string) $c))->flip()->all();
        $ganti = [];
        foreach (DB::table('products')->get(['id', 'code']) as $p) {
            if (! preg_match('/^[a-z]{1,3}\d+$/i', (string) $p->code)) {
                continue;
            }
            $sku = DB::table('product_variants')->where('product_id', $p->id)->orderBy('sort')->pluck('sku')->filter()->map(fn ($s) => explode('-', strtoupper($s)))->values();
            if ($sku->isEmpty()) {
                continue;
            }
            $awal = $sku[0];
            foreach ($sku as $seg) {
                $n = 0;
                while ($n < count($awal) && $n < count($seg) && $awal[$n] === $seg[$n]) {
                    $n++;
                }
                $awal = array_slice($awal, 0, $n);
            }
            if ($sku->count() === 1 && count($awal) > 3) {
                array_pop($awal);
            }
            if (count($awal) < 2) {
                continue;
            }
            $kode = $dasar = implode('-', $awal);
            $i = 2;
            while (isset($dipakai[$kode])) {
                $kode = $dasar.'-'.$i++;
            }
            $dipakai[$kode] = true;
            DB::table('products')->where('id', $p->id)->update(['code' => $kode]);
            $ganti[$p->code] = $kode;
        }
        if (! $ganti) {
            return 0;
        }
        foreach (DB::table('articles')->whereNotNull('related_products')->get(['id', 'related_products']) as $a) {
            $lama = json_decode((string) $a->related_products, true);
            if (! is_array($lama)) {
                continue;
            }
            $baru = array_map(fn ($c) => $ganti[$c] ?? $c, $lama);
            if ($baru !== $lama) {
                DB::table('articles')->where('id', $a->id)->update(['related_products' => json_encode(array_values($baru))]);
            }
        }

        return count($ganti);
    }
}
