<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis barang disederhanakan menjadi Bahan baku, Komponen, Produk.
 * Resep: bahan baku ditulis sebagai komposisi persen dari berat bahan per unit hasil,
 * komponen (kemasan, label, dll.) ditulis sebagai jumlah per unit hasil.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('items')->where('type', 'Kemasan')->update(['type' => 'Komponen']);
        DB::table('items')->where('type', 'Perlengkapan')->update(['type' => 'Komponen']);
        DB::table('items')->whereIn('type', ['Barang jadi beli', 'Barang jadi produksi'])->update(['type' => 'Produk']);

        Schema::table('recipes', function (Blueprint $t) {
            $t->decimal('material_per_unit', 14, 3)->nullable()->after('output_qty')->comment('Total bahan baku per 1 unit hasil');
            $t->string('material_unit', 20)->default('kg')->after('material_per_unit');
        });
        Schema::table('recipe_items', function (Blueprint $t) {
            $t->string('role', 10)->default('komponen')->after('item_id')->comment('bahan atau komponen');
            $t->decimal('percent', 6, 2)->nullable()->after('role')->comment('Komposisi bahan baku, % dari bahan per unit');
            $t->decimal('per_unit', 14, 3)->nullable()->after('percent')->comment('Jumlah komponen per 1 unit hasil');
        });
    }

    public function down(): void
    {
        Schema::table('recipe_items', fn (Blueprint $t) => $t->dropColumn(['role', 'percent', 'per_unit']));
        Schema::table('recipes', fn (Blueprint $t) => $t->dropColumn(['material_per_unit', 'material_unit']));
        DB::table('items')->where('type', 'Produk')->where('procurement', 'Beli')->update(['type' => 'Barang jadi beli']);
        DB::table('items')->where('type', 'Produk')->update(['type' => 'Barang jadi produksi']);
        DB::table('items')->where('type', 'Komponen')->update(['type' => 'Kemasan']);
    }
};
