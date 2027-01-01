<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tahap 3: resep (BOM), produksi, pemakaian bahan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->restrictOnDelete()->comment('Barang hasil');
            $t->string('name');
            $t->decimal('output_qty', 14, 3)->comment('Jumlah hasil per resep, satuan dasar barang hasil');
            $t->decimal('loss_pct', 5, 2)->default(0)->comment('Perkiraan susut, informasi');
            $t->unsignedBigInteger('extra_cost')->default(0)->comment('Biaya tambahan per resep: upah, listrik');
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('recipe_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('qty', 14, 3)->comment('Satuan dasar barang komponen');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('productions', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('recipe_id')->constrained()->restrictOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete()->comment('Barang hasil');
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->date('produced_on');
            $t->decimal('target_qty', 14, 3);
            $t->decimal('actual_qty', 14, 3)->nullable();
            $t->unsignedBigInteger('extra_cost')->default(0);
            $t->decimal('unit_cost', 14, 2)->nullable()->comment('HPP per unit hasil');
            $t->string('status', 20)->default('Rencana')->comment('Rencana, Berjalan, Selesai, Batal');
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_held')->default(false)->comment('Hasil sedang tertahan menunggu batch Lolos');
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });

        Schema::create('production_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('production_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('planned_qty', 14, 3);
            $t->decimal('actual_qty', 14, 3)->nullable();
            $t->decimal('unit_cost', 14, 2)->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_items');
        Schema::dropIfExists('productions');
        Schema::dropIfExists('recipe_items');
        Schema::dropIfExists('recipes');
    }
};
