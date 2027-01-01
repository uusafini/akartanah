<?php

namespace App\Filament\Support;

use App\Models\Order;
use App\Models\Purchase;
use App\Models\Testimonial;
use App\Support\Stok;
use Illuminate\Support\Facades\Cache;

/** Angka lencana di menu: hanya untuk hal yang perlu tindakan. Di-cache 60 detik agar menu tetap ringan. */
class Lencana
{
    private static function angka(string $kunci, \Closure $hitung): ?string
    {
        $n = (int) Cache::remember('lencana:'.$kunci, 60, $hitung);

        return $n > 0 ? (string) $n : null;
    }

    public static function pesanan(): ?string
    {
        return self::angka('pesanan', fn () => Order::query()->whereIn('status', ['Menunggu konfirmasi', 'Dibayar', 'Dikemas'])->count());
    }

    public static function hutang(): ?string
    {
        if (! Stok::bolehLihatHarga()) {
            return null;
        }

        return self::angka('hutang', fn () => Purchase::query()->where('is_cancelled', false)->where('payment_status', '!=', 'Lunas')
            ->whereNotNull('due_on')->whereDate('due_on', '<=', today()->addDays(7))->count());
    }

    public static function testimoni(): ?string
    {
        return self::angka('testimoni', fn () => Testimonial::query()->where('consent', false)->count());
    }
}
