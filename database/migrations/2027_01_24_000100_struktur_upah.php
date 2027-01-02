<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Standar tunjangan per tahun: makan, transport, komunikasi, jabatan, operasional per jenjang (atau jabatan tertentu) + aturan loyalitas.
        Schema::create('wage_standards', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year')->unique();
            $t->date('effective_from');
            $t->string('meal_basis', 10)->default('bulan');       // bulan | hari (per hari hadir)
            $t->string('transport_basis', 10)->default('bulan');
            $t->unsignedTinyInteger('work_days')->default(26);    // perkiraan hari hadir sebulan untuk tunjangan per hari
            $t->unsignedBigInteger('loyalty_amount')->default(0); // kenaikan per tahun masa kerja
            $t->unsignedTinyInteger('loyalty_start_year')->default(2);
            $t->unsignedBigInteger('loyalty_max')->nullable();
            $t->boolean('daily_workers')->default(false);          // berlaku juga untuk karyawan harian/borongan?
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('wage_standard_rows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wage_standard_id')->constrained()->cascadeOnDelete();
            $t->string('target', 20);                              // "J1".."J5" atau "P:{position_id}"
            foreach (['meal', 'transport', 'communication', 'position_pay', 'operational'] as $k) {
                $t->unsignedBigInteger($k)->default(0);
            }
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['wage_standard_id', 'target']);
        });
        Schema::table('employees', function (Blueprint $t) {
            $t->string('allowance_note', 160)->nullable()->after('allowance'); // keterangan tunjangan khusus
        });

        $id = DB::table('wage_standards')->insertGetId(['year' => 2027, 'effective_from' => '2027-01-01', 'loyalty_amount' => 50000, 'loyalty_start_year' => 2,
            'notes' => 'Isi nominal tunjangan per jenjang sesuai keputusan direksi.', 'created_at' => now(), 'updated_at' => now()]);
        foreach (['J1', 'J2', 'J3', 'J4', 'J5'] as $i => $j) {
            DB::table('wage_standard_rows')->insert(['wage_standard_id' => $id, 'target' => $j, 'sort' => $i, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('allowance_note'));
        Schema::dropIfExists('wage_standard_rows');
        Schema::dropIfExists('wage_standards');
    }
};
