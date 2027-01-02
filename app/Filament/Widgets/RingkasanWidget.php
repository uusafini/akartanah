<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\KbItems\KbItemResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Article;
use App\Models\KbItem;
use App\Models\News;
use App\Models\Order;
use App\Models\Persona;
use App\Models\Product;
use App\Models\Testimonial;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

/**
 * Ringkasan dashboard, mengikuti tata letak prototipe:
 * strip chat, empat kartu angka, grafik 12 bulan, dan panel "Perlu perhatian".
 */
class RingkasanWidget extends Widget
{
    protected string $view = 'filament.widgets.ringkasan';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('ringkasan.lihat');
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $lunas = fn () => Order::query()->whereNotIn('status', ['Dibatalkan', 'Menunggu bayar']);
        $bulan = fn (Carbon $t) => $lunas()->whereBetween('created_at', [$t->copy()->startOfMonth(), $t->copy()->endOfMonth()]);

        $ini = (int) $bulan(now())->sum('total');
        $lalu = (int) $bulan(now()->subMonthNoOverflow())->sum('total');
        $perubahan = $lalu > 0 ? (int) round(($ini - $lalu) / $lalu * 100) : ($ini > 0 ? 100 : 0);

        $grafik = collect(range(11, 0))->map(function (int $mundur) use ($bulan) {
            $t = now()->startOfMonth()->subMonthsNoOverflow($mundur);
            $q = $bulan($t);

            return ['label' => $t->locale('id')->translatedFormat('M'), 'nilai' => (int) $q->sum('total'), 'jumlah' => $q->count()];
        });
        $puncak = max(1, $grafik->max('nilai'));
        $terbaik = $grafik->sortByDesc('nilai')->first();

        $konfirmasi = Order::query()->where('status', 'Menunggu konfirmasi')->count();
        $perluProses = Order::query()->whereIn('status', ['Dibayar', 'Dikemas'])->count();
        $menungguBayar = Order::query()->where('status', 'Menunggu bayar')->count();
        $tinjauArtikel = Article::query()->where('status', 'Perlu ditinjau')->count() + News::query()->where('status', 'Perlu ditinjau')->count();
        $testiTanpaIzin = Testimonial::query()->where('consent', false)->count();
        $kbKedaluwarsa = KbItem::query()->where('status', 'Aktif')->whereNotNull('valid_until')->where('valid_until', '<', today())->count();
        $stokMenipis = \App\Models\Item::query()->aktif()->where('min_stock', '>', 0)
            ->whereRaw('COALESCE((select sum(qty) from stock_levels where stock_levels.item_id = items.id), 0) <= items.min_stock')->count();

        $hutangTempo = \App\Support\Stok::bolehLihatHarga() ? \App\Models\Purchase::query()->where('is_cancelled', false)->where('payment_status', '!=', 'Lunas')
            ->whereNotNull('due_on')->whereDate('due_on', '<=', today()->addDays(7))->count() : 0;
        $belumDiterima = $user->can('stok.lihat') || $user->can('pembelian.lihat') ? \App\Models\Purchase::query()->where('is_cancelled', false)->where('receive_status', '!=', 'Diterima')->count() : 0;

        $menungguHarga = \App\Support\Harga::bolehUbah() ? \App\Models\ProductVariant::query()->where('price_pending', true)->whereHas('product')->count() : 0;
        $batchUji = \App\Models\Batch::query()->where('status', 'Menunggu uji')->count();
        $loginGagal = $user->can('log.lihat') ? \App\Models\ActivityLog::query()->where('event', 'login_gagal')->where('created_at', '>=', now()->subDay())->count() : 0;
        $jadwalBibit = $user->can('pembibitan.lihat') ? collect(\App\Models\NurseryBatch::jadwalJatuhTempo()) : collect();
        $bibitTelat = $jadwalBibit->where('terlambat', true)->count();

