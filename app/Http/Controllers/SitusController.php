<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Batch;
use App\Models\Category;
use App\Models\News;
use App\Models\Page;
use App\Models\Popup;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Halaman situs publik. Semua data dibaca dari database yang dikelola lewat dashboard.
 * Query yang berat disimpan sementara (cache) beberapa menit agar situs tetap cepat di shared hosting.
 */
class SitusController extends Controller
{
    /** Teks pengganti untuk artikel bertata letak khusus yang isinya belum dipindahkan. */
    private const ISI_BELUM_PINDAH = 'Artikel bertata letak khusus dari prototipe.';

    public function beranda()
    {
        // Tidak di-cache: isinya model database dan query-nya ringan.
        $unggulan = $this->produkTerlaris();
        $data = [
                'batch' => Batch::query()->with('product:id,slug,name')->where('status', 'Lolos')
                    ->whereHas('product', fn ($q) => $q->whereJsonContains('collections', 'seri-galuh'))->latest('id')->first(),
                'promo' => $this->promoAktif(),
                'unggulan' => $unggulan['produk'],
                'judulUnggulan' => $unggulan['judul'],
                'labelUnggulan' => $unggulan['label'],
                'koleksi' => Cache::remember('situs:koleksi', 300, fn () => $this->hitungKoleksi()),
                'panduan' => $this->artikelTerbit()->limit(6)->get(),
                'testimoni' => Testimonial::query()->with('product:id,slug,name,image')
                    ->where('status', 'Tampil')->where('consent', true)->orderBy('sort')->limit(10)->get(),
        ];

        return view('situs.beranda', $data + ['aktif' => 'beranda']);
    }

    public function katalog(Request $request)
    {
        $menu = $request->string('menu')->toString();
        $lini = $request->string('lini')->toString();
        $koleksi = $request->string('koleksi')->toString();
        $cari = trim($request->string('q')->toString());
        $urut = $request->string('urut', 'rekomendasi')->toString();

        $dasar = fn () => Product::query()->whereIn('status', ['Aktif', 'Uji pasar']);

        $query = $dasar()->with(['category:id,name,menu', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort')])
            ->withMin(['variants' => fn ($q) => $q->where('is_active', true)], 'price')
            ->withCount(['variants' => fn ($q) => $q->where('is_active', true)])
            ->when($menu, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('menu', $menu)))
            ->when($lini, fn ($q) => $q->where('line', $lini))
            ->when($koleksi, fn ($q) => $q->whereJsonContains('collections', $koleksi))
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$cari%")
                ->orWhere('short_description', 'like', "%$cari%")->orWhere('subcategory', 'like', "%$cari%")));

        match ($urut) {
            'termurah' => $query->orderBy('variants_min_price'),
            'termahal' => $query->orderByDesc('variants_min_price'),
            'nama' => $query->orderBy('name'),
            default => $query->orderByRaw('featured_rank is null')->orderBy('featured_rank')->orderBy('id'),
        };

        $produk = $query->paginate(12)->withQueryString();

        $jumlahMenu = Cache::remember('situs:jumlah-menu', 300, function () use ($dasar) {
            $perMenu = $dasar()->join('categories', 'categories.id', '=', 'products.category_id')
                ->selectRaw('categories.menu as menu, count(*) as n')->groupBy('categories.menu')->pluck('n', 'menu');

            return ['semua' => $dasar()->count(), 'originals' => $dasar()->where('line', 'AkarTanah Originals')->count()] + $perMenu->all();
        });

        $judul = $cari ? "Hasil pencarian “{$cari}”" : ($menu ?: ($lini ?: ($koleksi ? $this->namaKoleksi($koleksi) : 'Semua produk')));

