<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['system_qty' => 'decimal:3', 'counted_qty' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function stockCount(): BelongsTo { return $this->belongsTo(StockCount::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
