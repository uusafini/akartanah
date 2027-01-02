<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Recipe;

/**
 * Saran harga jual dari HPP, per saluran penjualan (Pengaturan situs › Harga jual).
 * - Langsung (website/WhatsApp) dan marketplace: harga = (HPP + biaya per pesanan) ÷ (1 − target margin − potongan %).
 * - Reseller: harga website × (1 − diskon reseller); dicek terhadap margin minimum.
 */
class Harga
{
    public const BAWAAN = [
        ['nama' => 'Website / WhatsApp', 'jenis' => 'langsung', 'potongan' => 0, 'biaya' => 0, 'margin' => 40],
        ['nama' => 'Reseller', 'jenis' => 'reseller', 'potongan' => 25, 'biaya' => 0, 'margin' => 15],
        ['nama' => 'Shopee', 'jenis' => 'marketplace', 'potongan' => 14, 'biaya' => 1250, 'margin' => 40],
        ['nama' => 'Tokopedia / TikTok Shop', 'jenis' => 'marketplace', 'potongan' => 12, 'biaya' => 0, 'margin' => 40],
    ];

    /** Hanya Owner dan Superadmin yang boleh mengubah harga jual (izin produk.harga). */
    public static function bolehUbah(): bool
    {
        return (bool) auth()->user()?->can('produk.harga');
    }

    /** Saluran utama (website / WhatsApp) sebagai acuan target margin. */
    public static function saluranUtama(): array
    {
        $s = self::saluran();

        return collect($s)->firstWhere('jenis', 'langsung') ?? $s[0];
    }

    /**
     * Periksa harga satu varian terhadap HPP dan target margin website.
     * @return array{hpp:?float,margin:?float,target:float,saran:?int,status:string}
     *   status: 'kosong' (belum ada harga), 'rugi' (di bawah HPP), 'tipis' (di bawah target), 'aman', 'tanpa-hpp'
     */
    public static function cek(\App\Models\ProductVariant $v): array
    {
        $utama = self::saluranUtama();
        $hpp = self::hppBarang($v->item);
        $harga = (float) $v->price;
        $margin = $hpp ? self::margin($harga, $hpp, $utama) : null;
        $saran = $hpp ? (collect(self::saran($hpp))->firstWhere('jenis', 'langsung')['harga'] ?? null) : null;
        $status = match (true) {
            $harga <= 0 => 'kosong',
            ! $hpp => 'tanpa-hpp',
            $harga < $hpp => 'rugi',
            $margin !== null && $margin < $utama['margin'] => 'tipis',
            default => 'aman',
        };

        return ['hpp' => $hpp, 'margin' => $margin, 'target' => (float) $utama['margin'], 'saran' => $saran, 'status' => $status];
    }

    /** Kalimat peringatan untuk varian yang harganya di bawah HPP atau di bawah target margin; null bila aman. */
    public static function peringatan(\App\Models\ProductVariant $v): ?string
    {
        $c = self::cek($v);
        $nama = trim(($v->product?->name ?? '').' – '.$v->name, ' –');
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');

        return match ($c['status']) {
            'rugi' => "$nama: harga {$rp($v->price)} di bawah HPP {$rp($c['hpp'])} (rugi per unit).",
            'tipis' => "$nama: margin {$c['margin']}% di bawah target {$c['target']}%".($c['saran'] ? " (saran {$rp($c['saran'])})" : '').'.',
            default => null,
        };
    }

    /** @return list<array{nama:string,jenis:string,potongan:float,biaya:int,margin:float}> */
    public static function saluran(): array
    {
        $data = Situs::cfg('harga_saluran');
        $data = is_array($data) && $data ? $data : self::BAWAAN;

        return array_values(array_map(fn ($s) => [
            'nama' => (string) ($s['nama'] ?? 'Saluran'),
            'jenis' => in_array($s['jenis'] ?? '', ['langsung', 'marketplace', 'reseller'], true) ? $s['jenis'] : 'langsung',
            'potongan' => max(0, min(90, (float) ($s['potongan'] ?? 0))),
            'biaya' => max(0, (int) ($s['biaya'] ?? 0)),
            'margin' => max(0, min(90, (float) ($s['margin'] ?? 0))),
        ], $data));
    }

    /** HPP per unit barang: dari resep utama untuk barang produksi, selain itu HPP rata-rata stok. */
    public static function hppBarang(?Item $item): ?float
    {
        if (! $item) {
            return null;
        }
        if ($item->procurement !== 'Beli') {
            $resep = Recipe::query()->where('item_id', $item->id)->where('is_active', true)->orderByDesc('is_default')->first();
            if ($resep && ($h = $resep->rincianHpp()['per_unit']) > 0) {
                return $h;
            }
        }

        return (float) $item->avg_cost > 0 ? (float) $item->avg_cost : null;
    }

