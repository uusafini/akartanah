<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Order;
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

        return ProductVariant::query()->whereIn('id', $ids)->with('product:id,slug,name,image,status')->get()
            ->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'produk' => $v->product?->name,
                'varian' => $v->name,
                'harga' => (int) $v->price,
                'coret' => $v->compare_price ? (int) $v->compare_price : null,
                'gambar' => Situs::gambar($v->image ?: $v->product?->image),
                'url' => $v->product ? route('produk', $v->product->slug) : null,
                'tersedia' => $v->is_active && in_array($v->product?->status, ['Aktif', 'Uji pasar'], true),
            ])->keyBy('id');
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
        foreach (array_slice($baris, 0, self::MAKS_BARIS) as $b) {
            $id = (int) ($b['v'] ?? 0);
            $q = max(0, min(self::MAKS_JUMLAH, (int) ($b['q'] ?? 0)));
            if ($id > 0 && $q > 0) {
                $jumlah[$id] = ($jumlah[$id] ?? 0) + $q;
            }
        }
        if (! $jumlah) {
            return [null, 'Keranjang masih kosong.'];
        }

        $varian = ProductVariant::query()->whereIn('id', array_keys($jumlah))->with('product:id,name,status')->get()->keyBy('id');
        $item = [];
        foreach ($jumlah as $id => $q) {
            $v = $varian->get($id);
            if (! $v || ! $v->is_active || ! in_array($v->product?->status, ['Aktif', 'Uji pasar'], true)) {
                return [null, 'Ada produk di keranjang yang sudah tidak tersedia. Muat ulang halaman keranjang lalu coba lagi.'];
            }
            $item[] = [
                'product_variant_id' => $v->id,
                'name' => $v->product->name.' – '.$v->name,
                'qty' => min($q, self::MAKS_JUMLAH),
                'price' => (int) $v->price,
                'total' => (int) $v->price * min($q, self::MAKS_JUMLAH),
            ];
        }
        $subtotal = array_sum(array_column($item, 'total'));
        if ($subtotal < self::minimalBelanja()) {
            return [null, 'Minimal belanja '.Situs::rupiah(self::minimalBelanja()).'.'];
        }

        $hp = self::normalisasiHp($data['hp']);

        $order = DB::transaction(function () use ($data, $hp, $item, $subtotal) {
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
                'status' => 'Menunggu konfirmasi',
                'subtotal' => $subtotal,
                'shipping' => 0,
                'discount' => 0,
                'total' => $subtotal,
                'payment_method' => 'transfer',
                'shipping_address' => $data['alamat'],
                'city' => $data['kota'],
                'postal_code' => $data['kodepos'] ?: null,
                'notes' => $data['catatan'] ?: null,
                'consent_at' => now(),
                'access_token' => Str::random(32),
            ]);
            $order->items()->createMany($item);

            return $order;
        });

        return [$order, null];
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
        $baris[] = "Kirim ke: {$o->recipient_name}, {$o->shipping_address}, {$o->city}".($o->postal_code ? " {$o->postal_code}" : '');
        $baris[] = 'Mohon info ongkir dan total pembayarannya. Terima kasih.';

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
        $baris[] = 'Ongkir'.($o->courier ? " ({$o->courier})" : '').': '.Situs::rupiah($o->shipping);
        if ($o->discount) {
            $baris[] = 'Diskon: -'.Situs::rupiah($o->discount);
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
