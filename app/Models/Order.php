<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $table = 'orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'consent_at' => 'datetime',
            'stock_snapshot' => 'array',
        ];
    }

    public const STATUS = ['Menunggu konfirmasi' => 'Menunggu konfirmasi', 'Menunggu bayar' => 'Menunggu bayar', 'Dibayar' => 'Dibayar', 'Dikemas' => 'Dikemas', 'Dikirim' => 'Dikirim', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'];
    public const KANAL = ['web' => 'Website', 'chat' => 'Chat', 'marketplace' => 'Marketplace', 'live' => 'Live', 'toko' => 'Toko offline'];

    /** Status yang masih perlu ditindaklanjuti tim. */
    public const PERLU_TINDAK = ['Menunggu konfirmasi', 'Dibayar', 'Dikemas'];

    protected static function booted(): void
    {
        static::deleting(fn (Order $o) => \App\Support\PenjualanStok::lepas($o));
    }

    public function warehouse(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Warehouse::class); }

    public function urlStatus(): ?string
    {
        return $this->access_token ? route('pesanan.lihat', ['nomor' => $this->number, 't' => $this->access_token]) : null;
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
}
