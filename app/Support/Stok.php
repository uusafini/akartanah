<?php

namespace App\Support;

use App\Exceptions\StokKurang;
use App\Models\Item;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu untuk mengubah stok.
 * - Setiap perubahan = satu baris mutasi (tidak pernah diubah/dihapus) + ringkasan stock_levels.
 * - HPP rata-rata tertimbang bergerak per barang (semua gudang), dihitung ulang saat barang masuk dengan harga.
 * - Stok tidak boleh minus, kecuali Superadmin.
 */
class Stok
{
    /** Jenis masuk yang membawa harga pokok baru (menghitung ulang HPP). */
    public const MASUK_BERHARGA = ['Pembelian masuk', 'Hasil produksi', 'Hasil pembibitan', 'Penyesuaian', 'Opname', 'Batal jual'];

    /**
     * Catat mutasi. $jumlah positif = masuk, negatif = keluar (dalam satuan dasar barang).
     * $hargaPokok hanya dipakai untuk barang masuk; kosong = HPP saat ini.
     */
    public static function catat(
        Item|int $barang,
        Warehouse|int $gudang,
        float $jumlah,
        string $jenis,
        ?float $hargaPokok = null,
        ?Model $sumber = null,
        ?string $catatan = null,
        ?string $tanggal = null,
        bool $bolehMinus = false,
    ): StockMovement {
        $jumlah = round($jumlah, 3);
        if ($jumlah == 0.0) {
            throw new InvalidArgumentException('Jumlah mutasi tidak boleh nol.');
        }
        if (! in_array($jenis, StockMovement::JENIS, true)) {
            throw new InvalidArgumentException("Jenis mutasi tidak dikenal: {$jenis}");
        }

        return DB::transaction(function () use ($barang, $gudang, $jumlah, $jenis, $hargaPokok, $sumber, $catatan, $tanggal, $bolehMinus) {
            $item = Item::query()->lockForUpdate()->findOrFail($barang instanceof Item ? $barang->id : $barang);
            $gudangId = $gudang instanceof Warehouse ? $gudang->id : $gudang;

            StockLevel::query()->firstOrCreate(['item_id' => $item->id, 'warehouse_id' => $gudangId]);
            $level = StockLevel::query()->where('item_id', $item->id)->where('warehouse_id', $gudangId)->lockForUpdate()->first();

            $saldoBaru = round((float) $level->qty + $jumlah, 3);
            if ($jumlah < 0 && $saldoBaru < 0 && ! $bolehMinus && ! static::bolehMinus()) {
                throw new StokKurang($item->name, (float) $level->qty, abs($jumlah), $item->unit);
            }

            $hpp = (float) $item->avg_cost;
            if ($jumlah > 0 && $hargaPokok !== null && in_array($jenis, static::MASUK_BERHARGA, true)) {
                $hargaPokok = max(0, round($hargaPokok, 2));
                $totalLama = (float) StockLevel::query()->where('item_id', $item->id)->sum('qty');
                $hpp = $totalLama > 0
                    ? round(($totalLama * (float) $item->avg_cost + $jumlah * $hargaPokok) / ($totalLama + $jumlah), 2)
                    : $hargaPokok;
                $item->forceFill(['avg_cost' => $hpp, 'last_cost' => $jenis === 'Pembelian masuk' ? $hargaPokok : $item->last_cost])->save();
            }

            $level->forceFill(['qty' => $saldoBaru])->save();

            return StockMovement::query()->create([
                'item_id' => $item->id,
                'warehouse_id' => $gudangId,
                'moved_on' => $tanggal ?? today()->toDateString(),
                'type' => $jenis,
                'qty' => $jumlah,
                'unit_cost' => $jumlah > 0 && $hargaPokok !== null ? $hargaPokok : (float) $item->avg_cost,
                'balance_after' => $saldoBaru,
                'reference_type' => $sumber?->getMorphClass(),
                'reference_id' => $sumber?->getKey(),
                'note' => $catatan ? mb_substr($catatan, 0, 255) : null,
                'user_id' => auth()->id(),
            ]);
        });
    }

    /** Pindahkan stok antargudang. HPP tidak berubah. */
    public static function transfer(Item|int $barang, int $dari, int $ke, float $jumlah, ?string $catatan = null): void
    {
        if ($dari === $ke) {
            throw new InvalidArgumentException('Gudang asal dan tujuan sama.');
        }
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah transfer harus lebih dari nol.');
        }
        DB::transaction(function () use ($barang, $dari, $ke, $jumlah, $catatan) {
            static::catat($barang, $dari, -$jumlah, 'Transfer keluar', catatan: $catatan);
            static::catat($barang, $ke, $jumlah, 'Transfer masuk', catatan: $catatan);
        });
    }

    public static function bolehMinus(): bool
    {
        return (bool) auth()->user()?->hasRole('Superadmin');
    }

    /** Harga beli, HPP, dan nilai stok hanya untuk Superadmin, Owner, Admin (izin pembelian.lihat). */
    public static function bolehLihatHarga(): bool
    {
        return (bool) auth()->user()?->can('pembelian.lihat');
    }

    /** Hitung ulang ringkasan stok dari buku mutasi (untuk pemeriksaan). */
    public static function hitungUlang(Item|int $barang, int $gudang): float
    {
        $id = $barang instanceof Item ? $barang->id : $barang;

        return round((float) StockMovement::query()->where('item_id', $id)->where('warehouse_id', $gudang)->sum('qty'), 3);
    }
}
