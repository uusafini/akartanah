<?php

use Illuminate\Support\Facades\Schedule;

/*
| Jadwal kerja otomatis. Di hosting, tambahkan satu cron di cPanel (tiap menit):
|   cd /home/USER/akartanah && php artisan schedule:run >> /dev/null 2>&1
*/

// Kirim antrean notifikasi (email, WhatsApp) tanpa proses yang berjalan terus.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();

// Cadangan database harian ke storage/app/backup (simpan salinannya juga di luar hosting).
Schedule::command('akartanah:backup')->dailyAt('02:30');

// Log aktivitas: hapus catatan yang lebih dari 1 tahun.
Schedule::command('model:prune', ['--model' => [\App\Models\ActivityLog::class]])->dailyAt('03:00');
