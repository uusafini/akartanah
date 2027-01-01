<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pemasangan dan pembaruan di hosting tanpa SSH. Dijalankan lewat cPanel › Cron Jobs, hasilnya ditulis ke log.
 *   cd ~/akartanah && php artisan akartanah:pasang --public-html >> ~/pasang.log 2>&1
 * Aman dijalankan berulang: data awal hanya diisi bila database masih kosong.
 */
class PasangHosting extends Command
{
    protected $signature = 'akartanah:pasang
        {--public-html : Ganti public_html dengan jalan pintas ke folder public aplikasi}
        {--cek : Hanya periksa PHP, ekstensi, dan koneksi database}';

    protected $description = 'Pasang atau perbarui AkarTanah di hosting (tanpa SSH)';

    public function handle(): int
    {
        $this->line('=== AkarTanah · pasang · '.now()->format('Y-m-d H:i:s').' ===');
        if (! $this->cek()) {
            return self::FAILURE;
        }
        if ($this->option('cek')) {
            return self::SUCCESS;
        }

        try {
            $this->kunci();
            $this->langkah('Migrasi database', fn () => Artisan::call('migrate', ['--force' => true]));

            if (! DB::table('users')->exists()) {
                if (blank(env('ADMIN_PASSWORD'))) {
                    $this->error('ADMIN_PASSWORD di .env masih kosong. Isi dulu, lalu jalankan lagi.');

                    return self::FAILURE;
                }
                $this->langkah('Isi data awal (akun Superadmin, produk, artikel)', fn () => Artisan::call('db:seed', ['--force' => true]));
            } else {
                $this->line('- Data awal sudah ada, dilewati.');
            }

            $this->langkah('Tautan folder gambar (storage:link)', function () {
                if (! file_exists(public_path('storage'))) {
                    Artisan::call('storage:link');
                }
            });
            if ($this->option('public-html')) {
                $this->publicHtml();
            }
            $this->langkah('Aset dashboard', fn () => Artisan::call('filament:assets'));
            $this->langkah('Bersihkan dan bangun cache', function () {
                Artisan::call('optimize:clear');
                Artisan::call('optimize');
                Artisan::call('filament:optimize');
            });
        } catch (Throwable $e) {
            $this->error('GAGAL: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('SELESAI. Hapus cron pemasangan ini di cPanel, lalu buka '.config('app.url').'/admin');

        return self::SUCCESS;
    }

    private function cek(): bool
    {
        $this->line('PHP '.PHP_VERSION.' ('.PHP_BINARY.')');
        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            $this->error('Butuh PHP 8.3 atau lebih baru. Ganti di cPanel › Select PHP Version, atau pakai jalur PHP 8.3 di perintah cron.');

            return false;
        }
        $driver = (string) config('database.connections.'.config('database.default').'.driver');
        $kurang = array_filter(['pdo_'.$driver, 'mbstring', 'intl', 'zip', 'fileinfo', 'dom', 'xmlreader', 'openssl', 'tokenizer', 'ctype'], fn ($x) => ! extension_loaded($x));
        if ($kurang) {
            $this->error('Ekstensi PHP belum aktif: '.implode(', ', $kurang).'. Aktifkan di cPanel › Select PHP Version › Extensions.');

            return false;
        }
        if (! File::exists(base_path('.env'))) {
            $this->error('File .env belum ada. Salin .env.hosting.example menjadi .env lalu isi data database.');

            return false;
        }
        try {
            DB::connection()->getPdo();
            $this->line('Database: tersambung ('.DB::connection()->getDatabaseName().')');
        } catch (Throwable $e) {
            $this->error('Database belum tersambung: '.$e->getMessage().'. Periksa DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env.');

            return false;
        }

        return true;
    }

    /** APP_KEY dibuat otomatis bila masih kosong. */
    private function kunci(): void
    {
        if (filled(config('app.key'))) {
            return;
        }
        $env = File::get(base_path('.env'));
        $key = 'base64:'.base64_encode(random_bytes(32));
        $env = preg_match('/^APP_KEY=.*$/m', $env) ? preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $env) : "APP_KEY={$key}\n".$env;
        File::put(base_path('.env'), $env);
        config(['app.key' => $key]);
        $this->line('- APP_KEY dibuat.');
    }

    private function publicHtml(): void
    {
        $home = dirname(base_path());
        $ph = $home.'/public_html';
        if (is_link($ph)) {
            $this->line('- public_html sudah berupa jalan pintas ke '.readlink($ph).', dilewati.');

            return;
        }
        if (is_dir($ph)) {
            $cadangan = $home.'/public_html_lama_'.now()->format('Ymd_His');
            rename($ph, $cadangan);
            $this->line('- public_html lama dipindahkan ke '.basename($cadangan));
        }
        if (! @symlink(public_path(), $ph)) {
            $this->error('Tidak bisa membuat jalan pintas public_html. Minta bantuan Rumahweb mengarahkan domain ke '.public_path());

            return;
        }
        $this->line('- public_html sekarang mengarah ke '.public_path());
    }

    private function langkah(string $nama, callable $fn): void
    {
        $fn();
        $keluaran = trim(Artisan::output());
        $this->line('- '.$nama.': OK'.($keluaran !== '' ? "\n  ".Str::limit(str_replace("\n", "\n  ", $keluaran), 800) : ''));
    }
}
