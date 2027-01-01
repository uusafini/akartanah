<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbaikan: produk Seri Galuh dikenali dari koleksi "seri-galuh" (bukan kolom lini).
 * Barangnya diubah menjadi "Barang jadi produksi" bila belum pernah diubah dan belum punya mutasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $produk = DB::table('products')->whereNull('deleted_at')->get(['id', 'collections'])
            ->filter(fn ($p) => in_array('seri-galuh', (array) json_decode((string) $p->collections, true), true))->pluck('id');

        $barang = DB::table('product_variants')->whereIn('product_id', $produk)->whereNotNull('item_id')->pluck('item_id');

        DB::table('items')->whereIn('id', $barang)->where('type', 'Barang jadi beli')->where('procurement', 'Beli')
            ->whereNotExists(fn ($q) => $q->from('stock_movements')->whereColumn('stock_movements.item_id', 'items.id'))
            ->update(['type' => 'Barang jadi produksi', 'procurement' => 'Produksi', 'updated_at' => now()]);
    }

    public function down(): void
    {
    }
};
