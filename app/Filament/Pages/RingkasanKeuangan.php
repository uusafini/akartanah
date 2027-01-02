<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CashTransactions\CashTransactionResource;
use App\Models\CashTransaction;
use App\Models\Journal;
use App\Support\Pembukuan;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class RingkasanKeuangan extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static ?string $navigationLabel = 'Kas & bank';

    protected static ?string $title = 'Kas & bank';
    protected static ?string $cluster = \App\Filament\Clusters\Keuangan::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'kas-bank';

    protected string $view = 'filament.keuangan.ringkasan';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('keuangan.lihat');
    }

    public function mount(): void
    {
        Pembukuan::aman(fn () => Pembukuan::susutkan());
    }

    protected function getHeaderActions(): array
    {
        return [CashTransactionResource::aksiBuat('Masuk'), CashTransactionResource::aksiBuat('Keluar'), CashTransactionResource::aksiBuat('Pindah')];
    }

    protected function getViewData(): array
    {
        $awal = today()->startOfMonth()->toDateString();
        $hari = today()->toDateString();
        $kas = Pembukuan::saldoKas();
        $lr = Pembukuan::labaRugi(max($awal, Pembukuan::mulai()), $hari);
        $arus = \Illuminate\Support\Facades\DB::table('journal_lines')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')->where('accounts.is_cash', true)
            ->whereNotIn('journals.kind', ['Pindah dana', 'Saldo awal'])->whereDate('journals.date', '>=', $awal)
            ->selectRaw('COALESCE(SUM(journal_lines.debit),0) as masuk, COALESCE(SUM(journal_lines.credit),0) as keluar')->first();

        return [
            'kas' => $kas,
            'totalKas' => array_sum(array_column($kas, 'saldo')),
            'masuk' => (int) $arus->masuk,
            'keluar' => (int) $arus->keluar,
            'lr' => $lr,
            'bulan' => today()->translatedFormat('F Y'),
            'terakhir' => Journal::query()->whereHas('lines.account', fn ($q) => $q->where('is_cash', true))->with('lines.account')->orderByDesc('date')->orderByDesc('id')->limit(12)->get(),
            'adaSaldoAwal' => Journal::query()->where('source_key', 'saldo-awal')->exists(),
            'mulai' => Pembukuan::mulai(),
            'tutup' => Pembukuan::tutupSampai(),
        ];
    }
}
