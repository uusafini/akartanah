<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'akartanah:backup {--keep=14 : Jumlah hari cadangan yang disimpan}';

    protected $description = 'Cadangkan database ke storage/app/backup';

    public function handle(): int
    {
        $dir = storage_path('app/backup');
        File::ensureDirectoryExists($dir);
        $file = $dir.'/db-'.now()->format('Ymd-His');
        $db = config('database.connections.'.config('database.default'));

        if ($db['driver'] === 'sqlite') {
            File::copy($db['database'], $file.'.sqlite');
        } else {
            $cmd = sprintf(
                'mysqldump --single-transaction --no-tablespaces -h%s -P%s -u%s -p%s %s | gzip > %s',
                escapeshellarg($db['host']), escapeshellarg((string) $db['port']), escapeshellarg($db['username']),
                escapeshellarg($db['password']), escapeshellarg($db['database']), escapeshellarg($file.'.sql.gz'),
            );
            exec($cmd, $out, $code);
            if ($code !== 0) {
                $this->error('Gagal membuat cadangan. Periksa apakah mysqldump tersedia di hosting.');

                return self::FAILURE;
            }
        }

        collect(File::files($dir))
            ->filter(fn ($f) => $f->getMTime() < now()->subDays((int) $this->option('keep'))->timestamp)
            ->each(fn ($f) => File::delete($f->getPathname()));

        $this->info('Cadangan tersimpan: '.basename($file));

        return self::SUCCESS;
    }
}
