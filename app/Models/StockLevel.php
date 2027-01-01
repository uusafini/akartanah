<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ringkasan stok per barang per gudang. Angka benar selalu bisa dihitung ulang dari mutasi. */
class StockLevel extends Model
{
    protected $table = 'stock_levels';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'reserved' => 'decimal:3', 'held' => 'decimal:3'];
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }

    /** Bisa dijual: stok dikurangi cadangan pesanan dan yang tertahan menunggu uji. */
    public function tersedia(): float
    {
        return (float) $this->qty - (float) $this->reserved - (float) $this->held;
    }
}
