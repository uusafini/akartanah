<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tahap 4: isi paket, gudang pesanan, catatan stok pesanan, HPP per baris pesanan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('variant_components', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('qty', 14, 3);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['product_variant_id', 'item_id']);
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('warehouse_id')->nullable()->after('channel')->constrained()->nullOnDelete();
            $t->json('stock_snapshot')->nullable()->comment('Status stok pesanan: cadang/keluar, per barang');
        });

        Schema::table('order_items', function (Blueprint $t) {
            $t->decimal('unit_cost', 14, 2)->nullable()->after('total')->comment('HPP per unit saat dikirim');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('unit_cost'));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('warehouse_id');
            $t->dropColumn('stock_snapshot');
        });
        Schema::dropIfExists('variant_components');
    }
};
