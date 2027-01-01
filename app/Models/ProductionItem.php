<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['planned_qty' => 'decimal:3', 'actual_qty' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function production(): BelongsTo { return $this->belongsTo(Production::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
