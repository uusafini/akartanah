<?php

namespace App\Support;

use App\Models\Popup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Popup promo di website. Server memilih popup yang berlaku sekarang (status Aktif, tanggal, hari, jam; zona Asia/Jakarta),
 * urut prioritas. Browser memilih yang pertama yang belum dibatasi frekuensinya ("Sekali per hari", dst).
 */
class PopupPromo
{
    public const ZONA = 'Asia/Jakarta';

    /** Halaman yang boleh menampilkan popup (bukan checkout, keranjang, status pesanan, cek batch, halaman legal). */
    public const HALAMAN = ['beranda', 'katalog', 'produk', 'panduan.index', 'panduan.show', 'kabar.index', 'kabar.show', 'layanan', 'profil', 'cari'];

    /** Data untuk halaman ini, atau null bila tidak ada popup. */
    public static function untukHalaman(): ?array
    {
        $req = request();
        $pratinjau = (int) $req->query('pratinjau_popup');
        if ($pratinjau && auth()->user()?->can('website.lihat')) {
            $p = Popup::query()->with('product:id,slug')->find($pratinjau);

            return $p ? ['pratinjau' => true, 'pemicu' => 'waktu', 'tunda' => 800, 'daftar' => [self::data($p)]] : null;
        }
        if (! in_array($req->route()?->getName(), self::HALAMAN, true)) {
            return null;
        }
        $kini = Carbon::now(self::ZONA);
        $daftar = self::aktif()->filter(fn (Popup $p) => self::berlaku($p, $kini))->values();
        if ($daftar->isEmpty()) {
            return null;
        }

        return [
            'pemicu' => Situs::cfg('popup_pemicu', 'diam') === 'waktu' ? 'waktu' : 'diam',
            'tunda' => max(0, min(600, (int) Situs::cfg('popup_tunda', 15))) * 1000,
            'daftar' => $daftar->take(5)->map(fn (Popup $p) => self::data($p))->all(),
        ];
    }

    /**
     * Popup berstatus Aktif dan belum lewat tanggal selesai. Di-cache 5 menit sebagai array biasa
     * (Laravel tidak mengizinkan objek model di cache), lalu dibentuk ulang menjadi model.
     */
    public static function aktif(): \Illuminate\Support\Collection
    {
        $baris = Cache::remember('popup:aktif', 300, fn () => Popup::query()->with('product:id,slug,status')
            ->where('status', 'Aktif')
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', Carbon::now(self::ZONA)->toDateString()))
            ->orderBy('priority')->orderByDesc('id')->get()
            ->map(fn (Popup $p) => ['a' => $p->getAttributes(), 'produk' => $p->product?->getAttributes()])->all());

        return collect(is_array($baris) ? $baris : [])->map(function ($b) {
            $p = (new Popup)->newFromBuilder($b['a']);
            $p->setRelation('product', $b['produk'] ? (new \App\Models\Product)->newFromBuilder($b['produk']) : null);

            return $p;
        });
    }

    public static function berlaku(Popup $p, Carbon $kini): bool
    {
        $tgl = $kini->toDateString();
        if ($p->starts_on && $p->starts_on->toDateString() > $tgl) {
            return false;
        }
        if ($p->ends_on && $p->ends_on->toDateString() < $tgl) {
            return false;
        }
        $hari = array_map('strval', (array) ($p->days ?? []));
        if ($hari && ! in_array((string) $kini->dayOfWeek, $hari, true)) {
            return false;
        }
        $jam = $kini->format('H:i');
        $mulai = $p->time_start ? substr((string) $p->time_start, 0, 5) : null;
        $selesai = $p->time_end ? substr((string) $p->time_end, 0, 5) : null;
        if ($mulai && $selesai && $mulai > $selesai) {
            // melewati tengah malam, mis. 20:00–02:00
            return $jam >= $mulai || $jam < $selesai;
        }
        if ($mulai && $jam < $mulai) {
            return false;
        }
        if ($selesai && $jam >= $selesai) {
            return false;
        }
        if ($p->cta_action === 'produk' && (! $p->product || ! in_array($p->product->status ?? 'Aktif', ['Aktif', 'Uji pasar'], true))) {
            return false;
        }

        return true;
    }

    public static function data(Popup $p): array
    {
        $akhir = $p->ends_on ? Carbon::parse($p->ends_on->toDateString().' 23:59:59', self::ZONA) : null;
        $url = null;
        if ($p->cta_action === 'produk' && $p->product) {
            $url = route('produk', $p->product->slug);
        } elseif ($p->cta_action === 'tautan' && $p->cta_url) {
            $u = trim($p->cta_url);
            $url = Str::startsWith($u, ['https://', '/']) && ! Str::startsWith($u, '//') ? $u : null;
        }
        $coret = (int) $p->price_before;
        $promo = (int) $p->price_after;

        return [
            'id' => $p->id,
            'frek' => in_array($p->frequency, ['sesi', 'hari', 'sekali', 'selalu'], true) ? $p->frequency : 'hari',
            'tunda' => $p->delay_seconds !== null ? max(0, (int) $p->delay_seconds) * 1000 : null,
            'pita' => $p->ribbon ?: null,
            'besar' => $p->headline ?: null,
            'sub' => $p->subtitle ?: null,
            'judul' => $p->title,
            'ket' => $p->description ?: null,
            'gambar' => $p->image ? Situs::gambar($p->image) : null,
            // Harga coret hanya tampil bila memang lebih tinggi dari harga promo
            'coret' => $coret > 0 && ($promo === 0 || $coret > $promo) ? Situs::rupiah($coret) : null,
            'harga' => $promo > 0 ? Situs::rupiah($promo) : null,
            'voucher' => $p->voucher_code ?: null,
            'akhir' => $akhir && $p->countdown ? $akhir->toIso8601String() : null,
            'catatan' => $p->footnote ?: ($akhir ? 'Berlaku s.d. '.$akhir->locale('id')->translatedFormat('j M Y') : null),
            'tombol' => $p->cta_label ?: 'Ambil Promo Sekarang',
            'aksi' => $url ? $p->cta_action : 'wa',
            'url' => $url,
            'katalog' => route('katalog'),
        ];
    }

    public static function lupakan(): void
    {
        Cache::forget('popup:aktif');
    }
}
