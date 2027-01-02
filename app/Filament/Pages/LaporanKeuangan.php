<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\FixedAsset;
use App\Models\Purchase;
use App\Support\Pembukuan;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/** Laba rugi, neraca, buku besar, dan catatan atas laporan keuangan (SAK EMKM). */
class LaporanKeuangan extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $navigationLabel = 'Keuangan';

    protected static ?string $title = 'Laporan keuangan';
    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';


    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'laporan-keuangan';

    protected string $view = 'filament.keuangan.laporan';

    #[Url]
    public string $lap = 'laba-rugi';

    #[Url]
    public ?string $dari = null;

    #[Url]
    public ?string $sampai = null;

    #[Url]
    public ?int $akun = null;

    /** Cabang untuk laba rugi & buku besar; kosong = gabungan semua cabang. */
    #[Url]
    public ?int $cabang = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('keuangan.lihat');
    }

    public function mount(): void
    {
        $this->dari ??= max(today()->startOfYear()->toDateString(), Pembukuan::mulai());
        $this->sampai ??= today()->toDateString();
        $this->akun ??= Pembukuan::akunTunai();
        Pembukuan::aman(fn () => Pembukuan::susutkan());
    }

    public function pilihLap(string $lap): void
    {
        $this->lap = in_array($lap, ['laba-rugi', 'neraca', 'buku-besar', 'catatan'], true) ? $lap : 'laba-rugi';
    }

    public function periode(string $p): void
    {
        [$this->dari, $this->sampai] = match ($p) {
            'bulan-ini' => [today()->startOfMonth()->toDateString(), today()->toDateString()],
            'bulan-lalu' => [today()->subMonthNoOverflow()->startOfMonth()->toDateString(), today()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [today()->startOfYear()->toDateString(), today()->toDateString()],
        };
        $this->dari = max($this->dari, Pembukuan::mulai());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cetak')->label('Cetak / PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')->alpineClickHandler('window.print()'),
            Action::make('cocokkan')->label('Samakan persediaan dengan gudang')->icon(Heroicon::OutlinedScale)->color('gray')
                ->visible(fn () => $this->lap === 'neraca' && auth()->user()?->can('keuangan.ubah'))
                ->requiresConfirmation()->modalDescription('Saldo akun Persediaan disamakan dengan nilai stok di Gudang per hari ini. Selisihnya dicatat sebagai selisih persediaan.')
                ->action(function () {
                    $n = Pembukuan::cocokkanPersediaan(today()->toDateString());
                    \App\Support\Aktivitas::aksi('Keuangan', 'Samakan persediaan dengan gudang', null, ['Selisih' => $n]);
                    Notification::make()->title($n ? 'Disesuaikan '.Pembukuan::rp($n) : 'Sudah sama')->success()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $dari = $this->dari ?: Pembukuan::mulai();
        $sampai = $this->sampai ?: today()->toDateString();
        $data = ['dari' => $dari, 'sampai' => $sampai, 'daftarCabang' => \App\Models\Branch::pilihan(), 'namaCabang' => $this->cabang ? \App\Models\Branch::query()->whereKey($this->cabang)->value('name') : null, 'nama' => \App\Support\Situs::cfg()['badan_usaha'] ?? \App\Support\Situs::cfg()['nama'] ?? 'AkarTanah'];

        if ($this->lap === 'laba-rugi') {
            $data['lr'] = Pembukuan::labaRugi($dari, $sampai, $this->cabang);
            if (! $this->cabang) {
                $data['perCabang'] = \App\Models\Branch::query()->orderBy('sort')->get()->map(fn ($c) => ['nama' => $c->name, 'lr' => Pembukuan::labaRugi($dari, $sampai, $c->id)])->all();
            }
            $lama = \Carbon\Carbon::parse($dari)->diffInDays(\Carbon\Carbon::parse($sampai)) + 1;
            $dariLalu = \Carbon\Carbon::parse($dari)->subDays($lama)->toDateString();
            $data['lalu'] = $dariLalu >= Pembukuan::mulai() ? Pembukuan::labaRugi($dariLalu, \Carbon\Carbon::parse($dari)->subDay()->toDateString(), $this->cabang) : null;
        } elseif ($this->lap === 'neraca') {
            $data['nr'] = Pembukuan::neraca($sampai);
            $data['stokGudang'] = Pembukuan::nilaiStokGudang();
        } elseif ($this->lap === 'buku-besar') {
            $a = Account::query()->find($this->akun);
            $data['akunDipilih'] = $a;
            $data['daftarAkun'] = Account::query()->orderBy('code')->get();
            if ($a) {
                $awal = (int) (Pembukuan::saldoAkun(null, \Carbon\Carbon::parse($dari)->subDay()->toDateString(), $this->cabang)[$a->id] ?? 0);
                $data['saldoAwal'] = Pembukuan::nilai($a, $awal);
                $data['baris'] = DB::table('journal_lines')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                    ->where('journal_lines.account_id', $a->id)->when($this->cabang, fn ($q) => $q->where('journals.branch_id', $this->cabang))->whereDate('journals.date', '>=', $dari)->whereDate('journals.date', '<=', $sampai)
                    ->orderBy('journals.date')->orderBy('journals.id')
                    ->select('journals.id', 'journals.date', 'journals.number', 'journals.description', 'journals.kind', 'journal_lines.debit', 'journal_lines.credit', 'journal_lines.memo')->get();
            }
        } else {
            $data['nr'] = Pembukuan::neraca($sampai);
            $data['aset'] = FixedAsset::query()->whereNull('disposed_on')->orderBy('acquired_on')->get();
            $data['hutangPemasok'] = Purchase::query()->where('is_cancelled', false)->whereColumn('paid', '<', 'total')->with('supplier')->get()
                ->groupBy(fn ($p) => $p->supplier?->name ?? '-')->map(fn ($g) => $g->sum(fn ($p) => $p->sisaBayar()))->filter()->sortDesc();
        }

        return $data;
    }
}
