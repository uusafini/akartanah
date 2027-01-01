<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'unit_factor' => 'decimal:3', 'price' => 'decimal:2', 'received_qty' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }

    public function sisa(): float
    {
        return max(0, round((float) $this->qty - (float) $this->received_qty, 3));
    }
}