        return view('situs.katalog', [
            'aktif' => 'katalog',
            'produk' => $produk,
            'jumlahMenu' => $jumlahMenu,
            'filter' => compact('menu', 'lini', 'koleksi', 'cari', 'urut'),
            'judulHalaman' => $judul,
            // Halaman hasil filter/cari tidak perlu diindeks terpisah, agar Google fokus ke halaman utama katalog.
            'noindex' => $cari !== '' || $request->has('urut'),
        ]);
    }

    public function produk(string $slug)
    {
        $produk = Product::query()->where('slug', $slug)->whereIn('status', ['Aktif', 'Uji pasar'])
            ->with(['category:id,name,slug,menu', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort')])
            ->firstOrFail();

        $batch = Batch::query()->where('product_id', $produk->id)->where('status', 'Lolos')->latest('id')->first();

        $terkait = Product::query()->whereIn('status', ['Aktif', 'Uji pasar'])->where('id', '!=', $produk->id)
            ->where('category_id', $produk->category_id)
            ->withMin(['variants' => fn ($q) => $q->where('is_active', true)], 'price')
            ->withCount(['variants' => fn ($q) => $q->where('is_active', true)])
            ->with('category:id,name,menu')->orderByRaw('featured_rank is null')->orderBy('featured_rank')->limit(6)->get();

        $panduan = $this->artikelTerbit()->whereJsonContains('related_products', $produk->code)->limit(3)->get();

        return view('situs.produk', compact('produk', 'batch', 'terkait', 'panduan') + ['aktif' => 'katalog']);
    }

    public function panduan(Request $request)
    {
        $pilar = $request->string('pilar')->toString();
        $cari = trim($request->string('q')->toString());

        $artikel = $this->artikelTerbit()
            ->when($pilar, fn ($q) => $q->where('pillar', $pilar))
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%$cari%")->orWhere('excerpt', 'like', "%$cari%")))
            ->paginate(10)->withQueryString();

        $daftarPilar = Cache::remember('situs:pilar', 300, fn () => $this->artikelTerbit()->reorder()
            ->selectRaw('pillar, count(*) as n')->whereNotNull('pillar')->groupBy('pillar')->orderByDesc('n')->pluck('n', 'pillar')->all());

        return view('situs.panduan.index', compact('artikel', 'pilar', 'cari', 'daftarPilar') + ['aktif' => 'panduan', 'noindex' => $cari !== '']);
    }

    public function artikel(string $slug)
    {
        $artikel = $this->artikelTerbit()->where('slug', $slug)->firstOrFail();

        $produk = collect();
        if ($artikel->related_products) {
            $produk = Product::query()->whereIn('code', $artikel->related_products)->whereIn('status', ['Aktif', 'Uji pasar'])
                ->withMin(['variants' => fn ($q) => $q->where('is_active', true)], 'price')->get();
        }

        $lainnya = $this->artikelTerbit()->where('id', '!=', $artikel->id)
            ->when($artikel->pillar, fn ($q) => $q->orderByRaw('pillar = ? desc', [$artikel->pillar]))->limit(4)->get();

        return view('situs.panduan.show', compact('artikel', 'produk', 'lainnya') + ['aktif' => 'panduan']);
    }

    public function kabar(Request $request)
    {
        $kategori = $request->string('kategori')->toString();
        $kabar = $this->kabarTerbit()->when($kategori, fn ($q) => $q->where('category', $kategori))->paginate(10)->withQueryString();
        $sorotan = $kategori || $kabar->currentPage() > 1 ? null : $this->kabarTerbit()
            ->where('featured', true)->where(fn ($q) => $q->whereNull('featured_until')->orWhere('featured_until', '>=', today()))->first();

        return view('situs.kabar.index', compact('kabar', 'kategori', 'sorotan') + ['aktif' => 'beranda']);
    }

    public function kabarDetail(string $slug)
    {
        $kabar = $this->kabarTerbit()->where('slug', $slug)->firstOrFail();
        $lainnya = $this->kabarTerbit()->where('id', '!=', $kabar->id)->limit(3)->get();

        return view('situs.kabar.show', compact('kabar', 'lainnya') + ['aktif' => 'beranda']);
    }

    public function halaman(string $slug)
    {
        $halaman = Page::query()->where('slug', $slug)->where('status', 'Terbit')->firstOrFail();

        return view('situs.halaman', compact('halaman') + ['aktif' => 'profil']);
    }

    public function batch(Request $request, ?string $kode = null)
    {
        // Form tanpa JavaScript (?kode=) dan QR lama (?batch=) diarahkan ke alamat rapi /batch/KODE
        $dariQuery = $request->query('kode') ?? $request->query('batch');
        if (! $kode && is_string($dariQuery) && trim($dariQuery) !== '') {
            return redirect()->route('batch', strtoupper(preg_replace('/\s+/', '', $dariQuery)));
        }
        if ($kode && $kode !== strtoupper($kode)) {
            return redirect()->route('batch', strtoupper($kode), 301);
        }

        $batch = $kode ? Batch::query()->with('product:id,slug,name,image')->where('code', $kode)->first() : null;
        $terbaru = Batch::query()->where('status', 'Lolos')->latest('packed_at')->latest('id')->limit(3)->pluck('code');

        return view('situs.batch', [
            'batch' => $batch,
            'kode' => $kode,
            'terbaru' => $terbaru,
            'aktif' => 'katalog',
            'noindex' => true,
        ]);
    }

    public function cari(Request $request)
    {
        $q = trim($request->string('q')->toString());
        $produk = collect();
        $artikel = collect();
        if (mb_strlen($q) >= 2) {
            $produk = Product::query()->whereIn('status', ['Aktif', 'Uji pasar'])
                ->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('short_description', 'like', "%$q%"))
                ->withMin(['variants' => fn ($v) => $v->where('is_active', true)], 'price')->limit(8)->get();
            $artikel = $this->artikelTerbit()->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('excerpt', 'like', "%$q%"))->limit(6)->get();
        }

        return view('situs.cari', compact('q', 'produk', 'artikel') + ['aktif' => null, 'noindex' => true]);
    }

    public function profil()
    {
        return view('situs.profil', ['aktif' => 'profil']);
    }

    public function layanan()
    {
        return view('situs.layanan', [
            'aktif' => 'layanan',
            'proyek' => \App\Models\Project::query()->tampil()->get()->map->keModal()->values()->all(),
        ]);
    }

    public function sitemap()
    {
        $xml = Cache::remember('situs:sitemap', 3600, function () {
            $url = collect([
                ['loc' => route('beranda'), 'prio' => '1.0'],
                ['loc' => route('katalog'), 'prio' => '0.9'],
                ['loc' => route('panduan.index'), 'prio' => '0.8'],
                ['loc' => route('kabar.index'), 'prio' => '0.6'],
                ['loc' => route('layanan'), 'prio' => '0.6'],
                ['loc' => route('profil'), 'prio' => '0.5'],
            ]);
            Product::query()->whereIn('status', ['Aktif', 'Uji pasar'])->get(['slug', 'updated_at'])
                ->each(fn ($p) => $url->push(['loc' => route('produk', $p->slug), 'mod' => $p->updated_at, 'prio' => '0.8']));
            $this->artikelTerbit()->get(['slug', 'updated_at'])
                ->each(fn ($a) => $url->push(['loc' => route('panduan.show', $a->slug), 'mod' => $a->updated_at, 'prio' => '0.7']));
            $this->kabarTerbit()->get(['slug', 'updated_at'])
                ->each(fn ($k) => $url->push(['loc' => route('kabar.show', $k->slug), 'mod' => $k->updated_at, 'prio' => '0.5']));
            Page::query()->where('status', 'Terbit')->get(['slug', 'updated_at'])
                ->each(fn ($h) => $url->push(['loc' => route('halaman', $h->slug), 'mod' => $h->updated_at, 'prio' => '0.3']));

            return view('situs.sitemap', ['url' => $url])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $isi = \App\Support\Situs::bolehDiindeks()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /cari\nDisallow: /keranjang\nDisallow: /checkout\nDisallow: /pesanan\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($isi, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    // ------------------------------------------------------------------

    /** Artikel yang sudah terbit dan isinya lengkap (artikel khusus yang belum dipindahkan disembunyikan). */
    private function artikelTerbit(): Builder
    {
        return Article::query()->where('status', 'Terbit')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('body')->orWhere('body', 'not like', self::ISI_BELUM_PINDAH.'%'))
            ->orderByDesc('published_at')->orderByDesc('id');
    }

    private function kabarTerbit(): Builder
    {
        return News::query()->where('status', 'Terbit')->where('date', '<=', today())
            ->orderByDesc('pinned')->orderByDesc('date')->orderByDesc('id');
    }

    /**
     * Produk Terlaris di beranda, dipilih dan diurutkan tim di dashboard (Penjualan › Produk terlaris).
     * Setiap baris boleh menentukan varian yang ditampilkan; bila kosong dipakai varian pertama.
     */
    private function produkTerlaris(): array
    {
        $cfg = (array) \App\Models\Setting::ambil('terlaris', []);
        $daftar = collect($cfg['daftar'] ?? [])->filter(fn ($b) => ! empty($b['product_id']))->values();
        $dasar = fn () => Product::query()->whereIn('status', ['Aktif', 'Uji pasar'])
            ->with(['variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort')]);

        if ($daftar->isEmpty()) {
            $produk = $dasar()->whereNotNull('featured_rank')->orderBy('featured_rank')->limit(5)->get();
        } else {
            $ada = $dasar()->whereIn('id', $daftar->pluck('product_id'))->get()->keyBy('id');
            $produk = $daftar->map(function ($b) use ($ada) {
                $p = $ada->get($b['product_id']);
                if ($p) {
                    $p->varianTampil = $p->variants->firstWhere('id', $b['variant_id'] ?? null) ?? $p->variants->first();
                }

                return $p;
            })->filter()->values();
        }

        return [
            'judul' => $cfg['judul'] ?? 'Produk Terlaris',
            'label' => $cfg['label'] ?? 'No. 1 terlaris',
            'produk' => $produk,
        ];
    }

    /** Promo khusus untuk kartu beranda: yang berlaku, tampil di beranda, dan isinya masih bisa dibeli. */
    private function promoAktif(): ?\App\Models\Promo
    {
        return \App\Models\Promo::query()->berlaku()->where('show_on_home', true)
            ->with('items.variant.product')->orderBy('priority')->orderByDesc('id')->get()
            ->first(fn ($p) => $p->bisaDibeli());
    }

    /** Jumlah produk per koleksi untuk ubin "Belanja sesuai kebutuhanmu". */
    private function hitungKoleksi(): array
    {
        $hitung = [];
        Product::query()->whereIn('status', ['Aktif', 'Uji pasar'])->pluck('collections')
            ->each(function ($k) use (&$hitung) {
                foreach ((array) $k as $x) {
                    $hitung[$x] = ($hitung[$x] ?? 0) + 1;
                }
            });

        return $hitung;
    }

    private function namaKoleksi(string $slug): string
    {
        $semua = collect(config('situs.koleksi'))->flatten(1);

        return $semua->firstWhere('koleksi', $slug)['nama'] ?? Str::headline($slug);
    }
}
