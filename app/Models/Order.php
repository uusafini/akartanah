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
        ];
    }

    public const STATUS = ['Menunggu bayar' => 'Menunggu bayar', 'Dibayar' => 'Dibayar', 'Dikemas' => 'Dikemas', 'Dikirim' => 'Dikirim', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'];
    public const KANAL = ['web' => 'Website', 'chat' => 'Chat', 'marketplace' => 'Marketplace', 'live' => 'Live', 'toko' => 'Toko offline'];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
}
