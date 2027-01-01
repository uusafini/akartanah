<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseryLogItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function log(): BelongsTo { return $this->belongsTo(NurseryLog::class, 'nursery_log_id'); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