    /** Pembulatan harga: ke atas ke ratusan, lalu berakhiran 900 bila diatur. */
    public static function bulat(float $harga): int
    {
        if ($harga <= 0) {
            return 0;
        }
        $cara = Situs::cfg('harga_pembulatan', '900');
        if ($cara === '900' && $harga >= 2000) {
            $ribu = (int) ceil(($harga + 100) / 1000) * 1000;

            return $ribu - 100;
        }
        if ($cara === '500') {
            return (int) (ceil($harga / 500) * 500);
        }

        return (int) (ceil($harga / 100) * 100);
    }

    /** Margin bersih (%) dari harga di saluran tertentu. */
    public static function margin(float $harga, float $hpp, array $s): ?float
    {
        if ($harga <= 0) {
            return null;
        }
        $bersih = $harga * (1 - ($s['jenis'] === 'reseller' ? 0 : $s['potongan']) / 100) - $s['biaya'];

        return round(($bersih - $hpp) / $harga * 100, 1);
    }

    /**
     * Saran harga per saluran.
     * @return list<array{nama:string,jenis:string,harga:int,margin:?float,target:float,aman:bool,ket:string}>
     */
    public static function saran(float $hpp): array
    {
        $hasil = [];
        $saluran = self::saluran();
        $hargaLangsung = null;
        foreach ($saluran as $s) {
            if ($s['jenis'] === 'reseller') {
                continue;
            }
            $pembagi = 1 - ($s['margin'] + $s['potongan']) / 100;
            $harga = $pembagi > 0.05 ? self::bulat(($hpp + $s['biaya']) / $pembagi) : 0;
            $hargaLangsung ??= $s['jenis'] === 'langsung' ? $harga : null;
            $m = self::margin($harga, $hpp, $s);
            $hasil[] = ['nama' => $s['nama'], 'jenis' => $s['jenis'], 'harga' => $harga, 'margin' => $m, 'target' => $s['margin'], 'aman' => $m !== null && $m + 0.05 >= $s['margin'],
                'ket' => $s['potongan'] || $s['biaya'] ? 'potongan '.Item::angka($s['potongan'], 1).'%'.($s['biaya'] ? ' + Rp '.number_format($s['biaya'], 0, ',', '.').'/pesanan' : '') : ''];
        }
        foreach ($saluran as $s) {
            if ($s['jenis'] !== 'reseller') {
                continue;
            }
            $dasar = $hargaLangsung ?? ($hasil[0]['harga'] ?? 0);
            $harga = (int) round($dasar * (1 - $s['potongan'] / 100), -2);
            $m = self::margin($harga, $hpp, $s);
            $hasil[] = ['nama' => $s['nama'], 'jenis' => 'reseller', 'harga' => $harga, 'margin' => $m, 'target' => $s['margin'], 'aman' => $m !== null && $m + 0.05 >= $s['margin'],
                'ket' => 'diskon '.Item::angka($s['potongan'], 1).'% dari harga website'];
        }

        return $hasil;
    }

    /** Tabel HTML saran harga (dipakai di resep dan produk). */
    public static function tabel(float $hpp, ?int $hargaSekarang = null, string $satuan = 'unit'): string
    {
        if ($hpp <= 0) {
            return '<p class="at-hpp-ket">HPP belum bisa dihitung. Isi bahan/komponen dan pastikan barangnya sudah punya HPP (dari pembelian atau opname).</p>';
        }
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
        $html = '<table class="at-harga"><thead><tr><th>Saluran</th><th>Saran harga</th><th>Margin bersih</th><th></th></tr></thead><tbody>';
        foreach (self::saran($hpp) as $s) {
            $html .= '<tr><td><b>'.e($s['nama']).'</b>'.($s['ket'] ? '<small>'.e($s['ket']).'</small>' : '').'</td>'
                .'<td class="angka">'.e($rp($s['harga'])).'</td>'
                .'<td class="angka">'.($s['margin'] !== null ? e(Item::angka($s['margin'], 1)).'%' : '-').'</td>'
                .'<td>'.($s['aman'] ? '<span class="ok">target '.e(Item::angka($s['target'], 0)).'%</span>' : '<span class="kurang">di bawah '.($s['jenis'] === 'reseller' ? 'minimum' : 'target').' '.e(Item::angka($s['target'], 0)).'%</span>').'</td></tr>';
        }
        $html .= '</tbody></table>';
        if ($hargaSekarang) {
            $langsung = collect(self::saluran())->firstWhere('jenis', 'langsung') ?? self::saluran()[0];
            $m = self::margin($hargaSekarang, $hpp, $langsung);
            $html .= '<p class="at-harga-kini">Harga website sekarang <b>'.e($rp($hargaSekarang)).'</b> → margin bersih <b class="'.($m !== null && $m + 0.05 >= $langsung['margin'] ? 'ok' : 'kurang').'">'.e(Item::angka((float) $m, 1)).'%</b> (target '.e(Item::angka($langsung['margin'], 0)).'%).</p>';
        }
        $html .= '<p class="at-hpp-ket">Saran dari HPP '.e($rp(round($hpp))).' per '.e($satuan).'. Harga pesaing dan nilai produk tetap perlu dicek. Atur saluran, potongan, dan target di Pengaturan situs › Harga jual.</p>';

        return $html;
    }
}
