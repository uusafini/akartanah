<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alur produk (Tahap A):
 * - items.flow: DG Dagang, KM Kemas, RC Racik, OL Olah, MR Murni, BD Budidaya (untuk Produk dan Setengah jadi)
 * - items.can_buy: boleh juga dibeli jadi; items.own_source + est_cost: bahan hasil sendiri dengan taksiran harga pasar
 * - productions.parent_id / source_batch_id / packed_qty: kemas dari curah dengan batch yang sama
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $t) {
            if (! Schema::hasColumn('items', 'flow')) {
                $t->string('flow', 2)->nullable()->after('procurement');
                $t->boolean('can_buy')->default(false)->after('flow');
                $t->boolean('own_source')->default(false)->after('can_buy');
                $t->decimal('est_cost', 14, 2)->nullable()->after('own_source');
            }
        });
        Schema::table('productions', function (Blueprint $t) {
            if (! Schema::hasColumn('productions', 'parent_id')) {
                $t->foreignId('parent_id')->nullable()->after('recipe_id')->constrained('productions')->nullOnDelete();
                $t->foreignId('source_batch_id')->nullable()->after('batch_id')->constrained('batches')->nullOnDelete();
                $t->decimal('packed_qty', 14, 3)->default(0)->after('actual_qty');
            }
        });

        // Isi alur dari cara pengadaan lama
        $bibit = DB::table('plant_protocols')->whereNotNull('output_item_id')->pluck('output_item_id')
            ->merge(DB::table('nursery_batches')->whereNotNull('output_item_id')->pluck('output_item_id'))->unique()->all();
        DB::table('items')->where('type', 'Produk')->whereNull('flow')->where('procurement', 'Beli')->update(['flow' => 'DG']);
        DB::table('items')->where('type', 'Produk')->whereNull('flow')->where('procurement', 'Produksi')->update(['flow' => 'RC']);
        DB::table('items')->where('type', 'Produk')->whereNull('flow')->where('procurement', 'Beli & produksi')->update(['flow' => 'RC', 'can_buy' => true]);
        if ($bibit) {
            DB::table('items')->whereIn('id', $bibit)->whereIn('type', ['Produk'])->update(['flow' => 'BD', 'procurement' => 'Produksi']);
        }
    }

    public function down(): void
    {
        Schema::table('productions', function (Blueprint $t) {
            if (Schema::hasColumn('productions', 'parent_id')) {
                $t->dropConstrainedForeignId('parent_id');
                $t->dropConstrainedForeignId('source_batch_id');
                $t->dropColumn('packed_qty');
            }
        });
        Schema::table('items', function (Blueprint $t) {
            if (Schema::hasColumn('items', 'flow')) {
                $t->dropColumn(['flow', 'can_buy', 'own_source', 'est_cost']);
            }
        });
    }
};