        $perhatian = array_values(array_filter([
            $menungguHarga ? ['teks' => "$menungguHarga varian produk baru menunggu harga jual", 'url' => \App\Filament\Resources\HargaJual\HargaJualResource::getUrl('index', ['tab' => 'menunggu'])] : null,
            $hutangTempo ? ['teks' => "$hutangTempo nota pembelian jatuh tempo dalam 7 hari", 'url' => \App\Filament\Resources\Purchases\PurchaseResource::getUrl('index', ['tab' => 'hutang'])] : null,
            $belumDiterima ? ['teks' => "$belumDiterima nota pembelian barangnya belum diterima lengkap", 'url' => \App\Filament\Resources\Purchases\PurchaseResource::canViewAny() ? \App\Filament\Resources\Purchases\PurchaseResource::getUrl('index', ['tab' => 'terima']) : null] : null,
            $konfirmasi ? ['teks' => "$konfirmasi pesanan baru dari situs menunggu konfirmasi ongkir", 'url' => $user->can('pesanan.lihat') ? OrderResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'Menunggu konfirmasi']]]) : null] : null,
            $perluProses ? ['teks' => "$perluProses pesanan sudah dibayar dan perlu dikemas atau dikirim", 'url' => $user->can('pesanan.lihat') ? OrderResource::getUrl() : null] : null,
            $menungguBayar ? ['teks' => "$menungguBayar pesanan menunggu pembayaran", 'url' => $user->can('pesanan.lihat') ? OrderResource::getUrl() : null] : null,
            $tinjauArtikel ? ['teks' => "$tinjauArtikel tulisan menunggu ditinjau sebelum terbit", 'url' => $user->can('artikel.lihat') ? ArticleResource::getUrl() : null] : null,
            $stokMenipis ? ['teks' => "$stokMenipis barang stoknya di bawah batas minimum", 'url' => $user->can('stok.lihat') ? \App\Filament\Resources\StockLevels\StockLevelResource::getUrl() : null] : null,
            $kbKedaluwarsa ? ['teks' => "$kbKedaluwarsa item basis pengetahuan sudah lewat masa berlaku", 'url' => $user->can('chat.lihat') ? KbItemResource::getUrl() : null] : null,
            $loginGagal >= 3 ? ['teks' => $loginGagal.' percobaan login gagal dalam 24 jam terakhir', 'url' => \App\Filament\Resources\ActivityLogs\ActivityLogResource::getUrl('index', ['tab' => 'gagal'])] : null,
            $jadwalBibit->isNotEmpty() ? ['teks' => $jadwalBibit->count().' jadwal perawatan bibit hari ini'.($bibitTelat ? " ($bibitTelat terlambat)" : ''), 'url' => \App\Filament\Pages\JadwalPerawatan::getUrl()] : null,
            $batchUji ? ['teks' => "$batchUji batch produksi menunggu uji mutu", 'url' => $user->can('batch.lihat') ? \App\Filament\Resources\Batches\BatchResource::getUrl() : null] : null,
            $testiTanpaIzin ? ['teks' => "$testiTanpaIzin testimoni belum punya izin tayang", 'url' => $user->can('website.lihat') ? TestimonialResource::getUrl() : null] : null,
        ]));

        return [
            'rp' => fn (int $n) => 'Rp '.number_format($n, 0, ',', '.'),
            'lihatUang' => $user->can('pesanan.lihat'),
            'ini' => $ini,
            'jumlahIni' => $bulan(now())->count(),
            'perubahan' => $perubahan,
            'perluProses' => $perluProses + $konfirmasi,
            'konfirmasi' => $konfirmasi,
            'menungguBayar' => $menungguBayar,
            'produkAktif' => Product::query()->where('status', 'Aktif')->count(),
            'produkUji' => Product::query()->where('status', 'Uji pasar')->count(),
            'kbAktif' => KbItem::query()->where('status', 'Aktif')->count(),
            'lihatPelanggan' => $user->can('pelanggan.lihat'),
            'pelangganBaru' => \App\Models\Customer::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'pelangganTotal' => \App\Models\Customer::query()->count(),
            'urlPelanggan' => \App\Filament\Resources\Customers\CustomerResource::getUrl(),
            'urlKatalog' => route('katalog'),
            'personaAktif' => Persona::query()->where('is_active', true)->count(),
            'grafik' => $grafik,
            'puncak' => $puncak,
            'total12' => $grafik->sum('nilai'),
            'jumlah12' => $grafik->sum('jumlah'),
            'terbaik' => $terbaik['nilai'] > 0 ? $terbaik : null,
            'perhatian' => $perhatian,
        ];
    }
}
