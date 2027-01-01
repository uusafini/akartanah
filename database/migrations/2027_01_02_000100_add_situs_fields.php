<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->unsignedSmallInteger('featured_rank')->nullable()->after('badge')
                ->comment('Urutan di "Produk pilihan" beranda; kosong = tidak ditampilkan');
        });
        Schema::table('product_variants', function (Blueprint $t) {
            $t->unsignedBigInteger('compare_price')->nullable()->after('price')
                ->comment('Harga sebelum diskon (harga coret). Isi hanya bila harga itu benar pernah berlaku.');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('featured_rank'));
        Schema::table('product_variants', fn (Blueprint $t) => $t->dropColumn('compare_price'));
    }
};
