<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Promo khusus: satu produk atau paket beberapa varian dengan harga promo.
 * Harga normal selalu dihitung dari harga varian saat ini, sehingga persen hemat selalu jujur.
 */
class Promo extends Model
{
    protected $guarded = ['id'];

    public const STATUS = ['Draf' => 'Draf', 'Aktif' => 'Aktif', 'Selesai' => 'Selesai'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'show_on_home' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PromoItem::class)->orderBy('sort');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Promo yang sedang berlaku (status Aktif dan dalam jadwal). */
    public function scopeBerlaku(Builder $q): Builder
    {
        return $q->where('status', 'Aktif')
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function hargaNormal(): int
    {
        $this->loadMissing('items.variant');

        return (int) $this->items->sum(fn ($i) => (int) $i->variant?->price * $i->qty);
    }

    public function persenHemat(): int
    {
        $normal = $this->hargaNormal();

        return $normal > 0 && $this->promo_price < $normal ? (int) floor(($normal - $this->promo_price) / $normal * 100) : 0;
    }

    public function label(): ?string
    {
        if ($this->badge) {
            return $this->badge;
        }
        $p = $this->persenHemat();

        return $p > 0 ? "HEMAT {$p}%" : null;
    }

    public function sisaKuota(): ?int
    {
        return $this->quota === null ? null : max(0, $this->quota - $this->jumlahTerpakai());
    }

    /** Jumlah paket yang sudah dipesan (disimpan di kolom qty baris pertama tiap paket). */
    public function jumlahTerpakai(): int
    {
        return (int) OrderItem::query()->where('promo_id', $this->id)->where('promo_lead', true)
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'Dibatalkan'))->sum('promo_qty');
    }

    /** Apakah promo bisa dibeli sekarang, dan semua isinya masih tersedia. */
    public function bisaDibeli(): bool
    {
        $this->loadMissing('items.variant.product');
        if ($this->items->isEmpty() || $this->hargaNormal() <= 0) {
            return false;
        }
        foreach ($this->items as $i) {
            if (! $i->variant?->is_active || ! in_array($i->variant->product?->status, ['Aktif', 'Uji pasar'], true)) {
                return false;
            }
        }

        return $this->sisaKuota() !== 0;
    }

    public function gambarUtama(): ?string
    {
        $this->loadMissing('items.variant.product');
        $i = $this->items->first();

        return $this->image ?: ($i?->variant?->image ?: $i?->variant?->product?->image);
    }

    /** Teks isi paket, mis. "2 × Cocopeat Washed (5 kg) + 5 × Planter Bag". */
    public function teksIsi(): string
    {
        $this->loadMissing('items.variant.product');

        return $this->items->map(fn ($i) => ($i->qty > 1 ? $i->qty.' × ' : '').$i->variant?->product?->name.' ('.$i->variant?->name.')')->join(' + ');
    }
}
