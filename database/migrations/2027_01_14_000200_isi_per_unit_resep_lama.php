<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resep lama: komponen yang ditulis per resep diubah menjadi jumlah per unit hasil. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('recipe_items')->whereNull('per_unit')->whereNull('percent')->get() as $k) {
            $hasil = (float) DB::table('recipes')->where('id', $k->recipe_id)->value('output_qty');
            if ($hasil > 0) {
                DB::table('recipe_items')->where('id', $k->id)->update(['role' => 'komponen', 'per_unit' => round((float) $k->qty / $hasil, 3)]);
            }
        }
    }

    public function down(): void {}
};
