<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Promo;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logika keranjang dan pesanan dari situs.
 * Isi keranjang disimpan di browser pengunjung; server hanya percaya ID varian dan jumlah,
 * lalu menghitung ulang harga dari database saat checkout.
 */
class Keranjang
{
    public const MAKS_JUMLAH = 999;

    public const MAKS_BARIS = 50;

    /** Data terkini varian untuk ditampilkan di keranjang. */
    public static function dataVarian(array $ids): Collection
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, self::MAKS_BARIS);

        $varian = ProductVariant::query()->whereIn('id', $ids)->with(['product:id,slug,name,image,status', 'components'])->get();
        Ketersediaan::muat($varian->flatMap(fn ($v) => array_keys(Ketersediaan::kebutuhan($v)))->all());

        return $varian
            ->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'produk' => $v->product?->name,
                'varian' => $v->name,
                'harga' => (int) $v->price,
                'coret' => $v->compare_price ? (int) $v->compare_price : null,
                'gambar' => Situs::gambar($v->image ?: $v->product?->image),
                'url' => $v->product ? route('produk', $v->product->slug) : null,
                'tersedia' => $v->is_active && (int) $v->price > 0 && in_array($v->product?->status, ['Aktif', 'Uji pasar'], true) && Ketersediaan::bolehBeli($v),
                'stok' => Ketersediaan::status($v),
            ])->keyBy('id');
    }

    /** Data terkini promo di keranjang. */
    public static function dataPromo(array $ids): Collection
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, self::MAKS_BARIS);

        return Promo::query()->whereIn('id', $ids)->with('items.variant.product')->get()
            ->map(fn (Promo $p) => self::infoPromo($p))->keyBy('id');
    }

    public static function infoPromo(Promo $p): array
    {
        $berlaku = Promo::query()->berlaku()->whereKey($p->id)->exists();
        $sisa = $p->sisaKuota();

        return [
            'id' => $p->id,
            'judul' => $p->title,
            'isi' => $p->teksIsi(),
            'harga' => (int) $p->promo_price,
            'normal' => $p->hargaNormal(),
            'label' => $p->label(),
            'gambar' => Situs::gambar($p->gambarUtama()),
            'tersedia' => $berlaku && $p->bisaDibeli() && $p->items->every(fn ($i) => $i->variant && Ketersediaan::bolehBeli($i->variant, (int) $i->qty)),
            'maks' => $sisa === null ? (int) $p->max_per_order : min((int) $p->max_per_order, $sisa),
            'berakhir' => $p->ends_at?->toIso8601String(),
        ];
    }

    /** Ubah nomor HP Indonesia ke format 62xxxxxxxxx. Null bila tidak valid. */
    public static function normalisasiHp(string $hp): ?string
    {
        $angka = preg_replace('/\D/', '', $hp);
        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return preg_match('/^628\d{7,12}$/', $angka) ? $angka : null;
    }

    /** 6281234567890 → 0812-3456-7890 untuk ditampilkan. */
    public static function tampilHp(?string $hp): string
    {
        $lokal = preg_replace('/^62/', '0', (string) $hp);

        return trim(implode('-', str_split($lokal, 4)), '-');
    }

    public static function minimalBelanja(): int
    {
        return (int) Situs::cfg('min_belanja', 0);
    }

    /**
     * Buat pesanan. $baris = [['v' => id varian, 'q' => jumlah], ...]
     *
     * @return array{0: ?Order, 1: ?string} [pesanan, pesan kesalahan]
     */
    public static function buatPesanan(array $baris, array $data): array
    {
        $jumlah = [];
        $paket = [];
        foreach (array_slice($baris, 0, self::MAKS_BARIS) as $b) {
            $q = max(0, min(self::MAKS_JUMLAH, (int) ($b['q'] ?? 0)));
            if (! empty($b['p'])) {
                $pid = (int) $b['p'];
                if ($pid > 0 && $q > 0) {
                    $paket[$pid] = ($paket[$pid] ?? 0) + $q;
                }

                continue;
            }
            $id = (int) ($b['v'] ?? 0);
            if ($id > 0 && $q > 0) {
                $jumlah[$id] = ($jumlah[$id] ?? 0) + $q;
            }
        }
        if (! $jumlah && ! $paket) {
            return [null, 'Keranjang masih kosong.'];
        }

        $varian = ProductVariant::query()->whereIn('id', array_keys($jumlah))->with('product:id,name,status')->get()->keyBy('id');
        $item = [];
        foreach ($jumlah as $id => $q) {
            $v = $varian->get($id);
            if (! $v || ! $v->is_active || (int) $v->price <= 0 || ! in_array($v->product?->status, ['Aktif', 'Uji pasar'], true)) {
                return [null, 'Ada produk di keranjang yang sudah tidak tersedia. Muat ulang halaman keranjang lalu coba lagi.'];
            }
            $q = min($q, self::MAKS_JUMLAH);
            $item[] = ['product_variant_id' => $v->id, 'name' => $v->product->name.' – '.$v->name, 'qty' => $q, 'price' => (int) $v->price, 'total' => (int) $v->price * $q];
        }

        // Promo: harga dan kuota diperiksa ulang di server
        $diskon = 0;
        $promo = Promo::query()->berlaku()->whereIn('id', array_keys($paket))->with('items.variant.product')->get()->keyBy('id');
        foreach ($paket as $pid => $q) {
            $p = $promo->get($pid);
            if (! $p || ! $p->bisaDibeli()) {
                return [null, 'Promo di keranjang sudah berakhir atau habis. Hapus dari keranjang lalu coba lagi.'];
            }
            $maks = $p->sisaKuota() === null ? (int) $p->max_per_order : min((int) $p->max_per_order, $p->sisaKuota());
            if ($q > $maks) {
                return [null, "Promo {$p->title} maksimal {$maks} paket per pesanan."];
            }
            $pertama = true;
            foreach ($p->items as $pi) {
                $v = $pi->variant;
                $n = $pi->qty * $q;
                $item[] = [
                    'product_variant_id' => $v->id, 'name' => $v->product->name.' – '.$v->name.' (promo: '.Str::limit($p->title, 30).')',
                    'qty' => $n, 'price' => (int) $v->price, 'total' => (int) $v->price * $n,
                    'promo_id' => $p->id, 'promo_lead' => $pertama, 'promo_qty' => $pertama ? $q : null,
                ];
                $pertama = false;
            }
            $diskon += max(0, $p->hargaNormal() - (int) $p->promo_price) * $q;
        }

        // Stok: hanya bila "Hubungkan stok ke penjualan" menyala; varian pre-order tetap boleh.
        if (Ketersediaan::aktif()) {
            $perVarian = [];
            foreach ($item as $b) {
                $perVarian[$b['product_variant_id']] = ($perVarian[$b['product_variant_id']] ?? 0) + $b['qty'];
            }
            $cek = ProductVariant::query()->whereIn('id', array_keys($perVarian))->with(['components', 'product:id,name'])->get();
            Ketersediaan::muat($cek->flatMap(fn ($v) => array_keys(Ketersediaan::kebutuhan($v)))->all());
            foreach ($cek as $v) {
                if (! Ketersediaan::bolehBeli($v, $perVarian[$v->id])) {
                    return [null, 'Stok '.$v->product?->name.' – '.$v->name.' tidak mencukupi jumlah yang dipesan. Kurangi jumlahnya atau tanyakan stok lewat WhatsApp.'];
                }
            }
        }

        $subtotal = array_sum(array_column($item, 'total'));
        if ($subtotal - $diskon < self::minimalBelanja()) {
            return [null, 'Minimal belanja '.Situs::rupiah(self::minimalBelanja()).'.'];
        }

        $hp = self::normalisasiHp($data['hp']);

        $ongkir = $data['ongkir'] ?? null;
        $biayaKirim = $ongkir ? (int) $ongkir['biaya'] : 0;
        $status = $ongkir && Situs::cfg('ongkir_langsung_bayar', true) ? 'Menunggu bayar' : 'Menunggu konfirmasi';

        $order = DB::transaction(function () use ($data, $hp, $item, $subtotal, $diskon, $paket, $ongkir, $biayaKirim, $status) {
            // Kunci baris promo agar kuota tidak terlampaui oleh pesanan bersamaan
            if ($paket) {
                foreach (Promo::query()->whereIn('id', array_keys($paket))->lockForUpdate()->get() as $p) {
                    $sisa = $p->sisaKuota();
                    if ($sisa !== null && $paket[$p->id] > $sisa) {
                        throw new \RuntimeException('KUOTA');
                    }
                }
            }

            $pelanggan = Customer::query()->withTrashed()->firstOrNew(['phone' => $hp]);
            $pelanggan->fill([
                'name' => $data['nama'],
                'city' => $data['kota'],
                'address' => $data['alamat'],
                'postal_code' => $data['kodepos'] ?: $pelanggan->postal_code,
            ]);
            if ($pelanggan->trashed()) {
                $pelanggan->restore();
            }
            $pelanggan->save();

            $order = Order::query()->create([
                'number' => self::nomorBaru(),
                'customer_id' => $pelanggan->id,
                'recipient_name' => $data['nama'],
                'recipient_phone' => $hp,
                'channel' => 'web',
                'status' => $status,
                'subtotal' => $subtotal,
                'shipping' => $biayaKirim,
                'discount' => $diskon,
                'total' => $subtotal - $diskon + $biayaKirim,
                'courier' => $ongkir ? (Ongkir::KURIR[$ongkir['kode']] ?? strtoupper($ongkir['kode'])) : null,
                'shipping_service' => $ongkir['layanan'] ?? null,
                'shipping_etd' => $ongkir ? Str::limit((string) $ongkir['etd'], 40, '') : null,
                'destination_id' => $ongkir['tujuan_id'] ?? null,
                'destination_label' => $ongkir ? Str::limit((string) ($ongkir['tujuan_label'] ?? ''), 255, '') : null,
                'weight_gram' => $ongkir['berat'] ?? null,
                'payment_method' => 'transfer',
                'shipping_address' => $data['alamat'],
                'city' => $data['kota'],
                'postal_code' => $data['kodepos'] ?: null,
                'notes' => $data['catatan'] ?: null,
                'consent_at' => now(),
                'access_token' => Str::random(32),
            ]);
            $order->items()->createMany($item);

            // Langsung "Menunggu bayar": stok dicadangkan sekarang (bila stok terhubung ke penjualan)
            if ($status === 'Menunggu bayar') {
                PenjualanStok::sinkron($order);
            }

            return $order;
        });

        return [$order, null];
    }

    /** Dipanggil controller; mengubah kegagalan kuota menjadi pesan yang mudah dipahami. */
    public static function buatPesananAman(array $baris, array $data): array
    {
        try {
            return self::buatPesanan($baris, $data);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'KUOTA') {
                return [null, 'Kuota promo baru saja habis. Hapus promo dari keranjang lalu coba lagi.'];
            }
            if ($e instanceof \App\Exceptions\StokKurang) {
                return [null, $e->getMessage().' Kurangi jumlahnya atau tanyakan stok lewat WhatsApp.'];
            }
            throw $e;
        }
    }

    /** Nomor pesanan berurutan per bulan, mis. AT-2701-0001. */
    private static function nomorBaru(): string
    {
        $awalan = 'AT-'.now()->format('ym').'-';
        $terakhir = Order::query()->withTrashed()->where('number', 'like', $awalan.'%')->lockForUpdate()
            ->orderByDesc('number')->value('number');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    /** Pesan WhatsApp dari pelanggan ke toko setelah checkout. */
    public static function pesanPelanggan(Order $o): string
    {
        $baris = ["Halo AkarTanah, saya sudah membuat pesanan *{$o->number}*:"];
        foreach ($o->items as $i) {
            $baris[] = "• {$i->name} × {$i->qty} = ".Situs::rupiah($i->total);
        }
        $baris[] = 'Subtotal: '.Situs::rupiah($o->subtotal);
        if ($o->discount) {
            $baris[] = 'Diskon promo: -'.Situs::rupiah($o->discount);
            $baris[] = 'Setelah diskon: '.Situs::rupiah($o->subtotal - $o->discount);
        }
        $baris[] = "Kirim ke: {$o->recipient_name}, {$o->shipping_address}, ".($o->destination_label ?: $o->city).($o->postal_code && ! $o->destination_label ? " {$o->postal_code}" : '');
        if ($o->shipping) {
            $baris[] = 'Ongkir '.trim($o->courier.' '.$o->shipping_service).': '.Situs::rupiah($o->shipping);
            $baris[] = '*Total: '.Situs::rupiah($o->total).'*';
            $baris[] = 'Saya akan transfer ke rekening resmi AkarTanah. Terima kasih.';
        } else {
            $baris[] = 'Mohon info ongkir dan total pembayarannya. Terima kasih.';
        }

        return implode("\n", $baris);
    }

    /** Pesan WhatsApp dari admin ke pelanggan berisi rincian dan cara bayar. */
    public static function pesanRincian(Order $o): string
    {
        $o->loadMissing('items');
        $baris = ["Halo Kak {$o->recipient_name}, terima kasih sudah berbelanja di AkarTanah.", '', "Rincian pesanan *{$o->number}*:"];
        foreach ($o->items as $i) {
            $baris[] = "• {$i->name} × {$i->qty} = ".Situs::rupiah($i->total);
        }
        $baris[] = 'Subtotal: '.Situs::rupiah($o->subtotal);
        $baris[] = 'Ongkir'.($o->courier ? ' ('.trim($o->courier.' '.$o->shipping_service).')' : '').': '.Situs::rupiah($o->shipping);
        if ($o->discount) {
            $baris[] = 'Diskon promo: -'.Situs::rupiah($o->discount);
        }
        $baris[] = '*Total: '.Situs::rupiah($o->total).'*';
        $rekening = (array) Situs::cfg('rekening', []);
        if ($rekening) {
            $baris[] = '';
            $baris[] = 'Pembayaran bisa ditransfer ke rekening resmi AkarTanah:';
            foreach ($rekening as $r) {
                $baris[] = '• '.($r['bank'] ?? '').' '.($r['nomor'] ?? '').' a.n. '.($r['atas_nama'] ?? '');
            }
            $baris[] = 'AkarTanah tidak pernah meminta transfer ke rekening pribadi lain.';
        }
        $baris[] = '';
        $baris[] = 'Status pesanan bisa dicek di: '.$o->urlStatus();

        return implode("\n", $baris);
    }
}
