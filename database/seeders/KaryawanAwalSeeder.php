<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Database\Seeder;

/**
 * Pengisian awal struktur (boleh dijalankan sekali): php artisan db:seed --class=KaryawanAwalSeeder
 * Hanya nama dan jabatan; data diri, pajak, rekening, dan upah dilengkapi di menu SDM › Karyawan.
 */
class KaryawanAwalSeeder extends Seeder
{
    public function run(): void
    {
        $pusat = Branch::pusatId();
        $j = fn (string $kode) => Position::query()->where('code', $kode)->value('id');
        $tim = [
            ['Uus Afini', 'Uus', 'DIR', ['KA-KEU', 'KA-OPS']],
            ['Lini', 'Lini', 'KA-PRD', ['QC', 'KOR-BBT', 'ADM-PSN', 'ADM-KEU', 'ADM-SDM']],
            ['Subhi', 'Subhi', 'KA-PNJ', ['STF-MKT']],
            ['Anggyta Cinta', 'Anggyta', 'KA-KNT', ['CRT', 'DSN']],
        ];
        foreach ($tim as [$nama, $panggilan, $utama, $rangkap]) {
            $e = Employee::query()->firstOrCreate(['name' => $nama], [
                'nickname' => $panggilan, 'branch_id' => $pusat, 'position_id' => $j($utama), 'work_type' => 'Bulanan', 'status' => 'Aktif',
            ]);
            $e->rangkap()->syncWithoutDetaching(array_filter(array_map($j, $rangkap)));
        }
        $this->command?->info('Karyawan awal siap: '.count($tim).' orang. Lengkapi datanya di SDM › Karyawan.');
    }
}
