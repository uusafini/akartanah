<?php

namespace App\Filament\Pages;

use App\Models\Item;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Production;
use App\Models\Purchase;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Support\Ketersediaan;
use App\Support\Stok;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/** Laporan persediaan: nilai stok, barang menipis, penjualan & laba kotor, margin per varian, unduh CSV. */
class LaporanPersediaan extends Page
{
    protected string $view = 'filament.pages.laporan-persediaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';


    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Stok & nilai persediaan';

    protected static ?string $title = 'Laporan persediaan';

    public string $bulan = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('stok.lihat');
    }

    public function mount(): void
    {
        $this->bulan = now()->format('Y-m');
    }

    public function getSubheading(): ?string
    {
        return Ketersediaan::aktif() ? null : 'Stok belum terhubung ke penjualan (Pengaturan Situs), jadi penjualan belum memotong stok dan angka laba kotor masih kosong.';
    }

    private function awalAkhir(): array
    {
        $awal = Carbon::createFromFormat('Y-m-d', ($this->bulan ?: now()->format('Y-m')).'-01')->startOfMonth();

        return [$awal, $awal->copy()->endOfMonth()];
    }

    protected function getViewData(): array
    {
        $harga = Stok::bolehLihatHarga();
        [$awal, $akhir] = $this->awalAkhir();

        $stok = Item::query()->aktif()->withSum('levels as total_qty', 'qty')->orderBy('type')->orderBy('code')->get();
        $perJenis = $stok->groupBy('type')->map(fn ($g) => [
            'barang' => $g->count(),
            'nilai' => $g->sum(fn ($i) => (float) $i->total_qty * (float) $i->avg_cost),
        ]);
        $menipis = $stok->filter(fn ($i) => (float) $i->min_stock > 0 && (float) $i->total_qty <= (float) $i->min_stock)->values();

        $penjualan = $harga ? $this->penjualan($awal, $akhir) : null;

        return [
            'harga' => $harga,
            'nilaiTotal' => $perJenis->sum('nilai'),
            'perJenis' => $perJenis,
            'menipis' => $menipis,
            'penjualan' => $penjualan,
            'margin' => $harga ? $this->margin()->take(30) : collect(),
            'hutang' => $harga ? (int) Purchase::query()->where('is_cancelled', false)->where('payment_status', '!=', 'Lunas')->selectRaw('SUM(total - paid) as s')->value('s') : 0,
            'produksiJalan' => Production::query()->where('status', 'Berjalan')->count(),
            'pilihanBulan' => collect(range(0, 11))->mapWithKeys(fn ($n) => [now()->subMonths($n)->format('Y-m') => now()->subMonths($n)->locale('id')->translatedFormat('F Y')]),
            'rp' => fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'),
            'angka' => fn ($n) => Item::angka($n),
        ];
    }

    /** Pesanan yang stoknya keluar pada periode ini (tanggal mutasi Penjualan). */
    private function penjualan(Carbon $awal, Carbon $akhir): array
    {
        $ids = StockMovement::query()->where('type', 'Penjualan')->where('reference_type', (new Order())->getMorphClass())
            ->whereBetween('moved_on', [$awal->toDateString(), $akhir->toDateString()])->distinct()->pluck('reference_id');
        $pesanan = Order::query()->whereIn('id', $ids)->whereIn('status', ['Dikirim', 'Selesai'])->with('items')->get();
        $omzet = $pesanan->sum(fn ($o) => (int) $o->subtotal - (int) $o->discount);
        $hpp = $pesanan->sum(fn ($o) => $o->items->sum(fn ($b) => (float) $b->unit_cost * (int) $b->qty));

        return ['pesanan' => $pesanan->count(), 'omzet' => $omzet, 'hpp' => $hpp, 'laba' => $omzet - $hpp,
            'persen' => $omzet > 0 ? round(($omzet - $hpp) / $omzet * 100, 1) : null];
    }

    /** Margin per varian dari harga jual saat ini dan HPP barang (atau isi paket). */
    public function margin()
    {
        return ProductVariant::query()->where('is_active', true)->with(['product:id,name', 'item', 'components.item'])->get()
            ->map(function (ProductVariant $v) {
                $hpp = $v->item ? (float) $v->item->avg_cost : $v->components->sum(fn ($k) => (float) $k->qty * (float) $k->item?->avg_cost);

                return ['produk' => $v->product?->name, 'varian' => $v->name, 'sku' => $v->sku, 'harga' => (int) $v->price, 'hpp' => $hpp,
                    'margin' => (int) $v->price - $hpp, 'persen' => $v->price > 0 ? round(((int) $v->price - $hpp) / (int) $v->price * 100, 1) : null];
            })
            ->filter(fn ($r) => $r['hpp'] > 0)->sortBy('persen')->values();
    }

    protected function getHeaderActions(): array
    {
        $harga = Stok::bolehLihatHarga();

        return [
            ActionGroup::make([
                Action::make('csvStok')->label('Stok semua barang')->action(fn () => $this->csvStok()),
                Action::make('csvMutasi')->label('Mutasi stok bulan terpilih')->action(fn () => $this->csvMutasi()),
                Action::make('csvMargin')->label('Margin per varian')->visible($harga)->action(fn () => $this->csvMargin()),
            ])->label('Unduh CSV (Excel)')->icon(Heroicon::OutlinedArrowDownTray)->button()->color('gray'),
        ];
    }

    private function unduh(string $nama, array $kepala, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($kepala, $baris) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($f, $kepala, ';');
            foreach ($baris as $r) {
                fputcsv($f, $r, ';');
            }
            fclose($f);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function koma($n, int $d = 3): string
    {
        return str_replace('.', ',', (string) round((float) $n, $d));
    }

    public function csvStok(): StreamedResponse
    {
        $harga = Stok::bolehLihatHarga();
        $baris = StockLevel::query()->with(['item', 'warehouse'])->get()->sortBy(fn ($l) => $l->item?->code)->map(fn ($l) => array_merge(
            [$l->item?->code, $l->item?->name, $l->item?->type, $l->warehouse?->name, $l->item?->unit, $this->koma($l->qty), $this->koma($l->reserved), $this->koma($l->held), $this->koma($l->tersedia()), $this->koma($l->item?->min_stock)],
            $harga ? [$this->koma($l->item?->avg_cost, 2), $this->koma((float) $l->qty * (float) $l->item?->avg_cost, 0)] : []
        ));
        $kepala = array_merge(['Kode', 'Barang', 'Jenis', 'Gudang', 'Satuan', 'Stok', 'Dicadangkan', 'Tertahan uji', 'Bisa dijual', 'Stok minimum'], $harga ? ['HPP', 'Nilai stok'] : []);

        return $this->unduh('stok-'.now()->format('Y-m-d').'.csv', $kepala, $baris);
    }

    public function csvMutasi(): StreamedResponse
    {
        $harga = Stok::bolehLihatHarga();
        [$awal, $akhir] = $this->awalAkhir();
        $baris = StockMovement::query()->with(['item', 'warehouse', 'user'])->whereBetween('moved_on', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('id')->get()->map(fn ($m) => array_merge(
                [$m->moved_on->format('Y-m-d'), $m->item?->code, $m->item?->name, $m->warehouse?->name, $m->type, $this->koma($m->qty), $m->item?->unit, $this->koma($m->balance_after)],
                $harga ? [$this->koma($m->unit_cost, 2)] : [], [$m->note, $m->user?->name]
            ));
        $kepala = array_merge(['Tanggal', 'Kode', 'Barang', 'Gudang', 'Jenis', 'Jumlah', 'Satuan', 'Saldo'], $harga ? ['Harga pokok'] : [], ['Catatan', 'Petugas']);

        return $this->unduh('mutasi-stok-'.$this->bulan.'.csv', $kepala, $baris);
    }

    public function csvMargin(): StreamedResponse
    {
        abort_unless(Stok::bolehLihatHarga(), 403);
        $baris = $this->margin()->map(fn ($r) => [$r['produk'], $r['varian'], $r['sku'], $r['harga'], $this->koma($r['hpp'], 2), $this->koma($r['margin'], 0), $this->koma($r['persen'], 1)]);

        return $this->unduh('margin-'.now()->format('Y-m-d').'.csv', ['Produk', 'Varian', 'SKU', 'Harga jual', 'HPP', 'Margin', 'Margin %'], $baris);
    }
}
