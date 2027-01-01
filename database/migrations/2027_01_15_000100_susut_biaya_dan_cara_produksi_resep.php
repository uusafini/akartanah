<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resep: susut per bahan/komponen (menaikkan kebutuhan dan HPP), biaya tenaga kerja dan overhead
 * yang terpisah (jumlahnya tetap disimpan di extra_cost), serta cara produksi (langkah kerja).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipe_items', function (Blueprint $t) {
            $t->decimal('loss_pct', 5, 2)->default(0)->after('per_unit')->comment('Susut %, kebutuhan = jumlah ÷ (1 − susut)');
        });
        Schema::table('recipes', function (Blueprint $t) {
            $t->unsignedSmallInteger('labor_people')->default(0)->after('extra_cost');
            $t->unsignedInteger('labor_rate')->default(0)->after('labor_people')->comment('Upah per orang per resep (Rp)');
            $t->unsignedInteger('overhead_cost')->default(0)->after('labor_rate')->comment('Listrik, penyusutan alat, sewa area per resep (Rp)');
            $t->unsignedSmallInteger('duration_minutes')->nullable()->after('overhead_cost');
            $t->json('steps')->nullable()->after('notes')->comment('Cara produksi: [{judul, instruksi, menit, cek}]');
            $t->text('quality_check')->nullable()->after('steps')->comment('Standar mutu hasil');
        });
    }

    public function down(): void
    {
        Schema::table('recipes', fn (Blueprint $t) => $t->dropColumn(['labor_people', 'labor_rate', 'overhead_cost', 'duration_minutes', 'steps', 'quality_check']));
        Schema::table('recipe_items', fn (Blueprint $t) => $t->dropColumn('loss_pct'));
    }
};
