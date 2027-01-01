<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseryHarvest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['harvested_on' => 'date', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2'];
    }

    public function batch(): BelongsTo { return $this->belongsTo(NurseryBatch::class, 'nursery_batch_id'); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
