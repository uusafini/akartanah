<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NurseryLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['done_on' => 'date', 'photos' => 'array', 'labor_hours' => 'decimal:2', 'material_cost' => 'decimal:2'];
    }

    public function batch(): BelongsTo { return $this->belongsTo(NurseryBatch::class, 'nursery_batch_id'); }
    public function items(): HasMany { return $this->hasMany(NurseryLogItem::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
