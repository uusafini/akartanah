<?php

namespace App\Support;

use App\Exceptions\StokKurang;
use App\Models\Item;
use App\Models\Order;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan stok dengan status pesanan:
 * - Menunggu konfirmasi: tidak ada.
 * - Menunggu bayar, Dibayar, Dikemas: dicadangkan (kolom "dipesan").
 * - Dikirim, Selesai: keluar sebagai mutasi "Penjualan" dengan HPP saat itu.
 * - Dibatalkan: cadangan dilepas, atau barang masuk lagi sebagai "Batal jual" bila sudah keluar.
 * Keadaan terakhir disimpan di orders.stock_snapshot sehingga perubahan isi pesanan ikut disesuaikan.
 */
class PenjualanStok
{
    public const CADANG = ['Menunggu bayar', 'Dibayar', 'Dikemas'];

    public const KELUAR = ['Dikirim', 'Selesai'];

    public static function targetStatus(?string $status): string
    {
        return match (true) {
            in_array($status, self::CADANG, true) => 'cadang',
            in_array($status, self::KELUAR, true) => 'keluar',
            default => 'tidak',
        };
    }

    /** @return array<int, float> item_id => jumlah, dari isi pesanan saat ini */
    public static function kebutuhan(Order $o): array
    {
        $out = [];
        foreach ($o->items()->with('variant.components')->get() as $baris) {
            if (! $baris->variant) {
                continue;
            }
            foreach (Ketersediaan::kebutuhan($baris->variant) as $id => $q) {
                $out[$id] = round(($out[$id] ?? 0) + $q * (int) $baris->qty, 3);
            }
        }

        return $out;
    }

    public static function sinkron(Order $o): void
    {
        $snap = (array) ($o->stock_snapshot ?? []);
        $sekarang = $snap['keadaan'] ?? 'tidak';
        $target = Ketersediaan::aktif() ? self::targetStatus($o->status) : $sekarang;
        if ($sekarang === 'tidak' && $target === 'tidak') {
            return;
        }

        DB::transaction(function () use ($o, $snap, $sekarang, $target) {
            $gudang = (int) ($snap['gudang'] ?? $o->warehouse_id ?? Warehouse::query()->where('is_active', true)->value('id'));
            if (! $o->warehouse_id) {
                $o->forceFill(['warehouse_id' => $gudang])->saveQuietly();
            }
            $lama = array_map('floatval', (array) ($snap['barang'] ?? []));
            $biaya = array_map('floatval', (array) ($snap['biaya'] ?? []));
            $baru = $target === 'tidak' ? [] : self::kebutuhan($o);

            // 1. Kembalikan keadaan lama bila berubah jenis.
            if ($sekarang === 'cadang' && $target !== 'cadang') {
                self::cadang($gudang, $lama, -1);
                $lama = [];
            }
            if ($sekarang === 'keluar' && $target !== 'keluar') {
                foreach ($lama as $id => $q) {
                    Stok::catat($id, $gudang, $q, 'Batal jual', hargaPokok: $biaya[$id] ?? null, sumber: $o, catatan: 'Batal '.$o->number);
                }
                self::hapusHpp($o);
                $lama = [];
                $biaya = [];
            }

            // 2. Terapkan keadaan baru.
            if ($target === 'cadang') {
                $selisih = [];
                foreach (array_unique(array_merge(array_keys($lama), array_keys($baru))) as $id) {
                    $d = round(($baru[$id] ?? 0) - ($lama[$id] ?? 0), 3);
                    if ($d != 0.0) {
                        $selisih[$id] = $d;
                    }
                }
                self::periksa($o, $gudang, array_filter($selisih, fn ($d) => $d > 0), cadang: true);
                self::cadang($gudang, $selisih, 1);
            } elseif ($target === 'keluar' && $sekarang !== 'keluar') {
                self::periksa($o, $gudang, $baru, cadang: false);
                foreach ($baru as $id => $q) {
                    $m = Stok::catat($id, $gudang, -$q, 'Penjualan', sumber: $o, catatan: $o->number.' · '.($o->recipient_name ?? $o->customer?->name ?? ''));
                    $biaya[$id] = (float) $m->unit_cost;
                }
                self::simpanHpp($o, $biaya);
            } elseif ($target === 'keluar') {
                $baru = $lama; // isi pesanan yang sudah dikirim tidak diubah stoknya lagi
            }

            $o->forceFill(['stock_snapshot' => $target === 'tidak' ? null : [
                'keadaan' => $target, 'gudang' => $gudang, 'barang' => $baru, 'biaya' => $target === 'keluar' ? $biaya : [],
            ]])->saveQuietly();
        });
    }

    /** Tolak bila stok tidak cukup. Cadangan boleh melebihi stok untuk varian pre-order; pengiriman tidak. */
    private static function periksa(Order $o, int $gudang, array $butuh, bool $cadang): void
    {
        if (! $butuh || Stok::bolehMinus()) {
            return;
        }
        $preorder = $cadang ? $o->items()->with('variant.components')->get()
            ->filter(fn ($b) => $b->variant?->allow_preorder)
            ->flatMap(fn ($b) => array_keys(Ketersediaan::kebutuhan($b->variant)))->unique()->all() : [];
        foreach ($butuh as $id => $q) {
            if (in_array($id, $preorder, true)) {
                continue;
            }
            $lv = StockLevel::query()->where('item_id', $id)->where('warehouse_id', $gudang)->first();
            $ada = $lv ? ($cadang ? $lv->tersedia() : (float) $lv->qty - max(0, (float) $lv->held)) : 0;
            if ($ada < $q) {
                throw new StokKurang(Item::query()->whereKey($id)->value('name') ?? 'barang', max(0, $ada), $q, (string) Item::query()->whereKey($id)->value('unit'));
            }
        }
    }

    private static function cadang(int $gudang, array $jumlah, int $arah): void
    {
        foreach ($jumlah as $id => $q) {
            $lv = StockLevel::query()->firstOrCreate(['item_id' => $id, 'warehouse_id' => $gudang]);
            $lv->forceFill(['reserved' => max(0, round((float) $lv->reserved + $arah * $q, 3))])->save();
        }
    }

    /** HPP per baris pesanan untuk laporan laba kotor. */
    private static function simpanHpp(Order $o, array $biaya): void
    {
        foreach ($o->items()->with('variant.components')->get() as $b) {
            if (! $b->variant) {
                continue;
            }
            $hpp = collect(Ketersediaan::kebutuhan($b->variant))->sum(fn ($q, $id) => $q * ($biaya[$id] ?? 0));
            $b->forceFill(['unit_cost' => round($hpp, 2)])->saveQuietly();
        }
    }

    private static function hapusHpp(Order $o): void
    {
        $o->items()->update(['unit_cost' => null]);
    }

    /** Pesanan dihapus: lepaskan cadangan. */
    public static function lepas(Order $o): void
    {
        $snap = (array) ($o->stock_snapshot ?? []);
        if (($snap['keadaan'] ?? null) === 'cadang') {
            self::cadang((int) $snap['gudang'], array_map('floatval', (array) $snap['barang']), -1);
            $o->forceFill(['stock_snapshot' => null])->saveQuietly();
        }
    }
}
