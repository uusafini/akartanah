<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Mengisi "Hasil kerja kami" dengan 14 proyek contoh dari prototipe.
 * Semua ditandai sebagai data contoh: tampil di komputer lokal, otomatis tersembunyi di situs produksi
 * sampai diganti dengan proyek dan kutipan klien yang asli.
 * Jalankan: php artisan db:seed --class=ProyekSeeder
 */
class ProyekSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(File::get(database_path('seeders/data/proyek.json')), true);

        foreach ($data as $p) {
            $sumber = database_path('seeders/media/'.basename($p['image']));
            if (File::exists($sumber) && ! Storage::disk('public')->exists($p['image'])) {
                Storage::disk('public')->put($p['image'], File::get($sumber));
            }

            Project::query()->updateOrCreate(['title' => $p['title']], $p + [
                'status' => 'Tampil',
                'consent' => false,
                'is_sample' => true,
                'notes' => 'Contoh dari prototipe. Ganti foto, data, dan kutipan dengan proyek asli, lalu matikan "Data contoh".',
            ]);
        }

        Cache::forget('situs:proyek');
    }
}
