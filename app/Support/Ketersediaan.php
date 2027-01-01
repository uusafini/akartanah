<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;

/**
 * Ketersediaan varian untuk website dan pesanan.
 * - Varian terhubung ke barang: tersedia = stok − dicadangkan − tertahan uji (semua gudang).
 * - Varian paket (isi paket): tersedia = jumlah paket yang bisa dirakit dari isinya.
 * - Varian tanpa barang dan tanpa isi: tidak dilacak (selalu tersedia).
 * Semua ini hanya berlaku bila "Hubungkan stok ke penjualan" menyala di Pengaturan Situs.
 */
class Ketersediaan
{
    /** @var array<int, array{tersedia: float, min: float}> */
    private static array $cache = [];

    public static function aktif(): bool
    {
        return (bool) Situs::cfg('stok_aktif', false);
    }

    public static function lupakan(): void
    {
        self::$cache = [];
    }

    /** @return array<int, float> item_id => jumlah per 1 unit varian */
    public static function kebutuhan(ProductVariant $v): array
    {
        if ($v->item_id) {
            return [$v->item_id => 1.0];
        }
        $v->loadMissing('components');

        return $v->components->mapWithKeys(fn ($k) => [$k->item_id => (float) $k->qty])->all();
    }

    /** Muat stok beberapa barang sekaligus. */
    public static function muat(array $itemIds): void
    {
        $perlu = array_values(array_diff(array_unique($itemIds), array_keys(self::$cache)));
        if (! $perlu) {
            return;
        }
        $lv = StockLevel::query()->whereIn('item_id', $perlu)->selectRaw('item_id, SUM(qty - reserved - held) as t')->groupBy('item_id')->pluck('t', 'item_id');
        $min = Item::query()->whereIn('id', $perlu)->pluck('min_stock', 'id');
        foreach ($perlu as $id) {
            self::$cache[$id] = ['tersedia' => max(0, (float) ($lv[$id] ?? 0)), 'min' => (float) ($min[$id] ?? 0)];
        }
    }

    /** Jumlah unit varian yang bisa dijual sekarang; null = tidak dilacak. */
    public static function jumlah(ProductVariant $v): ?float
    {
        $butuh = self::kebutuhan($v);
        if (! $butuh) {
            return null;
        }
        self::muat(array_keys($butuh));

        return (float) collect($butuh)->map(fn ($q, $id) => $q > 0 ? floor(self::$cache[$id]['tersedia'] / $q * 1000) / 1000 : INF)->min();
    }

    /**
     * Status tampilan: Tersedia, Sisa sedikit, Habis, Pre-order; null bila fitur mati atau tidak dilacak.
     */
    public static function status(ProductVariant $v): ?string
    {
        if (! self::aktif()) {
            return null;
        }
        $n = self::jumlah($v);
        if ($n === null) {
            return null;
        }
        if ($n < 1) {
            return $v->allow_preorder ? 'Pre-order' : 'Habis';
        }
        $sedikit = collect(self::kebutuhan($v))->contains(fn ($q, $id) => self::$cache[$id]['min'] > 0 && self::$cache[$id]['tersedia'] <= self::$cache[$id]['min']);

        return $sedikit ? 'Sisa sedikit' : 'Tersedia';
    }

    /** Boleh dimasukkan keranjang / dipesan sejumlah $qty. */
    public static function bolehBeli(ProductVariant $v, int $qty = 1): bool
    {
        if (! self::aktif() || $v->allow_preorder) {
            return true;
        }
        $n = self::jumlah($v);

        return $n === null || $n >= $qty;
    }

    /** Semua varian aktif produk habis (dan tidak ada yang boleh pre-order). */
    public static function produkHabis(Product $p): bool
    {
        if (! self::aktif()) {
            return false;
        }
        $varian = $p->relationLoaded('variants') ? $p->variants : $p->variants()->where('is_active', true)->get();
        $varian->loadMissing('components');
        self::muat($varian->flatMap(fn ($v) => array_keys(self::kebutuhan($v)))->all());

        return $varian->isNotEmpty() && $varian->every(fn ($v) => self::status($v) === 'Habis');
    }
}
