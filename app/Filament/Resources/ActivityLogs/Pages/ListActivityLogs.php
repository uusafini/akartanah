<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\ActivityLog;
use App\Support\Aktivitas;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    public function getSubheading(): ?string
    {
        return 'Siapa mengubah apa dan kapan. Catatan tidak bisa diubah atau dihapus, dan otomatis dibersihkan setelah 1 tahun.';
    }

    public function mount(): void
    {
        parent::mount();
        Aktivitas::bersihkan();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')->label('Unduh CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function () {
                    $baris = $this->getFilteredSortedTableQuery()->limit(20000)->get();

                    return response()->streamDownload(function () use ($baris) {
                        $f = fopen('php://output', 'w');
                        fwrite($f, "\xEF\xBB\xBF");
                        fputcsv($f, ['Waktu', 'Pengguna', 'Peran', 'Aksi', 'Modul', 'Data', 'Ringkasan', 'Perubahan', 'IP']);
                        foreach ($baris as $r) {
                            $ubah = collect($r->changes ?? [])->map(fn ($v, $k) => Aktivitas::labelKolom($k).': '.($v[0] ?? '').' → '.($v[1] ?? ''))->implode(' | ');
                            fputcsv($f, [$r->created_at->format('Y-m-d H:i:s'), $r->user_name, $r->user_role, ActivityLog::AKSI[$r->event] ?? $r->event,
                                $r->module, $r->subject_label, ActivityLogResource::ringkasan($r), $ubah, $r->ip]);
                        }
                        fclose($f);
                    }, 'log-aktivitas-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }

    public function getTabs(): array
    {
        $gagal = ActivityLog::query()->where('event', 'login_gagal')->where('created_at', '>=', now()->subDays(7))->count();

        return [
            'semua' => Tab::make('Semua')->icon('heroicon-o-squares-2x2'),
            'data' => Tab::make('Perubahan data')->icon('heroicon-o-pencil-square')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('event', ['buat', 'ubah', 'hapus'])),
            'aksi' => Tab::make('Aksi penting')->icon('heroicon-o-bolt')->modifyQueryUsing(fn (Builder $query) => $query->where('event', 'aksi')),
            'login' => Tab::make('Login')->icon('heroicon-o-arrow-right-end-on-rectangle')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('event', ['login', 'logout'])),
            'gagal' => Tab::make('Login gagal')->icon('heroicon-o-shield-exclamation')->modifyQueryUsing(fn (Builder $query) => $query->where('event', 'login_gagal'))
                ->badge($gagal ?: null)->badgeColor('danger'),
        ];
    }
}
