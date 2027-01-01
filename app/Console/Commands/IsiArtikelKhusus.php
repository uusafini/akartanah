<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Memasukkan isi 13 artikel bertata letak khusus (dari prototipe) ke database tanpa mengosongkan data lain.
 * Aman dijalankan berulang. Artikel yang isinya sudah diubah di dashboard tidak ditimpa kecuali pakai --paksa.
 */
class IsiArtikelKhusus extends Command
{
    protected $signature = 'akartanah:artikel-khusus {--paksa : Timpa isi yang sudah diubah di dashboard}';

    protected $description = 'Isi artikel bertata letak khusus dari database/seeders/data/artikel';

    public function handle(): int
    {
        // Salin gambar artikel ke penyimpanan publik bila belum ada
        foreach (File::files(database_path('seeders/media')) as $f) {
            $tujuan = 'media/'.$f->getFilename();
            if (! Storage::disk('public')->exists($tujuan)) {
                Storage::disk('public')->put($tujuan, File::get($f->getPathname()));
            }
        }

        $ringkasan = json_decode((string) @file_get_contents(database_path('seeders/data/artikel/_ringkasan.json')), true) ?: [];
        $n = 0;
        foreach (File::glob(database_path('seeders/data/artikel/*.html')) as $file) {
            $slug = basename($file, '.html');
            $artikel = Article::query()->where('slug', $slug)->first();
            if (! $artikel) {
                $this->warn("Lewati {$slug}: artikel tidak ada di database.");

                continue;
            }
            $sudahDiubah = $artikel->body && ! str_starts_with($artikel->body, 'Artikel bertata letak khusus') && $artikel->body !== file_get_contents($file);
            if ($sudahDiubah && ! $this->option('paksa')) {
                $this->line("Lewati {$slug}: isinya sudah diubah di dashboard.");

                continue;
            }
            $artikel->body = file_get_contents($file);
            if (! $artikel->seo_description && ! empty($ringkasan[$slug])) {
                $artikel->seo_description = Str::limit($ringkasan[$slug], 155, '…');
            }
            $artikel->save();
            $n++;
        }
        Cache::forget('situs:sitemap');
        Cache::forget('situs:pilar');
        $this->info("{$n} artikel khusus diperbarui.");

        return self::SUCCESS;
    }
}
